(() => {
  "use strict";

  let avatarBusy = false;

  function currentTheme() {
    return document.documentElement.dataset.theme === "dark" ? "dark" : "light";
  }

  profilePage = function () {
    const u = state.user;
    const hasPhoto = Boolean(u.avatar_data);
    const theme = currentTheme();

    return heading(
      "IDENTITAS USAHA",
      "Profil usahamu",
      "Lengkapi identitas, foto profil, dan preferensi tampilan ruang usahamu."
    ) + `
      <div class="np-layout">
        <aside class="panel np-card">
          <div class="np-avatar-box">
            <button
              type="button"
              class="np-avatar-trigger"
              data-profile-avatar="pick"
              aria-label="${hasPhoto ? "Ganti foto profil usaha" : "Unggah foto profil usaha"}"
              title="${hasPhoto ? "Klik untuk mengganti foto profil" : "Klik untuk mengunggah foto profil"}"
            >
              ${userAvatar(u.business_name, u.avatar_data, "large np-avatar")}
              <span class="np-avatar-badge" aria-hidden="true">${icon("camera")}</span>
            </button>

            <input
              type="file"
              id="np-avatar-input"
              accept="image/jpeg,image/png,image/webp"
              hidden
            >

            <div class="np-avatar-actions">
              <button type="button" class="btn secondary np-avatar-btn" data-profile-avatar="pick">
                ${icon("camera")} ${hasPhoto ? "Ganti foto" : "Unggah foto"}
              </button>
              ${hasPhoto ? `<button type="button" class="np-avatar-remove" data-profile-avatar="remove">Hapus foto</button>` : ""}
            </div>

            <p class="np-avatar-hint" id="np-avatar-status" role="status">
              JPG, PNG, atau WebP · otomatis dipotong persegi.
            </p>
          </div>

          <h2>${esc(u.business_name)}</h2>
          <p>${esc(u.sector)} · ${esc(u.city)}</p>
          <span class="np-id">${esc(u.id_umkm)}</span>

          <dl class="np-details">
            <div>
              <dt>Pemilik / pengelola</dt>
              <dd>${esc(u.owner_name)}</dd>
            </div>
            <div>
              <dt>Email akun</dt>
              <dd>${esc(u.email)}</dd>
            </div>
            <div>
              <dt>Pekerja selain pemilik</dt>
              <dd>${esc(u.employees)} orang</dd>
            </div>
            <div>
              <dt>Bergabung</dt>
              <dd>${date(u.created_at)} WIB</dd>
            </div>
          </dl>

          <div class="np-note">
            <strong>Profil dan evaluasi saling terhubung</strong>
            <p>Riwayat penilaian tetap tersimpan pada akun ini
            saat kamu memperbarui identitas atau foto usaha.</p>
          </div>
        </aside>

        <section class="panel np-form-panel">
          <form id="profile-form">
            <div class="np-section-title">
              <span class="np-number">01</span>
              <div>
                <h2>Informasi pemilik</h2>
                <p>Isi nama orang yang bertanggung jawab mengelola usaha.</p>
              </div>
            </div>

            ${field(
              "Nama pemilik / pengelola",
              "owner_name",
              "text",
              u.owner_name,
              'maxlength="80" autocomplete="name"'
            )}

            <div class="np-section-title np-section-divider">
              <span class="np-number">02</span>
              <div>
                <h2>Informasi usaha</h2>
                <p>Gunakan informasi usaha yang sedang kamu evaluasi.</p>
              </div>
            </div>

            ${field(
              "Nama usaha",
              "business_name",
              "text",
              u.business_name,
              'maxlength="100" autocomplete="organization"'
            )}

            <div class="two-grid">
              ${sectorSelect(u.sector)}
              ${field(
                "Kota / kabupaten",
                "city",
                "text",
                u.city,
                'maxlength="80" autocomplete="address-level2"'
              )}
            </div>

            ${field(
              "Jumlah pekerja selain pemilik",
              "employees",
              "number",
              u.employees,
              'min="0" max="9999" step="1" aria-describedby="np-workers-help"'
            )}
            <p id="np-workers-help" class="np-help">
              Isi 0 jika kamu menjalankan usaha sendiri.
              Hitung orang yang membantu kegiatan usaha, selain pemilik.
            </p>

            <div class="np-section-title np-section-divider">
              <span class="np-number">03</span>
              <div>
                <h2>Tema tampilan website</h2>
                <p>Pilih tampilan terang atau gelap yang paling nyaman di perangkatmu.</p>
              </div>
            </div>

            <div class="np-theme-picker" role="group" aria-label="Pilihan tema website">
              <button
                type="button"
                class="np-theme-card ${theme === "light" ? "is-active" : ""}"
                data-set-theme="light"
                aria-pressed="${theme === "light"}"
              >
                <span class="np-theme-icon">${icon("sun")}</span>
                <span>
                  <strong>Tema Terang</strong>
                  <small>Latar cerah yang bersih untuk siang hari</small>
                </span>
              </button>
              <button
                type="button"
                class="np-theme-card ${theme === "dark" ? "is-active" : ""}"
                data-set-theme="dark"
                aria-pressed="${theme === "dark"}"
              >
                <span class="np-theme-icon">${icon("moon")}</span>
                <span>
                  <strong>Tema Gelap</strong>
                  <small>Redup dan nyaman di mata pada ruang minim cahaya</small>
                </span>
              </button>
            </div>

            <div class="np-note np-account-note">
              <strong>Tentang akunmu</strong>
              <p>ID usaha dibuat otomatis. Email akun belum dapat
              diubah melalui halaman ini.</p>
            </div>

            <div class="form-error" role="alert" hidden></div>

            <div class="np-actions">
              <p>Periksa kembali isian sebelum menyimpan.</p>
              <button type="submit" class="btn">
                Simpan perubahan ${icon("check")}
              </button>
            </div>
          </form>
        </section>
      </div>
    `;
  };

  function loadImageFromFile(file) {
    return new Promise((resolve, reject) => {
      const objectUrl = URL.createObjectURL(file);
      const img = new Image();
      img.onload = () => {
        URL.revokeObjectURL(objectUrl);
        resolve(img);
      };
      img.onerror = () => {
        URL.revokeObjectURL(objectUrl);
        reject(new Error("Gambar tidak dapat dibaca. Coba pilih foto lain."));
      };
      img.src = objectUrl;
    });
  }

  async function cropAndCompressAvatar(file) {
    if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
      throw new Error("Format foto harus JPG, PNG, atau WebP.");
    }
    if (file.size > 10 * 1024 * 1024) {
      throw new Error("Ukuran file maksimal 10 MB.");
    }
    const img = await loadImageFromFile(file);
    const w = img.naturalWidth || img.width;
    const h = img.naturalHeight || img.height;
    if (w < 16 || h < 16) {
      throw new Error("Ukuran foto terlalu kecil (minimal 16×16 piksel).");
    }
    const side = Math.min(w, h);
    const sx = Math.floor((w - side) / 2);
    const sy = Math.floor((h - side) / 2);

    const renderSquare = (size, mime, quality, fillBg) => {
      const canvas = document.createElement("canvas");
      canvas.width = size;
      canvas.height = size;
      const ctx = canvas.getContext("2d");
      if (!ctx) throw new Error("Browser belum mendukung pemrosesan gambar.");
      if (fillBg) {
        ctx.fillStyle = fillBg;
        ctx.fillRect(0, 0, size, size);
      }
      ctx.drawImage(img, sx, sy, side, side, 0, 0, size, size);
      return canvas.toDataURL(mime, quality);
    };

    const webp = renderSquare(160, "image/webp", 0.84, null);
    if (webp.startsWith("data:image/webp;base64,") && webp.length <= 46000) {
      return webp;
    }
    const jpeg = renderSquare(160, "image/jpeg", 0.82, "#ffffff");
    if (jpeg.length <= 46000) {
      return jpeg;
    }
    return renderSquare(128, "image/jpeg", 0.74, "#ffffff");
  }

  function snapshotProfileForm() {
    const form = document.getElementById("profile-form");
    if (!form) return null;
    const draft = {};
    for (const name of ["owner_name", "business_name", "sector", "city", "employees"]) {
      if (form.elements[name]) draft[name] = form.elements[name].value;
    }
    return draft;
  }

  function restoreProfileForm(draft) {
    const form = document.getElementById("profile-form");
    if (!form || !draft) return;
    for (const [name, val] of Object.entries(draft)) {
      if (form.elements[name]) form.elements[name].value = val;
    }
  }

  async function saveAvatar(avatarData) {
    if (avatarBusy || state.busy) return;
    avatarBusy = true;
    const status = document.getElementById("np-avatar-status");
    const buttons = document.querySelectorAll("[data-profile-avatar]");
    buttons.forEach((b) => { b.disabled = true; });
    if (status) {
      status.textContent = avatarData ? "Menyimpan foto profil…" : "Menghapus foto profil…";
      status.classList.remove("is-error");
    }
    const draft = snapshotProfileForm();
    try {
      const r = await api("profile_avatar", { avatar_data: avatarData });
      state.user = r.user;
      if ((location.hash.slice(1) || "").split("/")[0] === "profile") {
        $("#app").innerHTML = shell(profilePage(), "profile");
        restoreProfileForm(draft);
      }
      notify(avatarData ? "Foto profil berhasil diperbarui." : "Foto profil dihapus.");
    } catch (err) {
      if (status) {
        status.textContent = err.message || "Gagal memperbarui foto profil.";
        status.classList.add("is-error");
      } else {
        notify(err.message || "Gagal memperbarui foto profil.");
      }
    } finally {
      avatarBusy = false;
      document.querySelectorAll("[data-profile-avatar]").forEach((b) => { b.disabled = false; });
    }
  }

  document.addEventListener("click", (e) => {
    const btn = e.target.closest("[data-profile-avatar]");
    if (!btn || avatarBusy || state.busy) return;
    const action = btn.dataset.profileAvatar;
    if (action === "pick") {
      document.getElementById("np-avatar-input")?.click();
    } else if (action === "remove") {
      saveAvatar(null);
    }
  });

  document.addEventListener("change", async (e) => {
    if (e.target.id !== "np-avatar-input") return;
    const file = e.target.files?.[0];
    e.target.value = "";
    if (!file) return;
    const status = document.getElementById("np-avatar-status");
    try {
      const dataUrl = await cropAndCompressAvatar(file);
      await saveAvatar(dataUrl);
    } catch (err) {
      if (status) {
        status.textContent = err.message;
        status.classList.add("is-error");
      } else {
        notify(err.message);
      }
    }
  });
})();
