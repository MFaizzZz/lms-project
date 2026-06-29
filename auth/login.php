<?php
require __DIR__ . '/../config.php';
session_start();
$pdo = db_connect();
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $pass  = $_POST['password'];
 
    $stmt = $pdo->prepare("SELECT * FROM user WHERE email=?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
 
if ($user && password_verify($pass, $user['password'])) {
 
    $_SESSION = [
        "login" => true,
        "id"    => $user['id'],
        "name"  => $user['name'],
        "email" => $user['email'],
        "role"  => $user['role']
    ];
 
    if ($user['role'] === 'student') {
        $motivasi = [
            "🔥 Semangat! Kamu selangkah lebih dekat menuju masa depan yang hebat!",
            "💡 Jangan menyerah, tugasmu hari ini adalah keberhasilanmu besok!",
            "🚀 Percayalah, kamu bisa menyelesaikan semuanya dengan kemampuan terbaikmu!",
            "🌱 Sekecil apapun progresmu, itu tetap pertumbuhan. Lanjutkan!",
            "🏆 Konsisten > sempurna. Kamu sudah menang hanya dengan mencoba!",
        ];
        $_SESSION['motivation_quote'] = $motivasi[array_rand($motivasi)];
    }
 
    $pdo->prepare("INSERT INTO activity_log(user_id, activity) VALUES(?,?)")
        ->execute([$user['id'], "Login ke sistem"]);
 
    if ($user['role'] === 'teacher') {
        header("Location: " . app_url("teacher/teacher.php"));
    } elseif ($user['role'] === 'student') {
        header("Location: " . app_url("student/student.php"));
    } elseif ($user['role'] === 'admin') {
        header("Location: " . app_url("admin/admin.php"));
    }
 
    exit();
 
} else {
    $error = "Email atau password salah!";
}
}

$requestScheme = 'http';
if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
    $requestScheme = $_SERVER['HTTP_X_FORWARDED_PROTO'];
} elseif (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    $requestScheme = 'https';
}

$siteUrl = $requestScheme . '://' . $_SERVER['HTTP_HOST'] . app_url('');
$pageUrl = $requestScheme . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$previewImage = $requestScheme . '://' . $_SERVER['HTTP_HOST'] . app_url('assets/sipanda.png');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Login – SIPANDA</title>
  <meta name="description" content="SIPANDA - Sistem pembelajaran digital untuk guru dan siswa.">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="SIPANDA">
  <meta property="og:title" content="SIPANDA">
  <meta property="og:description" content="Sistem pembelajaran digital untuk guru dan siswa.">
  <meta property="og:url" content="<?= htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:image" content="<?= htmlspecialchars($previewImage, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:image:alt" content="SIPANDA">
  <meta property="og:image:type" content="image/png">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="SIPANDA">
  <meta name="twitter:description" content="Sistem pembelajaran digital untuk guru dan siswa.">
  <meta name="twitter:image" content="<?= htmlspecialchars($previewImage, ENT_QUOTES, 'UTF-8') ?>">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
 
    html {
      min-height: 100%;
      background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
      background-attachment: fixed;
    }
 
    body {
      font-family: 'Poppins', sans-serif;
      min-height: 100vh;
      background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
      background-attachment: fixed;
      position: relative;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 16px;
    }

    body::before {
      content: "";
      position: fixed;
      inset: 0;
      background: url('../assets/belajar.png') no-repeat center bottom;
      background-size: min(1400px, 110vw);
      opacity: 0.1;
      pointer-events: none;
      z-index: 0;
    }
 
    .card {
      background: rgba(255,255,255,0.06);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border: 1px solid rgba(255,255,255,0.12);
      border-radius: 16px;
      padding: 22px 20px;
      width: 100%;
      max-width: 340px;
      box-shadow: 0 20px 40px rgba(0,0,0,0.4);
      position: relative;
      z-index: 1;
    }
 
    .logo {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      margin-bottom: 8px;
    }
 
    .logo-img {
      width: 32px;
      height: 32px;
      object-fit: contain;
      border-radius: 10px;
      background: linear-gradient(135deg, #4f46e5, #7c3aed);
      padding: 5px;
      flex-shrink: 0;
    }
 
    .logo h1 {
      color: #fff;
      font-size: 18px;
      font-weight: 700;
      letter-spacing: 1px;
      line-height: 1;
    }
 
    .badge {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      background: rgba(99,102,241,0.15);
      border: 1px solid rgba(99,102,241,0.3);
      border-radius: 20px;
      color: #a5b4fc;
      font-size: 11px;
      font-weight: 500;
      padding: 4px 12px;
      width: fit-content;
      margin: 0 auto 14px;
    }
 
    .title {
      color: #fff;
      font-size: 18px;
      font-weight: 700;
      text-align: center;
      margin-bottom: 3px;
    }
 
    .subtitle {
      color: rgba(255,255,255,0.45);
      font-size: 12px;
      text-align: center;
      margin-bottom: 18px;
    }
 
    .alert {
      background: rgba(239,68,68,0.15);
      border: 1px solid rgba(239,68,68,0.3);
      border-radius: 10px;
      color: #fca5a5;
      font-size: 13px;
      padding: 11px 14px;
      margin-bottom: 16px;
      text-align: center;
    }
 
    .field {
      margin-bottom: 10px;
    }
 
    .field label {
      display: block;
      color: rgba(255,255,255,0.65);
      font-size: 11px;
      font-weight: 500;
      margin-bottom: 4px;
    }
 
    .field input {
      width: 100%;
      background: rgba(255,255,255,0.07);
      border: 1px solid rgba(255,255,255,0.12);
      border-radius: 8px;
      color: #fff;
      font-family: 'Poppins', sans-serif;
      font-size: 13px;
      padding: 10px 12px;
      transition: all 0.2s;
      outline: none;
      -webkit-text-size-adjust: 100%;
    }
 
    
    @supports (-webkit-touch-callout: none) {
      .field input {
        font-size: 16px;
      }
    }
 
    .field input:focus {
      border-color: #6366f1;
      background: rgba(99,102,241,0.1);
      box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
    }
 
    .field input::placeholder {
      color: rgba(255,255,255,0.25);
    }
 
    .btn-login {
      width: 100%;
      background: linear-gradient(135deg, #4f46e5, #7c3aed);
      border: none;
      border-radius: 8px;
      color: #fff;
      cursor: pointer;
      font-family: 'Poppins', sans-serif;
      font-size: 13px;
      font-weight: 600;
      letter-spacing: 0.8px;
      padding: 11px;
      margin-top: 4px;
      transition: all 0.2s;
      min-height: 42px;
      touch-action: manipulation;
    }
 
    .btn-login:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 30px rgba(99,102,241,0.45);
    }
 
    .btn-login:active {
      transform: translateY(0);
      opacity: 0.9;
    }
 
    .divider {
      display: flex;
      align-items: center;
      gap: 12px;
      margin: 14px 0;
    }
 
    .divider-line {
      flex: 1;
      height: 1px;
      background: rgba(255,255,255,0.1);
    }
 
    .divider span {
      color: rgba(255,255,255,0.3);
      font-size: 12px;
    }
 
    .footer {
      text-align: center;
      color: rgba(255,255,255,0.45);
      font-size: 13px;
    }
 
    .footer a {
      color: #818cf8;
      text-decoration: none;
      font-weight: 600;
    }
 
    .footer a:hover {
      color: #a5b4fc;
      text-decoration: underline;
    }
 
    
    @media (max-width: 380px) {
      body {
        padding: 12px;
        align-items: flex-start;
        padding-top: 24px;
      }
      .card {
        padding: 22px 16px;
        border-radius: 16px;
      }
      .logo h1 { font-size: 19px; }
      .title { font-size: 18px; }
      .subtitle { font-size: 12px; }
      .badge { font-size: 11px; }
    }
 
    
    @media (min-width: 768px) {
      .card {
        padding: 36px 32px;
      }
      .title { font-size: 26px; }
      .subtitle { font-size: 14px; }
      .field input {
        font-size: 15px !important;
        padding: 14px 16px;
      }
      .btn-login {
        font-size: 15px;
        padding: 15px;
      }
    }
  </style>
</head>
<body>
<div class="card">
 
  <div class="logo">
    <img src="../assets/SIPANDA.png" alt="Logo SIPANDA" class="logo-img">
    <h1>SIPANDA</h1>
  </div>
 
  <div class="badge">✦ Sistem E-Learning</div>
 
  <p class="title">Selamat Datang</p>
  <p class="subtitle">Masuk untuk melanjutkan belajar</p>
 
  <?php if (isset($error)): ?>
    <div class="alert">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
 
  <form method="post" autocomplete="on">
    <div class="field">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" placeholder="Masukkan email kamu" required autocomplete="email">
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" placeholder="Masukkan password" required autocomplete="current-password">
    </div>
    <button type="submit" class="btn-login">MASUK </button>
  </form>
 
  <div class="divider">
    <div class="divider-line"></div>
    <span>atau</span>
    <div class="divider-line"></div>
  </div>
 
  <div class="footer">
  <a href="forgot_password.php">Lupa Kata Sandi?</a>
  </div>
 
</div>
</body>
</html>
