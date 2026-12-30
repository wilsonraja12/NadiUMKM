<?php
declare(strict_types=1);

function hostedReminderStore(string $path = 'C:/xampp/nadiumkm-hosted-reminders.sqlite'): PDO {
    $db = new PDO('sqlite:'.$path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA busy_timeout=5000');
    $db->exec('CREATE TABLE IF NOT EXISTS hosted_schedules (
        owner_id TEXT PRIMARY KEY, weekday INTEGER NOT NULL, send_time TEXT NOT NULL,
        business_name TEXT NOT NULL, recipients TEXT NOT NULL
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS team_reminder_deliveries (
        owner_id TEXT NOT NULL, scheduled_at TEXT NOT NULL, email_hash TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT \'sending\',
        PRIMARY KEY(owner_id,scheduled_at,email_hash)
    )');
    return $db;
}

function storeHostedReminder(PDO $db, array $data): void {
    $id = $data['owner_id'] ?? '';
    if (!is_string($id) || !preg_match('/^[a-f0-9]{64}$/D', $id)) throw new InvalidArgumentException();
    if (($data['enabled'] ?? null) === false) {
        $db->prepare('DELETE FROM hosted_schedules WHERE owner_id=?')->execute([$id]);
        return;
    }
    $day = $data['weekday'] ?? 0;
    $time = $data['send_time'] ?? null;
    $name = $data['business_name'] ?? null;
    $recipients = $data['recipients'] ?? null;
    if (($data['enabled'] ?? null) !== true || !is_int($day) || $day < 1 || $day > 7
        || !is_string($time) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]:00$/D', $time)
        || !is_string($name) || mb_strlen($name) > 100
        || !is_array($recipients) || !array_is_list($recipients) || !$recipients) throw new InvalidArgumentException();
    $unique = [];
    foreach ($recipients as $recipient) {
        $email = $recipient['email'] ?? '';
        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strpbrk($email, ",;\r\n") !== false
            || !is_bool($recipient['can_report'] ?? null) || !is_bool($recipient['can_assess'] ?? null)) {
            throw new InvalidArgumentException();
        }
        $email = strtolower($email);
        $unique[$email] ??= ['email'=>$email,'can_report'=>false,'can_assess'=>false];
        $unique[$email]['can_report'] = $unique[$email]['can_report'] || $recipient['can_report'];
        $unique[$email]['can_assess'] = $unique[$email]['can_assess'] || $recipient['can_assess'];
    }
    $db->prepare('INSERT INTO hosted_schedules VALUES (?,?,?,?,?)
        ON CONFLICT(owner_id) DO UPDATE SET weekday=excluded.weekday, send_time=excluded.send_time,
        business_name=excluded.business_name, recipients=excluded.recipients')
        ->execute([$id,$day,$time,$name,json_encode(array_values($unique),JSON_THROW_ON_ERROR)]);
}

function dueHostedReminders(PDO $db, DateTimeImmutable $now): array {
    $earliest = $now->modify('-9 minutes');
    $schedule = $db->prepare('SELECT * FROM hosted_schedules WHERE weekday=? AND send_time BETWEEN ? AND ? ORDER BY send_time,owner_id');
    $recorded = $db->prepare('SELECT email_hash FROM team_reminder_deliveries WHERE owner_id=? AND scheduled_at=?');
    $due = [];
    for ($day = $earliest->setTime(0,0); $day <= $now; $day = $day->modify('+1 day')) {
        $date = $day->format('Y-m-d');
        $schedule->execute([(int)$day->format('N'),
            $date === $earliest->format('Y-m-d') ? $earliest->format('H:i:s') : '00:00:00',
            $date === $now->format('Y-m-d') ? $now->format('H:i:s') : '23:59:59']);
        foreach ($schedule->fetchAll() as $row) {
            $scheduled = $date.' '.$row['send_time'];
            $recorded->execute([$row['owner_id'],$scheduled]);
            $sent = array_fill_keys($recorded->fetchAll(PDO::FETCH_COLUMN), true);
            foreach (json_decode($row['recipients'],true,512,JSON_THROW_ON_ERROR) as $recipient) {
                $hash = hash('sha256',$recipient['email']);
                if (isset($sent[$hash])) continue;
                $due[] = [...$recipient, 'owner_id'=>$row['owner_id'], 'scheduled_at'=>$scheduled,
                    'email_hash'=>$hash, 'business_name'=>$row['business_name'],
                    'weekday'=>(int)$row['weekday'], 'send_time'=>$row['send_time'],
                    'recipient_snapshot'=>$row['recipients']];
                if (count($due) === 40) return $due;
            }
        }
    }
    return $due;
}
