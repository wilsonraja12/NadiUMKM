<?php
// Called by api.php after session, method and CSRF checks.
function employeeInvitePath(int $memberId): string {
    return __DIR__ . '/private/invites/member-' . $memberId . '.json';
}

function readPendingEmployeeInvite(int $memberId): ?array {
    $file = employeeInvitePath($memberId);
    if (!is_file($file)) return null;
    $raw = @file_get_contents($file);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($data) && !empty($data['hash']) && !empty($data['expires_at']) ? $data : null;
}

function clearEmployeeInvite(int $memberId): void {
    $file = employeeInvitePath($memberId);
    if (is_file($file)) @unlink($file);
}

function issueEmployeeInvite(array $owner, array $member): bool {
    $memberId = (int)$member['id'];
    $dir = __DIR__ . '/private/invites';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    $code = 'NADIUMKM-' . strtoupper(bin2hex(random_bytes(4)));
    $expiresAt = date('Y-m-d H:i:s', time() + 7 * 86400);
    $payload = [
        'hash' => password_hash($code, PASSWORD_DEFAULT),
        'expires_at' => $expiresAt,
        'created_at' => date('Y-m-d H:i:s'),
    ];
    if (@file_put_contents(employeeInvitePath($memberId), json_encode($payload, JSON_PRETTY_PRINT), LOCK_EX) === false) {
        return false;
    }
    [$subject, $html] = emailHtmlEmployeeInvite($owner, $member, $code, $expiresAt);
    return sendHtmlEmailNotification((string)$member['email'], $subject, $html);
}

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
            'app_url' => appPublicBaseUrl(),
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
    return assistantTopicAnswer($question, $member);
}

// Jawaban tetap untuk pertanyaan tentang aplikasi, termasuk pertanyaan gabungan
// seperti "ini website apa, dan apa itu perbandingan umkm". Tidak memanggil AI.
function assistantTopicAnswer(string $question, ?array $member): ?string {
    if (mb_strlen($question) > 160) return null;
    $cue = '/\b(?:apa|apakah|bagaimana|gimana|cara|caranya|untuk apa|fungsi|jelaskan|dimana|di mana|kenapa|mengapa|maksud|arti)\b/u';
    if (!preg_match($cue, $question)) return null;

    $owner = !$member;
    $topics = [
        ['/\bini\s+(?:website|web|situs|aplikasi)\s+apa\b|\b(?:website|web|situs|aplikasi)\s+ini\s+(?:apa|untuk apa)\b|\bapa itu nadiumkm\b|\bnadiumkm itu apa\b/u',
            'NadiUMKM membantu pemilik dan karyawan UMKM mengevaluasi kondisi usaha, mencatat kendala kerja, dan menindaklanjutinya.'],
        ['/\b(?:perbandingan umkm|menu perbandingan|fitur perbandingan|peringkat)\b/u',
            $owner
                ? 'Perbandingan UMKM menampilkan posisi skor terakhir usahamu dibanding 428 UMKM. Kamu bisa memilih sektor, melihat peringkat, sebaran kategori, dan rata-rata enam faktor. Data pembandingnya adalah data simulasi untuk demonstrasi, bukan hasil survei nyata. Buka dari menu Perbandingan UMKM.'
                : 'Menu Perbandingan UMKM tersedia untuk pemilik. Pemilik dapat melihat posisi skor usaha dibanding UMKM lain pada data simulasi.'],
        ['/\b(?:jadwal pengingat|pengingat laporan|atur(?:kan)? pengingat|mengatur pengingat|pengingat mingguan)\b/u',
            $owner
                ? 'Buka Tim dan laporan, pilih Jadwal pengingat, lalu pilih Aktif, hari, dan jam (WIB). Klik Simpan jadwal. Pengingat dikirim lewat email kepada pemilik dan karyawan yang sudah disetujui.'
                : 'Jadwal pengingat diatur oleh pemilik. Kamu dapat melihat jadwal yang berlaku di menu Jadwal laporan.'],
        ['/\b(?:setujui|menyetujui|persetujuan|menerima|terima|menolak|cabut|mencabut)\s+(?:akun\s+)?karyawan\b|\bkaryawan\s+(?:bergabung|mendaftar|daftar|masuk)\b|\bizin karyawan\b|\bberi(?:kan)? izin\b/u',
            $owner
                ? 'Buka Tim dan laporan, pilih Anggota. Di sana kamu dapat menyetujui atau menolak pendaftar, mengatur izin Kirim laporan dan Isi penilaian usaha, serta mencabut akses.'
                : 'Karyawan mendaftar dengan memilih UMKM, memverifikasi email, lalu menunggu persetujuan pemilik. Izin laporan dan penilaian diatur oleh pemilik.'],
        ['/\b(?:enam|6) faktor\b|\bfaktor penilaian\b|\bskor (?:dihitung|dinilai|total)\b|\bcara (?:menghitung|hitung) skor\b|\bkategori (?:kesehatan|penilaian)\b|\barti (?:kategori|sangat sehat|cukup sehat|kurang sehat)\b/u',
            'Penilaian mencakup enam faktor: sumber daya, kepemimpinan, lingkungan kerja, nilai organisasi, stabilitas, dan kinerja. Tiap faktor bernilai 1 sampai 5, sehingga total 6 sampai 30. Kategori: 6–12 Kurang Sehat, 13–18 Cukup Sehat, 19–24 Sehat, 25–30 Sangat Sehat.'],
        ['/\b(?:riwayat penilaian|unduh csv|ekspor|export|lihat hasil lama)\b/u',
            'Riwayat penilaian menyimpan evaluasi sebelumnya. Kamu dapat memfilter berdasarkan kategori, mengurutkan berdasarkan tanggal atau skor, membuka rincian hasil, dan mengunduh CSV.'],
        ['/\basisten ai\b|\bchatbot\b/u',
            'Asisten AI menjawab pertanyaan tentang kendala kerja, laporan, dan pengelolaan usaha. Jawabannya berupa saran awal dan bisa kurang tepat, jadi periksa kembali sebelum dipakai.'],
    ];
    $answers = [];
    foreach ($topics as [$pattern, $text]) {
        if (preg_match($pattern, $question)) $answers[] = $text;
    }
    return $answers ? implode("\n\n", array_slice($answers, 0, 3)) : null;
}

function assistantReplyRepeats(string $answer): bool {
    return preg_match('/\b([\p{L}]+)(?:[\h,]+\1){4,}\b/iu', $answer) === 1;
}

function teamAction(string $action, array $b): never {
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
        $q = db()->prepare('SELECT m.id,m.owner_id,m.name,m.email,m.password_hash,m.status,u.business_name,u.sector FROM team_members m JOIN users u ON u.id=m.owner_id LEFT JOIN site_admins a ON a.user_id=m.owner_id WHERE m.email=? AND a.user_id IS NULL');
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
        $pendingInvite = readPendingEmployeeInvite((int)$m['id']);
        $activated = false;
        if ($pendingInvite !== null) {
            $inviteCode = strtoupper(trim((string)($b['invite_code'] ?? '')));
            if ($inviteCode === '') {
                reply(['success'=>false,'invite_required'=>true,'message'=>'Pengajuanmu sudah disetujui! Masukkan kode undangan yang dikirim ke emailmu untuk mengaktifkan login pertama.'], 422);
            }
            if ($pendingInvite['expires_at'] < date('Y-m-d H:i:s')) {
                fail('Kode undangan sudah kedaluwarsa. Minta pemilik UMKM mengirim ulang kode undangan.', 422);
            }
            if (!password_verify($inviteCode, $pendingInvite['hash'])) {
                hit($emailKey);
                reply(['success'=>false,'invite_required'=>true,'message'=>'Kode undangan tidak cocok. Periksa kembali kode di Gmail undanganmu (contoh: NADIUMKM-XXXXXXXX).'], 422);
            }
            clearEmployeeInvite((int)$m['id']);
            $activated = true;
        }
        db()->prepare('DELETE FROM login_attempts WHERE identity_hash=?')->execute([$emailKey]);
        unset($_SESSION['uid']);
        session_regenerate_id(true);
        $_SESSION['member_id'] = (int)$m['id'];
        if ($activated) {
            try {
                [$wSubj, $wHtml] = emailHtmlWelcomeEmployee(['business_name'=>$m['business_name'],'sector'=>$m['sector']], $m);
                sendHtmlEmailNotification((string)$m['email'], $wSubj, $wHtml);
            } catch (Throwable) {}
        }
        reply(['success'=>true,'activated'=>$activated]);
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
            $data['members'] = array_map(function($row) {
                $row['invite_pending'] = $row['status'] === 'approved' && readPendingEmployeeInvite((int)$row['id']) !== null;
                return $row;
            }, $q->fetchAll());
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
        global $cfg;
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
    if (in_array($action, ['team_admin_state', 'team_admin_export', 'team_admin_reminder_broadcast', 'team_admin_reminder_schedule', 'team_admin_revoke', 'team_admin_grant', 'team_admin_remove'], true)) {
        $admin = teamAdmin();
        if (!$admin) fail('Akses pengelola diperlukan.',403);
        if ($action === 'team_admin_reminder_schedule') {
            $day = filter_var($b['weekday'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 7]]);
            $time = $b['send_time'] ?? '';
            if (!$day || !is_string($time) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $time)) {
                fail('Pilih hari dan jam pengingat yang valid.');
            }
            $enabled = ($b['enabled'] ?? '') === '1' ? 1 : 0;
            $q = db()->prepare("INSERT INTO team_reminders(owner_id,enabled,weekday,send_time)
                SELECT u.id, ?, ?, ? FROM users u LEFT JOIN site_admins a ON a.user_id=u.id WHERE a.user_id IS NULL
                ON DUPLICATE KEY UPDATE enabled=VALUES(enabled), weekday=VALUES(weekday), send_time=VALUES(send_time)");
            $q->execute([$enabled, $day, $time . ':00']);
            $count = (int)db()->query('SELECT COUNT(*) FROM users u LEFT JOIN site_admins a ON a.user_id=u.id WHERE a.user_id IS NULL')->fetchColumn();
            reply(['success' => true, 'updated' => $count, 'enabled' => $enabled === 1, 'weekday' => (int)$day, 'send_time' => $time]);
        }
        if ($action === 'team_admin_reminder_broadcast') {
            global $cfg;
            $url = $cfg['reminder_webhook_url'] ?? '';
            $secret = $cfg['reminder_webhook_key'] ?? '';
            $target = is_string($url) ? parse_url($url) : false;
            $local = in_array($target['host'] ?? '', ['localhost', '127.0.0.1'], true);
            if (!is_array($target) || !isset($target['host']) ||
                (($target['scheme'] ?? '') !== 'https' && !($local && ($target['scheme'] ?? '') === 'http')) ||
                !is_string($secret) || !preg_match('/^[A-Za-z0-9_-]{24,128}$/D', $secret) ||
                !function_exists('curl_init')) {
                fail('Pengiriman pengingat Gmail n8n belum terhubung. Periksa konfigurasi webhook pengingat.', 503);
            }
            $adminKey = hash('sha256', 'reminder:admin-broadcast:' . $admin);
            throttle($adminKey, 5);
            hit($adminKey);

            $includeMembers = !empty($b['include_members']) && $b['include_members'] !== '0';
            $owners = db()->query('SELECT u.id,u.email,u.business_name,u.owner_name FROM users u LEFT JOIN site_admins a ON a.user_id=u.id WHERE a.user_id IS NULL ORDER BY u.id ASC LIMIT 100')->fetchAll();
            $recipients = [];
            $seenEmails = [];
            foreach ($owners as $o) {
                $email = trim((string)($o['email'] ?? ''));
                $lower = strtolower($email);
                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strpbrk($email, ",;\r\n") !== false || isset($seenEmails[$lower])) continue;
                $seenEmails[$lower] = true;
                $recipients[] = [
                    'owner_id' => (int)$o['id'],
                    'email' => $email,
                    'business_name' => (string)($o['business_name'] ?? ''),
                    'role' => 'Pemilik',
                    'can_assess' => true,
                    'can_report' => true,
                ];
            }
            if ($includeMembers) {
                $members = db()->query("SELECT m.owner_id,m.email,m.can_assess,m.can_report,u.business_name FROM team_members m JOIN users u ON u.id=m.owner_id LEFT JOIN site_admins a ON a.user_id=u.id WHERE a.user_id IS NULL AND m.status='approved' AND (m.can_assess=1 OR m.can_report=1) ORDER BY m.id ASC LIMIT 200")->fetchAll();
                foreach ($members as $m) {
                    $email = trim((string)($m['email'] ?? ''));
                    $lower = strtolower($email);
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strpbrk($email, ",;\r\n") !== false || isset($seenEmails[$lower])) continue;
                    $seenEmails[$lower] = true;
                    $recipients[] = [
                        'owner_id' => (int)$m['owner_id'],
                        'email' => $email,
                        'business_name' => (string)($m['business_name'] ?? ''),
                        'role' => 'Karyawan',
                        'can_assess' => (int)$m['can_assess'] === 1,
                        'can_report' => (int)$m['can_report'] === 1,
                    ];
                }
            }
            if (!$recipients) fail('Belum ada akun UMKM terdaftar dengan alamat email valid.', 404);

            @set_time_limit(120);
            $sent = 0;
            $failed = 0;
            $details = [];
            $nowWib = date('Y-m-d H:i:s');
            foreach ($recipients as $rcpt) {
                $req = curl_init($url);
                curl_setopt_array($req, [
                    CURLOPT_POSTFIELDS => json_encode([
                        'email' => $rcpt['email'],
                        'business_name' => $rcpt['business_name'],
                        'can_assess' => $rcpt['can_assess'],
                        'can_report' => $rcpt['can_report'],
                        'app_url' => appPublicBaseUrl(),
                    ], JSON_THROW_ON_ERROR),
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Nadi-Reminder-Key: ' . $secret],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 4,
                    CURLOPT_TIMEOUT => 20,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                ]);
                $raw = curl_exec($req);
                $status = (int)curl_getinfo($req, CURLINFO_HTTP_CODE);
                curl_close($req);
                $res = is_string($raw) ? json_decode($raw, true) : null;
                $ok = $status >= 200 && $status < 300 && ($res['sent'] ?? false) === true;
                if ($ok) $sent++; else $failed++;
                try {
                    db()->prepare('INSERT IGNORE INTO team_reminder_deliveries(owner_id,scheduled_at,email_hash,status) VALUES (?,?,?,?)')
                        ->execute([$rcpt['owner_id'], $nowWib, hash('sha256', strtolower($rcpt['email'])), $ok ? 'sent' : 'unconfirmed']);
                } catch (Throwable) {}
                $details[] = [
                    'business_name' => $rcpt['business_name'],
                    'email' => $rcpt['email'],
                    'role' => $rcpt['role'],
                    'ok' => $ok,
                ];
            }
            if ($sent === 0) {
                fail('Tidak ada email pengingat yang berhasil dikonfirmasi oleh n8n. Pastikan workflow Gmail n8n aktif.', 502);
            }
            reply([
                'success' => true,
                'total' => count($recipients),
                'sent' => $sent,
                'failed' => $failed,
                'details' => $details,
            ]);
        }
        if ($action === 'team_admin_export') {
            $type = $_GET['type'] ?? 'umkm';
            if ($type === 'sus') {
                require_once __DIR__ . '/private/sus.php';
                susExportCsv();
            }
            $rows = db()->query("SELECT
                u.id, u.business_name, u.sector, u.city, u.owner_name, u.email, u.employees, u.created_at,
                COUNT(s.id) AS assessment_count,
                ROUND(AVG(s.total_score), 1) AS avg_score,
                (SELECT s2.total_score FROM assessments s2 WHERE s2.user_id=u.id ORDER BY s2.id DESC LIMIT 1) AS latest_score,
                (SELECT s2.category FROM assessments s2 WHERE s2.user_id=u.id ORDER BY s2.id DESC LIMIT 1) AS latest_category
              FROM users u
              LEFT JOIN site_admins a ON a.user_id=u.id
              LEFT JOIN assessments s ON s.user_id=u.id
              WHERE a.user_id IS NULL
              GROUP BY u.id, u.business_name, u.sector, u.city, u.owner_name, u.email, u.employees, u.created_at
              ORDER BY u.id DESC")->fetchAll();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="rekap-umkm-nadiumkm.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID UMKM', 'Nama Usaha', 'Sektor', 'Kota', 'Pemilik', 'Email', 'Pekerja', 'Terdaftar (WIB)', 'Jumlah Evaluasi', 'Rata-rata Skor', 'Skor Terakhir', 'Kategori Terakhir']);
            foreach ($rows as $r) {
                $idUmkm = 'UMKM' . str_pad((string)$r['id'], 3, '0', STR_PAD_LEFT);
                fputcsv($out, [$idUmkm, $r['business_name'], $r['sector'], $r['city'], $r['owner_name'], $r['email'], $r['employees'], $r['created_at'], $r['assessment_count'], $r['avg_score'] ?? '-', $r['latest_score'] ?? '-', $r['latest_category'] ?? '-']);
            }
            fclose($out);
            exit;
        }
        if ($action === 'team_admin_state') {
            $businesses = db()->query("SELECT
                u.id, u.business_name, u.sector, u.city, u.owner_name, u.email,
                COUNT(s.id) AS assessment_count,
                ROUND(AVG(s.total_score), 1) AS avg_score,
                (SELECT s2.total_score FROM assessments s2 WHERE s2.user_id=u.id ORDER BY s2.id DESC LIMIT 1) AS latest_score,
                (SELECT s2.category FROM assessments s2 WHERE s2.user_id=u.id ORDER BY s2.id DESC LIMIT 1) AS latest_category
              FROM users u
              LEFT JOIN site_admins a ON a.user_id=u.id
              LEFT JOIN assessments s ON s.user_id=u.id
              WHERE a.user_id IS NULL
              GROUP BY u.id, u.business_name, u.sector, u.city, u.owner_name, u.email
              ORDER BY u.id DESC LIMIT 200")->fetchAll();
            $members = db()->query('SELECT m.id,m.name,m.email,m.status,u.business_name FROM team_members m JOIN users u ON u.id=m.owner_id ORDER BY m.id DESC LIMIT 200')->fetchAll();
            $activity = db()->query('SELECT a.created_at,u.owner_name,m.name,a.action FROM admin_activity a JOIN users u ON u.id=a.admin_id JOIN team_members m ON m.id=a.member_id ORDER BY a.id DESC LIMIT 100')->fetchAll();
            $admins = db()->query('SELECT u.id,u.owner_name,u.email FROM site_admins a JOIN users u ON u.id=a.user_id ORDER BY u.owner_name,u.id')->fetchAll();
            $counts = db()->query("SELECT
                (SELECT COUNT(*) FROM users u LEFT JOIN site_admins a ON a.user_id=u.id WHERE a.user_id IS NULL) AS businesses,
                (SELECT COUNT(*) FROM team_members WHERE status='approved') AS active_members,
                (SELECT COUNT(*) FROM team_members WHERE status='pending') AS pending_members")->fetch();

            $health = [
                'total_assessments' => 0, 'avg_score' => null,
                'categories' => ['SANGAT_SEHAT'=>0, 'SEHAT'=>0, 'CUKUP_SEHAT'=>0, 'KURANG_SEHAT'=>0],
                'by_sector' => [],
                'reports_open' => 0, 'reports_closed' => 0,
            ];
            try {
                $hRow = db()->query('SELECT COUNT(*) AS total, ROUND(AVG(total_score),1) AS avg_score FROM assessments')->fetch();
                $health['total_assessments'] = (int)($hRow['total'] ?? 0);
                $health['avg_score'] = $hRow['avg_score'] !== null ? (float)$hRow['avg_score'] : null;
                foreach (db()->query('SELECT category, COUNT(*) AS total FROM assessments GROUP BY category')->fetchAll() as $cRow) {
                    if (isset($health['categories'][$cRow['category']])) $health['categories'][$cRow['category']] = (int)$cRow['total'];
                }
                $health['by_sector'] = db()->query('SELECT u.sector, COUNT(DISTINCT u.id) AS umkm, COUNT(s.id) AS evaluasi, ROUND(AVG(s.total_score),1) AS rata FROM users u INNER JOIN assessments s ON s.user_id=u.id LEFT JOIN site_admins a ON a.user_id=u.id WHERE a.user_id IS NULL GROUP BY u.sector HAVING COUNT(s.id) >= 1 ORDER BY rata DESC')->fetchAll();
                $rRow = db()->query("SELECT SUM(CASE WHEN status IN ('new','working') THEN 1 ELSE 0 END) AS terbuka, SUM(CASE WHEN status='closed' THEN 1 ELSE 0 END) AS selesai FROM team_reports")->fetch();
                $health['reports_open'] = (int)($rRow['terbuka'] ?? 0);
                $health['reports_closed'] = (int)($rRow['selesai'] ?? 0);
            } catch (Throwable) {}

            $sus = ['count' => 0, 'avg' => null];
            try {
                $sRow = db()->query('SELECT COUNT(*) AS total, ROUND(AVG(score),1) AS avg_score FROM sus_responses')->fetch();
                $sus['count'] = (int)($sRow['total'] ?? 0);
                $sus['avg'] = $sRow['avg_score'] !== null ? (float)$sRow['avg_score'] : null;
            } catch (Throwable) {}

            $reminders = ['active_schedules' => 0, 'sent_total' => 0, 'schedules' => [], 'deliveries' => []];
            try {
                $reminders['active_schedules'] = (int)db()->query('SELECT COUNT(*) FROM team_reminders WHERE enabled=1')->fetchColumn();
                $reminders['schedules'] = db()->query("SELECT r.weekday, TIME_FORMAT(r.send_time,'%H:%i') AS send_time, r.enabled, u.business_name, u.owner_name FROM team_reminders r JOIN users u ON u.id=r.owner_id ORDER BY r.enabled DESC, r.weekday, r.send_time LIMIT 100")->fetchAll();
            } catch (Throwable) {}
            try {
                $reminders['sent_total'] = (int)db()->query("SELECT COUNT(*) FROM team_reminder_deliveries WHERE status='sent'")->fetchColumn();
                $reminders['deliveries'] = db()->query('SELECT d.scheduled_at, d.status, u.business_name, u.owner_name FROM team_reminder_deliveries d JOIN users u ON u.id=d.owner_id ORDER BY d.scheduled_at DESC LIMIT 60')->fetchAll();
            } catch (Throwable) {}

            reply([
                'success'=>true, 'businesses'=>$businesses, 'members'=>$members, 'activity'=>$activity,
                'admins'=>$admins, 'admin_id'=>$admin, 'counts'=>$counts,
                'health'=>$health, 'sus'=>$sus, 'reminders'=>$reminders,
            ]);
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
                if ($action === 'team_admin_grant') {
                    $pdo->prepare('INSERT INTO site_admins (user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id=user_id')->execute([$target]);
                } else {
                    $pdo->prepare('DELETE FROM site_admins WHERE user_id=?')->execute([$target]);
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
        db()->beginTransaction();
        try {
            $q = db()->prepare("UPDATE team_members SET status='revoked' WHERE id=? AND status='approved'");
            $q->execute([$id]);
            if (!$q->rowCount()) {
                db()->rollBack();
                fail('Akun tersebut tidak lagi aktif.',409);
            }
            db()->prepare("INSERT INTO admin_activity(admin_id,member_id,action) VALUES (?,?,'Cabut akses anggota')")->execute([$admin,$id]);
            db()->commit();
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            throw $e;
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
        $q->execute([$ownerId,($b['enabled'] ?? '') === '1' ? 1 : 0,$day,$time.':00']);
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
        $q->execute([(int)$report,(int)$assess,$id,$ownerId]);
        if (!$q->rowCount()) {
            $q = db()->prepare("SELECT 1 FROM team_members WHERE id=? AND owner_id=? AND status='approved'");
            $q->execute([$id,$ownerId]);
            if (!$q->fetchColumn()) fail('Karyawan aktif tidak ditemukan.',409);
        }
        reply(['success'=>true]);
    }
    if ($action === 'team_resend_invite') {
        $q = db()->prepare("SELECT id,name,email,status FROM team_members WHERE id=? AND owner_id=? AND status='approved'");
        $q->execute([$id, $ownerId]);
        $memberRow = $q->fetch();
        if (!$memberRow) fail('Karyawan aktif tidak ditemukan.', 404);
        if (readPendingEmployeeInvite((int)$memberRow['id']) === null) {
            fail('Akun karyawan ini sudah mengaktifkan kode undangannya.', 409);
        }
        $sent = issueEmployeeInvite(user(), $memberRow);
        if (!$sent) fail('Kode undangan baru dibuat, tetapi pengiriman Gmail belum terkonfirmasi. Pastikan n8n aktif.', 502);
        reply(['success' => true, 'invite_sent' => true]);
    }
    if ($action === 'team_decide') {
        $from = ['approved'=>'pending','rejected'=>'pending','revoked'=>'approved'];
        if (!is_string($status) || !isset($from[$status])) fail('Pilihan status tidak tersedia.');
        $q = db()->prepare('UPDATE team_members SET status=? WHERE id=? AND owner_id=? AND status=?');
        $q->execute([$status,$id,$ownerId,$from[$status]]);
        if (!$q->rowCount()) fail('Data tidak tersedia atau status sudah berubah.',409);
        if ($status === 'revoked') {
            clearEmployeeInvite($id);
            reply(['success'=>true]);
        }
        if ($status === 'approved') {
            $qm = db()->prepare('SELECT id,name,email FROM team_members WHERE id=? AND owner_id=?');
            $qm->execute([$id, $ownerId]);
            $memberRow = $qm->fetch();
            $inviteSent = $memberRow ? issueEmployeeInvite(user(), $memberRow) : false;
            reply(['success'=>true, 'invite_sent'=>$inviteSent]);
        }
        reply(['success'=>true]);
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
