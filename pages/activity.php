<?php
require __DIR__ . '/../config.php';
$pdo = db_connect();
require_login();
$u = current_user();
$logs = $pdo->prepare("SELECT l.*, u.name FROM activity_log l JOIN user u ON l.user_id = u.id ORDER BY l.created_at DESC LIMIT 200");
$logs->execute();
$logs = $logs->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Riwayat Aktivitas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
</head>
<body class="container py-4">
<h3>Riwayat Aktivitas (Terbaru)</h3>
<table class="table table-striped">
<tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th></tr>
<?php foreach($logs as $l): ?>
  <tr>
    <td><?=$l['created_at']?></td>
    <td><?=$l['name']?></td>
    <td><?=htmlspecialchars($l['activity'])?></td>
  </tr>
<?php endforeach; ?>
</table>
</body>
</html>
<link rel="stylesheet" href="../style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
