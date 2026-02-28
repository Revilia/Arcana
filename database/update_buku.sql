-- Script untuk update tabel buku
-- Jalankan script ini jika database sudah ada sebelumnya

-- Tambah kolom gambar jika belum ada
ALTER TABLE buku ADD COLUMN IF NOT EXISTS gambar VARCHAR(255) DEFAULT NULL AFTER stok_minimum;

-- Tambah kolom tanggal_rilis jika belum ada
ALTER TABLE buku ADD COLUMN IF NOT EXISTS tanggal_rilis DATE DEFAULT NULL AFTER gambar;

-- Hapus kolom tanggal_expired jika ada
ALTER TABLE buku DROP COLUMN IF EXISTS tanggal_expired;
