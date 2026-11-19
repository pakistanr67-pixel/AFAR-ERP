<?php
$fmt = static function ($value, int $dp = 2): string {
    if ($value === null || $value === '') {
        return '—';
    }
    return rtrim(rtrim(number_format((float)$value, $dp, '.', ''), '0'), '.');
};

$columnCount = 18;
$sheet = ($sheet ?? 'department') === 'combined' ? 'combined' : 'department';
$departmentId = (int)($departmentId ?? 0);
$departments = $departments ?? [];
$scopeLabel = $scopeLabel ?? 'All Departments';

// Every URL (tabs, exports, save-redirect) carries the reporting year AND the
// active department filter, so switching sheet or downloading never loses it.
$withState = static function (array $params) use ($yearId, $departmentId): string {
    if ($yearId > 0) {
        $params['academic_year_id'] = $yearId;
    }
    if ($departmentId > 0) {
        $params['department_id'] = $departmentId;
    }
    return '?' . http_build_query($params);
};
$tabUrl = static function (string $name) use ($withState): string {
    return url('/afar/summary') . $withState(['sheet' => $name]);
};
$exportUrl = static function (string $kind) use ($withState, $sheet): string {
    return url('/afar/export/' . $kind) . $withState(['sheet' => $sheet]);
};

// Faculty Awards are recommendations derived from the highest section score.
// The college workbook shows them on the combined sheet only.
$awards = [
    'Best Teacher of the Year' => ['field' => 'section1', 'winner' => null],
    'Best Research Scholar of the Year' => ['field' => 'section2', 'winner' => null],
    'Best Community Server of the Year' => ['field' => 'section3', 'winner' => null],
];
foreach ($groups as $group) {
    foreach ($group['rows'] as $row) {
        foreach (array_keys($awards) as $key) {
            $field = $awards[$key]['field'];
            $current = $awards[$key]['winner'];
            if ((float)$row[$field] <= 0) {
                continue;
            }
            if ($current === null || (float)$row[$field] > (float)$current[$field]) {
                $awards[$key]['winner'] = $row;
            }
        }
    }
}

/**
 * The two header rows of the college template: group bands
 * (No. / Details of Faculty Member / AFAR Summary / Research Score Breakdown)
 * over the 18 column captions. Used identically by both sheets.
 */
$renderHead = static function () use ($columnCount): void {
    ?>
    <thead>
        <tr>
            <th rowspan="2" class="num-cell">No.</th>
            <th colspan="4" class="afar-group-head">Details of Faculty Member</th>
            <th colspan="4" class="afar-group-head">AFAR Summary</th>
            <th colspan="6" class="afar-group-head">Research Score Breakdown</th>
            <th rowspan="2" class="num-cell">AFAR Score of last Academic Year</th>
            <th rowspan="2">Contract Duration</th>
            <th rowspan="2">Recommendation of the Committee</th>
        </tr>
        <tr>
            <th>Employee No.</th>
            <th>Name of Faculty</th>
            <th class="num-cell">Age*</th>
            <th>Academic Rank</th>
            <th class="num-cell">Section I &ndash; Teaching &amp; Learning*</th>
            <th class="num-cell">Section II &ndash; Research &amp; Scholarly Activities*</th>
            <th class="num-cell">Section III &ndash; University &amp; Community Services*</th>
            <th class="num-cell">AFAR Score out of 5**</th>
            <th class="num-cell">G1 &ndash; Mandatory Requirement</th>
            <th class="num-cell">G1 &ndash; Additional Paper</th>
            <th class="num-cell">G2</th>
            <th class="num-cell">G3</th>
            <th class="num-cell">G4</th>
            <th class="num-cell">Total Points for Section II</th>
        </tr>
    </thead>
    <?php
};

/**
 * The hidden per-row POST forms the inline profile editors submit to.
 */
$renderRowForms = static function () use ($groups, $canEditProfile, $yearId, $sheet, $departmentId): void {
    if (!$canEditProfile) {
        return;
    }
    foreach ($groups as $group) {
        foreach ($group['rows'] as $row): ?>
            <form id="afar-row-<?= (int)$row['user_id'] ?>" method="POST"
                  action="<?= htmlspecialchars(url('/afar/summary/update')) ?>" hidden>
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" value="<?= (int)$row['user_id'] ?>">
                <input type="hidden" name="academic_year_id" value="<?= (int)$yearId ?>">
                <input type="hidden" name="sheet" value="<?= $sheet ?>">
                <input type="hidden" name="department_id" value="<?= $departmentId ?>">
            </form>
        <?php endforeach;
    }
};
?>
<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">AFAR Summary Sheet</span>
</div>

<div class="page-hero">
    <span class="page-kicker">Annual Faculty Appraisal Summary Sheet</span>
    <h1 class="hero-title">AFAR Summary Sheet <?= $yearName !== '' ? '&mdash; AY ' . htmlspecialchars($yearName) : '' ?></h1>
    <p class="hero-text">
        Every score and remark on this sheet is copied from the appendix forms and the AFAR form page of each faculty
        member. Nothing here is typed twice. Pick a year and a department below &mdash; the sheet and both downloads
        always follow your selection.
    </p>

    <div class="kpi-strip">
        <div class="kpi-chip kpi-accent">Faculty <strong><?= (int)$totalRows ?></strong></div>
        <div class="kpi-chip">AFAR Forms Complete <strong><?= (int)$completedRows ?>/<?= (int)$totalRows ?></strong></div>
        <div class="kpi-chip">Reporting Year <strong><?= $yearName !== '' ? htmlspecialchars($yearName) : 'None Selected' ?></strong></div>
        <div class="kpi-chip">Scope <strong><?= htmlspecialchars($scopeLabel) ?></strong></div>
    </div>

    <form method="GET" action="<?= htmlspecialchars(url('/afar/summary')) ?>" class="afar-filter-bar">
        <input type="hidden" name="sheet" value="<?= $sheet ?>">
        <div class="afar-filter-field">
            <label for="afar-year">Academic Year</label>
            <select id="afar-year" name="academic_year_id" onchange="this.form.submit()">
                <?php foreach ($years as $year): ?>
                    <option value="<?= (int)$year['id'] ?>" <?= (int)$year['id'] === $yearId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($year['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="afar-filter-field grow">
            <label for="afar-department">Department</label>
            <select id="afar-department" name="department_id" onchange="this.form.submit()">
                <option value="0" <?= $departmentId === 0 ? 'selected' : '' ?>>All Departments</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= (int)$dept['id'] ?>" <?= $departmentId === (int)$dept['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dept['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="afar-filter-actions">
            <button class="btn ghost" type="submit">
                <span class="ms-icon sm" aria-hidden="true">refresh</span> Apply
            </button>
        </div>
        <p class="afar-filter-hint">
            <span class="ms-icon sm" aria-hidden="true">info</span>
            Applies to this sheet and to both the PDF and Excel downloads.
        </p>
    </form>
</div>

<?php if ($yearId <= 0): ?>
    <div class="card"><div class="empty-state-lg empty-state">Select an academic year to load the summary sheet.</div></div>
<?php elseif (empty($groups)): ?>
    <div class="card">
        <div class="empty-state-lg empty-state">
            <?php if ($departmentId > 0): ?>
                No active faculty members found in <strong><?= htmlspecialchars($scopeLabel) ?></strong>.
                <div class="mt-2">
                    <?php $clearParams = ['sheet' => $sheet]; ?>
                    <?php if ($yearId > 0) { $clearParams['academic_year_id'] = $yearId; } ?>
                    <a class="btn ghost sm" href="<?= htmlspecialchars(url('/afar/summary') . '?' . http_build_query($clearParams)) ?>">
                        Show all departments
                    </a>
                </div>
            <?php else: ?>
                No active faculty members found.
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>

<div class="afar-sheet-bar">
    <div class="tab-nav" role="tablist" aria-label="AFAR summary sheets">
        <a class="tab-link <?= $sheet === 'department' ? 'active' : '' ?>" role="tab"
           aria-selected="<?= $sheet === 'department' ? 'true' : 'false' ?>"
           href="<?= htmlspecialchars($tabUrl('department')) ?>">
            <span class="ms-icon sm" aria-hidden="true">table_chart</span> Department Sheets
        </a>
        <a class="tab-link <?= $sheet === 'combined' ? 'active' : '' ?>" role="tab"
           aria-selected="<?= $sheet === 'combined' ? 'true' : 'false' ?>"
           href="<?= htmlspecialchars($tabUrl('combined')) ?>">
            <span class="ms-icon sm" aria-hidden="true">grid_on</span> All Departments Combined
        </a>
    </div>

    <span class="afar-scope-chip" title="Current department filter">
        <span class="ms-icon sm" aria-hidden="true">apartment</span>
        <?= htmlspecialchars($scopeLabel) ?>
    </span>

    <?php if ($yearId > 0): ?>
        <div class="hero-actions">
            <a class="btn" href="<?= htmlspecialchars($exportUrl('pdf')) ?>"
               title="Download <?= htmlspecialchars($scopeLabel) ?> as PDF">
                <span class="ms-icon sm" aria-hidden="true">picture_as_pdf</span> Export PDF
            </a>
            <a class="btn ghost" href="<?= htmlspecialchars($exportUrl('excel')) ?>"
               title="Download <?= htmlspecialchars($scopeLabel) ?> as Excel">
                <span class="ms-icon sm" aria-hidden="true">grid_on</span> Export Excel
            </a>
        </div>
    <?php endif; ?>
</div>

<div class="afar-legend">
    <div class="afar-legend-col">
        <strong># Academic ranks &mdash; use abbreviations</strong>
        <?php foreach ($rankAbbreviations as $abbr => $label): ?>
            <span><code><?= htmlspecialchars($abbr) ?></code> = <?= htmlspecialchars($label) ?></span>
        <?php endforeach; ?>
    </div>
    <div class="afar-legend-col">
        <strong>Notes</strong>
        <span><b class="afar-below">Red</b> &mdash; AFAR Score less than 3.5</span>
        <span>* Put the scores in digits upto two decimal points</span>
        <span>G1 - MR: Mandatory requirement</span>
        <span>G1 - AP: Additional papers</span>
        <span>Age* &mdash; to be filled in by the HR</span>
    </div>
</div>

<?php if ($sheet === 'department'): ?>

    <?php $renderRowForms(); ?>
    <?php foreach ($groups as $group): ?>
        <?php $rows = $group['rows']; ?>
        <div class="card">
            <div class="section-title">
                <div>
                    <p class="afar-vision">Vision for the future</p>
                    <h3>Department of <?= htmlspecialchars($group['department_name']) ?></h3>
                    <p class="muted text-sm">
                        College of Medicine &middot;
                        Annual Faculty Appraisal Summary Sheet for AY <?= htmlspecialchars($yearName) ?> &middot;
                        <?= count($rows) ?> faculty member(s)
                    </p>
                </div>
            </div>

            <div class="table-wrap table-glow">
                <div class="table-scroll">
                    <table class="afar-summary-table">
                        <?php $renderHead(); ?>
                        <tbody>
                            <?php if (empty($rows)): ?>
                                <tr><td colspan="<?= $columnCount ?>"><div class="empty-state">No faculty in this department.</div></td></tr>
                            <?php endif; ?>
                            <?php $numbering = 0; ?>
                            <?php foreach ($rows as $row): ?>
                                <?php $numbering++; ?>
                                <?php require __DIR__ . '/_summary_row.php'; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="afar-signature-block">
                <span>Signature of Chairperson</span>
                <span class="afar-signature-line"></span>
            </div>
        </div>
    <?php endforeach; ?>

<?php else: ?>

    <?php $renderRowForms(); ?>
    <?php $totalFaculty = array_sum(array_map(static fn (array $g): int => count($g['rows']), $groups)); ?>
    <div class="card">
        <div class="section-title">
            <div>
                <p class="afar-vision">Vision for the future</p>
                <h3><?= $departmentId > 0 ? htmlspecialchars($scopeLabel) : 'All Departments Combined' ?></h3>
                <p class="muted text-sm">
                    College of Medicine &middot;
                    Annual Faculty Appraisal Summary Sheet for AY <?= htmlspecialchars($yearName) ?> &middot;
                    <?= count($groups) ?> department(s) &middot; <?= $totalFaculty ?> faculty member(s)
                </p>
            </div>
        </div>

        <div class="table-wrap table-glow">
            <div class="table-scroll">
                <table class="afar-summary-table">
                    <?php $renderHead(); ?>
                    <tbody>
                        <?php foreach ($groups as $group): ?>
                            <tr class="afar-dept-separator">
                                <td colspan="<?= $columnCount ?>">Department of <?= htmlspecialchars($group['department_name']) ?></td>
                            </tr>
                            <?php $numbering = 0; ?>
                            <?php foreach ($group['rows'] as $row): ?>
                                <?php $numbering++; ?>
                                <?php require __DIR__ . '/_summary_row.php'; ?>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="afar-signature-grid">
            <div class="afar-signature-block">
                <span>College Dean</span>
                <span class="afar-signature-line"></span>
            </div>
            <div class="afar-signature-block">
                <span>Assistant Dean / Chairperson</span>
                <span class="afar-signature-line"></span>
            </div>
        </div>

        <div class="afar-awards-block">
            <div class="section-title">
                <div>
                    <h4>Recommendation for Faculty Awards</h4>
                    <p class="muted text-sm">Auto-derived: the highest score in each section across <?= $departmentId > 0 ? htmlspecialchars($scopeLabel) : 'all departments' ?>.</p>
                </div>
            </div>
            <div class="table-wrap table-glow">
                <div class="table-scroll">
                    <table class="afar-summary-table">
                        <thead>
                            <tr>
                                <th>Faculty Award</th>
                                <th>Name of Faculty Members</th>
                                <th class="num-cell">Employee No.</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($awards as $label => $award): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($label) ?></strong></td>
                                    <td>
                                        <?= $award['winner'] !== null
                                            ? htmlspecialchars($award['winner']['full_name'])
                                            : '<span class="muted">TBA</span>' ?>
                                    </td>
                                    <td class="num-cell">
                                        <?= $award['winner'] !== null && (string)$award['winner']['employee_no'] !== ''
                                            ? htmlspecialchars((string)$award['winner']['employee_no'])
                                            : '—' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<?php endif; ?>

<datalist id="afar-contract-durations">
    <?php foreach ($contractDurations as $duration): ?>
        <option value="<?= htmlspecialchars($duration) ?>"></option>
    <?php endforeach; ?>
</datalist>

<?php endif; ?>
