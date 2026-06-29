<?php
require __DIR__ . '/../config.php';
$pdo = db_connect();
require_login();
$u = current_user();

$assignment_id = intval($_GET['assignment_id'] ?? 0);

$sql = "SELECT a.*, c.class_name FROM assignment a JOIN class c ON a.class_id=c.id WHERE a.id = ?";
$params = [$assignment_id];
if($u['role'] === 'teacher'){
    $sql .= " AND a.created_by = ?";
    $params[] = $u['id'];
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$a = $stmt->fetch();
if(!$a) {
    http_response_code(404);
    die("Error: Tugas tidak ditemukan.");
}

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_text'])){
    $text = trim($_POST['comment_text']);
    if($text!==''){
        try {
            $ins = $pdo->prepare("INSERT INTO comments(assignment_id,user_id,comment) VALUES(?,?,?)");
            $ins->execute([$assignment_id, $u['id'], $text]);
            
            $pdo->prepare("INSERT INTO activity_log(user_id,activity) VALUES(?,?)")
                ->execute([$u['id'], "Mengomentari tugas #$assignment_id"]);
                
            header("Location: view.php?assignment_id=$assignment_id");
            exit;
        } catch (PDOException $e) {
           
        }
    }
}

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_submission']) && $u['role']==='teacher'){
    $sub_id = intval($_POST['submission_id']);
 
    $grade = trim($_POST['grade']); 
    $feedback = trim($_POST['feedback']);

    try {
        $cekSubmission = $pdo->prepare("
            SELECT s.id
            FROM submission s
            JOIN assignment a ON a.id = s.assignment_id
            WHERE s.id = ? AND a.id = ? AND a.created_by = ?
        ");
        $cekSubmission->execute([$sub_id, $assignment_id, $u['id']]);
        if ($cekSubmission->fetch()) {
            $u_stmt = $pdo->prepare("UPDATE submission SET grade=?, feedback=? WHERE id=?");
            $u_stmt->execute([$grade, $feedback, $sub_id]);
        }
        
   
        $pdo->prepare("INSERT INTO activity_log(user_id,activity) VALUES(?,?)")
            ->execute([$u['id'], "Memberi nilai untuk submission #$sub_id"]);
    
        header("Location: view.php?assignment_id=$assignment_id");
        exit;
    } catch (PDOException $e) {

    }
}

$subs = [];
if ($u['role'] === 'teacher') {
    $subs_stmt = $pdo->prepare("SELECT s.*, u.name FROM submission s JOIN user u ON s.user_id=u.id WHERE s.assignment_id=? ORDER BY s.submitted_at DESC");
    $subs_stmt->execute([$assignment_id]);
    $subs = $subs_stmt->fetchAll();
} else {
    $my_sub_stmt = $pdo->prepare("SELECT s.*, a.title FROM submission s JOIN assignment a ON s.assignment_id=a.id WHERE s.user_id=? AND s.assignment_id=?");
    $my_sub_stmt->execute([$u['id'], $assignment_id]);
    $my_sub = $my_sub_stmt->fetch();
}

$com_stmt = $pdo->prepare("SELECT c.*, u.name FROM comments c JOIN user u ON c.user_id=u.id WHERE c.assignment_id=? ORDER BY c.created_at ASC");
$com_stmt->execute([$assignment_id]);
$com = $com_stmt->fetchAll();

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Detail Tugas - <?=htmlspecialchars($a['title'])?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
</head>
<body class="container py-4">
<a href="<?= $u['role'] === 'teacher' ? '../teacher/teacher.php' : '../student/student.php' ?>" class="btn btn-sm btn-secondary mb-2">Kembali</a>
<h3><?=htmlspecialchars($a['title'])?></h3>
<p><b>Kelas:</b> <?=htmlspecialchars($a['class_name'])?> | <b>Batas:</b> <?=htmlspecialchars($a['due_date'])?></p>
<?php if(!empty($a['file'])): ?><p><a href="<?=htmlspecialchars(app_url($a['file']))?>" class="btn btn-outline-primary btn-sm">Unduh Lampiran</a></p><?php endif; ?>

<hr>

<h5>Komentar</h5>
<div class="card p-3 mb-3">
  <?php if(empty($com)): ?>
    <p class="text-muted">Belum ada komentar.</p>
  <?php endif; ?>

  <?php foreach($com as $c): ?>
    <p>
        <b><?=htmlspecialchars($c['name'])?></b> <small class="text-muted"><?=$c['created_at']?></small><br>
        <?=nl2br(htmlspecialchars($c['comment']))?>
    </p>
    <hr>
  <?php endforeach; ?>
  
  <form method="post">
    <textarea name="comment_text" class="form-control mb-2" placeholder="Tulis komentar..." required></textarea>
    <button class="btn btn-sm btn-primary">Kirim Komentar</button>
  </form>
</div>

<hr>

<?php if($u['role']==='teacher'): ?>
  <h5>Pengumpulan Siswa</h5>
  <?php if(empty($subs)): ?>
    <div class="alert alert-info">Belum ada pengumpulan tugas.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-bordered table-striped">
        <thead>
          <tr><th>Siswa</th><th>File</th><th>Waktu</th><th>Nilai</th><th>Feedback</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach($subs as $s): ?>
            <tr>
              <td><?=htmlspecialchars($s['name'])?></td>
              <td><a href="<?=htmlspecialchars(app_url($s['file']))?>">Unduh</a></td>
              <td><?=$s['submitted_at']?></td>
              <td><?=htmlspecialchars($s['grade'])?></td>
              <td><?=htmlspecialchars($s['feedback'])?></td>
              <td>
                <form method="post" class="d-flex flex-column gap-1">
                  <input type="hidden" name="submission_id" value="<?=intval($s['id'])?>">
                  <input name="grade" class="form-control form-control-sm" placeholder="Nilai" value="<?=htmlspecialchars($s['grade'])?>" required>
                  <input name="feedback" class="form-control form-control-sm" placeholder="Feedback" value="<?=htmlspecialchars($s['feedback'])?>">
                  <button name="grade_submission" class="btn btn-success btn-sm">Simpan</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
<?php else: ?>
  <h5>File Anda & Status</h5>
  <?php if(isset($my_sub) && $my_sub): ?>
    <div class="card p-3">
        <p>File: <a href="<?=htmlspecialchars(app_url($my_sub['file']))?>">Unduh</a></p>
        <p>Waktu Pengumpulan: **<?=$my_sub['submitted_at']?>**</p>
        <p>Nilai: **<?=htmlspecialchars($my_sub['grade']) ?: 'Belum dinilai'?>**</p>
        <p>Feedback: <?=htmlspecialchars($my_sub['feedback']) ?: 'Belum ada feedback'?></p>
        <?php if($my_sub['late']): ?>
          <div class="alert alert-warning mt-2">Pengumpulan **terlambat**.</div>
        <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="alert alert-info">Anda belum mengumpulkan tugas ini.</div>
    <form method="post" action="../student/student.php" enctype="multipart/form-data" class="card p-3">
        <p class="text-danger">Saat ini, pengumpulan dilakukan melalui halaman **student.php**.</p>
        <input type="hidden" name="assignment_id" value="<?=intval($assignment_id)?>">
        </form>
  <?php endif; ?>
<?php endif; ?>

</body>
</html>
<link rel="stylesheet" href="../style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
