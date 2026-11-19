<?php
/**
 * Appendix C — Research & Scholarly Activities (module 8).
 *
 * Rebuilt to mirror the official "AFAR Summary Sheet 2025-26.xlsx" worksheet
 * "Appendix C": Group 1 Research Publication (Mandatory Requirement +
 * Additional Publications), Group 2 (A–F), Group 3 (A–D), Group 4, the
 * official notes and the official caps (G2 <= 3, G3 <= 2, G4 <= 1, total <= 5).
 *
 * Shared by activities/create.php and activities/edit.php. Input names match
 * ActivityController::collectTechnicalDetails() for type 8 (rd_<group>_<field>).
 *
 * Edit prefill reads $technicalDetails['Group 1A Entries'] … 'Group 4 Entries'
 * (JSON arrays written by the controller).
 */

$cdDetails = (isset($technicalDetails) && is_array($technicalDetails)) ? $technicalDetails : [];

$cdEntries = static function (string $label) use ($cdDetails): array {
    $raw = trim((string)($cdDetails[$label] ?? ''));
    if ($raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
};

$cdOpts = static function (array $opts): string {
    $html = '<option value="">Choose...</option>';
    foreach ($opts as $opt) {
        $html .= '<option value="' . htmlspecialchars((string)$opt) . '">' . htmlspecialchars((string)$opt) . '</option>';
    }
    return $html;
};

/** One <td> for a column definition. */
$cdCell = static function (array $c, string $g, array $entry) use ($cdOpts): string {
    $name = 'rd_' . $g . '_' . $c['f'] . '[]';
    $attr = ' name="' . htmlspecialchars($name) . '"';
    $val = $entry[$c['f']] ?? $entry[($c['f'] === 'authorship' ? 'role' : $c['f'])] ?? '';
    $val = is_scalar($val) ? (string)$val : '';

    if (!empty($c['o'])) {
        $html = '<select' . $attr . '>' . $cdOpts($c['o']) . '</select>';
        if ($val !== '' && in_array($val, $c['o'], true)) {
            $html = str_replace(
                '<option value="' . htmlspecialchars($val) . '">',
                '<option value="' . htmlspecialchars($val) . '" selected>',
                $html
            );
        }
        return '<td>' . $html . '</td>';
    }

    if (($c['t'] ?? '') === 'rating') {
        $rating = (float)($entry['rating'] ?? 0);
        return '<td><input' . $attr . ' type="number" step="0.5" min="0" max="10" value="'
            . htmlspecialchars((string)$rating) . '" class="rd-score-input"></td>';
    }

    $type = (($c['t'] ?? '') === 'number') ? ' type="number" min="0" step="1"' : ' type="text"';
    $ph = isset($c['ph']) ? ' placeholder="' . htmlspecialchars($c['ph']) . '"' : '';
    return '<td><input' . $attr . $type . $ph . ' value="' . htmlspecialchars($val) . '"></td>';
};

/** Row markup used for the first row and as the JS add-row template. */
$cdRow = static function (array $cols, string $g, array $entry) use ($cdCell): string {
    $html = '<tr data-group="' . htmlspecialchars($g) . '"><td class="rd-num">@@N@@</td>';
    foreach ($cols as $c) {
        $html .= $cdCell($c, $g, $entry);
    }
    $html .= '<td><button type="button" class="rd-rm" onclick="rdRemove(this)">&times;</button></td></tr>';
    return $html;
};

$cdTable = static function (string $g, array $cols) use ($cdRow): array {
    $thead = '<thead><tr><th class="rd-num">#</th>';
    foreach ($cols as $c) {
        $w = isset($c['w']) ? ' style="width:' . $c['w'] . '"' : '';
        $thead .= '<th' . $w . '>' . htmlspecialchars($c['h']) . '</th>';
    }
    $thead .= '<th></th></tr></thead>';

    return [$thead, $cdRow($cols, $g, [])];
};

// ---------------------------------------------------------------------------
// Official column definitions (header text follows the university workbook).
// ---------------------------------------------------------------------------
$cdAuthorship = ['Lone Author', 'First Author', 'Second Author or Lone Author from DU', 'Co-Author'];
$cdIndexing   = ['Scopus', 'Scopus with Web of Science IF', 'Web of Science', 'Other'];
$cdScope      = ['National', 'International'];

$cdGroups = [
    'g1a' => [
        'cols' => [
            ['f' => 'title', 'h' => 'Title of Research Paper', 'w' => '20%', 'ph' => 'Paper title'],
            ['f' => 'sector', 'h' => 'Sector', 'w' => '13%', 'ph' => 'e.g. Medical and health sciences'],
            ['f' => 'authorship', 'h' => 'Authorship', 'w' => '12%', 'o' => $cdAuthorship],
            ['f' => 'journal', 'h' => 'Journal', 'w' => '15%', 'ph' => 'Journal + indexing details'],
            ['f' => 'authors', 'h' => 'Total No. of Authors Involved', 'w' => '8%', 't' => 'number', 'ph' => '10'],
            ['f' => 'indexing', 'h' => 'Indexing', 'w' => '11%', 'o' => $cdIndexing],
            ['f' => 'rank', 'h' => 'Rank', 'w' => '7%', 'o' => ['Q1', 'Q2', 'Q3', 'Q4']],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '7%', 't' => 'rating'],
        ],
        'label' => 'Group 1A Entries',
    ],
    'g1b' => [
        'cols' => [
            ['f' => 'title', 'h' => 'Title of Research Paper', 'w' => '20%', 'ph' => 'Paper title'],
            ['f' => 'sector', 'h' => 'Sector', 'w' => '13%', 'ph' => 'e.g. Medical and health sciences'],
            ['f' => 'authorship', 'h' => 'Authorship', 'w' => '12%', 'o' => $cdAuthorship],
            ['f' => 'journal', 'h' => 'Journal', 'w' => '15%', 'ph' => 'Journal + indexing details'],
            ['f' => 'authors', 'h' => 'Total No. of Authors Involved', 'w' => '8%', 't' => 'number', 'ph' => '10'],
            ['f' => 'indexing', 'h' => 'Indexing', 'w' => '11%', 'o' => $cdIndexing],
            ['f' => 'rank', 'h' => 'Rank', 'w' => '7%', 'o' => ['Q1', 'Q2', 'Q3', 'Q4']],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '7%', 't' => 'rating'],
        ],
        'label' => 'Group 1B Entries',
    ],
    'g2a' => [
        'cols' => [
            ['f' => 'title', 'h' => 'Title of Research Project', 'w' => '26%', 'ph' => 'Project title'],
            ['f' => 'role', 'h' => "Researcher's Role", 'w' => '12%', 'o' => ['PI', 'Co-PI']],
            ['f' => 'type', 'h' => 'Type of Grant', 'w' => '15%', 'ph' => 'e.g. Institutional / TRC'],
            ['f' => 'amount', 'h' => 'Funded Amount', 'w' => '13%', 'ph' => 'Amount'],
            ['f' => 'funder', 'h' => 'Funding Body', 'w' => '18%', 'ph' => 'Funding body'],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '8%', 't' => 'rating'],
        ],
        'label' => 'Group 2A Entries',
    ],
    'g2b' => [
        'cols' => [
            ['f' => 'title', 'h' => 'Title of Patent', 'w' => '54%', 'ph' => 'Patent title'],
            ['f' => 'scope', 'h' => 'National/International', 'w' => '24%', 'o' => $cdScope],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '8%', 't' => 'rating'],
        ],
        'label' => 'Group 2B Entries',
    ],
    'g2c' => [
        'cols' => [
            ['f' => 'title', 'h' => 'Consultancy Activity', 'w' => '44%', 'ph' => 'Activity description'],
            ['f' => 'scope', 'h' => 'National/International', 'w' => '20%', 'o' => $cdScope],
            ['f' => 'paid', 'h' => 'Paid/Unpaid', 'w' => '16%', 'o' => ['Paid', 'Unpaid']],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '8%', 't' => 'rating'],
        ],
        'label' => 'Group 2C Entries',
    ],
    'g2d' => [
        'cols' => [
            ['f' => 'title', 'h' => 'Title of Research Project', 'w' => '28%', 'ph' => 'Project title'],
            ['f' => 'type', 'h' => 'Type of Grant', 'w' => '16%', 'ph' => 'e.g. DU / MoHERI'],
            ['f' => 'funder', 'h' => 'Funding Body', 'w' => '20%', 'ph' => 'Funding body'],
            ['f' => 'amount', 'h' => 'Funded Amount', 'w' => '16%', 'ph' => 'Amount'],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '8%', 't' => 'rating'],
        ],
        'label' => 'Group 2D Entries',
    ],
    'g2e' => [
        'cols' => [
            ['f' => 'title', 'h' => 'Title of Book', 'w' => '24%', 'ph' => 'Book title'],
            ['f' => 'authorship', 'h' => 'Authorship', 'w' => '14%', 'o' => ['Sole Author', 'First Author', 'Second Author or Lone Author from DU', 'Editor']],
            ['f' => 'indexing', 'h' => 'Indexing', 'w' => '14%', 'o' => $cdIndexing],
            ['f' => 'publisher', 'h' => 'Publisher', 'w' => '18%', 'ph' => 'Publisher'],
            ['f' => 'scope', 'h' => 'National/International', 'w' => '14%', 'o' => $cdScope],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '8%', 't' => 'rating'],
        ],
        'label' => 'Group 2E Entries',
    ],
    'g2f' => [
        'cols' => [
            ['f' => 'title', 'h' => 'Title of Book Chapter', 'w' => '22%', 'ph' => 'Chapter title'],
            ['f' => 'book', 'h' => 'Book', 'w' => '16%', 'ph' => 'Book name'],
            ['f' => 'authorship', 'h' => 'Authorship', 'w' => '13%', 'o' => ['Sole Author', 'First Author', 'Second Author or Lone Author from DU', 'Editor']],
            ['f' => 'indexing', 'h' => 'Indexing', 'w' => '13%', 'o' => $cdIndexing],
            ['f' => 'publisher', 'h' => 'Publisher', 'w' => '14%', 'ph' => 'Publisher'],
            ['f' => 'scope', 'h' => 'National/International', 'w' => '12%', 'o' => $cdScope],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '8%', 't' => 'rating'],
        ],
        'label' => 'Group 2F Entries',
    ],
    'g3a' => [
        'cols' => [
            ['f' => 'title', 'h' => 'Title of Conference / Symposium / Workshop', 'w' => '28%', 'ph' => 'Event title'],
            ['f' => 'paper', 'h' => 'Title of Paper Presented', 'w' => '24%', 'ph' => 'Paper title (if any)'],
            ['f' => 'scope', 'h' => 'National/International', 'w' => '15%', 'o' => $cdScope],
            ['f' => 'authorship', 'h' => 'Authorship', 'w' => '15%', 'o' => ['Presenter', 'Lone Author', 'First Author', 'Co-Author']],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '8%', 't' => 'rating'],
        ],
        'label' => 'Group 3A Entries',
    ],
    'g3b' => [
        'cols' => [
            ['f' => 'journal', 'h' => 'Name of Journal', 'w' => '56%', 'ph' => 'Journal name'],
            ['f' => 'indexing', 'h' => 'Indexing', 'w' => '24%', 'o' => array_merge($cdIndexing, ['Journal with Impact Factor'])],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '8%', 't' => 'rating'],
        ],
        'label' => 'Group 3B Entries',
    ],
    'g3c' => [
        'cols' => [
            ['f' => 'title', 'h' => 'Details of Reviewership', 'w' => '56%', 'ph' => 'Details of the reviewed work'],
            ['f' => 'nature', 'h' => 'Nature of Reviewership', 'w' => '24%', 'ph' => 'e.g. Journals or Conference Paper'],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '8%', 't' => 'rating'],
        ],
        'label' => 'Group 3C Entries',
    ],
    'g3d' => [
        'cols' => [
            ['f' => 'title', 'h' => 'Title of Research Paper', 'w' => '28%', 'ph' => 'Paper title'],
            ['f' => 'authorship', 'h' => 'Authorship', 'w' => '16%', 'o' => $cdAuthorship],
            ['f' => 'journal', 'h' => 'Title of Journal', 'w' => '22%', 'ph' => 'Journal name'],
            ['f' => 'indexing', 'h' => 'Indexing', 'w' => '16%', 'o' => $cdIndexing],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '8%', 't' => 'rating'],
        ],
        'label' => 'Group 3D Entries',
    ],
    'g4' => [
        'cols' => [
            ['f' => 'title', 'h' => 'Activity', 'w' => '26%', 'ph' => 'Activity name'],
            ['f' => 'detail', 'h' => 'Details of Activity', 'w' => '34%', 'ph' => 'Details'],
            ['f' => 'evidence', 'h' => 'Evidence', 'w' => '20%', 'ph' => 'Yes / document reference'],
            ['f' => 'rating', 'h' => 'Rating', 'w' => '8%', 't' => 'rating'],
        ],
        'label' => 'Group 4 Entries',
    ],
];

$cdParent = [
    'g1a' => 'g1', 'g1b' => 'g1',
    'g2a' => 'g2', 'g2b' => 'g2', 'g2c' => 'g2', 'g2d' => 'g2', 'g2e' => 'g2', 'g2f' => 'g2',
    'g3a' => 'g3', 'g3b' => 'g3', 'g3c' => 'g3', 'g3d' => 'g3',
    'g4' => 'g4',
];

$cdCaps = ['g1' => 5, 'g2' => 3, 'g3' => 2, 'g4' => 1];

/** One <table> block: header, every stored row (first row included), add button. */
$cdBlock = static function (string $g, string $addLabel) use ($cdGroups, $cdTable, $cdRow, $cdEntries): void {
    $entries = $cdEntries($cdGroups[$g]['label']);
    [$thead, $rowTpl] = $cdTable($g, $cdGroups[$g]['cols']);
    ?>
    <div class="rd-table-wrap">
        <table class="rd-table" id="<?= htmlspecialchars($g) ?>Table">
            <?= $thead ?>
            <tbody id="<?= htmlspecialchars($g) ?>Rows">
                <?php if (empty($entries)): ?>
                    <?= $rowTpl ?>
                <?php else: ?>
                    <?php foreach ($entries as $entry): ?>
                        <?= $cdRow($cdGroups[$g]['cols'], $g, $entry) ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <button type="button" class="rd-add" onclick="rdAdd('<?= htmlspecialchars($g) ?>')"><?= htmlspecialchars($addLabel) ?></button>
    <?php
};

$cdLayout = [
    [
        'g' => 'g2',
        'title' => 'Group 2: Research Grants, Consultancy, Books & Book Chapters',
        'cap' => 3,
        'subs' => [
            ['g' => 'g2a', 't' => 'A. Research Grants from DU, MoHERI or Other Funding Bodies', 'add' => '+ Add Grant'],
            ['g' => 'g2b', 't' => 'B. Registered Patents with University Affiliation (National/International)', 'add' => '+ Add Patent'],
            ['g' => 'g2c', 't' => 'C. Consultancy Activities with University Affiliation (National/International)', 'add' => '+ Add Consultancy'],
            ['g' => 'g2d', 't' => 'D. Research Grants from DU, MoHERI or Other Funding Bodies for Collaborative Research with Students', 'add' => '+ Add Grant'],
            ['g' => 'g2e', 't' => 'E. Books (National/International)', 'add' => '+ Add Book'],
            ['g' => 'g2f', 't' => 'F. Book Chapter (National/International)', 'add' => '+ Add Chapter'],
        ],
    ],
    [
        'g' => 'g3',
        'title' => 'Group 3: Conferences, Symposia & Workshops, Editorial Board Memberships, Reviewership, Research Papers in Specified Databases',
        'cap' => 2,
        'subs' => [
            ['g' => 'g3a', 't' => 'A. Conferences, Symposia & Workshops', 'add' => '+ Add Entry', 'note' => 'If the conference proceedings are indexed, an additional 0.5 rating point is given.'],
            ['g' => 'g3b', 't' => 'B. Editorial Board Memberships', 'add' => '+ Add Entry'],
            ['g' => 'g3c', 't' => 'C. Reviewership', 'add' => '+ Add Entry'],
            ['g' => 'g3d', 't' => 'D. Research Paper Published in Specified Database', 'add' => '+ Add Entry'],
        ],
    ],
    [
        'g' => 'g4',
        'title' => 'Group 4: Any other Research Activity',
        'cap' => 1,
        'subs' => [
            ['g' => 'g4', 't' => null, 'add' => '+ Add Activity'],
        ],
    ],
];

// JS add-row templates, generated from the same column definitions.
$cdTemplates = [];
foreach ($cdGroups as $cg => $cfg) {
    $cdTemplates[$cg] = $cdRow($cfg['cols'], $cg, []);
}
?>
<div class="card form-card">
    <h4 class="form-card-title">Appendix C: Research &amp; Scholarly Activities</h4>
    <p class="muted form-card-desc">
        Complete every group. Ratings are entered by the faculty member and verified by the Department Chairperson.
        Caps: Group 2 = 3, Group 3 = 2, Group 4 = 1, appendix total = 5 points.
    </p>

    <div class="appendix-section">
        <div class="rd-group">
            <div class="rd-group-title">Group 1: Research Publication</div>

            <div class="rd-sub-title">Mandatory Requirement</div>
            <?php $cdBlock('g1a', '+ Add Publication'); ?>

            <div class="rd-sub-title" style="margin-top:14px;">Additional Publications</div>
            <?php $cdBlock('g1b', '+ Add Publication'); ?>

            <div class="appendix-notes" style="margin-top:6px;">
                <span>* The lecturers should provide details of indexing in the &lsquo;Journal&rsquo; section.</span>
            </div>
            <div class="rd-group-total"><span>Group 1 Total Score</span><span id="g1Total">0.00 / 5</span></div>
        </div>
    </div>

    <?php foreach ($cdLayout as $block): ?>
    <div class="appendix-section">
        <div class="rd-group">
            <div class="rd-group-title"><?= htmlspecialchars($block['title']) ?></div>
            <?php foreach ($block['subs'] as $sub): ?>
                <?php if ($sub['t'] !== null): ?>
                <div class="rd-sub-title"><?= htmlspecialchars($sub['t']) ?></div>
                <?php endif; ?>
                <?php if (!empty($sub['note'])): ?>
                <p class="muted" style="margin:-4px 0 6px; font-size:11px;"><?= htmlspecialchars($sub['note']) ?></p>
                <?php endif; ?>
                <?php $cdBlock($sub['g'], $sub['add']); ?>
            <?php endforeach; ?>
            <div class="rd-group-total">
                <span>Group <?= (int)substr($block['g'], 1) ?> Total Score (max <?= (int)$block['cap'] ?>)</span>
                <span id="<?= htmlspecialchars($block['g']) ?>Total">0.00 / <?= (int)$block['cap'] ?></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="scoring-final" id="cdFinalBar">
        <span class="scoring-final-label">Total Score &mdash; Appendix C</span>
        <span class="scoring-final-value" id="cdGrandTotal">0.00 / 5</span>
    </div>

    <div class="appendix-notes" style="margin-top:16px;">
        <span><strong>Group 1</strong> is uncapped within the appendix and is capped at 5 points in Section II.</span>
        <span><strong>Group 2</strong> is capped at 3 points, <strong>Group 3</strong> at 2 points and <strong>Group 4</strong> at 1 point.</span>
        <span>Groups 2 + 3 + 4 combined are capped at 3 points, and the Appendix C total at 5 points.</span>
        <span><strong>*</strong> The lecturers should provide details of indexing in the &lsquo;Journal&rsquo; section.</span>
    </div>
</div>

<script>
(function () {
    var templates = <?= json_encode($cdTemplates) ?>;
    var parent = <?= json_encode($cdParent) ?>;
    var caps = <?= json_encode($cdCaps) ?>;

    function rowsOf(g) {
        var body = document.getElementById(g + 'Rows');
        return body ? body.querySelectorAll('tr') : [];
    }

    function rawTotal(g) {
        var sum = 0;
        rowsOf(g).forEach(function (tr) {
            var inp = tr.querySelector('.rd-score-input');
            if (inp) sum += parseFloat(inp.value) || 0;
        });
        return sum;
    }

    function capped(g) {
        return Math.min(rawTotal(g), caps[g]);
    }

    function recalcAll() {
        var t = { g1: 0, g2: 0, g3: 0, g4: 0 };
        Object.keys(parent).forEach(function (g) {
            t[parent[g]] += rawTotal(g);
        });

        var c1 = Math.min(t.g1, caps.g1);
        var c2 = Math.min(t.g2, caps.g2);
        var c3 = Math.min(t.g3, caps.g3);
        var c4 = Math.min(t.g4, caps.g4);
        var g234 = Math.min(c2 + c3 + c4, 3);
        var total = Math.min(c1 + g234, 5);

        var g1El = document.getElementById('g1Total');
        if (g1El) {
            g1El.textContent = c1.toFixed(2) + ' / ' + caps.g1;
            g1El.parentNode.classList.toggle('over', t.g1 > caps.g1);
        }
        [['g2', c2], ['g3', c3], ['g4', c4]].forEach(function (pair) {
            var el = document.getElementById(pair[0] + 'Total');
            if (!el) return;
            el.textContent = pair[1].toFixed(2) + ' / ' + caps[pair[0]];
            el.parentNode.classList.toggle('over', t[pair[0]] > caps[pair[0]]);
        });

        var grand = document.getElementById('cdGrandTotal');
        if (grand) grand.textContent = total.toFixed(2) + ' / 5';
        var bar = document.getElementById('cdFinalBar');
        if (bar) bar.classList.toggle('over-cap', total >= 5 && (c1 + c2 + c3 + c4) > 5);
    }

    window.rdAdd = function (g) {
        var body = document.getElementById(g + 'Rows');
        var tpl = templates[g];
        if (!body || !tpl) return;
        var n = body.querySelectorAll('tr').length + 1;
        var tr = document.createElement('tr');
        tr.setAttribute('data-group', g);
        tr.innerHTML = tpl.replace('@@N@@', n);
        body.appendChild(tr);
        recalcAll();
    };

    window.rdRemove = function (btn) {
        var tr = btn.closest('tr');
        var g = tr.getAttribute('data-group');
        tr.remove();
        rowsOf(g).forEach(function (row, i) {
            row.querySelector('.rd-num').textContent = i + 1;
        });
        recalcAll();
    };

    document.addEventListener('input', function (e) {
        if (e.target.classList && e.target.classList.contains('rd-score-input')) recalcAll();
    });

    recalcAll();
})();
</script>

