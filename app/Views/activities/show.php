<?php
$status = (string)$activity['status'];
$createdAt = isset($activity['created_at']) ? strtotime((string)$activity['created_at']) : time();
$hoursOpen = max(0, (int)floor((time() - $createdAt) / 3600));
$slaClass = 'sla-good';
$slaLabel = 'On track';
if ($hoursOpen >= 72) {
    $slaClass = 'sla-overdue';
    $slaLabel = 'Overdue';
} elseif ($hoursOpen >= 36) {
    $slaClass = 'sla-watch';
    $slaLabel = 'Review needed';
}
$workflow = [
    'draft' => ['label' => 'Draft Saved', 'desc' => 'Record created and saved as draft', 'done' => true],
    'submitted' => ['label' => 'Submitted for Review', 'desc' => 'Faculty has submitted for HODiv review', 'done' => in_array($status, ['submitted', 'hod_approved', 'admin_approved', 'rejected'], true)],
    'hod_approved' => ['label' => 'HODiv Approval', 'desc' => 'Department head has reviewed and approved', 'done' => in_array($status, ['hod_approved', 'admin_approved'], true)],
    'admin_approved' => ['label' => 'Final Approval', 'desc' => 'Administrative sign-off complete', 'done' => $status === 'admin_approved'],
];

$statusFormatted = status_label($status);

// Appendix E and F are official rating worksheets. On the record page they are
// rendered as the printed worksheet instead of a raw key/value dump, so the
// Chairperson reads exactly what the reviewer signed. The keys consumed here
// are skipped in the generic technical-details list below.
$rfView = null;
$rfSkipKeys = [];
if ($isPeerReview) {
    $rfView = [
        'title' => 'Appendix F: Peer Review Form',
        'subtitle' => 'Confidential — Chairperson to assigned peer reviewer to Chairperson',
        'ratingsStored' => 'Peer Assessment Ratings',
        'meanStored' => 'Peer Mean Rating',
        'personLabel' => 'Peer Reviewer',
        'personStored' => 'Peer Reviewer',
        'commentLabel' => "Reviewer's Comment",
        'commentStored' => 'Peer Comment',
        'signatureLabel' => "Reviewer's Signature",
        'signatureStored' => 'Peer Signature',
        'dateStored' => 'Peer Date',
        'notes' => [
            'The peer reviewer will submit the completed "Peer Review Form" to the Chairperson of the Department directly without disclosing it to the concerned faculty.',
            'In case the mean rating is 5 it has to be justified by the peer reviewer in his/her comments.',
        ],
    ];
} elseif ((int)$activity['activity_type_id'] === 10) {
    $rfView = [
        'title' => 'Appendix E: Self-Evaluation',
        'subtitle' => 'Completed by the faculty member and submitted to the Chairperson',
        'personLast' => true,
        'ratingsStored' => 'Assessment Ratings',
        'meanStored' => 'Mean Rating',
        'personLabel' => 'Name of Chairperson',
        'personStored' => 'Chairperson',
        'commentLabel' => 'Comment',
        'commentStored' => 'Comment',
        'signatureLabel' => 'Signature',
        'signatureStored' => 'Signature',
        'dateStored' => 'Date',
        'notes' => [
            'The self-evaluation has to be completed by each faculty and submitted to the Chairperson of the Department along with the Annual Faculty Activity Report (AFAR).',
            'In case the mean rating is 5 it has to be justified by the faculty in his/her comments.',
        ],
    ];
}
if ($rfView) {
    $rfSkipKeys = array_values(array_filter([
        $rfView['ratingsStored'],
        $rfView['meanStored'],
        $rfView['personStored'],
        $rfView['commentStored'],
        $rfView['signatureStored'],
        $rfView['dateStored'],
    ], static fn(string $k): bool => $k !== ''));
}
?>

<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <a href="<?= htmlspecialchars(url('/activities')) ?>">Activities</a>
    <span class="bc-sep">/</span>
    <span class="bc-current"><?= htmlspecialchars($activity['title']) ?></span>
</div>

<div class="page-hero">
    <span class="page-kicker">Activity Detail</span>
    <h1 class="hero-title"><?= htmlspecialchars($activity['title']) ?></h1>
    <p class="hero-text">Review submission details and take approval actions based on your role permissions.</p>
    <div class="hero-actions">
        <span class="status-pill status-<?= htmlspecialchars($status) ?>"><?= htmlspecialchars($statusFormatted) ?></span>
        <span class="sla-pill <?= $slaClass ?>"><?= htmlspecialchars($slaLabel) ?> &middot; <?= $hoursOpen ?>h elapsed</span>
        <?php
        $canManageRecord = ($user['role_name'] ?? '') === 'Faculty'
            ? ((int)$activity['user_id'] === (int)($user['id'] ?? 0) && !$isAppendixA)
            : (($user['role_name'] ?? '') === 'Secretary' && $isAppendixA && (int)$activity['department_id'] === (int)($user['department_id'] ?? -1));
        ?>
        <?php if ($canManageRecord && in_array($status, ['draft', 'rejected'], true)): ?>
            <a class="btn" href="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/edit')) ?>"><?= $status === 'rejected' ? 'Revise' : 'Edit' ?></a>
            <?php if ($status === 'draft'): ?>
                <form action="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/delete')) ?>" method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this draft?');">
                    <?= csrf_field() ?>
                    <button class="btn danger" type="submit">Delete</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
        <a class="btn ghost" href="<?= htmlspecialchars(url('/activities')) ?>">Back to List</a>
    </div>
</div>

<?php if ($rfView): ?>
    <?php require __DIR__ . '/_rating_worksheet.php'; ?>
<?php endif; ?>

<div class="row">
    <div class="col">
        <!-- Approval Workflow -->
        <div class="card">
            <div class="section-title"><h3>Approval Workflow</h3></div>
            <div class="stack" style="gap:18px;">
                <?php $stepNo = 1; ?>
                <?php foreach ($workflow as $key => $step): ?>
                    <div class="process-step">
                        <div class="process-dot <?= $step['done'] ? '' : 'muted' ?>"><?= $stepNo ?></div>
                        <div>
                            <strong style="font-size:14px;"><?= htmlspecialchars($step['label']) ?></strong><br>
                            <span class="muted" style="font-size:13px;"><?= htmlspecialchars($step['desc']) ?></span><br>
                            <span style="font-size:12px; font-weight:600; color:<?= $step['done'] ? 'var(--success)' : '#94a3b8' ?>; margin-top:4px; display:inline-block;">
                                <?= $step['done'] ? '&#10003; Completed' : '&#9679; Pending' ?>
                            </span>
                        </div>
                    </div>
                    <?php $stepNo++; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Submission Summary -->
        <div class="card">
            <div class="section-title"><h3>Submission Summary</h3></div>
            <ul class="list-clean">
                <li><strong>Module:</strong> <?= htmlspecialchars($activity['activity_type_name']) ?></li>
                <li><strong>Academic Year:</strong> <?= htmlspecialchars($activity['academic_year_name']) ?></li>
                <li>
                    <strong>Faculty:</strong>
                    <?= htmlspecialchars((string)($activity['owner_name'] ?? '—')) ?>
                    <?php if (!empty($activity['owner_designation'])): ?>
                        <span class="muted">(<?= htmlspecialchars((string)$activity['owner_designation']) ?>)</span>
                    <?php endif; ?>
                </li>
                <?php if (!empty($activity['department_name'])): ?>
                    <li><strong>Department:</strong> <?= htmlspecialchars((string)$activity['department_name']) ?></li>
                <?php endif; ?>
                <?php if (!empty($activity['entered_by_name'])): ?>
                    <li>
                        <strong>Compiled by:</strong>
                        <?= htmlspecialchars((string)$activity['entered_by_name']) ?>
                        <?php if (!empty($activity['entered_by_designation'])): ?>
                            <span class="muted">(<?= htmlspecialchars((string)$activity['entered_by_designation']) ?>)</span>
                        <?php endif; ?>
                    </li>
                <?php endif; ?>
                <?php if (!empty($activity['peer_reviewer_name'])): ?>
                    <li><strong>Peer reviewer:</strong> <?= htmlspecialchars((string)$activity['peer_reviewer_name']) ?></li>
                <?php endif; ?>
                <li><strong>Current Status:</strong> <span class="status-pill status-<?= htmlspecialchars($status) ?>"><?= htmlspecialchars($statusFormatted) ?></span></li>
            </ul>
            <?php
            // Remaining audit fields (dates, venue, hours, evidence…) after the
            // worksheet keys have been rendered above.
            $otherDetails = array_filter(
                array_diff_key($technicalDetails, array_flip($rfSkipKeys)),
                static fn($v): bool => trim((string)$v) !== ''
            );
            ?>
            <?php if (!empty($otherDetails)): ?>
                <div style="margin-top:20px;">
                    <h4 style="margin-bottom:12px;">Technical Form Details</h4>
                    <ul class="list-clean">
                        <?php foreach ($otherDetails as $key => $value): ?>
                            <li><strong><?= htmlspecialchars($key) ?>:</strong> <?= htmlspecialchars($value) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <div style="margin-top:20px;">
                <h4 style="margin-bottom:12px;">Description</h4>
                <div class="soft-panel" style="color:var(--surface-ink); line-height:1.75; font-size:14px;">
                    <?= nl2br(htmlspecialchars($baseDescription ?? (string)$activity['description'])) ?>
                </div>
            </div>
        </div>

        <!-- Approval Trail -->
        <div class="card">
            <div class="section-title"><h3>Approval History</h3></div>
            <?php if (empty($activity['approval_logs'])): ?>
                <div class="empty-state">No approval actions recorded yet. Submit this activity to begin the review process.</div>
            <?php else: ?>
                <ul class="list-clean">
                    <?php foreach ($activity['approval_logs'] as $log): ?>
                        <li>
                            <?php
                            $actionLabels = [
                                'submitted' => 'Submitted for Review',
                                'resubmitted' => 'Resubmitted for Review',
                                'rejected' => 'Revision Requested',
                                'hod_approved' => 'HODiv Approved',
                                'admin_approved' => 'Final Approved',
                            ];
                            $actionKey = (string)$log['action'];
                            ?>
                            <strong><?= htmlspecialchars($actionLabels[$actionKey] ?? ucwords(str_replace('_', ' ', $actionKey))) ?></strong>
                            <span class="muted"> by <?= htmlspecialchars((string)$log['actor_name']) ?> &middot; <?= ost_date((string)$log['created_at']) ?></span>
                            <?php if (!empty($log['remarks'])): ?>
                                <div class="muted" style="margin-top:6px; font-size:13px; font-style:italic;"><?= htmlspecialchars((string)$log['remarks']) ?></div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="col" style="max-width: 420px;">
        <!-- Attachments -->
        <div class="card">
            <div class="section-title"><h3>Attachments</h3></div>
            <?php if (empty($activity['attachments'])): ?>
                <div class="empty-state">No supporting files uploaded for this submission.</div>
            <?php else: ?>
                <ul class="list-clean">
                    <?php foreach ($activity['attachments'] as $file): ?>
                        <li>
                            <a href="<?= htmlspecialchars(url('/' . ltrim((string)$file['file_path'], '/'))) ?>" target="_blank" style="font-weight:600;"><?= htmlspecialchars($file['file_name']) ?></a><br>
                            <span class="muted" style="font-size:13px;"><?= number_format((int)$file['size_bytes'] / 1024, 1) ?> KB</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <!-- Approval Actions -->
        <div class="card">
            <h3 style="margin-bottom:8px;">Approval Actions</h3>
            <p class="muted" style="font-size:13px; margin-bottom:16px;">Only actions permitted by your role are available for this record.</p>

            <?php if ($canManageRecord && $status === 'draft'): ?>
                <form action="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/submit')) ?>" method="POST" class="stack">
                    <?= csrf_field() ?>
                    <button class="btn" type="submit">Submit for HODiv Review</button>
                </form>
                <?php if ($isAppendixA): ?>
                    <p class="muted" style="font-size:13px; margin-top:10px;">This Appendix A will be submitted to the Chairperson of the Department with the faculty member's name and designation. It is never shown on the faculty member's dashboard.</p>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($canManageRecord && $status === 'rejected'): ?>
                <form action="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/resubmit')) ?>" method="POST" class="stack">
                    <?= csrf_field() ?>
                    <button class="btn" type="submit">Resubmit After Revision</button>
                </form>
            <?php endif; ?>

            <?php if (($user['role_name'] ?? '') === 'HOD' && $status === 'submitted'): ?>
                <form action="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/approve-hod')) ?>" method="POST" class="stack">
                    <?= csrf_field() ?>
                    <button class="btn" type="submit">Approve as HODiv</button>
                </form>
            <?php endif; ?>

            <?php if (in_array($user['role_name'] ?? '', ['Admin', 'Dean'], true) && $status === 'hod_approved'): ?>
                <form action="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/approve-admin')) ?>" method="POST" class="stack">
                    <?= csrf_field() ?>
                    <button class="btn" type="submit">Approve &mdash; Final Approval</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (in_array($user['role_name'], ['HOD', 'Admin', 'Dean'], true) && in_array($status, ['submitted', 'hod_approved'], true)): ?>
            <div class="card note-panel">
                <h3 style="margin-bottom:8px;">Return for Revision</h3>
                <p class="muted" style="font-size:13px; margin-bottom:14px;">Provide specific guidance to help the faculty member correct and resubmit.</p>
                <form action="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/reject')) ?>" method="POST" class="stack">
                    <?= csrf_field() ?>
                    <div>
                        <label>Rejection Remarks</label>
                        <textarea name="remarks" rows="4" placeholder="Describe what needs to be corrected before resubmission."></textarea>
                    </div>
                    <button class="btn danger" type="submit">Return Submission</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
