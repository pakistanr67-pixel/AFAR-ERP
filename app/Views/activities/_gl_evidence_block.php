<?php
/**
 * Appendix B — Guest-lecture evidence checklist (module 7).
 *
 * One comparison grid: Fall on the left, Spring on the right, and every
 * checklist item occupies the same line in both semesters so the reader can
 * compare them at a glance. Rows are grouped (before / during / after the
 * session) and the per-item "Attach file" control is revealed only once the
 * row is ticked — progressive disclosure, so the sheet reads as a checklist
 * rather than a wall of upload controls.
 *
 * Shared by activities/create.php and activities/edit.php.
 *
 * Input:
 *   $glTerms = [
 *     'Fall'   => ['checked' => [slug, …], 'existing' => [slug => [id,file_name,size_bytes]], 'activityId' => int],
 *     'Spring' => [ … same … ],
 *   ]
 *
 * Field names are fixed by ActivityController::saveEvidenceAttachments():
 *   gl_evidence_{fall|spring}[]              tick boxes
 *   gl_evidence_file_{fall|spring}[{slug}]   per-item uploads
 *
 * The 15 labels below must stay in sync with
 * ActivityController::GUEST_LECTURE_EVIDENCE.
 */

$glEvidenceItems = [
    'invitation_email' => 'Invitation email',
    'invitation_letter' => 'Invitation letter',
    'programme_agenda' => 'Programme / agenda',
    'session_abstract' => 'Session description / learning outcomes',
    'presentation_slides' => 'Presentation slides',
    'cover_page' => 'Cover page',
    'poster_flyer' => 'Poster / flyer',
    'photographs' => 'Photographs',
    'video_recording' => 'Video recording',
    'attendance_sheet' => 'Attendance sheet',
    'certificate' => 'Certificate',
    'participant_feedback' => 'Participant feedback / evaluation',
    'session_report' => 'Post-session report / reflection',
    'host_confirmation' => 'Host confirmation / thank-you letter',
    'media_coverage' => 'Media coverage / proceedings reference',
];

$glGroups = [
    ['title' => 'Before the session', 'items' => [
        'invitation_email', 'invitation_letter', 'programme_agenda', 'session_abstract',
    ]],
    ['title' => 'During the session', 'items' => [
        'presentation_slides', 'cover_page', 'poster_flyer', 'photographs', 'video_recording',
    ]],
    ['title' => 'Verification &amp; outcomes', 'items' => [
        'attendance_sheet', 'certificate', 'participant_feedback', 'session_report',
        'host_confirmation', 'media_coverage',
    ]],
];

// Normalise the caller input; default to both semesters, untouched.
$glTerms = is_array($glTerms ?? null) ? $glTerms : [];
foreach (['Fall', 'Spring'] as $glDefaultTerm) {
    if (!array_key_exists($glDefaultTerm, $glTerms)) {
        $glTerms[$glDefaultTerm] = [];
    }
}
foreach ($glTerms as $glTermName => $glCfg) {
    $glTerms[$glTermName] = [
        'checked' => array_values(array_filter((array)($glCfg['checked'] ?? []), 'is_string')),
        'existing' => is_array($glCfg['existing'] ?? null) ? $glCfg['existing'] : [],
        'activityId' => (int)($glCfg['activityId'] ?? 0),
    ];
}

$glTotal = count($glEvidenceItems);
$glGrand = $glTotal * count($glTerms);

$glFmtSize = static function (int $bytes): string {
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    return ($bytes >= 10240 ? (string)round($bytes / 1024) : (string)round($bytes / 1024, 1)) . ' KB';
};
?>
<div class="appendix-section ev-panel" id="evPanel" data-ev-panel data-ev-total="<?= (int)$glGrand ?>">
    <div class="ev-head">
        <div class="ev-head-text">
            <h4 class="ev-title">Evidence checklist &mdash; Guest lectures</h4>
            <p class="ev-sub">
                Tick an item to reveal <strong>Attach file</strong>, then upload one supporting file
                (PDF, JPG, PNG, DOC(X), PPT(X), XLS(X) &mdash; max 5&nbsp;MB each).
            </p>
        </div>
        <div class="ev-stats" role="status" aria-live="polite">
            <span class="ev-stat"><strong data-ev-held>0</strong> / <?= (int)$glGrand ?> held</span>
            <span class="ev-stat"><strong data-ev-files>0</strong> <span data-ev-words>files</span> attached</span>
        </div>
    </div>
    <div class="ev-progress" aria-hidden="true"><span data-ev-bar></span></div>

    <div class="ev-scroll">
        <div class="ev-grid">
            <?php foreach ($glTerms as $glTermName => $glCfg): ?>
            <div class="ev-term-head">
                <span class="ev-badge"><?= htmlspecialchars($glTermName) ?></span>
                <span class="ev-col-count">
                    <strong data-ev-held-term="<?= htmlspecialchars($glTermName) ?>">0</strong>
                    / <?= (int)$glTotal ?> held
                </span>
            </div>
            <?php endforeach; ?>

            <?php foreach ($glGroups as $glGroup): ?>
            <p class="ev-group-title ev-group-span"><?= $glGroup['title'] ?></p>
                <?php foreach ($glGroup['items'] as $glSlug): ?>
                    <?php if (!isset($glEvidenceItems[$glSlug])) { continue; } ?>
                    <?php
                    $glLabel = $glEvidenceItems[$glSlug];
                    foreach ($glTerms as $glTermName => $glCfg):
                        $glT = strtolower($glTermName);
                        $glId = 'gl_' . $glT . '_' . $glSlug;
                        $glOn = in_array($glSlug, $glCfg['checked'], true);
                        $glEx = $glCfg['existing'][$glSlug] ?? null;
                        $glHasEx = is_array($glEx) && $glCfg['activityId'] > 0;
                        $glDispName = '';
                        $glDispSize = '';
                        if ($glHasEx) {
                            $glDispName = (string)($glEx['file_name'] ?? '');
                            $glStoredPrefix = $glTermName . ' - Guest Lecture - ' . $glLabel . ' - ';
                            if (strncmp($glDispName, $glStoredPrefix, strlen($glStoredPrefix)) === 0) {
                                $glDispName = substr($glDispName, strlen($glStoredPrefix));
                            }
                            $glDispSize = $glFmtSize((int)($glEx['size_bytes'] ?? 0));
                        }
                    ?>
                    <div class="ev-item ev-item--<?= $glT ?><?= $glOn ? ' is-held' : '' ?><?= $glHasEx ? ' has-file' : '' ?>"
                         data-ev-row data-ev-term="<?= htmlspecialchars($glTermName) ?>">
                        <input type="checkbox" class="ev-box" id="<?= htmlspecialchars($glId) ?>"
                               name="gl_evidence_<?= $glT ?>[]" value="<?= htmlspecialchars($glSlug) ?>"<?= $glOn ? ' checked' : '' ?> data-ev-check>
                        <label class="ev-label" for="<?= htmlspecialchars($glId) ?>"><span class="ev-term-tag"><?= htmlspecialchars($glTermName) ?></span><?= htmlspecialchars($glLabel) ?></label>
                        <div class="ev-actions">
                            <?php if ($glHasEx): ?>
                            <a class="ev-file ev-file-existing" target="_blank" rel="noopener"
                               href="<?= htmlspecialchars(url('/activities/' . $glCfg['activityId'] . '/attachments/' . (int)$glEx['id'])) ?>"
                               title="<?= htmlspecialchars($glEx['file_name'] ?? '') ?> — open in a new tab">
                                <span class="ev-file-name"><?= htmlspecialchars($glDispName) ?></span>
                                <span class="ev-file-size"><?= htmlspecialchars($glDispSize) ?></span>
                            </a>
                            <?php endif; ?>
                            <span class="ev-pending" data-ev-pending hidden title="">
                                <span class="ev-file-name" data-ev-pending-name></span>
                                <button type="button" class="ev-clear" data-ev-clear
                                        aria-label="Remove the selected file" title="Remove the selected file">&times;</button>
                            </span>
                            <label class="ev-attach" title="Attach a supporting file (max 5 MB)">
                                <span class="ev-attach-on">Attach file</span>
                                <span class="ev-attach-off">Replace</span>
                                <input type="file" data-ev-file
                                       aria-label="Attach or replace the file for <?= htmlspecialchars($glLabel) ?>"
                                       name="gl_evidence_file_<?= $glT ?>[<?= htmlspecialchars($glSlug) ?>]"
                                       accept=".pdf,.png,.jpg,.jpeg,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip">
                            </label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <p class="ev-error" data-ev-error hidden></p>
</div>

<script>
(function () {
    var panel = document.getElementById('evPanel');
    if (!panel || panel.getAttribute('data-ev-ready')) { return; }
    panel.setAttribute('data-ev-ready', '1');

    var MAX_BYTES = 5 * 1024 * 1024;
    var total = parseInt(panel.getAttribute('data-ev-total'), 10) || 1;
    var heldEl = panel.querySelector('[data-ev-held]');
    var filesEl = panel.querySelector('[data-ev-files]');
    var wordsEl = panel.querySelector('[data-ev-words]');
    var barEl = panel.querySelector('[data-ev-bar]');
    var errEl = panel.querySelector('[data-ev-error]');

    function refresh() {
        var held = 0, files = 0, perTerm = {};
        panel.querySelectorAll('[data-ev-row]').forEach(function (row) {
            var term = row.getAttribute('data-ev-term') || '';
            var chk = row.querySelector('[data-ev-check]');
            var pend = row.querySelector('[data-ev-pending]');
            var ex = row.querySelector('.ev-file-existing');
            var heldNow = !!(chk && chk.checked);
            var hasFile = !!(pend && !pend.hidden) || !!ex;
            if (!perTerm[term]) { perTerm[term] = 0; }
            if (heldNow) { held++; perTerm[term]++; }
            row.classList.toggle('is-held', heldNow);
            row.classList.toggle('has-file', hasFile);
            if (hasFile) { files++; }
        });
        Object.keys(perTerm).forEach(function (term) {
            var el = panel.querySelector('[data-ev-held-term="' + term + '"]');
            if (el) { el.textContent = perTerm[term]; }
        });
        if (heldEl) { heldEl.textContent = held; }
        if (filesEl) { filesEl.textContent = files; }
        if (wordsEl) { wordsEl.textContent = files === 1 ? 'file' : 'files'; }
        if (barEl) { barEl.style.width = Math.round((files / total) * 100) + '%'; }
    }

    function showError(msg) { if (errEl) { errEl.textContent = msg; errEl.hidden = false; } }
    function clearError() { if (errEl) { errEl.textContent = ''; errEl.hidden = true; } }

    panel.addEventListener('change', function (e) {
        var t = e.target;
        if (!t || !t.matches) { return; }

        if (t.matches('[data-ev-file]')) {
            var row = t.closest('[data-ev-row]');
            var pend = row.querySelector('[data-ev-pending]');
            var nameEl = row.querySelector('[data-ev-pending-name]');
            var chk = row.querySelector('[data-ev-check]');
            var file = t.files && t.files[0];
            clearError();
            if (!file) {
                pend.hidden = true;
                pend.title = '';
                refresh();
                return;
            }
            if (file.size > MAX_BYTES) {
                t.value = '';
                pend.hidden = true;
                pend.title = '';
                showError('“' + file.name + '” is ' + (file.size / 1048576).toFixed(1) +
                    ' MB and exceeds the 5 MB limit — it was not attached. Please upload a smaller file.');
                refresh();
                return;
            }
            nameEl.textContent = file.name;
            pend.title = file.name;
            pend.hidden = false;
            if (chk && !chk.checked) { chk.checked = true; }
            refresh();
            return;
        }

        if (t.matches('[data-ev-check]')) {
            if (!t.checked) {
                var r2 = t.closest('[data-ev-row]');
                var f2 = r2.querySelector('[data-ev-file]');
                var p2 = r2.querySelector('[data-ev-pending]');
                if (f2) { f2.value = ''; }
                if (p2) { p2.hidden = true; p2.title = ''; }
            }
            refresh();
        }
    });

    panel.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('[data-ev-clear]') : null;
        if (!btn) { return; }
        var row = btn.closest('[data-ev-row]');
        var file = row.querySelector('[data-ev-file]');
        var pend = row.querySelector('[data-ev-pending]');
        if (file) { file.value = ''; }
        if (pend) { pend.hidden = true; pend.title = ''; }
        clearError();
        refresh();
    });

    refresh();
})();
</script>
