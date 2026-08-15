<?php
session_start();
require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'patient') {
    header("Location: ../auth/login.php?role=patient");
    exit;
}

$patient_username = $_SESSION['username'];
$cancel_error = '';

// CANCEL (with 24h condition)
if (isset($_GET['cancel_id'])) {
    $id = (int) $_GET['cancel_id'];

    $stmt = $db->prepare("SELECT appointment_date, appointment_time FROM appointments WHERE id=? AND patient_username=?");
    $stmt->execute([$id, $patient_username]);
    $appt = $stmt->fetch();

    if ($appt) {
        $appointment_datetime = strtotime($appt['appointment_date'] . ' ' . $appt['appointment_time']);
        $diff_hours = ($appointment_datetime - time()) / 3600;

        if ($diff_hours >= 24) {
            $stmt = $db->prepare("UPDATE appointments SET state='cancelled' WHERE id=? AND patient_username=?");
            $stmt->execute([$id, $patient_username]);
        } else {
            $cancel_error = "You cannot cancel an appointment less than 24 hours before the scheduled time.";
        }
    }
}

// FETCH DATA
$stmt = $db->prepare("SELECT * FROM appointments WHERE patient_username=? ORDER BY appointment_date, appointment_time");
$stmt->execute([$patient_username]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$counts = ['pending' => 0, 'confirmed' => 0, 'cancelled' => 0];
foreach ($appointments as $a) {
    if (isset($counts[$a['state']])) $counts[$a['state']]++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Appointments — DentaCare Pro</title>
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
    --card-bg: #FFFFFF;
    --radius:  18px;
    --shadow:  0 20px 60px rgba(75,124,111,.12), 0 4px 16px rgba(0,0,0,.06);

    --pending-color:  #B89A5A;
    --pending-bg:     #FBF5E8;
    --pending-border: #EDD89A;
    --confirmed-color:#4A7C6F;
    --confirmed-bg:   #EAF3EF;
    --confirmed-border:#9FD0C0;
    --cancelled-color:#9B6B6B;
    --cancelled-bg:   #F9EDEC;
    --cancelled-border:#F0C4C0;
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    min-height: 100vh;
    background: var(--cream);
    font-family: 'DM Sans', sans-serif;
    color: var(--charcoal);
    padding: 40px 20px;
    position: relative;
    overflow-x: hidden;
  }

  body::before {
    content: '';
    position: fixed; inset: 0;
    background:
      radial-gradient(ellipse 600px 500px at 10% 15%, rgba(74,124,111,.08) 0%, transparent 70%),
      radial-gradient(ellipse 500px 400px at 90% 80%, rgba(184,154,90,.07) 0%, transparent 70%);
    pointer-events: none;
  }

  .page {
    max-width: 900px;
    margin: 0 auto;
    position: relative;
    z-index: 1;
  }

  /* ── Header ── */
  .header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 32px;
    animation: rise .55s cubic-bezier(.22,.68,0,1.2) both;
  }

  @keyframes rise {
    from { opacity: 0; transform: translateY(20px) scale(.98); }
    to   { opacity: 1; transform: none; }
  }

  .brand-logo {
    font-family: 'Cormorant Garamond', serif;
    font-size: 20px; font-weight: 600;
    letter-spacing: .4px; color: var(--charcoal);
    margin-bottom: 8px;
  }
  .brand-logo span { color: var(--gold); }

  .page-title {
    font-family: 'Cormorant Garamond', serif;
    font-size: 36px; font-weight: 300;
    color: var(--charcoal); line-height: 1.1;
  }
  .page-title em { font-style: normal; color: var(--sage); }

  .page-subtitle {
    font-size: 13px; color: var(--muted);
    font-weight: 300; margin-top: 6px;
  }

  .stats-row {
    display: flex; gap: 8px; flex-wrap: wrap;
    align-items: center; padding-top: 4px;
  }

  .stat-pill {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 5px 12px; border-radius: 100px;
    font-size: 12px; font-weight: 500;
  }
  .stat-pill.pending   { background: var(--pending-bg);   border: 1px solid var(--pending-border);   color: var(--pending-color); }
  .stat-pill.confirmed { background: var(--confirmed-bg); border: 1px solid var(--confirmed-border); color: var(--confirmed-color); }
  .stat-pill.cancelled { background: var(--cancelled-bg); border: 1px solid var(--cancelled-border); color: var(--cancelled-color); }
  .stat-dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; flex-shrink: 0; }

  /* ── Alert ── */
  .alert {
    display: flex; align-items: flex-start; gap: 10px;
    border-radius: 10px; padding: 12px 16px;
    font-size: 13px; line-height: 1.5; margin-bottom: 20px;
    background: #fef2f2; border: 1px solid #fecaca;
    color: var(--error); animation: fadeIn .3s ease;
  }
  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: none; }
  }

  /* ── Card ── */
  .card {
    background: var(--card-bg);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    overflow: hidden;
    animation: rise .65s .1s cubic-bezier(.22,.68,0,1.2) both;
  }

  /* ── Table ── */
  table { width: 100%; border-collapse: collapse; }

  thead th {
    padding: 14px 20px;
    text-align: left;
    font-size: 10px; font-weight: 500;
    letter-spacing: 1.4px; text-transform: uppercase;
    color: var(--muted);
    border-bottom: 1.5px solid var(--ivory);
    background: var(--cream);
  }

  tbody tr {
    border-bottom: 1px solid var(--ivory);
    transition: background .15s;
  }
  tbody tr:last-child { border-bottom: none; }
  tbody tr:hover { background: #FAFAF8; }

  td {
    padding: 16px 20px;
    font-size: 13.5px;
    vertical-align: middle;
  }

  /* Dentist cell */
  .dentist-cell { display: flex; align-items: center; gap: 10px; }
  .avatar {
    width: 34px; height: 34px; border-radius: 50%;
    background: var(--ivory);
    border: 1.5px solid rgba(74,124,111,.2);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    font-family: 'Cormorant Garamond', serif;
    font-size: 13px; font-weight: 600;
    color: var(--sage);
  }
  .dentist-name { font-weight: 500; font-size: 13.5px; }

  /* Date cell */
  .date-primary { font-weight: 500; font-size: 13.5px; }
  .date-time {
    font-size: 11.5px; color: var(--muted);
    font-weight: 300; margin-top: 2px;
    display: flex; align-items: center; gap: 4px;
  }
  .date-time svg { flex-shrink: 0; }

  /* Status badge */
  .badge {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 10px; border-radius: 100px;
    font-size: 11px; font-weight: 500; letter-spacing: .3px;
  }
  .badge.pending   { background: var(--pending-bg);   border: 1px solid var(--pending-border);   color: var(--pending-color); }
  .badge.confirmed { background: var(--confirmed-bg); border: 1px solid var(--confirmed-border); color: var(--confirmed-color); }
  .badge.cancelled { background: var(--cancelled-bg); border: 1px solid var(--cancelled-border); color: var(--cancelled-color); }
  .badge-dot { width: 5px; height: 5px; border-radius: 50%; background: currentColor; }

  /* Cancel button */
  .btn-cancel {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 14px; border-radius: 8px;
    font-family: 'DM Sans', sans-serif;
    font-size: 12px; font-weight: 500; letter-spacing: .2px;
    border: 1.5px solid rgba(192,57,43,.25);
    color: var(--error); background: #fef2f2;
    text-decoration: none; cursor: pointer;
    transition: all .2s;
  }
  .btn-cancel:hover {
    background: #fde8e8;
    border-color: rgba(192,57,43,.45);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(192,57,43,.12);
  }
  .btn-cancel svg { width: 11px; height: 11px; }

  .no-action { font-size: 12px; color: var(--muted); font-weight: 300; }

  /* Empty state */
  .empty { padding: 64px 24px; text-align: center; }
  .empty-icon {
    width: 52px; height: 52px; border-radius: 50%;
    background: var(--ivory); border: 1.5px solid rgba(74,124,111,.2);
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 16px; color: var(--sage);
  }
  .empty-title {
    font-family: 'Cormorant Garamond', serif;
    font-size: 24px; font-weight: 400;
    color: var(--charcoal); margin-bottom: 6px;
  }
  .empty-text { font-size: 13px; color: var(--muted); font-weight: 300; }

  /* Modal overlay */
  .overlay {
    display: none; position: fixed; inset: 0;
    background: rgba(43,43,43,.5);
    z-index: 200;
    align-items: center; justify-content: center;
  }
  .overlay.show { display: flex; animation: fadeIn .2s ease; }

  .modal {
    background: var(--card-bg);
    border-radius: var(--radius);
    padding: 36px 32px;
    max-width: 400px; width: 90%;
    box-shadow: 0 32px 80px rgba(0,0,0,.18);
    animation: rise .3s cubic-bezier(.22,.68,0,1.2);
  }
  .modal-icon {
    width: 50px; height: 50px; border-radius: 50%;
    background: #fef2f2; border: 1.5px solid #fecaca;
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 18px; color: var(--error);
  }
  .modal-title {
    font-family: 'Cormorant Garamond', serif;
    font-size: 26px; font-weight: 400;
    color: var(--charcoal); margin-bottom: 8px;
  }
  .modal-text {
    font-size: 13px; color: var(--muted);
    font-weight: 300; line-height: 1.65; margin-bottom: 26px;
  }
  .modal-actions { display: flex; gap: 10px; }

  .btn-keep {
    flex: 1; padding: 12px;
    background: transparent;
    color: var(--muted);
    border: 1.5px solid var(--ivory);
    border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px; font-weight: 500; cursor: pointer;
    transition: all .2s;
  }
  .btn-keep:hover { border-color: var(--sage); color: var(--sage); }

  .btn-confirm-cancel {
    flex: 1; padding: 12px;
    background: linear-gradient(135deg, #c0392b 0%, #922b21 100%);
    color: #fff; border: none; border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px; font-weight: 500; cursor: pointer;
    box-shadow: 0 6px 20px rgba(192,57,43,.3);
    transition: transform .15s, box-shadow .15s;
  }
  .btn-confirm-cancel:hover {
    transform: translateY(-1px);
    box-shadow: 0 10px 28px rgba(192,57,43,.38);
  }

  @media (max-width: 600px) {
    td, th { padding: 12px 14px; }
    .page-title { font-size: 28px; }
  }
</style>
</head>
<body>

<div class="page">

  <!-- Header -->
  <div class="header">
    <div>
      <div class="brand-logo">Denta<span>Care</span></div>
      <div class="page-title">My <em>Appointments</em></div>
      <div class="page-subtitle">Track and manage your upcoming visits, <?php echo htmlspecialchars($_SESSION['username']); ?></div>
    </div>
    <div class="stats-row">
      <?php if ($counts['confirmed']): ?>
        <span class="stat-pill confirmed"><span class="stat-dot"></span><?php echo $counts['confirmed']; ?> confirmed</span>
      <?php endif; ?>
      <?php if ($counts['pending']): ?>
        <span class="stat-pill pending"><span class="stat-dot"></span><?php echo $counts['pending']; ?> pending</span>
      <?php endif; ?>
      <?php if ($counts['cancelled']): ?>
        <span class="stat-pill cancelled"><span class="stat-dot"></span><?php echo $counts['cancelled']; ?> cancelled</span>
      <?php endif; ?>
    </div>
  </div>

  <!-- Error alert (24h restriction) -->
  <?php if ($cancel_error): ?>
    <div class="alert">
      <svg viewBox="0 0 16 16" fill="none" width="15" height="15">
        <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/>
        <path d="M5.5 5.5l5 5M10.5 5.5l-5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
      </svg>
      <span><?php echo htmlspecialchars($cancel_error); ?></span>
    </div>
  <?php endif; ?>

  <!-- Appointments card -->
  <div class="card">
    <table>
      <thead>
        <tr>
          <th>Dentist</th>
          <th>Date &amp; Time</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($appointments)): ?>
          <tr>
            <td colspan="4">
              <div class="empty">
                <div class="empty-icon">
                  <svg viewBox="0 0 24 24" fill="none" width="24" height="24">
                    <rect x="3" y="4" width="18" height="17" rx="3" stroke="currentColor" stroke-width="1.6"/>
                    <path d="M8 2v4M16 2v4M3 10h18" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                  </svg>
                </div>
                <div class="empty-title">No appointments yet</div>
                <div class="empty-text">Your upcoming visits will appear here once booked.</div>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($appointments as $a):
            $canCancel = ($a['state'] === 'pending' || $a['state'] === 'confirmed');
            $apptTs    = strtotime($a['appointment_date'] . ' ' . $a['appointment_time']);
            $diffHours = ($apptTs - time()) / 3600;
            $initials  = strtoupper(substr($a['dentist_username'], 0, 2));
            $dateFormatted = date('D, M j Y', strtotime($a['appointment_date']));
          ?>
          <tr>
            <!-- Dentist -->
            <td>
              <div class="dentist-cell">
                <div class="avatar"><?php echo htmlspecialchars($initials); ?></div>
                <div class="dentist-name"><?php echo htmlspecialchars($a['dentist_username']); ?></div>
              </div>
            </td>

            <!-- Date & time -->
            <td>
              <div class="date-primary"><?php echo htmlspecialchars($dateFormatted); ?></div>
              <div class="date-time">
                <svg viewBox="0 0 12 12" fill="none" width="11" height="11">
                  <circle cx="6" cy="6" r="5" stroke="currentColor" stroke-width="1.2"/>
                  <path d="M6 3.5V6l1.5 1.5" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>
                </svg>
                <?php echo htmlspecialchars($a['appointment_time']); ?>
              </div>
            </td>

            <!-- Status -->
            <td>
              <span class="badge <?php echo htmlspecialchars($a['state']); ?>">
                <span class="badge-dot"></span>
                <?php echo ucfirst(htmlspecialchars($a['state'])); ?>
              </span>
            </td>

            <!-- Action -->
            <td>
              <?php if ($canCancel): ?>
                <a href="?cancel_id=<?php echo (int)$a['id']; ?>"
                   class="btn-cancel"
                   onclick="return confirmCancel(event, <?php echo (int)$a['id']; ?>, '<?php echo htmlspecialchars($a['dentist_username']); ?>', '<?php echo htmlspecialchars($dateFormatted); ?>', '<?php echo htmlspecialchars($a['appointment_time']); ?>', <?php echo ($diffHours < 24) ? 'true' : 'false'; ?>)">
                  <svg viewBox="0 0 12 12" fill="none">
                    <path d="M2 2l8 8M10 2l-8 8" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                  </svg>
                  Cancel
                </a>
              <?php else: ?>
                <span class="no-action">—</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

</div><!-- /.page -->

<!-- Cancel confirmation modal -->
<div class="overlay" id="modal">
  <div class="modal">
    <div class="modal-icon">
      <svg viewBox="0 0 20 20" fill="none" width="20" height="20">
        <circle cx="10" cy="10" r="8" stroke="currentColor" stroke-width="1.5"/>
        <path d="M10 7v4M10 13v.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
      </svg>
    </div>
    <div class="modal-title">Cancel appointment?</div>
    <div class="modal-text" id="modal-desc">This appointment will be marked as cancelled. This action cannot be undone.</div>
    <div class="modal-actions">
      <button class="btn-keep" onclick="closeModal()">Keep it</button>
      <a id="modal-confirm-link" href="#" class="btn-confirm-cancel">Yes, cancel</a>
    </div>
  </div>
</div>

<script>
function confirmCancel(e, id, dentist, date, time, tooSoon) {
  e.preventDefault();
  if (tooSoon) {
    // The PHP will handle the error, but we can still block client-side
    alert('You cannot cancel an appointment less than 24 hours before the scheduled time.');
    return false;
  }
  document.getElementById('modal-desc').textContent =
    'Cancel your appointment with ' + dentist + ' on ' + date + ' at ' + time + '? This cannot be undone.';
  document.getElementById('modal-confirm-link').href = '?cancel_id=' + id;
  document.getElementById('modal').classList.add('show');
  return false;
}

function closeModal() {
  document.getElementById('modal').classList.remove('show');
}

document.getElementById('modal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>

</body>
</html>