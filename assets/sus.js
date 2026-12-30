"use strict";

/*
 * Uji kebergunaan SUS (System Usability Scale) untuk fase Adapt-Measure.
 * - Tamu & Pemilik UMKM mengisi kuesioner SUS (#sus).
 * - Admin melihat ringkasan hasil & mengelola/mengedit isi kuesioner SUS (bukan mengisi).
 */
(() => {
  const DEFAULT_CONFIG = {
    title: "Beri penilaian kemudahan penggunaan",
    intro: "Jawab 10 pernyataan berikut sesuai pengalamanmu memakai NadiUMKM. Tidak ada jawaban benar atau salah. Butuh sekitar 2 menit.",
    items: [
      "Saya ingin sering menggunakan NadiUMKM.",
      "Saya merasa NadiUMKM terlalu rumit untuk digunakan.",
      "Saya merasa NadiUMKM mudah digunakan.",
      "Saya membutuhkan bantuan orang lain yang paham teknis untuk dapat menggunakan NadiUMKM.",
      "Saya merasa fitur-fitur NadiUMKM terpadu dengan baik.",
      "Saya merasa ada terlalu banyak hal yang tidak konsisten di NadiUMKM.",
      "Saya membayangkan kebanyakan orang akan cepat belajar menggunakan NadiUMKM.",
      "Saya merasa NadiUMKM sangat membingungkan.",
      "Saya merasa sangat percaya diri saat menggunakan NadiUMKM.",
      "Saya perlu belajar banyak hal sebelum dapat menggunakan NadiUMKM."
    ]
  };
  const ROLES = ["Pemilik UMKM", "Karyawan", "Mahasiswa / dosen", "Lainnya"];
  const SCALE = ["Sangat tidak setuju", "Tidak setuju", "Netral", "Setuju", "Sangat setuju"];

  let susConfig = { ...DEFAULT_CONFIG, items: [...DEFAULT_CONFIG.items] };

  // Menu di ruang pemilik, sesudah "Panduan penilaian".
  navItems.push(["sus", "check", "Uji kebergunaan (SUS)"]);

  const angka = (n) => Number(n).toLocaleString("id-ID", { maximumFractionDigits: 1 });

  function formHtml(cfg) {
    return `
      <section class="panel sus-panel">
        <div class="panel-heading">
          <div>
            <h2>${esc(cfg.title)}</h2>
            <p>${esc(cfg.intro)}</p>
          </div>
        </div>
        <form id="sus-form" novalidate>
          <div class="two-grid sus-who">
            <label class="field"><span>Nama (opsional)</span>
              <input type="text" name="respondent" maxlength="60" autocomplete="name" placeholder="Boleh dikosongkan"></label>
            <label class="field"><span>Kamu sebagai</span>
              <select name="role">${ROLES.map((r) => `<option>${r}</option>`).join("")}</select></label>
          </div>
          <ol class="sus-list">
            ${cfg.items.map((text, i) => `
              <li class="sus-item" data-sus-item="${i}">
                <p class="sus-text"><span class="sus-no">${i + 1}</span>${esc(text)}</p>
                <div class="sus-scale" role="radiogroup" aria-label="Jawaban pernyataan ${i + 1}">
                  <span class="sus-end" aria-hidden="true">${SCALE[0]}</span>
                  ${[1, 2, 3, 4, 5].map((v) => `
                    <label class="sus-choice" title="${SCALE[v - 1]}">
                      <input type="radio" name="q${i}" value="${v}" aria-label="${v} — ${SCALE[v - 1]}">
                      <span>${v}</span>
                    </label>`).join("")}
                  <span class="sus-end" aria-hidden="true">${SCALE[4]}</span>
                </div>
              </li>`).join("")}
          </ol>
          <label class="field"><span>Saran perbaikan (opsional)</span>
            <textarea name="comment" rows="3" maxlength="500" placeholder="Apa yang membingungkan atau perlu diperbaiki?"></textarea></label>
          <div class="form-error" role="alert" hidden></div>
          <button type="submit" class="btn">Kirim penilaian ${icon("arrow")}</button>
        </form>
      </section>`;
  }

  function editorHtml(cfg) {
    return `
      <section class="panel sus-panel">
        <div class="panel-heading">
          <div>
            <h2>Kelola isi kuesioner SUS</h2>
            <p>Ubah judul, pengantar, atau 10 pernyataan SUS yang ditampilkan kepada responden. Nomor ganjil bernada positif dan nomor genap bernada negatif agar rumus skor SUS tetap akurat.</p>
          </div>
          <button type="button" class="btn secondary" data-sus-reset>Kembalikan bawaan</button>
        </div>
        <form id="sus-editor-form">
          <label class="field"><span>Judul kuesioner</span>
            <input type="text" name="title" maxlength="120" value="${esc(cfg.title)}" required></label>
          <label class="field"><span>Kalimat pengantar</span>
            <textarea name="intro" rows="2" maxlength="350" required>${esc(cfg.intro)}</textarea></label>
          <div class="sus-editor-items">
            ${cfg.items.map((text, i) => `
              <label class="field">
                <span>Pernyataan ${i + 1} · <small class="muted">${i % 2 === 0 ? "Ganjil (positif)" : "Genap (negatif)"}</small></span>
                <input type="text" name="item_${i}" maxlength="240" value="${esc(text)}" required>
              </label>`).join("")}
          </div>
          <div class="form-error" role="alert" hidden></div>
          <div class="team-actions">
            <button type="submit" class="btn">Simpan perubahan kuesioner ${icon("check")}</button>
          </div>
        </form>
      </section>`;
  }

  function summaryHtml(data) {
    const s = data.summary;
    if (!s.jumlah) {
      return `<section class="panel sus-panel"><div class="panel-heading"><div><h2>Ringkasan hasil uji SUS</h2><p class="muted">Belum ada responden. Bagikan tautan halaman ini kepada minimal 5 penguji.</p></div><button type="button" class="btn secondary" data-sus-copy-link>Salin tautan kuesioner</button></div></section>`;
    }
    const enough = s.jumlah >= 5;
    const rows = data.butir_teks.map((t, i) => `<tr><td>${i + 1}. ${esc(t)}</td><td>${angka(s.butir[i])}</td></tr>`).join("");
    const roles = s.per_peran.map((r) => `<tr><td>${esc(r.peran)}</td><td>${r.jumlah}</td><td>${angka(r.rata)}</td></tr>`).join("");
    const notes = s.terbaru.filter((r) => r.saran).map((r) => `<li><strong>${esc(r.nama)}</strong> (${esc(r.peran)}, skor ${angka(r.skor)}): ${esc(r.saran)}</li>`).join("");
    return `
      <section class="panel sus-panel">
        <div class="panel-heading"><div><h2>Ringkasan hasil uji SUS</h2>
          <p>Ambang skor ≥ 68 tergolong baik (di atas rata-rata). Target evaluasi minimal 5 responden.</p></div>
          <div class="team-actions">
            <a class="btn secondary" href="api.php?action=sus_export">${icon("download")} Unduh CSV</a>
            <button type="button" class="btn secondary" data-sus-copy-link>Salin tautan kuesioner</button>
          </div></div>
        <div class="metrics">
          ${metric("Responden", s.jumlah, enough ? "Memenuhi minimal 5 responden" : "Kurang dari 5 responden", "user")}
          ${metric("Rata-rata skor", `${angka(s.rata)}<em>/100</em>`, esc(s.kategori), "chart")}
          ${metric("Terendah", angka(s.min), "Skor responden terendah", "clock")}
          ${metric("Tertinggi", angka(s.maks), "Skor responden tertinggi", "spark")}
        </div>
        <div class="table-scroll"><table><thead><tr><th>Peran</th><th>Jumlah</th><th>Rata-rata skor</th></tr></thead><tbody>${roles}</tbody></table></div>
        <details open><summary>Rata-rata jawaban tiap pernyataan (skala 1–5)</summary>
          <div class="table-scroll"><table><thead><tr><th>Pernyataan</th><th>Rata-rata</th></tr></thead><tbody>${rows}</tbody></table></div></details>
        ${notes ? `<details open><summary>Saran terbaru</summary><ul class="sus-notes">${notes}</ul></details>` : ""}
      </section>`;
  }

  function pageContent(intro, isAdmin, cfg) {
    return heading("EVALUASI KEBERGUNAAN", isAdmin ? "Hasil & Kelola Uji SUS" : "Uji kebergunaan (SUS)", intro) +
      `<div id="sus-summary"></div><div id="sus-body">${isAdmin ? editorHtml(cfg) : formHtml(cfg)}</div>`;
  }

  async function loadSusConfig() {
    try {
      const res = await api("sus_config");
      if (res?.config?.items?.length === 10) susConfig = res.config;
    } catch {}
    return susConfig;
  }

  async function refreshSusSummary(version) {
    if (!state.isAdmin && !state.user) return;
    try {
      const data = await api("sus_summary");
      if (version !== state.routeVersion) return;
      const box = document.getElementById("sus-summary");
      if (box) box.innerHTML = summaryHtml(data);
    } catch (error) {
      const box = document.getElementById("sus-summary");
      if (box) box.innerHTML = `<div class="notice error" role="alert">${esc(error.message)}</div>`;
    }
  }

  window.susPage = async function (version) {
    const cfg = await loadSusConfig();
    if (version !== state.routeVersion) return;
    const isAdmin = Boolean(state.isAdmin);
    const inWorkspace = Boolean(state.user);
    const intro = isAdmin
      ? "Pantau skor kebergunaan dari para penguji dan sesuaikan teks pernyataan kuesioner SUS."
      : "Bantu kami menilai seberapa mudah NadiUMKM digunakan. Hasilnya dipakai untuk mengevaluasi dan memperbaiki pengalaman pengguna.";
    const content = pageContent(intro, isAdmin, cfg);
    if (inWorkspace) {
      $("#app").innerHTML = shell(content, "sus");
    } else {
      $("#app").innerHTML = `
        <main id="main" class="sus-standalone" tabindex="-1">
          <header class="sus-top">
            ${brand()}
            <div class="sus-top-actions">${typeof themeToggleMarkup === "function" ? themeToggleMarkup() : ""}
            <a class="text-link" href="#home">← Kembali</a></div>
          </header>${content}
        </main>`;
    }
    window.scrollTo(0, 0);
    await refreshSusSummary(version);
  };

  document.addEventListener("submit", async (event) => {
    const form = event.target;

    // 1. Admin menyimpan perubahan isi kuesioner SUS
    if (form.id === "sus-editor-form") {
      event.preventDefault();
      if (state.busy || !state.isAdmin) return;
      const items = Array.from({ length: 10 }, (_, i) => (form.elements["item_" + i]?.value || "").trim());
      const title = (form.elements.title?.value || "").trim();
      const intro = (form.elements.intro?.value || "").trim();
      if (!title || !intro || items.some((t) => !t)) {
        showFormError(form, "Lengkapi judul, pengantar, dan seluruh 10 pernyataan SUS.");
        return;
      }
      const button = form.querySelector('button[type="submit"]');
      const old = button.innerHTML;
      state.busy = true;
      button.disabled = true;
      button.textContent = "Menyimpan…";
      form.querySelector(".form-error").hidden = true;
      try {
        const res = await api("sus_config_save", { title, intro, items });
        susConfig = res.config;
        notify("Isi kuesioner SUS berhasil diperbarui.");
        await refreshSusSummary(state.routeVersion);
      } catch (error) {
        showFormError(form, error.message);
      } finally {
        state.busy = false;
        button.disabled = false;
        button.innerHTML = old;
      }
      return;
    }

    // 2. Responden (tamu / pemilik) mengirim jawaban SUS
    if (form.id !== "sus-form") return;
    event.preventDefault();
    if (state.busy) return;
    const answers = [];
    let firstMissing = null;
    susConfig.items.forEach((_, i) => {
      const chosen = form.querySelector(`input[name="q${i}"]:checked`);
      const item = form.querySelector(`[data-sus-item="${i}"]`);
      item.classList.toggle("is-missing", !chosen);
      if (chosen) answers.push(Number(chosen.value));
      else if (!firstMissing) firstMissing = item;
    });
    if (firstMissing) {
      showFormError(form, "Masih ada pernyataan yang belum dijawab (ditandai merah).");
      firstMissing.scrollIntoView({ block: "center", behavior: "smooth" });
      return;
    }
    const button = form.querySelector('button[type="submit"]');
    const old = button.innerHTML;
    state.busy = true;
    button.disabled = true;
    button.textContent = "Mengirim…";
    form.querySelector(".form-error").hidden = true;
    try {
      const result = await api("sus_submit", {
        answers,
        role: form.elements.role.value,
        respondent: form.elements.respondent.value.trim(),
        comment: form.elements.comment.value.trim()
      });
      document.getElementById("sus-body").innerHTML = `
        <section class="panel sus-panel sus-thanks">
          <span class="icon-box">${icon("check")}</span>
          <h2>Terima kasih atas penilaianmu!</h2>
          <p>Skor SUS dari jawabanmu: <strong>${angka(result.score)}</strong> / 100 — ${esc(result.grade)}.</p>
          <p class="muted">Masukanmu membantu memperbaiki NadiUMKM.</p>
          <a class="btn secondary" href="#sus" data-sus-again>Isi lagi untuk responden lain</a>
        </section>`;
      notify("Penilaian terkirim. Terima kasih!");
      window.scrollTo(0, 0);
      await refreshSusSummary(state.routeVersion);
    } catch (error) {
      showFormError(form, error.message);
      button.disabled = false;
      button.innerHTML = old;
    } finally {
      state.busy = false;
    }
  });

  document.addEventListener("click", async (event) => {
    const resetBtn = event.target.closest("[data-sus-reset]");
    if (resetBtn && state.isAdmin && !state.busy) {
      if (!window.confirm("Kembalikan judul, pengantar, dan 10 pernyataan SUS ke teks bawaan?")) return;
      state.busy = true;
      resetBtn.disabled = true;
      try {
        const res = await api("sus_config_save", { reset: true });
        susConfig = res.config;
        notify("Teks kuesioner SUS dikembalikan ke bawaan.");
        await window.susPage(state.routeVersion);
      } catch (error) {
        notify(error.message);
      } finally {
        state.busy = false;
      }
      return;
    }
    const copyBtn = event.target.closest("[data-sus-copy-link]");
    if (copyBtn) {
      const shareUrl = location.origin + location.pathname + "#sus";
      try {
        await navigator.clipboard.writeText(shareUrl);
        notify("Tautan kuesioner SUS berhasil disalin.");
      } catch {
        notify("Bagikan tautan ini: " + shareUrl);
      }
      return;
    }
    if (event.target.closest("[data-sus-again]")) {
      event.preventDefault();
      window.susPage(state.routeVersion);
    }
  });
})();
