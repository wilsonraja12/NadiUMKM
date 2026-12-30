<?php
declare(strict_types=1);

function registrationEmail(array $body): string {
    $email = strtolower(textField($body, 'email', 190));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strpbrk($email, ",;<>\r\n") !== false) {
        fail('Masukkan satu alamat email yang valid.');
    }
    return $email;
}

function verificationWebhookEndpoint(): array {
    global $cfg;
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
    return [$url, $secret];
}

function dispatchEmailCode(string $url, string $secret, string $email, string $code, string $purpose): void {
    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_POSTFIELDS => json_encode(['email'=>$email, 'code'=>$code, 'purpose'=>$purpose], JSON_THROW_ON_ERROR),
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
}

function sendRegistrationCode(array $body): never {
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

    [$url, $secret] = verificationWebhookEndpoint();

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
    dispatchEmailCode($url, $secret, $email, $code, 'registration');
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

function sendPasswordResetCode(array $body): never {
    $email = registrationEmail($body);
    $role = $body['role'] ?? null;
    if (!in_array($role, ['owner', 'employee'], true)) fail('Pilih peran akun.');

    [$url, $secret] = verificationWebhookEndpoint();

    if (time() - (int)($_SESSION['password_reset_last_send'] ?? 0) < 60) {
        fail('Tunggu satu menit sebelum meminta kode lagi.', 429);
    }
    $ipKey = hash('sha256', 'password-reset:ip:'.($_SERVER['REMOTE_ADDR'] ?? 'local'));
    $emailKey = hash('sha256', 'password-reset:email:'.$role.':'.$email);
    throttle($ipKey, 12);
    hit($ipKey);
    throttle($ipKey, 13);
    throttle($emailKey, 4);
    hit($emailKey);
    throttle($emailKey, 5);
    $_SESSION['password_reset_last_send'] = time();

    if ($role === 'employee') {
        $q = db()->prepare('SELECT m.id FROM team_members m LEFT JOIN site_admins a ON a.user_id=m.owner_id WHERE m.email=? AND a.user_id IS NULL');
    } else {
        $q = db()->prepare('SELECT id FROM users WHERE email=?');
    }
    $q->execute([$email]);
    $accountId = $q->fetchColumn();

    if (!$accountId) {
        unset($_SESSION['password_reset']);
        usleep(random_int(180000, 320000));
        reply(['success'=>true]);
    }

    $code = (string)random_int(100000, 999999);
    dispatchEmailCode($url, $secret, $email, $code, 'password_reset');
    $_SESSION['password_reset'] = [
        'email'=>$email, 'role'=>$role, 'target_id'=>(int)$accountId,
        'hash'=>password_hash($code, PASSWORD_DEFAULT),
        'expires_at'=>time()+600, 'attempts'=>0,
    ];
    reply(['success'=>true]);
}

function confirmPasswordReset(array $body): never {
    $ipKey = hash('sha256', 'password-reset-confirm:'.($_SERVER['REMOTE_ADDR'] ?? 'local'));
    throttle($ipKey, 15);
    hit($ipKey);

    $email = registrationEmail($body);
    $role = $body['role'] ?? null;
    if (!in_array($role, ['owner', 'employee'], true)) fail('Pilih peran akun.');

    $password = $body['password'] ?? '';
    if (!is_string($password) || mb_strlen($password) < 7 || strlen($password) > 72 || !preg_match('/[0-9]/', $password)) {
        fail('Gunakan minimal 7 karakter dan setidaknya satu angka (0–9), maksimal 72 byte.');
    }
    if ($password !== ($body['password_confirm'] ?? null)) {
        fail('Ulangi kata sandi yang sama.');
    }

    $pending = $_SESSION['password_reset'] ?? [];
    if (($pending['expires_at'] ?? 0) <= time()) {
        unset($_SESSION['password_reset']);
        fail('Minta kode verifikasi ke email terlebih dahulu. Kode berlaku 10 menit.');
    }
    if (($pending['email'] ?? '') !== $email || ($pending['role'] ?? '') !== $role) {
        fail('Kode tidak cocok dengan alamat email atau peran yang dipilih. Minta kode baru.');
    }
    $code = $body['verification_code'] ?? null;
    if (!is_string($code) || !preg_match('/^[0-9]{6}$/D', $code) || !password_verify($code, $pending['hash'])) {
        if (++$_SESSION['password_reset']['attempts'] >= 5) {
            unset($_SESSION['password_reset']);
            fail('Batas percobaan kode tercapai. Minta kode baru.', 429);
        }
        fail('Kode verifikasi salah. Periksa enam angka yang dikirim ke email.');
    }

    $newHash = password_hash($password, PASSWORD_DEFAULT);
    if ($role === 'employee') {
        $q = db()->prepare('UPDATE team_members SET password_hash=? WHERE id=? AND email=?');
        $loginKey = hash('sha256', 'employee-login:'.$email);
    } else {
        $q = db()->prepare('UPDATE users SET password_hash=? WHERE id=? AND email=?');
        $loginKey = hash('sha256', 'email:'.$email);
    }
    $q->execute([$newHash, (int)$pending['target_id'], $email]);
    db()->prepare('DELETE FROM login_attempts WHERE identity_hash=?')->execute([$loginKey]);

    unset($_SESSION['password_reset'], $_SESSION['password_reset_last_send']);
    session_regenerate_id(true);
    reply(['success'=>true]);
}
