(() => {
  "use strict";

  const dashboardSebelumnya = dashboard;

  function buatGrafikPerkembangan(rows) {
    const data = rows
      .slice(0, 10)
      .reverse()
      .filter((row) => {
        const skor = Number(row.total_score);
        return Number.isFinite(skor) && skor >= 6 && skor <= 30;
      });

    if (!data.length) return "";

    const lebar = 800;
    const tinggi = 280;
    const kiri = 48;
    const kanan = 28;
    const atas = 28;
    const bawah = 46;
    const areaLebar = lebar - kiri - kanan;
    const areaTinggi = tinggi - atas - bawah;

    const posisiX = (index) =>
      data.length === 1
        ? kiri + areaLebar / 2
        : kiri + (index / (data.length - 1)) * areaLebar;

    const posisiY = (skor) =>
      atas + ((30 - skor) / 30) * areaTinggi;

    const titik = data.map((row, index) => ({
      row,
      x: posisiX(index),
      y: posisiY(Number(row.total_score)),
    }));

    const garis = titik.map((item) => `${item.x},${item.y}`).join(" ");
    const skorAwal = Number(data[0].total_score);
    const skorAkhir = Number(data[data.length - 1].total_score);
    const perubahan = skorAkhir - skorAwal;

    let ringkasan = "Tambahkan evaluasi berikutnya untuk melihat perubahan skor.";

    if (data.length > 1) {
      ringkasan =
        perubahan > 0
          ? `Naik ${perubahan} poin dibanding evaluasi pertama pada grafik ini.`
          : perubahan < 0
            ? `Turun ${Math.abs(perubahan)} poin dibanding evaluasi pertama pada grafik ini.`
            : "Skor terakhir sama dengan evaluasi pertama pada grafik ini.";
    }

    const kisi = [0, 6, 12, 18, 24, 30]
      .map((nilai) => {
        const y = posisiY(nilai);

        return `
          <line
            x1="${kiri}" y1="${y}"
            x2="${lebar - kanan}" y2="${y}"
            stroke="#dce5dc"
            stroke-dasharray="4 5"
          />
          <text
            x="${kiri - 12}" y="${y + 4}"
            text-anchor="end"
            fill="#657970"
            font-size="12"
          >${nilai}</text>
        `;
      })
      .join("");

    const penanda = titik
      .map(({ row, x, y }, index) => {
        const tautan = `#result/${encodeURIComponent(row.id)}`;

        return `
          <a href="${tautan}"
             aria-label="Lihat evaluasi ${index + 1}, skor ${Number(row.total_score)} dari 30">
            <title>${esc(date(row.created_at))} WIB — ${Number(row.total_score)}/30</title>
            <circle cx="${x}" cy="${y}" r="10" fill="transparent" />
            <circle
              cx="${x}" cy="${y}" r="5"
              fill="#227d60"
              stroke="#ffffff"
              stroke-width="2"
            />
          </a>
          <text
            x="${x}" y="${y - 13}"
            text-anchor="middle"
            fill="#143c32"
            font-size="12"
            font-weight="700"
          >${Number(row.total_score)}</text>
          <text
            x="${x}" y="${tinggi - 17}"
            text-anchor="middle"
            fill="#657970"
            font-size="12"
          >${index + 1}</text>
        `;
      })
      .join("");

    const tabel = data
      .map(
        (row, index) => `
          <tr>
            <td>${index + 1}</td>
            <td>${esc(date(row.created_at))} WIB</td>
            <td><strong>${Number(row.total_score)}</strong> / 30</td>
            <td>
              <a class="text-link"
                 href="#result/${encodeURIComponent(row.id)}">
                Lihat hasil ↗
              </a>
            </td>
          </tr>
        `
      )
      .join("");

    return `
      <section class="panel nadi-trend">
        <div class="panel-heading">
          <div>
            <h2>Perkembangan skor usaha</h2>
            <p>${data.length} evaluasi terbaru · skala 6–30</p>
          </div>
          <a href="#history" class="text-link">Semua riwayat ↗</a>
        </div>

        <div class="nadi-trend-summary">
          <strong>${skorAkhir}<span> / 30</span></strong>
          <p>${ringkasan}</p>
        </div>

        <div class="nadi-trend-scroll">
          <svg
            class="nadi-trend-chart"
            viewBox="0 0 ${lebar} ${tinggi}"
            role="img"
            aria-labelledby="nadi-trend-title nadi-trend-description"
          >
            <title id="nadi-trend-title">Grafik perkembangan skor usaha</title>
            <desc id="nadi-trend-description">
              ${esc(ringkasan)}
              Rincian tanggal dan skor tersedia di bawah grafik.
            </desc>

            ${kisi}

            ${
              data.length > 1
                ? `<polyline
                    points="${garis}"
                    fill="none"
                    stroke="#227d60"
                    stroke-width="3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  />`
                : ""
            }

            ${penanda}
          </svg>
        </div>

        <p class="nadi-trend-caption">
          Urutan evaluasi, dari yang paling lama ke terbaru.
          Jarak antartitik tidak menunjukkan selang waktu.
        </p>

        <details class="nadi-trend-details">
          <summary>Lihat rincian tanggal dan skor</summary>
          <div class="nadi-trend-scroll">
            <table class="nadi-trend-table">
              <caption>Evaluasi yang ditampilkan pada grafik</caption>
              <thead>
                <tr>
                  <th scope="col">Urutan</th>
                  <th scope="col">Tanggal evaluasi</th>
                  <th scope="col">Skor</th>
                  <th scope="col">Detail</th>
                </tr>
              </thead>
              <tbody>${tabel}</tbody>
            </table>
          </div>
        </details>
      </section>
    `;
  }

  dashboard = function () {
    const template = document.createElement("template");
    template.innerHTML = dashboardSebelumnya();

    const bagianDashboard =
      template.content.querySelector(".dashboard-grid");

    if (bagianDashboard) {
      const grafik = buatGrafikPerkembangan(state.rows);

      if (grafik) {
        // Hapus panel riwayat ringkas yang berulang.
        // Halaman Riwayat penilaian tetap tersedia.
        const panelBerikutnya = bagianDashboard.nextElementSibling;

        const judulPanel = panelBerikutnya
          ?.querySelector("h2")
          ?.textContent.trim();

        if (
          panelBerikutnya?.matches("section.panel") &&
          judulPanel === "Jejak perkembangan"
        ) {
          panelBerikutnya.remove();
        }

        // Letakkan grafik setelah profil faktor dan saran tindakan.
        bagianDashboard.insertAdjacentHTML("afterend", grafik);
      }
    }

    return template.innerHTML;
  };
})();