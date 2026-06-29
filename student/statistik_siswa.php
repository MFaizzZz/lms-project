<?php
require __DIR__ . '/../config.php';
require_login();
 
$pdo = db_connect();
$user = current_user();
 
if ($user['role'] !== 'student') die("Akses ditolak!");
 
$uid = $user['id'];
$nilai_per_class_supported = (bool) $pdo->query("SHOW COLUMNS FROM nilai_akademik LIKE 'class_id'")->fetch(PDO::FETCH_ASSOC);
$task_score_expr = "COALESCE(nilai, NULLIF(nilai_angka, 0))";
 
$total_assignment = $pdo->query("SELECT COUNT(*) FROM assignment")->fetchColumn();
 
$stmt = $pdo->prepare("SELECT COUNT(*) FROM submission WHERE user_id=?");
$stmt->execute([$uid]);
$total_submitted = $stmt->fetchColumn();
 
$stmt = $pdo->prepare("SELECT COUNT(*) FROM submission WHERE user_id=? AND late=1");
$stmt->execute([$uid]);
$total_late = $stmt->fetchColumn();
 
$stmt = $pdo->prepare("SELECT MAX($task_score_expr) FROM submission WHERE user_id=?");
$stmt->execute([$uid]);
$max = $stmt->fetchColumn() ?: 0;
 
$stmt = $pdo->prepare("SELECT AVG($task_score_expr) FROM submission WHERE user_id=? AND $task_score_expr IS NOT NULL");
$stmt->execute([$uid]);
$avg_tugas = round($stmt->fetchColumn() ?: 0, 1);

if ($nilai_per_class_supported) {
    $stmt = $pdo->prepare("
        SELECT ROUND(AVG(nilai_uts),1) AS nilai_uts, ROUND(AVG(nilai_uas),1) AS nilai_uas
        FROM nilai_akademik
        WHERE user_id=? AND class_id IS NOT NULL
    ");
    $stmt->execute([$uid]);
    $akademik = $stmt->fetch(PDO::FETCH_ASSOC);
    if (($akademik['nilai_uts'] ?? null) === null && ($akademik['nilai_uas'] ?? null) === null) {
        $stmt = $pdo->prepare("SELECT nilai_uts, nilai_uas FROM nilai_akademik WHERE user_id=? AND class_id IS NULL LIMIT 1");
        $stmt->execute([$uid]);
        $akademik = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} else {
    $stmt = $pdo->prepare("SELECT nilai_uts, nilai_uas FROM nilai_akademik WHERE user_id=? LIMIT 1");
    $stmt->execute([$uid]);
    $akademik = $stmt->fetch(PDO::FETCH_ASSOC);
}

$nilai_uts = $akademik ? ($akademik['nilai_uts'] ?? 0) : 0;
$nilai_uas = $akademik ? ($akademik['nilai_uas'] ?? 0) : 0;
 
$nilai_akhir = round(($avg_tugas * 0.4) + ($nilai_uts * 0.3) + ($nilai_uas * 0.3), 1);
 
function getGrade($n) {
    if ($n >= 90) return ['A', '#22c55e', 'Sangat Baik'];
    if ($n >= 80) return ['B', '#3b82f6', 'Baik'];
    if ($n >= 70) return ['C', '#f59e0b', 'Cukup'];
    if ($n >= 60) return ['D', '#f97316', 'Kurang'];
    return ['E', '#ef4444', 'Sangat Kurang'];
}
[$grade, $gradeColor, $gradeLabel] = getGrade($nilai_akhir);
 
$stmt = $pdo->prepare("
    SELECT $task_score_expr AS score, a.title
    FROM submission s
    JOIN assignment a ON s.assignment_id = a.id
    WHERE s.user_id=? AND $task_score_expr IS NOT NULL
    ORDER BY a.id ASC
");
$stmt->execute([$uid]);
$chartData = $stmt->fetchAll(PDO::FETCH_ASSOC);
 
$persen = $total_assignment ? round(($total_submitted / $total_assignment) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Statistik — SIPANDA</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
 
:root {
  --purple: #7c3aed;
  --sidebar-w: 240px;
}
 
body {
  font-family: 'Plus Jakarta Sans', sans-serif;
  background: #f8f7ff;
  color: #0f172a;
}
 
.layout { display: flex; min-height: 100vh; }
 

.sidebar {
  width: var(--sidebar-w);
  min-height: 100vh;
  background: linear-gradient(180deg, #280a59, #7c3aed);
  padding: 24px 15px;
  display: flex;
  flex-direction: column;
  position: sticky;
  top: 0;
  height: 100vh;
  overflow-y: auto;
  z-index: 200;
  flex-shrink: 0;
  transition: transform .28s cubic-bezier(.4,0,.2,1);
}
.sidebar-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 8px;
  margin-bottom: 32px;
}
.logo-mark {
  width: 36px; height: 36px;
  background: #6620d8;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.logo-mark img { width: 20px; }
.sidebar-logo span { color: #fff; font-weight: 800; }
 
.nav-label {
  font-size: .68rem;
  font-weight: 700;
  letter-spacing: 1.2px;
  text-transform: uppercase;
  color: rgba(255,255,255,.5);
  padding: 0 10px;
  margin: 6px 0;
}
.nav-item {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 12px;
  border-radius: 10px;
  color: rgba(255,255,255,.75);
  text-decoration: none;
  font-size: .855rem;
  font-weight: 600;
  transition: all .15s;
  margin-bottom: 2px;
}
.nav-item svg { width: 16px; height: 16px; flex-shrink: 0; }
.nav-item:hover { background: rgba(255,255,255,.1); color: #fff; }
.nav-item.active { background: rgba(255,255,255,.15); color: #fff; }
.sidebar-spacer { flex: 1; }
 

.sidebar-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.45);
  z-index: 199;
}
.sidebar-overlay.show { display: block; }
 

.main-wrap { flex: 1; display: flex; flex-direction: column; overflow: hidden; min-width: 0; }
 
.topbar {
  height: 60px;
  background: #fff;
  border-bottom: 1px solid #eee;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 30px;
  position: sticky;
  top: 0;
  z-index: 10;
}
.topbar-left { display: flex; align-items: center; gap: 12px; }
 
.avatar {
  width: 34px; height: 34px;
  background: #7b29ff;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  color: #fff;
  font-size: .78rem;
  font-weight: 700;
  flex-shrink: 0;
}
 

.hamburger {
  display: none;
  background: none;
  border: none;
  cursor: pointer;
  padding: 6px;
  border-radius: 8px;
  color: #0f172a;
}
.hamburger svg { width: 22px; height: 22px; display: block; }
 

.main { padding: 20px 24px; }
 

.btn-back {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 18px;
  background: #fff;
  padding: 8px 16px;
  border-radius: 10px;
  text-decoration: none;
  color: #7c3aed;
  font-weight: 600;
  font-size: .85rem;
  border: 1px solid #e9e4fd;
  transition: .2s;
}
.btn-back:hover { background: #7c3aed; color: #fff; }
 

.welcome {
  background: linear-gradient(135deg, #280a59 0%, #7c3aed 60%, #a855f7 100%);
  border-radius: 16px;
  color: #fff;
  padding: 22px 26px;
  margin-bottom: 22px;
  position: relative;
  overflow: hidden;
}
.welcome::after {
  content: '';
  position: absolute;
  right: -30px; top: -30px;
  width: 180px; height: 180px;
  background: rgba(255,255,255,.06);
  border-radius: 50%;
}
.welcome h2 { font-size: 1.3rem; font-weight: 800; margin-bottom: 4px; }
.welcome p { font-size: .875rem; opacity: .8; }
 

.section-title {
  font-size: .8rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: #9ca3af;
  margin-bottom: 12px;
  margin-top: 4px;
  display: block;
}
 

.nilai-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 22px;
}
 
.nilai-card {
  background: #fff;
  border-radius: 16px;
  padding: 20px;
  border: 1px solid #ede9fe;
  position: relative;
  overflow: hidden;
  transition: transform .2s, box-shadow .2s;
}
.nilai-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 24px rgba(124,58,237,.12);
}
.nilai-card-icon {
  width: 40px; height: 40px;
  border-radius: 12px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.2rem;
  margin-bottom: 14px;
}
.nilai-card-label {
  font-size: .75rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .8px;
  color: #9ca3af;
  margin-bottom: 6px;
}
.nilai-card-value {
  font-size: 2rem;
  font-weight: 800;
  color: #1e1b4b;
  line-height: 1;
  margin-bottom: 6px;
}
.nilai-card-sub { font-size: .75rem; color: #a0aec0; }
.nilai-card-bobot {
  position: absolute;
  top: 14px; right: 14px;
  font-size: .65rem;
  font-weight: 700;
  background: #f3f0ff;
  color: #7c3aed;
  padding: 3px 8px;
  border-radius: 20px;
}
 
.nc-tugas .nilai-card-icon { background: #ede9fe; }
.nc-tugas .nilai-card-value { color: #6d28d9; }
.nc-uts .nilai-card-icon { background: #dbeafe; }
.nc-uts .nilai-card-value { color: #1d4ed8; }
.nc-uas .nilai-card-icon { background: #dcfce7; }
.nc-uas .nilai-card-value { color: #15803d; }
.nc-akhir {
  background: linear-gradient(135deg, #280a59, #7c3aed);
  border: none;
}
.nc-akhir .nilai-card-label { color: rgba(255,255,255,.65); }
.nc-akhir .nilai-card-value { color: #fff; font-size: 2.4rem; }
.nc-akhir .nilai-card-sub { color: rgba(255,255,255,.6); }
.nc-akhir .nilai-card-bobot { background: rgba(255,255,255,.15); color: #fff; }
 

.akhir-detail {
  background: #fff;
  border-radius: 16px;
  border: 1px solid #ede9fe;
  padding: 20px 24px;
  margin-bottom: 22px;
  display: flex;
  align-items: flex-start;
  gap: 24px;
}
.grade-badge {
  width: 80px; height: 80px;
  border-radius: 20px;
  display: flex; align-items: center; justify-content: center;
  font-size: 2.4rem;
  font-weight: 800;
  color: #fff;
  flex-shrink: 0;
}
.akhir-info { flex: 1; min-width: 0; }
.akhir-info h3 { font-size: 1rem; font-weight: 700; color: #1e1b4b; margin-bottom: 4px; }
.akhir-info p { font-size: .82rem; color: #6b7280; }
.formula-row {
  display: flex;
  gap: 8px;
  align-items: center;
  flex-wrap: wrap;
  margin-top: 10px;
}
.formula-chip {
  font-size: .72rem;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 8px;
  border: 1.5px solid #e5e7eb;
  color: #374151;
}
.formula-chip.tugas { border-color: #c4b5fd; background: #f5f3ff; color: #6d28d9; }
.formula-chip.uts   { border-color: #93c5fd; background: #eff6ff; color: #1d4ed8; }
.formula-chip.uas   { border-color: #86efac; background: #f0fdf4; color: #15803d; }
.formula-op { color: #9ca3af; font-weight: 700; font-size: .85rem; }
 

.stats-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
  margin-bottom: 22px;
}
.stat-card {
  background: #fff;
  padding: 18px 20px;
  border-radius: 14px;
  border: 1px solid #ede9fe;
  display: flex;
  align-items: center;
  gap: 14px;
}
.stat-icon {
  width: 44px; height: 44px;
  border-radius: 12px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.1rem;
  flex-shrink: 0;
}
.stat-label { font-size: .75rem; color: #9ca3af; font-weight: 600; }
.stat-value { font-size: 1.5rem; font-weight: 800; color: #1e1b4b; }
 

.card {
  background: #fff;
  padding: 20px 24px;
  border-radius: 16px;
  border: 1px solid #ede9fe;
  margin-bottom: 18px;
}
.card-title {
  font-size: .9rem;
  font-weight: 700;
  color: #1e1b4b;
  margin-bottom: 14px;
  display: flex;
  align-items: center;
  gap: 8px;
}
.progress-track {
  height: 12px;
  background: #f0ebff;
  border-radius: 99px;
  overflow: hidden;
  margin-bottom: 8px;
}
.progress-fill {
  height: 100%;
  background: linear-gradient(90deg, #7c3aed, #a855f7);
  border-radius: 99px;
  transition: width 1s ease;
}
.progress-meta {
  display: flex;
  justify-content: space-between;
  font-size: .75rem;
  color: #9ca3af;
}
.chart-wrap {
  position: relative;
  height: 240px;
}
 

.mobile-nav {
  display: none;
  position: fixed;
  bottom: 0; left: 0; right: 0;
  height: 64px;
  background: #fff;
  border-top: 1px solid #eee;
  z-index: 100;
  align-items: center;
  justify-content: space-around;
  padding: 0 8px;
}
.mobile-nav-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 3px;
  text-decoration: none;
  color: #94a3b8;
  flex: 1;
  padding: 6px;
  border-radius: 10px;
  transition: color .15s;
}
.mobile-nav-item svg { width: 20px; height: 20px; }
.mobile-nav-item span { font-size: .62rem; font-weight: 600; }
.mobile-nav-item.active { color: #7c3aed; }
 

@media (max-width: 1024px) {
  .nilai-grid { grid-template-columns: repeat(2, 1fr); }
}
 
@media (max-width: 768px) {
  .sidebar {
    position: fixed;
    left: 0; top: 0; bottom: 0;
    height: 100%;
    transform: translateX(-100%);
  }
  .sidebar.open { transform: translateX(0); }
  .hamburger { display: block; }
 
  .topbar { padding: 0 16px; }
  .user-name { display: none; }
 
  .main { padding: 16px 16px 80px; }
 
  .welcome h2 { font-size: 1.1rem; }
  .welcome p { font-size: .8rem; }
 
  .nilai-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
  .nilai-card { padding: 14px; }
  .nilai-card-value { font-size: 1.6rem; }
  .nc-akhir .nilai-card-value { font-size: 1.8rem; }
 
  .akhir-detail { flex-direction: column; gap: 14px; }
  .grade-badge { width: 60px; height: 60px; font-size: 1.8rem; border-radius: 14px; }
 
  .formula-row { gap: 6px; }
  .formula-chip { font-size: .68rem; padding: 3px 8px; }
 
  .stats-row { grid-template-columns: 1fr 1fr; gap: 10px; }
  .stat-card { padding: 14px 16px; gap: 10px; }
  .stat-icon { width: 38px; height: 38px; }
  .stat-value { font-size: 1.2rem; }
 
  .card-title { font-size: .85rem; flex-wrap: wrap; gap: 6px; }
 
  .chart-wrap { height: 200px; }
 
  .mobile-nav { display: flex; }
}
 
@media (max-width: 480px) {
  .nilai-grid { grid-template-columns: 1fr 1fr; }
  .stats-row { grid-template-columns: 1fr; }
  .akhir-detail { padding: 16px; }
}
</style>
</head>
<body>
 
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
 
<div class="layout">
 

<div class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-mark">
      <img src="../assets/sipanda.png" alt="">
    </div>
    <span>SIPANDA</span>
  </div>
  <span class="nav-label">Menu</span>
  <a href="student.php" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
    Dashboard
  </a>
  <a href="statistik_siswa.php" class="nav-item active">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
    Nilai & Statistik
  </a>
  <a href="student.php#tugas" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    Tugas
  </a>
  <div class="sidebar-spacer"></div>
  <div style="background:rgb(249,249,249);border-radius:6px;padding:6px;margin-top:12px;">
    <a href="../auth/logout.php" class="nav-item" style="color:#ef4444;">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Logout
    </a>
  </div>
</div>
 

<div class="main-wrap">
  <div class="topbar">
    <div class="topbar-left">
      <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <b>Statistik Siswa</b>
    </div>
    <div style="display:flex;gap:10px;align-items:center;">
      <div class="avatar"><?= strtoupper(substr($user['name'],0,2)) ?></div>
      <span class="user-name"><?= htmlspecialchars($user['name']) ?></span>
    </div>
  </div>
 
  <div class="main">
    <a href="student.php" class="btn-back">← Kembali ke Dashboard</a>
 
    
    <div class="welcome">
      <h2>Statistik Pencapaian </h2>
      <p>Pantau perkembangan belajarmu secara menyeluruh</p>
    </div>
 
    
    <span class="section-title">Rekap Nilai</span>
    <div class="nilai-grid">
      <div class="nilai-card nc-tugas">
        <span class="nilai-card-bobot">Bobot 40%</span>
        <div class="nilai-card-icon">📝</div>
        <div class="nilai-card-label">Nilai Tugas</div>
        <div class="nilai-card-value"><?= $avg_tugas ?: '—' ?></div>
        <div class="nilai-card-sub">Rata-rata dari <?= $total_submitted ?> tugas dikumpul</div>
      </div>
      <div class="nilai-card nc-uts">
        <span class="nilai-card-bobot">Bobot 30%</span>
        <div class="nilai-card-icon">📖</div>
        <div class="nilai-card-label">Nilai UTS</div>
        <div class="nilai-card-value"><?= $nilai_uts ?: '—' ?></div>
        <div class="nilai-card-sub">Ujian Tengah Semester</div>
      </div>
      <div class="nilai-card nc-uas">
        <span class="nilai-card-bobot">Bobot 30%</span>
        <div class="nilai-card-icon">🎓</div>
        <div class="nilai-card-label">Nilai UAS</div>
        <div class="nilai-card-value"><?= $nilai_uas ?: '—' ?></div>
        <div class="nilai-card-sub">Ujian Akhir Semester</div>
      </div>
      <div class="nilai-card nc-akhir">
        <span class="nilai-card-bobot">Final</span>
        <div class="nilai-card-icon">🏆</div>
        <div class="nilai-card-label">Nilai Akhir</div>
        <div class="nilai-card-value"><?= $nilai_akhir ?: '—' ?></div>
        <div class="nilai-card-sub">Hasil perhitungan akhir</div>
      </div>
    </div>
 
    
    <div class="akhir-detail">
      <div class="grade-badge" style="background:<?= $gradeColor ?>;"><?= $grade ?></div>
      <div class="akhir-info">
        <h3>Predikat: <?= $gradeLabel ?></h3>
        <p>Nilai akhir dihitung berdasarkan formula: 40% Tugas + 30% UTS + 30% UAS</p>
        <div class="formula-row">
          <span class="formula-chip tugas"> Tugas × 40% = <?= round($avg_tugas * 0.4, 1) ?></span>
          <span class="formula-op">+</span>
          <span class="formula-chip uts"> UTS × 30% = <?= round($nilai_uts * 0.3, 1) ?></span>
          <span class="formula-op">+</span>
          <span class="formula-chip uas"> UAS × 30% = <?= round($nilai_uas * 0.3, 1) ?></span>
          <span class="formula-op">=</span>
          <span class="formula-chip" style="background:#1e1b4b;color:#fff;border-color:#1e1b4b;"> <?= $nilai_akhir ?></span>
        </div>
      </div>
    </div>
 
    
    <span class="section-title">Aktivitas Pengumpulan</span>
    <div class="stats-row">
      <div class="stat-card">
        <div class="stat-icon" style="background:#f5f3ff;">📊</div>
        <div>
          <div class="stat-label">Progress</div>
          <div class="stat-value"><?= $persen ?>%</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#fef2f2;">⏰</div>
        <div>
          <div class="stat-label">Terlambat</div>
          <div class="stat-value"><?= $total_late ?></div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#fefce8;">⭐</div>
        <div>
          <div class="stat-label">Nilai Tertinggi</div>
          <div class="stat-value"><?= $max ?></div>
        </div>
      </div>
    </div>
 
    
    <div class="card">
      <div class="card-title">
         Progress Pengumpulan Tugas
        <span style="margin-left:auto;font-size:.8rem;font-weight:600;color:#7c3aed;"><?= $total_submitted ?>/<?= $total_assignment ?> tugas</span>
      </div>
      <div class="progress-track">
        <div class="progress-fill" style="width:<?= $persen ?>%"></div>
      </div>
      <div class="progress-meta">
        <span><?= $persen ?>% selesai</span>
        <span><?= $total_assignment - $total_submitted ?> tugas belum dikumpulkan</span>
      </div>
    </div>
 
    
    <div class="card">
      <div class="card-title"> Grafik Perkembangan Nilai Tugas</div>
      <div class="chart-wrap">
        <canvas id="chart"></canvas>
      </div>
    </div>
 
  </div>
</div>
</div>
 

<nav class="mobile-nav">
  <a href="student.php" class="mobile-nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
    <span>Dashboard</span>
  </a>
  <a href="statistik_siswa.php" class="mobile-nav-item active">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
    <span>Nilai</span>
  </a>
  <a href="student.php#tugas" class="mobile-nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    <span>Tugas</span>
  </a>
  <a href="../auth/logout.php" class="mobile-nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
    <span>Keluar</span>
  </a>
</nav>
 
<script>
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('sidebarOverlay').classList.toggle('show');
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('show');
}
 
const ctx = document.getElementById('chart').getContext('2d');
const gradient = ctx.createLinearGradient(0, 0, 0, 240);
gradient.addColorStop(0, 'rgba(124,58,237,0.25)');
gradient.addColorStop(1, 'rgba(124,58,237,0.02)');
 
new Chart(ctx, {
  type: 'line',
  data: {
    labels: <?= json_encode(array_column($chartData,'title')) ?>,
    datasets: [{
      label: 'Nilai Tugas',
      data: <?= json_encode(array_column($chartData,'score')) ?>,
      borderColor: '#7c3aed',
      backgroundColor: gradient,
      borderWidth: 2.5,
      pointBackgroundColor: '#7c3aed',
      pointBorderColor: '#fff',
      pointBorderWidth: 2,
      pointRadius: 5,
      pointHoverRadius: 7,
      fill: true,
      tension: 0.4
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false },
      tooltip: {
        backgroundColor: '#1e1b4b',
        titleFont: { family: 'Plus Jakarta Sans', weight: '700' },
        bodyFont: { family: 'Plus Jakarta Sans' },
        padding: 12,
        cornerRadius: 10
      }
    },
    scales: {
      y: {
        min: 0, max: 100,
        grid: { color: '#f3f0ff' },
        ticks: { font: { family: 'Plus Jakarta Sans', size: 11 }, color: '#9ca3af' }
      },
      x: {
        grid: { display: false },
        ticks: { font: { family: 'Plus Jakarta Sans', size: 11 }, color: '#9ca3af', maxRotation: 30 }
      }
    }
  }
});
</script>
<script src="../assets/realtime-notifications.js"></script>
</body>
</html> 
