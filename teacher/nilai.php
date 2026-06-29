<?php
require __DIR__ . '/../config.php';
require_login();
$pdo = db_connect();
$user = current_user();

if ($user['role'] !== 'teacher') {
    die("Akses ditolak!");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nilai'])) {
    $sid = intval($_POST['submission_id']);
    $score = floatval($_POST['score']);
    $comment = trim($_POST['comment']);

    $cekSubmission = $pdo->prepare("
        SELECT s.user_id
        FROM submission s
        JOIN assignment a ON a.id = s.assignment_id
        WHERE s.id = ? AND a.created_by = ?
    ");
    $cekSubmission->execute([$sid, $user['id']]);
    $uid = $cekSubmission->fetchColumn();

    if ($uid) {
        $pdo->prepare("UPDATE submission SET score=?, comment=? WHERE id=?")
            ->execute([$score, $comment, $sid]);

        $pdo->prepare("INSERT INTO notification(user_id,message) VALUES(?,?)")
            ->execute([$uid, "Guru telah menilai tugas Anda. Nilai: $score"]);

        $pdo->prepare("INSERT INTO activity_log(user_id,activity) VALUES(?,?)")
            ->execute([$user['id'], "Menilai submission $sid"]);
    }

    header("Location: teacher_dashboard.php?assignment_id=" . intval($_POST['assignment_id'] ?? 0));
    exit();
}
?>
