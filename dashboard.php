<?php
require 'config/db.php';
cekLogin();
$u = $_SESSION['user'];

$totalBuku = $pdo->query("SELECT COALESCE(SUM(stok_total),0) FROM buku")->fetchColumn();
$bukuTersedia = $pdo->query("SELECT COALESCE(SUM(stok_tersedia),0) FROM buku")->fetchColumn();
$sedangDipinjam = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status='Dipinjam'")->fetchColumn();
$terlambat = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status='Dipinjam' AND CURDATE() > tgl_jatuh_tempo")->fetchColumn();

// Daftar pinjaman aktif milik user yang sedang login
$stmtMy = $pdo->prepare("
    SELECT p.*, b.judul, b.penulis, b.id_buku,
           DATEDIFF(CURDATE(), p.tgl_jatuh_tempo) AS hari_terlambat
    FROM peminjaman p
    JOIN buku b ON p.id_buku = b.id_buku
    WHERE p.id_user = ? AND p.status = 'Dipinjam'
    ORDER BY p.tgl_jatuh_tempo ASC
");
$stmtMy->execute([$u['id_user']]);
$pinjamanSaya = $stmtMy->fetchAll();

// Rekomendasi 4 buku tersedia
$rekomendasi = $pdo->query("
    SELECT id_buku, judul, penulis, kategori, cover_url, stok_tersedia, stok_total
    FROM buku
    WHERE stok_tersedia > 0
    ORDER BY id_buku ASC
    LIMIT 4
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — harsanlara</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
    <div class="nav-wrap">
        <a href="katalog.php" class="brand">harsa<span>n</span>lara</a>
        <div class="nav-links">
            <a href="katalog.php">Katalog</a>
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="riwayat.php">Riwayat</a>
            <?php if (in_array($u['role'], ['petugas', 'admin'])): ?>
                <a href="sirkulasi.php">Sirkulasi</a>
                <a href="laporan.php">Laporan</a>
            <?php endif; ?>
            <?php if ($u['role'] === 'admin'): ?>
                <a href="kelola_buku.php">Kelola Buku</a>
                <a href="kelola_user.php">Kelola User</a>
            <?php endif; ?>
            <a href="logout.php" class="btn-nav-outline">Logout (<?= e($u['role']) ?>)</a>
        </div>
    </div>
</nav>
<div class="container page-pad">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:12px; margin-bottom:18px;">
        <div>
            <h2 style="font-family:'Instrument Serif',Georgia,serif;font-size:36px;font-weight:400;">Halo, <?= e($u['nama']) ?></h2>
            <p class="subtitle" style="margin-bottom:0;">Anda login sebagai <strong><?= strtoupper(e($u['role'])) ?></strong>.</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="katalog.php" class="btn btn-sm">+ Pinjam Buku di Katalog</a>
            <a href="riwayat.php" class="btn btn-sm" style="background:rgba(255,255,255,0.75);color:var(--ink);border:1px solid var(--border-strong);">Lihat Riwayat</a>
        </div>
    </div>

    <?php if ($terlambat > 0): ?>
        <div class="alert alert-err">
            <strong>Peringatan Keterlambatan:</strong> Terdapat <strong><?= $terlambat ?></strong> peminjaman aktif yang melewati tanggal jatuh tempo. Cek menu <a href="riwayat.php">Riwayat</a>.
        </div>
    <?php endif; ?>

    <div class="grid">
        <div class="stat"><h3>Total Eksemplar</h3><div class="num"><?= $totalBuku ?></div></div>
        <div class="stat"><h3>Stok Tersedia</h3><div class="num" style="color:var(--ok-ink);"><?= $bukuTersedia ?></div></div>
        <div class="stat"><h3>Sedang Dipinjam</h3><div class="num" style="color:var(--accent);"><?= $sedangDipinjam ?></div></div>
        <div class="stat"><h3>Terlambat</h3><div class="num" style="color: <?= $terlambat > 0 ? '#b91c1c' : '#15803d' ?>;"><?= $terlambat ?></div></div>
    </div>

    <!-- Daftar Buku yang Sedang Dipinjam User -->
    <div class="card">
        <h2>Pinjaman Aktif Kamu</h2>
        <p class="subtitle">Maksimal 3 buku aktif. Klik judul buku untuk langsung membaca di pembaca digital.</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Judul Buku</th><th>Penulis</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if (!$pinjamanSaya): ?>
                        <tr><td colspan="6" style="text-align:center;color:var(--muted);">Kamu belum meminjam buku saat ini. <a href="katalog.php" style="color:var(--accent);font-weight:600;">Cari buku di Katalog</a>.</td></tr>
                    <?php else: foreach ($pinjamanSaya as $p): ?>
                        <tr>
                            <td><strong><?= e($p['judul']) ?></strong></td>
                            <td><?= e($p['penulis']) ?></td>
                            <td><?= e($p['tgl_pinjam']) ?></td>
                            <td><?= e($p['tgl_jatuh_tempo']) ?></td>
                            <td>
                                <?php if ($p['hari_terlambat'] > 0): ?>
                                    <span class="badge badge-err">Terlambat <?= $p['hari_terlambat'] ?> hari</span>
                                <?php else: ?>
                                    <span class="badge badge-warn">Dipinjam</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="pembaca.php?id=<?= $p['id_buku'] ?>" class="btn btn-sm">Baca</a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Rekomendasi Buku Populer -->
    <div class="section-head" style="margin-top:26px;">
        <h2>Rekomendasi untuk Dibaca</h2>
        <a href="katalog.php" style="font-size:13.5px; color:var(--accent); font-weight:600; text-decoration:none;">Lihat semua →</a>
    </div>
    <div class="book-grid">
        <?php foreach ($rekomendasi as $r): ?>
            <article class="book-card">
                <a href="baca.php?id=<?= $r['id_buku'] ?>" class="book-card-cover <?= coverClass($r['kategori']) ?>">
                    <?php if (!empty($r['cover_url'])): ?>
                        <img src="<?= e($r['cover_url']) ?>" alt="<?= e($r['judul']) ?>">
                    <?php else: ?>
                        <span class="cov-top"><?= e($r['kategori']) ?></span>
                        <span class="cov-title"><?= e($r['judul']) ?></span>
                    <?php endif; ?>
                </a>
                <div class="book-card-body">
                    <h3><?= e($r['judul']) ?></h3>
                    <p class="author"><?= e($r['penulis']) ?></p>
                    <div class="book-card-actions">
                        <a href="pembaca.php?id=<?= $r['id_buku'] ?>" class="btn-card btn-card-read">Baca Sekarang</a>
                        <a href="baca.php?id=<?= $r['id_buku'] ?>" class="btn-card btn-card-share">Detail</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</div>
</body>
</html>
