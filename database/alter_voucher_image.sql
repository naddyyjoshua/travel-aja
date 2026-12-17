-- Tambah kolom gambar voucher (optional)
ALTER TABLE voucher
  ADD COLUMN gambar_voucher VARCHAR(255) DEFAULT NULL;
