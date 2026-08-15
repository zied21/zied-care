<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

/* ================= SECURITY ================= */

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'dentist') {
    die("Access denied ❌");
}

$dentist_id = $_SESSION['user_id'];

/* ================= TOTAL WALLET ================= */

$totalQuery = $db->prepare("
    SELECT COALESCE(SUM(total_price),0) AS wallet
    FROM sessions
    WHERE dentist_id = ? AND status_session = 'paid'
");
$totalQuery->execute([$dentist_id]);
$wallet = $totalQuery->fetch(PDO::FETCH_ASSOC);

/* ================= TODAY INCOME ================= */

$todayQuery = $db->prepare("
    SELECT COALESCE(SUM(total_price),0) AS today_income
    FROM sessions
    WHERE dentist_id = ? AND status_session = 'paid'
    AND DATE(session_date) = CURRENT_DATE
");
$todayQuery->execute([$dentist_id]);
$todayIncome = $todayQuery->fetch(PDO::FETCH_ASSOC);

/* ================= MONTH INCOME ================= */

$monthQuery = $db->prepare("
    SELECT COALESCE(SUM(total_price),0) AS month_income
    FROM sessions
    WHERE dentist_id = ? AND status_session = 'paid'
    AND strftime('%m', session_date) = strftime('%m', 'now')
    AND strftime('%Y', session_date) = strftime('%Y', 'now')
");
$monthQuery->execute([$dentist_id]);
$monthIncome = $monthQuery->fetch(PDO::FETCH_ASSOC);

/* ================= YEAR INCOME ================= */

$yearQuery = $db->prepare("
    SELECT COALESCE(SUM(total_price),0) AS year_income
    FROM sessions
    WHERE dentist_id = ? AND status_session = 'paid'
    AND strftime('%Y', session_date) = strftime('%Y', 'now')
");
$yearQuery->execute([$dentist_id]);
$yearIncome = $yearQuery->fetch(PDO::FETCH_ASSOC);

/* ================= DAILY CHART ================= */

$dailyChartQuery = $db->prepare("
    SELECT DATE(session_date) AS day, SUM(total_price) AS total
    FROM sessions
    WHERE dentist_id = ? AND status_session = 'paid'
    GROUP BY DATE(session_date)
    ORDER BY DATE(session_date)
");
$dailyChartQuery->execute([$dentist_id]);
$dailyData = $dailyChartQuery->fetchAll(PDO::FETCH_ASSOC);

/* ================= MONTHLY CHART ================= */

$monthlyChartQuery = $db->prepare("
    SELECT strftime('%m', session_date) AS month, SUM(total_price) AS total
    FROM sessions
    WHERE dentist_id = ? AND status_session = 'paid'
    GROUP BY strftime('%m', session_date)
    ORDER BY strftime('%m', session_date)
");
$monthlyChartQuery->execute([$dentist_id]);
$monthlyData = $monthlyChartQuery->fetchAll(PDO::FETCH_ASSOC);

/* ================= YEARLY CHART ================= */

$yearlyChartQuery = $db->prepare("
    SELECT strftime('%Y', session_date) AS year, SUM(total_price) AS total
    FROM sessions
    WHERE dentist_id = ? AND status_session = 'paid'
    GROUP BY strftime('%Y', session_date)
    ORDER BY strftime('%Y', session_date)
");
$yearlyChartQuery->execute([$dentist_id]);
$yearlyData = $yearlyChartQuery->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Revenue Dashboard — DentCare Pro</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --teal:       #0d9e82;
            --teal-light: #e0f7f3;
            --teal-glow:  rgba(13, 158, 130, 0.15);
            --navy:       #0b1f3a;
            --navy-mid:   #122d52;
            --sky:        #1a8fd1;
            --gold:       #e9a227;
            --rose:       #e05c6a;
            --surface:    #ffffff;
            --surface-2:  #f5f8fc;
            --surface-3:  #edf2f9;
            --border:     rgba(11,31,58,0.1);
            --text-1:     #0b1f3a;
            --text-2:     #4a6080;
            --text-3:     #8da0b8;
            --shadow-sm:  0 2px 8px rgba(11,31,58,0.06);
            --shadow-md:  0 8px 28px rgba(11,31,58,0.10);
            --shadow-lg:  0 20px 60px rgba(11,31,58,0.14);
            --radius:     16px;
            --radius-sm:  10px;
            --font:       'Sora', sans-serif;
            --mono:       'JetBrains Mono', monospace;
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: var(--font);
            background: var(--surface-2);
            color: var(--text-1);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* ─── Background mesh ─── */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background:
                radial-gradient(ellipse 80% 60% at 0% 0%, rgba(13,158,130,0.07) 0%, transparent 60%),
                radial-gradient(ellipse 60% 40% at 100% 100%, rgba(26,143,209,0.07) 0%, transparent 60%);
            pointer-events: none;
            z-index: 0;
        }

        /* ─── Sidebar ─── */
        .sidebar {
            position: fixed;
            top: 0; left: 0;
            width: 72px;
            height: 100vh;
            background: var(--navy);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 24px 0;
            gap: 32px;
            z-index: 100;
            box-shadow: 4px 0 24px rgba(11,31,58,0.18);
        }

        .sidebar-logo {
            width: 40px; height: 40px;
            background: var(--teal);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            box-shadow: 0 4px 16px rgba(13,158,130,0.4);
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1;
        }

        .sidebar-icon {
            width: 44px; height: 44px;
            border-radius: var(--radius-sm);
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            color: rgba(255,255,255,0.4);
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }

        .sidebar-icon:hover, .sidebar-icon.active {
            background: rgba(255,255,255,0.1);
            color: #fff;
        }

        .sidebar-icon.active {
            background: var(--teal);
            color: #fff;
            box-shadow: 0 4px 14px rgba(13,158,130,0.5);
        }

        /* ─── Main layout ─── */
        .main {
            margin-left: 72px;
            padding: 36px 40px 60px;
            position: relative;
            z-index: 1;
        }

        /* ─── Header ─── */
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 40px;
            animation: slideDown 0.6s ease both;
        }

        .header-left h1 {
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -0.5px;
            color: var(--text-1);
        }

        .header-left p {
            font-size: 13px;
            color: var(--text-3);
            margin-top: 4px;
        }

        .header-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: var(--teal-light);
            color: var(--teal);
            border-radius: 100px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.3px;
        }

        .header-badge .dot {
            width: 6px; height: 6px;
            background: var(--teal);
            border-radius: 50%;
            animation: pulse 2s ease infinite;
        }

        /* ─── Stat cards ─── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 36px;
        }

        .stat-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 24px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            animation: fadeUp 0.6s ease both;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            border-radius: var(--radius) var(--radius) 0 0;
        }

        .stat-card:nth-child(1)::before { background: linear-gradient(90deg, var(--teal), #2fd4ae); }
        .stat-card:nth-child(2)::before { background: linear-gradient(90deg, var(--sky), #6bc8f5); }
        .stat-card:nth-child(3)::before { background: linear-gradient(90deg, var(--gold), #f7c66b); }
        .stat-card:nth-child(4)::before { background: linear-gradient(90deg, var(--rose), #f5919c); }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }

        .stat-card:nth-child(1) { animation-delay: 0.05s; }
        .stat-card:nth-child(2) { animation-delay: 0.10s; }
        .stat-card:nth-child(3) { animation-delay: 0.15s; }
        .stat-card:nth-child(4) { animation-delay: 0.20s; }

        .stat-icon {
            width: 44px; height: 44px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            margin-bottom: 16px;
        }

        .stat-card:nth-child(1) .stat-icon { background: var(--teal-light); }
        .stat-card:nth-child(2) .stat-icon { background: #e2f2fc; }
        .stat-card:nth-child(3) .stat-icon { background: #fdf2dc; }
        .stat-card:nth-child(4) .stat-icon { background: #fce8ea; }

        .stat-label {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: var(--text-3);
            margin-bottom: 8px;
        }

        .stat-value {
            font-family: var(--mono);
            font-size: 28px;
            font-weight: 500;
            color: var(--text-1);
            letter-spacing: -1px;
            line-height: 1;
        }

        .stat-value .currency {
            font-size: 14px;
            font-weight: 400;
            color: var(--text-3);
            margin-left: 4px;
            letter-spacing: 0;
        }

        .stat-sub {
            margin-top: 12px;
            font-size: 12px;
            color: var(--text-3);
        }

        /* ─── Charts section ─── */
        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }

        .chart-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 28px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            animation: fadeUp 0.6s ease both;
            transition: box-shadow 0.3s;
        }

        .chart-card:hover { box-shadow: var(--shadow-md); }

        .chart-card.full-width {
            grid-column: 1 / -1;
        }

        .chart-card:nth-child(1) { animation-delay: 0.25s; }
        .chart-card:nth-child(2) { animation-delay: 0.30s; }
        .chart-card:nth-child(3) { animation-delay: 0.35s; }

        .chart-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .chart-title {
            font-size: 15px;
            font-weight: 600;
            color: var(--text-1);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-title-icon {
            width: 32px; height: 32px;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px;
            background: var(--surface-3);
        }

        .chart-period {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-3);
            letter-spacing: 0.4px;
            text-transform: uppercase;
            background: var(--surface-3);
            padding: 5px 12px;
            border-radius: 100px;
        }

        .chart-canvas-wrap {
            position: relative;
            width: 100%;
        }

        /* ─── Footer ─── */
        .footer {
            text-align: center;
            font-size: 12px;
            color: var(--text-3);
            margin-top: 48px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }

        /* ─── Animations ─── */
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50%       { opacity: 0.5; transform: scale(0.75); }
        }

        @keyframes countUp {
            from { opacity: 0; }
            to   { opacity: 1; }
        }

        /* ─── Counter animation ─── */
        .count-anim { animation: countUp 0.4s ease both; }

        /* ─── Responsive ─── */
        @media (max-width: 1100px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 800px) {
            .main { padding: 24px 20px 48px; margin-left: 0; }
            .sidebar { display: none; }
            .stats-grid { grid-template-columns: 1fr; }
            .charts-grid { grid-template-columns: 1fr; }
        }

    </style>
</head>
<body>

<!-- ── Sidebar ── -->
<aside class="sidebar">
    <div class="sidebar-logo">🦷</div>
    <nav class="sidebar-nav">
        <a href="#" class="sidebar-icon active" title="Revenue">💰</a>
        <a href="#" class="sidebar-icon" title="Patients">👥</a>
        <a href="#" class="sidebar-icon" title="Sessions">📋</a>
        <a href="#" class="sidebar-icon" title="Calendar">📅</a>
        <a href="#" class="sidebar-icon" title="Settings">⚙️</a>
    </nav>
    <a href="#" class="sidebar-icon" title="Profile">👤</a>
</aside>

<!-- ── Main ── -->
<main class="main">

    <!-- Header -->
    <header class="header">
        <div class="header-left">
            <h1>Revenue Dashboard</h1>
            <p><?= date('l, F j, Y') ?> &mdash; DentCare Pro</p>
        </div>
        <div class="header-badge">
            <span class="dot"></span>
            Live Data
        </div>
    </header>

    <!-- Stats -->
    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon">💳</div>
            <div class="stat-label">Total Wallet</div>
            <div class="stat-value count-num" data-target="<?= (float)$wallet['wallet'] ?>">
                0<span class="currency">DT</span>
            </div>
            <div class="stat-sub">All-time paid sessions</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">☀️</div>
            <div class="stat-label">Today's Income</div>
            <div class="stat-value count-num" data-target="<?= (float)$todayIncome['today_income'] ?>">
                0<span class="currency">DT</span>
            </div>
            <div class="stat-sub">Sessions paid today</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">📈</div>
            <div class="stat-label">This Month</div>
            <div class="stat-value count-num" data-target="<?= (float)$monthIncome['month_income'] ?>">
                0<span class="currency">DT</span>
            </div>
            <div class="stat-sub"><?= date('F Y') ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">🏆</div>
            <div class="stat-label">This Year</div>
            <div class="stat-value count-num" data-target="<?= (float)$yearIncome['year_income'] ?>">
                0<span class="currency">DT</span>
            </div>
            <div class="stat-sub"><?= date('Y') ?> total earnings</div>
        </div>

    </div>

    <!-- Charts -->
    <div class="charts-grid">

        <!-- Daily bar chart -->
        <div class="chart-card full-width">
            <div class="chart-header">
                <div class="chart-title">
                    <div class="chart-title-icon">📊</div>
                    Daily Income
                </div>
                <span class="chart-period">Per Day</span>
            </div>
            <div class="chart-canvas-wrap" style="height: 260px;">
                <canvas id="dailyChart" role="img" aria-label="Bar chart of daily income over time"></canvas>
            </div>
        </div>

        <!-- Monthly line chart -->
        <div class="chart-card">
            <div class="chart-header">
                <div class="chart-title">
                    <div class="chart-title-icon">📉</div>
                    Monthly Trend
                </div>
                <span class="chart-period">Per Month</span>
            </div>
            <div class="chart-canvas-wrap" style="height: 260px;">
                <canvas id="monthlyChart" role="img" aria-label="Line chart of monthly income trend"></canvas>
            </div>
        </div>

        <!-- Yearly donut chart -->
        <div class="chart-card">
            <div class="chart-header">
                <div class="chart-title">
                    <div class="chart-title-icon">🥧</div>
                    Yearly Breakdown
                </div>
                <span class="chart-period">Per Year</span>
            </div>
            <div class="chart-canvas-wrap" style="height: 260px;">
                <canvas id="yearlyChart" role="img" aria-label="Doughnut chart of income by year"></canvas>
            </div>
        </div>

    </div>

    <footer class="footer">
        DentCare Pro &mdash; Revenue Analytics &mdash; <?= date('Y') ?>
    </footer>

</main>

<script>

/* ── Counter animation ── */
function animateCounter(el) {
    const target = parseFloat(el.dataset.target) || 0;
    const currency = el.querySelector('.currency');
    const duration = 1200;
    const start = performance.now();
    function step(now) {
        const p = Math.min((now - start) / duration, 1);
        const ease = 1 - Math.pow(1 - p, 3);
        const val = Math.round(ease * target).toLocaleString();
        el.childNodes[0].nodeValue = val;
        if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
}

document.querySelectorAll('.count-num').forEach(el => {
    const observer = new IntersectionObserver(entries => {
        if (entries[0].isIntersecting) { animateCounter(el); observer.disconnect(); }
    }, { threshold: 0.5 });
    observer.observe(el);
});

/* ── Chart defaults ── */
Chart.defaults.font.family = "'Sora', sans-serif";
Chart.defaults.font.size   = 12;
Chart.defaults.color       = '#8da0b8';
Chart.defaults.plugins.legend.display = false;
Chart.defaults.plugins.tooltip.backgroundColor = '#0b1f3a';
Chart.defaults.plugins.tooltip.titleColor = '#fff';
Chart.defaults.plugins.tooltip.bodyColor  = '#a8c0d8';
Chart.defaults.plugins.tooltip.padding    = 12;
Chart.defaults.plugins.tooltip.cornerRadius = 10;
Chart.defaults.plugins.tooltip.displayColors = false;

/* ── PHP data → JS ── */
const dailyLabels  = [<?php foreach($dailyData   as $d){ echo '"'.addslashes($d['day']).'",'; } ?>];
const dailyTotals  = [<?php foreach($dailyData   as $d){ echo (float)$d['total'].','; } ?>];
const monthlyLabels= [<?php foreach($monthlyData as $m){
    $names = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    echo '"'.$names[(int)$m['month']].'",'; } ?>];
const monthlyTotals= [<?php foreach($monthlyData as $m){ echo (float)$m['total'].','; } ?>];
const yearlyLabels = [<?php foreach($yearlyData  as $y){ echo '"'.(int)$y['year'].'",'; } ?>];
const yearlyTotals = [<?php foreach($yearlyData  as $y){ echo (float)$y['total'].','; } ?>];

/* ── Daily bar chart ── */
new Chart(document.getElementById('dailyChart'), {
    type: 'bar',
    data: {
        labels: dailyLabels,
        datasets: [{
            label: 'Daily Income (DT)',
            data: dailyTotals,
            backgroundColor: 'rgba(13,158,130,0.15)',
            borderColor: '#0d9e82',
            borderWidth: 2,
            borderRadius: 8,
            borderSkipped: false,
            hoverBackgroundColor: 'rgba(13,158,130,0.30)',
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 900, easing: 'easeOutQuart' },
        scales: {
            x: { grid: { display: false }, ticks: { maxTicksLimit: 12 } },
            y: { grid: { color: 'rgba(11,31,58,0.05)' }, ticks: { callback: v => v.toLocaleString() + ' DT' } }
        }
    }
});

/* ── Monthly line chart ── */
new Chart(document.getElementById('monthlyChart'), {
    type: 'line',
    data: {
        labels: monthlyLabels,
        datasets: [{
            label: 'Monthly Income (DT)',
            data: monthlyTotals,
            borderColor: '#1a8fd1',
            borderWidth: 2.5,
            pointBackgroundColor: '#fff',
            pointBorderColor: '#1a8fd1',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7,
            fill: true,
            backgroundColor: (ctx) => {
                const g = ctx.chart.ctx.createLinearGradient(0,0,0,260);
                g.addColorStop(0, 'rgba(26,143,209,0.18)');
                g.addColorStop(1, 'rgba(26,143,209,0)');
                return g;
            },
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 900, easing: 'easeOutQuart' },
        scales: {
            x: { grid: { display: false } },
            y: { grid: { color: 'rgba(11,31,58,0.05)' }, ticks: { callback: v => v.toLocaleString() + ' DT' } }
        }
    }
});

/* ── Yearly doughnut chart ── */
const yearPalette = ['#0d9e82','#1a8fd1','#e9a227','#e05c6a','#8455d6','#2fd4ae'];
new Chart(document.getElementById('yearlyChart'), {
    type: 'doughnut',
    data: {
        labels: yearlyLabels,
        datasets: [{
            label: 'Yearly Income (DT)',
            data: yearlyTotals,
            backgroundColor: yearPalette,
            borderColor: '#ffffff',
            borderWidth: 3,
            hoverOffset: 10
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '65%',
        animation: { animateRotate: true, duration: 1000, easing: 'easeOutQuart' },
        plugins: {
            legend: {
                display: true,
                position: 'right',
                labels: {
                    boxWidth: 12,
                    borderRadius: 3,
                    padding: 16,
                    font: { size: 12, family: "'Sora', sans-serif" },
                    color: '#4a6080',
                    generateLabels: chart => {
                        const data = chart.data;
                        return data.labels.map((label, i) => ({
                            text: label + ' – ' + (data.datasets[0].data[i]||0).toLocaleString() + ' DT',
                            fillStyle: yearPalette[i] || '#ccc',
                            strokeStyle: 'transparent',
                            index: i
                        }));
                    }
                }
            },
            tooltip: {
                callbacks: {
                    label: ctx => ' ' + ctx.parsed.toLocaleString() + ' DT'
                }
            }
        }
    }
});

</script>
</body>
</html>
