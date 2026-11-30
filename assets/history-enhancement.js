(() => {
  "use strict";

  let kategoriDipilih = "";
  let urutanDipilih = "terbaru";

  const daftarKategori = [
    ["SANGAT_SEHAT", "Sangat Sehat"],
    ["SEHAT", "Sehat"],
    ["CUKUP_SEHAT", "Cukup Sehat"],
    ["KURANG_SEHAT", "Kurang Sehat"]
  ];

  const daftarUrutan = [
    ["terbaru", "Evaluasi terbaru"],
    ["terlama", "Evaluasi terlama"],
    ["tertinggi", "Skor tertinggi"],
    ["terendah", "Skor terendah"]
  ];

  function buatPilihan(daftar, pilihan) {
    return daftar.map(([nilai, label]) => `
      <option
        value="${nilai}"
        ${nilai === pilihan ? "selected" : ""}
      >${label}</option>
    `).join("");
  }

  function bandingkanTanggal(a, b) {
    return String(b.created_at).localeCompare(String(a.created_at))
      || Number(b.id) - Number(a.id);
  }

  function ambilHasil() {
    // Buat salinan supaya urutan data dashboard tidak berubah.
    const hasil = state.rows.filter(
      row => !kategoriDipilih || row.category === kategoriDipilih
    );

    hasil.sort((a, b) => {
      if (urutanDipilih === "terlama") {
        return bandingkanTanggal(b, a);
      }

      if (urutanDipilih === "tertinggi") {
        return Number(b.total_score) - Number(a.total_score)
          || bandingkanTanggal(a, b);
      }

      if (urutanDipilih === "terendah") {
        return Number(a.total_score) - Number(b.total_score)
          || bandingkanTanggal(a, b);
      }

      return bandingkanTanggal(a, b);
    });

    return hasil;
  }

  history = function () {
    const hasil = ambilHasil();
    const adaData = state.rows.length > 0;
    const filterBerubah =
      kategoriDipilih !== "" || urutanDipilih !== "terbaru";

    const tombolEkspor = adaData
      ? `<a href="api.php?action=export" class="btn secondary">
           ${icon("download")} Unduh CSV
         </a>`
      : "";

    return heading(
      "CATATAN PERKEMBANGAN",
      "Riwayat penilaian",
      "Temukan evaluasi sebelumnya dan pelajari perubahan kondisi usahamu.",
      tombolEkspor
    ) + `
      <section class="panel nadi-history">
        <div class="nadi-history-heading">
          <div>
            <h2>Evaluasi yang tersimpan</h2>
            <p>
              Setiap evaluasi mencatat kondisi usaha
              berdasarkan jawabanmu saat itu.
            </p>
          </div>
          <span class="nadi-history-count">
            ${state.rows.length} evaluasi
          </span>
        </div>

        ${adaData ? `
          <div class="nadi-history-tools">
            <label for="nadi-history-category">
              <span>Kategori hasil</span>
              <select id="nadi-history-category">
                <option value="">Semua kategori</option>
                ${buatPilihan(daftarKategori, kategoriDipilih)}
              </select>
            </label>

            <label for="nadi-history-sort">
              <span>Urutkan berdasarkan</span>
              <select id="nadi-history-sort">
                ${buatPilihan(daftarUrutan, urutanDipilih)}
              </select>
            </label>

            <button
              type="button"
              id="nadi-history-reset"
              class="btn secondary"
              ${filterBerubah ? "" : "disabled"}
            >
              Reset filter
            </button>
          </div>

          <p class="nadi-history-caption" role="status">
            Menampilkan <strong>${hasil.length}</strong>
            dari ${state.rows.length} evaluasi yang dimuat.
          </p>
        ` : ""}

        ${hasil.length
          ? historyTable(hasil)
          : `
            <div class="nadi-history-empty">
              <h3>
                ${adaData
                  ? "Belum ada evaluasi pada kategori ini."
                  : "Belum ada penilaian yang tersimpan."}
              </h3>
              <p>
                ${adaData
                  ? "Pilih kategori lain atau tekan Reset filter."
                  : "Mulai penilaian pertama untuk mengenali kondisi usahamu."}
              </p>
              ${adaData ? "" : `
                <a href="#assessment" class="btn primary">
                  Mulai penilaian →
                </a>
              `}
            </div>
          `
        }

        ${adaData ? `
          <div class="nadi-history-note">
            <p>
              <strong>Membaca riwayat:</strong>
              klik “Lihat hasil” untuk membuka rincian skor
              dan saran tindakan pada evaluasi tersebut.
            </p>
            <p>
              Halaman memuat maksimal 500 evaluasi terbaru.
              Unduhan CSV tidak mengikuti filter dan urutan di halaman ini.
            </p>
          </div>
        ` : ""}
      </section>
    `;
  };

  function tampilkanUlang(fokusId) {
    const main = document.getElementById("main");
    if (!main) return;

    main.innerHTML = history();

    if (fokusId) {
      document.getElementById(fokusId)?.focus({
        preventScroll: true
      });
    }
  }

  document.addEventListener("change", event => {
    if (event.target.id === "nadi-history-category") {
      kategoriDipilih = event.target.value;
      tampilkanUlang("nadi-history-category");
    }

    if (event.target.id === "nadi-history-sort") {
      urutanDipilih = event.target.value;
      tampilkanUlang("nadi-history-sort");
    }
  });

  document.addEventListener("click", event => {
    if (!event.target.closest("#nadi-history-reset")) return;

    kategoriDipilih = "";
    urutanDipilih = "terbaru";
    tampilkanUlang("nadi-history-category");
  });
})();