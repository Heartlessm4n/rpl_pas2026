<?php
require 'config/db.php';

$map = [
    1  => 'laskar',
    2  => 'bumi',
    3  => 'teras',
    4  => '9786020633176_.Atomic_Habit',
    5  => 'clean code',
    6  => '5 menara',
    7  => 'laut',
    8  => 'cantik',
    9  => 'mi ayam',
    10 => '3726',
    11 => 'toko',
    12 => 'home loan',
    13 => 'money',
    14 => 'bodo',
    15 => 'sopi',
    16 => 'sapiens',
    17 => 'not like',
];

$exts = ['jpg', 'jpeg', 'png', 'webp'];
$berhasil = 0;

foreach ($map as $id => $base) {
    $found = null;
    foreach ($exts as $ext) {
        $rel = "assets/{$base}.{$ext}";
        if (file_exists(__DIR__ . '/' . $rel)) {
            $found = $rel;
            break;
        }
    }
    if ($found) {
        $pdo->prepare("UPDATE buku SET cover_url = ? WHERE id_buku = ?")
            ->execute([$found, $id]);
        echo "✅ ID $id terhubung ke: <b>" . htmlspecialchars($found) . "</b><br>";
        $berhasil++;
    } else {
        echo "⚠️ ID $id (<i>" . htmlspecialchars($base) . "</i>) tidak ditemukan di folder assets/<br>";
    }
}
echo "<hr><b>Selesai! $berhasil / 17 sampul berhasil terpasang.</b><br>";
echo "<a href='katalog.php'>Buka Katalog harsanlara</a>";
?>
