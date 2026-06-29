<?php
require __DIR__ . '/../config.php';
$pdo=db_connect();
require_login();
$u=current_user();
$id=$u['id'];
$st=$pdo->prepare("SELECT a.title,a.due_date FROM assignment a JOIN submission s ON a.id=s.assignment_id WHERE s.user_id=? AND s.late=1");
$st->execute([$id]);
$n=$st->fetchAll();
foreach($n as $x) echo "<div class='alert alert-warning'>Tugas <b>{$x['title']}</b> terlambat! Batas: {$x['due_date']}</div>";
?>
<link rel="stylesheet" href="../style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
