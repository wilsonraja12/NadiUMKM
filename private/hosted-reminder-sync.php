<?php
declare(strict_types=1);

function syncHostedReminder(int $ownerId): void {
    global $cfg;
    if (($cfg['hosted_reminder_sync'] ?? false) !== true) return;

    $schedule = db()->prepare('SELECT r.enabled,r.weekday,r.send_time,u.business_name,u.email
        FROM team_reminders r JOIN users u ON u.id=r.owner_id
        LEFT JOIN site_admins a ON a.user_id=u.id WHERE u.id=? AND a.user_id IS NULL');
    $schedule->execute([$ownerId]);
    $row = $schedule->fetch();
    $payload = [
        'owner_id'=>hash('sha256',$cfg['db_name'].':'.$ownerId),
        'enabled'=>(bool)($row['enabled'] ?? false),
    ];
    if ($payload['enabled']) {
        $members = db()->prepare("SELECT email,can_report,can_assess FROM team_members
            WHERE owner_id=? AND status='approved' ORDER BY id");
        $members->execute([$ownerId]);
        $recipients = [['email'=>$row['email'],'can_report'=>true,'can_assess'=>true]];
        foreach ($members->fetchAll() as $member) {
            $recipients[] = ['email'=>$member['email'],'can_report'=>(bool)$member['can_report'],
                'can_assess'=>(bool)$member['can_assess']];
        }
        $payload += ['weekday'=>(int)$row['weekday'],'send_time'=>$row['send_time'],
            'business_name'=>$row['business_name'],'recipients'=>$recipients];
    }
    $url = preg_replace('~/webhook/nadiumkm-pengingat-akun$~', '/webhook/nadiumkm-jadwal-hosting',
        (string)($cfg['reminder_webhook_url'] ?? ''), 1, $replaced);
    $key = $cfg['reminder_webhook_key'] ?? '';
    if (!$replaced || parse_url($url, PHP_URL_SCHEME) !== 'https' || !webhookUrlAllowed($url)
        || !is_string($key) || !preg_match('/^[A-Za-z0-9_-]{24,128}$/D', $key) || !function_exists('curl_init')) {
        throw new RuntimeException('Hosted reminder sync configuration is unavailable.');
    }
    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_POSTFIELDS=>json_encode($payload,JSON_THROW_ON_ERROR),
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-Nadi-Reminder-Key: '.$key],
        CURLOPT_CONNECTTIMEOUT=>3, CURLOPT_TIMEOUT=>8, CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_FOLLOWLOCATION=>false, CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
    ]);
    $raw = curl_exec($request);
    $status = (int)curl_getinfo($request,CURLINFO_HTTP_CODE);
    curl_close($request);
    $response = is_string($raw) ? json_decode($raw,true) : null;
    if ($status !== 200 || ($response['success'] ?? false) !== true) {
        throw new RuntimeException('Hosted reminder sync was not confirmed.');
    }
}

function saveWithHostedReminder(int $ownerId, callable $save, bool $scheduleSave = false): void {
    global $cfg;
    if (($cfg['hosted_reminder_sync'] ?? false) !== true) {
        try {
            $save();
        } catch (DomainException $error) {
            fail($error->getMessage(),409);
        }
        return;
    }
    $db = db();
    $db->beginTransaction();
    try {
        $lock = $db->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
        $lock->execute([$ownerId]);
        $lock->closeCursor();
        $save();
        if ($scheduleSave || (bool)(teamReminder($ownerId)['enabled'] ?? false)) syncHostedReminder($ownerId);
        $db->commit();
    } catch (DomainException $error) {
        if ($db->inTransaction()) $db->rollBack();
        fail($error->getMessage(),409);
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('NadiUMKM: unable to confirm hosted reminder update ('.get_class($error).').');
        fail('Perubahan belum bisa dikonfirmasi. Pastikan penjadwal dan tunnel aktif, lalu coba simpan lagi.',502);
    }
}
