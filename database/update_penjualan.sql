-- Script untuk update tabel penjualan
-- Jalankan script ini jika database sudah ada sebelumnya

-- Hapus foreign key lama jika ada
ALTER TABLE penjualan DROP FOREIGN KEY IF EXISTS penjualan_ibfk_2;

-- Rename kolom pelanggan_id ke member_id
ALTER TABLE penjualan CHANGE COLUMN pelanggan_id member_id INT DEFAULT NULL;

-- Tambah foreign key baru ke tabel membership
-- ALTER TABLE penjualan ADD CONSTRAINT fk_penjualan_member FOREIGN KEY (member_id) REFERENCES membership(id) ON DELETE SET NULL;
