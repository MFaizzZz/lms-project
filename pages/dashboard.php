<?php
require __DIR__ . '/../config.php';
require_login();
$user = current_user();
?>
<!doctype html>
<html>
<head>
  <title>Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
</head>
<body class="container py-4">

<h2>Halo, <?= $user['name']?>!</h2>
<a href="../auth/logout.php" class="btn btn-danger mt-2 mb-3">Logout</a>

<?php if($user['role']==='teacher'):?>
    <div class="alert alert-info">
        Anda login sebagai <b>Guru</b> — Silakan buat kelas & tugas.
    </div>
    <a href="../teacher/class.php" class="btn btn-primary">Kelola Kelas</a>
<?php else:?>
    <div class="alert alert-success">
        Anda login sebagai <b>Siswa</b> — Silakan kumpulkan tugas.
    </div>
    <a href="../student/student.php" class="btn btn-primary">Lihat Tugas</a>
<?php endif;?>

<a href="statistik.php" class="btn btn-secondary">Lihat Statistik</a>

</body>
</html>
<link rel="stylesheet" href="../style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
