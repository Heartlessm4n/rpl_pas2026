<?php
require 'config/db.php';
autoSyncCovers($pdo); // Otomatis sambungkan gambar di folder assets/ tanpa perlu link terpisah

$q = trim($_GET['q'] ?? '');
$kat = trim($_GET['kategori'] ?? '');
$sort = $_GET['sort'] ?? 'judul';

$totalJudul = (int)$pdo->query("SELECT COUNT(*) FROM buku")->fetchColumn();
$totalEksemplar = (int)$pdo->query("SELECT COALESCE(SUM(stok_total),0) FROM buku")->fetchColumn();
$totalTersedia = (int)$pdo->query("SELECT COALESCE(SUM(stok_tersedia),0) FROM buku")->fetchColumn();
$totalDipinjam = (int)$pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status='Dipinjam'")->fetchColumn();
$totalKategori = (int)$pdo->query("SELECT COUNT(DISTINCT kategori) FROM buku")->fetchColumn();

$kategoriStats = $pdo->query("
    SELECT kategori, COUNT(*) AS jml
    FROM buku
    GROUP BY kategori
    ORDER BY kategori ASC
")->fetchAll();

$sql = "SELECT * FROM buku WHERE 1=1";
$params = [];
if ($q !== '') {
    $sql .= " AND (judul LIKE ? OR penulis LIKE ? OR kategori LIKE ?)";
    $like = "%$q%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($kat !== '') {
    $sql .= " AND kategori = ?";
    $params[] = $kat;
}
$sql .= ($sort === 'terbaru') ? " ORDER BY id_buku DESC" : " ORDER BY judul ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bukuList = $stmt->fetchAll();

// 8 buku untuk kolase Hero kanan atas (dengan id_buku & cover_url agar bisa diklik!)
$collageBooks = $pdo->query("SELECT id_buku, judul, kategori, cover_url FROM buku ORDER BY id_buku ASC LIMIT 8")->fetchAll();
$u = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>harsanlara — Katalog Perpustakaan Komunitas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
    <div class="nav-wrap">
        <a href="katalog.php" class="brand">harsa<span>n</span>lara</a>
        <div class="nav-links">
            <a href="katalog.php" class="active">Katalog</a>
            <?php if ($u): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="riwayat.php">Riwayat</a>
                <?php if (in_array($u['role'], ['petugas', 'admin'])): ?>
                    <a href="sirkulasi.php">Sirkulasi</a>
                    <a href="laporan.php">Laporan</a>
                <?php endif; ?>
                <?php if ($u['role'] === 'admin'): ?>
                    <a href="kelola_buku.php">Kelola Buku</a>
                    <a href="kelola_user.php">Kelola User</a>
                <?php endif; ?>
                <a href="logout.php" class="btn-nav-outline">Logout</a>
            <?php else: ?>
                <a href="register.php">Daftar</a>
                <a href="login.php" class="btn-nav-outline">Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<section class="hero-wrap">
    <div class="hero">
        <div>
            <div class="hero-badge">Katalog Digital</div>
            <h1>Temukan buku favoritmu, <em>tanpa antri.</em></h1>
            <p class="hero-desc">
                Koleksi <strong><?= $totalJudul ?></strong> judul buku pilihan (<strong><?= $totalEksemplar ?></strong> eksemplar). Klik sampul mana saja untuk membuka detail, baca cuplikan, bagikan, atau pinjam.
            </p>
            <div class="hero-stats">
                <div class="hero-stat"><div class="label">Total Judul</div><div class="value"><?= $totalJudul ?></div></div>
                <div class="hero-stat"><div class="label">Eksemplar</div><div class="value accent"><?= $totalEksemplar ?></div></div>
                <div class="hero-stat"><div class="label">Dipinjam</div><div class="value accent"><?= $totalDipinjam ?></div></div>
                <div class="hero-stat"><div class="label">Tersedia</div><div class="value ok"><?= $totalTersedia ?></div></div>
                <div class="hero-stat"><div class="label">Kategori</div><div class="value"><?= $totalKategori ?></div></div>
            </div>
        </div>
        <div class="hero-collage">
            <?php foreach ($collageBooks as $cb): ?>
                <a href="baca.php?id=<?= $cb['id_buku'] ?>" class="mini-cover <?= coverClass($cb['kategori']) ?>" title="Lihat detail <?= e($cb['judul']) ?>">
                    <?php if (!empty($cb['cover_url'])): ?>
                        <img src="<?= e($cb['cover_url']) ?>" alt="<?= e($cb['judul']) ?>">
                    <?php else: ?>
                        <span class="mc-cat"><?= e($cb['kategori']) ?></span>
                        <span class="mc-title"><?= e($cb['judul']) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<div class="container">
    <form method="GET" class="search-capsule">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, atau kategori...">
        <?php if ($kat !== ''): ?><input type="hidden" name="kategori" value="<?= e($kat) ?>"><?php endif; ?>
        <select name="sort" onchange="this.form.submit()">
            <option value="judul" <?= $sort === 'judul' ? 'selected' : '' ?>>Judul A–Z</option>
            <option value="terbaru" <?= $sort === 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
        </select>
        <button type="submit">Cari</button>
    </form>

    <div class="pill-row">
        <a href="katalog.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>" class="cat-filter-pill <?= $kat === '' ? 'active' : '' ?>">
            Semua <span class="count"><?= $totalJudul ?></span>
        </a>
        <?php foreach ($kategoriStats as $ks): ?>
            <a href="katalog.php?kategori=<?= urlencode($ks['kategori']) ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>"
               class="cat-filter-pill <?= $kat === $ks['kategori'] ? 'active' : '' ?>">
                <?= e($ks['kategori']) ?> <span class="count"><?= $ks['jml'] ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="section-head">
        <h2>Koleksi <?= $kat !== '' ? e($kat) : 'Pilihan' ?></h2>
        <div class="meta">Menampilkan <strong><?= count($bukuList) ?></strong> judul</div>
    </div>

    <?php if (!$bukuList): ?>
        <div class="card" style="text-align:center; padding:42px; color:var(--muted);">
            Buku tidak ditemukan. Coba kata kunci atau kategori lain.
        </div>
    <?php else: ?>
        <div class="book-grid">
            <?php foreach ($bukuList as $b): ?>
                <article class="book-card">
                    <a href="baca.php?id=<?= $b['id_buku'] ?>" class="book-card-cover <?= coverClass($b['kategori']) ?>" title="Lihat detail <?= e($b['judul']) ?>">
                        <?php if (!empty($b['cover_url'])): ?>
                            <img src="<?= e($b['cover_url']) ?>" alt="<?= e($b['judul']) ?>">
                        <?php else: ?>
                            <span class="cov-top"><?= e($b['kategori']) ?></span>
                            <span class="cov-title"><?= e($b['judul']) ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="book-card-body">
                        <h3><?= e($b['judul']) ?></h3>
                        <p class="author"><?= e($b['penulis']) ?></p>
                        <div class="book-card-foot">
                            <span style="color:var(--muted);">Stok <?= $b['stok_tersedia'] ?>/<?= $b['stok_total'] ?></span>
                            <?php if ($b['stok_tersedia'] > 0): ?>
                                <span class="badge badge-ok">Tersedia</span>
                            <?php else: ?>
                                <span class="badge badge-err">Habis</span>
                            <?php endif; ?>
                        </div>
                        <div class="book-card-actions">
                            <a href="baca.php?id=<?= $b['id_buku'] ?>" class="btn-card btn-card-read">Baca / Detail</a>
                            <button type="button" class="btn-card btn-card-share" onclick="shareBuku('<?= e(addslashes($b['judul'])) ?>', <?= $b['id_buku'] ?>)">Share</button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Strip Fitur Biar Tidak Sepi -->
    <div class="info-strip">
        <div class="info-glass">
            <div class="ig-num">01</div>
            <h3>Pinjam Tanpa Ribet</h3>
            <p>Daftar akun anggota dalam hitungan detik, cek stok langsung, dan pantau jatuh tempo di dashboard.</p>
        </div>
        <div class="info-glass">
            <div class="ig-num">02</div>
            <h3>Baca & Bagikan Cepat</h3>
            <p>Nikmati sinopsis serta cuplikan bacaan secara online dan bagikan rekomendasi buku favorit ke teman.</p>
        </div>
        <div class="info-glass">
            <div class="ig-num">03</div>
            <h3>Transparan & Real-Time</h3>
            <p>Status buku tersedia, habis, atau sedang dipinjam diperbarui otomatis oleh sistem sirkulasi.</p>
        </div>
    </div>
</div>

<footer class="site-footer">
    <div class="footer-glass">
        <div><a href="katalog.php" class="brand" style="font-size:21px;">harsa<span>n</span>lara</a> &nbsp;·&nbsp; &copy; 2026</div>
        <div>Ruang Baca &amp; Sirkulasi Komunitas</div>
    </div>
</footer>

<script>
function shareBuku(judul, idBuku) {
    const url = window.location.origin + window.location.pathname.replace('katalog.php', 'baca.php') + '?id=' + idBuku;
    if (navigator.share) {
        navigator.share({ title: judul + ' — harsanlara', text: 'Cek buku "' + judul + '" di harsanlara!', url: url });
    } else if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => {
            alert('Link buku "' + judul + '" berhasil disalin!');
        });
    } else {
        prompt('Salin link buku ini:', url);
    }
}
</script>
</body>
</html>
