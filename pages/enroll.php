<?php
require __DIR__ . '/../config.php';
$pdo = db_connect();
require_login();
$u = current_user();
if($u['role'] !== 'student') die('Akses ditolak');

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['class_id'])){
    $class_id = intval($_POST['class_id']);

    $c = $pdo->prepare("SELECT * FROM enroll WHERE class_id=? AND student_id=?");
    $c->execute([$class_id,$u['id']]);
    if(!$c->fetch()){
        $pdo->prepare("INSERT INTO enroll(class_id,student_id) VALUES(?,?)")->execute([$class_id,$u['id']]);
        $pdo->prepare("INSERT INTO activity_log(user_id,activity) VALUES(?,?)")
            ->execute([$u['id'],"Mendaftar ke kelas #$class_id"]);
    }
    header("Location: enroll.php");
    exit;
}

$classes = $pdo->query("SELECT c.*, u.name as teacher FROM class c JOIN user u ON c.created_by = u.id")->fetchAll();
$my = $pdo->prepare("SELECT e.class_id FROM enroll e WHERE e.student_id=?");
$my->execute([$u['id']]);
$enrolled = array_column($my->fetchAll(), 'class_id');
?>
<!doctype html>
<html>
<head>
  <title>Daftar Kelas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
</head>
<body class="container py-4">
<a href="dashboard.php" class="btn btn-sm btn-secondary mb-2">Kembali</a>
<h3>Daftar & Gabung Kelas</h3>

<div class="row">
  <?php foreach($classes as $c): ?>
    <div class="col-md-6">
      <div class="card p-3 mb-2">
        <h5><?=$c['class_name']?></h5>
        <small>Guru: <?=$c['teacher']?></small><br>
        <small>Mapel: <?=$c['subject']?></small>
        <form method="post" class="mt-2">
          <input type="hidden" name="class_id" value="<?=$c['id']?>">
          <?php if(in_array($c['id'],$enrolled)): ?>
            <button class="btn btn-secondary" disabled>Terdaftar</button>
          <?php else: ?>
            <button class="btn btn-primary">Gabung</button>
          <?php endif; ?>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
</div>

</body>
</html>
<link rel="stylesheet" href="../style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
