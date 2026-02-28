-- Script untuk membuat tabel membership
-- Jalankan script ini untuk menambahkan fitur membership

CREATE TABLE IF NOT EXISTS membership (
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

-- Sample data (optional)
-- INSERT INTO membership (id_member, nama_lengkap, telepon, email, tanggal_pendaftaran, status_member) VALUES
-- ('A0001', 'Ronaldo', '021-88888888', 'ronaldo@gmail.com', '2025-12-14', 'AKTIF'),
-- ('A0002', 'Mbappe', '021-88888888', 'kylianmbappe@gmail.com', '2025-12-15', 'NON-AKTIF'),
-- ('A0003', 'Haaland', '021-88888888', 'erlinghaaland@gmail.com', '2025-12-16', 'AKTIF');
