"use strict";

/*
 * Penyempurnaan bahasa penilaian NadiUMKM.
 * Dimuat setelah app.js.
 * Tidak mengubah nama faktor, skala, atau perhitungan skor.
 */

const assessmentContent = {
  sumber_daya: {
    question:
      "Dalam satu bulan terakhir, seberapa siap bahan, alat, dan tenaga untuk menjalankan usahamu?",
    example:
      "Contoh: warung memiliki bahan baku yang cukup, alat masak berfungsi, " +
      "dan orang yang mengerjakan tugas memahami pekerjaannya. " +
      "Jika bekerja sendiri, nilai kesiapan waktu dan kemampuanmu.",
    choices: [
      "Kegiatan usaha sering terhenti karena bahan, alat, atau tenaga tidak tersedia.",
      "Kebutuhan kadang tidak tersedia dan biasanya baru disiapkan setelah ada masalah.",
      "Kebutuhan utama biasanya tersedia, tetapi pengecekan dan persiapannya belum rutin.",
      "Kebutuhan diperiksa dan disiapkan secara rutin sehingga kegiatan jarang terganggu.",
      "Selain persiapan rutin, tersedia alternatif saat bahan, alat, atau tenaga utama bermasalah."
    ]
  },

  kepemimpinan: {
    question:
      "Seberapa jelas rencana, pembagian tugas, dan evaluasi pekerjaan di usahamu?",
    example:
      "Contoh: menentukan target pesanan, siapa yang melayani pelanggan, " +
      "dan kapan pekerjaan selesai. Jika bekerja sendiri, gunakan rencana " +
      "kerja dan kebiasaan meninjau hasilmu sebagai acuan.",
    choices: [
      "Pekerjaan berjalan tanpa rencana atau prioritas yang jelas.",
      "Arahan biasanya diberikan mendadak dan tugas masih sering membingungkan.",
      "Rencana dan tugas sudah cukup jelas, tetapi hasilnya belum ditinjau secara rutin.",
      "Rencana dan tugas jelas, serta hasil pekerjaan ditinjau secara rutin.",
      "Hasil tinjauan digunakan untuk memperbaiki rencana, pembagian tugas, dan cara bekerja."
    ]
  },

  lingkungan_kerja: {
    question:
      "Seberapa baik kondisi tempat kerja mendukung kegiatan yang aman dan nyaman?",
    example:
      "Perhatikan kebersihan, penataan alat, keamanan bekerja, dan komunikasi. " +
      "Untuk usaha rumahan atau daring, nilai ruang yang dipakai menyiapkan " +
      "produk, menyimpan barang, atau mengerjakan layanan.",
    choices: [
      "Tempat kerja sering menimbulkan gangguan atau risiko yang belum ditangani.",
      "Kebersihan, kerapian, atau masalah kerja biasanya ditangani setelah mengganggu kegiatan.",
      "Kondisi kerja cukup mendukung, tetapi pemeriksaan dan perawatannya belum rutin.",
      "Kebersihan, kerapian, dan keamanan dijaga rutin; masalah kerja segera dibicarakan.",
      "Selain dijaga rutin, kondisi kerja ditinjau dan diperbaiki berdasarkan masalah atau masukan."
    ]
  },

  nilai_organisasi: {
    question:
      "Seberapa konsisten kejujuran, tanggung jawab, dan komitmen pelayanan diterapkan?",
    example:
      "Contoh: harga disampaikan dengan jelas, pesanan sesuai janji, " +
      "kesalahan diakui, dan keluhan ditangani. Jika memiliki tim, " +
      "nilai apakah kebiasaan tersebut dijalankan bersama.",
    choices: [
      "Belum ada kebiasaan atau kesepakatan yang jelas untuk menjaga kejujuran dan pelayanan.",
      "Sudah ada niat atau arahan, tetapi penerapannya masih sering berbeda-beda.",
      "Kebiasaan yang baik mulai diterapkan, tetapi belum konsisten pada semua kegiatan.",
      "Kejujuran, tanggung jawab, dan komitmen pelayanan diterapkan secara konsisten.",
      "Penerapannya juga dievaluasi; kesalahan dan keluhan digunakan untuk memperbaiki pelayanan."
    ]
  },

  stabilitas: {
    question:
      "Seberapa siap usahamu tetap berjalan ketika terjadi gangguan?",
    example:
      "Contoh: pemasok terlambat, alat rusak, pekerja berhalangan, atau " +
      "pesanan meningkat mendadak. Nilai kesiapan menghadapi gangguan, " +
      "bukan hanya apakah bulan ini kebetulan berjalan lancar.",
    choices: [
      "Gangguan kecil dapat menghentikan kegiatan karena belum ada langkah penanganan.",
      "Penanganan baru dicari ketika gangguan terjadi dan sering membutuhkan waktu lama.",
      "Beberapa gangguan bisa ditangani, tetapi alternatifnya belum disiapkan dengan jelas.",
      "Gangguan utama sudah diantisipasi dengan alternatif pemasok, alat, jadwal, atau tenaga.",
      "Alternatif tersebut juga diperiksa atau dicoba, lalu diperbarui berdasarkan pengalaman."
    ]
  },

  kinerja: {
    question:
      "Seberapa baik usahamu mencapai dan memantau target kerja dalam satu bulan terakhir?",
    example:
      "Gunakan target sederhana yang sesuai dengan usaha: pesanan selesai " +
      "tepat waktu, jumlah penjualan, kualitas produk, atau keluhan pelanggan. " +
      "Gunakan catatan yang tersedia sebagai dasar memilih jawaban.",
    choices: [
      "Belum ada target atau catatan yang membantu mengetahui hasil pekerjaan.",
      "Ada target sederhana, tetapi hasilnya jarang dicatat dan pencapaiannya belum jelas.",
      "Sebagian hasil dicatat dan target kadang tercapai, tetapi peninjauannya belum rutin.",
      "Hasil dicatat secara rutin dan sebagian besar target yang ditetapkan tercapai.",
      "Hasil dan target ditinjau rutin, lalu digunakan untuk melakukan perbaikan yang terukur."
    ]
  }
};

/* Terapkan bahasa baru ke formulir dan halaman panduan yang sudah ada. */
for (const factor of factors) {
  const content = assessmentContent[factor.key];

  if (content) {
    Object.assign(factor, content);
  }
}

/*
 * Saran merupakan panduan pembelajaran berbasis aturan.
 * Ini belum menggunakan AI.
 */
const assessmentActions = {
  sumber_daya: {
    improve:
      "Buat daftar bahan, alat, dan tenaga yang diperlukan untuk satu minggu. " +
      "Pilih kebutuhan yang paling sering menghambat pekerjaan, lalu siapkan " +
      "stok minimum atau satu alternatif pengganti.",
    maintain:
      "Pertahankan pengecekan kebutuhan mingguan. Periksa apakah pemasok, " +
      "alat cadangan, atau pengganti tenaga masih dapat digunakan.",
    evidence:
      "Catat kebutuhan yang kosong atau alat yang bermasalah selama tujuh hari."
  },

  kepemimpinan: {
    improve:
      "Tentukan tiga pekerjaan utama minggu ini. Tulis penanggung jawab dan " +
      "batas waktunya. Jika bekerja sendiri, gunakan daftar tersebut sebagai jadwal kerja.",
    maintain:
      "Lanjutkan peninjauan mingguan. Pilih satu pekerjaan yang terlambat " +
      "atau kurang efektif, lalu perbaiki pembagian tugas atau jadwalnya.",
    evidence:
      "Bandingkan jumlah pekerjaan yang selesai dengan tiga pekerjaan yang direncanakan."
  },

  lingkungan_kerja: {
    improve:
      "Pilih satu gangguan di tempat kerja yang paling sering terjadi. " +
      "Rapikan area terkait dan buat pemeriksaan singkat sebelum mulai bekerja.",
    maintain:
      "Pertahankan pemeriksaan kebersihan, kerapian, dan keamanan. " +
      "Minta satu masukan dari orang yang menggunakan area kerja tersebut.",
    evidence:
      "Gunakan daftar cek harian dan catat gangguan yang masih muncul."
  },

  nilai_organisasi: {
    improve:
      "Tulis tiga komitmen pelayanan: memberikan informasi yang jujur, " +
      "menepati janji, dan menangani kesalahan. Bahas dengan tim jika ada.",
    maintain:
      "Tinjau satu keluhan atau kesalahan terbaru. Pastikan penanganannya " +
      "sesuai komitmen pelayanan dan tentukan cara mencegah pengulangan.",
    evidence:
      "Catat satu contoh penerapan komitmen atau penyelesaian keluhan minggu ini."
  },

  stabilitas: {
    improve:
      "Tuliskan tiga gangguan yang paling mungkin terjadi. Untuk masing-masing, " +
      "siapkan satu alternatif, seperti pemasok lain, jadwal pengganti, atau alat cadangan.",
    maintain:
      "Periksa kembali alternatif yang sudah tersedia. Coba satu skenario " +
      "gangguan sederhana untuk memastikan langkah penanganannya masih dapat dilakukan.",
    evidence:
      "Simpan daftar gangguan, alternatif penanganan, dan kontak yang diperlukan."
  },

  kinerja: {
    improve:
      "Pilih satu target yang mudah dihitung, misalnya pesanan selesai tepat waktu. " +
      "Catat hasil setiap hari selama satu minggu, kemudian bandingkan dengan target.",
    maintain:
      "Pertahankan pencatatan hasil. Pilih satu target yang belum konsisten " +
      "tercapai dan coba satu perubahan kecil pada cara kerja.",
    evidence:
      "Bandingkan target dan hasil aktual pada akhir minggu."
  }
};

/*
 * Mengganti penyajian prioritas pada dashboard dan halaman hasil.
 * Dua faktor bernilai terendah tetap dipilih.
 * Jika nilainya sama, urutan mengikuti urutan enam faktor.
 */
priorities = function (row) {
  const selected = factors
    .map((factor, index) => ({
      factor,
      index,
      score: Number(row.answers[factor.key])
    }))
    .sort((a, b) => a.score - b.score || a.index - b.index)
    .slice(0, 2);

  return selected.map(({ factor, score }, index) => {
    const action = assessmentActions[factor.key];
    const hermes = row.result?.hermes?.prioritas_faktor?.[factor.key];
    const needsImprovement = score <= 3;
    const title = needsImprovement
      ? "Langkah perbaikan"
      : "Pertahankan dan tinjau";
    const suggestion = hermes?.tindakan ?? (needsImprovement ? action.improve : action.maintain);

    return `
      <article class="priority">
        <span class="priority-num">
          ${String(index + 1).padStart(2, "0")}
        </span>

        <div>
          <div class="flex-between">
            <h3>${esc(factor.name)}</h3>
            <span class="factor-value">${score} / 5</span>
          </div>

          <p>
            <strong>${title}</strong><br>
            ${esc(suggestion)}
          </p>

          <p>
            <strong>Cara memantau:</strong>
            ${esc(hermes?.pantau ?? action.evidence)}
          </p>
        </div>
      </article>
    `;
  }).join("");
};