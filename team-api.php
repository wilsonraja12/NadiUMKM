<?php
// Called by api.php after session, method and CSRF checks.
require_once __DIR__ . '/private/hosted-reminder-sync.php';
function teamMember(bool $includeSector = false): array {
    $q = db()->prepare('SELECT m.id,m.owner_id,m.email,m.name,m.status,m.can_report,m.can_assess,u.business_name,u.sector FROM team_members m JOIN users u ON u.id=m.owner_id LEFT JOIN site_admins a ON a.user_id=u.id WHERE m.id=? AND a.user_id IS NULL');
    $q->execute([$_SESSION['member_id'] ?? 0]);
    $member = $q->fetch();
    if (!$member) fail('Silakan masuk sebagai karyawan.', 401);
    if (!$includeSector) unset($member['sector']);
    return $member;
}

function teamReminder(int $ownerId): ?array {
    $q = db()->prepare('SELECT enabled,weekday,send_time FROM team_reminders WHERE owner_id=?');
    $q->execute([$ownerId]);
    return $q->fetch() ?: null;
}

function sendOwnerReminder(array $owner): never {
    global $cfg;
    $url = $cfg['reminder_webhook_url'] ?? '';
    $secret = $cfg['reminder_webhook_key'] ?? '';
    $target = is_string($url) ? parse_url($url) : false;
    $local = in_array($target['host'] ?? '', ['localhost', '127.0.0.1'], true);
    if (!is_array($target) || !isset($target['host']) ||
        (($target['scheme'] ?? '') !== 'https' && !($local && ($target['scheme'] ?? '') === 'http')) ||
        !is_string($secret) || !preg_match('/^[A-Za-z0-9_-]{24,128}$/D', $secret) ||
        !function_exists('curl_init')) {
        fail('Pengiriman pengingat belum terhubung. Hubungi pengelola NadiUMKM.', 503);
    }
    $email = $owner['email'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strpbrk($email, ",;\r\n") !== false) {
        fail('Alamat email akun tidak valid.');
    }

    // Keep the permitted delivery attempt tied to this account and limit rapid repeats.
    $ownerKey = hash('sha256', 'reminder:owner:' . $owner['id']);
    $ipKey = hash('sha256', 'reminder:ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));
    throttle($ownerKey, 2);
    throttle($ipKey, 5);
    hit($ownerKey);
    hit($ipKey);

    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_POSTFIELDS => json_encode([
            'email' => $email,
            'business_name' => $owner['business_name'] ?? '',
            'can_assess' => true,
            'can_report' => true,
        ], JSON_THROW_ON_ERROR),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Nadi-Reminder-Key: ' . $secret],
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
        fail('Pengiriman belum bisa dikonfirmasi. Cek kotak masuk atau hubungi pengelola.', 502);
    }
    reply(['success' => true]);
}

function teamAdmin(?int $uid = null): int {
    $uid ??= (int)($_SESSION['uid'] ?? 0);
    if (!$uid) return 0;
    try {
        $q = db()->prepare('SELECT user_id FROM site_admins WHERE user_id=?');
        $q->execute([$uid]);
        return (int)$q->fetchColumn();
    } catch (PDOException $error) {
        if ($error->getCode() === '42S02') return 0;
        throw $error;
    }
}

function assistantCompleteReply(string $answer): string {
    $answer = trim($answer);
    // A period after an ordered-list number is not a sentence boundary.
    preg_match_all('/[.!?](?=\s|$)/u', $answer, $punctuation, PREG_OFFSET_CAPTURE);
    foreach (array_reverse($punctuation[0]) as [$mark, $offset]) {
        $prefix = substr($answer, 0, $offset + strlen($mark));
        if (!preg_match('/(?:^|\R)\h*\d+\.$/u', $prefix)) return $prefix;
    }
    return '';
}

function assistantFollowUp(string $question): bool {
    return (bool)preg_match('/^(?:tolong\s+)?(?:(?:bisa\s+)?(?:jelaskan|kasih penjelasan|penjelasan)\s+(?:yang\s+)?(?:lebih\s+)?(?:spesifik|jelas|detail|rinci|lengkap)|lebih (?:spesifik|jelas|detail|rinci|lengkap)|lanjut(?:kan)?|(?:beri |kasih )?contoh(?:nya)?)(?:\s+dong)?$/iu', trim($question, " \t\n\r?!."));
}

function assistantAppAnswer(string $question, ?array $member): ?string {
    $question = mb_strtolower(preg_replace('/\s+/u', ' ', trim($question, " \t\r\n!?.,")));
    if (preg_match('/^(?:hai|halo|hello|hi)(?:\s+(?:kak|min|nadiumkm))?$/u', $question)) {
        return 'Halo! Ada yang ingin kamu tanyakan tentang laporan, penilaian usaha, atau kendala kerja sehari-hari?';
    }
    if (preg_match('/^(?:ini (?:website|web|situs|aplikasi) apa|(?:website|web|aplikasi) ini (?:apa|untuk apa)|apa itu nadiumkm|nadiumkm itu apa|fungsi (?:kamu|anda) (?:itu )?untuk apa)(?:\s+(?:ya|sih|dong))?$/u', $question)) {
        return 'NadiUMKM membantu pemilik dan karyawan mengevaluasi kondisi usaha dan mencatat kendala kerja. Pemilik bisa meninjau laporan tim dan menindaklanjuti masalah. Penilaian menghasilkan skor, rincian per aspek, dan saran tindakan yang dapat dilihat kembali di riwayat usaha.';
    }
    if (preg_match('/^(?:penilaian usaha (?:itu )?(?:untuk|buat) apa|(?:apa )?(?:fungsi|tujuan|manfaat) penilaian usaha(?: itu apa)?)(?:\s+(?:ya|sih|dong))?$/u', $question)) {
        return "Penilaian Usaha membantu tim melihat aspek pengelolaan yang sudah berjalan baik dan menentukan apa yang perlu diperbaiki. Jawab berdasarkan kondisi usaha selama satu bulan terakhir. Setelah semua aspek diisi, NadiUMKM menampilkan skor, kategori, dan saran tindakan berdasarkan pilihanmu. Kamu bisa membandingkan hasilnya dengan penilaian sebelumnya di Riwayat penilaian.";
    }
    if ($member && preg_match('/^(?:apa (?:yang )?harus saya lakukan|saya (?:harus|bisa) (?:ngapain|apa|melakukan apa)) sebagai karyawan(?: di (?:website |aplikasi )?nadiumkm(?: ini)?)?$/u', $question)) {
        $actions = ['Buka Jadwal laporan untuk melihat jadwal yang ditetapkan pemilik.'];
        if ((int)$member['can_report'] === 1) $actions[] = 'Buka Laporan saya untuk mencatat kendala dan tindakan yang sudah dilakukan.';
        if ((int)$member['can_assess'] === 1) $actions[] = 'Isi Penilaian usaha berdasarkan kondisi bulan terakhir, lalu tinjau hasilnya di Riwayat penilaian.';
        if (count($actions) === 1) $actions[] = 'Hubungi pemilik jika kamu perlu izin mengirim laporan atau mengisi penilaian.';
        return implode("\n\n", $actions);
    }
    return null;
}

function assistantReplyRepeats(string $answer): bool {
    return preg_match('/\b([\p{L}]+)(?:[\h,]+\1){4,}\b/iu', $answer) === 1;
}

function teamAction(string $action, array $b): never {
    global $cfg;
    if ($action === 'team_catalog') {
        $q = db()->query('SELECT u.id,u.business_name,u.city FROM users u LEFT JOIN site_admins a ON a.user_id=u.id WHERE a.user_id IS NULL ORDER BY u.business_name,u.id');
        reply(['success'=>true,'businesses'=>$q->fetchAll()]);
    }
    if ($action === 'team_register' || $action === 'team_login') {
        $email = strtolower(textField($b,'email',190));
        $password = $b['password'] ?? null;
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password) || strlen($password)>72) fail('Periksa email dan kata sandi.');
        $ipKey = hash('sha256', $action.':'.($_SERVER['REMOTE_ADDR'] ?? 'local'));
        throttle($ipKey, 30);
        if ($action === 'team_register') {
            hit($ipKey);
            $owner = filter_var($b['owner_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
            if (!$owner || mb_strlen($password)<7 || !preg_match('/[0-9]/',$password)) fail('Pilih UMKM dan gunakan minimal 7 karakter dengan satu angka.');
            if ($password !== ($b['password_confirm'] ?? null)) fail('Ulangi kata sandi yang sama.');
            if (($b['consent'] ?? false) !== true) fail('Setujui penyimpanan data akun terlebih dahulu.');
            $name = textField($b,'name',80);
            $email = registrationEmail($b);
            requireRegistrationCode($b, $email, 'employee', $owner);
            $q = db()->prepare('INSERT INTO team_members(owner_id,name,email,password_hash) SELECT u.id,?,?,? FROM users u LEFT JOIN site_admins a ON a.user_id=u.id WHERE u.id=? AND a.user_id IS NULL');
            try {
                $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$owner]);
            } catch (PDOException $e) {
                if ($e->getCode()==='23000') fail('Email karyawan sudah terdaftar atau UMKM tidak tersedia.');
                throw $e;
            }
            if (!$q->rowCount()) fail('UMKM tidak tersedia.');
            unset($_SESSION['registration_verification']);
            reply(['success'=>true,'status'=>'pending'],201);
        }
        $emailKey = hash('sha256', 'employee-login:'.$email);
        throttle($emailKey);
        $q = db()->prepare('SELECT m.id,m.password_hash,m.status FROM team_members m LEFT JOIN site_admins a ON a.user_id=m.owner_id WHERE m.email=? AND a.user_id IS NULL');
        $q->execute([$email]);
        $m = $q->fetch();
        if (!password_verify($password,$m['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.') || !$m) {
            hit($ipKey);
            hit($emailKey);
            fail('Email atau kata sandi karyawan tidak cocok.',401);
        }
        if ($m['status'] === 'pending') fail('Pengajuanmu masih menunggu persetujuan pemilik UMKM.',403);
        if ($m['status'] === 'rejected') fail('Pengajuanmu ditolak. Hubungi pemilik UMKM.',403);
        if ($m['status'] !== 'approved') fail('Akses akunmu sudah dicabut. Hubungi pemilik UMKM.',403);
        db()->prepare('DELETE FROM login_attempts WHERE identity_hash=?')->execute([$emailKey]);
        unset($_SESSION['uid']);
        session_regenerate_id(true);
        $_SESSION['member_id'] = (int)$m['id'];
        reply(['success'=>true]);
    }
    if ($action === 'team_state') {
        $data = ['success'=>true,'csrf'=>$_SESSION['csrf'],'member'=>null,'owner'=>null,'members'=>[],'reports'=>[],'admin'=>false];
        if (!empty($_SESSION['uid'])) {
            if (teamAdmin()) {
                $data['admin'] = true;
                // Older dashboard bundles use owner as a signed-in marker for this route.
                $data['owner'] = user()['owner_name'];
                reply($data);
            }
            $data['owner'] = user()['business_name'];
            $q = db()->prepare('SELECT id,name,email,status,can_report,can_assess FROM team_members WHERE owner_id=? ORDER BY id DESC');
            $q->execute([$_SESSION['uid']]);
            $data['members'] = $q->fetchAll();
            $q = db()->prepare("SELECT r.*,COALESCE(m.name,'Pemilik') AS author FROM team_reports r LEFT JOIN team_members m ON m.id=r.member_id WHERE r.owner_id=? ORDER BY r.id DESC LIMIT 100");
            $q->execute([$_SESSION['uid']]);
            $data['reports'] = $q->fetchAll();
            $data['reminder'] = teamReminder((int)$_SESSION['uid']);
        } elseif (!empty($_SESSION['member_id'])) {
            $data['member'] = teamMember();
            if ($data['member']['status'] === 'approved') {
                $data['member']['id_umkm'] = 'UMKM'.str_pad((string)$data['member']['owner_id'],3,'0',STR_PAD_LEFT);
                $q = db()->prepare('SELECT * FROM team_reports WHERE member_id=? ORDER BY id DESC LIMIT 100');
                $q->execute([$data['member']['id']]);
                $data['reports'] = $q->fetchAll();
                $q = db()->prepare('SELECT id,total_score,category,created_at FROM assessments WHERE user_id=? AND member_id=? ORDER BY id DESC LIMIT 10');
                $q->execute([$data['member']['owner_id'],$data['member']['id']]);
                $data['assessments'] = $q->fetchAll();
                $reminder = teamReminder((int)$data['member']['owner_id']);
                if ($reminder && (int)$reminder['enabled'] === 1) {
                    $now = new DateTimeImmutable();
                    $days = ((int)$reminder['weekday'] - (int)$now->format('N') + 7) % 7;
                    [$hours,$minutes] = array_map('intval',explode(':',$reminder['send_time']));
                    $next = $now->modify("+$days days")->setTime($hours,$minutes);
                    if ($next < $now) $next = $next->modify('+7 days');
                    $data['next_reminder'] = $next->format(DATE_ATOM);
                }
            }
            unset($data['member']['owner_id']);
        }
        reply($data);
    }
    if ($action === 'team_chat') {
        $member = null;
        if (!empty($_SESSION['member_id'])) {
            $member = teamMember(true);
            if ($member['status'] !== 'approved') fail('Akses karyawan sudah tidak aktif.',403);
            $identity = 'member:' . $member['id'];
        } else {
            $owner = user();
            $identity = 'owner:' . $owner['id'];
        }
        $message = textField($b,'message',1000);
        $answer = assistantAppAnswer($message, $member);
        if ($answer !== null) reply(['success'=>true,'reply'=>$answer,'truncated'=>false]);
        $topic = '';
        if (assistantFollowUp($message)) {
            $recent = $b['recent_questions'] ?? null;
            $topic = '';
            foreach (is_array($recent) ? array_reverse(array_slice($recent, -3)) : [] as $previous) {
                if (!is_string($previous)) continue;
                $previous = mb_substr(trim($previous), 0, 350, 'UTF-8');
                if ($previous !== '' && !assistantFollowUp($previous)) {
                    $topic = $previous;
                    break;
                }
            }
        }
        $url = $cfg['ai_webhook_url'] ?? '';
        if (!$url && in_array(parse_url($cfg['webhook_url'] ?? '', PHP_URL_HOST), ['localhost','127.0.0.1'], true)) {
            $url = 'http://127.0.0.1:5678/webhook/nadiumkm-ai';
        }
        if (!webhookUrlAllowed($url) || !function_exists('curl_init')) fail('Asisten AI belum terhubung. Hubungi pengelola NadiUMKM.',503);

        $key = hash('sha256', 'chat:' . $identity);
        throttle($key, 10);
        hit($key);
        session_write_close();

        $headers = ['Content-Type: application/json'];
        if (!empty($cfg['ai_webhook_key'])) $headers[] = 'X-Nadi-Key: ' . $cfg['ai_webhook_key'];
        $request = curl_init($url);
        curl_setopt_array($request, [
            CURLOPT_HTTPHEADER=>$headers,
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_CONNECTTIMEOUT=>4,
            CURLOPT_TIMEOUT=>50,
            CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,
        ]);
        $payload = [
            'message'=>$message,
            'topic'=>$topic,
            'role'=>$member ? 'karyawan' : 'pemilik',
            'business_name'=>($member ?? $owner)['business_name'],
            'sector'=>($member ?? $owner)['sector'],
            'can_report'=>!$member || (int)$member['can_report'] === 1,
            'can_assess'=>!$member || (int)$member['can_assess'] === 1,
        ];
        $ask = static function (bool $concise, int $timeout) use ($request, $payload): ?array {
            curl_setopt($request, CURLOPT_TIMEOUT, $timeout);
            curl_setopt($request, CURLOPT_POSTFIELDS, json_encode($payload + ['concise'=>$concise], JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
            $raw = curl_exec($request);
            $status = curl_getinfo($request, CURLINFO_HTTP_CODE);
            if ($raw === false || $status < 200 || $status >= 300) return null;
            $data = json_decode($raw, true);
            return is_array($data) ? $data : [];
        };
        $started = microtime(true);
        $result = $ask(false, 42);
        $repeats = is_string($result['reply'] ?? null) && assistantReplyRepeats($result['reply']);
        if (($result['truncated'] ?? false) === true || $repeats) {
            $remaining = (int)floor(50 - (microtime(true) - $started));
            if ($remaining >= 9) {
                $retry = $ask(true, $remaining);
                if (($retry['truncated'] ?? null) === false && is_string($retry['reply'] ?? null) &&
                    !assistantReplyRepeats($retry['reply']) && assistantCompleteReply($retry['reply']) === trim($retry['reply'])) {
                    $result = $retry;
                }
            }
        }
        curl_close($request);
        if ($result === null) {
            fail('Asisten AI sedang tidak tersedia. Coba lagi saat layanan aktif.',503);
        }
        $answer = $result['reply'] ?? null;
        if (!is_string($answer) || trim($answer) === '') fail('Asisten belum mengirim jawaban. Coba kirim ulang.',502);
        if (assistantReplyRepeats($answer)) fail('Asisten belum menghasilkan jawaban yang jelas. Coba kirim ulang pertanyaanmu.',502);
        $truncated = ($result['truncated'] ?? false) === true;
        if ($truncated) {
            $answer = assistantCompleteReply($answer);
            if ($answer === '') fail('Asisten belum menyelesaikan jawaban. Coba tanyakan satu hal saja.',502);
        }
        $answer = preg_replace('/\R{3,}/u', "\n\n", trim($answer));
        reply(['success'=>true,'reply'=>$answer,'truncated'=>$truncated]);
    }
    if (in_array($action, ['team_admin_state', 'team_admin_revoke', 'team_admin_grant', 'team_admin_remove'], true)) {
        $admin = teamAdmin();
        if (!$admin) fail('Akses pengelola diperlukan.',403);
        if ($action === 'team_admin_state') {
            $businesses = db()->query('SELECT u.id,u.business_name,u.city,u.owner_name,u.email FROM users u LEFT JOIN site_admins a ON a.user_id=u.id WHERE a.user_id IS NULL ORDER BY u.id DESC LIMIT 200')->fetchAll();
            $members = db()->query('SELECT m.id,m.name,m.email,m.status,u.business_name FROM team_members m JOIN users u ON u.id=m.owner_id ORDER BY m.id DESC LIMIT 200')->fetchAll();
            $activity = db()->query('SELECT a.created_at,u.owner_name,m.name,a.action FROM admin_activity a JOIN users u ON u.id=a.admin_id JOIN team_members m ON m.id=a.member_id ORDER BY a.id DESC LIMIT 100')->fetchAll();
            $admins = db()->query('SELECT u.id,u.owner_name,u.email FROM site_admins a JOIN users u ON u.id=a.user_id ORDER BY u.owner_name,u.id')->fetchAll();
            $counts = db()->query("SELECT
                (SELECT COUNT(*) FROM users u LEFT JOIN site_admins a ON a.user_id=u.id WHERE a.user_id IS NULL) AS businesses,
                (SELECT COUNT(*) FROM team_members WHERE status='approved') AS active_members,
                (SELECT COUNT(*) FROM team_members WHERE status='pending') AS pending_members")->fetch();
            reply(['success'=>true,'businesses'=>$businesses,'members'=>$members,'activity'=>$activity,'admins'=>$admins,'admin_id'=>$admin,'counts'=>$counts]);
        }
        if ($action === 'team_admin_grant' || $action === 'team_admin_remove') {
            $email = strtolower(textField($b, 'email', 190));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Masukkan alamat email yang valid.');
            $account = db()->prepare('SELECT id FROM users WHERE email=?');
            $account->execute([$email]);
            $target = (int)$account->fetchColumn();
            if (!$target) fail('Akun belum terdaftar lewat pendaftaran Pemilik.',404);
            if ($target === $admin && $action === 'team_admin_remove') fail('Minta admin lain untuk mencabut akses akunmu.');

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $adminIds = $pdo->query('SELECT user_id FROM site_admins ORDER BY user_id FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array($admin, array_map('intval', $adminIds), true)) {
                    $pdo->rollBack();
                    fail('Akses pengelola diperlukan.',403);
                }
                if (($cfg['hosted_reminder_sync'] ?? false) === true) {
                    $lock = $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
                    $lock->execute([$target]);
                    $lock->closeCursor();
                }
                if ($action === 'team_admin_grant') {
                    $pdo->prepare('INSERT INTO site_admins (user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id=user_id')->execute([$target]);
                } else {
                    $pdo->prepare('DELETE FROM site_admins WHERE user_id=?')->execute([$target]);
                }
                if (($cfg['hosted_reminder_sync'] ?? false) === true && (bool)(teamReminder($target)['enabled'] ?? false)) {
                    syncHostedReminder($target);
                }
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $error;
            }
            reply(['success'=>true]);
        }
        $id = filter_var($b['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if (!$id) fail('Pilih akun yang valid.');
        $owner = db()->prepare('SELECT owner_id FROM team_members WHERE id=?');
        $owner->execute([$id]);
        $memberOwnerId = (int)$owner->fetchColumn();
        $owner->closeCursor();
        if (!$memberOwnerId) fail('Akun tersebut tidak lagi aktif.',409);
        $revoke = static function () use ($id,$admin): void {
            $q = db()->prepare("UPDATE team_members SET status='revoked' WHERE id=? AND status='approved'");
            $q->execute([$id]);
            if (!$q->rowCount()) throw new DomainException('Akun tersebut tidak lagi aktif.');
            db()->prepare("INSERT INTO admin_activity(admin_id,member_id,action) VALUES (?,?,'Cabut akses anggota')")->execute([$admin,$id]);
        };
        if (($cfg['hosted_reminder_sync'] ?? false) === true) {
            saveWithHostedReminder($memberOwnerId, $revoke);
        } else {
            db()->beginTransaction();
            try {
                $revoke();
                db()->commit();
            } catch (DomainException $error) {
                db()->rollBack();
                fail($error->getMessage(),409);
            } catch (Throwable $error) {
                if (db()->inTransaction()) db()->rollBack();
                throw $error;
            }
        }
        reply(['success'=>true]);
    }
    if ($action === 'team_report') {
        $ownerId = (int)($_SESSION['uid'] ?? 0);
        if (!$ownerId) $member = teamMember();
        $type = $b['report_type'] ?? 'incident';
        if (!in_array($type,['incident','routine'],true)) fail('Pilih jenis laporan yang tersedia.');
        $condition = $type === 'routine' ? ($b['condition_status'] ?? null) : null;
        if ($type === 'routine' && !in_array($condition,['normal','issue'],true)) fail('Pilih kondisi usaha untuk laporan rutin.');
        $title = $type === 'routine' ? 'Laporan rutin' : textField($b,'title',120);
        $description = $condition === 'normal' && ($b['description'] ?? '') === '' ? '' : textField($b,'description',2000);
        if ($ownerId) {
            $q = db()->prepare('INSERT INTO team_reports(owner_id,title,description,report_type,condition_status) VALUES (?,?,?,?,?)');
            $q->execute([(int)user()['id'],$title,$description,$type,$condition]);
        } else {
            $q = db()->prepare("INSERT INTO team_reports(owner_id,member_id,title,description,report_type,condition_status) SELECT owner_id,id,?,?,?,? FROM team_members WHERE id=? AND status='approved' AND can_report=1");
            $q->execute([$title,$description,$type,$condition,$member['id']]);
        }
        if (!$q->rowCount()) fail('Izin mengirim laporan belum aktif. Hubungi pemilik UMKM.',403);
        reply(['success'=>true],201);
    }
    if ($action === 'team_reminder_send') sendOwnerReminder(user());
    $ownerId = (int)user()['id'];
    if ($action === 'team_reminder') {
        $day = filter_var($b['weekday'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>7]]);
        $time = $b['send_time'] ?? '';
        if (!$day || !is_string($time) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$time)) fail('Pilih hari dan jam pengingat yang valid.');
        $q = db()->prepare('INSERT INTO team_reminders(owner_id,enabled,weekday,send_time) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),weekday=VALUES(weekday),send_time=VALUES(send_time)');
        saveWithHostedReminder($ownerId, static function () use ($q,$ownerId,$b,$day,$time): void {
            $q->execute([$ownerId,($b['enabled'] ?? '') === '1' ? 1 : 0,$day,$time.':00']);
        }, scheduleSave: true);
        reply(['success'=>true]);
    }
    $id = filter_var($b['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    $status = $b['status'] ?? '';
    if (!$id) fail('Pilih data yang valid.');
    if ($action === 'team_permissions') {
        $report = $b['can_report'] ?? false;
        $assess = $b['can_assess'] ?? false;
        if (!in_array($report,[false,'1'],true) || !in_array($assess,[false,'1'],true)) fail('Pilihan izin tidak valid.');
        $q = db()->prepare("UPDATE team_members SET can_report=?,can_assess=? WHERE id=? AND owner_id=? AND status='approved'");
        saveWithHostedReminder($ownerId, static function () use ($q,$report,$assess,$id,$ownerId): void {
            $q->execute([(int)$report,(int)$assess,$id,$ownerId]);
            if ($q->rowCount()) return;
            $check = db()->prepare("SELECT 1 FROM team_members WHERE id=? AND owner_id=? AND status='approved'");
            $check->execute([$id,$ownerId]);
            if (!$check->fetchColumn()) throw new DomainException('Karyawan aktif tidak ditemukan.');
        });
        reply(['success'=>true]);
    }
    if ($action === 'team_decide') {
        $from = ['approved'=>'pending','rejected'=>'pending','revoked'=>'approved'];
        if (!is_string($status) || !isset($from[$status])) fail('Pilihan status tidak tersedia.');
        $q = db()->prepare('UPDATE team_members SET status=? WHERE id=? AND owner_id=? AND status=?');
        saveWithHostedReminder($ownerId, static function () use ($q,$status,$id,$ownerId,$from): void {
            $q->execute([$status,$id,$ownerId,$from[$status]]);
            if (!$q->rowCount()) throw new DomainException('Data tidak tersedia atau status sudah berubah.');
        });
    } elseif ($action === 'team_followup') {
        if (!in_array($status,['working','closed'],true)) fail('Pilih status tindak lanjut.');
        $notes = textField($b,'followup',2000);
        $q = db()->prepare("UPDATE team_reports SET status=?,followup=?,followed_up_at=CURRENT_TIMESTAMP WHERE id=? AND owner_id=? AND status<>'closed'");
        $q->execute([$status,$notes,$id,$ownerId]);
    } else {
        fail('Layanan tidak ditemukan.',404);
    }
    if (!$q->rowCount()) fail('Data tidak tersedia atau status sudah berubah.',409);
    reply(['success'=>true]);
}
