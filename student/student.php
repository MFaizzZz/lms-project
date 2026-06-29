<?php
require __DIR__ . '/../config.php';
require_login();
$pdo = db_connect();
$user = current_user();
 
if ($user['role'] !== 'student') die('Akses Ditolak!');
 
$motivasi_list = [
  "Jangan berhenti sampai kamu bangga!",
  "Setiap tugas adalah level-up dirimu!",
  "Hari ini berjuang, besok menang!",
  "Fokus ke tujuanmu, kamu pasti bisa!",
  "Kamu hebat, terus lanjutkan!"
];
$motivasi = $motivasi_list[array_rand($motivasi_list)];
 
$pdo->prepare("INSERT INTO activity_log(user_id, activity, created_at) VALUES(?,?,NOW())")
    ->execute([$user['id'], 'Login sebagai siswa']);
 
$stmt = $pdo->prepare("SELECT c.* FROM class c JOIN student_class sc ON c.id = sc.class_id WHERE sc.user_id = ? ORDER BY c.created_at DESC");
$stmt->execute([$user['id']]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
 
$stmt = $pdo->prepare("
SELECT a.*,
       c.class_name,
       c.subject AS class_subject,
       subj.name AS assignment_subject,
       COALESCE(NULLIF(TRIM(subj.name), ''), NULLIF(TRIM(c.subject), ''), 'Tanpa Mata Pelajaran') AS mapel_label,
       s.id AS submission_id
FROM assignment a
JOIN student_class sc ON sc.class_id = a.class_id
LEFT JOIN class c ON a.class_id = c.id
LEFT JOIN subject subj ON a.mapel_id = subj.id
LEFT JOIN submission s
    ON s.assignment_id = a.id
    AND s.user_id = ?
WHERE sc.user_id = ?
ORDER BY mapel_label ASC, a.due_date IS NULL, a.due_date ASC, a.created_at DESC
");
$stmt->execute([$user['id'], $user['id']]);
$assign = $stmt->fetchAll(PDO::FETCH_ASSOC);

$assignment_groups = [];
foreach ($assign as $i => $assignment) {
    $mapel = trim((string) ($assignment['mapel_label'] ?? ''));
    if ($mapel === '') {
        $mapel = 'Tanpa Mata Pelajaran';
    }
    $assignment['_form_index'] = $i;
    $assignment_groups[$mapel][] = $assignment;
}
 
$logs_stmt = $pdo->prepare("SELECT activity, created_at FROM activity_log WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
$logs_stmt->execute([$user['id']]);
$logs = $logs_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Siswa — SIPANDA</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
 
    :root {
      --purple:        #7c3aed;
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
 
    html, body {
      background: var(--bg);
      color: var(--text);
      font-family: 'Plus Jakarta Sans', sans-serif;
      line-height: 1.6;
      -webkit-font-smoothing: antialiased;
    }
 
    .layout { display: flex; min-height: 100vh; }

    .sidebar {
      width: var(--sidebar-w);
      flex-shrink: 0;
      background: linear-gradient(180deg, #280a59, #7c3aed);
      padding: 24px 14px;
      display: flex;
      flex-direction: column;
      position: sticky;
      top: 0;
      height: 100vh;
      overflow-y: auto;
      z-index: 200;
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
      background: linear-gradient(135deg, var(--purple), #5b21b6);
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
    }
    .logo-mark img { width: 20px; height: 20px; object-fit: contain; }
    .sidebar-logo span { font-size: 1rem; font-weight: 800; color: #fff; }
 
    .nav-label {
      font-size: .68rem;
      font-weight: 700;
      letter-spacing: 1.2px;
      text-transform: uppercase;
      color: rgba(255,255,255,0.5);
      padding: 0 10px;
      margin: 6px 0;
    }
    .nav-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      border-radius: 10px;
      color: rgba(255,255,255,0.75);
      text-decoration: none;
      font-size: .855rem;
      font-weight: 600;
      transition: all .15s;
      margin-bottom: 2px;
      border: 1px solid transparent;
    }
    .nav-item svg { width: 16px; height: 16px; flex-shrink: 0; }
    .nav-item:hover { background: rgba(255,255,255,.1); color: #fff; }
    .nav-item.active { background: rgba(255,255,255,.15); color: #fff; border-color: rgba(255,255,255,.2); }
    .sidebar-spacer { flex: 1; }
    .logout-card { background: rgb(249,249,249); border-radius: 6px; padding: 6px; margin-top: 12px; }
    .nav-item.logout { color: #ef4444; }
    .nav-item.logout:hover { background: rgba(232,193,193,.33); color: #f60c0c; }
 
    
    .sidebar-overlay {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,.45);
      z-index: 199;
    }
    .sidebar-overlay.show { display: block; }
 
    
    .topbar {
      height: 60px;
      background: var(--surface);
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 36px;
      position: sticky;
      top: 0;
      z-index: 10;
    }
    .topbar-left { display: flex; align-items: center; gap: 12px; }
    .topbar-title { font-size: .95rem; font-weight: 700; color: var(--text); }
    .topbar-user { display: flex; align-items: center; gap: 10px; font-size: .84rem; color: var(--text-sub); font-weight: 600; }
    .avatar {
      width: 34px; height: 34px;
      background: linear-gradient(135deg, var(--purple), #5b21b6);
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      color: #fff; font-size: .78rem; font-weight: 700;
      flex-shrink: 0;
    }
 
    
    .hamburger {
      display: none;
      background: none;
      border: none;
      cursor: pointer;
      padding: 6px;
      border-radius: 8px;
      color: var(--text);
      transition: background .15s;
    }
    .hamburger:hover { background: var(--bg); }
    .hamburger svg { width: 22px; height: 22px; display: block; }
 
    
    .main-wrap { flex: 1; display: flex; flex-direction: column; overflow: hidden; min-width: 0; }
    .main { flex: 1; padding: 32px 36px; overflow-y: auto; }
 
    
    .welcome {
      background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 60%, #5b21b6 100%);
      border-radius: var(--radius);
      padding: 28px 32px;
      margin-bottom: 28px;
      position: relative;
      overflow: hidden;
    }
    .welcome::before {
      content: ""; position: absolute;
      top: -60px; right: -60px;
      width: 220px; height: 220px;
      background: rgba(255,255,255,.06);
      border-radius: 50%;
    }
    .welcome h1 { font-size: 1.5rem; font-weight: 800; color: #fff; margin-bottom: 4px; }
    .welcome p  { font-size: .875rem; color: rgba(255,255,255,.78); }
 
    
    .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 28px; }
    .stat-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 20px 22px;
      display: flex; align-items: center; gap: 14px;
    }
    .stat-icon { width: 44px; height: 44px; border-radius: 11px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .stat-icon svg { width: 20px; height: 20px; }
    .stat-icon.purple { background: var(--purple-pale); color: var(--purple); }
    .stat-icon.green  { background: rgba(16,185,129,.1); color: #10b981; }
    .stat-icon.amber  { background: rgba(245,158,11,.1); color: #f59e0b; }
    .stat-label { font-size: .78rem; color: var(--text-muted); font-weight: 600; margin-bottom: 2px; }
    .stat-value { font-size: 1.4rem; font-weight: 800; color: var(--text); }
 
    
    .content-grid { display: grid; grid-template-columns: 1fr 320px; gap: 22px; }
 
    .section { margin-bottom: 22px; }
    .section-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
    .section-title { font-size: .82rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); }
    .section-count { font-size: .75rem; font-weight: 600; background: var(--purple-pale); color: var(--purple); border: 1px solid var(--purple-border); border-radius: 20px; padding: 2px 10px; }
 
    
    .class-grid { display: flex; flex-wrap: wrap; gap: 8px; }
    .class-pill { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 9px 14px; font-size: .82rem; font-weight: 600; color: var(--text-sub); display: inline-flex; align-items: flex-start; gap: 8px; }
    .class-pill-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--purple); flex-shrink: 0; }
    .class-pill-body { display: flex; flex-direction: column; line-height: 1.3; }
    .class-pill-title { color: var(--text); font-weight: 700; }
    .class-pill-subject { font-size: .74rem; color: var(--text-muted); font-weight: 600; }

    
    .assign-list { display: flex; flex-direction: column; gap: 12px; }
    .assign-groups { display: flex; flex-direction: column; gap: 22px; }
    .assign-group { display: flex; flex-direction: column; gap: 12px; }
    .assign-group-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .assign-group-title { font-size: .96rem; font-weight: 800; color: var(--text); }
    .assign-group-sub { font-size: .76rem; color: var(--text-muted); font-weight: 600; }
    .assign-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 20px 22px;
      transition: all .2s;
    }
    .assign-card:hover { border-color: var(--purple-border); box-shadow: 0 4px 16px rgba(124,58,237,.08); }
    .assign-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 6px; }
    .assign-title { font-size: .95rem; font-weight: 700; color: var(--text); }
    .badge { background: var(--purple-pale); border: 1px solid var(--purple-border); color: var(--purple); border-radius: 6px; padding: 3px 10px; font-size: .72rem; font-weight: 700; white-space: nowrap; flex-shrink: 0; }
    .assign-meta { display: flex; align-items: center; gap: 6px; font-size: .78rem; color: var(--text-muted); margin-bottom: 10px; }
    .assign-meta svg { width: 13px; height: 13px; }
    .assign-desc { font-size: .855rem; color: var(--text-sub); margin-bottom: 14px; line-height: 1.5; }
    .assign-attachment { margin-bottom: 14px; }
    .file-link { display: inline-flex; align-items: center; gap: 8px; padding: 8px 12px; border-radius: 9px; border: 1px solid var(--purple-border); background: var(--purple-pale); color: var(--purple); text-decoration: none; font-size: .79rem; font-weight: 700; }
    .file-link:hover { background: rgba(124,58,237,.14); }
    .file-link svg { width: 14px; height: 14px; }
    .deadline-near { color: #ef4444 !important; }
 
    
    .btn { padding: 9px 18px; border-radius: 8px; font-family: inherit; font-size: .82rem; font-weight: 600; cursor: pointer; border: none; transition: all .18s; display: inline-flex; align-items: center; gap: 6px; }
    .btn svg { width: 14px; height: 14px; }
    .btn-outline { background: transparent; border: 1.5px solid var(--purple-border); color: var(--purple); }
    .btn-outline:hover { background: var(--purple); color: #fff; border-color: var(--purple); }
    .btn-primary { background: var(--purple); color: #fff; }
    .btn-primary:hover { background: #6d28d9; }
    .btn-success { background: var(--success); color: #fff; }
    .btn-success:hover { background: #059669; }
 
    
    .submit-form { display: none; margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border); }
    .submit-form.open { display: block; }
    .form-tabs { display: flex; gap: 6px; margin-bottom: 14px; }
    .tab-btn { padding: 7px 14px; border-radius: 7px; font-family: inherit; font-size: .8rem; font-weight: 600; cursor: pointer; border: 1px solid var(--border); background: transparent; color: var(--text-sub); transition: all .15s; }
    .tab-btn.active { border-color: var(--purple-border); color: var(--purple); background: var(--purple-pale); }
    .tab-panel { display: none; }
    .tab-panel.active { display: block; }
 
    textarea, input[type="file"] {
      width: 100%; background: var(--bg); border: 1px solid var(--border);
      border-radius: 8px; padding: 10px 14px; font-family: inherit;
      font-size: .875rem; color: var(--text); outline: none; resize: vertical; transition: border-color .2s;
    }
    textarea { min-height: 90px; }
    textarea:focus, input[type="file"]:focus { border-color: var(--purple); box-shadow: 0 0 0 3px rgba(124,58,237,.08); }
    input[type="file"] { padding: 8px 12px; cursor: pointer; }
    input[type="file"]::file-selector-button {
      background: var(--purple); border: none; border-radius: 6px;
      color: #fff; font-family: inherit; font-size: .78rem; font-weight: 600;
      padding: 5px 12px; cursor: pointer; margin-right: 10px;
    }
    .btn-submit-wrap { margin-top: 10px; }
 
    
    .widget-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; margin-bottom: 16px; }
    .widget-header { padding: 14px 18px; border-bottom: 1px solid var(--border); font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); }
    .log-item { display: flex; align-items: flex-start; gap: 12px; padding: 12px 18px; border-bottom: 1px solid #f8fafc; font-size: .82rem; }
    .log-item:last-child { border-bottom: none; }
    .log-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--purple); flex-shrink: 0; margin-top: 5px; }
    .log-text { flex: 1; color: var(--text-sub); }
    .log-time { font-size: .72rem; color: var(--text-muted); white-space: nowrap; }
 
    .empty { font-size: .855rem; color: var(--text-muted); font-style: italic; padding: 16px 0; }
    .divider { height: 1px; background: var(--border); margin: 24px 0; }
 
    .sudah-kumpul {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 9px 18px;
      background: #f0fdf4; border: 1.5px solid #86efac;
      border-radius: 8px; color: #15803d; font-weight: 700; font-size: .82rem;
    }
 
    
    .mobile-nav {
      display: none;
      position: fixed;
      bottom: 0; left: 0; right: 0;
      height: 64px;
      background: var(--surface);
      border-top: 1px solid var(--border);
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
      color: var(--text-muted);
      font-size: .65rem;
      font-weight: 600;
      padding: 6px 10px;
      border-radius: 10px;
      flex: 1;
      transition: all .15s;
    }
    .mobile-nav-item svg { width: 20px; height: 20px; }
    .mobile-nav-item.active { color: var(--purple); }
    .mobile-nav-item span { font-size: .62rem; }
 
    
 
    
    @media (max-width: 1100px) {
      .content-grid { grid-template-columns: 1fr; }
      .stats-row { grid-template-columns: repeat(3, 1fr); }
    }
 
    
    @media (max-width: 768px) {
      .sidebar {
        position: fixed;
        left: 0; top: 0; bottom: 0;
        transform: translateX(-100%);
        height: 100%;
      }
      .sidebar.open { transform: translateX(0); }
 
      .hamburger { display: flex; }
 
      .topbar { padding: 0 16px; }
      .topbar-title { font-size: .85rem; }
 
      .topbar-user .avatar { width: 30px; height: 30px; font-size: .72rem; }
      .topbar-user .user-name { display: none; }
 
      .main { padding: 16px 16px 80px; }
 
      .welcome { padding: 20px 20px; margin-bottom: 20px; }
      .welcome h1 { font-size: 1.2rem; }
      .welcome p { font-size: .82rem; }
 
      .stats-row { grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px; }
      .stat-card { padding: 14px 16px; gap: 10px; }
      .stat-icon { width: 38px; height: 38px; border-radius: 9px; }
      .stat-icon svg { width: 17px; height: 17px; }
      .stat-value { font-size: 1.2rem; }
      .stat-label { font-size: .72rem; }
 
      .assign-card { padding: 16px; }
      .assign-group-head { align-items: flex-start; flex-direction: column; }
      .assign-head { flex-wrap: wrap; gap: 8px; }
      .assign-title { font-size: .88rem; }
 
      .form-tabs { flex-wrap: wrap; }
      .tab-btn { font-size: .75rem; padding: 6px 12px; }
 
      .mobile-nav { display: flex; }
    }
 
    
    @media (max-width: 400px) {
      .stats-row { grid-template-columns: 1fr; }
      .welcome h1 { font-size: 1.05rem; }
    }
  </style>
</head>
<body>
 

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
 
<div class="layout">
 
  
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <div class="logo-mark"><img src="../assets/sipanda.png" alt="logo"></div>
      <span>SIPANDA</span>
    </div>
    <span class="nav-label">Menu</span>
    <a href="#" class="nav-item active">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      Dashboard
    </a>
    <a href="statistik_siswa.php" class="nav-item">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
      Nilai & Statistik
    </a>
    <a href="#tugas" class="nav-item" onclick="closeSidebar()">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      Tugas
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
        <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <span class="topbar-title">Dashboard Siswa</span>
      </div>
      <div class="topbar-user">
        <div class="avatar"><?= strtoupper(substr($user['name'], 0, 2)) ?></div>
        <span class="user-name"><?= htmlspecialchars($user['name']) ?></span>
      </div>
    </div>
 
    <main class="main">
 
      
      <div class="welcome">
        <h1>Halo, <?= htmlspecialchars($user['name']) ?> </h1>
        <p><?= htmlspecialchars($motivasi) ?></p>
      </div>
 
      
      <div class="stats-row">
        <div class="stat-card">
          <div class="stat-icon purple">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
          </div>
          <div>
            <div class="stat-label">Kelas Terdaftar</div>
            <div class="stat-value"><?= count($classes) ?></div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          </div>
          <div>
            <div class="stat-label">Total Tugas</div>
            <div class="stat-value"><?= count($assign) ?></div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
          </div>
          <div>
            <div class="stat-label">Aktivitas</div>
            <div class="stat-value"><?= count($logs) ?></div>
          </div>
        </div>
      </div>
 
      
      <div class="content-grid">
 
        
        <div>
 
          
          <div class="section" id="kelas">
            <div class="section-header">
              <span class="section-title">Kelas Kamu</span>
              <?php if (!empty($classes)): ?>
                <span class="section-count"><?= count($classes) ?> kelas</span>
              <?php endif; ?>
            </div>
            <div class="class-grid">
              <?php if (empty($classes)): ?>
                <span class="empty">Belum ada kelas terdaftar.</span>
              <?php else: ?>
                <?php foreach ($classes as $c): ?>
                  <span class="class-pill">
                    <span class="class-pill-dot"></span>
                    <span class="class-pill-body">
                      <span class="class-pill-title"><?= htmlspecialchars($c['class_name']) ?></span>
                      <span class="class-pill-subject"><?= htmlspecialchars($c['subject'] ?: 'Tanpa mapel') ?></span>
                    </span>
                  </span>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
 
          <div class="divider"></div>
 
          
          <div class="section" id="tugas">
            <div class="section-header">
              <span class="section-title">Tugas Tersedia</span>
              <?php if (!empty($assignment_groups)): ?>
                <span class="section-count"><?= count($assignment_groups) ?> mapel</span>
              <?php endif; ?>
            </div>
 
            <?php if (empty($assign)): ?>
              <p class="empty">Belum ada tugas.</p>
            <?php else: ?>
              <div class="assign-groups">
                <?php foreach ($assignment_groups as $mapel => $items): ?>
                  <div class="assign-group">
                    <div class="assign-group-head">
                      <div>
                        <div class="assign-group-title"><?= htmlspecialchars($mapel) ?></div>
                        <div class="assign-group-sub"><?= count($items) ?> tugas tersedia</div>
                      </div>
                      <span class="section-count"><?= count(array_filter($items, fn($item) => empty($item['submission_id']))) ?> belum dikumpulkan</span>
                    </div>

                    <div class="assign-list">
                      <?php foreach ($items as $a):
                        $i = $a['_form_index'];
                        $due = !empty($a['due_date']) ? strtotime($a['due_date']) : null;
                        $now = time();
                        $isNear = $due && ($due - $now) < 86400 * 2 && $due > $now;
                        $isOverdue = $due && $due < $now;
                      ?>
                      <div class="assign-card">
                        <div class="assign-head">
                          <span class="assign-title"><?= htmlspecialchars($a['title']) ?></span>
                          <span class="badge"><?= htmlspecialchars($a['class_name'] ?? '-') ?></span>
                        </div>
                        <div class="assign-meta <?= ($isNear || $isOverdue) ? 'deadline-near' : '' ?>">
                          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                          <?php if (!$due): ?>
                            Tanpa deadline
                          <?php elseif ($isOverdue): ?>
                            Tenggat lewat: <?= htmlspecialchars($a['due_date']) ?>
                          <?php elseif ($isNear): ?>
                            Segera! Deadline: <?= htmlspecialchars($a['due_date']) ?>
                          <?php else: ?>
                            Deadline: <?= htmlspecialchars($a['due_date']) ?>
                          <?php endif; ?>
                        </div>

                        <?php if (!empty($a['description'])): ?>
                          <p class="assign-desc"><?= htmlspecialchars($a['description']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($a['file'])): ?>
                          <div class="assign-attachment">
                            <a href="<?= htmlspecialchars(app_url($a['file'])) ?>" target="_blank" class="file-link" rel="noopener">
                              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                              Lampiran: <?= htmlspecialchars(basename($a['file'])) ?>
                            </a>
                          </div>
                        <?php endif; ?>

                        <?php if ($a['submission_id']): ?>
                          <div class="sudah-kumpul">
                            <svg width="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                            Tugas Sudah Dikumpulkan
                          </div>
                        <?php else: ?>
                          <button class="btn btn-outline" onclick="toggleForm(<?= $i ?>)">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Kumpulkan Tugas
                          </button>

                          <div class="submit-form" id="form-<?= $i ?>">
                            <div class="form-tabs">
                              <button class="tab-btn active" onclick="switchTab(<?= $i ?>, 'teks', this)">Jawaban Teks</button>
                              <button class="tab-btn" onclick="switchTab(<?= $i ?>, 'file', this)">Upload File</button>
                            </div>
                            <div class="tab-panel active" id="tab-<?= $i ?>-teks">
                              <form method="post" action="student_submit.php">
                                <input type="hidden" name="assignment_id" value="<?= $a['id'] ?>">
                                <textarea name="text_answer" placeholder="Tulis jawaban kamu di sini..." required></textarea>
                                <div class="btn-submit-wrap">
                                  <button type="submit" name="submit_text" class="btn btn-primary">Kirim Jawaban</button>
                                </div>
                              </form>
                            </div>
                            <div class="tab-panel" id="tab-<?= $i ?>-file">
                              <form method="post" action="student_submit.php" enctype="multipart/form-data">
                                <input type="hidden" name="assignment_id" value="<?= $a['id'] ?>">
                                <input type="file" name="file_answer" required>
                                <div class="btn-submit-wrap">
                                  <button type="submit" name="submit_file" class="btn btn-success">Upload File</button>
                                </div>
                              </form>
                            </div>
                          </div>
                        <?php endif; ?>

                      </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
 
        </div>
 
        
        <div>
          
          <div class="widget-card">
            <div class="widget-header">Info Akun</div>
            <div style="padding:16px 18px;">
              <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                <div class="avatar" style="width:44px;height:44px;font-size:.9rem;"><?= strtoupper(substr($user['name'], 0, 2)) ?></div>
                <div>
                  <div style="font-weight:700;font-size:.9rem;color:var(--text);"><?= htmlspecialchars($user['name']) ?></div>
                  <div style="font-size:.78rem;color:var(--text-muted);">Siswa</div>
                </div>
              </div>
              <div style="font-size:.78rem;color:var(--text-muted);font-weight:600;margin-bottom:6px;">Kelas Terdaftar</div>
              <div class="class-grid">
                <?php if (empty($classes)): ?>
                  <span class="empty" style="padding:4px 0;">Belum ada kelas.</span>
                <?php else: ?>
                  <?php foreach ($classes as $c): ?>
                    <span class="class-pill" style="font-size:.78rem;padding:5px 12px;">
                      <span class="class-pill-dot"></span>
                      <?= htmlspecialchars($c['class_name']) ?>
                    </span>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
 
          
          <div class="widget-card">
            <div class="widget-header">Riwayat Aktivitas</div>
            <?php if (empty($logs)): ?>
              <div style="padding:16px 18px;"><p class="empty">Belum ada aktivitas.</p></div>
            <?php else: ?>
              <?php foreach ($logs as $l): ?>
              <div class="log-item">
                <div class="log-dot"></div>
                <span class="log-text"><?= htmlspecialchars($l['activity']) ?></span>
                <span class="log-time"><?= date('d/m H:i', strtotime($l['created_at'])) ?></span>
              </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
 
      </div>
 
    </main>
  </div>
 
</div>
 

<nav class="mobile-nav">
  <a href="student.php" class="mobile-nav-item active">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
    <span>Dashboard</span>
  </a>
  <a href="statistik_siswa.php" class="mobile-nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
    <span>Nilai</span>
  </a>
  <a href="#tugas" class="mobile-nav-item">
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
function toggleForm(i) {
  const form = document.getElementById('form-' + i);
  form.classList.toggle('open');
}
function switchTab(i, tab, btn) {
  document.querySelectorAll('#form-' + i + ' .tab-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('#form-' + i + ' .tab-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-' + i + '-' + tab).classList.add('active');
  btn.classList.add('active');
}
</script>
<script src="../assets/realtime-notifications.js"></script>
</body>
</html>
