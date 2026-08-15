<?php
// index.php
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DentaCare Pro — Clinic System</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  :root {
    --ivory:    #F8F5F0;
    --cream:    #EDE8DF;
    --sage:     #7A9E87;
    --sage-dk:  #4E7260;
    --steel:    #3A4A5C;
    --gold:     #C4A862;
    --gold-lt:  #DEC98A;
    --white:    #FFFFFF;
    --shadow:   rgba(58, 74, 92, 0.12);
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'DM Sans', sans-serif;
    background: var(--ivory);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    position: relative;
  }

  /* ── Decorative background ── */
  body::before {
    content: '';
    position: fixed; inset: 0;
    background:
      radial-gradient(ellipse 60% 50% at 20% 80%, rgba(122,158,135,.18) 0%, transparent 70%),
      radial-gradient(ellipse 50% 40% at 80% 10%, rgba(196,168,98,.12) 0%, transparent 65%);
    pointer-events: none;
  }

  /* Tooth SVG watermark */
  .bg-tooth {
    position: fixed;
    right: -80px; bottom: -60px;
    width: 520px; opacity: .04;
    pointer-events: none;
    animation: float 8s ease-in-out infinite;
  }
  @keyframes float {
    0%,100% { transform: translateY(0px) rotate(-6deg); }
    50%      { transform: translateY(-18px) rotate(-6deg); }
  }

  /* ── Header ── */
  header {
    text-align: center;
    margin-bottom: 56px;
    animation: fadeDown .9s cubic-bezier(.22,1,.36,1) both;
  }

  .logo-mark {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 18px;
  }
  .logo-mark svg { width: 36px; height: 36px; }

  .brand {
    font-family: 'Cormorant Garamond', serif;
    font-size: clamp(2rem, 5vw, 3rem);
    font-weight: 500;
    color: var(--steel);
    letter-spacing: .02em;
    line-height: 1;
  }
  .brand span { color: var(--sage-dk); }

  .tagline {
    font-size: .82rem;
    letter-spacing: .2em;
    text-transform: uppercase;
    color: var(--gold);
    font-weight: 500;
    margin-top: 6px;
  }

  /* thin divider */
  .divider {
    width: 48px; height: 1px;
    background: linear-gradient(90deg, transparent, var(--gold), transparent);
    margin: 14px auto 0;
  }

  /* ── Cards ── */
  .cards {
    display: flex;
    gap: 24px;
    flex-wrap: wrap;
    justify-content: center;
    animation: fadeUp .9s .2s cubic-bezier(.22,1,.36,1) both;
  }

  .card {
    background: var(--white);
    border: 1px solid rgba(196,168,98,.22);
    border-radius: 18px;
    width: 190px;
    padding: 40px 24px 32px;
    cursor: pointer;
    text-align: center;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 24px var(--shadow), 0 1px 3px rgba(0,0,0,.06);
    transition: transform .35s cubic-bezier(.22,1,.36,1),
                box-shadow .35s ease,
                border-color .35s ease;
  }
  .card::after {
    content: '';
    position: absolute; inset: 0;
    background: linear-gradient(135deg, rgba(122,158,135,.08) 0%, transparent 60%);
    opacity: 0;
    transition: opacity .35s;
  }
  .card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 48px rgba(58,74,92,.16), 0 4px 12px rgba(0,0,0,.07);
    border-color: rgba(196,168,98,.5);
  }
  .card:hover::after { opacity: 1; }

  /* top accent bar */
  .card::before {
    content: '';
    position: absolute; top: 0; left: 50%; transform: translateX(-50%);
    width: 40px; height: 3px;
    border-radius: 0 0 4px 4px;
    background: linear-gradient(90deg, var(--sage), var(--gold));
    transition: width .35s cubic-bezier(.22,1,.36,1);
  }
  .card:hover::before { width: 80%; }

  .card-icon {
    width: 60px; height: 60px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 18px;
    background: var(--cream);
    transition: background .3s;
  }
  .card:hover .card-icon {
    background: linear-gradient(135deg, rgba(122,158,135,.2), rgba(196,168,98,.2));
  }
  .card-icon svg { width: 28px; height: 28px; }

  .card-title {
    font-family: 'Cormorant Garamond', serif;
    font-size: 1.3rem;
    font-weight: 600;
    color: var(--steel);
    letter-spacing: .03em;
    margin-bottom: 6px;
  }
  .card-sub {
    font-size: .72rem;
    color: var(--sage-dk);
    letter-spacing: .12em;
    text-transform: uppercase;
    font-weight: 500;
    opacity: .8;
  }

  /* ── Footer ── */
  footer {
    margin-top: 56px;
    font-size: .72rem;
    letter-spacing: .1em;
    text-transform: uppercase;
    color: rgba(58,74,92,.38);
    animation: fadeUp .9s .4s cubic-bezier(.22,1,.36,1) both;
  }

  /* ── Animations ── */
  @keyframes fadeDown {
    from { opacity: 0; transform: translateY(-24px); }
    to   { opacity: 1; transform: translateY(0); }
  }
  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(24px); }
    to   { opacity: 1; transform: translateY(0); }
  }
</style>
</head>
<body>

<!-- SVG watermark tooth -->
<svg class="bg-tooth" viewBox="0 0 200 220" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M100 10 C60 10 20 40 20 80 C20 110 30 130 35 155 C40 178 50 210 65 210 C75 210 80 195 90 180 C95 172 98 165 100 165 C102 165 105 172 110 180 C120 195 125 210 135 210 C150 210 160 178 165 155 C170 130 180 110 180 80 C180 40 140 10 100 10Z" fill="currentColor"/>
</svg>

<header>
  <div class="logo-mark">
    <!-- tooth icon -->
    <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M18 3C11 3 4 8 4 15c0 5 2 9 3 13 1 4 3 8 6 8 2 0 3-2 4-4l1-3 1 3c1 2 2 4 4 4 3 0 5-4 6-8 1-4 3-8 3-13 0-7-7-12-14-12z"
            fill="var(--sage)" opacity=".9"/>
      <path d="M18 3C11 3 4 8 4 15c0 5 2 9 3 13 1 4 3 8 6 8 2 0 3-2 4-4l1-3 1 3c1 2 2 4 4 4 3 0 5-4 6-8 1-4 3-8 3-13 0-7-7-12-14-12z"
            stroke="var(--gold)" stroke-width="1" fill="none"/>
    </svg>
  </div>
  <h1 class="brand">Denta<span>Care</span></h1>
  <p class="tagline">Clinic Management System</p>
  <div class="divider"></div>
</header>

<div class="cards">

  <!-- Patient -->
  <div class="card" onclick="window.location.href='views/auth/login.php?role=patient'">
    <div class="card-icon">
      <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="14" cy="9" r="5" stroke="var(--sage-dk)" stroke-width="1.8" fill="none"/>
        <path d="M4 24c0-5.5 4.5-9 10-9s10 3.5 10 9" stroke="var(--sage-dk)" stroke-width="1.8" stroke-linecap="round" fill="none"/>
      </svg>
    </div>
    <p class="card-title">Patient</p>
    <p class="card-sub">Portal</p>
  </div>

  <!-- Dentist -->
  <div class="card" onclick="window.location.href='views/auth/login.php?role=dentist'">
    <div class="card-icon">
      <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M14 4C9 4 5 7.5 5 12c0 3 1 5.5 2 8 .8 2.5 2 5.5 4 5.5 1.2 0 2-1.5 2.5-3L14 21l.5 1.5C15 24 15.8 25.5 17 25.5c2 0 3.2-3 4-5.5 1-2.5 2-5 2-8 0-4.5-4-8-9-8z"
              stroke="var(--sage-dk)" stroke-width="1.8" fill="none"/>
        <path d="M10 12h8M14 8v8" stroke="var(--gold)" stroke-width="1.6" stroke-linecap="round"/>
      </svg>
    </div>
    <p class="card-title">Dentist</p>
    <p class="card-sub">Workspace</p>
  </div>

  <!-- Admin -->
  <div class="card" onclick="window.location.href='views/auth/login.php?role=admin'">
    <div class="card-icon">
      <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="4" y="7" width="20" height="16" rx="3" stroke="var(--sage-dk)" stroke-width="1.8" fill="none"/>
        <path d="M9 7V6a5 5 0 0110 0v1" stroke="var(--sage-dk)" stroke-width="1.8" fill="none"/>
        <circle cx="14" cy="15" r="2.5" stroke="var(--gold)" stroke-width="1.6" fill="none"/>
        <path d="M14 17.5V20" stroke="var(--gold)" stroke-width="1.6" stroke-linecap="round"/>
      </svg>
    </div>
    <p class="card-title">Admin</p>
    <p class="card-sub">Dashboard</p>
  </div>

</div>

<footer>© <?= date('Y') ?> DentaCare Pro &mdash; All rights reserved</footer>

</body>
</html>