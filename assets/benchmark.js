(() => {
  "use strict";

  // Halaman "Perbandingan UMKM": membandingkan hasil usaha dengan
  // 428 data SIMULASI. Bukan hasil survei nyata (lihat label di layar).

  const SUMBER = "data/benchmark-umkm.json?v=1";
  const LABEL_SIMULASI =
    "Data simulasi 428 UMKM untuk demonstrasi, bukan hasil survei nyata.";

  const kategori = [
    ["KURANG_SEHAT", "Kurang Sehat", "6–12", "#b91c1c"],
    ["CUKUP_SEHAT", "Cukup Sehat", "13–18", "#d97706"],
    ["SEHAT", "Sehat", "19–24", "#5f8f4f"],
    ["SANGAT_SEHAT", "Sangat Sehat", "25–30", "#143c32"]
  ];

  const namaFaktor = {
    sumber_daya: "Sumber daya",
    kepemimpinan: "Kepemimpinan",
    lingkungan_kerja: "Lingkungan kerja",
    nilai_organisasi: "Nilai organisasi",
    stabilitas: "Stabilitas operasional",
    kinerja: "Kinerja usaha"
  };

  let data = null;
  let galat = false;
  let janji = null;
  let sektorDipilih = null; // null = ikut sektor usaha, "" = semua sektor

  function muat() {
    if (!janji) {
      janji = fetch(SUMBER, { cache: "no-cache" })
        .then((r) => {
          if (!r.ok) throw new Error("Data tidak ditemukan");
          return r.json();
        })
        .then((d) => { data = d; })
        .catch(() => { galat = true; });
    }
    return janji;
  }

  const totalSkor = (baris) => baris.slice(1).reduce((a, b) => a + b, 0);

  function kodeKategori(total) {
    if (total >= 25) return "SANGAT_SEHAT";
    if (total >= 19) return "SEHAT";
    if (total >= 13) return "CUKUP_SEHAT";
    return "KURANG_SEHAT";
  }

  function sektorAktif() {
    if (sektorDipilih !== null) return sektorDipilih;
    const milikku = state.user?.sector;
    return data?.sectors.includes(milikku) ? milikku : "";
  }

  function hitung(sektor) {
    const indeks = sektor ? data.sectors.indexOf(sektor) : -1;
    const baris = data.rows.filter((r) => indeks < 0 || r[0] === indeks);
    const n = baris.length;
    const jumlahKategori = Object.fromEntries(kategori.map((k) => [k[0], 0]));
    const totals = baris.map(totalSkor);
    totals.forEach((t) => { jumlahKategori[kodeKategori(t)]++; });
    const rataFaktor = data.factors.map((_, i) =>
      n ? baris.reduce((a, r) => a + r[i + 1], 0) / n : 0
    );
    const rataTotal = n ? totals.reduce((a, b) => a + b, 0) / n : 0;
    return { n, jumlahKategori, rataFaktor, rataTotal, totals };
  }

  const persen = (bagian, total) => (total ? Math.round((bagian / total) * 100) : 0);
  const angka = (x) => x.toLocaleString("id-ID", { maximumFractionDigits: 1, minimumFractionDigits: 1 });

  // Dasar perbandingan: "semua" = akumulasi (rata-rata) seluruh penilaian,
  // "terakhir" = hanya penilaian paling baru.
  let dasar = "semua";
  const tglPendek = (s) => new Intl.DateTimeFormat("id-ID", { dateStyle: "medium", timeZone: "Asia/Jakarta" }).format(new Date(String(s).replace(" ", "T") + "+07:00"));

  function profilku() {
    const rows = (state.rows || []).filter((r) => r?.answers && Number.isFinite(Number(r.total_score)));
    if (!rows.length) return null;
    const terbaru = rows[0];
    if (dasar === "terakhir" || rows.length === 1) {
      return {
        mode: "terakhir", n: rows.length, jumlah: 1,
        total: Number(terbaru.total_score), answers: terbaru.answers,
        label: `Penilaian terakhir (${tglPendek(terbaru.created_at)})`
      };
    }
    const answers = {};
    Object.keys(namaFaktor).forEach((k) => {
      answers[k] = rows.reduce((a, r) => a + Number(r.answers[k] ?? 0), 0) / rows.length;
    });
    const total = rows.reduce((a, r) => a + Number(r.total_score), 0) / rows.length;
    return {
      mode: "semua", n: rows.length, jumlah: rows.length, total, answers,
      label: `Rata-rata dari ${rows.length} penilaian (${tglPendek(rows[rows.length - 1].created_at)} – ${tglPendek(terbaru.created_at)})`
    };
  }

  function peringkatDari(totals, skor) {
    return totals.filter((t) => t > skor).length + 1;
  }

  function posisiku(totals) {
    const pf = profilku();
    if (!pf) return null;
    const saya = pf.total;
    const dibawah = totals.filter((t) => t < saya).length;
    const peringkat = peringkatDari(totals, saya);
    // Perubahan peringkat: penilaian terbaru dibanding penilaian sebelumnya.
    const rows = state.rows || [];
    let perubahan = null;
    if (rows.length > 1) {
      const sekarang = peringkatDari(totals, Number(rows[0].total_score));
      const sebelum = peringkatDari(totals, Number(rows[1].total_score));
      perubahan = { selisih: sebelum - sekarang, sekarang, sebelum };
    }
    return {
      saya, persen: persen(dibawah, totals.length), peringkat, dari: totals.length + 1,
      kode: kodeKategori(saya), terakhir: { answers: pf.answers }, profil: pf, perubahan
    };
  }

  const pesanKategori = {
    SANGAT_SEHAT: {
      judul: "Luar biasa! UMKM Anda masuk kategori Sangat Sehat.",
      isi: "Kerja keras Anda dan tim terbukti membuahkan hasil. Pertahankan kebiasaan baik ini, catat apa yang membuatnya berhasil, dan bagikan kepada tim agar tetap konsisten.",
      tipe: "bagus"
    },
    SEHAT: {
      judul: "Selamat! UMKM Anda masuk kategori Sehat.",
      isi: "Lanjutkan kerja keras Anda dan tim. Sedikit perbaikan pada faktor yang masih rendah dapat membawa usaha Anda ke tingkat Sangat Sehat.",
      tipe: "bagus"
    },
    CUKUP_SEHAT: {
      judul: "UMKM Anda berada di kategori Cukup Sehat.",
      isi: "Fondasinya sudah ada. Pilih satu atau dua faktor yang paling lemah dan perbaiki bersama tim minggu ini. Perubahan kecil yang konsisten akan terasa hasilnya.",
      tipe: "sedang"
    },
    KURANG_SEHAT: {
      judul: "UMKM Anda saat ini berada di kategori Kurang Sehat.",
      isi: "Jangan berkecil hati. Banyak usaha memulai dari titik ini, dan penilaian ini justru membantu Anda tahu apa yang perlu diperbaiki lebih dulu. Mulailah dari satu langkah kecil dan ajak tim ikut membantu.",
      tipe: "perlu"
    }
  };

  function sarana(jawaban, kode) {
    if (!jawaban || kode === "SANGAT_SEHAT") return [];
    const jumlah = kode === "SEHAT" ? 1 : 2;
    return [...factors]
      .sort((a, b) => (jawaban[a.key] ?? 5) - (jawaban[b.key] ?? 5))
      .slice(0, jumlah);
  }

  function teksPerubahan(p) {
    if (!p.perubahan) return "";
    const s = p.perubahan.selisih;
    const arah = s > 0 ? `naik ${s} peringkat` : s < 0 ? `turun ${Math.abs(s)} peringkat` : "tetap";
    return `Penilaian terbaru ${s === 0 ? "membuat peringkatmu" : "membuat peringkatmu"} ${arah} dibanding penilaian sebelumnya (#${p.perubahan.sebelum} → #${p.perubahan.sekarang}).`;
  }

  function notifikasi(sektor, ringkas) {
    if (!state.rows?.length) return "";
    const h = hitung(sektor);
    const semua = hitung("");
    const p = posisiku(h.totals);
    const pSemua = posisiku(semua.totals);
    if (!p) return "";
    const pesan = pesanKategori[p.kode];
    const kelompok = sektor ? `UMKM sektor ${esc(sektor)}` : "UMKM";
    const saran = sarana(p.terakhir.answers, p.kode);
    const daftarSaran = saran.length && !ringkas
      ? `<div class="nadi-bench-advice">
           <strong>Saran untuk langkah berikutnya</strong>
           <ul>${saran.map((f) => `<li><b>${esc(f.name)}</b> (nilai ${angka(p.terakhir.answers[f.key])}/5): ${esc(f.tip)}</li>`).join("")}</ul>
         </div>`
      : "";
    const taut = ringkas
      ? `<a href="#benchmark" class="text-link">Lihat perbandingan lengkap ↗</a>`
      : "";
    const perubahan = teksPerubahan(p);
    return `
      <section class="nadi-bench-alert nadi-bench-${pesan.tipe}" role="status" aria-live="polite">
        <div class="nadi-bench-rank">
          <small>Peringkat</small>
          <strong>#${p.peringkat}</strong>
          <span>dari ${p.dari} ${kelompok}</span>
        </div>
        <div class="nadi-bench-message">
          <h2>${pesan.judul}</h2>
          <p>${pesan.isi}</p>
          <p class="nadi-bench-sub">
            <span class="nadi-bench-basis">${esc(p.profil.label)}</span><br>
            Skor Anda ${angka(p.saya)}/30 · peringkat #${pSemua.peringkat} dari ${pSemua.dari} UMKM di semua sektor.
            ${LABEL_SIMULASI}
          </p>
          ${perubahan ? `<p class="nadi-bench-trend ${p.perubahan.selisih > 0 ? "up" : p.perubahan.selisih < 0 ? "down" : ""}">${perubahan}</p>` : ""}
          ${daftarSaran}
          ${taut}
        </div>
      </section>`;
  }

  function pilihSektor(terpilih) {
    const opsi = ["", ...data.sectors].map((s) =>
      `<option value="${esc(s)}" ${s === terpilih ? "selected" : ""}>${s ? esc(s) : "Semua sektor"}</option>`
    ).join("");
    const banyak = (state.rows?.length || 0) > 1;
    const dasarOpsi = banyak
      ? `<label for="nadi-bench-basis">
           <span>Skor usahamu dihitung dari</span>
           <select id="nadi-bench-basis">
             <option value="semua" ${dasar === "semua" ? "selected" : ""}>Akumulasi semua penilaian (${state.rows.length})</option>
             <option value="terakhir" ${dasar === "terakhir" ? "selected" : ""}>Hanya penilaian terakhir</option>
           </select>
         </label>`
      : "";
    return `
      <div class="nadi-bench-tools">
        <label for="nadi-bench-sector">
          <span>Bandingkan dengan sektor</span>
          <select id="nadi-bench-sector">${opsi}</select>
        </label>
        ${dasarOpsi}
      </div>`;
  }

  function batangKategori(h, kodeku) {
    return kategori.map(([kode, nama, rentang, warna]) => {
      const jumlah = h.jumlahKategori[kode];
      const p = persen(jumlah, h.n);
      const lencana = kode === kodeku ? `<span class="nadi-bench-you">UMKM Anda di sini</span>` : "";
      return `
        <div class="nadi-bench-row">
          <div class="nadi-bench-label"><strong>${nama}</strong><small>skor ${rentang}</small>${lencana}</div>
          <div class="nadi-bench-track" aria-hidden="true">
            <span style="width:${p}%;background:${warna}"></span>
          </div>
          <div class="nadi-bench-value">${jumlah} UMKM · ${p}%</div>
        </div>`;
    }).join("");
  }

  const labelSingkat = {
    sumber_daya: "Sumber daya",
    kepemimpinan: "Kepemimpinan",
    lingkungan_kerja: "Lingkungan",
    nilai_organisasi: "Nilai org.",
    stabilitas: "Stabilitas",
    kinerja: "Kinerja"
  };

  function radarPerbandingan(h, jawabanku) {
    const point = (i, r) => [165 + Math.sin((i * Math.PI) / 3) * r, 148 - Math.cos((i * Math.PI) / 3) * r];
    const pts = (r) => data.factors.map((_, i) => point(i, r).join(",")).join(" ");
    const kisi = [1, 2, 3, 4, 5]
      .reverse()
      .map((n) => `<polygon points="${pts(n * 20)}" fill="${n === 5 ? "#f7f9f5" : "none"}" stroke="#dce5de"/>`)
      .join("");
    const sumbu = data.factors.map((_, i) => `<path d="M165 148 ${point(i, 100).join(" ")}" stroke="#dce5de"/>`).join("");
    const poligonRata = `<polygon points="${data.factors.map((_, i) => point(i, h.rataFaktor[i] * 20).join(",")).join(" ")}" fill="#b36c2718" stroke="#b36c27" stroke-width="2" stroke-dasharray="5 3"/>`;
    const titikRata = data.factors.map((kunci, i) => {
      const [x, y] = point(i, h.rataFaktor[i] * 20);
      return `<g class="radar-point"><title>Rata-rata ${namaFaktor[kunci]}: ${angka(h.rataFaktor[i])} dari 5</title><circle cx="${x}" cy="${y}" r="8" fill="transparent"/><circle cx="${x}" cy="${y}" r="3.5" fill="#b36c27"/></g>`;
    }).join("");
    const poligonSaya = jawabanku
      ? `<polygon points="${data.factors.map((k, i) => point(i, Number(jawabanku[k]) * 20).join(",")).join(" ")}" fill="#25866324" stroke="#258663" stroke-width="2.5"/>` +
        data.factors.map((kunci, i) => {
          const nilai = Number(jawabanku[kunci]);
          const [x, y] = point(i, nilai * 20);
          return `<g class="radar-point"><title>Usahamu · ${namaFaktor[kunci]}: ${angka(nilai)} dari 5 (rata-rata ${angka(h.rataFaktor[i])})</title><circle cx="${x}" cy="${y}" r="9" fill="transparent"/><circle cx="${x}" cy="${y}" r="4.5" fill="#258663" stroke="#fff" stroke-width="1.5"/></g>`;
        }).join("")
      : "";
    const label = data.factors.map((kunci, i) => {
      const [tx, ty] = point(i, 124);
      return `<text x="${tx}" y="${ty}" text-anchor="middle" dominant-baseline="middle">${labelSingkat[kunci]}</text>`;
    }).join("");

    return `
      <div class="nadi-bench-radar-wrap">
        <svg class="radar nadi-bench-radar" viewBox="0 0 330 296" role="img" aria-label="Grafik radar perbandingan enam faktor">
          ${kisi}${sumbu}${poligonRata}${poligonSaya}${titikRata}${label}
          <text x="172" y="50" class="axis">5</text>
          <text x="172" y="130" class="axis">1</text>
        </svg>
        <div class="nadi-bench-legend">
          ${jawabanku ? `<span><i class="dot-you"></i> Usahamu</span>` : ""}
          <span><i class="dot-avg"></i> Rata-rata pembanding</span>
        </div>
      </div>`;
  }

  function batangFaktor(h, jawabanku) {
    return data.factors.map((kunci, i) => {
      const rata = h.rataFaktor[i];
      const lebar = (rata / 5) * 100;
      const milikku = jawabanku?.[kunci];
      const selisih = milikku ? milikku - rata : null;
      const lencanaSelisih = selisih !== null
        ? `<em class="nadi-bench-delta ${selisih >= 0 ? "up" : "down"}">${selisih >= 0 ? "+" : ""}${angka(selisih)}</em>`
        : "";
      const tooltip = milikku
        ? `${namaFaktor[kunci]} — Rata-rata: ${angka(rata)}/5 · Nilaimu: ${angka(milikku)}/5`
        : `${namaFaktor[kunci]} — Rata-rata: ${angka(rata)}/5`;
      const penanda = milikku
        ? `<span class="nadi-bench-mark" style="left:${(milikku / 5) * 100}%" title="${tooltip}"></span>`
        : "";
      const keterangan = milikku
        ? `Rata ${angka(rata)} · kamu <b>${angka(milikku)}</b> ${lencanaSelisih}`
        : `Rata-rata ${angka(rata)}`;
      return `
        <div class="nadi-bench-row" title="${tooltip}">
          <div class="nadi-bench-label"><strong>${namaFaktor[kunci]}</strong></div>
          <div class="nadi-bench-track nadi-bench-track-factor" aria-hidden="true">
            <span style="width:${lebar}%"></span>${penanda}
          </div>
          <div class="nadi-bench-value">${keterangan}</div>
        </div>`;
    }).join("");
  }

  function halaman() {
    if (galat) {
      return heading("PEMBANDING", "Perbandingan UMKM", "Lihat posisi usahamu dibanding UMKM lain.") +
        `<section class="panel"><div class="notice error" role="alert">Data perbandingan belum dapat dimuat. Muat ulang halaman atau coba lagi nanti.</div></section>`;
    }
    if (!data) {
      return heading("PEMBANDING", "Perbandingan UMKM", "Lihat posisi usahamu dibanding UMKM lain.") +
        `<p class="boot" role="status" id="nadi-bench-loading">Memuat data perbandingan…</p>`;
    }

    const sektor = sektorAktif();
    const h = hitung(sektor);
    const pos = posisiku(h.totals);
    const nama = sektor || "semua sektor";
    const terbanyak = kategori
      .slice()
      .sort((a, b) => h.jumlahKategori[b[0]] - h.jumlahKategori[a[0]])[0];

    const posisiMetric = pos
      ? metric("Peringkatmu", `#${pos.peringkat}`, `Dari ${pos.dari} UMKM (termasuk usahamu)`, "spark")
      : metric("Peringkatmu", "—", "Tersedia setelah penilaian pertama", "spark");

    return heading(
      "PEMBANDING",
      "Perbandingan UMKM",
      "Lihat posisi usahamu dibanding gambaran UMKM lain. Gunakan sebagai bahan refleksi, bukan perlombaan."
    ) + notifikasi(sektor, false) + `
      <div class="nadi-bench-notice" role="note">
        <strong>Data simulasi.</strong> ${LABEL_SIMULASI}
        Angka di halaman ini dibuat otomatis untuk menunjukkan fitur perbandingan.
      </div>
      <section class="panel nadi-bench">
        ${pilihSektor(sektor)}
        <p class="nadi-bench-caption" role="status">
          Menampilkan <strong>${h.n}</strong> UMKM ${sektor ? "sektor " + esc(sektor) : "dari semua sektor"}.
        </p>
        <div class="metrics">
          ${metric("Jumlah UMKM", h.n, `Data simulasi · ${esc(nama)}`, "chart")}
          ${metric("Rata-rata skor", `${angka(h.rataTotal)}<em>/30</em>`, "Rata-rata total enam faktor", "chart")}
          ${metric("Kategori terbanyak", `<span class="metric-word">${terbanyak[1]}</span>`, `${persen(h.jumlahKategori[terbanyak[0]], h.n)}% dari UMKM ini`, "leaf")}
          ${posisiMetric}
        </div>

        <div class="nadi-bench-block">
          <h2>Sebaran kategori kesehatan</h2>
          <p>Berapa banyak UMKM pada tiap kategori.</p>
          ${batangKategori(h, pos?.kode)}
        </div>

        <div class="nadi-bench-visual-grid">
          <div class="nadi-bench-block nadi-bench-radar-box">
            <h2>Profil radar enam faktor</h2>
            <p>${pos ? "Garis hijau menunjukkan usahamu dibanding rata-rata kelompok." : "Gambaran rata-rata enam faktor kelompok ini."}</p>
            ${radarPerbandingan(h, pos?.terakhir.answers)}
          </div>
          <div class="nadi-bench-block">
            <h2>Rincian rata-rata faktor</h2>
            <p>Skala 1–5.${pos ? " Titik gelap dan angka selisih menunjukkan posisimu." : ""}</p>
            ${batangFaktor(h, pos?.terakhir.answers)}
          </div>
        </div>
      </section>`;
  }

  function kartuDashboard() {
    if (!data || !state.rows?.length) return "";
    const sektor = data.sectors.includes(state.user?.sector) ? state.user.sector : "";
    return notifikasi(sektor, true);
  }

  // 1) Menu baru di sidebar pemilik, sesudah "Riwayat penilaian".
  const sesudahRiwayat = navItems.findIndex(([href]) => href === "history");
  navItems.splice(sesudahRiwayat + 1, 0, ["benchmark", "chart", "Perbandingan UMKM"]);

  // 2) Rute #benchmark: halaman "tidak ditemukan" milik router diganti.
  const emptyAsli = empty;
  empty = function (title, ...sisa) {
    if (title === "Halaman tidak ditemukan." && location.hash.split("/")[0] === "#benchmark") {
      muat().then(() => {
        const main = document.getElementById("main");
        if (main && location.hash.split("/")[0] === "#benchmark") main.innerHTML = halaman();
      });
      return halaman();
    }
    return emptyAsli(title, ...sisa);
  };

  // 3) Notifikasi peringkat di bagian atas Ringkasan, di bawah judul halaman.
  const dashboardSebelumnya = dashboard;
  dashboard = function () {
    const template = document.createElement("template");
    template.innerHTML = dashboardSebelumnya();
    const kartu = kartuDashboard();
    const judul = template.content.querySelector(".page-heading");
    if (kartu && judul) {
      judul.insertAdjacentHTML("afterend", kartu);
    } else if (!data && !galat && state.rows?.length) {
      // Data belum selesai dimuat: sisipkan notifikasi setelah data tiba.
      muat().then(() => {
        const sudah = document.querySelector(".nadi-bench-alert");
        const acuan = document.querySelector(".page-heading");
        if (!sudah && acuan && location.hash === "#dashboard") {
          acuan.insertAdjacentHTML("afterend", kartuDashboard());
        }
      });
    }
    return template.innerHTML;
  };

  document.addEventListener("change", (event) => {
    if (event.target.id === "nadi-bench-basis") {
      dasar = event.target.value === "terakhir" ? "terakhir" : "semua";
      const m = document.getElementById("main");
      if (m) m.innerHTML = halaman();
      document.getElementById("nadi-bench-basis")?.focus({ preventScroll: true });
      return;
    }
    if (event.target.id !== "nadi-bench-sector") return;
    sektorDipilih = event.target.value;
    const main = document.getElementById("main");
    if (!main) return;
    main.innerHTML = halaman();
    document.getElementById("nadi-bench-sector")?.focus({ preventScroll: true });
  });

  muat();
})();
