<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <a href="<?= htmlspecialchars(url('/admin/departments')) ?>">Administration</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">Departments</span>
</div>

<div class="page-hero">
    <span class="page-kicker">Administration</span>
    <h1 class="hero-title">Department Management</h1>
    <p class="hero-text">Manage organizational departments used for user assignment and activity routing.</p>
</div>

<div class="row">
    <div class="col col-side" style="max-width: 480px;">
        <div class="card">
            <h3 class="mb-2">Add Department</h3>
            <form action="<?= htmlspecialchars(url('/admin/departments/store')) ?>" method="POST" class="flex-end">
                <?= csrf_field() ?>
                <div style="flex:1;">
                    <label class="label-sm">Department Name</label>
                    <input type="text" name="name" placeholder="e.g. Anatomy Department" required class="input-full">
                </div>
                <button class="btn" type="submit">Add</button>
            </form>
        </div>
    </div>
    <div class="col">
        <div class="card surface-lift">
            <div class="section-title">
                <div>
                    <h3>Departments</h3>
                    <p class="muted"><?= count($departments) ?> department(s) configured.</p>
                </div>
            </div>

            <form method="GET" action="<?= htmlspecialchars(url('/admin/departments')) ?>" class="filter-bar">
                <div class="filter-field grow">
                    <label for="dept-q">Search</label>
                    <input type="text" id="dept-q" name="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Search departments...">
                </div>
                <div class="filter-actions">
                    <button class="btn" type="submit"><span class="ms-icon" aria-hidden="true">search</span>Search</button>
                    <?php if (!empty($search)): ?>
                        <a class="btn ghost" href="<?= htmlspecialchars(url('/admin/departments')) ?>">Clear</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-wrap table-glow">
            <div class="table-scroll">
            <table>
                <thead>
                <tr>
                    <th>Department</th>
                    <th>Users</th>
                    <th>Activities</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($departments)): ?>
                    <tr><td colspan="4"><div class="empty-state">No departments found.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($departments as $dept): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($dept['name']) ?></strong></td>
                        <td><?= (int)$dept['user_count'] ?></td>
                        <td><?= (int)$dept['activity_count'] ?></td>
                        <td class="text-nowrap">
                            <button class="btn sm ghost" onclick="document.getElementById('edit-<?= (int)$dept['id'] ?>').style.display='block'">Edit</button>
                            <form action="<?= htmlspecialchars(url('/admin/departments/' . (int)$dept['id'] . '/delete')) ?>" method="POST" class="inline-form" onsubmit="return confirm('Delete this department? This cannot be undone.');">
                                <?= csrf_field() ?>
                                <button class="btn sm danger" type="submit">Delete</button>
                            </form>
                            <div id="edit-<?= (int)$dept['id'] ?>" style="display:none; margin-top:8px;">
                                <form action="<?= htmlspecialchars(url('/admin/departments/' . (int)$dept['id'] . '/update')) ?>" method="POST" class="flex-center" style="gap:8px;">
                                    <?= csrf_field() ?>
                                    <input type="text" name="name" value="<?= htmlspecialchars($dept['name']) ?>" required style="flex:1;">
                                    <button class="btn sm" type="submit">Save</button>
                                    <button class="btn sm ghost" type="button" onclick="this.closest('div').style.display='none'">Cancel</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            </div>
        </div>
    </div>
</div>
