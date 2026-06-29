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
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        html {
            min-height: 100%;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            background-attachment: fixed;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            background-attachment: fixed;
            min-height: 100vh;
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
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            padding: 28px 24px;
            width: 100%;
            max-width: 380px;
            color: #fff;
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
            background: rgba(99,102,241,0.15);
            border: 1px solid rgba(99,102,241,0.3);
            color: #a5b4fc;
            font-size: 11px;
            font-weight: 500;
            padding: 4px 12px;
            border-radius: 20px;
            width: fit-content;
            margin: 0 auto 20px;
        }

        h2 { font-size: 22px; font-weight: 700; text-align: center; margin-bottom: 6px; }
        .subtitle { font-size: 13px; color: #aaa; text-align: center; margin-bottom: 24px; }

        .form-group { margin-bottom: 16px; }
        label { font-size: 13px; color: #ccc; display: block; margin-bottom: 6px; }

        input, textarea {
            width: 100%;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 10px;
            padding: 12px 14px;
            color: #fff;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            outline: none;
            transition: border 0.2s;
        }
        input::placeholder, textarea::placeholder { color: #666; }
        input:focus, textarea:focus { border-color: #6366f1; }
        textarea { resize: none; height: 90px; }

        .btn {
            width: 100%;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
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
        .back-link a { color: #818cf8; text-decoration: none; font-weight: 600; }

        .info-box {
            background: rgba(99,102,241,0.1);
            border: 1px solid rgba(99,102,241,0.25);
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 12px;
            color: #a5b4fc;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        .info-box strong { color: #818cf8; }
    </style>
</head>
<body>
<div class="card">

    <div class="logo">
        <img src="../assets/SIPANDA.png" alt="Logo SIPANDA" class="logo-img">
        <h1>SIPANDA</h1>
    </div>

    <div class="badge">✦ Sistem E-Learning</div>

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
            <button type="submit" class="btn">KIRIM PERMINTAAN </button>
        </form>

        <div class="divider">atau</div>
        <div class="back-link"><a href="login.php">Masuk</a></div>

    <?php endif; ?>
</div>
</body>
</html>