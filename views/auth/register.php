<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require '../../config/Database.php';

$role = $_GET['role'] ?? 'patient';
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $db = (new Database())->connect();

    $checkEmail = $db->prepare("SELECT * FROM users WHERE email=?");
    $checkEmail->execute([$email]);
    if($checkEmail->rowCount() > 0){
        $message = "Email already registered.";
        $messageType = 'error';
    } else {
        if($role === 'admin'){
            $checkAdmin = $db->prepare("SELECT * FROM users WHERE role='admin'");
            $checkAdmin->execute();
            if($checkAdmin->rowCount() > 0){
                $message = "Admin account already exists. Only one admin allowed.";
                $messageType = 'error';
            } else {
                $stmt = $db->prepare("INSERT INTO users (email, username, password, role) VALUES (?, ?, ?, ?)");
                try {
                    $stmt->execute([$email, $username, $password, $role]);
                    $message = "Admin account created successfully!";
                    $messageType = 'success';
                } catch(PDOException $e) {
                    $message = "Error: " . $e->getMessage();
                    $messageType = 'error';
                }
            }
        } else {
            $stmt = $db->prepare("INSERT INTO users (email, username, password, role) VALUES (?, ?, ?, ?)");
            try {
                $stmt->execute([$email, $username, $password, $role]);
                $message = "Account created successfully! Welcome aboard.";
                $messageType = 'success';
            } catch(PDOException $e) {
                $message = "Error: " . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}

$roleLabel = ucfirst($role);
$roleIcons = [
    'patient'  => '🦷',
    'dentist'  => '🩺',
    'admin'    => '🔑',
];
$icon = $roleIcons[$role] ?? '🦷';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — DentaCare Clinic</title>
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
    --success: #2E7D5E;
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

  /* Decorative background blobs */
  body::before {
    content: '';
    position: fixed;
    inset: 0;
    background:
      radial-gradient(ellipse 600px 500px at 10% 15%, rgba(74,124,111,.08) 0%, transparent 70%),
      radial-gradient(ellipse 500px 400px at 90% 80%, rgba(184,154,90,.07) 0%, transparent 70%);
    pointer-events: none;
  }

  /* Tooth SVG watermark */
  .watermark {
    position: fixed;
    right: -60px;
    bottom: -60px;
    width: 340px;
    opacity: .05;
    pointer-events: none;
    transform: rotate(-12deg);
  }

  /* ── Layout ── */
  .page-wrap {
    display: grid;
    grid-template-columns: 1fr 480px;
    gap: 0;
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

  .brand {
    position: relative;
    z-index: 1;
  }
  .brand-logo {
    font-family: 'Cormorant Garamond', serif;
    font-size: 28px;
    font-weight: 600;
    letter-spacing: .5px;
    color: #fff;
  }
  .brand-logo span { color: var(--gold); }
  .brand-tagline {
    font-size: 12px;
    font-weight: 300;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: rgba(255,255,255,.55);
    margin-top: 4px;
  }

  .panel-copy { position: relative; z-index: 1; }

  .panel-copy h1 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 40px;
    font-weight: 300;
    line-height: 1.15;
    color: #fff;
    margin-bottom: 16px;
  }
  .panel-copy h1 em {
    font-style: normal;
    color: var(--gold);
  }
  .panel-copy p {
    font-size: 14px;
    font-weight: 300;
    line-height: 1.7;
    color: rgba(255,255,255,.65);
    max-width: 300px;
  }

  .panel-features {
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    gap: 12px;
  }
  .feature-item {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 13px;
    color: rgba(255,255,255,.75);
    font-weight: 300;
  }
  .feature-dot {
    width: 6px; height: 6px;
    border-radius: 50%;
    background: var(--gold);
    flex-shrink: 0;
  }

  /* ── Right panel (form) ── */
  .panel-right {
    background: var(--card-bg);
    padding: 52px 48px;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }

  .form-header {
    margin-bottom: 32px;
  }
  .role-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: var(--ivory);
    border: 1px solid rgba(74,124,111,.2);
    border-radius: 100px;
    padding: 5px 14px;
    font-size: 11px;
    font-weight: 500;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: var(--sage);
    margin-bottom: 14px;
  }
  .form-title {
    font-family: 'Cormorant Garamond', serif;
    font-size: 32px;
    font-weight: 400;
    color: var(--charcoal);
    line-height: 1.2;
    margin-bottom: 6px;
  }
  .form-subtitle {
    font-size: 13px;
    color: var(--muted);
    font-weight: 300;
  }

  /* Alert */
  .alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    border-radius: 10px;
    padding: 12px 16px;
    font-size: 13px;
    line-height: 1.5;
    margin-bottom: 24px;
    animation: fadeIn .3s ease;
  }
  @keyframes fadeIn { from { opacity:0; transform: translateY(-6px); } to { opacity:1; transform:none; } }

  .alert.error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: var(--error);
  }
  .alert.success {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: var(--success);
  }
  .alert-icon { font-size: 16px; flex-shrink: 0; margin-top: 1px; }

  /* Fields */
  .field { margin-bottom: 20px; }

  label {
    display: block;
    font-size: 11px;
    font-weight: 500;
    letter-spacing: 1.2px;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 7px;
  }

  .input-wrap { position: relative; }

  .input-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--sage-lt);
    font-size: 15px;
    pointer-events: none;
  }

  input[type="email"],
  input[type="text"],
  input[type="password"] {
    width: 100%;
    padding: 12px 14px 12px 40px;
    border: 1.5px solid var(--ivory);
    border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    font-weight: 400;
    color: var(--charcoal);
    background: #FAFAF8;
    outline: none;
    transition: border-color .2s, box-shadow .2s, background .2s;
  }

  input:focus {
    border-color: var(--sage);
    background: #fff;
    box-shadow: 0 0 0 3px rgba(74,124,111,.1);
  }
  input::placeholder { color: #C8C0B4; }

  /* Password toggle */
  .toggle-pw {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    color: var(--muted);
    font-size: 14px;
    padding: 0;
    line-height: 1;
    transition: color .2s;
  }
  .toggle-pw:hover { color: var(--sage); }

  /* Submit button */
  .btn-submit {
    width: 100%;
    padding: 14px;
    background: linear-gradient(135deg, var(--sage) 0%, #2d5e52 100%);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    font-weight: 500;
    letter-spacing: .4px;
    cursor: pointer;
    margin-top: 8px;
    position: relative;
    overflow: hidden;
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
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(255,255,255,.12) 0%, transparent 60%);
  }

  .divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 22px 0;
    color: var(--ivory);
    font-size: 12px;
    color: var(--muted);
  }
  .divider::before, .divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--ivory);
  }

  .login-link {
    text-align: center;
    font-size: 13px;
    color: var(--muted);
  }
  .login-link a {
    color: var(--sage);
    text-decoration: none;
    font-weight: 500;
    transition: color .2s;
  }
  .login-link a:hover { color: #2d5e52; text-decoration: underline; }

  /* Responsive */
  @media (max-width: 720px) {
    .page-wrap { grid-template-columns: 1fr; max-width: 440px; }
    .panel-left { display: none; }
    .panel-right { padding: 40px 32px; }
  }
</style>
</head>
<body>

<!-- Tooth watermark SVG -->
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
      <h1>Your smile<br>is our <em>art.</em></h1>
      <p>Join our clinic platform and experience world-class dental care management — seamless, secure, and always personal.</p>
    </div>

    <div class="panel-features">
      <div class="feature-item"><span class="feature-dot"></span> Online appointment scheduling</div>
      <div class="feature-item"><span class="feature-dot"></span> Secure patient records</div>
      <div class="feature-item"><span class="feature-dot"></span> Direct dentist communication</div>
      <div class="feature-item"><span class="feature-dot"></span> Treatment history & reports</div>
    </div>
  </div>

  <!-- Right panel -->
  <div class="panel-right">
    <div class="form-header">
      <div class="role-badge"><?php echo $icon; ?> <?php echo $roleLabel; ?></div>
      <div class="form-title">Create Account</div>
      <div class="form-subtitle">Fill in your details to get started.</div>
    </div>

    <?php if ($message): ?>
      <div class="alert <?php echo $messageType; ?>">
        <span class="alert-icon"><?php echo $messageType === 'success' ? '✓' : '✕'; ?></span>
        <span><?php echo htmlspecialchars($message); ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">

      <div class="field">
        <label for="email">Email Address</label>
        <div class="input-wrap">
          <span class="input-icon">✉</span>
          <input type="email" id="email" name="email" placeholder="you@example.com" required>
        </div>
      </div>

      <div class="field">
        <label for="username">Username</label>
        <div class="input-wrap">
          <span class="input-icon">◎</span>
          <input type="text" id="username" name="username" placeholder="Choose a username" required>
        </div>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="input-wrap">
          <span class="input-icon">⚿</span>
          <input type="password" id="password" name="password" placeholder="Min. 8 characters" required>
          <button type="button" class="toggle-pw" onclick="togglePw()" aria-label="Show/hide password">👁</button>
        </div>
      </div>

      <button type="submit" class="btn-submit">Create Account</button>

    </form>

    <div class="divider">or</div>

    <div class="login-link">
      Already have an account?
      <a href="login.php?role=<?php echo htmlspecialchars($role); ?>">Sign in here</a>
    </div>
  </div>

</div>

<script>
function togglePw() {
  const pw = document.getElementById('password');
  pw.type = pw.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>