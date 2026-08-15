<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'dentist') {
    header("Location: ../views/auth/login.php?role=dentist");
    exit;
}

$username = $_SESSION['username'];
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dentist Dashboard — DentaCare Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --bg:          #0d1117;
    --surface:     #161b22;
    --surface2:    #1c2330;
    --border:      #30363d;
    --accent:      #2ea8c0;
    --accent2:     #1b8fa8;
    --accent-glow: #2ea8c040;
    --gold:        #d4a847;
    --gold-glow:   #d4a84730;
    --text:        #e6edf3;
    --muted:       #8b949e;
    --success:     #3fb950;
    --danger:      #f85149;
    --sidebar:     260px;
    --radius:      12px;
    --shadow:      0 4px 24px rgba(0,0,0,.35);
}

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    display: flex;
}

/* ══ SIDEBAR ══════════════════════════════════════════ */
.sidebar {
    width: var(--sidebar);
    min-height: 100vh;
    background: var(--surface);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0; left: 0; bottom: 0;
    z-index: 100;
    overflow: hidden;
}

/* Ambient glow */
.sidebar::before {
    content: '';
    position: absolute;
    top: -80px; left: -80px;
    width: 250px; height: 250px;
    border-radius: 50%;
    background: radial-gradient(circle, var(--accent-glow), transparent 70%);
    pointer-events: none;
}
.sidebar::after {
    content: '';
    position: absolute;
    bottom: -60px; right: -60px;
    width: 180px; height: 180px;
    border-radius: 50%;
    background: radial-gradient(circle, var(--gold-glow), transparent 70%);
    pointer-events: none;
}

/* Brand */
.sidebar-brand {
    padding: 28px 24px 22px;
    border-bottom: 1px solid var(--border);
    position: relative; z-index: 1;
}
.brand-logo {
    font-family: 'Playfair Display', serif;
    font-size: 22px; font-weight: 700;
    color: var(--text); letter-spacing: -.3px;
}
.brand-logo span { color: var(--accent); }
.brand-tagline {
    font-size: 10px; font-weight: 400;
    letter-spacing: 2px; text-transform: uppercase;
    color: var(--muted); margin-top: 4px;
}

/* User card */
.sidebar-user {
    padding: 18px 24px;
    border-bottom: 1px solid var(--border);
    position: relative; z-index: 1;
    display: flex; align-items: center; gap: 12px;
}
.user-avatar {
    width: 38px; height: 38px; border-radius: 50%;
    background: linear-gradient(135deg, var(--accent), var(--gold));
    display: flex; align-items: center; justify-content: center;
    font-family: 'Playfair Display', serif;
    font-size: 16px; font-weight: 700; color: #fff;
    flex-shrink: 0;
    box-shadow: 0 0 12px var(--accent-glow);
}
.user-name {
    font-size: 13px; font-weight: 500; color: var(--text);
    white-space: nowrap; overflow: hidden;
    text-overflow: ellipsis; max-width: 150px;
}
.user-role {
    font-size: 10px; letter-spacing: 1.5px;
    text-transform: uppercase; color: var(--accent);
    font-weight: 600; margin-top: 2px;
}

/* Nav */
.sidebar-nav {
    flex: 1;
    padding: 16px 12px;
    position: relative; z-index: 1;
    display: flex; flex-direction: column; gap: 2px;
    overflow-y: auto;
}
.sidebar-nav::-webkit-scrollbar { width: 4px; }
.sidebar-nav::-webkit-scrollbar-track { background: transparent; }
.sidebar-nav::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

.nav-section-label {
    font-size: 9px; letter-spacing: 2px;
    text-transform: uppercase; color: var(--muted);
    font-weight: 600; padding: 12px 12px 6px;
    opacity: .6;
}

.nav-item {
    display: flex; align-items: center; gap: 11px;
    padding: 10px 13px;
    border-radius: 9px;
    text-decoration: none;
    font-size: 13px; font-weight: 400;
    color: var(--muted);
    transition: background .18s, color .18s;
    position: relative;
}
.nav-item:hover {
    background: rgba(255,255,255,.05);
    color: var(--text);
}
.nav-item.active {
    background: var(--accent-glow);
    border: 1px solid rgba(46,168,192,.2);
    color: var(--accent);
    font-weight: 500;
}
.nav-item.active::before {
    content: '';
    position: absolute; left: 0; top: 50%;
    transform: translateY(-50%);
    width: 3px; height: 18px;
    background: var(--accent);
    border-radius: 0 3px 3px 0;
    box-shadow: 0 0 8px var(--accent);
}
.nav-item svg { width: 15px; height: 15px; flex-shrink: 0; }

/* Logout */
.sidebar-logout {
    padding: 14px 12px;
    border-top: 1px solid var(--border);
    position: relative; z-index: 1;
}
.logout-btn {
    display: flex; align-items: center; gap: 10px;
    padding: 9px 13px;
    border-radius: 9px;
    text-decoration: none;
    font-size: 13px;
    color: var(--muted);
    transition: background .18s, color .18s;
    width: 100%;
}
.logout-btn:hover {
    background: rgba(248,81,73,.08);
    color: var(--danger);
}
.logout-btn svg { width: 14px; height: 14px; }

/* ══ MAIN ═════════════════════════════════════════════ */
.main {
    margin-left: var(--sidebar);
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

/* Topbar */
.topbar {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    padding: 0 36px;
    height: 60px;
    display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; z-index: 50;
}
.topbar-title {
    font-family: 'Playfair Display', serif;
    font-size: 20px; font-weight: 600;
    color: var(--text); letter-spacing: -.2px;
}
.topbar-right {
    display: flex; align-items: center; gap: 14px;
}
.topbar-date {
    font-size: 12px; color: var(--muted); font-weight: 300;
}
.topbar-badge {
    display: inline-flex; align-items: center; gap: 6px;
    background: var(--accent-glow);
    border: 1px solid rgba(46,168,192,.25);
    border-radius: 100px;
    padding: 4px 12px;
    font-size: 10px; font-weight: 600;
    letter-spacing: 1px; text-transform: uppercase;
    color: var(--accent);
}
.topbar-badge .dot {
    width: 6px; height: 6px;
    background: var(--accent);
    border-radius: 50%;
    box-shadow: 0 0 6px var(--accent);
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: .4; }
}

/* Content */
.content {
    padding: 32px 36px;
    flex: 1;
}

/* ── Welcome banner ─────────────────────────────────── */
.welcome-banner {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 30px 36px;
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
    animation: fadeUp .5s ease both;
}
.welcome-banner::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse at 0% 50%, var(--accent-glow), transparent 60%);
    pointer-events: none;
}
.welcome-banner::after {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse at 100% 50%, var(--gold-glow), transparent 60%);
    pointer-events: none;
}
.welcome-text { position: relative; z-index: 1; }
.welcome-greeting {
    font-size: 10px; letter-spacing: 2.5px;
    text-transform: uppercase; color: var(--accent);
    font-weight: 600; margin-bottom: 8px;
}
.welcome-name {
    font-family: 'Playfair Display', serif;
    font-size: 28px; font-weight: 600;
    color: var(--text); line-height: 1.2;
}
.welcome-name .highlight { color: var(--gold); }
.welcome-sub {
    font-size: 13px; color: var(--muted);
    font-weight: 300; margin-top: 8px; line-height: 1.6;
}
.welcome-visual {
    position: relative; z-index: 1;
    opacity: .08;
}
.welcome-visual svg { width: 100px; height: 100px; color: var(--text); }

/* ── Stats ──────────────────────────────────────────── */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 28px;
    animation: fadeUp .5s .08s ease both;
}
.stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px 22px;
    transition: transform .2s, border-color .2s, box-shadow .2s;
    cursor: default;
    position: relative;
    overflow: hidden;
}
.stat-card::before {
    content: '';
    position: absolute; top: 0; left: 0; right: 0;
    height: 2px;
    background: linear-gradient(90deg, var(--accent), var(--gold));
    opacity: 0;
    transition: opacity .2s;
}
.stat-card:hover {
    transform: translateY(-3px);
    border-color: rgba(46,168,192,.25);
    box-shadow: 0 8px 28px rgba(0,0,0,.3);
}
.stat-card:hover::before { opacity: 1; }

.stat-icon {
    width: 32px; height: 32px; border-radius: 8px;
    background: var(--surface2);
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 14px;
}
.stat-icon svg { width: 15px; height: 15px; color: var(--accent); }
.stat-label {
    font-size: 10px; letter-spacing: 1.5px;
    text-transform: uppercase; color: var(--muted);
    font-weight: 600; margin-bottom: 8px;
}
.stat-value {
    font-family: 'Playfair Display', serif;
    font-size: 32px; font-weight: 700;
    color: var(--text); line-height: 1;
}
.stat-value span {
    font-family: 'DM Sans', sans-serif;
    font-size: 13px; font-weight: 400;
    color: var(--muted); margin-left: 3px;
}
.stat-foot {
    font-size: 11px; color: var(--accent);
    margin-top: 8px; font-weight: 500;
}

/* ── Section title ──────────────────────────────────── */
.section-header {
    display: flex; align-items: flex-end; gap: 12px;
    margin-bottom: 16px;
}
.section-title {
    font-family: 'Playfair Display', serif;
    font-size: 20px; font-weight: 600;
    color: var(--text);
}
.section-eyebrow {
    display: block;
    font-family: 'DM Sans', sans-serif;
    font-size: 9px; letter-spacing: 2px;
    text-transform: uppercase; color: var(--muted);
    font-weight: 600; margin-bottom: 4px;
}
.section-line {
    flex: 1; height: 1px;
    background: var(--border);
    margin-bottom: 6px;
}

/* ── Action cards ───────────────────────────────────── */
.actions-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 14px;
    margin-bottom: 28px;
    animation: fadeUp .5s .16s ease both;
}
.action-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 22px 14px 18px;
    text-align: center; text-decoration: none;
    cursor: pointer;
    transition: transform .22s, border-color .22s, box-shadow .22s;
    position: relative; overflow: hidden;
    display: flex; flex-direction: column; align-items: center;
}
.action-card::after {
    content: '';
    position: absolute; bottom: 0; left: 0; right: 0;
    height: 2px;
    background: linear-gradient(90deg, var(--accent), var(--gold));
    transform: scaleX(0);
    transition: transform .22s;
}
.action-card:hover {
    transform: translateY(-4px);
    border-color: rgba(46,168,192,.3);
    box-shadow: 0 12px 32px rgba(0,0,0,.35);
}
.action-card:hover::after { transform: scaleX(1); }

.action-icon {
    width: 46px; height: 46px; border-radius: 12px;
    background: var(--surface2);
    border: 1px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 12px;
    transition: background .22s, border-color .22s;
}
.action-card:hover .action-icon {
    background: var(--accent-glow);
    border-color: rgba(46,168,192,.3);
}
.action-icon svg { width: 20px; height: 20px; color: var(--muted); transition: color .22s; }
.action-card:hover .action-icon svg { color: var(--accent); }

.action-label {
    font-size: 12px; font-weight: 500;
    color: var(--muted); line-height: 1.35;
    transition: color .22s;
}
.action-card:hover .action-label { color: var(--text); }

/* ── Info card ──────────────────────────────────────── */
.info-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 26px 30px;
    animation: fadeUp .5s .24s ease both;
    position: relative; overflow: hidden;
}
.info-card::before {
    content: '';
    position: absolute; top: 0; left: 0;
    width: 3px; height: 100%;
    background: linear-gradient(180deg, var(--accent), var(--gold));
}
.info-card p {
    font-size: 13.5px; font-weight: 300;
    color: var(--muted); line-height: 1.8;
}
.info-card p strong { color: var(--accent); font-weight: 500; }

/* ── Animations ─────────────────────────────────────── */
@keyframes fadeUp {
    from { opacity: 0; transform: translateY(18px); }
    to   { opacity: 1; transform: none; }
}

/* ── Responsive ─────────────────────────────────────── */
@media (max-width: 1200px) {
    .actions-grid { grid-template-columns: repeat(4, 1fr); }
}
@media (max-width: 1000px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .actions-grid { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 768px) {
    :root { --sidebar: 0px; }
    .sidebar { transform: translateX(-100%); }
    .main { margin-left: 0; }
    .content { padding: 20px; }
    .topbar { padding: 0 20px; }
    .actions-grid { grid-template-columns: repeat(2, 1fr); }
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .welcome-visual { display: none; }
    .welcome-banner { padding: 24px; }
}
</style>
</head>
<body>

<!-- ══ SIDEBAR ═══════════════════════════════════════════════ -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-logo">Denta<span>Care</span></div>
        <div class="brand-tagline">Premium Dental Clinic</div>
    </div>

    <div class="sidebar-user">
        <div class="user-avatar"><?php echo strtoupper(mb_substr($username, 0, 1)); ?></div>
        <div>
            <div class="user-name">Dr. <?php echo htmlspecialchars($username); ?></div>
            <div class="user-role">Dentist</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Mon Espace</div>

        <a href="#" class="nav-item active">
            <svg viewBox="0 0 16 16" fill="none"><path d="M2 6.5L8 2l6 4.5V14a1 1 0 01-1 1H3a1 1 0 01-1-1V6.5z" stroke="currentColor" stroke-width="1.3"/><path d="M5.5 15V9h5v6" stroke="currentColor" stroke-width="1.3"/></svg>
            Overview
        </a>

        <a href="../profil/mon_profil.php" class="nav-item">
            <svg viewBox="0 0 16 16" fill="none"><circle cx="8" cy="5.5" r="3" stroke="currentColor" stroke-width="1.3"/><path d="M2 14c0-3.3 2.7-5 6-5s6 1.7 6 5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
            Mon Profil
        </a>

        <a href="#" class="nav-item">
            <svg viewBox="0 0 16 16" fill="none"><path d="M1 4a1 1 0 011-1h4l1.5 2H14a1 1 0 011 1v7a1 1 0 01-1 1H2a1 1 0 01-1-1V4z" stroke="currentColor" stroke-width="1.3"/></svg>
            Dossiers Médicaux
        </a>

        <a href="../certificat_medical/list_demande_certif_den.php" class="nav-item">
            <svg viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="10" height="13" rx="1.5" stroke="currentColor" stroke-width="1.3"/><circle cx="13" cy="11.5" r="2.5" stroke="currentColor" stroke-width="1.3"/><path d="M3.5 5h5M3.5 7.5h3" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
            Mes Certificats
        </a>

        <a href="../sessions/list_sessions_dentist.php" class="nav-item">
            <svg viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="6.5" stroke="currentColor" stroke-width="1.3"/><path d="M8 4.5V8l2.5 2.5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
            Mes Sessions
        </a>

        <a href="../appointment/dentist_appointments.php" class="nav-item">
            <svg viewBox="0 0 16 16" fill="none"><rect x="1" y="3" width="14" height="12" rx="1.5" stroke="currentColor" stroke-width="1.3"/><path d="M5 1v3M11 1v3M1 7h14" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
            Mes Rendez-vous
        </a>

        <div class="nav-section-label" style="margin-top:6px;">Outils</div>

        <a href="../teeth/teeth.php" class="nav-item">
            <svg viewBox="0 0 16 16" fill="none"><path d="M8 2C5.2 2 2 4 2 7c0 2.2.8 3.8 1.5 5.5C4 14 4.3 16 5.5 16c.8 0 1.1-1 1.4-2 .3-1 .6-2 1.1-2s.8 1 1.1 2c.3 1 .6 2 1.4 2 1.2 0 1.5-2 2-3.5C13.2 10.8 14 9.2 14 7c0-3-3.2-5-6-5z" stroke="currentColor" stroke-width="1.3"/></svg>
            Carte Dentaire
        </a>
        <a href="../pay/revenu_dentist.php" class="nav-item">
            <svg viewBox="0 0 16 16" fill="none"><path d="M8 2C5.2 2 2 4 2 7c0 2.2.8 3.8 1.5 5.5C4 14 4.3 16 5.5 16c.8 0 1.1-1 1.4-2 .3-1 .6-2 1.1-2s.8 1 1.1 2c.3 1 .6 2 1.4 2 1.2 0 1.5-2 2-3.5C13.2 10.8 14 9.2 14 7c0-3-3.2-5-6-5z" stroke="currentColor" stroke-width="1.3"/></svg>
            Revenu
        </a>

        <a href="../signature/create_signature_dentist.php" class="nav-item">
            <svg viewBox="0 0 16 16" fill="none"><path d="M2 12l1-4L11 2l3 3-8 7-4 1z" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/><path d="M9 4l3 3" stroke="currentColor" stroke-width="1.3"/></svg>
            Signature
        </a>
    </nav>

    <div class="sidebar-logout">
        <a href="../views/auth/logout.php" class="logout-btn">
            <svg viewBox="0 0 16 16" fill="none"><path d="M6 14H2.5A1.5 1.5 0 011 12.5v-9A1.5 1.5 0 012.5 2H6M10.5 11.5L14 8l-3.5-3.5M14 8H6" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Déconnecter
        </a>
    </div>
</aside>


<div class="main">

    <!-- Topbar -->
    <header class="topbar">
        <div class="topbar-title">Dentist Dashboard</div>
        <div class="topbar-right">
            <span class="topbar-date"><?php echo date('l, d F Y'); ?></span>
            <div class="topbar-badge"><div class="dot"></div> Dentist Portal</div>
        </div>
    </header>

    <!-- Content -->
    <main class="content">

        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="welcome-text">
                <div class="welcome-greeting">Bienvenue · Dentist Portal</div>
                <div class="welcome-name">
                    Bonjour, <span class="highlight">Dr. <?php echo htmlspecialchars($username); ?></span> 👋
                </div>
                <div class="welcome-sub">Gérez vos patients, sessions et certificats depuis votre tableau de bord.</div>
            </div>
            <div class="welcome-visual">
                <svg viewBox="0 0 200 220" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M100 10C60 10 20 40 20 80c0 30 10 50 20 75 10 25 15 55 30 55 10 0 15-15 20-35 5-20 10-30 10-30s5 10 10 30c5 20 10 35 20 35 15 0 20-30 30-55 10-25 20-45 20-75 0-40-40-70-80-70z" fill="currentColor"/>
                </svg>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <svg viewBox="0 0 16 16" fill="none"><rect x="1" y="3" width="14" height="12" rx="1.5" stroke="currentColor" stroke-width="1.3"/><path d="M5 1v3M11 1v3M1 7h14" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
                </div>
                <div class="stat-label">Prochain RDV</div>
                <div class="stat-value">—</div>
                <div class="stat-foot">Aucun rendez-vous planifié</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <svg viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="6.5" stroke="currentColor" stroke-width="1.3"/><path d="M8 4.5V8l2.5 2.5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
                </div>
                <div class="stat-label">Sessions</div>
                <div class="stat-value">0 <span>total</span></div>
                <div class="stat-foot">Aucune session effectuée</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <svg viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="10" height="13" rx="1.5" stroke="currentColor" stroke-width="1.3"/><circle cx="13" cy="11.5" r="2.5" stroke="currentColor" stroke-width="1.3"/><path d="M3.5 5h5M3.5 7.5h3" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
                </div>
                <div class="stat-label">Certificats</div>
                <div class="stat-value">0 <span>docs</span></div>
                <div class="stat-foot">Aucun certificat disponible</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <svg viewBox="0 0 16 16" fill="none"><path d="M1 4a1 1 0 011-1h4l1.5 2H14a1 1 0 011 1v7a1 1 0 01-1 1H2a1 1 0 01-1-1V4z" stroke="currentColor" stroke-width="1.3"/></svg>
                </div>
                <div class="stat-label">Dossier Médical</div>
                <div class="stat-value">—</div>
                <div class="stat-foot">Accéder au dossier complet</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="section-header">
            <div>
                <span class="section-eyebrow">Navigation rapide</span>
                <div class="section-title">Que souhaitez-vous faire ?</div>
            </div>
            <div class="section-line"></div>
        </div>

        <div class="actions-grid">
            <a href="../profil/mon_profil.php" class="action-card">
                <div class="action-icon">
                    <svg viewBox="0 0 22 22" fill="none"><circle cx="11" cy="7" r="4" stroke="currentColor" stroke-width="1.5"/><path d="M3 19c0-4.4 3.6-7 8-7s8 2.6 8 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </div>
                <div class="action-label">Gerer Profils</div>
            </a>

         

            <a href="#" class="action-card">
                <div class="action-icon">
                    <svg viewBox="0 0 22 22" fill="none"><path d="M2 5a1 1 0 011-1h5l2 2.5H19a1 1 0 011 1v10a1 1 0 01-1 1H3a1 1 0 01-1-1V5z" stroke="currentColor" stroke-width="1.5"/><path d="M7 12h8M7 15h5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </div>
                <div class="action-label">Dossier Médical</div>
            </a>

            <a href="../certificat_medical/list_demande_certif_den.php" class="action-card">
                <div class="action-icon">
                    <svg viewBox="0 0 22 22" fill="none"><rect x="2" y="2" width="13" height="16" rx="2" stroke="currentColor" stroke-width="1.5"/><circle cx="17" cy="15" r="4" stroke="currentColor" stroke-width="1.5"/><path d="M5 7h8M5 10h5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </div>
                <div class="action-label">Mes Certificats</div>
            </a>

            <a href="../sessions/creer_sessions.php" class="action-card">
                <div class="action-icon">
                    <svg viewBox="0 0 22 22" fill="none"><circle cx="11" cy="11" r="9" stroke="currentColor" stroke-width="1.5"/><path d="M11 7v4l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M7 11h4M11 7v4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </div>
                <div class="action-label">Créer Session</div>
            </a>

            <a href="../sessions/list_sessions_dentist.php" class="action-card">
                <div class="action-icon">
                    <svg viewBox="0 0 22 22" fill="none"><circle cx="11" cy="11" r="9" stroke="currentColor" stroke-width="1.5"/><path d="M11 6v5l3.5 3.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </div>
                <div class="action-label">Mes Sessions</div>
            </a>
             <a href="../sessions/teeth_manager.php" class="action-card">
                <div class="action-icon">
                    <svg viewBox="0 0 22 22" fill="none"><circle cx="11" cy="11" r="9" stroke="currentColor" stroke-width="1.5"/><path d="M11 6v5l3.5 3.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </div>
                <div class="action-label">gerer dents </div>
            </a>

            <a href="../appointment/dentist_appointments.php" class="action-card">
                <div class="action-icon">
                    <svg viewBox="0 0 22 22" fill="none"><rect x="2" y="4" width="18" height="15" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M7 2v4M15 2v4M2 9h18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M7 13h.01M11 13h.01M15 13h.01M7 16h.01M11 16h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </div>
                <div class="action-label">Mes Rendez-vous</div>
            </a>

            <a href="../../appointment/creer_appointmentd.php" class="action-card">
                <div class="action-icon">
                    <svg viewBox="0 0 22 22" fill="none"><rect x="2" y="4" width="18" height="15" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M7 2v4M15 2v4M2 9h18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M11 12v4M9 14h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </div>
                <div class="action-label">Prendre Rendez-vous</div>
            </a>

            <a href="../teeth/teeth.php" class="action-card">
                <div class="action-icon">
                    <svg viewBox="0 0 22 22" fill="none"><path d="M11 2C7 2 3 5 3 9c0 3 1.2 5 2.5 7.5C6.5 19 7 22 8.5 22c1 0 1.5-1.5 2-3s1-3 .5-3-.5 2-1 3-1 3-2 3-2-3-2.5-5C4.5 14 3 11.5 3 9c0-4 3.5-7 8-7s8 3 8 7c0 2.5-1.5 5-2.5 8-.5 2-1.5 5-2.5 5s-1.5-2-2-3-.5-3-.5-3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </div>
                <div class="action-label">Carte Dentaire</div>
            </a>

            <a href="../signature/create_signature_dentist.php" class="action-card">
                <div class="action-icon">
                    <svg viewBox="0 0 22 22" fill="none"><path d="M3 15l2-6L16 3l3 3-11 9-5 1z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="M13 5l4 4M3 19h18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </div>
                <div class="action-label">Signature</div>
            </a>
        </div>

        <!-- Info Card -->
        <div class="info-card">
            <div class="section-title" style="font-size:17px;margin-bottom:10px;">Bienvenue sur votre espace dentiste</div>
            <p>Utilisez le menu latéral ou les raccourcis ci-dessus pour naviguer vers <strong>votre profil</strong>, consulter le <strong>dossier médical</strong>, télécharger vos <strong>certificats</strong>, suivre vos <strong>sessions</strong> ou gérer vos <strong>rendez-vous</strong>. Toutes vos informations sont sécurisées et accessibles à tout moment.</p>
        </div>

    </main>
</div>

</body>
</html>