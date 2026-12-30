<?php
declare(strict_types=1);

const SUS_ITEMS = [
    'Saya ingin sering menggunakan NadiUMKM.',
    'Saya merasa NadiUMKM terlalu rumit untuk digunakan.',
    'Saya merasa NadiUMKM mudah digunakan.',
    'Saya membutuhkan bantuan orang lain yang paham teknis untuk dapat menggunakan NadiUMKM.',
    'Saya merasa fitur-fitur NadiUMKM terpadu dengan baik.',
    'Saya merasa ada terlalu banyak hal yang tidak konsisten di NadiUMKM.',
    'Saya membayangkan kebanyakan orang akan cepat belajar menggunakan NadiUMKM.',
    'Saya merasa NadiUMKM sangat membingungkan.',
    'Saya merasa sangat percaya diri saat menggunakan NadiUMKM.',
    'Saya perlu belajar banyak hal sebelum dapat menggunakan NadiUMKM.',
];
const SUS_ROLES = ['Pemilik UMKM', 'Karyawan', 'Mahasiswa / dosen', 'Lainnya'];
const SUS_DEFAULT_TITLE = 'Beri penilaian kemudahan penggunaan';
const SUS_DEFAULT_INTRO = 'Jawab 10 pernyataan berikut sesuai pengalamanmu memakai NadiUMKM. Tidak ada jawaban benar atau salah. Butuh sekitar 2 menit.';

function susConfigPath(): string {
    return __DIR__ . '/sus-config.json';
}

function susDefaultConfig(): array {
    return [
        'title' => SUS_DEFAULT_TITLE,
        'intro' => SUS_DEFAULT_INTRO,
        'items' => SUS_ITEMS,
    ];
}

function susLoadConfig(): array {
    $def = susDefaultConfig();
    $file = susConfigPath();
    if (!is_file($file)) return $def;
    $raw = @file_get_contents($file);
    $parsed = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($parsed)) return $def;
    $title = is_string($parsed['title'] ?? null) && trim($parsed['title']) !== '' ? trim($parsed['title']) : $def['title'];
    $intro = is_string($parsed['intro'] ?? null) && trim($parsed['intro']) !== '' ? trim($parsed['intro']) : $def['intro'];
    $items = is_array($parsed['items'] ?? null) && count($parsed['items']) === 10 ? array_values($parsed['items']) : $def['items'];
    foreach ($items as $i => $text) {
        if (!is_string($text) || trim($text) === '') $items[$i] = $def['items'][$i];
        else $items[$i] = trim($text);
    }
    return ['title' => $title, 'intro' => $intro, 'items' => $items];
}

function susSaveConfig(array $b): never {
    $file = susConfigPath();
    if (($b['reset'] ?? false) === true) {
        if (is_file($file)) @unlink($file);
        reply(['success' => true, 'config' => susDefaultConfig(), 'reset' => true]);
    }
    $title = textField($b, 'title', 120);
    $intro = textField($b, 'intro', 350);
    $rawItems = $b['items'] ?? null;
    if (!is_array($rawItems) || count($rawItems) !== 10) {
        fail('Kuesioner SUS harus berisi tepat 10 pernyataan.');
    }
    $items = [];
    foreach (array_values($rawItems) as $idx => $val) {
        if (!is_string($val) || trim($val) === '' || mb_strlen(trim($val)) > 240) {
            fail('Pernyataan nomor ' . ($idx + 1) . ' harus diisi (maksimal 240 karakter).');
        }
        $items[] = trim($val);
    }
    $cfgData = ['title' => $title, 'intro' => $intro, 'items' => $items];
    if (@file_put_contents($file, json_encode($cfgData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) === false) {
        fail('Gagal menyimpan perubahan kuesioner SUS.', 500);
    }
    reply(['success' => true, 'config' => $cfgData]);
}

function susEnsureTable(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db()->exec('CREATE TABLE IF NOT EXISTS sus_responses (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            respondent VARCHAR(60) NOT NULL DEFAULT \'\',
            role_label VARCHAR(30) NOT NULL DEFAULT \'Lainnya\',
            answers LONGTEXT NOT NULL,
            score DECIMAL(5,1) NOT NULL,
            comment VARCHAR(500) NOT NULL DEFAULT \'\',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX ix_sus_time (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    } catch (PDOException) {}
}

/** Skor SUS: butir ganjil (skor-1), butir genap (5-skor), jumlah x 2,5 => 0-100. */
function susScore(array $answers): float {
    $sum = 0;
    foreach ($answers as $i => $v) $sum += ($i % 2 === 0) ? $v - 1 : 5 - $v;
    return $sum * 2.5;
}

function susSubmit(array $b): never {
    susEnsureTable();
    $key = hash('sha256', 'sus:' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));
    throttle($key, 10);
    $raw = $b['answers'] ?? null;
    if (!is_array($raw) || count($raw) !== 10) fail('Jawab kesepuluh pernyataan terlebih dahulu.');
    $answers = [];
    foreach (array_values($raw) as $v) {
        if (!is_int($v) || $v < 1 || $v > 5) fail('Setiap pernyataan dijawab dengan skala 1–5.');
        $answers[] = $v;
    }
    $role = $b['role'] ?? 'Lainnya';
    if (!is_string($role) || !in_array($role, SUS_ROLES, true)) $role = 'Lainnya';
    $name = isset($b['respondent']) && is_string($b['respondent']) ? trim($b['respondent']) : '';
    $comment = isset($b['comment']) && is_string($b['comment']) ? trim($b['comment']) : '';
    if (mb_strlen($name) > 60 || mb_strlen($comment) > 500) fail('Nama maksimal 60 karakter dan saran maksimal 500 karakter.');
    $score = susScore($answers);
    try {
        db()->prepare('INSERT INTO sus_responses(respondent,role_label,answers,score,comment) VALUES (?,?,?,?,?)')
            ->execute([$name, $role, json_encode($answers), $score, $comment]);
    } catch (PDOException) {
        fail('Penyimpanan jawaban belum siap. Pengelola perlu menjalankan database/sus.sql.', 503);
    }
    hit($key);
    reply(['success' => true, 'score' => $score, 'grade' => susGrade($score)], 201);
}

function susGrade(float $s): string {
    if ($s >= 80.3) return 'Sangat baik (grade A)';
    if ($s >= 68) return 'Baik, di atas rata-rata (grade B)';
    if ($s >= 51) return 'Cukup, perlu perbaikan (grade C/D)';
    return 'Kurang, perlu perbaikan besar (grade F)';
}

function susSummary(): never {
    susEnsureTable();
    try {
        $rows = db()->query('SELECT id,respondent,role_label,answers,score,comment,created_at FROM sus_responses ORDER BY id DESC LIMIT 500')->fetchAll();
        $byRole = db()->query('SELECT role_label, COUNT(*) AS jumlah, ROUND(AVG(score),1) AS rata FROM sus_responses GROUP BY role_label HAVING COUNT(*) >= 1 ORDER BY rata DESC')->fetchAll();
    } catch (PDOException) {
        fail('Tabel SUS belum tersedia. Jalankan database/sus.sql.', 503);
    }
    $n = count($rows);
    $items = array_fill(0, 10, 0.0);
    $scores = [];
    foreach ($rows as $r) {
        $a = json_decode((string)$r['answers'], true) ?: [];
        foreach ($a as $i => $v) $items[$i] += (int)$v;
        $scores[] = (float)$r['score'];
    }
    $avg = $n ? array_sum($scores) / $n : 0.0;
    reply(['success' => true, 'summary' => [
        'jumlah' => $n,
        'rata' => round($avg, 1),
        'min' => $n ? min($scores) : 0, 'maks' => $n ? max($scores) : 0,
        'kategori' => $n ? susGrade($avg) : '-',
        'butir' => array_map(fn($t) => $n ? round($t / $n, 2) : 0, $items),
        'per_peran' => array_map(fn($r) => ['peran' => $r['role_label'], 'jumlah' => (int)$r['jumlah'], 'rata' => (float)$r['rata']], $byRole),
        'terbaru' => array_map(fn($r) => ['nama' => $r['respondent'] ?: 'Anonim', 'peran' => $r['role_label'], 'skor' => (float)$r['score'], 'saran' => $r['comment'], 'waktu' => $r['created_at']], array_slice($rows, 0, 10)),
    ], 'butir_teks' => susLoadConfig()['items']]);
}

function susExportCsv(): never {
    susEnsureTable();
    try {
        $rows = db()->query('SELECT id,created_at,respondent,role_label,answers,score,comment FROM sus_responses ORDER BY id DESC LIMIT 1000')->fetchAll();
    } catch (PDOException) {
        fail('Tabel SUS belum tersedia.', 503);
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="hasil-uji-sus-nadiumkm.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['ID', 'Waktu (WIB)', 'Responden', 'Peran', 'Q1', 'Q2', 'Q3', 'Q4', 'Q5', 'Q6', 'Q7', 'Q8', 'Q9', 'Q10', 'Skor SUS', 'Kategori', 'Saran']);
    foreach ($rows as $r) {
        $a = json_decode((string)$r['answers'], true);
        $q = is_array($a) && count($a) === 10 ? array_values($a) : array_fill(0, 10, '');
        $sc = (float)$r['score'];
        fputcsv($out, [$r['id'], $r['created_at'], $r['respondent'] ?: 'Anonim', $r['role_label'], ...$q, $sc, susGrade($sc), $r['comment']]);
    }
    fclose($out);
    exit;
}
