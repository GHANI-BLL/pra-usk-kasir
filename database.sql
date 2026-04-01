-- ============================================
--  KasirKu — Database Setup
--  Jalankan file ini di phpMyAdmin atau MySQL CLI
-- ============================================

CREATE DATABASE IF NOT EXISTS kasirku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kasirku;

-- TABEL USERS (kasir & admin)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','kasir') DEFAULT 'kasir',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- TABEL KATEGORI
CREATE TABLE IF NOT EXISTS kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- TABEL PRODUK
CREATE TABLE IF NOT EXISTS produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT,
    nama VARCHAR(150) NOT NULL,
    harga DECIMAL(12,2) NOT NULL DEFAULT 0,
    stok INT NOT NULL DEFAULT 0,
    emoji VARCHAR(10) DEFAULT '📦',
    aktif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL
);

-- TABEL TRANSAKSI
CREATE TABLE IF NOT EXISTS transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    user_id INT,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    pajak DECIMAL(12,2) NOT NULL DEFAULT 0,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    dibayar DECIMAL(12,2) DEFAULT 0,
    kembalian DECIMAL(12,2) DEFAULT 0,
    metode_bayar ENUM('tunai','qris','transfer') DEFAULT 'tunai',
    status ENUM('selesai','batal') DEFAULT 'selesai',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- TABEL DETAIL TRANSAKSI
CREATE TABLE IF NOT EXISTS detail_transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT NOT NULL,
    produk_id INT,
    nama_produk VARCHAR(150),
    harga DECIMAL(12,2) NOT NULL,
    qty INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
    FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE SET NULL
);

-- =====================
--  DATA AWAL (SEED)
-- =====================

-- Admin default: username=admin, password=admin123
INSERT INTO users (nama, username, password, role) VALUES
('Administrator', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Kasir 1', 'kasir1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir');
-- password untuk keduanya: "password"
-- Ganti dengan hash baru untuk keamanan!

INSERT INTO kategori (nama) VALUES ('Makanan'), ('Minuman'), ('Snack');

INSERT INTO produk (kategori_id, nama, harga, stok, emoji) VALUES
(1, 'Nasi Goreng', 18000, 50, '🍳'),
(1, 'Mie Ayam', 15000, 40, '🍜'),
(1, 'Soto Ayam', 20000, 30, '🥣'),
(1, 'Ayam Bakar', 28000, 25, '🍗'),
(1, 'Gado-Gado', 16000, 30, '🥗'),
(1, 'Bakso', 14000, 50, '🍲'),
(2, 'Es Teh Manis', 5000, 100, '🧋'),
(2, 'Es Jeruk', 6000, 80, '🍊'),
(2, 'Jus Alpukat', 12000, 40, '🥑'),
(2, 'Air Mineral', 4000, 200, '💧'),
(2, 'Kopi Hitam', 8000, 60, '☕'),
(2, 'Teh Tarik', 9000, 50, '🫖'),
(3, 'Kerupuk', 3000, 100, '🍘'),
(3, 'Pisang Goreng', 7000, 30, '🍌'),
(3, 'Tahu Goreng', 5000, 60, '🧀');
