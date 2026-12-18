<?php
require 'config/db.php';
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if ($nama === '' || $username === '' || $password === '') {
        $err = 'Semua kolom wajib diisi.';
    } elseif (strlen($password) < 6) {
        $err = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $err = 'Konfirmasi password tidak cocok.';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (nama, username, password_hash, role) VALUES (?, ?, ?, 'anggota')")
                ->execute([$nama, $username, $hash]);
            $msg = 'Pendaftaran berhasil! Silakan login dengan akun barumu.';
        } catch (PDOException $e) {
            $err = 'Username sudah digunakan, coba username lain.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — harsanlara</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="card login-box">
            <h2>harsa<span>n</span>lara</h2>
            <p class="subtitle">Daftar akun anggota untuk meminjam dan membaca buku.</p>
            <?php if ($msg): ?>
                <div class="alert alert-ok"><?= e($msg) ?> <a href="login.php">Login sekarang</a></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="alert alert-err"><?= e($err) ?></div>
            <?php endif; ?>
            <form method="POST">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" required placeholder="Nama lengkap kamu">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Tanpa spasi, contoh: rian_k">
                <label>Password (min. 6 karakter)</label>
                <input type="password" name="password" required>
                <label>Konfirmasi Password</label>
                <input type="password" name="konfirmasi" required>
                <button type="submit" style="width:100%;">Daftar Akun</button>
            </form>
            <p style="margin-top:16px; font-size:13px; text-align:center;">
                Sudah punya akun? <a href="login.php">Login di sini</a>
            </p>
        </div>
    </div>
</body>
</html>
