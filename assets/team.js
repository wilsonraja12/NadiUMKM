"use strict";

  (() => {
  window.NadiTeam = {
    async load() { return request('team_state'); },
    async mount(root, data, section, detail) {
      return mountTeam(root, data, section, detail);
    }
  };

  const labels = {pending:"Menunggu persetujuan", approved:"Disetujui", rejected:"Ditolak", revoked:"Akses dicabut", new:"Baru", working:"Sedang ditangani", closed:"Selesai"};

  async function request(action, fields, csrf) {
    const response = await fetch("api.php?action=" + action, fields ? {
      method: "POST",
      headers: {"Content-Type":"application/json", "X-CSRF-Token":csrf},
      body: JSON.stringify(fields)
    } : {});
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.message || "Permintaan gagal.");
    return data;
  }

  async function mountTeam(root, initial, routeSection, detail) {
    const content = root.querySelector('#team-content');
    const alertBox = root.querySelector('#team-alert');
    let csrf = initial.csrf;
    let adminSearch = '';
    function esc(value) {
      return String(value ?? "").replace(/[&<>"']/g, char => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[char]));
    }

    function showMessage(message, error = false) {
      alertBox.textContent = message;
      alertBox.classList.toggle("team-error", error);
    }

    function reportCard(report, canEdit) {
      const editor = canEdit && report.status !== "closed"
        ? '<details class="team-followup"><summary>Tinjau dan tindak lanjuti</summary><form data-action="team_followup"><input type="hidden" name="id" value="' + esc(report.id) + '">' +
          '<label>Tindakan atau hasilnya<textarea name="followup" rows="3" maxlength="2000" required>' + esc(report.followup) + '</textarea></label>' +
          '<label>Status<select name="status"><option value="working">Sedang ditangani</option><option value="closed">Selesai</option></select></label>' +
          '<button class="btn">Simpan tindakan</button></form></details>'
        : (report.followup ? '<h4>Tindak lanjut</h4><p>' + esc(report.followup) + '</p>' : "");
      const kind = report.report_type === 'routine'
        ? `Laporan rutin · ${report.condition_status === 'normal' ? 'Tidak ada kendala' : 'Ada kendala'}` : 'Laporan kendala';
      return `<article class="team-card team-report"><div class="team-report-heading"><h3>${esc(report.title)}</h3>${reportStatus(report.status)}</div>
        <p class="team-intro">${kind} · ${esc(formatDate(report.created_at.replace(' ','T')+'+07:00'))}${report.author ? ' · ' + esc(report.author) : ''}</p>
        ${report.description ? `<p>${esc(report.description)}</p>` : ''}${editor}</article>`;
    }

    function reportStatus(status) {
      return `<span class="team-status-pill is-${esc(status)}">${esc(labels[status])}</span>`;
    }

    function formatDate(value) {
      const date = new Date(value);
      return new Intl.DateTimeFormat('id-ID', {
        timeZone:'Asia/Jakarta',weekday:'long',day:'numeric',month:'short',hour:'2-digit',minute:'2-digit',hour12:false
      }).format(date) + ' WIB';
    }

    function memberPage({member,reports,next_reminder:nextReminder,assessments}) {
      const heading = '<h2>' + esc(member.business_name) + '</h2><p>Status keanggotaan: <strong>' + esc(labels[member.status]) + '</strong></p>';
      if (member.status !== "approved") {
        return '<section class="team-card team-status">' + heading +
          (member.status === 'pending' ? '<p>Pemilik usaha perlu menyetujui akunmu sebelum kamu bisa mengirim laporan.</p>' : '') +
          '<button class="btn secondary" type="button" id="team-refresh">Cek status terbaru</button></section>';
      }
      const pages = {overview:'Ringkasan', reports:'Laporan saya', schedule:'Jadwal laporan', profile:'Profil'};
      const requestedSection = routeSection;
      const section = requestedSection === 'new' || Object.hasOwn(pages,requestedSection) ? requestedSection : 'overview';
      const reminder = nextReminder ? esc(formatDate(nextReminder)) : 'Belum ada jadwal aktif';
      const canReport = Number(member.can_report) === 1;
      let body;
      if (section === 'reports') {
        body = memberReportList(reports);
      } else if (section === 'schedule') {
        body = `<section class="team-card"><h2>Jadwal laporan berikutnya</h2><p class="team-schedule">${reminder}</p>
          <p>${nextReminder ? 'Laporan rutin dijadwalkan setiap minggu oleh pemilik usaha.' : 'Jadwal akan muncul setelah pemilik mengaktifkan pengingat mingguan.'}</p>
          ${canReport ? '<a class="btn" href="#team/new/routine">Isi laporan rutin</a>' : ''}</section>`;
      } else if (section === 'profile') {
        body = `<section class="team-card"><h2>Profil karyawan</h2><dl class="team-profile">
          <div><dt>Nama</dt><dd>${esc(member.name)}</dd></div><div><dt>Email</dt><dd>${esc(member.email)}</dd></div>
          <div><dt>UMKM</dt><dd>${esc(member.business_name)}</dd></div><div><dt>Keanggotaan</dt><dd>${reportStatus(member.status)}</dd></div>
        </dl></section>`;
      } else if (section === 'new') {
        body = canReport ? reportForm(detail === 'routine') : '<p class="team-card">Pemilik belum memberi izin mengirim laporan.</p>';
      } else {
        body = memberOverview(reports,reminder,member,assessments);
      }
      const title = section === 'new' ? 'Buat laporan' : pages[section];
      return `<header class="team-member-heading"><div><h1>${title}</h1><p class="team-intro">${esc(member.name)} · ${esc(member.business_name)}</p></div>
        ${section === 'new' ? '<a class="btn secondary" href="#team/overview">← Kembali ke ringkasan</a>' : (canReport ? '<a class="btn" href="#team/new">Buat laporan</a>' : '')}</header>${body}`;
    }

    function memberOverview(reports,reminder,member,assessments) {
      const latest = reports.filter(report=>report.followup).sort((a,b)=>
        String(b.followed_up_at ?? b.created_at).localeCompare(String(a.followed_up_at ?? a.created_at)))[0];
      const statuses = ['new','working','closed'];
      const metrics = statuses.map(status=>`<a class="team-card team-metric" href="#team/reports/${status}">
        <span>${labels[status]}</span><strong>${reports.filter(report=>report.status===status).length}</strong></a>`).join('');
      return assessmentPanel(member,assessments) + `<section><h2>Ringkasan laporan</h2>${reports.length === 100 ? '<p class="team-intro">Berdasarkan 100 laporan terbaru.</p>' : ''}<div class="team-metrics">${metrics}</div></section>
        <div class="team-grid"><section class="team-card"><h2>Tanggapan terbaru</h2>
        ${latest ? `<h3>${esc(latest.title)}</h3><p>${esc(latest.followup)}</p><a href="#team/reports" class="team-link">Lihat laporan saya</a>` : '<p>Belum ada tanggapan dari pemilik.</p>'}</section>
        <section class="team-card"><h2>Jadwal laporan</h2><p class="team-schedule">${reminder}</p><a href="#team/schedule" class="team-link">Lihat jadwal</a></section></div>`;
    }

    function assessmentPanel(member,assessments = []) {
      let answered = 0;
      try { answered = Object.keys(JSON.parse(sessionStorage.getItem(`nadi-draft-member-${member.id}`))?.answers ?? {}).length; } catch {}
      const scores = assessments.map(row=>`<li><span>${esc(formatDate(row.created_at.replace(' ','T')+'+07:00'))}</span><strong>${esc(row.total_score)} / 30</strong></li>`).join('');
      const ready = Number(member.can_assess) === 1;
      const saved = assessments.some(row=>String(row.id) === detail);
      return `<section class="team-card team-assessment"><div class="team-report-heading"><h2>Penilaian usaha</h2>
        ${ready ? `<a class="btn" href="index.php#assessment/karyawan">${answered ? 'Lanjutkan penilaian' : 'Isi penilaian'}</a>` : ''}</div>
        ${saved ? '<p role="status">Penilaian berhasil disimpan ke riwayat UMKM.</p>' : ''}
        ${ready && answered ? `<label>Progres draf · ${answered} dari 6 aspek terisi<progress value="${answered}" max="6"></progress></label>` : ''}
        ${ready ? '' : '<p>Pemilik mengatur izin mengisi penilaian dari menu Anggota.</p>'}
        ${scores ? `<h3>Penilaian yang kamu kirim</h3><ul class="team-assessment-list">${scores}</ul>` : ''}</section>`;
    }

    function memberReportList(reports) {
      const statuses = {all:'Semua',new:labels.new,working:labels.working,closed:labels.closed};
      const requested = detail;
      const selected = Object.hasOwn(statuses,requested) ? requested : 'all';
      const filters = Object.entries(statuses).map(([key,label])=>`<a href="#team/reports/${key}"${key===selected ? ' aria-current="page"' : ''}>${label}</a>`).join('');
      const visible = reports.filter(report=>selected==='all'||report.status===selected);
      return `<section><h2>Laporan saya</h2><nav class="team-tabs team-filters" aria-label="Filter status laporan">${filters}</nav>
        ${visible.map(report=>reportCard(report,false)).join('')||'<p class="team-card team-empty">Belum ada laporan untuk status ini.</p>'}</section>`;
    }

    function reportForm(routine = false) {
      return `<section class="team-card"><h2>Buat laporan</h2><form data-action="team_report">
        <label>Jenis laporan<select name="report_type"><option value="incident">Lapor kendala</option><option value="routine"${routine ? ' selected' : ''}>Laporan rutin</option></select></label>
        <label data-report-incident${routine ? ' hidden' : ''}>Judul<input name="title" maxlength="120" placeholder="Contoh: Pengiriman bahan terlambat"${routine ? ' disabled' : ' required'}></label>
        <label data-report-routine${routine ? '' : ' hidden'}>Kondisi usaha<select name="condition_status"${routine ? ' required' : ' disabled'}><option value="normal">Tidak ada kendala</option><option value="issue">Ada kendala</option></select></label>
        <label><span data-report-caption>${routine ? 'Catatan tambahan (opsional)' : 'Ceritakan apa yang terjadi'}</span><textarea name="description" rows="4" maxlength="2000"${routine ? '' : ' required'}></textarea></label>
        <button class="btn">Kirim laporan</button></form></section>`;
    }

    function memberList(members) {
      return members.map(member => {
        const buttons = member.status === "pending"
          ? '<button class="btn" name="status" value="approved">Setujui</button><button class="btn secondary" name="status" value="rejected">Tolak</button>'
          : (member.status === "approved" ? '<button class="btn secondary" name="status" value="revoked">Cabut akses masuk</button>' : "");
        const form = buttons ? '<form data-action="team_decide"><input type="hidden" name="id" value="' + esc(member.id) + '"><div class="team-actions">' + buttons + '</div></form>' : "";
        const permissions = member.status === 'approved' ? `<form class="team-permissions" data-action="team_permissions">
          <input type="hidden" name="id" value="${esc(member.id)}"><fieldset><legend>Hak akses karyawan</legend>
          <label><input type="checkbox" name="can_report" value="1"${Number(member.can_report) === 1 ? ' checked' : ''}> Kirim laporan</label>
          <label><input type="checkbox" name="can_assess" value="1"${Number(member.can_assess) === 1 ? ' checked' : ''}> Isi penilaian usaha</label>
          </fieldset><button class="btn" type="submit">Simpan izin</button>
          <p class="team-save-status" data-save-status role="status"></p></form>` : '';
        return '<article class="team-card"><h3>' + esc(member.name) + '</h3><p>' + esc(member.email) + ' · ' + esc(labels[member.status]) + '</p>' + permissions + form + '</article>';
      }).join('') || '<p class="team-card team-empty">Belum ada anggota atau permintaan bergabung.</p>';
    }

    function ownerPage(data) {
      const pages = {reports:'Laporan', members:'Anggota', schedule:'Jadwal pengingat'};
      const requestedSection = routeSection;
      const section = Object.hasOwn(pages,requestedSection) ? requestedSection : 'reports';
      const pending = data.members.filter(member => member.status === 'pending').length;
      const tabs = Object.entries(pages).map(([key,label]) =>
        `<a href="#team/${key}"${key === section ? ' aria-current="page"' : ''}>${label}${key === 'members' && pending ? ` <span class="team-count">${pending}</span>` : ''}</a>`).join('');
      let body;
      if (section === 'members') {
        body = '<section><h2>Anggota usaha</h2><p class="team-intro">Tinjau permintaan masuk dari orang yang bekerja di UMKM ini.</p>' + memberList(data.members) + '</section>';
      } else if (section === 'schedule') {
        body = reminderForm(data.reminder);
      } else {
        const reports = data.reports.map(r => reportCard(r,true)).join('');
        body = `<div class="team-grid team-report-grid"><section aria-label="Laporan masuk"><h2>Laporan masuk</h2><p class="team-intro">Buka laporan untuk meninjau dan mencatat tindakan.</p>${reports || '<p class="team-card team-empty">Belum ada laporan. Catatan baru akan muncul di sini.</p>'}</section>${reportForm()}</div>`;
      }
      const open = data.reports.filter(report=>report.status!=='closed').length;
      return `<div class="welcome-banner team-summary"><div><h2>${esc(data.owner)}</h2><p>${open} laporan terbuka${data.reports.length===100?' dari 100 laporan terbaru':''} · ${pending} pengajuan anggota</p></div>
        </div>
        <nav class="team-tabs" aria-label="Bagian ruang tim">${tabs}</nav>${body}`;
    }

    function reminderForm(reminder) {
      const days = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
      const options = days.map((day,index) => {
        const value = index + 1;
        return `<option value="${value}"${value === Number(reminder?.weekday ?? 5) ? ' selected' : ''}>${day}</option>`;
      }).join('');
      const time = esc((reminder?.send_time ?? '09:00').slice(0,5));
      return `<section class="team-card"><h2>Jadwal pengingat laporan</h2><p>Setiap minggu, pengingat dikirim otomatis pada hari dan jam yang dipilih ke email pemilik dan karyawan aktif.</p>
        <form data-action="team_reminder"><label>Pengingat mingguan<select name="enabled"><option value="0">Nonaktif</option><option value="1"${Number(reminder?.enabled) === 1 ? ' selected' : ''}>Aktif</option></select></label>
        <label>Hari<select name="weekday">${options}</select></label><label>Jam (WIB)<input type="time" name="send_time" value="${time}" required></label>
        <button class="btn" type="submit">Simpan jadwal</button>
        <p class="team-save-status" data-save-status role="status"></p></form></section>`;
    }

    async function render(data = null) {
      content.setAttribute('aria-busy','true');
      try {
        data ??= await request('team_state');
        csrf = data.csrf;
        if (routeSection === 'admin') {
          content.innerHTML = adminPage(await request('team_admin_state'));
          filterAdminRows();
        }
        else if (data.owner) content.innerHTML = ownerPage(data);
        else if (data.member) content.innerHTML = memberPage(data);
        else location.hash = 'login/karyawan';
      } finally {
        content.setAttribute('aria-busy','false');
      }
    }
    function adminPage(data) {
      const sections = {ringkasan:'Ringkasan', umkm:'UMKM', karyawan:'Karyawan', admin:'Akses admin', aktivitas:'Aktivitas'};
      const current = Object.hasOwn(sections, detail) ? detail : 'ringkasan';
      const navigation = Object.entries(sections).map(([key, label]) =>
        `<a href="#team/admin/${key}"${key === current ? ' aria-current="page"' : ''}>${label}</a>`).join('');
      const page = '<nav class="team-tabs" aria-label="Bagian panel admin">' + navigation + '</nav>';

      if (current === 'ringkasan') {
        return page + `<div class="team-metrics admin-metrics">
          ${[['Akun pemilik',data.counts.businesses,'umkm'],['Karyawan aktif',data.counts.active_members,'karyawan'],
             ['Menunggu persetujuan pemilik',data.counts.pending_members,'karyawan'],['Akun admin',data.admins.length,'admin']]
            .map(([label,count,key]) => `<a class="team-card team-metric" href="#team/admin/${key}"><span>${label}</span><strong>${esc(count)}</strong></a>`).join('')}
        </div>`;
      }
      if (current === 'umkm') {
        return page + adminTable('Akun pemilik dan UMKM', ['Usaha','Pemilik','Email','Kota'], data.businesses.map(b =>
          `<tr data-admin-row><th scope="row">${esc(b.business_name)}</th><td>${esc(b.owner_name)}</td><td>${esc(b.email)}</td><td>${esc(b.city)}</td></tr>`), true);
      }
      if (current === 'karyawan') {
        return page + adminTable('Akun karyawan', ['Nama','UMKM','Status','Tindakan'], data.members.map(member => {
          const revoke = member.status === 'approved' ? `<form data-action="team_admin_revoke" data-confirm="Cabut akses login karyawan ini?">
            <input type="hidden" name="id" value="${esc(member.id)}"><button class="btn secondary">Cabut akses</button></form>` : '—';
          return `<tr data-admin-row><th scope="row">${esc(member.name)}<small>${esc(member.email)}</small></th><td>${esc(member.business_name)}</td><td>${reportStatus(member.status)}</td><td>${revoke}</td></tr>`;
        }), true);
      }
      if (current === 'aktivitas') {
        return page + adminTable('Riwayat tindakan pada karyawan', ['Waktu (WIB)','Admin','Tindakan','Karyawan'], data.activity.map(entry =>
          `<tr><td>${esc(entry.created_at)}</td><td>${esc(entry.owner_name)}</td><td>${esc(entry.action)}</td><td>${esc(entry.name)}</td></tr>`));
      }
      return page + `<section class="team-card admin-grant"><h2>Berikan hak admin</h2>
        <p>Gunakan email akun yang sudah terdaftar sebagai Pemilik. Akun itu akan membuka Panel Admin pada login berikutnya.</p>
        <form data-action="team_admin_grant" data-confirm="Berikan hak pengelolaan situs kepada akun ini?">
          <label>Email akun<input name="email" type="email" maxlength="190" required></label>
          <button class="btn">Berikan akses</button>
        </form></section>` + adminTable('Daftar admin', ['Nama','Email','Tindakan'], data.admins.map(account => {
          const action = Number(account.id) === Number(data.admin_id) ? 'Akunmu' : `<form data-action="team_admin_remove" data-confirm="Cabut hak admin untuk akun ini?">
            <input type="hidden" name="email" value="${esc(account.email)}"><button class="btn secondary">Cabut hak admin</button></form>`;
          return `<tr><th scope="row">${esc(account.owner_name)}</th><td>${esc(account.email)}</td><td>${action}</td></tr>`;
        }));
    }

    function adminTable(title, columns, rows, searchable = false) {
      const search = searchable ? `<label>Cari dalam 200 akun terbaru<input data-admin-search type="search" value="${esc(adminSearch)}"></label>` : '';
      const table = rows.length ? `<div class="table-scroll"><table><thead><tr>${columns.map(label => `<th scope="col">${label}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody></table></div>` : '<p>Belum ada data.</p>';
      return `<section class="team-card admin-table"><div class="panel-heading"><h2>${title}</h2>${search}</div>${table}
        <p data-admin-empty role="status" hidden>Tidak ada hasil yang cocok.</p></section>`;
    }

    function filterAdminRows() {
      const filter = adminSearch.trim().toLocaleLowerCase('id');
      const rows = [...content.querySelectorAll('[data-admin-row]')];
      for (const row of rows) row.hidden = !row.textContent.toLocaleLowerCase('id').includes(filter);
      const empty = content.querySelector('[data-admin-empty]');
      if (empty) empty.hidden = !rows.length || rows.some(row => !row.hidden);
    }

    content.addEventListener('input', event => {
      if (!event.target.matches('[data-admin-search]')) return;
      adminSearch = event.target.value;
      filterAdminRows();
    });
    content.addEventListener("submit", async event => {
      const form = event.target;
      if (!form.dataset.action) return;
      event.preventDefault();
      if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) return;
      const fields = Object.fromEntries(new FormData(form, event.submitter));
      const saveStatus = form.querySelector('[data-save-status]');
      if (saveStatus) {
        const button = form.querySelector('[type="submit"]');
        const label = button.textContent;
        const day = form.elements.weekday?.selectedOptions[0]?.textContent;
        const controls = [...form.elements].filter(control => !control.disabled);
        controls.forEach(control => control.disabled = true);
        form.setAttribute('aria-busy', 'true');
        button.textContent = 'Menyimpan…';
        saveStatus.classList.remove('is-error');
        saveStatus.textContent = '';
        try {
          await request(form.dataset.action, fields, csrf);
          if (form.dataset.action === 'team_permissions') {
            saveStatus.textContent = 'Izin karyawan berhasil disimpan.';
          } else {
            saveStatus.textContent = fields.enabled === '1'
              ? `Jadwal pengingat laporan berhasil disimpan. Email dijadwalkan setiap ${day} pukul ${fields.send_time} WIB.`
              : 'Jadwal berhasil disimpan. Pengingat mingguan dinonaktifkan.';
          }
        } catch (error) {
          saveStatus.classList.add('is-error');
          saveStatus.textContent = error.message;
        } finally {
          controls.forEach(control => control.disabled = false);
          form.removeAttribute('aria-busy');
          button.textContent = label;
        }
        return;
      }
      const sendReminder = form.dataset.action === 'team_reminder_send';
      const buttons = [...form.querySelectorAll("button")];
      buttons.forEach(button => button.disabled = true);
      showMessage(sendReminder ? 'Mengirim pengingat…' : 'Menyimpan…');
      try {
        await request(form.dataset.action, fields, csrf);
        if (sendReminder) {
          showMessage('Pengingat dikirim ke email akunmu.');
        } else {
          await render();
          showMessage(form.dataset.action === 'team_report' ? 'Laporan berhasil dikirim.' : 'Perubahan berhasil disimpan.');
        }
      } catch (error) {
        showMessage(error.message, true);
      } finally {
        buttons.forEach(button => button.disabled = false);
      }
    });
    content.addEventListener('change', event => {
      const saveStatus = event.target.form?.querySelector('[data-save-status]');
      if (saveStatus) saveStatus.textContent = '';
      if (!['report_type','condition_status'].includes(event.target.name)) return;
      const form = event.target.form;
      const routine = form.elements.report_type.value === 'routine';
      const needsDescription = !routine || form.elements.condition_status.value === 'issue';
      form.querySelector('[data-report-incident]').hidden = routine;
      form.elements.title.disabled = routine;
      form.elements.title.required = !routine;
      form.querySelector('[data-report-routine]').hidden = !routine;
      form.elements.condition_status.disabled = !routine;
      form.elements.condition_status.required = routine;
      form.elements.description.required = needsDescription;
      form.querySelector('[data-report-caption]').textContent = needsDescription ? 'Ceritakan apa yang terjadi' : 'Catatan tambahan (opsional)';
    });
    content.addEventListener("click", event => {
      if (event.target.id === "team-refresh") render().catch(error => showMessage(error.message,true));
    });
    await render(initial);
  }
})();
