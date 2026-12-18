<?php
require 'config/db.php';
cekRole(['admin']);
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'anggota';

    if ($nama && $username && strlen($password) >= 6) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (nama, username, password_hash, role) VALUES (?, ?, ?, ?)")
                ->execute([$nama, $username, $hash, $role]);
            $msg = 'Akun pengguna berhasil dibuat.';
        } catch (PDOException $e) {
            $err = 'Username sudah digunakan.';
        }
    } else {
        $err = 'Lengkapi semua kolom (password minimal 6 karakter).';
    }
}

$users = $pdo->query("SELECT id_user, nama, username, role, created_at FROM users ORDER BY id_user DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User — harsanlara</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
    <div class="nav-wrap">
        <a href="katalog.php" class="brand">harsa<span>n</span>lara</a>
        <div class="nav-links">
            <a href="katalog.php">Katalog</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="sirkulasi.php">Sirkulasi</a>
            <a href="kelola_buku.php">Kelola Buku</a>
            <a href="kelola_user.php" class="active">Kelola User</a>
            <a href="logout.php" class="btn-nav-outline">Logout</a>
        </div>
    </div>
</nav>
<div class="container page-pad">
    <?php if ($msg): ?><div class="alert alert-ok"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>
    <div class="card">
        <h2>Tambah Pengguna Baru</h2>
        <form method="POST">
            <input type="hidden" name="aksi" value="tambah">
            <label>Nama Lengkap</label><input type="text" name="nama" required>
            <label>Username</label><input type="text" name="username" required>
            <label>Password (min. 6 karakter)</label><input type="password" name="password" required>
            <label>Role</label>
            <select name="role">
                <option value="anggota">Anggota</option>
                <option value="petugas">Petugas</option>
                <option value="admin">Administrator</option>
            </select>
            <button type="submit">Simpan User</button>
        </form>
    </div>
    <div class="card">
        <h2>Daftar Pengguna</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Dibuat</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $usr): ?>
                        <tr>
                            <td><?= e($usr['nama']) ?></td>
                            <td><?= e($usr['username']) ?></td>
                            <td><span class="badge badge-warn"><?= strtoupper(e($usr['role'])) ?></span></td>
                            <td><?= e($usr['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
