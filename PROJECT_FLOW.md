# COM-ERP — Project Flow Document

> A self-contained study guide for understanding how this application works.
> COM-ERP = **COM**munity **E**mployment / **ERP** — an academic activity management system
> for recording faculty activities, routing them through an approval workflow, tracking
> SLA/escalations, and producing annual reports.

---

## 1. Big Picture

COM-ERP is a **custom MVC PHP application** (no framework) that lets faculty log their
academic activities (teaching, research, clinical service, etc.), submit them for
**HOD → Admin/Dean** approval, get notified at each step, and lets leadership export
annual reports. Everything runs on XAMPP (Apache + PHP 8.0+ + MySQL), is served under
`http://localhost/com-erp/public`, and uses a junction so `C:\xampp\htdocs\com-erp`
points at the real code in `E:\com-erp`.

```
Browser  ──▶  public/index.php  ──▶  bootstrap.php (env, autoload, session, helpers)
                                              │
                                              ▼
                                      routes.php (Router)
                                              │
                     ┌────────────────────────┼─────────────────────────┐
                     ▼                        ▼                         ▼
              AuthController        DashboardController          ActivityController
              (login/logout)        (charts/analytics)          (CRUD + approvals)
                     │                        │                         │
                     ▼                        ▼                         ▼
              AuthService            Activity model               NotificationService
              (password, lockout)   (queries)                    / EscalationService
                     │                        │                         │
                     └───────────────▶ MySQL database ◀───────────────┘
```

---

## 2. Folder Structure

```
com-erp/
├── public/
│   └── index.php          ← front controller (entry point)
├── app/
│   ├── Config/
│   │   ├── bootstrap.php  ← env loader, autoloader, helpers (url, csrf, session)
│   │   └── routes.php     ← every URL route (GET/POST)
│   ├── Core/
│   │   ├── Database.php   ← singleton PDO connection
│   │   ├── Router.php     ← matches URI → controller action
│   │   └── Controller.php ← base view()/redirect()/csrf helpers
│   ├── Middleware/        ← (present but auth is done via AuthService::require*)
│   ├── Models/            ← data access (Activity, User, Notification, …)
│   ├── Services/          ← business logic (Auth, Notification, Escalation, Report, Email)
│   ├── Controllers/       ← HTTP handlers
│   └── Views/             ← HTML templates + layouts
├── database/
│   ├── schema.sql         ← fresh DB schema
│   ├── seed.sql           ← demo data
│   └── migration_*.sql    ← incremental migrations
├── storage/uploads/       ← attached files
└── scripts/               ← CLI utilities (migrations, escalation runner)
```

---

## 3. Request Lifecycle (one URL = one trip)

1. **`public/index.php`** loads `bootstrap.php`, then asks the `Router` to dispatch.
2. **`bootstrap.php`**
   - sets timezone to **Asia/Muscat** (Oman time),
   - defines `BASE_PATH`,
   - loads `.env` (`.env.example` fallback) via the `env()` helper,
   - registers a PSR-4-style **autoloader** for the `App\` namespace,
   - starts the PHP session,
   - defines global helpers: `url()`, `csrf_token()/field()/validate()`,
     `ost_date()`, `session_idle_timeout()`.
3. **`index.php`** strips the base path (`/com-erp/public`) from the request URI and
   calls `$router->dispatch($method, $uri)`.
4. **`Router`** loops registered routes, converts `{id}` placeholders to regex,
   matches the URI, and calls the controller action with matched params.
   No match → 404 page.
5. **Controller** does auth checks, calls **Models** for data, calls **Services** for
   logic, then renders a **View** (wrapped in `layouts/header.php` + `footer.php`).

> Security helpers used by controllers: `AuthService::requireAuth()`,
> `AuthService::requireRole(['Faculty'])`, and `$this->requireCsrf()` (POST only).

---

## 4. URL Base Path Handling

The app is installed under `http://localhost/com-erp/public`, so every internal URL
must include that prefix. The `url('/activities')` helper builds correct absolute paths
from `APP_URL`. Rules that matter:

- Store links in the DB **relative** (`/activities/20`) — never absolute from `url()`.
- `redirect()` / `url()` prepend the base path, so an absolute stored link would
  double the prefix (`/com-erp/public/com-erp/public/…`) → 404.

---

## 5. Database Schema

| Table             | Purpose                                             |
|-------------------|-----------------------------------------------------|
| `roles`           | Faculty, HOD, Admin, Dean, HR, SuperAdmin, Secretary |
| `departments`     | College departments                                |
| `users`           | Accounts (`role_id`, `department_id`, password_hash, `designation`) |
| `academic_years`  | Active year drives all submission forms             |
| `activity_types`  | 7 AFAR appendices (Appendix A–G)                   |
| `activities`      | The core record + `status` state machine (`user_id` = subject faculty; `entered_by_user_id` = Secretariat compiler for Appendix A) |
| `approvals`       | Approval/action trail (actor, action, remarks)      |
| `attachments`     | Uploaded evidence files                             |
| `notifications`   | In-app (+email channel) alerts; `link` for deep-links |
| `login_attempts`  | Brute-force lockout tracking (email+IP)             |
| `afar_entries`    | Per faculty **per year** AFAR columns no appendix supplies (employee no., age, rank, contract, last-year score, Chairperson ratings/comments, Dean recommendation) |
| `audit_logs`      | Write-path audit trail (actor, action, entity, IP) — `AuditService::log()` |

**Activity status machine** (`activities.status`):

```
draft ──submit──▶ submitted ──HODiv approve──▶ hod_approved ──Admin/Dean approve──▶ admin_approved
   │                 │                            │
   └──────delete────┘                            │
      comment for revision (HOD/Admin/Dean) ──▶ rejected ("Revision requested") ──resubmit──▶ submitted
```

`Activity::transition($id, $from, $to)` is an **optimistic lock**: it only flips the
status if the current status still matches, preventing double-approval races.

The internal status value `rejected` is presented in the UI as **"Revision requested"**.
It behaves as a *comment for revision / recheck*: the reviewer must supply a comment
(validated server-side), the comment is shown to the faculty member on the record and in
the notification, and the record returns to the Chairperson after resubmission.

---

## 6. Roles & What Each Sees

| Role       | Scope                                   | Default list view                 |
|------------|-----------------------------------------|-----------------------------------|
| Faculty    | Own activities only                     | All their activities              |
| HOD        | Their department (`submitted` queue)    | "Awaiting HODiv Review"           |
| Admin      | All `hod_approved` (final approval)     | "Awaiting Final Approval"         |
| Dean       | All `hod_approved` (final endorsement)  | "Awaiting Dean Approval"          |
| SuperAdmin | Everything, no filter                   | All                               |
| HR         | Minimal/basic visibility                | (no activity queue)               |
| Secretary  | Appendix A only, own department         | Appendix A records for that dept. |

Key role helpers in `Activity::paginatedForRole` / `drillForRole` decide the query.
Dashboard uses `statusCountsForRole`, `approvedByTypeFor*`, `approvedByDepartmentGlobal`,
`pendingForHod`, `facultyBreakdownForDepartment`, `stalenessForRole`, `trendByMonth`.

For the AFAR pages (§8): Faculty and Secretary get **403 everywhere**; HOD is
**department-scoped**; Dean/Admin/HR see **all departments** (HR edits profile columns
only, Dean/Admin add the recommendation, HOD adds the Chairperson ratings/comment).

---

## 7. The Approval Workflow (main flow)

1. **Faculty creates a draft** — `ActivityController::create/store`
   - Module-specific "technical forms" (Appendices A–D scoring) are captured and
     stored inside the `description` inside a `[TECHNICAL_FORM] … [/TECHNICAL_FORM]`
     block, then re-parsed for display (`parseTechnicalDetails`).
   - Attachments (≤5MB) go to `storage/uploads/` + `attachments` table.
2. **Faculty submits** — `submit()`
   - Validates required technical fields (`hasRequiredTechnicalFields`).
   - Transitions `draft → submitted`, writes an `approvals` log row.
   - Notifies every **HOD (Chairperson) in the faculty's department** with the
     submitter's **name and job designation** (`Submission Awaiting Review`, link
     `/activities/{id}`). Each faculty submits their own Appendix B/C/D/E/G record.
3. **HODiv (Chairperson) approves or comments** — `approveHod() / reject()`
   - Approve: `submitted → hod_approved` (HODiv verification); notifies **all Admins**
     (`Activity Needs Final Approval`).
   - Comment for revision/recheck: → `rejected` ("Revision requested") with a required
     comment; faculty sees the comment and can edit/resubmit.
4. **Admin / Dean approve or comment** — `approveAdmin() / reject()`
   - Approve: `hod_approved → admin_approved`; notifies the **owning faculty**
     (`Activity Fully Approved`).
   - Comment for revision/recheck: → `rejected` with a required comment.
5. **Faculty resubmits** revised work — `resubmit()` → `rejected → submitted`,
   notifies the HODiv again (`Revision Resubmitted`).

Every state change also calls `addApprovalLog()` so the activity detail page shows a
**full audit trail** (`approvals` table joined with actor name).

### Appendix A — Secretariat-compiled teaching evaluation

Appendix A is the **only** appendix not filled by faculty:

1. **Assignment** — HOD/Dean/Admin/SuperAdmin create Secretariat accounts at
   `/secretariat` (role `Secretary`, department-scoped; HOD can only assign within
   their own department). Accounts can be deactivated/reactivated there.
2. **Compilation** — the Medical/Executive Secretary opens
   `/activities/create/appendix-a`, picks **one faculty member**, and copies the
   **Fall and Spring** student-evaluation ratings (plus university/college/department
   averages) from **LOGSIS**. Title and description are generated automatically.
   The record's `user_id` is the **subject faculty member**; `entered_by_user_id`
   stores the compiling Secretary for audit ("Compiled by …").
3. **Submission** — the Secretary submits to the **Chairperson (HODiv)**. The record
   appears per faculty member in the HODiv Appendix A list with the ratings and who
   compiled it.
4. **HODiv verification** — the Chairperson approves (`hod_approved`) or sends a
   required comment back to the Secretariat (`rejected` → "Revision requested");
   the Secretary edits/resubmits.
5. **Final approval** — Admin/Dean approves (`admin_approved`), after which the
   ratings flow unchanged into the annual report and HR exports.

**Visibility rules (enforced server-side):**

- Faculty **never** see Appendix A: excluded from their lists, dashboard counts,
  charts, trends, modules page, points and downloads; direct URLs return **403**.
- Secretariat accounts can **only** access Appendix A and only for their own
  department (`canManageActivity`); all other appendices return 403.
- The Secretariat dashboard shows a **Faculty Coverage** panel: every faculty member
  in the department with the current Appendix A state, or a "Compile" shortcut.
- Appendix A completeness is validated by the **Fall + Spring ratings**, not by the
  generic date/hours fields (which are hidden on its form).

### Appendix B — Other Academic Activities of Faculty (reported, not scored)

Rebuilt from the official form (`Appendix-B — Other Academic Activities of Faculty`):

- Four **Fall | Spring** metric tables rendered by `afar-mini-table`:
  *Academic Advising* (number of students advised), *Final Year Projects*,
  *Course Projects*, and *Any other Academic Activity* (Guest Lectures, Field visits,
  Others (specify)). POST names are `adv_ fyp_ cp_ gl_ fv_ other_` × `_fall|_spring`
  and are stored as `Adv/FYP/CP/GL/FV/Other Fall|Spring` — the keys
  `collectTechnicalDetails(7, …)` already expected.
- Guest-lecture **evidence checklist** — one professional comparison panel
  (`_gl_evidence_block.php`, shared by create/edit), not two stacked blocks:
  - **Fall left, Spring right, same rows**: a single CSS grid renders every
    semester as a column, so item *n* sits on the same line in both terms and the
    two semesters can be compared at a glance. Group bands (*Before the session*,
    *During the session*, *Verification & outcomes*) span both columns.
  - **15 items in three groups** — *Before the session* (invitation email, invitation
    letter, programme/agenda, session description/learning outcomes), *During the
    session* (presentation slides, cover page, poster/flyer, photographs, video
    recording), *Verification & outcomes* (attendance sheet, certificate, participant
    feedback/evaluation, post-session report/reflection, host confirmation/thank-you
    letter, media coverage/proceedings reference). The last five were added to meet
    Advance HE / QAA portfolio norms (session purpose, reflection, participant
    evaluation, host confirmation, public verification).
  - **Progressive disclosure**: the per-item **Attach file** control is hidden until
    the row is ticked (or already carries a file); a ticked row reveals it in place,
    and `Replace` appears once a file exists. Custom checkboxes, live **per-term**
    (`n / 15`) and **panel-wide** (`n / 30`) counters plus a progress bar, inline
    **5 MB** validation (mirrors `saveAttachment()`), and a server-side file chip with
    download link. Choosing a file auto-ticks the row; unticking or × clears the
    pending selection.
  - **Responsive**: below 760 px the grid collapses to one column and each row is
    tagged `FALL` / `SPRING` instead of relying on the column headers.
  - Ticked items are stored as `GL Evidence Fall|Spring`; each file input is keyed by
    the same slug as `ActivityController::GUEST_LECTURE_EVIDENCE`, so every upload is
    filed with the right label (`Fall - Guest Lecture - Invitation email`, …).
  - `ActivityController::edit()` maps existing attachments back to checklist slugs via
    `mapGuestLectureEvidence()` (labels live inside `attachments.file_name`, newest
    file wins), and renders them as download chips through the new route
    `GET /activities/{id}/attachments/{attachmentId}` → `downloadAttachment()`.
- The form carries the official notes verbatim (current year, both semesters / completed
  by the faculty / attach the necessary evidences) plus one system note: **B is reported
  data only — it does not contribute to the AFAR score.**
- **No score**: `MODULES['appendix-b']` now has `max_points/score_field/score_scale = null`,
  so the modules tile hides the score panel, `appendixPointsByType()` no longer sums a
  `PD Score` for type 7, and `AfarService::REQUIRED_TYPES` keeps excluding type 7 —
  Sections I/II/III are untouched. (Professional development is **Appendix G**.)
- Type id 7 is named `Appendix B: Other Academic Activities of Faculty` in
  `activity_types` (seed + live row); the generic audit fields (dates, venue, hours,
  beneficiaries, outcomes) still apply to B, unchanged.

### Appendix C & D — swapped-card fix + official rebuild

The create/edit forms originally shipped **the wrong body under each title**: the
`Appendix C` card posted `svc_*` (service) fields and the `Appendix D` card posted
`rd_*` (research) fields, while `ActivityController::collectTechnicalDetails()`
reads `rd_*` for type 8 and `svc_*` for type 9. Consequences: **Appendix D could
never be saved** (type-9 validation demands `svc_*` entries that the form never
sent) and **Appendix C saved with a 0 research total**.

Both cards were rebuilt from the official `AFAR Summary Sheet 2025-26.xlsx`
worksheets (structure, column headings, notes and formulas only — no sample data):

- **Shared partials** — `app/Views/activities/_appendix_c_form.php` and
  `_appendix_d_form.php`, `require`d by `create.php` and `edit.php`, so the two
  screens can never drift apart again.
- **Appendix C (module 8, `rd_*`)** — Group 1 split into the official
  *Mandatory Requirement* / *Additional Publications* tables with the official
  columns (Title, **Sector**, Authorship, Journal, **Total No. of Authors**,
  Indexing, Rank, Rating); Group 2 A–F (incl. **Type of Grant** in A, official
  lettering so patents = B … book chapter = F); Group 3 A–D (incl. *Research
  Paper Published in Specified Database*); Group 4 with **Evidence**. Official
  caps shown live: G2 ≤ 3, G3 ≤ 2, G4 ≤ 1, total ≤ 5, mirroring
  `AfarService::sectionTwo()`. Official indexing note retained.
- **Appendix D (module 9, `svc_*`)** — A. University Services (A1 University
  Committees Chair 1 / Member 0.5, **A2 College/Department Committees with a role
  select** Chair 0.5 / Member 0.25 — previously a fixed `1` with no role, which
  made every A2 row fail validation, A3 0.25 capped at 2) and B. Community
  Services (**B1 internal 0.5, B2 external 0.75, CSCEC 0.5**, community capped at
  4, final capped at 5), the official 6 notes, and the `SERVICE_EVIDENCE`
  checklist (12 keyed `svc_evidence_file[slug]` inputs wired to
  `saveEvidenceAttachments()`).
- **Controller** — type-8 collection gained additive optional keys
  (`sector`, `authors`, `detail`, `evidence`) so the new official columns are
  persisted; every pre-existing stored key (`Group 1A Entries` … `Group 4 Entries`,
  `A1 Committees` … `Final Rating`) is unchanged, so `AfarService` and all exports
  keep working untouched.
- **Prefill** — edit.php re-renders stored JSON rows (records #45/#46 round-trip).
- Tests: `test_appendix_cd.php` (44 render checks), `test_cd_roundtrip.php`
  (26 controller checks incl. caps), `test_cd_views.php` (full create/edit
  render for modules 8/9), plus `test_appendix_b.php`, `test_appendix_b2.php`,
  `test_other_appendices.php` regressions.

### Appendices E, F & G — forms built from scratch

Before this change **none of the three had an entry form**: `create.php` /
`edit.php` only carried cards for modules 6–9, yet `store()` requires
`rd_eval_0..9` (type 10) and `rd_peer_eval_0..9` (type 11), so **new E and F
submissions could never be saved**, and G (`rd_advhe`, `rd_ctl_*`, …) had no
inputs anywhere. The four existing E/F/G records were seed data only.

- **`_appendix_rating_form.php`** — one partial renders both Appendix E
  (self-evaluation) and Appendix F (peer review): the same official 10
  assessment elements, the official `5 – Excellent … 1 – Poor` scale, a radio
  matrix, an auto-calculated mean, comment / signature / date, and the two
  official notes each. E and F differ only in `$rf` (field names, stored keys,
  wording, notes), passed in by the caller.
- **`_appendix_g_form.php`** — Appendix G rebuilt to the official worksheet:
  Advanced HE (2), CELTA/DELTA for FP faculty (2), Certified CTL Workshops
  (0.5 each, cap 3), International Faculty Development Program (1 each, cap 2),
  MOHERI / DR workshops (0.5 each, cap 2), Group 4 Any other Activity (0.25 each,
  cap 2), final cap 5, official 5 notes, live per-group subtotals and a live
  final score.
- **Controller**: the official sub-caps for G were missing — `International
  Score`, `MOHERI Score` and `Other Score` were uncapped, so a 3-day
  international program alone scored 3 instead of the official 2. They are now
  capped at 2 / 2 / 2 and `Final Score` uses the capped values (official F27 /
  F35 / F48 / F49). Only `Final Score`, `Mean Rating` and `Peer Mean Rating` are
  read downstream (`AfarService`), so no existing stored key changed shape.
- `MODULES['appendix-f'].score_field` corrected from `Mean Rating` to
  `Peer Mean Rating`, which is the key the controller actually writes.
- All 10 ratings are marked `required`, so the form's mean equals the official
  `SUM/10` formula (the controller averages non-zero ratings; with all 10 rated
  the two agree exactly).
- Tests: `test_efg.php` (56 checks: render, prefill, cross-bleed, controller
  round-trip and every official cap).

### Appendix F — confidential peer review, initiated by the Chairperson

Appendix F is **not** a form a faculty member starts. The official flow, and the
one the app now follows end to end:

1. **Chairperson (HOD) initiates** `/peer-reviews/initiate` — pick the *faculty
   member being reviewed* and an *assigned peer reviewer* from the department
   (reviewer must be a different person; one active Appendix F per subject per
   academic year). The record is created as a `draft` with
   `user_id = subject`, `peer_reviewer_id = reviewer`, title
   `Peer Review — <subject>`, and only the reviewer is notified.
2. **Reviewer fills the worksheet** (`rd_peer_eval_0..9`, comment, signature,
   date) and hits *Save & Submit for Review*. Validation enforces both official
   notes: at least one rating, and **a mean of 5 must be justified in the
   Reviewer's Comment** ("A mean rating of 5 must be justified in the Reviewer's
   Comment before submission.").
3. **Returns to the Chairperson** — `submitted` → notification to the HOD only →
   Chair can *Approve as HODiv* or *Return for Revision* (returned to the
   reviewer, never to the subject).

**Confidentiality (Chair ↔ reviewer ↔ Chair):**
- `Activity::paginatedByUser()` lists type 11 only when `peer_reviewer_id = me`,
  so the subject faculty member never sees a peer review about themselves.
- `show()` / `downloadAttachment()` 403 the subject; the reviewer and the HOD of
  that department can open it; `/activities/module/appendix-f` for a faculty
  member is their *assigned* list only.
- Notifications on initiation, submission, resubmission and return go to the
  reviewer and the Chair; the subject gets nothing.
- `canManageActivity()` gives edit/submit/resubmit/delete of type 11 to the
  assigned reviewer alone.

**Chair's per-faculty view (faculty names separately):**
- Dashboard panel *Appendix F — Confidential Peer Reviews* driven by
  `peerReviewStatsForDepartment()` + `recentPeerReviewsForDepartment()`:
  one row per subject with designation, assigned reviewer (name + designation),
  status, last update, View, plus stat chips (With Reviewer / Awaiting You /
  Approved) and an **Initiate Peer Review** button.
- The activities list shows `Faculty` (subject) plus a `Peer Reviewer: <name> —
  <designation>` line for type 11, from the new `LEFT JOIN users pr` added to
  `paginatedForRole()`, `paginatedForRoleAndType()` and
  `paginatedPeerReviewsForReviewer()`.

**Entry points** (previously the initiate page was unreachable): the dashboard
panel CTA, an **Initiate Peer Review** button on the Appendix F tile in
`modules.php` for the Chair (and faculty no longer get a dead *Submit New*
button on that tile), and a hero button on `/activities/module/appendix-f`.

**Worksheet fidelity (from the official Appendix F image):**
- Header order is now exactly **Name of faculty | Peer Reviewer | College and
  Department | Academic Year** via the new `contextTail` option in
  `_appendix_rating_form.php`; "Name of faculty" is the *subject*, not the
  logged-in reviewer.
- Table header: `#` and *Assessment Elements* on `rowspan=2`, a **RATING**
  band on `colspan=5` over the 5…1 columns.
- **Total row** sums each column the official way (eight 5s = 40, two 4s = 8)
  and the **Mean Rating** row sits under it; both update live while rating.
- `_rf_elements.php` holds the 10 assessment elements once, shared by the entry
  form and the read-only view so they can never drift.
- **Record page** now renders the printed worksheet instead of a raw key/value
  dump: `_rating_worksheet.php` shows the header fields, the rating grid with
  the chosen mark in its column, Total, Mean, comment box, signature/date and
  both notes; the JSON blob is filtered out of *Technical Form Details*.
- The `.rf-*` classes had **no CSS anywhere** — `app.css` now styles the
  worksheet (dark header band, bordered grid, shaded Total row, `rf-mark-cell`
  for the selected mark, scroll wrapper).
- Appendix E keeps its own field order (Chairperson printed last, matching its
  worksheet) through `$rfView['personLast']`.

Demo data: **Dr. Faculty Five** (`faculty5@com-erp.local`, Anatomy, Lecturer)
and record **#53** — initiated by the Chair, filled and submitted by
Dr. Faculty Two, HODiv approved; `faculty5@` sees no trace of it (dashboard,
list, record 403, zero notifications).

---

## 8. AFAR — Annual Faculty Appraisal & Summary Sheet

The AFAR (Annual Faculty Activities Report) turns the approved Appendix forms into the
college's appraisal scores. Two pages, both linked from the nav bar for
HOD/Admin/Dean/HR/SuperAdmin only:

- **`/afar/{facultyId}` — the per-faculty AFAR form** (mirrors the Word document),
- **`/afar/summary` — the AFAR Summary Sheet** for Chairperson/Dean/Admin/HR.

### Golden rule

**Submitted scores flow unchanged** HOD → Admin/Dean → Reports → HR. Everything on the
AFAR pages is *derived* from the appendix forms; the only fields typed by humans are the
ones no appendix covers.

### What is derived vs. typed

| Source | Fields |
|--------|--------|
| **Appendix A** (Secretariat, from LOGSIS) | Section I component 1 (weight 0.20) |
| **Appendix F** (confidential peer mean) | Section I component (weight 0.05) |
| **Appendix E** (self-evaluation mean) | Section I component (weight 0.05) |
| **Appendix G** (professional development) | Section I component (weight 0.25) |
| **Appendix C** (research) | Section II groups G1–G4 |
| **Appendix D** (university/community) | Section III |
| **Chairperson on the AFAR page** | Section I ratings: Teaching & Learning (0.25) + Allied (0.20), Chairperson comment |
| **Dean on the AFAR page** | Recommendation (Renewal / Last Contract / Conditional Renewal / Non-Renewal) |
| **Faculty / HR (profile columns)** | Employee No., Age, Academic Rank, Contract Duration, Last Year's AFAR Score — editable inline on the summary sheet; Academic Rank prefilled from `users.designation` |

Only `hod_approved` + `admin_approved` appendix records count toward scores; incomplete
components show a badge explaining exactly what is missing (e.g. *"Waiting on:
Appendix A"*).

### Scoring formulas (`AfarService`, unit-tested — 28/28 checks)

- **Section I** = A×0.20 + Chair(T&L)×0.25 + Chair(Allied)×0.20 + G×0.25 + E×0.05 + F×0.05,
  normalised by the sum of *present* weights (÷0.80 when Appendix A is missing → badge
  `"Adjusted: actual × 100% / 80%"`), truncated to 2 dp.
- **Section II** = per-group caps (G1→5, G2→3, G3→2, G4→1), then a combined cap of 3 on
  G2+G3+G4, then an overall cap of 5; raw = J+K+L+M+N.
- **Section III** = min(University, 4) + min(Community, 4), capped at 5.
- **AFAR out of 5** = 40/50/10 weights for FP/AS/AP ranks, **60/20/20 for LT/IS**
  (instructor/lecturer alternative from the Word doc), `round()` at the end.
- The Appraisal Form renders the weight cell Word-doc style — `40%  (60%)*` with the
  **applied** weight bolded — plus the footnote and rank legend.
- AFAR below 3.5 is highlighted **red**; the Awards table (Best Teacher / Research
  Scholar / Community Server) auto-derives from each faculty's highest section score.

### Role permissions (server-side, enforced in `AfarController`)

| Role | Summary sheet | AFAR form | Editable |
|------|---------------|-----------|----------|
| Faculty / Secretary | **403** (no nav link either) | **403** | — |
| HOD | Own department only (403 on other depts) | Own department only | Profile + Chairperson ratings/comment |
| Dean / Admin | All departments, grouped per department | All faculty | Profile + recommendation; chair fields disabled |
| HR | All departments | All faculty | Profile columns only |

Disabled POST fields never wipe stored values — the controller only writes keys present
in the request (`array_key_exists` guard).

### Summary sheet & exports — two sheets, exactly as in the college workbook

The page follows `AFAR Summary Sheet 2025-26.xlsx`, which has **two content sheets**
(its hidden `Sheet1` of dropdown values is not implemented). They are surfaced as two
server-side tabs on one URL — `?sheet=department` (default) / `?sheet=combined` — using
the same `.tab-nav`/`.tab-link` pattern as the Playbook:

| | **Department Sheets** | **All Departments Combined** |
|---|---|---|
| Layout | One card per department: "Vision for the future" → *Department of X* → group band (No. / Details of Faculty Member / AFAR Summary / Research Score Breakdown) → 18 columns → footnotes | One table: group band → 18 columns, with *Department of X* separator rows and **numbering restarting per department** |
| Signatures | **Signature of Chairperson** (per dept) | **College Dean** + **Assistant Dean / Chairperson** |
| Awards | Not shown | Awards table at the bottom |
| HOD scope | Views any department via the filter; **edits only own** rows | Views any department via the filter; **edits only own** rows |
| Seen by | Dean, HOD, HR, Admin | Dean, HOD, HR, Admin |

- **Department filter (`?department_id=`)** — a labelled dropdown in the hero (with the year
  select and an *Apply* button; both auto-submit) scopes the whole page: it flows into
  `summaryRows()`, `facultyDirectory()`, the scope KPI, the sheet-bar scope chip, both tab
  links, both export links, and the hidden field of every row form, so switching tab,
  downloading, or saving an inline row always returns to the same year + department.
  `0`/absent = **All Departments**; `resolveDepartment()` validates the id against
  `departments` (unknown → all). **Everyone — HOD included — may pick any department**
  (user decision); the golden rule is kept by row-level gating: `_summary_row.php`
  renders profile inputs + Save only when `!isHod || row.department_id === hodDepartmentId`,
  so a HOD browsing another department sees read-only rows and `updateSummaryRow()`
  still 403s cross-department writes. Before this filter, exports were HOD-hard-scoped to
  their own department, which is why an HOD's "All Departments Combined" PDF showed only
  *Department of Anatomy*.

- Shared row markup lives in `app/Views/afar/_summary_row.php`; `summary.php` renders the
  hidden per-row POST forms **once** before the row loops so `afar-row-{userId}` IDs stay
  unique. The active sheet rides along as a hidden `sheet` field, so an inline save
  redirects back to the same tab and year.
- **Exports are separate per sheet — never bundled**: each tab has its own
  *Export PDF* / *Export Excel* buttons carrying that tab's `?sheet=`, so you get
  `afar-department-sheets-{year}.xlsx|.pdf` (one worksheet/page per department, chair
  signature) **or** `afar-combined-sheet-{year}.xlsx|.pdf` (single sheet, separators,
  Dean signatures, awards) — never one workbook mixing both.
- 18-column group header matching the college template; every score/remark is copied live
  from the appendix forms and AFAR form page.
- **Last Year's AFAR Score** auto-pulls the previous academic year's computed AFAR when
  the column is empty (falls back to the manually stored value if set).
- Services: `ExcelExportService::exportAfarSummary($groups, $year, $scope, $sheet)` and
  `PdfExportService::exportAfarSummary(...)` branch on `$sheet`
  (`AfarController::resolveSheet()` normalises `?sheet=`). The PDF mirrors the workbook:
  the template's two-row group header (No. / Details of Faculty Member / AFAR Summary /
  Research Score Breakdown over the 18 captions), a `… — Sheet: Department Sheets|All
  Departments Combined` scope line, and the same per-sheet furniture as Excel —
  department blocks with *Vision for the future* + Signature of Chairperson + footnotes,
  or grey *Department of X* separator rows + *Recommendation for Faculty Awards* +
  Dean signatures on the combined sheet.
- The AFAR Summary Sheet is linked from the nav bar (`AFAR Summary`, shown to
  HOD/Dean/Admin/HR/SuperAdmin only — Faculty and Secretary get 403).
- Saves write an `audit_logs` row (`afar_updated`, `afar_summary_row_updated`).
- Year switcher (`?academic_year_id=`) re-scopes everything to that academic year.
- **UI/UX**: `.afar-sheet-bar` is a sticky card (tabs · scope chip · exports), the hero
  carries a KPI "Scope" chip + `.afar-filter-bar` (Year, Department, Apply, hint), and
  `@media print` in `public/css/app.css` prints the sheet cleanly (nav/filters/buttons
  hidden, landscape A4, repeated `thead`, no split rows/signatures).

---

## 9. Notifications (deep-linkable)

- `NotificationService::notify($userId, $title, $message, $email, $link)` creates an
  in-app notification and, when an email address is given, also an `email`-channel row.
- `notifyOnce()` adds de-duplication within 24h (`existsRecent`).
- Notifications now carry a `link` (relative `/activities/{id}`), so:
  - the bell icon (header) shows an unread badge → `/notifications` list,
  - **every row is a fully clickable `<a>`** to `/notifications/{id}/goto`,
  - `NotificationController::goto()` marks the notification read, then redirects to the
    stored link; if no link exists it falls back to `/activities` (the list).
- Old notifications with `link = NULL` are still clickable; they open the Activities page.

---

## 10. SLA & Escalations

- Dashboard shows an **SLA strip**: total in queue, "Reviewing (36h+)", "Overdue (72h+)".
  Computed by `Activity::stalenessForRole` via `TIMESTAMPDIFF(HOUR, updated_at, NOW())`.
- `EscalationService::run()` (triggered by `SystemController::runEscalation` — the
  "Run Escalation" button and/or `scripts/run_sla_escalation.php`):
  - `submitted` stuck ≥36h → HOD "SLA Watch", ≥72h → "SLA Overdue" + escalate to Admin.
  - `hod_approved` stuck ≥36h → Admin watch, ≥72h → escalate to SuperAdmin.
  - Uses `notifyOnce` so it never spams the same title/message twice per 24h.

---

## 11. Dashboard & Analytics

The dashboard (`DashboardController::index`) is role-aware and renders:
- Metric cards (counts by status, clickable to drill down),
- Two bar charts (status pipeline + approved work by module),
- Quick Review list for HOD / Recent Notifications card for others,
- Department + faculty breakdowns,
- 6-month submissions trend line chart,
- A drill-down **modal** (`/dashboard/drill` JSON endpoint) with status/module/date
  filters. Inputs are validated (status whitelist, `YYYY-MM-DD` dates) before querying.

Charts use Chart.js v4 from a CDN (`chart.umd.min.js`).

---

## 12. Annual Reports & Exports

- `ReportController::annual` → `reports/annual.php`: summary cards
  (total approved, faculty count, departments, per-type breakdown) + per-department table.
- `ReportController::exportPdf` → `Export/PdfExportService` (PDF),
- `ReportController::exportExcel` → `Export/ExcelExportService` (XLSX).
- All report queries in `ReportService` filter by **academic year** and
  `status = 'admin_approved'` (only fully approved work counts).

> Note: a previous "Detailed Audit Trail" export section was implemented then
> **reverted** on request; the exports now show summary + breakdown only.

---

## 13. Login Security

`AuthController` + `AuthService`:
- Passwords hashed with `password_hash(PASSWORD_DEFAULT)`.
- **Lockout**: max 5 failed attempts per email+IP within 15 minutes
  (`login_attempts` table, `migration_login_attempts.sql`).
- `session_regenerate_id(true)` after login (fixation protection).
- Session idle timeout 30 min (`session_idle_timeout`).
- `safeRedirect`/`?redirect=` keeps users on the page they wanted after login.
- Demo credentials only shown when `APP_DEMO=true`.
- CSRF token required on all state-changing POSTs (`requireCsrf`).

---

## 14. Admin Features

- **Users** (`/admin/users`): create/edit/delete accounts, assign role + department.
- **Departments** (`/admin/departments`): CRUD.
- **Academic Years** (`/academic-years`): set the active year.
- **Profile** (`/profile`): change own name/department/password.

---

## 15. Startup & Verification Commands

```bash
# Front controller entry
http://localhost/com-erp/public/

# Demo login seeds (see seed.sql)
#   faculty@com-erp.local / faculty2@ / hod@ / admin@ / dean@ / hr@ / superadmin@ / secretary@com-erp.local
#   password: password
#   (secretary@ has the Medical Secretary designation and compiles Appendix A)

# Lint a PHP file
php -l app/Controllers/ActivityController.php

# Run the SLA escalation sweep
php scripts/run_sla_escalation.php

# Fresh DB: import database/schema.sql then database/seed.sql
```

---

## 16. Common Gotchas (lessons from real bugs)

1. **Relative vs absolute links** — store `link` in notifications as `/activities/{id}`.
2. **CSRF** — any POST without the `_token` returns 403; grab the token from the form
   when testing with `curl`.
3. **HOD sees Quick Review, others see Recent Notifications** — by design.
4. **Double-approval prevention** — `Activity::transition()` is the guard; never update
   status directly.
5. **Reports only count `admin_approved`** activities for the chosen year.
6. **Escalation is idempotent-ish** — `notifyOnce` dedupes within 24h.
7. **`audit_logs` must exist before any write path that logs** — `AuditService::log()`
   was called from several controllers while the table was only in
   `migration_audit_logs.sql` (never applied), so POSTs saved data but returned a fatal.
   The table is now in `database/schema.sql` too.
8. **AFAR scores are read-only derived data** — never let a POST write a Section I/II/III
   or AFAR value; they are recomputed from the appendix forms on every read
   (`AfarService::compute`). Disabled inputs are absent from the request, so the
   controller's `array_key_exists` allow-list keeps stored values intact.
9. **`login_attempts` columns are `DATETIME NOT NULL`, not epoch/nullable** — an older
   `AuthService::registerFailure()` wrote `NULL` into `last_attempt_at` (fatal on *every*
   failed login) and read `first_attempt_at` back as `(int)`, so lockout could never
   expire correctly. It now writes `date('Y-m-d H:i:s')` and parses via a helper that
   accepts both DATETIME and legacy epoch strings; `schema.sql` /
   `migration_login_attempts.sql` both carry the `UNIQUE KEY unique_email_ip` the
   `ON DUPLICATE KEY UPDATE` depends on (a fresh install without it would silently
   insert duplicate rows instead of counting attempts).
