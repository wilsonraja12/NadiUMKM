<?php
declare(strict_types=1);

/*
 * Sudut pandang tambahan untuk setiap faktor penilaian.
 * Dipakai bergantian agar penilaian berikutnya tidak menanyakan hal yang sama.
 * Isinya netral terhadap jenis usaha; AI menyesuaikannya dengan usaha yang dinilai.
 */
function assessmentVariantCatalog(): array {
    return [
        'sumber_daya' => [
            [
                'focus' => 'Pengelolaan persediaan bahan atau barang dagangan, termasuk batas stok minimum dan pencatatannya.',
                'question' => 'Dalam sebulan terakhir, bagaimana usaha ini memantau persediaan bahan atau barang agar tidak kehabisan saat dibutuhkan?',
                'anchors' => ['Persediaan tidak dipantau dan sering habis tanpa diketahui lebih dulu.', 'Stok baru diperiksa setelah ada pesanan yang tidak bisa dipenuhi.', 'Stok dicek sesekali, tetapi batas minimum belum jelas atau belum dicatat.', 'Stok dicatat dan diperiksa rutin dengan batas minimum yang disepakati.', 'Catatan stok dibandingkan dengan pemakaian nyata lalu dipakai untuk menyusun jadwal belanja.'],
                'improve' => 'Tentukan batas stok minimum untuk lima bahan atau barang terpenting, lalu cek setiap pagi minggu ini.',
                'maintain' => 'Pertahankan pencatatan stok rutin dan sesuaikan batas minimum bila pemakaian meningkat.',
                'monitor' => 'Catat berapa kali bahan atau barang habis saat dibutuhkan selama satu minggu.',
            ],
            [
                'focus' => 'Kondisi dan perawatan peralatan kerja utama serta kesiapan cadangannya.',
                'question' => 'Dalam sebulan terakhir, seberapa siap peralatan kerja utama usaha ini saat dipakai setiap hari?',
                'anchors' => ['Peralatan utama sering rusak dan tidak ada yang merawatnya.', 'Peralatan baru diperbaiki setelah rusak dan pekerjaan sempat terhenti.', 'Sebagian peralatan dirawat, tetapi jadwalnya belum teratur.', 'Peralatan utama dirawat berkala dan ada orang yang bertanggung jawab.', 'Perawatan dicatat, cadangan alat tersedia, dan kerusakan berulang dicari penyebabnya.'],
                'improve' => 'Pilih tiga alat paling penting, tentukan penanggung jawab, dan jadwalkan pemeriksaan singkat tiap minggu.',
                'maintain' => 'Pertahankan jadwal perawatan alat dan simpan catatan perbaikan agar kerusakan berulang mudah dikenali.',
                'monitor' => 'Catat jumlah kejadian alat rusak yang menghentikan pekerjaan dalam sebulan.',
            ],
            [
                'focus' => 'Kecukupan tenaga kerja pada jam atau hari tersibuk.',
                'question' => 'Dalam sebulan terakhir, seberapa cukup tenaga yang tersedia saat usaha ini sedang paling ramai?',
                'anchors' => ['Saat ramai, pekerjaan menumpuk karena tenaga yang ada sangat kurang.', 'Tenaga tambahan baru dicari setelah pelanggan menunggu lama.', 'Tenaga cukup pada hari biasa, tetapi sering kewalahan pada jam tersibuk.', 'Jam dan hari tersibuk sudah diketahui dan tenaga diatur sesuai kebutuhan.', 'Jadwal tenaga ditinjau dari data keramaian dan disesuaikan setiap bulan.'],
                'improve' => 'Catat jam dan hari paling ramai selama seminggu, lalu atur jadwal tenaga agar lebih banyak pada waktu itu.',
                'maintain' => 'Pertahankan pengaturan jadwal sesuai keramaian dan tinjau lagi bila pola pelanggan berubah.',
                'monitor' => 'Catat berapa kali pelanggan menunggu lebih dari lima belas menit pada jam ramai.',
            ],
        ],
        'kepemimpinan' => [
            [
                'focus' => 'Arahan singkat dan target kerja harian yang disampaikan sebelum kegiatan dimulai.',
                'question' => 'Dalam sebulan terakhir, seberapa jelas arahan dan target kerja harian disampaikan sebelum usaha ini mulai beroperasi?',
                'anchors' => ['Tidak ada arahan; setiap orang bekerja menurut kebiasaan masing-masing.', 'Arahan hanya diberikan saat terjadi kekeliruan di tengah pekerjaan.', 'Arahan diberikan, tetapi target harian belum selalu disampaikan.', 'Arahan dan target harian disampaikan singkat sebelum mulai bekerja.', 'Target harian ditinjau di akhir hari dan hasilnya dipakai untuk arahan esok hari.'],
                'improve' => 'Sampaikan satu target dan tiga tugas utama kepada tim selama lima menit sebelum mulai bekerja.',
                'maintain' => 'Pertahankan arahan awal hari dan tambahkan tinjauan singkat di akhir hari.',
                'monitor' => 'Catat berapa hari dalam seminggu target harian tercapai.',
            ],
            [
                'focus' => 'Kejelasan siapa yang memutuskan ketika muncul masalah mendadak.',
                'question' => 'Dalam sebulan terakhir, seberapa jelas siapa yang mengambil keputusan saat ada masalah mendadak di usaha ini?',
                'anchors' => ['Masalah mendadak sering dibiarkan karena tidak ada yang memutuskan.', 'Keputusan baru diambil setelah menunggu pemilik dan sering terlambat.', 'Ada orang yang biasa memutuskan, tetapi batas wewenangnya belum jelas.', 'Pembagian wewenang jelas dan keputusan cepat diambil oleh orang yang ditunjuk.', 'Keputusan penting dicatat dan ditinjau agar menjadi pedoman untuk kejadian serupa.'],
                'improve' => 'Tulis tiga jenis masalah yang sering muncul dan tentukan siapa yang berhak memutuskannya.',
                'maintain' => 'Pertahankan pembagian wewenang dan catat keputusan penting sebagai pedoman tim.',
                'monitor' => 'Catat lama waktu dari munculnya masalah hingga keputusan diambil.',
            ],
            [
                'focus' => 'Umpan balik dan pengakuan atas hasil kerja anggota tim atau diri sendiri.',
                'question' => 'Dalam sebulan terakhir, seberapa teratur hasil kerja ditinjau dan diberi masukan atau pengakuan di usaha ini?',
                'anchors' => ['Hasil kerja hampir tidak pernah ditinjau ataupun dibicarakan.', 'Hasil kerja dibicarakan hanya ketika ada kesalahan.', 'Masukan kadang diberikan, tetapi belum terjadwal dan belum menyeluruh.', 'Hasil kerja ditinjau terjadwal dan masukan yang baik maupun kurang disampaikan.', 'Masukan ditindaklanjuti, hasil perbaikan dicek, dan capaian yang baik diberi pengakuan.'],
                'improve' => 'Jadwalkan tinjauan hasil kerja selama sepuluh menit setiap akhir minggu dan sebutkan satu hal yang sudah baik.',
                'maintain' => 'Pertahankan tinjauan mingguan dan pastikan setiap masukan punya tindak lanjut yang jelas.',
                'monitor' => 'Catat jumlah masukan yang sudah ditindaklanjuti dibanding yang disampaikan setiap bulan.',
            ],
        ],
        'lingkungan_kerja' => [
            [
                'focus' => 'Kebersihan dan kerapian area kerja selama kegiatan berlangsung.',
                'question' => 'Dalam sebulan terakhir, bagaimana kebersihan dan kerapian area kerja dijaga di usaha ini?',
                'anchors' => ['Area kerja sering kotor dan berantakan sehingga mengganggu pekerjaan.', 'Area baru dibersihkan setelah menumpuk atau ada tamu yang datang.', 'Area dibersihkan, tetapi belum ada jadwal dan pembagian tugas yang tetap.', 'Kebersihan dijaga dengan jadwal dan pembagian tugas yang jelas.', 'Kebersihan diperiksa rutin dan keluhan tentang area kerja segera dibereskan.'],
                'improve' => 'Buat jadwal kebersihan singkat dengan nama penanggung jawab untuk pagi dan sore hari.',
                'maintain' => 'Pertahankan jadwal kebersihan dan lakukan pemeriksaan singkat sebelum tutup.',
                'monitor' => 'Catat berapa kali area kerja ditemukan tidak rapi saat diperiksa setiap sore.',
            ],
            [
                'focus' => 'Keselamatan kerja, termasuk perlengkapan pelindung dan pertolongan pertama.',
                'question' => 'Dalam sebulan terakhir, seberapa siap usaha ini menjaga keselamatan kerja dan menangani kecelakaan kecil?',
                'anchors' => ['Tidak ada perlengkapan keselamatan dan belum ada yang memikirkannya.', 'Perlengkapan baru disiapkan setelah terjadi kecelakaan atau hampir celaka.', 'Sebagian perlengkapan tersedia, tetapi belum diperiksa dan belum semua orang tahu.', 'Perlengkapan keselamatan tersedia, diperiksa berkala, dan semua orang tahu letaknya.', 'Kejadian hampir celaka dicatat dan dipakai untuk memperbaiki cara kerja.'],
                'improve' => 'Siapkan kotak pertolongan pertama dan tunjukkan letaknya kepada seluruh tim minggu ini.',
                'maintain' => 'Pertahankan pemeriksaan isi perlengkapan keselamatan dan ingatkan tim secara berkala.',
                'monitor' => 'Catat jumlah kejadian celaka atau hampir celaka setiap bulan beserta penyebabnya.',
            ],
            [
                'focus' => 'Suasana dan komunikasi antaranggota tim, termasuk keluhan yang didengar.',
                'question' => 'Dalam sebulan terakhir, bagaimana komunikasi dan suasana kerja antaranggota usaha ini berjalan?',
                'anchors' => ['Sering terjadi salah paham dan keluhan tidak pernah dibicarakan.', 'Keluhan hanya dibicarakan setelah konflik membesar.', 'Komunikasi cukup baik, tetapi belum ada waktu khusus untuk membahas keluhan.', 'Ada waktu rutin untuk bertukar kabar dan keluhan didengarkan.', 'Keluhan dicatat, ditindaklanjuti, dan hasilnya disampaikan kembali kepada yang bersangkutan.'],
                'improve' => 'Sediakan waktu lima belas menit setiap minggu untuk membahas kendala dan keluhan bersama.',
                'maintain' => 'Pertahankan pertemuan rutin dan pastikan setiap keluhan mendapat jawaban.',
                'monitor' => 'Catat jumlah keluhan yang masuk dan berapa yang sudah selesai ditindaklanjuti.',
            ],
        ],
        'nilai_organisasi' => [
            [
                'focus' => 'Kejujuran pencatatan uang masuk, uang keluar, dan transaksi harian.',
                'question' => 'Dalam sebulan terakhir, seberapa jujur dan rapi usaha ini mencatat uang masuk dan keluar?',
                'anchors' => ['Uang usaha dan uang pribadi tercampur dan tidak dicatat.', 'Pencatatan dilakukan sesekali, biasanya setelah uang terasa kurang.', 'Transaksi dicatat, tetapi sering terlambat atau tidak lengkap.', 'Semua transaksi dicatat setiap hari dan dipisahkan dari uang pribadi.', 'Catatan dicocokkan dengan uang di tangan dan selisihnya dicari penyebabnya.'],
                'improve' => 'Pisahkan uang usaha dari uang pribadi dan catat setiap transaksi pada hari yang sama.',
                'maintain' => 'Pertahankan pencocokan catatan dengan uang kas setiap akhir hari.',
                'monitor' => 'Catat besar selisih kas harian dan berapa kali selisih itu terjadi dalam seminggu.',
            ],
            [
                'focus' => 'Menepati janji kepada pelanggan, baik soal waktu maupun mutu.',
                'question' => 'Dalam sebulan terakhir, seberapa konsisten usaha ini menepati janji waktu dan mutu kepada pelanggan?',
                'anchors' => ['Janji kepada pelanggan sering tidak ditepati tanpa pemberitahuan.', 'Pelanggan baru diberi kabar setelah mereka menagih janji.', 'Sebagian besar janji ditepati, tetapi keterlambatan belum selalu diberitahukan.', 'Janji ditepati dan keterlambatan diberitahukan sebelum waktunya tiba.', 'Janji yang gagal dicatat, penyebabnya dibahas, dan cara kerja diperbaiki.'],
                'improve' => 'Berikan perkiraan waktu yang realistis kepada pelanggan dan kabari lebih awal bila akan terlambat.',
                'maintain' => 'Pertahankan kebiasaan memberi kabar dini dan catat janji yang sempat terlewat.',
                'monitor' => 'Catat jumlah janji yang meleset dibanding total pesanan setiap minggu.',
            ],
            [
                'focus' => 'Cara menangani keluhan atau pengembalian dari pelanggan.',
                'question' => 'Dalam sebulan terakhir, bagaimana usaha ini menanggapi keluhan atau permintaan pengembalian dari pelanggan?',
                'anchors' => ['Keluhan pelanggan diabaikan atau dijawab dengan marah.', 'Keluhan baru ditanggapi setelah pelanggan berulang kali menyampaikannya.', 'Keluhan ditanggapi, tetapi tanpa cara yang seragam dan tanpa catatan.', 'Keluhan dicatat dan ditanggapi dengan langkah yang jelas dan sopan.', 'Keluhan dikumpulkan, penyebab yang berulang diperbaiki, dan pelanggan diberi kabar hasilnya.'],
                'improve' => 'Siapkan langkah sederhana menangani keluhan: dengarkan, catat, beri solusi, lalu kabari hasilnya.',
                'maintain' => 'Pertahankan pencatatan keluhan dan bahas penyebab yang berulang setiap bulan.',
                'monitor' => 'Catat jumlah keluhan, jenisnya, dan berapa hari penyelesaiannya.',
            ],
        ],
        'stabilitas' => [
            [
                'focus' => 'Cadangan sumber bahan atau pemasok bila pemasok utama tidak bisa memasok.',
                'question' => 'Dalam sebulan terakhir, seberapa siap usaha ini bila pemasok utama terlambat atau tidak bisa memasok?',
                'anchors' => ['Hanya ada satu pemasok dan tidak ada rencana bila ia berhalangan.', 'Pemasok pengganti baru dicari setelah pasokan terhenti.', 'Ada pemasok alternatif, tetapi belum pernah dihubungi atau dibandingkan.', 'Pemasok alternatif sudah dihubungi dan dapat dipakai saat diperlukan.', 'Pemasok utama dan alternatif ditinjau berkala berdasarkan harga, mutu, dan ketepatan.'],
                'improve' => 'Cari satu pemasok alternatif untuk bahan terpenting dan simpan kontak serta harganya.',
                'maintain' => 'Pertahankan hubungan dengan pemasok alternatif dan tinjau mutunya secara berkala.',
                'monitor' => 'Catat berapa kali pasokan terlambat dan berapa hari kegiatan terganggu.',
            ],
            [
                'focus' => 'Pengganti dan serah terima tugas saat ada pekerja yang berhalangan.',
                'question' => 'Dalam sebulan terakhir, bagaimana kegiatan usaha ini tetap berjalan ketika ada pekerja yang berhalangan?',
                'anchors' => ['Bila ada yang berhalangan, pekerjaannya langsung terhenti.', 'Pengganti baru dicari mendadak pada hari yang sama.', 'Biasanya ada yang menggantikan, tetapi caranya belum disepakati.', 'Pengganti sudah dilatih dan tugas utama dapat dialihkan dengan jelas.', 'Daftar tugas dan pengganti diperbarui rutin serta diuji saat ada yang berhalangan.'],
                'improve' => 'Tulis langkah kerja tiga tugas utama dan latih satu orang pengganti untuk masing-masing tugas.',
                'maintain' => 'Pertahankan latihan pengganti dan perbarui daftar tugas bila ada perubahan.',
                'monitor' => 'Catat berapa kali tugas tertunda karena pekerja berhalangan.',
            ],
            [
                'focus' => 'Kesiapan menghadapi lonjakan atau penurunan permintaan, termasuk kecukupan uang kas.',
                'question' => 'Dalam sebulan terakhir, seberapa siap usaha ini menghadapi permintaan yang tiba-tiba naik atau turun?',
                'anchors' => ['Perubahan permintaan membuat usaha kacau dan uang kas cepat habis.', 'Penyesuaian baru dilakukan setelah rugi atau pelanggan kecewa.', 'Ada upaya menyesuaikan, tetapi tanpa rencana dan cadangan kas yang jelas.', 'Ada rencana sederhana untuk saat ramai maupun sepi dan cadangan kas tersedia.', 'Pola permintaan dicatat, rencana diperbarui, dan cadangan kas dijaga secara teratur.'],
                'improve' => 'Siapkan rencana sederhana untuk saat ramai dan sepi, serta sisihkan sedikit kas cadangan setiap minggu.',
                'maintain' => 'Pertahankan pencatatan pola permintaan dan perbarui rencana setiap bulan.',
                'monitor' => 'Catat penjualan mingguan dan jumlah kas cadangan setiap akhir bulan.',
            ],
        ],
        'kinerja' => [
            [
                'focus' => 'Pencatatan penjualan atau pendapatan harian dibanding target.',
                'question' => 'Dalam sebulan terakhir, seberapa rutin usaha ini mencatat penjualan harian dan membandingkannya dengan target?',
                'anchors' => ['Penjualan tidak dicatat dan target belum pernah ditetapkan.', 'Penjualan dihitung sesekali, biasanya saat butuh uang.', 'Penjualan dicatat, tetapi belum dibandingkan dengan target.', 'Penjualan dicatat setiap hari dan dibandingkan dengan target mingguan.', 'Selisih dari target dibahas dan hasilnya dipakai untuk mengubah cara menjual.'],
                'improve' => 'Tetapkan target penjualan mingguan yang realistis dan catat hasilnya setiap hari.',
                'maintain' => 'Pertahankan pencatatan harian dan bahas selisih dari target tiap akhir minggu.',
                'monitor' => 'Bandingkan total penjualan mingguan dengan target dan catat selisihnya.',
            ],
            [
                'focus' => 'Konsistensi mutu produk atau layanan yang diterima pelanggan.',
                'question' => 'Dalam sebulan terakhir, seberapa konsisten mutu produk atau layanan usaha ini dari hari ke hari?',
                'anchors' => ['Mutu berubah-ubah dan tidak pernah diperiksa.', 'Mutu baru diperiksa setelah pelanggan mengeluh.', 'Mutu cukup baik, tetapi belum ada standar tertulis yang dipakai bersama.', 'Standar mutu sederhana dipakai dan diperiksa sebelum diserahkan kepada pelanggan.', 'Hasil pemeriksaan mutu dicatat dan dipakai untuk menyempurnakan standar.'],
                'improve' => 'Tulis tiga ciri produk atau layanan yang baik lalu periksa sebelum diserahkan kepada pelanggan.',
                'maintain' => 'Pertahankan pemeriksaan mutu dan perbarui standar bila ada masukan pelanggan.',
                'monitor' => 'Catat jumlah produk atau layanan yang ditolak atau diulang setiap minggu.',
            ],
            [
                'focus' => 'Ketepatan waktu penyelesaian pesanan atau pekerjaan.',
                'question' => 'Dalam sebulan terakhir, seberapa tepat waktu usaha ini menyelesaikan pesanan atau pekerjaan?',
                'anchors' => ['Pesanan sering selesai jauh melewati waktu yang dijanjikan.', 'Ketepatan waktu baru dipikirkan setelah pelanggan menagih.', 'Sebagian pesanan selesai tepat waktu, tetapi penyebab keterlambatan belum dicatat.', 'Sebagian besar pesanan selesai tepat waktu dan waktu pengerjaan dicatat.', 'Waktu pengerjaan dibandingkan dengan perkiraan dan dipakai untuk memperbaiki jadwal.'],
                'improve' => 'Catat waktu mulai dan selesai untuk setiap pesanan selama seminggu untuk mengetahui bagian yang paling lambat.',
                'maintain' => 'Pertahankan pencatatan waktu pengerjaan dan perbarui perkiraan waktu kepada pelanggan.',
                'monitor' => 'Hitung persentase pesanan yang selesai tepat waktu setiap minggu.',
            ],
        ],
    ];
}
