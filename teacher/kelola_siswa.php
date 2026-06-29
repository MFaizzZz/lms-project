<?php
require __DIR__ . '/../config.php';
require_login();
$pdo  = db_connect();
$user = current_user();
if (!in_array($user['role'], ['admin', 'teacher'], true)) die('Akses Ditolak!');
$canAddSiswa = $user['role'] === 'admin';
$canManageSiswa = $user['role'] === 'admin';
$defaultStudentClass = '6A';

function enrollStudentToClass(PDO $pdo, int $user_id, string $class_name): int
{
    $classRows = $pdo->prepare("SELECT id FROM class WHERE class_name=? ORDER BY id");
    $classRows->execute([$class_name]);
    $classIds = $classRows->fetchAll(PDO::FETCH_COLUMN);

    if (empty($classIds)) {
        throw new Exception("Kelas $class_name tidak ditemukan");
    }

    $inserted = 0;
    foreach ($classIds as $class_id) {
        $cek = $pdo->prepare("SELECT 1 FROM student_class WHERE user_id=? AND class_id=?");
        $cek->execute([$user_id, $class_id]);
        if (!$cek->fetch()) {
            $pdo->prepare("INSERT INTO student_class (user_id, class_id) VALUES (?,?)")
                ->execute([$user_id, $class_id]);
            $inserted++;
        }
    }

    return $inserted;
}
 
$msg = '';
 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    if (!$canAddSiswa) {
        die('Hanya admin yang dapat menambah siswa.');
    }

    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $nis     = trim($_POST['nis']);
    $tgl     = $_POST['tanggal_lahir'];
    $alamat  = trim($_POST['alamat']);
    $pass    = password_hash('siswa123', PASSWORD_DEFAULT); 
 
    
    $cek = $pdo->prepare("SELECT id FROM user WHERE email=?");
    $cek->execute([$email]);
    $cekNis = $pdo->prepare("SELECT id FROM student WHERE nis=?");
    $cekNis->execute([$nis]);
 
    if ($cek->fetch()) {
        $msg = ['type'=>'error','text'=>'Email sudah digunakan!'];
    } elseif ($cekNis->fetch()) {
        $msg = ['type'=>'error','text'=>'NIS sudah digunakan!'];
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO user (name,email,password,role) VALUES (?,?,?,'student')")
                ->execute([$name, $email, $pass]);
            $uid = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO student (user_id,nis,tanggal_lahir,alamat) VALUES (?,?,?,?)")
                ->execute([$uid, $nis, $tgl ?: null, $alamat]);
            enrollStudentToClass($pdo, intval($uid), $defaultStudentClass);
            $pdo->commit();
            $msg = ['type'=>'success','text'=>"Siswa berhasil ditambahkan ke kelas $defaultStudentClass! Password default: siswa123"];
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $msg = ['type'=>'error','text'=>"Siswa gagal ditambahkan. Pastikan kelas $defaultStudentClass sudah dibuat."];
        }
    }
}
 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    if (!$canManageSiswa) {
        die('Hanya admin yang dapat mengubah data siswa.');
    }

    $sid    = intval($_POST['student_id']);
    $uid    = intval($_POST['user_id']);
    $name   = trim($_POST['name']);
    $nis    = trim($_POST['nis']);
    $tgl    = $_POST['tanggal_lahir'];
    $alamat = trim($_POST['alamat']);
 
    $pdo->prepare("UPDATE user SET name=? WHERE id=?")->execute([$name, $uid]);
    $pdo->prepare("UPDATE student SET nis=?,tanggal_lahir=?,alamat=? WHERE id=?")
        ->execute([$nis, $tgl ?: null, $alamat, $sid]);
    $msg = ['type'=>'success','text'=>'Data siswa berhasil diperbarui!'];
}
 

if (isset($_GET['hapus'])) {
    if (!$canManageSiswa) {
        die('Hanya admin yang dapat menghapus siswa.');
    }

    $sid = intval($_GET['hapus']);
    $row = $pdo->prepare("SELECT user_id FROM student WHERE id=?");
    $row->execute([$sid]);
    $r = $row->fetch();
    if ($r) {
        $pdo->prepare("DELETE FROM student WHERE id=?")->execute([$sid]);
        $pdo->prepare("DELETE FROM user WHERE id=?")->execute([$r['user_id']]);
        $msg = ['type'=>'success','text'=>'Siswa berhasil dihapus!'];
    }
}
 

$search = trim($_GET['search'] ?? '');
$query  = "SELECT DISTINCT s.*, u.name, u.email
           FROM student s
           JOIN user u ON s.user_id=u.id";
$params = [];
if ($user['role'] === 'teacher') {
    $query .= " JOIN student_class sc ON sc.user_id=u.id
                JOIN class c ON c.id=sc.class_id AND c.created_by=?";
    $params[] = $user['id'];
}
$query .= " WHERE u.role='student'";
if ($search) {
    $query  .= " AND (u.name LIKE ? OR s.nis LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$query .= " ORDER BY s.created_at DESC";
$st = $pdo->prepare($query);
$st->execute($params);
$students = $st->fetchAll();
$total = count($students);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Siswa — SIPANDA</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Plus Jakarta Sans',sans-serif;background:#f5f5f5;color:#1a1a2e;min-height:100vh}
 

.topbar{background:#fff;border-bottom:1px solid #eee;padding:0 32px;height:60px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:10}
.topbar-left{display:flex;align-items:center;gap:14px;min-width:0}
.back-btn{display:flex;align-items:center;gap:6px;padding:7px 14px;border-radius:9px;background:#f3f0fc;color:#6c3fd1;font-size:13px;font-weight:600;text-decoration:none;transition:.2s}
.back-btn:hover{background:#6c3fd1;color:#fff}
.back-btn svg{width:16px;height:16px}
.page-title{font-size:16px;font-weight:700;color:#1a1a2e;white-space:nowrap}
.avatar{width:34px;height:34px;background:#6c3fd1;color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px}
.user-badge{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:600;min-width:0}
.user-badge span{max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
 

.main{max-width:1000px;margin:0 auto;padding:28px 24px}
 

.alert{padding:12px 16px;border-radius:10px;margin-bottom:18px;font-size:14px;font-weight:500}
.alert-success{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0}
.alert-error{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5}
 

.card{background:#fff;border-radius:14px;padding:20px;margin-bottom:20px;box-shadow:0 1px 4px rgba(0,0,0,.06)}
.card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px}
.card-title{font-size:15px;font-weight:700}
 

.stat-row{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px}
.stat-card{background:#fff;border-radius:14px;padding:18px;box-shadow:0 1px 4px rgba(0,0,0,.06)}
.stat-num{font-size:26px;font-weight:700}
.stat-label{font-size:12px;color:#9ca3af;margin-top:2px}
 

.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.form-group{display:flex;flex-direction:column;gap:5px}
.form-group label{font-size:12px;font-weight:600;color:#6b7280}
input[type=text],input[type=email],input[type=date],textarea{width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:10px;font-family:inherit;font-size:14px;color:#1a1a2e;background:#fafafa;outline:none;transition:.2s}
input:focus,textarea:focus{border-color:#6c3fd1;background:#fff}
textarea{resize:vertical;min-height:70px}
.form-full{grid-column:1/-1}
.form-actions{grid-column:1/-1;display:flex;justify-content:flex-end;gap:8px;margin-top:4px}
 

.search-row{display:flex;gap:10px;align-items:center}
.search-row input{flex:1}
 

.btn{padding:10px 20px;border:none;border-radius:10px;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer;transition:.2s}
.btn-primary{background:#6c3fd1;color:#fff}
.btn-primary:hover{background:#5a32b0}
.btn-sm{padding:6px 12px;font-size:12px}
.btn-danger{background:#fee2e2;color:#991b1b}
.btn-danger:hover{background:#ef4444;color:#fff}
.btn-edit{background:#f3f0fc;color:#6c3fd1}
.btn-edit:hover{background:#6c3fd1;color:#fff}
.btn-cancel{background:#f3f4f6;color:#555}
 

table{width:100%;border-collapse:collapse}
thead th{padding:12px 16px;text-align:left;font-size:12px;font-weight:600;color:#9ca3af;letter-spacing:.05em;text-transform:uppercase;border-bottom:1px solid #f3f4f6}
tbody td{padding:13px 16px;border-bottom:1px solid #f9fafb;font-size:14px;vertical-align:middle}
tbody tr:last-child td{border:none}
tbody tr:hover{background:#fafafa}
.student-info{display:flex;align-items:center;gap:10px}
.av{width:34px;height:34px;border-radius:50%;background:#6c3fd1;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0}
.empty{text-align:center;padding:40px;color:#9ca3af;font-size:14px}
 

.modal{position:fixed;inset:0;background:rgba(0,0,0,.4);display:none;align-items:center;justify-content:center;z-index:999;padding:16px}
.modal.show{display:flex}
.modal-box{background:#fff;border-radius:16px;padding:24px;width:100%;max-width:480px;box-shadow:0 20px 60px rgba(0,0,0,.15);max-height:90vh;overflow-y:auto}
.modal-box h3{font-size:16px;font-weight:700;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #f3f4f6}
 

.tambah-form{display:none}
.tambah-form.show{display:block}
 
@media(max-width:768px){
  .topbar{padding:0 14px;height:56px}
  .topbar-left{gap:8px}
  .back-btn{padding:7px 10px;font-size:12px}
  .back-btn svg{width:15px;height:15px}
  .page-title{font-size:14px}
  .user-badge span{display:none}
  .avatar{width:30px;height:30px;font-size:12px}
  .main{padding:16px}
  .stat-row{grid-template-columns:repeat(2,1fr)}
  .stat-card{padding:14px}
  .stat-num{font-size:22px}
  .form-grid{grid-template-columns:1fr}
  .form-full{grid-column:1}
  .form-actions{grid-column:1;flex-direction:column-reverse}
  .form-actions .btn{width:100%}
  .search-row{flex-direction:column;align-items:stretch}
  .search-row .btn{width:100%;text-align:center}
  input[type=text],input[type=email],input[type=date],textarea{font-size:16px}
  .card{padding:16px;border-radius:12px}
  .card-header{align-items:stretch}
  .card-header .btn{width:100%}
  thead{display:none}
  tbody td{display:flex;justify-content:space-between;gap:12px;padding:8px 12px;text-align:right}
  tbody td::before{content:attr(data-label);font-weight:600;color:#9ca3af;font-size:12px;text-align:left;flex-shrink:0}
  tbody tr{display:block;margin-bottom:12px;background:#fff;border-radius:12px;padding:8px;box-shadow:0 1px 4px rgba(0,0,0,.06)}
  .student-info{align-items:flex-start;text-align:left;min-width:0}
  .student-info > div:last-child{min-width:0}
  .student-info div[style*="font-weight"]{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:190px}
  td[data-label="Siswa"]{display:block;text-align:left}
  td[data-label="Siswa"]::before{display:block;margin-bottom:6px}
  td[data-label="Alamat"] span{display:block;max-width:190px;overflow-wrap:anywhere}
  td[data-label="Aksi"] > div{width:100%;justify-content:flex-end;flex-wrap:wrap}
  .btn{min-height:40px}
  .modal{align-items:flex-end;padding:10px}
  .modal-box{max-height:calc(100vh - 20px);padding:18px;border-radius:14px}
}
@media(max-width:420px){
  .stat-row{grid-template-columns:1fr}
  .page-title{font-size:13px}
  .back-btn{padding:7px 9px}
}
</style>
</head>
<body>
 
<div class="topbar">
  <div class="topbar-left">
    <a href="<?= $user['role'] === 'admin' ? '../admin/admin.php' : 'teacher.php' ?>" class="back-btn">
      <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
      Dashboard
    </a>
    <span class="page-title">Kelola Siswa</span>
  </div>
  <div class="user-badge">
    <div class="avatar"><?= strtoupper(substr($user['name'],0,2)) ?></div>
    <span><?= htmlspecialchars($user['name']) ?></span>
  </div>
</div>
 
<div class="main">
 
  <?php if ($msg): ?>
  <div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
  <?php endif; ?>
 
  
  <div class="stat-row">
    <div class="stat-card"><div class="stat-num"><?= $total ?></div><div class="stat-label">Total Siswa</div></div>
    <div class="stat-card"><div class="stat-num"><?= count(array_filter($students, fn($s)=>$s['tanggal_lahir'])) ?></div><div class="stat-label">Data Lengkap</div></div>
    <div class="stat-card"><div class="stat-num"><?= count(array_filter($students, fn($s)=>!$s['tanggal_lahir'])) ?></div><div class="stat-label">Data Belum Lengkap</div></div>
  </div>
 
  
  <div class="card">
    <div class="card-header">
      <span class="card-title">Data Siswa</span>
      <?php if ($canAddSiswa): ?>
      <button class="btn btn-primary btn-sm" onclick="toggleForm()">+ Tambah Siswa</button>
      <?php endif; ?>
    </div>
 
    <?php if ($canAddSiswa): ?>
    <div class="tambah-form" id="tambahForm">
      <form method="post">
        <div class="form-grid">
          <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="name" placeholder="cth: Budi Santoso" required>
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" placeholder="cth: budi@email.com" required>
          </div>
          <div class="form-group">
            <label>NIS</label>
            <input type="text" name="nis" placeholder="cth: 2024001" required>
          </div>
          <div class="form-group">
            <label>Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir">
          </div>
          <div class="form-group form-full">
            <label>Alamat</label>
            <textarea name="alamat" placeholder="Alamat lengkap siswa..."></textarea>
          </div>
          <div class="form-actions">
            <button type="button" class="btn btn-cancel" onclick="toggleForm()">Batal</button>
            <button type="submit" name="tambah" class="btn btn-primary">Simpan Siswa</button>
          </div>
        </div>
      </form>
      <hr style="border:none;border-top:1px solid #f3f4f6;margin:16px 0">
    </div>
    <?php endif; ?>
 
    
    <form method="get" style="margin-bottom:16px">
      <div class="search-row">
        <input type="text" name="search" placeholder="Cari nama atau NIS..." value="<?= htmlspecialchars($search) ?>">
        <button class="btn btn-primary">Cari</button>
        <?php if($search): ?>
        <a href="kelola_siswa.php" class="btn btn-cancel">Reset</a>
        <?php endif; ?>
      </div>
    </form>
 
    
    <table>
      <thead>
        <tr><th>Siswa</th><th>NIS</th><th>Tanggal Lahir</th><th>Alamat</th><?php if ($canManageSiswa): ?><th>Aksi</th><?php endif; ?></tr>
      </thead>
      <tbody>
        <?php if(empty($students)): ?>
        <tr><td colspan="<?= $canManageSiswa ? 5 : 4 ?>"><div class="empty">Tidak ada data siswa.</div></td></tr>
        <?php endif; ?>
        <?php foreach($students as $s): ?>
        <tr>
          <td data-label="Siswa">
            <div class="student-info">
              <div class="av"><?= strtoupper($s['name'][0]) ?></div>
              <div>
                <div style="font-weight:600"><?= htmlspecialchars($s['name']) ?></div>
                <div style="font-size:12px;color:#9ca3af"><?= htmlspecialchars($s['email']) ?></div>
              </div>
            </div>
          </td>
          <td data-label="NIS"><span style="font-family:monospace;background:#f3f4f6;padding:3px 8px;border-radius:6px;font-size:13px"><?= htmlspecialchars($s['nis']) ?></span></td>
          <td data-label="Tanggal Lahir"><?= $s['tanggal_lahir'] ? date('d M Y', strtotime($s['tanggal_lahir'])) : '<span style="color:#9ca3af">—</span>' ?></td>
          <td data-label="Alamat" style="max-width:200px"><span style="font-size:13px;color:#555"><?= $s['alamat'] ? htmlspecialchars(substr($s['alamat'],0,50)).(strlen($s['alamat'])>50?'...':'') : '<span style="color:#9ca3af">—</span>' ?></span></td>
          <?php if ($canManageSiswa): ?>
          <td data-label="Aksi">
            <div style="display:flex;gap:6px">
              <button class="btn btn-edit btn-sm" onclick='openEdit(<?= json_encode($s) ?>)'>Edit</button>
              <a href="?hapus=<?= $s['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus siswa ini? Akun login juga akan dihapus!')">Hapus</a>
            </div>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
 
</div>
 

<div class="modal" id="modalEdit">
  <div class="modal-box">
    <h3>Edit Data Siswa</h3>
    <form method="post">
      <input type="hidden" name="student_id" id="edit_student_id">
      <input type="hidden" name="user_id" id="edit_user_id">
      <div class="form-grid">
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="name" id="edit_name" required>
        </div>
        <div class="form-group">
          <label>NIS</label>
          <input type="text" name="nis" id="edit_nis" required>
        </div>
        <div class="form-group">
          <label>Tanggal Lahir</label>
          <input type="date" name="tanggal_lahir" id="edit_tgl">
        </div>
        <div class="form-group form-full">
          <label>Alamat</label>
          <textarea name="alamat" id="edit_alamat"></textarea>
        </div>
        <div class="form-actions">
          <button type="button" class="btn btn-cancel" onclick="closeEdit()">Batal</button>
          <button type="submit" name="edit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
      </div>
    </form>
  </div>
</div>
 
<script>
function toggleForm(){
  const f = document.getElementById('tambahForm');
  f.classList.toggle('show');
}
function openEdit(s){
  document.getElementById('edit_student_id').value = s.id;
  document.getElementById('edit_user_id').value    = s.user_id;
  document.getElementById('edit_name').value       = s.name;
  document.getElementById('edit_nis').value        = s.nis;
  document.getElementById('edit_tgl').value        = s.tanggal_lahir || '';
  document.getElementById('edit_alamat').value     = s.alamat || '';
  document.getElementById('modalEdit').classList.add('show');
}
function closeEdit(){document.getElementById('modalEdit').classList.remove('show')}
window.onclick = e => { if(e.target.id==='modalEdit') closeEdit() }
</script>
</body>
</html>
