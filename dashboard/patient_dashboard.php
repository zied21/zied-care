<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header("Location: ../views/auth/login.php?role=patient");
    exit;
}

$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Patient — DentaCare</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&family=DM+Serif+Display:ital@0;1&display=swap" rel="stylesheet">

<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --sidebar-w: 240px;
    --teal-dark: #0F4A3C;
    --teal-mid: #165C4B;
    --teal-accent: #1D9E75;
    --teal-light: #E1F5EE;
    --teal-text: #9FE1CB;
    --bg: #F5F4F0;
    --surface: #FFFFFF;
    --border: #E6E3DC;
    --text: #1C1B18;
    --muted: #6B685F;
    --hint: #A8A49A;
    --radius-sm: 6px;
    --radius-md: 10px;
    --radius-lg: 16px;
}

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    display: flex;
    min-height: 100vh;
    font-size: 15px;
}

/* ─── SIDEBAR ─── */
.sidebar {
    width: var(--sidebar-w);
    background: var(--teal-dark);
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0; left: 0; bottom: 0;
    padding: 0;
    z-index: 50;
}

.sidebar-brand {
    padding: 24px 20px 20px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}

.brand-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
}

.brand-dot {
    width: 32px; height: 32px;
    background: var(--teal-accent);
    border-radius: var(--radius-sm);
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}

.brand-name {
    font-family: 'DM Serif Display', serif;
    font-size: 19px;
    color: #FFFFFF;
    letter-spacing: -0.3px;
}

.nav {
    flex: 1;
    padding: 16px 12px;
    display: flex;
    flex-direction: column;
    gap: 2px;
    overflow-y: auto;
}

.nav-label {
    font-size: 10px;
    font-weight: 500;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: rgba(255,255,255,0.3);
    padding: 10px 8px 6px;
    margin-top: 8px;
}

.nav-label:first-child { margin-top: 0; }

.nav a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 10px;
    border-radius: var(--radius-sm);
    text-decoration: none;
    color: rgba(255,255,255,0.65);
    font-size: 14px;
    font-weight: 400;
    transition: background 0.15s, color 0.15s;
}

.nav a:hover {
    background: rgba(255,255,255,0.08);
    color: #FFFFFF;
}

.nav a.active {
    background: var(--teal-accent);
    color: #FFFFFF;
    font-weight: 500;
}

.nav-icon {
    width: 20px;
    text-align: center;
    font-size: 15px;
    flex-shrink: 0;
}

.sidebar-footer {
    padding: 16px 12px;
    border-top: 1px solid rgba(255,255,255,0.08);
}

.sidebar-footer a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 10px;
    border-radius: var(--radius-sm);
    text-decoration: none;
    color: #F8A0A0;
    font-size: 14px;
    transition: background 0.15s;
}

.sidebar-footer a:hover {
    background: rgba(248,100,100,0.12);
}

/* ─── MAIN ─── */
.main {
    margin-left: var(--sidebar-w);
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

/* ─── TOPBAR ─── */
.topbar {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    padding: 0 32px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 40;
}

.topbar-left {
    display: flex;
    align-items: center;
    gap: 8px;
}

.breadcrumb {
    font-size: 13px;
    color: var(--hint);
}

.breadcrumb strong {
    color: var(--text);
    font-weight: 500;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 14px;
}

.date-chip {
    font-size: 13px;
    color: var(--muted);
    background: var(--bg);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 4px 12px;
}

.avatar {
    width: 34px; height: 34px;
    border-radius: 50%;
    background: var(--teal-light);
    color: #0F6E56;
    display: flex; align-items: center; justify-content: center;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

/* ─── CONTENT ─── */
.content {
    padding: 28px 32px;
    flex: 1;
}

/* ─── WELCOME BANNER ─── */
.welcome {
    background: var(--teal-dark);
    border-radius: var(--radius-lg);
    padding: 24px 28px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.welcome-text h1 {
    font-family: 'DM Serif Display', serif;
    font-size: 22px;
    color: #FFFFFF;
    letter-spacing: -0.3px;
    margin-bottom: 4px;
}

.welcome-text p {
    font-size: 13px;
    color: var(--teal-text);
}

.welcome-badge {
    background: var(--teal-accent);
    color: #FFFFFF;
    border-radius: var(--radius-sm);
    padding: 6px 14px;
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    white-space: nowrap;
    transition: opacity 0.15s;
}

.welcome-badge:hover { opacity: 0.85; }

/* ─── STATS ─── */
.section-label {
    font-size: 11px;
    font-weight: 500;
    letter-spacing: 0.7px;
    text-transform: uppercase;
    color: var(--hint);
    margin-bottom: 12px;
    margin-top: 24px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}

.stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 18px 20px;
}

.stat-icon {
    width: 36px; height: 36px;
    border-radius: var(--radius-sm);
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    margin-bottom: 14px;
}

.stat-icon.teal  { background: var(--teal-light); }
.stat-icon.amber { background: #FFF3D6; }
.stat-icon.blue  { background: #E6F1FB; }
.stat-icon.pink  { background: #FBEAF0; }

.stat-label {
    font-size: 12px;
    color: var(--hint);
    margin-bottom: 4px;
}

.stat-value {
    font-size: 26px;
    font-weight: 600;
    color: var(--text);
    letter-spacing: -0.5px;
    line-height: 1;
}

/* ─── ACTIONS ─── */
.actions {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap: 12px;
}

.action-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 20px 16px;
    text-align: center;
    text-decoration: none;
    color: var(--text);
    transition: border-color 0.15s, box-shadow 0.15s, transform 0.15s;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
}

.action-card:hover {
    border-color: var(--teal-accent);
    box-shadow: 0 4px 16px rgba(29,158,117,0.12);
    transform: translateY(-2px);
}

.action-icon {
    width: 44px; height: 44px;
    background: var(--bg);
    border-radius: var(--radius-md);
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
    transition: background 0.15s;
}

.action-card:hover .action-icon {
    background: var(--teal-light);
}

.action-name {
    font-size: 13px;
    font-weight: 500;
    color: var(--text);
    line-height: 1.3;
}

/* ─── RESPONSIVE ─── */
@media (max-width: 900px) {
    .stats { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 660px) {
    :root { --sidebar-w: 0px; }
    .sidebar { display: none; }
    .content { padding: 16px; }
    .topbar { padding: 0 16px; }
}
</style>
</head>
<body>

<!-- ─── SIDEBAR ─── -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <a href="#" class="brand-logo">
            <div class="brand-dot">🦷</div>
            <span class="brand-name">DentaCare</span>
        </a>
    </div>

    <nav class="nav">
        <div class="nav-label">Navigation</div>
        <a href="#" class="active">
            <span class="nav-icon">🏠</span> Dashboard
        </a>
        <a href="../profil/mon_profil.php">
            <span class="nav-icon">👤</span> Mon profil
        </a>

        <div class="nav-label">Soins</div>
        <a href="../sessions/list_sessions_patient.php">
            <span class="nav-icon">⏱</span> Sessions
        </a>
        <a href="../appointment/patient_appointments.php">
            <span class="nav-icon">📅</span> Rendez-vous
        </a>
        <a href="../certificat_medical/demande_certif.php">
            <span class="nav-icon">📄</span> Certificats
        </a>
        <a href="../medicines/list_medicines_patient.php">
            <span class="nav-icon">💊</span> Pharmacie
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="../views/auth/logout.php">
            <span class="nav-icon">🚪</span> Déconnexion
        </a>
    </div>
</aside>

<!-- ─── MAIN ─── -->
<div class="main">

    <!-- TOPBAR -->
    <header class="topbar">
        <div class="topbar-left">
            <span class="breadcrumb">DentaCare &rsaquo; <strong>Dashboard</strong></span>
        </div>
        <div class="topbar-right">
            <span class="date-chip"><?php echo date('d M Y'); ?></span>
            <div class="avatar">
                <?php echo strtoupper(mb_substr($username, 0, 2)); ?>
            </div>
        </div>
    </header>

    <!-- CONTENT -->
    <div class="content">

        <!-- WELCOME -->
        <div class="welcome">
            <div class="welcome-text">
                <h1>Bonjour, <?php echo htmlspecialchars($username); ?> 👋</h1>
                <p>Voici un aperçu de votre espace patient.</p>
            </div>
            <a href="../../appointment/creer_appointment.php" class="welcome-badge">
                + Prendre RDV
            </a>
        </div>

        <!-- STATS -->
        <div class="section-label">Vue d'ensemble</div>
        <div class="stats">
            <div class="stat-card">
                <div class="stat-icon teal">📅</div>
                <div class="stat-label">Rendez-vous</div>
                <div class="stat-value">0</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon amber">⏱</div>
                <div class="stat-label">Sessions</div>
                <div class="stat-value">0</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">📄</div>
                <div class="stat-label">Certificats</div>
                <div class="stat-value">0</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon pink">🗂</div>
                <div class="stat-label">Dossier</div>
                <div class="stat-value" style="font-size:18px;letter-spacing:0;">—</div>
            </div>
        </div>

        <!-- ACTIONS -->
        <div class="section-label">Accès rapide</div>
        <div class="actions">
            <a href="../profil/mon_profil.php" class="action-card">
                <div class="action-icon">👤</div>
                <span class="action-name">Mon profil</span>
            </a>
            <a href="../profil/create_profil.php" class="action-card">
                <div class="action-icon">➕</div>
                <span class="action-name">Créer profil</span>
            </a>
            <a href="../sessions/list_sessions_patient.php" class="action-card">
                <div class="action-icon">⏱</div>
                <span class="action-name">Sessions</span>
            </a>
            <a href="../appointment/patient_appointments.php" class="action-card">
                <div class="action-icon">📅</div>
                <span class="action-name">Mes RDV</span>
            </a>
            <a href="../../appointment/creer_appointment.php" class="action-card">
                <div class="action-icon">🗓</div>
                <span class="action-name">Prendre RDV</span>
            </a>
            <a href="../certificat_medical/demande_certif.php" class="action-card">
                <div class="action-icon">📄</div>
                <span class="action-name">Certificat</span>
            </a>
            <a href="../medicines/list_medicines_patient.php" class="action-card">
                <div class="action-icon">💊</div>
                <span class="action-name">Pharmacie</span>
            </a>
        </div>

    </div>
</div>

</body>
</html>