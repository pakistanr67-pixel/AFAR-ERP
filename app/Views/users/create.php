<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <a href="<?= htmlspecialchars(url('/admin/users')) ?>">Users</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">Create</span>
</div>

<div class="page-hero">
    <span class="page-kicker">Administration</span>
    <h1 class="hero-title">Add New User</h1>
    <p class="hero-text">Create a new user account with role and department assignment.</p>
</div>

<div class="row">
    <div class="col col-side" style="max-width: 360px;">
        <div class="card note-panel">
            <h3>Guidelines</h3>
            <ul class="list-clean">
                <li>Provide a valid email address for login credentials.</li>
                <li>Use a strong initial password (user can change later).</li>
                <li>Assign the correct role to ensure proper access.</li>
                <li>Department assignment determines data visibility.</li>
            </ul>
        </div>
    </div>
    <div class="col">
        <div class="card">
            <?php if (!empty($error)): ?>
                <div class="flash flash-error mb-2"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="<?= htmlspecialchars(url('/admin/users/store')) ?>" method="POST" class="stack">
                <?= csrf_field() ?>

                <div>
                    <label>Full Name</label>
                    <input type="text" name="full_name" placeholder="Dr. Jane Smith" required>
                </div>
                <div>
                    <label>Job Designation</label>
                    <select name="designation" required>
                        <option value="">Select Designation...</option>
                        <?php foreach (\App\Models\User::DESIGNATIONS as $designation): ?>
                            <option value="<?= htmlspecialchars($designation) ?>"><?= htmlspecialchars($designation) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="jane.smith@com.edu" required>
                </div>
                <div>
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Minimum 8 characters" required minlength="8">
                </div>
                <div>
                    <label>Role</label>
                    <select name="role_id" required>
                        <option value="">Select Role...</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= (int)$role['id'] ?>"><?= htmlspecialchars($role['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Department</label>
                    <select name="department_id" required>
                        <option value="">Select Department...</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= (int)$dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="hero-actions">
                    <button class="btn" type="submit">Create User</button>
                    <a class="btn ghost" href="<?= htmlspecialchars(url('/admin/users')) ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
