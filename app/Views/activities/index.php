<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <span class="bc-current"><?= htmlspecialchars($pageTitle ?? 'Activities') ?></span>
</div>

<div class="page-hero">
    <span class="page-kicker">Activity Workspace</span>
    <h1 class="hero-title"><?= htmlspecialchars($pageTitle ?? 'Activities') ?></h1>
    <p class="hero-text">Monitor the academic activity pipeline, move submissions through approval, and maintain organized module records.</p>
    <div class="kpi-strip">
        <div class="kpi-chip">
            Total Records
            <strong><?= $pagination['total'] ?? count($activities) ?></strong>
        </div>
        <div class="kpi-chip">
            SLA Monitoring
            <strong>Active</strong>
        </div>
        <div class="kpi-chip">
            Workflow Status
            <strong>Live Tracking</strong>
        </div>
    </div>
    <div class="hero-actions">
        <?php if (($user['role_name'] ?? '') === 'Faculty'): ?>
            <?php if (!empty($moduleSlug) && $moduleSlug !== 'appendix-f'): ?>
                <a class="btn" href="<?= htmlspecialchars(url('/activities/create/' . urlencode((string)$moduleSlug))) ?>">Create New Entry</a>
            <?php elseif (($moduleSlug ?? '') === 'appendix-f'): ?>
                <span class="pill">Appendix F is assigned by the Chairperson</span>
            <?php else: ?>
                <a class="btn" href="<?= htmlspecialchars(url('/activities/modules')) ?>">Open Activity Modules</a>
            <?php endif; ?>
            <a class="btn ghost" href="<?= htmlspecialchars(url('/activities/modules')) ?>">Browse All Modules</a>
        <?php elseif (($user['role_name'] ?? '') === 'HOD' && ($moduleSlug ?? '') === 'appendix-f'): ?>
            <a class="btn" href="<?= htmlspecialchars(url('/peer-reviews/initiate')) ?>">Initiate Peer Review</a>
            <a class="btn ghost" href="<?= htmlspecialchars(url('/activities/module/appendix-f?status=all')) ?>">All Appendix F Records</a>
        <?php endif; ?>
    </div>
</div>

<div class="card surface-lift">
    <div class="section-title">
        <div>
            <h3>Submission Records</h3>
            <p class="muted">Complete view of current activity records and approval actions.</p>
        </div>
    </div>

    <form method="GET" action="<?= htmlspecialchars(url('/activities' . (!empty($moduleSlug) ? '/module/' . urlencode((string)$moduleSlug) : ''))) ?>" class="flex-end" style="padding: 0 24px 16px;">
        <div style="flex:1; min-width:200px;">
            <label class="label-sm">Search</label>
            <input type="text" name="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Search by title or description..." class="input-full">
        </div>
        <div style="min-width:160px;">
            <label class="label-sm">Status</label>
            <select name="status" class="input-full">
                <option value="">All Statuses</option>
                <option value="draft" <?= ($filterStatus ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="submitted" <?= ($filterStatus ?? '') === 'submitted' ? 'selected' : '' ?>>Submitted</option>
                <option value="hod_approved" <?= ($filterStatus ?? '') === 'hod_approved' ? 'selected' : '' ?>>HODiv Approved</option>
                <option value="admin_approved" <?= ($filterStatus ?? '') === 'admin_approved' ? 'selected' : '' ?>>Admin Approved</option>
                <option value="rejected" <?= ($filterStatus ?? '') === 'rejected' ? 'selected' : '' ?>>Revision Requested</option>
            </select>
        </div>
        <button class="btn" type="submit">Filter</button>
        <?php if (!empty($search) || !empty($filterStatus)): ?>
            <a class="btn ghost" href="<?= htmlspecialchars(url('/activities' . (!empty($moduleSlug) ? '/module/' . urlencode((string)$moduleSlug) : ''))) ?>">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-wrap table-glow">
    <div class="table-scroll">
    <table>
        <thead>
        <tr>
            <th>Title</th>
            <?php $showFaculty = ($user['role_name'] ?? '') !== 'Faculty'; ?>
            <?php if ($showFaculty): ?><th>Faculty</th><?php endif; ?>
            <th>Module</th>
            <th>Academic Year</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($activities)): ?>
            <tr>
                <td colspan="<?= $showFaculty ? 6 : 5 ?>"><div class="empty-state">No activities found matching your criteria.</div></td>
            </tr>
        <?php endif; ?>
        <?php foreach ($activities as $activity): ?>
            <?php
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
            ?>
            <tr>
                <td><strong><?= htmlspecialchars($activity['title']) ?></strong></td>
                <?php if ($showFaculty): ?>
                <td>
                    <strong><?= htmlspecialchars((string)($activity['full_name'] ?? '—')) ?></strong>
                    <?php if (!empty($activity['owner_designation'])): ?>
                        <div class="muted text-xs"><?= htmlspecialchars((string)$activity['owner_designation']) ?></div>
                    <?php endif; ?>
                    <?php if ((int)($activity['activity_type_id'] ?? 0) === 11): ?>
                        <div class="muted text-xs" style="margin-top:2px;">
                            Peer Reviewer:
                            <?php if (!empty($activity['peer_reviewer_name'])): ?>
                                <strong><?= htmlspecialchars((string)$activity['peer_reviewer_name']) ?></strong><?= !empty($activity['peer_reviewer_designation']) ? ' — ' . htmlspecialchars((string)$activity['peer_reviewer_designation']) : '' ?>
                            <?php else: ?>
                                Not assigned
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
                <td><?= htmlspecialchars($activity['activity_type_name']) ?></td>
                <td><?= htmlspecialchars($activity['academic_year_name']) ?></td>
                <td>
                    <span class="status-pill status-<?= htmlspecialchars((string)$activity['status']) ?>"><?= htmlspecialchars(status_label((string)$activity['status'])) ?></span>
                    <span class="sla-pill <?= $slaClass ?>" style="margin-left:6px;"><?= htmlspecialchars($slaLabel) ?></span>
                </td>
                <td class="text-nowrap">
                    <a class="btn sm ghost" href="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'])) ?>">View</a>
                    <?php if (($user['role_name'] ?? '') === 'Faculty' && in_array($activity['status'], ['draft', 'rejected'], true) && (int)$activity['user_id'] === (int)($user['id'] ?? 0)): ?>
                        <a class="btn sm ghost" href="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/edit')) ?>"><?= $activity['status'] === 'rejected' ? 'Revise' : 'Edit' ?></a>
                        <?php if ($activity['status'] === 'draft'): ?>
                        <form action="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/submit')) ?>" method="POST" class="inline-form">
                            <?= csrf_field() ?>
                            <button class="btn sm" type="submit">Submit</button>
                        </form>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (($user['role_name'] ?? '') === 'Secretary' && (int)$activity['activity_type_id'] === 6 && in_array($activity['status'], ['draft', 'rejected'], true) && (int)$activity['department_id'] === (int)($user['department_id'] ?? -1)): ?>
                        <a class="btn sm ghost" href="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/edit')) ?>"><?= $activity['status'] === 'rejected' ? 'Revise' : 'Edit' ?></a>
                        <?php if ($activity['status'] === 'draft'): ?>
                        <form action="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/submit')) ?>" method="POST" class="inline-form">
                            <?= csrf_field() ?>
                            <button class="btn sm" type="submit">Submit to HODiv</button>
                        </form>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (($user['role_name'] ?? '') === 'HOD' && $activity['status'] === 'submitted'): ?>
                        <form action="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/approve-hod')) ?>" method="POST" class="inline-form">
                            <?= csrf_field() ?>
                            <button class="btn sm" type="submit">Approve HODiv</button>
                        </form>
                    <?php endif; ?>
                    <?php if (($user['role_name'] ?? '') === 'Admin' && $activity['status'] === 'hod_approved'): ?>
                        <form action="<?= htmlspecialchars(url('/activities/' . (int)$activity['id'] . '/approve-admin')) ?>" method="POST" class="inline-form">
                            <?= csrf_field() ?>
                            <button class="btn sm" type="submit">Approve Admin</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    </div>

    <?php if (($pagination['pages'] ?? 1) > 1): ?>
    <div class="pagination-bar">
        <?php
        $currentPage = $pagination['page'];
        $totalPages = $pagination['pages'];
        $baseUrl = url('/activities' . (!empty($moduleSlug) ? '/module/' . urlencode((string)$moduleSlug) : ''));
        $buildLink = function(int $p) use ($baseUrl, $search, $filterStatus) {
            $params = [];
            if ($p > 1) $params[] = "page={$p}";
            if (!empty($search)) $params[] = "q=" . urlencode($search);
            if (!empty($filterStatus)) $params[] = "status=" . urlencode($filterStatus);
            return $baseUrl . (!empty($params) ? '?' . implode('&', $params) : '');
        };
        ?>
        <a class="page-btn <?= $currentPage <= 1 ? 'disabled' : '' ?>" href="<?= htmlspecialchars($buildLink(max(1, $currentPage - 1))) ?>">&laquo;</a>
        <?php for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++): ?>
            <a class="page-btn <?= $i === $currentPage ? 'active' : '' ?>" href="<?= htmlspecialchars($buildLink($i)) ?>"><?= $i ?></a>
        <?php endfor; ?>
        <a class="page-btn <?= $currentPage >= $totalPages ? 'disabled' : '' ?>" href="<?= htmlspecialchars($buildLink(min($totalPages, $currentPage + 1))) ?>">&raquo;</a>
        <span class="page-info">Page <?= $currentPage ?> of <?= $totalPages ?></span>
    </div>
    <?php endif; ?>
</div>
