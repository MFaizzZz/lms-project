<?php
require __DIR__ . '/../config.php';
require_login();
$pdo = db_connect();
$user = current_user();
if ($user['role'] !== 'student') die("Akses ditolak!");

$uid = $user['id'];
$total_assignment = $pdo->query("SELECT COUNT(*) FROM assignment")->fetchColumn();

$total_submitted  = $pdo->prepare("SELECT COUNT(*) FROM submission WHERE user_id=?");
$total_submitted->execute([$uid]);
$total_submitted  = $total_submitted->fetchColumn();

$total_late = $pdo->prepare("SELECT COUNT(*) FROM submission WHERE user_id=? AND late=1");
$total_late->execute([$uid]);
$total_late = $total_late->fetchColumn();

$avg_score = $pdo->prepare("SELECT AVG(score) FROM submission WHERE user_id=? AND score IS NOT NULL");
$avg_score->execute([$uid]);
$avg_score = round($avg_score->fetchColumn(), 1);

$chart = $pdo->prepare("SELECT s.score, a.title FROM submission s JOIN assignment a ON s.assignment_id=a.id WHERE s.user_id=? AND s.score IS NOT NULL ORDER BY s.created_at ASC");
$chart->execute([$uid]);
$chartData = $chart->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT s.*, a.title, a.due_date FROM submission s JOIN assignment a ON s.assignment_id = a.id WHERE s.user_id=? ORDER BY s.created_at DESC");
$stmt->execute([$uid]);
$nilai = $stmt->fetchAll();

$acto = $pdo->prepare("SELECT * FROM activity_log WHERE user_id=? ORDER BY created_at DESC LIMIT 8");
$acto->execute([$uid]);
$log = $acto->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Progres Belajar Siswa</title>
<link href="../bootstrap.min.css" rel="stylesheet">
<link href="../style.css" rel="stylesheet">
<script src="../chart.js"></script>
</head>
<body class="container py-4">

<h3>Halo, <?= htmlspecialchars($user['name']) ?></h3>
<div class="motivasi-box">"<?= htmlspecialchars($_SESSION['motivasi']) ?>"</div>
<a href="../auth/logout.php" class="btn btn-danger btn-sm mb-4">Logout</a>

<div class="row">
  <div class="col-md-3"><div class="task-card"><h6>Total Tugas</h6><h4><?= $total_assignment ?></h4></div></div>
  <div class="col-md-3"><div class="task-card"><h6>Tugas Terkumpul</h6><h4><?= $total_submitted ?></h4></div></div>
  <div class="col-md-3"><div class="task-card"><h6>Terlambat</h6><h4><?= $total_late ?></h4></div></div>
  <div class="col-md-3"><div class="task-card"><h6>Rata-rata Nilai</h6><h4><?= $avg_score ?></h4></div></div>
</div>

<hr>
<h4>📊 Grafik Perkembangan Nilai</h4>

<canvas id="scoreChart" height="120"></canvas>
<script>
const ctx = document.getElementById('scoreChart').getContext('2d');

const dataNilai = <?= json_encode(array_column($chartData, 'score')) ?>;
const labelNilai = <?= json_encode(array_column($chartData, 'title')) ?>;

new Chart(ctx, {
  type: 'line',
  data: {
    labels: labelNilai,
    datasets: [{
      label: "Perkembangan Nilai Kamu",
      data: dataNilai,
      borderWidth: 4,
      tension: 0.4,
      fill: false
    }]
  },
  options: {
    responsive: true
  }
});
</script>


<hr>
<h4>📝 Detail Nilai Tugas</h4>
<table class="table">
  <tr><th>Tugas</th><th>Nilai</th><th>Deadline</th><th>Status</th><th>Dikumpul</th></tr>
  <?php foreach($nilai as $n): ?>
  <tr>
    <td><?= htmlspecialchars($n['title']) ?></td>
    <td><?= $n['score']??'-' ?></td>
    <td><?= $n['due_date'] ?></td>
    <td><?= $n['late'] ? "<span class='text-danger fw-bold'>Terlambat</span>" : "<span class='text-success'>Tepat Waktu</span>" ?></td>
    <td><?= $n['created_by'] ?></td>
  </tr>
  <?php endforeach; ?>
</table>

<hr>
<h4>🔔 Riwayat Aktivitas Terbaru</h4>
<ul class="list-group mb-4">
  <?php foreach($log as $l): ?>
    <li class="list-group-item"><?= htmlspecialchars($l['activity']) ?> — <small><?= $l['created_by'] ?></small></li>
  <?php endforeach; ?>
</ul>

</body>
</html>
<a href="statistik_siswa.php" class="btn btn-dark btn-sm mt-3">📊 Lihat Statistik & Pencapaian Lengkap</a>
