"use strict";

/*
 * Beranda NadiUMKM.
 * Menggunakan login, pendaftaran, dan dashboard dari app.js.
 */
landing = function () {
  const signedIn = Boolean(state.user);
  const startLink = signedIn ? "#dashboard" : "#register";
  const startLabel = signedIn ? "Buka dashboard" : "Mulai evaluasi usaha";

  const aspects = [
    {
      number: "01",
      title: "Sumber daya",
      description:
        "Tinjau kesiapan orang, bahan, dan peralatan untuk menjalankan kegiatan usaha."
    },
    {
      number: "02",
      title: "Kepemimpinan",
      description:
        "Evaluasi kejelasan arahan, pembagian tugas, dan pemantauan pekerjaan."
    },
    {
      number: "03",
      title: "Lingkungan kerja",
      description:
        "Perhatikan kenyamanan, keamanan, dan komunikasi dalam kegiatan sehari-hari."
    },
    {
      number: "04",
      title: "Nilai organisasi",
      description:
        "Tinjau penerapan kejujuran, tanggung jawab, dan kebiasaan pelayanan."
    },
    {
      number: "05",
      title: "Stabilitas operasional",
      description:
        "Kenali kesiapan usaha menjaga kegiatan tetap berjalan ketika terjadi gangguan."
    },
    {
      number: "06",
      title: "Kinerja usaha",
      description:
        "Evaluasi pencapaian target dan konsistensi kualitas hasil pekerjaan."
    }
  ];

  return `
    <div class="nl-page">
      <header class="nl-header">
        <div class="nl-container nl-nav">
          ${brand()}

          <nav class="nl-links" aria-label="Navigasi beranda">
            <a href="#manfaat" data-scroll="manfaat">Manfaat</a>
            <a href="#aspek" data-scroll="aspek">Aspek penilaian</a>
            <a href="#cara-kerja" data-scroll="cara-kerja">Cara kerja</a>
          </nav>

          <div class="nl-nav-actions">
            ${typeof themeToggleMarkup === "function" ? themeToggleMarkup("nl-theme-toggle") : ""}
            ${
              signedIn
                ? `<a class="nl-button nl-button-small" href="#dashboard">
                    Dashboard <span aria-hidden="true">↗</span>
                   </a>`
                : `<a class="nl-login" href="#login">Masuk</a>
                   <a class="nl-button nl-button-small" href="#register">
                    Daftar usaha <span aria-hidden="true">↗</span>
                   </a>`
            }
          </div>
        </div>
      </header>

      <main id="main" tabindex="-1">
        <section class="nl-container nl-hero" aria-labelledby="nl-title">
          <div class="nl-hero-copy">
            <p class="nl-eyebrow">
              EVALUASI DAN TINDAK LANJUT USAHA
            </p>

            <h1 id="nl-title">
              Catat kendala usaha.<br><span>Pantau perbaikannya.</span>
            </h1>

            <p class="nl-intro">
              Karyawan mencatat kendala yang terjadi. Pemilik menentukan tindakan, lalu mengevaluasi enam aspek pengelolaan untuk melihat perkembangannya.
            </p>

            <div class="nl-actions">
              <a class="nl-button" href="${startLink}">
                ${startLabel} <span aria-hidden="true">→</span>
              </a>
              <a class="nl-text-link" href="#login/karyawan">Masuk sebagai karyawan</a>
              <a class="nl-text-link" href="#cara-kerja" data-scroll="cara-kerja">
                Pelajari cara kerja ↓
              </a>
            </div>

            <p class="nl-small-note">
              Penilaian terpandu · Hasil tersimpan di akun · Riwayat perkembangan
            </p>
          </div>

          <div class="nl-preview" aria-label="Ilustrasi hasil evaluasi">
            <div class="nl-preview-top">
              <span class="nl-eyebrow">GAMBARAN HASIL</span>
              <span class="nl-demo-tag">Data contoh</span>
            </div>

            <h2>Usaha kecil,<br>langkah yang terarah.</h2>
            <p class="nl-muted">
              Contoh evaluasi usaha kuliner
            </p>

            <div class="nl-score-row">
              <div class="nl-score">22<span> / 30</span></div>
              <div>
                <strong class="nl-status">Sehat</strong>
                <p class="nl-score-caption">Masih ada ruang perbaikan</p>
              </div>
            </div>

            <div class="nl-chart" role="img"
              aria-label="Contoh nilai: sumber daya 4, kepemimpinan 4,
              lingkungan kerja 3, nilai organisasi 4,
              stabilitas operasional 3, dan kinerja usaha 4 dari 5.">
              ${[
                ["SD", 4],
                ["KP", 4],
                ["LK", 3],
                ["NO", 4],
                ["ST", 3],
                ["KN", 4]
              ].map(([name, value]) => `
                <div class="nl-chart-column">
                  <span class="nl-chart-value">${value}</span>
                  <div class="nl-chart-track">
                    <span class="nl-chart-bar ${value === 3 ? "nl-chart-low" : ""}"
                      style="height:${value * 20}%"></span>
                  </div>
                  <span class="nl-chart-label">${name}</span>
                </div>
              `).join("")}
            </div>

            <div class="nl-preview-tip">
              <span class="nl-tip-icon" aria-hidden="true">↗</span>
              <div>
                <strong>Mulai dari lingkungan kerja</strong>
                <p>
                  Rapikan area yang sering menghambat pekerjaan,
                  lalu buat jadwal pemeriksaan sederhana.
                </p>
              </div>
            </div>

            <p class="nl-preview-disclaimer">
              Ilustrasi untuk menjelaskan fitur, bukan data pengguna.
              SD: sumber daya · KP: kepemimpinan · LK: lingkungan kerja ·
              NO: nilai organisasi · ST: stabilitas · KN: kinerja.
            </p>
          </div>
        </section>

        <section class="nl-audience">
          <div class="nl-container nl-audience-inner">
            <p class="nl-eyebrow">DIBUAT UNTUK SIAPA?</p>
            <p>
              Pemilik dan pengelola usaha kecil yang ingin
              <strong>memahami kondisi pengelolaan usahanya</strong>,
              menentukan prioritas, dan mencatat hasil evaluasi berkala.
            </p>
          </div>
        </section>

        <section id="manfaat" class="nl-container nl-section"
          aria-labelledby="nl-benefits-title">
          <div class="nl-section-heading">
            <div>
              <p class="nl-eyebrow">MANFAAT YANG BISA KAMU GUNAKAN</p>
              <h2 id="nl-benefits-title">
                Dari jawaban sederhana,<br>menjadi arah perbaikan.
              </h2>
            </div>
            <p>
              Hasil penilaian membantu kamu merefleksikan kebiasaan
              pengelolaan usaha dan memilih langkah berikutnya.
            </p>
          </div>

          <div class="nl-benefit-grid">
            <article class="nl-card">
              <span class="nl-feature-icon" aria-hidden="true">01</span>
              <h3>Kenali kondisi usaha</h3>
              <p>
                Jawab pertanyaan dengan pilihan kondisi yang jelas.
                Lihat skor total dan rincian enam aspek usaha.
              </p>
            </article>

            <article class="nl-card">
              <span class="nl-feature-icon" aria-hidden="true">02</span>
              <h3>Tentukan fokus perbaikan</h3>
              <p>
                Temukan aspek dengan nilai paling rendah dan baca
                saran awal yang bisa diterapkan dalam kegiatan usaha.
              </p>
            </article>

            <article class="nl-card">
              <span class="nl-feature-icon" aria-hidden="true">03</span>
              <h3>Pantau perubahan</h3>
              <p>
                Simpan evaluasi di akun, bandingkan dengan hasil
                sebelumnya, cetak hasil, atau unduh riwayat dalam CSV.
              </p>
            </article>
          </div>
        </section>

        <section id="aspek" class="nl-aspects-section"
          aria-labelledby="nl-aspects-title">
          <div class="nl-container nl-section">
            <div class="nl-section-heading">
              <div>
                <p class="nl-eyebrow">ENAM ASPEK PENGELOLAAN</p>
                <h2 id="nl-aspects-title">
                  Lihat usaha dari<br>beberapa sisi.
                </h2>
              </div>
              <p>
                Setiap aspek menggunakan nilai 1–5.
                Pilih jawaban yang paling dekat dengan kondisi usaha,
                bukan kondisi yang ingin dicapai.
              </p>
            </div>

            <div class="nl-aspect-grid">
              ${aspects.map(aspect => `
                <article class="nl-aspect">
                  <span class="nl-aspect-number">${aspect.number}</span>
                  <h3>${aspect.title}</h3>
                  <p>${aspect.description}</p>
                </article>
              `).join("")}
            </div>
          </div>
        </section>

        <section id="cara-kerja" class="nl-container nl-section"
          aria-labelledby="nl-how-title">
          <div class="nl-section-heading">
            <div>
              <p class="nl-eyebrow">CARA MENGGUNAKAN NADiUMKM</p>
              <h2 id="nl-how-title">Tiga langkah untuk memulai.</h2>
            </div>
            <p>
              Siapkan gambaran kondisi usahamu saat ini.
              Kamu dapat melakukan evaluasi kembali setelah
              menjalankan perbaikan.
            </p>
          </div>

          <ol class="nl-steps">
            <li>
              <span class="nl-step-number">1</span>
              <h3>Daftarkan usaha</h3>
              <p>
                Buat akun dan lengkapi profil usaha agar hasil
                evaluasi tercatat pada akunmu.
              </p>
            </li>
            <li>
              <span class="nl-step-number">2</span>
              <h3>Isi penilaian</h3>
              <p>
                Baca pertanyaan dan pilih kondisi yang paling sesuai
                pada masing-masing aspek.
              </p>
            </li>
            <li>
              <span class="nl-step-number">3</span>
              <h3>Tinjau dan lakukan perbaikan</h3>
              <p>
                Pelajari hasilnya, pilih satu tindakan yang realistis,
                lalu bandingkan pada evaluasi berikutnya.
              </p>
            </li>
          </ol>
        </section>

        <section class="nl-container nl-faq-section"
          aria-labelledby="nl-faq-title">
          <div>
            <p class="nl-eyebrow">SEBELUM MEMULAI</p>
            <h2 id="nl-faq-title">Pertanyaan yang sering muncul.</h2>
          </div>

          <div class="nl-faq">
            <details>
              <summary>Apa sebenarnya yang dinilai?</summary>
              <p>
                Kebiasaan dan kondisi pengelolaan usaha berdasarkan
                jawaban pemilik atau pengelola. Penilaian ini bukan
                perhitungan laba, penilaian kredit, atau audit keuangan.
              </p>
            </details>

            <details>
              <summary>Bagaimana skor dihitung?</summary>
              <p>
                Enam nilai aspek, masing-masing 1–5, dijumlahkan
                menjadi skor 6–30. Sistem menentukan kategori
                berdasarkan aturan skor yang digunakan aplikasi.
                Panduan rinci tersedia setelah masuk.
              </p>
            </details>

            <details>
              <summary>Apakah rekomendasinya menggunakan AI?</summary>
              <p>
                NadiUMKM menggunakan AI untuk menyusun saran berdasarkan jawaban penilaian, sementara kategori usaha dihitung dengan aturan skor.
              </p>
            </details>

            <details>
              <summary>Bolehkah memakai data contoh untuk latihan?</summary>
              <p>
                Boleh untuk demonstrasi tugas kuliah. Gunakan nama
                usaha yang jelas menunjukkan bahwa datanya simulasi,
                misalnya “Demo Warung Sari”, dan jangan menganggap
                hasilnya sebagai evaluasi usaha sungguhan.
              </p>
            </details>

            <details>
              <summary>Apakah hasil ini merupakan sertifikasi usaha?</summary>
              <p>
                Tidak. NadiUMKM merupakan aplikasi pembelajaran untuk
                evaluasi mandiri. Hasilnya membantu refleksi dan
                penentuan langkah awal, bukan sertifikasi atau
                jaminan keberhasilan usaha.
              </p>
            </details>
          </div>
        </section>

        <section class="nl-container">
          <div class="nl-cta">
            <div>
              <p class="nl-eyebrow">SATU LANGKAH KECIL HARI INI</p>
              <h2>Mulai dengan memahami<br>kondisi usahamu.</h2>
              <p>
                Catat kondisi sekarang, pilih fokus perbaikan,
                dan lihat perkembangannya.
              </p>
            </div>
            <a class="nl-button nl-button-light" href="${startLink}">
              ${startLabel} <span aria-hidden="true">→</span>
            </a>
          </div>
        </section>
      </main>

      <footer class="nl-container nl-footer">
        <div>
          ${brand()}
          <p>Evaluasi mandiri untuk pengelolaan usaha yang lebih terarah.</p>
        </div>
        <p>Proyek pembelajaran · NadiUMKM · <a class="nl-text-link" href="#sus">Beri penilaian kemudahan (SUS)</a></p>
      </footer>
    </div>
  `;
};

/*
 * Jika beranda sudah muncul sebelum file ini selesai dimuat,
 * perbarui beranda tersebut. Halaman lain tidak diubah.
 */
if (
  (location.hash === "" || location.hash === "#home") &&
  document.querySelector("#app > .public-nav")
) {
  render();
}
