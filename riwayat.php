<?php
require 'config/db.php';
cekLogin();
$u = $_SESSION['user'];

if ($u['role'] === 'anggota') {
    $stmt = $pdo->prepare("
        SELECT p.*, u.nama AS peminjam, b.judul,
               DATEDIFF(CURDATE(), p.tgl_jatuh_tempo) AS hari_terlambat
        FROM peminjaman p
        JOIN users u ON p.id_user = u.id_user
        JOIN buku b ON p.id_buku = b.id_buku
        WHERE p.id_user = ?
        ORDER BY p.id_pinjam DESC
    ");
    $stmt->execute([$u['id_user']]);
} else {
    $stmt = $pdo->query("
        SELECT p.*, u.nama AS peminjam, b.judul,
               DATEDIFF(CURDATE(), p.tgl_jatuh_tempo) AS hari_terlambat
        FROM peminjaman p
        JOIN users u ON p.id_user = u.id_user
        JOIN buku b ON p.id_buku = b.id_buku
        ORDER BY p.id_pinjam DESC
    ");
}
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat — harsanlara</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
    <div class="nav-wrap">
        <a href="katalog.php" class="brand">harsa<span>n</span>lara</a>
        <div class="nav-links">
            <a href="katalog.php">Katalog</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="riwayat.php" class="active">Riwayat</a>
            <?php if (in_array($u['role'], ['petugas', 'admin'])): ?>
                <a href="sirkulasi.php">Sirkulasi</a>
                <a href="laporan.php">Laporan</a>
            <?php endif; ?>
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
        <h2>Riwayat Peminjaman & Pengembalian</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Peminjam</th><th>Judul Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Tgl Kembali</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= e($r['peminjam']) ?></td>
                            <td><?= e($r['judul']) ?></td>
                            <td><?= e($r['tgl_pinjam']) ?></td>
                            <td><?= e($r['tgl_jatuh_tempo']) ?></td>
                            <td><?= $r['tgl_kembali'] ? e($r['tgl_kembali']) : '-' ?></td>
                            <td>
                                <?php if ($r['status'] === 'Dikembalikan'): ?>
                                    <span class="badge badge-ok">Dikembalikan</span>
                                <?php elseif ($r['hari_terlambat'] > 0): ?>
                                    <span class="badge badge-err">Terlambat <?= $r['hari_terlambat'] ?> hari</span>
                                <?php else: ?>
                                    <span class="badge badge-warn">Dipinjam</span>
                                <?php endif; ?>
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
