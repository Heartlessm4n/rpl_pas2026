<?php
require 'config/db.php';
cekRole(['petugas', 'admin']);
$u = $_SESSION['user'];
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'pinjam') {
    $id_user = (int)($_POST['id_user'] ?? 0);
    $id_buku = (int)($_POST['id_buku'] ?? 0);
    $lama_hari = (int)($_POST['lama_hari'] ?? 7);

    if ($id_user <= 0 || $id_buku <= 0 || $lama_hari <= 0) {
        $err = 'Input tidak valid. Pilih anggota, buku, dan lama pinjam dengan benar.';
    } else {
        $pdo->beginTransaction();
        try {
            $stmtStok = $pdo->prepare("SELECT judul, stok_tersedia FROM buku WHERE id_buku = ? FOR UPDATE");
            $stmtStok->execute([$id_buku]);
            $buku = $stmtStok->fetch();

            $stmtAktif = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_user = ? AND status = 'Dipinjam'");
            $stmtAktif->execute([$id_user]);
            $jmlAktif = (int)$stmtAktif->fetchColumn();

            if (!$buku || $buku['stok_tersedia'] <= 0) {
                $pdo->rollBack();
                $err = 'Transaksi ditolak: Stok buku sedang habis (0).';
            } elseif ($jmlAktif >= 3) {
                $pdo->rollBack();
                $err = 'Transaksi ditolak: Anggota sudah mencapai batas maksimal 3 buku aktif.';
            } else {
                $tglPinjam = date('Y-m-d');
                $tglJatuhTempo = date('Y-m-d', strtotime("+$lama_hari days"));

                $pdo->prepare("INSERT INTO peminjaman (id_user, id_buku, tgl_pinjam, tgl_jatuh_tempo, status) VALUES (?, ?, ?, ?, 'Dipinjam')")
                    ->execute([$id_user, $id_buku, $tglPinjam, $tglJatuhTempo]);
                $pdo->prepare("UPDATE buku SET stok_tersedia = stok_tersedia - 1 WHERE id_buku = ?")
                    ->execute([$id_buku]);

                $pdo->commit();
                $msg = "Peminjaman buku '{$buku['judul']}' berhasil dicatat. Jatuh tempo: $tglJatuhTempo.";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $err = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'kembali') {
    $id_pinjam = (int)($_POST['id_pinjam'] ?? 0);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT id_buku, status FROM peminjaman WHERE id_pinjam = ? FOR UPDATE");
        $stmt->execute([$id_pinjam]);
        $trx = $stmt->fetch();

        if ($trx && $trx['status'] === 'Dipinjam') {
            $pdo->prepare("UPDATE peminjaman SET status = 'Dikembalikan', tgl_kembali = CURDATE() WHERE id_pinjam = ?")
                ->execute([$id_pinjam]);
            $pdo->prepare("UPDATE buku SET stok_tersedia = stok_tersedia + 1 WHERE id_buku = ?")
                ->execute([$trx['id_buku']]);
            $pdo->commit();
            $msg = 'Pengembalian berhasil diproses dan stok buku telah bertambah 1.';
        } else {
            $pdo->rollBack();
            $err = 'Transaksi tidak ditemukan atau sudah dikembalikan.';
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $err = 'Gagal memproses pengembalian.';
    }
}

$anggotaList = $pdo->query("SELECT id_user, nama FROM users WHERE role = 'anggota' ORDER BY nama")->fetchAll();
$bukuList = $pdo->query("SELECT id_buku, judul, stok_tersedia FROM buku ORDER BY judul")->fetchAll();
$aktifList = $pdo->query("
    SELECT p.*, u.nama AS peminjam, b.judul,
           DATEDIFF(CURDATE(), p.tgl_jatuh_tempo) AS hari_terlambat
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN buku b ON p.id_buku = b.id_buku
    WHERE p.status = 'Dipinjam'
    ORDER BY p.tgl_jatuh_tempo ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sirkulasi — harsanlara</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
    <div class="nav-wrap">
        <a href="katalog.php" class="brand">harsa<span>n</span>lara</a>
        <div class="nav-links">
            <a href="katalog.php">Katalog</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="sirkulasi.php" class="active">Sirkulasi</a>
            <a href="riwayat.php">Riwayat</a>
            <a href="laporan.php">Laporan</a>
            <?php if ($u['role'] === 'admin'): ?>
                <a href="kelola_buku.php">Kelola Buku</a>
                <a href="kelola_user.php">Kelola User</a>
            <?php endif; ?>
            <a href="logout.php" class="btn-nav-outline">Logout</a>
        </div>
    </div>
</nav>
<div class="container page-pad">
    <?php if ($msg): ?><div class="alert alert-ok"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>

    <div class="card">
        <h2>Catat Peminjaman Baru</h2>
        <p class="subtitle">Validasi otomatis: stok harus &gt; 0 dan maksimal 3 buku aktif per anggota.</p>
        <form method="POST">
            <input type="hidden" name="aksi" value="pinjam">
            <label>Pilih Anggota</label>
            <select name="id_user" required>
                <option value="">-- Pilih Anggota --</option>
                <?php foreach ($anggotaList as $a): ?>
                    <option value="<?= $a['id_user'] ?>"><?= e($a['nama']) ?></option>
                <?php endforeach; ?>
            </select>

            <label>Pilih Buku</label>
            <select name="id_buku" required>
                <option value="">-- Pilih Buku --</option>
                <?php foreach ($bukuList as $b): ?>
                    <option value="<?= $b['id_buku'] ?>"><?= e($b['judul']) ?> (Stok: <?= $b['stok_tersedia'] ?>)</option>
                <?php endforeach; ?>
            </select>

            <label>Lama Peminjaman (Hari)</label>
            <input type="number" name="lama_hari" value="7" min="1" max="14" required>
            <button type="submit">Simpan Peminjaman</button>
        </form>
    </div>

    <div class="card">
        <h2>Daftar Peminjaman Aktif</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Peminjam</th><th>Judul Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if (!$aktifList): ?>
                        <tr><td colspan="6" style="text-align:center;color:var(--muted);">Tidak ada peminjaman aktif.</td></tr>
                    <?php else: foreach ($aktifList as $r): ?>
                        <tr>
                            <td><?= e($r['peminjam']) ?></td>
                            <td><?= e($r['judul']) ?></td>
                            <td><?= e($r['tgl_pinjam']) ?></td>
                            <td><?= e($r['tgl_jatuh_tempo']) ?></td>
                            <td>
                                <?php if ($r['hari_terlambat'] > 0): ?>
                                    <span class="badge badge-err">Terlambat <?= $r['hari_terlambat'] ?> hari</span>
                                <?php else: ?>
                                    <span class="badge badge-warn">Dipinjam</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Proses pengembalian buku ini?');">
                                    <input type="hidden" name="aksi" value="kembali">
                                    <input type="hidden" name="id_pinjam" value="<?= $r['id_pinjam'] ?>">
                                    <button type="submit" class="btn-sm btn-success">Kembalikan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
