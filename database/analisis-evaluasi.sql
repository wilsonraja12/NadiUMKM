-- ============================================================================
-- Kumpulan Query Analisis & Evaluasi NadiUMKM (Sesuai Modul KB-4 & Bagian 7.2)
-- Mencakup: SELECT, WHERE, ORDER BY, LIMIT, CASE, JOIN, dan GROUP BY ... HAVING
--
-- Catatan Arsitektur Basis Data:
-- Seluruh query di bawah ditulis dalam standar ANSI SQL sehingga kompatibel
-- baik pada MariaDB/MySQL (XAMPP & InfinityFree produksi) maupun PostgreSQL.
-- Pemilihan MariaDB/MySQL pada deployment produksi didasarkan pada ketersediaan
-- layanan basis data relasional pada hosting InfinityFree tanpa mengubah struktur
-- relasi kunci asing (FOREIGN KEY), indeks, maupun query berparameter (PDO).
-- ============================================================================

-- 1. Klasifikasi Kesehatan UMKM dengan CASE, WHERE, ORDER BY, dan LIMIT
--    Menampilkan 20 penilaian terbaru beserta label tindak lanjut prioritas.
SELECT
  a.id AS id_evaluasi,
  u.business_name AS nama_usaha,
  u.sector AS sektor,
  a.total_score AS total_skor,
  CASE
    WHEN a.total_score >= 25 THEN 'Sangat Sehat (Best Practice)'
    WHEN a.total_score >= 19 THEN 'Sehat (Perlu Perhatian)'
    WHEN a.total_score >= 13 THEN 'Cukup Sehat (Perlu Intervensi)'
    ELSE 'Kurang Sehat (Prioritas Intervensi)'
  END AS klasifikasi_kesehatan,
  a.created_at AS waktu_evaluasi
FROM assessments a
INNER JOIN users u ON u.id = a.user_id
WHERE a.total_score BETWEEN 6 AND 30
ORDER BY a.created_at DESC
LIMIT 20;

-- 2. Agregasi Rata-rata Skor per Sektor Usaha (JOIN + GROUP BY + HAVING)
--    Menampilkan sektor yang sudah memiliki minimal 1 evaluasi tercatat.
SELECT
  u.sector AS sektor_usaha,
  COUNT(DISTINCT u.id) AS jumlah_umkm,
  COUNT(a.id) AS total_evaluasi,
  ROUND(AVG(a.total_score), 2) AS rata_rata_skor,
  MIN(a.total_score) AS skor_terendah,
  MAX(a.total_score) AS skor_tertinggi
FROM users u
INNER JOIN assessments a ON a.user_id = u.id
GROUP BY u.sector
HAVING COUNT(a.id) >= 1
ORDER BY rata_rata_skor DESC;

-- 3. Pemantauan Tindak Lanjut Laporan Operasional Tim (MULTI-JOIN + GROUP BY + HAVING)
--    Menghitung beban laporan per UMKM beserta jumlah laporan yang belum selesai.
SELECT
  u.business_name AS nama_usaha,
  COUNT(r.id) AS total_laporan,
  SUM(CASE WHEN r.status = 'new' THEN 1 ELSE 0 END) AS laporan_baru,
  SUM(CASE WHEN r.status = 'working' THEN 1 ELSE 0 END) AS sedang_ditangani,
  SUM(CASE WHEN r.status = 'closed' THEN 1 ELSE 0 END) AS selesai
FROM users u
INNER JOIN team_reports r ON r.owner_id = u.id
LEFT JOIN team_members m ON m.id = r.member_id
GROUP BY u.id, u.business_name
HAVING COUNT(r.id) >= 1
ORDER BY laporan_baru DESC, total_laporan DESC;

-- 4. Riwayat Pengiriman Pengingat Terjadwal via n8n (JOIN + ORDER BY)
--    Membuktikan eksekusi Schedule Trigger & pengiriman email tidak ganda.
SELECT
  d.scheduled_at AS jadwal_pengiriman_wib,
  u.business_name AS nama_usaha,
  u.owner_name AS nama_pemilik,
  d.status AS status_pengiriman
FROM team_reminder_deliveries d
INNER JOIN users u ON u.id = d.owner_id
ORDER BY d.scheduled_at DESC
LIMIT 30;

-- 5. Evaluasi Kebergunaan Sistem / SUS pada Tahap Adapt-Measure (GROUP BY + HAVING)
--    Menghitung jumlah responden dan rata-rata skor SUS per peran penguji.
SELECT
  role_label AS peran_responden,
  COUNT(*) AS jumlah_responden,
  ROUND(AVG(score), 1) AS rata_skor_sus,
  MIN(score) AS skor_minimum,
  MAX(score) AS skor_maksimum
FROM sus_responses
GROUP BY role_label
HAVING COUNT(*) >= 1
ORDER BY rata_skor_sus DESC;
