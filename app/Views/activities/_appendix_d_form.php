<?php
/**
 * Appendix D — University & Community Services (module 9).
 *
 * Rebuilt to mirror the official "AFAR Summary Sheet 2025-26.xlsx" worksheet
 * "Appendix D": A. University Services (A1 University Committees, A2
 * College/Department Committees, A3 Other University Services), B. Community
 * Services (B1 Internal, B2 External, CSCEC), the official 6 notes, the
 * official caps (A3 <= 2, University <= 4, Community <= 4, final <= 5) and the
 * supporting-evidence checklist.
 *
 * Shared by activities/create.php and activities/edit.php. Input names match
 * ActivityController::collectTechnicalDetails() for type 9 (svc_<section>_*)
 * and the controller's SERVICE_EVIDENCE keys for the upload sub-keys.
 *
 * Edit prefill reads $technicalDetails['A1 Committees'] … 'CSCEC Activities'
 * (JSON arrays) and 'Service Evidence' (comma separated evidence keys).
 */

$sdDetails = (isset($technicalDetails) && is_array($technicalDetails)) ? $technicalDetails : [];

$sdEntries = static function (string $label) use ($sdDetails): array {
    $raw = trim((string)($sdDetails[$label] ?? ''));
    if ($raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
};

$sdEvidence = [
    'invitation_appointment_email' => 'Invitation / appointment email',
    'appointment_or_nomination_letter' => 'Appointment or nomination letter',
    'terms_of_reference_mandate' => 'Terms of reference / mandate',
    'meeting_agenda' => 'Meeting agenda',
    'minutes_of_meeting' => 'Minutes of meeting',
    'attendance_participation_record' => 'Attendance / participation record',
    'event_programme_schedule' => 'Event programme / schedule',
    'poster_flyer_announcement' => 'Poster / flyer / announcement',
    'report_outcome_summary' => 'Report / outcome summary',
    'certificate_appreciation_letter' => 'Certificate / appreciation letter',
    'photographs' => 'Photographs',
    'media_coverage_press_release' => 'Media coverage / press release',
];

$sdAttached = array_filter(array_map('trim', explode(',', (string)($sdDetails['Service Evidence'] ?? ''))));

$sdSections = [
    [
        'group' => 'A. UNIVERSITY SERVICES',
        'items' => [
            [
                'k' => 'a1',
                't' => 'A1 &mdash; University Committees',
                'hint' => 'Chair = 1 pt, Member = 0.5 pt.',
                'ph' => 'Committee name',
                'add' => '+ Add Committee',
                'roles' => [['Chair', 'Chair (1 pt)'], ['Member', 'Member (0.5 pt)']],
                'entryLabel' => 'A1 Committees',
            ],
            [
                'k' => 'a2',
                't' => 'A2 &mdash; College / Department Committees',
                'hint' => 'Chair = 0.5 pt, Member = 0.25 pt.',
                'ph' => 'Committee / responsibility',
                'add' => '+ Add Committee',
                'roles' => [['Chair', 'Chair (0.5 pt)'], ['Member', 'Member (0.25 pt)']],
                'entryLabel' => 'A2 Admin Responsibilities',
            ],
            [
                'k' => 'a3',
                't' => 'A3 &mdash; Other University Services',
                'hint' => '0.25 pt per activity. Cap = 2 pts.',
                'ph' => 'Service description',
                'add' => '+ Add Service',
                'fixed' => 0.25,
                'cap' => 2,
                'entryLabel' => 'A3 Other Services',
            ],
        ],
        'subtotal' => ['id' => 'univTotal', 'label' => 'Total Rating Points for University Services', 'cap' => 4],
    ],
    [
        'group' => 'B. COMMUNITY SERVICES',
        'items' => [
            [
                'k' => 'b1',
                't' => 'B1 &mdash; Community Services (Internal)',
                'hint' => '0.5 pt per activity.',
                'ph' => 'Community service activity',
                'add' => '+ Add Activity',
                'fixed' => 0.5,
                'entryLabel' => 'B1 Community Services',
            ],
            [
                'k' => 'b2',
                't' => 'B2 &mdash; Community Services (External)',
                'hint' => '0.75 pt per activity.',
                'ph' => 'Community service activity',
                'add' => '+ Add Activity',
                'fixed' => 0.75,
                'entryLabel' => 'B2 External Services',
            ],
            [
                'k' => 'cscec',
                't' => 'CSCEC Related Activities',
                'hint' => '0.5 pt per activity.',
                'ph' => 'CSCEC activity',
                'add' => '+ Add Activity',
                'fixed' => 0.5,
                'entryLabel' => 'CSCEC Activities',
            ],
        ],
        'subtotal' => ['id' => 'commTotal', 'label' => 'Total Rating Points for Community Services', 'cap' => 4],
    ],
];

$sdRoleOptions = static function (array $roles, string $selected): string {
    $html = '<option value="">Role</option>';
    foreach ($roles as [$value, $label]) {
        $isSel = ((string)$selected === (string)$value) ? ' selected' : '';
        $html .= '<option value="' . htmlspecialchars((string)$value) . '"' . $isSel . '>'
            . htmlspecialchars((string)$label) . '</option>';
    }
    return $html;
};

$sdRow = static function (array $s, array $entry = []) use ($sdRoleOptions): string {
    $k = (string)$s['k'];
    $html = '<div class="scoring-row" data-section="' . htmlspecialchars($k) . '">';
    $html .= '<span class="scoring-row-num">@@N@@</span>';
    $html .= '<input type="text" name="svc_' . htmlspecialchars($k) . '_name[]" placeholder="'
        . htmlspecialchars($s['ph']) . '" value="' . htmlspecialchars((string)($entry['name'] ?? '')) . '">';
    if (!empty($s['roles'])) {
        $html .= '<select name="svc_' . htmlspecialchars($k) . '_role[]">'
            . $sdRoleOptions($s['roles'], (string)($entry['role'] ?? '')) . '</select>';
        $html .= '<span class="scoring-row-score" data-auto="role">&mdash;</span>';
    } else {
        $fixed = (float)$s['fixed'];
        $html .= '<input type="hidden" name="svc_' . htmlspecialchars($k) . '_score[]" value="' . $fixed . '">';
        $html .= '<span class="scoring-row-score" data-fixed="' . $fixed . '">' . number_format($fixed, 2) . '</span>';
    }
    $html .= '<button type="button" class="scoring-row-remove" onclick="removeRow(this)">&times;</button>';
    $html .= '</div>';
    return $html;
};

$sdLimits = [];
$sdRoleScores = [];
$sdFixedScores = [];
$sdCaps = [];
foreach ($sdSections as $section) {
    foreach ($section['items'] as $item) {
        $sdLimits[$item['k']] = 8;
        if (!empty($item['roles'])) {
            $map = [];
            foreach ($item['roles'] as [$value, $label]) {
                $map[$value] = (float)preg_replace('/[^\d.].*$/', '', (string)$label) ?: 0;
            }
            $sdRoleScores[$item['k']] = $map;
        } else {
            $sdFixedScores[$item['k']] = (float)$item['fixed'];
        }
        if (!empty($item['cap'])) {
            $sdCaps[$item['k']] = (float)$item['cap'];
        }
    }
}
?>
<div class="card form-card">
    <h4 class="form-card-title">Appendix D: University &amp; Community Services</h4>
    <p class="muted form-card-desc">
        List every University and Community service activity for the year. Ratings follow the official
        guidelines below; each group is capped at 4 points and the appendix total at 5 points.
    </p>

    <?php foreach ($sdSections as $section): ?>
    <div class="appendix-section">
        <h4 class="appendix-section-title"><?= htmlspecialchars($section['group']) ?></h4>

        <?php foreach ($section['items'] as $item): ?>
        <div class="scoring-section">
            <div class="scoring-section-header">
                <span class="scoring-section-title"><?= $item['t'] ?></span>
                <span class="scoring-section-total">
                    Subtotal: <span id="<?= htmlspecialchars($item['k']) ?>Total">0.00</span>
                    <?= !empty($item['cap']) ? ' / ' . (int)$item['cap'] . ' pts' : '' ?>
                </span>
            </div>
            <p class="muted" style="margin:0 0 8px; font-size:11px;"><?= htmlspecialchars($item['hint']) ?></p>
            <div id="<?= htmlspecialchars($item['k']) ?>Rows">
                <?php $entries = $sdEntries($item['entryLabel']); ?>
                <?php if (empty($entries)): ?>
                    <?= $sdRow($item) ?>
                <?php else: ?>
                    <?php foreach ($entries as $entry): ?>
                        <?= $sdRow($item, is_array($entry) ? $entry : []) ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button type="button" class="scoring-add-row" onclick="addRow('<?= htmlspecialchars($item['k']) ?>', '<?= htmlspecialchars($item['ph']) ?>')"><?= $item['add'] ?></button>
        </div>
        <?php endforeach; ?>

        <div class="sd-subtotal">
            <span><?= htmlspecialchars($section['subtotal']['label']) ?> (max <?= (int)$section['subtotal']['cap'] ?>)</span>
            <span id="<?= htmlspecialchars($section['subtotal']['id']) ?>">0.00</span>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="scoring-final" id="sdFinalBar">
        <span class="scoring-final-label">Final Rating Points for University &amp; Community Services</span>
        <span class="scoring-final-value" id="sdGrandTotal">0.00 / 5</span>
    </div>

    <div class="appendix-section">
        <h4 class="appendix-section-title">Supporting Evidence</h4>
        <p class="muted" style="margin:0 0 8px; font-size:11px;">Tick the items you hold and attach the matching file (max 5MB each). Rating points are given only for duly evidenced, active participation.</p>
        <div style="display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:6px 18px;">
            <?php foreach ($sdEvidence as $evKey => $evLabel): ?>
            <div style="display:flex; align-items:center; gap:8px;">
                <label style="flex:1; display:flex; align-items:center; gap:6px; font-size:12px; cursor:pointer;">
                    <input type="checkbox" name="svc_evidence[]" value="<?= htmlspecialchars($evKey) ?>"
                        <?= in_array($evKey, $sdAttached, true) ? 'checked' : '' ?>> <?= htmlspecialchars($evLabel) ?>
                </label>
                <input type="file" name="svc_evidence_file[<?= htmlspecialchars($evKey) ?>]" style="max-width:150px; font-size:10px;">
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="appendix-notes" style="margin-top:16px;">
        <span><strong>NOTE PLEASE:</strong></span>
        <span><strong>1)</strong> The rating for University &amp; Community Services shall be as per the following guidelines.</span>
        <span><strong>&nbsp;&nbsp;&nbsp;Part A1:</strong> University Committee: Chair = 1 point, Members = 0.5 point.</span>
        <span><strong>&nbsp;&nbsp;&nbsp;Part A2:</strong> College/Department Committees: Chair = 0.5 point, Members = 0.25 point.</span>
        <span><strong>&nbsp;&nbsp;&nbsp;Part A3:</strong> Other University Services = 0.25 point per activity.</span>
        <span><strong>&nbsp;&nbsp;&nbsp;Part B1:</strong> Community Services (Internal) = 0.5 point per activity (the QA coordinators shall get 2 points in community service).</span>
        <span><strong>&nbsp;&nbsp;&nbsp;Part B2:</strong> Community Services (External) = 0.75 point per activity.</span>
        <span><strong>2)</strong> There is a maximum cap of 4 on the rating points that can be scored in any of the two groups mentioned above.</span>
        <span><strong>3)</strong> The final rating of the faculty shall be a simple aggregate of the rating points scored by him/her in these two groups together, subject to a maximum of 5 rating points.</span>
        <span><strong>4)</strong> All those activities for which the faculty is compensated either by way of load reduction or monetarily shall not be included for scoring rating points.</span>
        <span><strong>5)</strong> The rating for University and Community Service claimed by the faculty shall be verified and approved by a Committee consisting of the Department Chairperson, the Assistant Dean and the Dean. For that purpose, the Committee shall refer to Appendix C and D, which is to be filled in by the faculty.</span>
        <span><strong>6)</strong> The rating points will be given only for active participation in University and Community Service which should be duly evidenced, if requested by the committee.</span>
    </div>
</div>

<script>
(function () {
    var limits = <?= json_encode($sdLimits) ?>;
    var roleScores = <?= json_encode($sdRoleScores) ?>;
    var fixedScores = <?= json_encode($sdFixedScores) ?>;
    var caps = <?= json_encode($sdCaps) ?>;
    var sections = Object.keys(limits);

    function rowsOf(k) {
        var box = document.getElementById(k + 'Rows');
        return box ? box.querySelectorAll('.scoring-row') : [];
    }

    function rawTotal(k) {
        var sum = 0;
        rowsOf(k).forEach(function (row) {
            if (roleScores[k]) {
                var sel = row.querySelector('select');
                var role = sel ? sel.value : '';
                var score = roleScores[k][role];
                var out = row.querySelector('.scoring-row-score');
                if (score !== undefined) {
                    sum += score;
                    out.textContent = score.toFixed(2);
                } else {
                    out.textContent = '—';
                }
            } else {
                sum += fixedScores[k] || 0;
            }
        });
        return sum;
    }

    function recalcAll() {
        var totals = {};
        sections.forEach(function (k) {
            totals[k] = rawTotal(k);
            var el = document.getElementById(k + 'Total');
            if (el) {
                var text = totals[k].toFixed(2);
                if (caps[k]) text += ' / ' + caps[k];
                el.textContent = text;
                el.parentNode.classList.toggle('over', !!caps[k] && totals[k] > caps[k]);
            }
        });

        var a3 = Math.min(totals.a3 || 0, caps.a3 || Infinity);
        var university = Math.min((totals.a1 || 0) + (totals.a2 || 0) + a3, 4);
        var community = Math.min((totals.b1 || 0) + (totals.b2 || 0) + (totals.cscec || 0), 4);
        var final = Math.min(university + community, 5);

        var univEl = document.getElementById('univTotal');
        if (univEl) univEl.textContent = university.toFixed(2);
        var commEl = document.getElementById('commTotal');
        if (commEl) commEl.textContent = community.toFixed(2);
        var grandEl = document.getElementById('sdGrandTotal');
        if (grandEl) grandEl.textContent = final.toFixed(2) + ' / 5';
        var bar = document.getElementById('sdFinalBar');
        if (bar) bar.classList.toggle('over-cap', (university + community) > 5);
    }

    window.addRow = function (k, ph) {
        var box = document.getElementById(k + 'Rows');
        if (!box) return;
        var count = box.querySelectorAll('.scoring-row').length;
        if (count >= (limits[k] || 8)) return;

        var row = document.createElement('div');
        row.className = 'scoring-row';
        row.setAttribute('data-section', k);
        var html = '<span class="scoring-row-num">' + (count + 1) + '</span>';
        html += '<input type="text" name="svc_' + k + '_name[]" placeholder="' + ph + '">';
        if (roleScores[k]) {
            var opts = '<option value="">Role</option>';
            Object.keys(roleScores[k]).forEach(function (role) {
                var label = role === 'Chair'
                    ? (k === 'a1' ? 'Chair (1 pt)' : 'Chair (0.5 pt)')
                    : (k === 'a1' ? 'Member (0.5 pt)' : 'Member (0.25 pt)');
                opts += '<option value="' + role + '">' + label + '</option>';
            });
            html += '<select name="svc_' + k + '_role[]">' + opts + '</select>';
            html += '<span class="scoring-row-score" data-auto="role">—</span>';
        } else {
            html += '<input type="hidden" name="svc_' + k + '_score[]" value="' + fixedScores[k] + '">';
            html += '<span class="scoring-row-score" data-fixed="' + fixedScores[k] + '">'
                + fixedScores[k].toFixed(2) + '</span>';
        }
        html += '<button type="button" class="scoring-row-remove" onclick="removeRow(this)">&times;</button>';
        row.innerHTML = html;
        box.appendChild(row);
        renumber(k);
        recalcAll();
    };

    window.removeRow = function (btn) {
        var row = btn.closest('.scoring-row');
        var k = row.getAttribute('data-section');
        row.remove();
        renumber(k);
        recalcAll();
    };

    function renumber(k) {
        rowsOf(k).forEach(function (row, i) {
            row.querySelector('.scoring-row-num').textContent = i + 1;
        });
    }

    document.addEventListener('change', function (e) {
        if (e.target.matches && e.target.matches('.scoring-row select')) recalcAll();
    });

    recalcAll();
})();
</script>
