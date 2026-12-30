<?php
declare(strict_types=1);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
$configPath = __DIR__ . '/private/config.php';
$cfg = is_file($configPath) ? require $configPath : [];
ini_set('session.use_strict_mode', '1');
session_name('nadiumkm_v2_session');
session_set_cookie_params(['httponly'=>true, 'secure'=>(bool)($cfg['secure_cookie'] ?? false), 'samesite'=>'Lax', 'path'=>'/']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
if (isset($_SESSION['last_active']) && time() - $_SESSION['last_active'] > 7200) {
    unset($_SESSION['uid'], $_SESSION['member_id']);
    session_regenerate_id(true);
}
$_SESSION['last_active'] = time();
const FACTORS = ['sumber_daya','kepemimpinan','lingkungan_kerja','nilai_organisasi','stabilitas','kinerja'];
const SECTORS = ['Kuliner','Perdagangan','Jasa','Fashion','Kriya','Pertanian','Lainnya'];
function reply(array $data, int $status=200): never { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function fail(string $message, int $status=422): never { reply(['success'=>false,'message'=>$message], $status); }
function db(): PDO {
    global $cfg;
    static $pdo;
    if (!$cfg) fail('Pengaturan aplikasi belum selesai. Ikuti PANDUAN pemasangan.',503);
    if (!$pdo) {
        $pdo = new PDO('mysql:host='.$cfg['db_host'].';port='.(int)$cfg['db_port'].';dbname='.$cfg['db_name'].';charset=utf8mb4', $cfg['db_user'], $cfg['db_password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}
function webhookUrlAllowed(mixed $url): bool {
    if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL)) return false;
    $target = parse_url($url);
    if (!$target || isset($target['user']) || isset($target['pass'])) return false;
    return $target['scheme'] === 'https' ||
        ($target['scheme'] === 'http' && in_array($target['host'], ['localhost','127.0.0.1','[::1]'], true));
}
function textField(array $b,string $key,int $max): string {
    $s = $b[$key] ?? null;
    if (!is_string($s) || trim($s)==='' || mb_strlen(trim($s))>$max) fail('Lengkapi '.$key.' dengan benar (maksimal '.$max.' karakter).');
    return trim($s);
}
function ensureAvatarColumn(): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;
    try { db()->exec('ALTER TABLE users ADD COLUMN avatar_data MEDIUMTEXT NULL'); } catch (PDOException) {}
}
function validateAvatarData(mixed $raw): ?string {
    if ($raw === null || $raw === '') return null;
    if (!is_string($raw) || strlen($raw) > 52000) fail('Ukuran foto terlalu besar. Gunakan gambar yang lebih ringkas.');
    if (!preg_match('/^data:image\/(jpeg|png|webp);base64,([A-Za-z0-9+\/]+=*)$/D', $raw, $m)) {
        fail('Format foto harus JPG, PNG, atau WebP.');
    }
    $bin = base64_decode($m[2], true);
    if ($bin === false || strlen($bin) < 32 || strlen($bin) > 38000) {
        fail('Data foto tidak valid atau melebihi batas ukuran.');
    }
    if (!function_exists('getimagesizefromstring')) fail('Server belum mendukung pemeriksaan gambar.', 503);
    $info = @getimagesizefromstring($bin);
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!$info || $info[0] < 16 || $info[1] < 16 || $info[0] > 512 || $info[1] > 512 || !in_array($info['mime'] ?? '', $allowed, true)) {
        fail('Foto profil harus berupa gambar 16–512 piksel (JPG, PNG, atau WebP).');
    }
    return 'data:' . $info['mime'] . ';base64,' . base64_encode($bin);
}
function avatarFallbackPath(int $uid): string {
    return __DIR__ . '/private/avatars/owner-' . $uid . '.txt';
}
function readFallbackAvatar(int $uid): ?string {
    $file = avatarFallbackPath($uid);
    if (!is_file($file)) return null;
    $raw = @file_get_contents($file, false, null, 0, 52001);
    return is_string($raw) && str_starts_with($raw, 'data:image/') ? $raw : null;
}
function writeFallbackAvatar(int $uid, ?string $avatar): void {
    $dir = __DIR__ . '/private/avatars';
    $file = avatarFallbackPath($uid);
    if ($avatar === null) { if (is_file($file)) @unlink($file); return; }
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) fail('Gagal menyimpan foto profil.', 500);
    if (@file_put_contents($file, $avatar, LOCK_EX) === false) fail('Gagal menyimpan foto profil.', 500);
}
function profile(array $u): array {
    unset($u['password_hash']);
    $hasCol = array_key_exists('avatar_data', $u);
    $val = $hasCol && is_string($u['avatar_data']) && $u['avatar_data'] !== '' ? $u['avatar_data'] : null;
    $u['avatar_data'] = $val ?? (!$hasCol && isset($u['id']) ? readFallbackAvatar((int)$u['id']) : null);
    $u['id_umkm'] = 'UMKM'.str_pad((string)$u['id'],3,'0',STR_PAD_LEFT);
    return $u;
}
function user(): array {
    if (empty($_SESSION['uid'])) fail('Silakan masuk terlebih dahulu.',401);
    $q=db()->prepare('SELECT * FROM users WHERE id=?'); $q->execute([$_SESSION['uid']]); $u=$q->fetch();
    if (!$u) { unset($_SESSION['uid'], $_SESSION['member_id']); fail('Sesi berakhir. Silakan masuk kembali.',401); }
    if (!array_key_exists('avatar_data', $u)) {
        ensureAvatarColumn();
        $q2=db()->prepare('SELECT * FROM users WHERE id=?'); $q2->execute([$_SESSION['uid']]); $u=$q2->fetch() ?: $u;
    }
    return profile($u);
}
function rows(int $uid): array {
    $q=db()->prepare('SELECT id, request_id, answers, result, total_score, category, created_at, submitted_by FROM assessments WHERE user_id=? ORDER BY id DESC LIMIT 500');
    $q->execute([$uid]);
    return array_map(function($r){$r['answers']=json_decode($r['answers'],true);$r['result']=json_decode($r['result'],true);$r['total_score']=(int)$r['total_score'];return $r;},$q->fetchAll());
}
function assessmentRetry(int $ownerId, string $requestId, ?int $memberId, array $answers): void {
    $q=db()->prepare('SELECT id,member_id,answers FROM assessments WHERE user_id=? AND request_id=?');
    $q->execute([$ownerId,$requestId]);
    $existing=$q->fetch();
    if (!$existing) return;
    if (($existing['member_id'] === null ? null : (int)$existing['member_id']) !== $memberId || json_decode($existing['answers'],true) !== $answers) {
        fail('Identitas pengiriman sudah dipakai. Mulai penilaian baru.',409);
    }
    reply(['success'=>true,'id'=>(int)$existing['id'],'reused'=>true]);
}
function throttle(string $key, int $limit=10): void {
    $q=db()->prepare('SELECT failures,window_start FROM login_attempts WHERE identity_hash=?');$q->execute([$key]);$r=$q->fetch();
    if ($r && time()-(int)$r['window_start']<900 && (int)$r['failures'] >= $limit) fail('Terlalu banyak percobaan. Coba kembali dalam 15 menit.',429);
}
function hit(string $key): void {
    $q=db()->prepare('INSERT INTO login_attempts(identity_hash,failures,window_start) VALUES (?,1,?) ON DUPLICATE KEY UPDATE failures=IF(window_start < ?,1,failures+1), window_start=IF(window_start < ?,VALUES(window_start),window_start)');
    $q->execute([$key,time(),time()-900,time()-900]);
}
try {
    $action=$_GET['action'] ?? 'session';
    if (!is_string($action)) fail('Layanan tidak ditemukan.',404);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'POST') {
        if (!hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) fail('Sesi formulir berubah. Muat ulang halaman dan coba lagi.',403);
        $maxBytes = $action === 'profile_avatar' ? 65536 : 16000;
        if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $maxBytes) fail('Data terlalu besar.',413);
        $content = file_get_contents('php://input', false, null, 0, $maxBytes + 1);
        if ($content === false) fail('Format permintaan tidak valid.');
        if (strlen($content) > $maxBytes) fail('Data terlalu besar.',413);
        $b=json_decode($content,true);
        if (!is_array($b)) fail('Format permintaan tidak valid.');
    } else {
        if ($method !== 'GET' || !in_array($action,['session','dashboard','export','team_catalog','team_state','team_admin_state','team_admin_export','assessment_history','sus_config','sus_summary','sus_export'],true)) fail('Metode tidak diizinkan.',405);
        $b=[];
    }
    require_once __DIR__ . '/team-api.php';
    require_once __DIR__ . '/private/email-verification.php';
    require_once __DIR__ . '/private/email-templates.php';
    require_once __DIR__ . '/private/sus.php';
    $isAdmin = (bool)teamAdmin();
    if ($isAdmin && !in_array($action, [
        'session', 'login', 'logout', 'team_state', 'password_reset_send_code', 'password_reset_confirm', 'sus_config', 'sus_config_save', 'sus_summary', 'sus_export',
        'team_admin_state', 'team_admin_export', 'team_admin_reminder_broadcast', 'team_admin_reminder_schedule', 'team_admin_grant', 'team_admin_remove', 'team_admin_revoke',
    ], true)) {
        fail('Gunakan akun pemilik untuk membuka ruang usaha.',403);
    }
    if (is_string($action) && str_starts_with($action,'team_')) {
        teamAction($action,$b);
    }
    if ($action==='session') {
        reply(['success'=>true,'csrf'=>$_SESSION['csrf'],'configured'=>(bool)$cfg,'user'=>empty($_SESSION['uid'])?null:user(),'is_admin'=>$isAdmin]);
    }
    if ($action==='sus_config') reply(['success'=>true,'config'=>susLoadConfig()]);
    if ($action==='sus_config_save') { if (!$isAdmin) fail('Hanya admin yang dapat mengubah isi kuesioner SUS.',403); susSaveConfig($b); }
    if ($action==='sus_submit') { if ($isAdmin) fail('Akun admin mengelola kuesioner, bukan mengisi sebagai responden.',403); susSubmit($b); }
    if ($action==='sus_summary') { if (!$isAdmin && empty($_SESSION['uid'])) fail('Masuk terlebih dahulu untuk melihat ringkasan SUS.',403); susSummary(); }
    if ($action==='sus_export') { if (!$isAdmin && empty($_SESSION['uid'])) fail('Masuk terlebih dahulu untuk mengunduh CSV SUS.',403); susExportCsv(); }
    if ($action==='registration_send_code') sendRegistrationCode($b);
    if ($action==='password_reset_send_code') sendPasswordResetCode($b);
    if ($action==='password_reset_confirm') confirmPasswordReset($b);
    if ($action==='register') {
        $ipKey=hash('sha256','register:'.($_SERVER['REMOTE_ADDR']??'local'));throttle($ipKey,8);hit($ipKey);
        $name=textField($b,'owner_name',80);$business=textField($b,'business_name',100);$city=textField($b,'city',80);$sector=textField($b,'sector',60);
        if (!in_array($sector,SECTORS,true)) fail('Pilih sektor usaha yang tersedia.');
        $email=registrationEmail($b);
        $password=$b['password']??'';
        if (!is_string($password)||mb_strlen($password)<7||strlen($password)>72||!preg_match('/[0-9]/',$password)) fail('Gunakan minimal 7 karakter dan setidaknya satu angka (0–9), maksimal 72 byte.');
        if ($password!==($b['password_confirm']??null)) fail('Ulangi kata sandi yang sama.');
        if (($b['consent']??false)!==true) fail('Setujui penyimpanan data akun terlebih dahulu.');
        requireRegistrationCode($b,$email,'owner');
        $q=db()->prepare('INSERT INTO users(owner_name,email,password_hash,business_name,sector,city) VALUES (?,?,?,?,?,?)');
        try {$q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$business,$sector,$city]);}
        catch(PDOException $e){if ($e->getCode()==='23000') fail('Email sudah digunakan. Silakan masuk dengan akun tersebut.');throw $e;}
        unset($_SESSION['member_id']);
        unset($_SESSION['registration_verification']);
        $_SESSION['uid']=(int)db()->lastInsertId();session_regenerate_id(true);
        $newOwner = user();
        try {
            [$welcomeSubj, $welcomeHtml] = emailHtmlWelcomeOwner($newOwner);
            sendHtmlEmailNotification($newOwner['email'], $welcomeSubj, $welcomeHtml);
        } catch (Throwable) {}
        reply(['success'=>true,'user'=>$newOwner],201);
    }
    if ($action==='login') {
        $email=strtolower(textField($b,'email',190));$password=$b['password']??'';
        if (!is_string($password)||strlen($password)>72) fail('Email atau kata sandi tidak cocok.',401);
        $key=hash('sha256','email:'.$email);$ipKey=hash('sha256','login:'.($_SERVER['REMOTE_ADDR']??'local'));
        throttle($key);throttle($ipKey,40);
        $q=db()->prepare('SELECT id,password_hash FROM users WHERE email=?');$q->execute([$email]);$r=$q->fetch();
        $valid=password_verify($password,$r['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
        if (!$r || !$valid) {hit($key);hit($ipKey);fail('Email atau kata sandi tidak cocok.',401);}
        db()->prepare('DELETE FROM login_attempts WHERE identity_hash=?')->execute([$key]);
        unset($_SESSION['member_id']);
        $destination = teamAdmin((int)$r['id']) ? 'team/admin' : 'dashboard';
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$r['id'];
        reply(['success'=>true,'user'=>user(),'destination'=>$destination]);
    }
    if ($action==='logout') {
        $_SESSION=[];session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));reply(['success'=>true,'csrf'=>$_SESSION['csrf']]);
    }
    $member = null;
    require_once __DIR__ . '/private/assessment-hermes.php';
    if (in_array($action, ['assess','assessment_ai','assessment_history'], true) && !empty($_SESSION['member_id'])) {
        $member = teamMember(includeSector: true);
        if ($member['status'] !== 'approved') fail('Riwayat dan penilaian tersedia bagi anggota aktif.',403);
        if ($action !== 'assessment_history' && !(int)$member['can_assess']) fail('Pemilik perlu memberi izin mengisi penilaian.',403);
        $u = profile([
            'id'=>$member['owner_id'],
            'business_name'=>$member['business_name'],
            'sector'=>$member['sector'],
        ]);
    } else {
        $u = user();
    }
    $uid=(int)$u['id'];
    if ($action==='assessment_history') {
        reply(['success'=>true,'member'=>$member,'assessments'=>rows($uid)]);
    }
    if ($action==='assessment_ai') hermesQuestion($b,$u,$member,$cfg);
    if ($action==='dashboard') {
        $counts = ['pending_members'=>0, 'new_reports'=>0];
        try {
            $qm = db()->prepare("SELECT COUNT(*) FROM team_members WHERE owner_id=? AND status='pending'");
            $qm->execute([$uid]);
            $qr = db()->prepare("SELECT COUNT(*) FROM team_reports WHERE owner_id=? AND status='new'");
            $qr->execute([$uid]);
            $counts = ['pending_members'=>(int)$qm->fetchColumn(), 'new_reports'=>(int)$qr->fetchColumn()];
        } catch (Throwable) {}
        reply(['success'=>true,'user'=>$u,'assessments'=>rows($uid),'team_counts'=>$counts]);
    }
    if ($action==='profile') {
        $name=textField($b,'owner_name',80);$business=textField($b,'business_name',100);$city=textField($b,'city',80);$sector=textField($b,'sector',60);
        if (!in_array($sector,SECTORS,true)) fail('Pilih sektor usaha yang tersedia.');
        $employees=$b['employees']??null;if(!is_int($employees)||$employees<0||$employees>9999) fail('Jumlah pekerja harus 0–9999.');
        db()->prepare('UPDATE users SET owner_name=?,business_name=?,sector=?,city=?,employees=? WHERE id=?')->execute([$name,$business,$sector,$city,$employees,$uid]);
        reply(['success'=>true,'user'=>user()]);
    }
    if ($action==='profile_avatar') {
        ensureAvatarColumn();
        $avatar = validateAvatarData($b['avatar_data'] ?? null);
        try {
            db()->prepare('UPDATE users SET avatar_data=? WHERE id=?')->execute([$avatar, $uid]);
            writeFallbackAvatar($uid, null);
        } catch (PDOException) {
            writeFallbackAvatar($uid, $avatar);
        }
        reply(['success'=>true,'user'=>user()]);
    }
    if ($action==='assess') {
        $id=$b['request_id']??'';if (!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)) fail('Identitas pengiriman tidak valid. Muat ulang formulir.');
        $answers=[];foreach(FACTORS as $f){$v=$b['answers'][$f]??null;if(!is_int($v)||$v<1||$v>5) fail('Isi seluruh enam faktor dengan nilai 1–5.');$answers[$f]=$v;}
        $memberId=$member ? (int)$member['id'] : null;
        assessmentRetry($uid,$id,$memberId,$answers);
        if (!function_exists('curl_init')) fail('Layanan penilaian belum siap. Pengelola perlu mengaktifkan PHP cURL.',503);
        $url = $cfg['webhook_url'] ?? '';
        if (!webhookUrlAllowed($url)) fail('Webhook penilaian belum dikonfigurasi.',503);
        $payload=['id_umkm'=>$u['id_umkm']]+$answers;
        $ch=curl_init($url);$headers=['Content-Type: application/json'];if(!empty($cfg['webhook_key']))$headers[]='X-Nadi-Key: '.$cfg['webhook_key'];
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload),CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>25,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS]);
        $raw=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$errno=curl_errno($ch);curl_close($ch);
        if($errno||$raw===false) fail('Layanan perhitungan belum dapat dihubungi. Jawaban tetap ada di formulir; coba lagi setelah layanan aktif.',503);
        $r=json_decode($raw,true);$d=$r['data']??null;$total=array_sum($answers);
        $expected=$total>=25?'SANGAT_SEHAT':($total>=19?'SEHAT':($total>=13?'CUKUP_SEHAT':'KURANG_SEHAT'));
        if($http<200||$http>=300||($r['success']??false)!==true||!is_array($d)||($d['id_umkm']??'')!==$u['id_umkm']||($d['total_skor']??null)!==$total||($d['status']??'')!==$expected) fail('Hasil layanan belum sesuai. Penilaian belum disimpan; hubungi pengelola atau coba lagi.',502);
        $labels=['SANGAT_SEHAT'=>['Sangat Sehat','Best Practice'],'SEHAT'=>['Sehat','Perlu Perhatian'],'CUKUP_SEHAT'=>['Cukup Sehat','Perlu Intervensi'],'KURANG_SEHAT'=>['Kurang Sehat','Prioritas Intervensi']];
        $result=['id_umkm'=>$u['id_umkm'],'total_skor'=>$total,'skor_maksimal'=>30,'status'=>$expected,'status_label'=>$labels[$expected][0],'label'=>$labels[$expected][1],'detail_per_faktor'=>$answers];
        if (array_key_exists('form_id',$b)) {
            $result['hermes'] = hermesAssessmentResult($b,$u,$member,$cfg,$answers,$labels[$expected][0]);
        }
        $values=[$id,json_encode($answers),json_encode($result),$total,$expected];
        try {
            if ($memberId !== null) {
                $q=db()->prepare("INSERT INTO assessments(user_id,member_id,submitted_by,request_id,answers,result,total_score,category) SELECT owner_id,id,name,?,?,?,?,? FROM team_members WHERE id=? AND owner_id=? AND status='approved' AND can_assess=1");
                $q->execute([...$values,$memberId,$uid]);
                if (!$q->rowCount()) fail('Pemilik perlu memberi izin mengisi penilaian.',403);
            } else {
                $q=db()->prepare('INSERT INTO assessments(user_id,request_id,answers,result,total_score,category) VALUES(?,?,?,?,?,?)');
                $q->execute([$uid,...$values]);
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') assessmentRetry($uid,$id,$memberId,$answers);
            throw $e;
        }
        $assessmentId = (int)db()->lastInsertId();
        $emailSent = false;
        try {
            $qo = db()->prepare('SELECT id,owner_name,email,business_name,sector FROM users WHERE id=?');
            $qo->execute([$uid]);
            $ownerRow = $qo->fetch();
            if ($ownerRow && !empty($ownerRow['email'])) {
                [$repSubj, $repHtml] = emailHtmlAssessmentReport($ownerRow, $result, $answers, $assessmentId, $member['name'] ?? null);
                $emailSent = sendHtmlEmailNotification($ownerRow['email'], $repSubj, $repHtml);
            }
        } catch (Throwable) {}
        reply(['success'=>true,'id'=>$assessmentId,'email_sent'=>$emailSent],201);
    }
    if($action==='export') {
        header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="riwayat-nadiumkm.csv"');
        $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");fputcsv($out,['ID UMKM','Tanggal (WIB)',...FACTORS,'Total','Kategori']);
        foreach(rows($uid) as $r) fputcsv($out,[$u['id_umkm'],$r['created_at'],...array_values($r['answers']),$r['total_score'],$r['result']['status_label']]);
        fclose($out);exit;
    }
    fail('Halaman layanan tidak ditemukan.',404);
} catch(Throwable $e) {
    error_log('NadiUMKM API: '.get_class($e).' code='.$e->getCode());
    fail('Layanan penyimpanan belum tersedia. Pastikan database aktif dan konfigurasi pemasangan sudah benar.',503);
}
