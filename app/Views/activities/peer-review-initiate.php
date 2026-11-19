<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <a href="<?= htmlspecialchars(url('/activities/modules')) ?>">AFAR Appendices</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">Initiate Peer Review</span>
</div>

<div class="page-hero">
    <span class="page-kicker">Appendix F &middot; Confidential</span>
    <h1 class="hero-title">Initiate a Peer Review</h1>
    <p class="hero-text">As Chairperson, select the faculty member being reviewed and assign a peer reviewer from your department. The reviewer completes Appendix F and returns it directly to you; the subject faculty member is not notified and cannot see the form.</p>
    <div class="pill-row" style="margin-top:12px;">
        <span class="pill">Chairperson initiated</span>
        <span class="pill">Chair &ndash; Reviewer &ndash; Chair</span>
        <span class="pill">Hidden from subject faculty</span>
    </div>
</div>

<div class="row">
    <div class="col col-side" style="max-width: 380px;">
        <div class="card note-panel">
            <h3>Confidentiality Rules</h3>
            <ul class="list-clean">
                <li>Only the Chairperson initiates an Appendix F peer review.</li>
                <li>The assigned peer reviewer completes and submits the form.</li>
                <li>The form returns directly to the Chairperson.</li>
                <li>The subject faculty member is never notified, listed, or able to open the record.</li>
                <li>A mean rating of 5 must be justified in the reviewer's comments.</li>
            </ul>
        </div>
    </div>
    <div class="col">
        <div class="card">
            <h3 style="margin-bottom:6px;">Peer Review Assignment</h3>
            <p class="muted" style="font-size:13px; margin-bottom:18px;">
                Academic year:
                <strong><?= htmlspecialchars($activeYear['name'] ?? $activeYear['label'] ?? 'No active year') ?></strong>
            </p>

            <?php if (empty($faculty)): ?>
                <div class="empty-state">No active faculty members are available in your department. Add faculty accounts before initiating a peer review.</div>
            <?php else: ?>
                <form action="<?= htmlspecialchars(url('/peer-reviews/initiate')) ?>" method="POST" class="stack" id="peerReviewInitiateForm">
                    <?= csrf_field() ?>

                    <div>
                        <label>Faculty Member Being Reviewed</label>
                        <select name="subject_user_id" required>
                            <option value="">Select faculty...</option>
                            <?php foreach ($faculty as $member): ?>
                                <option value="<?= (int)$member['id'] ?>" <?= (int)($old['subject_user_id'] ?? 0) === (int)$member['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($member['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label>Assigned Peer Reviewer</label>
                        <select name="reviewer_user_id" required>
                            <option value="">Select peer reviewer...</option>
                            <?php foreach ($faculty as $member): ?>
                                <option value="<?= (int)$member['id'] ?>" <?= (int)($old['reviewer_user_id'] ?? 0) === (int)$member['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($member['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="muted text-xs" style="margin-top:6px;">The reviewer must be a different faculty member from the person being reviewed.</p>
                    </div>

                    <div class="hero-actions">
                        <button class="btn" type="submit">Initiate Confidential Peer Review</button>
                        <a class="btn ghost" href="<?= htmlspecialchars(url('/activities/modules')) ?>">Cancel</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
