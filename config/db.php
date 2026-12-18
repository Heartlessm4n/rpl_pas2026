<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = '127.0.0.1';
$dbname = 'db_perpustakaan';
$user = 'root';
$pass = ''; // default Laragon kosong

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . htmlspecialchars($e->getMessage()));
}

function cekLogin() {
    if (!isset($_SESSION['user'])) {
        header("Location: login.php");
        exit;
    }
}

function cekRole(array $roles) {
    cekLogin();
    if (!in_array($_SESSION['user']['role'], $roles)) {
        http_response_code(403);
        die("<h3>403 - Akses Ditolak</h3><p>Anda tidak memiliki izin mengakses halaman ini. <a href='dashboard.php'>Kembali ke Dashboard</a></p>");
    }
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function coverClass($kategori) {
    $map = [
        'Fiksi' => 'cov-terracotta',
        'Sastra' => 'cov-forest',
        'Pengembangan Diri' => 'cov-amber',
        'Teknologi' => 'cov-slate',
        'Misteri' => 'cov-ink',
        'Finansial' => 'cov-sage',
        'Filsafat' => 'cov-plum',
        'Sejarah' => 'cov-umber',
    ];
    return $map[$kategori] ?? 'cov-ink';
}

// Auto-sync sampul dari folder assets/ diam-diam tanpa perlu buka link terpisah
function autoSyncCovers(PDO $pdo) {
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
    $baseDir = dirname(__DIR__);
    $stmt = $pdo->prepare("UPDATE buku SET cover_url = ? WHERE id_buku = ? AND (cover_url IS NULL OR cover_url = '')");
    foreach ($map as $id => $base) {
        foreach ($exts as $ext) {
            $rel = "assets/{$base}.{$ext}";
            if (file_exists($baseDir . '/' . $rel)) {
                $stmt->execute([$rel, $id]);
                break;
            }
        }
    }
}
?>
