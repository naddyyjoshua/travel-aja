-- Simple rebuild database for Travel Aja (mirip travel_asli.sql tapi dibenerin)
-- MariaDB/MySQL

DROP DATABASE IF EXISTS travel_aja;
CREATE DATABASE travel_aja DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE travel_aja;

-- =====================
-- USERS
-- =====================
CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap VARCHAR(100) DEFAULT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  nomor_hp VARCHAR(20) DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','customer') NOT NULL DEFAULT 'customer',
  foto_profil VARCHAR(255) DEFAULT NULL,
  alamat TEXT DEFAULT NULL,
  jenis_kelamin ENUM('L','P') DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================
-- DESTINASI
-- =====================
CREATE TABLE destinasi (
  destinasi_id INT AUTO_INCREMENT PRIMARY KEY,
  nama_destinasi VARCHAR(150) DEFAULT NULL,
  lokasi_kota VARCHAR(100) DEFAULT NULL,
  alamat TEXT DEFAULT NULL,
  deskripsi TEXT DEFAULT NULL,
  harga_tiket INT DEFAULT NULL,
  jam_operasional VARCHAR(100) DEFAULT NULL,
  foto_destinasi VARCHAR(255) DEFAULT NULL,
  rating DECIMAL(3,2) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================
-- HOTEL & KAMAR
-- =====================
CREATE TABLE hotel (
  hotel_id INT AUTO_INCREMENT PRIMARY KEY,
  nama_hotel VARCHAR(150) DEFAULT NULL,
  lokasi_kota VARCHAR(100) DEFAULT NULL,
  alamat TEXT DEFAULT NULL,
  rating DECIMAL(3,2) DEFAULT NULL,
  gambar VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kamar (
  kamar_id INT AUTO_INCREMENT PRIMARY KEY,
  hotel_id INT NOT NULL,
  tipe_kamar VARCHAR(100) DEFAULT NULL,
  harga_per_malam INT DEFAULT NULL,
  stok INT DEFAULT 10,
  CONSTRAINT fk_kamar_hotel FOREIGN KEY (hotel_id) REFERENCES hotel(hotel_id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================
-- VOUCHER
-- =====================
CREATE TABLE voucher (
  voucher_id INT AUTO_INCREMENT PRIMARY KEY,
  kode_voucher VARCHAR(50) NOT NULL UNIQUE,
  scope ENUM('universal','destinasi') NOT NULL DEFAULT 'universal',
  destinasi_id INT DEFAULT NULL,
  persen_diskon INT DEFAULT 0,
  minimal_transaksi INT DEFAULT 0,
  tanggal_mulai DATE DEFAULT NULL,
  tanggal_selesai DATE DEFAULT NULL,
  kuota INT DEFAULT 0,
  gambar_voucher VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE voucher
  ADD CONSTRAINT fk_voucher_destinasi FOREIGN KEY (destinasi_id) REFERENCES destinasi(destinasi_id)
    ON DELETE SET NULL ON UPDATE CASCADE;

-- =====================
-- PAKET (destinasi + hotel + transport)
-- =====================
CREATE TABLE paket (
  paket_id INT AUTO_INCREMENT PRIMARY KEY,
  destinasi_id INT NOT NULL,
  hotel_id INT NOT NULL,
  tipe_hotel ENUM('biasa','deluxe') NOT NULL,
  transportasi ENUM('kereta','bus') NOT NULL,
  kelas_transportasi ENUM('ekonomi','eksekutif') NOT NULL,
  -- detail kendaraan (simple, dimasukin dari admin)
  kendaraan_gambar VARCHAR(255) DEFAULT NULL,
  kendaraan_price INT DEFAULT NULL,
  kendaraan_jarak_km DECIMAL(6,2) DEFAULT NULL,
  kendaraan_rating DECIMAL(3,2) DEFAULT NULL,
  kuota_orang INT NOT NULL DEFAULT 1,
  harga_paket INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_paket_destinasi FOREIGN KEY (destinasi_id) REFERENCES destinasi(destinasi_id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_paket_hotel FOREIGN KEY (hotel_id) REFERENCES hotel(hotel_id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================
-- BOOKING
-- status_pembayaran:
-- 1) menunggu (belum bayar)
-- 2) verifikasi_admin (sudah upload bukti, nunggu admin)
-- 3) terverifikasi (ACC admin)
-- =====================
CREATE TABLE booking (
  booking_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  paket_id INT NOT NULL,
  voucher_id INT DEFAULT NULL,

  nama_pemesan VARCHAR(100) DEFAULT NULL,
  email_pemesan VARCHAR(100) DEFAULT NULL,
  nomor_ktp VARCHAR(30) DEFAULT NULL,
  nomor_telepon VARCHAR(20) DEFAULT NULL,

  tanggal_berangkat DATE DEFAULT NULL,
  jam_berangkat TIME DEFAULT NULL,
  check_in DATE DEFAULT NULL,
  check_out DATE DEFAULT NULL,

  total_harga INT NOT NULL,
  status_pembayaran ENUM('menunggu','verifikasi_admin','terverifikasi') NOT NULL DEFAULT 'menunggu',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_booking_paket FOREIGN KEY (paket_id) REFERENCES paket(paket_id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_booking_voucher FOREIGN KEY (voucher_id) REFERENCES voucher(voucher_id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================
-- PEMBAYARAN (upload bukti)
-- =====================
CREATE TABLE pembayaran (
  pembayaran_id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  metode ENUM('qris') NOT NULL DEFAULT 'qris',
  bukti_bayar VARCHAR(255) NOT NULL,
  status ENUM('verifikasi_admin','terverifikasi') NOT NULL DEFAULT 'verifikasi_admin',
  uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  verified_at TIMESTAMP NULL,
  verified_by INT NULL,
  CONSTRAINT fk_pembayaran_booking FOREIGN KEY (booking_id) REFERENCES booking(booking_id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_pembayaran_admin FOREIGN KEY (verified_by) REFERENCES users(user_id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================
-- SEED DATA (biar langsung jalan)
-- =====================
-- Default akun (password: 123123)
-- Admin: admin@travel.com
-- User : user@gmail.com
INSERT INTO users (nama_lengkap, email, nomor_hp, password, role)
VALUES
  ('Admin Travel', 'admin@travel.com', '081234567890', '$2y$10$EnOmU/0kO2F6VWdAkeKUwOWGVY7eA0e/JJ82qK6lzK3wzatR/.WXi', 'admin'),
  ('User Demo', 'user@gmail.com', '081200000000', '$2y$10$EnOmU/0kO2F6VWdAkeKUwOWGVY7eA0e/JJ82qK6lzK3wzatR/.WXi', 'customer');

-- destinasi
INSERT INTO destinasi (nama_destinasi, lokasi_kota, alamat, deskripsi, harga_tiket, jam_operasional, foto_destinasi, rating)
VALUES
  ('Kawah Putih', 'Jawa Barat', 'Jalan Raya Ciwidey Patengan KM 11, Bandung',
   'Kawah Putih adalah danau kawah vulkanik di Ciwidey, Bandung. Airnya dapat berubah warna, udaranya sejuk, cocok untuk refreshing dan foto.',
   800000, '07.00 - 17.00 WIB', 'images/kawahputih/kawahputih.png', 4.50),
  ('Candi Prambanan', 'Jawa Tengah', 'Jl. Raya Solo - Yogyakarta No.16, Sleman',
   'Candi Prambanan adalah kompleks candi Hindu terkenal dengan arsitektur megah dan sejarah budaya yang kuat.',
   1270000, '06.00 - 17.00 WIB', 'images/candi/candipr.png', 4.60),
  ('Dufan', 'Jakarta', 'Jl. Lodan Timur No.7, Ancol, Jakarta',
   'Dufan (Dunia Fantasi) adalah taman bermain di Ancol dengan banyak wahana seru untuk keluarga.',
   1090000, '10.00 - 20.00 WIB', 'images/dufan/dufan.png', 4.40);

-- hotel
INSERT INTO hotel (nama_hotel, lokasi_kota, alamat, rating, gambar)
VALUES
  ('Grand Tjokro Premier Bandung', 'Bandung', 'Bandung, Jawa Barat', 4.50, 'images/kawahputih/hotelkp.png'),
  ('Amaranta Prambanan', 'Yogyakarta', 'Yogyakarta, Jawa Tengah', 4.60, 'images/candi/hotelpr.png'),
  ('Hotel Ancol', 'Jakarta', 'Jakarta, DKI Jakarta', 4.30, 'images/dufan/hoteldf.png');

-- kamar (contoh)
INSERT INTO kamar (hotel_id, tipe_kamar, harga_per_malam, stok)
VALUES
  (1, 'Deluxe', 590000, 10),
  (2, 'Deluxe', 600000, 10),
  (3, 'Deluxe', 650000, 10);

-- voucher (sesuai style gambar yg sudah ada)
INSERT INTO voucher (kode_voucher, scope, destinasi_id, persen_diskon, minimal_transaksi, tanggal_mulai, tanggal_selesai, kuota)
VALUES
  -- voucher spesifik destinasi
  ('KAWAH20', 'destinasi', 1, 20, 500000, '2025-01-01', '2026-12-31', 999),
  ('DUFAN10', 'destinasi', 3, 10, 500000, '2025-01-01', '2026-12-31', 999),
  -- voucher universal (bisa semua destinasi)
  ('UNIVERSAL5', 'universal', NULL, 5, 500000, '2025-01-01', '2026-12-31', 999);

-- paket (4 paket per destinasi biar mirip page paket...)
-- Kawah Putih (destinasi_id=1, hotel_id=1)
INSERT INTO paket (destinasi_id, hotel_id, tipe_hotel, transportasi, kelas_transportasi, kuota_orang, harga_paket)
VALUES
  (1,1,'deluxe','kereta','ekonomi',1,800000),
  (1,1,'biasa','kereta','eksekutif',1,1560000),
  (1,1,'deluxe','bus','ekonomi',2,790000),
  (1,1,'biasa','bus','eksekutif',2,1480000);

-- Prambanan (destinasi_id=2, hotel_id=2)
INSERT INTO paket (destinasi_id, hotel_id, tipe_hotel, transportasi, kelas_transportasi, kuota_orang, harga_paket)
VALUES
  (2,2,'deluxe','kereta','ekonomi',1,1270000),
  (2,2,'biasa','kereta','eksekutif',1,1890000),
  (2,2,'deluxe','bus','ekonomi',2,1200000),
  (2,2,'biasa','bus','eksekutif',2,1750000);

-- Dufan (destinasi_id=3, hotel_id=3)
INSERT INTO paket (destinasi_id, hotel_id, tipe_hotel, transportasi, kelas_transportasi, kuota_orang, harga_paket)
VALUES
  (3,3,'deluxe','kereta','ekonomi',1,1090000),
  (3,3,'biasa','kereta','eksekutif',1,1650000),
  (3,3,'deluxe','bus','ekonomi',2,990000),
  (3,3,'biasa','bus','eksekutif',2,1520000);
