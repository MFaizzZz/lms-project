<?php
require __DIR__ . '/../config.php';
require_login();
$pdo  = db_connect();
$user = current_user();
if ($user['role'] !== 'teacher') die('Akses Ditolak!');
 
$aid    = isset($_GET['assignment_id']) ? intval($_GET['assignment_id']) : 0;
$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');
 
$all = $subs = [];
$selected = null;
 
if ($aid) {
    $sa = $pdo->prepare("
        SELECT a.*,
               c.class_name,
               c.subject AS class_subject,
               subj.name AS assignment_subject,
               COALESCE(NULLIF(TRIM(subj.name), ''), NULLIF(TRIM(c.subject), ''), 'Tanpa Mata Pelajaran') AS mapel_label
        FROM assignment a
        JOIN class c ON a.class_id = c.id
        LEFT JOIN subject subj ON a.mapel_id = subj.id
        WHERE a.id = ? AND a.created_by = ?
        LIMIT 1
    ");
    $sa->execute([$aid, $user['id']]);
    $selected = $sa->fetch();

    if ($selected) {
        $st = $pdo->prepare("
            SELECT s.*, u.name AS student_name 
            FROM submission s 
            JOIN user u ON s.user_id = u.id 
            WHERE s.assignment_id = ? 
            ORDER BY s.submitted_at DESC
        ");
        $st->execute([$aid]);
        $all = $st->fetchAll();
 
        foreach ($all as $s) {
            $graded = $s['nilai'] !== null && $s['nilai'] !== '';
            $ok  = $search === '' || stripos($s['student_name'], $search) !== false;
            $ok2 = $filter==='all'
                || ($filter==='belum' && !$graded)
                || ($filter==='sudah' && $graded)
                || ($filter==='terlambat' && $s['late']);
            if ($ok && $ok2) $subs[] = $s;
        }
    }
}

$assignments_stmt = $pdo->prepare("
    SELECT a.*,
           c.class_name,
           c.subject AS class_subject,
           subj.name AS assignment_subject,
           COALESCE(NULLIF(TRIM(subj.name), ''), NULLIF(TRIM(c.subject), ''), 'Tanpa Mata Pelajaran') AS mapel_label
    FROM assignment a
    JOIN class c ON a.class_id = c.id
    LEFT JOIN subject subj ON a.mapel_id = subj.id
    WHERE a.created_by = ?
    ORDER BY mapel_label ASC, a.due_date IS NULL, a.due_date ASC, a.created_at DESC
");
$assignments_stmt->execute([$user['id']]);
$all_assignments = $assignments_stmt->fetchAll();

$selected_mapel = $selected['mapel_label'] ?? '';
$assignments = $selected_mapel !== ''
    ? array_values(array_filter($all_assignments, fn($a) => ($a['mapel_label'] ?? '') === $selected_mapel))
    : $all_assignments;

$assignment_groups = [];
foreach ($assignments as $assignment) {
    $mapel = trim((string) ($assignment['mapel_label'] ?? ''));
    if ($mapel === '') {
        $mapel = 'Tanpa Mata Pelajaran';
    }
    $assignment_groups[$mapel][] = $assignment;
}
 
$total  = count($all);
$graded = count(array_filter($all, fn($s) => $s['nilai'] !== null && $s['nilai'] !== ''));
$late   = count(array_filter($all, fn($s) => $s['late']));
 
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['beri_nilai'])) {
    $nilai = intval($_POST['nilai']);
    $pdo->prepare("UPDATE submission SET nilai=?, nilai_angka=?, komentar=? WHERE id=?")
        ->execute([$nilai, $nilai, trim($_POST['komentar']), intval($_POST['submission_id'])]);
    header("Location: cek_tugas.php?assignment_id=$aid&filter=$filter&search=".urlencode($search));
    exit();
}
 


$plagiarism_results = [];
if ($aid && count($all) >= 2) {
    $text_subs = array_filter($all, fn($s) => !empty(trim($s['text_answer'] ?? '')));
    $text_subs = array_values($text_subs);
    for ($i = 0; $i < count($text_subs); $i++) {
        for ($j = $i + 1; $j < count($text_subs); $j++) {
            similar_text(
                strtolower(trim($text_subs[$i]['text_answer'])),
                strtolower(trim($text_subs[$j]['text_answer'])),
                $pct
            );
            $pct = round($pct, 1);
            if ($pct > 0) {
                $plagiarism_results[] = [
                    'siswa_a'  => $text_subs[$i]['student_name'],
                    'siswa_b'  => $text_subs[$j]['student_name'],
                    'persen'   => $pct,
                    'level'    => $pct >= 80 ? 'tinggi' : ($pct >= 50 ? 'sedang' : 'rendah'),
                ];
            }
        }
    }
    
    usort($plagiarism_results, fn($a, $b) => $b['persen'] <=> $a['persen']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Periksa Tugas — SIPANDA</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Plus Jakarta Sans',sans-serif;background:#f5f5f5;color:#1a1a2e;min-height:100vh}
 
.topbar{background:#fff;border-bottom:1px solid #eee;padding:0 32px;height:60px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:10}
.topbar-left{display:flex;align-items:center;gap:14px}
.back-btn{display:flex;align-items:center;gap:6px;padding:7px 14px;border-radius:9px;background:#f3f0fc;color:#6c3fd1;font-size:13px;font-weight:600;text-decoration:none;transition:.2s}
.back-btn:hover{background:#6c3fd1;color:#fff}
.back-btn svg{width:16px;height:16px}
.page-title{font-size:16px;font-weight:700;color:#1a1a2e}
.user-badge{display:flex;align-items:center;gap:8px}
.avatar{width:34px;height:34px;background:#6c3fd1;color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px}
 
.main{max-width:1060px;margin:0 auto;padding:28px 24px}
.card{background:#fff;border-radius:14px;padding:20px;margin-bottom:20px;box-shadow:0 1px 4px rgba(0,0,0,.06)}
 
.form-row{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end}
.form-group{flex:1;min-width:180px}
select,input[type=text]{width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:10px;font-family:inherit;font-size:14px;color:#1a1a2e;background:#fafafa;outline:none;transition:.2s}
select:focus,input:focus{border-color:#6c3fd1;background:#fff}
.context-note{display:inline-flex;align-items:center;gap:6px;margin-bottom:12px;padding:6px 10px;border-radius:999px;background:#f3f0fc;color:#6c3fd1;font-size:12px;font-weight:700}
.context-note span{color:#9ca3af;font-weight:600}
.btn{padding:10px 20px;border:none;border-radius:10px;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer;transition:.2s}
.btn-primary{background:#6c3fd1;color:#fff}
.btn-primary:hover{background:#5a32b0}
.btn-sm{padding:7px 14px;font-size:13px}
.btn-success{background:#10b981;color:#fff}
.btn-success:hover{background:#059669}
.btn-info{background:#3b82f6;color:#fff}
.btn-info:hover{background:#2563eb}
.btn-cancel{background:#f3f4f6;color:#555}
.btn-cancel:hover{background:#e5e7eb}
.btn-plagiat{background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;display:inline-flex;align-items:center;gap:7px;}
.btn-plagiat:hover{background:linear-gradient(135deg,#d97706,#b45309);transform:translateY(-1px)}
.btn-plagiat svg{width:15px;height:15px}
 
.tabs{display:flex;gap:6px;margin-bottom:16px}
.tabs a{padding:7px 16px;border-radius:8px;font-size:13px;font-weight:500;text-decoration:none;color:#777;background:#f3f4f6;transition:.2s}
.tabs a.active,.tabs a:hover{background:#6c3fd1;color:#fff}
 
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px}
.stat-card{background:#fff;border-radius:14px;padding:18px;box-shadow:0 1px 4px rgba(0,0,0,.06)}
.stat-num{font-size:26px;font-weight:700;color:#1a1a2e}
.stat-label{font-size:12px;color:#9ca3af;margin-top:2px}
 
table{width:100%;border-collapse:collapse}
thead th{padding:12px 16px;text-align:left;font-size:12px;font-weight:600;color:#9ca3af;letter-spacing:.05em;text-transform:uppercase;border-bottom:1px solid #f3f4f6}
tbody td{padding:14px 16px;border-bottom:1px solid #f9fafb;font-size:14px;vertical-align:middle}
tbody tr:last-child td{border:none}
tbody tr:hover{background:#fafafa}
.student-info{display:flex;align-items:center;gap:10px}
.av{width:34px;height:34px;border-radius:50%;background:#6c3fd1;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;flex-shrink:0}
 
.badge{display:inline-block;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600}
.badge-green{background:#d1fae5;color:#065f46}
.badge-yellow{background:#fef3c7;color:#92400e}
.badge-red{background:#fee2e2;color:#991b1b}
.badge-gray{background:#f3f4f6;color:#6b7280}
.badge-late{background:#fee2e2;color:#991b1b;font-size:11px;padding:2px 8px}
 
.action-btns{display:flex;gap:6px;flex-wrap:wrap}
 

.plagiat-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px}
.plagiat-title{display:flex;align-items:center;gap:8px;font-size:15px;font-weight:700}
.plagiat-title svg{width:20px;height:20px;color:#d97706}
.plagiat-legend{display:flex;gap:12px;font-size:12px;flex-wrap:wrap}
.leg-dot{width:10px;height:10px;border-radius:50%;display:inline-block;margin-right:4px}
 
.plagiat-table thead th{background:#fffbeb}
.pct-bar-wrap{display:flex;align-items:center;gap:10px}
.pct-bar{height:8px;border-radius:99px;flex-shrink:0;transition:width .4s}
.pct-num{font-weight:700;font-size:13px;min-width:42px}
 
.level-tinggi{background:#fee2e2;color:#991b1b;border-radius:20px;padding:3px 10px;font-size:12px;font-weight:700}
.level-sedang{background:#fef3c7;color:#92400e;border-radius:20px;padding:3px 10px;font-size:12px;font-weight:700}
.level-rendah{background:#d1fae5;color:#065f46;border-radius:20px;padding:3px 10px;font-size:12px;font-weight:700}
 
.plagiat-empty{text-align:center;padding:28px;color:#9ca3af;font-size:14px}
.plagiat-note{font-size:12px;color:#9ca3af;margin-top:12px;padding:10px 14px;background:#f9fafb;border-radius:8px;border-left:3px solid #e5e7eb}
 

.modal{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:999;padding:16px}
.modal.show{display:flex}
 
.modal-box{background:#fff;border-radius:16px;padding:28px;width:100%;max-width:380px;box-shadow:0 20px 60px rgba(0,0,0,.18)}
.modal-box h3{font-size:16px;font-weight:700;margin-bottom:4px}
.modal-box .sub-text{font-size:13px;color:#777;margin-bottom:18px}
.modal-box input[type=number],.modal-box textarea{width:100%;padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:10px;font-family:inherit;font-size:14px;margin-bottom:10px;outline:none;resize:vertical;transition:.2s}
.modal-box input:focus,.modal-box textarea:focus{border-color:#6c3fd1}
.modal-footer{display:flex;justify-content:flex-end;gap:8px;margin-top:6px}
 
.modal-jawaban-box{background:#fff;border-radius:16px;padding:28px;width:100%;max-width:600px;max-height:88vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.18)}
.modal-jawaban-box h3{font-size:17px;font-weight:700;margin-bottom:6px}
.jw-meta{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:20px}
.jw-meta-item{display:flex;align-items:center;gap:5px;font-size:13px;color:#6b7280}
.jw-meta-item svg{width:14px;height:14px}
.section-label{font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#9ca3af;margin-bottom:8px}
.jawaban-box{background:#f8fafc;border:1.5px solid #e5e7eb;border-radius:12px;padding:16px;font-size:14px;line-height:1.75;color:#1a1a2e;white-space:pre-wrap;word-break:break-word;min-height:80px}
.empty-answer{background:#f8fafc;border:1.5px dashed #e5e7eb;border-radius:12px;padding:20px;text-align:center;color:#9ca3af;font-size:13px}
.file-chip{display:inline-flex;align-items:center;gap:8px;background:#f3f0fc;border-radius:10px;padding:10px 16px;text-decoration:none;color:#6c3fd1;font-size:13px;font-weight:600;transition:.2s;margin-top:4px}
.file-chip:hover{background:#6c3fd1;color:#fff}
.file-chip svg{width:16px;height:16px;flex-shrink:0}
.divider{height:1px;background:#f3f4f6;margin:18px 0}
.nilai-info{display:flex;align-items:center;gap:8px;font-size:14px}
 
.empty{text-align:center;padding:40px;color:#9ca3af;font-size:14px}
 
@media(max-width:768px){
  .topbar{padding:0 16px}
  .main{padding:16px}
  .stats{grid-template-columns:repeat(2,1fr)}
  .form-row{flex-direction:column}
  .tabs{flex-wrap:wrap}
}
</style>
</head>
<body>
 
<div class="topbar">
  <div class="topbar-left">
    <a href="teacher.php" class="back-btn">
      <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
        <path d="M19 12H5M12 5l-7 7 7 7"/>
      </svg>
      Dashboard
    </a>
    <span class="page-title">Periksa Tugas</span>
  </div>
  <div class="user-badge">
    <div class="avatar"><?= strtoupper(substr($user['name'],0,2)) ?></div>
    <span style="font-size:14px;font-weight:600"><?= htmlspecialchars($user['name']) ?></span>
  </div>
</div>
 
<div class="main">
 
  <div class="card">
    <form method="get">
      <?php if ($selected_mapel !== ''): ?>
        <div class="context-note">Kategori: <?= htmlspecialchars($selected_mapel) ?> <span><?= count($assignments) ?> tugas</span></div>
      <?php endif; ?>
      <div class="form-row">
        <div class="form-group">
          <select name="assignment_id">
            <option value="0">Pilih Tugas</option>
            <?php foreach ($assignment_groups as $mapel => $items): ?>
              <?php if ($selected_mapel === ''): ?><optgroup label="<?= htmlspecialchars($mapel) ?>"><?php endif; ?>
              <?php foreach ($items as $a): ?>
              <option value="<?= $a['id'] ?>" <?= $aid==$a['id']?'selected':'' ?>>
                <?= htmlspecialchars($a['title']) ?>
              </option>
              <?php endforeach; ?>
              <?php if ($selected_mapel === ''): ?></optgroup><?php endif; ?>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <input type="text" name="search" placeholder="Cari siswa..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <button class="btn btn-primary">Lihat</button>
      </div>
    </form>
  </div>
 
  <?php if ($aid && $selected): ?>
 
  <div class="tabs">
    <?php foreach(['all'=>'Semua','belum'=>'Belum Dinilai','sudah'=>'Sudah Dinilai','terlambat'=>'Terlambat'] as $k=>$v): ?>
    <a href="?assignment_id=<?= $aid ?>&filter=<?= $k ?>" class="<?= $filter==$k?'active':'' ?>"><?= $v ?></a>
    <?php endforeach; ?>
  </div>
 
  <div class="stats">
    <div class="stat-card"><div class="stat-num"><?= $total ?></div><div class="stat-label">Total Masuk</div></div>
    <div class="stat-card"><div class="stat-num"><?= $graded ?></div><div class="stat-label">Sudah Dinilai</div></div>
    <div class="stat-card"><div class="stat-num"><?= $total-$graded ?></div><div class="stat-label">Belum Dinilai</div></div>
    <div class="stat-card"><div class="stat-num"><?= $late ?></div><div class="stat-label">Terlambat</div></div>
  </div>
 
  
  <div class="card">
    <table>
      <thead>
        <tr>
          <th>Siswa</th>
          <th>Waktu Submit</th>
          <th>Nilai</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if(empty($subs)): ?>
        <tr><td colspan="4"><div class="empty">Tidak ada data ditemukan.</div></td></tr>
        <?php endif; ?>
 
        <?php foreach ($subs as $s): ?>
        <tr>
          <td>
            <div class="student-info">
              <div class="av"><?= strtoupper(mb_substr($s['student_name'],0,1)) ?></div>
              <div>
                <div style="font-weight:600"><?= htmlspecialchars($s['student_name']) ?></div>
                <?php if($s['late']): ?>
                  <span class="badge badge-late">Terlambat</span>
                <?php endif; ?>
              </div>
            </div>
          </td>
          <td style="color:#6b7280;font-size:13px">
            <?= date('d M Y, H:i', strtotime($s['submitted_at'])) ?>
          </td>
          <td>
            <?php
              $n = $s['nilai'];
              if ($n === null || $n === '') {
                echo '<span class="badge badge-gray">Belum</span>';
              } elseif ($n >= 80) {
                echo '<span class="badge badge-green">'.$n.'</span>';
              } elseif ($n >= 60) {
                echo '<span class="badge badge-yellow">'.$n.'</span>';
              } else {
                echo '<span class="badge badge-red">'.$n.'</span>';
              }
            ?>
          </td>
          <td>
            <div class="action-btns">
              <button class="btn btn-info btn-sm"
                onclick='lihatJawaban(<?= htmlspecialchars(json_encode([
                  "id"           => $s["id"],
                  "student_name" => $s["student_name"],
                  "text_answer"  => $s["text_answer"],
                  "file"         => $s["file"] ? app_url($s["file"]) : "",
                  "submitted_at" => date("d M Y, H:i", strtotime($s["submitted_at"])),
                  "late"         => (bool)$s["late"],
                  "nilai"        => $s["nilai"],
                  "komentar"     => $s["komentar"],
                ]), ENT_QUOTES) ?>)'>
                Jawaban
              </button>
              <button class="btn btn-success btn-sm"
                onclick="openModal(<?= $s['id'] ?>,'<?= htmlspecialchars($s['student_name'],ENT_QUOTES) ?>',<?= (int)$s['nilai'] ?>,'<?= htmlspecialchars($s['komentar'] ?? '',ENT_QUOTES) ?>')">
                Nilai
              </button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
 
  
  <div class="card">
    <div class="plagiat-header">
      <div class="plagiat-title">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path d="M9 12h6M9 16h6M9 8h6M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/>
        </svg>
        Hasil Cek Plagiarisme Jawaban Teks
      </div>
      <div class="plagiat-legend">
        <span><span class="leg-dot" style="background:#ef4444;"></span>Tinggi ≥80%</span>
        <span><span class="leg-dot" style="background:#f59e0b;"></span>Sedang ≥50%</span>
        <span><span class="leg-dot" style="background:#10b981;"></span>Rendah &lt;50%</span>
      </div>
    </div>
 
    <?php if (count($all) < 2): ?>
      <div class="plagiat-empty">⚠️ Minimal 2 jawaban diperlukan untuk cek plagiarisme.</div>
    <?php elseif (empty($plagiarism_results)): ?>
      <div class="plagiat-empty">✅ Tidak ada jawaban teks yang bisa dibandingkan (mungkin semua mengumpulkan file).</div>
    <?php else: ?>
      <table class="plagiat-table">
        <thead>
          <tr>
            <th>Siswa A</th>
            <th>Siswa B</th>
            <th>Kemiripan</th>
            <th>Level</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($plagiarism_results as $p): ?>
          <tr>
            <td style="font-weight:600"><?= htmlspecialchars($p['siswa_a']) ?></td>
            <td style="font-weight:600"><?= htmlspecialchars($p['siswa_b']) ?></td>
            <td>
              <div class="pct-bar-wrap">
                <div class="pct-bar" style="
                  width:<?= min($p['persen'], 100) ?>px;
                  background:<?= $p['level']==='tinggi' ? '#ef4444' : ($p['level']==='sedang' ? '#f59e0b' : '#10b981') ?>;
                "></div>
                <span class="pct-num" style="color:<?= $p['level']==='tinggi' ? '#991b1b' : ($p['level']==='sedang' ? '#92400e' : '#065f46') ?>">
                  <?= $p['persen'] ?>%
                </span>
              </div>
            </td>
            <td>
              <span class="level-<?= $p['level'] ?>">
                <?= $p['level']==='tinggi' ? '🔴 Tinggi' : ($p['level']==='sedang' ? '🟡 Sedang' : '🟢 Rendah') ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="plagiat-note">
        ℹ️ Persentase dihitung berdasarkan kemiripan teks jawaban antar siswa menggunakan algoritma <i>similar_text</i>.
        Kemiripan tinggi (≥80%) perlu ditindaklanjuti lebih lanjut oleh guru.
      </div>
    <?php endif; ?>
  </div>
 
  <?php endif; ?>
</div>
 

<div class="modal" id="modalNilai">
  <div class="modal-box">
    <h3>Beri Nilai</h3>
    <p class="sub-text" id="nama_siswa"></p>
    <form method="post">
      <input type="hidden" name="submission_id" id="submission_id">
      <input type="number" name="nilai" id="input_nilai" placeholder="Nilai (0–100)" min="0" max="100" required>
      <textarea name="komentar" id="input_komentar" placeholder="Komentar / feedback untuk siswa (opsional)" rows="4"></textarea>
      <div class="modal-footer">
        <button type="button" class="btn btn-cancel" onclick="closeModal()">Batal</button>
        <button name="beri_nilai" class="btn btn-success">Simpan</button>
      </div>
    </form>
  </div>
</div>
 

<div class="modal" id="modalJawaban">
  <div class="modal-jawaban-box">
    <h3 id="jw_nama"></h3>
    <div class="jw-meta">
      <div class="jw-meta-item">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path d="M12 8v4l3 3M12 22C6.477 22 2 17.523 2 12S6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z"/>
        </svg>
        <span id="jw_waktu"></span>
      </div>
      <div id="jw_late_wrap" class="jw-meta-item" style="display:none;color:#991b1b">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path d="M12 9v4M12 17h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
        </svg>
        <span>Terlambat</span>
      </div>
    </div>
    <div class="section-label">Jawaban Teks</div>
    <div id="jw_teks_wrap"></div>
    <div class="divider"></div>
    <div class="section-label">File Lampiran</div>
    <div id="jw_file_wrap"></div>
    <div class="divider"></div>
    <div class="section-label">Penilaian Saat Ini</div>
    <div id="jw_nilai_wrap" class="nilai-info"></div>
    <div class="modal-footer" style="margin-top:20px">
      <button type="button" class="btn btn-cancel" onclick="closeJawaban()">Tutup</button>
      <button type="button" class="btn btn-success" id="jw_btn_nilai">Beri Nilai</button>
    </div>
  </div>
</div>
 
<script>
function openModal(id, nama, nilaiSaat, komentarSaat) {
  document.getElementById('submission_id').value = id;
  document.getElementById('nama_siswa').textContent = 'Siswa: ' + nama;
  document.getElementById('input_nilai').value    = nilaiSaat || '';
  document.getElementById('input_komentar').value = komentarSaat || '';
  document.getElementById('modalNilai').classList.add('show');
}
function closeModal() {
  document.getElementById('modalNilai').classList.remove('show');
}
 
function lihatJawaban(s) {
  document.getElementById('jw_nama').textContent = 'Jawaban: ' + s.student_name;
  document.getElementById('jw_waktu').textContent = s.submitted_at;
  const lateWrap = document.getElementById('jw_late_wrap');
  lateWrap.style.display = s.late ? 'flex' : 'none';
 
  const teksWrap = document.getElementById('jw_teks_wrap');
  if (s.text_answer && s.text_answer.trim() !== '') {
    teksWrap.innerHTML = '<div class="jawaban-box">' + escHtml(s.text_answer) + '</div>';
  } else {
    teksWrap.innerHTML = '<div class="empty-answer">Tidak ada jawaban teks.</div>';
  }
 
  const fileWrap = document.getElementById('jw_file_wrap');
  if (s.file && s.file.trim() !== '') {
    const namaFile = s.file.split('/').pop() || s.file;
    const ext = namaFile.split('.').pop().toLowerCase();
    const imgExt = ['jpg','jpeg','png','gif','webp','bmp'];
    if (imgExt.includes(ext)) {
      fileWrap.innerHTML =
        '<img src="' + escAttr(s.file) + '" alt="Lampiran" style="max-width:100%;border-radius:10px;margin-bottom:8px"><br>' +
        '<a href="' + escAttr(s.file) + '" target="_blank" class="file-chip">' + iconDownload() + namaFile + '</a>';
    } else {
      fileWrap.innerHTML =
        '<a href="' + escAttr(s.file) + '" target="_blank" class="file-chip">' + iconFile() + namaFile + '</a>';
    }
  } else {
    fileWrap.innerHTML = '<div class="empty-answer">Tidak ada file lampiran.</div>';
  }
 
  const nilaiWrap = document.getElementById('jw_nilai_wrap');
  if (s.nilai !== null && s.nilai !== '' && s.nilai !== 0) {
    const cls = s.nilai >= 80 ? 'badge-green' : s.nilai >= 60 ? 'badge-yellow' : 'badge-red';
    nilaiWrap.innerHTML =
      '<span class="badge ' + cls + '" style="font-size:16px">' + s.nilai + '</span>' +
      (s.komentar ? '<span style="color:#6b7280;font-size:13px;margin-left:4px">"' + escHtml(s.komentar) + '"</span>' : '');
  } else {
    nilaiWrap.innerHTML = '<span class="badge badge-gray">Belum dinilai</span>';
  }
 
  document.getElementById('jw_btn_nilai').onclick = function() {
    closeJawaban();
    openModal(s.id, s.student_name, s.nilai, s.komentar);
  };
 
  document.getElementById('modalJawaban').classList.add('show');
}
 
function closeJawaban() {
  document.getElementById('modalJawaban').classList.remove('show');
}
 
function escHtml(str) {
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function escAttr(str){ return escHtml(str); }
 
function iconFile() {
  return '<svg style="width:16px;height:16px;flex-shrink:0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>';
}
function iconDownload() {
  return '<svg style="width:16px;height:16px;flex-shrink:0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>';
}
 
window.onclick = e => {
  if (e.target.id === 'modalNilai')   closeModal();
  if (e.target.id === 'modalJawaban') closeJawaban();
};
</script>
</body>
</html>
