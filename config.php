<?php
define('APP_ROOT', __DIR__);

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
      header("Location: " . app_url("auth/login.php"));
      exit;
  }
}

function current_user() {
  return $_SESSION;
}

function app_url(string $path = ""): string {
  $scriptDir = str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? ""));
  $section = basename($scriptDir);

  if (in_array($section, ["auth", "admin", "teacher", "student", "pages", "api"], true)) {
    $scriptDir = dirname($scriptDir);
  }

  $base = rtrim($scriptDir, "/");
  return ($base === "" ? "" : $base) . "/" . ltrim($path, "/");
}
?>
