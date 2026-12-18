<?php
require 'config/db.php';
cekRole(['petugas', 'admin']);
$u = $_SESSION['user'];

$populer = $pdo->query("
    SELECT b.judul, b.penulis, b.kategori, COUNT(p.id_pinjam) AS total_dipinjam
    FROM buku b
    LEFT JOIN peminjaman p ON b.id_buku = p.id_buku
    GROUP BY b.id_buku
    ORDER BY total_dipinjam DESC, b.judul ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Buku Populer — harsanlara</title>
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
            <a href="riwayat.php">Riwayat</a>
            <a href="laporan.php" class="active">Laporan</a>
            <?php if ($u['role'] === 'admin'): ?>
                <a href="kelola_buku.php">Kelola Buku</a>
                <a href="kelola_user.php">Kelola User</a>
            <?php endif; ?>
            <a href="logout.php" class="btn-nav-outline">Logout</a>
        </div>
    </div>
</nav>
<div class="container page-pad">
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
            <div>
                <h2>Laporan Buku Populer</h2>
                <p class="subtitle" style="margin-bottom:0;">Diurutkan berdasarkan jumlah peminjaman terbanyak.</p>
            </div>
            <button onclick="window.print()" class="no-print">Cetak Laporan</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Peringkat</th><th>Judul Buku</th><th>Penulis</th><th>Kategori</th><th>Total Dipinjam</th></tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($populer as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= e($row['judul']) ?></strong></td>
                            <td><?= e($row['penulis']) ?></td>
                            <td><span class="cat-pill"><?= e($row['kategori']) ?></span></td>
                            <td><strong><?= $row['total_dipinjam'] ?> kali</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
