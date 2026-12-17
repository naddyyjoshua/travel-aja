-- Update akun default (admin + user) ke password 123123
-- Admin: admin@travel.com
-- User:  user@gmail.com

UPDATE users SET password = '$2y$10$EnOmU/0kO2F6VWdAkeKUwOWGVY7eA0e/JJ82qK6lzK3wzatR/.WXi'
WHERE email IN ('admin@travel.com','user@gmail.com');

-- Optional: ganti email customer demo jadi user@gmail.com (kalau DB lama)
UPDATE users SET email='user@gmail.com', role='customer'
WHERE email='customer@travel.com';

-- Optional: pastikan admin role
UPDATE users SET role='admin'
WHERE email='admin@travel.com';
