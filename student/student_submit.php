<?php
require __DIR__ . '/../config.php';
require_login();
$pdo = db_connect();
$user = current_user();

if ($user['role'] !== 'student') {
    die('Akses Ditolak!');
}

$assignment_id = $_POST['assignment_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $assignment_id) {

    $submitted_at = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare("SELECT due_date FROM assignment WHERE id=?");
    $stmt->execute([$assignment_id]);
    $due = $stmt->fetchColumn();

    $late = ($due && $submitted_at > $due) ? 1 : 0;

    if (isset($_POST['submit_text'])) {
        $text_answer = trim($_POST['text_answer']);
        $stmt = $pdo->prepare("INSERT INTO submission (assignment_id, user_id, file, text_answer, submitted_at, late) VALUES (?, ?, '', ?, ?, ?)");
        $stmt->execute([$assignment_id, $user['id'], $text_answer, $submitted_at, $late]);

        $pdo->prepare("INSERT INTO activity_log(user_id, activity, created_at) VALUES (?, ?, NOW())")
            ->execute([$user['id'], 'Mengumpulkan tugas teks']);

        header("Location: student.php");
        exit();
    }

    if (isset($_POST['submit_file'])) {
        if (!isset($_FILES['file_answer']) || $_FILES['file_answer']['error'] !== UPLOAD_ERR_OK) {
            $err = "❌ Gagal upload file!";
        } else {
            $allowed = ['application/pdf','image/png','image/jpeg','application/zip'];
            $mime = mime_content_type($_FILES['file_answer']['tmp_name']);
            $size = $_FILES['file_answer']['size'];

            if (!in_array($mime, $allowed)) {
                $err = "⚠ Format tidak diizinkan!";
            } elseif ($size > 2 * 1024 * 1024) {
                $err = "⚠ Maks filesize 2MB!";
            } else {
                $folder = "uploads/submissions/";
                $target_folder = APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $folder);
                if (!is_dir($target_folder)) mkdir($target_folder,0777,true);

                $path = $folder . time() . "_" . basename($_FILES['file_answer']['name']);
                $target_file = APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
                move_uploaded_file($_FILES['file_answer']['tmp_name'], $target_file);

                $stmt = $pdo->prepare("INSERT INTO submission (assignment_id, user_id, file, text_answer, submitted_at, late) VALUES (?, ?, ?, '', ?, ?)");
                $stmt->execute([$assignment_id, $user['id'], $path, $submitted_at, $late]);

                $pdo->prepare("INSERT INTO activity_log(user_id, activity, created_at) VALUES (?, ?, NOW())")
                    ->execute([$user['id'], 'Mengumpulkan tugas file']);

                header("Location: student.php");
                exit();
            }
        }
    }

} else {
    header("Location: student.php");
    exit();
}
?>
