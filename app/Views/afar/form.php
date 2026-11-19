<?php
/** @var array|null $computed */

$c = $computed;
$entry = $c['entry'] ?? null;
$s1 = $c['section1'] ?? null;
$s2 = $c['section2'] ?? null;
$s3 = $c['section3'] ?? null;

$statusLabels = [
    'draft' => 'Draft',
    'submitted' => 'Submitted',
    'hod_approved' => 'Chairperson Verified',
    'admin_approved' => 'Final Approved',
    'rejected' => 'Revision Requested',
];

$fmt = static function ($value, int $dp = 2): string {
    if ($value === null || $value === '') {
        return '—';
    }
    return rtrim(rtrim(number_format((float)$value, $dp, '.', ''), '0'), '.');
};

$weightLabels = ['40% / 60%', '50% / 20%', '10% / 20%'];

// The Word form prints the standard weight first and the instructor/lecturer
// alternative in parentheses with the asterisk: "40%    (60%)*".
$standardWeights = [40, 50, 10];
$instructorWeights = [60, 20, 20];
$weightCell = static function (float $applied, int $index) use ($standardWeights, $instructorWeights): string {
    $standard = $standardWeights[$index];
    $instructor = $instructorWeights[$index];
    $appliedPct = (int)round($applied * 100);
    $usingInstructor = $appliedPct === $instructor && $instructor !== $standard;

    $standardHtml = $usingInstructor
        ? $standard . '%'
        : '<strong>' . $standard . '%</strong>';
    $instructorHtml = $usingInstructor
        ? '<strong>(' . $instructor . '%)*</strong>'
        : '(' . $instructor . '%)*';

    return $standardHtml . ' &nbsp; ' . $instructorHtml;
};
?>
<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <a href="<?= htmlspecialchars(url('/afar/summary')) ?>">AFAR Summary Sheet</a>
    <span class="bc-sep">/</span>
    <span class="bc-current"><?= htmlspecialchars($faculty['full_name']) ?></span>
</div>

<div class="page-hero">
    <span class="page-kicker">Annual Faculty Activities Report</span>
    <h1 class="hero-title">AFAR &mdash; <?= htmlspecialchars($faculty['full_name']) ?></h1>
    <p class="hero-text">
        The electronic version of the university AFAR form. Section I&ndash;III and the final rating are derived live
        from <?= htmlspecialchars($yearName !== '' ? $yearName : 'the selected academic year') ?>&rsquo;s appendix submissions;
        the Chairperson enters only the fields no appendix covers.
    </p>

    <div class="kpi-strip">
        <div class="kpi-chip kpi-accent">Section I <strong><?= $s1 !== null ? $fmt($s1['value']) : '—' ?></strong></div>
        <div class="kpi-chip">Section II <strong><?= $s2 !== null ? $fmt($s2['value']) : '—' ?></strong></div>
        <div class="kpi-chip">Section III <strong><?= $s3 !== null ? $fmt($s3['value']) : '—' ?></strong></div>
        <div class="kpi-chip">AFAR Score <strong><?= $c !== null ? $fmt($c['afar_score']) : '—' ?></strong></div>
        <div class="kpi-chip">Appendices Ready
            <strong><?= $c !== null ? (int)$c['ready_count'] . '/' . (int)$c['required_count'] : '0/6' ?></strong>
        </div>
    </div>

    <div class="hero-actions">
        <form method="GET" action="<?= htmlspecialchars(url('/afar/' . (int)$faculty['id'])) ?>" class="flex-center">
            <label class="label-sm" for="afar-year">Academic Year</label>
            <select id="afar-year" name="academic_year_id" onchange="this.form.submit()">
                <?php foreach ($years as $year): ?>
                    <option value="<?= (int)$year['id'] ?>" <?= (int)$year['id'] === $yearId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($year['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <div class="flex-center">
            <label class="label-sm" for="afar-faculty">Faculty</label>
            <select id="afar-faculty" onchange="if(this.value){location.href=this.value;}">
                <option value="">Select faculty...</option>
                <?php foreach ($facultyList as $member): ?>
                    <option value="<?= htmlspecialchars(url('/afar/' . (int)$member['id']) . '?academic_year_id=' . $yearId) ?>"
                        <?= (int)$member['id'] === (int)$faculty['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($member['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<form method="POST" action="<?= htmlspecialchars(url('/afar/' . (int)$faculty['id'] . '/update')) ?>" class="stack">
    <?= csrf_field() ?>

    <div class="card">
        <div class="section-title">
            <div>
                <h3>Personal Information</h3>
                <p class="muted text-sm">ID No. is the number on the staff ID card. Age is filled in by HR.</p>
            </div>
        </div>
        <div class="afar-info-grid">
            <div class="afar-info-field">
                <span class="afar-info-label">Faculty Name</span>
                <span class="afar-info-value"><?= htmlspecialchars($faculty['full_name']) ?></span>
            </div>
            <div class="afar-info-field">
                <label class="afar-info-label" for="employee_no">ID No. *</label>
                <input id="employee_no" name="employee_no" type="text" maxlength="50"
                       value="<?= htmlspecialchars((string)($entry['employee_no'] ?? '')) ?>"
                       placeholder="Staff ID card number" <?= $canEditProfile ? '' : 'disabled' ?>>
            </div>
            <div class="afar-info-field">
                <label class="afar-info-label" for="academic_rank">Academic Rank</label>
                <select id="academic_rank" name="academic_rank" <?= $canEditProfile ? '' : 'disabled' ?>>
                    <option value="">—</option>
                    <?php foreach ($rankAbbreviations as $abbr => $label): ?>
                        <option value="<?= htmlspecialchars($abbr) ?>"
                            <?= ($entry['academic_rank'] ?? '') === $abbr ? 'selected' : '' ?>>
                            <?= htmlspecialchars($abbr) ?> &mdash; <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="afar-info-hint">Prefilled from the job designation: <?= htmlspecialchars($c['rank_label'] ?? (string)$faculty['designation']) ?></p>
            </div>
            <div class="afar-info-field">
                <label class="afar-info-label" for="age">Age</label>
                <input id="age" name="age" type="number" min="18" max="99"
                       value="<?= ($entry['age'] ?? null) !== null ? (int)$entry['age'] : '' ?>"
                       <?= $canEditProfile ? '' : 'disabled' ?>>
            </div>
            <div class="afar-info-field">
                <label class="afar-info-label" for="date_of_joining">Date of Joining DU</label>
                <input id="date_of_joining" name="date_of_joining" type="text" maxlength="60"
                       value="<?= htmlspecialchars((string)($entry['date_of_joining'] ?? '')) ?>"
                       placeholder="e.g. August 12, 2025" <?= $canEditProfile ? '' : 'disabled' ?>>
            </div>
            <div class="afar-info-field">
                <label class="afar-info-label" for="contract_duration">Contract Duration</label>
                <input id="contract_duration" name="contract_duration" type="text" maxlength="50"
                       value="<?= htmlspecialchars((string)($entry['contract_duration'] ?? '')) ?>"
                       placeholder="e.g. 2 years" <?= $canEditProfile ? '' : 'disabled' ?>>
            </div>
            <div class="afar-info-field">
                <span class="afar-info-label">College</span>
                <span class="afar-info-value">College of Medicine</span>
            </div>
            <div class="afar-info-field">
                <span class="afar-info-label">Department</span>
                <span class="afar-info-value"><?= htmlspecialchars((string)($department['name'] ?? '')) ?></span>
            </div>
        </div>
        <p class="afar-info-foot">* ID No. as given in Staff ID Card.</p>
    </div>

    <div class="card note-panel">
        <h3 class="mb-1">Instructions</h3>
        <ul class="appendix-notes-list">
            <li>Complete each section of this &lsquo;Annual Faculty Activities Report&rsquo; (AFAR) including appendices. If you have any questions, please consult the Chairperson of the Department or College Dean or QA Director.</li>
            <li>Fill in the information electronically and submit the completed report in hard copy and soft copy to the Chairperson of the Department no later than the last week of April.</li>
            <li>Attach teaching schedules for both semesters (Fall &amp; Spring of the current Academic Year).</li>
            <li>Attach additional evidences wherever appropriate.</li>
            <li>Read all the guidelines carefully before filling the form.</li>
        </ul>
    </div>

    <div class="card">
        <div class="section-title">
            <div>
                <h3>Performance Appraisal Criteria</h3>
                <p class="muted text-sm">Scores are read straight from the appendix records &mdash; nothing on this page re-enters them.</p>
            </div>
        </div>

        <h4 class="afar-section-head">Section I &ndash; Teaching &amp; Learning and Allied Activities</h4>
        <div class="table-wrap table-glow">
            <div class="table-scroll">
                <table class="afar-criteria-table">
                    <thead>
                        <tr>
                            <th>Criteria</th>
                            <th class="num-cell">Actual Rating</th>
                            <th class="num-cell">Weight</th>
                            <th class="num-cell">Weighted Rating ***</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($s1 === null): ?>
                            <tr><td colspan="4"><div class="empty-state">Select an academic year first.</div></td></tr>
                        <?php else: ?>
                            <?php foreach ($s1['rows'] as $row): ?>
                                <tr class="<?= $row['present'] ? '' : 'afar-row-pending' ?>">
                                    <td>
                                        <?= $row['label'] ?>
                                        <span class="afar-done-by"><?= htmlspecialchars($row['done_by']) ?></span>
                                    </td>
                                    <td class="num-cell">
                                        <?php if ($row['key'] === 'chair_teaching_rating'): ?>
                                            <input class="afar-rating-input" type="number" name="chair_teaching_rating"
                                                   min="0" max="5" step="0.01" placeholder="0–5"
                                                   value="<?= $row['value'] !== null ? htmlspecialchars(rtrim(rtrim(number_format((float)$row['value'], 2, '.', ''), '0'), '.')) : '' ?>"
                                                   <?= $canEditChair ? '' : 'disabled' ?>>
                                        <?php elseif ($row['key'] === 'chair_allied_rating'): ?>
                                            <input class="afar-rating-input" type="number" name="chair_allied_rating"
                                                   min="0" max="5" step="0.01" placeholder="0–5"
                                                   value="<?= $row['value'] !== null ? htmlspecialchars(rtrim(rtrim(number_format((float)$row['value'], 2, '.', ''), '0'), '.')) : '' ?>"
                                                   <?= $canEditChair ? '' : 'disabled' ?>>
                                        <?php else: ?>
                                            <?= $fmt($row['value']) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="num-cell"><?= (int)round($row['weight'] * 100) ?>%</td>
                                    <td class="num-cell"><?= $fmt($row['weighted']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="afar-total-row">
                                <td>
                                    Combined Rating for Teaching &amp; Learning ** (out of 5)
                                    <?php if ($s1['adjusted']): ?>
                                        <span class="afar-badge">Adjusted: actual &times; 100% / <?= number_format($s1['weight_sum'] * 100, 0) ?>%</span>
                                    <?php endif; ?>
                                </td>
                                <td class="num-cell"><?= $fmt($s1['weighted_sum']) ?><?php if ($s1['adjusted']): ?> <span class="afar-arrow">&rarr;</span> <strong><?= $fmt($s1['value']) ?></strong><?php endif; ?></td>
                                <td class="num-cell"><?= number_format($s1['weight_sum'] * 100, 0) ?>%</td>
                                <td class="num-cell"><strong><?= $fmt($s1['value']) ?></strong></td>
                            </tr>
                            <?php if (!empty($s1['missing'])): ?>
                                <tr>
                                    <td colspan="4" class="afar-missing">
                                        Waiting on: <?= htmlspecialchars(implode(', ', $s1['missing'])) ?>.
                                        The rating is normalised over the components received so far.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <ul class="appendix-notes-list mt-1">
            <li>* To be completed by Faculty</li>
            <li>** To be completed by the Chairperson of the Department</li>
            <li>*** Weighted Rating = Actual rating &times; Weight</li>
            <li># Adjusted score (Actual score &times; 100% / 80%) is applied when Appendix A is not available</li>
        </ul>

        <h4 class="afar-section-head">Section II &ndash; Research &amp; Scholarly Activities</h4>
        <div class="table-wrap table-glow">
            <div class="table-scroll">
                <table class="afar-criteria-table">
                    <thead>
                        <tr>
                            <th>Groups</th>
                            <th class="num-cell">Original Score (A)</th>
                            <th class="num-cell">Group Cap (B)</th>
                            <th class="num-cell">Modified Score (Min of A &amp; B)</th>
                            <th class="num-cell">Combined Cap</th>
                            <th class="num-cell">Final Capped Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($s2 === null): ?>
                            <tr><td colspan="6"><div class="empty-state">Select an academic year first.</div></td></tr>
                        <?php else: ?>
                            <tr>
                                <td>Group 1 <span class="afar-sub">G1-MR <?= $fmt($s2['g1_mr']) ?> + G1-AP <?= $fmt($s2['g1_ap']) ?></span></td>
                                <td class="num-cell"><?= $fmt($s2['g1']) ?></td>
                                <td class="num-cell">5</td>
                                <td class="num-cell"><?= $fmt($s2['caps']['g1']) ?></td>
                                <td class="num-cell">NA</td>
                                <td class="num-cell"><strong><?= $fmt($s2['caps']['g1']) ?></strong></td>
                            </tr>
                            <tr>
                                <td>Group 2</td>
                                <td class="num-cell"><?= $fmt($s2['g2']) ?></td>
                                <td class="num-cell">3</td>
                                <td class="num-cell"><?= $fmt($s2['caps']['g2']) ?></td>
                                <td class="num-cell" rowspan="3">Max Cap of 3 on Groups 2 + 3 + 4 together</td>
                                <td class="num-cell" rowspan="3"><strong><?= $fmt($s2['caps']['groups234']) ?></strong></td>
                            </tr>
                            <tr>
                                <td>Group 3</td>
                                <td class="num-cell"><?= $fmt($s2['g3']) ?></td>
                                <td class="num-cell">2</td>
                                <td class="num-cell"><?= $fmt($s2['caps']['g3']) ?></td>
                            </tr>
                            <tr>
                                <td>Group 4</td>
                                <td class="num-cell"><?= $fmt($s2['g4']) ?></td>
                                <td class="num-cell">1</td>
                                <td class="num-cell"><?= $fmt($s2['caps']['g4']) ?></td>
                            </tr>
                            <tr class="afar-total-row">
                                <td>Total Score of Groups 2, 3 &amp; 4</td>
                                <td class="num-cell"><?= $fmt($s2['g2'] + $s2['g3'] + $s2['g4']) ?></td>
                                <td colspan="4"></td>
                            </tr>
                            <tr class="afar-total-row">
                                <td>Total Score of Groups 1, 2, 3 &amp; 4</td>
                                <td class="num-cell"><?= $fmt($s2['raw_total']) ?></td>
                                <td colspan="4"></td>
                            </tr>
                            <tr class="afar-total-row">
                                <td>Final Score in Research and Consultancy Subject to a Max Cap of 5</td>
                                <td class="num-cell" colspan="5"><strong><?= $fmt($s2['value']) ?></strong></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <h4 class="afar-section-head">Section III &ndash; University &amp; Community Service</h4>
        <div class="table-wrap table-glow">
            <div class="table-scroll">
                <table class="afar-criteria-table">
                    <thead>
                        <tr>
                            <th>Groups</th>
                            <th class="num-cell">Original Score (A)</th>
                            <th class="num-cell">Group Cap (B)</th>
                            <th class="num-cell">Modified Score (Min of A &amp; B)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($s3 === null): ?>
                            <tr><td colspan="4"><div class="empty-state">Select an academic year first.</div></td></tr>
                        <?php else: ?>
                            <tr>
                                <td>Group 1 &ndash; University Services</td>
                                <td class="num-cell"><?= $fmt($s3['university']) ?></td>
                                <td class="num-cell">4</td>
                                <td class="num-cell"><?= $fmt($s3['university'] !== null ? min($s3['university'], 4) : null) ?></td>
                            </tr>
                            <tr>
                                <td>Group 2 &ndash; Community Services</td>
                                <td class="num-cell"><?= $fmt($s3['community']) ?></td>
                                <td class="num-cell">4</td>
                                <td class="num-cell"><?= $fmt($s3['community'] !== null ? min($s3['community'], 4) : null) ?></td>
                            </tr>
                            <tr class="afar-total-row">
                                <td>Total Score of Groups 1 and 2</td>
                                <td class="num-cell"><?= $fmt($s3['raw_total']) ?></td>
                                <td colspan="2"></td>
                            </tr>
                            <tr class="afar-total-row">
                                <td>Final Score in University and Community Services Subject to a Max Cap of 5</td>
                                <td class="num-cell" colspan="3"><strong><?= $fmt($s3['value']) ?></strong></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="section-title">
            <div>
                <h3>Performance Appraisal Form</h3>
                <p class="muted text-sm">Overall rating of the faculty for <?= htmlspecialchars($yearName) ?>.</p>
            </div>
        </div>

        <div class="table-wrap table-glow">
            <div class="table-scroll">
                <table class="afar-criteria-table">
                    <thead>
                        <tr>
                            <th>Section</th>
                            <th class="num-cell">Actual Rating</th>
                            <th class="num-cell">Weight</th>
                            <th class="num-cell">Weighted Rating **</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($c === null): ?>
                            <tr><td colspan="4"><div class="empty-state">Select an academic year first.</div></td></tr>
                        <?php else: ?>
                            <tr>
                                <td>Teaching &amp; Learning (Refer to section I)</td>
                                <td class="num-cell"><?= $fmt($s1['value']) ?></td>
                                <td class="num-cell"><?= $weightCell($c['weights'][0], 0) ?></td>
                                <td class="num-cell"><?= $fmt($c['weights'][0] * $s1['value']) ?></td>
                            </tr>
                            <tr>
                                <td>Research &amp; Scholarly Activities (Refer to section II)</td>
                                <td class="num-cell"><?= $fmt($s2['value']) ?></td>
                                <td class="num-cell"><?= $weightCell($c['weights'][1], 1) ?></td>
                                <td class="num-cell"><?= $fmt($c['weights'][1] * $s2['value']) ?></td>
                            </tr>
                            <tr>
                                <td>University &amp; Community Services (Refer to section III)</td>
                                <td class="num-cell"><?= $fmt($s3['value']) ?></td>
                                <td class="num-cell"><?= $weightCell($c['weights'][2], 2) ?></td>
                                <td class="num-cell"><?= $fmt($c['weights'][2] * $s3['value']) ?></td>
                            </tr>
                            <tr class="afar-total-row">
                                <td>Final Rating * (out of 5)</td>
                                <td class="num-cell" colspan="3"><strong class="afar-final"><?= $fmt($c['afar_score']) ?></strong></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <p class="afar-info-foot">
            * This weight will be applicable for faculty members at the level of instructor/lecturer in colleges
            (currently applying <?= htmlspecialchars($c['rank'] ?? '—') ?> &rarr; <?= (int)round(($c['weights'][0] ?? 0.4) * 100) ?>/<?= (int)round(($c['weights'][1] ?? 0.5) * 100) ?>/<?= (int)round(($c['weights'][2] ?? 0.1) * 100) ?>).
            <br>** To be completed by the Chairperson of the Department based on AFAR submitted by the Faculty.
        </p>
    </div>

    <div class="card">
        <div class="section-title">
            <div>
                <h3>Comments &amp; Recommendation</h3>
                <p class="muted text-sm">The Chairperson of the Department and the College Dean must put their comments/recommendation.</p>
            </div>
        </div>

        <div class="afar-comment-grid">
            <div class="afar-comment-box">
                <label for="faculty_comment">Comments of the Faculty Member</label>
                <textarea id="faculty_comment" name="faculty_comment" rows="6"
                          placeholder="Recorded from the AFAR submitted by the faculty member."
                          <?= $canEditChair ? '' : 'disabled' ?>><?= htmlspecialchars((string)($entry['faculty_comment'] ?? '')) ?></textarea>
                <div class="afar-sign-row">
                    <span>Signature: &ndash;</span>
                    <span>Date: &ndash;</span>
                </div>
            </div>

            <div class="afar-comment-box">
                <label for="chair_comment">Comments of the Chairperson of the Department</label>
                <textarea id="chair_comment" name="chair_comment" rows="6"
                          placeholder="Chairperson's assessment of the faculty member's performance."
                          <?= $canEditChair ? '' : 'disabled' ?>><?= htmlspecialchars((string)($entry['chair_comment'] ?? '')) ?></textarea>
                <div class="afar-sign-row">
                    <span>Signature: &ndash;</span>
                    <span>Date: &ndash;</span>
                </div>
            </div>

            <div class="afar-comment-box">
                <span class="afar-comment-label">Recommendation of the College Dean</span>
                <div class="afar-reco-list" role="radiogroup" aria-label="Recommendation of the College Dean">
                    <label class="afar-reco-option">
                        <input type="radio" name="dean_recommendation" value="<?= htmlspecialchars($recommendations[0]) ?>"
                            <?= ($entry['dean_recommendation'] ?? '') === $recommendations[0] ? 'checked' : '' ?>
                            <?= $canEditDean ? '' : 'disabled' ?>>
                        <?= htmlspecialchars($recommendations[0]) ?>
                    </label>
                    <label class="afar-reco-option">
                        <input type="radio" name="dean_recommendation" value="<?= htmlspecialchars($recommendations[1]) ?>"
                            <?= ($entry['dean_recommendation'] ?? '') === $recommendations[1] ? 'checked' : '' ?>
                            <?= $canEditDean ? '' : 'disabled' ?>>
                        <?= htmlspecialchars($recommendations[1]) ?>
                    </label>
                    <label class="afar-reco-option">
                        <input type="radio" name="dean_recommendation" value="<?= htmlspecialchars($recommendations[2]) ?>"
                            <?= ($entry['dean_recommendation'] ?? '') === $recommendations[2] ? 'checked' : '' ?>
                            <?= $canEditDean ? '' : 'disabled' ?>>
                        <?= htmlspecialchars($recommendations[2]) ?>
                    </label>
                    <label class="afar-reco-option">
                        <input type="radio" name="dean_recommendation" value="<?= htmlspecialchars($recommendations[3]) ?>"
                            <?= ($entry['dean_recommendation'] ?? '') === $recommendations[3] ? 'checked' : '' ?>
                            <?= $canEditDean ? '' : 'disabled' ?>>
                        <?= htmlspecialchars($recommendations[3]) ?>
                    </label>
                </div>
                <div class="afar-sign-row">
                    <span>Signature: &ndash;</span>
                    <span>Date: &ndash;</span>
                </div>
            </div>
        </div>

        <?php if ($canEditChair || $canEditDean || $canEditProfile): ?>
            <div class="afar-form-actions">
                <button class="btn" type="submit">
                    <span class="ms-icon sm" aria-hidden="true">save</span>
                    Save AFAR Form
                </button>
                <a class="btn ghost" href="<?= htmlspecialchars(url('/afar/summary')) ?>">Back to Summary Sheet</a>
            </div>
        <?php else: ?>
            <div class="afar-form-actions">
                <p class="muted text-sm">Your role has read-only access to this AFAR form.</p>
                <a class="btn ghost" href="<?= htmlspecialchars(url('/afar/summary')) ?>">Back to Summary Sheet</a>
            </div>
        <?php endif; ?>
    </div>
</form>

<div class="card">
    <div class="section-title">
        <div>
            <h3>Appendix Sources</h3>
            <p class="muted text-sm">Every number above is read from these records. Scores count once the Chairperson has verified them or the Admin/Dean has given final approval.</p>
        </div>
    </div>
    <div class="afar-source-grid">
        <?php foreach (($c['appendices'] ?? []) as $typeId => $source): ?>
            <?php
                $latest = $source['latest'];
                $scoring = $source['scoring'];
                $status = (string)($latest['status'] ?? '');
                $score = null;
                if ($scoring !== null) {
                    $details = $source['details'];
                    $score = match ((int)$typeId) {
                        6 => $details['Average Rating'] ?? null,
                        8 => $details['Grand Total'] ?? null,
                        9 => $details['Final Rating'] ?? null,
                        10 => $details['Mean Rating'] ?? null,
                        11 => $details['Peer Mean Rating'] ?? $details['Mean Rating'] ?? null,
                        12 => $details['Final Score'] ?? null,
                        default => null,
                    };
                }
            ?>
            <div class="afar-source-card">
                <div class="afar-source-head">
                    <strong><?= $source['letter'] ?></strong>
                    <?php if ($status !== ''): ?>
                        <span class="status-pill status-<?= htmlspecialchars($status) ?>">
                            <?= htmlspecialchars($statusLabels[$status] ?? ucfirst($status)) ?>
                        </span>
                    <?php else: ?>
                        <span class="status-pill status-draft">Not submitted</span>
                    <?php endif; ?>
                </div>
                <p class="afar-source-label"><?= $source['label'] ?></p>
                <div class="afar-source-score">
                    <?= $scoring !== null ? $fmt($score) : '<span class="muted">—</span>' ?>
                </div>
                <?php if ($scoring === null && $latest !== null): ?>
                    <p class="afar-source-note">Not counted yet &mdash; status is <?= htmlspecialchars($statusLabels[$status] ?? $status) ?>.</p>
                <?php elseif ($latest === null): ?>
                    <p class="afar-source-note">No record for <?= htmlspecialchars($yearName !== '' ? $yearName : 'this year') ?>.</p>
                <?php else: ?>
                    <p class="afar-source-note">Counted toward the AFAR score.</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
