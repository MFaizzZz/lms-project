<?php
require __DIR__ . '/../config.php';
$pdo = db_connect();
require_login();
$u = current_user();

if($u['role'] !== 'teacher') die('Akses ditolak');

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_class'])){
    die("Hanya admin yang dapat membuat kelas.");
}

$stm = $pdo->prepare("SELECT * FROM class WHERE created_by = ?");
$stm->execute([$u['id']]);
$classes = $stm->fetchAll();

$view_id = intval($_GET['view'] ?? 0);
$enrollments = [];
if($view_id){
    $ownClass = $pdo->prepare("SELECT id FROM class WHERE id=? AND created_by=?");
    $ownClass->execute([$view_id, $u['id']]);
    if(!$ownClass->fetch()){
        die('Kelas tidak ditemukan atau bukan milik Anda');
    }
    $s = $pdo->prepare("SELECT e.*, u.name FROM enroll e JOIN user u ON e.student_id=u.id WHERE e.class_id=?");
    $s->execute([$view_id]);
    $enrollments = $s->fetchAll();
}
?>
<!doctype html>
<html>
<head>
  <title>Kelola Kelas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
</head>
<body class="container py-4">
<a href="teacher.php" class="btn btn-sm btn-secondary mb-2">Kembali</a>
<h3>Kelola Kelas</h3>

<div class="card p-3 mb-3">
  <h5>Buat Kelas Baru</h5>
  <form method="post" class="d-flex gap-2">
    <input name="class_name" class="form-control" placeholder="Nama Kelas" required>
    <input name="subject" class="form-control" placeholder="Mata Pelajaran" required>
    <button name="create_class" class="btn btn-primary">Buat</button>
  </form>
</div>

<h5>Kelas Saya</h5>
<div class="list-group">
  <?php foreach($classes as $c): ?>
    <div class="list-group-item d-flex justify-content-between align-items-center">
      <div>
        <b><?=$c['class_name']?></b> — <?=$c['subject']?><br>
        <small>Dibuat: <?=$c['created_at']?></small>
      </div>
      <div>
        <a class="btn btn-sm btn-outline-primary" href="class.php?view=<?=$c['id']?>">Lihat Siswa</a>
        <a class="btn btn-sm btn-outline-secondary" href="teacher.php?class_id=<?=$c['id']?>">Buat Tugas</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php if($view_id): ?>
  <h5 class="mt-4">Siswa Terdaftar</h5>
  <?php if(!$enrollments) echo '<div class="alert alert-info">Belum ada siswa terdaftar.</div>'; ?>
  <ul class="list-group">
    <?php foreach($enrollments as $en): ?>
      <li class="list-group-item"><?=$en['name']?> <small class="text-muted"> — <?= $en['enrolled_at'] ?></small></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

</body>
</html>
<link rel="stylesheet" href="../style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
