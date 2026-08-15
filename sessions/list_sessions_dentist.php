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

/* ================= GET SESSIONS ================= */
$sql = "
SELECT 
    s.id,
    s.operation_name,
    s.total_price,
    s.status_session,
    s.session_date,
    p.username AS patient,
    d.username AS dentist
FROM sessions s
JOIN users p ON s.patient_id = p.id
JOIN users d ON s.dentist_id = d.id
ORDER BY s.id DESC
";

$sessions = $db->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Dental Sessions</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet"/>

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:           #0d1117;
            --surface:      #161b22;
            --surface2:     #1c2330;
            --border:       #30363d;
            --accent:       #2ea8c0;
            --accent2:      #1b8fa8;
            --accent-glow:  #2ea8c040;
            --gold:         #d4a847;
            --text:         #e6edf3;
            --muted:        #8b949e;
            --danger:       #f85149;
            --success:      #3fb950;
            --radius:       12px;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ── Header ── */
        header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 24px 40px;
            border-bottom: 1px solid var(--border);
            background: var(--surface);
        }

        .header-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border-radius: 10px;
            display: grid; place-items: center;
            font-size: 20px;
        }

        header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 600;
            color: var(--text);
            letter-spacing: -.3px;
        }

        header p {
            font-size: 13px;
            color: var(--muted);
            margin-top: 2px;
        }

        .dentist-badge {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--surface2);
            border: 1px solid var(--border);
            padding: 8px 16px;
            border-radius: 50px;
        }

        .dentist-badge .avatar {
            width: 30px; height: 30px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--gold));
            display: grid; place-items: center;
            font-size: 14px;
            font-weight: 700;
            color: #fff;
        }

        .dentist-badge span {
            font-size: 13px;
            color: var(--text);
        }

        /* ── Main Wrapper ── */
        main {
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px 24px;
        }

        /* ── Stats Row ── */
        .stats-row {
            display: flex;
            gap: 16px;
            margin-bottom: 28px;
        }

        .stat-card {
            flex: 1;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px 24px;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(ellipse at 0% 0%, var(--accent-glow), transparent 60%);
            pointer-events: none;
        }

        .stat-card .stat-label {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .stat-card .stat-value {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: var(--accent);
        }

        .stat-card.gold .stat-value  { color: var(--gold); }
        .stat-card.green .stat-value { color: var(--success); }

        /* ── Table Panel ── */
        .panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
        }

        .panel-header {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
        }

        .panel-header .dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: var(--accent);
            box-shadow: 0 0 8px var(--accent);
        }

        .panel-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            font-weight: 600;
            color: var(--text);
        }

        .panel-header .count {
            margin-left: auto;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 50px;
            padding: 3px 12px;
            font-size: 12px;
            color: var(--muted);
        }

        /* ── Search / Filter bar ── */
        .toolbar {
            display: flex;
            gap: 12px;
            padding: 16px 24px;
            border-bottom: 1px solid var(--border);
            background: var(--surface2);
        }

        .toolbar input,
        .toolbar select {
            background: var(--bg);
            border: 1px solid var(--border);
            color: var(--text);
            padding: 9px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-family: 'DM Sans', sans-serif;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
            -webkit-appearance: none;
        }

        .toolbar input { flex: 1; }

        .toolbar input:focus,
        .toolbar select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-glow);
        }

        .toolbar select {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%238b949e' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 32px;
            cursor: pointer;
        }

        /* ── Table ── */
        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            background: var(--surface2);
            padding: 13px 20px;
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .8px;
            text-transform: uppercase;
            color: var(--muted);
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        tbody tr {
            border-bottom: 1px solid var(--border);
            transition: background .15s;
        }

        tbody tr:last-child { border-bottom: none; }

        tbody tr:hover {
            background: var(--surface2);
        }

        tbody td {
            padding: 14px 20px;
            font-size: 14px;
            color: var(--text);
            vertical-align: middle;
        }

        /* ID cell */
        .cell-id {
            font-family: 'Playfair Display', serif;
            font-size: 15px;
            color: var(--muted);
        }

        /* Patient / Dentist avatar chip */
        .user-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .user-chip .av {
            width: 26px; height: 26px;
            border-radius: 50%;
            display: grid; place-items: center;
            font-size: 11px;
            font-weight: 700;
            color: #fff;
            flex-shrink: 0;
        }

        .av-patient { background: linear-gradient(135deg, var(--accent), var(--accent2)); }
        .av-dentist { background: linear-gradient(135deg, var(--gold), #b8860b); }

        /* Operation pill */
        .op-pill {
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 4px 10px;
            font-size: 12px;
            white-space: nowrap;
        }

        /* Price */
        .cell-price {
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            color: var(--gold);
        }

        /* Status badge */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .3px;
        }

        .badge::before {
            content: '';
            width: 6px; height: 6px;
            border-radius: 50%;
        }

        .badge.paid {
            background: rgba(63,185,80,.12);
            color: var(--success);
            border: 1px solid rgba(63,185,80,.3);
        }
        .badge.paid::before { background: var(--success); }

        .badge.non_paid {
            background: rgba(248,81,73,.12);
            color: var(--danger);
            border: 1px solid rgba(248,81,73,.3);
        }
        .badge.non_paid::before { background: var(--danger); }

        /* Date */
        .cell-date {
            font-size: 13px;
            color: var(--muted);
            white-space: nowrap;
        }

        /* Action button */
        .btn-view {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            color: #fff;
            border: none;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: transform .15s, box-shadow .15s;
        }

        .btn-view:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px var(--accent-glow);
        }

        .btn-view:active { transform: translateY(0); }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--muted);
        }

        .empty-state .icon { font-size: 40px; margin-bottom: 12px; }
        .empty-state p { font-size: 14px; }

        /* ── Responsive ── */
        @media (max-width: 900px) {
            header { padding: 16px 20px; }
            .dentist-badge { display: none; }
            main { padding: 16px; }
            .stats-row { flex-wrap: wrap; }
            .stat-card { min-width: calc(50% - 8px); }
        }

        @media (max-width: 600px) {
            .stat-card { min-width: 100%; }
            .toolbar { flex-direction: column; }
        }
    </style>
</head>

<body>

<!-- ── Header ── -->
<header>
    <div class="header-icon">🦷</div>
    <div>
        <h1>Denta Care Pro</h1>
        <p>Session Management Dashboard</p>
    </div>
    <div class="dentist-badge">
        <div class="avatar"><?= strtoupper(substr($_SESSION['username'] ?? 'D', 0, 1)) ?></div>
        <span><?= htmlspecialchars($_SESSION['username'] ?? 'Dentist') ?></span>
    </div>
</header>

<!-- ── Main ── -->
<main>

    <?php
        $all       = $sessions->fetchAll(PDO::FETCH_ASSOC);
        $total     = count($all);
        $paid      = count(array_filter($all, fn($r) => $r['status_session'] === 'paid'));
        $totalRev  = array_sum(array_column($all, 'total_price'));
    ?>

    <!-- Stats -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-label">Total Sessions</div>
            <div class="stat-value"><?= $total ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-label">Paid</div>
            <div class="stat-value"><?= $paid ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Unpaid</div>
            <div class="stat-value" style="color:var(--danger)"><?= $total - $paid ?></div>
        </div>
        <div class="stat-card gold">
            <div class="stat-label">Total Revenue</div>
            <div class="stat-value"><?= number_format($totalRev, 2) ?> <small style="font-size:14px;opacity:.7">DT</small></div>
        </div>
    </div>

    <!-- Table Panel -->
    <div class="panel">
        <div class="panel-header">
            <div class="dot"></div>
            <h2>All Sessions</h2>
            <span class="count"><?= $total ?> records</span>
        </div>

        <!-- Toolbar -->
        <div class="toolbar">
            <input type="text" id="searchInput" placeholder="🔍  Search patient, dentist, or operation…" oninput="filterTable()"/>
            <select id="statusFilter" onchange="filterTable()">
                <option value="">All Statuses</option>
                <option value="paid">Paid</option>
                <option value="non_paid">Non-Paid</option>
            </select>
        </div>

        <div class="table-wrap">
            <table id="sessionsTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Dentist</th>
                        <th>Operation</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($all)): ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <div class="icon">🦷</div>
                                    <p>No sessions found.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($all as $s): ?>
                        <tr>
                            <td class="cell-id"><?= htmlspecialchars($s['id']) ?></td>

                            <td>
                                <div class="user-chip">
                                    <div class="av av-patient"><?= strtoupper(substr($s['patient'], 0, 1)) ?></div>
                                    <?= htmlspecialchars($s['patient']) ?>
                                </div>
                            </td>

                            <td>
                                <div class="user-chip">
                                    <div class="av av-dentist"><?= strtoupper(substr($s['dentist'], 0, 1)) ?></div>
                                    <?= htmlspecialchars($s['dentist']) ?>
                                </div>
                            </td>

                            <td><span class="op-pill"><?= htmlspecialchars($s['operation_name']) ?></span></td>

                            <td class="cell-price"><?= number_format($s['total_price'], 2) ?> <small style="font-size:11px;opacity:.6">DT</small></td>

                            <td>
                                <span class="badge <?= htmlspecialchars($s['status_session']) ?>">
                                    <?= $s['status_session'] === 'paid' ? 'Paid' : 'Non-Paid' ?>
                                </span>
                            </td>

                            <td class="cell-date"><?= htmlspecialchars($s['session_date']) ?></td>

                            <td>
                                <button class="btn-view" onclick="viewSession(<?= $s['id'] ?>)">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                                    View
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<script>
    function filterTable() {
        const search = document.getElementById('searchInput').value.toLowerCase();
        const status = document.getElementById('statusFilter').value;
        const rows   = document.querySelectorAll('#sessionsTable tbody tr');

        rows.forEach(row => {
            const text      = row.textContent.toLowerCase();
            const badge     = row.querySelector('.badge');
            const rowStatus = badge ? (badge.classList.contains('paid') && !badge.classList.contains('non_paid') ? 'paid' : 'non_paid') : '';

            const matchText   = text.includes(search);
            const matchStatus = !status || rowStatus === status;

            row.style.display = (matchText && matchStatus) ? '' : 'none';
        });
    }

    function viewSession(id) {
        window.location.href = `session_detail.php?id=${id}`;
    }
</script>

</body>
</html>