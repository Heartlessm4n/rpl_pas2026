<?php
require 'config/db.php';
cekRole(['admin']);
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {
    $judul = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $cover_url = trim($_POST['cover_url'] ?? '') ?: null;
    $sinopsis = trim($_POST['sinopsis'] ?? '') ?: null;
    $stok = (int)($_POST['stok'] ?? 1);
    if ($judul && $penulis && $kategori && $stok >= 0) {
        $pdo->prepare("INSERT INTO buku (judul, penulis, kategori, cover_url, sinopsis, stok_total, stok_tersedia) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$judul, $penulis, $kategori, $cover_url, $sinopsis, $stok, $stok]);
        $msg = 'Buku baru berhasil ditambahkan.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $pdo->prepare("DELETE FROM buku WHERE id_buku = ?")->execute([(int)$_POST['id_buku']]);
    $msg = 'Data buku berhasil dihapus.';
}

$bukuList = $pdo->query("SELECT * FROM buku ORDER BY id_buku DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Buku — harsanlara</title>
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
            <a href="kelola_buku.php" class="active">Kelola Buku</a>
            <a href="kelola_user.php">Kelola User</a>
            <a href="logout.php" class="btn-nav-outline">Logout</a>
        </div>
    </div>
</nav>
<div class="container page-pad">
    <?php if ($msg): ?><div class="alert alert-ok"><?= e($msg) ?></div><?php endif; ?>
    <div class="card">
        <h2>Tambah Koleksi Buku</h2>
        <form method="POST">
            <input type="hidden" name="aksi" value="tambah">
            <label>Judul</label><input type="text" name="judul" required>
            <label>Penulis</label><input type="text" name="penulis" required>
            <label>Kategori</label><input type="text" name="kategori" required placeholder="Fiksi / Sastra / Pengembangan Diri / dll">
            <label>URL / Path Cover Buku (Opsional)</label><input type="text" name="cover_url" placeholder="Contoh: assets/laskar.jpg">
            <label>Sinopsis / Cuplikan (Opsional)</label><textarea name="sinopsis" rows="3" placeholder="Ringkasan singkat buku..."></textarea>
            <label>Jumlah Stok</label><input type="number" name="stok" min="1" value="1" required>
            <button type="submit">Tambah Buku</button>
        </form>
    </div>
    <div class="card">
        <h2>Daftar Buku (<?= count($bukuList) ?> judul)</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Judul</th><th>Penulis</th><th>Kategori</th><th>Stok</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($bukuList as $b): ?>
                        <tr>
                            <td><?= e($b['judul']) ?></td>
                            <td><?= e($b['penulis']) ?></td>
                            <td><span class="cat-pill"><?= e($b['kategori']) ?></span></td>
                            <td><?= $b['stok_tersedia'] ?>/<?= $b['stok_total'] ?></td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Hapus buku ini?');">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_buku" value="<?= $b['id_buku'] ?>">
                                    <button type="submit" class="btn-sm btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
