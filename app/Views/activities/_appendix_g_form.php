<?php
/**
 * Appendix G — Professional Development for Teaching & Learning (module 12).
 *
 * Rebuilt from the official "AFAR Summary Sheet 2025-26.xlsx" worksheet
 * "Appendix G": Advanced HE (2), CELTA/DELTA (2), Certified CTL Workshops
 * (0.5 each, cap 3), International Faculty Development Program (1 each, cap 2),
 * MOHERI / DR research workshops (0.5 each, cap 2), Any other Activity
 * (0.25 each, cap 2), final cap 5 — plus the official 5 notes.
 *
 * Shared by activities/create.php and activities/edit.php. Input names match
 * ActivityController::collectTechnicalDetails() for type 12.
 *
 * Edit prefill reads the stored JSON title/date/evidence arrays.
 */

$gdDetails = (isset($technicalDetails) && is_array($technicalDetails)) ? $technicalDetails : [];

$gdJson = static function (string $key) use ($gdDetails): array {
    $raw = trim((string)($gdDetails[$key] ?? ''));
    if ($raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
};

$gdSections = [
    [
        'id' => 'ctl',
        'base' => 'rd_ctl',
        'title' => 'Certified CTL Workshops',
        'hint' => '0.5 point for each certified CTL workshop attended. Maximum 3 points.',
        'score' => 0.5,
        'cap' => 3,
        'limit' => 10,
        'add' => '+ Add Workshop',
        'cols' => [
            ['f' => 'title', 'h' => 'Title of workshop attended', 'w' => '56%', 'ph' => 'Workshop title'],
            ['f' => 'date', 'h' => 'Date', 'w' => '20%', 'type' => 'date'],
        ],
        'keys' => ['title' => 'CTL Workshop Titles', 'date' => 'CTL Workshop Dates', 'ev' => 'CTL Evidence'],
    ],
    [
        'id' => 'intl',
        'base' => 'rd_intl',
        'title' => 'International Faculty Development Program',
        'hint' => 'Any international faculty development program of a minimum 3 days gets 1 point. Maximum 2 points.',
        'score' => 1,
        'cap' => 2,
        'limit' => 5,
        'add' => '+ Add Program',
        'cols' => [
            ['f' => 'title', 'h' => 'Title of workshop attended', 'w' => '56%', 'ph' => 'Program title'],
            ['f' => 'date', 'h' => 'Date (To-From)', 'w' => '20%', 'ph' => 'e.g. 12/01/2026 - 15/01/2026'],
        ],
        'keys' => ['title' => 'International Program Titles', 'date' => 'International Program Dates', 'ev' => 'International Evidence'],
    ],
    [
        'id' => 'moheri',
        'base' => 'rd_moheri',
        'title' => 'Workshop / Symposium by MOHERI &amp; Professional Development for Research Workshops by DR',
        'hint' => '0.5 point for each workshop or symposium attended. Maximum 2 points.',
        'score' => 0.5,
        'cap' => 2,
        'limit' => 5,
        'add' => '+ Add Workshop',
        'cols' => [
            ['f' => 'title', 'h' => 'Title of workshop attended', 'w' => '56%', 'ph' => 'Workshop title'],
            ['f' => 'date', 'h' => 'Date', 'w' => '20%', 'type' => 'date'],
        ],
        'keys' => ['title' => 'MOHERI Workshop Titles', 'date' => 'MOHERI Workshop Dates', 'ev' => 'MOHERI Evidence'],
    ],
    [
        'id' => 'other',
        'base' => 'rd_other',
        'title' => 'Group 4: Any other Activity',
        'hint' => '0.25 point for each activity with evidence attached. Maximum 2 points.',
        'score' => 0.25,
        'cap' => 2,
        'limit' => 10,
        'add' => '+ Add Activity',
        'cols' => [
            ['f' => 'act', 'h' => 'Activity', 'w' => '76%', 'ph' => 'Details of activity'],
        ],
        'keys' => ['title' => 'Other Activity Titles', 'ev' => 'Other Activity Evidence'],
    ],
];

$gdRow = static function (array $s, int $n, array $entry): string {
    $html = '<tr data-sec="' . htmlspecialchars($s['id']) . '">';
    $html .= '<td class="rd-num">' . $n . '</td>';
    foreach ($s['cols'] as $c) {
        $name = $s['base'] . '_' . $c['f'] . '[]';
        $type = ($c['type'] ?? '') === 'date' ? ' type="date"' : ' type="text"';
        $ph = isset($c['ph']) ? ' placeholder="' . htmlspecialchars($c['ph']) . '"' : '';
        $html .= '<td><input name="' . htmlspecialchars($name) . '"' . $type . $ph
            . ' value="' . htmlspecialchars((string)($entry[$c['f']] ?? '')) . '"></td>';
    }
    $checked = !empty($entry['_ev']) ? ' checked' : '';
    $html .= '<td class="rf-cell"><input type="checkbox" class="gd-ev" name="'
        . htmlspecialchars($s['base']) . '_ev[]" value="' . ($n - 1) . '"' . $checked . '></td>';
    $html .= '<td><button type="button" class="rd-rm" onclick="gdRemove(this)">&times;</button></td>';
    $html .= '</tr>';
    return $html;
};

$gdTemplates = [];
foreach ($gdSections as $s) {
    $gdTemplates[$s['id']] = $gdRow($s, 1, []);
}

$gdAdvHe = (string)($gdDetails['Advanced HE Fellowship'] ?? 'No');
$gdCelta = (string)($gdDetails['CELTA/DELTA'] ?? 'No');
?>
<div class="card form-card">
    <h4 class="form-card-title">Appendix G: Professional Development for Teaching &amp; Learning</h4>
    <p class="muted form-card-desc">
        Record every professional-development activity for the year. Each group carries its own cap and the
        appendix total is capped at 5 points.
    </p>

    <div class="appendix-section">
        <div class="scoring-section">
            <div class="scoring-section-header">
                <span class="scoring-section-title">Advanced HE</span>
                <span class="scoring-section-total">Score: <span id="gdAdvheScore">0.00</span> / 2 pts</span>
            </div>
            <p class="muted" style="margin:0 0 8px; font-size:11px;">
                Have you achieved the fellowship of Advance HE? &mdash; 2 points if Yes.
            </p>
            <select name="rd_advhe" id="rd_advhe" style="max-width:260px;">
                <option value="No" <?= $gdAdvHe === 'No' ? 'selected' : '' ?>>No</option>
                <option value="Yes" <?= $gdAdvHe === 'Yes' ? 'selected' : '' ?>>Yes</option>
            </select>
        </div>

        <div class="scoring-section">
            <div class="scoring-section-header">
                <span class="scoring-section-title">CELTA/DELTA <span style="font-weight:400; font-size:11px; color:var(--surface-muted);">(For FP Faculty Members Only)</span></span>
                <span class="scoring-section-total">Score: <span id="gdCeltaScore">0.00</span> / 2 pts</span>
            </div>
            <p class="muted" style="margin:0 0 8px; font-size:11px;">
                Have you completed your CELTA/DELTA certification? &mdash; 2 points if Yes.
            </p>
            <select name="rd_celta" id="rd_celta" style="max-width:260px;">
                <option value="No" <?= $gdCelta === 'No' ? 'selected' : '' ?>>No</option>
                <option value="Yes" <?= $gdCelta === 'Yes' ? 'selected' : '' ?>>Yes</option>
            </select>
        </div>
    </div>

    <?php foreach ($gdSections as $s): ?>
    <div class="appendix-section">
        <div class="rd-group">
            <div class="rd-group-title"><?= $s['title'] ?></div>
            <p class="muted" style="margin:-4px 0 8px; font-size:11px;"><?= htmlspecialchars($s['hint']) ?></p>

            <div class="rd-table-wrap">
                <table class="rd-table" id="<?= htmlspecialchars($s['id']) ?>Table">
                    <thead>
                        <tr>
                            <th class="rd-num">#</th>
                            <?php foreach ($s['cols'] as $c): ?>
                            <th style="width:<?= htmlspecialchars($c['w']) ?>"><?= htmlspecialchars($c['h']) ?></th>
                            <?php endforeach; ?>
                            <th style="width:60px;">Evidence attached</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="<?= htmlspecialchars($s['id']) ?>Rows">
                        <?php
                        $titles = $gdJson($s['keys']['title']);
                        $dates = $gdJson($s['keys']['date'] ?? '');
                        $evs = $gdJson($s['keys']['ev']);
                        if (empty($titles)) {
                            echo $gdRow($s, 1, []);
                        } else {
                            foreach ($titles as $i => $t) {
                                $entry = ['title' => (string)$t, 'act' => (string)$t];
                                if (isset($dates[$i])) $entry['date'] = (string)$dates[$i];
                                $entry['_ev'] = (($evs[$i] ?? '') === 'yes');
                                echo $gdRow($s, $i + 1, $entry);
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <button type="button" class="rd-add" onclick="gdAdd('<?= htmlspecialchars($s['id']) ?>')"><?= $s['add'] ?></button>

            <div class="rd-group-total">
                <span>Subtotal (max <?= (int)$s['cap'] ?>)</span>
                <span id="<?= htmlspecialchars($s['id']) ?>Total">0.00 / <?= (int)$s['cap'] ?></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="scoring-final" id="gdFinalBar">
        <span class="scoring-final-label">Final Total Score for Professional Development for Teaching &amp; Learning</span>
        <span class="scoring-final-value" id="gdGrandTotal">0.00 / 5</span>
    </div>

    <div class="appendix-notes" style="margin-top:16px;">
        <span><strong>NOTE PLEASE:</strong></span>
        <span><strong>1)</strong> For those achieving the fellowship of Advance HE in AY 2022-23 and AY 2023-24 or CELTA/DELTA certification (for FP faculty) shall get 2 points out of 5 in this category.</span>
        <span><strong>2)</strong> Certified CTL workshops attendance shall be termed as professional development and for each event attended the faculty shall score 0.5 points to a maximum cap of 3 out of 5.</span>
        <span><strong>3)</strong> Any international faculty development program for a period of minimum 3 days attended shall get 1 point.</span>
        <span><strong>4)</strong> Any other workshop / symposium conducted by MOHERI shall get 0.5 points for each event attended.</span>
        <span><strong>5)</strong> Any other activity shall get 0.25 for each activity attached.</span>
    </div>
</div>

<script>
(function () {
    var config = <?= json_encode(array_map(static function (array $s): array {
        return [
            'id' => $s['id'],
            'base' => $s['base'],
            'score' => $s['score'],
            'cap' => $s['cap'],
            'limit' => $s['limit'],
            'cols' => array_map(static function (array $c): array {
                return ['f' => $c['f'], 'type' => $c['type'] ?? 'text'];
            }, $s['cols']),
        ];
    }, $gdSections)) ?>;
    var templates = <?= json_encode($gdTemplates) ?>;
    var order = <?= json_encode(array_column($gdSections, 'id')) ?>;

    function rowsOf(id) {
        var body = document.getElementById(id + 'Rows');
        return body ? Array.prototype.slice.call(body.querySelectorAll('tr')) : [];
    }

    function renumber(id) {
        rowsOf(id).forEach(function (tr, i) {
            tr.querySelector('.rd-num').textContent = i + 1;
            var ev = tr.querySelector('.gd-ev');
            if (ev) ev.value = i;
        });
    }

    function rawTotal(id) {
        var cfg = config.filter(function (c) { return c.id === id; })[0];
        if (!cfg) return 0;
        var count = 0;
        rowsOf(id).forEach(function (tr) {
            var first = tr.querySelector('input[name^="' + cfg.base + '_"]');
            if (first && first.value.trim() !== '') count++;
        });
        return Math.min(count * cfg.score, cfg.cap);
    }

    function recalcAll() {
        var advhe = (document.getElementById('rd_advhe') || {}).value === 'Yes' ? 2 : 0;
        var celta = (document.getElementById('rd_celta') || {}).value === 'Yes' ? 2 : 0;
        set('gdAdvheScore', advhe, 2);
        set('gdCeltaScore', celta, 2);

        var sum = advhe + celta;
        order.forEach(function (id) {
            var cfg = config.filter(function (c) { return c.id === id; })[0];
            var v = rawTotal(id);
            sum += v;
            set(id + 'Total', v, cfg.cap);
        });

        var total = Math.min(sum, 5);
        var grand = document.getElementById('gdGrandTotal');
        if (grand) grand.textContent = total.toFixed(2) + ' / 5';
        var bar = document.getElementById('gdFinalBar');
        if (bar) bar.classList.toggle('over-cap', sum > 5);
    }

    function set(id, value, cap) {
        var el = document.getElementById(id);
        if (!el) return;
        el.textContent = value.toFixed(2) + ' / ' + cap;
        if (el.parentNode && el.parentNode.classList) {
            el.parentNode.classList.toggle('over', value >= cap && value > 0);
        }
    }

    window.gdAdd = function (id) {
        var cfg = config.filter(function (c) { return c.id === id; })[0];
        var body = document.getElementById(id + 'Rows');
        if (!cfg || !body) return;
        if (body.querySelectorAll('tr').length >= cfg.limit) return;
        var n = body.querySelectorAll('tr').length + 1;
        var tr = document.createElement('tr');
        tr.setAttribute('data-sec', id);
        tr.innerHTML = templates[id].replace(/<td class="rd-num">\d+<\/td>/, '<td class="rd-num">' + n + '</td>');
        body.appendChild(tr);
        renumber(id);
        recalcAll();
    };

    window.gdRemove = function (btn) {
        var tr = btn.closest('tr');
        var id = tr.getAttribute('data-sec');
        tr.remove();
        renumber(id);
        recalcAll();
    };

    document.addEventListener('input', function (e) {
        if (e.target.name && e.target.name.indexOf('rd_') === 0) recalcAll();
    });
    document.addEventListener('change', function (e) {
        if (e.target.id === 'rd_advhe' || e.target.id === 'rd_celta') recalcAll();
        if (e.target.name && e.target.name.indexOf('rd_') === 0) recalcAll();
    });

    recalcAll();
})();
</script>
