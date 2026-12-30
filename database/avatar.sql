-- Menambahkan kolom foto profil pada tabel users (jalankan sekali jika belum ada).
ALTER TABLE users ADD COLUMN avatar_data MEDIUMTEXT NULL AFTER employees;
