<?php
$deptTotals = [];
foreach ($rows as $row) {
    $dept = (string)$row['department_name'];
    $deptTotals[$dept] = ($deptTotals[$dept] ?? 0) + (int)$row['total_activities'];
}
$maxDeptTotal = empty($deptTotals) ? 1 : max($deptTotals);
arsort($deptTotals);

$grandTotal = $summary['total_approved'];
$facultyCount = $summary['faculty_count'];
$deptCount = $summary['department_count'];
$typeData = $summary['by_type'] ?? [];
$deptData = $summary['by_department'] ?? [];
?>

<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">Annual Report</span>
</div>

<div class="page-hero">
    <span class="page-kicker">Annual Report</span>
    <h1 class="hero-title">Approved Activity Summary</h1>
    <p class="hero-text">Review department-level approved activity totals and export the report in PDF or Excel format for institutional circulation.</p>
    <div class="kpi-strip">
        <div class="kpi-chip kpi-accent">
            Total Approved
            <strong><?= $grandTotal ?></strong>
        </div>
        <div class="kpi-chip">
            Reporting Year
            <strong><?= $yearName ? htmlspecialchars($yearName) : 'None Selected' ?></strong>
        </div>
        <div class="kpi-chip">
            Departments
            <strong><?= $deptCount ?></strong>
        </div>
        <div class="kpi-chip">
            Faculty Involved
            <strong><?= $facultyCount ?></strong>
        </div>
    </div>
    <div class="hero-actions">
        <?php if ($yearId > 0): ?>
            <a class="btn" href="<?= htmlspecialchars(url('/reports/export/pdf') . '?academic_year_id=' . $yearId) ?>">
                <span class="ms-icon sm" aria-hidden="true">picture_as_pdf</span>
                Export PDF
            </a>
            <a class="btn ghost" href="<?= htmlspecialchars(url('/reports/export/excel') . '?academic_year_id=' . $yearId) ?>">
                <span class="ms-icon sm" aria-hidden="true">grid_on</span>
                Export Excel
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="report-top-cards">
    <div class="card note-panel">
        <h3 class="mb-1">Report Controls</h3>
        <p class="muted text-sm mb-1">Select the academic year to refresh the approved activity summary.</p>
        <form method="GET" action="<?= htmlspecialchars(url('/reports/annual')) ?>" class="stack">
            <div>
                <label class="label-sm">Academic Year</label>
                <select name="academic_year_id" required>
                    <?php foreach ($years as $year): ?>
                        <option value="<?= (int)$year['id'] ?>" <?= (int)$year['id'] === $yearId ? 'selected' : '' ?>>
                            <?= htmlspecialchars($year['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn" type="submit">Load Report</button>
        </form>
    </div>

    <div class="card surface-lift">
        <div class="section-title">
            <div>
                <h3>By Activity Type</h3>
                <p class="muted text-sm">Approved count per module.</p>
            </div>
        </div>
        <?php if ($yearId === 0 || empty($typeData)): ?>
            <div class="empty-state"><?= $yearId === 0 ? 'Select a year first.' : 'No data for this year.' ?></div>
        <?php else: ?>
            <ul class="list-clean">
                <?php foreach ($typeData as $t): ?>
                    <li>
                        <div class="flex-between" style="margin-bottom:4px;">
                            <span class="text-sm"><?= htmlspecialchars($t['label']) ?></span>
                            <strong class="text-brand"><?= (int)$t['total'] ?></strong>
                        </div>
                        <div class="report-bar-track">
                            <div class="report-bar-fill" style="width:<?= $grandTotal > 0 ? round(((int)$t['total'] / $grandTotal) * 100) : 0 ?>%;"></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="card surface-lift">
        <div class="section-title">
            <div>
                <h3>By Department</h3>
                <p class="muted text-sm">Total approved per department.</p>
            </div>
        </div>
        <?php if ($yearId === 0 || empty($deptTotals)): ?>
            <div class="empty-state"><?= $yearId === 0 ? 'Select a year first.' : 'No data for this year.' ?></div>
        <?php else: ?>
            <ul class="list-clean">
                <?php foreach ($deptTotals as $dept => $total): ?>
                    <li>
                        <div class="flex-between" style="margin-bottom:4px;">
                            <span class="text-sm"><?= htmlspecialchars($dept) ?></span>
                            <strong class="text-brand"><?= (int)$total ?></strong>
                        </div>
                        <div class="report-bar-track">
                            <div class="report-bar-fill" style="width:<?= round(((int)$total / $maxDeptTotal) * 100) ?>%;"></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<?php if ($yearId > 0): ?>
<div class="card surface-lift mb-2">
    <div class="section-title">
        <div>
            <h3>Approval Distribution</h3>
            <p class="muted text-sm">Breakdown of approved activities by type across all departments.</p>
        </div>
    </div>
    <div style="height:280px; padding:0 4px;">
        <canvas id="typeChart"></canvas>
    </div>
</div>
<?php endif; ?>

<div class="card surface-lift">
    <div class="section-title flex-between-baseline">
        <div>
            <h3>Department Breakdown</h3>
            <p class="muted text-sm">Records that have passed final administrative approval.</p>
        </div>
        <?php if ($yearId > 0): ?>
            <span class="text-xs text-muted">Generated <?= date('M j, Y g:i A') ?> (OST)</span>
        <?php endif; ?>
    </div>
    <div class="table-wrap table-glow">
    <div class="table-scroll">
    <table>
        <thead>
        <tr>
            <th>Department</th>
            <th>Activity Type</th>
            <th style="text-align:right;">Total</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
            <tr>
                <td colspan="3">
                    <div class="empty-state">
                        <?php if ($yearId === 0): ?>
                            Select an academic year to view the report.
                        <?php else: ?>
                            No approved activity data found for the selected academic year.
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endif; ?>
        <?php
        $currentDept = '';
        $deptSubtotal = 0;
        foreach ($rows as $i => $row):
            if ($row['department_name'] !== $currentDept) {
                if ($currentDept !== '' && $deptSubtotal > 0):
        ?>
            <tr class="report-subtotal-row">
                <td colspan="2" style="text-align:right; font-weight:600; color:var(--surface-muted);">Subtotal — <?= htmlspecialchars($currentDept) ?></td>
                <td class="num-cell" style="font-weight:700; color:var(--brand-deep);"><?= $deptSubtotal ?></td>
            </tr>
        <?php
                endif;
                $currentDept = $row['department_name'];
                $deptSubtotal = 0;
            }
            $deptSubtotal += (int)$row['total_activities'];
        ?>
            <tr>
                <td><strong><?= htmlspecialchars($row['department_name']) ?></strong></td>
                <td><?= htmlspecialchars($row['activity_type']) ?></td>
                <td class="num-cell"><?= (int)$row['total_activities'] ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($currentDept !== '' && $deptSubtotal > 0): ?>
            <tr class="report-subtotal-row">
                <td colspan="2" style="text-align:right; font-weight:600; color:var(--surface-muted);">Subtotal — <?= htmlspecialchars($currentDept) ?></td>
                <td class="num-cell" style="font-weight:700; color:var(--brand-deep);"><?= $deptSubtotal ?></td>
            </tr>
        <?php endif; ?>
        </tbody>
        <?php if ($grandTotal > 0): ?>
        <tfoot>
            <tr class="report-grand-total-row">
                <td colspan="2" style="text-align:right; font-weight:700;">Grand Total</td>
                <td style="text-align:right; font-weight:800; font-size:15px;"><?= $grandTotal ?></td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
    </div>
    </div>
</div>

<?php if ($yearId > 0 && !empty($typeData)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const TYPE_LABELS = <?= json_encode(array_column($typeData, 'label')) ?>;
const TYPE_VALUES = <?= json_encode(array_map('intval', array_column($typeData, 'total'))) ?>;
const TYPE_COLORS = ['#6366f1','#f59e0b','#10b981','#3b82f6','#ec4899','#14b8a6','#f97316','#8b5cf6','#06b6d4','#a3e635'];
const chartFont = { family: "'Inter', -apple-system, BlinkMacSystemFont, sans-serif" };
Chart.defaults.font.family = chartFont.family;

// Theme-aware: light reproduces the pre-dark-mode output exactly (tooltip
// #1a2332, labels at the Chart.js default colour); dark mode is applied on
// load and again whenever the toggle fires `afar:themechange`.
const CHART_LIGHT = {
    text: Chart.defaults.color,
    tipBg: '#1a2332',
    tipBorder: (Chart.defaults.plugins.tooltip && Chart.defaults.plugins.tooltip.borderColor) || 'transparent',
    tipBorderWidth: (Chart.defaults.plugins.tooltip && Chart.defaults.plugins.tooltip.borderWidth) || 0
};
const CHART_DARK = { text: '#94a3b8', tipBg: '#0b1220', tipBorder: '#33465f', tipBorderWidth: 1 };

const annualTypeChart = new Chart(document.getElementById('typeChart'), {
    type: 'doughnut',
    data: {
        labels: TYPE_LABELS,
        datasets: [{
            data: TYPE_VALUES,
            backgroundColor: TYPE_COLORS.slice(0, TYPE_LABELS.length).map(c => c + 'cc'),
            borderColor: TYPE_COLORS.slice(0, TYPE_LABELS.length),
            borderWidth: 2,
            hoverOffset: 6,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '55%',
        plugins: {
            legend: {
                position: 'right',
                labels: { usePointStyle: true, boxWidth: 10, font: { size: 12, weight: '600' }, padding: 14 }
            },
            tooltip: {
                backgroundColor: '#1a2332',
                titleFont: { weight: '600', size: 13 },
                bodyFont: { size: 12 },
                padding: 12,
                cornerRadius: 8,
                callbacks: {
                    label: c => ` ${c.label}: ${c.parsed} (${((c.parsed / <?= $grandTotal ?>) * 100).toFixed(1)}%)`
                }
            }
        }
    }
});

// Apply the current theme's legend/tooltip colours once, and re-apply whenever
// the header toggle flips `data-theme` (it fires `afar:themechange`).
function applyAnnualChartTheme() {
    const dark = document.documentElement.getAttribute('data-theme') === 'dark';
    const t = dark ? CHART_DARK : CHART_LIGHT;
    annualTypeChart.options.plugins.legend.labels.color = t.text;
    annualTypeChart.options.plugins.tooltip.backgroundColor = t.tipBg;
    annualTypeChart.options.plugins.tooltip.borderColor = t.tipBorder;
    annualTypeChart.options.plugins.tooltip.borderWidth = t.tipBorderWidth;
    annualTypeChart.update('none');
}
applyAnnualChartTheme();
document.addEventListener('afar:themechange', applyAnnualChartTheme);
</script>
<?php endif; ?>
