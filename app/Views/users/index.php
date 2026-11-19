<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <a href="<?= htmlspecialchars(url('/admin/users')) ?>">Administration</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">Users</span>
</div>

<div class="page-hero">
    <span class="page-kicker">Administration</span>
    <h1 class="hero-title">User Management</h1>
    <p class="hero-text">Create, edit, and manage user accounts, roles, and department assignments.</p>
    <div class="hero-actions">
        <a class="btn" href="<?= htmlspecialchars(url('/admin/users/create')) ?>">Add New User</a>
        <a class="btn ghost" href="<?= htmlspecialchars(url('/admin/departments')) ?>">Manage Departments</a>
    </div>
</div>

<div class="card surface-lift">
    <div class="section-title">
        <div>
            <h3>System Users</h3>
            <p class="muted"><?= count($users) ?> user(s) registered in the system.</p>
        </div>
    </div>

    <form method="GET" action="<?= htmlspecialchars(url('/admin/users')) ?>" class="flex-end" style="padding: 0 24px 16px;">
        <div style="flex:1; min-width:200px;">
            <label class="label-sm">Search</label>
            <input type="text" name="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Search by name, email, role, or department..." class="input-full">
        </div>
        <button class="btn" type="submit">Search</button>
        <?php if (!empty($search)): ?>
            <a class="btn ghost" href="<?= htmlspecialchars(url('/admin/users')) ?>">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-wrap table-glow">
    <div class="table-scroll">
    <table>
        <thead>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Department</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($users)): ?>
            <tr><td colspan="6"><div class="empty-state">No users found.</div></td></tr>
        <?php endif; ?>
        <?php foreach ($users as $u): ?>
            <?php
            $roleClass = match($u['role_name'] ?? '') {
                'Faculty' => 'role-pill-faculty',
                'HOD' => 'role-pill-hod',
                'Admin' => 'role-pill-admin',
                'Dean' => 'role-pill-dean',
                'HR' => 'role-pill-hr',
                'SuperAdmin' => 'role-pill-superadmin',
                default => 'role-pill-faculty',
            };
            ?>
            <tr>
                <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="status-pill <?= $roleClass ?>"><?= htmlspecialchars(\App\Services\AuthService::roleLabel($u['role_name'])) ?></span></td>
                <td><?= htmlspecialchars($u['department_name']) ?></td>
                <td>
                    <?php if ($u['is_active']): ?>
                        <span class="status-pill status-active">Active</span>
                    <?php else: ?>
                        <span class="status-pill status-inactive">Inactive</span>
                    <?php endif; ?>
                </td>
                <td class="text-nowrap">
                    <a class="btn sm ghost" href="<?= htmlspecialchars(url('/admin/users/' . (int)$u['id'] . '/edit')) ?>">Edit</a>
                    <?php if ((int)$u['id'] !== (int)($user['id'] ?? 0)): ?>
                        <form action="<?= htmlspecialchars(url('/admin/users/' . (int)$u['id'] . '/delete')) ?>" method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this user?');">
                            <?= csrf_field() ?>
                            <button class="btn sm danger" type="submit">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    </div>
</div>
