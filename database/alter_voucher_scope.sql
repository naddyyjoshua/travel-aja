-- Jalankan ini kalau kamu sudah terlanjur import DB versi lama (yang voucher belum ada scope).

ALTER TABLE voucher
  ADD COLUMN scope ENUM('universal','destinasi') NOT NULL DEFAULT 'universal' AFTER kode_voucher,
  ADD COLUMN destinasi_id INT NULL AFTER scope;

ALTER TABLE voucher
  ADD CONSTRAINT fk_voucher_destinasi
    FOREIGN KEY (destinasi_id) REFERENCES destinasi(destinasi_id)
    ON DELETE SET NULL ON UPDATE CASCADE;

-- Contoh voucher:
-- (boleh hapus/ubah sesuka hati)
INSERT INTO voucher (kode_voucher, scope, destinasi_id, persen_diskon, minimal_transaksi, tanggal_mulai, tanggal_selesai, kuota)
VALUES
  ('KAWAH20', 'destinasi', 1, 20, 500000, '2025-01-01', '2026-12-31', 999),
  ('DUFAN10', 'destinasi', 3, 10, 500000, '2025-01-01', '2026-12-31', 999),
  ('UNIVERSAL5', 'universal', NULL, 5, 500000, '2025-01-01', '2026-12-31', 999);
