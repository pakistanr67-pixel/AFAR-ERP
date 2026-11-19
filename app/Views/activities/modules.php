<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <a href="<?= htmlspecialchars(url('/activities')) ?>">Activities</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">Modules</span>
</div>

<div class="page-hero">
    <span class="page-kicker">Submission Modules</span>
    <h1 class="hero-title">Select a module to begin your submission</h1>
    <p class="hero-text">Each module provides a dedicated submission and review workflow, unified under a single approval pipeline and annual reporting system.</p>
    <div class="pill-row" style="margin-top:12px;">
        <span class="pill">Structured Workflow</span>
        <span class="pill">Role-Based Approvals</span>
        <span class="pill">Report-Ready Output</span>
    </div>
</div>

<div class="module-grid">
    <?php if (empty($modules)): ?>
        <div class="empty-state" style="grid-column:1 / -1;">No modules are configured yet.</div>
    <?php endif; ?>
    <?php foreach ($modules as $slug => $module): ?>
        <?php $isAppendix = $module['type'] === 'appendix'; ?>
        <?php $stat = $module['stats']; ?>
        <?php $maxPoints = $module['max_points']; ?>
        <?php $points = $module['points']; ?>
        <?php $recordsUrl = htmlspecialchars(url('/activities/module/' . urlencode((string)$slug))); ?>
        <?php $createUrl = htmlspecialchars(url('/activities/create/' . urlencode((string)$slug))); ?>

        <article class="card module-tile">
            <div class="module-tile-accent <?= $isAppendix ? 'appendix-accent' : '' ?>"></div>
            <div class="module-tile-body">
                <a class="module-tile-link" href="<?= $recordsUrl ?>" aria-label="<?= htmlspecialchars($module['label']) ?> — view records">
                    <span class="module-type-badge <?= $isAppendix ? 'appendix-badge' : '' ?>"><?= $isAppendix ? 'AFAR Appendix' : 'Activity Module' ?></span>
                    <h3 class="mt-1"><?= htmlspecialchars($module['label']) ?></h3>
                    <p class="muted text-sm mt-1" style="line-height:1.5;">
                        <?= htmlspecialchars($module['desc']) ?>
                    </p>
                </a>

                <?php if ($isAppendix && $maxPoints !== null): ?>
                    <div class="score-panel">
                        <div class="score-row">
                            <span class="score-label">Current Total</span>
                            <span class="score-value">
                                <?= $points !== null ? number_format((float)$points, 2) . ' / ' . $maxPoints . ' pts' : '0.00 / ' . $maxPoints . ' pts' ?>
                            </span>
                        </div>
                        <?php $pct = $points !== null && $maxPoints > 0 ? (int)round(((float)$points / (float)$maxPoints) * 100) : 0; ?>
                        <div class="score-bar">
                            <div class="score-bar-fill" style="width:<?= min(100, max(0, $pct)) ?>%;"></div>
                        </div>
                        <span class="muted text-xs" style="min-height:1.2em;">
                            <?= $module['weight'] !== null ? 'Weight: ' . $module['weight'] . '% of AFAR score' : '' ?>
                        </span>
                    </div>
                <?php endif; ?>

                <div class="module-stats">
                    <span class="stat-chip"><strong><?= $stat['total'] ?></strong> Total</span>
                    <span class="stat-chip chip-draft"><strong><?= $stat['draft'] ?></strong> Draft</span>
                    <span class="stat-chip chip-pending"><strong><?= $stat['pending'] ?></strong> In Review</span>
                    <span class="stat-chip chip-approved"><strong><?= $stat['approved'] ?></strong> Approved</span>
                </div>
            </div>

            <div class="module-actions">
                <?php if (($roleName ?? '') === 'HOD' && $slug === 'appendix-f'): ?>
                    <a class="btn sm" href="<?= htmlspecialchars(url('/peer-reviews/initiate')) ?>">Initiate Peer Review</a>
                <?php elseif ($isFaculty && $slug !== 'appendix-f'): ?>
                    <a class="btn sm" href="<?= $createUrl ?>">Submit New</a>
                <?php endif; ?>
                <a class="btn sm ghost" href="<?= $recordsUrl ?>"><?= $isFaculty ? 'View Records' : 'Review Records' ?></a>
            </div>
        </article>
    <?php endforeach; ?>
</div>