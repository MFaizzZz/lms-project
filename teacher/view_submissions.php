<?php
require __DIR__ . '/../config.php';
$pdo = db_connect();
require_login();
$u = current_user();
if($u['role']!=='teacher') die('Akses ditolak');
$assignment_id = intval($_GET['assignment_id'] ?? 0);
$ass = $pdo->prepare("SELECT * FROM assignment WHERE id=? AND created_by=?");
$ass->execute([$assignment_id,$u['id']]);
$a = $ass->fetch();
if(!$a) die('Tugas tidak ditemukan atau bukan milik Anda');

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['grade'])){
    $sub_id = intval($_POST['submission_id']);
    $grade = trim($_POST['grade_val']);
    $feedback = trim($_POST['feedback']);
    $pdo->prepare("UPDATE submission SET grade=?, feedback=? WHERE id=?")->execute([$grade,$feedback,$sub_id]);
    $pdo->prepare("INSERT INTO activity_log(user_id,activity) VALUES(?,?)")->execute([$u['id'], "Memberi nilai submission #$sub_id"]);
    header("Location: view_submissions.php?assignment_id=$assignment_id");
    exit;
}

$subs = $pdo->prepare("SELECT s.*, u.name FROM submission s JOIN user u ON s.user_id=u.id WHERE s.assignment_id=? ORDER BY s.submitted_at DESC");
$subs->execute([$assignment_id]);
$subs = $subs->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Submissions</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
</head>
<body class="container py-4">
<a href="teacher.php" class="btn btn-sm btn-secondary mb-2">Kembali</a>
<h3>Pengumpulan untuk: <?=htmlspecialchars($a['title'])?></h3>
<table class="table table-bordered">
  <tr><th>Nama</th><th>File</th><th>Waktu</th><th>Nilai</th><th>Aksi</th></tr>
  <?php foreach($subs as $s): ?>
    <tr>
      <td><?=htmlspecialchars($s['name'])?></td>
      <td><a href="<?=htmlspecialchars(app_url($s['file']))?>">Unduh</a></td>
      <td><?=$s['submitted_at']?></td>
      <td><?=htmlspecialchars($s['grade'])?></td>
      <td>
        <form method="post" class="d-flex gap-2">
          <input type="hidden" name="submission_id" value="<?=$s['id']?>">
          <input name="grade_val" class="form-control form-control-sm" placeholder="Nilai" value="<?=htmlspecialchars($s['grade'])?>">
          <input name="feedback" class="form-control form-control-sm" placeholder="Feedback" value="<?=htmlspecialchars($s['feedback'])?>">
          <button name="grade" class="btn btn-success btn-sm">Simpan</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
</body>
</html>
<link rel="stylesheet" href="../style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
