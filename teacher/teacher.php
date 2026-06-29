<?php
require __DIR__ . '/../config.php';
require_login();
$pdo = db_connect();
$user = current_user();
$task_error = '';
$active_task_tab = ($_GET['tab'] ?? '') === 'periksa-tugas' ? 'periksa-tugas' : 'buat-tugas';
$assignment_form = [
    'class_id' => '',
    'due_date' => '',
    'title' => '',
    'description' => '',
];

function upload_assignment_file(array $file, string &$task_error): ?string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $task_error = "File lampiran gagal diunggah.";
        return null;
    }

    $allowed_extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'png', 'jpg', 'jpeg'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $size = (int) $file['size'];

    if (!in_array($extension, $allowed_extensions, true)) {
        $task_error = "Format file tidak didukung. Gunakan PDF, Office, ZIP/RAR, atau gambar.";
        return null;
    }

    if ($size > 5 * 1024 * 1024) {
        $task_error = "Ukuran file maksimal 5MB.";
        return null;
    }

    $folder = "uploads/assignments/";
    $target_folder = APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $folder);
    if (!is_dir($target_folder) && !mkdir($target_folder, 0777, true)) {
        $task_error = "Folder upload tugas tidak bisa dibuat.";
        return null;
    }

    $original_name = pathinfo($file['name'], PATHINFO_FILENAME);
    $safe_name = preg_replace('/[^A-Za-z0-9_-]+/', '-', $original_name);
    $safe_name = trim($safe_name, '-');
    if ($safe_name === '') {
        $safe_name = 'lampiran-tugas';
    }

    $assignment_file = $folder . time() . '_' . $safe_name . '.' . $extension;
    $target_file = APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $assignment_file);
    if (!move_uploaded_file($file['tmp_name'], $target_file)) {
        $task_error = "File lampiran tidak berhasil disimpan.";
        return null;
    }

    return $assignment_file;
}

function delete_assignment_file(?string $file): void
{
    if (!$file || strpos($file, 'uploads/assignments/') !== 0) {
        return;
    }

    $path = APP_ROOT . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $file);
    if (is_file($path)) {
        @unlink($path);
    }
}
 
if ($user['role'] !== 'teacher') {
    die("Akses ditolak!");
}
 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_class'])) {
    die("Hanya admin yang dapat membuat kelas.");
}
 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_assignment'])) {
    $active_task_tab = 'buat-tugas';
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $class_id = intval($_POST['class_id']);
    $created_by = $user['id'];
    $due_date_input = trim($_POST['due_date'] ?? '');
    $due_date = $due_date_input !== '' ? $due_date_input . " 23:59:59" : null;
    $assignment_form = [
        'class_id' => (string) $class_id,
        'due_date' => $due_date_input,
        'title' => $title,
        'description' => $description,
    ];
    $class_row = null;

    if ($title === '') {
        $task_error = "Judul tugas wajib diisi.";
    }

    if ($task_error === '') {
        $cek = $pdo->prepare("
            SELECT c.id, c.subject, s.id AS subject_id
            FROM class c
            LEFT JOIN subject s ON UPPER(TRIM(s.name)) = UPPER(TRIM(c.subject))
            WHERE c.id = ? AND c.created_by = ?
            LIMIT 1
        ");
        $cek->execute([$class_id, $created_by]);
        $class_row = $cek->fetch(PDO::FETCH_ASSOC);
        if (!$class_row) {
            $task_error = "Kelas tidak valid.";
        }
    }

    $mapel_id = !empty($class_row['subject_id']) ? (int) $class_row['subject_id'] : null;
    $assignment_file = null;
    if ($task_error === '' && isset($_FILES['assignment_file'])) {
        $assignment_file = upload_assignment_file($_FILES['assignment_file'], $task_error);
    }

    if ($task_error === '') {
        $stmt = $pdo->prepare("INSERT INTO assignment(mapel_id, title, description, file, class_id, created_by, due_date, created_at) VALUES(?,?,?,?,?,?,?,NOW())");
        $stmt->execute([$mapel_id, $title, $description, $assignment_file, $class_id, $created_by, $due_date]);
        $pdo->prepare("INSERT INTO activity_log(user_id, activity, created_at) VALUES(?,?,NOW())")
            ->execute([$created_by, "Membuat tugas: $title untuk kelas ID: $class_id"]);
        header("Location: teacher.php?tab=periksa-tugas#tugas");
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_assignment'])) {
    $active_task_tab = 'periksa-tugas';
    $assignment_id = intval($_POST['assignment_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $class_id = intval($_POST['class_id'] ?? 0);
    $due_date_input = trim($_POST['due_date'] ?? '');
    $due_date = $due_date_input !== '' ? $due_date_input . " 23:59:59" : null;
    $created_by = $user['id'];

    if ($title === '') {
        $task_error = "Judul tugas wajib diisi.";
    }

    $assignment_row = null;
    if ($task_error === '') {
        $stmt = $pdo->prepare("SELECT id, file FROM assignment WHERE id = ? AND created_by = ? LIMIT 1");
        $stmt->execute([$assignment_id, $created_by]);
        $assignment_row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$assignment_row) {
            $task_error = "Tugas tidak ditemukan atau bukan milik Anda.";
        }
    }

    $class_row = null;
    if ($task_error === '') {
        $cek = $pdo->prepare("
            SELECT c.id, c.subject, s.id AS subject_id
            FROM class c
            LEFT JOIN subject s ON UPPER(TRIM(s.name)) = UPPER(TRIM(c.subject))
            WHERE c.id = ? AND c.created_by = ?
            LIMIT 1
        ");
        $cek->execute([$class_id, $created_by]);
        $class_row = $cek->fetch(PDO::FETCH_ASSOC);
        if (!$class_row) {
            $task_error = "Kelas tidak valid.";
        }
    }

    $mapel_id = !empty($class_row['subject_id']) ? (int) $class_row['subject_id'] : null;
    $new_file = null;
    if ($task_error === '' && isset($_FILES['assignment_file'])) {
        $new_file = upload_assignment_file($_FILES['assignment_file'], $task_error);
    }

    if ($task_error === '') {
        $file_to_save = $new_file ?: ($assignment_row['file'] ?? null);
        $stmt = $pdo->prepare("UPDATE assignment SET mapel_id=?, title=?, description=?, file=?, class_id=?, due_date=? WHERE id=? AND created_by=?");
        $stmt->execute([$mapel_id, $title, $description, $file_to_save, $class_id, $due_date, $assignment_id, $created_by]);

        if ($new_file && !empty($assignment_row['file']) && $assignment_row['file'] !== $new_file) {
            delete_assignment_file($assignment_row['file']);
        }

        $pdo->prepare("INSERT INTO activity_log(user_id, activity, created_at) VALUES(?,?,NOW())")
            ->execute([$created_by, "Mengedit tugas: $title"]);
        header("Location: teacher.php?tab=periksa-tugas&task_status=updated#tugas");
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_assignment'])) {
    $active_task_tab = 'periksa-tugas';
    $assignment_id = intval($_POST['assignment_id'] ?? 0);
    $created_by = $user['id'];

    $stmt = $pdo->prepare("SELECT title, file FROM assignment WHERE id = ? AND created_by = ? LIMIT 1");
    $stmt->execute([$assignment_id, $created_by]);
    $assignment_row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$assignment_row) {
        $task_error = "Tugas tidak ditemukan atau bukan milik Anda.";
    } else {
        $pdo->prepare("DELETE FROM assignment WHERE id = ? AND created_by = ?")->execute([$assignment_id, $created_by]);
        delete_assignment_file($assignment_row['file'] ?? null);
        $pdo->prepare("INSERT INTO activity_log(user_id, activity, created_at) VALUES(?,?,NOW())")
            ->execute([$created_by, "Menghapus tugas: " . $assignment_row['title']]);
        header("Location: teacher.php?tab=periksa-tugas&task_status=deleted#tugas");
        exit();
    }
}

$task_success = '';
if (($_GET['task_status'] ?? '') === 'updated') {
    $task_success = "Tugas berhasil diperbarui.";
} elseif (($_GET['task_status'] ?? '') === 'deleted') {
    $task_success = "Tugas berhasil dihapus.";
}
 
$stmt = $pdo->prepare("SELECT * FROM class WHERE created_by=? ORDER BY created_at DESC");
$stmt->execute([$user['id']]);
$classes = $stmt->fetchAll();
 
$stmt = $pdo->prepare("
    SELECT a.*,
           c.class_name,
           c.subject AS class_subject,
           subj.name AS assignment_subject,
           COALESCE(NULLIF(TRIM(subj.name), ''), NULLIF(TRIM(c.subject), ''), 'Tanpa Mata Pelajaran') AS mapel_label
    FROM assignment a
    JOIN class c ON a.class_id = c.id
    LEFT JOIN subject subj ON a.mapel_id = subj.id
    WHERE a.created_by=?
    ORDER BY mapel_label ASC, a.due_date IS NULL, a.due_date ASC, a.created_at DESC
");
$stmt->execute([$user['id']]);
$assignments = $stmt->fetchAll();

$assignment_groups = [];
foreach ($assignments as $assignment) {
    $mapel = trim((string) ($assignment['mapel_label'] ?? ''));
    if ($mapel === '') {
        $mapel = 'Tanpa Mata Pelajaran';
    }
    if (!isset($assignment_groups[$mapel])) {
        $assignment_groups[$mapel] = [];
    }
    $assignment_groups[$mapel][] = $assignment;
}
 
$logs_stmt = $pdo->prepare("SELECT activity, created_at FROM activity_log WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
$logs_stmt->execute([$user['id']]);
$logs = $logs_stmt->fetchAll();
 
$teacher_subjects = [];
foreach ($classes as $class) {
    $subject = trim((string) ($class['subject'] ?? ''));
    if ($subject !== '') {
        $teacher_subjects[strtolower($subject)] = $subject;
    }
}
$total_mapel = count($teacher_subjects);
$total_tugas = count($assignments);
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM submission s JOIN assignment a ON s.assignment_id = a.id WHERE a.created_by=?");
$stmt->execute([$user['id']]);
$total_submission = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Dashboard Guru — SIPANDA</title>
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
      --warning:       #f59e0b;
      --danger:        #ef4444;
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
      transition: transform .3s ease;
      z-index: 100;
    }
 
    .sidebar-logo { display: flex; align-items: center; gap: 10px; padding: 0 8px; margin-bottom: 32px; }
    .logo-mark { width: 36px; height: 36px; background: #6823de; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .logo-mark img { width: 22px; height: 22px; object-fit: contain; }
    .sidebar-logo span { font-size: 1rem; font-weight: 800; color: #fff; letter-spacing: .3px; }
 
    .nav-label { font-size: .68rem; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: #fff; padding: 0 10px; margin: 6px 0; }
    .nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; color: rgba(255,255,255,0.75); text-decoration: none; font-size: .855rem; font-weight: 600; transition: all .15s; margin-bottom: 2px; border: 1px solid transparent; }
    .nav-item svg { width: 16px; height: 16px; flex-shrink: 0; }
    .nav-item:hover { background: rgba(255,255,255,.1); color: #fff; }
    .nav-item.active { background: rgba(255,255,255,.15); color: #fff; border-color: rgba(255,255,255,.2); }
    .sidebar-spacer { flex: 1; }
    .logout-card { background: rgb(249,249,249); border-radius: 8px; padding: 6px; margin-top: 12px; }
    .nav-item.logout { color: #ff0000; }
    .nav-item.logout:hover { background: rgba(232,193,193,0.33); color: #f60c0c; }
 
    
    .sidebar-close {
      display: none;
      position: absolute;
      top: 16px;
      right: 14px;
      background: rgba(255,255,255,.15);
      border: none;
      border-radius: 8px;
      color: #fff;
      width: 32px;
      height: 32px;
      z-index: 2;
      align-items: center;
      justify-content: center;
      cursor: pointer;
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
    .avatar { width: 34px; height: 34px; background: linear-gradient(135deg, var(--purple), var(--purple-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: .78rem; font-weight: 700; flex-shrink: 0; }
 
    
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
 
    
    .main-wrap { flex: 1; display: flex; flex-direction: column; overflow: hidden; min-width: 0; }
    .main { flex: 1; padding: 32px 36px; overflow-y: auto; }
 
    .welcome { background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 60%, #5b21b6 100%); border-radius: var(--radius); padding: 28px 32px; margin-bottom: 28px; position: relative; overflow: hidden; }
    .welcome::before { content: ""; position: absolute; top: -60px; right: -60px; width: 220px; height: 220px; background: rgba(255,255,255,.06); border-radius: 50%; pointer-events: none; }
    .welcome::after { content: ""; position: absolute; bottom: -40px; right: 60px; width: 140px; height: 140px; background: rgba(255,255,255,.04); border-radius: 50%; pointer-events: none; }
    .welcome h1 { font-size: 1.5rem; font-weight: 800; color: #fff; margin-bottom: 4px; }
    .welcome p  { font-size: .875rem; color: rgba(255,255,255,.78); }
 
    .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 28px; }
    .stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px 22px; display: flex; align-items: center; gap: 14px; transition: box-shadow .2s; }
    .stat-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.06); }
    .stat-icon { width: 44px; height: 44px; border-radius: 11px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .stat-icon svg { width: 20px; height: 20px; }
    .stat-icon.purple { background: var(--purple-pale); color: var(--purple); }
    .stat-icon.amber  { background: rgba(245,158,11,.1); color: #f59e0b; }
    .stat-icon.green  { background: rgba(16,185,129,.1); color: #10b981; }
    .stat-label { font-size: .78rem; color: var(--text-muted); font-weight: 600; margin-bottom: 2px; }
    .stat-value { font-size: 1.4rem; font-weight: 800; color: var(--text); }
 
    .content-grid { display: grid; grid-template-columns: 1fr 320px; gap: 22px; }
 
    .section { margin-bottom: 22px; }
    .section-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
    .section-title { font-size: .82rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); }
    .section-count { font-size: .75rem; font-weight: 600; background: var(--purple-pale); color: var(--purple); border: 1px solid var(--purple-border); border-radius: 20px; padding: 2px 10px; }
 
    .form-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 22px 24px; margin-bottom: 16px; }
    .form-card-title { font-size: .85rem; font-weight: 700; color: var(--purple); margin-bottom: 16px; display: flex; align-items: center; gap: 6px; }
    .form-alert { margin-bottom: 14px; padding: 12px 14px; border-radius: 10px; border: 1px solid rgba(239,68,68,.2); background: rgba(254,242,242,.95); color: #b91c1c; font-size: .82rem; font-weight: 600; }
    .form-alert.success { border-color: rgba(16,185,129,.22); background: rgba(236,253,245,.95); color: #047857; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    .form-group { margin-bottom: 12px; }
    .form-group label { display: block; font-size: .76rem; font-weight: 700; color: var(--text-muted); margin-bottom: 5px; letter-spacing: .3px; }
    .form-group input, .form-group textarea, .form-group select { width: 100%; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; padding: 10px 13px; font-family: inherit; font-size: .875rem; color: var(--text); outline: none; transition: border-color .2s, box-shadow .2s; -webkit-appearance: none; appearance: none; }
    .form-group textarea { min-height: 85px; resize: vertical; }
    .form-group input:focus, .form-group textarea:focus, .form-group select:focus { border-color: var(--purple); box-shadow: 0 0 0 3px rgba(124,58,237,.08); }
    .form-help { display: block; margin-top: 6px; font-size: .73rem; color: var(--text-muted); }

    .task-tabs { display: inline-flex; align-items: center; gap: 6px; padding: 4px; background: var(--surface); border: 1px solid var(--border); border-radius: 10px; }
    .task-tab { border: 0; border-radius: 8px; background: transparent; color: var(--text-muted); cursor: pointer; font-family: inherit; font-size: .8rem; font-weight: 800; padding: 8px 13px; transition: .15s; }
    .task-tab:hover { color: var(--purple); background: var(--purple-pale); }
    .task-tab.active { color: #fff; background: var(--purple); box-shadow: 0 4px 12px rgba(124,58,237,.18); }
    .task-panel { display: none; }
    .task-panel.active { display: block; }
 
    .btn { padding: 9px 18px; border-radius: 8px; font-family: inherit; font-size: .82rem; font-weight: 600; cursor: pointer; border: none; transition: all .18s; display: inline-flex; align-items: center; gap: 6px; touch-action: manipulation; }
    .btn svg { width: 14px; height: 14px; }
    .btn-primary { background: var(--purple); color: #fff; }
    .btn-primary:hover { background: #6d28d9; transform: translateY(-1px); }
    .btn-success { background: var(--success); color: #fff; }
    .btn-success:hover { background: #059669; transform: translateY(-1px); }
    .btn-warning { background: var(--warning); color: #fff; }
    .btn-warning:hover { background: #d97706; transform: translateY(-1px); }
    .btn-danger { background: var(--danger); color: #fff; }
    .btn-danger:hover { background: #dc2626; transform: translateY(-1px); }
    .btn-outline { background: #fff; color: var(--purple); border: 1px solid var(--purple-border); }
    .btn-outline:hover { background: var(--purple-pale); transform: translateY(-1px); }
    .btn-sm { padding: 6px 13px; font-size: .78rem; }
 
    .class-grid { display: flex; flex-wrap: wrap; gap: 8px; }
    .class-pill { background: var(--surface); border: 1px solid var(--border); border-radius: 9px; padding: 8px 16px; font-size: .82rem; font-weight: 600; color: var(--text-sub); display: flex; align-items: flex-start; gap: 7px; transition: all .15s; }
    .class-pill:hover { border-color: var(--purple-border); color: var(--purple); }
    .class-pill-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--purple); flex-shrink: 0; margin-top: 5px; }
    .class-pill-sub { font-size: .73rem; color: var(--text-muted); font-weight: 400; margin-top: 1px; }
 
    .assign-groups { display: flex; flex-direction: column; gap: 22px; }
    .assign-group { display: flex; flex-direction: column; gap: 12px; }
    .assign-group-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .assign-group-title { font-size: .96rem; font-weight: 800; color: var(--text); }
    .assign-group-sub { font-size: .76rem; color: var(--text-muted); font-weight: 600; }
    .assign-list { display: flex; flex-direction: column; gap: 12px; }
    .assign-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 18px 22px; display: flex; align-items: center; gap: 16px; transition: all .2s; flex-wrap: wrap; }
    .assign-card:hover { border-color: var(--purple-border); box-shadow: 0 4px 16px rgba(124,58,237,.08); transform: translateY(-1px); }
    .assign-info { flex: 1; min-width: 0; }
    .assign-title { font-size: .95rem; font-weight: 700; color: var(--text); margin-bottom: 4px; }
    .assign-meta { display: flex; align-items: center; gap: 14px; font-size: .78rem; color: var(--text-muted); flex-wrap: wrap; }
    .assign-meta span { display: flex; align-items: center; gap: 4px; }
    .assign-meta svg { width: 12px; height: 12px; }
    .assign-attachment { margin-top: 10px; }
    .file-link { display: inline-flex; align-items: center; gap: 8px; padding: 8px 12px; border-radius: 9px; border: 1px solid var(--purple-border); background: var(--purple-pale); color: var(--purple); text-decoration: none; font-size: .79rem; font-weight: 700; }
    .file-link:hover { background: rgba(124,58,237,.14); }
    .file-link svg { width: 14px; height: 14px; }
    .badge { background: var(--purple-pale); border: 1px solid var(--purple-border); color: var(--purple); border-radius: 6px; padding: 4px 10px; font-size: .72rem; font-weight: 700; white-space: nowrap; flex-shrink: 0; }
    .assign-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap; flex-shrink: 0; }
    .assign-actions form { display: inline-flex; }

    .modal-overlay { display: none; position: fixed; inset: 0; z-index: 200; background: rgba(15,23,42,.48); padding: 20px; align-items: center; justify-content: center; }
    .modal-overlay.active { display: flex; }
    .modal-box { width: min(620px, 100%); max-height: calc(100vh - 40px); overflow-y: auto; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: 0 24px 60px rgba(15,23,42,.22); }
    .modal-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 22px; border-bottom: 1px solid var(--border); }
    .modal-title { font-size: .95rem; font-weight: 800; color: var(--text); }
    .modal-close { width: 34px; height: 34px; border: 0; border-radius: 8px; background: var(--bg); color: var(--text-muted); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; }
    .modal-close:hover { color: var(--danger); background: rgba(239,68,68,.08); }
    .modal-body { padding: 20px 22px 22px; }
    .modal-actions { display: flex; align-items: center; justify-content: flex-end; gap: 10px; margin-top: 8px; }
 
    .divider { height: 1px; background: var(--border); margin: 20px 0; }
 
    .widget-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; margin-bottom: 16px; }
    .widget-header { padding: 14px 18px; border-bottom: 1px solid var(--border); font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); }
 
    .nilai-widget { background: linear-gradient(135deg, #280a59, #7c3aed); border-radius: var(--radius); padding: 20px; margin-bottom: 16px; color: #fff; }
    .nilai-widget h4 { font-size: .9rem; font-weight: 800; margin-bottom: 6px; color: #fff; }
    .nilai-widget p { font-size: .78rem; opacity: .75; margin-bottom: 14px; }
    .btn-nilai-widget { display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,.25); color: #fff; padding: 9px 18px; border-radius: 10px; text-decoration: none; font-size: .82rem; font-weight: 700; transition: .2s; }
    .btn-nilai-widget:hover { background: rgba(255,255,255,.25); }
    .btn-nilai-widget svg { width: 14px; }
 
    .log-item { display: flex; align-items: flex-start; gap: 12px; padding: 12px 18px; border-bottom: 1px solid #f8fafc; font-size: .82rem; }
    .log-item:last-child { border-bottom: none; }
    .log-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--purple); flex-shrink: 0; margin-top: 5px; }
    .log-text { flex: 1; color: var(--text-sub); }
    .log-time { font-size: .72rem; color: var(--text-muted); white-space: nowrap; }
 
    .empty { font-size: .855rem; color: var(--text-muted); font-style: italic; padding: 10px 0; }
 
    
 
    
    @media (max-width: 1100px) {
      .content-grid { grid-template-columns: 1fr; }
      .stats-row { grid-template-columns: repeat(2, 1fr); }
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
 
      .topbar { padding: 0 16px; }
      .topbar-user span { display: none; } 
 
      .main { padding: 16px; }
 
      .welcome { padding: 20px 18px; }
      .welcome h1 { font-size: 1.15rem; }
      .welcome p { font-size: .8rem; }
 
      .stats-row { grid-template-columns: 1fr; gap: 10px; margin-bottom: 18px; }
      .stat-card { padding: 14px 16px; }
      .stat-value { font-size: 1.2rem; }
      .section-header { align-items: flex-start; flex-direction: column; gap: 10px; }
 
      .form-row { grid-template-columns: 1fr; gap: 0; }
 
      .form-card { padding: 16px; }
      .task-tabs { display: grid; grid-template-columns: 1fr 1fr; width: 100%; }
      .task-tab { width: 100%; padding: 9px 10px; }
 
      .assign-group-head { align-items: flex-start; flex-direction: column; }
      .assign-card { padding: 14px 16px; gap: 10px; }
      .assign-actions { width: 100%; justify-content: flex-start; }
      .assign-title { font-size: .88rem; }
 
      
      .form-group input,
      .form-group textarea,
      .form-group select {
        font-size: 16px; 
        padding: 11px 13px;
      }
 
      .btn { min-height: 42px; }
      .btn-sm { min-height: 36px; }
      .modal-overlay { padding: 12px; align-items: flex-end; }
      .modal-box { max-height: calc(100vh - 24px); }
      .modal-head, .modal-body { padding-left: 16px; padding-right: 16px; }
      .modal-actions { flex-direction: column-reverse; align-items: stretch; }
 
      .content-grid { gap: 16px; }
    }
 
    @media (max-width: 480px) {
      .topbar-title { font-size: .85rem; }
      .badge { display: none; } 
    }
  </style>
</head>
<body>
 

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
 
<div class="layout">
 
  <aside class="sidebar" id="sidebar">
    <button class="sidebar-close" onclick="closeSidebar()">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>
 
    <div class="sidebar-logo">
      <div class="logo-mark"><img src="../assets/SIPANDA.png" alt="Logo"></div>
      <span>SIPANDA</span>
    </div>
 
    <span class="nav-label">Menu</span>
    <a href="#" class="nav-item active" onclick="closeSidebar()">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      Dashboard
    </a>
    <a href="input_nilai.php" class="nav-item">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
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
        <span class="topbar-title">Dashboard Guru</span>
      </div>
      <div class="topbar-user">
        <div class="avatar"><?= strtoupper(substr($user['name'], 0, 2)) ?></div>
        <span><?= htmlspecialchars($user['name']) ?></span>
      </div>
    </div>
 
    <main class="main">
      <div class="welcome">
        <h1>Halo, <?= htmlspecialchars($user['name']) ?> </h1>
        <p>Selamat mengajar! Ilmu yang kamu bagikan adalah cahaya bagi muridmu.</p>
      </div>
 
      <div class="stats-row">
        <div class="stat-card">
          <div class="stat-icon purple">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <div><div class="stat-label">Total Mapel</div><div class="stat-value"><?= $total_mapel ?></div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          </div>
          <div><div class="stat-label">Total Tugas</div><div class="stat-value"><?= $total_tugas ?></div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
          </div>
          <div><div class="stat-label">Tugas Masuk</div><div class="stat-value"><?= $total_submission ?></div></div>
        </div>
      </div>
 
      <div class="content-grid">
        <div>
          <div class="section" id="kelas">
            <div class="section-header">
              <span class="section-title">Mapel Diampu</span>
              <?php if (!empty($teacher_subjects)): ?><span class="section-count"><?= $total_mapel ?> mapel</span><?php endif; ?>
            </div>
            <div class="class-grid">
              <?php if (empty($teacher_subjects)): ?>
                <span class="empty">Belum ada mapel. Hubungi admin untuk menambahkan mapel.</span>
              <?php else: foreach ($teacher_subjects as $subject): ?>
                <div class="class-pill">
                  <span class="class-pill-dot"></span>
                  <div>
                    <div><?= htmlspecialchars($subject) ?></div>
                    <div class="class-pill-sub">Mata pelajaran</div>
                  </div>
                </div>
              <?php endforeach; endif; ?>
            </div>
          </div>
 
          <div class="divider"></div>
 
          <div class="section" id="tugas">
            <div class="section-header">
              <span class="section-title">Manajemen Tugas</span>
              <div class="task-tabs" role="tablist" aria-label="Manajemen tugas">
                <button type="button" class="task-tab <?= $active_task_tab === 'buat-tugas' ? 'active' : '' ?>" data-task-tab="buat-tugas" role="tab" aria-selected="<?= $active_task_tab === 'buat-tugas' ? 'true' : 'false' ?>">Buat Tugas</button>
                <button type="button" class="task-tab <?= $active_task_tab === 'periksa-tugas' ? 'active' : '' ?>" data-task-tab="periksa-tugas" role="tab" aria-selected="<?= $active_task_tab === 'periksa-tugas' ? 'true' : 'false' ?>">Periksa Tugas</button>
              </div>
            </div>
            <?php if ($task_success !== ''): ?>
              <div class="form-alert success"><?= htmlspecialchars($task_success) ?></div>
            <?php endif; ?>
            <?php if ($task_error !== '' && $active_task_tab === 'periksa-tugas'): ?>
              <div class="form-alert"><?= htmlspecialchars($task_error) ?></div>
            <?php endif; ?>
            <div class="task-panel <?= $active_task_tab === 'buat-tugas' ? 'active' : '' ?>" id="buat-tugas-panel" role="tabpanel">
            <div class="form-card">
              <div class="form-card-title">
                Buat Tugas Baru
              </div>
              <?php if ($task_error !== ''): ?>
                <div class="form-alert"><?= htmlspecialchars($task_error) ?></div>
              <?php endif; ?>
              <form method="POST" enctype="multipart/form-data" action="teacher.php?tab=buat-tugas#tugas">
                <div class="form-row">
                  <div class="form-group">
                    <label>Pilih Kelas</label>
                    <select name="class_id" required>
                      <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (string) $c['id'] === $assignment_form['class_id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['class_name']) ?> - <?= htmlspecialchars($c['subject']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group"><label>Batas Waktu</label><input type="date" name="due_date" value="<?= htmlspecialchars($assignment_form['due_date']) ?>"></div>
                </div>
                <div class="form-group"><label>Judul Tugas</label><input type="text" name="title" placeholder="cth: Latihan Soal Bab 3" value="<?= htmlspecialchars($assignment_form['title']) ?>" required></div>
                <div class="form-group"><label>Deskripsi Tugas</label><textarea name="description" placeholder="Jelaskan detail tugasnya..."><?= htmlspecialchars($assignment_form['description']) ?></textarea></div>
                <div class="form-group">
                  <label>File Lampiran</label>
                  <input type="file" name="assignment_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.png,.jpg,.jpeg">
                  <small class="form-help">Opsional. Format: PDF, Word, Excel, PowerPoint, ZIP/RAR, JPG/PNG. Maksimal 5MB.</small>
                </div>
                <button type="submit" name="create_assignment" class="btn btn-success">
                  Simpan Tugas
                </button>
              </form>
            </div>
            </div>
            <div class="task-panel <?= $active_task_tab === 'periksa-tugas' ? 'active' : '' ?>" id="periksa-tugas-panel" role="tabpanel">
            <?php if (empty($assignments)): ?>
              <p class="empty">Belum ada tugas dibuat.</p>
            <?php else: ?>
            <div class="assign-groups">
              <?php foreach ($assignment_groups as $mapel => $items): ?>
              <?php $group_classes = array_values(array_unique(array_filter(array_map(fn($item) => $item['class_name'] ?? '', $items)))); ?>
              <div class="assign-group">
                <div class="assign-group-head">
                  <div>
                    <div class="assign-group-title"><?= htmlspecialchars($mapel) ?></div>
                    <div class="assign-group-sub"><?= count($items) ?> tugas dibuat</div>
                  </div>
                  <span class="section-count"><?= count($group_classes) ?> kelas</span>
                </div>
                <div class="assign-list">
                  <?php foreach ($items as $a): ?>
                  <?php
                    $edit_payload = [
                        'id' => (int) $a['id'],
                        'class_id' => (string) $a['class_id'],
                        'due_date' => $a['due_date'] ? date('Y-m-d', strtotime($a['due_date'])) : '',
                        'title' => $a['title'],
                        'description' => $a['description'] ?? '',
                        'file' => $a['file'] ?? '',
                    ];
                  ?>
                  <div class="assign-card">
                    <div class="assign-info">
                      <div class="assign-title"><?= htmlspecialchars($a['title']) ?></div>
                      <div class="assign-meta">
                        <span><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><?= htmlspecialchars($a['class_name']) ?></span>
                        <span><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><?= $a['due_date'] ? date('d M Y', strtotime($a['due_date'])) : 'Tanpa deadline' ?></span>
                        <span><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>Dibuat: <?= date('d M Y', strtotime($a['created_at'])) ?></span>
                      </div>
                      <?php if (!empty($a['description'])): ?>
                        <div class="assign-group-sub" style="margin-top:8px;"><?= nl2br(htmlspecialchars($a['description'])) ?></div>
                      <?php endif; ?>
                      <?php if (!empty($a['file'])): ?>
                        <div class="assign-attachment">
                          <a href="<?= htmlspecialchars(app_url($a['file'])) ?>" target="_blank" class="file-link" rel="noopener">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            Lampiran: <?= htmlspecialchars(basename($a['file'])) ?>
                          </a>
                        </div>
                      <?php endif; ?>
                    </div>
                    <div class="assign-actions">
                      <span class="badge"><?= htmlspecialchars($a['class_name']) ?></span>
                      <button
                        type="button"
                        class="btn btn-outline btn-sm"
                        data-assignment="<?= htmlspecialchars(json_encode($edit_payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"
                        onclick="openEditAssignment(this)"
                      >
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Edit
                      </button>
                      <a href="cek_tugas.php?assignment_id=<?= $a['id'] ?>" class="btn btn-warning btn-sm">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        Periksa
                      </a>
                      <form method="POST" action="teacher.php?tab=periksa-tugas#tugas" onsubmit="return confirm('Hapus tugas ini? Semua pengumpulan siswa untuk tugas ini juga akan ikut terhapus.');">
                        <input type="hidden" name="assignment_id" value="<?= (int) $a['id'] ?>">
                        <button type="submit" name="delete_assignment" class="btn btn-danger btn-sm">
                          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                          Hapus
                        </button>
                      </form>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
            </div>
          </div>
        </div>
 
        <div>
          <div class="nilai-widget">
            <h4>Input Nilai UTS & UAS</h4>
            <p>Masukkan nilai akademik siswa per kelas. Nilai akhir dihitung otomatis.</p>
            <a href="input_nilai.php" class="btn-nilai-widget">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
              Buka Halaman Input Nilai →
            </a>
          </div>
 
          <div class="widget-card">
            <div class="widget-header">Info Akun</div>
            <div style="padding:16px 18px;">
              <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
                <div class="avatar" style="width:44px;height:44px;font-size:.9rem;flex-shrink:0;"><?= strtoupper(substr($user['name'], 0, 2)) ?></div>
                <div>
                  <div style="font-weight:700;font-size:.9rem;color:var(--text);"><?= htmlspecialchars($user['name']) ?></div>
                  <div style="font-size:.78rem;color:var(--text-muted);">Guru</div>
                </div>
              </div>
              <div style="font-size:.78rem;color:var(--text-muted);font-weight:600;margin-bottom:8px;">Mapel Diampu</div>
              <div class="class-grid">
                <?php if (empty($teacher_subjects)): ?>
                  <span class="empty" style="padding:2px 0;">Belum ada mapel.</span>
                <?php else: foreach ($teacher_subjects as $subject): ?>
                  <div class="class-pill" style="font-size:.77rem;padding:5px 12px;">
                    <span class="class-pill-dot"></span>
                    <div>
                      <div><?= htmlspecialchars($subject) ?></div>
                      <div class="class-pill-sub">Mata pelajaran</div>
                    </div>
                  </div>
                <?php endforeach; endif; ?>
              </div>
            </div>
          </div>
 
          <div class="widget-card" id="aktivitas">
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

<div class="modal-overlay" id="modal-edit-assignment" onclick="closeEditAssignment(event)">
  <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="edit-assignment-title" onclick="event.stopPropagation()">
    <div class="modal-head">
      <div class="modal-title" id="edit-assignment-title">Edit Tugas</div>
      <button type="button" class="modal-close" onclick="closeEditAssignment()" aria-label="Tutup modal">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <form method="POST" enctype="multipart/form-data" action="teacher.php?tab=periksa-tugas#tugas" id="form-edit-assignment">
        <input type="hidden" name="edit_assignment" value="1">
        <input type="hidden" name="assignment_id" id="edit-assignment-id">
        <div class="form-row">
          <div class="form-group">
            <label>Pilih Kelas</label>
            <select name="class_id" id="edit-assignment-class" required>
              <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?> - <?= htmlspecialchars($c['subject']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Batas Waktu</label>
            <input type="date" name="due_date" id="edit-assignment-due-date">
          </div>
        </div>
        <div class="form-group">
          <label>Judul Tugas</label>
          <input type="text" name="title" id="edit-assignment-title-input" required>
        </div>
        <div class="form-group">
          <label>Deskripsi Tugas</label>
          <textarea name="description" id="edit-assignment-description"></textarea>
        </div>
        <div class="form-group">
          <label>Ganti File Lampiran</label>
          <input type="file" name="assignment_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.png,.jpg,.jpeg">
          <small class="form-help" id="edit-current-file">Lampiran lama tetap digunakan jika tidak memilih file baru.</small>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-outline" onclick="closeEditAssignment()">Batal</button>
          <button type="submit" class="btn btn-success">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>
 
<script>
  document.querySelectorAll('[data-task-tab]').forEach((button) => {
    button.addEventListener('click', () => {
      const tab = button.dataset.taskTab;

      document.querySelectorAll('[data-task-tab]').forEach((item) => {
        const isActive = item.dataset.taskTab === tab;
        item.classList.toggle('active', isActive);
        item.setAttribute('aria-selected', isActive ? 'true' : 'false');
      });

      document.querySelectorAll('.task-panel').forEach((panel) => {
        panel.classList.toggle('active', panel.id === `${tab}-panel`);
      });

      const url = new URL(window.location.href);
      url.searchParams.set('tab', tab);
      history.replaceState(null, '', `${url.pathname}${url.search}#tugas`);
    });
  });

  function openEditAssignment(button) {
    const data = JSON.parse(button.dataset.assignment || '{}');
    const modal = document.getElementById('modal-edit-assignment');
    const form = document.getElementById('form-edit-assignment');
    const fileHelp = document.getElementById('edit-current-file');

    document.getElementById('edit-assignment-id').value = data.id || '';
    document.getElementById('edit-assignment-class').value = data.class_id || '';
    document.getElementById('edit-assignment-due-date').value = data.due_date || '';
    document.getElementById('edit-assignment-title-input').value = data.title || '';
    document.getElementById('edit-assignment-description').value = data.description || '';
    form.querySelector('input[type="file"]').value = '';

    fileHelp.textContent = data.file
      ? `Lampiran saat ini: ${data.file.split('/').pop()}. Pilih file baru jika ingin mengganti.`
      : 'Belum ada lampiran. Pilih file jika ingin menambahkan.';

    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function closeEditAssignment(event) {
    if (event && event.target !== event.currentTarget) return;
    document.getElementById('modal-edit-assignment').classList.remove('active');
    document.body.style.overflow = '';
  }

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      closeEditAssignment();
    }
  });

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
</script>
<script src="../assets/realtime-notifications.js"></script>
 
</body>
</html>
