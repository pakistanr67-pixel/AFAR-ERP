<?php
$totalActivities = array_sum($statusCounts);
$approvedCount   = (int)($statusCounts['admin_approved'] ?? 0);
$submittedCount  = (int)($statusCounts['submitted'] ?? 0);
$hodApprovedCount= (int)($statusCounts['hod_approved'] ?? 0);
$draftCount      = (int)($statusCounts['draft'] ?? 0);
$rejectedCount   = (int)($statusCounts['rejected'] ?? 0);
$inReviewCount   = $submittedCount + $hodApprovedCount;
$notificationCount = count($notifications);

/* ------------------------------------------------------------------
   Chart palettes.

   $statusColors / $statusBorder are the five status *solid* tokens from
   public/css/app.css (--neutral, --info, --warning, --success, --danger),
   so a chart bar, its status pill and its metric card are always the same
   hex. JS paints the fill at 80% alpha and the border at full strength;
   every value clears 3:1 against both the white and the dark chart card.

   $typeColors is a categorical set built from the brand navy + accent teal
   and the status colours, ordered so neighbouring bars differ on the
   blue/yellow axis that deuteran/protan viewers keep (Okabe-Ito structure).
   Each step sits in the luminance window that reads on white AND on the
   dark #17203a surface. This replaces the old 10-hue rainbow, whose lime
   #a3e635 was 1.5:1 on white and whose indigo fought the navy brand.
   ------------------------------------------------------------------ */
$statusColors = ['#64748b', '#2563eb', '#d97706', '#059669', '#dc2626'];
$statusBorder = $statusColors;

$typeColors = [
    '#1f6fb5', //  1 navy   (brand)
    '#d97706', //  2 amber  (warning)
    '#0f8f94', //  3 teal   (accent)
    '#cc79a7', //  4 mauve
    '#0284c7', //  5 sky
    '#d55e00', //  6 vermillion
    '#059669', //  7 green  (success)
    '#a16207', //  8 ochre
    '#8b5cf6', //  9 violet
    '#c2410c', // 10 burnt orange
];

/* Quick Actions for the third analytics card. Same routes and the same role
   gates as the top nav (see layouts/header.php), so a shortcut can never
   point at a screen the signed-in role is not allowed to open. */
$quickActions = [
    ['icon' => 'fact_check', 'label' => 'Activities', 'hint' => 'Track every record',    'href' => url('/activities')],
    ['icon' => 'menu_book',  'label' => 'Playbook',    'hint' => 'Guides and appendices', 'href' => url('/playbook')],
];
if ($user['role_name'] === 'Faculty') {
    $quickActions[] = ['icon' => 'note_add', 'label' => 'New Submission', 'hint' => 'Start an AFAR appendix', 'href' => url('/activities/modules')];
}
if (in_array($user['role_name'], ['Admin', 'Dean', 'SuperAdmin'], true)) {
    $quickActions[] = ['icon' => 'assessment', 'label' => 'Annual Report', 'hint' => 'Year-end AFAR output', 'href' => url('/reports/annual')];
}
if (in_array($user['role_name'], ['HOD', 'Admin', 'Dean', 'SuperAdmin'], true)) {
    $quickActions[] = ['icon' => 'event_note', 'label' => 'Secretariat', 'hint' => 'Meeting decisions', 'href' => url('/secretariat')];
}
if (in_array($user['role_name'], ['HOD', 'Dean', 'Admin', 'HR', 'SuperAdmin'], true)) {
    $quickActions[] = ['icon' => 'assignment', 'label' => 'AFAR Summary', 'hint' => 'Institution roll-up', 'href' => url('/afar/summary')];
}
$quickActions[] = ['icon' => 'notifications', 'label' => 'Notifications', 'hint' => 'Approval updates', 'href' => url('/notifications')];
$quickActions = array_slice($quickActions, 0, 5);
$statusLabels = ['Draft', 'Submitted', 'HODiv Approved', 'Admin Approved', 'Revision Requested'];
$statusValues = [$draftCount, $submittedCount, $hodApprovedCount, $approvedCount, $rejectedCount];
$statusKeys   = ['draft', 'submitted', 'hod_approved', 'admin_approved', 'rejected'];
$typeLabels = array_column($typeBreakdown, 'label');
$typeValues = array_map('intval', array_column($typeBreakdown, 'total'));

$roleConfig = match($user['role_name']) {
    'Faculty'    => [
        'scope'       => 'Track your submissions, manage drafts, and monitor approval progress across all activity modules.',
        'actionLabel' => 'Submit a new activity via the module selector.',
        'pendingKey'  => 'draft',
        'pendingLabel'=> 'Awaiting Submission',
        'pendingColor'=> 'clr-gray',
        'pendingCount'=> $draftCount,
        'focusStatus' => 'draft',
        'chartTitle'  => 'Your Approval Pipeline',
        'chartSubtitle' => 'Click any bar to view matching records.',
        'welcomeSub'  => 'Here is an overview of your academic activity submissions and approval status.',
    ],
    'HOD' => [
        'scope'       => 'Review and approve faculty submissions within your department. Monitor SLA compliance.',
        'actionLabel' => 'Review submitted faculty activities awaiting your approval.',
        'pendingKey'  => 'submitted',
        'pendingLabel'=> 'Awaiting HODiv Review',
        'pendingColor'=> 'clr-blue',
        'pendingCount'=> $submittedCount,
        'focusStatus' => 'submitted',
        'chartTitle'  => 'Department Approval Status',
        'chartSubtitle' => 'Click any bar to drill into department records.',
        'welcomeSub'  => 'Department-level activity overview with real-time approval tracking.',
    ],
    'Dean' => [
        'scope'       => 'Institution-wide oversight of all departmental activities and approval pipelines.',
        'actionLabel' => 'HODiv-approved activities are waiting for your final endorsement.',
        'pendingKey'  => 'hod_approved',
        'pendingLabel'=> 'Needs Dean Approval',
        'pendingColor'=> 'clr-amber',
        'pendingCount'=> $hodApprovedCount,
        'focusStatus' => 'hod_approved',
        'chartTitle'  => 'Institution Status Overview',
        'chartSubtitle' => 'HODiv-approved records require your final sign-off.',
        'welcomeSub'  => 'Cross-departmental view of all approved and pending activities.',
    ],
    'Admin' => [
        'scope'       => 'Final administrative oversight. Approve, export, and generate institution-wide reports.',
        'actionLabel' => 'HODiv-approved activities need final administrative approval.',
        'pendingKey'  => 'hod_approved',
        'pendingLabel'=> 'Needs Admin Approval',
        'pendingColor'=> 'clr-amber',
        'pendingCount'=> $hodApprovedCount,
        'focusStatus' => 'hod_approved',
        'chartTitle'  => 'Institution Status Overview',
        'chartSubtitle' => 'HODiv-approved records need your final administrative sign-off.',
        'welcomeSub'  => 'System-wide activity monitoring with approval workflow controls.',
    ],
    default => [
        'scope'       => 'Full system overview with cross-role activity monitoring.',
        'actionLabel' => 'Monitor all activities and approvals across the institution.',
        'pendingKey'  => 'hod_approved',
        'pendingLabel'=> 'Pending Final Approval',
        'pendingColor'=> 'clr-amber',
        'pendingCount'=> $hodApprovedCount,
        'focusStatus' => '',
        'chartTitle'  => 'System Status Overview',
        'chartSubtitle' => 'Click any bar to drill into records.',
        'welcomeSub'  => 'Complete institutional activity dashboard.',
    ],
};
?>
<link rel="stylesheet" href="<?= htmlspecialchars(url('/css/dashboard.css')) ?>?v=<?= filemtime(BASE_PATH . 'public/css/dashboard.css') ?>">

<!-- Dashboard Hero -->
<div class="dash-hero">
    <div class="hero-copy">
        <span class="page-kicker"><?= htmlspecialchars(\App\Services\AuthService::roleLabel($user['role_name'])) ?> Dashboard</span>
        <h1>Welcome back, <?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?></h1>
        <p><?= htmlspecialchars($roleConfig['welcomeSub']) ?></p>
        <div class="dash-freshness">Data as of <?= date('M j, Y g:i A') ?> (Oman Standard Time)</div>
    </div>
    <div class="hero-aside">
        <?php if ($roleConfig['pendingCount'] > 0): ?>
            <div class="dash-pending-alert">
                <span class="pending-count"><?= $roleConfig['pendingCount'] ?></span>
                <span class="pending-text"><?= htmlspecialchars($roleConfig['pendingLabel']) ?><br><small><?= htmlspecialchars($roleConfig['actionLabel']) ?></small></span>
            </div>
        <?php endif; ?>
        <div class="hero-actions">
            <a class="btn" href="<?= htmlspecialchars(url('/activities')) ?>">View All Activities</a>
            <?php if ($user['role_name'] === 'Faculty'): ?>
                <a class="btn" href="<?= htmlspecialchars(url('/activities/modules')) ?>">New Submission</a>
            <?php endif; ?>
            <?php if (in_array($user['role_name'], ['Admin', 'Dean', 'SuperAdmin'], true)): ?>
                <a class="btn" href="<?= htmlspecialchars(url('/reports/annual')) ?>">Annual Report</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============================ Overview ============================ -->
<div class="dash-section">
    <div class="dash-section-head">
        <div>
            <h2>Overview</h2>
            <p><?= htmlspecialchars($roleConfig['scope']) ?></p>
        </div>
        <span class="dash-section-tag"><span class="ms-icon" aria-hidden="true">database</span>Live</span>
    </div>

    <!-- Metric Cards -->
    <div class="dash-metrics">
        <div class="metric-card clr-brand" onclick="drillByStatus('', 'All Activities', true)" title="View all">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">analytics</span></span>
            <div class="metric-num"><?= $totalActivities ?></div>
            <div class="metric-lbl"><?= $user['role_name'] === 'Faculty' ? 'My Activities' : 'Total Activities' ?></div>
        </div>
        <?php if ($user['role_name'] === 'Faculty'): ?>
        <div class="metric-card clr-gray" onclick="drillByStatus('draft','Draft')" title="View drafts">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">edit_note</span></span>
            <div class="metric-num"><?= $draftCount ?></div>
            <div class="metric-lbl">Drafts</div>
        </div>
        <div class="metric-card clr-blue" onclick="drillByStatus('submitted','Submitted')" title="Submitted for HODiv review">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">send</span></span>
            <div class="metric-num"><?= $submittedCount ?></div>
            <div class="metric-lbl">Submitted</div>
        </div>
        <div class="metric-card clr-green" onclick="drillByStatus('admin_approved','Admin Approved')" title="Fully approved">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">verified</span></span>
            <div class="metric-num"><?= $approvedCount ?></div>
            <div class="metric-lbl">Fully Approved</div>
        </div>
        <div class="metric-card clr-red" onclick="drillByStatus('rejected','Revision Requested')" title="Revision Requested">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">rate_review</span></span>
            <div class="metric-num"><?= $rejectedCount ?></div>
            <div class="metric-lbl">Revision Req.</div>
        </div>
        <?php elseif ($user['role_name'] === 'HOD'): ?>
        <div class="metric-card clr-blue" onclick="drillByStatus('submitted','Pending HODiv Review')" title="Awaiting your review">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">fact_check</span></span>
            <div class="metric-num"><?= $submittedCount ?></div>
            <div class="metric-lbl">Awaiting Review</div>
        </div>
        <div class="metric-card clr-amber" onclick="drillByStatus('hod_approved','HODiv Approved')" title="Approved by you">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">task_alt</span></span>
            <div class="metric-num"><?= $hodApprovedCount ?></div>
            <div class="metric-lbl">HODiv Approved</div>
        </div>
        <div class="metric-card clr-green" onclick="drillByStatus('admin_approved','Fully Approved')" title="Fully approved">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">verified</span></span>
            <div class="metric-num"><?= $approvedCount ?></div>
            <div class="metric-lbl">Fully Approved</div>
        </div>
        <div class="metric-card clr-red" onclick="drillByStatus('rejected','Revision Requested')" title="Revision Requested">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">rate_review</span></span>
            <div class="metric-num"><?= $rejectedCount ?></div>
            <div class="metric-lbl">Revision Req.</div>
        </div>
        <?php elseif ($user['role_name'] === 'Dean'): ?>
        <div class="metric-card clr-amber" onclick="drillByStatus('hod_approved','Needs Dean Approval')" title="Awaiting your approval">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">pending_actions</span></span>
            <div class="metric-num"><?= $hodApprovedCount ?></div>
            <div class="metric-lbl">Needs Approval</div>
        </div>
        <div class="metric-card clr-blue" onclick="drillByStatus('submitted','Submitted')" title="Submitted by faculty">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">send</span></span>
            <div class="metric-num"><?= $submittedCount ?></div>
            <div class="metric-lbl">Pending HODiv</div>
        </div>
        <div class="metric-card clr-green" onclick="drillByStatus('admin_approved','Fully Approved')" title="Fully approved">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">verified</span></span>
            <div class="metric-num"><?= $approvedCount ?></div>
            <div class="metric-lbl">Fully Approved</div>
        </div>
        <div class="metric-card clr-red" onclick="drillByStatus('rejected','Revision Requested')" title="Revision Requested">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">rate_review</span></span>
            <div class="metric-num"><?= $rejectedCount ?></div>
            <div class="metric-lbl">Revision Req.</div>
        </div>
        <?php else: ?>
        <div class="metric-card clr-gray" onclick="drillByStatus('draft','Draft')" title="View drafts">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">edit_note</span></span>
            <div class="metric-num"><?= $draftCount ?></div>
            <div class="metric-lbl">Drafts</div>
        </div>
        <div class="metric-card clr-blue" onclick="drillByStatus('submitted','Submitted')" title="View submitted">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">send</span></span>
            <div class="metric-num"><?= $submittedCount ?></div>
            <div class="metric-lbl">Submitted</div>
        </div>
        <div class="metric-card clr-amber" onclick="drillByStatus('hod_approved','HODiv Approved')" title="Needs final approval">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">pending_actions</span></span>
            <div class="metric-num"><?= $hodApprovedCount ?></div>
            <div class="metric-lbl">HODiv Approved</div>
        </div>
        <div class="metric-card clr-green" onclick="drillByStatus('admin_approved','Admin Approved')" title="View approved">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">verified</span></span>
            <div class="metric-num"><?= $approvedCount ?></div>
            <div class="metric-lbl">Admin Approved</div>
        </div>
        <div class="metric-card clr-red" onclick="drillByStatus('rejected','Revision Requested')" title="View revision requests">
            <span class="metric-icon"><span class="ms-icon" aria-hidden="true">rate_review</span></span>
            <div class="metric-num"><?= $rejectedCount ?></div>
            <div class="metric-lbl">Revision Req.</div>
        </div>
        <?php endif; ?>
    </div>

    <!-- SLA / Aging Panel -->
    <div class="sla-strip" role="group" aria-label="Review queue health">
        <div class="sla-item">
            <span class="sla-label">Queue Status</span>
            <?php
            $queueLabel = [
                'submitted' => 'Submitted',
                'hod_approved' => 'HODiv Approved',
                'admin_approved' => 'Admin Approved',
                'draft' => 'Draft',
                'rejected' => 'Revision Requested',
            ][$slaQueueStatus] ?? ucwords(str_replace('_', ' ', $slaQueueStatus));
            ?>
            <span class="sla-value"><?= htmlspecialchars($queueLabel) ?></span>
        </div>
        <div class="sla-item">
            <span class="sla-label">In Queue</span>
            <span class="sla-value"><?= (int)$sla['total'] ?></span>
        </div>
        <div class="sla-item clr-watch">
            <span class="sla-label">Reviewing (36h+)</span>
            <span class="sla-value"><?= (int)$sla['warning'] ?></span>
        </div>
        <div class="sla-item clr-overdue">
            <span class="sla-label">Overdue (72h+)</span>
            <span class="sla-value"><?= (int)$sla['overdue'] ?></span>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="dash-filter-bar">
    <div class="filter-bar-head">
        <span class="filter-bar-title"><span class="ms-icon" aria-hidden="true">tune</span>Filters</span>
        <span id="filter-indicator"></span>
    </div>
    <div class="filter-fields">
        <div class="filter-field">
            <label for="filter-status">Status</label>
            <select id="filter-status">
                <option value="">All Statuses</option>
                <option value="draft">Draft</option>
                <option value="submitted">Submitted</option>
                <option value="hod_approved">HODiv Approved</option>
                <option value="admin_approved">Admin Approved</option>
                <option value="rejected">Revision Requested</option>
            </select>
        </div>
        <div class="filter-field">
            <label for="filter-type">Module / Type</label>
            <select id="filter-type">
                <option value="">All Modules</option>
                <?php foreach ($activityTypes as $at): ?>
                    <option value="<?= (int)$at['id'] ?>"><?= htmlspecialchars($at['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="filter-from">From Date</label>
            <input type="date" id="filter-from">
        </div>
        <div class="filter-field">
            <label for="filter-to">To Date</label>
            <input type="date" id="filter-to">
        </div>
        <div class="filter-actions">
            <button class="filter-btn" onclick="applyFilters()">Apply Filters</button>
            <button class="filter-btn reset" onclick="resetFilters()">Reset</button>
        </div>
    </div>
</div>

<?php if (in_array($user['role_name'], ['Secretary', 'HOD'], true) && !empty($appendixAByFaculty)): ?>
<div class="chart-card chart-card-wide" style="margin-bottom: 20px;">
    <h3>Appendix A &mdash; Teaching Evaluation by Faculty</h3>
    <p>
        <?php if ($user['role_name'] === 'Secretary'): ?>
            One row per faculty member in your department. Copy each record from LOGSIS separately and submit it to the Chairperson.
        <?php else: ?>
            Every Appendix A record for your department, one row per faculty member. These are compiled by the Secretariat and are never shown on the faculty member's dashboard.
        <?php endif; ?>
    </p>
    <div class="table-wrap table-glow">
    <div class="table-scroll">
    <table>
        <thead>
        <tr>
            <th>Faculty</th>
            <th>Designation</th>
            <th>Appendix A Status</th>
            <th>Compiled by</th>
            <th>Last Update</th>
            <th>Action</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($appendixAByFaculty as $row): ?>
            <tr>
                <td><strong><?= htmlspecialchars((string)$row['full_name']) ?></strong></td>
                <td><?= htmlspecialchars((string)($row['designation'] ?? '')) ?></td>
                <td>
                    <?php if (!empty($row['activity_id'])): ?>
                        <span class="status-pill status-<?= htmlspecialchars((string)$row['status']) ?>"><?= htmlspecialchars(status_label((string)$row['status'])) ?></span>
                    <?php else: ?>
                        <span class="status-pill status-draft">Not compiled</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars((string)($row['entered_by_name'] ?? '—')) ?></td>
                <td><?= !empty($row['updated_at']) ? htmlspecialchars(ost_date((string)$row['updated_at'])) : '—' ?></td>
                <td class="text-nowrap">
                    <?php if (!empty($row['activity_id'])): ?>
                        <a class="btn sm ghost" href="<?= htmlspecialchars(url('/activities/' . (int)$row['activity_id'])) ?>">View</a>
                    <?php endif; ?>
                    <?php if ($user['role_name'] === 'Secretary' && (empty($row['activity_id']) || in_array((string)($row['status'] ?? ''), ['draft', 'rejected'], true))): ?>
                        <a class="btn sm" href="<?= htmlspecialchars(url('/activities/create/appendix-a?faculty_id=' . (int)$row['faculty_id'])) ?>">
                            <?= empty($row['activity_id']) ? 'Compile' : 'Continue' ?>
                        </a>
                    <?php elseif (empty($row['activity_id'])): ?>
                        <span class="muted">Awaiting Secretariat</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    </div>
</div>
<?php endif; ?>

<?php if ($user['role_name'] === 'HOD'): ?>
<div class="chart-card chart-card-wide" style="margin-bottom: 20px;">
    <div style="display:flex; justify-content:space-between; align-items:baseline; gap:12px; flex-wrap:wrap;">
        <div>
            <h3>Appendix F &mdash; Confidential Peer Reviews</h3>
            <p>One row per faculty member being reviewed, with the assigned peer reviewer. The form returns to you directly and is never shown to the subject faculty member.</p>
        </div>
        <a class="btn sm" href="<?= htmlspecialchars(url('/peer-reviews/initiate')) ?>">Initiate Peer Review</a>
    </div>

    <div class="module-stats" style="margin: 4px 0 14px;">
        <span class="stat-chip"><strong><?= (int)($peerReviewStats['total'] ?? 0) ?></strong> Total</span>
        <span class="stat-chip chip-draft"><strong><?= (int)($peerReviewStats['draft'] ?? 0) ?></strong> With Reviewer</span>
        <span class="stat-chip chip-pending"><strong><?= (int)($peerReviewStats['submitted'] ?? 0) + (int)($peerReviewStats['rejected'] ?? 0) ?></strong> Awaiting You</span>
        <span class="stat-chip chip-approved"><strong><?= (int)($peerReviewStats['hod_approved'] ?? 0) + (int)($peerReviewStats['admin_approved'] ?? 0) ?></strong> Approved</span>
    </div>

    <?php if (empty($peerReviews)): ?>
        <div class="empty-state">No Appendix F peer reviews in your department yet. Start one with <strong>Initiate Peer Review</strong>.</div>
    <?php else: ?>
    <div class="table-wrap table-glow">
    <div class="table-scroll">
    <table>
        <thead>
        <tr>
            <th>Faculty Being Reviewed</th>
            <th>Designation</th>
            <th>Peer Reviewer</th>
            <th>Status</th>
            <th>Last Update</th>
            <th>Action</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($peerReviews as $row): ?>
            <tr>
                <td><strong><?= htmlspecialchars((string)$row['subject_name']) ?></strong></td>
                <td><?= htmlspecialchars((string)($row['subject_designation'] ?? '')) ?></td>
                <td>
                    <?php if (!empty($row['reviewer_name'])): ?>
                        <strong><?= htmlspecialchars((string)$row['reviewer_name']) ?></strong>
                        <?php if (!empty($row['reviewer_designation'])): ?>
                            <div class="muted text-xs"><?= htmlspecialchars((string)$row['reviewer_designation']) ?></div>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="muted">Not assigned</span>
                    <?php endif; ?>
                </td>
                <td><span class="status-pill status-<?= htmlspecialchars((string)$row['status']) ?>"><?= htmlspecialchars(status_label((string)$row['status'])) ?></span></td>
                <td><?= !empty($row['updated_at']) ? htmlspecialchars(ost_date((string)$row['updated_at'])) : '—' ?></td>
                <td class="text-nowrap"><a class="btn sm ghost" href="<?= htmlspecialchars(url('/activities/' . (int)$row['id'])) ?>">View</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    </div>
    <p style="margin-top:12px;">
        <a href="<?= htmlspecialchars(url('/activities/module/appendix-f?status=all')) ?>" style="font-size:13px; font-weight:600;">View all Appendix F records &rarr;</a>
    </p>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ============================ Analytics ============================ -->
<div class="dash-section">
    <div class="dash-section-head">
        <div>
            <h2>Analytics</h2>
            <p>Approval pipeline, record distribution and submission trends. Select any chart element to drill into the matching records.</p>
        </div>
    </div>

    <!-- Approval pipeline + activity feed -->
    <div class="dash-row dash-row-2-1">
        <div class="chart-card">
            <h3><?= htmlspecialchars($roleConfig['chartTitle']) ?></h3>
            <p><?= htmlspecialchars($roleConfig['chartSubtitle']) ?></p>
            <div class="chart-wrapper">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
        <?php if ($user['role_name'] === 'HOD' && !empty($pendingForHod)): ?>
        <div class="quick-review-card side-panel">
            <div class="panel-head">
                <h3>Quick Review</h3>
                <a href="<?= htmlspecialchars(url('/activities')) ?>">View All &rarr;</a>
            </div>
            <p>Pending submissions awaiting your decision.</p>
            <div class="qr-list">
                <?php foreach ($pendingForHod as $item): ?>
                    <div class="quick-review-item">
                        <div class="qr-info">
                            <strong><?= htmlspecialchars($item['faculty_name']) ?></strong>
                            <span class="qr-title"><?= htmlspecialchars($item['title']) ?></span>
                            <span class="qr-meta"><?= htmlspecialchars($item['activity_type_name']) ?> &middot; <?= (int)$item['hours_pending'] ?>h in queue</span>
                        </div>
                        <a class="qr-action" href="<?= htmlspecialchars(url('/activities/' . (int)$item['id'])) ?>">Review &rarr;</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="notif-card side-panel">
            <div class="panel-head">
                <h3>Recent Notifications</h3>
                <a href="<?= htmlspecialchars(url('/notifications')) ?>">View All &rarr;</a>
            </div>
            <p>System alerts and approval updates.</p>
            <div class="notif-list">
                <?php if (empty($notifications)): ?>
                    <div class="empty-state">
                        All caught up. No unread notifications.
                    </div>
                <?php else: ?>
                    <?php foreach ($notifications as $n): ?>
                        <div class="notif-item">
                            <div class="notif-dot"></div>
                            <div class="notif-text">
                                <strong><?= htmlspecialchars($n['title']) ?></strong>
                                <span><?= htmlspecialchars($n['message']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Distribution charts: appendix | department | quick actions -->
    <div class="dash-row dash-row-3">
        <div class="chart-card">
            <h3>Approved Work by Appendix</h3>
            <p>Fully approved records by AFAR appendix. Click a bar to drill into details.</p>
            <div class="chart-wrapper">
                <canvas id="typeChart"></canvas>
            </div>
        </div>
        <?php if (!empty($departmentBreakdown)): ?>
        <div class="chart-card">
            <h3>Approved Work by Department</h3>
            <p>Fully approved activity volume per department.</p>
            <div class="chart-wrapper">
                <canvas id="deptChart"></canvas>
            </div>
        </div>
        <?php endif; ?>
        <div class="qa-card">
            <h3>Quick Actions</h3>
            <p>Jump straight to the screens you use most.</p>
            <div class="qa-list">
                <?php foreach ($quickActions as $qa): ?>
                    <a class="qa-item" href="<?= htmlspecialchars($qa['href']) ?>">
                        <span class="qa-icon"><span class="ms-icon" aria-hidden="true"><?= htmlspecialchars($qa['icon']) ?></span></span>
                        <span class="qa-text">
                            <strong><?= htmlspecialchars($qa['label']) ?></strong>
                            <small><?= htmlspecialchars($qa['hint']) ?></small>
                        </span>
                        <span class="qa-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Department detail + trend -->
    <div class="dash-row dash-row-2">
        <?php if ($user['role_name'] === 'HOD' && !empty($facultyBreakdown)): ?>
        <div class="chart-card">
            <h3>Faculty Activity Summary</h3>
            <p>Submissions by faculty in your department. Click any bar to drill in.</p>
            <div class="chart-wrapper">
                <canvas id="facultyChart"></canvas>
            </div>
        </div>
        <?php endif; ?>
        <div class="chart-card">
            <h3>Submissions Trend (Last 6 Months)</h3>
            <p>Monthly submissions vs. fully approved count.</p>
            <div class="chart-wrapper">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Drill-down Modal -->
<div id="drill-modal" role="dialog" aria-modal="true" aria-labelledby="modal-title" aria-describedby="modal-body">
    <div class="modal-box">
        <div class="modal-head">
            <h3 id="modal-title">Records</h3>
            <button class="modal-close" onclick="closeModal()" title="Close">&times;</button>
        </div>
        <div class="modal-body" id="modal-body" aria-live="polite">
            <div class="modal-empty">Loading&hellip;</div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const DRILL_URL     = <?= json_encode(url('/dashboard/drill')) ?>;
const STATUS_LABELS = <?= json_encode($statusLabels) ?>;
const STATUS_VALUES = <?= json_encode($statusValues) ?>;
const STATUS_KEYS   = <?= json_encode($statusKeys) ?>;
const STATUS_COLORS = <?= json_encode($statusColors) ?>;
const STATUS_BORDER = <?= json_encode($statusBorder) ?>;
/* The five status solids, aliased by role: every chart below paints a status
   with the same hex as that status's pill and metric card. */
const ST = {
    neutral: STATUS_COLORS[0],
    info:    STATUS_COLORS[1],
    warning: STATUS_COLORS[2],
    success: STATUS_COLORS[3],
    danger:  STATUS_COLORS[4]
};
const TYPE_LABELS   = <?= json_encode($typeLabels) ?>;
const TYPE_VALUES   = <?= json_encode($typeValues) ?>;
const TYPE_COLORS   = <?= json_encode(array_slice($typeColors, 0, max(1, count($typeLabels)))) ?>;
const DEPT_LABELS   = <?= json_encode($departmentBreakdown ? array_column($departmentBreakdown, 'label') : []) ?>;
const DEPT_VALUES   = <?= json_encode($departmentBreakdown ? array_map('intval', array_column($departmentBreakdown, 'total')) : []) ?>;
const TREND_LABELS  = <?= json_encode($trend['labels'] ?? []) ?>;
const TREND_TOTALS  = <?= json_encode($trend['totals'] ?? []) ?>;
const TREND_APPROVED= <?= json_encode($trend['approved'] ?? []) ?>;
const FACULTY_LABELS = <?= json_encode(array_column($facultyBreakdown, 'faculty_name')) ?>;
const FACULTY_DRAFTS = <?= json_encode(array_map('intval', array_column($facultyBreakdown, 'drafts'))) ?>;
const FACULTY_SUBMITTED = <?= json_encode(array_map('intval', array_column($facultyBreakdown, 'submitted'))) ?>;
const FACULTY_HOD_APPROVED = <?= json_encode(array_map('intval', array_column($facultyBreakdown, 'hod_approved'))) ?>;
const FACULTY_APPROVED = <?= json_encode(array_map('intval', array_column($facultyBreakdown, 'approved'))) ?>;
const FACULTY_REJECTED = <?= json_encode(array_map('intval', array_column($facultyBreakdown, 'rejected'))) ?>;
const ACT_BASE      = <?= json_encode(url('/activities/')) ?>;

const chartFont = { family: "'Inter', -apple-system, BlinkMacSystemFont, sans-serif" };
Chart.defaults.font.family = chartFont.family;

/* ---------------------------------------------------------------------
   Theme-aware charts.
   Light values are exactly what these charts painted before dark mode
   existed (grid #f1f5f9, tooltip #1a2332, ticks/legend at the Chart.js
   default colour), so the light theme is unchanged. Dark mode swaps in a
   dark grid + readable tick colour, and the toggle dispatches
   `afar:themechange` so every chart below repaints immediately.
   --------------------------------------------------------------------- */
const THEME_CHARTS = [];
const CHART_LIGHT = {
    grid: '#f1f5f9',
    text: Chart.defaults.color,
    tipBg: '#1a2332',
    tipBorder: (Chart.defaults.plugins.tooltip && Chart.defaults.plugins.tooltip.borderColor) || 'transparent',
    tipBorderWidth: (Chart.defaults.plugins.tooltip && Chart.defaults.plugins.tooltip.borderWidth) || 0
};
const CHART_DARK = {
    grid: '#24344d',
    text: '#94a3b8',
    tipBg: '#0b1220',
    tipBorder: '#33465f',
    tipBorderWidth: 1
};

function applyChartTheme() {
    const t = document.documentElement.getAttribute('data-theme') === 'dark' ? CHART_DARK : CHART_LIGHT;
    THEME_CHARTS.forEach(function (c) {
        if (!c || !c.options) return;
        const scales = c.options.scales || {};
        Object.keys(scales).forEach(function (key) {
            const scale = scales[key];
            if (scale.grid) { scale.grid.color = t.grid; }
            if (scale.ticks) { scale.ticks.color = t.text; }
        });
        const plugins = c.options.plugins || {};
        if (plugins.legend && plugins.legend.labels) { plugins.legend.labels.color = t.text; }
        if (plugins.tooltip) {
            plugins.tooltip.backgroundColor = t.tipBg;
            plugins.tooltip.borderColor = t.tipBorder;
            plugins.tooltip.borderWidth = t.tipBorderWidth;
        }
        c.update('none');
    });
}
document.addEventListener('afar:themechange', applyChartTheme);

const statusChart = new Chart(document.getElementById('statusChart'), {
    type: 'bar',
    data: {
        labels: STATUS_LABELS,
        datasets: [{
            label: 'Activities',
            data: STATUS_VALUES,
            backgroundColor: STATUS_COLORS.map(c => c + 'cc'),
            borderColor: STATUS_BORDER,
            borderWidth: 2,
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        onClick(e, els) {
            if (!els.length) return;
            const i = els[0].index;
            drillByStatus(STATUS_KEYS[i], STATUS_LABELS[i]);
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#1a2332',
                titleFont: { weight: '600', size: 13 },
                bodyFont: { size: 12 },
                padding: 12,
                cornerRadius: 8,
                callbacks: { label: c => ` ${c.parsed.y} activities` }
            }
        },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0, font: { size: 12 } }, grid: { color: '#f1f5f9' } },
            x: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' } } }
        }
    }
});

/* Category-axis labels are display-only: the tooltip title and the drill
   query both still use the full appendix name. Chart.js caps a category
   axis at half the canvas width, so anything longer than 30 characters is
   cut at a word boundary (and a leading "Appendix X:" prefix is dropped --
   the card title already says "by Appendix"). */
function shortAxisLabel(raw) {
    const s = String(raw).replace(/^Appendix\s+[A-G]\s*:\s*/i, '');
    if (s.length <= 30) return s;
    const cut = s.slice(0, 30);
    const space = cut.lastIndexOf(' ');
    return (space > 12 ? cut.slice(0, space) : cut) + '\u2026';
}

const typeChart = new Chart(document.getElementById('typeChart'), {
    type: 'bar',
    data: {
        labels: TYPE_LABELS.length ? TYPE_LABELS : ['No data yet'],
        datasets: [{
            label: 'Approved',
            data: TYPE_VALUES.length ? TYPE_VALUES : [0],
            backgroundColor: (TYPE_COLORS.length ? TYPE_COLORS : ['#1f6fb5']).map(c => c + 'cc'),
            borderColor: TYPE_COLORS.length ? TYPE_COLORS : ['#1f6fb5'],
            borderWidth: 2,
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        onClick(e, els) {
            if (!els.length || !TYPE_LABELS.length) return;
            drillByTypeLabel(TYPE_LABELS[els[0].index]);
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#1a2332',
                titleFont: { weight: '600', size: 13 },
                bodyFont: { size: 12 },
                padding: 12,
                cornerRadius: 8,
                callbacks: { label: c => ` ${c.parsed.x} approved` }
            }
        },
        scales: {
            x: { beginAtZero: true, ticks: { stepSize: 1, precision: 0, font: { size: 12 } }, grid: { color: '#f1f5f9' } },
            y: {
                grid: { display: false },
                ticks: {
                    font: { size: 11, weight: '600' },
                    callback(value, index) {
                        const raw = TYPE_LABELS[index];
                        return raw === undefined ? value : shortAxisLabel(raw);
                    }
                }
            }
        }
    }
});

const deptChart = DEPT_LABELS.length ? new Chart(document.getElementById('deptChart'), {
    type: 'bar',
    data: {
        labels: DEPT_LABELS,
        datasets: [{
            label: 'Approved',
            data: DEPT_VALUES,
            backgroundColor: DEPT_LABELS.map((_, i) => (TYPE_COLORS[i % TYPE_COLORS.length] || '#1f6fb5') + 'cc'),
            borderWidth: 2,
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#1a2332',
                titleFont: { weight: '600', size: 13 },
                bodyFont: { size: 12 },
                padding: 12,
                cornerRadius: 8,
                callbacks: { label: c => ` ${c.parsed.x} approved` }
            }
        },
        scales: {
            x: { beginAtZero: true, ticks: { stepSize: 1, precision: 0, font: { size: 12 } }, grid: { color: '#f1f5f9' } },
            y: {
                grid: { display: false },
                ticks: {
                    font: { size: 11, weight: '600' },
                    callback(value, index) {
                        const raw = DEPT_LABELS[index];
                        return raw === undefined ? value : shortAxisLabel(raw);
                    }
                }
            }
        }
    }
}) : null;

const trendChart = new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
        labels: TREND_LABELS.length ? TREND_LABELS : ['No data yet'],
        datasets: [
            {
                label: 'Submissions',
                data: TREND_TOTALS.length ? TREND_TOTALS : [0],
                borderColor: ST.info,
                backgroundColor: ST.info + '1f',
                fill: true,
                tension: 0.35,
                borderWidth: 2,
                pointRadius: 4,
                pointBackgroundColor: ST.info,
            },
            {
                label: 'Fully Approved',
                data: TREND_APPROVED.length ? TREND_APPROVED : [0],
                borderColor: ST.success,
                backgroundColor: ST.success + '14',
                fill: true,
                tension: 0.35,
                borderWidth: 2,
                pointRadius: 4,
                pointBackgroundColor: ST.success,
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { size: 12, weight: '600' } } },
            tooltip: {
                backgroundColor: '#1a2332',
                titleFont: { weight: '600', size: 13 },
                bodyFont: { size: 12 },
                padding: 12,
                cornerRadius: 8,
            }
        },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0, font: { size: 12 } }, grid: { color: '#f1f5f9' } },
            x: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' } } }
        }
    }
});

const facultyChartEl = document.getElementById('facultyChart');
let facultyChart = null;
if (facultyChartEl) {
    facultyChart = new Chart(facultyChartEl, {
        type: 'bar',
        data: {
            labels: FACULTY_LABELS.length ? FACULTY_LABELS : ['No data yet'],
            datasets: [
                { label: 'Approved', data: FACULTY_APPROVED.length ? FACULTY_APPROVED : [0], backgroundColor: ST.success + 'cc', borderColor: ST.success, borderWidth: 2, borderRadius: 4, borderSkipped: false },
                { label: 'HODiv Approved', data: FACULTY_HOD_APPROVED.length ? FACULTY_HOD_APPROVED : [0], backgroundColor: ST.warning + 'cc', borderColor: ST.warning, borderWidth: 2, borderRadius: 4, borderSkipped: false },
                { label: 'Submitted', data: FACULTY_SUBMITTED.length ? FACULTY_SUBMITTED : [0], backgroundColor: ST.info + 'cc', borderColor: ST.info, borderWidth: 2, borderRadius: 4, borderSkipped: false },
                { label: 'Draft', data: FACULTY_DRAFTS.length ? FACULTY_DRAFTS : [0], backgroundColor: ST.neutral + 'cc', borderColor: ST.neutral, borderWidth: 2, borderRadius: 4, borderSkipped: false },
            ]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11, weight: '600' } } },
                tooltip: {
                    backgroundColor: '#1a2332',
                    titleFont: { weight: '600', size: 13 },
                    bodyFont: { size: 12 },
                    padding: 12,
                    cornerRadius: 8,
                    callbacks: { label: c => ` ${c.parsed.x} ${c.dataset.label.toLowerCase()}` }
                }
            },
            scales: {
                x: { stacked: true, beginAtZero: true, ticks: { stepSize: 1, precision: 0, font: { size: 12 } }, grid: { color: '#f1f5f9' } },
                y: { stacked: true, grid: { display: false }, ticks: { font: { size: 11, weight: '600' } } }
            }
        }
    });
}

// Register every chart created on this page, then paint it for the theme
// that is already active (light values reproduce the pre-dark-mode output).
THEME_CHARTS.push(statusChart, typeChart, deptChart, trendChart, facultyChart);
applyChartTheme();

let AF = { status: '', type_id: '', from: '', to: '' };

function applyFilters() {
    AF.status  = document.getElementById('filter-status').value;
    AF.type_id = document.getElementById('filter-type').value;
    AF.from    = document.getElementById('filter-from').value;
    AF.to      = document.getElementById('filter-to').value;

    const params = new URLSearchParams();
    if (AF.status)  params.set('status', AF.status);
    if (AF.type_id) params.set('type_id', AF.type_id);
    if (AF.from)    params.set('from', AF.from);
    if (AF.to)      params.set('to', AF.to);
    const qs = params.toString();
    const newUrl = window.location.pathname + (qs ? '?' + qs : '');
    window.history.replaceState({}, '', newUrl);

    const parts = [];
    const ss = document.getElementById('filter-status');
    const ts = document.getElementById('filter-type');
    if (AF.status)  parts.push(ss.options[ss.selectedIndex].text);
    if (AF.type_id) parts.push(ts.options[ts.selectedIndex].text);
    if (AF.from)    parts.push('From ' + AF.from);
    if (AF.to)      parts.push('To ' + AF.to);
    document.getElementById('filter-indicator').textContent = parts.length ? 'Active: ' + parts.join(' \u00B7 ') : '';

    openModal('Filtered Records', AF.status, AF.type_id, AF.from, AF.to, false);
}

function resetFilters() {
    AF = { status: '', type_id: '', from: '', to: '' };
    ['filter-status','filter-type','filter-from','filter-to'].forEach(id => {
        document.getElementById(id).value = '';
    });
    document.getElementById('filter-indicator').textContent = '';
    window.history.replaceState({}, '', window.location.pathname);
}

function drillByStatus(key, label, allStatuses) {
    openModal((label || 'All') + ' Activities', key, AF.type_id, AF.from, AF.to, !!allStatuses);
}

function drillByTypeLabel(label) {
    const sel = document.getElementById('filter-type');
    let typeId = '';
    for (const opt of sel.options) {
        if (opt.text === label) { typeId = opt.value; break; }
    }
    openModal(label + ' \u2014 Records', AF.status, typeId, AF.from, AF.to, false);
}

let lastFocused = null;

function openModal(title, status, typeId, from, to, allStatuses) {
    document.getElementById('modal-title').textContent = title;
    document.getElementById('modal-body').innerHTML = '<div class="modal-empty">Loading&hellip;</div>';
    document.getElementById('drill-modal').classList.add('open');
    document.body.style.overflow = 'hidden';
    lastFocused = document.activeElement;
    const closeBtn = document.querySelector('#drill-modal .modal-close');
    if (closeBtn) closeBtn.focus();

    const p = new URLSearchParams();
    if (status) p.set('status', status);
    if (typeId) p.set('type_id', typeId);
    if (from)   p.set('from', from);
    if (to)     p.set('to', to);
    if (allStatuses) p.set('all', '1');

    fetch(DRILL_URL + (p.toString() ? '?' + p.toString() : ''))
        .then(r => r.json())
        .then(rows => renderTable(rows))
        .catch(() => {
            document.getElementById('modal-body').innerHTML = '<div class="modal-empty">Unable to load records. Please try again.</div>';
        });
}

function renderTable(rows) {
    if (!rows.length) {
        document.getElementById('modal-body').innerHTML = '<div class="modal-empty">No records match the current selection.</div>';
        return;
    }
    let html = `<table class="drill-table"><thead><tr>
        <th>#</th><th>Title</th><th>Module</th><th>Status</th>
        <th>Submitted By</th><th>Academic Year</th><th>Created</th><th></th>
    </tr></thead><tbody>`;
    rows.forEach((r, i) => {
        const pill = 'status-pill pill-' + r.status;
        const lbl  = r.status.replace(/_/g,' ').replace(/\b\w/g,c=>c.toUpperCase());
        const date = (r.created_at||'').substring(0,10);
        html += `<tr>
            <td style="color:#94a3b8;font-size:12px;">${i+1}</td>
            <td><strong>${esc(r.title)}</strong></td>
            <td>${esc(r.activity_type_name)}</td>
            <td><span class="${pill}">${lbl}</span></td>
            <td>${esc(r.submitted_by||'\u2014')}</td>
            <td>${esc(r.academic_year_name||'\u2014')}</td>
            <td style="white-space:nowrap;">${date||'\u2014'}</td>
            <td><a href="${esc(ACT_BASE+r.id)}" target="_blank">View \u2192</a></td>
        </tr>`;
    });
    html += '</tbody></table>';
    document.getElementById('modal-body').innerHTML = html;
}

function esc(s){ return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

function closeModal() {
    document.getElementById('drill-modal').classList.remove('open');
    document.body.style.overflow = '';
    if (lastFocused) lastFocused.focus();
}

document.getElementById('drill-modal').addEventListener('click', e => { if (e.target.id==='drill-modal') closeModal(); });
document.addEventListener('keydown', e => {
    if (e.key==='Escape') closeModal();
    if (e.key==='Tab' && document.getElementById('drill-modal').classList.contains('open')) {
        const modal = document.getElementById('drill-modal');
        const focusables = modal.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
        if (!focusables.length) return;
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) { last.focus(); e.preventDefault(); }
        else if (!e.shiftKey && document.activeElement === last) { first.focus(); e.preventDefault(); }
    }
});

(function() {
    const params = new URLSearchParams(window.location.search);
    const statusVal = params.get('status') || '';
    const typeIdVal = params.get('type_id') || '';
    const fromVal = params.get('from') || '';
    const toVal = params.get('to') || '';
    if (statusVal) { document.getElementById('filter-status').value = statusVal; AF.status = statusVal; }
    if (typeIdVal) { document.getElementById('filter-type').value = typeIdVal; AF.type_id = typeIdVal; }
    if (fromVal) { document.getElementById('filter-from').value = fromVal; AF.from = fromVal; }
    if (toVal) { document.getElementById('filter-to').value = toVal; AF.to = toVal; }
    if (statusVal || typeIdVal || fromVal || toVal) {
        const parts = [];
        const ss = document.getElementById('filter-status');
        const ts = document.getElementById('filter-type');
        if (statusVal) parts.push(ss.options[ss.selectedIndex].text);
        if (typeIdVal) parts.push(ts.options[ts.selectedIndex].text);
        if (fromVal) parts.push('From ' + fromVal);
        if (toVal) parts.push('To ' + toVal);
        document.getElementById('filter-indicator').textContent = parts.length ? 'Active: ' + parts.join(' \u00B7 ') : '';
    }
})();
</script>

