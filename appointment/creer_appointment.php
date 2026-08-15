<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require __DIR__ . '/../config/Database.php';
$db = (new Database())->connect();

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'patient') {
    header("Location: ../views/auth/login.php");
    exit;
}

$patient = $_SESSION['username'];

$stmt = $db->prepare("SELECT username FROM users WHERE role='dentist'");
$stmt->execute();
$dentists = $stmt->fetchAll(PDO::FETCH_ASSOC);

function getAvailableTimes($db, $dentist, $date) {
    $start = 10;
    $end = 17;
    $slots = [];
    $stmt = $db->prepare("SELECT appointment_time FROM appointments WHERE dentist_username = ? AND appointment_date = ?");
    $stmt->execute([$dentist, $date]);
    $taken = $stmt->fetchAll(PDO::FETCH_COLUMN);
    for ($hour = $start; $hour < $end; $hour++) {
        $time = sprintf("%02d:00:00", $hour);
        if (!in_array($time, $taken)) {
            $slots[] = $time;
        }
    }
    return $slots;
}

$message = '';
$messageType = '';
$availableSlots = [];
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $dentist = $_POST['dentist'];
    $date = $_POST['date'];
    $reason = $_POST['reason'] ?? '';

    $availableSlots = getAvailableTimes($db, $dentist, $date);

    if (isset($_POST['time']) && in_array($_POST['time'], $availableSlots)) {
        $time = $_POST['time'];
        $stmt = $db->prepare("INSERT INTO appointments (patient_username, dentist_username, appointment_date, appointment_time, reason) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$patient, $dentist, $date, $time, $reason]);
        $message = "Appointment booked for $date at " . substr($time,0,5) . " with Dr. $dentist.";
        $messageType = 'success';
        $availableSlots = getAvailableTimes($db, $dentist, $date);
    } elseif (isset($_POST['time'])) {
        $message = "This time slot is no longer available. Please choose another.";
        $messageType = 'error';
    }
}

$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book Appointment — DentaCare Pro</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  :root {
    --cream:   #F9F5EF;
    --ivory:   #EFE8DC;
    --sage:    #4A7C6F;
    --sage-lt: #6FA898;
    --gold:    #B89A5A;
    --charcoal:#2B2B2B;
    --muted:   #7A7065;
    --error:   #C0392B;
    --success: #2d6a4f;
    --card-bg: #FFFFFF;
    --radius:  18px;
    --shadow:  0 20px 60px rgba(75,124,111,.12), 0 4px 16px rgba(0,0,0,.06);
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    min-height: 100vh;
    background: var(--cream);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'DM Sans', sans-serif;
    color: var(--charcoal);
    position: relative;
    overflow-x: hidden;
    padding: 32px 16px;
  }

  body::before {
    content: '';
    position: fixed; inset: 0;
    background:
      radial-gradient(ellipse 600px 500px at 10% 15%, rgba(74,124,111,.08) 0%, transparent 70%),
      radial-gradient(ellipse 500px 400px at 90% 80%, rgba(184,154,90,.07) 0%, transparent 70%);
    pointer-events: none;
  }

  .watermark {
    position: fixed;
    right: -60px; bottom: -60px;
    width: 340px;
    opacity: .05;
    pointer-events: none;
    transform: rotate(-12deg);
    color: var(--sage);
  }

  /* ── Layout ── */
  .page-wrap {
    display: grid;
    grid-template-columns: 1fr 520px;
    width: min(1000px, 95vw);
    min-height: 600px;
    box-shadow: var(--shadow);
    border-radius: var(--radius);
    overflow: hidden;
    position: relative;
    z-index: 1;
    animation: rise .65s cubic-bezier(.22,.68,0,1.2) both;
  }

  @keyframes rise {
    from { opacity: 0; transform: translateY(28px) scale(.97); }
    to   { opacity: 1; transform: none; }
  }

  /* ── Left panel ── */
  .panel-left {
    background: linear-gradient(155deg, var(--sage) 0%, #2d5e52 100%);
    padding: 56px 48px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
    overflow: hidden;
    color: #fff;
  }
  .panel-left::before {
    content: '';
    position: absolute;
    top: -80px; right: -80px;
    width: 260px; height: 260px;
    border-radius: 50%;
    background: rgba(255,255,255,.06);
  }
  .panel-left::after {
    content: '';
    position: absolute;
    bottom: -60px; left: -60px;
    width: 200px; height: 200px;
    border-radius: 50%;
    background: rgba(255,255,255,.04);
  }

  .brand { position: relative; z-index: 1; }
  .brand-logo {
    font-family: 'Cormorant Garamond', serif;
    font-size: 28px; font-weight: 600;
    letter-spacing: .5px; color: #fff;
  }
  .brand-logo span { color: var(--gold); }
  .brand-tagline {
    font-size: 12px; font-weight: 300;
    letter-spacing: 2px; text-transform: uppercase;
    color: rgba(255,255,255,.55); margin-top: 4px;
  }

  .panel-copy { position: relative; z-index: 1; }
  .panel-copy h1 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 40px; font-weight: 300;
    line-height: 1.15; color: #fff; margin-bottom: 16px;
  }
  .panel-copy h1 em { font-style: normal; color: var(--gold); }
  .panel-copy p {
    font-size: 14px; font-weight: 300;
    line-height: 1.7; color: rgba(255,255,255,.65);
    max-width: 300px;
  }

  .panel-features {
    position: relative; z-index: 1;
    display: flex; flex-direction: column; gap: 12px;
  }
  .feature-item {
    display: flex; align-items: center; gap: 12px;
    font-size: 13px; color: rgba(255,255,255,.75); font-weight: 300;
  }
  .feature-dot {
    width: 6px; height: 6px; border-radius: 50%;
    background: var(--gold); flex-shrink: 0;
  }

  /* ── Right panel ── */
  .panel-right {
    background: var(--card-bg);
    padding: 52px 48px;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
  }

  /* Icon */
  .role-icon-wrap {
    width: 54px; height: 54px;
    border-radius: 50%;
    background: var(--ivory);
    border: 1.5px solid rgba(74,124,111,.2);
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 18px;
    color: var(--sage);
  }
  .role-icon-wrap svg { width: 26px; height: 26px; }

  .role-badge {
    display: inline-flex; align-items: center; gap: 6px;
    background: var(--ivory);
    border: 1px solid rgba(74,124,111,.2);
    border-radius: 100px;
    padding: 5px 14px;
    font-size: 11px; font-weight: 500;
    letter-spacing: 1.5px; text-transform: uppercase;
    color: var(--sage); margin-bottom: 14px;
  }

  .form-title {
    font-family: 'Cormorant Garamond', serif;
    font-size: 32px; font-weight: 400;
    color: var(--charcoal); line-height: 1.2; margin-bottom: 6px;
  }
  .form-subtitle {
    font-size: 13px; color: var(--muted);
    font-weight: 300; margin-bottom: 28px;
  }

  /* Patient pill */
  .patient-pill {
    display: inline-flex; align-items: center; gap: 8px;
    background: var(--ivory);
    border: 1px solid rgba(74,124,111,.18);
    border-radius: 100px;
    padding: 7px 16px;
    font-size: 13px; font-weight: 500;
    color: var(--charcoal);
    margin-bottom: 24px;
  }
  .patient-pill svg { width: 14px; height: 14px; color: var(--sage); }

  /* Alert */
  .alert {
    display: flex; align-items: flex-start; gap: 10px;
    border-radius: 10px; padding: 12px 16px;
    font-size: 13px; line-height: 1.5; margin-bottom: 24px;
    animation: fadeIn .3s ease;
  }
  .alert.success {
    background: #f0fdf4;
    border: 1px solid #86efac;
    color: var(--success);
  }
  .alert.error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: var(--error);
  }
  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: none; }
  }

  /* Fields */
  .field { margin-bottom: 20px; }
  .field-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 20px;
  }

  label {
    display: block;
    font-size: 11px; font-weight: 500;
    letter-spacing: 1.2px; text-transform: uppercase;
    color: var(--muted); margin-bottom: 7px;
  }

  .input-wrap { position: relative; }
  .input-icon {
    position: absolute; left: 14px; top: 50%;
    transform: translateY(-50%);
    color: var(--sage-lt); pointer-events: none;
    display: flex; align-items: center;
  }
  .input-icon svg { width: 16px; height: 16px; }

  input[type="date"],
  input[type="text"],
  select {
    width: 100%;
    padding: 12px 14px 12px 42px;
    border: 1.5px solid var(--ivory);
    border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px; font-weight: 400;
    color: var(--charcoal); background: #FAFAF8;
    outline: none;
    transition: border-color .2s, box-shadow .2s, background .2s;
    appearance: none;
    -webkit-appearance: none;
  }
  input:focus, select:focus {
    border-color: var(--sage);
    background: #fff;
    box-shadow: 0 0 0 3px rgba(74,124,111,.1);
  }
  input::placeholder { color: #C8C0B4; }
  input[readonly] {
    background: var(--ivory);
    color: var(--muted);
    cursor: default;
  }
  input[readonly]:focus {
    border-color: var(--ivory);
    box-shadow: none;
  }

  /* Select arrow */
  .select-wrap { position: relative; }
  .select-wrap::after {
    content: '';
    position: absolute; right: 14px; top: 50%;
    transform: translateY(-50%);
    width: 0; height: 0;
    border-left: 4px solid transparent;
    border-right: 4px solid transparent;
    border-top: 5px solid var(--muted);
    pointer-events: none;
  }
  select { padding-right: 36px; cursor: pointer; }

  /* Time slots grid */
  .slots-label {
    font-size: 11px; font-weight: 500;
    letter-spacing: 1.2px; text-transform: uppercase;
    color: var(--muted); margin-bottom: 10px;
    display: block;
  }
  .slots-grid {
    display: flex; flex-wrap: wrap; gap: 8px;
    margin-bottom: 20px;
  }
  .slot-radio { display: none; }
  .slot-pill {
    padding: 8px 16px;
    border-radius: 100px;
    font-size: 13px; font-weight: 500;
    border: 1.5px solid var(--ivory);
    color: var(--muted);
    cursor: pointer;
    transition: all .2s;
    background: #FAFAF8;
    user-select: none;
  }
  .slot-pill:hover {
    border-color: var(--sage);
    color: var(--sage);
    background: rgba(74,124,111,.04);
  }
  .slot-radio:checked + .slot-pill {
    background: var(--sage);
    border-color: var(--sage);
    color: #fff;
    box-shadow: 0 4px 12px rgba(74,124,111,.25);
  }

  .no-slots {
    display: flex; align-items: center; gap: 8px;
    padding: 12px 16px;
    background: #fef9f0;
    border: 1px solid #fde68a;
    border-radius: 10px;
    font-size: 13px; color: #92400e;
    margin-bottom: 20px;
  }

  /* Submit */
  .btn-submit {
    width: 100%; padding: 14px;
    background: linear-gradient(135deg, var(--sage) 0%, #2d5e52 100%);
    color: #fff; border: none; border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px; font-weight: 500; letter-spacing: .4px;
    cursor: pointer; margin-top: 4px;
    position: relative; overflow: hidden;
    transition: transform .15s, box-shadow .15s;
    box-shadow: 0 6px 20px rgba(74,124,111,.3);
  }
  .btn-submit:hover {
    transform: translateY(-1px);
    box-shadow: 0 10px 28px rgba(74,124,111,.38);
  }
  .btn-submit:active { transform: translateY(0); }
  .btn-submit::after {
    content: '';
    position: absolute; inset: 0;
    background: linear-gradient(135deg, rgba(255,255,255,.12) 0%, transparent 60%);
  }
  .btn-submit:disabled {
    opacity: .5; cursor: not-allowed;
    transform: none; box-shadow: none;
  }

  /* Back link */
  .back-link {
    display: inline-flex; align-items: center; gap: 6px;
    font-size: 13px; color: var(--muted);
    text-decoration: none; margin-top: 18px;
    transition: color .2s;
  }
  .back-link:hover { color: var(--sage); }
  .back-link svg { width: 14px; height: 14px; }

  @media (max-width: 720px) {
    .page-wrap { grid-template-columns: 1fr; max-width: 480px; }
    .panel-left { display: none; }
    .panel-right { padding: 40px 28px; }
    .field-row { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<svg class="watermark" viewBox="0 0 200 220" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M100 10 C60 10, 20 40, 20 80 C20 110, 30 130, 40 155 C50 180, 55 210, 70 210 C80 210, 85 195, 90 175 C95 155, 100 145, 100 145 C100 145, 105 155, 110 175 C115 195, 120 210, 130 210 C145 210, 150 180, 160 155 C170 130, 180 110, 180 80 C180 40, 140 10, 100 10Z" fill="currentColor"/>
</svg>

<div class="page-wrap">

  <!-- Left panel -->
  <div class="panel-left">
    <div class="brand">
      <div class="brand-logo">Denta<span>Care</span></div>
      <div class="brand-tagline">Premium Dental Clinic</div>
    </div>

    <div class="panel-copy">
      <h1>Your care,<br><em>scheduled.</em></h1>
      <p>Choose your preferred dentist and time slot. We'll make sure your appointment fits seamlessly into your day.</p>
    </div>

    <div class="panel-features">
      <div class="feature-item"><span class="feature-dot"></span> Real-time availability</div>
      <div class="feature-item"><span class="feature-dot"></span> Choose your dentist</div>
      <div class="feature-item"><span class="feature-dot"></span> Instant confirmation</div>
      <div class="feature-item"><span class="feature-dot"></span> Manage upcoming visits</div>
    </div>
  </div>

  <!-- Right panel -->
  <div class="panel-right">

    <div class="role-icon-wrap">
      <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="4" y="5" width="20" height="19" rx="3" stroke="currentColor" stroke-width="1.8"/>
        <path d="M9 3v4M19 3v4M4 11h20" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        <path d="M9 16h3M9 20h6" stroke="#C4A862" stroke-width="1.6" stroke-linecap="round"/>
      </svg>
    </div>

    <div class="role-badge">Book Appointment</div>
    <div class="form-title">Schedule a visit</div>
    <div class="form-subtitle">Select a dentist, date, and available time slot below.</div>

    <!-- Patient info pill -->
    <div class="patient-pill">
      <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="8" cy="5.5" r="2.5" stroke="currentColor" stroke-width="1.4"/>
        <path d="M2 13c0-3 2.7-5 6-5s6 2 6 5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
      </svg>
      <?php echo htmlspecialchars($patient); ?>
    </div>

    <?php if ($message): ?>
      <div class="alert <?php echo $messageType; ?>">
        <?php if ($messageType === 'success'): ?>
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/><path d="M5 8l2.5 2.5L11 5.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <?php else: ?>
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/><path d="M5.5 5.5l5 5M10.5 5.5l-5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
        <?php endif; ?>
        <span><?php echo htmlspecialchars($message); ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" id="bookingForm">

      <input type="hidden" name="patient" value="<?php echo htmlspecialchars($patient); ?>">

      <div class="field-row">
        <!-- Dentist -->
        <div class="field">
          <label for="dentist">Dentist</label>
          <div class="input-wrap select-wrap">
            <span class="input-icon">
              <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M8 2C5.5 2 3 4 3 6.5c0 1.5.5 2.8 1 4 .4 1.2 1 2.8 2 2.8.6 0 1-.8 1.2-1.5L8 11l.8.8c.2.7.6 1.5 1.2 1.5 1 0 1.6-1.6 2-2.8.5-1.2 1-2.5 1-4C13 4 10.5 2 8 2z" stroke="currentColor" stroke-width="1.4"/><path d="M6 6h4M8 4v4" stroke="#C4A862" stroke-width="1.3" stroke-linecap="round"/>
              </svg>
            </span>
            <select name="dentist" id="dentist" required onchange="this.form.submit()">
              <option value="">— Select dentist —</option>
              <?php foreach ($dentists as $d): ?>
                <option value="<?php echo htmlspecialchars($d['username']); ?>"
                  <?php echo (isset($_POST['dentist']) && $_POST['dentist']==$d['username']) ? 'selected' : ''; ?>>
                  Dr. <?php echo htmlspecialchars($d['username']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Date -->
        <div class="field">
          <label for="date">Date</label>
          <div class="input-wrap">
            <span class="input-icon">
              <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="1" y="3" width="14" height="11" rx="2" stroke="currentColor" stroke-width="1.4"/>
                <path d="M5 1v3M11 1v3M1 7h14" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
              </svg>
            </span>
            <input type="date" id="date" name="date"
                   value="<?php echo htmlspecialchars($_POST['date'] ?? ''); ?>"
                   min="<?php echo $today; ?>"
                   required onchange="this.form.submit()">
          </div>
        </div>
      </div>

      <!-- Time slots -->
      <?php if (!empty($availableSlots)): ?>
        <span class="slots-label">Available Time Slots</span>
        <div class="slots-grid">
          <?php foreach ($availableSlots as $t): ?>
            <?php $tid = 'slot_' . str_replace(':', '', $t); ?>
            <input type="radio" class="slot-radio" name="time" id="<?php echo $tid; ?>"
                   value="<?php echo $t; ?>"
                   <?php echo (isset($_POST['time']) && $_POST['time'] === $t) ? 'checked' : ''; ?>
                   required>
            <label class="slot-pill" for="<?php echo $tid; ?>">
              <?php echo substr($t, 0, 5); ?>
            </label>
          <?php endforeach; ?>
        </div>

        <!-- Reason -->
        <div class="field">
          <label for="reason">Reason for Visit</label>
          <div class="input-wrap">
            <span class="input-icon">
              <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="2" width="12" height="12" rx="2" stroke="currentColor" stroke-width="1.4"/>
                <path d="M5 5.5h6M5 8h6M5 10.5h4" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
              </svg>
            </span>
            <input type="text" id="reason" name="reason"
                   placeholder="e.g. Routine checkup, toothache…"
                   value="<?php echo htmlspecialchars($_POST['reason'] ?? ''); ?>"
                   required>
          </div>
        </div>

        <button type="submit" class="btn-submit">Confirm Appointment</button>

      <?php elseif (isset($_POST['dentist']) && isset($_POST['date']) && $_POST['dentist'] && $_POST['date']): ?>
        <div class="no-slots">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.4"/><path d="M8 5v4M8 11v.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
          No available slots for this day. Please try another date.
        </div>
      <?php else: ?>
        <button type="submit" class="btn-submit" disabled>Check Availability</button>
      <?php endif; ?>

    </form>

    <a href="../dashboard/patient_dashboard.php" class="back-link">
      <svg viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M9 2L4 7l5 5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      Back to dashboard
    </a>

  </div>
</div>

</body>
</html>