-- Perbaikan login admin awal.
-- Hash bawaan di database.sql tidak cocok dengan password manapun yang tertulis,
-- sehingga admin@smknusantara.test tidak bisa login.
-- Jalankan di database db_ppdb_smk, lalu login dengan:  Admin123!
USE db_ppdb_smk;
UPDATE users SET password = '$2y$10$7Zz/56e08t3oRIfVtnZf4OqhiOMAOPQNAS3voh4IYWVBxQL87/zE6' WHERE email = 'admin@smknusantara.test';
