(() => {
  profilePage = function () {
    const u = state.user;
    const initial = String(u.business_name || "U").trim().charAt(0);

    return heading(
      "IDENTITAS USAHA",
      "Profil usahamu",
      "Lengkapi identitas agar setiap hasil evaluasi memiliki konteks yang jelas."
    ) + `
      <div class="np-layout">
        <aside class="panel np-card">
          <span class="avatar large">${esc(initial)}</span>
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
            saat kamu memperbarui identitas usaha.</p>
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
})();