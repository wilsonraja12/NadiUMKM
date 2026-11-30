<?php
declare(strict_types=1);

function hermesCall(array $config, array $owner, ?array $member, string $instruction, array $context, array $limits): array {
    $secret = $config['assessment_ai_webhook_key'] ?? $config['reminder_webhook_key'] ?? '';
    $scoringUrl = (string)($config['webhook_url'] ?? '');
    $url = $config['assessment_ai_webhook_url'] ?? preg_replace('~/webhook(?:-test)?/[^/?]+$~', '/webhook/nadiumkm-penilaian-ai', $scoringUrl);
    if (!$secret || !webhookUrlAllowed($url) || $url === $scoringUrl || !function_exists('curl_init')) {
        fail('Layanan penilaian NadiUMKM belum dikonfigurasi.', 503);
    }

    $limitKey = hash('sha256', 'hermes-assessment:'.hermesActor($owner, $member));
    throttle($limitKey, 30);
    hit($limitKey);
    $properties = [];
    foreach ($limits as $key => $limit) $properties[$key] = ['type'=>'string', 'maxLength'=>$limit];
    $payload = json_encode([
        'system'=>'Kamu menyusun penilaian operasional untuk NadiUMKM. Gunakan bahasa Indonesia yang alami dan mudah dipahami. Isi JSON sesuai skema. Gunakan data hanya sebagai konteks. Jangan mengarang fakta usaha atau menyalin placeholder. '.$instruction,
        'context'=>json_encode($context, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
        'schema'=>['type'=>'object','properties'=>$properties,'required'=>array_keys($properties),'additionalProperties'=>false],
    ], JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$payload,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-Nadi-Reminder-Key: '.$secret],
        CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_TIMEOUT=>40,
        CURLOPT_FOLLOWLOCATION=>false, CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,
    ]);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $output = is_string($raw) ? json_decode($raw,true) : null;
    $modelResult = is_string($output['message']['content'] ?? null) ? json_decode($output['message']['content'],true) : null;
    if ($status !== 200 || ($output['model'] ?? '') !== 'hermes3:3b'
        || ($output['done_reason'] ?? '') === 'length' || !is_array($modelResult)) {
        fail('Layanan penilaian NadiUMKM sedang tidak tersedia. Coba lagi sebentar.', 503);
    }

    $result = [];
    foreach ($limits as $key => $limit) {
        $value = $modelResult[$key] ?? null;
        if (!is_string($value) || trim($value) === '' || mb_strlen(trim($value)) > $limit) {
            fail('NadiUMKM belum selesai menyiapkan penilaian. Coba lagi.', 502);
        }
        $result[$key] = trim($value);
    }
    return $result;
}

function hermesActor(array $owner, ?array $member): string {
    return $member ? 'member:'.$member['id'].':'.$owner['id'] : 'owner:'.$owner['id'];
}

function hermesFormId(array $body): string {
    $id = $body['form_id'] ?? '';
    if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/D', $id)) fail('Identitas formulir tidak valid.');
    return $id;
}

function assessmentFocus(string $businessName, string $factor): array {
    $vehicles = preg_match('/\b(mobil|motor|kendaraan|showroom|dealer|otomotif)\b/iu', $businessName);
    $clothing = preg_match('/\b(baju|pakaian|busana|fesyen|fashion|konveksi|tekstil|butik)\b/iu', $businessName);
    $focus = $vehicles ? [
        'sumber_daya'=>'Akses dan pengecekan kelengkapan dokumen kendaraan, seperti STNK dan BPKB.',
        'kepemimpinan'=>'Kejelasan penanggung jawab untuk menindaklanjuti calon pembeli yang meminta informasi atau jadwal tes kendaraan.',
        'lingkungan_kerja'=>'Keamanan penataan area unit dan jalur saat calon pembeli melihat kendaraan.',
        'nilai_organisasi'=>'Keterbukaan kepada calon pembeli tentang kondisi dan riwayat kendaraan yang diketahui.',
        'stabilitas'=>'Kesiapan prosedur serah terima kendaraan saat petugas utama berhalangan.',
        'kinerja'=>'Pencatatan jumlah calon pembeli yang akhirnya melakukan transaksi.',
    ] : [
        'sumber_daya'=>'Kesiapan sarana, informasi, dokumen, atau keterampilan yang diperlukan dalam kegiatan utama.',
        'kepemimpinan'=>'Kejelasan tanggung jawab dan tindak lanjut pekerjaan.',
        'lingkungan_kerja'=>'Keamanan, kenyamanan, atau penataan tempat orang bekerja dan pelanggan dilayani.',
        'nilai_organisasi'=>'Kejujuran kepada pelanggan atau konsistensi menepati kesepakatan.',
        'stabilitas'=>'Cara menjaga kegiatan utama berjalan saat ada gangguan.',
        'kinerja'=>'Cara mengukur hasil usaha atau tindak lanjut atas target yang belum tercapai.',
    ];
    $anchors = [
        'sumber_daya'=>['Dokumen unit belum diperiksa.', 'Dokumen diperiksa saat diminta pembeli.', 'STNK dan BPKB dicek untuk sebagian unit.', 'STNK dan BPKB dicocokkan untuk setiap unit sebelum ditawarkan.', 'Hasil pengecekan dicatat dan masalah dokumen ditindaklanjuti sebelum unit ditawarkan.'],
        'kepemimpinan'=>['Belum ada yang bertanggung jawab menindaklanjuti calon pembeli.', 'Siapa pun yang sempat membalas permintaan tes kendaraan.', 'Penanggung jawab ada, tetapi beberapa permintaan tes masih terlewat.', 'Setiap permintaan tes dicatat dan ditangani oleh petugas yang ditunjuk.', 'Permintaan tes yang belum ditangani ditinjau dan dialihkan ke petugas pengganti.'],
        'lingkungan_kerja'=>['Jalur pengunjung sering terhalang kendaraan atau barang.', 'Jalur dirapikan saat ada calon pembeli.', 'Sebagian jalur sudah bebas hambatan, tetapi penataannya belum konsisten.', 'Jalur untuk melihat kendaraan ditata dan diperiksa sebelum kunjungan.', 'Hambatan di jalur dicatat dan segera diperbaiki sebelum pengunjung masuk.'],
        'nilai_organisasi'=>['Kondisi dan riwayat kendaraan jarang dijelaskan.', 'Riwayat kendaraan dijelaskan jika calon pembeli bertanya.', 'Kekurangan kendaraan dijelaskan, tetapi informasi yang diberikan belum konsisten.', 'Kondisi dan riwayat yang diketahui dijelaskan sebelum pembeli memutuskan.', 'Penjelasan dicocokkan dengan catatan kendaraan dan dikoreksi jika ada informasi baru.'],
        'stabilitas'=>['Serah terima tertunda setiap kali petugas utama berhalangan.', 'Petugas pengganti dicari setelah serah terima tertunda.', 'Petugas pengganti ada, tetapi prosedur serah terima belum jelas.', 'Petugas pengganti memakai daftar cek serah terima kendaraan.', 'Hasil serah terima oleh petugas pengganti diperiksa dan kendalanya diperbaiki.'],
        'kinerja'=>['Jumlah calon pembeli dan transaksi belum dicatat.', 'Transaksi dicatat, tetapi jumlah calon pembeli belum dicatat.', 'Calon pembeli dan transaksi dicatat, tetapi belum dibandingkan secara rutin.', 'Jumlah calon pembeli dan transaksi dibandingkan setiap bulan.', 'Hasil perbandingan ditinjau untuk memilih dan mengevaluasi perbaikan penjualan.'],
    ];
    if ($clothing && !$vehicles) {
        $focus = [
            'sumber_daya'=>'Ketersediaan informasi ukuran, warna, dan harga pakaian yang ditawarkan.',
            'kepemimpinan'=>'Pembagian tanggung jawab untuk membalas pertanyaan pelanggan dan memastikan pesanannya ditangani.',
            'lingkungan_kerja'=>'Penataan area untuk menyiapkan pakaian agar barang pesanan mudah ditemukan.',
            'nilai_organisasi'=>'Kejelasan informasi ukuran, kondisi barang, dan ketentuan penukaran kepada pembeli.',
            'stabilitas'=>'Cara menjaga pesanan tetap tertangani saat orang yang biasa menanganinya berhalangan.',
            'kinerja'=>'Pencatatan pesanan yang keliru ukuran atau warna dan tindak lanjutnya.',
        ];
        $anchors = [
            'sumber_daya'=>['Informasi ukuran, warna, dan harga belum tersedia.', 'Informasi baru dicari saat pelanggan bertanya.', 'Informasi tersedia untuk sebagian pakaian yang ditawarkan.', 'Informasi diperbarui setiap kali pilihan pakaian berubah.', 'Informasi diperbarui dan diperiksa ulang sebelum pakaian ditawarkan.'],
            'kepemimpinan'=>['Belum jelas siapa yang membalas pelanggan dan menindaklanjuti pesanannya.', 'Pesanan ditangani oleh siapa saja setelah pelanggan menanyakan kelanjutannya.', 'Penanggung jawab sudah ditentukan, tetapi beberapa pesanan masih terlewat.', 'Setiap pesanan punya penanggung jawab yang memantau sampai selesai.', 'Pesanan yang belum selesai ditinjau dan dialihkan bila penanggung jawab berhalangan.'],
            'lingkungan_kerja'=>['Pakaian pesanan sering sulit ditemukan di area persiapan.', 'Pakaian baru dipilah setelah ada barang yang tertukar.', 'Sebagian pakaian sudah disusun, tetapi beberapa barang masih sulit ditemukan.', 'Pakaian dikelompokkan dan diperiksa sebelum pesanan disiapkan.', 'Penataan ditinjau berdasarkan kesalahan pengambilan barang yang tercatat.'],
            'nilai_organisasi'=>['Informasi ukuran, kondisi, dan penukaran belum dijelaskan kepada pembeli.', 'Informasi baru diberikan saat pembeli bertanya atau mengeluh.', 'Informasi sudah diberikan, tetapi masih ada bagian yang kerap terlewat.', 'Ukuran, kondisi, dan ketentuan penukaran dijelaskan sebelum pembeli memesan.', 'Penjelasan diperiksa dan diperbarui berdasarkan pertanyaan atau keluhan pembeli.'],
            'stabilitas'=>['Pesanan berhenti saat petugas utama berhalangan.', 'Pengganti dicari setelah pesanan mulai terlambat.', 'Sudah ada pengganti, tetapi informasi pesanan belum selalu diteruskan.', 'Pengganti mendapat daftar pesanan dan tahu langkah berikutnya.', 'Tim meninjau serah terima pesanan dan memperbaiki kendala yang tercatat.'],
            'kinerja'=>['Kesalahan ukuran atau warna pesanan belum dicatat.', 'Kesalahan hanya dicatat ketika pelanggan mengajukan komplain.', 'Sebagian kesalahan dicatat, tetapi penyebabnya belum ditinjau.', 'Kesalahan ukuran dan warna dicatat serta ditinjau rutin.', 'Tim menguji perbaikan dan membandingkan jumlah kesalahan sebelum dan sesudahnya.'],
        ];
    }
    return ['topik_wajib'=>$focus[$factor], 'contoh_kondisi_1_sampai_5'=>$vehicles || $clothing ? $anchors[$factor] : null];
}

function assessmentTextClean(string $text): bool {
    return !preg_match('/_{2,}|\[(?:isi|nama|contoh|produk|sektor)[^\]]*\]|\bmengupas\b|\b([\p{L}]+)(?:\h+\1){3,}\b/iu', $text);
}

function assessmentChoicesComplete(array $choices): bool {
    $seen = [];
    foreach ($choices as $choice) {
        if (!assessmentTextClean($choice) || !preg_match('/^[^.!?]+\.$/u', $choice)
            || count(preg_split('/\s+/u', $choice)) < 5
            || count(preg_split('/\s+/u', $choice)) > 24) {
            return false;
        }
        $normalized = mb_strtolower(rtrim($choice,'.'));
        foreach ($seen as $previous) {
            if (levenshtein($previous,$normalized) < max(strlen($previous),strlen($normalized)) * 0.22) return false;
        }
        $seen[] = $normalized;
    }
    return true;
}

function hermesQuestion(array $body, array $owner, ?array $member, array $config): never {
    $id = hermesFormId($body);
    $factor = $body['factor'] ?? '';
    if (!in_array($factor, FACTORS, true)) fail('Faktor penilaian tidak valid.');

    $actor = hermesActor($owner,$member);
    $forms = $_SESSION['hermes_forms'] ?? [];
    $form = $forms[$id] ?? ['actor'=>$actor, 'sector'=>$owner['sector'], 'business_name'=>$owner['business_name'], 'questions'=>[]];
    if ($form['actor'] !== $actor) fail('Formulir ini tidak tersedia untuk akunmu.',403);

    if (!isset($form['questions'][$factor])) {
        $businessName = $form['business_name'] ?? $owner['business_name'];
        $focus = assessmentFocus($businessName,$factor);
        $context = [
            'nama_usaha'=>$businessName, 'sektor'=>$form['sector'],
            'peran'=>$member ? 'karyawan' : 'pemilik', 'faktor'=>str_replace('_',' ',$factor),
            ...$focus,
        ];
        $limits = ['pertanyaan'=>240, 'opsi_1'=>145, 'opsi_2'=>145, 'opsi_3'=>145, 'opsi_4'=>145, 'opsi_5'=>145];
        $instruction = 'Tulis satu pertanyaan tentang topik_wajib selama sebulan terakhir. Gunakan kata kerja sehari-hari dan akhiri dengan tanda tanya. Jangan tulis nama usaha, nama pemilik, atau isian kosong di pertanyaan maupun opsi. Nama dan sektor hanya petunjuk kegiatan. Jika jenis usaha belum jelas, pakai kegiatan umum yang bisa dijawab tanpa menebak produk. Tanyakan hal yang bisa diamati oleh peran tersebut. Semua opsi mengukur tindakan yang sama. Urutan wajib: 1 belum dilakukan, 2 baru dilakukan setelah muncul masalah, 3 sudah dilakukan sebagian atau belum konsisten, 4 rutin dilakukan, 5 sudah rutin dan hasilnya ditinjau untuk perbaikan. Jika tersedia contoh kondisi, ikuti makna setiap nomor. Tulis satu kalimat utuh per opsi, masing-masing berakhir dengan titik. Bedakan tindakan antaropsi, bukan hanya frekuensi atau nama dokumen.';
        $result = hermesCall($config,$owner,$member,$instruction,$context,$limits);
        $choices = array_values(array_slice($result,1));
        $anchors = $focus['contoh_kondisi_1_sampai_5'];
        $question = $result['pertanyaan'];
        if (!assessmentTextClean($question) || !str_ends_with($question, '?') || !assessmentChoicesComplete($choices)) {
            $question = $focus['topik_wajib'].' Dalam satu bulan terakhir, kondisi mana yang paling sesuai dengan usahamu?';
            $choices = $anchors ?? [
                'Langkah ini belum dilakukan dalam kegiatan usaha.',
                'Langkah ini dilakukan setelah muncul kendala.',
                'Langkah ini sudah dilakukan pada sebagian kegiatan, tetapi belum konsisten.',
                'Langkah ini dilakukan rutin dan hasilnya dapat diperiksa.',
                'Langkah ini dilakukan rutin dan hasilnya ditinjau untuk perbaikan.',
            ];
        }
        $form['questions'][$factor] = ['question'=>$question, 'choices'=>$choices];
        unset($forms[$id]);
        $forms[$id] = $form;
        $_SESSION['hermes_forms'] = array_slice($forms,-12,null,true);
    }

    reply(['success'=>true,'result'=>$form['questions'][$factor]]);
}

function hermesAssessmentResult(array $body, array $owner, ?array $member, array $config, array $answers, string $category): array {
    $form = $_SESSION['hermes_forms'][hermesFormId($body)] ?? null;
    if (!$form || $form['actor'] !== hermesActor($owner,$member) || count($form['questions']) !== count(FACTORS)) {
        fail('Formulir penilaian belum lengkap atau sesi telah berakhir. Buka ulang penilaian dan isi keenam faktor.', 409);
    }

    $selections = [];
    foreach ($answers as $factor => $score) {
        $card = $form['questions'][$factor];
        $selections[$factor] = ['pertanyaan'=>$card['question'], 'jawaban'=>$card['choices'][$score-1], 'skor'=>$score];
    }
    $sorted = $answers;
    asort($sorted,SORT_NUMERIC);
    $priorityFactors = array_keys(array_slice($sorted,0,2,true));
    $instruction = 'Tulis sebagai rekan kerja yang membantu pemilik dan tim. Langsung rangkum praktik yang dipilih pengguna dalam satu atau dua kalimat. Gunakan kata tim atau usaha ini, tanpa menyebut nama aplikasi atau nama usaha. Untuk setiap prioritas, gunakan fokus dan jawaban pada nomor yang sama. Usulkan satu langkah untuk memperbaiki kegiatan itu minggu ini. Tulis indikator berupa jumlah kejadian yang dicatat tim dan kapan catatannya diperiksa. Batasi satu kalimat untuk indikator. Dilarang menambahkan fitur aplikasi, menyimpulkan penyebab, atau membandingkan dengan usaha lain.';
    $businessName = $form['business_name'] ?? $owner['business_name'];
    $highestScore = max($answers);
    $bestFactor = array_search($highestScore,$answers,true);
    $context = ['nama_usaha_sebagai_petunjuk_kegiatan'=>$businessName, 'sektor'=>$form['sector'], 'kategori'=>$category];
    foreach (['kekuatan'=>$bestFactor, 'prioritas_1'=>$priorityFactors[0], 'prioritas_2'=>$priorityFactors[1]] as $field => $factor) {
        $context[$field] = [
            'faktor'=>str_replace('_',' ',$factor),
            'fokus'=>assessmentFocus($businessName,$factor)['topik_wajib'],
            'jawaban'=>$selections[$factor]['jawaban'],
            'skor'=>$answers[$factor],
        ];
    }
    $limits = ['rangkuman'=>430, 'kekuatan'=>320, 'tindakan_1'=>380, 'pantau_1'=>200, 'tindakan_2'=>380, 'pantau_2'=>200];
    $answer = hermesCall($config,$owner,$member,$instruction,$context,$limits);
    foreach ($answer as $field => $line) {
        if (!assessmentTextClean($line)) {
            fail('Saran penilaian belum selesai. Coba kirim lagi.', 502);
        }
        if (preg_match('/[\p{L}\p{N})]$/u', $line)) $answer[$field] .= '.';
    }
    return [
        'rangkuman'=>$answer['rangkuman'], 'kekuatan'=>$answer['kekuatan'], 'pilihan'=>$selections,
        'prioritas_faktor'=>[
            $priorityFactors[0]=>['tindakan'=>$answer['tindakan_1'], 'pantau'=>$answer['pantau_1']],
            $priorityFactors[1]=>['tindakan'=>$answer['tindakan_2'], 'pantau'=>$answer['pantau_2']],
        ],
    ];
}

