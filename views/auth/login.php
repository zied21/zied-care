<?php
session_start();
require '../../config/Database.php';

$role = $_GET['role'] ?? 'patient';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = $_POST['email'];
    $password = $_POST['password'];

    $db   = (new Database())->connect();
    $stmt = $db->prepare("SELECT * FROM users WHERE email=? AND role=?");
    $stmt->execute([$email, $role]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['username'] = $user['username']; // 🔥 هاذي الجديدة

session_regenerate_id(true); // 🔒 أمان
        header("Location: ../../dashboard/{$role}_dashboard.php");
        exit;
    } else {
        $error = "Invalid email or password. Please try again.";
    }
}

$roleLabel = ucfirst($role);

$roleData = [
    'patient' => [
        'icon'     => '<svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="14" cy="9" r="5" stroke="currentColor" stroke-width="1.8"/><path d="M4 24c0-5.5 4.5-9 10-9s10 3.5 10 9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
        'panel_h'  => 'Your smile<br>is our <em>priority.</em>',
        'panel_p'  => 'Access your appointments, treatment history, and communicate directly with your dental care team.',
        'features' => ['View upcoming appointments', 'Track treatment progress', 'Secure health records', 'Message your dentist'],
    ],
    'dentist' => [
        'icon'     => '<svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M14 4C9 4 5 7.5 5 12c0 3 1 5.5 2 8 .8 2.5 2 5.5 4 5.5 1.2 0 2-1.5 2.5-3L14 21l.5 1.5C15 24 15.8 25.5 17 25.5c2 0 3.2-3 4-5.5 1-2.5 2-5 2-8 0-4.5-4-8-9-8z" stroke="currentColor" stroke-width="1.8"/><path d="M10 12h8M14 8v8" stroke="#C4A862" stroke-width="1.6" stroke-linecap="round"/></svg>',
        'panel_h'  => 'Welcome back,<br><em>Doctor.</em>',
        'panel_p'  => 'Manage your patient list, review upcoming procedures, and keep your clinical workflow seamless.',
        'features' => ['Patient management', 'Appointment scheduling', 'Treatment planning', 'Clinical notes & records'],
    ],
    'admin'   => [
        'icon'     => '<svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="4" y="7" width="20" height="16" rx="3" stroke="currentColor" stroke-width="1.8"/><path d="M9 7V6a5 5 0 0110 0v1" stroke="currentColor" stroke-width="1.8"/><circle cx="14" cy="15" r="2.5" stroke="#C4A862" stroke-width="1.6"/><path d="M14 17.5V20" stroke="#C4A862" stroke-width="1.6" stroke-linecap="round"/></svg>',
        'panel_h'  => 'System<br><em>Control.</em>',
        'panel_p'  => 'Full visibility over clinic operations — users, appointments, billing, and performance analytics at your fingertips.',
        'features' => ['User & role management', 'Clinic-wide analytics', 'Billing & invoicing', 'System configuration'],
    ],
];

$rd = $roleData[$role] ?? $roleData['patient'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In — DentaCare Pro</title>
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
    overflow: hidden;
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
    grid-template-columns: 1fr 480px;
    width: min(960px, 95vw);
    min-height: 580px;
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
    justify-content: center;
  }

  /* Role icon circle */
  .role-icon-wrap {
    width: 54px; height: 54px;
    border-radius: 50%;
    background: var(--ivory);
    border: 1.5px solid rgba(74,124,111,.2);
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 18px;
    color: var(--sage);
    transition: background .3s;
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
    font-weight: 300; margin-bottom: 32px;
  }

  /* Alert */
  .alert {
    display: flex; align-items: flex-start; gap: 10px;
    border-radius: 10px; padding: 12px 16px;
    font-size: 13px; line-height: 1.5; margin-bottom: 24px;
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: var(--error);
    animation: fadeIn .3s ease;
  }
  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: none; }
  }
  .alert-icon { font-size: 15px; flex-shrink: 0; margin-top: 1px; }

  /* Fields */
  .field { margin-bottom: 20px; }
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

  input[type="email"],
  input[type="password"],
  input[type="text"] {
    width: 100%;
    padding: 12px 14px 12px 42px;
    border: 1.5px solid var(--ivory);
    border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px; font-weight: 400;
    color: var(--charcoal); background: #FAFAF8;
    outline: none;
    transition: border-color .2s, box-shadow .2s, background .2s;
  }
  input:focus {
    border-color: var(--sage);
    background: #fff;
    box-shadow: 0 0 0 3px rgba(74,124,111,.1);
  }
  input::placeholder { color: #C8C0B4; }

  .toggle-pw {
    position: absolute; right: 14px; top: 50%;
    transform: translateY(-50%);
    background: none; border: none; cursor: pointer;
    color: var(--muted); padding: 0; line-height: 1;
    transition: color .2s; display: flex; align-items: center;
  }
  .toggle-pw:hover { color: var(--sage); }
  .toggle-pw svg { width: 16px; height: 16px; }

  /* Remember + forgot row */
  .row-remember {
    display: flex; align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
  }
  .check-label {
    display: flex; align-items: center; gap: 8px;
    font-size: 13px; color: var(--muted); cursor: pointer;
    text-transform: none; letter-spacing: 0; font-weight: 400;
    margin-bottom: 0;
  }
  .check-label input[type="checkbox"] {
    width: 15px; height: 15px; padding: 0;
    accent-color: var(--sage);
    border-radius: 4px;
  }
  .forgot-link {
    font-size: 13px; color: var(--sage);
    text-decoration: none; font-weight: 500;
    transition: color .2s;
  }
  .forgot-link:hover { color: #2d5e52; text-decoration: underline; }

  /* Submit */
  .btn-submit {
    width: 100%; padding: 14px;
    background: linear-gradient(135deg, var(--sage) 0%, #2d5e52 100%);
    color: #fff; border: none; border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px; font-weight: 500; letter-spacing: .4px;
    cursor: pointer; margin-top: 18px;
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

  .divider {
    display: flex; align-items: center; gap: 12px;
    margin: 22px 0;
    font-size: 12px; color: var(--muted);
  }
  .divider::before, .divider::after {
    content: ''; flex: 1; height: 1px; background: var(--ivory);
  }

  .register-link {
    text-align: center; font-size: 13px; color: var(--muted);
  }
  .register-link a {
    color: var(--sage); text-decoration: none;
    font-weight: 500; transition: color .2s;
  }
  .register-link a:hover { color: #2d5e52; text-decoration: underline; }

  /* Role switcher */
  .role-switcher {
    display: flex; justify-content: center; gap: 8px;
    margin-top: 20px; padding-top: 20px;
    border-top: 1px solid var(--ivory);
  }
  .role-pill {
    padding: 5px 14px;
    border-radius: 100px;
    font-size: 11px; font-weight: 500;
    letter-spacing: 1px; text-transform: uppercase;
    text-decoration: none;
    border: 1.5px solid var(--ivory);
    color: var(--muted);
    transition: all .2s;
  }
  .role-pill:hover {
    border-color: var(--sage); color: var(--sage);
    background: rgba(74,124,111,.05);
  }
  .role-pill.active {
    background: var(--sage); color: #fff;
    border-color: var(--sage);
  }

  @media (max-width: 720px) {
    .page-wrap { grid-template-columns: 1fr; max-width: 440px; }
    .panel-left { display: none; }
    .panel-right { padding: 40px 28px; }
  }
</style>
</head>
<body>

<!-- Tooth watermark -->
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
      <h1><?php echo $rd['panel_h']; ?></h1>
      <p><?php echo $rd['panel_p']; ?></p>
    </div>

    <div class="panel-features">
      <?php foreach($rd['features'] as $f): ?>
        <div class="feature-item"><span class="feature-dot"></span> <?php echo $f; ?></div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Right panel -->
  <div class="panel-right">

    <div class="role-icon-wrap">
      <?php echo $rd['icon']; ?>
    </div>

    <div class="role-badge"><?php echo $roleLabel; ?> Portal</div>
    <div class="form-title">Welcome back</div>
    <div class="form-subtitle">Sign in to your <?php echo $roleLabel; ?> account to continue.</div>

    <?php if ($error): ?>
      <div class="alert">
        <span class="alert-icon">
          <!-- X icon -->
          <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" width="15" height="15">
            <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/>
            <path d="M5.5 5.5l5 5M10.5 5.5l-5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
        </span>
        <span><?php echo htmlspecialchars($error); ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">

      <div class="field">
        <label for="email">Email Address</label>
        <div class="input-wrap">
          <span class="input-icon">
            <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect x="1" y="3" width="14" height="10" rx="2" stroke="currentColor" stroke-width="1.4"/>
              <path d="M1 5l7 5 7-5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
            </svg>
          </span>
          <input type="email" id="email" name="email" placeholder="you@example.com" required
                 value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="input-wrap">
          <span class="input-icon">
            <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect x="3" y="7" width="10" height="7" rx="2" stroke="currentColor" stroke-width="1.4"/>
              <path d="M5 7V5a3 3 0 016 0v2" stroke="currentColor" stroke-width="1.4"/>
            </svg>
          </span>
          <input type="password" id="password" name="password" placeholder="Enter your password" required>
          <button type="button" class="toggle-pw" onclick="togglePw()" aria-label="Show/hide password">
            <svg id="eye-icon" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.4"/>
              <circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.4"/>
            </svg>
          </button>
        </div>
      </div>

      <div class="row-remember">
        <label class="check-label">
          <input type="checkbox" name="remember"> Remember me
        </label>
        <a href="forgot_password.php?role=<?php echo htmlspecialchars($role); ?>" class="forgot-link">Forgot password?</a>
      </div>

      <button type="submit" class="btn-submit">Sign In</button>

    </form>

    <div class="divider">or</div>

    <div class="register-link">
      Don't have an account?
      <a href="register.php?role=<?php echo htmlspecialchars($role); ?>">Create one here</a>
    </div>

    <!-- Role switcher -->
    <div class="role-switcher">
      <a href="?role=patient" class="role-pill <?php echo $role === 'patient' ? 'active' : ''; ?>">Patient</a>
      <a href="?role=dentist" class="role-pill <?php echo $role === 'dentist' ? 'active' : ''; ?>">Dentist</a>
      <a href="?role=admin"   class="role-pill <?php echo $role === 'admin'   ? 'active' : ''; ?>">Admin</a>
    </div>

  </div>
</div>

<script>
function togglePw() {
  const pw   = document.getElementById('password');
  const icon = document.getElementById('eye-icon');
  const show = pw.type === 'password';
  pw.type = show ? 'text' : 'password';
  icon.innerHTML = show
    ? '<path d="M2 2l12 12M6.5 6.7A3 3 0 0111.2 9M4.5 4.6C2.6 6 1 8 1 8s2.5 5 7 5c1.4 0 2.7-.4 3.8-1M6 8a2 2 0 004 0" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>'
    : '<path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.4"/><circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.4"/>';
}
</script>

</body>
</html>