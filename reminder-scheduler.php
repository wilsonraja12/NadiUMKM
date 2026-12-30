<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reminderResponse(array $result, int $status = 200): never {
    http_response_code($status);
    echo json_encode($result, JSON_THROW_ON_ERROR);
    exit;
}

function dueReminderRecipients(PDO $db, DateTimeImmutable $now): array {
    $earliest = $now->modify('-9 minutes');
    $query = $db->prepare(
        "SELECT due.owner_id, due.scheduled_at, due.business_name, due.email, due.email_hash, due.can_assess, due.can_report
         FROM (
             SELECT r.owner_id, TIMESTAMP(d.day, r.send_time) AS scheduled_at, owner.business_name,
                    recipients.email, recipients.can_assess, recipients.can_report,
                    CONVERT(SHA2(recipients.email, 256) USING ascii) COLLATE ascii_bin AS email_hash
             FROM (SELECT CAST(? AS DATE) AS day UNION SELECT CAST(? AS DATE)) d
             JOIN team_reminders r ON r.enabled = 1 AND r.weekday = WEEKDAY(d.day) + 1
             JOIN users owner ON owner.id = r.owner_id
             JOIN (
                 SELECT accounts.owner_id, accounts.email,
                        MAX(accounts.can_assess) AS can_assess, MAX(accounts.can_report) AS can_report
                 FROM (
                     SELECT id AS owner_id, CONVERT(LOWER(TRIM(email)) USING utf8mb4) COLLATE utf8mb4_bin AS email,
                            1 AS can_assess, 1 AS can_report FROM users
                     UNION ALL
                     SELECT owner_id, CONVERT(LOWER(TRIM(email)) USING utf8mb4) COLLATE utf8mb4_bin, can_assess, can_report
                     FROM team_members WHERE status = 'approved'
                 ) accounts
                 GROUP BY accounts.owner_id, accounts.email
             ) recipients ON recipients.owner_id = r.owner_id
             LEFT JOIN site_admins admin ON admin.user_id = r.owner_id
             WHERE admin.user_id IS NULL
         ) due
         LEFT JOIN team_reminder_deliveries sent
           ON sent.owner_id = due.owner_id AND sent.scheduled_at = due.scheduled_at
           AND sent.email_hash = due.email_hash
         WHERE due.scheduled_at BETWEEN ? AND ? AND sent.owner_id IS NULL
         ORDER BY due.scheduled_at, due.owner_id, due.email_hash
         LIMIT 40"
    );
    $query->execute([
        $earliest->format('Y-m-d'), $now->format('Y-m-d'),
        $earliest->format('Y-m-d H:i:s'), $now->format('Y-m-d H:i:s'),
    ]);
    return $query->fetchAll();
}

function dispatchReminderBatch(PDO $db, array $recipients, string $url, string $secret): array {
    $result = ['sent' => 0, 'retry_pending' => 0, 'unconfirmed' => 0, 'invalid_addresses' => 0];
    $hosted = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $claim = $hosted
        ? $db->prepare('INSERT OR IGNORE INTO team_reminder_deliveries (owner_id, scheduled_at, email_hash)
            SELECT ?, ?, ? WHERE EXISTS (
                SELECT 1 FROM hosted_schedules WHERE owner_id=? AND weekday=? AND send_time=?
                AND business_name=? AND recipients=?
            )')
        : $db->prepare('INSERT IGNORE INTO team_reminder_deliveries (owner_id, scheduled_at, email_hash) VALUES (?, ?, ?)');
    $record = $db->prepare('UPDATE team_reminder_deliveries SET status = ? WHERE owner_id = ? AND scheduled_at = ? AND email_hash = ?');
    $release = $db->prepare('DELETE FROM team_reminder_deliveries WHERE owner_id = ? AND scheduled_at = ? AND email_hash = ?');

    foreach (array_chunk($recipients, 10) as $batch) {
        $multi = curl_multi_init();
        $requests = [];
        foreach ($batch as $recipient) {
            $email = $recipient['email'];
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strpbrk($email, ",;\r\n") !== false) {
                $result['invalid_addresses']++;
                continue;
            }
            $key = [$recipient['owner_id'], $recipient['scheduled_at'], $recipient['email_hash']];
            $claim->execute($hosted
                ? [...$key, $recipient['owner_id'], $recipient['weekday'], $recipient['send_time'],
                    $recipient['business_name'], $recipient['recipient_snapshot']]
                : $key);
            if ($claim->rowCount() !== 1) continue;

            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_POSTFIELDS => json_encode([
                    'email' => $email,
                    'business_name' => $recipient['business_name'],
                    'scheduled_at' => $recipient['scheduled_at'],
                    'can_assess' => (bool) $recipient['can_assess'],
                    'can_report' => (bool) $recipient['can_report'],
                ], JSON_THROW_ON_ERROR),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Nadi-Reminder-Key: ' . $secret],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            ]);
            curl_multi_add_handle($multi, $curl);
            $requests[] = [$curl, $key];
        }
        do {
            $status = curl_multi_exec($multi, $running);
            if ($running && $status === CURLM_OK && curl_multi_select($multi, 0.25) === -1) usleep(10000);
        } while ($running && $status === CURLM_OK);
        $errors = [];
        while (($completed = curl_multi_info_read($multi)) !== false) {
            $errors[spl_object_id($completed['handle'])] = $completed['result'];
        }
        foreach ($requests as [$curl, $key]) {
            $code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $error = $errors[spl_object_id($curl)] ?? null;
            $response = curl_multi_getcontent($curl);
            $data = is_string($response) ? json_decode($response, true) : null;
            if ($code >= 200 && $code < 300 && ($data['sent'] ?? false) === true) {
                $record->execute(['sent', ...$key]);
                $result['sent']++;
            } elseif (in_array($error, [CURLE_COULDNT_RESOLVE_HOST, CURLE_COULDNT_CONNECT], true)
                || in_array($code, [401, 403, 404], true)) {
                $release->execute($key);
                $result['retry_pending']++;
            } else {
                // Gmail may have sent the message before the response was lost.
                $record->execute(['unconfirmed', ...$key]);
                $result['unconfirmed']++;
            }
            curl_multi_remove_handle($multi, $curl);
        }
        curl_multi_close($multi);
    }
    return $result;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== realpath(__FILE__)) return;
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') reminderResponse(['success' => false], 405);

try {
    $configPath = __DIR__ . '/private/config.php';
    $config = is_file($configPath) ? require $configPath : [];
    $secret = $config['reminder_webhook_key'] ?? '';
    if (!is_string($secret) || !preg_match('/^[A-Za-z0-9_-]{24,128}$/D', $secret)
        || !hash_equals($secret, $_SERVER['HTTP_X_NADI_REMINDER_KEY'] ?? '')) {
        reminderResponse(['success' => false], 403);
    }

    $db = new PDO(
        'mysql:host=' . $config['db_host'] . ';port=' . (int) $config['db_port']
            . ';dbname=' . $config['db_name'] . ';charset=utf8mb4',
        $config['db_user'], $config['db_password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    require __DIR__ . '/private/hosted-reminder-store.php';
    $hostedDb = hostedReminderStore();
    $hostedRecipients = dueHostedReminders($hostedDb, $now);
    $recipients = dueReminderRecipients($db, $now);

    // An explicit dispatch flag distinguishes the scheduler from a dry run.
    $payload = json_decode(file_get_contents('php://input', false, null, 0, 1024), true);
    if (($payload['dispatch'] ?? false) !== true) {
        reminderResponse(['success' => true, 'dry_run' => true, 'due' => count($recipients), 'hosting_due' => count($hostedRecipients)]);
    }

    $url = $config['reminder_webhook_url'] ?? '';
    $target = is_string($url) ? parse_url($url) : false;
    $local = in_array($target['host'] ?? '', ['localhost', '127.0.0.1'], true);
    if (!isset($target['host']) || (($target['scheme'] ?? '') !== 'https'
        && !($local && ($target['scheme'] ?? '') === 'http'))) {
        reminderResponse(['success' => false, 'message' => 'Webhook pengingat belum dikonfigurasi.'], 503);
    }

    set_time_limit(75);
    $hosted = dispatchReminderBatch($hostedDb, $hostedRecipients, $url, $secret);
    $result = dispatchReminderBatch($db, $recipients, $url, $secret);
    $ok = $result['retry_pending'] + $result['unconfirmed'] + $result['invalid_addresses']
        + $hosted['retry_pending'] + $hosted['unconfirmed'] + $hosted['invalid_addresses'] === 0;
    reminderResponse(['success' => $ok, 'due' => count($recipients), ...$result,
        'hosting_due' => count($hostedRecipients), 'hosting' => $hosted], $ok ? 200 : 502);
} catch (Throwable $error) {
    error_log('NadiUMKM reminder scheduler error (' . get_class($error) . ', ' . $error->getCode() . ')');
    reminderResponse(['success' => false, 'message' => 'Penjadwal gagal memproses pengingat.'], 500);
}
