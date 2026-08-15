<?php
session_start();
require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

/* ================= SECURITY ================= */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'dentist') {
    die("Access denied");
}

$dentist_id = $_SESSION['user_id'];

/* ================= GET REQUEST ================= */
$req_id = $_GET['req_id'] ?? null;
if (!$req_id) die("Invalid request");

$stmt = $db->prepare("
    SELECT cr.*, u.username AS patient_name
    FROM certificate_requests cr
    JOIN users u ON u.id = cr.patient_id
    WHERE cr.id = :id
");
$stmt->execute(['id' => $req_id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$request) die("Request not found");

/* ================= GET SIGNATURE ================= */
$stmt = $db->prepare("SELECT id, signature_draw FROM signature WHERE dentist_id = :id");
$stmt->execute(['id' => $dentist_id]);
$signature = $stmt->fetch(PDO::FETCH_ASSOC);

/* ================= AUTO CERTIFICATE TEXT ================= */
$today = date("d/m/Y");
$certif_text = "Je soussigné Dr. " . $_SESSION['username'] . ", certifie que le patient " . $request['patient_name'] . " s'est présenté(e) à la clinique pour des soins dentaires.\n\nMotif: " . $request['reason'] . ".\n\nPrix de la consultation: 8 DT (Dinar Tunisien).\n\nCe certificat est délivré pour servir et valoir ce que de droit.\n\nFait le: $today";

/* ================= SAVE CERTIFICATE ================= */
$saved = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$signature) {
        $error = "Vous devez d'abord créer votre signature.";
    } else {
        $prix = 8;
        $stmt = $db->prepare("
            INSERT INTO medical_certificate (dentist_id, patient_id, reason, prix, signature_id, content)
            VALUES (:dentist_id, :patient_id, :reason, :prix, :signature_id, :content)
        ");
        $stmt->execute([
            'dentist_id'   => $dentist_id,
            'patient_id'   => $request['patient_id'],
            'reason'       => $request['reason'],
            'prix'         => $prix,
            'signature_id' => $signature['id'],
            'content'      => $certif_text
        ]);
        $stmt = $db->prepare("UPDATE certificate_requests SET status = 'accepted' WHERE id = :id");
        $stmt->execute(['id' => $req_id]);
        $saved = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Certificat Médical — DentHay Clinic</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,300;1,400&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
/* ── Design tokens ────────────────────────────────────────────── */
:root {
  --teal:       #0a7b6c;
  --teal-mid:   #0e9e8a;
  --teal-lt:    #e6f7f4;
  --teal-glow:  rgba(10,123,108,.12);
  --gold:       #b8963e;
  --gold-lt:    #fdf6e8;
  --ink:        #0f1714;
  --ink2:       #2c3d38;
  --ink3:       #6b7e79;
  --paper:      #f8faf9;
  --surface:    #ffffff;
  --line:       #dde8e5;
  --line2:      #edf3f1;
  --red:        #c0392b;
  --red-lt:     #fdecea;
  --green:      #0a7b6c;
  --green-lt:   #e6f7f4;
  --shadow-sm:  0 1px 3px rgba(10,123,108,.06), 0 4px 12px rgba(10,123,108,.07);
  --shadow-md:  0 2px 8px rgba(10,123,108,.08), 0 12px 32px rgba(10,123,108,.1);
  --shadow-lg:  0 8px 32px rgba(10,123,108,.12), 0 24px 64px rgba(10,123,108,.1);
  --r:          10px;
  --r-lg:       16px;
  --r-xl:       24px;
  --font-serif: 'Cormorant Garamond', Georgia, serif;
  --font-sans:  'Outfit', sans-serif;
}

/* ── Reset ──────────────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { font-size: 16px; scroll-behavior: smooth; }
body {
  font-family: var(--font-sans);
  background: var(--paper);
  color: var(--ink);
  line-height: 1.65;
  min-height: 100vh;
  overflow-x: hidden;
}

/* ── Background ornament ────────────────────────────────────── */
body::before {
  content: '';
  position: fixed; inset: 0;
  background:
    radial-gradient(ellipse 60% 40% at 5% 10%, rgba(10,123,108,.05) 0%, transparent 70%),
    radial-gradient(ellipse 50% 50% at 95% 90%, rgba(184,150,62,.05) 0%, transparent 70%);
  pointer-events: none; z-index: 0;
}

/* ── Page wrapper ───────────────────────────────────────────── */
.page {
  position: relative; z-index: 1;
  max-width: 780px;
  margin: 0 auto;
  padding: 3rem 1.25rem 5rem;
}

/* ── Header ─────────────────────────────────────────────────── */
.clinic-header {
  text-align: center;
  margin-bottom: 3rem;
  animation: fadeDown .6s ease both;
}
.clinic-logo {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: .75rem;
  margin-bottom: 1rem;
}
.logo-icon {
  width: 48px; height: 48px;
  background: var(--teal);
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  box-shadow: 0 4px 16px var(--teal-glow);
}
.logo-icon svg { width: 26px; height: 26px; fill: #fff; }
.clinic-name {
  font-family: var(--font-serif);
  font-size: 1.9rem;
  font-weight: 500;
  letter-spacing: .02em;
  color: var(--ink);
  line-height: 1;
}
.clinic-name em {
  color: var(--teal);
  font-style: normal;
}
.clinic-tagline {
  font-size: .8rem;
  text-transform: uppercase;
  letter-spacing: .18em;
  color: var(--ink3);
  font-weight: 500;
  margin-top: .25rem;
}
.back-link {
  display: inline-flex; align-items: center; gap: .35rem;
  font-size: .82rem; color: var(--ink3); text-decoration: none;
  transition: color .15s; margin-bottom: 1.5rem;
}
.back-link:hover { color: var(--teal); }
.back-link svg { width: 13px; height: 13px; }

/* Page title row */
.page-title-row {
  display: flex; align-items: center; gap: 1rem;
  margin-bottom: 2rem;
  padding-bottom: 1.5rem;
  border-bottom: 1px solid var(--line);
  animation: fadeDown .6s .1s ease both;
}
.page-title-icon {
  width: 50px; height: 50px;
  background: var(--teal-lt);
  border-radius: var(--r-lg);
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.page-title-icon svg { width: 24px; height: 24px; stroke: var(--teal); }
.page-title { font-family: var(--font-serif); font-size: 1.75rem; font-weight: 600; letter-spacing: -.01em; }
.page-sub { font-size: .85rem; color: var(--ink3); margin-top: .15rem; }

/* ── Alert ───────────────────────────────────────────────────── */
.alert {
  display: flex; align-items: flex-start; gap: .75rem;
  padding: 1rem 1.25rem;
  border-radius: var(--r-lg);
  font-size: .9rem;
  margin-bottom: 1.75rem;
  animation: fadeDown .4s ease both;
}
.alert svg { width: 18px; height: 18px; flex-shrink: 0; margin-top: .05rem; }
.alert-success { background: var(--green-lt); color: var(--green); border: 1px solid rgba(10,123,108,.2); }
.alert-error   { background: var(--red-lt);   color: var(--red);   border: 1px solid rgba(192,57,43,.2); }
.alert-body strong { font-weight: 600; display: block; margin-bottom: .15rem; }

/* ── Info cards row ──────────────────────────────────────────── */
.info-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
  margin-bottom: 1.75rem;
  animation: fadeUp .5s .15s ease both;
}
@media(max-width: 580px) { .info-row { grid-template-columns: 1fr; } }

.info-card {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: var(--r-lg);
  padding: 1.1rem 1.25rem;
  box-shadow: var(--shadow-sm);
  display: flex; align-items: center; gap: .85rem;
}
.info-card-icon {
  width: 38px; height: 38px;
  border-radius: var(--r);
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.info-card-icon.teal  { background: var(--teal-lt); }
.info-card-icon.gold  { background: var(--gold-lt); }
.info-card-icon svg { width: 18px; height: 18px; }
.info-card-icon.teal svg { stroke: var(--teal); }
.info-card-icon.gold  svg { stroke: var(--gold); }
.info-lbl { font-size: .7rem; text-transform: uppercase; letter-spacing: .08em; color: var(--ink3); font-weight: 600; }
.info-val { font-size: .95rem; font-weight: 600; color: var(--ink); margin-top: .1rem; }
.info-val.price { font-family: var(--font-serif); font-size: 1.2rem; color: var(--teal); }

/* ── Certificate preview ─────────────────────────────────────── */
.certif-section {
  margin-bottom: 1.75rem;
  animation: fadeUp .5s .22s ease both;
}
.section-label {
  display: flex; align-items: center; gap: .5rem;
  font-size: .75rem; font-weight: 600;
  text-transform: uppercase; letter-spacing: .1em;
  color: var(--ink3); margin-bottom: .85rem;
}
.section-label::after {
  content: ''; flex: 1; height: 1px; background: var(--line);
}
.section-label svg { width: 14px; height: 14px; flex-shrink: 0; }

/* Official certificate document */
.certif-doc {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: var(--r-xl);
  box-shadow: var(--shadow-md);
  overflow: hidden;
  position: relative;
}
/* Top colored bar */
.certif-doc::before {
  content: '';
  display: block;
  height: 4px;
  background: linear-gradient(90deg, var(--teal) 0%, var(--teal-mid) 50%, var(--gold) 100%);
}

.certif-inner {
  padding: 2.5rem 2.75rem 2rem;
}
@media(max-width: 580px) { .certif-inner { padding: 1.5rem 1.25rem; } }

/* Watermark */
.certif-inner::before {
  content: 'DentHay';
  position: absolute;
  font-family: var(--font-serif);
  font-size: 9rem;
  font-weight: 600;
  color: rgba(10,123,108,.04);
  top: 50%; left: 50%;
  transform: translate(-50%, -50%) rotate(-25deg);
  pointer-events: none;
  user-select: none;
  white-space: nowrap;
  z-index: 0;
}

.certif-head {
  display: flex; align-items: flex-start; justify-content: space-between;
  margin-bottom: 2rem; position: relative; z-index: 1;
}
.certif-clinic-block {}
.certif-clinic-name {
  font-family: var(--font-serif);
  font-size: 1.35rem; font-weight: 600;
  color: var(--teal); letter-spacing: .01em;
}
.certif-clinic-sub {
  font-size: .76rem; color: var(--ink3); margin-top: .2rem;
  letter-spacing: .04em;
}
.certif-ref {
  text-align: right;
  font-size: .75rem; color: var(--ink3);
  border: 1px solid var(--line);
  border-radius: var(--r);
  padding: .5rem .85rem;
  background: var(--paper);
}
.certif-ref strong { display: block; color: var(--ink); font-size: .82rem; }

.certif-title-row {
  text-align: center;
  margin-bottom: 2rem;
  padding-bottom: 1.25rem;
  border-bottom: 1px solid var(--line2);
  position: relative; z-index: 1;
}
.certif-doc-title {
  font-family: var(--font-serif);
  font-size: 1.6rem; font-weight: 600;
  letter-spacing: .06em;
  color: var(--ink);
  text-transform: uppercase;
}
.certif-doc-title-under {
  display: inline-block;
  width: 60px; height: 2px;
  background: linear-gradient(90deg, var(--teal), var(--gold));
  border-radius: 2px;
  margin-top: .5rem;
}

.certif-body {
  font-size: .95rem;
  line-height: 2;
  color: var(--ink2);
  white-space: pre-line;
  font-family: var(--font-sans);
  position: relative; z-index: 1;
}

/* ── Signature ───────────────────────────────────────────────── */
.sig-section {
  margin-bottom: 1.75rem;
  animation: fadeUp .5s .3s ease both;
}

.sig-card {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: var(--r-lg);
  padding: 1.5rem;
  box-shadow: var(--shadow-sm);
  display: flex; align-items: center; gap: 1.5rem;
}
@media(max-width: 500px) { .sig-card { flex-direction: column; align-items: flex-start; } }

.sig-img-wrap {
  flex-shrink: 0;
  width: 180px; height: 80px;
  border: 1px dashed var(--line);
  border-radius: var(--r);
  background: var(--paper);
  display: flex; align-items: center; justify-content: center;
  overflow: hidden;
}
.sig-img-wrap img { max-width: 100%; max-height: 100%; object-fit: contain; }
.sig-placeholder {
  font-size: .8rem; color: var(--ink3); text-align: center; padding: .5rem;
}
.sig-info {}
.sig-name { font-family: var(--font-serif); font-size: 1.1rem; font-weight: 500; }
.sig-sub { font-size: .8rem; color: var(--ink3); margin-top: .15rem; }
.sig-missing {
  background: var(--red-lt);
  border: 1px solid rgba(192,57,43,.2);
  border-radius: var(--r-lg);
  padding: 1.1rem 1.5rem;
  display: flex; align-items: center; gap: .75rem;
  font-size: .9rem; color: var(--red);
}
.sig-missing svg { width: 18px; height: 18px; flex-shrink: 0; }
.sig-missing a { color: var(--red); font-weight: 600; }

/* ── Action bar ──────────────────────────────────────────────── */
.action-bar {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: var(--r-xl);
  padding: 1.5rem 1.75rem;
  display: flex; align-items: center; justify-content: space-between; gap: 1rem;
  box-shadow: var(--shadow-md);
  animation: fadeUp .5s .38s ease both;
}
@media(max-width: 500px) { .action-bar { flex-direction: column; } }

.action-bar-info { font-size: .85rem; color: var(--ink3); }
.action-bar-info strong { color: var(--ink); font-weight: 600; display: block; margin-bottom: .1rem; font-size: .92rem; }

.action-btns { display: flex; gap: .75rem; align-items: center; flex-shrink: 0; }
.btn {
  display: inline-flex; align-items: center; gap: .45rem;
  padding: .75rem 1.5rem;
  border-radius: var(--r);
  font-family: var(--font-sans);
  font-size: .875rem; font-weight: 600;
  border: none; cursor: pointer;
  transition: all .18s;
  text-decoration: none;
  white-space: nowrap;
}
.btn svg { width: 16px; height: 16px; flex-shrink: 0; }

.btn-primary {
  background: var(--teal);
  color: #fff;
  box-shadow: 0 2px 8px var(--teal-glow), 0 4px 20px var(--teal-glow);
}
.btn-primary:hover {
  background: #096357;
  transform: translateY(-1px);
  box-shadow: 0 4px 16px rgba(10,123,108,.25), 0 8px 28px rgba(10,123,108,.18);
}
.btn-primary:active { transform: none; }
.btn-primary:disabled {
  background: var(--line); color: var(--ink3);
  box-shadow: none; cursor: not-allowed; transform: none;
}

.btn-ghost {
  background: var(--paper);
  color: var(--ink2);
  border: 1.5px solid var(--line);
}
.btn-ghost:hover { background: var(--surface); border-color: var(--ink3); color: var(--ink); }

/* ── Keyframes ───────────────────────────────────────────────── */
@keyframes fadeDown {
  from { opacity: 0; transform: translateY(-12px); }
  to   { opacity: 1; transform: none; }
}
@keyframes fadeUp {
  from { opacity: 0; transform: translateY(14px); }
  to   { opacity: 1; transform: none; }
}

/* ── Divider ─────────────────────────────────────────────────── */
.divider {
  height: 1px; background: var(--line);
  margin: 1.75rem 0;
}
</style>
</head>
<body>
<div class="page">

  <!-- Clinic header -->
  <div class="clinic-header">
    <a href="../dashboard/dentist_dashboard.php" class="back-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
      Retour au tableau de bord
    </a>
    <div class="clinic-logo">
      <div class="logo-icon">
        <svg viewBox="0 0 24 24"><path d="M12 2C8.5 2 7 4.5 7 7c0 1.5.5 3 1 4.5.5 1.5.8 3 .8 4.5 0 1.5.7 2.5 1.7 3 .5.3 1 .3 1.5 0 1-.5 1.7-1.5 1.7-3 0-1.5.3-3 .8-4.5C15 10 15.5 8.5 15.5 7 15.5 4.5 14 2 12 2z"/></svg>
      </div>
      <div>
        <div class="clinic-name">Dent<em>Hay</em> Clinic</div>
        <div class="clinic-tagline">Excellence en soins dentaires</div>
      </div>
    </div>
  </div>

  <!-- Page title -->
  <div class="page-title-row">
    <div class="page-title-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
    </div>
    <div>
      <h1 class="page-title">Certificat Médical</h1>
      <p class="page-sub">Émission et validation du certificat de soins dentaires</p>
    </div>
  </div>

  <!-- Alerts -->
  <?php if ($saved): ?>
  <div class="alert alert-success">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    <div class="alert-body">
      <strong>Certificat créé avec succès</strong>
      Le certificat a été enregistré et la demande a été marquée comme acceptée.
    </div>
  </div>
  <?php endif; ?>

  <?php if ($error): ?>
  <div class="alert alert-error">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <div class="alert-body">
      <strong>Erreur</strong>
      <?= htmlspecialchars($error) ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- Info cards -->
  <div class="info-row">
    <div class="info-card">
      <div class="info-card-icon teal">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      </div>
      <div>
        <div class="info-lbl">Patient</div>
        <div class="info-val"><?= htmlspecialchars($request['patient_name']) ?></div>
      </div>
    </div>
    <div class="info-card">
      <div class="info-card-icon teal">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 12h6m-3-3v6m8 0V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14l4-2 4 2 4-2 4 2V9"/></svg>
      </div>
      <div>
        <div class="info-lbl">Motif</div>
        <div class="info-val"><?= htmlspecialchars($request['reason']) ?></div>
      </div>
    </div>
    <div class="info-card">
      <div class="info-card-icon gold">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
      </div>
      <div>
        <div class="info-lbl">Honoraires</div>
        <div class="info-val price">8,00 DT</div>
      </div>
    </div>
  </div>

  <!-- Certificate preview -->
  <div class="certif-section">
    <div class="section-label">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
      Aperçu du certificat
    </div>

    <div class="certif-doc">
      <div class="certif-inner">
        <!-- Doc header -->
        <div class="certif-head">
          <div class="certif-clinic-block">
            <div class="certif-clinic-name">DentHay Clinic</div>
            <div class="certif-clinic-sub">Cabinet de soins dentaires</div>
            <div class="certif-clinic-sub" style="margin-top:.2rem">Tunis, Tunisie</div>
          </div>
          <div class="certif-ref">
            <strong>Réf. #<?= str_pad($req_id, 4, '0', STR_PAD_LEFT) ?></strong>
            <?= $today ?>
          </div>
        </div>

        <!-- Doc title -->
        <div class="certif-title-row">
          <div class="certif-doc-title">Certificat Médical</div>
          <div class="certif-doc-title-under"></div>
        </div>

        <!-- Doc body -->
        <div class="certif-body"><?= htmlspecialchars($certif_text) ?></div>

        <!-- Signature zone inline -->
        <?php if ($signature): ?>
        <div style="margin-top:2.5rem;display:flex;justify-content:flex-end;position:relative;z-index:1">
          <div style="text-align:center">
            <img src="<?= htmlspecialchars($signature['signature_draw']) ?>"
                 style="height:56px;max-width:180px;object-fit:contain;display:block;margin-bottom:.4rem">
            <div style="font-size:.75rem;color:var(--ink3);border-top:1px solid var(--line);padding-top:.4rem;letter-spacing:.04em">
              Dr. <?= htmlspecialchars($_SESSION['username']) ?>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Signature section -->
  <div class="sig-section">
    <div class="section-label">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.85 2.83 0 114 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
      Signature du praticien
    </div>

    <?php if ($signature): ?>
    <div class="sig-card">
      <div class="sig-img-wrap">
        <img src="<?= htmlspecialchars($signature['signature_draw']) ?>" alt="Signature">
      </div>
      <div class="sig-info">
        <div class="sig-name">Dr. <?= htmlspecialchars($_SESSION['username']) ?></div>
        <div class="sig-sub">Chirurgien-dentiste · DentHay Clinic</div>
        <div class="sig-sub" style="margin-top:.5rem;display:flex;align-items:center;gap:.3rem;color:var(--teal)">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:13px;height:13px"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          Signature vérifiée
        </div>
      </div>
    </div>
    <?php else: ?>
    <div class="sig-missing">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
      <div>
        Aucune signature trouvée. Vous devez d'abord
        <a href="create_signature.php">créer votre signature</a>
        avant de pouvoir émettre un certificat.
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Action bar -->
  <div class="action-bar">
    <div class="action-bar-info">
      <strong>Prêt à émettre le certificat ?</strong>
      Une fois validé, la demande sera marquée comme acceptée.
    </div>
    <div class="action-btns">
      <a href="dashboard.php" class="btn btn-ghost">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
        Annuler
      </a>
      <form method="POST" style="margin:0">
        <button
          type="submit"
          class="btn btn-primary"
          <?= !$signature ? 'disabled' : '' ?>
          onclick="return <?= !$signature ? 'false' : 'confirm(\'Confirmer l\'\'émission de ce certificat ?\')' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          Valider le certificat
        </button>
      </form>
    </div>
  </div>

</div>
</body>
</html>