<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <a href="<?= htmlspecialchars(url('/academic-years')) ?>">Administration</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">Academic Years</span>
</div>

<div class="page-hero">
    <span class="page-kicker">Calendar Control</span>
    <h1 class="hero-title">Academic Year Management</h1>
    <p class="hero-text">Control the reporting window, switch the active academic cycle, and keep submissions mapped to the correct institutional timeline.</p>
    <?php if ($activeYear): ?>
        <div class="hero-actions">
            <span class="status-pill status-admin_approved">Active Year: <?= htmlspecialchars($activeYear['name']) ?></span>
        </div>
    <?php endif; ?>
</div>

<div class="row">
    <div class="col" style="max-width: 400px;">
        <div class="card note-panel">
            <h3>Create Academic Year</h3>
            <p class="muted">Add the next reporting cycle and activate it when the institution is ready to accept submissions.</p>
            <form action="<?= htmlspecialchars(url('/academic-years/store')) ?>" method="POST" class="stack">
                <?= csrf_field() ?>
                <div>
                    <label>Year Name</label>
                    <input type="text" name="name" placeholder="2025-2026" required>
                </div>
                <div>
                    <label>Start Date</label>
                    <input type="date" name="start_date" required>
                </div>
                <div>
                    <label>End Date</label>
                    <input type="date" name="end_date" required>
                </div>
                <button class="btn" type="submit">Create Academic Year</button>
            </form>
        </div>
    </div>
    <div class="col">
        <div class="card surface-lift">
            <div class="section-title">
                <div>
                    <h3>Academic Year Archive</h3>
                    <p class="muted">Review available periods and switch the active operational year.</p>
                </div>
            </div>
            <div class="table-wrap table-glow">
            <div class="table-scroll">
            <table>
                <thead>
                <tr><th>Year</th><th>Start Date</th><th>End Date</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php if (empty($years)): ?>
                    <tr>
                        <td colspan="5"><div class="empty-state">No academic years have been created yet.</div></td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($years as $year): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($year['name']) ?></strong></td>
                        <td><?= htmlspecialchars($year['start_date']) ?></td>
                        <td><?= htmlspecialchars($year['end_date']) ?></td>
                        <td>
                            <?php if ((int)$year['is_active'] === 1): ?>
                                <span class="status-pill status-admin_approved">Active</span>
                            <?php else: ?>
                                <span class="status-pill status-draft">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int)$year['is_active'] !== 1): ?>
                                <form action="<?= htmlspecialchars(url('/academic-years/' . (int)$year['id'] . '/activate')) ?>" method="POST" class="inline-form">
                                    <?= csrf_field() ?>
                                    <button class="btn sm" type="submit">Set Active</button>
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
    </div>
</div>
