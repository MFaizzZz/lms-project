<?php
ob_start();
require __DIR__ . '/../config.php';
require_login();
ob_end_clean();

header('Content-Type: application/json; charset=utf-8');

$pdo = db_connect();
$user = current_user();
$userId = intval($user['id'] ?? 0);
$role = $user['role'] ?? '';
$items = [];

function tableExists(PDO $pdo, string $table): bool
{
    static $cache = [];
    if (!array_key_exists($table, $cache)) {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        $cache[$table] = (bool) $stmt->fetchColumn();
    }
    return $cache[$table];
}

function columnExists(PDO $pdo, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (!array_key_exists($key, $cache)) {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $stmt->execute([$column]);
        $cache[$key] = (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }
    return $cache[$key];
}

function addNotification(array &$items, string $id, string $level, string $title, string $message, ?string $url = null): void
{
    $items[] = [
        'id' => $id,
        'level' => $level,
        'title' => $title,
        'message' => $message,
        'url' => $url,
        'time' => date('c')
    ];
}

function timeLeftText(int $minutes): string
{
    if ($minutes < 60) {
        return $minutes . ' menit lagi';
    }
    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;
    return $hours . ' jam' . ($mins > 0 ? ' ' . $mins . ' menit' : '') . ' lagi';
}

try {
    if ($role === 'student' && tableExists($pdo, 'assignment') && tableExists($pdo, 'student_class')) {
        $stmt = $pdo->prepare("
            SELECT a.id, a.title, a.due_date,
                   TIMESTAMPDIFF(MINUTE, NOW(), a.due_date) AS minutes_left,
                   COALESCE(NULLIF(TRIM(subj.name), ''), NULLIF(TRIM(c.subject), ''), 'Mata pelajaran') AS mapel_label
            FROM assignment a
            JOIN student_class sc ON sc.class_id = a.class_id
            LEFT JOIN class c ON c.id = a.class_id
            LEFT JOIN subject subj ON subj.id = a.mapel_id
            LEFT JOIN submission s ON s.assignment_id = a.id AND s.user_id = ?
            WHERE sc.user_id = ?
              AND s.id IS NULL
              AND a.due_date IS NOT NULL
              AND a.due_date > NOW()
              AND a.due_date <= DATE_ADD(NOW(), INTERVAL 24 HOUR)
            ORDER BY a.due_date ASC
            LIMIT 5
        ");
        $stmt->execute([$userId, $userId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $minutes = max(0, intval($row['minutes_left']));
            addNotification(
                $items,
                'student-deadline-' . $row['id'] . '-' . date('YmdH', strtotime($row['due_date'])),
                $minutes <= 180 ? 'danger' : 'warning',
                'Deadline tugas mendekat',
                htmlspecialchars_decode($row['title']) . ' (' . $row['mapel_label'] . ') batasnya ' . timeLeftText($minutes) . '.',
                app_url('student/student.php#tugas')
            );
        }

        $stmt = $pdo->prepare("
            SELECT a.id, a.title,
                   COALESCE(NULLIF(TRIM(subj.name), ''), NULLIF(TRIM(c.subject), ''), 'Mata pelajaran') AS mapel_label
            FROM assignment a
            JOIN student_class sc ON sc.class_id = a.class_id
            LEFT JOIN class c ON c.id = a.class_id
            LEFT JOIN subject subj ON subj.id = a.mapel_id
            LEFT JOIN submission s ON s.assignment_id = a.id AND s.user_id = ?
            WHERE sc.user_id = ?
              AND s.id IS NULL
              AND a.created_at >= DATE_SUB(NOW(), INTERVAL 12 HOUR)
            ORDER BY a.created_at DESC
            LIMIT 3
        ");
        $stmt->execute([$userId, $userId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            addNotification(
                $items,
                'student-new-assignment-' . $row['id'],
                'info',
                'Tugas baru tersedia',
                htmlspecialchars_decode($row['title']) . ' untuk ' . $row['mapel_label'] . ' sudah ditambahkan.',
                app_url('student/student.php#tugas')
            );
        }

        if (tableExists($pdo, 'submission')) {
            $gradeParts = [];
            if (columnExists($pdo, 'submission', 'nilai')) $gradeParts[] = 's.nilai IS NOT NULL';
            if (columnExists($pdo, 'submission', 'nilai_angka')) $gradeParts[] = 's.nilai_angka IS NOT NULL';
            if (columnExists($pdo, 'submission', 'grade')) $gradeParts[] = "s.grade IS NOT NULL AND s.grade <> ''";
            if (columnExists($pdo, 'submission', 'feedback')) $gradeParts[] = "s.feedback IS NOT NULL AND s.feedback <> ''";
            if (columnExists($pdo, 'submission', 'komentar')) $gradeParts[] = "s.komentar IS NOT NULL AND s.komentar <> ''";

            if (!empty($gradeParts)) {
                $stmt = $pdo->prepare("
                    SELECT s.id, a.title
                    FROM submission s
                    JOIN assignment a ON a.id = s.assignment_id
                    WHERE s.user_id = ?
                      AND (" . implode(' OR ', $gradeParts) . ")
                    ORDER BY s.submitted_at DESC
                    LIMIT 3
                ");
                $stmt->execute([$userId]);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    addNotification(
                        $items,
                        'student-grade-' . $row['id'],
                        'success',
                        'Nilai/feedback tersedia',
                        'Tugas ' . htmlspecialchars_decode($row['title']) . ' sudah memiliki nilai atau feedback.',
                        app_url('student/student.php#tugas')
                    );
                }
            }
        }
    }

    if ($role === 'teacher' && tableExists($pdo, 'assignment')) {
        if (tableExists($pdo, 'submission')) {
            $stmt = $pdo->prepare("
                SELECT s.id, u.name, a.title
                FROM submission s
                JOIN assignment a ON a.id = s.assignment_id
                JOIN user u ON u.id = s.user_id
                WHERE a.created_by = ?
                  AND s.submitted_at >= DATE_SUB(NOW(), INTERVAL 12 HOUR)
                ORDER BY s.submitted_at DESC
                LIMIT 5
            ");
            $stmt->execute([$userId]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                addNotification(
                    $items,
                    'teacher-new-submission-' . $row['id'],
                    'info',
                    'Tugas baru dikumpulkan',
                    $row['name'] . ' mengumpulkan tugas ' . htmlspecialchars_decode($row['title']) . '.',
                    app_url('teacher/cek_tugas.php')
                );
            }
        }

        $stmt = $pdo->prepare("
            SELECT a.id, a.title, a.due_date,
                   TIMESTAMPDIFF(MINUTE, NOW(), a.due_date) AS minutes_left,
                   COUNT(sc.user_id) AS total_siswa,
                   COUNT(s.id) AS total_kumpul
            FROM assignment a
            LEFT JOIN student_class sc ON sc.class_id = a.class_id
            LEFT JOIN submission s ON s.assignment_id = a.id AND s.user_id = sc.user_id
            WHERE a.created_by = ?
              AND a.due_date IS NOT NULL
              AND a.due_date > NOW()
              AND a.due_date <= DATE_ADD(NOW(), INTERVAL 24 HOUR)
            GROUP BY a.id, a.title, a.due_date
            HAVING total_siswa > total_kumpul
            ORDER BY a.due_date ASC
            LIMIT 5
        ");
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $missing = intval($row['total_siswa']) - intval($row['total_kumpul']);
            addNotification(
                $items,
                'teacher-deadline-' . $row['id'] . '-' . date('YmdH', strtotime($row['due_date'])),
                'warning',
                'Deadline tugas mendekat',
                htmlspecialchars_decode($row['title']) . ' berakhir ' . timeLeftText(max(0, intval($row['minutes_left']))) . '. ' . $missing . ' siswa belum mengumpulkan.',
                app_url('teacher/cek_tugas.php?assignment_id=' . intval($row['id']))
            );
        }
    }

    if ($role === 'admin') {
        if (tableExists($pdo, 'password_reset_requests')) {
            $stmt = $pdo->query("SELECT COUNT(*) FROM password_reset_requests WHERE status = 'pending'");
            $pending = intval($stmt->fetchColumn());
            if ($pending > 0) {
                addNotification(
                    $items,
                    'admin-password-reset-' . $pending,
                    'warning',
                    'Permintaan reset password',
                    $pending . ' permintaan reset password menunggu diproses.',
                    app_url('admin/admin.php?tab=laporan_password')
                );
            }
        }

        if (tableExists($pdo, 'submission')) {
            $stmt = $pdo->query("SELECT COUNT(*) FROM submission WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 12 HOUR)");
            $recentSubmissions = intval($stmt->fetchColumn());
            if ($recentSubmissions > 0) {
                addNotification(
                    $items,
                    'admin-recent-submissions-' . date('YmdH') . '-' . $recentSubmissions,
                    'info',
                    'Aktivitas tugas terbaru',
                    $recentSubmissions . ' pengumpulan tugas masuk dalam 12 jam terakhir.',
                    app_url('admin/admin.php')
                );
            }
        }
    }

    echo json_encode(['ok' => true, 'notifications' => $items], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'notifications' => [], 'error' => 'Gagal memuat notifikasi'], JSON_UNESCAPED_UNICODE);
}
