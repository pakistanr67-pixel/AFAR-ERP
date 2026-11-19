<?php
/**
 * Appendix E (Self-Evaluation) and Appendix F (Peer Review Form).
 *
 * Both official worksheets share the same 10 assessment elements and the same
 * 5–1 rating scale; only the person signing and the stored keys differ. One
 * partial renders both so they can never drift apart.
 *
 * Required variables (set by create.php / edit.php before the include):
 *   $rf  — configuration array, see the defaults below.
 *
 * Controller mapping (ActivityController::collectTechnicalDetails):
 *   E (type 10) rd_eval_0..9, rd_chairperson, rd_comment, rd_signature, rd_date
 *   F (type 11) rd_peer_eval_0..9, rd_peer_reviewer, rd_peer_comment,
 *               rd_peer_signature, rd_peer_date
 */

$rf = array_merge([
    'title' => 'Appendix E: Self-Evaluation',
    'desc' => 'Read each statement and enter the numerical rating for all 10 elements. The mean rating is calculated automatically.',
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
    'context' => [],
    // Fields printed after the person field, so the worksheet order can be
    // Name of faculty | Peer Reviewer/Chairperson | College and Department |
    // Academic Year exactly like the official Appendix F.
    'contextTail' => [],
], is_array($rf ?? null) ? $rf : []);

$rfDetails = (isset($technicalDetails) && is_array($technicalDetails)) ? $technicalDetails : [];

// Context header (Name of faculty / College and Department / Academic Year) —
// derived, never posted: the official worksheet shows them as printed fields.
if (empty($rf['context'])) {
    $rfUser = null;
    if (class_exists('App\Services\AuthService')) {
        try {
            $rfUser = \App\Services\AuthService::user();
        } catch (\Throwable $e) {
            $rfUser = null;
        }
    }
    if (!empty($rfUser['name'])) {
        $rf['context']['Name of faculty'] = $rfUser['name'];
    }
    if (!empty($rfUser['department_name'])) {
        $rf['context']['College and Department'] = $rfUser['department_name'];
    }
    if (isset($activeYear['name']) && $activeYear['name'] !== '') {
        $rf['context']['Academic Year'] = $activeYear['name'];
    } elseif (isset($activity['academic_year']) && $activity['academic_year'] !== '') {
        $rf['context']['Academic Year'] = $activity['academic_year'];
    }
}

$rfRatings = [];
$rfRaw = trim((string)($rfDetails[$rf['ratingsStored']] ?? ''));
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

$rfElements = require __DIR__ . '/_rf_elements.php';
?>
<div class="card form-card">
    <h4 class="form-card-title"><?= htmlspecialchars($rf['title']) ?></h4>
    <p class="muted form-card-desc"><?= htmlspecialchars($rf['desc']) ?></p>

    <div class="appendix-section">
        <div class="row">
            <?php foreach ($rf['context'] as $ctxLabel => $ctxValue): ?>
            <div class="col">
                <label><?= htmlspecialchars((string)$ctxLabel) ?></label>
                <input type="text" value="<?= htmlspecialchars((string)$ctxValue) ?>" disabled>
            </div>
            <?php endforeach; ?>
            <div class="col">
                <label><?= htmlspecialchars($rf['personLabel']) ?></label>
                <input type="text" name="<?= htmlspecialchars($rf['personField']) ?>"
                       value="<?= htmlspecialchars((string)($rfDetails[$rf['personStored']] ?? '')) ?>"
                       placeholder="Full name" required>
            </div>
            <?php foreach ($rf['contextTail'] as $ctxLabel => $ctxValue): ?>
            <div class="col">
                <label><?= htmlspecialchars((string)$ctxLabel) ?></label>
                <input type="text" value="<?= htmlspecialchars((string)$ctxValue) ?>" disabled>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="appendix-section">
        <p class="muted" style="margin:0 0 6px; font-size:12px;">
            Please read each of the statements below and write the numerical rating in the appropriate box.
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
                    <td class="rf-cell">
                        <input type="radio" name="<?= htmlspecialchars($rf['ratingsField']) . $i ?>"
                               value="<?= $v ?>" <?= $rfRatings[$i] === $v ? 'checked' : '' ?>
                               <?= ($v === 5) ? 'required' : '' ?>>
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
                    <td class="rf-total-cell" data-rf-total="<?= $v ?>">0</td>
                    <?php endfor; ?>
                </tr>
                <tr class="rf-mean-row">
                    <td class="rf-num"></td>
                    <td class="rf-label">Mean Rating</td>
                    <td colspan="5" class="rf-mean-cell" id="rfMean">&mdash;</td>
                </tr>
            </tfoot>
        </table>
        </div>

        <p class="muted" id="rfHint" style="margin:6px 0 0; font-size:11px;">Rate all 10 elements to complete this appendix.</p>
    </div>

    <div class="appendix-section">
        <label><?= htmlspecialchars($rf['commentLabel']) ?></label>
        <textarea name="<?= htmlspecialchars($rf['commentField']) ?>" rows="4"
                  placeholder="Comments<?= $rf['meanStored'] === 'Mean Rating' ? ' — required if the mean rating is 5' : '' ?>"
        ><?= htmlspecialchars((string)($rfDetails[$rf['commentStored']] ?? '')) ?></textarea>
    </div>

    <div class="appendix-section">
        <div class="row">
            <div class="col">
                <label><?= htmlspecialchars($rf['signatureLabel']) ?></label>
                <input type="text" name="<?= htmlspecialchars($rf['signatureField']) ?>"
                       value="<?= htmlspecialchars((string)($rfDetails[$rf['signatureStored']] ?? '')) ?>"
                       placeholder="Typed full name">
            </div>
            <div class="col">
                <label>Date</label>
                <input type="date" name="<?= htmlspecialchars($rf['dateField']) ?>"
                       value="<?= htmlspecialchars((string)($rfDetails[$rf['dateStored']] ?? '')) ?>">
            </div>
        </div>
    </div>

    <div class="appendix-notes" style="margin-top:16px;">
        <span><strong>NOTES:</strong></span>
        <?php foreach ($rf['notes'] as $n => $note): ?>
        <span><strong><?= $n + 1 ?>)</strong> <?= htmlspecialchars($note) ?></span>
        <?php endforeach; ?>
    </div>
</div>

<script>
(function () {
    var field = <?= json_encode($rf['ratingsField']) ?>;
    var total = 0, rated = 0;
    var colTotal = {5: 0, 4: 0, 3: 0, 2: 0, 1: 0};
    function recalc() {
        total = 0; rated = 0;
        colTotal = {5: 0, 4: 0, 3: 0, 2: 0, 1: 0};
        for (var i = 0; i < 10; i++) {
            var checked = document.querySelector('input[name="' + field + i + '"]:checked');
            if (checked) {
                var v = parseInt(checked.value, 10);
                total += v;
                colTotal[v] += v;
                rated++;
            }
        }
        // Official worksheet: each Total cell sums the marks that column earned
        // (e.g. eight 5s = 40, two 4s = 8), and Mean Rating = total / rated.
        for (var c = 5; c >= 1; c--) {
            var cell = document.querySelector('[data-rf-total="' + c + '"]');
            if (cell) cell.textContent = String(colTotal[c]);
        }
        var mean = document.getElementById('rfMean');
        var hint = document.getElementById('rfHint');
        if (mean) mean.textContent = rated ? (total / rated).toFixed(2) + ' / 5' : '—';
        if (hint) {
            hint.textContent = rated === 10
                ? 'All 10 elements rated.'
                : 'Rate all 10 elements to complete this appendix (' + rated + '/10 done).';
        }
    }
    document.addEventListener('change', function (e) {
        if (e.target.name && e.target.name.indexOf(field) === 0) recalc();
    });
    recalc();
})();
</script>
