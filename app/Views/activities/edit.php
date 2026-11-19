<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <a href="<?= htmlspecialchars(url('/activities')) ?>">Activities</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">Edit: <?= htmlspecialchars($activity['title']) ?></span>
</div>

<div class="page-hero">
    <span class="page-kicker">Edit Submission</span>
    <h1 class="hero-title"><?= htmlspecialchars($activity['title']) ?></h1>
    <p class="hero-text">Update your draft activity details before submission.</p>
</div>

<div class="card note-panel" style="padding: 14px 20px; margin-bottom: 20px;">
    <h3 class="note-panel-header">Edit Guidelines</h3>
    <p class="note-panel-text">Only drafts and returned submissions can be edited. Save your changes, then submit (or resubmit) for HODiv review.</p>
</div>

<?php
$editStatus = (string)($activity['status'] ?? 'draft');
$revisionLog = null;
if ($editStatus === 'rejected') {
    foreach (array_reverse($activity['approval_logs'] ?? []) as $logRow) {
        if (($logRow['action'] ?? '') === 'rejected') { $revisionLog = $logRow; break; }
    }
}
?>
<?php if ($revisionLog): ?>
<div class="card" style="padding: 14px 20px; margin-bottom: 20px; border-left: 4px solid var(--danger); background: var(--danger-tint);">
    <h3 class="note-panel-header" style="color: var(--danger);">Revision requested by the Chairperson</h3>
    <p class="note-panel-text"><?= nl2br(htmlspecialchars((string)($revisionLog['remarks'] ?? ''))) ?></p>
    <p class="muted text-xs" style="margin: 6px 0 0;">
        <?= htmlspecialchars((string)($revisionLog['actor_name'] ?? 'Chairperson')) ?> &middot;
        <?= htmlspecialchars(ost_date((string)($revisionLog['created_at'] ?? ''))) ?>
    </p>
</div>
<?php endif; ?>

<div class="row">
    <div class="col">
        <div class="card">
            <form action="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/update')) ?>" method="POST" class="stack" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div>
                    <label>Title</label>
                    <input type="text" name="title" value="<?= htmlspecialchars($activity['title']) ?>" required>
                </div>

                <div>
                    <label>Description</label>
                    <textarea name="description" rows="7" required><?= htmlspecialchars($baseDescription) ?></textarea>
                </div>

                <?php $moduleId = (int)$activity['activity_type_id']; ?>

                <?php if ($moduleId === 6): ?>
<div class="card form-card">
                        <h4 class="form-card-title">Appendix A: Evaluation of Teaching by Students</h4>
                        <p class="muted form-card-desc">Ratings on a 1–5 scale. Average of Fall + Spring Faculty rating. Max 2 pts, weight 40%.</p>

                        <div class="appendix-section">
                            <h4 class="appendix-section-title">Faculty Member</h4>
                            <label>Faculty member this evaluation belongs to</label>
                            <input type="text" value="<?= htmlspecialchars((string)($activity['owner_name'] ?? '—')) ?><?= !empty($activity['owner_designation']) ? ' — ' . htmlspecialchars((string)$activity['owner_designation']) : '' ?>" disabled>
                            <p class="muted text-xs" style="margin-top:6px;">The faculty member is fixed when the Secretariat copies the record from LOGSIS. Create a new Appendix A record to change the subject.</p>
                        </div>

                        <div class="appendix-section">
                            <h4 class="appendix-section-title">Fall Semester — Current Year</h4>
                        <div class="row">
                            <div class="col"><label>University</label><input type="number" name="fall_university" step="0.01" min="0" max="5" value="<?= htmlspecialchars($technicalDetails['Fall University'] ?? '') ?>"></div>
                            <div class="col"><label>College</label><input type="number" name="fall_college" step="0.01" min="0" max="5" value="<?= htmlspecialchars($technicalDetails['Fall College'] ?? '') ?>"></div>
                            <div class="col"><label>Department</label><input type="number" name="fall_department" step="0.01" min="0" max="5" value="<?= htmlspecialchars($technicalDetails['Fall Department'] ?? '') ?>"></div>
                            <div class="col"><label>Faculty</label><input type="number" name="fall_rating" step="0.01" min="0" max="5" value="<?= htmlspecialchars($technicalDetails['Fall Rating'] ?? '') ?>" required></div>
                        </div>
</div>

                        <div class="appendix-section">
                            <h4 class="appendix-section-title">Spring Semester — Last Year</h4>
                        <div class="row">
                            <div class="col"><label>University</label><input type="number" name="spring_university" step="0.01" min="0" max="5" value="<?= htmlspecialchars($technicalDetails['Spring University'] ?? '') ?>"></div>
                            <div class="col"><label>College</label><input type="number" name="spring_college" step="0.01" min="0" max="5" value="<?= htmlspecialchars($technicalDetails['Spring College'] ?? '') ?>"></div>
                            <div class="col"><label>Department</label><input type="number" name="spring_department" step="0.01" min="0" max="5" value="<?= htmlspecialchars($technicalDetails['Spring Department'] ?? '') ?>"></div>
                            <div class="col"><label>Faculty</label><input type="number" name="spring_rating" step="0.01" min="0" max="5" value="<?= htmlspecialchars($technicalDetails['Spring Rating'] ?? '') ?>" required></div>
                        </div>
                    </div>

                    <?php
                        $fv = (float)($technicalDetails['Fall Rating'] ?? 0);
                        $sv = (float)($technicalDetails['Spring Rating'] ?? 0);
                        $avg = ($fv > 0 && $sv > 0) ? round(($fv + $sv) / 2, 2) : null;
                    ?>
                    <div class="appendix-avg">
                        <span class="appendix-avg-label">Average Rating (two semesters)</span>
                        <span class="appendix-avg-value" id="appendixA-avg"><?= $avg !== null ? $avg . ' / 5' : '—' ?></span>
                    </div>

                    <div class="appendix-section">
                        <h4 class="appendix-section-title">Other Academic Activities — Final Year Projects</h4>
                        <div class="row">
                            <div class="col"><label>Fall</label><input type="text" name="fyp_fall" value="<?= htmlspecialchars($technicalDetails['FYP Fall'] ?? '') ?>"></div>
                            <div class="col"><label>Spring</label><input type="text" name="fyp_spring" value="<?= htmlspecialchars($technicalDetails['FYP Spring'] ?? '') ?>"></div>
                        </div>
                    </div>

                    <div class="appendix-footer">
                        <span class="appendix-footer-label">Total from a max of <strong>2 points</strong></span>
                        <span class="appendix-footer-weight">Weight: 40%</span>
                    </div>

                    <div class="appendix-notes">
                        <span><strong>1)</strong> Ratings on a 1–5 scale.</span>
                        <span><strong>2)</strong> Average of Fall (current year) + Spring (last year) Faculty rating.</span>
                        <span><strong>3)</strong> Dean FYP (UG/PG) for ≥1 student = 1 pt (20% weight) + student evaluation score.</span>
                    </div>

                    <script>
                    (function(){
                        var f=document.querySelector('[name="fall_rating"]'),s=document.querySelector('[name="spring_rating"]'),out=document.getElementById('appendixA-avg');
                        function calc(){var a=parseFloat(f.value),b=parseFloat(s.value);if(!isNaN(a)&&!isNaN(b)){var avg=((a+b)/2).toFixed(2);out.textContent=avg+' / 5';out.style.color='var(--brand-deep)';}else{out.textContent='—';out.style.color='var(--brand)';}}
                        f.addEventListener('input',calc);s.addEventListener('input',calc);calc();
                    })();
                    </script>
                </div>
                <?php endif; ?>

                <?php if ($moduleId === 7): ?>
                    <?php
                    // Official Appendix B — "Other Academic Activities of Faculty".
                    // The guest-lecture evidence checklist lives in the shared
                    // partial _gl_evidence_block.php (kept in sync with
                    // ActivityController::GUEST_LECTURE_EVIDENCE).
                    $glCheckedFall = array_map('trim', explode(',', (string)($technicalDetails['GL Evidence Fall'] ?? '')));
                    $glCheckedSpring = array_map('trim', explode(',', (string)($technicalDetails['GL Evidence Spring'] ?? '')));
                    // storage prefix => column label; the POST field is strtolower(prefix)
                    $bMetricTable = static function (array $metrics) use ($technicalDetails): void {
                        ?>
                        <table class="afar-mini-table">
                            <thead>
                                <tr><th style="width:52%;"></th><th>Fall</th><th>Spring</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($metrics as $prefix => $label): ?>
                                <tr>
                                    <th><?= htmlspecialchars($label) ?></th>
                                    <td><input type="text" name="<?= htmlspecialchars(strtolower($prefix)) ?>_fall" inputmode="numeric" placeholder="e.g. 11 or NA" value="<?= htmlspecialchars($technicalDetails[$prefix . ' Fall'] ?? '') ?>"></td>
                                    <td><input type="text" name="<?= htmlspecialchars(strtolower($prefix)) ?>_spring" inputmode="numeric" placeholder="e.g. 11 or NA" value="<?= htmlspecialchars($technicalDetails[$prefix . ' Spring'] ?? '') ?>"></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php
                    };
                    ?>
                <div class="card form-card">
                    <h4 class="form-card-title">Appendix B: Other Academic Activities of Faculty</h4>
                    <p class="muted form-card-desc">Report the current academic year's Fall and Spring figures. Informational appendix — it does not carry an AFAR score.</p>

                    <div class="appendix-section">
                        <h4 class="appendix-section-title">Academic Advising</h4>
                        <?php $bMetricTable(['Adv' => 'Number of students advised']); ?>
                    </div>

                    <div class="appendix-section">
                        <h4 class="appendix-section-title">Final Year Projects</h4>
                        <?php $bMetricTable(['FYP' => 'Number of final year projects']); ?>
                    </div>

                    <div class="appendix-section">
                        <h4 class="appendix-section-title">Course Projects</h4>
                        <?php $bMetricTable(['CP' => 'Number of course projects']); ?>
                    </div>

                    <div class="appendix-section">
                        <h4 class="appendix-section-title">Any other Academic Activity</h4>
                        <?php $bMetricTable([
                            'GL' => 'Guest Lectures',
                            'FV' => 'Field visits',
                            'Other' => 'Others (specify)',
                        ]); ?>
                    </div>

                    <?php
                    // Guest-lecture evidence — one panel, Fall | Spring side by side,
                    // incl. links to files already uploaded on this record.
                    $glTerms = [
                        'Fall' => [
                            'checked' => $glCheckedFall,
                            'existing' => $glExistingFall ?? [],
                            'activityId' => (int)($activity['id'] ?? 0),
                        ],
                        'Spring' => [
                            'checked' => $glCheckedSpring,
                            'existing' => $glExistingSpring ?? [],
                            'activityId' => (int)($activity['id'] ?? 0),
                        ],
                    ];
                    require __DIR__ . '/_gl_evidence_block.php';
                    ?>

                    <div class="appendix-notes">
                        <span><strong>1)</strong> This data is for the current year, both Fall and Spring Semesters.</span>
                        <span><strong>2)</strong> The Appendix B is to be completed by the faculty.</span>
                        <span><strong>3)</strong> Attach the necessary evidences.</span>
                        <span><strong>4)</strong> Appendix B is reported data only &mdash; it does not contribute to the AFAR score.</span>
                    </div>
                </div>
                <?php endif; ?>
                    <?php if ($moduleId === 8): ?>
                    <?php require __DIR__ . '/_appendix_c_form.php'; ?>
                    <?php endif; ?>

                    <?php if ($moduleId === 9): ?>
                    <?php require __DIR__ . '/_appendix_d_form.php'; ?>
                    <?php endif; ?>
                    <?php if ($moduleId === 10 || $moduleId === 11): ?>
                    <?php
                        if ($moduleId === 10) {
                            $rf = [
                                'title' => 'Appendix E: Self-Evaluation',
                                'desc' => 'Completed by the faculty member and submitted to the Chairperson of the Department together with the AFAR.',
                                'ratingsField' => 'rd_eval_',
                                'ratingsStored' => 'Assessment Ratings',
                                'meanStored' => 'Mean Rating',
                                'personLabel' => 'Name of Chairperson',
                                'personField' => 'rd_chairperson',
                                'personStored' => 'Chairperson',
                                'commentLabel' => 'Comment',
                                'commentField' => 'rd_comment',
                                'commentStored' => 'Comment',
                                'signatureLabel' => 'Signature',
                                'signatureField' => 'rd_signature',
                                'signatureStored' => 'Signature',
                                'dateField' => 'rd_date',
                                'dateStored' => 'Date',
                                'notes' => [
                                    'The self-evaluation has to be completed by each faculty and submitted to the Chairperson of the Department along with the Annual Faculty Activity Report (AFAR).',
                                    'In case the mean rating is 5 it has to be justified by the faculty in his/her comments.',
                                ],
                            ];
                        } else {
                            $rf = [
                                'title' => 'Appendix F: Peer Review Form',
                                'desc' => 'Completed by the peer reviewer and submitted directly to the Chairperson of the Department, without disclosing it to the concerned faculty.',
                                'ratingsField' => 'rd_peer_eval_',
                                'ratingsStored' => 'Peer Assessment Ratings',
                                'meanStored' => 'Peer Mean Rating',
                                'personLabel' => 'Peer Reviewer',
                                'personField' => 'rd_peer_reviewer',
                                'personStored' => 'Peer Reviewer',
                                'commentLabel' => "Reviewer's Comment",
                                'commentField' => 'rd_peer_comment',
                                'commentStored' => 'Peer Comment',
                                'signatureLabel' => "Reviewer's Signature",
                                'signatureField' => 'rd_peer_signature',
                                'signatureStored' => 'Peer Signature',
                                'dateField' => 'rd_peer_date',
                                'dateStored' => 'Peer Date',
                                'notes' => [
                                    'The peer reviewer will submit the completed "Peer Review Form" to the Chairperson of the Department directly without disclosing it to the concerned faculty.',
                                    'In case the mean rating is 5 it has to be justified by the peer reviewer in his/her comments.',
                                ],
                                // Official Appendix F header order:
                                // Name of faculty | Peer Reviewer | College and Department | Academic Year
                                'context' => [
                                    'Name of faculty' => trim((string)($activity['owner_name'] ?? '')),
                                ],
                                'contextTail' => [
                                    'College and Department' => (string)($activity['department_name'] ?? ''),
                                    'Academic Year' => (string)($activity['academic_year_name'] ?? ($activity['academic_year'] ?? '')),
                                ],
                            ];
                        }
                        require __DIR__ . '/_appendix_rating_form.php';
                    ?>
                    <?php endif; ?>

                    <?php if ($moduleId === 12): ?>
                    <?php require __DIR__ . '/_appendix_g_form.php'; ?>
                    <?php endif; ?>

                <div class="card form-card">
                    <h4 class="form-card-title">Technical Form Details</h4>
                    <p class="muted form-card-desc">These fields support auditability, approvals, and annual report quality.</p>
                    <div class="row">
                        <div class="col">
                            <label>Start Date</label>
                            <input type="date" name="start_date" value="<?= htmlspecialchars(($technicalDetails['Date Range'] ?? '') !== '' ? explode(' to ', $technicalDetails['Date Range'])[0] : '') ?>">
                        </div>
                        <div class="col">
                            <label>End Date</label>
                            <input type="date" name="end_date" value="<?= htmlspecialchars(($technicalDetails['Date Range'] ?? '') !== '' ? (explode(' to ', $technicalDetails['Date Range'])[1] ?? '') : '') ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col">
                            <label>Location / Venue</label>
                            <input type="text" name="location" value="<?= htmlspecialchars($technicalDetails['Location'] ?? '') ?>">
                        </div>
                        <div class="col">
                            <label>Total Hours / Sessions</label>
                            <input type="text" name="hours" value="<?= htmlspecialchars($technicalDetails['Total Hours'] ?? '') ?>">
                        </div>
                    </div>
                    <div>
                        <label>Beneficiaries / Participants</label>
                        <input type="text" name="beneficiaries" value="<?= htmlspecialchars($technicalDetails['Beneficiaries'] ?? '') ?>">
                    </div>
                    <div>
                        <label>Outcome Summary</label>
                        <textarea name="outcomes" rows="4"><?= htmlspecialchars($technicalDetails['Outcome Summary'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label>Evidence Checklist</label>
                        <div class="inline-form" style="gap: 14px; margin-top: 6px;">
                            <?php $ev = $technicalDetails['Evidence'] ?? ''; ?>
                            <label><input type="checkbox" name="evidence[]" value="Attendance Sheet" <?= str_contains($ev, 'Attendance Sheet') ? 'checked' : '' ?>> Attendance Sheet</label>
                            <label><input type="checkbox" name="evidence[]" value="Official Report" <?= str_contains($ev, 'Official Report') ? 'checked' : '' ?>> Official Report</label>
                            <label><input type="checkbox" name="evidence[]" value="Photographic Evidence" <?= str_contains($ev, 'Photographic Evidence') ? 'checked' : '' ?>> Photos</label>
                            <label><input type="checkbox" name="evidence[]" value="Publication/Certificate" <?= str_contains($ev, 'Publication/Certificate') ? 'checked' : '' ?>> Publication/Certificate</label>
                        </div>
                    </div>
                </div>

                <div class="form-actions-bar">
                    <p class="form-actions-note">
                        <?php if ($editStatus === 'rejected'): ?>
                            <strong>Resubmit</strong> sends the corrected record back to your Chairperson (HODiv) for recheck.
                        <?php else: ?>
                            <strong>Save</strong> keeps this record private to you.
                            <strong>Submit</strong> sends it to your Chairperson (HODiv) with your name and designation.
                        <?php endif; ?>
                    </p>
                    <button class="btn ghost" type="submit">Save Changes</button>
                    <button class="btn" type="submit" name="submit_for_review" value="1">
                        <?= $editStatus === 'rejected' ? 'Save &amp; Resubmit for Review' : 'Save &amp; Submit for Review' ?>
                    </button>
                    <a class="btn ghost" href="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'])) ?>">Cancel</a>
                </div>
            </form>
            <script>
            (function(){
                var form=document.getElementById('activityForm');
                if(!form)return;
                form.addEventListener('submit',function(e){
                    var valid=true;
                    form.querySelectorAll('[required]').forEach(function(inp){
                        inp.style.borderColor='';
                        if(!inp.value.trim()){
                            inp.style.borderColor='var(--danger)';
                            valid=false;
                        }
                    });
                    form.querySelectorAll('input[type="number"]').forEach(function(inp){
                        if(inp.hasAttribute('min')&&inp.hasAttribute('max')&&inp.value!==''){
                            var v=parseFloat(inp.value),mn=parseFloat(inp.getAttribute('min')),mx=parseFloat(inp.getAttribute('max'));
                            if(isNaN(v)||v<mn||v>mx){inp.style.borderColor='var(--danger)';valid=false;}
                        }
                    });
                    if(!valid){e.preventDefault();window.scrollTo({top:0,behavior:'smooth'});}
                });
                form.querySelectorAll('input,select,textarea').forEach(function(inp){
                    inp.addEventListener('input',function(){this.style.borderColor='';});
                });
            })();
            </script>
        </div>
    </div>
</div>
