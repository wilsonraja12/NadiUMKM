<?php
declare(strict_types=1);

function hermesCall(array $config, array $owner, ?array $member, string $instruction, array $context, array $limits): ?array {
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
        'system'=>'Kamu menyusun penilaian operasional untuk NadiUMKM. Wajib gunakan bahasa Indonesia yang alami, jelas, dan tanpa kata bahasa Inggris dari awal sampai akhir. Isi JSON sesuai skema. Gunakan data hanya sebagai konteks. Jangan mengarang fakta usaha atau menyalin placeholder. '.$instruction,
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
    if ($raw === false || $status !== 200 || ($output['model'] ?? '') !== 'hermes3:3b') {
        fail('Layanan penilaian NadiUMKM sedang tidak tersedia. Coba lagi sebentar.', 503);
    }
    $modelResult = is_string($output['message']['content'] ?? null) ? json_decode($output['message']['content'],true) : null;
    if (($output['done_reason'] ?? '') === 'length' || !is_array($modelResult)) {
        return null;
    }

    $result = [];
    foreach ($limits as $key => $limit) {
        $value = $modelResult[$key] ?? null;
        if (!is_string($value) || trim($value) === '' || mb_strlen(trim($value)) > $limit + 40) {
            return null;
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

function assessmentProfile(string $businessName, string $sector): string {
    if (preg_match('/\b(mobil|motor|kendaraan|showroom|dealer|otomotif)\b/iu', $businessName)) return 'vehicles';
    if ($sector === 'Fashion' || preg_match('/\b(baju|pakaian|busana|fesyen|fashion|konveksi|tekstil|butik|hijab|sepatu)\b/iu', $businessName)) return 'clothing';
    if ($sector === 'Kuliner' || preg_match('/\b(warung|makan|ayam|kopi|kafe|cafe|resto|restoran|roti|kue|katering|minuman|bakso|mie|nasi|sambal|geprek|dapur|kuliner)\b/iu', $businessName)) return 'culinary';
    if ($sector === 'Jasa' || preg_match('/\b(jasa|laundry|salon|pangkas|barbershop|bengkel|servis|cuci|kursus|foto|percetakan|desain)\b/iu', $businessName)) return 'service';
    if ($sector === 'Kriya' || preg_match('/\b(kriya|kerajinan|anyam|ukir|batik|keramik|souvenir|mebel|furnitur|kayu|kulit|rajut)\b/iu', $businessName)) return 'craft';
    if ($sector === 'Pertanian' || preg_match('/\b(tani|pertanian|kebun|sayur|buah|ternak|ikan|lele|bibit|pupuk|panen|hidroponik)\b/iu', $businessName)) return 'agri';
    if ($sector === 'Perdagangan' || preg_match('/\b(toko|kelontong|grosir|eceran|minimarket|agen|distributor|kios|mart)\b/iu', $businessName)) return 'trade';
    return 'general';
}

function assessmentCatalog(): array {
    return [
        'vehicles' => [
            'sumber_daya' => [
                'focus' => 'Akses dan pengecekan kelengkapan dokumen kendaraan, seperti STNK dan BPKB.',
                'question' => 'Dalam sebulan terakhir, bagaimana tim memeriksa kelengkapan STNK dan BPKB sebelum kendaraan ditawarkan?',
                'anchors' => ['Dokumen setiap unit kendaraan belum diperiksa sebelum ditawarkan.', 'Dokumen kendaraan baru diperiksa saat diminta calon pembeli.', 'STNK dan BPKB sudah dicek untuk sebagian unit kendaraan.', 'STNK dan BPKB dicocokkan untuk setiap unit sebelum ditawarkan.', 'Hasil pengecekan dicatat dan masalah dokumen dibereskan sebelum unit ditawarkan.'],
                'improve' => 'Buat daftar cek kelengkapan STNK, BPKB, dan pajak untuk setiap unit sebelum dipajang atau ditawarkan minggu ini.',
                'maintain' => 'Pertahankan pengecekan dokumen setiap unit masuk dan perbarui catatan bila ada proses balik nama atau pajak.',
                'monitor' => 'Catat jumlah unit yang masih memiliki kendala dokumen saat diperiksa setiap akhir minggu.',
            ],
            'kepemimpinan' => [
                'focus' => 'Kejelasan penanggung jawab untuk menindaklanjuti calon pembeli yang meminta informasi atau jadwal tes kendaraan.',
                'question' => 'Dalam sebulan terakhir, seberapa jelas pembagian tugas menindaklanjuti calon pembeli dan jadwal tes kendaraan?',
                'anchors' => ['Belum ada petugas khusus yang menindaklanjuti pertanyaan calon pembeli.', 'Siapa pun yang sedang luang membalas permintaan jadwal tes kendaraan.', 'Penanggung jawab sudah ada, tetapi beberapa permintaan tes masih terlewat.', 'Setiap permintaan tes dicatat dan ditangani oleh petugas yang ditunjuk.', 'Permintaan tes yang tertunda ditinjau rutin dan dialihkan ke petugas pengganti.'],
                'improve' => 'Tunjuk penanggung jawab harian untuk mencatat dan membalas setiap permintaan informasi atau tes kendaraan.',
                'maintain' => 'Lanjutkan tinjauan harian atas daftar calon pembeli agar tidak ada jadwal kunjungan yang terlewat.',
                'monitor' => 'Catat jumlah pertanyaan calon pembeli yang belum terjawab lebih dari dua jam setiap hari.',
            ],
            'lingkungan_kerja' => [
                'focus' => 'Keamanan penataan area unit dan jalur saat calon pembeli melihat kendaraan.',
                'question' => 'Dalam sebulan terakhir, bagaimana penataan area parkir dan jalur pengunjung saat melihat unit kendaraan?',
                'anchors' => ['Jalur pengunjung melihat unit sering terhalang kendaraan atau barang.', 'Jalur baru dirapikan ketika ada calon pembeli yang datang.', 'Sebagian jalur sudah rapi, tetapi penataannya belum konsisten setiap hari.', 'Jalur untuk melihat kendaraan ditata rapi dan diperiksa sebelum buka.', 'Hambatan di area unit dicatat dan langsung dibereskan sebelum pengunjung masuk.'],
                'improve' => 'Rapikan jalur keluar-masuk unit dan beri batas area aman bagi pengunjung sebelum jam operasional dimulai.',
                'maintain' => 'Pertahankan pemeriksaan pagi pada area pajang kendaraan dan pastikan kunci unit tersimpan rapi.',
                'monitor' => 'Catat berapa kali pemindahan unit menghambat pengunjung selama satu minggu.',
            ],
            'nilai_organisasi' => [
                'focus' => 'Keterbukaan kepada calon pembeli tentang kondisi dan riwayat kendaraan yang diketahui.',
                'question' => 'Dalam sebulan terakhir, seberapa terbuka tim menjelaskan kondisi mesin, bodi, dan riwayat kendaraan kepada pembeli?',
                'anchors' => ['Kondisi dan riwayat kendaraan jarang dijelaskan kepada calon pembeli.', 'Riwayat kendaraan hanya dijelaskan apabila calon pembeli menanyakannya.', 'Kekurangan kendaraan disampaikan, tetapi penjelasannya belum seragam antartim.', 'Kondisi dan riwayat yang diketahui dijelaskan secara jujur sebelum transaksi.', 'Penjelasan dicocokkan dengan lembar inspeksi unit dan diperbarui bila ada temuan.'],
                'improve' => 'Siapkan lembar ringkas kondisi mesin, bodi, dan riwayat servis untuk disampaikan secara jujur kepada calon pembeli.',
                'maintain' => 'Pertahankan keterbukaan hasil inspeksi unit dan samakan cara penjelasan di seluruh anggota tim.',
                'monitor' => 'Catat jumlah keluhan pembeli setelah transaksi terkait kondisi unit dalam sebulan.',
            ],
            'stabilitas' => [
                'focus' => 'Kesiapan prosedur serah terima kendaraan saat petugas utama berhalangan.',
                'question' => 'Dalam sebulan terakhir, bagaimana kesiapan serah terima kendaraan ketika petugas utama sedang berhalangan?',
                'anchors' => ['Serah terima unit tertunda setiap kali petugas utama berhalangan hadir.', 'Petugas pengganti baru dicari setelah jadwal serah terima tertunda.', 'Petugas pengganti tersedia, tetapi urutan serah terima belum tertulis jelas.', 'Petugas pengganti menjalankan serah terima memakai daftar cek yang sama.', 'Hasil serah terima oleh petugas pengganti dievaluasi untuk memperbaiki prosedur.'],
                'improve' => 'Susun daftar cek serah terima unit dan dokumen agar petugas pengganti dapat menjalankan proses tanpa menunggu.',
                'maintain' => 'Uji berkala prosedur serah terima bersama petugas cadangan agar tetap siap saat dibutuhkan.',
                'monitor' => 'Catat berapa kali jadwal serah terima unit mundur selama satu minggu.',
            ],
            'kinerja' => [
                'focus' => 'Pencatatan jumlah calon pembeli yang akhirnya melakukan transaksi.',
                'question' => 'Dalam sebulan terakhir, bagaimana pencatatan dan evaluasi jumlah calon pembeli hingga menjadi transaksi?',
                'anchors' => ['Jumlah calon pembeli maupun unit terjual belum dicatat secara teratur.', 'Unit terjual dicatat, tetapi jumlah calon pembeli yang bertanya belum dicatat.', 'Calon pembeli dan transaksi dicatat, namun belum dibandingkan secara rutin.', 'Jumlah calon pembeli dan transaksi dibandingkan secara rutin setiap minggu.', 'Hasil perbandingan dievaluasi untuk memperbaiki tindak lanjut penjualan berikutnya.'],
                'improve' => 'Catat setiap calon pembeli yang datang atau menghubungi usaha beserta hasil akhirnya setiap hari.',
                'maintain' => 'Lanjutkan evaluasi mingguan rasio calon pembeli yang jadi membeli dan alasan batalnya.',
                'monitor' => 'Hitung perbandingan jumlah calon pembeli dan transaksi selesai pada akhir minggu.',
            ],
        ],
        'clothing' => [
            'sumber_daya' => [
                'focus' => 'Ketersediaan informasi ukuran, warna, dan harga pakaian yang ditawarkan.',
                'question' => 'Dalam sebulan terakhir, seberapa siap catatan stok ukuran, warna, dan harga pakaian saat melayani pembeli?',
                'anchors' => ['Data ukuran, warna, dan harga pakaian belum tercatat dengan jelas.', 'Ketersediaan ukuran dan warna baru dicek ke tumpukan barang saat ditanya.', 'Catatan stok tersedia untuk sebagian model pakaian yang paling sering dicari.', 'Daftar ukuran, warna, dan harga diperbarui setiap kali barang masuk atau terjual.', 'Catatan stok dicocokkan rutin dengan jumlah fisik barang sebelum dipasarkan.'],
                'improve' => 'Buat daftar stok per model, ukuran, dan warna untuk produk utama lalu perbarui setiap selesai transaksi.',
                'maintain' => 'Pertahankan pencocokan stok fisik dengan catatan setiap minggu agar informasi ke pembeli selalu akurat.',
                'monitor' => 'Catat berapa kali pembeli batal memesan karena ukuran atau warna ternyata habis minggu ini.',
            ],
            'kepemimpinan' => [
                'focus' => 'Pembagian tanggung jawab untuk membalas pertanyaan pelanggan dan memastikan pesanannya ditangani.',
                'question' => 'Dalam sebulan terakhir, seberapa jelas pembagian tugas membalas pesan pembeli hingga pesanan dikirim?',
                'anchors' => ['Belum jelas siapa yang membalas chat pembeli dan menyiapkan pesanan.', 'Pesanan baru diproses setelah pembeli menanyakan ulang kelanjutannya.', 'Penanggung jawab sudah dibagi, tetapi beberapa pesanan masih terlewat.', 'Setiap pesanan memiliki penanggung jawab jelas dari konfirmasi sampai kirim.', 'Pesanan yang belum terkirim ditinjau harian dan dialihkan bila petugas sibuk.'],
                'improve' => 'Tetapkan siapa yang membalas pesan, menyiapkan barang, dan memeriksa pengiriman pada setiap jam kerja.',
                'maintain' => 'Pertahankan pengecekan daftar pesanan harian sebelum toko tutup agar tidak ada yang tertinggal.',
                'monitor' => 'Catat jumlah pesanan yang terlambat diproses atau terlewat setiap akhir hari.',
            ],
            'lingkungan_kerja' => [
                'focus' => 'Penataan area untuk menyiapkan pakaian agar barang pesanan mudah ditemukan.',
                'question' => 'Dalam sebulan terakhir, bagaimana penataan rak atau ruang simpan pakaian saat tim menyiapkan pesanan?',
                'anchors' => ['Pakaian pesanan sering sulit ditemukan karena tumpukan barang bercampur.', 'Rak pakaian baru dirapikan setelah ada pesanan yang salah ambil.', 'Sebagian pakaian sudah dipisahkan per jenis, tetapi ukuran masih bercampur.', 'Pakaian disusun rapi per model dan ukuran sehingga cepat diambil.', 'Penataan rak dievaluasi rutin berdasarkan catatan kesalahan pengambilan barang.'],
                'improve' => 'Pisahkan susunan pakaian berdasarkan model dan ukuran serta beri label sederhana pada setiap rak.',
                'maintain' => 'Pertahankan kebiasaan mengembalikan stok ke rak sesuai label ukuran setiap selesai melayani pembeli.',
                'monitor' => 'Catat waktu rata-rata atau kendala saat mencari barang pesanan selama seminggu.',
            ],
            'nilai_organisasi' => [
                'focus' => 'Kejelasan informasi ukuran, kondisi barang, dan ketentuan penukaran kepada pembeli.',
                'question' => 'Dalam sebulan terakhir, seberapa jelas tim menyampaikan detail ukuran, bahan, dan aturan tukar barang?',
                'anchors' => ['Panduan ukuran, bahan, dan aturan penukaran belum disampaikan ke pembeli.', 'Aturan penukaran baru dijelaskan ketika ada pembeli yang mengajukan komplain.', 'Detail ukuran sudah dicantumkan, tetapi aturan tukar barang belum konsisten.', 'Ukuran, bahan, dan ketentuan penukaran dijelaskan jelas sebelum pembeli membayar.', 'Penjelasan produk diperbarui rutin berdasarkan pertanyaan atau keluhan pembeli.'],
                'improve' => 'Tulis panduan ukuran dalam sentimeter dan syarat penukaran barang yang jelas untuk dibagikan sebelum transaksi.',
                'maintain' => 'Pertahankan pemeriksaan fisik pakaian dari cacat jahitan atau noda sebelum dikemas ke pembeli.',
                'monitor' => 'Catat jumlah komplain pembeli terkait ketidaksesuaian ukuran atau kondisi barang minggu ini.',
            ],
            'stabilitas' => [
                'focus' => 'Cara menjaga pesanan tetap tertangani saat orang yang biasa menanganinya berhalangan.',
                'question' => 'Dalam sebulan terakhir, bagaimana kelanjutan proses pesanan saat petugas pengemasan atau admin berhalangan?',
                'anchors' => ['Pengiriman pesanan terhenti saat petugas utama tidak dapat masuk kerja.', 'Pengganti baru dicari setelah antrean pesanan mulai menumpuk dan terlambat.', 'Sudah ada pengganti, tetapi catatan pesanan belum mudah dilanjutkan.', 'Petugas pengganti dapat langsung memproses pesanan dari daftar yang rapi.', 'Serah terima tugas pesanan ditinjau berkala agar pengganti selalu siap.'],
                'improve' => 'Gunakan satu buku atau tabel pesanan bersama agar anggota tim lain bisa langsung melanjutkan pengemasan.',
                'maintain' => 'Latih minimal satu anggota tim cadangan untuk menangani konfirmasi pesanan dan pengemasan.',
                'monitor' => 'Catat jumlah pesanan yang tertunda kirim saat ada anggota tim berhalangan.',
            ],
            'kinerja' => [
                'focus' => 'Pencatatan pesanan yang keliru ukuran atau warna dan tindak lanjutnya.',
                'question' => 'Dalam sebulan terakhir, bagaimana tim mencatat dan menindaklanjuti kejadian salah kirim ukuran atau warna?',
                'anchors' => ['Kejadian salah kirim ukuran atau warna belum pernah dicatat tim.', 'Kesalahan kirim hanya diingat saat pembeli meminta penukaran barang.', 'Sebagian kesalahan kirim dicatat, tetapi penyebabnya belum dibahas bersama.', 'Jumlah penjualan dan kesalahan kirim ukuran atau warna dicatat setiap minggu.', 'Catatan kesalahan ditinjau rutin untuk memperbaiki pengecekan sebelum barang dikirim.'],
                'improve' => 'Terapkan cek ulang ukuran dan warna sebelum paket ditutup serta catat setiap kejadian salah kirim.',
                'maintain' => 'Pertahankan rekap mingguan pesanan selesai tepat spesifikasi dan evaluasi penyebab jika muncul selisih.',
                'monitor' => 'Hitung jumlah paket yang keliru ukuran atau warna selama tujuh hari ke depan.',
            ],
        ],
        'culinary' => [
            'sumber_daya' => [
                'focus' => 'Kesiapan stok bahan baku segar, bumbu utama, kemasan, dan peralatan masak sebelum jam ramai.',
                'question' => 'Dalam sebulan terakhir, seberapa siap bahan baku utama, bumbu, dan alat masak sebelum jam makan ramai?',
                'anchors' => ['Bahan utama atau bumbu sering habis mendadak saat jam makan ramai.', 'Bahan yang kurang baru dibeli mendadak setelah ada pesanan yang tertahan.', 'Bahan utama biasanya cukup, tetapi pengecekan stok pagi belum dilakukan rutin.', 'Stok bahan, bumbu, dan alat masak diperiksa rutin setiap sebelum buka.', 'Batas stok minimum ditetapkan dan pemasok cadangan siap saat bahan utama kosong.'],
                'improve' => 'Buat daftar cek stok bahan utama, bumbu, gas, dan kemasan setiap pagi sebelum warung atau dapur buka.',
                'maintain' => 'Pertahankan pengecekan batas stok minimum harian dan kesiapan pemasok cadangan untuk bahan cepat habis.',
                'monitor' => 'Catat berapa kali menu tidak bisa disajikan karena bahan habis selama tujuh hari.',
            ],
            'kepemimpinan' => [
                'focus' => 'Kejelasan pembagian tugas memasak, menyiapkan pesanan, dan melayani pembayaran saat jam ramai.',
                'question' => 'Dalam sebulan terakhir, seberapa jelas pembagian tugas dapur, penyajian, dan kasir saat pesanan ramai?',
                'anchors' => ['Pembagian tugas belum jelas sehingga urutan pesanan sering kacau saat ramai.', 'Arahan kerja baru diberikan mendadak ketika antrean pelanggan sudah menumpuk.', 'Tugas pokok sudah dibagi, tetapi koordinasi urutan pesanan belum konsisten.', 'Setiap orang tahu tugasnya di dapur maupun kasir dan urutan pesanan jelas.', 'Tim mengevaluasi jam ramai secara rutin untuk merapikan pembagian peran kerja.'],
                'improve' => 'Bagi peran jelas saat jam ramai antara bagian masak, pengemasan, dan pencatat pesanan agar tidak tumpang tindih.',
                'maintain' => 'Lanjutkan evaluasi singkat selesai jam makan siang untuk merapikan alur kerja dapur dan pelayanan.',
                'monitor' => 'Catat jumlah pesanan yang salah urutan atau tertukar selama jam ramai minggu ini.',
            ],
            'lingkungan_kerja' => [
                'focus' => 'Kebersihan area masak, penyimpanan bahan makanan, keamanan kompor atau gas, dan kerapian meja saji.',
                'question' => 'Dalam sebulan terakhir, bagaimana perawatan kebersihan dapur, penyimpanan bahan, dan keamanan alat masak?',
                'anchors' => ['Area dapur sering licin atau berantakan dan mengganggu kelancaran memasak.', 'Dapur dan peralatan baru dibersihkan seperlunya setelah kegiatan sangat terganggu.', 'Kebersihan cukup terjaga, tetapi pengecekan bahan simpan dan kompor belum rutin.', 'Area masak, wadah bahan, dan keamanan gas dibersihkan serta dicek setiap hari.', 'Tim menjalankan jadwal kebersihan harian dan memperbaiki tata letak dapur yang menghambat.'],
                'improve' => 'Terapkan daftar cek kebersihan meja racik, pemisahan bahan mentah-matang, dan pemeriksaan selang gas setiap tutup.',
                'maintain' => 'Pertahankan standar kebersihan dapur harian serta penataan alat masak agar aman dan cepat dijangkau.',
                'monitor' => 'Periksa daftar cek kebersihan dapur setiap malam dan catat bagian yang terlewat.',
            ],
            'nilai_organisasi' => [
                'focus' => 'Konsistensi rasa, takaran porsi, kejujuran harga, dan kesigapan menangani keluhan makanan pelanggan.',
                'question' => 'Dalam sebulan terakhir, seberapa konsisten takaran porsi, kualitas rasa, dan penanganan komplain pelanggan?',
                'anchors' => ['Takaran porsi dan rasa sering berubah serta keluhan pelanggan belum ditangani baik.', 'Komplain makanan baru ditanggapi seadanya tanpa standar penggantian yang jelas.', 'Rasa dan porsi cukup terjaga, tetapi sesekali masih berbeda saat sedang ramai.', 'Takaran resep dan harga konsisten serta keluhan pelanggan langsung diselesaikan sopan.', 'Tim menjaga takaran baku dan memakai masukan pelanggan untuk memperbaiki menu.'],
                'improve' => 'Tetapkan takaran bumbu dan porsi baku yang mudah diikuti semua juru masak serta cara sopan mengganti pesanan keliru.',
                'maintain' => 'Pertahankan uji rasa sebelum buka dan catat masukan pelanggan untuk menjaga konsistensi menu.',
                'monitor' => 'Catat jumlah keluhan pelanggan soal rasa, porsi, atau pesanan kurang selama seminggu.',
            ],
            'stabilitas' => [
                'focus' => 'Kesiapan menjaga dapur dan pelayanan tetap berjalan saat harga bahan naik, pemasok telat, atau karyawan izin.',
                'question' => 'Dalam sebulan terakhir, seberapa siap usaha tetap melayani pesanan saat bahan terlambat atau pekerja izin?',
                'anchors' => ['Warung terpaksa tutup atau menolak banyak pesanan saat bahan telat atau pekerja izin.', 'Solusi pengganti baru dicari mendadak sehingga waktu tunggu pelanggan menjadi lama.', 'Sebagian kendala bisa diatasi, tetapi belum ada pemasok atau jadwal cadangan.', 'Ada pemasok bahan cadangan dan anggota tim bisa saling menggantikan tugas dasar.', 'Rencana cadangan bahan maupun giliran kerja dievaluasi rutin agar operasional stabil.'],
                'improve' => 'Siapkan minimal satu kontak pemasok bahan cadangan dan latih anggota tim mengerjakan lebih dari satu bagian dapur.',
                'maintain' => 'Perbarui daftar pemasok alternatif dan kesiapan stok bumbu dasar untuk mengantisipasi lonjakan pesanan.',
                'monitor' => 'Catat berapa kali pesanan terlambat lebih dari 15 menit saat jam ramai minggu ini.',
            ],
            'kinerja' => [
                'focus' => 'Pencatatan porsi terjual, bahan yang terbuang atau basi, dan ketepatan waktu penyajian pesanan.',
                'question' => 'Dalam sebulan terakhir, bagaimana pencatatan penjualan harian, sisa bahan terbuang, dan kecepatan penyajian?',
                'anchors' => ['Penjualan harian dan sisa bahan makanan yang terbuang belum dicatat.', 'Uang masuk dihitung, tetapi jumlah porsi terjual dan bahan basi jarang dicatat.', 'Penjualan dicatat sebagian, namun belum dipakai meninjau menu laris atau sisa bahan.', 'Jumlah porsi terjual dan sisa bahan dicatat rutin setiap selesai berjualan.', 'Catatan penjualan dan sisa bahan ditinjau mingguan untuk mengatur belanja lebih tepat.'],
                'improve' => 'Catat jumlah porsi terjual dan bahan yang tersisa atau basi setiap tutup warung selama satu minggu.',
                'maintain' => 'Lanjutkan rekap mingguan menu paling laris dan sisa bahan untuk menyesuaikan takaran belanja harian.',
                'monitor' => 'Bandingkan jumlah porsi terjual dengan perkiraan bahan terbuang pada akhir minggu.',
            ],
        ],
        'service' => [
            'sumber_daya' => [
                'focus' => 'Kesiapan peralatan kerja, bahan pendukung layanan, dan keterampilan petugas sebelum melayani pelanggan.',
                'question' => 'Dalam sebulan terakhir, seberapa siap peralatan utama dan bahan pendukung saat mengerjakan layanan pelanggan?',
                'anchors' => ['Pengerjaan jasa sering tertunda karena alat bermasalah atau bahan habis.', 'Bahan atau perbaikan alat baru diurus setelah pekerjaan pelanggan terhambat.', 'Peralatan utama umumnya siap, tetapi perawatan dan cek stok belum terjadwal.', 'Peralatan dan bahan layanan diperiksa rutin sebelum jam operasional dimulai.', 'Perawatan alat terjadwal dan cadangan bahan selalu siap sebelum stok menipis.'],
                'improve' => 'Periksa fungsi alat kerja utama dan ketersediaan bahan habis pakai setiap pagi sebelum menerima pelanggan.',
                'maintain' => 'Pertahankan jadwal perawatan berkala peralatan kerja dan pencatatan stok bahan layanan.',
                'monitor' => 'Catat berapa kali pengerjaan layanan tertunda akibat kendala alat atau bahan minggu ini.',
            ],
            'kepemimpinan' => [
                'focus' => 'Kejelasan pembagian antrean pengerjaan, batas waktu selesai, dan pemeriksaan hasil layanan.',
                'question' => 'Dalam sebulan terakhir, seberapa jelas pengaturan giliran kerja dan pemantauan jadwal selesai layanan?',
                'anchors' => ['Urutan pengerjaan pelanggan belum diatur sehingga jadwal selesai sering meleset.', 'Pembagian tugas baru diatur mendadak saat antrean pelanggan sudah menumpuk.', 'Pembagian kerja cukup jelas, tetapi pemeriksaan ketepatan waktu belum rutin.', 'Setiap pesanan jasa tercatat penanggung jawab dan estimasi waktu selesainya.', 'Tim meninjau antrean harian dan mengatur ulang beban kerja sebelum terlambat.'],
                'improve' => 'Tulis papan atau daftar antrean berisi nama pelanggan, petugas pelaksana, dan jam janji selesai.',
                'maintain' => 'Pertahankan pengecekan progres antrean di tengah hari agar janji selesai ke pelanggan terjaga.',
                'monitor' => 'Catat jumlah pesanan jasa yang selesai melewati waktu yang dijanjikan minggu ini.',
            ],
            'lingkungan_kerja' => [
                'focus' => 'Kerapian peralatan, kenyamanan area tunggu atau ruang layanan, dan keselamatan kerja petugas.',
                'question' => 'Dalam sebulan terakhir, bagaimana kerapian alat kerja dan kenyamanan ruang layanan bagi petugas maupun pelanggan?',
                'anchors' => ['Alat kerja sering tercecer dan ruang layanan kurang nyaman atau berisiko.', 'Ruang layanan baru dirapikan seperlunya ketika ada pelanggan yang mengeluh.', 'Area kerja cukup rapi saat buka, tetapi sering berantakan di tengah hari.', 'Alat dikembalikan ke tempatnya dan ruang layanan dijaga bersih setiap hari.', 'Kebersihan serta keamanan ruang kerja dievaluasi rutin bersama seluruh petugas.'],
                'improve' => 'Sediakan tempat khusus untuk setiap alat kerja dan rapikan area layanan setiap selesai satu pelanggan.',
                'maintain' => 'Pertahankan pemeriksaan kebersihan ruang tunggu dan keamanan peralatan listrik atau bahan kimia.',
                'monitor' => 'Catat temuan alat yang hilang, rusak, atau area yang kotor pada cek harian minggu ini.',
            ],
            'nilai_organisasi' => [
                'focus' => 'Kejelasan rincian biaya di awal, ketepatan janji layanan, dan tanggung jawab atas hasil pengerjaan.',
                'question' => 'Dalam sebulan terakhir, seberapa konsisten tim menjelaskan biaya di awal dan bertanggung jawab atas hasil jasa?',
                'anchors' => ['Rincian biaya dan batas layanan sering tidak dijelaskan di awal kepada pelanggan.', 'Biaya tambahan atau kendala pengerjaan baru diberitahukan saat pelanggan mengambil hasil.', 'Harga dasar sudah jelas, tetapi konfirmasi perubahan pengerjaan belum konsisten.', 'Estimasi biaya dan waktu dijelaskan di awal serta perubahan dikonfirmasi lebih dulu.', 'Standar layanan dan garansi perbaikan dijalankan konsisten lalu ditinjau dari umpan balik.'],
                'improve' => 'Sampaikan estimasi biaya dan waktu selesai secara tertulis atau pesan singkat sebelum pengerjaan dimulai.',
                'maintain' => 'Pertahankan konfirmasi awal bila ada biaya tambahan serta tindak lanjut cepat atas komplain hasil.',
                'monitor' => 'Catat jumlah keluhan atau pengerjaan ulang dari pelanggan selama tujuh hari.',
            ],
            'stabilitas' => [
                'focus' => 'Kesiapan menjaga layanan tetap jalan saat petugas utama izin, listrik padam, atau mesin utama bermasalah.',
                'question' => 'Dalam sebulan terakhir, seberapa siap usaha menangani antrean saat petugas izin atau alat utama terganggu?',
                'anchors' => ['Layanan langsung berhenti total saat petugas utama izin atau satu alat rusak.', 'Penanganan darurat baru dicari setelah banyak pelanggan komplain menunggu.', 'Sebagian pekerjaan bisa dialihkan, tetapi standar hasilnya belum seragam.', 'Ada petugas pengganti atau rekanan cadangan serta pemberitahuan cepat ke pelanggan.', 'Langkah cadangan saat alat atau jadwal terganggu diuji dan diperbaiki berkala.'],
                'improve' => 'Samakan cara kerja dasar antarpelaksana dan siapkan kontak teknisi atau alat cadangan untuk peralatan inti.',
                'maintain' => 'Pertahankan jadwal silang keterampilan tim agar layanan inti tidak bergantung pada satu orang saja.',
                'monitor' => 'Catat jumlah pesanan jasa yang terpaksa ditolak atau ditunda karena gangguan minggu ini.',
            ],
            'kinerja' => [
                'focus' => 'Pencatatan jumlah layanan selesai tepat waktu, pelanggan berulang, dan pengerjaan ulang.',
                'question' => 'Dalam sebulan terakhir, bagaimana pencatatan jumlah layanan selesai, ketepatan waktu, dan kepuasan pelanggan?',
                'anchors' => ['Jumlah layanan harian maupun ketepatan waktu selesai belum dicatat.', 'Pemasukan dicatat, tetapi keterlambatan dan komplain hasil belum direkap.', 'Catatan pesanan jasa ada, namun jarang ditinjau untuk melihat masalah berulang.', 'Jumlah layanan selesai, keterlambatan, dan komplain dicatat rutin setiap minggu.', 'Rekap kinerja mingguan dipakai untuk memperbaiki proses kerja dan target layanan.'],
                'improve' => 'Catat jumlah pekerjaan selesai tepat waktu dan pekerjaan yang harus diulang setiap hari selama seminggu.',
                'maintain' => 'Lanjutkan tinjauan mingguan atas ketepatan janji layanan dan masukan pelanggan setia.',
                'monitor' => 'Hitung persentase layanan yang selesai sesuai jam janji pada akhir minggu.',
            ],
        ],
        'craft' => [
            'sumber_daya' => [
                'focus' => 'Ketersediaan bahan baku kerajinan yang seragam mutunya serta kesiapan alat produksi.',
                'question' => 'Dalam sebulan terakhir, seberapa siap bahan baku produksi dan alat kerja untuk menyelesaikan pesanan kriya?',
                'anchors' => ['Produksi sering terhenti karena bahan baku habis atau mutunya tidak sesuai.', 'Bahan baku baru dipesan mendadak setelah ada pesanan yang mendesak.', 'Bahan utama tersedia, tetapi pemeriksaan mutu bahan dan alat belum rutin.', 'Stok bahan baku dan kondisi alat kerja diperiksa rutin sebelum produksi dimulai.', 'Mutu bahan dicatat per pemasok dan stok pengaman disiapkan untuk bahan utama.'],
                'improve' => 'Data kebutuhan bahan baku untuk pesanan minggu ini dan periksa kelayakan alat kerja sebelum mulai produksi.',
                'maintain' => 'Pertahankan standar pemeriksaan mutu bahan masuk dan perawatan alat produksi secara berkala.',
                'monitor' => 'Catat jumlah bahan yang tidak terpakai karena cacat atau kurang selama seminggu.',
            ],
            'kepemimpinan' => [
                'focus' => 'Pembagian tahapan produksi, target harian pengrajin, dan pemeriksaan kerapian hasil.',
                'question' => 'Dalam sebulan terakhir, seberapa jelas pembagian tahap pengerjaan dan pemantauan jadwal produksi pesanan?',
                'anchors' => ['Tahap pengerjaan dan tenggat pesanan belum dijadwalkan dengan jelas.', 'Urutan produksi baru dikejar mendadak menjelang batas waktu pengiriman.', 'Target pengerjaan sudah dibagi, tetapi kemajuannya belum diperiksa rutin.', 'Setiap pesanan memiliki jadwal produksi jelas dan kemajuannya dipantau harian.', 'Hasil pantauan produksi dipakai menyesuaikan pembagian kerja agar selesai tepat waktu.'],
                'improve' => 'Susun jadwal pengerjaan per pesanan dari potong bahan hingga kemas beserta target selesai hariannya.',
                'maintain' => 'Pertahankan pengecekan kemajuan produksi harian agar kendala pengerjaan terdeteksi lebih awal.',
                'monitor' => 'Catat jumlah tahapan produksi yang mundur dari jadwal harian minggu ini.',
            ],
            'lingkungan_kerja' => [
                'focus' => 'Kerapian ruang produksi, pencahayaan, ventilasi debu atau bau bahan, dan penyimpanan produk jadi.',
                'question' => 'Dalam sebulan terakhir, bagaimana penataan ruang kerja produksi, keselamatan pengrajin, dan tempat simpan karya?',
                'anchors' => ['Sisa bahan dan alat berserakan sehingga berisiko merusak produk atau melukai.', 'Area kerja baru dibersihkan sesekali ketika ruang gerak sudah sangat sempit.', 'Ruang kerja cukup tertata, tetapi penyimpanan produk setengah jadi masih bercampur.', 'Area produksi, alat keselamatan, dan rak simpan produk jadi tertata bersih.', 'Tata letak ruang produksi ditinjau berkala agar kerja lebih aman dan rapi.'],
                'improve' => 'Pisahkan area pengerjaan kasar dengan rak simpan produk jadi agar karya bersih dan bebas goresan.',
                'maintain' => 'Pertahankan pembersihan sisa bahan setiap selesai kerja dan pemakaian pelindung diri yang sesuai.',
                'monitor' => 'Catat jumlah produk yang kotor atau rusak akibat penyimpanan kurang rapi minggu ini.',
            ],
            'nilai_organisasi' => [
                'focus' => 'Kesesuaian ukuran, warna, serta kerapian akhir produk dengan contoh yang dijanjikan kepada pembeli.',
                'question' => 'Dalam sebulan terakhir, seberapa konsisten kerapian akhir produk sesuai contoh dan kesepakatan dengan pembeli?',
                'anchors' => ['Hasil akhir produk sering berbeda dari contoh tanpa pemberitahuan ke pembeli.', 'Perbedaan warna atau detail baru dijelaskan jika pembeli mengajukan komplain.', 'Sebagian besar produk sesuai contoh, tetapi pemeriksaan akhir belum seragam.', 'Setiap produk diperiksa kerapiannya agar sesuai spesifikasi yang disepakati.', 'Standar pemeriksaan akhir dicatat dan diperbaiki berdasarkan masukan pembeli.'],
                'improve' => 'Gunakan satu contoh acuan ukuran serta kerapian akhir untuk memeriksa setiap barang sebelum dikemas.',
                'maintain' => 'Pertahankan komunikasi jujur tentang karakter bahan buatan tangan dan pengecekan kualitas berlapis.',
                'monitor' => 'Catat jumlah unit produk yang harus diperbaiki ulang saat pemeriksaan akhir minggu ini.',
            ],
            'stabilitas' => [
                'focus' => 'Kesiapan menjaga jadwal produksi saat bahan baku langka, cuaca menghambat pengeringan, atau pesanan melonjak.',
                'question' => 'Dalam sebulan terakhir, seberapa siap produksi berjalan saat bahan terlambat, cuaca kurang mendukung, atau pesanan naik?',
                'anchors' => ['Produksi langsung macet saat bahan baku terlambat atau cuaca menghambat proses.', 'Penyesuaian jadwal baru dipikirkan setelah pesanan melewati batas waktu kirim.', 'Sebagian kendala dapat diatasi, tetapi belum ada bahan atau pengrajin cadangan.', 'Ada stok bahan cadangan dan pengaturan waktu kerja tambahan saat pesanan ramai.', 'Risiko keterlambatan bahan atau cuaca diantisipasi dalam estimasi waktu pengerjaan.'],
                'improve' => 'Tambahkan jeda waktu aman pada estimasi pesanan khusus dan siapkan alternatif pemasok bahan utama.',
                'maintain' => 'Pertahankan stok bahan dasar yang tahan simpan agar produksi tetap jalan saat pasokan tersendat.',
                'monitor' => 'Catat jumlah pesanan yang terlambat dikirim dari tanggal janji selama seminggu.',
            ],
            'kinerja' => [
                'focus' => 'Pencatatan jumlah unit selesai, tingkat cacat produksi, dan ketepatan pengiriman pesanan.',
                'question' => 'Dalam sebulan terakhir, bagaimana pencatatan hasil produksi selesai, barang gagal, dan ketepatan pengiriman?',
                'anchors' => ['Jumlah hasil produksi maupun barang yang cacat belum dicatat secara tertulis.', 'Hanya pesanan terjual yang dicatat tanpa menghitung bahan atau unit yang gagal.', 'Hasil produksi dicatat sebagian, tetapi tingkat cacat jarang dievaluasi.', 'Jumlah unit selesai, produk cacat, dan ketepatan kirim dicatat rutin.', 'Data hasil produksi dan cacat ditinjau rutin untuk menekan pemborosan bahan.'],
                'improve' => 'Catat jumlah unit yang selesai baik dan unit yang cacat atau diperbaiki ulang setiap minggu.',
                'maintain' => 'Lanjutkan evaluasi mingguan biaya bahan dibanding hasil jadi untuk menjaga efisiensi produksi.',
                'monitor' => 'Hitung jumlah produk lolos cek kualitas pada percobaan pertama minggu ini.',
            ],
        ],
        'agri' => [
            'sumber_daya' => [
                'focus' => 'Ketersediaan bibit, pakan, pupuk, air, dan kesiapan peralatan perawatan harian.',
                'question' => 'Dalam sebulan terakhir, seberapa siap persediaan pakan, pupuk, bibit, dan alat kerja untuk perawatan harian?',
                'anchors' => ['Jadwal pemberian pakan atau pupuk sering terganggu karena stok habis mendadak.', 'Pakan, pupuk, atau perbaikan alat baru dicari setelah kondisi tanaman atau ternak menurun.', 'Kebutuhan pokok tersedia, tetapi pencatatan sisa stok gudang belum rutin.', 'Stok pakan, pupuk, air, dan alat perawatan diperiksa rutin setiap minggu.', 'Jadwal belanja kebutuhan tanam atau ternak direncanakan sebelum batas minimum habis.'],
                'improve' => 'Catat sisa stok pakan atau pupuk setiap minggu dan tetapkan batas sisa minimum untuk belanja ulang.',
                'maintain' => 'Pertahankan penyimpanan pakan serta pupuk di tempat kering dan pengecekan fungsi alat semprot atau pompa.',
                'monitor' => 'Catat berapa kali jadwal pemberian pakan atau pupuk mundur karena stok kurang minggu ini.',
            ],
            'kepemimpinan' => [
                'focus' => 'Kejelasan jadwal penyiraman, pemberian pakan, pembersihan, dan pemantauan kesehatan tanaman atau ternak.',
                'question' => 'Dalam sebulan terakhir, seberapa teratur jadwal perawatan harian dan pemeriksaan kondisi lahan atau kandang?',
                'anchors' => ['Perawatan lahan atau kandang dilakukan tidak menentu tanpa jadwal harian jelas.', 'Pemeriksaan baru dilakukan setelah terlihat banyak tanaman rusak atau ternak sakit.', 'Jadwal perawatan sudah ada, tetapi pelaksanaannya belum dipantau konsisten.', 'Jadwal pakan, penyiraman, dan cek kondisi dijalankan teratur sesuai pembagian tugas.', 'Hasil pemeriksaan harian dicatat dan dipakai menyesuaikan langkah perawatan berikutnya.'],
                'improve' => 'Buat jadwal jam pemberian pakan atau penyiraman harian beserta petugas yang memeriksa kondisi lahan atau kandang.',
                'maintain' => 'Pertahankan pencatatan pemeriksaan pagi dan sore agar gejala gangguan cepat tertangani.',
                'monitor' => 'Periksa keterisian jadwal perawatan harian selama tujuh hari berturut-turut.',
            ],
            'lingkungan_kerja' => [
                'focus' => 'Kebersihan kandang atau lahan, saluran air, penyimpanan hasil panen, dan keamanan kerja.',
                'question' => 'Dalam sebulan terakhir, bagaimana kebersihan lahan atau kandang serta keamanan tempat penyimpanan panen?',
                'anchors' => ['Kebersihan kandang, saluran air, atau ruang simpan sering terabaikan dan memicu hama.', 'Pembersihan baru dilakukan ketika bau, kotoran, atau hama sudah parah.', 'Kebersihan cukup dijaga, tetapi sanitasi ruang simpan panen belum terjadwal.', 'Kandang atau lahan, saluran air, dan gudang simpan dibersihkan secara terjadwal.', 'Kebersihan lingkungan dan pencegahan hama dievaluasi rutin untuk menjaga mutu hasil.'],
                'improve' => 'Tetapkan jadwal pembersihan rutin kandang atau saluran lahan serta rapikan tempat simpan hasil panen.',
                'maintain' => 'Pertahankan kebersihan wadah panen dan sirkulasi udara gudang agar hasil tidak cepat rusak.',
                'monitor' => 'Catat temuan hama, genangan, atau kerusakan wadah simpan selama satu minggu.',
            ],
            'nilai_organisasi' => [
                'focus' => 'Kejujuran timbangan, pemilahan mutu hasil panen (sortir), dan ketepatan kesepakatan dengan pembeli.',
                'question' => 'Dalam sebulan terakhir, seberapa konsisten pemilahan mutu hasil panen dan ketepatan timbangan bagi pembeli?',
                'anchors' => ['Hasil panen dijual campur tanpa sortir mutu dan pengecekan timbangan rutin.', 'Pemilahan mutu hanya dilakukan bila pembeli mengeluh saat barang diterima.', 'Sortir ukuran atau kesegaran sudah dilakukan, tetapi standarnya belum seragam.', 'Hasil panen disortir sesuai kelas mutu dan timbangan diperiksa dengan jujur.', 'Standar sortir dan ketepatan janji pasokan dijaga konsisten serta ditinjau bersama pembeli.'],
                'improve' => 'Pisahkan hasil panen berdasarkan tingkat kesegaran atau ukuran sebelum ditimbang untuk pembeli.',
                'maintain' => 'Pertahankan kalibrasi timbangan dan keterbukaan mutu hasil panen kepada pelanggan tetap.',
                'monitor' => 'Catat jumlah keluhan pembeli atau potongan harga akibat mutu hasil minggu ini.',
            ],
            'stabilitas' => [
                'focus' => 'Kesiapan menghadapi perubahan cuaca, serangan hama atau penyakit, dan fluktuasi pasokan pakan atau pembeli.',
                'question' => 'Dalam sebulan terakhir, seberapa siap usaha menghadapi gangguan cuaca, hama, atau keterlambatan serapan pasar?',
                'anchors' => ['Cuaca buruk atau gangguan hama langsung menyebabkan kerugian besar tanpa penanganan.', 'Langkah penanganan baru dicari setelah kerusakan hasil panen atau ternak meluas.', 'Penanganan dasar sudah dikenal, tetapi sarana pelindung atau pembeli alternatif terbatas.', 'Tersedia langkah pencegahan hama, pelindung cuaca, dan lebih dari satu jalur pembeli.', 'Catatan gangguan musim sebelumnya dipakai memperbaiki jadwal tanam, ternak, dan pemasaran.'],
                'improve' => 'Siapkan perlengkapan penanganan dini hama atau cuaca serta daftar minimal dua pembeli penyalur hasil.',
                'maintain' => 'Pertahankan pemantauan dini gejala penyakit serta komunikasi rutin dengan pembeli sebelum masa panen.',
                'monitor' => 'Catat jumlah tanaman, ternak, atau hasil panen yang terdampak gangguan minggu ini.',
            ],
            'kinerja' => [
                'focus' => 'Pencatatan biaya pakan atau pupuk dibanding bobot hasil panen dan tingkat penyusutan atau gagal panen.',
                'question' => 'Dalam sebulan terakhir, bagaimana pencatatan biaya perawatan, jumlah hasil panen, dan penyusutan hasil?',
                'anchors' => ['Biaya pakan atau pupuk dan jumlah hasil panen belum pernah dicatat tertulis.', 'Uang hasil jual dicatat, tetapi total biaya perawatan dan susut hasil tidak dihitung.', 'Sebagian biaya dan hasil panen dicatat, namun belum dibandingkan per siklus.', 'Biaya perawatan, hasil panen layak jual, dan susut dicatat rapi setiap periode.', 'Catatan hasil per siklus dianalisis untuk meningkatkan produktivitas periode berikutnya.'],
                'improve' => 'Catat seluruh pengeluaran pakan atau pupuk serta bobot hasil layak jual dan hasil rusak minggu ini.',
                'maintain' => 'Lanjutkan perbandingan biaya input dengan hasil panen bersih pada setiap siklus produksi.',
                'monitor' => 'Hitung persentase hasil panen layak jual dibanding total panen minggu ini.',
            ],
        ],
        'trade' => [
            'sumber_daya' => [
                'focus' => 'Ketersediaan stok barang yang paling sering dicari pembeli dan kejelasan catatan harga jual.',
                'question' => 'Dalam sebulan terakhir, seberapa terjaga ketersediaan barang laris dan daftar harga di toko atau usaha dagangmu?',
                'anchors' => ['Barang yang sering dicari pembeli kerap kosong dan daftar harga belum rapi.', 'Stok barang baru dipesan ke pemasok setelah rak benar-benar habis.', 'Barang utama cukup tersedia, tetapi pengecekan stok hampir habis belum rutin.', 'Stok barang laris dan daftar harga jual diperiksa serta diperbarui secara rutin.', 'Batas stok minimum barang laris tercatat rapi dan pesanan ulang dilakukan tepat waktu.'],
                'improve' => 'Data sepuluh barang paling laris lalu tetapkan jumlah sisa minimum untuk segera belanja ulang.',
                'maintain' => 'Pertahankan pengecekan stok barang cepat laku dan pembaruan label harga setiap ada perubahan modal.',
                'monitor' => 'Catat berapa kali pembeli menanyakan barang yang sedang kosong selama seminggu.',
            ],
            'kepemimpinan' => [
                'focus' => 'Pembagian tugas melayani pembeli, menata barang masuk, dan memeriksa kas atau catatan transaksi.',
                'question' => 'Dalam sebulan terakhir, seberapa jelas pembagian tugas pelayanan toko, cek barang masuk, dan tutup kasir?',
                'anchors' => ['Tugas jaga toko, bongkar barang, dan hitung kas belum diatur dengan jelas.', 'Pekerjaan baru dibagi mendadak saat pembeli ramai atau barang pemasok datang.', 'Pembagian tugas harian sudah ada, tetapi pemeriksaan kas dan stok belum konsisten.', 'Tugas pelayanan, cek barang datang, dan rekap kas dijalankan jelas setiap hari.', 'Hasil rekap harian ditinjau rutin untuk merapikan pembagian kerja tim toko.'],
                'improve' => 'Tetapkan urutan tugas buka toko, pemeriksaan jumlah barang masuk dari pemasok, dan hitung kas saat tutup.',
                'maintain' => 'Pertahankan pencocokan uang kas dengan catatan penjualan setiap pergantian jaga atau tutup toko.',
                'monitor' => 'Catat selisih kas atau barang masuk yang belum diperiksa setiap hari selama seminggu.',
            ],
            'lingkungan_kerja' => [
                'focus' => 'Kerapian susunan barang di rak atau gudang, kemudahan pencarian barang, dan pemeriksaan tanggal kedaluwarsa.',
                'question' => 'Dalam sebulan terakhir, bagaimana kerapian penataan barang di rak serta pengecekan kondisi barang simpan?',
                'anchors' => ['Barang di rak atau gudang bercampur sehingga sulit dicari dan rawan rusak.', 'Rak dan gudang baru dirapikan ketika ada barang hilang atau rusak.', 'Kelompok barang utama sudah ditata, tetapi urutan barang lama-baru belum konsisten.', 'Barang ditata per kategori dengan rapi dan stok lama diletakkan di bagian depan.', 'Kondisi rak, kebersihan toko, dan masa layak jual barang diperiksa terjadwal.'],
                'improve' => 'Susun barang sejenis dalam satu kelompok rak dan letakkan stok lama di depan agar terjual lebih dulu.',
                'maintain' => 'Pertahankan pemeriksaan berkala kondisi kemasan dan tanggal kedaluwarsa barang di rak maupun gudang.',
                'monitor' => 'Catat jumlah barang rusak, terselip, atau melewati masa jual pada cek akhir minggu.',
            ],
            'nilai_organisasi' => [
                'focus' => 'Kejujuran informasi harga dan kondisi barang, ketepatan kembalian atau nota, dan penanganan retur pembeli.',
                'question' => 'Dalam sebulan terakhir, seberapa konsisten keterbukaan harga, ketelitian transaksi, dan penanganan komplain barang?',
                'anchors' => ['Harga jual sering membingungkan pembeli dan komplain barang cacat belum tertangani.', 'Penjelasan kondisi barang atau penukaran baru diurus jika pembeli berdebat.', 'Transaksi umumnya jujur, tetapi aturan tukar barang rusak belum seragam.', 'Harga transparan, hitungan transaksi teliti, dan barang cacat ditangani sesuai aturan.', 'Kepercayaan pelanggan dijaga lewat nota jelas dan evaluasi setiap keluhan barang.'],
                'improve' => 'Pasang atau sampaikan harga dengan jelas sebelum pembayaran dan tetapkan syarat tukar barang cacat.',
                'maintain' => 'Pertahankan ketelitian hitung kembalian atau nota serta pemeriksaan barang sebelum diserahkan ke pembeli.',
                'monitor' => 'Catat jumlah komplain harga, salah hitung, atau retur barang dari pembeli minggu ini.',
            ],
            'stabilitas' => [
                'focus' => 'Kesiapan menjaga toko tetap buka dan barang tersedia saat pemasok utama terlambat atau penjaga izin.',
                'question' => 'Dalam sebulan terakhir, seberapa siap toko tetap berjalan lancar saat pemasok terlambat atau penjaga berhalangan?',
                'anchors' => ['Toko sering tutup mendadak atau kehabisan barang pokok saat pemasok terlambat.', 'Pemasok pengganti atau penjaga cadangan baru dicari setelah kegiatan terganggu.', 'Sebagian barang punya pemasok lain, tetapi serah terima jaga toko belum rapi.', 'Ada kontak pemasok alternatif untuk barang laris dan aturan serah terima jaga toko.', 'Daftar pemasok cadangan dan kesiapan jadwal jaga dievaluasi rutin agar stabil.'],
                'improve' => 'Simpan kontak minimal dua pemasok untuk barang utama dan buat catatan ringkas panduan jaga toko.',
                'maintain' => 'Pertahankan hubungan baik dengan pemasok cadangan serta kejelasan buku serah terima antarpenjaga.',
                'monitor' => 'Catat jam buka yang terlambat atau kiriman pemasok yang meleset selama seminggu.',
            ],
            'kinerja' => [
                'focus' => 'Pencatatan omzet harian, keuntungan kotor, dan pemilahan barang cepat laku dibanding barang mengendap.',
                'question' => 'Dalam sebulan terakhir, bagaimana pencatatan penjualan harian dan evaluasi perputaran stok barang dagangan?',
                'anchors' => ['Penjualan harian dan pengeluaran belanja barang belum dicatat terpisah.', 'Total uang masuk dihitung, tetapi belanja modal dan laba belum direkap rapi.', 'Penjualan dan belanja dicatat, namun jarang dicek barang mana yang mengendap.', 'Penjualan, belanja stok, dan barang laris dicatat serta direkap rutin setiap minggu.', 'Rekap penjualan dipakai mengatur ulang modal ke barang cepat laku dan mengurangi stok mati.'],
                'improve' => 'Pisahkan catatan uang hasil penjualan harian dengan uang belanja stok dan keperluan pribadi minggu ini.',
                'maintain' => 'Lanjutkan evaluasi mingguan daftar barang cepat laku dan kurangi pembelian ulang barang yang lambat terjual.',
                'monitor' => 'Rekap total penjualan bersih dan daftar tiga barang paling lambat laku akhir minggu ini.',
            ],
        ],
        'general' => [
            'sumber_daya' => [
                'focus' => 'Kesiapan bahan, peralatan kerja, informasi, dan tenaga untuk menjalankan kegiatan utama usaha.',
                'question' => 'Dalam sebulan terakhir, seberapa siap bahan, peralatan, dan tenaga kerja saat menjalankan kegiatan usaha?',
                'anchors' => ['Kegiatan usaha sering terhenti karena bahan, alat, atau tenaga belum siap.', 'Kebutuhan kerja baru disiapkan mendadak setelah muncul kendala operasional.', 'Kebutuhan utama biasanya tersedia, tetapi pengecekannya belum dilakukan rutin.', 'Bahan, peralatan, dan kesiapan kerja diperiksa secara rutin sebelum kegiatan dimulai.', 'Kebutuhan kerja terjadwal rapi disertai cadangan saat bahan atau alat utama bermasalah.'],
                'improve' => 'Buat daftar kebutuhan bahan dan alat kerja mingguan lalu tetapkan batas minimum sebelum habis.',
                'maintain' => 'Pertahankan pengecekan rutin kesiapan alat dan bahan serta perbarui cadangan kebutuhan utama.',
                'monitor' => 'Catat berapa kali pekerjaan terhambat karena alat atau bahan kurang selama seminggu.',
            ],
            'kepemimpinan' => [
                'focus' => 'Kejelasan rencana kerja, pembagian tanggung jawab, dan evaluasi hasil pekerjaan mingguan.',
                'question' => 'Dalam sebulan terakhir, seberapa jelas pembagian tugas dan pemantauan penyelesaian pekerjaan di usahamu?',
                'anchors' => ['Pekerjaan harian berjalan tanpa rencana atau pembagian tanggung jawab yang jelas.', 'Arahan kerja baru diberikan mendadak saat terjadi kebingungan atau keterlambatan.', 'Tugas utama sudah cukup jelas, tetapi hasil pengerjaannya belum ditinjau rutin.', 'Rencana kerja dan penanggung jawab jelas serta hasilnya dipantau secara berkala.', 'Tinjauan kerja dilakukan rutin dan dipakai memperbaiki jadwal maupun pembagian tugas.'],
                'improve' => 'Tentukan tiga prioritas pekerjaan minggu ini lengkap dengan penanggung jawab dan target selesainya.',
                'maintain' => 'Pertahankan evaluasi singkat akhir minggu untuk meninjau tugas selesai dan merapikan rencana berikutnya.',
                'monitor' => 'Bandingkan jumlah tugas selesai tepat waktu dengan rencana kerja pada akhir minggu.',
            ],
            'lingkungan_kerja' => [
                'focus' => 'Kerapian, kebersihan, keamanan tempat kerja, dan kelancaran komunikasi saat melayani pelanggan.',
                'question' => 'Dalam sebulan terakhir, seberapa mendukung kerapian, kebersihan, dan keamanan tempat kerja sehari-hari?',
                'anchors' => ['Tempat kerja sering berantakan atau memiliki risiko keamanan yang mengganggu kegiatan.', 'Kerapian dan masalah tempat kerja baru dibereskan setelah menghambat pekerjaan.', 'Tempat kerja cukup mendukung, tetapi pemeriksaan kebersihan dan kerapian belum rutin.', 'Kebersihan, kerapian alat, dan keamanan kerja dijaga rutin setiap hari.', 'Kondisi tempat kerja dievaluasi berkala bersama tim agar makin aman dan nyaman.'],
                'improve' => 'Rapikan satu area kerja yang paling sering menghambat alur kerja dan buat cek singkat sebelum mulai.',
                'maintain' => 'Pertahankan kebiasaan merapikan alat seusai kerja dan komunikasi terbuka jika muncul kendala.',
                'monitor' => 'Catat gangguan tempat kerja atau keselamatan yang masih muncul selama tujuh hari.',
            ],
            'nilai_organisasi' => [
                'focus' => 'Konsistensi kejujuran informasi, ketepatan janji kepada pelanggan, dan tanggung jawab menangani keluhan.',
                'question' => 'Dalam sebulan terakhir, seberapa konsisten ketepatan janji layanan dan penanganan keluhan pelanggan dijalankan?',
                'anchors' => ['Belum ada standar jelas dalam menyampaikan informasi dan menangani keluhan pelanggan.', 'Keluhan pelanggan ditangani seadanya sehingga penyelesaiannya sering berbeda-beda.', 'Komitmen pelayanan baik mulai berjalan, tetapi belum konsisten saat sedang sibuk.', 'Informasi jujur, ketepatan janji, dan penyelesaian keluhan dijalankan secara konsisten.', 'Setiap keluhan dicatat dan dievaluasi untuk mencegah kesalahan serupa terulang.'],
                'improve' => 'Sepakati standar jelas tentang penyampaian harga, waktu selesai, dan langkah cepat menanggapi komplain.',
                'maintain' => 'Pertahankan konsistensi menepati janji kepada pelanggan dan tinjau keluhan terbaru bersama tim.',
                'monitor' => 'Catat jumlah keluhan pelanggan beserta kejelasan penyelesaiannya selama satu minggu.',
            ],
            'stabilitas' => [
                'focus' => 'Kesiapan menjaga kegiatan usaha tetap berjalan ketika pemasok terlambat, alat rusak, atau pekerja izin.',
                'question' => 'Dalam sebulan terakhir, seberapa siap usahamu tetap berjalan saat terjadi kendala alat, pasokan, atau tenaga?',
                'anchors' => ['Kendala kecil langsung menghentikan kegiatan usaha karena belum ada langkah cadangan.', 'Solusi darurat baru dicari saat gangguan terjadi sehingga pemulihan memakan waktu lama.', 'Beberapa gangguan dapat ditangani, tetapi alternatifnya belum disiapkan secara jelas.', 'Gangguan yang sering muncul sudah memiliki alternatif pemasok, alat, atau pembagian tugas.', 'Rencana cadangan operasional diperiksa berkala dan diperbarui dari pengalaman sebelumnya.'],
                'improve' => 'Identifikasi dua gangguan yang paling sering terjadi lalu siapkan pemasok atau petugas penggantinya.',
                'maintain' => 'Periksa berkala kesiapan kontak pemasok alternatif dan panduan tugas agar mudah dilanjutkan tim.',
                'monitor' => 'Catat berapa kali operasional terhenti atau terlambat akibat gangguan minggu ini.',
            ],
            'kinerja' => [
                'focus' => 'Pencatatan hasil penjualan atau pekerjaan selesai, evaluasi target, dan tindak lanjut perbaikan.',
                'question' => 'Dalam sebulan terakhir, bagaimana pencatatan hasil usaha dan pemantauan ketercapaian target kerjamu?',
                'anchors' => ['Hasil penjualan atau pekerjaan selesai belum dicatat sehingga capaian tidak terukur.', 'Catatan hanya dibuat sesekali sehingga belum jelas apakah target usaha tercapai.', 'Sebagian hasil sudah dicatat, tetapi belum ditinjau rutin untuk melihat perkembangan.', 'Hasil kerja dan penjualan dicatat rutin serta dibandingkan dengan target mingguan.', 'Catatan capaian ditinjau teratur dan menjadi dasar perbaikan cara kerja berikutnya.'],
                'improve' => 'Tetapkan satu target mingguan yang mudah diukur lalu catat hasilnya setiap hari selama tujuh hari.',
                'maintain' => 'Pertahankan pencatatan rutin capaian mingguan dan uji satu perbaikan kecil pada bagian yang melambat.',
                'monitor' => 'Bandingkan angka realisasi akhir minggu dengan target yang telah ditetapkan.',
            ],
        ],
    ];
}

function assessmentPickVariant(array $owner, string $factor): int {
    require_once __DIR__ . '/assessment-variants.php';
    $total = 1 + count(assessmentVariantCatalog()[$factor] ?? []);
    $round = 0;
    try {
        $q = db()->prepare('SELECT COUNT(*) FROM assessments WHERE user_id=?');
        $q->execute([(int)$owner['id']]);
        $round = (int)$q->fetchColumn();
    } catch (Throwable) {}
    $variant = ($round + (int)array_search($factor, FACTORS, true)) % $total;
    $last = $_SESSION['hermes_last_variant'][$factor] ?? null;
    if ($last === $variant) $variant = ($variant + 1) % $total;
    $_SESSION['hermes_last_variant'][$factor] = $variant;
    return $variant;
}

function assessmentFocus(string $businessName, string $factor, string $sector = '', int $variant = 0): array {
    $profile = assessmentProfile($businessName, $sector);
    $catalog = assessmentCatalog();
    $entry = $catalog[$profile][$factor] ?? $catalog['general'][$factor];
    if ($variant > 0) {
        require_once __DIR__ . '/assessment-variants.php';
        $entry = assessmentVariantCatalog()[$factor][$variant - 1] ?? $entry;
    }
    return [
        'topik_wajib' => $entry['focus'],
        'contoh_kondisi_1_sampai_5' => $entry['anchors'],
        'pertanyaan_cadangan' => $entry['question'],
        'saran_perbaikan' => $entry['improve'],
        'saran_pertahankan' => $entry['maintain'],
        'cara_pantau' => $entry['monitor'],
    ];
}

function assessmentTextClean(string $text): bool {
    if (preg_match('/_{2,}|\[(?:isi|nama|contoh|produk|sektor)[^\]]*\]|\bmengupas\b|\b([\p{L}]+)(?:\h+\1){3,}\b/iu', $text)) {
        return false;
    }
    return !preg_match('/\b(?:the|and|with|your|you|this|that|from|should|these|those|follow|steps|because|however|while|between|through|without|will|for)\b/iu', $text);
}

function assessmentChoicesComplete(array $choices): bool {
    if (count($choices) !== 5) return false;
    $seen = [];
    foreach ($choices as $choice) {
        if (!assessmentTextClean($choice) || !preg_match('/^[^.!?]+\.$/u', $choice)
            || count(preg_split('/\s+/u', $choice)) < 5
            || count(preg_split('/\s+/u', $choice)) > 26) {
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
        $sector = (string)($form['sector'] ?? $owner['sector'] ?? '');
        $variant = assessmentPickVariant($owner, $factor);
        $form['variants'][$factor] = $variant;
        $focus = assessmentFocus($businessName, $factor, $sector, $variant);
        $context = [
            'nama_usaha'=>$businessName, 'sektor'=>$sector,
            'peran'=>$member ? 'karyawan' : 'pemilik', 'faktor'=>str_replace('_',' ',$factor),
            'topik_wajib'=>$focus['topik_wajib'],
            'contoh_kondisi_1_sampai_5'=>$focus['contoh_kondisi_1_sampai_5'],
        ];
        $limits = ['pertanyaan'=>240, 'opsi_1'=>150, 'opsi_2'=>150, 'opsi_3'=>150, 'opsi_4'=>150, 'opsi_5'=>150];
        $instruction = 'Tulis satu pertanyaan bahasa Indonesia tentang topik_wajib selama sebulan terakhir. Variasikan kalimat pembuka dan kata-kata pada pertanyaan serta opsi; jangan selalu memulai dengan frasa yang sama. Gunakan kata kerja sehari-hari dan akhiri dengan tanda tanya. Jangan tulis nama usaha, nama pemilik, kata bahasa Inggris, atau isian kosong di pertanyaan maupun opsi. Nama dan sektor hanya petunjuk kegiatan. Tanyakan hal yang bisa diamati oleh peran tersebut. Semua opsi mengukur tindakan yang sama. Urutan wajib: 1 belum dilakukan, 2 baru dilakukan setelah muncul masalah, 3 sudah dilakukan sebagian atau belum konsisten, 4 rutin dilakukan, 5 sudah rutin dan hasilnya ditinjau untuk perbaikan. Ikuti makna setiap nomor pada contoh_kondisi_1_sampai_5 dan sesuaikan dengan kegiatan spesifik usaha bila jelas. Tulis satu kalimat utuh per opsi dalam 6–22 kata, masing-masing berakhir dengan titik.';
        $result = hermesCall($config,$owner,$member,$instruction,$context,$limits);
        $choices = is_array($result) ? array_values(array_slice($result,1)) : [];
        $question = $result['pertanyaan'] ?? '';
        if (!$result || !assessmentTextClean($question) || !str_ends_with($question, '?') || !assessmentChoicesComplete($choices)) {
            $question = $focus['pertanyaan_cadangan'];
            $choices = $focus['contoh_kondisi_1_sampai_5'];
        }
        $form['questions'][$factor] = ['question'=>$question, 'choices'=>$choices];
        unset($forms[$id]);
        $forms[$id] = $form;
        $_SESSION['hermes_forms'] = array_slice($forms,-12,null,true);
    }

    reply(['success'=>true,'result'=>$form['questions'][$factor]]);
}

function hermesFallbackFeedback(string $businessName, string $sector, string $category, array $answers, array $selections, string $bestFactor, array $priorityFactors, array $variants = []): array {
    $factorLabels = [
        'sumber_daya'=>'sumber daya', 'kepemimpinan'=>'kepemimpinan',
        'lingkungan_kerja'=>'lingkungan kerja', 'nilai_organisasi'=>'nilai organisasi',
        'stabilitas'=>'stabilitas operasional', 'kinerja'=>'kinerja usaha',
    ];
    $first = $priorityFactors[0];
    $second = $priorityFactors[1];
    $firstFocus = assessmentFocus($businessName, $first, $sector, (int)($variants[$first] ?? 0));
    $secondFocus = assessmentFocus($businessName, $second, $sector, (int)($variants[$second] ?? 0));

    $rangkuman = sprintf(
        'Kondisi pengelolaan usaha berada pada kategori %s, dengan praktik terkuat pada %s dan ruang penguatan utama pada %s serta %s.',
        $category,
        $factorLabels[$bestFactor],
        $factorLabels[$first],
        $factorLabels[$second]
    );
    $kekuatan = sprintf(
        'Pada aspek %s (%d/5), tim telah menjalankan praktik positif: %s',
        $factorLabels[$bestFactor],
        $answers[$bestFactor],
        lcfirst($selections[$bestFactor]['jawaban'])
    );

    return [
        'rangkuman' => $rangkuman,
        'kekuatan' => $kekuatan,
        'tindakan_1' => $answers[$first] <= 3 ? $firstFocus['saran_perbaikan'] : $firstFocus['saran_pertahankan'],
        'pantau_1' => $firstFocus['cara_pantau'],
        'tindakan_2' => $answers[$second] <= 3 ? $secondFocus['saran_perbaikan'] : $secondFocus['saran_pertahankan'],
        'pantau_2' => $secondFocus['cara_pantau'],
    ];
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
    $instruction = 'Tulis dalam bahasa Indonesia yang alami sebagai rekan kerja yang membantu pemilik dan tim. Jangan gunakan kata bahasa Inggris sama sekali. Langsung rangkum praktik yang dipilih pengguna dalam satu atau dua kalimat. Gunakan kata tim atau usaha ini, tanpa menyebut nama aplikasi atau nama usaha. Untuk setiap prioritas, gunakan fokus dan jawaban pada nomor yang sama. Usulkan satu langkah konkret untuk memperbaiki atau menjaga kegiatan itu minggu ini. Tulis indikator berupa jumlah kejadian yang dicatat tim dan kapan catatannya diperiksa dalam satu kalimat. Dilarang menambahkan fitur aplikasi, menyimpulkan penyebab di luar jawaban, atau membandingkan dengan usaha lain.';
    $businessName = $form['business_name'] ?? $owner['business_name'];
    $sector = (string)($form['sector'] ?? $owner['sector'] ?? '');
    $highestScore = max($answers);
    $bestFactor = (string)array_search($highestScore,$answers,true);
    $context = ['nama_usaha_sebagai_petunjuk_kegiatan'=>$businessName, 'sektor'=>$sector, 'kategori'=>$category];
    foreach (['kekuatan'=>$bestFactor, 'prioritas_1'=>$priorityFactors[0], 'prioritas_2'=>$priorityFactors[1]] as $field => $factor) {
        $context[$field] = [
            'faktor'=>str_replace('_',' ',$factor),
            'fokus'=>assessmentFocus($businessName,$factor,$sector,(int)($form['variants'][$factor] ?? 0))['topik_wajib'],
            'jawaban'=>$selections[$factor]['jawaban'],
            'skor'=>$answers[$factor],
        ];
    }
    $limits = ['rangkuman'=>430, 'kekuatan'=>320, 'tindakan_1'=>380, 'pantau_1'=>220, 'tindakan_2'=>380, 'pantau_2'=>220];
    $fallback = hermesFallbackFeedback($businessName, $sector, $category, $answers, $selections, $bestFactor, $priorityFactors, $form['variants'] ?? []);
    $answer = hermesCall($config,$owner,$member,$instruction,$context,$limits) ?? $fallback;
    foreach ($answer as $field => $line) {
        if (!assessmentTextClean($line) || mb_strlen($line) < 15) {
            $answer[$field] = $fallback[$field];
            $line = $answer[$field];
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
