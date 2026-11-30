(() => {
  "use strict";

  const descriptions = {
    sumber_daya:
      "Kesiapan bahan, peralatan, waktu, dan tenaga untuk menjalankan kegiatan usaha.",
    kepemimpinan:
      "Cara menentukan tujuan, membagi pekerjaan, mengambil keputusan, dan meninjau hasil.",
    lingkungan_kerja:
      "Kondisi tempat kerja yang mendukung kegiatan agar aman, nyaman, dan teratur.",
    nilai_organisasi:
      "Penerapan kejujuran, tanggung jawab, kerja sama, dan kebiasaan yang disepakati.",
    stabilitas:
      "Kemampuan menjaga kegiatan usaha tetap berjalan dan menghadapi gangguan.",
    kinerja:
      "Pencapaian target serta kualitas hasil pekerjaan dan pelayanan usaha."
  };

  const categories = [
    {
      range: "25–30",
      name: "Sangat Sehat",
      label: "Best Practice",
      explanation:
        "Pertahankan kebiasaan yang sudah baik dan tinjau secara berkala.",
      tone: "good"
    },
    {
      range: "19–24",
      name: "Sehat",
      label: "Perlu Perhatian",
      explanation:
        "Pengelolaan sudah cukup baik. Perhatikan aspek yang nilainya masih lebih rendah.",
      tone: "watch"
    },
    {
      range: "13–18",
      name: "Cukup Sehat",
      label: "Perlu Intervensi",
      explanation:
        "Pilih satu masalah utama dan susun langkah perbaikan yang dapat dijalankan.",
      tone: "attention"
    },
    {
      range: "6–12",
      name: "Kurang Sehat",
      label: "Prioritas Intervensi",
      explanation:
        "Dahulukan kendala yang paling mengganggu kegiatan sehari-hari.",
      tone: "urgent"
    }
  ];

  const questions = [
    [
      "Usaha saya dikelola sendiri. Apakah tetap bisa mengisi?",
      "Bisa. Sesuaikan pertanyaan dengan peranmu sebagai pemilik sekaligus pelaksana. Misalnya, pembagian tugas dapat berarti mengatur jadwal dan prioritas pekerjaanmu sendiri."
    ],
    [
      "Bagaimana jika kondisi usaha berada di antara dua pilihan?",
      "Pilih deskripsi yang paling sering menggambarkan keadaan selama satu bulan terakhir. Jangan memilih berdasarkan satu hari terbaik atau satu kejadian terburuk saja."
    ],
    [
      "Apakah semua usaha dengan skor sama memiliki masalah yang sama?",
      "Tidak. Total yang sama dapat berasal dari kombinasi nilai yang berbeda. Baca rincian enam faktor dan rekomendasinya, bukan hanya total skor."
    ],
    [
      "Mengapa kategori Sehat masih memiliki label Perlu Perhatian?",
      "Kategori menjelaskan kelompok total skor, sedangkan label menjelaskan arah tindak lanjut dalam aturan aplikasi. Usaha dalam kategori Sehat masih dapat memiliki aspek yang perlu diperbaiki."
    ],
    [
      "Mengapa faktor bernilai 4 masih muncul sebagai prioritas?",
      "Aplikasi memilih dua faktor dengan nilai terendah dibanding faktor lainnya. Nilai 4 tidak otomatis berarti buruk; saran untuk nilai tinggi berfokus pada mempertahankan dan meninjau kebiasaan baik. Jika nilainya sama, pemilihan mengikuti urutan faktor."
    ],
    [
      "Kapan sebaiknya melakukan penilaian lagi?",
      "Lakukan setelah menjalankan langkah perbaikan, misalnya bulan berikutnya. Gunakan acuan waktu dan cara menjawab yang konsisten agar perbandingan lebih bermakna."
    ],
    [
      "Apakah skor tinggi menjamin usaha berhasil?",
      "Tidak. Hasil merupakan evaluasi mandiri berdasarkan jawaban pengguna dan aturan skor aplikasi. Hasil bukan sertifikasi, audit, atau jaminan keberhasilan usaha."
    ],
    [
      "Bagaimana NadiUMKM menyusun rekomendasi?",
      "NadiUMKM menghitung kategori dengan aturan skor dan memakai AI untuk menyusun saran berdasarkan jawabanmu. Buka Asisten AI untuk bertanya tentang pekerjaan harian atau tindak lanjut."
    ],
    [
      "Apa yang dilakukan jika pengiriman penilaian gagal?",
      "Baca pesan kesalahan yang muncul dan periksa riwayat terlebih dahulu sebelum mengirim ulang. Pengiriman penilaian baru membutuhkan layanan pemrosesan yang aktif. Jika kamu pengelolanya, periksa n8n dan koneksi tunnel."
    ],
    [
      "Bolehkah memakai data dummy untuk demonstrasi?",
      "Boleh untuk demonstrasi tugas. Gunakan identitas usaha fiktif dan jelaskan bahwa data tersebut adalah simulasi, bukan hasil penelitian terhadap usaha nyata."
    ]
  ];

  guide = function () {
    const factorCards = factors.map((factor, index) => `
      <article class="ng-factor">
        <span class="ng-number">${String(index + 1).padStart(2, "0")}</span>
        <h3>${esc(factor.name)}</h3>
        <p>${esc(descriptions[factor.key] || factor.example)}</p>
      </article>
    `).join("");

    const categoryRows = categories.map(category => `
      <tr>
        <td><strong>${category.range}</strong></td>
        <td>
          <span class="ng-category ng-category--${category.tone}">
            ${category.name}
          </span>
        </td>
        <td>${category.label}</td>
        <td>${category.explanation}</td>
      </tr>
    `).join("");

    const faq = questions.map(([question, answer]) => `
      <details class="ng-faq">
        <summary>${esc(question)}</summary>
        <p>${esc(answer)}</p>
      </details>
    `).join("");

    return heading(
      "PANDUAN PENILAIAN",
      "Pahami usaha sebelum menentukan langkah.",
      "Kenali apa yang dinilai, cara memilih jawaban, dan cara menggunakan hasilnya."
    ) + `
      <div class="ng-guide">
        <section class="ng-intro">
          <div>
            <span class="ng-kicker">TENTANG NADIUMKM</span>
            <h2>Evaluasi sederhana untuk perbaikan yang nyata.</h2>
            <p>
              NadiUMKM membantu pemilik atau pengelola usaha meninjau
              enam aspek pengelolaan, menemukan bagian yang perlu
              diperhatikan, dan membandingkan penilaian dari waktu ke waktu.
            </p>
            <a class="btn" href="#assessment">
              Mulai penilaian ${icon("arrow")}
            </a>
          </div>
          <aside class="ng-purpose">
            <h3>Setelah mengisi, kamu mendapatkan:</h3>
            <ul>
              <li>Ringkasan skor dan kategori penilaian.</li>
              <li>Rincian nilai untuk enam aspek usaha.</li>
              <li>Saran awal untuk dua faktor terendah.</li>
              <li>Riwayat untuk membandingkan hasil evaluasi.</li>
            </ul>
          </aside>
        </section>

        <nav class="ng-nav" aria-label="Bagian panduan">
          <button type="button" data-ng-target="ng-answering">Cara menjawab</button>
          <button type="button" data-ng-target="ng-factors">Enam aspek</button>
          <button type="button" data-ng-target="ng-scoring">Membaca skor</button>
          <button type="button" data-ng-target="ng-next">Langkah berikutnya</button>
          <button type="button" data-ng-target="ng-questions">Pertanyaan umum</button>
        </nav>

        <section class="panel ng-section" id="ng-answering">
          <span class="ng-kicker">01 · CARA MENJAWAB</span>
          <h2>Gunakan keadaan nyata satu bulan terakhir.</h2>
          <p class="ng-lead">
            Tujuannya memahami kondisi usaha, bukan mencari jawaban
            yang terlihat paling baik.
          </p>

          <div class="ng-steps">
            <article>
              <span class="ng-number">1</span>
              <h3>Ingat kegiatan sehari-hari</h3>
              <p>
                Gunakan contoh yang benar-benar terjadi: kesiapan bahan,
                pembagian pekerjaan, gangguan, dan pencapaian target.
              </p>
            </article>
            <article>
              <span class="ng-number">2</span>
              <h3>Baca semua pilihan</h3>
              <p>
                Setiap faktor memiliki lima deskripsi. Pilih yang paling
                mendekati kondisi yang paling sering terjadi.
              </p>
            </article>
            <article>
              <span class="ng-number">3</span>
              <h3>Tinjau sebelum mengirim</h3>
              <p>
                Periksa enam jawabanmu pada bagian Tinjau & kirim.
                Pastikan semuanya menggambarkan usaha yang sama.
              </p>
            </article>
          </div>

          <div class="ng-note">
            <strong>Angka 1–5 menunjukkan tingkat kondisi pada setiap faktor.</strong>
            <p>
              Nilai yang lebih tinggi menggambarkan kondisi yang lebih baik
              menurut pilihan jawaban. Tetap baca deskripsi lengkapnya:
              arti setiap pilihan menyesuaikan faktor yang dinilai.
            </p>
          </div>
        </section>

        <section class="panel ng-section" id="ng-factors">
          <span class="ng-kicker">02 · ENAM ASPEK USAHA</span>
          <h2>Apa saja yang dinilai?</h2>
          <p class="ng-lead">
            Setiap aspek membantu melihat bagian berbeda dari pengelolaan usahamu.
          </p>
          <div class="ng-factors">${factorCards}</div>
        </section>

        <section class="panel ng-section" id="ng-scoring">
          <span class="ng-kicker">03 · MEMBACA HASIL</span>
          <h2>Skor adalah awal untuk memahami kondisi.</h2>
          <p class="ng-lead">
            Pada versi aplikasi ini, enam nilai dijumlahkan dengan bobot
            yang sama. Total berada pada rentang 6 sampai 30.
          </p>

          <div class="ng-example">
            <div>
              <span>Contoh perhitungan</span>
              <p>4 + 4 + 3 + 4 + 3 + 4</p>
            </div>
            <strong>= 22 <small>/ 30</small></strong>
          </div>

          <div class="table-scroll">
            <table class="ng-table">
              <caption>Kategori berdasarkan aturan skor aplikasi saat ini</caption>
              <thead>
                <tr>
                  <th scope="col">Total skor</th>
                  <th scope="col">Kategori</th>
                  <th scope="col">Label tindak lanjut</th>
                  <th scope="col">Cara menyikapi hasil</th>
                </tr>
              </thead>
              <tbody>${categoryRows}</tbody>
            </table>
          </div>

          <div class="ng-note">
            <strong>Baca total bersama rincian faktornya.</strong>
            <p>
              Skor 22 belum menjelaskan bagian mana yang perlu diperbaiki.
              Pada contoh di atas, dua faktor bernilai 3 dapat menjadi
              titik awal untuk meninjau masalah dan memilih tindakan.
            </p>
          </div>
        </section>

        <section class="panel ng-section" id="ng-next">
          <span class="ng-kicker">04 · SETELAH MENDAPATKAN HASIL</span>
          <h2>Mulai dari satu tindakan yang bisa dilakukan.</h2>
          <div class="ng-steps">
            <article>
              <span class="ng-number">1</span>
              <h3>Pilih satu fokus</h3>
              <p>
                Baca dua faktor terendah, lalu pilih yang paling relevan
                dengan kendala usahamu saat ini.
              </p>
            </article>
            <article>
              <span class="ng-number">2</span>
              <h3>Jalankan dan pantau</h3>
              <p>
                Tentukan tindakan sederhana, waktu pelaksanaan, dan cara
                memantau hasil. Contohnya, daftar cek stok setiap pagi.
              </p>
            </article>
            <article>
              <span class="ng-number">3</span>
              <h3>Evaluasi kembali</h3>
              <p>
                Setelah tindakan berjalan, isi penilaian baru dan
                bandingkan dengan hasil sebelumnya melalui riwayat.
              </p>
            </article>
          </div>
          <div class="ng-note">
            <strong>Perubahan skor perlu dibaca dengan konteks.</strong>
            <p>
              Skor naik berarti jawaban penilaian berikutnya lebih tinggi.
              Cocokkan juga dengan perubahan nyata dalam kegiatan usaha,
              bukan hanya angka pada grafik.
            </p>
          </div>
        </section>

        <section class="panel ng-section" id="ng-questions">
          <span class="ng-kicker">05 · PERTANYAAN UMUM</span>
          <h2>Masih ada yang ingin dipahami?</h2>
          <div class="ng-faq-list">${faq}</div>
        </section>

        <section class="ng-closing">
          <div>
            <h2>Siap mengenali kondisi usahamu?</h2>
            <p>Jawab sesuai keadaan, pahami hasil, lalu mulai satu perbaikan.</p>
          </div>
          <a class="btn" href="#assessment">
            Mulai penilaian ${icon("arrow")}
          </a>
        </section>
      </div>
    `;
  };

  document.addEventListener("click", event => {
    const button = event.target.closest("[data-ng-target]");
    if (!button) return;

    const section = document.getElementById(button.dataset.ngTarget);
    if (!section) return;

    const reduceMotion = window.matchMedia(
      "(prefers-reduced-motion: reduce)"
    ).matches;

    section.scrollIntoView({
      behavior: reduceMotion ? "auto" : "smooth",
      block: "start"
    });
  });
})();
