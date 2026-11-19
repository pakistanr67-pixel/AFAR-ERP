<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <a href="<?= htmlspecialchars(url('/admin/users')) ?>">Users</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">Edit: <?= htmlspecialchars($editUser['full_name']) ?></span>
</div>

<div class="page-hero">
    <span class="page-kicker">Administration</span>
    <h1 class="hero-title">Edit User: <?= htmlspecialchars($editUser['full_name']) ?></h1>
    <p class="hero-text">Update user account details, role, and department assignment.</p>
</div>

<div class="row">
    <div class="col col-side" style="max-width: 360px;">
        <div class="card note-panel">
            <h3>User Info</h3>
            <ul class="list-clean">
                <li><strong>Email:</strong> <?= htmlspecialchars($editUser['email']) ?></li>
                <li><strong>Created:</strong> <?= ost_date($editUser['created_at'] ?? '') ?></li>
                <li><strong>Status:</strong> <?= $editUser['is_active'] ? 'Active' : 'Inactive' ?></li>
            </ul>
        </div>
    </div>
    <div class="col">
        <div class="card">
            <?php if (!empty($error)): ?>
                <div class="flash flash-error mb-2"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="<?= htmlspecialchars(url('/admin/users/' . (int)$editUser['id'] . '/update')) ?>" method="POST" class="stack">
                <?= csrf_field() ?>

                <div>
                    <label>Full Name</label>
                    <input type="text" name="full_name" value="<?= htmlspecialchars($editUser['full_name']) ?>" required>
                </div>
                <div>
                    <label>Job Designation</label>
                    <?php
                    $currentDesignation = (string) ($editUser['designation'] ?? '');
                    $designationOptions = \App\Models\User::DESIGNATIONS;
                    /* Keep any legacy free-text value selectable so saving the form never silently clears it. */
                    if ($currentDesignation !== '' && !in_array($currentDesignation, $designationOptions, true)) {
                        $designationOptions[] = $currentDesignation;
                    }
                    ?>
                    <select name="designation">
                        <option value="">Select Designation...</option>
                        <?php foreach ($designationOptions as $designation): ?>
                            <option value="<?= htmlspecialchars($designation) ?>" <?= $currentDesignation === (string)$designation ? 'selected' : '' ?>><?= htmlspecialchars($designation) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($editUser['email']) ?>" required>
                </div>
                <div>
                    <label>New Password (leave blank to keep current)</label>
                    <input type="password" name="new_password" placeholder="Leave blank to keep current" minlength="8">
                </div>
                <div>
                    <label>Role</label>
                    <select name="role_id" required>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= (int)$role['id'] ?>" <?= (int)$role['id'] === (int)$editUser['role_id'] ? 'selected' : '' ?>><?= htmlspecialchars($role['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Department</label>
                    <select name="department_id" required>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= (int)$dept['id'] ?>" <?= (int)$dept['id'] === (int)$editUser['department_id'] ? 'selected' : '' ?>><?= htmlspecialchars($dept['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label><input type="checkbox" name="is_active" value="1" <?= $editUser['is_active'] ? 'checked' : '' ?>> Active Account</label>
                </div>

                <div class="hero-actions">
                    <button class="btn" type="submit">Save Changes</button>
                    <a class="btn ghost" href="<?= htmlspecialchars(url('/admin/users')) ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
