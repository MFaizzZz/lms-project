<?php
require __DIR__ . '/../config.php';
require_login();
$pdo = db_connect();
$user = current_user();
 
if ($user['role'] !== 'admin') die("Akses ditolak!");
 
$msg = '';
$msg_type = '';
$active_tab = $_GET['tab'] ?? 'dashboard';
if ($active_tab === 'laporan') {
    $active_tab = 'laporan_password';
}

function ensureGuruTable(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS guru (
          id int(11) NOT NULL AUTO_INCREMENT,
          user_id int(11) NOT NULL,
          nip varchar(30) NOT NULL,
          alamat text DEFAULT NULL,
          created_at timestamp NOT NULL DEFAULT current_timestamp(),
          PRIMARY KEY (id),
          UNIQUE KEY user_id (user_id),
          UNIQUE KEY nip (nip),
          CONSTRAINT fk_guru_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    $hasUserNip = $pdo->query("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'user'
          AND COLUMN_NAME = 'nip'
    ")->fetchColumn();

    if ($hasUserNip) {
        $pdo->exec("
            INSERT INTO guru (user_id, nip)
            SELECT id, nip
            FROM user
            WHERE role = 'teacher'
              AND nip IS NOT NULL
              AND nip <> ''
            ON DUPLICATE KEY UPDATE nip = VALUES(nip)
        ");
    }
}

ensureGuruTable($pdo);

function enrollStudentToClass(PDO $pdo, int $user_id, string $class_name): int
{
    $classRows = $pdo->prepare("SELECT id FROM class WHERE class_name=? ORDER BY id");
    $classRows->execute([$class_name]);
    $classIds = $classRows->fetchAll(PDO::FETCH_COLUMN);

    if (empty($classIds)) {
        throw new Exception("Kelas $class_name tidak ditemukan");
    }

    $currentClassIdsStmt = $pdo->prepare("SELECT class_id FROM student_class WHERE user_id=? ORDER BY class_id");
    $currentClassIdsStmt->execute([$user_id]);
    $currentClassIds = array_map('intval', $currentClassIdsStmt->fetchAll(PDO::FETCH_COLUMN));
    $targetClassIds = array_map('intval', $classIds);
    sort($currentClassIds);
    sort($targetClassIds);

    if ($currentClassIds === $targetClassIds) {
        return 0;
    }

    $pdo->prepare("DELETE FROM student_class WHERE user_id=?")->execute([$user_id]);

    $inserted = 0;
    foreach ($targetClassIds as $class_id) {
        $pdo->prepare("INSERT INTO student_class (user_id, class_id) VALUES (?,?)")
            ->execute([$user_id, $class_id]);
        $inserted++;
    }

    return $inserted;
}
 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 
    
    if (isset($_POST['create_class_group'])) {
        $active_tab = 'dashboard';
        $class_name = trim($_POST['class_name'] ?? '');
        $teacher_id = intval($_POST['teacher_id'] ?? 0);

        $allowed_class_names = ['1','2','3','4','5','6A','6B'];
        if ($class_name === '' || !in_array($class_name, $allowed_class_names, true)) {
            $msg = "Nama kelas tidak valid."; $msg_type = 'error';
        } elseif ($teacher_id <= 0) {
            $msg = "Guru wajib dipilih."; $msg_type = 'error';
        } else {
            $cekGuru = $pdo->prepare("SELECT id, name FROM user WHERE id=? AND role='teacher' LIMIT 1");
            $cekGuru->execute([$teacher_id]);
            $guruRow = $cekGuru->fetch(PDO::FETCH_ASSOC);
            if (!$guruRow) {
                $msg = "Guru tidak ditemukan."; $msg_type = 'error';
            } else {
                $mapels = $pdo->query("SELECT nama_mapel FROM mata_pelajaran ORDER BY nama_mapel")->fetchAll(PDO::FETCH_COLUMN);
                if (empty($mapels)) {
                    $msg = "Belum ada data mata pelajaran. Tambahkan mapel dulu."; $msg_type = 'error';
                } else {
                    $created = 0;
                    $updated = 0;
                    $pdo->beginTransaction();
                    try {
                        foreach ($mapels as $mapel_name) {
                            $cekKelas = $pdo->prepare("SELECT id, created_by FROM class WHERE class_name=? AND subject=? LIMIT 1");
                            $cekKelas->execute([$class_name, $mapel_name]);
                            $existing = $cekKelas->fetch(PDO::FETCH_ASSOC);

                            if ($existing) {
                                if (intval($existing['created_by']) !== $teacher_id) {
                                    $pdo->prepare("UPDATE class SET created_by=? WHERE id=?")
                                        ->execute([$teacher_id, $existing['id']]);
                                    $updated++;
                                }
                            } else {
                                $pdo->prepare("INSERT INTO class (class_name, subject, created_by, created_at) VALUES (?,?,?,NOW())")
                                    ->execute([$class_name, $mapel_name, $teacher_id]);
                                $created++;
                            }
                        }

                        $pdo->prepare("INSERT INTO activity_log(user_id, activity) VALUES(?,?)")
                            ->execute([$user['id'], "Mengelola kelas $class_name (buat:$created, ubah:$updated) untuk guru: " . $guruRow['name']]);

                        $pdo->commit();
                        $msg = "Kelas <b>$class_name</b> berhasil diproses. Dibuat: <b>$created</b>, diperbarui: <b>$updated</b>."; $msg_type = 'success';
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $msg = "Gagal membuat/menetapkan kelas."; $msg_type = 'error';
                    }
                }
            }
        }
    }

    
    if (isset($_POST['add_guru'])) {
        $name     = trim($_POST['name']);
        $nip      = trim($_POST['nip']);
        $alamat   = trim($_POST['alamat'] ?? '');
        $email    = trim($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $assigned_class_name = trim($_POST['assigned_class_name'] ?? '');
 
        $cek = $pdo->prepare("SELECT id FROM user WHERE email=?");
        $cek->execute([$email]);
        $cekNip = $pdo->prepare("SELECT id FROM guru WHERE nip=?");
        $cekNip->execute([$nip]);
        if ($nip === '') {
            $msg = "NIP guru wajib diisi!"; $msg_type = 'error';
        } elseif ($cek->fetch()) {
            $msg = "Email sudah terdaftar!"; $msg_type = 'error';
        } elseif ($cekNip->fetch()) {
            $msg = "NIP guru sudah terdaftar!"; $msg_type = 'error';
        } else {
            $stmt = $pdo->prepare("INSERT INTO user (name, email, password, role) VALUES (?,?,?, 'teacher')");
            $stmt->execute([$name, $email, $password]);
            $new_id = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO guru (user_id, nip, alamat) VALUES (?,?,?)")
                ->execute([$new_id, $nip, $alamat]);
            if ($assigned_class_name !== '') {
                $pdo->prepare("UPDATE class SET created_by=? WHERE class_name=?")
                    ->execute([$new_id, $assigned_class_name]);
            }
            $msg = "Guru <b>$name</b> berhasil ditambahkan!"; $msg_type = 'success';
        }
        $active_tab = 'guru';
    }
 
    
    if (isset($_POST['edit_guru'])) {
        $uid   = intval($_POST['user_id']);
        $name  = trim($_POST['name']);
        $nip   = trim($_POST['nip']);
        $alamat = trim($_POST['alamat'] ?? '');
        $email = trim($_POST['email']);
        $assigned_class_name = trim($_POST['assigned_class_name'] ?? '');
 
        $cek = $pdo->prepare("SELECT id FROM user WHERE email=? AND id!=?");
        $cek->execute([$email, $uid]);
        $cekNip = $pdo->prepare("SELECT id FROM guru WHERE nip=? AND user_id!=?");
        $cekNip->execute([$nip, $uid]);
        if ($nip === '') {
            $msg = "NIP guru wajib diisi!"; $msg_type = 'error';
        } elseif ($cek->fetch()) {
            $msg = "Email sudah digunakan oleh pengguna lain!"; $msg_type = 'error';
        } elseif ($cekNip->fetch()) {
            $msg = "NIP guru sudah digunakan oleh guru lain!"; $msg_type = 'error';
        } else {
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE user SET name=?, email=?, password=? WHERE id=? AND role='teacher'")
                    ->execute([$name, $email, $password, $uid]);
            } else {
                $pdo->prepare("UPDATE user SET name=?, email=? WHERE id=? AND role='teacher'")
                    ->execute([$name, $email, $uid]);
            }
            $pdo->prepare("
                INSERT INTO guru (user_id, nip, alamat)
                VALUES (?,?,?)
                ON DUPLICATE KEY UPDATE nip=VALUES(nip), alamat=VALUES(alamat)
            ")->execute([$uid, $nip, $alamat]);
            if ($assigned_class_name !== '') {
                $pdo->prepare("UPDATE class SET created_by=? WHERE class_name=?")
                    ->execute([$uid, $assigned_class_name]);
            }
            $msg = "Data guru <b>$name</b> berhasil diperbarui!"; $msg_type = 'success';
        }
        $active_tab = 'guru';
    }
    
    
    if (isset($_POST['delete_guru'])) {
        $uid = intval($_POST['user_id']);
        $pdo->prepare("DELETE FROM guru WHERE user_id=?")->execute([$uid]);
        $pdo->prepare("DELETE FROM user WHERE id=? AND role='teacher'")->execute([$uid]);
        $msg = "Guru berhasil dihapus."; $msg_type = 'success';
        $active_tab = 'guru';
    }

    
    if (isset($_POST['import_guru_excel'])) {
        $active_tab = 'guru';
        if (!isset($_FILES['file_excel_guru']) || $_FILES['file_excel_guru']['error'] !== UPLOAD_ERR_OK) {
            $msg = "Gagal upload file guru. Pastikan file dipilih dengan benar."; $msg_type = 'error';
        } else {
            $ext = strtolower(pathinfo($_FILES['file_excel_guru']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['xlsx','xls'])) {
                $msg = "Format file guru harus .xlsx atau .xls!"; $msg_type = 'error';
            } else {
                $tmp = $_FILES['file_excel_guru']['tmp_name'];
                $zip = new ZipArchive();
                $guru_imported = 0;
                $guru_skip = 0;
                $errors_import = [];
                if ($zip->open($tmp) === TRUE) {
                    $shared_strings = [];
                    $ss_xml = $zip->getFromName('xl/sharedStrings.xml');
                    if ($ss_xml) {
                        $ss_dom = new DOMDocument();
                        $ss_dom->loadXML($ss_xml);
                        foreach ($ss_dom->getElementsByTagName('si') as $si) {
                            $text = '';
                            foreach ($si->getElementsByTagName('t') as $t) { $text .= $t->nodeValue; }
                            $shared_strings[] = $text;
                        }
                    }
                    $sheet_xml = $zip->getFromName('xl/worksheets/sheet1.xml');
                    $zip->close();
                    if ($sheet_xml) {
                        $dom = new DOMDocument();
                        $dom->loadXML($sheet_xml);
                        $rows = $dom->getElementsByTagName('row');
                        foreach ($rows as $row) {
                            $row_num = intval($row->getAttribute('r'));
                            if ($row_num == 1) continue;
                            $cells = [];
                            foreach ($row->getElementsByTagName('c') as $cell) {
                                $col_ref = preg_replace('/[0-9]/', '', $cell->getAttribute('r'));
                                $type = $cell->getAttribute('t');
                                $v_node = $cell->getElementsByTagName('v')->item(0);
                                $val = $v_node ? $v_node->nodeValue : '';
                                if ($type === 's') { $val = $shared_strings[intval($val)] ?? ''; }
                                $cells[$col_ref] = trim($val);
                            }
                            $nama = $cells['B'] ?? '';
                            $nip = $cells['C'] ?? '';
                            $email = $cells['D'] ?? '';
                            $password_plain = $cells['E'] ?? '';
                            $assigned_class_name = trim($cells['F'] ?? '');
                            $alamat = trim($cells['G'] ?? '');
                            if (empty($nama) || empty($nip) || empty($email)) continue;
                            $cek = $pdo->prepare("SELECT id FROM user WHERE email=?");
                            $cek->execute([$email]);
                            if ($cek->fetch()) { $guru_skip++; continue; }
                            $cekNip = $pdo->prepare("SELECT id FROM guru WHERE nip=?");
                            $cekNip->execute([$nip]);
                            if ($cekNip->fetch()) { $guru_skip++; continue; }
                            if ($password_plain === '') {
                                $password_plain = 'guru12345';
                            }
                            $password = password_hash($password_plain, PASSWORD_DEFAULT);
                            try {
                                $stmt = $pdo->prepare("INSERT INTO user (name, email, password, role) VALUES (?,?,?, 'teacher')");
                                $stmt->execute([$nama, $email, $password]);
                                $new_id = $pdo->lastInsertId();
                                $pdo->prepare("INSERT INTO guru (user_id, nip, alamat) VALUES (?,?,?)")
                                    ->execute([$new_id, $nip, $alamat]);
                                if ($assigned_class_name !== '') {
                                    $pdo->prepare("UPDATE class SET created_by=? WHERE class_name=?")
                                        ->execute([$new_id, $assigned_class_name]);
                                }
                                $guru_imported++;
                            } catch (Exception $e) {
                                $errors_import[] = $nama;
                            }
                        }
                        $msg = "Import selesai! <b>$guru_imported guru</b> berhasil ditambahkan.";
                        if ($guru_skip > 0) $msg .= " $guru_skip guru dilewati (email/NIP sudah ada atau NIP kosong).";
                        if (!empty($errors_import)) $msg .= " Gagal: " . implode(', ', $errors_import);
                        $msg_type = $guru_imported > 0 ? 'success' : 'error';
                    } else {
                        $msg = "Gagal membaca isi file Excel guru."; $msg_type = 'error';
                    }
                } else {
                    $msg = "File guru tidak dapat dibuka."; $msg_type = 'error';
                }
            }
        }
    }
 
    
    if (isset($_POST['enroll_siswa'])) {
        $user_id  = $_POST['user_id'];
        $class_name = trim($_POST['class_name'] ?? '');

        if ($class_name === '') {
            $msg = "Kelas wajib dipilih!";
            $msg_type = 'error';
        } else {
            try {
                $inserted = 0;
                $inserted = enrollStudentToClass($pdo, intval($user_id), $class_name);

                if ($inserted > 0) {
                    $msg = "Kelas siswa berhasil diperbarui ke <b>" . htmlspecialchars($class_name) . "</b>!";
                    $msg_type = 'success';
                } else {
                    $msg = "Siswa sudah berada di kelas <b>" . htmlspecialchars($class_name) . "</b>.";
                    $msg_type = 'error';
                }
            } catch (Exception $e) {
                $msg = "Kelas tidak ditemukan!";
                $msg_type = 'error';
            }
        }
        $active_tab = 'siswa';
    }
 
    
    if (isset($_POST['add_siswa'])) {
        $name     = trim($_POST['name']);
        $email    = trim($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $nis      = trim($_POST['nis'] ?? '');
        $tgl      = $_POST['tanggal_lahir'] ?? null;
        $alamat   = trim($_POST['alamat'] ?? '');
        $class_name = trim($_POST['class_name'] ?? '');
 
        if ($class_name === '') {
            $msg = "Kelas siswa wajib dipilih!";
            $msg_type = 'error';
        } else {
            $cek = $pdo->prepare("SELECT id FROM user WHERE email=?");
            $cek->execute([$email]);
            if ($cek->fetch()) {
                $msg = "Email sudah terdaftar!"; $msg_type = 'error';
            } else {
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare("INSERT INTO user (name, email, password, role) VALUES (?,?,?,'student')");
                    $stmt->execute([$name, $email, $password]);
                    $new_id = $pdo->lastInsertId();
                    $pdo->prepare("INSERT INTO student (user_id, nis, tanggal_lahir, alamat) VALUES (?,?,?,?)")
                        ->execute([$new_id, $nis, $tgl ?: null, $alamat]);
                    enrollStudentToClass($pdo, intval($new_id), $class_name);
                    $pdo->commit();
                    $msg = "Siswa <b>$name</b> berhasil ditambahkan ke kelas <b>$class_name</b>!"; $msg_type = 'success';
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $msg = "Siswa gagal ditambahkan. Pastikan kelas <b>$class_name</b> sudah dibuat."; $msg_type = 'error';
                }
            }
        }
        $active_tab = 'siswa';
    }

    
    if (isset($_POST['edit_siswa'])) {
        $uid    = intval($_POST['user_id']);
        $name   = trim($_POST['name']);
        $email  = trim($_POST['email']);
        $nis    = trim($_POST['nis'] ?? '');
        $tgl    = $_POST['tanggal_lahir'] ?? null;
        $alamat = trim($_POST['alamat'] ?? '');
        $class_name = trim($_POST['class_name'] ?? '');
 
        $cek = $pdo->prepare("SELECT id FROM user WHERE email=? AND id!=?");
        $cek->execute([$email, $uid]);
        if ($cek->fetch()) {
            $msg = "Email sudah terdaftar!"; $msg_type = 'error';
        } else {
            $pdo->beginTransaction();
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE user SET name=?, email=?, password=? WHERE id=? AND role='student'")
                    ->execute([$name, $email, $password, $uid]);
            } else {
                $pdo->prepare("UPDATE user SET name=?, email=? WHERE id=? AND role='student'")
                    ->execute([$name, $email, $uid]);
            }
            $cekS = $pdo->prepare("SELECT id FROM student WHERE user_id=?");
            $cekS->execute([$uid]);
            if ($cekS->fetch()) {
                $pdo->prepare("UPDATE student SET nis=?, tanggal_lahir=?, alamat=? WHERE user_id=?")
                    ->execute([$nis, $tgl ?: null, $alamat, $uid]);
            } else {
                $pdo->prepare("INSERT INTO student (user_id, nis, tanggal_lahir, alamat) VALUES (?,?,?,?)")
                    ->execute([$uid, $nis, $tgl ?: null, $alamat]);
            }
            if ($class_name !== '') {
                enrollStudentToClass($pdo, $uid, $class_name);
            }
            $pdo->commit();
            $msg = "Data siswa <b>$name</b> berhasil diperbarui!"; $msg_type = 'success';
        }
        $active_tab = 'siswa';
    }
 
    
    if (isset($_POST['delete_siswa'])) {
        $uid = intval($_POST['user_id']);
        $pdo->prepare("DELETE FROM user WHERE id=? AND role='student'")->execute([$uid]);
        $msg = "Siswa berhasil dihapus."; $msg_type = 'success';
        $active_tab = 'siswa';
    }
 
    
    if (isset($_POST['add_mapel'])) {
        $nama      = trim($_POST['nama_mapel']);
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $pdo->prepare("INSERT INTO mata_pelajaran (nama_mapel, deskripsi) VALUES (?,?)")
            ->execute([$nama, $deskripsi]);
        $msg = "Mata pelajaran <b>$nama</b> berhasil ditambahkan!"; $msg_type = 'success';
        $active_tab = 'mapel';
    }
 
    
    if (isset($_POST['edit_mapel'])) {
        $mid       = intval($_POST['mapel_id']);
        $nama      = trim($_POST['nama_mapel']);
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $pdo->prepare("UPDATE mata_pelajaran SET nama_mapel=?, deskripsi=? WHERE id=?")
            ->execute([$nama, $deskripsi, $mid]);
        $msg = "Mata pelajaran <b>$nama</b> berhasil diperbarui!"; $msg_type = 'success';
        $active_tab = 'mapel';
    }
 
    
    if (isset($_POST['delete_mapel'])) {
        $mid = intval($_POST['mapel_id']);
        $pdo->prepare("DELETE FROM mata_pelajaran WHERE id=?")->execute([$mid]);
        $msg = "Mata pelajaran berhasil dihapus."; $msg_type = 'success';
        $active_tab = 'mapel';
    }

    
    if (isset($_POST['process_reset_password'])) {
        $request_id = intval($_POST['request_id'] ?? 0);
        $user_id = intval($_POST['user_id'] ?? 0);
        $new_password = trim($_POST['new_password'] ?? '');
        $active_tab = 'laporan_password';

        if ($request_id <= 0 || $user_id <= 0 || $new_password === '') {
            $msg = "Password baru wajib diisi untuk memproses reset.";
            $msg_type = 'error';
        } else {
            $cekReset = $pdo->prepare("
                SELECT prr.id, prr.status, u.name
                FROM password_reset_requests prr
                JOIN user u ON u.id = prr.user_id
                WHERE prr.id = ? AND prr.user_id = ?
                LIMIT 1
            ");
            $cekReset->execute([$request_id, $user_id]);
            $resetRow = $cekReset->fetch(PDO::FETCH_ASSOC);

            if (!$resetRow) {
                $msg = "Pengaduan reset password tidak ditemukan.";
                $msg_type = 'error';
            } elseif ($resetRow['status'] !== 'pending') {
                $msg = "Pengaduan ini sudah diproses sebelumnya.";
                $msg_type = 'error';
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                $pdo->beginTransaction();
                try {
                    $stmtUser = $pdo->prepare("UPDATE user SET password = ? WHERE id = ?");
                    $stmtUser->execute([$hashed_password, $user_id]);

                    $stmtReset = $pdo->prepare("
                        UPDATE password_reset_requests
                        SET status = 'approved',
                            new_password_hint = ?,
                            resolved_at = NOW()
                        WHERE id = ? AND user_id = ?
                    ");
                    $stmtReset->execute([$new_password, $request_id, $user_id]);

                    $pdo->commit();
                    $msg = "Password untuk <b>" . htmlspecialchars($resetRow['name']) . "</b> berhasil direset. Status pengaduan berubah menjadi sudah diperbaiki.";
                    $msg_type = 'success';
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $msg = "Gagal memproses reset password.";
                    $msg_type = 'error';
                }
            }
        }
    }

    
    if (isset($_POST['import_siswa_excel'])) {
        $active_tab = 'siswa';
        if (!isset($_FILES['file_excel']) || $_FILES['file_excel']['error'] !== UPLOAD_ERR_OK) {
            $msg = "Gagal upload file. Pastikan file dipilih dengan benar."; $msg_type = 'error';
        } else {
            $default_class_name = trim($_POST['default_class_name'] ?? '');
            $ext = strtolower(pathinfo($_FILES['file_excel']['name'], PATHINFO_EXTENSION));
            if ($default_class_name === '') {
                $msg = "Kelas Default wajib dipilih sebelum import siswa.";
                $msg_type = 'error';
            } elseif (!in_array($ext, ['xlsx','xls'])) {
                $msg = "Format file harus .xlsx atau .xls!"; $msg_type = 'error';
            } else {
                $tmp = $_FILES['file_excel']['tmp_name'];
                $zip = new ZipArchive();
                $siswa_imported = 0;
                $siswa_skip = 0;
                $errors_import = [];
                if ($zip->open($tmp) === TRUE) {
                    $shared_strings = [];
                    $ss_xml = $zip->getFromName('xl/sharedStrings.xml');
                    if ($ss_xml) {
                        $ss_dom = new DOMDocument();
                        $ss_dom->loadXML($ss_xml);
                        foreach ($ss_dom->getElementsByTagName('si') as $si) {
                            $text = '';
                            foreach ($si->getElementsByTagName('t') as $t) { $text .= $t->nodeValue; }
                            $shared_strings[] = $text;
                        }
                    }
                    $sheet_xml = $zip->getFromName('xl/worksheets/sheet1.xml');
                    $zip->close();
                    if ($sheet_xml) {
                        $dom = new DOMDocument();
                        $dom->loadXML($sheet_xml);
                        $rows = $dom->getElementsByTagName('row');
                        foreach ($rows as $row) {
                            $row_num = intval($row->getAttribute('r'));
                            if ($row_num == 1) continue;
                            $cells = [];
                            foreach ($row->getElementsByTagName('c') as $cell) {
                                $col_ref = preg_replace('/[0-9]/', '', $cell->getAttribute('r'));
                                $type = $cell->getAttribute('t');
                                $v_node = $cell->getElementsByTagName('v')->item(0);
                                $val = $v_node ? $v_node->nodeValue : '';
                                if ($type === 's') { $val = $shared_strings[intval($val)] ?? ''; }
                                $cells[$col_ref] = trim($val);
                            }
                            $nama  = $cells['B'] ?? '';
                            $email = $cells['D'] ?? '';
                            $nis   = $cells['E'] ?? '';
                            $class_name = trim($cells['F'] ?? '');
                            if ($class_name === '') {
                                $class_name = $default_class_name;
                            }
                            if (empty($nama) || empty($email) || empty($nis)) continue;
                            $cek = $pdo->prepare("SELECT id FROM user WHERE email=?");
                            $cek->execute([$email]);
                            if ($cek->fetch()) { $siswa_skip++; continue; }
                            $password = password_hash($nis, PASSWORD_DEFAULT);
                            $pdo->beginTransaction();
                            try {
                                if ($class_name !== '') {
                                    if (ctype_digit($class_name)) {
                                        $cekClass = $pdo->prepare("SELECT class_name FROM class WHERE id=? LIMIT 1");
                                        $cekClass->execute([intval($class_name)]);
                                        $resolvedClassName = $cekClass->fetchColumn();
                                        if (!$resolvedClassName) {
                                            throw new Exception("Kelas tidak ditemukan");
                                        }
                                        $class_name = $resolvedClassName;
                                    }
                                }
                                $stmt = $pdo->prepare("INSERT INTO user (name, email, password, role) VALUES (?,?,?,'student')");
                                $stmt->execute([$nama, $email, $password]);
                                $new_id = $pdo->lastInsertId();
                                $pdo->prepare("INSERT INTO student (user_id, nis) VALUES (?,?)")->execute([$new_id, $nis]);
                                if ($class_name !== '') {
                                    enrollStudentToClass($pdo, intval($new_id), $class_name);
                                }
                                $pdo->commit();
                                $siswa_imported++;
                            } catch (Exception $e) {
                                $pdo->rollBack();
                                $errors_import[] = $nama . ($class_name !== '' ? " (Kelas: $class_name)" : "");
                            }
                        }
                        $msg = "Import selesai! <b>$siswa_imported siswa</b> berhasil ditambahkan.";
                        if ($siswa_skip > 0) $msg .= " $siswa_skip siswa dilewati (email sudah ada).";
                        if (!empty($errors_import)) $msg .= " Gagal: " . implode(', ', $errors_import);
                        $msg_type = $siswa_imported > 0 ? 'success' : 'error';
                    } else {
                        $msg = "Gagal membaca isi file Excel."; $msg_type = 'error';
                    }
                } else {
                    $msg = "File tidak dapat dibuka."; $msg_type = 'error';
                }
            }
        }
    }

}
 

$gurus   = $pdo->query("
    SELECT u.*, g.nip, g.alamat,
           GROUP_CONCAT(DISTINCT c.class_name ORDER BY c.class_name SEPARATOR ', ') AS class_names,
           MIN(c.class_name) AS primary_class_name
    FROM user u
    LEFT JOIN guru g ON g.user_id = u.id
    LEFT JOIN class c ON c.created_by = u.id
    WHERE u.role='teacher'
    GROUP BY u.id
    ORDER BY u.name
")->fetchAll();
$siswas  = $pdo->query("
    SELECT u.*, s.nis, s.tanggal_lahir, s.alamat,
           GROUP_CONCAT(DISTINCT c.class_name ORDER BY c.class_name SEPARATOR ', ') AS class_names,
           MIN(c.class_name) AS primary_class_name
    FROM user u
    LEFT JOIN student s ON s.user_id=u.id
    LEFT JOIN student_class sc ON sc.user_id=u.id
    LEFT JOIN class c ON c.id=sc.class_id
    WHERE u.role='student'
    GROUP BY u.id
    ORDER BY u.name
")->fetchAll();
$mapels  = $pdo->query("SELECT * FROM mata_pelajaran ORDER BY nama_mapel")->fetchAll();
$classes = $pdo->query("
    SELECT c.class_name,
           GROUP_CONCAT(DISTINCT u.name ORDER BY u.name SEPARATOR ', ') AS guru_name,
           COUNT(DISTINCT sc.user_id) AS total_siswa,
           GROUP_CONCAT(DISTINCT su.name ORDER BY su.name SEPARATOR '|') AS student_names
    FROM class c
    JOIN user u ON c.created_by=u.id
    LEFT JOIN student_class sc ON sc.class_id=c.id
    LEFT JOIN user su ON su.id=sc.user_id AND su.role='student'
    GROUP BY c.class_name
    ORDER BY c.class_name
")->fetchAll();
$class_groups = $pdo->query("
    SELECT class_name, COUNT(*) AS total_mapel
    FROM class
    GROUP BY class_name
    ORDER BY class_name
")->fetchAll();
 
$total_guru   = count($gurus);
$total_siswa  = count($siswas);
$total_mapel  = count($mapels);
$total_kelas  = count($classes);
$reset_requests = $pdo->query("
    SELECT prr.*, u.name, u.email, u.role
    FROM password_reset_requests prr
    JOIN user u ON u.id = prr.user_id
    ORDER BY
        CASE
            WHEN prr.status = 'pending' THEN 0
            WHEN prr.status = 'approved' THEN 1
            ELSE 2
        END,
        prr.created_at DESC
")->fetchAll();
$total_reset_requests = count($reset_requests);
$pending_reset_requests = count(array_filter($reset_requests, function ($row) {
    return ($row['status'] ?? '') === 'pending';
}));
 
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
$task_score_expr = "COALESCE(sub.nilai, NULLIF(sub.nilai_angka, 0))";

if ($nilai_per_class_supported) {
    $laporan = $pdo->query("
        SELECT
            u.id AS user_id,
            u.name,
            u.email,
            s.nis,
            c.class_name,
            c.subject,
            avg_t.avg_tugas,
            COALESCE(na_mapel.nilai_uts, na_legacy.nilai_uts) AS nilai_uts,
            COALESCE(na_mapel.nilai_uas, na_legacy.nilai_uas) AS nilai_uas,
            CASE
                WHEN avg_t.avg_tugas IS NOT NULL
                  OR COALESCE(na_mapel.nilai_uts, na_legacy.nilai_uts) IS NOT NULL
                  OR COALESCE(na_mapel.nilai_uas, na_legacy.nilai_uas) IS NOT NULL
                THEN ROUND(
                    (COALESCE(avg_t.avg_tugas,0) * 0.4) +
                    (COALESCE(COALESCE(na_mapel.nilai_uts, na_legacy.nilai_uts),0) * 0.3) +
                    (COALESCE(COALESCE(na_mapel.nilai_uas, na_legacy.nilai_uas),0) * 0.3),
                    1
                )
                ELSE NULL
            END AS nilai_akhir
        FROM student_class sc
        JOIN user u ON u.id = sc.user_id AND u.role = 'student'
        JOIN class c ON c.id = sc.class_id
        LEFT JOIN student s ON s.user_id = u.id
        LEFT JOIN nilai_akademik na_mapel ON na_mapel.user_id = u.id AND na_mapel.class_id = c.id
        LEFT JOIN nilai_akademik na_legacy ON na_legacy.user_id = u.id AND na_legacy.class_id IS NULL
        LEFT JOIN (
            SELECT
                sub.user_id,
                a.class_id,
                ROUND(AVG($task_score_expr), 1) AS avg_tugas
            FROM submission sub
            JOIN assignment a ON a.id = sub.assignment_id
            WHERE $task_score_expr IS NOT NULL
            GROUP BY sub.user_id, a.class_id
        ) avg_t ON avg_t.user_id = u.id AND avg_t.class_id = c.id
        ORDER BY c.class_name, u.name, c.subject
    ")->fetchAll();
} else {
    $laporan = $pdo->query("
        SELECT
            u.id AS user_id,
            u.name,
            u.email,
            s.nis,
            c.class_name,
            c.subject,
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
        FROM student_class sc
        JOIN user u ON u.id = sc.user_id AND u.role = 'student'
        JOIN class c ON c.id = sc.class_id
        LEFT JOIN student s ON s.user_id = u.id
        LEFT JOIN nilai_akademik na ON na.user_id = u.id
        LEFT JOIN (
            SELECT
                sub.user_id,
                a.class_id,
                ROUND(AVG($task_score_expr), 1) AS avg_tugas
            FROM submission sub
            JOIN assignment a ON a.id = sub.assignment_id
            WHERE $task_score_expr IS NOT NULL
            GROUP BY sub.user_id, a.class_id
        ) avg_t ON avg_t.user_id = u.id AND avg_t.class_id = c.id
        ORDER BY c.class_name, u.name, c.subject
    ")->fetchAll();
}

$laporan_by_class = [];
foreach ($laporan as $row) {
    $className = $row['class_name'] ?: 'Belum Ada Kelas';
    $studentId = (int) $row['user_id'];

    if (!isset($laporan_by_class[$className][$studentId])) {
        $laporan_by_class[$className][$studentId] = [
            'user_id' => $studentId,
            'name' => $row['name'],
            'email' => $row['email'],
            'nis' => $row['nis'] ?? '-',
            'subjects' => [],
            'overall_scores' => []
        ];
    }

    $nilaiAkhir = $row['nilai_akhir'] !== null ? (float) $row['nilai_akhir'] : null;
    $avgTugas = $row['avg_tugas'] !== null ? (float) $row['avg_tugas'] : null;
    $nilaiUts = $row['nilai_uts'] !== null ? (float) $row['nilai_uts'] : null;
    $nilaiUas = $row['nilai_uas'] !== null ? (float) $row['nilai_uas'] : null;
    $hasNilai = $avgTugas !== null || $nilaiUts !== null || $nilaiUas !== null;
    [$grade, $gcolor] = $hasNilai && $nilaiAkhir !== null ? gradeInfo($nilaiAkhir) : ['-', '#94a3b8'];

    $laporan_by_class[$className][$studentId]['subjects'][] = [
        'subject' => $row['subject'] ?: 'Tanpa Mapel',
        'avg_tugas' => $avgTugas,
        'nilai_uts' => $nilaiUts,
        'nilai_uas' => $nilaiUas,
        'nilai_akhir' => $nilaiAkhir,
        'avg_tugas_display' => $avgTugas !== null ? number_format($avgTugas, 1) : '-',
        'nilai_uts_display' => $nilaiUts !== null ? number_format($nilaiUts, 1) : '-',
        'nilai_uas_display' => $nilaiUas !== null ? number_format($nilaiUas, 1) : '-',
        'nilai_akhir_display' => $nilaiAkhir !== null ? number_format($nilaiAkhir, 1) : '-',
        'grade' => $hasNilai && $nilaiAkhir !== null ? $grade : '-',
        'grade_color' => $gcolor,
        'has_nilai' => $hasNilai
    ];

    if ($hasNilai && $nilaiAkhir !== null) {
        $laporan_by_class[$className][$studentId]['overall_scores'][] = $nilaiAkhir;
    }
}

foreach ($laporan_by_class as $className => $studentsByClass) {
    foreach ($studentsByClass as $studentId => $studentReport) {
        $overallFinal = !empty($studentReport['overall_scores'])
            ? round(array_sum($studentReport['overall_scores']) / count($studentReport['overall_scores']), 1)
            : null;
        $laporan_by_class[$className][$studentId]['overall_final'] = $overallFinal;
        $laporan_by_class[$className][$studentId]['overall_final_display'] = $overallFinal !== null
            ? number_format($overallFinal, 1)
            : '-';
    }
}
 
function gradeInfo($n) {
    if ($n >= 90) return ['A', '#22c55e'];
    if ($n >= 80) return ['B', '#3b82f6'];
    if ($n >= 70) return ['C', '#f59e0b'];
    if ($n >= 60) return ['D', '#f97316'];
    return ['E', '#ef4444'];
}

function resetStatusInfo($status) {
    if ($status === 'approved') return ['Sudah diperbaiki', '#10b981'];
    if ($status === 'rejected') return ['Ditolak', '#ef4444'];
    return ['Menunggu', '#f59e0b'];
}

$topbar_titles = [
    'dashboard' => 'Dashboard Admin',
    'guru' => 'Kelola Guru',
    'siswa' => 'Kelola Siswa',
    'mapel' => 'Mata Pelajaran',
    'laporan_password' => 'Laporan Password',
    'laporan_nilai' => 'Laporan Nilai'
];
$current_topbar_title = $topbar_titles[$active_tab] ?? 'Dashboard Admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin — SIPANDA</title>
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
  --error:         #ef4444;
  --bg:            #f4f6fb;
  --surface:       #ffffff;
  --radius:        14px;
  --sidebar-w:     240px;
  --bottom-nav-h:  64px;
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
.sidebar-logo { display: flex; align-items: center; gap: 10px; padding: 0 8px; margin-bottom: 8px; }
.logo-mark { width: 36px; height: 36px; background: #6823de; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
.logo-mark img { width: 22px; height: 22px; object-fit: contain; }
.sidebar-logo span { font-size: 1rem; font-weight: 800; color: #fff; }
.admin-badge { margin: 0 8px 20px; background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.2); border-radius: 8px; padding: 5px 10px; font-size: .7rem; font-weight: 700; color: rgba(255,255,255,.9); text-align: center; letter-spacing: .5px; }
.nav-label { font-size: .68rem; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: rgba(255,255,255,0.5); padding: 0 10px; margin: 6px 0; }
.nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; color: rgba(255,255,255,.75); text-decoration: none; font-size: .855rem; font-weight: 600; transition: all .15s; margin-bottom: 2px; border: 1px solid transparent; cursor: pointer; background: none; width: 100%; text-align: left; }
.nav-item svg { width: 16px; height: 16px; flex-shrink: 0; }
.nav-item:hover { background: rgba(255,255,255,.1); color: #fff; }
.nav-item.active { background: rgba(255,255,255,.15); color: #fff; border-color: rgba(255,255,255,.2); }
.sidebar-spacer { flex: 1; }
.logout-card { background: rgb(249,249,249); border-radius: 8px; padding: 6px; margin-top: 12px; }
.nav-item.logout { color: #ff0000; }
.nav-item.logout:hover { background: rgba(232,193,193,.33); color: #f60c0c; }
 

.bottom-nav {
  display: none;
  position: fixed;
  bottom: 0; left: 0; right: 0;
  height: var(--bottom-nav-h);
  background: linear-gradient(180deg, #280a59, #5b21b6);
  z-index: 200;
  padding: 0 4px;
  border-top: 1px solid rgba(255,255,255,.1);
}
.bottom-nav-inner {
  display: flex;
  height: 100%;
  align-items: center;
  justify-content: space-around;
}
.bnav-item {
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  gap: 3px; flex: 1;
  padding: 6px 2px;
  border-radius: 10px;
  color: rgba(255,255,255,.6);
  font-size: .62rem; font-weight: 700;
  border: none; background: none; cursor: pointer;
  transition: .15s;
  text-transform: uppercase; letter-spacing: .3px;
}
.bnav-item svg { width: 20px; height: 20px; }
.bnav-item.active { color: #fff; background: rgba(255,255,255,.15); }
.bnav-item:hover { color: #fff; }
 

.mobile-topbar-logo {
  display: none;
  align-items: center;
  gap: 8px;
}
.mobile-topbar-logo .logo-mark { width: 28px; height: 28px; }
.mobile-topbar-logo .logo-mark img { width: 16px; }
.mobile-topbar-logo span { font-size: .85rem; font-weight: 800; color: var(--text); }
 

.main-wrap { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
.topbar { height: 60px; background: var(--surface); border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; padding: 0 36px; position: sticky; top: 0; z-index: 10; }
.topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
.topbar-title { font-size: .95rem; font-weight: 700; }
.topbar-user { display: flex; align-items: center; gap: 10px; font-size: .84rem; color: var(--text-sub); font-weight: 600; }
.avatar { width: 34px; height: 34px; background: linear-gradient(135deg, #f59e0b, #d97706); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: .78rem; font-weight: 700; flex-shrink: 0; }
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
 

.welcome { background: linear-gradient(135deg, #280a59 0%, #7c3aed 60%, #a855f7 100%); border-radius: var(--radius); padding: 22px 28px; margin-bottom: 24px; position: relative; overflow: hidden; }
.welcome::before { content:""; position:absolute; top:-50px; right:-50px; width:180px; height:180px; background:rgba(255,255,255,.06); border-radius:50%; }
.welcome::after { content:""; position:absolute; bottom:-30px; right:80px; width:100px; height:100px; background:rgba(255,255,255,.04); border-radius:50%; }
.welcome h2 { font-size: 1.2rem; font-weight: 800; color: #fff; margin-bottom: 3px; }
.welcome p { font-size: .85rem; color: rgba(255,255,255,.75); }
 

.alert { padding: 12px 18px; border-radius: 10px; font-size: .875rem; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.alert-success { background: #f0fdf4; border: 1px solid #86efac; color: #15803d; }
.alert-error { background: #fef2f2; border: 1px solid #fca5a5; color: #dc2626; }
 

.stats-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 14px; margin-bottom: 24px; }
.stat-card { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 18px 20px; display: flex; align-items: center; gap: 14px; }
.stat-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.stat-icon svg { width: 22px; height: 22px; }
.stat-val { font-size: 1.6rem; font-weight: 800; line-height: 1; }
.stat-label { font-size: .73rem; color: var(--text-muted); font-weight: 600; margin-top: 2px; }
.kelas-summary { margin-bottom: 22px; }
.kelas-summary-card { background: #fff; border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; }
.kelas-tabbar { display: flex; gap: 8px; padding: 12px; background: #f8fafc; border-bottom: 1px solid var(--border); overflow-x: auto; }
.kelas-tab { border: 1px solid var(--border); border-radius: 999px; background: #fff; color: var(--text-sub); padding: 8px 14px; font-family: inherit; font-size: .82rem; font-weight: 800; cursor: pointer; white-space: nowrap; transition: .15s; }
.kelas-tab:hover { border-color: var(--purple-border); color: var(--purple); }
.kelas-tab.active { background: var(--purple); border-color: var(--purple); color: #fff; }
.kelas-panel { display: none; padding: 18px 20px 20px; }
.kelas-panel.active { display: block; }
.kelas-panel-header { display: grid; grid-template-columns: minmax(110px,.8fr) minmax(220px,2fr) minmax(110px,.8fr); gap: 16px; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #eef2f7; margin-bottom: 16px; }
.kelas-meta-label { font-size: .7rem; font-weight: 800; text-transform: uppercase; letter-spacing: .7px; color: var(--text-muted); margin-bottom: 4px; }
.kelas-meta-value { font-size: .95rem; font-weight: 800; color: var(--text); }
.kelas-count { display: inline-flex; align-items: center; justify-content: center; width: fit-content; min-width: 78px; padding: 6px 12px; border-radius: 999px; background: #dbeafe; color: #1d4ed8; font-size: .8rem; font-weight: 800; white-space: nowrap; }
.kelas-student-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px,1fr)); gap: 10px; }
.kelas-student-card { padding: 10px 12px; border: 1px solid #ede9fe; border-radius: 10px; background: #faf9ff; color: var(--purple); font-size: .84rem; font-weight: 800; }
.kelas-empty { padding: 18px; border: 1px dashed var(--border); border-radius: 10px; color: var(--text-muted); font-size: .85rem; text-align: center; background: #fff; }
 

.tab-bar { display: flex; gap: 4px; background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 5px; margin-bottom: 22px; overflow-x: auto; -webkit-overflow-scrolling: touch; }
.tab-bar::-webkit-scrollbar { display: none; }
.tab-btn { flex: 1; min-width: 80px; padding: 9px 6px; border-radius: 8px; font-family: inherit; font-size: .82rem; font-weight: 700; border: none; cursor: pointer; color: var(--text-sub); background: none; transition: .2s; display: flex; align-items: center; justify-content: center; gap: 6px; white-space: nowrap; }
.tab-btn svg { width: 15px; height: 15px; flex-shrink: 0; }
.tab-btn:hover { background: var(--purple-pale); color: var(--purple); }
.tab-btn.active { background: var(--purple); color: #fff; }
 

.panel { display: none; }
.panel.active { display: block; }
 

.section-label { font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 14px; }
 

.form-card { background: #fff; border: 1px solid var(--border); border-radius: var(--radius); padding: 20px 24px; margin-bottom: 20px; }
.form-card h3 { font-size: .9rem; font-weight: 700; margin-bottom: 16px; color: var(--text); display: flex; align-items: center; gap: 8px; }
.form-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
.form-grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
.form-group { display: flex; flex-direction: column; gap: 5px; }
.form-group label { font-size: .75rem; font-weight: 700; color: var(--text-sub); }
.form-input { padding: 9px 12px; border: 1.5px solid var(--border); border-radius: 8px; font-family: inherit; font-size: .855rem; color: var(--text); outline: none; transition: .2s; background: var(--bg); width: 100%; }
.form-input:focus { border-color: var(--purple); background: #fff; box-shadow: 0 0 0 3px var(--purple-pale); }
.btn-primary { padding: 9px 20px; background: var(--purple); color: #fff; border: none; border-radius: 9px; font-family: inherit; font-size: .845rem; font-weight: 700; cursor: pointer; transition: .2s; display: inline-flex; align-items: center; gap: 6px; }
.btn-primary:hover { background: var(--purple-dark); transform: translateY(-1px); }
.btn-primary svg { width: 15px; }
.student-filter { display: grid; grid-template-columns: minmax(220px,1fr) auto; gap: 10px; align-items: center; margin-bottom: 14px; }
.student-filter-count { color: var(--text-muted); font-size: .8rem; font-weight: 800; white-space: nowrap; }
.student-empty-filter { display: none; padding: 28px; text-align: center; color: var(--text-muted); font-size: .875rem; border-top: 1px solid #f1f5f9; background: #fff; }
.student-empty-filter.show { display: block; }
.student-picker { position: relative; }
.student-suggestions { display: none; position: absolute; left: 0; right: 0; top: calc(100% + 6px); z-index: 30; max-height: 240px; overflow-y: auto; border: 1px solid var(--border); border-radius: 10px; background: #fff; box-shadow: 0 16px 36px rgba(15,23,42,.12); }
.student-suggestions.show { display: block; }
.student-suggestion { width: 100%; border: none; border-bottom: 1px solid #f1f5f9; background: #fff; padding: 10px 12px; text-align: left; font-family: inherit; cursor: pointer; }
.student-suggestion:last-child { border-bottom: none; }
.student-suggestion:hover { background: #faf9ff; }
.student-suggestion-name { display: block; color: var(--text); font-size: .85rem; font-weight: 800; }
.student-suggestion-meta { display: block; color: var(--text-muted); font-size: .74rem; margin-top: 2px; }
.student-suggestion-empty { padding: 12px; color: var(--text-muted); font-size: .82rem; }
 

.table-card { background: #fff; border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; }
.table-head { display: flex; background: #1e1b4b; padding: 13px 20px; }
.th { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; color: rgba(255,255,255,.7); }
.table-row { display: flex; align-items: center; padding: 13px 20px; border-bottom: 1px solid #f1f5f9; transition: background .15s; }
.table-row:last-child { border-bottom: none; }
.table-row:hover { background: #faf9ff; }
.cell-name { font-weight: 700; font-size: .875rem; }
.cell-sub { font-size: .72rem; color: var(--text-muted); margin-top: 1px; }
 

.mobile-card-row { display: none; }
 

.action-group { display: flex; gap: 6px; align-items: center; }
.btn-del { padding: 5px 12px; background: #fef2f2; color: #dc2626; border: 1px solid #fca5a5; border-radius: 7px; font-family: inherit; font-size: .75rem; font-weight: 700; cursor: pointer; transition: .2s; }
.btn-del:hover { background: #dc2626; color: #fff; }
.btn-edit { padding: 5px 12px; background: #eff6ff; color: #2563eb; border: 1px solid #93c5fd; border-radius: 7px; font-family: inherit; font-size: .75rem; font-weight: 700; cursor: pointer; transition: .2s; }
.btn-edit:hover { background: #2563eb; color: #fff; }
 

.grade-badge { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 7px; font-weight: 800; font-size: .82rem; color: #fff; }


.empty-state { padding: 40px; text-align: center; color: var(--text-muted); font-size: .875rem; }


.status-badge { display: inline-flex; align-items: center; justify-content: center; min-height: 32px; padding: 6px 12px; border-radius: 999px; font-weight: 800; font-size: .8rem; line-height: 1; color: #fff; white-space: nowrap; }
.summary-badges { display: flex; gap: 10px; flex-wrap: wrap; }
.summary-badge { display: inline-flex; align-items: center; gap: 8px; padding: 8px 12px; border-radius: 999px; font-size: .8rem; font-weight: 800; line-height: 1; white-space: nowrap; border: 1px solid transparent; }
.summary-badge .summary-label { opacity: .88; }
.summary-badge .summary-value { display: inline-flex; align-items: center; justify-content: center; min-width: 28px; height: 28px; padding: 0 8px; border-radius: 999px; background: rgba(255,255,255,.2); color: inherit; }
.summary-badge.total { background: rgba(124,58,237,.12); border-color: rgba(124,58,237,.2); color: #6d28d9; }
.summary-badge.pending { background: rgba(245,158,11,.12); border-color: rgba(245,158,11,.22); color: #b45309; }
.reset-report-grid { display: grid; grid-template-columns: minmax(220px,1.7fr) minmax(120px,1fr) minmax(150px,.95fr) minmax(140px,1fr) minmax(150px,1fr) minmax(150px,1fr) minmax(190px,1.2fr); column-gap: 18px; align-items: center; }
.reset-report-head .th.center { text-align: center; }
.reset-report-row > .reset-left { min-width: 0; }
.reset-report-row > .reset-center { display: flex; align-items: center; justify-content: center; text-align: center; min-width: 0; }
.reset-reason,
.reset-hint,
.reset-date,
.reset-admin-text { color: var(--text-sub); }
.reset-reason,
.reset-hint { font-size: .84rem; }
.reset-date { font-size: .8rem; white-space: nowrap; }
.reset-admin-action { width: 100%; max-width: 190px; margin: 0 auto; }
.reset-admin-action .form-input { text-align: center; }
.reset-admin-text { display: block; font-size: .8rem; text-align: center; }
.laporan-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; flex-wrap: wrap; gap: 10px; }
.btn-export { padding: 8px 18px; background: #059669; color: #fff; border: none; border-radius: 9px; font-family: inherit; font-size: .82rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: .2s; }
.btn-export:hover { background: #047857; }
.btn-export svg { width: 14px; }
.btn-print-student { padding: 6px 12px; background: #eff6ff; color: #2563eb; border: 1px solid #93c5fd; border-radius: 7px; font-family: inherit; font-size: .75rem; font-weight: 800; cursor: pointer; transition: .15s; }
.btn-print-student:hover { background: #2563eb; color: #fff; }
.nilai-tabbar { display: flex; gap: 8px; padding: 12px; margin-bottom: 14px; border: 1px solid var(--border); border-radius: 12px; background: #fff; overflow-x: auto; }
.nilai-tab { border: 1px solid var(--border); border-radius: 999px; background: #fff; color: var(--text-sub); padding: 8px 14px; font-family: inherit; font-size: .82rem; font-weight: 800; cursor: pointer; white-space: nowrap; transition: .15s; }
.nilai-tab:hover { border-color: var(--purple-border); color: var(--purple); }
.nilai-tab.active { background: var(--purple); border-color: var(--purple); color: #fff; }
.nilai-panel { display: none; }
.nilai-panel.active { display: block; }
.nilai-panel-title { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 10px; color: var(--text-sub); font-size: .78rem; font-weight: 800; text-transform: uppercase; letter-spacing: .8px; }
.nilai-count { padding: 5px 10px; border-radius: 999px; background: #ede9fe; color: var(--purple); font-size: .76rem; font-weight: 800; letter-spacing: 0; text-transform: none; white-space: nowrap; }
.nilai-subjects { display: flex; flex-direction: column; gap: 8px; }
.nilai-subject-card { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 12px; border: 1px solid var(--border); border-radius: 10px; background: #faf9ff; }
.nilai-subject-name { font-size: .84rem; font-weight: 800; color: var(--text); }
.nilai-subject-meta { margin-top: 3px; font-size: .73rem; color: var(--text-sub); }
.nilai-subject-final { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
.nilai-subject-score { font-size: .88rem; font-weight: 800; color: var(--purple); }
.nilai-summary { display: flex; flex-direction: column; gap: 4px; }
.nilai-summary-main { font-size: .96rem; font-weight: 800; color: var(--text); }
.nilai-summary-sub { font-size: .74rem; color: var(--text-sub); }
.nilai-summary-empty { color: var(--text-muted); font-size: .8rem; }
.nilai-actions { display: flex; align-items: center; justify-content: flex-start; }
 

.modal-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  backdrop-filter: blur(4px);
  z-index: 1000;
  align-items: center;
  justify-content: center;
  padding: 20px;
}
.modal-overlay.open { display: flex; animation: fadeIn .18s ease; }
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
.modal {
  background: #fff; border-radius: 18px; padding: 28px 32px;
  width: 100%; max-width: 560px;
  box-shadow: 0 25px 60px rgba(0,0,0,.18);
  animation: slideUp .2s ease; position: relative;
  max-height: 90vh; overflow-y: auto;
}
@keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
.modal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; }
.modal-title { font-size: 1rem; font-weight: 800; color: var(--text); display: flex; align-items: center; gap: 10px; }
.modal-title span.icon { width: 34px; height: 34px; background: var(--purple-pale); border-radius: 10px; display: flex; align-items: center; justify-content: center; }
.modal-title span.icon svg { width: 17px; height: 17px; stroke: var(--purple); }
.modal-close { width: 32px; height: 32px; border: none; background: #f1f5f9; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; color: var(--text-sub); transition: .15s; flex-shrink: 0; }
.modal-close:hover { background: #e2e8f0; color: var(--text); }
.modal-body .form-grid, .modal-body .form-grid-2 { margin-bottom: 16px; }
.modal-footer { display: flex; gap: 10px; justify-content: flex-end; margin-top: 22px; padding-top: 18px; border-top: 1px solid var(--border); flex-wrap: wrap; }
.btn-cancel { padding: 9px 20px; background: #f1f5f9; color: var(--text-sub); border: none; border-radius: 9px; font-family: inherit; font-size: .845rem; font-weight: 700; cursor: pointer; transition: .2s; }
.btn-cancel:hover { background: #e2e8f0; }
.modal-hint { font-size: .73rem; color: var(--text-muted); margin-top: 4px; }
 

.table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: var(--radius); }
.table-scroll .table-card { border-radius: 0; min-width: 540px; }
.table-scroll-wrap { border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; }
 
@media print {
  .sidebar, .sidebar-overlay, .topbar, .tab-bar, .form-card, .btn-export, .btn-del, .btn-edit, .btn-print-student, .bottom-nav { display: none !important; }
  .main { padding: 0; }
  .panel { display: block !important; }
}
 

@media (max-width: 900px) {
  .stats-grid { grid-template-columns: repeat(2, 1fr); }
  .form-grid { grid-template-columns: repeat(2, 1fr); }
  .topbar { padding: 0 20px; }
  .main { padding: 20px; }
}
 

@media (max-width: 640px) {
 
  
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
  .bottom-nav { display: none; }
  .mobile-topbar-logo { display: flex; }
 
  
  .layout { display: block; }
  .main-wrap { display: flex; flex-direction: column; min-height: 100vh; }
 
  
  .topbar { padding: 0 16px; height: 56px; }
  .topbar-title { display: none; }
  .topbar-user span[style*="background:#fef3c7"] { display: none; }
  .topbar-user { font-size: .78rem; gap: 8px; }
  .avatar { width: 30px; height: 30px; font-size: .7rem; }
 
  
  .main {
    padding: 16px 14px;
    padding-bottom: 16px;
  }
 
  
  .welcome { padding: 16px 18px; }
  .welcome h2 { font-size: 1rem; }
  .welcome p { font-size: .8rem; }
 
  
  .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
  .stat-card { padding: 14px 12px; gap: 10px; }
  .stat-icon { width: 36px; height: 36px; }
  .stat-icon svg { width: 18px; height: 18px; }
  .stat-val { font-size: 1.3rem; }
  .stat-label { font-size: .68rem; }
 
  
  .tab-bar { display: none; }
 
  
  .form-card { padding: 16px; }
  .form-grid { grid-template-columns: 1fr; }
  .form-grid-2 { grid-template-columns: 1fr; }
 
  
  .table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
  .table-head, .table-row { min-width: 480px; }
 
  
  .laporan-table-wrap .table-head,
  .laporan-table-wrap .table-row { min-width: 760px; }
  .reset-report-head,
  .reset-report-row { min-width: 1180px; }
  
  .laporan-header { flex-direction: column; align-items: flex-start; }
  .btn-export { width: 100%; justify-content: center; }
  .summary-badges { width: 100%; }
  .nilai-subject-card { align-items: flex-start; flex-direction: column; }
  .nilai-subject-final { width: 100%; justify-content: flex-start; }
  
  
  .modal { padding: 20px 18px; border-radius: 14px; }
  .modal-body .form-grid,
  .modal-body .form-grid-2 { grid-template-columns: 1fr; }
  .modal-footer { flex-direction: column-reverse; }
  .modal-footer .btn-cancel,
  .modal-footer .btn-primary { width: 100%; justify-content: center; }
 
  
  .topbar-user > span:not(.avatar) { max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
}
 

@media (max-width: 380px) {
  .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 8px; }
  .stat-card { padding: 10px; gap: 8px; }
  .stat-val { font-size: 1.15rem; }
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
  <div class="admin-badge">Panel Administrator</div>
 
  <span class="nav-label">Menu</span>
  <button class="nav-item <?= $active_tab=='dashboard'?'active':'' ?>" onclick="switchTab('dashboard')">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
    Dashboard
  </button>
  <button class="nav-item <?= $active_tab=='guru'?'active':'' ?>" onclick="switchTab('guru')">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
    Kelola Guru
  </button>
  <button class="nav-item <?= $active_tab=='siswa'?'active':'' ?>" onclick="switchTab('siswa')">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    Kelola Siswa
  </button>
  <button class="nav-item <?= $active_tab=='mapel'?'active':'' ?>" onclick="switchTab('mapel')">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
    Mata Pelajaran
  </button>
  <button class="nav-item <?= $active_tab=='laporan_password'?'active':'' ?>" onclick="switchTab('laporan_password')">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
    Laporan Password
  </button>
  <button class="nav-item <?= $active_tab=='laporan_nilai'?'active':'' ?>" onclick="switchTab('laporan_nilai')">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 15l3-3 3 2 4-5"/></svg>
    Laporan Nilai
  </button>
 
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
      <div class="mobile-topbar-logo">
        <div class="logo-mark"><img src="../assets/SIPANDA.png" alt="Logo"></div>
        <span>SIPANDA</span>
      </div>
      <span class="topbar-title" id="topbar-title"><?= htmlspecialchars($current_topbar_title) ?></span>
    </div>
    <div class="topbar-user">
      <div class="avatar"><?= strtoupper(substr($user['name'],0,2)) ?></div>
      <span><?= htmlspecialchars($user['name']) ?></span>
      <span style="font-size:.72rem;background:#fef3c7;color:#92400e;padding:2px 8px;border-radius:20px;font-weight:700;">Admin</span>
    </div>
  </div>
 
  <main class="main">
 
    <?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?>">
      <?= $msg ?>
    </div>
    <?php endif; ?>
 
    
    <div class="tab-bar">
      <button class="tab-btn <?= $active_tab=='dashboard'?'active':'' ?>" onclick="switchTab('dashboard')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        Dashboard
      </button>
      <button class="tab-btn <?= $active_tab=='guru'?'active':'' ?>" onclick="switchTab('guru')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Guru
      </button>
      <button class="tab-btn <?= $active_tab=='siswa'?'active':'' ?>" onclick="switchTab('siswa')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        Siswa
      </button>
      <button class="tab-btn <?= $active_tab=='mapel'?'active':'' ?>" onclick="switchTab('mapel')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
        Mata Pelajaran
      </button>
      <button class="tab-btn <?= $active_tab=='laporan_password'?'active':'' ?>" onclick="switchTab('laporan_password')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        Password
      </button>
      <button class="tab-btn <?= $active_tab=='laporan_nilai'?'active':'' ?>" onclick="switchTab('laporan_nilai')">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 15l3-3 3 2 4-5"/></svg>
        Nilai
      </button>
    </div>
 
    
    <div class="panel <?= $active_tab=='dashboard'?'active':'' ?>" id="panel-dashboard">
      <div class="welcome">
        <h2>Selamat datang, <?= htmlspecialchars($user['name']) ?>!</h2>
        <p>Panel administrasi SIPANDA kelola seluruh data akademik dari sini.</p>
      </div>

      <div class="form-card" style="border: 2px dashed var(--purple-border); background: var(--purple-pale);">
        <h3>
          Buat Kelas (Admin)
        </h3>
        <form method="POST">
          <input type="hidden" name="create_class_group" value="1">
          <div class="form-grid-2" style="align-items:end;">
            <div class="form-group">
              <label>Nama Kelas</label>
              <select name="class_name" class="form-input" required>
                <option value="">Pilih Kelas</option>
                <option value="1">Kelas 1</option>
                <option value="2">Kelas 2</option>
                <option value="3">Kelas 3</option>
                <option value="4">Kelas 4</option>
                <option value="5">Kelas 5</option>
                <option value="6A">Kelas 6A</option>
                <option value="6B">Kelas 6B</option>
              </select>
            </div>
            <div class="form-group">
              <label>Guru Kelas</label>
              <select name="teacher_id" class="form-input" required>
                <option value="">Pilih Guru</option>
                <?php foreach ($gurus as $g): ?>
                  <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?> (<?= htmlspecialchars($g['email']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div style="margin-top:14px;">
            <button type="submit" class="btn-primary" style="width:100%;justify-content:center;">
              Simpan Kelas
            </button>
          </div>
        </form>
      </div>
  
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon" style="background:#ede9fe;">
            <svg fill="none" viewBox="0 0 24 24" stroke="#7c3aed" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </div>
          <div><div class="stat-val" style="color:#7c3aed;"><?= $total_guru ?></div><div class="stat-label">Total Guru</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#dbeafe;">
            <svg fill="none" viewBox="0 0 24 24" stroke="#3b82f6" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
          </div>
          <div><div class="stat-val" style="color:#3b82f6;"><?= $total_siswa ?></div><div class="stat-label">Total Siswa</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fef3c7;">
            <svg fill="none" viewBox="0 0 24 24" stroke="#d97706" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
          </div>
          <div><div class="stat-val" style="color:#d97706;"><?= $total_mapel ?></div><div class="stat-label">Mata Pelajaran</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#dcfce7;">
            <svg fill="none" viewBox="0 0 24 24" stroke="#16a34a" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
          </div>
          <div><div class="stat-val" style="color:#16a34a;"><?= $total_kelas ?></div><div class="stat-label">Total Kelas</div></div>
        </div>
      </div>
 
      <p class="section-label">Data Kelas</p>
      <div class="kelas-summary">
        <div class="kelas-summary-card">
          <?php if (empty($classes)): ?>
            <div class="empty-state">Belum ada kelas terdaftar.</div>
          <?php else: ?>
            <div class="kelas-tabbar">
              <?php foreach ($classes as $index => $c): ?>
                <?php $panelId = 'kelas-panel-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $c['class_name']); ?>
                <button type="button" class="kelas-tab <?= $index === 0 ? 'active' : '' ?>" onclick="switchKelasPanel('<?= htmlspecialchars($panelId, ENT_QUOTES) ?>', this)">
                  Kelas <?= htmlspecialchars($c['class_name']) ?>
                </button>
              <?php endforeach; ?>
            </div>

            <?php foreach ($classes as $index => $c): ?>
              <?php
                $studentNames = !empty($c['student_names']) ? explode('|', $c['student_names']) : [];
                $panelId = 'kelas-panel-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $c['class_name']);
              ?>
              <div class="kelas-panel <?= $index === 0 ? 'active' : '' ?>" id="<?= htmlspecialchars($panelId) ?>">
                <div class="kelas-panel-header">
                  <div>
                    <div class="kelas-meta-label">Nama Kelas</div>
                    <div class="kelas-meta-value"><?= htmlspecialchars($c['class_name']) ?></div>
                  </div>
                  <div>
                    <div class="kelas-meta-label">Guru Kelas</div>
                    <div class="kelas-meta-value"><?= htmlspecialchars($c['guru_name']) ?></div>
                  </div>
                  <div>
                    <div class="kelas-meta-label">Total Siswa</div>
                    <span class="kelas-count"><?= intval($c['total_siswa']) ?> siswa</span>
                  </div>
                </div>

                <?php if (empty($studentNames)): ?>
                  <div class="kelas-empty">Belum ada siswa di kelas ini.</div>
                <?php else: ?>
                  <div class="kelas-student-grid">
                    <?php foreach ($studentNames as $studentName): ?>
                      <div class="kelas-student-card"><?= htmlspecialchars($studentName) ?></div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
 
    
    <div class="panel <?= $active_tab=='guru'?'active':'' ?>" id="panel-guru">
      <div class="form-card" style="border: 2px dashed var(--purple-border); background: var(--purple-pale); margin-bottom:18px;">
        <h3>
          <svg width="18" fill="none" viewBox="0 0 24 24" stroke="var(--purple)" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 12 15 15"/></svg>
          Import Guru dari Excel
        </h3>
        <p style="font-size:.8rem;color:var(--text-sub);margin-bottom:14px;">
          Upload file <b>.xlsx</b> dengan format kolom: <b>A=No, B=Nama Guru, C=NIP, D=Email, E=Password, F=Kelas Diampu, G=Alamat</b>.<br>
        </p>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="import_guru_excel" value="1">
          <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
            <div class="form-group" style="flex:1;min-width:200px;">
              <label>Pilih File Excel (.xlsx)</label>
              <input type="file" name="file_excel_guru" accept=".xlsx,.xls" class="form-input" required style="padding:7px 12px;">
            </div>
            <button type="submit" class="btn-primary" style="white-space:nowrap;">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" width="15"><polyline points="20 6 9 17 4 12"/></svg>
              Import Sekarang
            </button>
          </div>
        </form>
      </div>

      <div class="form-card">
        <h3>
          Tambah Guru Baru
        </h3>
        <form method="POST">
          <input type="hidden" name="add_guru" value="1">
          <div class="form-grid-2">
            <div class="form-group"><label>Nama Lengkap</label><input type="text" name="name" class="form-input" placeholder="Nama guru" required></div>
            <div class="form-group"><label>NIP</label><input type="text" name="nip" class="form-input" placeholder="NIP guru" required></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" class="form-input" placeholder="email@guru.com" required></div>
            <div class="form-group"><label>Password</label><input type="password" name="password" class="form-input" placeholder="Password login" required></div>
            <div class="form-group"><label>Alamat</label><input type="text" name="alamat" class="form-input" placeholder="Alamat guru"></div>
            <div class="form-group"><label>Kelas Diampu</label><select name="assigned_class_name" class="form-input"><option value="">Pilih Kelas</option><?php foreach ($class_groups as $group): ?><option value="<?= htmlspecialchars($group['class_name']) ?>"><?= htmlspecialchars($group['class_name']) ?></option><?php endforeach; ?></select></div>
          </div>
          <div style="margin-top:14px;">
            <button type="submit" class="btn-primary" style="width:100%;justify-content:center;">
              Simpan Guru
            </button>
          </div>
        </form>
      </div>
 
      <p class="section-label">Daftar Guru (<?= $total_guru ?>)</p>
      <div class="table-scroll">
        <div class="table-card">
          <div class="table-head" style="display:grid;grid-template-columns:minmax(190px,1.25fr) minmax(135px,.8fr) minmax(230px,1.35fr) minmax(230px,1.3fr) minmax(180px,1fr) minmax(130px,.7fr);min-width:1120px;">
            <span class="th">Nama</span><span class="th">NIP</span><span class="th">Email</span><span class="th">Alamat</span><span class="th">Kelas Diampu</span><span class="th">Aksi</span>
          </div>
          <?php if (empty($gurus)): ?>
          <div class="empty-state">Belum ada guru terdaftar.</div>
          <?php else: foreach ($gurus as $g): ?>
          <div class="table-row" style="display:grid;grid-template-columns:minmax(190px,1.25fr) minmax(135px,.8fr) minmax(230px,1.35fr) minmax(230px,1.3fr) minmax(180px,1fr) minmax(130px,.7fr);min-width:1120px;align-items:center;">
            <div><div class="cell-name"><?= htmlspecialchars($g['name']) ?></div></div>
            <div style="font-size:.84rem;color:var(--text-sub);"><?= htmlspecialchars($g['nip'] ?: '-') ?></div>
            <div style="font-size:.84rem;color:var(--text-sub);overflow-wrap:anywhere;"><?= htmlspecialchars($g['email']) ?></div>
            <div style="font-size:.84rem;color:var(--text-sub);overflow-wrap:anywhere;"><?= htmlspecialchars($g['alamat'] ?: '-') ?></div>
            <div style="font-size:.84rem;color:var(--text-sub);"><?= htmlspecialchars($g['class_names'] ?: '—') ?></div>
            <div class="action-group">
              <button type="button" class="btn-edit"
                onclick="openEditGuru(<?= $g['id'] ?>, '<?= addslashes(htmlspecialchars($g['name'])) ?>', '<?= addslashes(htmlspecialchars($g['nip'] ?? '')) ?>', '<?= addslashes(htmlspecialchars($g['email'])) ?>', '<?= addslashes(htmlspecialchars($g['alamat'] ?? '')) ?>', '<?= addslashes(htmlspecialchars($g['primary_class_name'] ?? '')) ?>')">
                Edit
              </button>
              <form method="POST" onsubmit="return confirm('Hapus guru ini?')" style="display:inline;">
                <input type="hidden" name="delete_guru" value="1">
                <input type="hidden" name="user_id" value="<?= $g['id'] ?>">
                <button type="submit" class="btn-del">Hapus</button>
              </form>
            </div>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
 
    
    <div class="panel <?= $active_tab=='siswa'?'active':'' ?>" id="panel-siswa">
      
      <div class="form-card" style="border: 2px dashed var(--purple-border); background: var(--purple-pale);">
        <h3>
          <svg width="18" fill="none" viewBox="0 0 24 24" stroke="var(--purple)" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 12 15 15"/></svg>
          Import Siswa dari Excel
        </h3>
        <p style="font-size:.8rem;color:var(--text-sub);margin-bottom:14px;">
          Upload file <b>.xlsx</b> dengan format kolom: <b>A=No, B=Nama Murid, C=Jenis Kelamin, D=Email, E=NIS</b> atau tambahkan <b>F=Nama Kelas</b>
        </p>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="import_siswa_excel" value="1">
          <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
            <div class="form-group" style="flex:1;min-width:200px;">
              <label>Pilih File Excel (.xlsx)</label>
              <input type="file" name="file_excel" accept=".xlsx,.xls" class="form-input" required style="padding:7px 12px;">
            </div>
            <div class="form-group" style="min-width:220px;flex:1;">
              <label>Kelas Default</label>
              <select name="default_class_name" class="form-input" required>
                <option value="">Pilih Kelas Default</option>
                <?php foreach ($class_groups as $group): ?>
                  <option value="<?= htmlspecialchars($group['class_name']) ?>"><?= htmlspecialchars($group['class_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <button type="submit" class="btn-primary" style="white-space:nowrap;">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" width="15"><polyline points="20 6 9 17 4 12"/></svg>
              Import Sekarang
            </button>
          </div>
        </form>
      </div>

      <div class="form-card">
        <h3>
          Tambah Siswa Baru
        </h3>
        <form method="POST">
          <input type="hidden" name="add_siswa" value="1">
          <div class="form-grid">
            <div class="form-group"><label>Nama Lengkap</label><input type="text" name="name" class="form-input" placeholder="Nama siswa" required></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" class="form-input" placeholder="nama@sd.sipanda.com" required></div>
            <div class="form-group"><label>Password</label><input type="password" name="password" class="form-input" placeholder="Password login" required></div>
            <div class="form-group"><label>NIS</label><input type="text" name="nis" class="form-input" placeholder="Nomor Induk Siswa"></div>
            <div class="form-group">
              <label>Kelas</label>
              <select name="class_name" class="form-input" required>
                <option value="">Pilih Kelas</option>
                <?php foreach ($class_groups as $group): ?>
                <option value="<?= htmlspecialchars($group['class_name']) ?>"><?= htmlspecialchars($group['class_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label>Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-input"></div>
            <div class="form-group"><label>Alamat</label><input type="text" name="alamat" class="form-input" placeholder="Alamat siswa"></div>
          </div>
          <div style="margin-top:14px;">
            <button type="submit" class="btn-primary" style="width:100%;justify-content:center;">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
              Simpan Siswa
            </button>
          </div>
        </form>
      </div>
 
      <div class="form-card">
        <h3>Pindahkan Siswa ke Kelas</h3>
        <form method="POST">
          <input type="hidden" name="enroll_siswa" value="1">
          <div class="form-grid-2">
            <div class="form-group">
              <label>Pilih Siswa</label>
              <div class="student-picker">
                <input type="hidden" name="user_id" id="enrollStudentId" required>
                <input type="text" id="enrollStudentSearch" class="form-input" placeholder="Ketik nama, NIS, atau email..." autocomplete="off" oninput="filterEnrollStudents()" onfocus="filterEnrollStudents()">
                <div class="student-suggestions" id="enrollStudentSuggestions">
                  <?php foreach ($siswas as $s): ?>
                  <button type="button" class="student-suggestion"
                    data-id="<?= intval($s['id']) ?>"
                    data-label="<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>"
                    data-search="<?= htmlspecialchars(strtolower(($s['name'] ?? '') . ' ' . ($s['nis'] ?? '') . ' ' . ($s['email'] ?? '') . ' ' . ($s['class_names'] ?? '')), ENT_QUOTES) ?>"
                    onclick="selectEnrollStudent(this)">
                    <span class="student-suggestion-name"><?= htmlspecialchars($s['name']) ?></span>
                    <span class="student-suggestion-meta"><?= htmlspecialchars(($s['nis'] ?? '-') . ' | ' . $s['email'] . ' | ' . ($s['class_names'] ?: 'Belum ada kelas')) ?></span>
                  </button>
                  <?php endforeach; ?>
                  <div class="student-suggestion-empty" id="enrollStudentEmpty" style="display:none;">Tidak ada siswa yang cocok.</div>
                </div>
              </div>
            </div>
            <div class="form-group">
              <label>Pilih Kelas</label>
                <select name="class_name" class="form-input" required>
                  <option value="">Pilih Kelas</option>
                  <?php foreach ($class_groups as $group): ?>
                  <option value="<?= htmlspecialchars($group['class_name']) ?>"><?= htmlspecialchars($group['class_name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
          </div>
          <div style="margin-top:15px;">
            <button type="submit" class="btn-primary" style="width:100%;justify-content:center;">Perbarui Kelas Siswa</button>
          </div>
        </form>
      </div>
 
      <p class="section-label">Daftar Siswa (<?= $total_siswa ?>)</p>
      <div class="student-filter">
        <input type="text" id="studentSearch" class="form-input" placeholder="Cari nama, NIS, email, tanggal lahir, atau kelas..." oninput="filterStudentRows()">
        <span class="student-filter-count" id="studentFilterCount"><?= $total_siswa ?> siswa</span>
      </div>
      <div class="table-scroll">
        <div class="table-card">
          <div class="table-head" style="display:grid;grid-template-columns:minmax(180px,1.5fr) minmax(82px,.65fr) minmax(184px,1.38fr) minmax(150px,1fr) minmax(170px,1.25fr) minmax(86px,.55fr) minmax(118px,.8fr);min-width:970px;">
            <span class="th">Nama</span><span class="th">NIS</span><span class="th">Email</span><span class="th" style="padding-left:24px;">Tanggal Lahir</span><span class="th">Alamat</span><span class="th">Kelas</span><span class="th">Aksi</span>
          </div>
          <?php if (empty($siswas)): ?>
          <div class="empty-state">Belum ada siswa terdaftar.</div>
          <?php else: foreach ($siswas as $s): ?>
          <?php $tanggal_lahir_label = !empty($s['tanggal_lahir']) ? date('d M Y', strtotime($s['tanggal_lahir'])) : ''; ?>
          <div class="table-row student-row" data-search="<?= htmlspecialchars(strtolower(($s['name'] ?? '') . ' ' . ($s['nis'] ?? '') . ' ' . ($s['email'] ?? '') . ' ' . ($tanggal_lahir_label ?: ($s['tanggal_lahir'] ?? '')) . ' ' . ($s['alamat'] ?? '') . ' ' . ($s['class_names'] ?? '')), ENT_QUOTES) ?>" style="display:grid;grid-template-columns:minmax(180px,1.5fr) minmax(82px,.65fr) minmax(184px,1.38fr) minmax(150px,1fr) minmax(170px,1.25fr) minmax(86px,.55fr) minmax(118px,.8fr);min-width:970px;align-items:center;">
            <div class="cell-name"><?= htmlspecialchars($s['name']) ?></div>
            <div style="font-size:.84rem;color:var(--text-sub);"><?= htmlspecialchars($s['nis'] ?? '—') ?></div>
            <div style="font-size:.8rem;color:var(--text-sub);"><?= htmlspecialchars($s['email']) ?></div>
            <div style="font-size:.8rem;color:var(--text-sub);padding-left:24px;"><?= $tanggal_lahir_label ? htmlspecialchars($tanggal_lahir_label) : '&mdash;' ?></div>
            <div style="font-size:.8rem;color:var(--text-sub);"><?= htmlspecialchars($s['alamat'] ?? '—') ?></div>
            <div style="font-size:.84rem;font-weight:700;color:#6d28d9;"><?= htmlspecialchars($s['class_names'] ?: 'Belum ada') ?></div>
            <div class="action-group">
              <button type="button" class="btn-edit"
                onclick="openEditSiswa(
                  <?= $s['id'] ?>,
                  '<?= addslashes(htmlspecialchars($s['name'])) ?>',
                  '<?= addslashes(htmlspecialchars($s['email'])) ?>',
                  '<?= addslashes(htmlspecialchars($s['nis'] ?? '')) ?>',
                  '<?= htmlspecialchars($s['tanggal_lahir'] ?? '') ?>',
                  '<?= addslashes(htmlspecialchars($s['alamat'] ?? '')) ?>',
                  '<?= addslashes(htmlspecialchars($s['primary_class_name'] ?? '')) ?>'
                )">
                Edit
              </button>
              <form method="POST" onsubmit="return confirm('Hapus siswa ini?')" style="display:inline;">
                <input type="hidden" name="delete_siswa" value="1">
                <input type="hidden" name="user_id" value="<?= $s['id'] ?>">
                <button type="submit" class="btn-del">Hapus</button>
              </form>
            </div>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
 
    
    <div class="panel <?= $active_tab=='mapel'?'active':'' ?>" id="panel-mapel">
      <div class="form-card">
        <h3>
          Tambah Mata Pelajaran
        </h3>
        <form method="POST">
          <input type="hidden" name="add_mapel" value="1">
          <div class="form-grid-2">
            <div class="form-group"><label>Nama Mata Pelajaran</label><input type="text" name="nama_mapel" class="form-input" placeholder="cth: Matematika" required></div>
            <div class="form-group"><label>Deskripsi</label><input type="text" name="deskripsi" class="form-input" placeholder="Deskripsi singkat (opsional)"></div>
          </div>
          <div style="margin-top:14px;">
            <button type="submit" class="btn-primary" style="width:100%;justify-content:center;">
              Simpan Mapel
            </button>
          </div>
        </form>
      </div>
 
      <p class="section-label">Daftar Mata Pelajaran (<?= $total_mapel ?>)</p>
      <div class="table-scroll">
        <div class="table-card">
          <div class="table-head" style="display:grid;grid-template-columns:2fr 3fr 1fr;">
            <span class="th">Nama Mapel</span><span class="th">Deskripsi</span><span class="th">Aksi</span>
          </div>
          <?php if (empty($mapels)): ?>
          <div class="empty-state">Belum ada mata pelajaran.</div>
          <?php else: foreach ($mapels as $m): ?>
          <div class="table-row" style="display:grid;grid-template-columns:2fr 3fr 1fr;align-items:center;">
            <div class="cell-name"><?= htmlspecialchars($m['nama_mapel']) ?></div>
            <div style="font-size:.84rem;color:var(--text-sub);"><?= htmlspecialchars($m['deskripsi'] ?? '—') ?></div>
            <div class="action-group">
              <button type="button" class="btn-edit"
                onclick="openEditMapel(<?= $m['id'] ?>, '<?= addslashes(htmlspecialchars($m['nama_mapel'])) ?>', '<?= addslashes(htmlspecialchars($m['deskripsi'] ?? '')) ?>')">
                Edit
              </button>
              <form method="POST" onsubmit="return confirm('Hapus mata pelajaran ini?')" style="display:inline;">
                <input type="hidden" name="delete_mapel" value="1">
                <input type="hidden" name="mapel_id" value="<?= $m['id'] ?>">
                <button type="submit" class="btn-del">Hapus</button>
              </form>
            </div>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
 
    
    <div class="panel <?= $active_tab=='laporan_password'?'active':'' ?>" id="panel-laporan_password">
      <div class="laporan-header" style="margin-bottom:12px;">
        <p class="section-label" style="margin:0;">Pengaduan Reset Password</p>
        <div class="summary-badges">
          <span class="summary-badge total">
            <span class="summary-label">Total</span>
            <span class="summary-value"><?= $total_reset_requests ?></span>
          </span>
          <span class="summary-badge pending">
            <span class="summary-label">Pending</span>
            <span class="summary-value"><?= $pending_reset_requests ?></span>
          </span>
        </div>
      </div>
      <div class="table-scroll">
        <div class="table-card">
          <div class="table-head reset-report-grid reset-report-head">
            <span class="th">Pengguna</span>
            <span class="th">Alasan</span>
            <span class="th center">Status</span>
            <span class="th center">Hint Password</span>
            <span class="th center">Diajukan</span>
            <span class="th center">Selesai</span>
            <span class="th center">Aksi Admin</span>
          </div>
          <?php if (empty($reset_requests)): ?>
          <div class="empty-state">Belum ada pengaduan reset password.</div>
          <?php else: foreach ($reset_requests as $request):
            [$status_label, $status_color] = resetStatusInfo($request['status']);
          ?>
          <div class="table-row reset-report-grid reset-report-row">
            <div class="reset-left">
              <div class="cell-name"><?= htmlspecialchars($request['name']) ?></div>
              <div class="cell-sub"><?= htmlspecialchars($request['email']) ?></div>
            </div>
            <div class="reset-left reset-reason"><?= htmlspecialchars($request['alasan']) ?></div>
            <div class="reset-center">
              <span class="status-badge" style="background:<?= $status_color ?>;"><?= $status_label ?></span>
            </div>
            <div class="reset-center reset-hint">
              <?= htmlspecialchars($request['new_password_hint'] ?? 'Belum diisi') ?>
            </div>
            <div class="reset-center reset-date">
              <?= !empty($request['created_at']) ? date('d M Y H:i', strtotime($request['created_at'])) : '—' ?>
            </div>
            <div class="reset-center reset-date">
              <?= !empty($request['resolved_at']) ? date('d M Y H:i', strtotime($request['resolved_at'])) : '—' ?>
            </div>
            <div class="reset-center">
              <?php if (($request['status'] ?? '') === 'pending'): ?>
              <div class="reset-admin-action">
                <form method="POST" style="display:grid;gap:8px;">
                  <input type="hidden" name="process_reset_password" value="1">
                  <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
                  <input type="hidden" name="user_id" value="<?= (int) $request['user_id'] ?>">
                  <input type="text" name="new_password" class="form-input" placeholder="Masukkan password baru" required>
                  <button type="submit" class="btn-primary" style="width:100%;justify-content:center;">Reset Password</button>
                </form>
              </div>
              <?php else: ?>
              <span class="reset-admin-text">Sudah diproses</span>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; endif; ?>
          <div class="student-empty-filter" id="studentEmptyFilter">Tidak ada siswa yang cocok dengan pencarian.</div>
        </div>
      </div>
      <div style="margin-top:14px;padding:12px 18px;background:#fff;border:1px solid var(--purple-border);border-radius:10px;font-size:.78rem;color:var(--text-sub);">
        Pengaduan reset password dari halaman pengguna akan masuk ke tabel ini. Status <b>Menunggu</b> berarti admin belum memproses permintaan tersebut.
      </div>

    </div>

    
    <div class="panel <?= $active_tab=='laporan_nilai'?'active':'' ?>" id="panel-laporan_nilai">
      <div class="laporan-header">
        <p class="section-label" style="margin:0;">Laporan Nilai Seluruh Siswa</p>
        <button class="btn-export" onclick="printActiveNilaiClass()">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
          Cetak / Export
        </button>
      </div>
      <?php if (empty($laporan_by_class)): ?>
        <div class="table-card"><div class="empty-state">Belum ada data nilai.</div></div>
      <?php else: ?>
        <div class="nilai-tabbar">
          <?php $nilaiIndex = 0; foreach ($laporan_by_class as $className => $rows): ?>
            <?php $panelId = 'nilai-panel-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $className); ?>
            <button type="button" class="nilai-tab <?= $nilaiIndex === 0 ? 'active' : '' ?>" onclick="switchNilaiPanel('<?= htmlspecialchars($panelId, ENT_QUOTES) ?>', this)">
              Kelas <?= htmlspecialchars($className) ?>
            </button>
          <?php $nilaiIndex++; endforeach; ?>
        </div>

        <?php $nilaiIndex = 0; foreach ($laporan_by_class as $className => $studentsByClass): ?>
          <?php $panelId = 'nilai-panel-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $className); ?>
          <div class="nilai-panel <?= $nilaiIndex === 0 ? 'active' : '' ?>" id="<?= htmlspecialchars($panelId) ?>">
            <div class="nilai-panel-title">
              <span>Laporan Nilai Kelas <?= htmlspecialchars($className) ?></span>
              <span class="nilai-count"><?= count($studentsByClass) ?> siswa</span>
            </div>
            <div class="table-scroll laporan-table-wrap">
              <div class="table-card">
                <div class="table-head" style="display:grid;grid-template-columns:1.55fr 0.75fr 2.2fr 0.85fr 0.75fr;">
                  <span class="th">Siswa</span><span class="th">NIS</span><span class="th">Hasil Akhir per Mapel</span><span class="th">Rata-rata</span><span class="th">Cetak</span>
                </div>
                <?php foreach ($studentsByClass as $studentReport): ?>
                <div class="table-row nilai-student-row" style="display:grid;grid-template-columns:1.55fr 0.75fr 2.2fr 0.85fr 0.75fr;">
                  <div><div class="cell-name"><?= htmlspecialchars($studentReport['name']) ?></div><div class="cell-sub"><?= htmlspecialchars($studentReport['email']) ?></div></div>
                  <div style="font-size:.84rem;color:var(--text-sub);"><?= htmlspecialchars($studentReport['nis'] ?: '-') ?></div>
                  <div class="nilai-subjects">
                    <?php foreach ($studentReport['subjects'] as $subjectRow): ?>
                    <div class="nilai-subject-card">
                      <div>
                        <div class="nilai-subject-name"><?= htmlspecialchars($subjectRow['subject']) ?></div>
                        <div class="nilai-subject-meta">
                          Tugas <?= htmlspecialchars($subjectRow['avg_tugas_display']) ?> | UTS <?= htmlspecialchars($subjectRow['nilai_uts_display']) ?> | UAS <?= htmlspecialchars($subjectRow['nilai_uas_display']) ?>
                        </div>
                      </div>
                      <div class="nilai-subject-final">
                        <span class="nilai-subject-score"><?= htmlspecialchars($subjectRow['nilai_akhir_display']) ?></span>
                        <?php if ($subjectRow['has_nilai']): ?>
                        <span class="grade-badge" style="background:<?= htmlspecialchars($subjectRow['grade_color']) ?>;"><?= htmlspecialchars($subjectRow['grade']) ?></span>
                        <?php else: ?><span style="color:var(--text-muted);font-size:.8rem;">-</span><?php endif; ?>
                      </div>
                    </div>
                    <?php endforeach; ?>
                  </div>
                  <div class="nilai-summary">
                    <?php if ($studentReport['overall_final'] !== null): ?>
                    <div class="nilai-summary-main"><?= htmlspecialchars($studentReport['overall_final_display']) ?></div>
                    <div class="nilai-summary-sub"><?= count($studentReport['subjects']) ?> mapel</div>
                    <?php else: ?>
                    <div class="nilai-summary-empty">Belum ada nilai</div>
                    <?php endif; ?>
                  </div>
                  <div class="nilai-actions">
                    <button type="button" class="btn-print-student nilai-report-btn"
                      data-report="<?= htmlspecialchars(json_encode([
                        'name' => $studentReport['name'],
                        'email' => $studentReport['email'],
                        'nis' => $studentReport['nis'] ?: '-',
                        'class' => $className,
                        'overall_final' => $studentReport['overall_final_display'],
                        'subjects' => $studentReport['subjects']
                      ], JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>"
                      onclick="printStudentGrade(this)">Cetak</button>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        <?php $nilaiIndex++; endforeach; ?>
      <?php endif; ?>
      <div style="margin-top:14px;padding:12px 18px;background:#fff;border:1px solid var(--purple-border);border-radius:10px;font-size:.78rem;color:var(--text-sub);">
        <b style="color:var(--purple);">Formula:</b>
        (Rata-rata Tugas x 40%) + (UTS x 30%) + (UAS x 30%)
        &nbsp;|&nbsp; <b>A</b> >=90 &nbsp;<b>B</b> >=80 &nbsp;<b>C</b> >=70 &nbsp;<b>D</b> >=60 &nbsp;<b>E</b> &lt;60
      </div>
    </div>
 
  </main>
</div>
</div>
 

<nav class="bottom-nav">
  <div class="bottom-nav-inner">
    <button class="bnav-item <?= $active_tab=='dashboard'?'active':'' ?>" onclick="switchTab('dashboard')">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      Beranda
    </button>
    <button class="bnav-item <?= $active_tab=='guru'?'active':'' ?>" onclick="switchTab('guru')">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      Guru
    </button>
    <button class="bnav-item <?= $active_tab=='siswa'?'active':'' ?>" onclick="switchTab('siswa')">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
      Siswa
    </button>
    <button class="bnav-item <?= $active_tab=='mapel'?'active':'' ?>" onclick="switchTab('mapel')">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
      Mapel
    </button>
    <button class="bnav-item <?= $active_tab=='laporan_password'?'active':'' ?>" onclick="switchTab('laporan_password')">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      Reset
    </button>
    <button class="bnav-item <?= $active_tab=='laporan_nilai'?'active':'' ?>" onclick="switchTab('laporan_nilai')">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 15l3-3 3 2 4-5"/></svg>
      Nilai
    </button>
  </div>
</nav>
 

<div class="modal-overlay" id="modal-edit-guru">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">
        <span class="icon">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
        </span>
        Edit Data Guru
      </div>
      <button class="modal-close" onclick="closeModal('modal-edit-guru')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST" id="form-edit-guru">
        <input type="hidden" name="edit_guru" value="1">
        <input type="hidden" name="user_id" id="edit-guru-id">
        <div class="form-grid" style="margin-bottom:14px;grid-template-columns:1fr;">
          <div class="form-group">
            <label>Nama Lengkap *</label>
            <input type="text" name="name" id="edit-guru-name" class="form-input" required placeholder="Nama guru">
          </div>
          <div class="form-group">
            <label>NIP *</label>
            <input type="text" name="nip" id="edit-guru-nip" class="form-input" required placeholder="NIP guru">
          </div>
          <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" id="edit-guru-email" class="form-input" required placeholder="email@guru.com">
          </div>
          <div class="form-group">
            <label>Alamat</label>
            <input type="text" name="alamat" id="edit-guru-alamat" class="form-input" placeholder="Alamat guru">
          </div>
          <div class="form-group">
            <label>Password Baru</label>
            <input type="password" name="password" class="form-input" placeholder="Kosongkan jika tidak ingin mengubah password">
            <div class="modal-hint">💡 Biarkan kosong jika tidak ingin mengubah password</div>
          </div>
          <div class="form-group">
            <label>Kelas Diampu</label>
            <select name="assigned_class_name" id="edit-guru-class" class="form-input">
              <option value="">-- Tidak diubah --</option>
              <?php foreach ($class_groups as $group): ?>
              <option value="<?= htmlspecialchars($group['class_name']) ?>"><?= htmlspecialchars($group['class_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="modal-hint">Pilih kelas jika guru ini ingin langsung ditautkan ke kelas tersebut.</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-cancel" onclick="closeModal('modal-edit-guru')">Batal</button>
          <button type="submit" class="btn-primary">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
 

<div class="modal-overlay" id="modal-edit-siswa">
  <div class="modal" style="max-width:620px;">
    <div class="modal-header">
      <div class="modal-title">
        <span class="icon">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
        </span>
        Edit Data Siswa
      </div>
      <button class="modal-close" onclick="closeModal('modal-edit-siswa')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST" id="form-edit-siswa">
        <input type="hidden" name="edit_siswa" value="1">
        <input type="hidden" name="user_id" id="edit-siswa-id">
        <div class="form-grid" style="margin-bottom:14px;">
          <div class="form-group">
            <label>Nama Lengkap *</label>
            <input type="text" name="name" id="edit-siswa-name" class="form-input" required placeholder="Nama siswa">
          </div>
          <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" id="edit-siswa-email" class="form-input" required placeholder="nama@sd.sipanda.com">
          </div>
          <div class="form-group">
            <label>Password Baru</label>
            <input type="password" name="password" class="form-input" placeholder="Kosongkan jika tidak diubah">
          </div>
          <div class="form-group">
            <label>NIS</label>
            <input type="text" name="nis" id="edit-siswa-nis" class="form-input" placeholder="Nomor Induk Siswa">
          </div>
          <div class="form-group">
            <label>Kelas</label>
            <select name="class_name" id="edit-siswa-class" class="form-input">
              <option value="">-- Tidak diubah --</option>
              <?php foreach ($class_groups as $group): ?>
              <option value="<?= htmlspecialchars($group['class_name']) ?>"><?= htmlspecialchars($group['class_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir" id="edit-siswa-tgl" class="form-input">
          </div>
          <div class="form-group">
            <label>Alamat</label>
            <input type="text" name="alamat" id="edit-siswa-alamat" class="form-input" placeholder="Alamat siswa">
          </div>
        </div>
        <div class="modal-hint" style="margin-bottom:8px;">💡 Kosongkan password jika tidak ingin mengubah password</div>
        <div class="modal-footer">
          <button type="button" class="btn-cancel" onclick="closeModal('modal-edit-siswa')">Batal</button>
          <button type="submit" class="btn-primary">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
 

<div class="modal-overlay" id="modal-edit-mapel">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">
        <span class="icon">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
        </span>
        Edit Mata Pelajaran
      </div>
      <button class="modal-close" onclick="closeModal('modal-edit-mapel')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST" id="form-edit-mapel">
        <input type="hidden" name="edit_mapel" value="1">
        <input type="hidden" name="mapel_id" id="edit-mapel-id">
        <div class="form-grid-2" style="margin-bottom:14px;">
          <div class="form-group">
            <label>Nama Mata Pelajaran *</label>
            <input type="text" name="nama_mapel" id="edit-mapel-nama" class="form-input" required placeholder="cth: Matematika">
          </div>
          <div class="form-group">
            <label>Deskripsi</label>
            <input type="text" name="deskripsi" id="edit-mapel-deskripsi" class="form-input" placeholder="Deskripsi singkat (opsional)">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-cancel" onclick="closeModal('modal-edit-mapel')">Batal</button>
          <button type="submit" class="btn-primary">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
 
<script>
const titles = {
  dashboard: 'Dashboard Admin',
  guru: 'Kelola Guru',
  siswa: 'Kelola Siswa',
  mapel: 'Mata Pelajaran',
  laporan_password: 'Laporan Password',
  laporan_nilai: 'Laporan Nilai'
};
 
function switchTab(tab) {
  document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
  document.getElementById('panel-' + tab).classList.add('active');
  document.getElementById('topbar-title').textContent = titles[tab];
  document.querySelectorAll('.tab-btn, .nav-item:not(.logout), .bnav-item').forEach(btn => {
    btn.classList.remove('active');
  });
  document.querySelectorAll('[data-tab="' + tab + '"]').forEach(el => {
    el.classList.add('active');
  });
  closeSidebar();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}
document.querySelectorAll('.tab-btn, .nav-item:not(.logout), .bnav-item').forEach(btn => {
  const onclick = btn.getAttribute('onclick') || '';
  const match = onclick.match(/switchTab\('(\w+)'\)/);
  if (match) btn.setAttribute('data-tab', match[1]);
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
function openModal(id) {
  document.getElementById(id).classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeModal(id) {
  document.getElementById(id).classList.remove('open');
  document.body.style.overflow = '';
}

function switchKelasPanel(id, button) {
  document.querySelectorAll('.kelas-panel').forEach(panel => panel.classList.remove('active'));
  document.querySelectorAll('.kelas-tab').forEach(tab => tab.classList.remove('active'));
  const panel = document.getElementById(id);
  if (panel) panel.classList.add('active');
  if (button) button.classList.add('active');
}

function switchNilaiPanel(id, button) {
  document.querySelectorAll('.nilai-panel').forEach(panel => panel.classList.remove('active'));
  document.querySelectorAll('.nilai-tab').forEach(tab => tab.classList.remove('active'));
  const panel = document.getElementById(id);
  if (panel) panel.classList.add('active');
  if (button) button.classList.add('active');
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

function printActiveNilaiClass() {
  const panel = document.querySelector('.nilai-panel.active');
  if (!panel) return;
  const title = panel.querySelector('.nilai-panel-title span')?.textContent || 'Laporan Nilai Kelas';
  const rows = Array.from(panel.querySelectorAll('.nilai-report-btn')).map(button => {
    const report = JSON.parse(button.dataset.report || '{}');
    const subjectsHtml = (report.subjects || []).map(subject => {
      return `${escapeHtml(subject.subject)}: ${escapeHtml(subject.nilai_akhir_display)} (${escapeHtml(subject.grade)})`;
    }).join('<br>');
    return `
      <tr>
        <td>${escapeHtml(report.name)}</td>
        <td>${escapeHtml(report.nis)}</td>
        <td>${subjectsHtml || '-'}</td>
        <td>${escapeHtml(report.overall_final || '-')}</td>
      </tr>
    `;
  }).join('');
  openPrintWindow('Laporan Nilai Kelas', `
    <h1>${escapeHtml(title)}</h1>
    <div class="muted">SIPANDA</div>
    <table>
      <thead><tr><th>Siswa</th><th>NIS</th><th>Hasil Akhir per Mapel</th><th>Rata-rata</th></tr></thead>
      <tbody>${rows}</tbody>
    </table>
  `);
}

function printStudentGrade(button) {
  const report = JSON.parse(button.dataset.report || '{}');
  const subjectRows = (report.subjects || []).map(subject => `
    <tr>
      <td>${escapeHtml(subject.subject)}</td>
      <td>${escapeHtml(subject.avg_tugas_display)}</td>
      <td>${escapeHtml(subject.nilai_uts_display)}</td>
      <td>${escapeHtml(subject.nilai_uas_display)}</td>
      <td>${escapeHtml(subject.nilai_akhir_display)}</td>
      <td class="grade">${escapeHtml(subject.grade)}</td>
    </tr>
  `).join('');

  openPrintWindow('Nilai ' + (report.name || ''), `
    <h1>Laporan Nilai Siswa</h1>
    <div class="muted">SIPANDA</div>
    <div class="summary">
      <div class="box"><div class="label">Nama</div><div class="value">${escapeHtml(report.name)}</div></div>
      <div class="box"><div class="label">NIS</div><div class="value">${escapeHtml(report.nis)}</div></div>
      <div class="box"><div class="label">Email</div><div class="value">${escapeHtml(report.email)}</div></div>
      <div class="box"><div class="label">Kelas</div><div class="value">${escapeHtml(report.class)}</div></div>
    </div>
    <div class="box" style="margin-bottom:14px;">
      <div class="label">Rata-rata Nilai Akhir</div>
      <div class="value">${escapeHtml(report.overall_final || '-')}</div>
    </div>
    <table>
      <thead><tr><th>Mata Pelajaran</th><th>Tugas</th><th>UTS</th><th>UAS</th><th>Nilai Akhir</th><th>Grade</th></tr></thead>
      <tbody>${subjectRows}</tbody>
    </table>
  `);
}

function filterStudentRows() {
  const input = document.getElementById('studentSearch');
  const count = document.getElementById('studentFilterCount');
  const empty = document.getElementById('studentEmptyFilter');
  const keyword = (input?.value || '').trim().toLowerCase();
  const rows = document.querySelectorAll('.student-row');
  let visible = 0;

  rows.forEach(row => {
    const match = !keyword || row.dataset.search.includes(keyword);
    row.style.display = match ? 'grid' : 'none';
    if (match) visible++;
  });

  if (count) count.textContent = visible + ' siswa';
  if (empty) empty.classList.toggle('show', visible === 0 && rows.length > 0);
}

function filterEnrollStudents() {
  const input = document.getElementById('enrollStudentSearch');
  const hidden = document.getElementById('enrollStudentId');
  const box = document.getElementById('enrollStudentSuggestions');
  const empty = document.getElementById('enrollStudentEmpty');
  const keyword = (input?.value || '').trim().toLowerCase();
  const items = document.querySelectorAll('#enrollStudentSuggestions .student-suggestion');
  let visible = 0;

  if (hidden) hidden.value = '';
  items.forEach(item => {
    const match = !keyword || item.dataset.search.includes(keyword);
    item.style.display = match ? 'block' : 'none';
    if (match) visible++;
  });

  if (empty) empty.style.display = visible === 0 ? 'block' : 'none';
  if (box) box.classList.add('show');
}

function selectEnrollStudent(button) {
  document.getElementById('enrollStudentId').value = button.dataset.id;
  document.getElementById('enrollStudentSearch').value = button.dataset.label;
  document.getElementById('enrollStudentSuggestions').classList.remove('show');
}

document.addEventListener('click', function(e) {
  const picker = document.querySelector('.student-picker');
  const box = document.getElementById('enrollStudentSuggestions');
  if (picker && box && !picker.contains(e.target)) {
    box.classList.remove('show');
  }
});
 
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', function(e) {
    if (e.target === this) closeModal(this.id);
  });
});
 
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(m => closeModal(m.id));
  }
});
 
function openEditGuru(id, name, nip, email, alamat, className) {
  document.getElementById('edit-guru-id').value    = id;
  document.getElementById('edit-guru-name').value  = name;
  document.getElementById('edit-guru-nip').value   = nip;
  document.getElementById('edit-guru-email').value = email;
  document.getElementById('edit-guru-alamat').value = alamat;
  document.getElementById('edit-guru-class').value = className || '';
  document.querySelector('#modal-edit-guru input[name="password"]').value = '';
  openModal('modal-edit-guru');
}
 
function openEditSiswa(id, name, email, nis, tgl, alamat, className) {
  document.getElementById('edit-siswa-id').value     = id;
  document.getElementById('edit-siswa-name').value   = name;
  document.getElementById('edit-siswa-email').value  = email;
  document.getElementById('edit-siswa-nis').value    = nis;
  document.getElementById('edit-siswa-tgl').value    = tgl;
  document.getElementById('edit-siswa-alamat').value = alamat;
  document.getElementById('edit-siswa-class').value  = className || '';
  document.querySelector('#modal-edit-siswa input[name="password"]').value = '';
  openModal('modal-edit-siswa');
}
 
function openEditMapel(id, nama, deskripsi) {
  document.getElementById('edit-mapel-id').value         = id;
  document.getElementById('edit-mapel-nama').value       = nama;
  document.getElementById('edit-mapel-deskripsi').value  = deskripsi;
  openModal('modal-edit-mapel');
}
  </script>
<script src="../assets/realtime-notifications.js"></script>
</body>
</html>
