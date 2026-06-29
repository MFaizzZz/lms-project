<?php
require __DIR__ . '/../config.php';
require_login();
$pdo = db_connect();
$user = current_user();
 
if ($user['role'] !== 'teacher') die("Akses ditolak!");
 
$msg = '';
$msg_type = '';

function ensureNilaiAkademikClassSupport(PDO $pdo): bool
{
    $hasClassId = (bool) $pdo->query("SHOW COLUMNS FROM nilai_akademik LIKE 'class_id'")->fetch(PDO::FETCH_ASSOC);
    if ($hasClassId) {
        return true;
    }

    try {
        $pdo->exec("
            ALTER TABLE nilai_akademik
            ADD COLUMN class_id INT NULL AFTER user_id,
            DROP INDEX uniq_user,
            ADD UNIQUE KEY uniq_user_class (user_id, class_id),
            ADD KEY idx_nilai_akademik_class (class_id)
        ");
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

$nilai_per_class_supported = ensureNilaiAkademikClassSupport($pdo);
$task_score_expr = "COALESCE(s.nilai, NULLIF(s.nilai_angka, 0))";
 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_nilai'])) {
    $student_id = intval($_POST['student_id']);
    $class_id   = intval($_POST['class_id'] ?? 0);
    $nilai_uts_input = trim($_POST['nilai_uts'] ?? '');
    $nilai_uas_input = trim($_POST['nilai_uas'] ?? '');
    $nilai_uts  = $nilai_uts_input === '' ? null : floatval($nilai_uts_input);
    $nilai_uas  = $nilai_uas_input === '' ? null : floatval($nilai_uas_input);
 
    
    if ($nilai_uts !== null) {
        $nilai_uts = max(0, min(100, $nilai_uts));
    }
    if ($nilai_uas !== null) {
        $nilai_uas = max(0, min(100, $nilai_uas));
    }
 
    if ($nilai_per_class_supported && $class_id > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO nilai_akademik (user_id, class_id, nilai_uts, nilai_uas)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE nilai_uts = VALUES(nilai_uts), nilai_uas = VALUES(nilai_uas), updated_at = NOW()
        ");
        $stmt->execute([$student_id, $class_id, $nilai_uts, $nilai_uas]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO nilai_akademik (user_id, nilai_uts, nilai_uas)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE nilai_uts = VALUES(nilai_uts), nilai_uas = VALUES(nilai_uas), updated_at = NOW()
        ");
        $stmt->execute([$student_id, $nilai_uts, $nilai_uas]);
    }
 
    
    $sname = $pdo->prepare("SELECT name FROM user WHERE id=?");
    $sname->execute([$student_id]);
    $sname = $sname->fetchColumn();
    $pdo->prepare("INSERT INTO activity_log(user_id,activity,created_at) VALUES(?,?,NOW())")
        ->execute([$user['id'], "Input nilai UTS=" . ($nilai_uts ?? '-') . ", UAS=" . ($nilai_uas ?? '-') . " untuk siswa: $sname"]);
 
    $msg = "Nilai berhasil disimpan untuk <b>$sname</b>!";
    $msg_type = 'success';
}
 

$class_id_filter = intval($_GET['class_id'] ?? 0);
 

$stmt = $pdo->prepare("SELECT * FROM class WHERE created_by=? ORDER BY class_name");
$stmt->execute([$user['id']]);
$classes = $stmt->fetchAll();
 

if (!$class_id_filter && !empty($classes)) {
    $class_id_filter = $classes[0]['id'];
}
 
$students = [];
if ($class_id_filter) {
    if ($nilai_per_class_supported) {
        $stmt = $pdo->prepare("
            SELECT
                u.id,
                u.name,
                u.email,
                avg_t.avg_tugas,
                COALESCE(na_class.nilai_uts, na_legacy.nilai_uts) AS nilai_uts,
                COALESCE(na_class.nilai_uas, na_legacy.nilai_uas) AS nilai_uas,
                CASE
                    WHEN avg_t.avg_tugas IS NOT NULL
                      OR COALESCE(na_class.nilai_uts, na_legacy.nilai_uts) IS NOT NULL
                      OR COALESCE(na_class.nilai_uas, na_legacy.nilai_uas) IS NOT NULL
                    THEN ROUND(
                        (COALESCE(avg_t.avg_tugas,0) * 0.4) +
                        (COALESCE(COALESCE(na_class.nilai_uts, na_legacy.nilai_uts),0) * 0.3) +
                        (COALESCE(COALESCE(na_class.nilai_uas, na_legacy.nilai_uas),0) * 0.3),
                        1
                    )
                    ELSE NULL
                END AS nilai_akhir
            FROM student_class e
            JOIN user u ON e.user_id = u.id
            LEFT JOIN nilai_akademik na_class ON na_class.user_id = u.id AND na_class.class_id = ?
            LEFT JOIN nilai_akademik na_legacy ON na_legacy.user_id = u.id AND na_legacy.class_id IS NULL
            LEFT JOIN (
                SELECT s.user_id, ROUND(AVG($task_score_expr),1) AS avg_tugas
                FROM submission s
                JOIN assignment a ON s.assignment_id = a.id
                WHERE a.class_id = ? AND $task_score_expr IS NOT NULL
                GROUP BY s.user_id
            ) avg_t ON avg_t.user_id = u.id
            WHERE e.class_id = ?
            ORDER BY u.name ASC
        ");
        $stmt->execute([$class_id_filter, $class_id_filter, $class_id_filter]);
    } else {
        $stmt = $pdo->prepare("
            SELECT
                u.id,
                u.name,
                u.email,
                avg_t.avg_tugas,
                na.nilai_uts,
                na.nilai_uas,
                CASE
                    WHEN avg_t.avg_tugas IS NOT NULL
                      OR na.nilai_uts IS NOT NULL
                      OR na.nilai_uas IS NOT NULL
                    THEN ROUND(
                        (COALESCE(avg_t.avg_tugas,0) * 0.4) +
                        (COALESCE(na.nilai_uts,0) * 0.3) +
                        (COALESCE(na.nilai_uas,0) * 0.3),
                        1
                    )
                    ELSE NULL
                END AS nilai_akhir
            FROM student_class e
            JOIN user u ON e.user_id = u.id
            LEFT JOIN nilai_akademik na ON na.user_id = u.id
            LEFT JOIN (
                SELECT s.user_id, ROUND(AVG($task_score_expr),1) AS avg_tugas
                FROM submission s
                JOIN assignment a ON s.assignment_id = a.id
                WHERE a.class_id = ? AND $task_score_expr IS NOT NULL
                GROUP BY s.user_id
            ) avg_t ON avg_t.user_id = u.id
            WHERE e.class_id = ?
            ORDER BY u.name ASC
        ");
        $stmt->execute([$class_id_filter, $class_id_filter]);
    }
    $students = $stmt->fetchAll();
}
 

$active_class = null;
foreach ($classes as $c) {
    if ($c['id'] == $class_id_filter) { $active_class = $c; break; }
}
 
function gradeInfo($n) {
    if ($n >= 90) return ['A', '#22c55e'];
    if ($n >= 80) return ['B', '#3b82f6'];
    if ($n >= 70) return ['C', '#f59e0b'];
    if ($n >= 60) return ['D', '#f97316'];
    return ['E', '#ef4444'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Input Nilai — SIPANDA</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
 
:root {
  --purple:        #7c3aed;
  --purple-dark:   #5b21b6;
  --purple-light:  #8b5cf6;
  --purple-pale:   rgba(124,58,237,.08);
  --purple-border: rgba(124,58,237,.2);
  --border:        #e8edf3;
  --text:          #0f172a;
  --text-sub:      #475569;
  --text-muted:    #94a3b8;
  --success:       #10b981;
  --bg:            #f4f6fb;
  --surface:       #ffffff;
  --radius:        14px;
  --sidebar-w:     240px;
}
 
html, body { background: var(--bg); color: var(--text); font-family: 'Plus Jakarta Sans', sans-serif; line-height: 1.6; }
 
.layout { display: flex; min-height: 100vh; }
 

.sidebar {
  width: var(--sidebar-w); flex-shrink: 0;
  background: linear-gradient(180deg, #280a59, #7c3aed);
  padding: 24px 14px;
  display: flex; flex-direction: column;
  position: sticky; top: 0; height: 100vh; overflow-y: auto;
  transition: transform .3s ease;
  z-index: 100;
}
.sidebar-close {
  display: none;
  position: absolute;
  top: 16px;
  right: 14px;
  width: 32px;
  height: 32px;
  border: none;
  border-radius: 8px;
  background: rgba(255,255,255,.15);
  color: #fff;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  z-index: 2;
}
.sidebar-close svg { width: 16px; height: 16px; }
.sidebar-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.45);
  z-index: 99;
}
.sidebar-overlay.active { display: block; }
.sidebar-logo { display: flex; align-items: center; gap: 10px; padding: 0 8px; margin-bottom: 32px; }
.logo-mark { width: 36px; height: 36px; background: #6823de; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
.logo-mark img { width: 22px; height: 22px; object-fit: contain; }
.sidebar-logo span { font-size: 1rem; font-weight: 800; color: #fff; }
.nav-label { font-size: .68rem; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: rgba(255,255,255,0.5); padding: 0 10px; margin: 6px 0; }
.nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; color: rgba(255,255,255,.75); text-decoration: none; font-size: .855rem; font-weight: 600; transition: all .15s; margin-bottom: 2px; border: 1px solid transparent; }
.nav-item svg { width: 16px; height: 16px; flex-shrink: 0; }
.nav-item:hover { background: rgba(255,255,255,.1); color: #fff; }
.nav-item.active { background: rgba(255,255,255,.15); color: #fff; border-color: rgba(255,255,255,.2); }
.sidebar-spacer { flex: 1; }
.logout-card { background: rgb(249,249,249); border-radius: 8px; padding: 6px; margin-top: 12px; }
.nav-item.logout { color: #ff0000; }
.nav-item.logout:hover { background: rgba(232,193,193,.33); color: #f60c0c; }
 

.main-wrap { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
.topbar { height: 60px; background: var(--surface); border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; padding: 0 36px; position: sticky; top: 0; z-index: 10; }
.topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
.topbar-title { font-size: .95rem; font-weight: 700; }
.topbar-user { display: flex; align-items: center; gap: 10px; font-size: .84rem; color: var(--text-sub); font-weight: 600; }
.avatar { width: 34px; height: 34px; background: linear-gradient(135deg, var(--purple), var(--purple-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: .78rem; font-weight: 700; }
.btn-hamburger {
  display: none;
  background: none;
  border: none;
  cursor: pointer;
  padding: 6px;
  border-radius: 8px;
  color: var(--text);
  transition: background .15s;
}
.btn-hamburger:hover { background: var(--bg); }
.btn-hamburger svg { width: 22px; height: 22px; display: block; }
 

.main { flex: 1; padding: 28px 36px; overflow-y: auto; }
 

.btn-back { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 20px; background: #fff; padding: 8px 16px; border-radius: 10px; text-decoration: none; color: var(--purple); font-weight: 600; font-size: .85rem; border: 1px solid var(--purple-border); transition: .2s; }
.btn-back:hover { background: var(--purple); color: #fff; }
 

.welcome { background: linear-gradient(135deg, #280a59 0%, #7c3aed 60%, #a855f7 100%); border-radius: var(--radius); padding: 22px 28px; margin-bottom: 24px; position: relative; overflow: hidden; }
.welcome::before { content:""; position:absolute; top:-50px; right:-50px; width:180px; height:180px; background:rgba(255,255,255,.06); border-radius:50%; }
.welcome h2 { font-size: 1.2rem; font-weight: 800; color: #fff; margin-bottom: 3px; }
.welcome p { font-size: .85rem; color: rgba(255,255,255,.75); }
 

.alert { padding: 12px 18px; border-radius: 10px; font-size: .875rem; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.alert-success { background: #f0fdf4; border: 1px solid #86efac; color: #15803d; }
 

.kelas-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 22px; }
.kelas-tab { padding: 8px 18px; border-radius: 10px; font-size: .82rem; font-weight: 700; text-decoration: none; border: 1.5px solid var(--border); color: var(--text-sub); background: #fff; transition: .2s; }
.kelas-tab:hover { border-color: var(--purple-border); color: var(--purple); }
.kelas-tab.active { background: var(--purple); color: #fff; border-color: var(--purple); }
 

.section-label { font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 14px; }
 

.table-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; }
 
.table-head { display: grid; grid-template-columns: 2fr 1fr 120px 120px 100px 160px; gap: 0; background: #1e1b4b; padding: 14px 20px; }
.th { font-size: .73rem; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; color: rgba(255,255,255,.7); }
 
.student-row { display: grid; grid-template-columns: 2fr 1fr 120px 120px 100px 160px; gap: 0; align-items: center; padding: 14px 20px; border-bottom: 1px solid #f1f5f9; transition: background .15s; }
.student-row:last-child { border-bottom: none; }
.student-row:hover { background: #faf9ff; }
 
.student-name { font-weight: 700; font-size: .88rem; color: var(--text); }
.student-email { font-size: .73rem; color: var(--text-muted); margin-top: 1px; }
.avg-tugas { font-size: .88rem; font-weight: 700; color: #6d28d9; }
 

.nilai-input { width: 90px; padding: 7px 10px; border: 1.5px solid var(--border); border-radius: 8px; font-family: inherit; font-size: .875rem; font-weight: 700; color: var(--text); outline: none; transition: .2s; text-align: center; background: var(--bg); }
.nilai-input:focus { border-color: var(--purple); background: #fff; box-shadow: 0 0 0 3px rgba(124,58,237,.08); }
 

.grade-badge { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; font-weight: 800; font-size: .9rem; color: #fff; }
 

.btn-save { padding: 7px 14px; border-radius: 8px; background: var(--purple); color: #fff; font-family: inherit; font-size: .78rem; font-weight: 700; border: none; cursor: pointer; transition: .2s; display: inline-flex; align-items: center; gap: 5px; }
.btn-save:hover { background: #6d28d9; transform: translateY(-1px); }
.btn-save svg { width: 13px; }
.btn-print { padding: 7px 14px; border-radius: 8px; background: #eff6ff; color: #2563eb; border: 1px solid #93c5fd; font-family: inherit; font-size: .78rem; font-weight: 700; cursor: pointer; transition: .2s; display: inline-flex; align-items: center; justify-content: center; gap: 5px; }
.btn-print:hover { background: #2563eb; color: #fff; }
.btn-print svg { width: 13px; }
.btn-export { padding: 9px 16px; border-radius: 10px; background: #059669; color: #fff; border: none; font-family: inherit; font-size: .82rem; font-weight: 700; cursor: pointer; transition: .2s; display: inline-flex; align-items: center; gap: 6px; }
.btn-export:hover { background: #047857; }
.btn-export svg { width: 14px; height: 14px; }
.action-stack { display: flex; flex-direction: column; gap: 8px; align-items: flex-start; }
.table-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
 

.empty-state { padding: 48px; text-align: center; color: var(--text-muted); font-size: .875rem; }
.empty-state svg { width: 48px; margin-bottom: 12px; opacity: .3; }
 

.summary-row { display: grid; grid-template-columns: repeat(3,1fr); gap: 14px; margin-bottom: 22px; }
.sum-card { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 16px 20px; }
.sum-label { font-size: .73rem; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; color: var(--text-muted); margin-bottom: 4px; }
.sum-val { font-size: 1.5rem; font-weight: 800; color: var(--text); }

@media (max-width: 900px) {
  .summary-row { grid-template-columns: repeat(2,1fr); }
  .main { padding: 20px; }
}

@media (max-width: 768px) {
  .sidebar {
    position: fixed;
    left: 0;
    top: 0;
    height: 100%;
    transform: translateX(-100%);
    box-shadow: 4px 0 24px rgba(0,0,0,.25);
  }
  .sidebar.open { transform: translateX(0); }
  .sidebar-close { display: flex; }
  .btn-hamburger { display: flex; }
  .layout { display: block; }
  .main-wrap { min-height: 100vh; }
  .topbar { height: 56px; padding: 0 16px; }
  .topbar-user { font-size: 0; gap: 8px; }
  .avatar { width: 30px; height: 30px; font-size: .72rem; }
  .main { padding: 16px 14px; }
  .btn-back { display: none; }
  .welcome { padding: 18px; margin-bottom: 18px; }
  .welcome h2 { font-size: 1.05rem; }
  .welcome p { font-size: .8rem; }
  .kelas-tabs { flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; -webkit-overflow-scrolling: touch; }
  .kelas-tab { white-space: nowrap; }
  .summary-row { grid-template-columns: 1fr; gap: 10px; }
  .sum-card { padding: 14px 16px; }
  .table-toolbar { align-items: stretch; }
  .table-toolbar > div { display: none; }
  .btn-export { width: 100%; justify-content: center; min-height: 42px; }
  .table-card { border: none; background: transparent; overflow: visible; }
  .table-head { display: none; }
  .student-row {
    display: block;
    padding: 14px;
    margin-bottom: 12px;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 1px 4px rgba(15,23,42,.06);
  }
  .student-row > div { margin-bottom: 12px; }
  .student-row > div:last-child { margin-bottom: 0; }
  .student-row > div:nth-child(n+2) {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }
  .student-row > div:nth-child(2)::before { content: "Nilai Tugas"; }
  .student-row > div:nth-child(3)::before { content: "Nilai UTS"; }
  .student-row > div:nth-child(4)::before { content: "Nilai UAS"; }
  .student-row > div:nth-child(5)::before { content: "Nilai Akhir"; }
  .student-row > div:nth-child(n+2)::before {
    color: var(--text-muted);
    font-size: .74rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .5px;
  }
  .nilai-input { width: 120px; font-size: 16px; padding: 9px 10px; }
  .action-stack {
    flex-direction: row;
    align-items: stretch;
    width: 100%;
  }
  .btn-save,
  .btn-print {
    flex: 1;
    min-height: 42px;
    justify-content: center;
  }
}

@media (max-width: 420px) {
  .topbar-title { font-size: .86rem; }
  .action-stack { flex-direction: column; }
}
</style>
</head>
<body>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
<div class="layout">
 

<aside class="sidebar" id="sidebar">
  <button class="sidebar-close" onclick="closeSidebar()" aria-label="Tutup menu">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
  </button>
  <div class="sidebar-logo">
    <div class="logo-mark"><img src="../assets/SIPANDA.png" alt="Logo"></div>
    <span>SIPANDA</span>
  </div>
  <span class="nav-label">Menu</span>
  <a href="teacher.php" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
    Dashboard
  </a>
  <a href="input_nilai.php" class="nav-item active">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
    Input Nilai
  </a>
  <a href="kelola_siswa.php" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
    Siswa
  </a>
  <div class="sidebar-spacer"></div>
  <div class="logout-card">
    <a href="../auth/logout.php" class="nav-item logout">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Logout
    </a>
  </div>
</aside>
 

<div class="main-wrap">
  <div class="topbar">
    <div class="topbar-left">
      <button class="btn-hamburger" onclick="openSidebar()" aria-label="Buka menu">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><line x1="3" y1="5" x2="21" y2="5"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="3" y1="20" x2="21" y2="20"/></svg>
      </button>
      <span class="topbar-title">Input Nilai UTS & UAS</span>
    </div>
    <div class="topbar-user">
      <div class="avatar"><?= strtoupper(substr($user['name'],0,2)) ?></div>
      <?= htmlspecialchars($user['name']) ?>
    </div>
  </div>
 
  <main class="main">
    <a href="teacher.php" class="btn-back">← Kembali ke Dashboard</a>
 
    
    <div class="welcome">
      <h2>Input Nilai Siswa</h2>
      <p>Masukkan nilai UTS dan UAS untuk setiap siswa. Nilai akhir dihitung otomatis.</p>
    </div>
 
    
    <?php if ($msg): ?>
    <div class="alert alert-success">
      ✅ <?= $msg ?>
    </div>
    <?php endif; ?>
 
    
    <?php if (empty($classes)): ?>
      <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius);padding:40px;text-align:center;color:var(--text-muted);">
        Belum ada kelas. Buat kelas terlebih dahulu di Dashboard.
      </div>
    <?php else: ?>
 
    <p class="section-label">Pilih Kelas</p>
    <div class="kelas-tabs">
      <?php foreach ($classes as $c): ?>
      <a href="?class_id=<?= $c['id'] ?>" class="kelas-tab <?= $c['id']==$class_id_filter ? 'active' : '' ?>">
        <?= htmlspecialchars($c['class_name']) ?> — <?= htmlspecialchars($c['subject']) ?>
      </a>
      <?php endforeach; ?>
    </div>
 
    
    <?php if (!empty($students)):
      $total_s = count($students);
      $sudah = array_filter($students, fn($s) => $s['nilai_akhir'] !== null || $s['avg_tugas'] !== null || $s['nilai_uts'] !== null || $s['nilai_uas'] !== null);
      $nilai_akhir_tersedia = array_values(array_filter(array_column($students, 'nilai_akhir'), fn($n) => $n !== null));
      $avg_akhir = !empty($nilai_akhir_tersedia) ? round(array_sum($nilai_akhir_tersedia) / count($nilai_akhir_tersedia), 1) : null;
    ?>
    <div class="summary-row">
      <div class="sum-card">
        <div class="sum-label">Total Siswa</div>
        <div class="sum-val"><?= $total_s ?></div>
      </div>
      <div class="sum-card">
        <div class="sum-label">Sudah Dinilai</div>
        <div class="sum-val" style="color:#15803d;"><?= count($sudah) ?></div>
      </div>
      <div class="sum-card">
        <div class="sum-label">Rata-rata Nilai Akhir</div>
        <div class="sum-val" style="color:#7c3aed;"><?= $avg_akhir ?: '—' ?></div>
      </div>
    </div>
    <?php endif; ?>
 
    
    <p class="section-label">Daftar Siswa<?= $active_class ? ' — '.$active_class['class_name'].' ('.$active_class['subject'].')' : '' ?></p>
    <?php if (!empty($students) && $active_class): ?>
    <div class="table-toolbar">
      <div></div>
      <button type="button" class="btn-export" onclick="printActiveClassGrades()">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        Cetak Nilai Kelas
      </button>
    </div>
    <?php endif; ?>
    <div class="table-card">
      <div class="table-head">
        <span class="th">Siswa</span>
        <span class="th">Nilai Tugas</span>
        <span class="th">Nilai UTS</span>
        <span class="th">Nilai UAS</span>
        <span class="th">Nilai Akhir</span>
        <span class="th">Aksi</span>
      </div>
 
      <?php if (empty($students)): ?>
      <div class="empty-state">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        <div>Belum ada siswa terdaftar di kelas ini.</div>
      </div>
      <?php else: foreach ($students as $s):
        [$grade, $gcolor] = gradeInfo($s['nilai_akhir']);
        $avgTugasDisplay = $s['avg_tugas'] !== null ? number_format((float) $s['avg_tugas'], 1) : 'â€”';
        $nilaiUtsDisplay = $s['nilai_uts'] !== null ? number_format((float) $s['nilai_uts'], 1) : 'â€”';
        $nilaiUasDisplay = $s['nilai_uas'] !== null ? number_format((float) $s['nilai_uas'], 1) : 'â€”';
        $nilaiAkhirDisplay = $s['nilai_akhir'] !== null ? number_format((float) $s['nilai_akhir'], 1) : 'â€”';
        $gradeDisplay = $s['nilai_akhir'] !== null ? $grade : 'â€”';
      ?>
      <form method="POST">
        <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
        <input type="hidden" name="class_id" value="<?= $class_id_filter ?>">
        <input type="hidden" name="save_nilai" value="1">
        <div class="student-row">
 
          
          <div>
            <div class="student-name"><?= htmlspecialchars($s['name']) ?></div>
            <div class="student-email"><?= htmlspecialchars($s['email']) ?></div>
          </div>
 
          
          <div class="avg-tugas"><?= $s['avg_tugas'] ?: '—' ?></div>
 
          
          <div>
            <input type="number" name="nilai_uts" class="nilai-input"
              min="0" max="100" step="0.5"
              value="<?= $s['nilai_uts'] !== null ? rtrim(rtrim(number_format((float) $s['nilai_uts'], 1, '.', ''), '0'), '.') : '' ?>"
              placeholder="0–100">
          </div>
 
          
          <div>
            <input type="number" name="nilai_uas" class="nilai-input"
              min="0" max="100" step="0.5"
              value="<?= $s['nilai_uas'] !== null ? rtrim(rtrim(number_format((float) $s['nilai_uas'], 1, '.', ''), '0'), '.') : '' ?>"
              placeholder="0–100">
          </div>
 
          
          <div style="display:flex;align-items:center;gap:8px;">
            <span style="font-weight:800;font-size:.9rem;">
              <?= $s['nilai_akhir'] ?: '—' ?>
            </span>
            <?php if ($s['nilai_akhir'] !== null): ?>
            <span class="grade-badge" style="background:<?= $gcolor ?>;"><?= $grade ?></span>
            <?php endif; ?>
          </div>
 
          
          <div class="action-stack">
            <button type="submit" class="btn-save">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
              Simpan
            </button>
            <button type="button" class="btn-print"
              data-name="<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>"
              data-email="<?= htmlspecialchars($s['email'], ENT_QUOTES) ?>"
              data-class="<?= htmlspecialchars(($active_class['class_name'] ?? '') . ' - ' . ($active_class['subject'] ?? ''), ENT_QUOTES) ?>"
              data-tugas="<?= htmlspecialchars($avgTugasDisplay, ENT_QUOTES) ?>"
              data-uts="<?= htmlspecialchars($nilaiUtsDisplay, ENT_QUOTES) ?>"
              data-uas="<?= htmlspecialchars($nilaiUasDisplay, ENT_QUOTES) ?>"
              data-akhir="<?= htmlspecialchars($nilaiAkhirDisplay, ENT_QUOTES) ?>"
              data-grade="<?= htmlspecialchars($gradeDisplay, ENT_QUOTES) ?>"
              onclick="printStudentGrade(this)">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
              Cetak
            </button>
          </div>
        </div>
      </form>
      <?php endforeach; endif; ?>
    </div>
 
    
    <div style="margin-top:16px;padding:14px 20px;background:#fff;border:1px solid var(--purple-border);border-radius:12px;font-size:.8rem;color:var(--text-sub);">
      <b style="color:var(--purple);">📐 Formula Nilai Akhir:</b>
      &nbsp; (Rata-rata Tugas × 40%) + (UTS × 30%) + (UAS × 30%)
      &nbsp;|&nbsp; <b>A</b> ≥90 &nbsp; <b>B</b> ≥80 &nbsp; <b>C</b> ≥70 &nbsp; <b>D</b> ≥60 &nbsp; <b>E</b> &lt;60
    </div>
 
    <?php endif; ?>
  </main>
</div>
 
</div>
<script>
function openSidebar() {
  document.getElementById('sidebar').classList.add('open');
  document.getElementById('sidebarOverlay').classList.add('active');
  document.body.style.overflow = 'hidden';
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('active');
  document.body.style.overflow = '';
}
function openPrintWindow(title, bodyHtml) {
  const win = window.open('', '_blank', 'width=900,height=700');
  if (!win) return;
  win.document.write(`
    <!DOCTYPE html>
    <html>
    <head>
      <title>${title}</title>
      <style>
        body { font-family: Arial, sans-serif; color: #111827; padding: 28px; }
        h1 { font-size: 20px; margin: 0 0 6px; }
        .muted { color: #64748b; font-size: 12px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th { background: #1e1b4b; color: #fff; text-align: left; font-size: 12px; padding: 10px; }
        td { border: 1px solid #e5e7eb; padding: 10px; font-size: 13px; }
        .summary { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin: 18px 0; }
        .box { border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px; }
        .label { color: #64748b; font-size: 11px; text-transform: uppercase; font-weight: 700; margin-bottom: 4px; }
        .value { font-weight: 700; }
        .grade { font-size: 18px; font-weight: 800; }
        @media print { body { padding: 0; } }
      </style>
    </head>
    <body>${bodyHtml}</body>
    </html>
  `);
  win.document.close();
  win.focus();
  win.print();
}

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;'
  }[char]));
}

function printActiveClassGrades() {
  const rows = Array.from(document.querySelectorAll('.btn-print')).map(button => {
    const data = button.dataset;
    return `
      <tr>
        <td>${escapeHtml(data.name)}</td>
        <td>${escapeHtml(data.tugas)}</td>
        <td>${escapeHtml(data.uts)}</td>
        <td>${escapeHtml(data.uas)}</td>
        <td>${escapeHtml(data.akhir)}</td>
        <td>${escapeHtml(data.grade)}</td>
      </tr>
    `;
  }).join('');

  const classTitle = document.querySelector('.kelas-tab.active')?.textContent?.trim() || 'Laporan Nilai Kelas';
  openPrintWindow('Laporan Nilai Kelas', `
    <h1>${escapeHtml(classTitle)}</h1>
    <div class="muted">SIPANDA</div>
    <table>
      <thead><tr><th>Siswa</th><th>Tugas</th><th>UTS</th><th>UAS</th><th>Nilai Akhir</th><th>Grade</th></tr></thead>
      <tbody>${rows}</tbody>
    </table>
  `);
}

function printStudentGrade(button) {
  const data = button.dataset;
  openPrintWindow('Nilai ' + data.name, `
    <h1>Laporan Nilai Siswa</h1>
    <div class="muted">SIPANDA</div>
    <div class="summary">
      <div class="box"><div class="label">Nama</div><div class="value">${escapeHtml(data.name)}</div></div>
      <div class="box"><div class="label">Email</div><div class="value">${escapeHtml(data.email)}</div></div>
      <div class="box"><div class="label">Kelas</div><div class="value">${escapeHtml(data.class)}</div></div>
      <div class="box"><div class="label">Grade</div><div class="value">${escapeHtml(data.grade)}</div></div>
    </div>
    <table>
      <thead><tr><th>Tugas</th><th>UTS</th><th>UAS</th><th>Nilai Akhir</th></tr></thead>
      <tbody><tr><td>${escapeHtml(data.tugas)}</td><td>${escapeHtml(data.uts)}</td><td>${escapeHtml(data.uas)}</td><td class="grade">${escapeHtml(data.akhir)}</td></tr></tbody>
    </table>
  `);
}
</script>
</body>
</html>


