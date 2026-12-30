-- Jawaban uji kebergunaan SUS (System Usability Scale), 10 butir skala 1-5.
CREATE TABLE IF NOT EXISTS sus_responses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  respondent VARCHAR(60) NOT NULL DEFAULT '',
  role_label VARCHAR(30) NOT NULL DEFAULT 'Lainnya',
  answers LONGTEXT NOT NULL,
  score DECIMAL(5,1) NOT NULL,
  comment VARCHAR(500) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX ix_sus_time (created_at),
  CONSTRAINT chk_sus_score CHECK (score BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Contoh query evaluasi (untuk laporan):
-- SELECT role_label, COUNT(*) AS jumlah, ROUND(AVG(score),1) AS rata_skor
--   FROM sus_responses GROUP BY role_label HAVING COUNT(*) >= 1 ORDER BY rata_skor DESC;
