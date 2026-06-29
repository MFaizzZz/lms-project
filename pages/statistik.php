<?php
require __DIR__ . '/../config.php';
require_login();
$pdo = db_connect();
$user = current_user();

if ($user['role'] !== 'teacher') {
    die('Akses Ditolak!');
}

$data = $pdo->prepare("SELECT a.title,
        COUNT(s.id) as total,
        SUM(s.late) as terlambat
        FROM assignment a
        LEFT JOIN submission s ON a.id = s.assignment_id
        WHERE a.created_by = ?
        GROUP BY a.id ORDER BY a.created_at DESC");
$data->execute([$user['id']]);
$data = $data->fetchAll(PDO::FETCH_ASSOC);
?>

<!doctype html>
<html>
<head>
<meta charset='utf-8'>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="../chart.js"></script>
<link rel="stylesheet" href="../style.css">
<title>Statistik Pengumpulan</title>
</head>
<body class="container py-4">
<h3>Statistik Pengumpulan Tugas</h3>

<table class="table">
<tr><th>Tugas</th><th>Total Submit</th><th>Terlambat</th></tr>
<?php foreach($data as $d){
  echo "<tr><td>{$d['title']}</td><td>{$d['total']}</td><td>{$d['terlambat']}</td></tr>";
}?>
</table>

<canvas id="chart"></canvas>
<script>
new Chart(document.getElementById('chart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($data,"title")) ?>,
    datasets: [{
      label: 'Total Submit',
      data: <?= json_encode(array_column($data,"total")) ?>
    }]
  }
});
</script>

</body>
</html>
<link rel="stylesheet" href="../style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
