<?php
require 'config/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user'] = [
                'id_user' => $user['id_user'],
                'nama' => $user['nama'],
                'username' => $user['username'],
                'role' => $user['role']
            ];
            header("Location: dashboard.php");
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — harsanlara</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="card login-box">
            <h2>harsa<span>n</span>lara</h2>
            <p class="subtitle">Masuk untuk meminjam buku, membaca online, dan melihat riwayat.</p>
            <?php if ($error): ?>
                <div class="alert alert-err"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Contoh: petugas / siti">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Password default: password">
                <button type="submit" style="width:100%;">Masuk</button>
            </form>
            <p style="margin-top:16px; font-size:13px; text-align:center;">
                Belum punya akun? <a href="register.php">Daftar sekarang</a><br>
                <a href="katalog.php" style="color:var(--muted); display:inline-block; margin-top:8px;">Kembali ke Katalog</a>
            </p>
        </div>
    </div>
</body>
</html>
