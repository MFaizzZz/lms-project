<?php
session_start();
require_once __DIR__ . '/../config.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $alasan = trim($_POST['alasan'] ?? '');

    if (empty($email) || empty($alasan)) {
        $error = 'Semua field harus diisi.';
    } else {
        
        $stmt = $pdo->prepare("SELECT id, name, role FROM user WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error = 'Email tidak ditemukan dalam sistem.';
        } elseif ($user['role'] === 'admin') {
            $error = 'Akun admin tidak dapat melakukan reset password melalui halaman ini.';
        } else {
            
            $stmt2 = $pdo->prepare("SELECT id FROM password_reset_requests WHERE user_id = ? AND status = 'pending'");
            $stmt2->execute([$user['id']]);
            $existing = $stmt2->fetch();

            if ($existing) {
                $error = 'Kamu sudah memiliki permintaan reset yang sedang diproses oleh admin. Harap tunggu.';
            } else {
                
                $stmt3 = $pdo->prepare("INSERT INTO password_reset_requests (user_id, alasan, status, created_at) VALUES (?, ?, 'pending', NOW())");
                $stmt3->execute([$user['id'], $alasan]);
                $success = 'Permintaan reset kata sandi berhasil dikirim! Admin akan segera memprosesnya.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi – SIPANDA</title>
    <link rel="stylesheet" href="../style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            min-height: 100vh;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background: url('../assets/belajar.png') no-repeat center bottom;
            background-size: min(1400px, 110vw);
            opacity: 0.08;
            pointer-events: none;
            z-index: 0;
        }
        .card {
            background: rgba(255,255,255,0.07);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 20px;
            padding: 40px 36px;
            width: 100%;
            max-width: 420px;
            color: #fff;
            position: relative;
            z-index: 1;
        }
        .logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 24px;
        }
        .logo-icon {
            width: 48px; height: 48px;
            background: #6c3fc5;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
            margin-bottom: 6px;
        }
        .logo h1 { font-size: 20px; font-weight: 700; letter-spacing: 1px; }
        .badge {
            background: rgba(108,63,197,0.3);
            border: 1px solid #6c3fc5;
            color: #b39ddb;
            font-size: 10px;
            padding: 2px 10px;
            border-radius: 20px;
            margin-top: 4px;
        }
        h2 { font-size: 22px; font-weight: 700; text-align: center; margin-bottom: 6px; }
        .subtitle { font-size: 13px; color: #aaa; text-align: center; margin-bottom: 24px; }
        .form-group { margin-bottom: 16px; }
        label { font-size: 13px; color: #ccc; display: block; margin-bottom: 6px; }
        input, textarea {
            width: 100%;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            padding: 12px 14px;
            color: #fff;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            outline: none;
            transition: border 0.2s;
        }
        input::placeholder, textarea::placeholder { color: #666; }
        input:focus, textarea:focus { border-color: #6c3fc5; }
        textarea { resize: none; height: 90px; }
        .btn {
            width: 100%;
            background: linear-gradient(135deg, #6c3fc5, #9c6cf5);
            border: none;
            border-radius: 10px;
            padding: 13px;
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            letter-spacing: 1px;
            margin-top: 4px;
            transition: opacity 0.2s;
        }
        .btn:hover { opacity: 0.9; }
        .alert-success {
            background: rgba(34,197,94,0.15);
            border: 1px solid rgba(34,197,94,0.4);
            color: #86efac;
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 16px;
            text-align: center;
        }
        .alert-error {
            background: rgba(239,68,68,0.15);
            border: 1px solid rgba(239,68,68,0.4);
            color: #fca5a5;
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 16px;
            text-align: center;
        }
        .divider { text-align: center; color: #555; font-size: 12px; margin: 16px 0; }
        .back-link { text-align: center; font-size: 13px; color: #aaa; }
        .back-link a { color: #9c6cf5; text-decoration: none; font-weight: 600; }
        .info-box {
            background: rgba(108,63,197,0.1);
            border: 1px solid rgba(108,63,197,0.3);
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 12px;
            color: #c4b5fd;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        .info-box strong { color: #a78bfa; }
    </style>
</head>
<body>
<div class="card">
    <div class="logo">
        <div class="logo-icon">🎓</div>
        <h1>SIPANDA</h1>
        <span class="badge">✦ SISTEM E-LEARNING</span>
    </div>

    <h2>Lupa Kata Sandi?</h2>
    <p class="subtitle">Ajukan permintaan reset kepada admin</p>

    <?php if ($success): ?>
        <div class="alert-success"><?= htmlspecialchars($success) ?></div>
        <div class="back-link"><a href="login.php">← Kembali ke Login</a></div>
    <?php else: ?>

        <div class="info-box">
            <strong>Cara kerja:</strong><br>
            Masukkan email akunmu dan alasan reset. Admin akan memproses permintaanmu dan memberitahu kata sandi baru.
        </div>

        <?php if ($error): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email Akun</label>
                <input type="email" name="email" placeholder="Masukkan email kamu" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Alasan Reset</label>
                <textarea name="alasan" placeholder="Contoh: Lupa password / Password tidak bisa digunakan" required><?= htmlspecialchars($_POST['alasan'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn">KIRIM PERMINTAAN →</button>
        </form>

        <div class="divider">atau</div>
        <div class="back-link">Ingat kata sandi? <a href="login.php">Masuk sekarang</a></div>

    <?php endif; ?>
</div>
</body>
</html>
