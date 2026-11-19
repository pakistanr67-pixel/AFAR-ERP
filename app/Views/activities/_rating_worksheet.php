<?php
/**
 * Read-only Appendix E / Appendix F worksheet rendered on the record page.
 *
 * The Chairperson reads the returned peer review exactly the way the official
 * worksheet is printed: header fields, the 10 assessment elements with the
 * chosen mark in its rating column, the per-column Total, the Mean Rating,
 * then the comment, signature and date.
 *
 * Required: $rfView (config array) and $technicalDetails (parsed details).
 */
$rfElements = require __DIR__ . '/_rf_elements.php';

$rfRatings = [];
$rfRaw = trim((string)($technicalDetails[$rfView['ratingsStored']] ?? ''));
if ($rfRaw !== '') {
    $decoded = json_decode($rfRaw, true);
    if (is_array($decoded)) {
        foreach (array_slice($decoded, 0, 10) as $v) {
            $rfRatings[] = max(0, min(5, (int)$v));
        }
    }
}
while (count($rfRatings) < 10) {
    $rfRatings[] = 0;
}

$rfRated = array_filter($rfRatings, static fn(int $v): bool => $v > 0);
$rfSum = array_sum($rfRatings);
$rfMean = !empty($rfRated) ? number_format($rfSum / count($rfRated), 2) : '';
$rfStoredMean = trim((string)($technicalDetails[$rfView['meanStored']] ?? ''));
if ($rfStoredMean !== '') {
    // Stored means may be written as "3" or "3.5"; print them on the official
    // two-decimal scale of the worksheet (3.00, 4.80 …).
    $rfMean = is_numeric($rfStoredMean) ? number_format((float)$rfStoredMean, 2) : $rfStoredMean;
}

$rfColTotal = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
foreach ($rfRatings as $v) {
    if ($v > 0) {
        $rfColTotal[$v] += $v;
    }
}

$rfFields = [
    'Name of faculty' => trim((string)($activity['owner_name'] ?? '')),
    $rfView['personLabel'] => trim((string)($technicalDetails[$rfView['personStored']] ?? '')),
    'College and Department' => trim((string)($activity['department_name'] ?? '')),
    'Academic Year' => trim((string)($activity['academic_year_name'] ?? '')),
];
if (!empty($rfView['personLast'])) {
    // Appendix E prints the Chairperson after the context block, Appendix F
    // prints the peer reviewer second — both orders come from the worksheets.
    $rfFields = [
        'Name of faculty' => trim((string)($activity['owner_name'] ?? '')),
        'College and Department' => trim((string)($activity['department_name'] ?? '')),
        'Academic Year' => trim((string)($activity['academic_year_name'] ?? '')),
        $rfView['personLabel'] => trim((string)($technicalDetails[$rfView['personStored']] ?? '')),
    ];
}
?>
<div class="card form-card" style="margin-bottom:20px;">
    <div class="rf-worksheet-head">
        <span><?= htmlspecialchars($rfView['title']) ?></span>
        <span class="rf-worksheet-sub"><?= htmlspecialchars($rfView['subtitle']) ?></span>
    </div>

    <div class="appendix-section">
        <div class="row">
            <?php foreach ($rfFields as $rfLabel => $rfValue): ?>
            <div class="col">
                <label><?= htmlspecialchars($rfLabel) ?></label>
                <input type="text" value="<?= htmlspecialchars($rfValue !== '' ? $rfValue : '—') ?>" disabled>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="appendix-section">
        <p class="muted" style="margin:0 0 6px; font-size:12px;">
            Please read each of the statements below. The mark shown in the rating column is the value recorded for this appendix.
        </p>
        <div class="rf-scale">
            <strong>Rating Scale:</strong>
            <span>5 &ndash; Excellent</span><span>4 &ndash; Very Good</span><span>3 &ndash; Good</span>
            <span>2 &ndash; Fair</span><span>1 &ndash; Poor</span>
        </div>

        <div class="rf-table-wrap">
        <table class="rf-table">
            <thead>
                <tr>
                    <th class="rf-num" rowspan="2">#</th>
                    <th class="rf-elements-head" rowspan="2">Assessment Elements</th>
                    <th class="rf-rating-head" colspan="5">Rating</th>
                </tr>
                <tr>
                    <?php for ($v = 5; $v >= 1; $v--): ?>
                    <th class="rf-mark"><?= $v ?></th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rfElements as $i => $element): ?>
                <tr>
                    <td class="rf-num"><?= $i + 1 ?></td>
                    <td class="rf-label"><?= htmlspecialchars($element) ?></td>
                    <?php for ($v = 5; $v >= 1; $v--): ?>
                    <td class="<?= $rfRatings[$i] === $v ? 'rf-mark-cell' : 'rf-cell' ?>">
                        <?= $rfRatings[$i] === $v ? '&#9679;' : '' ?>
                    </td>
                    <?php endfor; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="rf-total-row">
                    <td class="rf-num"></td>
                    <td class="rf-label">Total</td>
                    <?php for ($v = 5; $v >= 1; $v--): ?>
                    <td class="rf-total-cell"><?= (int)$rfColTotal[$v] ?></td>
                    <?php endfor; ?>
                </tr>
                <tr class="rf-mean-row">
                    <td class="rf-num"></td>
                    <td class="rf-label">Mean Rating</td>
                    <td colspan="5" class="rf-mean-cell"><?= $rfMean !== '' ? htmlspecialchars($rfMean) . ' / 5' : '—' ?></td>
                </tr>
            </tfoot>
        </table>
        </div>
    </div>

    <div class="appendix-section">
        <label><?= htmlspecialchars($rfView['commentLabel']) ?></label>
        <div class="rf-comment-box"><?= $rfView['commentStored'] !== '' && trim((string)($technicalDetails[$rfView['commentStored']] ?? '')) !== '' ? nl2br(htmlspecialchars(trim((string)$technicalDetails[$rfView['commentStored']]))) : '<span class="muted">No comment recorded.</span>' ?></div>
    </div>

    <div class="appendix-section">
        <div class="row">
            <div class="col">
                <label><?= htmlspecialchars($rfView['signatureLabel']) ?></label>
                <input type="text" value="<?= htmlspecialchars(trim((string)($technicalDetails[$rfView['signatureStored']] ?? '')) ?: '—') ?>" disabled>
            </div>
            <div class="col">
                <label>Date</label>
                <input type="text" value="<?= htmlspecialchars(trim((string)($technicalDetails[$rfView['dateStored']] ?? '')) ?: '—') ?>" disabled>
            </div>
        </div>
    </div>

    <div class="appendix-notes" style="margin-top:16px;">
        <span><strong>NOTES:</strong></span>
        <?php foreach ($rfView['notes'] as $rfNoteNo => $rfNote): ?>
        <span><strong><?= $rfNoteNo + 1 ?>)</strong> <?= htmlspecialchars($rfNote) ?></span>
        <?php endforeach; ?>
    </div>
</div>
