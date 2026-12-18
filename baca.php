<?php
require 'config/db.php';
autoSyncCovers($pdo);
$u = $_SESSION['user'] ?? null;
$id = (int)($_GET['id'] ?? 0);
$msg = '';
$err = '';

// Fitur Peminjaman Mandiri untuk Anggota langsung dari halaman detail
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'pinjam_mandiri') {
    if (!$u) {
        header("Location: login.php");
        exit;
    }
    $pdo->beginTransaction();
    try {
        $stmtStok = $pdo->prepare("SELECT judul, stok_tersedia FROM buku WHERE id_buku = ? FOR UPDATE");
        $stmtStok->execute([$id]);
        $bk = $stmtStok->fetch();

        $stmtAktif = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_user = ? AND status = 'Dipinjam'");
        $stmtAktif->execute([$u['id_user']]);
        $jmlAktif = (int)$stmtAktif->fetchColumn();

        $stmtCekSama = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_user = ? AND id_buku = ? AND status = 'Dipinjam'");
        $stmtCekSama->execute([$u['id_user'], $id]);
        $sudahPinjam = (int)$stmtCekSama->fetchColumn();

        if (!$bk || $bk['stok_tersedia'] <= 0) {
            $pdo->rollBack();
            $err = 'Maaf, stok buku ini sedang habis.';
        } elseif ($sudahPinjam > 0) {
            $pdo->rollBack();
            $err = 'Kamu sedang meminjam buku ini. Cek di Dashboard atau Riwayat.';
        } elseif ($jmlAktif >= 3) {
            $pdo->rollBack();
            $err = 'Batas maksimal 3 buku aktif tercapai. Kembalikan salah satu buku terlebih dahulu.';
        } else {
            $tglPinjam = date('Y-m-d');
            $tglJatuhTempo = date('Y-m-d', strtotime('+7 days'));
            $pdo->prepare("INSERT INTO peminjaman (id_user, id_buku, tgl_pinjam, tgl_jatuh_tempo, status) VALUES (?, ?, ?, ?, 'Dipinjam')")
                ->execute([$u['id_user'], $id, $tglPinjam, $tglJatuhTempo]);
            $pdo->prepare("UPDATE buku SET stok_tersedia = stok_tersedia - 1 WHERE id_buku = ?")
                ->execute([$id]);
            $pdo->commit();
            $msg = "Berhasil meminjam '{$bk['judul']}'! Jatuh tempo: $tglJatuhTempo.";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $err = 'Terjadi kesalahan saat memproses peminjaman.';
    }
}

$stmt = $pdo->prepare("SELECT * FROM buku WHERE id_buku = ?");
$stmt->execute([$id]);
$b = $stmt->fetch();

if (!$b) {
    die("<h3>Buku tidak ditemukan.</h3><a href='katalog.php'>Kembali ke Katalog</a>");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($b['judul']) ?> — harsanlara</title>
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
                <a href="logout.php" class="btn-nav-outline">Logout</a>
            <?php else: ?>
                <a href="register.php">Daftar</a>
                <a href="login.php" class="btn-nav-outline">Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<div class="container reader-wrap">
    <?php if ($msg): ?><div class="alert alert-ok"><?= e($msg) ?> <a href="pembaca.php?id=<?= $b['id_buku'] ?>">Langsung Baca →</a></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>

    <div class="card">
        <div class="reader-head">
            <div class="reader-cover <?= coverClass($b['kategori']) ?>">
                <?php if (!empty($b['cover_url'])): ?>
                    <img src="<?= e($b['cover_url']) ?>" alt="<?= e($b['judul']) ?>">
                <?php else: ?>
                    <span class="mc-cat" style="font-size:10px;text-transform:uppercase;font-weight:700;opacity:0.85;"><?= e($b['kategori']) ?></span>
                    <span style="font-family:'Instrument Serif',Georgia,serif;font-size:18px;line-height:1.15;"><?= e($b['judul']) ?></span>
                <?php endif; ?>
            </div>
            <div style="flex:1; min-width:220px;">
                <span class="cat-pill" style="margin-bottom:8px;"><?= e($b['kategori']) ?></span>
                <h2 style="font-size:34px;"><?= e($b['judul']) ?></h2>
                <p class="subtitle" style="margin-bottom:12px;">Oleh <strong><?= e($b['penulis']) ?></strong></p>
                <p style="font-size:14px; margin-bottom:16px;">
                    Stok tersedia: <strong><?= $b['stok_tersedia'] ?> / <?= $b['stok_total'] ?></strong>
                    <?php if ($b['stok_tersedia'] > 0): ?>
                        <span class="badge badge-ok" style="margin-left:6px;">Tersedia untuk dipinjam</span>
                    <?php else: ?>
                        <span class="badge badge-err" style="margin-left:6px;">Stok Habis</span>
                    <?php endif; ?>
                </p>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <a href="katalog.php" class="btn btn-sm" style="background:rgba(255,255,255,0.75);color:var(--ink);border:1px solid var(--border-strong);">← Kembali</a>

                    <?php if ($u): ?>
                        <?php if ($b['stok_tersedia'] > 0): ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Pinjam buku ini selama 7 hari?');">
                                <input type="hidden" name="aksi" value="pinjam_mandiri">
                                <button type="submit" class="btn btn-sm btn-success">Pinjam Buku Ini</button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-sm btn-success">Login untuk Pinjam</a>
                    <?php endif; ?>

                    <a href="pembaca.php?id=<?= $b['id_buku'] ?>" class="btn btn-sm">Baca Selengkapnya →</a>

                    <button type="button" class="btn-sm" style="background:rgba(255,255,255,0.75);color:var(--ink);border:1px solid var(--border-strong);" onclick="navigator.clipboard.writeText(window.location.href).then(()=>alert('Link buku disalin!'))">Bagikan Link</button>
                </div>
            </div>
        </div>
        <hr style="border:none; border-top:1px solid var(--border); margin:20px 0;">
        <h3 style="font-size:15px; margin-bottom:10px;">Sinopsis</h3>
        <div class="reader-body">
            <p><?= nl2br(e($b['sinopsis'] ?: 'Belum ada sinopsis untuk buku ini.')) ?></p>
            <div style="margin-top:18px;">
                <a href="pembaca.php?id=<?= $b['id_buku'] ?>" class="btn">Buka Pembaca Digital & Baca Selengkapnya →</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
