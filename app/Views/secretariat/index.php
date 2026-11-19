<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">Secretariat</span>
</div>

<div class="page-hero">
    <span class="page-kicker">Secretariat Assignment</span>
    <h1 class="hero-title">Appendix A Secretariat</h1>
    <p class="hero-text">Assign Medical or Executive Secretariat accounts that compile Appendix A teaching evaluations from LOGSIS. Each account is scoped to one department and can only work on Appendix A for that department's faculty.</p>
    <div class="hero-actions">
        <a class="btn ghost" href="<?= htmlspecialchars(url('/activities/module/appendix-a?status=all')) ?>">View Appendix A Records</a>
    </div>
</div>

<div class="row">
    <div class="col" style="max-width:460px;">
        <div class="card">
            <div class="section-title">
                <div>
                    <h3>Assign a Secretariat Account</h3>
                    <p class="muted">The account will be created with the Secretary role.</p>
                </div>
            </div>
            <form method="POST" action="<?= htmlspecialchars(url('/secretariat/store')) ?>" class="stack">
                <?= csrf_field() ?>
                <div>
                    <label for="sec-name">Full name</label>
                    <input type="text" id="sec-name" name="full_name" required placeholder="e.g. Ms. Fatma Al-Balushi">
                </div>
                <div>
                    <label for="sec-designation">Designation</label>
                    <select id="sec-designation" name="designation">
                        <?php foreach (($designations ?? []) as $designation): ?>
                            <option value="<?= htmlspecialchars($designation) ?>"><?= htmlspecialchars($designation) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="sec-department">Department</label>
                    <select id="sec-department" name="department_id" required <?= !empty($isHod) ? 'disabled' : '' ?>>
                        <option value="">Select department...</option>
                        <?php foreach (($departments ?? []) as $department): ?>
                            <option value="<?= (int)$department['id'] ?>" <?= (int)($departmentId ?? 0) === (int)$department['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($department['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($isHod)): ?>
                        <input type="hidden" name="department_id" value="<?= (int)$departmentId ?>">
                        <p class="filter-hint">HODiv accounts assign Secretariat within their own department only.</p>
                    <?php endif; ?>
                </div>
                <div>
                    <label for="sec-email">Email</label>
                    <input type="email" id="sec-email" name="email" required placeholder="name@com-erp.local">
                </div>
                <div>
                    <label for="sec-password">Temporary password</label>
                    <input type="text" id="sec-password" name="password" required placeholder="Share securely with the assignee">
                </div>
                <button class="btn" type="submit">Assign Secretariat Account</button>
            </form>
        </div>
    </div>

    <div class="col">
        <div class="card surface-lift">
            <div class="section-title">
                <div>
                    <h3>Assigned Secretariat</h3>
                    <p class="muted"><?= count($secretaries ?? []) ?> account(s)<?= !empty($isHod) ? ' in your department' : ' across all departments' ?>.</p>
                </div>
            </div>
            <div class="table-wrap table-glow">
            <div class="table-scroll">
            <table>
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Designation</th>
                    <th>Department</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($secretaries)): ?>
                    <tr><td colspan="6"><div class="empty-state">No Secretariat accounts assigned yet.</div></td></tr>
                <?php endif; ?>
                <?php foreach (($secretaries ?? []) as $secretary): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars((string)$secretary['full_name']) ?></strong></td>
                        <td><?= htmlspecialchars((string)($secretary['designation'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($secretary['department_name'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)$secretary['email']) ?></td>
                        <td>
                            <?php if ((int)($secretary['is_active'] ?? 0) === 1): ?>
                                <span class="status-pill status-admin_approved">Active</span>
                            <?php else: ?>
                                <span class="status-pill status-rejected">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <form action="<?= htmlspecialchars(url('/secretariat/' . (int)$secretary['id'] . '/toggle')) ?>" method="POST" class="inline-form">
                                <?= csrf_field() ?>
                                <button class="btn sm <?= (int)($secretary['is_active'] ?? 0) === 1 ? 'danger' : '' ?>" type="submit">
                                    <?= (int)($secretary['is_active'] ?? 0) === 1 ? 'Deactivate' : 'Activate' ?>
                                </button>
                            </form>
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
