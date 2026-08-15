<?php
session_start();
require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'dentist') {
    die("Access denied");
}

$dentist_id = $_SESSION['user_id'];
$username   = $_SESSION['username'] ?? 'Dentist';

$stmt = $db->prepare("SELECT signature_draw FROM signature WHERE dentist_id = :id");
$stmt->execute(['id' => $dentist_id]);
$signature = $stmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $signatureData = $_POST['signature'] ?? null;
    if (!$signatureData) die("Empty signature");

    $stmt = $db->prepare("
        INSERT INTO signature (dentist_id, signature_draw)
        VALUES (:dentist_id, :signature)
        ON CONFLICT (dentist_id)
        DO UPDATE SET signature_draw = EXCLUDED.signature_draw
    ");
    $stmt->execute(['dentist_id' => $dentist_id, 'signature' => $signatureData]);

    header("Location: create_signature_dentist.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Signature — DentaCare Pro</title>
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
.sidebar::before {
    content: '';
    position: absolute; top: -80px; left: -80px;
    width: 250px; height: 250px; border-radius: 50%;
    background: radial-gradient(circle, var(--accent-glow), transparent 70%);
    pointer-events: none;
}
.sidebar::after {
    content: '';
    position: absolute; bottom: -60px; right: -60px;
    width: 180px; height: 180px; border-radius: 50%;
    background: radial-gradient(circle, var(--gold-glow), transparent 70%);
    pointer-events: none;
}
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
.user-name { font-size: 13px; font-weight: 500; color: var(--text); }
.user-role {
    font-size: 10px; letter-spacing: 1.5px;
    text-transform: uppercase; color: var(--accent);
    font-weight: 600; margin-top: 2px;
}
.sidebar-nav {
    flex: 1; padding: 16px 12px;
    position: relative; z-index: 1;
    display: flex; flex-direction: column; gap: 2px;
}
.nav-section-label {
    font-size: 9px; letter-spacing: 2px;
    text-transform: uppercase; color: var(--muted);
    font-weight: 600; padding: 12px 12px 6px; opacity: .6;
}
.nav-item {
    display: flex; align-items: center; gap: 11px;
    padding: 10px 13px; border-radius: 9px;
    text-decoration: none; font-size: 13px;
    color: var(--muted);
    transition: background .18s, color .18s;
    position: relative;
}
.nav-item:hover { background: rgba(255,255,255,.05); color: var(--text); }
.nav-item.active {
    background: var(--accent-glow);
    border: 1px solid rgba(46,168,192,.2);
    color: var(--accent); font-weight: 500;
}
.nav-item.active::before {
    content: '';
    position: absolute; left: 0; top: 50%;
    transform: translateY(-50%);
    width: 3px; height: 18px;
    background: var(--accent); border-radius: 0 3px 3px 0;
    box-shadow: 0 0 8px var(--accent);
}
.nav-item svg { width: 15px; height: 15px; flex-shrink: 0; }
.sidebar-logout {
    padding: 14px 12px;
    border-top: 1px solid var(--border);
    position: relative; z-index: 1;
}
.logout-btn {
    display: flex; align-items: center; gap: 10px;
    padding: 9px 13px; border-radius: 9px;
    text-decoration: none; font-size: 13px;
    color: var(--muted);
    transition: background .18s, color .18s; width: 100%;
}
.logout-btn:hover { background: rgba(248,81,73,.08); color: var(--danger); }
.logout-btn svg { width: 14px; height: 14px; }

/* ══ MAIN ═════════════════════════════════════════════ */
.main {
    margin-left: var(--sidebar);
    flex: 1; display: flex; flex-direction: column; min-height: 100vh;
}
.topbar {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    padding: 0 36px; height: 60px;
    display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; z-index: 50;
}
.topbar-title {
    font-family: 'Playfair Display', serif;
    font-size: 20px; font-weight: 600; color: var(--text);
}
.topbar-right { display: flex; align-items: center; gap: 14px; }
.topbar-date { font-size: 12px; color: var(--muted); }
.topbar-badge {
    display: inline-flex; align-items: center; gap: 6px;
    background: var(--accent-glow);
    border: 1px solid rgba(46,168,192,.25);
    border-radius: 100px; padding: 4px 12px;
    font-size: 10px; font-weight: 600;
    letter-spacing: 1px; text-transform: uppercase; color: var(--accent);
}
.topbar-badge .dot {
    width: 6px; height: 6px; background: var(--accent);
    border-radius: 50%; box-shadow: 0 0 6px var(--accent);
    animation: pulse 2s infinite;
}
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }

.content { padding: 32px 36px; flex: 1; }

/* ══ PAGE LAYOUT ══════════════════════════════════════ */
.page-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    max-width: 1000px;
    margin: 0 auto;
    animation: fadeUp .5s ease both;
}

@keyframes fadeUp {
    from { opacity: 0; transform: translateY(18px); }
    to   { opacity: 1; transform: none; }
}

/* ══ PANEL ════════════════════════════════════════════ */
.panel {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 28px;
}
.panel-full {
    grid-column: 1 / -1;
}
.panel-title {
    font-family: 'Playfair Display', serif;
    font-size: 16px; font-weight: 600; color: var(--text);
    display: flex; align-items: center; gap: 10px;
    margin-bottom: 22px;
    padding-bottom: 16px;
    border-bottom: 1px solid var(--border);
}
.panel-title .dot {
    width: 8px; height: 8px; border-radius: 50%;
    background: var(--accent); box-shadow: 0 0 8px var(--accent);
}

/* ══ CURRENT SIGNATURE DISPLAY ════════════════════════ */
.sig-display {
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 160px;
    position: relative;
    overflow: hidden;
}
.sig-display::before {
    content: '';
    position: absolute; inset: 0;
    background: radial-gradient(ellipse at 50% 0%, var(--accent-glow), transparent 70%);
    pointer-events: none;
}
.sig-display img {
    max-width: 100%; max-height: 130px;
    border-radius: 6px;
    filter: invert(1) brightness(1.8);
    position: relative; z-index: 1;
}
.sig-empty {
    display: flex; flex-direction: column; align-items: center; gap: 10px;
    color: var(--muted); position: relative; z-index: 1;
}
.sig-empty-icon {
    width: 48px; height: 48px; border-radius: 12px;
    background: var(--surface); border: 1px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    font-size: 22px;
}
.sig-empty p { font-size: 13px; }

.sig-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 10px; border-radius: 100px;
    font-size: 10px; font-weight: 600;
    letter-spacing: 1px; text-transform: uppercase;
    margin-top: 10px; position: relative; z-index: 1;
}
.sig-badge.exists {
    background: rgba(63,185,80,.1);
    border: 1px solid rgba(63,185,80,.25);
    color: var(--success);
}
.sig-badge.missing {
    background: rgba(248,81,73,.1);
    border: 1px solid rgba(248,81,73,.25);
    color: var(--danger);
}

/* ══ CANVAS AREA ══════════════════════════════════════ */
.canvas-wrapper {
    position: relative;
    border-radius: 10px;
    overflow: hidden;
    border: 1.5px solid var(--border);
    background: #fff;
    transition: border-color .2s;
}
.canvas-wrapper:hover { border-color: var(--accent); }
.canvas-wrapper.drawing { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); }

canvas {
    display: block;
    width: 100%; height: 200px;
    cursor: crosshair;
    touch-action: none;
}

.canvas-hint {
    position: absolute; top: 50%; left: 50%;
    transform: translate(-50%, -50%);
    display: flex; flex-direction: column; align-items: center; gap: 6px;
    color: #bbb; pointer-events: none;
    transition: opacity .3s;
}
.canvas-hint svg { width: 28px; height: 28px; opacity: .4; }
.canvas-hint span { font-size: 12px; opacity: .6; }
.canvas-hint.hidden { opacity: 0; }

/* ══ BUTTONS ══════════════════════════════════════════ */
.btn-row {
    display: flex; gap: 10px; margin-top: 16px;
}
.btn {
    flex: 1; padding: 11px 16px;
    border: none; border-radius: 9px;
    font-size: 13px; font-weight: 600;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer;
    transition: transform .15s, box-shadow .15s, opacity .15s;
    display: flex; align-items: center; justify-content: center; gap: 8px;
}
.btn:active { transform: scale(.97); }
.btn-save {
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    color: #fff;
}
.btn-save:hover { box-shadow: 0 6px 20px var(--accent-glow); }
.btn-clear {
    background: var(--surface2);
    border: 1px solid var(--border);
    color: var(--muted);
}
.btn-clear:hover { color: var(--danger); border-color: rgba(248,81,73,.3); background: rgba(248,81,73,.06); }

/* ══ TIPS ═════════════════════════════════════════════ */
.tips {
    display: flex; flex-direction: column; gap: 10px;
}
.tip-item {
    display: flex; align-items: flex-start; gap: 12px;
    padding: 12px 14px;
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 9px;
    font-size: 12.5px; color: var(--muted); line-height: 1.5;
}
.tip-num {
    width: 22px; height: 22px; border-radius: 50%;
    background: var(--accent-glow);
    border: 1px solid rgba(46,168,192,.2);
    display: flex; align-items: center; justify-content: center;
    font-size: 10px; font-weight: 700; color: var(--accent);
    flex-shrink: 0; margin-top: 1px;
}

/* ══ SUCCESS TOAST ════════════════════════════════════ */
#toast {
    position: fixed; bottom: 28px; right: 28px;
    background: var(--surface);
    border: 1px solid var(--success);
    border-radius: 10px; padding: 12px 18px;
    display: flex; align-items: center; gap: 10px;
    font-size: 13px; color: var(--success);
    transform: translateY(60px); opacity: 0;
    transition: transform .3s, opacity .3s;
    z-index: 999;
}
#toast.show { transform: translateY(0); opacity: 1; }

/* ══ RESPONSIVE ═══════════════════════════════════════ */
@media (max-width: 900px) {
    .page-grid { grid-template-columns: 1fr; }
    .panel-full { grid-column: 1; }
}
@media (max-width: 768px) {
    :root { --sidebar: 0px; }
    .sidebar { transform: translateX(-100%); }
    .main { margin-left: 0; }
    .content { padding: 20px; }
    .topbar { padding: 0 20px; }
}
</style>
</head>
<body>

<!-- ══ SIDEBAR ════════════════════════════════════════════════ -->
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
        <a href="../dashboard/dentist_dashboard.php" class="nav-item">
            <svg viewBox="0 0 16 16" fill="none"><path d="M2 6.5L8 2l6 4.5V14a1 1 0 01-1 1H3a1 1 0 01-1-1V6.5z" stroke="currentColor" stroke-width="1.3"/><path d="M5.5 15V9h5v6" stroke="currentColor" stroke-width="1.3"/></svg>
            Overview
        </a>
        <a href="../profil/mon_profil.php" class="nav-item">
            <svg viewBox="0 0 16 16" fill="none"><circle cx="8" cy="5.5" r="3" stroke="currentColor" stroke-width="1.3"/><path d="M2 14c0-3.3 2.7-5 6-5s6 1.7 6 5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
            Mon Profil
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
        <a href="create_signature_dentist.php" class="nav-item active">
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

<!-- ══ MAIN ════════════════════════════════════════════════════ -->
<div class="main">
    <header class="topbar">
        <div class="topbar-title">Signature Digitale</div>
        <div class="topbar-right">
            <span class="topbar-date"><?php echo date('l, d F Y'); ?></span>
            <div class="topbar-badge"><div class="dot"></div> Dentist Portal</div>
        </div>
    </header>

    <main class="content">
        <div class="page-grid">

            <!-- ── Current Signature ── -->
            <div class="panel">
                <div class="panel-title"><div class="dot"></div>Signature Actuelle</div>

                <div class="sig-display">
                    <?php if ($signature): ?>
                        <img src="<?= htmlspecialchars($signature) ?>" alt="Current signature">
                        <div class="sig-badge exists">✓ Signature enregistrée</div>
                    <?php else: ?>
                        <div class="sig-empty">
                            <div class="sig-empty-icon">✍️</div>
                            <p>Aucune signature trouvée</p>
                        </div>
                        <div class="sig-badge missing">⚠ Non configurée</div>
                    <?php endif; ?>
                </div>

                <div style="margin-top:18px;">
                    <div class="tips">
                        <div class="tip-item">
                            <div class="tip-num">1</div>
                            Dessinez votre signature dans la zone de dessin ci-contre.
                        </div>
                        <div class="tip-item">
                            <div class="tip-num">2</div>
                            Utilisez <strong style="color:var(--text)">Effacer</strong> pour recommencer si nécessaire.
                        </div>
                        <div class="tip-item">
                            <div class="tip-num">3</div>
                            Cliquez <strong style="color:var(--text)">Enregistrer</strong> pour sauvegarder votre signature.
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Draw Signature ── -->
            <div class="panel">
                <div class="panel-title"><div class="dot"></div>Dessiner la Signature</div>

                <div class="canvas-wrapper" id="canvasWrapper">
                    <canvas id="pad" width="800" height="300"></canvas>
                    <div class="canvas-hint" id="hint">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3 21l2-7L18 3l3 3-13 11-5 1z" stroke="#888" stroke-width="1.5" stroke-linejoin="round"/><path d="M16 5l3 3" stroke="#888" stroke-width="1.5"/></svg>
                        <span>Dessinez ici votre signature</span>
                    </div>
                </div>

                <form method="POST" id="sigForm">
                    <input type="hidden" name="signature" id="signature_input">
                    <div class="btn-row">
                        <button type="button" class="btn btn-clear" onclick="clearPad()">
                            <svg width="14" height="14" viewBox="0 0 16 16" fill="none"><path d="M2 4h12M5 4V2.5A.5.5 0 015.5 2h5a.5.5 0 01.5.5V4M6 7v5M10 7v5M3 4l1 9a1 1 0 001 1h6a1 1 0 001-1l1-9" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
                            Effacer
                        </button>
                        <button type="submit" class="btn btn-save">
                            <svg width="14" height="14" viewBox="0 0 16 16" fill="none"><path d="M13.5 10v2.5a1 1 0 01-1 1h-9a1 1 0 01-1-1V10M8 1v8M5 6l3 3 3-3" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Enregistrer
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </main>
</div>

<!-- Toast -->
<div id="toast">✓ Signature enregistrée avec succès</div>

<script>
const canvas  = document.getElementById('pad');
const ctx     = canvas.getContext('2d');
const wrapper = document.getElementById('canvasWrapper');
const hint    = document.getElementById('hint');

let drawing = false;
let hasDrawn = false;

/* ── Setup canvas resolution ── */
function resizeCanvas() {
    const rect = canvas.parentElement.getBoundingClientRect();
    const dpr  = window.devicePixelRatio || 1;
    canvas.width  = rect.width  * dpr;
    canvas.height = 200 * dpr;
    canvas.style.height = '200px';
    ctx.scale(dpr, dpr);
    ctx.lineCap  = 'round';
    ctx.lineJoin = 'round';
    ctx.lineWidth = 2.5;
    ctx.strokeStyle = '#1a1a2e';
}
resizeCanvas();
window.addEventListener('resize', resizeCanvas);

/* ── Mouse ── */
canvas.addEventListener('mousedown', e => { drawing = true; ctx.beginPath(); ctx.moveTo(pos(e).x, pos(e).y); });
canvas.addEventListener('mouseup',   () => { drawing = false; ctx.beginPath(); });
canvas.addEventListener('mouseleave',() => { drawing = false; ctx.beginPath(); });
canvas.addEventListener('mousemove', e => { if (!drawing) return; draw(pos(e)); });

/* ── Touch ── */
canvas.addEventListener('touchstart', e => { e.preventDefault(); drawing = true; ctx.beginPath(); ctx.moveTo(tpos(e).x, tpos(e).y); }, {passive:false});
canvas.addEventListener('touchend',   e => { e.preventDefault(); drawing = false; ctx.beginPath(); }, {passive:false});
canvas.addEventListener('touchmove',  e => { e.preventDefault(); if (!drawing) return; draw(tpos(e)); }, {passive:false});

function pos(e) {
    const r = canvas.getBoundingClientRect();
    return { x: e.clientX - r.left, y: e.clientY - r.top };
}
function tpos(e) {
    const r = canvas.getBoundingClientRect();
    const t = e.touches[0];
    return { x: t.clientX - r.left, y: t.clientY - r.top };
}
function draw(p) {
    if (!hasDrawn) {
        hasDrawn = true;
        hint.classList.add('hidden');
        wrapper.classList.add('drawing');
    }
    ctx.lineTo(p.x, p.y);
    ctx.stroke();
    ctx.beginPath();
    ctx.moveTo(p.x, p.y);
}

function clearPad() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    hasDrawn = false;
    hint.classList.remove('hidden');
    wrapper.classList.remove('drawing');
}

document.getElementById('sigForm').addEventListener('submit', function(e) {
    if (!hasDrawn) {
        e.preventDefault();
        alert('Veuillez dessiner votre signature avant d\'enregistrer.');
        return;
    }
    document.getElementById('signature_input').value = canvas.toDataURL();
});

<?php if (isset($_GET['saved'])): ?>
const toast = document.getElementById('toast');
toast.classList.add('show');
setTimeout(() => toast.classList.remove('show'), 3000);
<?php endif; ?>
</script>
</body>
</html>