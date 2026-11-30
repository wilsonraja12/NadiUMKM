<?php
declare(strict_types=1);

function registrationEmail(array $body): string {
    $email = strtolower(textField($body, 'email', 190));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strpbrk($email, ",;<>\r\n") !== false) {
        fail('Masukkan satu alamat email yang valid.');
    }
    return $email;
}

function sendRegistrationCode(array $body): never {
    global $cfg;
    $email = registrationEmail($body);
    $role = $body['role'] ?? null;
    if (!in_array($role, ['owner', 'employee'], true)) fail('Pilih peran pendaftaran.');
    $owner = null;
    if ($role === 'employee') {
        $owner = filter_var($body['owner_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if (!$owner) fail('Pilih UMKM tempatmu bekerja.');
        $q = db()->prepare('SELECT u.id FROM users u LEFT JOIN site_admins a ON a.user_id=u.id WHERE u.id=? AND a.user_id IS NULL');
        $q->execute([$owner]);
        if (!$q->fetchColumn()) fail('UMKM tidak tersedia.');
    }

    $url = $cfg['registration_webhook_url'] ?? '';
    if ($url === '') {
        $url = preg_replace('~/webhook/nadiumkm-pengingat-akun$~D', '/webhook/nadiumkm-verifikasi-email',
            (string)($cfg['reminder_webhook_url'] ?? ''), 1, $replaced);
        if (!$replaced) $url = '';
    }
    $secret = $cfg['reminder_webhook_key'] ?? '';
    $target = is_string($url) ? parse_url($url) : false;
    $local = in_array($target['host'] ?? '', ['localhost', '127.0.0.1'], true);
    if (!isset($target['host']) ||
        (($target['scheme'] ?? '') !== 'https' && !($local && ($target['scheme'] ?? '') === 'http')) ||
        !is_string($secret) || !preg_match('/^[A-Za-z0-9_-]{24,128}$/D', $secret) ||
        !function_exists('curl_init')) {
        fail('Pengiriman kode belum terhubung. Hubungi pengelola NadiUMKM.', 503);
    }

    if (time() - (int)($_SESSION['registration_last_send'] ?? 0) < 60) {
        fail('Tunggu satu menit sebelum meminta kode lagi.', 429);
    }
    $ipKey = hash('sha256', 'registration-code:ip:'.($_SERVER['REMOTE_ADDR'] ?? 'local'));
    $emailKey = hash('sha256', 'registration-code:email:'.$email);
    throttle($ipKey, 12);
    hit($ipKey);
    throttle($ipKey, 13);
    throttle($emailKey, 4);
    hit($emailKey);
    throttle($emailKey, 5);
    $_SESSION['registration_last_send'] = time();
    $code = (string)random_int(100000, 999999);
    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_POSTFIELDS => json_encode(['email'=>$email, 'code'=>$code], JSON_THROW_ON_ERROR),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Nadi-Reminder-Key: '.$secret],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
    ]);
    $raw = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_HTTP_CODE);
    curl_close($request);
    $result = is_string($raw) ? json_decode($raw, true) : null;
    if ($status < 200 || $status >= 300 || ($result['sent'] ?? false) !== true) {
        fail('Pengiriman kode belum bisa dikonfirmasi. Coba lagi dalam satu menit.', 502);
    }
    $_SESSION['registration_verification'] = [
        'email'=>$email, 'role'=>$role, 'owner'=>$owner, 'hash'=>password_hash($code, PASSWORD_DEFAULT),
        'expires_at'=>time()+600, 'attempts'=>0,
    ];
    reply(['success'=>true]);
}

function requireRegistrationCode(array $body, string $email, string $role, ?int $owner = null): void {
    $pending = $_SESSION['registration_verification'] ?? [];
    if (($pending['expires_at'] ?? 0) <= time()) {
        unset($_SESSION['registration_verification']);
        fail('Minta kode verifikasi email terlebih dahulu. Kode berlaku 10 menit.');
    }
    if ($pending['email'] !== $email || $pending['role'] !== $role || $pending['owner'] !== $owner) {
        fail('Minta kode baru untuk alamat email dan pilihan pendaftaran ini.');
    }
    $code = $body['verification_code'] ?? null;
    if (!is_string($code) || !preg_match('/^[0-9]{6}$/D', $code) || !password_verify($code, $pending['hash'])) {
        if (++$_SESSION['registration_verification']['attempts'] >= 5) {
            unset($_SESSION['registration_verification']);
            fail('Batas percobaan kode tercapai. Minta kode baru.', 429);
        }
        fail('Kode verifikasi salah. Periksa enam angka yang dikirim ke email.');
    }
}
