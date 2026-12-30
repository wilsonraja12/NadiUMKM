-- Database baru: tidak mengubah nadiumkm / penilaian_umkm lama.
CREATE DATABASE IF NOT EXISTS nadiumkm_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nadiumkm_v2;
CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 owner_name VARCHAR(80) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 business_name VARCHAR(100) NOT NULL,
 sector VARCHAR(60) NOT NULL,
 city VARCHAR(80) NOT NULL,
 employees SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 avatar_data MEDIUMTEXT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS assessments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(32) NOT NULL,
 answers LONGTEXT NOT NULL,
 result LONGTEXT NOT NULL,
 total_score TINYINT UNSIGNED NOT NULL,
 category VARCHAR(30) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_assessment_user FOREIGN KEY (user_id) REFERENCES users(id),
 UNIQUE KEY uq_request (user_id, request_id),
 INDEX ix_user_time (user_id, created_at),
 CONSTRAINT chk_score CHECK (total_score BETWEEN 6 AND 30)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS login_attempts (
 identity_hash CHAR(64) PRIMARY KEY,
 failures SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 window_start INT UNSIGNED NOT NULL
) ENGINE=InnoDB;
