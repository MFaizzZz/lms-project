<?php
require __DIR__ . '/../config.php';
require_login();
$pdo = db_connect();
$user = current_user();


if ($user['role'] !== 'teacher') {
    die('Akses ditolak!');
}


if (isset($_POST['tambah'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO user(name, email, password, role) VALUES(?,?,?, 'student')");
    $stmt->execute([$name, $email, $password]);
}


if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];

    $stmt = $pdo->prepare("DELETE FROM user WHERE id=? AND role='student'");
    $stmt->execute([$id]);

    header("Location: data_siswa.php");
    exit;
}


$stmt = $pdo->query("SELECT * FROM user WHERE role='student' ORDER BY created_at DESC");
$siswa = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Data Siswa - SIPANDA</title>
    <style>
        body {
            font-family: Arial;
            background: #0f172a;
            color: white;
            padding: 30px;
        }

        h2 {
            margin-bottom: 20px;
        }

        form {
            margin-bottom: 30px;
            background: #1e293b;
            padding: 20px;
            border-radius: 10px;
        }

        input {
            padding: 10px;
            margin: 5px;
            border-radius: 6px;
            border: none;
        }

        button {
            padding: 10px 15px;
            background: #3b82f6;
            border: none;
            color: white;
            border-radius: 6px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #1e293b;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #334155;
            text-align: left;
        }

        th {
            background: #020617;
        }

        a {
            color: red;
            text-decoration: none;
        }
    </style>
</head>
<body>

<h2>📊 Data Siswa</h2>


<form method="POST">
    <input type="text" name="name" placeholder="Nama Siswa" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit" name="tambah">Tambah</button>
</form>


<table>
    <tr>
        <th>ID</th>
        <th>Nama</th>
        <th>Email</th>
        <th>Aksi</th>
    </tr>

    <?php foreach ($siswa as $s): ?>
    <tr>
        <td><?= $s['id'] ?></td>
        <td><?= htmlspecialchars($s['name']) ?></td>
        <td><?= htmlspecialchars($s['email']) ?></td>
        <td>
            <a href="?hapus=<?= $s['id'] ?>" onclick="return confirm('Hapus siswa ini?')">Hapus</a>
        </td>
    </tr>
    <?php endforeach; ?>

</table>

</body>
</html>