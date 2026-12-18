CREATE DATABASE IF NOT EXISTS db_perpustakaan;
USE db_perpustakaan;

CREATE TABLE IF NOT EXISTS users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'petugas', 'anggota') NOT NULL DEFAULT 'anggota',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS buku (
    id_buku INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    cover_url VARCHAR(255) DEFAULT NULL,
    sinopsis TEXT DEFAULT NULL,
    stok_total INT NOT NULL DEFAULT 1,
    stok_tersedia INT NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS peminjaman (
    id_pinjam INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_buku INT NOT NULL,
    tgl_pinjam DATE NOT NULL,
    tgl_jatuh_tempo DATE NOT NULL,
    tgl_kembali DATE DEFAULT NULL,
    status ENUM('Dipinjam', 'Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_buku) REFERENCES buku(id_buku) ON DELETE CASCADE
);

-- Password default untuk semua akun uji: "password"
INSERT INTO users (nama, username, password_hash, role) VALUES
('Administrator Utama', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Budi Santoso (Petugas)', 'petugas', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'petugas'),
('Siti Rahma (Anggota)', 'siti', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'anggota'),
('Andi Wijaya (Anggota)', 'andi', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'anggota');

-- 17 judul buku pilihan
INSERT INTO buku (judul, penulis, kategori, sinopsis, stok_total, stok_tersedia) VALUES
('Laskar Pelangi', 'Andrea Hirata', 'Fiksi', 'Kisah sepuluh anak Belitung yang berjuang mempertahankan sekolah mereka dengan semangat dan persahabatan.', 5, 4),
('Bumi Manusia', 'Pramoedya Ananta Toer', 'Sastra', 'Perjalanan Minke di era kolonial Hindia Belanda yang membuka matanya tentang cinta, keadilan, dan kebebasan.', 3, 2),
('Filosofi Teras', 'Henry Manampiring', 'Pengembangan Diri', 'Panduan praktis filsafat Stoa untuk menghadapi emosi negatif dan menjaga ketenangan mental di era modern.', 4, 4),
('Atomic Habits', 'James Clear', 'Pengembangan Diri', 'Metode membangun kebiasaan baik dan menghentikan kebiasaan buruk melalui perubahan kecil yang konsisten.', 3, 2),
('Clean Code', 'Robert C. Martin', 'Teknologi', 'Prinsip dan praktik terbaik menulis kode program yang bersih, mudah dibaca, dan mudah dirawat.', 2, 0),
('Negeri 5 Menara', 'Ahmad Fuadi', 'Fiksi', 'Cerita Alif dan lima sahabatnya di pondok pesantren yang memegang teguh mantra Man Jadda Wajada.', 3, 3),
('Laut Bercerita', 'Leila S. Chudori', 'Fiksi', 'Novel tentang persahabatan, perjuangan aktivis mahasiswa tahun 1998, dan kehilangan yang membekas.', 6, 4),
('Cantik Itu Luka', 'Eka Kurniawan', 'Sastra', 'Kisah magis-realis Dewi Ayu dan keluarganya yang terjalin dengan sejarah panjang Indonesia.', 3, 2),
('Seporsi Mie Ayam Sebelum Mati', 'Brian Khrisna', 'Fiksi', 'Perjalanan hangat seorang pria mencari kembali alasan untuk bertahan hidup lewat hal-hal sederhana.', 5, 5),
('3726 MDPL', 'Nurwina Sari', 'Fiksi', 'Romansa mahasiswa yang berpadu dengan keindahan dan tantangan pendakian Gunung Rinjani.', 4, 3),
('Keajaiban Toko Kelontong Namiya', 'Keigo Higashino', 'Misteri', 'Sebuah toko tua misterius yang surat-surat di dalamnya menghubungkan masa lalu dan masa kini.', 3, 1),
('Home Sweet Loan', 'Almira Bastari', 'Fiksi', 'Realita pekerja muda generasi sandwich dalam berjuang membeli rumah impian pertama mereka.', 4, 4),
('The Psychology of Money', 'Morgan Housel', 'Finansial', 'Pelajaran abadi tentang kekayaan, ketamakan, dan kebahagiaan melalui sudut pandang perilaku manusia.', 5, 4),
('Sebuah Seni untuk Bersikap Bodo Amat', 'Mark Manson', 'Pengembangan Diri', 'Pendekatan realistis untuk memilih hal-hal yang benar-benar penting dalam hidup.', 4, 2),
('Dunia Sophie', 'Jostein Gaarder', 'Filsafat', 'Novel pengantar sejarah filsafat Barat yang dikemas melalui surat-surat misterius kepada Sophie.', 2, 2),
('Sapiens: Riwayat Singkat Umat Manusia', 'Yuval Noah Harari', 'Sejarah', 'Penelusuran sejarah umat manusia dari era pemburu-pengumpul hingga revolusi teknologi modern.', 3, 3),
('Berani Tidak Disukai', 'Ichiro Kishimi & Fumitake Koga', 'Pengembangan Diri', 'Dialog mendalam berdasarkan psikologi Adler tentang keberanian untuk hidup autentik dan merdeka.', 4, 3);

-- Contoh data peminjaman uji (termasuk 1 terlambat untuk FR-05)
INSERT INTO peminjaman (id_user, id_buku, tgl_pinjam, tgl_jatuh_tempo, tgl_kembali, status) VALUES
(3, 1, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY), NULL, 'Dipinjam'),
(3, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), NULL, 'Dipinjam'),
(4, 5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 6 DAY), NULL, 'Dipinjam'),
(4, 4, DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY), DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'Dikembalikan');
