<?php
require 'config/db.php';
autoSyncCovers($pdo);
$id = (int)($_GET['id'] ?? 0);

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
    <title>Membaca: <?= e($b['judul']) ?> — harsanlara</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body.theme-sepia { background: #f4ecd8 !important; color: #3d3122 !important; }
        body.theme-dark  { background: #16181d !important; color: #e5e7eb !important; }
        body.theme-dark .reader-paper { background: #1f232b !important; color: #e5e7eb !important; border-color: rgba(255,255,255,0.12) !important; }
        body.theme-sepia .reader-paper { background: #fbf5e6 !important; color: #3d3122 !important; border-color: rgba(61,49,34,0.14) !important; }
        .reader-toolbar {
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;
            background: rgba(255,255,255,0.72); backdrop-filter: blur(18px);
            border: 1px solid var(--glass-border); border-radius: 999px;
            padding: 10px 20px; margin: 18px auto; max-width: 820px; box-shadow: var(--shadow-glass);
        }
        .reader-paper {
            max-width: 820px; margin: 0 auto 48px; padding: 48px 54px;
            background: rgba(255,255,255,0.9); border: 1px solid var(--glass-border);
            border-radius: 24px; box-shadow: var(--shadow-glass);
            font-size: 18px; line-height: 1.9;
        }
        .reader-paper h1 { font-family: 'Instrument Serif', Georgia, serif; font-size: 40px; font-weight: 400; margin-bottom: 6px; }
        .reader-paper h3 { font-family: 'Instrument Serif', Georgia, serif; font-size: 26px; margin: 28px 0 12px; color: var(--accent); }
        .reader-paper p { margin-bottom: 18px; text-align: justify; }
        .tool-btn {
            padding: 6px 12px; font-size: 12.5px; border-radius: 999px;
            background: rgba(255,255,255,0.85); color: var(--ink);
            border: 1px solid var(--border-strong); cursor: pointer; font-weight: 600;
        }
        .tool-btn:hover { border-color: var(--accent); color: var(--accent); }
        @media (max-width: 640px) { .reader-paper { padding: 28px 22px; } }
    </style>
</head>
<body>
<div class="container" style="padding-top:10px;">
    <div class="reader-toolbar">
        <a href="baca.php?id=<?= $b['id_buku'] ?>" class="tool-btn" style="text-decoration:none;">← Kembali ke Detail</a>
        <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
            <button type="button" class="tool-btn" onclick="ubahFont(-2)">A-</button>
            <button type="button" class="tool-btn" onclick="ubahFont(2)">A+</button>
            <button type="button" class="tool-btn" onclick="setTema('')">Terang</button>
            <button type="button" class="tool-btn" onclick="setTema('theme-sepia')">Sepia</button>
            <button type="button" class="tool-btn" onclick="setTema('theme-dark')">Gelap</button>
        </div>
    </div>

    <article class="reader-paper" id="paper">
        <span class="cat-pill" style="margin-bottom:12px;"><?= e($b['kategori']) ?></span>
        <h1><?= e($b['judul']) ?></h1>
        <p style="font-size:15px; opacity:0.75; margin-bottom:28px;">Oleh <strong><?= e($b['penulis']) ?></strong> &nbsp;·&nbsp; Mode Baca Digital <strong>harsanlara</strong></p>
        <hr style="border:none; border-top:1px solid rgba(0,0,0,0.1); margin-bottom:26px;">

        <h3>Prolog & Ringkasan Pembuka</h3>
        <p><?= nl2br(e($b['sinopsis'] ?: 'Ringkasan cerita sedang disiapkan oleh tim perpustakaan komunitas.')) ?></p>

        <h3>Bab 1 — Awal Perjalanan</h3>
        <p>Di sudut kota yang tenang, setiap halaman buku selalu menyimpan pintu menuju dunia yang baru. Ketika pembaca mulai menelusuri kisah dalam <em><?= e($b['judul']) ?></em>, karya <strong><?= e($b['penulis']) ?></strong>, setiap kalimat terasa mengajak kita berhenti sejenak dari riuhnya rutinitas untuk merenungkan makna di balik perjalanan tokoh-tokohnya.</p>
        <p>Tema yang diangkat dalam kategori <strong><?= e($b['kategori']) ?></strong> ini beresonansi kuat dengan pengalaman sehari-hari: tentang harapan, keberanian mengambil keputusan, dan bagaimana hal-hal kecil yang dilakukan secara konsisten mampu mengubah arah hidup seseorang.</p>
        <p>Seiring bergulirnya halaman demi halaman, pembaca diajak menyaksikan dinamika konflik yang manusiawi serta pelajaran berharga yang dapat langsung dipetik. Itulah sebabnya buku ini menjadi salah satu koleksi favorit di perpustakaan komunitas <strong>harsanlara</strong>.</p>

        <div style="margin-top:36px; padding:18px 22px; border-radius:16px; background:var(--accent-soft); border:1px solid var(--accent-border); font-size:14px; line-height:1.6;">
            <strong>Catatan Hak Cipta (Demo Proyek PAS RPL):</strong> Demi menghormati hak cipta penulis dan penerbit, mode baca digital ini menampilkan prolog dan cuplikan bab pembuka. Untuk membaca versi lengkap, silakan pinjam buku fisiknya melalui tombol <strong>Pinjam Buku Ini</strong> di halaman detail.
        </div>

        <div style="margin-top:26px; display:flex; gap:10px; flex-wrap:wrap;">
            <a href="baca.php?id=<?= $b['id_buku'] ?>" class="btn">← Kembali ke Detail & Pinjam</a>
            <a href="katalog.php" class="btn" style="background:rgba(255,255,255,0.8);color:var(--ink);border:1px solid var(--border-strong);">Jelajahi Katalog Lain</a>
        </div>
    </article>
</div>

<script>
let fontSize = 18;
function ubahFont(delta) {
    fontSize = Math.min(28, Math.max(14, fontSize + delta));
    document.getElementById('paper').style.fontSize = fontSize + 'px';
}
function setTema(cls) {
    document.body.className = cls;
}
</script>
</body>
</html>
