<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">Notifications</span>
</div>

<div class="page-hero">
    <span class="page-kicker">Notifications</span>
    <h1 class="hero-title">Notification Center</h1>
    <p class="hero-text">System alerts and approval updates for your account.</p>
    <div class="hero-actions">
        <?php if ($unreadCount > 0): ?>
            <form action="<?= htmlspecialchars(url('/notifications/mark-all-read')) ?>" method="POST" class="inline-form">
                <?= csrf_field() ?>
                <button class="btn" type="submit">Mark All Read (<?= (int)$unreadCount ?>)</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card surface-lift">
    <div class="section-title">
        <div>
            <h3>All Notifications</h3>
            <p class="muted"><?= count($notifications) ?> notification(s) total.</p>
        </div>
    </div>
    <?php if (empty($notifications)): ?>
        <div class="empty-state" style="padding: 40px;">No notifications yet. System alerts will appear here.</div>
    <?php else: ?>
        <div style="padding: 0 24px 24px;">
            <?php foreach ($notifications as $n): ?>
                <a href="<?= htmlspecialchars(url('/notifications/' . (int)$n['id'] . '/goto')) ?>" class="notif-entry notif-open <?= $n['is_read'] ? '' : 'unread' ?>" title="Open and mark as read">
                    <div class="flex-between-baseline" style="margin-bottom:4px;">
                        <strong style="font-size:14px;"><?= htmlspecialchars($n['title']) ?></strong>
                        <span class="text-xs text-muted"><?= ost_date($n['created_at']) ?></span>
                    </div>
                    <div class="text-sm text-muted" style="margin-bottom:8px;"><?= htmlspecialchars($n['message']) ?></div>
                    <div class="flex-between">
                        <span class="text-xs <?= $n['is_read'] ? 'text-muted' : 'status-pill status-submitted' ?>"><?= $n['is_read'] ? 'Read' : 'Unread' ?></span>
                        <span class="text-xs text-brand" style="font-weight:600;">Open &rarr;</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
