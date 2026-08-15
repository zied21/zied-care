<?php
session_start();
require '../../config/Database.php';

$db = (new Database())->connect();
$message = '';
$messageType = '';
$showPasswordForm = false;

if (isset($_POST['send_code']) || isset($_POST['resend_code'])) {
    $input = trim($_POST['input']);

    $stmt = $db->prepare("SELECT * FROM users WHERE email=? OR username=?");
    $stmt->execute([$input, $input]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $message = "Account not found. Please check your email or username.";
        $messageType = 'error';
    } else {
        $db->prepare("DELETE FROM verification_codes WHERE user_id=?")->execute([$user['id']]);
        $code    = rand(100000, 999999);
        $expires = date("Y-m-d H:i:s", strtotime("+30 seconds"));
        $db->prepare("INSERT INTO verification_codes (user_id, code, expires_at) VALUES (?, ?, ?)")
           ->execute([$user['id'], $code, $expires]);
        $_SESSION['reset_user_id'] = $user['id'];
        $_SESSION['reset_code']    = $code;
        $_SESSION['reset_time']    = time();
        $message     = isset($_POST['resend_code']) ? "A new code has been sent." : "Verification code sent.";
        $messageType = 'success';
    }
}

if (isset($_POST['verify_code'])) {
    $code    = $_POST['code'];
    $user_id = $_SESSION['reset_user_id'] ?? null;
    $stmt    = $db->prepare("SELECT * FROM verification_codes WHERE user_id=? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$user_id]);
    $lastCode = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$lastCode) {
        $message = "No code found. Please request a new one."; $messageType = 'error';
    } elseif ($lastCode['code'] != $code) {
        $message = "Wrong code. Please try again."; $messageType = 'error';
    } elseif (strtotime($lastCode['expires_at']) < time()) {
        $message = "Code expired. Please request a new one."; $messageType = 'error';
    } else {
        $showPasswordForm = true;
        $message = "Code verified! Set your new password below."; $messageType = 'success';
    }
}

if (isset($_POST['save_password'])) {
    $db->prepare("UPDATE users SET password=? WHERE id=?")
       ->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $_SESSION['reset_user_id']]);
    session_destroy();
    $message = "Password updated! You can now sign in."; $messageType = 'success';
}

$activeStep = 1;
if (isset($_SESSION['reset_time']))  $activeStep = 2;
if ($showPasswordForm)               $activeStep = 3;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password — DentaCare Pro</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  :root{--cream:#F9F5EF;--ivory:#EFE8DC;--sage:#4A7C6F;--sage-lt:#6FA898;--gold:#B89A5A;--charcoal:#2B2B2B;--muted:#7A7065;--error:#C0392B;--success:#2d6a4f;--card-bg:#FFFFFF;--radius:18px;--shadow:0 20px 60px rgba(75,124,111,.12),0 4px 16px rgba(0,0,0,.06)}
  *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
  body{min-height:100vh;background:var(--cream);display:flex;align-items:center;justify-content:center;font-family:'DM Sans',sans-serif;color:var(--charcoal);position:relative;overflow-y:auto;}
  body::before{content:'';position:fixed;inset:0;background:radial-gradient(ellipse 600px 500px at 10% 15%,rgba(74,124,111,.08) 0%,transparent 70%),radial-gradient(ellipse 500px 400px at 90% 80%,rgba(184,154,90,.07) 0%,transparent 70%);pointer-events:none}
  .watermark{position:fixed;right:-60px;bottom:-60px;width:340px;opacity:.05;pointer-events:none;transform:rotate(-12deg);color:var(--sage)}
  .page-wrap{display:grid;grid-template-columns:1fr 480px;width:min(960px,95vw);min-height:580px;box-shadow:var(--shadow);border-radius:var(--radius);overflow:hidden;position:relative;z-index:1;animation:rise .65s cubic-bezier(.22,.68,0,1.2) both}
  @keyframes rise{from{opacity:0;transform:translateY(28px) scale(.97)}to{opacity:1;transform:none}}
  .panel-left{background:linear-gradient(155deg,var(--sage) 0%,#2d5e52 100%);padding:56px 48px;display:flex;flex-direction:column;justify-content:space-between;position:relative;overflow:hidden;color:#fff}
  .panel-left::before{content:'';position:absolute;top:-80px;right:-80px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,.06)}
  .panel-left::after{content:'';position:absolute;bottom:-60px;left:-60px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,.04)}
  .brand{position:relative;z-index:1}
  .brand-logo{font-family:'Cormorant Garamond',serif;font-size:28px;font-weight:600;letter-spacing:.5px;color:#fff}
  .brand-logo span{color:var(--gold)}
  .brand-tagline{font-size:12px;font-weight:300;letter-spacing:2px;text-transform:uppercase;color:rgba(255,255,255,.55);margin-top:4px}
  .panel-copy{position:relative;z-index:1}
  .panel-copy h1{font-family:'Cormorant Garamond',serif;font-size:40px;font-weight:300;line-height:1.15;color:#fff;margin-bottom:16px}
  .panel-copy h1 em{font-style:normal;color:var(--gold)}
  .panel-copy p{font-size:14px;font-weight:300;line-height:1.7;color:rgba(255,255,255,.65);max-width:300px}
  .panel-steps{position:relative;z-index:1;display:flex;flex-direction:column;gap:16px}
  .step-item{display:flex;align-items:flex-start;gap:14px}
  .step-num{width:26px;height:26px;border-radius:50%;background:rgba(255,255,255,.1);border:1.5px solid rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:11px;font-family:'Cormorant Garamond',serif;color:rgba(255,255,255,.5);flex-shrink:0}
  .step-num.active{background:var(--gold);border-color:var(--gold);color:#fff}
  .step-num.done{background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.3);color:#fff}
  .step-label{font-size:13px;color:rgba(255,255,255,.85)}
  .step-label.inactive{color:rgba(255,255,255,.4)}
  .step-desc{font-size:12px;font-weight:300;color:rgba(255,255,255,.4);margin-top:2px}
  .panel-right{background:var(--card-bg);padding:52px 48px;display:flex;flex-direction:column;justify-content:center}
  .role-icon-wrap{width:54px;height:54px;border-radius:50%;background:var(--ivory);border:1.5px solid rgba(74,124,111,.2);display:flex;align-items:center;justify-content:center;margin-bottom:18px;color:var(--sage)}
  .role-badge{display:inline-flex;align-items:center;background:var(--ivory);border:1px solid rgba(74,124,111,.2);border-radius:100px;padding:5px 14px;font-size:11px;font-weight:500;letter-spacing:1.5px;text-transform:uppercase;color:var(--sage);margin-bottom:14px}
  .form-title{font-family:'Cormorant Garamond',serif;font-size:32px;font-weight:400;color:var(--charcoal);line-height:1.2;margin-bottom:6px}
  .form-subtitle{font-size:13px;color:var(--muted);font-weight:300;margin-bottom:28px;line-height:1.6}
  .alert{display:flex;align-items:flex-start;gap:10px;border-radius:10px;padding:12px 16px;font-size:13px;line-height:1.5;margin-bottom:22px;animation:fadeIn .3s ease}
  .alert.error{background:#fef2f2;border:1px solid #fecaca;color:var(--error)}
  .alert.success{background:#f0fdf4;border:1px solid #bbf7d0;color:var(--success)}
  @keyframes fadeIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}
  .code-badge{display:flex;align-items:center;gap:12px;background:var(--ivory);border:1.5px solid rgba(184,154,90,.35);border-radius:10px;padding:12px 16px;margin-top:16px}
  .code-lbl{font-size:10px;font-weight:500;letter-spacing:1.2px;text-transform:uppercase;color:var(--muted)}
  .code-val{font-family:'Cormorant Garamond',serif;font-size:28px;font-weight:600;letter-spacing:6px;color:var(--charcoal)}
  .field{margin-bottom:20px}
  label{display:block;font-size:11px;font-weight:500;letter-spacing:1.2px;text-transform:uppercase;color:var(--muted);margin-bottom:7px}
  .input-wrap{position:relative}
  .input-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--sage-lt);pointer-events:none;display:flex;align-items:center}
  input[type="email"],input[type="password"],input[type="text"]{width:100%;padding:12px 14px 12px 42px;border:1.5px solid var(--ivory);border-radius:10px;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--charcoal);background:#FAFAF8;outline:none;transition:border-color .2s,box-shadow .2s,background .2s}
  input:focus{border-color:var(--sage);background:#fff;box-shadow:0 0 0 3px rgba(74,124,111,.1)}
  input::placeholder{color:#C8C0B4}
  input[name="code"]{font-family:'Cormorant Garamond',serif;font-size:22px;font-weight:500;letter-spacing:8px}
  .toggle-pw{position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);padding:0;display:flex;align-items:center;transition:color .2s}
  .toggle-pw:hover{color:var(--sage)}
  .strength-row{display:flex;gap:4px;margin-top:8px}
  .s-seg{flex:1;height:3px;border-radius:100px;background:var(--ivory);transition:background .25s}
  .strength-label{font-size:11.5px;color:var(--muted);margin-top:4px;min-height:16px}
  .timer-bar{height:3px;background:var(--ivory);border-radius:100px;overflow:hidden;margin-top:10px}
  .timer-fill{height:100%;width:100%;background:linear-gradient(90deg,var(--sage),var(--gold));border-radius:100px;transition:width 1s linear}
  .timer-txt{font-size:12px;color:var(--muted);margin-top:6px;display:flex;align-items:center;gap:6px;min-height:18px}
  .timer-dot{width:6px;height:6px;border-radius:50%;background:var(--sage);flex-shrink:0;animation:blink 1s infinite}
  @keyframes blink{0%,100%{opacity:1}50%{opacity:.3}}
  .btn-submit{width:100%;padding:14px;background:linear-gradient(135deg,var(--sage) 0%,#2d5e52 100%);color:#fff;border:none;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;letter-spacing:.4px;cursor:pointer;margin-top:4px;position:relative;overflow:hidden;transition:transform .15s,box-shadow .15s;box-shadow:0 6px 20px rgba(74,124,111,.3);display:block;text-align:center;text-decoration:none}
  .btn-submit:hover{transform:translateY(-1px);box-shadow:0 10px 28px rgba(74,124,111,.38)}
  .btn-submit:active{transform:none}
  .btn-submit::after{content:'';position:absolute;inset:0;background:linear-gradient(135deg,rgba(255,255,255,.12) 0%,transparent 60%)}
  .btn-ghost{width:100%;padding:12px;background:transparent;color:var(--sage);border:1.5px solid rgba(74,124,111,.3);border-radius:10px;font-family:'DM Sans',sans-serif;font-size:13px;font-weight:500;cursor:pointer;margin-top:10px;transition:all .2s}
  .btn-ghost:hover{background:rgba(74,124,111,.05);border-color:var(--sage)}
  .sep{border:none;border-top:1px solid var(--ivory);margin:24px 0}
  .sec-label{font-size:11px;font-weight:500;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted);margin-bottom:16px}
  .back-link{display:inline-flex;align-items:center;gap:6px;font-size:13px;color:var(--sage);text-decoration:none;font-weight:500;margin-top:20px;padding-top:20px;border-top:1px solid var(--ivory);width:100%;transition:color .2s}
  .back-link:hover{color:#2d5e52}
  .success-wrap{text-align:center;padding:16px 0}
  .success-icon{width:60px;height:60px;border-radius:50%;background:#f0fdf4;border:1.5px solid #bbf7d0;display:flex;align-items:center;justify-content:center;margin:0 auto 18px;color:var(--success)}
  .success-title{font-family:'Cormorant Garamond',serif;font-size:30px;font-weight:400;color:var(--charcoal);margin-bottom:8px}
  .success-text{font-size:13px;color:var(--muted);font-weight:300;line-height:1.65;margin-bottom:28px}
  @media(max-width:720px){.page-wrap{grid-template-columns:1fr;max-width:440px}.panel-left{display:none}.panel-right{padding:40px 28px}}
</style>
</head>
<body>

<svg class="watermark" viewBox="0 0 200 220" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M100 10 C60 10, 20 40, 20 80 C20 110, 30 130, 40 155 C50 180, 55 210, 70 210 C80 210, 85 195, 90 175 C95 155, 100 145, 100 145 C100 145, 105 155, 110 175 C115 195, 120 210, 130 210 C145 210, 150 180, 160 155 C170 130, 180 110, 180 80 C180 40, 140 10, 100 10Z" fill="currentColor"/>
</svg>

<div class="page-wrap">
  <div class="panel-left">
    <div class="brand">
      <div class="brand-logo">Denta<span>Care</span></div>
      <div class="brand-tagline">Premium Dental Clinic</div>
    </div>
    <div class="panel-copy">
      <h1>Reset your<br><em>password.</em></h1>
      <p>Follow the steps to securely verify your identity and set a new password for your account.</p>
    </div>
    <div class="panel-steps">
      <?php
      $steps = [
        ['Enter your email',  'Provide your account email or username'],
        ['Verify the code',   'Enter the 6-digit code sent to you'],
        ['Set new password',  'Choose a strong, secure password'],
      ];
      foreach ($steps as $i => $s):
        $n   = $i + 1;
        $cls = $n < $activeStep ? 'done' : ($n === $activeStep ? 'active' : '');
        $lbl = $n === $activeStep ? '' : ' inactive';
      ?>
      <div class="step-item">
        <div class="step-num <?php echo $cls; ?>"><?php echo $n; ?></div>
        <div>
          <div class="step-label<?php echo $lbl; ?>"><?php echo $s[0]; ?></div>
          <div class="step-desc"><?php echo $s[1]; ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="panel-right">

    <?php if (isset($_POST['save_password']) && $messageType === 'success'): ?>
      <div class="success-wrap">
        <div class="success-icon">
          <svg viewBox="0 0 24 24" fill="none" width="28" height="28"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.6"/><path d="M7.5 12.5l3 3 5.5-5.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
        <div class="success-title">Password updated!</div>
        <div class="success-text">Your password has been changed successfully.<br>You can now sign in with your new credentials.</div>
        <a href="login.php" class="btn-submit" style="padding:14px">Back to Sign In</a>
      </div>

    <?php else: ?>

      <div class="role-icon-wrap">
        <?php if ($activeStep === 3): ?>
          <svg viewBox="0 0 28 28" fill="none" width="24" height="24"><rect x="4" y="12" width="20" height="14" rx="3" stroke="currentColor" stroke-width="1.8"/><path d="M8 12V9a6 6 0 0112 0v3" stroke="currentColor" stroke-width="1.8"/><circle cx="14" cy="19" r="2.5" fill="currentColor" opacity=".4"/></svg>
        <?php elseif ($activeStep === 2): ?>
          <svg viewBox="0 0 28 28" fill="none" width="24" height="24"><rect x="4" y="12" width="20" height="14" rx="3" stroke="currentColor" stroke-width="1.8"/><path d="M9 12V9a5 5 0 0110 0v3" stroke="currentColor" stroke-width="1.8"/></svg>
        <?php else: ?>
          <svg viewBox="0 0 28 28" fill="none" width="24" height="24"><rect x="2" y="6" width="24" height="17" rx="3" stroke="currentColor" stroke-width="1.8"/><path d="M2 10l12 8 12-8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <?php endif; ?>
      </div>

      <div class="role-badge">Password Reset</div>
      <div class="form-title"><?php echo $showPasswordForm ? 'New password' : 'Forgot password'; ?></div>
      <div class="form-subtitle">
        <?php echo $showPasswordForm
          ? 'Choose a strong password to secure your account.'
          : 'Enter your email or username to receive a verification code.'; ?>
      </div>

      <?php if ($message): ?>
        <div class="alert <?php echo $messageType; ?>">
          <?php if ($messageType === 'error'): ?>
            <svg viewBox="0 0 16 16" fill="none" width="15" height="15" style="flex-shrink:0;margin-top:1px"><circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/><path d="M5.5 5.5l5 5M10.5 5.5l-5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
          <?php else: ?>
            <svg viewBox="0 0 16 16" fill="none" width="15" height="15" style="flex-shrink:0;margin-top:1px"><circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/><path d="M5 8.5l2 2 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
          <?php endif; ?>
          <span><?php echo htmlspecialchars($message); ?></span>
        </div>
      <?php endif; ?>

      <form method="POST">
        <div class="field">
          <label for="input">Email or Username</label>
          <div class="input-wrap">
            <span class="input-icon"><svg viewBox="0 0 16 16" fill="none" width="15" height="15"><rect x="1" y="3" width="14" height="10" rx="2" stroke="currentColor" stroke-width="1.4"/><path d="M1 5l7 5 7-5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg></span>
            <input type="text" id="input" name="input" placeholder="you@example.com or username"
                   value="<?php echo htmlspecialchars($_POST['input'] ?? ''); ?>" required>
          </div>
        </div>
        <button type="submit" name="send_code" class="btn-submit">Send Verification Code</button>
        <?php if (isset($_SESSION['reset_time'])): ?>
          <button type="submit" name="resend_code" class="btn-ghost">Resend a new code</button>
        <?php endif; ?>
      </form>

      <?php if (isset($_SESSION['reset_code'])): ?>
        <div class="code-badge">
          <svg viewBox="0 0 16 16" fill="none" width="16" height="16" style="color:var(--gold);flex-shrink:0"><rect x="3" y="7" width="10" height="7" rx="2" stroke="currentColor" stroke-width="1.4"/><path d="M5 7V5a3 3 0 016 0v2" stroke="currentColor" stroke-width="1.4"/></svg>
          <div>
            <div class="code-lbl">Your code</div>
            <div class="code-val"><?php echo $_SESSION['reset_code']; ?></div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (isset($_SESSION['reset_time'])): ?>
        <hr class="sep">
        <div class="sec-label">Enter verification code</div>
        <form method="POST">
          <div class="field">
            <label for="code">6-Digit Code</label>
            <div class="input-wrap">
              <span class="input-icon"><svg viewBox="0 0 16 16" fill="none" width="15" height="15"><rect x="3" y="7" width="10" height="7" rx="2" stroke="currentColor" stroke-width="1.4"/><path d="M5 7V5a3 3 0 016 0v2" stroke="currentColor" stroke-width="1.4"/></svg></span>
              <input type="text" id="code" name="code" maxlength="6" placeholder="······" required autocomplete="one-time-code">
            </div>
            <div class="timer-bar"><div class="timer-fill" id="timer-fill"></div></div>
            <p class="timer-txt"><span class="timer-dot" id="timer-dot"></span><span id="timer-text"></span></p>
          </div>
          <button type="submit" name="verify_code" class="btn-submit">Verify Code</button>
        </form>
      <?php endif; ?>

      <?php if ($showPasswordForm): ?>
        <hr class="sep">
        <div class="sec-label">Set new password</div>
        <form method="POST">
          <div class="field">
            <label for="password">New Password</label>
            <div class="input-wrap">
              <span class="input-icon"><svg viewBox="0 0 16 16" fill="none" width="15" height="15"><rect x="3" y="7" width="10" height="7" rx="2" stroke="currentColor" stroke-width="1.4"/><path d="M5 7V5a3 3 0 016 0v2" stroke="currentColor" stroke-width="1.4"/></svg></span>
              <input type="password" id="password" name="password" placeholder="Enter your new password" required oninput="checkStrength(this.value)">
              <button type="button" class="toggle-pw" onclick="togglePw()" aria-label="Show/hide password">
                <svg id="eye-icon" viewBox="0 0 16 16" fill="none" width="15" height="15"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.4"/><circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.4"/></svg>
              </button>
            </div>
            <div class="strength-row"><div class="s-seg" id="s1"></div><div class="s-seg" id="s2"></div><div class="s-seg" id="s3"></div><div class="s-seg" id="s4"></div></div>
            <div class="strength-label" id="slabel"></div>
          </div>
          <button type="submit" name="save_password" class="btn-submit">Save New Password</button>
        </form>
      <?php endif; ?>

      <a href="login.php" class="back-link">
        <svg viewBox="0 0 14 14" fill="none" width="13" height="13"><path d="M9 2L4 7l5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Back to Sign In
      </a>

    <?php endif; ?>
  </div>
</div>

<script>
function togglePw() {
  const pw = document.getElementById('password'), icon = document.getElementById('eye-icon');
  const show = pw.type === 'password';
  pw.type = show ? 'text' : 'password';
  icon.innerHTML = show
    ? '<path d="M2 2l12 12M6.5 6.7A3 3 0 0111.2 9M4.5 4.6C2.6 6 1 8 1 8s2.5 5 7 5c1.4 0 2.7-.4 3.8-1M6 8a2 2 0 004 0" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>'
    : '<path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.4"/><circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.4"/>';
}

function checkStrength(v) {
  const segs = ['s1','s2','s3','s4'].map(id => document.getElementById(id));
  const lbl  = document.getElementById('slabel');
  if (!segs[0] || !lbl) return;
  let score = 0;
  if (v.length >= 8)          score++;
  if (/[A-Z]/.test(v))        score++;
  if (/[0-9]/.test(v))        score++;
  if (/[^A-Za-z0-9]/.test(v)) score++;
  const cols = ['#C0392B','#E67E22','#B89A5A','#4A7C6F'];
  const lbls = ['','Weak','Fair','Good','Strong'];
  segs.forEach((s, i) => { s.style.background = i < score ? cols[score - 1] : 'var(--ivory)'; });
  lbl.textContent = v.length ? lbls[score] : '';
  lbl.style.color = score < 2 ? '#C0392B' : score < 3 ? '#B89A5A' : '#4A7C6F';
}

const startTime = <?php echo $_SESSION['reset_time'] ?? 0; ?>;
if (startTime) {
  const duration = 30;
  const fill = document.getElementById('timer-fill');
  const text = document.getElementById('timer-text');
  const dot  = document.getElementById('timer-dot');
  const tick = setInterval(() => {
    const diff = duration - (Math.floor(Date.now() / 1000) - startTime);
    if (diff <= 0) {
      if (fill) { fill.style.width = '0%'; fill.style.background = '#C0392B'; }
      if (dot)  { dot.style.background = '#C0392B'; dot.style.animation = 'none'; }
      if (text) text.textContent = 'Code expired — please resend';
      clearInterval(tick);
    } else {
      if (fill) fill.style.width = ((diff / duration) * 100) + '%';
      if (text) text.textContent = 'Code expires in ' + diff + 's';
    }
  }, 1000);
}
</script>
</body>
</html>