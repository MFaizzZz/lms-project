<?php
require __DIR__ . '/../config.php';
$pdo = db_connect();

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    
    $stmt = $pdo->prepare("SELECT * FROM user WHERE email = ?");
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if ($u && password_verify($password, $u['password']) && $u['role'] === 'student') {
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['name'] = $u['name'];
        $_SESSION['role'] = $u['role'];

        $pdo->prepare("INSERT INTO activity_log(user_id, activity, created_at) VALUES(?,?,NOW())")
            ->execute([$u['id'], 'Login ke sistem LMS']);

        $motivasi = $pdo->query("SELECT quote FROM login_quote ORDER BY RAND() LIMIT 1")->fetchColumn();
        $_SESSION['motivasi'] = $motivasi;

        header("Location: " . app_url("student/student_progres.php"));
        exit();
    } else {
        $error = "Email atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Login Siswa - LMS Premium</title>
<link href="../bootstrap.min.css" rel="stylesheet">
<link href="../style.css" rel="stylesheet">
<style>
body {
  min-height: 100vh;
  position: relative;
  overflow: hidden;
  background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
  background-attachment: fixed;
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

.login-student-card {
  position: relative;
  z-index: 1;
  background: rgba(255,255,255,0.95);
  backdrop-filter: blur(8px);
}
</style>
</head>
<body class="d-flex align-items-center justify-content-center" style="height:100vh">

<div class="card p-4 shadow-lg login-student-card" style="width:420px; border-radius:18px">
  <h3 class="text-center mb-3">🎓 Login Siswa</h3>

  <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

  <form method="POST">
    <input class="form-control mb-2" name="email" placeholder="Masukkan email" required>
    <input type="password" class="form-control mb-3" name="password" placeholder="Masukkan password" required>
    <button class="btn btn-primary w-100">Masuk</button>
  </form>

  <p class="text-center text-muted mt-3">
    Sistem E-Learning Premium<br>
    :contentReference[oaicite:0]{index=0}
  </p>
</div>
</body>
</html>
