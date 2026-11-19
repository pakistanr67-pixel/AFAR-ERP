<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">My Profile</span>
</div>

<div class="page-hero">
    <span class="page-kicker">Account Settings</span>
    <h1 class="hero-title">My Profile</h1>
    <p class="hero-text">Manage your account credentials and personal information.</p>
</div>

<?php if (!empty($error)): ?>
    <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col col-side" style="max-width: 500px;">
        <div class="card">
            <h3 class="mb-2">Account Information</h3>
            <ul class="list-clean">
                <li><strong>Full Name:</strong> <?= htmlspecialchars($profile['full_name']) ?></li>
                <li><strong>Email:</strong> <?= htmlspecialchars($profile['email']) ?></li>
                <li><strong>Role:</strong> <?= htmlspecialchars(\App\Services\AuthService::roleLabel($profile['role_name'])) ?></li>
                <li><strong>Department:</strong> <?= htmlspecialchars($profile['department_name'] ?? 'N/A') ?></li>
            </ul>
        </div>
    </div>

    <div class="col col-side" style="max-width: 500px;">
        <div class="card">
            <h3 class="mb-2">Change Password</h3>
            <p class="muted text-sm mb-2">Enter your current password and choose a new one. Minimum 8 characters required.</p>
            <form action="<?= htmlspecialchars(url('/profile/update-password')) ?>" method="POST" class="stack">
                <?= csrf_field() ?>
                <div>
                    <label>Current Password</label>
                    <input type="password" name="current_password" placeholder="Enter current password" required autocomplete="current-password">
                </div>
                <div>
                    <label>New Password</label>
                    <input type="password" name="new_password" placeholder="Minimum 8 characters" required minlength="8" autocomplete="new-password">
                </div>
                <div>
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" placeholder="Re-enter new password" required minlength="8" autocomplete="new-password">
                </div>
                <button class="btn" type="submit">Update Password</button>
            </form>
        </div>
    </div>
</div>
