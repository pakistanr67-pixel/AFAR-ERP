<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <a href="<?= htmlspecialchars(url('/activities')) ?>">Activities</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">New Submission</span>
</div>

<div class="page-hero">
    <span class="page-kicker">New Submission</span>
    <h1 class="hero-title">Submit Activity<?= !empty($selectedModule['label']) ? ': ' . htmlspecialchars($selectedModule['label']) : '' ?></h1>
    <p class="hero-text">Complete the form below and let COM-ERP route your submission through the approval pipeline.</p>
</div>

<div class="card note-panel" style="padding: 14px 20px; margin-bottom: 20px;">
    <h3 class="note-panel-header">Submission Guidelines</h3>
    <p class="note-panel-text">Use descriptive titles. | Attach evidence (max 5MB). | Save as draft first. | Complete all technical fields.</p>
</div>

<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="flash flash-error"><?= htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col">
        <div class="card">
            <?php if (!$activeYear): ?>
                <div class="empty-state" style="color:var(--danger-strong);">No active academic year set. Contact Admin to continue.</div>
            <?php else: ?>
                <form action="<?= htmlspecialchars(url('/activities/store')) ?>" method="POST" enctype="multipart/form-data" class="stack" id="activityForm">
                    <?= csrf_field() ?>
                    <div>
                        <label>Academic Year</label>
                        <input type="hidden" name="academic_year_id" value="<?= (int)$activeYear['id'] ?>">
                        <input type="text" value="<?= htmlspecialchars($activeYear['name']) ?>" disabled>
                    </div>

                    <?php if (!empty($selectedModule)): ?>
                        <div>
                            <label>Activity Module</label>
                            <input type="hidden" name="activity_type_id" value="<?= (int)$selectedModule['id'] ?>">
                            <input type="text" value="<?= htmlspecialchars($selectedModule['label']) ?>" disabled>
                        </div>
                    <?php else: ?>
                        <div>
                            <label>Activity Type</label>
                            <select name="activity_type_id" required>
                                <?php foreach ($activityTypes as $id => $name): ?>
                                    <option value="<?= (int)$id ?>" <?= ((int)($old['activity_type_id'] ?? 0) === (int)$id) ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <?php $moduleId = (int)($selectedModule['id'] ?? 0); ?>

                    <div>
                        <label>Title<?= $moduleId === 6 ? ' <span class="muted text-xs">(auto-filled from the faculty member)</span>' : '' ?></label>
                        <input type="text" name="title" id="activityTitle" placeholder="<?= $moduleId === 6 ? 'Teaching Evaluation — faculty name' : 'Example: Undergraduate Lectures, Semester I' ?>" <?= $moduleId === 6 ? '' : 'required' ?> value="<?= htmlspecialchars($old['title'] ?? '') ?>">
                    </div>

                    <div>
                        <label>Description<?= $moduleId === 6 ? ' <span class="muted text-xs">(optional)</span>' : '' ?></label>
                        <textarea name="description" id="activityDescription" rows="7" placeholder="<?= $moduleId === 6 ? 'Auto-generated from the selected faculty member. You can edit it.' : 'Summarize scope, outcomes, dates, and impact.' ?>" <?= $moduleId === 6 ? '' : 'required' ?>><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
                    </div>

                    <?php if ($moduleId === 6): ?>
                    <div class="card form-card">
                        <h4 class="form-card-title">Appendix A: Evaluation of Teaching by Students</h4>
                        <p class="muted form-card-desc">Compiled by the Secretariat from LOGSIS. Ratings on a 1–5 scale. Average of Fall (current year) + Spring (last year). Max 2 pts, weight 40%.</p>

                        <div class="appendix-section">
                            <h4 class="appendix-section-title">Faculty Member</h4>
                            <label>Faculty member this evaluation belongs to *</label>
                            <select name="subject_user_id" id="appendixASubject" required>
                                <option value="">Select faculty member...</option>
                                <?php foreach (($facultyOptions ?? []) as $member): ?>
                                    <option value="<?= (int)$member['id'] ?>"
                                            data-name="<?= htmlspecialchars((string)$member['full_name']) ?>"
                                            data-designation="<?= htmlspecialchars((string)($member['designation'] ?? '')) ?>"
                                            <?= (int)($subjectUserId ?? 0) === (int)$member['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($member['full_name'] . (!empty($member['designation']) ? ' — ' . $member['designation'] : '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="muted text-xs" style="margin-top:6px;">Each faculty member is copied from LOGSIS separately. This record is compiled by <?= htmlspecialchars($enteredByName ?? 'the Secretariat') ?> and submitted to the Chairperson — it is never visible on the faculty member's own dashboard.</p>
                        </div>

                        <div class="appendix-section">
                            <h4 class="appendix-section-title">Fall Semester — Current Year</h4>
                            <div class="row">
                                <div class="col"><label>University</label><input type="number" name="fall_university" step="0.01" min="0" max="5" placeholder="e.g. 4.5" value="<?= htmlspecialchars($old['fall_university'] ?? '') ?>"></div>
                                <div class="col"><label>College</label><input type="number" name="fall_college" step="0.01" min="0" max="5" placeholder="e.g. 4.6" value="<?= htmlspecialchars($old['fall_college'] ?? '') ?>"></div>
                                <div class="col"><label>Department</label><input type="number" name="fall_department" step="0.01" min="0" max="5" placeholder="e.g. 4.7" value="<?= htmlspecialchars($old['fall_department'] ?? '') ?>"></div>
                                <div class="col"><label>Faculty *</label><input type="number" name="fall_rating" step="0.01" min="0" max="5" placeholder="e.g. 4.9" required value="<?= htmlspecialchars($old['fall_rating'] ?? '') ?>"></div>
                            </div>
                        </div>

                        <div class="appendix-section">
                            <h4 class="appendix-section-title">Spring Semester — Last Year</h4>
                            <div class="row">
                                <div class="col"><label>University</label><input type="number" name="spring_university" step="0.01" min="0" max="5" placeholder="e.g. 4.3" value="<?= htmlspecialchars($old['spring_university'] ?? '') ?>"></div>
                                <div class="col"><label>College</label><input type="number" name="spring_college" step="0.01" min="0" max="5" placeholder="e.g. 4.4" value="<?= htmlspecialchars($old['spring_college'] ?? '') ?>"></div>
                                <div class="col"><label>Department</label><input type="number" name="spring_department" step="0.01" min="0" max="5" placeholder="e.g. 4.5" value="<?= htmlspecialchars($old['spring_department'] ?? '') ?>"></div>
                                <div class="col"><label>Faculty *</label><input type="number" name="spring_rating" step="0.01" min="0" max="5" placeholder="e.g. 4.4" required value="<?= htmlspecialchars($old['spring_rating'] ?? '') ?>"></div>
                            </div>
                        </div>

                        <div class="appendix-avg">
                            <span class="appendix-avg-label">Average Rating (two semesters)</span>
                            <span class="appendix-avg-value" id="appendixA-avg">—</span>
                        </div>

                        <div class="appendix-section">
                            <h4 class="appendix-section-title">Other Academic Activities — Final Year Projects</h4>
                            <div class="row">
                                <div class="col"><label>Fall</label><input type="text" name="fyp_fall" placeholder="e.g. One final year project" value="<?= htmlspecialchars($old['fyp_fall'] ?? '') ?>"></div>
                                <div class="col"><label>Spring</label><input type="text" name="fyp_spring" placeholder="e.g. One final year project" value="<?= htmlspecialchars($old['fyp_spring'] ?? '') ?>"></div>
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

                            // Copying from LOGSIS is per faculty member: selecting the
                            // faculty fills the title/description the Chairperson will see.
                            var subject=document.getElementById('appendixASubject');
                            var title=document.getElementById('activityTitle');
                            var desc=document.getElementById('activityDescription');
                            if (subject && title) {
                                subject.addEventListener('change', function(){
                                    var opt = subject.options[subject.selectedIndex];
                                    var name = opt ? (opt.getAttribute('data-name') || '') : '';
                                    var desig = opt ? (opt.getAttribute('data-designation') || '') : '';
                                    if (name && !title.dataset.touched) {
                                        title.value = 'Teaching Evaluation — ' + name;
                                    }
                                    if (name && desc && !desc.dataset.touched) {
                                        desc.value = 'Student evaluation data for ' + name
                                            + (desig ? ' (' + desig + ')' : '')
                                            + ', compiled from LOGSIS by the Secretariat.';
                                    }
                                });
                                if (subject.value) { subject.dispatchEvent(new Event('change')); }
                                title.addEventListener('input', function(){ title.dataset.touched = '1'; });
                                if (desc) desc.addEventListener('input', function(){ desc.dataset.touched = '1'; });
                            }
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
                        $bMetricTable = static function (array $metrics) use ($old): void {
                            ?>
                            <table class="afar-mini-table">
                                <thead>
                                    <tr><th style="width:52%;"></th><th>Fall</th><th>Spring</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($metrics as $field => $label): ?>
                                    <tr>
                                        <th><?= htmlspecialchars($label) ?></th>
                                        <td><input type="text" name="<?= htmlspecialchars($field) ?>_fall" inputmode="numeric" placeholder="e.g. 11 or NA" value="<?= htmlspecialchars($old[$field . '_fall'] ?? '') ?>"></td>
                                        <td><input type="text" name="<?= htmlspecialchars($field) ?>_spring" inputmode="numeric" placeholder="e.g. 11 or NA" value="<?= htmlspecialchars($old[$field . '_spring'] ?? '') ?>"></td>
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
                            <?php $bMetricTable(['adv' => 'Number of students advised']); ?>
                        </div>

                        <div class="appendix-section">
                            <h4 class="appendix-section-title">Final Year Projects</h4>
                            <?php $bMetricTable(['fyp' => 'Number of final year projects']); ?>
                        </div>

                        <div class="appendix-section">
                            <h4 class="appendix-section-title">Course Projects</h4>
                            <?php $bMetricTable(['cp' => 'Number of course projects']); ?>
                        </div>

                        <div class="appendix-section">
                            <h4 class="appendix-section-title">Any other Academic Activity</h4>
                            <?php $bMetricTable([
                                'gl' => 'Guest Lectures',
                                'fv' => 'Field visits',
                                'other' => 'Others (specify)',
                            ]); ?>
                        </div>

                        <?php
                        // Guest-lecture evidence — one panel, Fall | Spring side by side
                        // (shared professional checklist; no files exist before saving).
                        $glTerms = [
                            'Fall' => [
                                'checked' => is_array($old['gl_evidence_fall'] ?? null) ? $old['gl_evidence_fall'] : [],
                                'existing' => [],
                                'activityId' => 0,
                            ],
                            'Spring' => [
                                'checked' => is_array($old['gl_evidence_spring'] ?? null) ? $old['gl_evidence_spring'] : [],
                                'existing' => [],
                                'activityId' => 0,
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
                                <input type="date" name="start_date" value="<?= htmlspecialchars($old['start_date'] ?? '') ?>">
                            </div>
                            <div class="col">
                                <label>End Date</label>
                                <input type="date" name="end_date" value="<?= htmlspecialchars($old['end_date'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col">
                                <label>Location / Venue</label>
                                <input type="text" name="location" placeholder="Department Lab, Lecture Hall, Community Site" value="<?= htmlspecialchars($old['location'] ?? '') ?>">
                            </div>
                            <div class="col">
                                <label>Total Hours / Sessions</label>
                                <input type="text" name="hours" placeholder="Example: 40 hours or 12 sessions" value="<?= htmlspecialchars($old['hours'] ?? '') ?>">
                            </div>
                        </div>
                        <div>
                            <label>Beneficiaries / Participants</label>
                            <input type="text" name="beneficiaries" placeholder="Example: 120 MBBS students" value="<?= htmlspecialchars($old['beneficiaries'] ?? '') ?>">
                        </div>
                        <div>
                            <label>Outcome Summary</label>
                            <textarea name="outcomes" rows="4" placeholder="State measurable output, deliverables, or impact evidence."><?= htmlspecialchars($old['outcomes'] ?? '') ?></textarea>
                        </div>
                        <div>
                            <label>Evidence Checklist</label>
                            <div class="inline-form" style="gap: 14px; margin-top: 6px;">
                                <label><input type="checkbox" name="evidence[]" value="Attendance Sheet"> Attendance Sheet</label>
                                <label><input type="checkbox" name="evidence[]" value="Official Report"> Official Report</label>
                                <label><input type="checkbox" name="evidence[]" value="Photographic Evidence"> Photos</label>
                                <label><input type="checkbox" name="evidence[]" value="Publication/Certificate"> Publication/Certificate</label>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label>Attachment (max 5MB)</label>
                        <input type="file" name="attachment">
                    </div>

                    <div class="form-actions-bar">
                        <p class="form-actions-note">
                            <strong>Save Draft</strong> keeps this record private to you and editable.
                            <strong>Submit</strong> sends it to your Chairperson (HODiv) with your name and designation.
                        </p>
                        <button class="btn ghost" type="submit">Save Draft</button>
                        <button class="btn" type="submit" name="submit_for_review" value="1">Save &amp; Submit for Review</button>
                        <a class="btn ghost" href="<?= htmlspecialchars(url('/activities')) ?>">Cancel</a>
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
            <?php endif; ?>
        </div>
    </div>
</div>
