-- =====================================================
-- Database Schema untuk Sistem POS Toko Buku
-- Arcana Store - Book Store POS System
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Buat database
CREATE DATABASE IF NOT EXISTS pos_buku;
USE pos_buku;

-- =====================================================
-- TABEL USERS
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin', 'kasir', 'gudang') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL GENRE BUKU (sebelumnya kategori)
-- =====================================================
CREATE TABLE kategori_buku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL BUKU
-- =====================================================
CREATE TABLE buku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_buku VARCHAR(20) UNIQUE NOT NULL,
    nama_buku VARCHAR(200) NOT NULL,
    kategori_id INT,
    satuan VARCHAR(20) NOT NULL,
    harga_beli DECIMAL(10,2) NOT NULL,
    harga_jual DECIMAL(10,2) NOT NULL,
    stok INT DEFAULT 0,
    stok_minimum INT DEFAULT 0,
    gambar VARCHAR(255) DEFAULT NULL,
    tanggal_rilis DATE DEFAULT NULL,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori_buku(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL SUPPLIER
-- =====================================================
CREATE TABLE supplier (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_supplier VARCHAR(200) NOT NULL,
    alamat TEXT,
    telepon VARCHAR(20),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL PELANGGAN
-- =====================================================
CREATE TABLE pelanggan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_pelanggan VARCHAR(200) NOT NULL,
    alamat TEXT,
    telepon VARCHAR(20),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL MEMBERSHIP
-- =====================================================
CREATE TABLE membership (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_member VARCHAR(10) NOT NULL UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    telepon VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    tanggal_pendaftaran DATE NOT NULL,
    status_member ENUM('AKTIF', 'NON-AKTIF') NOT NULL DEFAULT 'AKTIF',
    jenis_kelamin ENUM('Laki-laki', 'Perempuan') DEFAULT NULL,
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL PEMBELIAN (dari Supplier)
-- =====================================================
CREATE TABLE pembelian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_faktur VARCHAR(50) UNIQUE NOT NULL,
    supplier_id INT,
    user_id INT,
    total_harga DECIMAL(12,2) NOT NULL,
    tanggal_pembelian DATE NOT NULL,
    status ENUM('pending', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES supplier(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL DETAIL PEMBELIAN
-- =====================================================
CREATE TABLE detail_pembelian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pembelian_id INT,
    buku_id INT,
    jumlah INT NOT NULL,
    harga_satuan DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (pembelian_id) REFERENCES pembelian(id) ON DELETE CASCADE,
    FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL PENJUALAN
-- =====================================================
CREATE TABLE penjualan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_transaksi VARCHAR(50) UNIQUE NOT NULL,
    user_id INT,
    member_id INT,
    diskon DECIMAL(12,2) NOT NULL DEFAULT 0,
    ppn DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_harga DECIMAL(12,2) NOT NULL,
    total_bayar DECIMAL(12,2) NOT NULL,
    kembalian DECIMAL(12,2) NOT NULL,
    note TEXT,
    tanggal_penjualan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (member_id) REFERENCES membership(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL DETAIL PENJUALAN
-- =====================================================
CREATE TABLE detail_penjualan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    penjualan_id INT,
    buku_id INT,
    jumlah INT NOT NULL,
    harga_satuan DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (penjualan_id) REFERENCES penjualan(id) ON DELETE CASCADE,
    FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =====================================================
-- DATA AWAL - USERS
-- Password default: password
-- =====================================================
INSERT INTO users (username, password, nama_lengkap, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@arcanastore.com', 'admin'),
('kasir1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Kasir Utama', 'kasir@arcanastore.com', 'kasir'),
('gudang1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Staff Gudang', 'gudang@arcanastore.com', 'gudang');

-- =====================================================
-- DATA AWAL - GENRE BUKU
-- =====================================================
INSERT INTO kategori_buku (nama_kategori, deskripsi) VALUES
('Fantasy', 'Buku dengan unsur magis, dunia fantasi, dan makhluk mitologi'),
('Sci-Fi', 'Buku fiksi ilmiah dengan teknologi futuristik'),
('Romance', 'Buku dengan tema percintaan dan hubungan'),
('Mystery', 'Buku misteri dan detektif'),
('Horror', 'Buku dengan tema horor dan supernatural'),
('Non-Fiction', 'Buku non-fiksi, biografi, dan edukasi'),
('Comics', 'Komik dan graphic novel'),
('Children', 'Buku anak-anak dan remaja'),
('History', 'Buku sejarah dan dokumenter'),
('Self-Help', 'Buku pengembangan diri dan motivasi');

-- =====================================================
-- DATA AWAL - SUPPLIER
-- =====================================================
INSERT INTO supplier (nama_supplier, alamat, telepon, email) VALUES
('PT. Gramedia Pustaka', 'Jl. Palmerah Barat No. 29-37, Jakarta', '021-5483008', 'info@gramedia.com'),
('CV. Mizan Publishing', 'Jl. Cinambo No. 135, Bandung', '022-7834310', 'contact@mizan.com'),
('PT. Erlangga', 'Jl. H. Baping Raya No. 100, Jakarta', '021-8717006', 'info@erlangga.co.id');

-- =====================================================
-- DATA CONTOH - BUKU
-- =====================================================
INSERT INTO buku (kode_buku, nama_buku, kategori_id, satuan, harga_beli, harga_jual, stok, stok_minimum, tanggal_rilis, deskripsi) VALUES
('BK001', 'Harry Potter and the Philosopher Stone', 1, 'pcs', 75000.00, 120000.00, 50, 5, '2025-12-10', 'Novel fantasi karya J.K. Rowling'),
('BK002', 'Dune', 2, 'pcs', 85000.00, 135000.00, 30, 5, '2025-12-12', 'Novel sci-fi klasik karya Frank Herbert'),
('BK003', 'Pride and Prejudice', 3, 'pcs', 45000.00, 75000.00, 40, 5, '2025-12-08', 'Novel romance klasik karya Jane Austen'),
('BK004', 'Sherlock Holmes Collection', 4, 'pcs', 95000.00, 150000.00, 25, 5, '2025-12-05', 'Kumpulan cerita detektif Sherlock Holmes'),
('BK005', 'Atomic Habits', 10, 'pcs', 65000.00, 99000.00, 60, 10, '2025-12-14', 'Buku self-help tentang membangun kebiasaan baik');

-- =====================================================
-- DATA CONTOH - PELANGGAN
-- =====================================================
INSERT INTO pelanggan (nama_pelanggan, alamat, telepon, email) VALUES
('Budi Santoso', 'Jl. Merdeka No. 10, Jakarta', '081234567890', 'budi@email.com'),
('Siti Rahayu', 'Jl. Sudirman No. 25, Bandung', '082345678901', 'siti@email.com');

-- =====================================================
-- DATA CONTOH - MEMBERSHIP
-- =====================================================
INSERT INTO membership (id_member, nama_lengkap, telepon, email, tanggal_pendaftaran, status_member, jenis_kelamin, alamat) VALUES
('A0001', 'Ronaldo', '021-88888888', 'ronaldo@gmail.com', '2025-12-14', 'AKTIF', 'Laki-laki', 'Jl. Sepakbola No. 7'),
('A0002', 'Mbappe', '021-88888888', 'kylianmbappe@gmail.com', '2025-12-15', 'NON-AKTIF', 'Laki-laki', 'Jl. Paris No. 10'),
('A0003', 'Haaland', '021-88888888', 'erlinghaaland@gmail.com', '2025-12-16', 'AKTIF', 'Laki-laki', 'Jl. Manchester No. 9');

COMMIT;
