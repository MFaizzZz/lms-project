<?php
$host = "localhost";
$db   = "lms_db";
$user = "root";
$pass = "";

$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (Exception $e) {
    die("Koneksi database gagal");
}

function db_connect() {
  global $pdo;
  return $pdo;
}

function require_login() {
  session_start();
  if (!isset($_SESSION['login'])) {
      header("Location: login.php");
      exit;
  }
}

function current_user() {
  return $_SESSION;
}
?>
<link rel="stylesheet" href="style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
