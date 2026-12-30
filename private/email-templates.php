<?php
declare(strict_types=1);

function emailEsc(mixed $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function appPublicBaseUrl(): string {
    global $cfg;
    if (!empty($cfg['app_url']) && is_string($cfg['app_url']) && preg_match('#^https?://#i', $cfg['app_url'])) {
        return rtrim($cfg['app_url'], '/') . '/';
    }
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host !== '' && preg_match('/^[A-Za-z0-9.\-:]+$/', $host)) {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme = $https ? 'https' : 'http';
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $dir = rtrim($dir, '/');
        return $scheme . '://' . $host . ($dir === '' ? '' : $dir) . '/';
    }
    return 'http://localhost/NadiUMKM-v2/';
}

function sendHtmlEmailNotification(string $to, string $subject, string $html): bool {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || strpbrk($to, ",;<>\r\n") !== false) {
        return false;
    }
    try {
        [$url, $secret] = verificationWebhookEndpoint();
    } catch (Throwable) {
        return false;
    }
    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'email' => $to,
            'purpose' => 'html_notification',
            'subject' => $subject,
            'html' => $html,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Nadi-Reminder-Key: ' . $secret],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
    ]);
    $raw = curl_exec($request);
    $status = (int)curl_getinfo($request, CURLINFO_HTTP_CODE);
    curl_close($request);
    $result = is_string($raw) ? json_decode($raw, true) : null;
    return $status >= 200 && $status < 300 && ($result['sent'] ?? false) === true;
}

function emailHtmlShell(string $headerTitle, string $bodyHtml, string $footerNote = 'Platform Evaluasi &amp; Pendampingan Kesehatan UMKM'): string {
    return '<!DOCTYPE html><html lang="id"><body style="margin:0;padding:24px 12px;background:#f3f6f0;font-family:\'Segoe UI\',Arial,sans-serif;color:#1b332b;">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #dde6d8;">'
        . '<tr><td style="background:#143c32;padding:28px 28px 24px;border-bottom:4px solid #257b5c;">'
        . '<div style="font-size:13px;font-weight:700;letter-spacing:0.6px;color:#dcedbd;margin-bottom:8px;">NadiUMKM</div>'
        . '<div style="font-size:26px;font-weight:800;line-height:1.22;color:#ffffff;">' . emailEsc($headerTitle) . '</div>'
        . '</td></tr>'
        . '<tr><td style="padding:28px;">' . $bodyHtml . '</td></tr>'
        . '<tr><td style="background:#143c32;padding:18px 28px;color:#b8cfc2;font-size:12px;line-height:1.55;">'
        . '<strong style="color:#ffffff;">NadiUMKM</strong><br>' . $footerNote
        . '</td></tr>'
        . '</table></body></html>';
}

function emailHtmlButton(string $label, string $url): string {
    return '<table role="presentation" cellspacing="0" cellpadding="0" style="margin-top:22px;"><tr>'
        . '<td style="border-radius:10px;background:#1f6f52;">'
        . '<a href="' . emailEsc($url) . '" style="display:inline-block;padding:13px 24px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:10px;">'
        . emailEsc($label) . '</a></td></tr></table>';
}

function emailHtmlInfoTable(array $rows): string {
    $html = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f6ec;border:1px solid #d5e3cd;border-radius:14px;overflow:hidden;margin:14px 0 22px;">';
    $last = count($rows) - 1;
    foreach (array_values($rows) as $i => [$label, $val]) {
        $border = $i < $last ? 'border-bottom:1px solid #dfe9d8;' : '';
        $html .= '<tr>'
            . '<td style="padding:12px 16px;width:40%;font-size:13px;font-weight:700;color:#3b584b;' . $border . '">' . emailEsc($label) . '</td>'
            . '<td style="padding:12px 16px;font-size:14px;color:#143c32;font-weight:600;' . $border . '">' . emailEsc($val) . '</td>'
            . '</tr>';
    }
    return $html . '</table>';
}

function emailFormatWibDate(string $mysqlDate): string {
    $months = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $ts = strtotime($mysqlDate);
    if ($ts === false) return $mysqlDate;
    $m = $months[(int)date('n', $ts)] ?? date('M', $ts);
    return date('j', $ts) . ' ' . $m . ' ' . date('Y', $ts) . ' pukul ' . date('H.i', $ts) . ' WIB';
}

function emailHtmlEmployeeInvite(array $owner, array $member, string $inviteCode, string $expiresAt): array {
    $business = (string)($owner['business_name'] ?? 'UMKM Anda');
    $ownerEmail = (string)($owner['email'] ?? '');
    $ownerName = (string)($owner['owner_name'] ?? 'Pemilik Usaha');
    $loginUrl = appPublicBaseUrl() . '#login/karyawan';
    $expiryLabel = emailFormatWibDate($expiresAt);

    $body = '<p style="margin:0 0 18px;font-size:15px;line-height:1.7;color:#274239;">'
        . '<strong style="color:#143c32;">' . emailEsc($ownerName) . '</strong>'
        . ($ownerEmail !== '' ? ' (<a href="mailto:' . emailEsc($ownerEmail) . '" style="color:#257b5c;text-decoration:underline;">' . emailEsc($ownerEmail) . '</a>)' : '')
        . ' telah menyetujui pendaftaran Anda dan mengundang Anda bergabung sebagai <strong>Karyawan</strong> di <strong>' . emailEsc($business) . '</strong>.</p>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f6ec;border:1px solid #d5e3cd;border-radius:14px;margin:0 0 20px;">'
        . '<tr><td align="center" style="padding:22px 18px;">'
        . '<div style="font-size:13px;font-weight:700;color:#4a675a;margin-bottom:10px;">Kode undangan</div>'
        . '<div style="font-family:Consolas,\'Courier New\',monospace;font-size:26px;font-weight:800;letter-spacing:2px;color:#143c32;margin-bottom:12px;">' . emailEsc($inviteCode) . '</div>'
        . '<div style="font-size:13px;color:#4a675a;line-height:1.6;">Berlaku 7 hari sejak disetujui, hingga<br><strong style="color:#143c32;">' . emailEsc($expiryLabel) . '</strong>.</div>'
        . '</td></tr></table>'
        . '<p style="margin:0 0 6px;font-size:14px;line-height:1.7;color:#274239;">Pilih <strong>Masuk sebagai Karyawan</strong> di NadiUMKM. Masukkan email akun, kata sandi, dan <strong>kode undangan</strong> di atas untuk mengaktifkan login pertama Anda. Kode hanya digunakan sekali.</p>'
        . emailHtmlButton('Masuk & Gabung Tim', $loginUrl)
        . '<p style="margin:18px 0 0;font-size:12px;color:#6b7f75;line-height:1.6;">Jika tombol tidak bisa diklik, buka langsung: ' . emailEsc($loginUrl) . '</p>';

    return [
        'Undangan Bergabung ke Tim ' . $business . ' — NadiUMKM',
        emailHtmlShell('Undangan Bergabung ke Tim', $body, 'Undangan resmi aktivasi akun karyawan NadiUMKM'),
    ];
}

function emailHtmlWelcomeEmployee(array $owner, array $member): array {
    $business = (string)($owner['business_name'] ?? 'UMKM Anda');
    $sector = (string)($owner['sector'] ?? '-');
    $memberName = (string)($member['name'] ?? 'Karyawan');
    $overviewUrl = appPublicBaseUrl() . '#team/overview';

    $body = '<p style="margin:0 0 20px;font-size:15px;line-height:1.75;color:#274239;">'
        . 'Selamat datang di <strong>NadiUMKM</strong>, ' . emailEsc($memberName) . '! Sebagai karyawan di <strong>' . emailEsc($business) . '</strong>, Anda kini bisa mencatat laporan operasional, berbagi pengalaman kerja sehari-hari, dan turut membantu memantau kesehatan usaha bersama pemilik.</p>'
        . '<div style="font-size:15px;font-weight:800;color:#143c32;margin-bottom:4px;">Informasi akun</div>'
        . emailHtmlInfoTable([
            ['Nama UMKM', $business],
            ['Sektor usaha', $sector],
            ['Peran', 'Karyawan'],
            ['Nama anggota', $memberName],
        ])
        . emailHtmlButton('Buka Ruang Karyawan', $overviewUrl);

    return [
        'Selamat Bergabung di ' . $business . ' — NadiUMKM',
        emailHtmlShell('Selamat bergabung, Karyawan!', $body),
    ];
}

function emailHtmlWelcomeOwner(array $owner): array {
    $business = (string)($owner['business_name'] ?? 'Usaha Anda');
    $sector = (string)($owner['sector'] ?? '-');
    $city = (string)($owner['city'] ?? '-');
    $idUmkm = (string)($owner['id_umkm'] ?? '');
    $dashUrl = appPublicBaseUrl() . '#dashboard';

    $body = '<p style="margin:0 0 20px;font-size:15px;line-height:1.75;color:#274239;">'
        . 'Selamat datang di <strong>NadiUMKM</strong>! Sebagai pemilik usaha, Anda bisa mengevaluasi enam aspek kesehatan usaha, menerima kode undangan untuk anggota tim, memantau tren perkembangan, dan menggunakan rekomendasi AI untuk menentukan langkah perbaikan yang paling tepat.</p>'
        . '<div style="font-size:15px;font-weight:800;color:#143c32;margin-bottom:4px;">Informasi akun</div>'
        . emailHtmlInfoTable([
            ['ID UMKM', $idUmkm],
            ['Nama UMKM', $business],
            ['Sektor usaha', $sector],
            ['Kota / Kab.', $city],
            ['Peran', 'Pemilik Usaha'],
        ])
        . emailHtmlButton('Buka Dashboard Usaha', $dashUrl);

    return [
        'Selamat Datang di NadiUMKM — ' . $business,
        emailHtmlShell('Selamat datang, Pemilik Usaha!', $body),
    ];
}

function emailHtmlAssessmentReport(array $owner, array $result, array $answers, int $assessmentId, ?string $submittedBy = null): array {
    $business = (string)($owner['business_name'] ?? 'Usaha Anda');
    $sector = (string)($owner['sector'] ?? '-');
    $total = (int)($result['total_skor'] ?? array_sum($answers));
    $avgFive = number_format($total / 6, 2, ',', '.');
    $statusLabel = (string)($result['status_label'] ?? 'Sehat');
    $statusCode = (string)($result['status'] ?? 'SEHAT');
    $months = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $periodeLabel = date('j') . ' ' . ($months[(int)date('n')] ?? date('M')) . ' ' . date('Y') . ' · ' . date('H.i') . ' WIB';
    $filler = $submittedBy ? $submittedBy . ' (Karyawan)' : (($owner['owner_name'] ?? 'Pemilik Usaha') . ' (Pemilik)');

    $badgeStyles = [
        'SANGAT_SEHAT' => ['#e2f3e8', '#15623d'],
        'SEHAT'        => ['#e9f4df', '#2d6a3e'],
        'CUKUP_SEHAT'  => ['#fff3d6', '#9a5a08'],
        'KURANG_SEHAT' => ['#fde7e4', '#a62d24'],
    ];
    [$badgeBg, $badgeColor] = $badgeStyles[$statusCode] ?? ['#e9f4df', '#2d6a3e'];

    $factorMeta = [
        'sumber_daya'      => ['SD', 'Sumber Daya — Kesiapan Bahan, Alat & Tenaga'],
        'kepemimpinan'     => ['KP', 'Kepemimpinan — Arahan & Pemantauan Kerja'],
        'lingkungan_kerja' => ['LK', 'Lingkungan Kerja — Kenyamanan & Keselamatan'],
        'nilai_organisasi' => ['NO', 'Nilai Organisasi — Kejujuran & Komitmen Layanan'],
        'stabilitas'       => ['ST', 'Stabilitas Operasional — Kesiapan Hadapi Gangguan'],
        'kinerja'          => ['KN', 'Kinerja Usaha — Pencapaian Target & Kualitas'],
    ];

    $barsHtml = '';
    foreach ($factorMeta as $key => [$abbr, $label]) {
        $score = (int)($answers[$key] ?? 0);
        $pct = max(0, min(100, $score * 20));
        $barColor = $score >= 4 ? '#1f6f52' : ($score === 3 ? '#c98223' : '#c04438');
        $barsHtml .= '<div style="margin-bottom:14px;">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom:5px;"><tr>'
            . '<td style="font-size:13px;line-height:1.45;color:#1b332b;"><strong style="color:#257b5c;">' . $abbr . '</strong> ' . emailEsc($label) . '</td>'
            . '<td align="right" style="font-size:13px;font-weight:800;color:#143c32;white-space:nowrap;padding-left:10px;">' . $score . ' / 5</td>'
            . '</tr></table>'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#e6ede2;border-radius:99px;overflow:hidden;height:8px;"><tr>'
            . '<td style="width:' . $pct . '%;background:' . $barColor . ';height:8px;font-size:1px;line-height:1px;">&nbsp;</td>'
            . ($pct < 100 ? '<td style="height:8px;font-size:1px;line-height:1px;">&nbsp;</td>' : '')
            . '</tr></table>'
            . '</div>';
    }

    $hermesHtml = '';
    $hermes = $result['hermes'] ?? null;
    if (is_array($hermes) && !empty($hermes['rangkuman'])) {
        $actionsList = '';
        if (!empty($hermes['prioritas_faktor']) && is_array($hermes['prioritas_faktor'])) {
            foreach ($hermes['prioritas_faktor'] as $fKey => $item) {
                $fName = explode(' — ', $factorMeta[$fKey][1] ?? $fKey)[0];
                $tindakan = (string)($item['tindakan'] ?? '');
                if ($tindakan !== '') {
                    $actionsList .= '<li style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#274239;"><strong>' . emailEsc($fName) . ':</strong> ' . emailEsc($tindakan) . '</li>';
                }
            }
        }
        $hermesHtml = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f6f9f3;border:1px solid #dce6d6;border-radius:14px;margin:20px 0 4px;">'
            . '<tr><td style="padding:18px 20px;">'
            . '<div style="font-size:14px;font-weight:800;color:#143c32;margin-bottom:8px;">Ringkasan &amp; Rekomendasi AI</div>'
            . '<p style="margin:0 0 10px;font-size:13px;line-height:1.65;color:#274239;">' . emailEsc($hermes['rangkuman']) . '</p>'
            . ($actionsList !== '' ? '<ul style="margin:8px 0 0;padding-left:18px;">' . $actionsList . '</ul>' : '')
            . '</td></tr></table>';
    }

    $resultUrl = appPublicBaseUrl() . '#result/' . $assessmentId;
    $body = '<div style="font-size:14px;line-height:1.75;color:#274239;margin-bottom:18px;">'
        . '<strong>UMKM:</strong> ' . emailEsc($business) . ' (' . emailEsc($sector) . ')<br>'
        . '<strong>Waktu evaluasi:</strong> ' . emailEsc($periodeLabel) . '<br>'
        . '<strong>Diisi oleh:</strong> ' . emailEsc($filler)
        . '</div>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f6ec;border:1px solid #d5e3cd;border-radius:14px;margin:0 0 24px;">'
        . '<tr><td style="padding:20px 22px;">'
        . '<div style="font-size:13px;font-weight:700;color:#4a675a;margin-bottom:6px;">Total skor kesehatan usaha</div>'
        . '<div style="font-size:34px;font-weight:800;color:#143c32;line-height:1.15;margin-bottom:10px;">' . $total . ' <span style="font-size:18px;font-weight:600;color:#597367;">/ 30</span>'
        . ' <span style="font-size:14px;font-weight:600;color:#597367;">(rata-rata ' . $avgFive . ' / 5)</span></div>'
        . '<div style="font-size:13px;color:#3b584b;">Kategori kesehatan: '
        . '<span style="display:inline-block;padding:4px 12px;border-radius:99px;background:' . $badgeBg . ';color:' . $badgeColor . ';font-weight:800;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">'
        . emailEsc($statusLabel) . '</span></div>'
        . '</td></tr></table>'
        . '<div style="font-size:16px;font-weight:800;color:#143c32;margin-bottom:14px;">Skor enam faktor</div>'
        . $barsHtml
        . $hermesHtml
        . emailHtmlButton('Lihat Detail Hasil Evaluasi', $resultUrl);

    return [
        'Laporan Evaluasi Usaha: ' . $business . ' (' . $total . '/30 · ' . $statusLabel . ')',
        emailHtmlShell('Laporan Evaluasi Kesehatan Usaha', $body, 'Laporan otomatis hasil evaluasi kesehatan usaha NadiUMKM'),
    ];
}
