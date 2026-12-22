<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin('admin/index.php');

$pedalCount = (int)$pdo->query("SELECT COUNT(*) FROM pedals")->fetchColumn();
$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM pedals WHERE stock <= 3")->fetchColumn();
$orderStats = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS rev FROM orders")->fetch();

// Build last 7 days buckets (including today)
$days = [];
$dailyTotals = [];
for ($i = 6; $i >= 0; $i--) {
    $dateKey = date('Y-m-d', strtotime("-{$i} days"));
    $days[$dateKey] = date('M j', strtotime("-{$i} days"));
    $dailyTotals[$dateKey] = 0.0;
}

$trendStmt = $pdo->prepare("
    SELECT DATE(created_at) AS day_key, COALESCE(SUM(total_amount), 0) AS day_total
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
");
$trendStmt->execute();
foreach ($trendStmt->fetchAll() as $row) {
    $k = $row['day_key'];
    if (isset($dailyTotals[$k])) {
        $dailyTotals[$k] = (float)$row['day_total'];
    }
}

// Current week (Mon-Sun) revenue toward weekly target
$weeklyTarget = 1000.00;
$weekStmt = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)
");
$weeklyActual = (float)$weekStmt->fetchColumn();
$weeklyPct = $weeklyTarget > 0 ? min(100, round(($weeklyActual / $weeklyTarget) * 100, 1)) : 0;

$chartLabels = array_map('strtolower', array_values($days));
$chartValues = array_values($dailyTotals);

$pageTitle = 'admin dashboard';
require_once __DIR__ . '/adminheader.php';
?>

<div class="page-header">
    <span class="eyebrow">control surface</span>
    <h1>dashboard</h1>
</div>

<div class="pedal-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 24px;">
    <div class="auth-card" style="max-width: 100%; padding: 16px;">
        <span class="eyebrow">pedals</span>
        <p class="mono" style="font-size: 1.5rem; font-weight: 700; margin-top: 4px;"><?= $pedalCount ?></p>
    </div>
    <div class="auth-card" style="max-width: 100%; padding: 16px;">
        <span class="eyebrow">low stock (≤ 3)</span>
        <p class="mono" style="font-size: 1.5rem; font-weight: 700; margin-top: 4px;"><?= $lowStockCount ?></p>
    </div>
    <div class="auth-card" style="max-width: 100%; padding: 16px;">
        <span class="eyebrow">orders</span>
        <p class="mono" style="font-size: 1.5rem; font-weight: 700; margin-top: 4px;"><?= (int)$orderStats['cnt'] ?></p>
    </div>
    <div class="auth-card" style="max-width: 100%; padding: 16px;">
        <span class="eyebrow">total revenue</span>
        <p class="mono" style="font-size: 1.5rem; font-weight: 700; margin-top: 4px;">$<?= number_format((float)$orderStats['rev'], 2) ?></p>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1.6fr 1fr; gap: 16px; align-items: stretch;">
    <div class="auth-card" style="max-width: 100%;">
        <div class="card-meta" style="margin-bottom: 10px;">
            <span class="eyebrow">analytics / last 7 days</span>
            <span class="mono muted">daily revenue (usd)</span>
        </div>
        <svg id="revenueLineChart" viewBox="0 0 560 220" style="width: 100%; height: auto; display: block;"></svg>
    </div>

    <div class="auth-card" style="max-width: 100%; display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <span class="eyebrow">weekly target</span>
            <h2 style="font-size: 1.15rem; margin-top: 4px;">this week's goal</h2>
            <p class="mono" style="font-size: 1.6rem; font-weight: 700; margin: 12px 0 4px;">
                $<?= number_format($weeklyActual, 2) ?>
                <span class="muted" style="font-size: 0.9rem; font-weight: 400;">/ $<?= number_format($weeklyTarget, 2) ?></span>
            </p>
            <p class="mono highlight" style="font-size: 0.85rem; margin-bottom: 14px;"><?= $weeklyPct ?>% reached</p>
        </div>

        <div>
            <meter min="0" max="<?= (float)$weeklyTarget ?>" value="<?= $weeklyActual ?>" style="width: 100%; height: 18px;"></meter>
            <div style="width: 100%; height: 10px; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 2px; overflow: hidden; margin-top: 10px;">
                <div style="width: <?= $weeklyPct ?>%; height: 100%; background: var(--accent);"></div>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const labels = <?= json_encode($chartLabels) ?>;
    const values = <?= json_encode($chartValues) ?>;
    const svg = document.getElementById('revenueLineChart');
    if (!svg || !values.length) return;

    const width = 560, height = 220;
    const padLeft = 44, padRight = 18, padTop = 18, padBottom = 34;
    const plotW = width - padLeft - padRight;
    const plotH = height - padTop - padBottom;
    const maxVal = Math.max(100, ...values);

    const pts = values.map((v, i) => {
        const x = padLeft + (values.length === 1 ? plotW / 2 : (i / (values.length - 1)) * plotW);
        const y = padTop + plotH - (v / maxVal) * plotH;
        return { x, y, v, label: labels[i] };
    });

    const ns = 'http://www.w3.org/2000/svg';
    const el = (tag, attrs = {}) => {
        const node = document.createElementNS(ns, tag);
        for (const [k, val] of Object.entries(attrs)) node.setAttribute(k, val);
        return node;
    };

    // Horizontal grid lines & max label
    [0, 0.5, 1].forEach((ratio) => {
        const y = padTop + plotH - ratio * plotH;
        svg.appendChild(el('line', {
            x1: padLeft, y1: y, x2: width - padRight, y2: y,
            stroke: '#c8c5bc', 'stroke-dasharray': ratio === 0 ? 'none' : '3,3', 'stroke-width': '1'
        }));
        const amt = el('text', {
            x: padLeft - 8, y: y + 4, 'text-anchor': 'end',
            fill: '#5c5c63', 'font-size': '10', 'font-family': 'JetBrains Mono, monospace'
        });
        amt.textContent = '$' + Math.round(maxVal * ratio);
        svg.appendChild(amt);
    });

    // Line path
    const pathD = pts.map((p, idx) => `${idx === 0 ? 'M' : 'L'} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`).join(' ');
    svg.appendChild(el('path', {
        d: pathD, fill: 'none', stroke: '#ff4d00', 'stroke-width': '2.5'
    }));

    // Points & x-axis labels
    pts.forEach((p) => {
        svg.appendChild(el('circle', {
            cx: p.x, cy: p.y, r: '4', fill: '#ff4d00', stroke: '#f8f7f4', 'stroke-width': '1.5'
        }));
        const lbl = el('text', {
            x: p.x, y: height - 10, 'text-anchor': 'middle',
            fill: '#5c5c63', 'font-size': '10', 'font-family': 'JetBrains Mono, monospace'
        });
        lbl.textContent = p.label;
        svg.appendChild(lbl);
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>