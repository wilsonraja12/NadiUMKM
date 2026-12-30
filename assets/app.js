"use strict";
const $ = s => document.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const icons = {
 home:'M3 10 12 3l9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z',
 chart:'M4 20V10m8 10V4m8 16v-7',
 edit:'m15 4 5 5M4 20l5-1L21 7l-4-4L5 15z',
 clock:'M12 8v5l3 2M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0',
 user:'M20 21v-3a5 5 0 0 0-5-5H9a5 5 0 0 0-5 5v3M16 6a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
 help:'M9 9a3 3 0 1 1 4 3c-1 1-1 1-1 3m0 3h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0',
 arrow:'M4 12h16m-6-6 6 6-6 6',
 leaf:'M5 19C0 8 10 3 21 3c0 11-5 20-16 16Zm0 0L16 8',
 check:'m5 12 4 4L19 6',
 logout:'M10 4H4v16h6m3-13 5 5-5 5m-5-5h12',
 download:'M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5',
 menu:'M4 6h16M4 12h16M4 18h16',
 shield:'m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6z',
 spark:'m12 2 3 7 7 3-7 3-3 7-3-7-7-3 7-3z',
 camera:'M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2zM12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8',
 sun:'M12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10M12 1v2m0 18v2M4.22 4.22l1.42 1.42m12.72 12.72 1.42 1.42M1 12h2m18 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42',
 moon:'M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z'
};
const icon=(name,cls='')=>`<svg class="icon ${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${icons[name]||icons.leaf}"/></svg>`;
function userAvatar(name,avatarData='',extraClass=''){
 const initial=esc(String(name||'U').trim().charAt(0).toUpperCase()||'U');
 const cls=['avatar',extraClass,avatarData?'has-photo':''].filter(Boolean).join(' ');
 return `<span class="${cls}">${avatarData?`<img src="${esc(avatarData)}" alt="" decoding="async">`:initial}</span>`;
}
const brand=()=>`<a class="brand" href="#${state.user?'dashboard':'home'}"><span class="brand-mark">N.</span><span>Nadi<span class="brand-light">UMKM</span></span></a>`;
const factors=[
 {key:'sumber_daya',name:'Sumber daya',short:'Sumber daya',question:'Seberapa tersedia tenaga, peralatan, dan bahan yang dibutuhkan untuk menjalankan usaha?',example:'Pikirkan ketersediaan pekerja, alat yang berfungsi, serta bahan atau stok selama satu bulan terakhir.',choices:['Kebutuhan utama sering tidak tersedia sehingga pekerjaan terhenti.','Sebagian kebutuhan tersedia, tetapi kekurangan sering menghambat pekerjaan.','Kebutuhan utama tersedia, namun masih ada kekurangan pada waktu tertentu.','Kebutuhan tersedia dan pekerjaan hampir selalu berjalan lancar.','Kebutuhan tersedia, direncanakan, dan ada cadangan untuk menghadapi gangguan.'],tip:'Catat kebutuhan bahan dan alat mingguan. Tentukan stok minimum serta penanggung jawab pengecekan.'},
 {key:'kepemimpinan',name:'Kepemimpinan',short:'Kepemimpinan',question:'Seberapa jelas arahan, pembagian tugas, dan pemantauan pekerjaan dalam usaha?',example:'Jika usaha dikelola sendiri, nilai kejelasan rencana kerja dan kebiasaan mengevaluasi pekerjaanmu.',choices:['Belum ada rencana atau pembagian tugas yang jelas.','Arahan diberikan saat ada masalah, tanpa pemantauan teratur.','Tugas sudah jelas, tetapi pemantauan belum konsisten.','Arahan jelas dan hasil kerja ditinjau secara rutin.','Arahan jelas, hasil ditinjau rutin, dan masukan digunakan untuk memperbaiki cara kerja.'],tip:'Buat daftar tugas dan target mingguan. Luangkan 15 menit setiap akhir minggu untuk meninjau hasilnya.'},
 {key:'lingkungan_kerja',name:'Lingkungan kerja',short:'Lingkungan',question:'Seberapa mendukung kondisi tempat dan hubungan kerja untuk menjalankan pekerjaan dengan aman dan nyaman?',example:'Perhatikan kebersihan, penataan alat, keselamatan, serta komunikasi. Untuk usaha sendiri, fokus pada tempat dan keselamatan kerja.',choices:['Ada masalah keselamatan atau kondisi kerja yang sering mengganggu.','Beberapa kondisi sudah diperbaiki, tetapi gangguan masih sering terjadi.','Kondisi cukup mendukung, dengan beberapa hal yang perlu diperbaiki.','Tempat aman dan nyaman; komunikasi berjalan baik.','Kondisi kerja dijaga, diperiksa berkala, dan keluhan ditindaklanjuti.'],tip:'Pilih satu gangguan kerja yang paling sering terjadi. Rapikan area terkait dan buat jadwal pemeriksaan sederhana.'},
 {key:'nilai_organisasi',name:'Nilai organisasi',short:'Nilai organisasi',question:'Seberapa konsisten kejujuran, tanggung jawab, dan komitmen pelayanan diterapkan dalam usaha?',example:'Contohnya mencatat transaksi dengan benar, menepati janji kepada pelanggan, dan bertanggung jawab saat ada kesalahan.',choices:['Belum ada standar perilaku atau pelayanan yang dijalankan.','Standar mulai dikenal, tetapi sering tidak diterapkan.','Standar sudah dijalankan, namun penerapannya belum konsisten.','Standar diterapkan secara konsisten dalam kegiatan sehari-hari.','Standar diterapkan, dicontohkan pengelola, dan dievaluasi bersama.'],tip:'Tuliskan tiga komitmen pelayanan yang dapat diamati. Gunakan sebagai pedoman saat melayani pelanggan dan menangani keluhan.'},
 {key:'stabilitas',name:'Stabilitas operasional',short:'Stabilitas',question:'Seberapa mampu usaha menjaga kegiatan tetap berjalan ketika ada perubahan atau gangguan?',example:'Misalnya bahan terlambat, pekerja berhalangan, permintaan berubah, atau alat mengalami kerusakan.',choices:['Gangguan kecil sering membuat kegiatan usaha berhenti.','Gangguan dapat diatasi, tetapi memerlukan waktu lama dan tidak ada rencana.','Kegiatan cukup stabil; penanganan gangguan masih bergantung pada situasi.','Kegiatan stabil dan ada langkah penanganan untuk gangguan yang sering terjadi.','Kegiatan stabil, ada rencana cadangan, dan penanganan gangguan dievaluasi.'],tip:'Daftar tiga gangguan yang mungkin terjadi. Siapkan alternatif pemasok, jadwal, atau alat untuk masing-masing gangguan.'},
 {key:'kinerja',name:'Kinerja usaha',short:'Kinerja',question:'Seberapa konsisten usaha mencapai target kerja dan menjaga kualitas produk atau layanan?',example:'Gunakan target yang memang kamu tetapkan, misalnya jumlah pesanan selesai, ketepatan waktu, atau keluhan pelanggan.',choices:['Belum ada target dan hasil kerja belum dipantau.','Target sudah ada, tetapi sering tidak tercapai dan hasil jarang dicatat.','Sebagian target tercapai, dengan kualitas yang belum konsisten.','Sebagian besar target tercapai dan kualitas dijaga secara konsisten.','Target tercapai konsisten; hasil dicatat dan dipakai untuk perbaikan berikutnya.'],tip:'Tentukan satu target terukur untuk minggu depan. Catat pencapaiannya dan satu penyebab jika target belum tercapai.'}
];
const sectors=['Kuliner','Perdagangan','Jasa','Fashion','Kriya','Pertanian','Lainnya'];
const state={user:null,assessmentMember:null,csrf:'',configured:true,rows:[],teamCounts:{pending_members:0,new_reports:0},step:0,answers:{},requestId:'',busy:false,filter:'',routeVersion:0,employeeApplicationSent:false};
const date=s=>new Intl.DateTimeFormat('id-ID',{dateStyle:'medium',timeStyle:'short',timeZone:'Asia/Jakarta'}).format(new Date(s.replace(' ','T')+'+07:00'));
const number=n=>new Intl.NumberFormat('id-ID',{maximumFractionDigits:1}).format(n);
const tone=r=>r.total_score>=25?'good':r.total_score>=19?'watch':r.total_score>=13?'attention':'urgent';
const badge=r=>`<span class="badge ${tone(r)}">${esc(r.result.status_label)}</span>`;
function notify(message){const t=$('#toast');t.textContent=message;t.hidden=false;clearTimeout(notify.timer);notify.timer=setTimeout(()=>t.hidden=true,4500);}
async function api(action,body){
 const response=await fetch(`api.php?action=${action}`,{method:body?'POST':'GET',headers:body?{'Content-Type':'application/json','X-CSRF-Token':state.csrf}:{},body:body?JSON.stringify(body):undefined,credentials:'same-origin'});
 let data;try{data=await response.json();}catch{throw new Error('Aplikasi belum dapat membaca layanan. Buka melalui localhost/XAMPP, bukan Live Server.');}
 if(!response.ok||!data.success){if(response.status===401&&!['login','register','team_login','team_register'].includes(action)){state.user=null;state.isAdmin=false;location.hash='login';}const error=new Error(data.message||'Permintaan belum berhasil. Coba kembali.');error.status=response.status;error.data=data;throw error;}return data;
}
const btn=(label,href,secondary=false)=>`<a href="#${href}" class="btn ${secondary?'secondary':''}">${label}${icon('arrow')}</a>`;
function landing(){return `<header class="public-nav wrap">${brand()}<nav aria-label="Navigasi utama"><a href="#home" data-scroll="benefits">Manfaat</a><a href="#home" data-scroll="how">Cara kerja</a><a class="text-link" href="#login">Masuk</a>${btn('Daftar usaha','register')}</nav></header>
 <main id="main"><section class="hero wrap"><div class="hero-copy"><span class="eyebrow"><span class="live-dot"></span> RUANG TUMBUH UNTUK USAHA KECIL</span><h1>Kenali usahamu.<br><em>Tentukan langkah</em><br>berikutnya.</h1><p>Evaluasi enam aspek pengelolaan usaha, temukan prioritas perbaikan, dan lihat perkembanganmu dari waktu ke waktu.</p><div class="actions">${btn('Mulai evaluasi usaha','register')}<a class="text-link" href="#home" data-scroll="how">Lihat cara kerja ↗</a></div><div class="hero-trust">${icon('shield')} Data penilaian tersimpan di akun usahamu.</div></div>
 <div class="hero-visual"><div class="orb orb-one"></div><div class="orb orb-two"></div><div class="sample-card"><div class="flex-between"><span class="eyebrow">GAMBARAN HASIL</span><span class="pill">Ilustrasi</span></div><div class="sample-heading"><div><p class="muted">Kondisi pengelolaan usaha</p><h2>Langkah kecil.<br>Dampak berarti.</h2></div><span class="plant">${icon('leaf')}</span></div><div class="sample-score"><strong>22<span>/30</span></strong><span class="badge watch">Sehat</span></div><div class="sample-bars">${[4,4,3,4,3,4].map((n,i)=>`<div><span style="height:${n*17}px"></span><small>${['SD','KP','LK','NO','ST','KN'][i]}</small></div>`).join('')}</div><div class="sample-next">${icon('spark')}<div><strong>Mulai dari satu perbaikan</strong><p>Kenali faktor yang perlu perhatian lebih.</p></div></div><p class="tiny muted">Contoh tampilan, bukan data usaha sungguhan.</p></div><div class="floating-note">${icon('check')} Evaluasi. Perbaiki. Tumbuh.</div></div></section>
 <section id="benefits" class="benefits wrap"><div class="section-title"><span class="eyebrow">LEBIH DARI SEKADAR ANGKA</span><h2>Hasil yang membantu<br>kamu mengambil langkah.</h2></div><div class="three-grid">${[['edit','Penilaian yang terpandu','Setiap pertanyaan dilengkapi contoh dan arti jawaban. Isi sesuai kondisi usaha, tanpa menebak angka.'],['chart','Prioritas yang terlihat','Lihat kekuatan dan aspek yang perlu diperbaiki melalui grafik enam faktor dan saran tindakan.'],['clock','Perkembangan yang tercatat','Simpan hasil setiap evaluasi dan bandingkan dengan penilaian sebelumnya.']].map(([i,t,d],n)=>`<article class="benefit"><span class="icon-box">${icon(i)}</span><span class="item-no">0${n+1}</span><h3>${t}</h3><p>${d}</p></article>`).join('')}</div></section>
 <section class="how wrap" id="how"><div><span class="eyebrow">CARA KERJA</span><h2>Mulai dengan memahami<br>kondisi hari ini.</h2><p class="muted">Dirancang untuk pemilik atau pengelola UMKM.<br>Gunakan kondisi satu bulan terakhir sebagai acuan.</p>${btn('Buat akun usahamu','register')}</div><ol class="steps">${[['Daftarkan usaha','Buat akun dan lengkapi profil usaha.'],['Isi enam aspek penilaian','Pilih jawaban yang paling menggambarkan keadaanmu.'],['Jalankan satu perbaikan','Baca hasil, pilih prioritas, lalu evaluasi lagi secara berkala.']].map(([t,d],i)=>`<li><span>0${i+1}</span><div><h3>${t}</h3><p>${d}</p></div></li>`).join('')}</ol></section>
 <section class="method-strip wrap"><span class="icon-box">${icon('help')}</span><div><h3>Transparan tentang metode</h3><p>Enam faktor, nilai 1–5, total 6–30. Hasil merupakan evaluasi mandiri berbasis aturan pembelajaran, bukan sertifikasi atau audit usaha.</p></div></section></main><footer class="public-footer wrap">${brand()}<span>Kenali kondisi. Tumbuhkan usaha.</span><small>Proyek pembelajaran · NadiUMKM</small></footer>`;}
function field(label,name,type='text',value='',attrs=''){return `<label class="field"><span>${label}</span><input type="${type}" name="${name}" value="${esc(value)}" ${attrs} required></label>`;}
function sectorSelect(value=''){return `<label class="field"><span>Sektor usaha</span><select name="sector" required><option value="">Pilih sektor</option>${sectors.map(s=>`<option ${s===value?'selected':''}>${s}</option>`).join('')}</select></label>`;}
function passwordField(label,name){return `<label class="field"><span>${label}</span><span class="password-wrap"><input type="password" name="${name}" maxlength="72" autocomplete="${/^#(?:register|forgot)(?:\/|$)/.test(location.hash)?'new-password':'current-password'}" required><button type="button" data-password="${name}" aria-label="Tampilkan ${label.toLowerCase()}">Lihat</button></span></label>`;}
function auth(mode, employee, businesses = [], catalogError = '') {
 const role = employee ? 'Karyawan' : 'Pemilik';
 const page = mode === true ? 'register' : mode === false ? 'login' : mode;
 const register = page === 'register';
 const forgot = page === 'forgot';
 const suffix = employee ? '/karyawan' : '';
 const requestAccepted = employee && register && state.employeeApplicationSent;
 const rolePicker = `<nav class="auth-roles" aria-label="Jenis akun">
  <a href="#${page}" ${employee ? '' : 'aria-current="page"'}>Pemilik</a>
  <a href="#${page}/karyawan" ${employee ? 'aria-current="page"' : ''}>Karyawan</a>
 </nav>`;
 const loginLink = `<a href="#login${suffix}">Masuk sebagai ${role.toLowerCase()}</a>`;
 const fields = employee
  ? field('Nama lengkap','name','text','','maxlength="80" autocomplete="name"') +
    `<label class="field"><span>UMKM tempat bekerja</span><select name="owner_id" required><option value="">Pilih UMKM</option>${businesses.map(b=>`<option value="${esc(b.id)}">${esc(b.business_name)} · ${esc(b.city)}</option>`).join('')}</select></label>`
  : field('Nama pemilik / pengelola','owner_name','text','','maxlength="80" autocomplete="name"') +
    field('Nama usaha','business_name','text','','maxlength="100" autocomplete="organization"') +
    `<div class="two-grid">${sectorSelect()}${field('Kota / kabupaten','city','text','','maxlength="80" autocomplete="address-level2"')}</div>`;
 const introduction = forgot
  ? `Masukkan email akun ${role.toLowerCase()}mu untuk menerima kode 6 angka ke email dan membuat kata sandi baru.`
  : register
  ? (employee ? 'Pilih UMKM tempatmu bekerja. Kamu bisa masuk setelah pemilik menyetujui pengajuanmu.' : 'Buat akun untuk mendaftarkan dan mengelola UMKM milikmu.')
  : (employee ? 'Gunakan email dan kata sandi karyawan yang sudah disetujui pemilik.' : 'Gunakan akun pemilik untuk mengelola usaha dan tim.');
 const label = forgot ? 'Simpan kata sandi baru' : register ? (employee ? 'Kirim pengajuan' : 'Buat akun usaha') : 'Masuk';
 const passwordSetup = (newLabel) => `<div class="password-pair">${passwordField(newLabel,'password')}${passwordField('Ulangi '+newLabel.toLowerCase(),'password_confirm')}</div>
   <div class="strength-row" data-strength="0"><div class="strength-bars" aria-hidden="true"><i></i><i></i><i></i><i></i></div><strong id="strength-label" aria-live="polite">Belum diisi</strong></div>
   <p class="tiny muted" id="password-rule">Minimal 7 karakter dan mengandung angka (0–9). Maksimal 72 byte.</p>
   <p class="tiny" id="password-match" aria-live="polite"></p>`;
 const form = `<form id="auth-form" data-mode="${forgot ? 'reset' : page}" data-role="${employee ? 'employee' : 'owner'}">
  ${register ? fields : ''}${field('Email','email','email','','maxlength="190" autocomplete="username" placeholder="nama@email.com"')}
  ${register ? `<div class="field">
   <button type="button" class="btn" data-action="send-registration-code"${employee && !businesses.length ? ' disabled' : ''}>Kirim kode ke email</button>
   <p class="tiny muted" data-registration-status role="status">Kode berlaku 10 menit. Periksa folder Spam jika email belum terlihat.</p>
   </div>${field('Kode verifikasi email','verification_code','text','','inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="6 angka dari email"')}
   ${passwordSetup('Kata sandi')}<label class="checkbox"><input type="checkbox" name="consent" required><span>Saya setuju data akun disimpan untuk menggunakan NadiUMKM.</span></label>`
   : forgot ? `<div class="field">
   <button type="button" class="btn" data-action="send-reset-code">Kirim kode ke email</button>
   <p class="tiny muted" data-registration-status role="status">Kode 6 angka berlaku 10 menit. Periksa folder Spam jika email belum terlihat.</p>
   </div>${field('Kode verifikasi email','verification_code','text','','inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="6 angka dari email"')}
   ${passwordSetup('Kata sandi baru')}`
   : passwordField('Kata sandi','password') + (employee ? `<div class="invite-login-box" data-invite-box><label class="field"><span>Kode undangan (khusus login pertama)</span><input type="text" name="invite_code" maxlength="32" autocomplete="one-time-code" placeholder="NADIUMKM-XXXXXXXX · kosongkan jika sudah aktif"></label><p class="tiny muted">Didapat dari email undangan setelah pemilik menyetujui pendaftaranmu.</p></div>` : '') + `<p class="forgot-row"><a class="text-link" href="#forgot${suffix}">Lupa kata sandi?</a></p>`}
  <div class="form-error" role="alert" hidden></div><button type="submit" class="btn full"${employee && register && !businesses.length ? ' disabled' : ''}>${label}${icon('arrow')}</button>
 </form>`;
 const headingTitle = forgot ? `Lupa kata sandi ${role.toLowerCase()}` : `${register ? 'Daftar' : 'Masuk'} sebagai ${role.toLowerCase()}`;
 const switchPrompt = forgot ? 'Ingat kata sandimu? ' + loginLink : register ? 'Sudah punya akun? ' + loginLink : `Belum punya akun? <a href="#register${suffix}">Daftar sebagai ${role.toLowerCase()}</a>`;
 return `<main id="main" class="auth-layout"><aside class="auth-aside">${brand()}<div><h1>Catat kendala usaha.<br><em>Pantau perbaikannya.</em></h1><p>Pemilik dan karyawan bisa mencatat kondisi usaha dan melihat tindak lanjutnya.</p></div></aside>
  <section class="auth-main"><div class="auth-top"><a href="#home" class="back-link">← Kembali ke beranda</a>${typeof themeToggleMarkup==='function'?themeToggleMarkup():''}</div><div class="auth-form">
  ${rolePicker}<h2>${headingTitle}</h2>
  ${requestAccepted ? `<div class="notice" role="status"><strong>Pengajuan terkirim.</strong><p>Tunggu persetujuan pemilik UMKM. Setelah disetujui, kode undangan akan dikirim ke emailmu untuk mengaktifkan login pertama.</p>${loginLink}</div>`
   : `<p class="muted">${introduction}</p>
   ${!state.configured ? '<div class="notice">Pemasangan aplikasi belum selesai.</div>' : ''}
   ${catalogError ? `<div class="notice error" role="alert">${esc(catalogError)}</div>` : ''}
   ${form}
   <p class="auth-switch">${switchPrompt}</p>`}
  </div></section></main>`;
}
const navItems=[
 ['dashboard','home','Ringkasan'], ['assessment','edit','Penilaian usaha'],
 ['history','clock','Riwayat penilaian'], ['team','user','Tim dan laporan'],
 ['assistant','spark','Asisten AI'], ['profile','user','Profil usaha'], ['guide','help','Panduan penilaian']
];
function shell(content,page,member=null){
 const account=member||state.user;
 const admin=!member&&state.isAdmin;
 const memberItems=[
  ['team/overview','home','Ringkasan'], ['team/reports','edit','Laporan saya'],
  ['team/schedule','clock','Jadwal laporan'], ['team/profile','user','Profil saya']
 ];
 if(member?.status==='approved') memberItems.splice(3,0,['assessment-history','clock','Riwayat penilaian'],['assistant','spark','Asisten AI']);
 if(member&&Number(member.can_assess)===1) memberItems.splice(2,0,['assessment/karyawan','chart','Penilaian usaha']);
 const items=admin?[['team/admin','home','Panel Admin'],['sus','check','Hasil Uji SUS']]:member?memberItems:navItems;
 const active=items.find(([href])=>href===page||page.startsWith(href+'/'));
 const pageLabels={result:'Hasil penilaian',benchmark:'Perbandingan UMKM','assessment/karyawan':'Penilaian usaha'};
 const overview=admin?'#team/admin':member?'#team/overview':'#dashboard';
 const profile=admin?overview:member?'#team/profile':'#profile';
 const accountName=admin?account.owner_name:account.business_name;
 const name=esc(accountName);
 const workspace=admin?'Ruang admin':member?'Ruang karyawan':'Ruang usaha';
 const teamBadge=!member&&!admin?((state.teamCounts?.pending_members||0)+(state.teamCounts?.new_reports||0)):0;
 const menu=items.map(([href,i,label])=>{const isAct=page===href||page.startsWith(href+'/');return `<a href="#${href}" ${isAct?'aria-current="page"':''} class="nav-item ${isAct?'active':''}">${icon(i)}${label}${href==='assessment'?'<span class="nav-plus">+</span>':href==='team'&&teamBadge>0?`<span class="nav-badge" title="${teamBadge} hal perlu ditinjau">${teamBadge}</span>`:''}</a>`;}).join('');
 return `<div class="app-layout"><aside class="sidebar" id="sidebar">
  <a class="brand" href="${overview}"><span class="brand-mark">N.</span><span>Nadi<span class="brand-light">UMKM</span></span></a>
  <div class="workspace-label">${workspace}</div><nav aria-label="Menu ${workspace.toLowerCase()}">${menu}</nav>
  <div class="sidebar-bottom">${member||admin?'':`<div class="sidebar-note">${icon('leaf')}<strong>Tumbuh satu langkah<br>setiap hari.</strong><p>Mulai dari hal yang bisa kamu perbaiki hari ini.</p></div>`}<button class="logout" data-action="logout" data-member="${Boolean(member)}">${icon('logout')} Keluar akun</button></div>
 </aside><div class="app-main"><header class="topbar">
  <button class="menu-toggle" data-action="menu" aria-label="Buka menu" aria-expanded="false">${icon('menu')}</button>
  <div class="breadcrumb">${workspace} <span>/</span> <strong>${active?.[2]||pageLabels[page]||(member?'Buat laporan':'Hasil penilaian')}</strong></div>
  <div class="topbar-actions">${typeof themeToggleMarkup==='function'?themeToggleMarkup():''}<a class="account-chip" href="${profile}">${userAvatar(accountName,!member?account?.avatar_data:'')}<span><strong>${name}</strong><small>${admin?'Admin':member?'Karyawan':'Pemilik / pengelola'}</small></span></a></div>
 </header><main id="main" class="content" tabindex="-1">${content}</main>
 <footer class="app-footer"><span>NadiUMKM</span>${admin?'':`<span>Data milik ${name}</span>`}</footer></div></div>`;
}

function heading(kicker,title,desc,action=''){return `<div class="page-heading"><div><span class="eyebrow">${kicker}</span><h1>${title}</h1><p>${desc}</p></div>${action}</div>`;}
function empty(title,desc,cta=true){return `<div class="empty"><span class="empty-icon">${icon('leaf')}</span><h3>${title}</h3><p>${desc}</p>${cta?btn('Mulai penilaian pertama','assessment'):''}</div>`;}
function metric(label,value,detail,i){return `<article class="metric"><div class="flex-between"><span>${label}</span>${icon(i)}</div><strong>${value}</strong><small>${detail}</small></article>`;}
function radar(answers){
 const point=(i,r)=>[160+Math.sin(i*Math.PI/3)*r,145-Math.cos(i*Math.PI/3)*r];
 const pts=r=>factors.map((_,i)=>point(i,r).join(',')).join(' ');
 return `<svg class="radar" viewBox="0 0 320 302" role="img" aria-label="Grafik enam faktor: ${factors.map(f=>f.name+' '+answers[f.key]+' dari 5').join(', ')}">${[1,2,3,4,5].map(n=>`<polygon class="${n===5?'radar-bg':'radar-grid'}" points="${pts(n*21)}" fill="${n===5?'#f6f8f4':'none'}" stroke="#dce5de"/>`).reverse().join('')}${factors.map((_,i)=>`<path class="radar-grid" d="M160 145 ${point(i,105).join(' ')}" stroke="#dce5de"/>`).join('')}<polygon class="radar-area" points="${factors.map((f,i)=>point(i,answers[f.key]*21).join(',')).join(' ')}" fill="#25866322" stroke="#258663" stroke-width="2.5"/>${factors.map((f,i)=>{const val=answers[f.key];const [x,y]=point(i,val*21);const [tx,ty]=point(i,128);return `<g class="radar-point"><title>${f.name}: ${val} dari 5</title><circle cx="${x}" cy="${y}" r="10" fill="transparent"/><circle class="radar-dot" cx="${x}" cy="${y}" r="4.5" fill="#258663" stroke="#fff" stroke-width="1.5"/></g><text x="${tx}" y="${ty-4}" text-anchor="middle" dominant-baseline="middle">${f.short}</text><text x="${tx}" y="${ty+7}" text-anchor="middle" dominant-baseline="middle" class="axis">${val}/5</text>`;}).join('')}<text x="167" y="42" class="axis">5</text><text x="167" y="126" class="axis">1</text></svg>`;
}
function priorities(r){return [...factors].sort((a,b)=>r.answers[a.key]-r.answers[b.key]).slice(0,2).map((f,i)=>`<article class="priority"><span class="priority-num">0${i+1}</span><div><div class="flex-between"><h3>${f.name}</h3><span class="factor-value">${r.answers[f.key]} / 5</span></div><p>${f.tip}</p></div></article>`).join('');}
function historyTable(rows,route='result'){return `<div class="table-scroll"><table><thead><tr><th>Tanggal evaluasi (WIB)</th><th>Skor</th><th>Kategori</th><th><span class="sr-only">Tindakan</span></th></tr></thead><tbody>${rows.map(r=>`<tr><td><strong>${date(r.created_at)}</strong><small>Evaluasi #${r.id} · ${r.submitted_by?esc(r.submitted_by)+' (Karyawan)':'Pemilik'}</small></td><td><strong>${r.total_score}</strong><span class="muted"> / 30</span></td><td>${badge(r)}</td><td><a class="text-link" href="#${route}/${r.id}">Lihat hasil ↗</a></td></tr>`).join('')}</tbody></table></div>`;}
function dashboard(){const r=state.rows[0],prev=state.rows[1];const low=r?[...factors].sort((a,b)=>r.answers[a.key]-r.answers[b.key])[0]:null;
const pendingMembers=state.teamCounts?.pending_members||0,newReports=state.teamCounts?.new_reports||0;
const teamPills=(pendingMembers||newReports)?`<div class="task-pills">${pendingMembers?`<a href="#team/members" class="task-pill warn">${pendingMembers} pengajuan karyawan menunggu persetujuan →</a>`:''}${newReports?`<a href="#team/reports" class="task-pill">${newReports} laporan baru perlu ditindaklanjuti →</a>`:''}</div>`:'';
return heading('DASHBOARD USAHAMU',`Selamat datang, ${esc(state.user.owner_name.split(' ')[0])}.`,'Pantau hasil evaluasi dan tindak lanjuti kondisi yang dilaporkan tim.',btn('Penilaian baru','assessment'))+
 `<section class="panel"><div class="panel-heading"><div><h2>Tim dan laporan operasional</h2><p>Setujui karyawan, catat kendala usaha, dan lacak tindak lanjut.</p></div><a href="#team" class="text-link">Buka ruang tim ↗</a></div>${teamPills}</section>`+
 `<section class="welcome-banner"><div><span class="eyebrow">${esc(state.user.sector)} · ${esc(state.user.city)}</span><h2>${esc(state.user.business_name)}</h2><p>${r?'Terakhir dievaluasi '+date(r.created_at)+' WIB':'Perjalanan perbaikan dimulai dari penilaian pertama.'}</p></div><span class="banner-leaf">${icon('leaf')}</span><span class="business-id">${esc(state.user.id_umkm)}</span></section><div class="metrics">${metric('Skor terakhir',r?r.total_score+'<em>/30</em>':'—',r?r.result.status_label:'Belum ada penilaian','chart')}${metric('Perubahan skor',prev?((r.total_score-prev.total_score>0?'+':'')+(r.total_score-prev.total_score)):'—',prev?'Dibanding evaluasi sebelumnya':'Tersedia setelah dua evaluasi','spark')}${metric('Evaluasi tersimpan',state.rows.length,'Maksimal 500 terbaru ditampilkan','clock')}${metric('Fokus perbaikan',low?'<span class="metric-word">'+low.short+'</span>':'—',low?'Salah satu faktor terendah · '+r.answers[low.key]+'/5':'Terlihat setelah evaluasi','leaf')}</div>`+
 (r?`<div class="dashboard-grid"><section class="panel"><div class="panel-heading"><div><h2>Profil enam faktor</h2><p>Penilaian terakhir · skala 1–5</p></div><a href="#result/${r.id}" class="text-link">Detail ↗</a></div>${radar(r.answers)}<div class="chart-legend"><span></span> Kondisi usaha saat ini</div></section><section class="panel"><div class="panel-heading"><div><h2>Langkah berikutnya</h2><p>${r.result.hermes?.prioritas_faktor?'Saran NadiUMKM berdasarkan jawaban terakhir.':'Saran awal berdasarkan faktor terendah.'}</p></div>${icon('spark')}</div>${priorities(r)}<div class="soft-note">Pilih satu tindakan yang paling mungkin dilakukan. Tinjau kembali hasilnya pada evaluasi berikutnya.</div></section></div><section class="panel"><div class="panel-heading"><div><h2>Jejak perkembangan</h2><p>Penilaian yang telah kamu simpan.</p></div><a href="#history" class="text-link">Semua riwayat ↗</a></div>${historyTable(state.rows.slice(0,3))}</section>`:
 `<section class="panel">${empty('Mari kenali kondisi usahamu.','Jawab enam pertanyaan terpandu untuk melihat skor, profil faktor, dan saran perbaikan pertama.')}</section><div class="two-grid"><section class="panel"><span class="eyebrow">01 · KENALI METODENYA</span><h3>Jawaban jujur lebih bermanfaat.</h3><p class="muted">Tidak ada perlombaan skor. Hasil membantu memilih hal yang perlu diperbaiki.</p><a href="#guide" class="text-link">Baca panduan ↗</a></section><section class="panel"><span class="eyebrow">02 · LENGKAPI KONTEKSNYA</span><h3>Profil usaha yang sesuai.</h3><p class="muted">Periksa nama, sektor, kota, dan jumlah pekerja agar profilmu tetap relevan.</p><a href="#profile" class="text-link">Periksa profil ↗</a></section></div>`);}
function newId(){return [...crypto.getRandomValues(new Uint8Array(16))].map(x=>x.toString(16).padStart(2,'0')).join('');}
function draftKey(){return state.assessmentMember ? 'nadi-hermes-draft-v2-member-'+state.assessmentMember.id : 'nadi-hermes-draft-v2-'+state.user.id;}
function saveDraft(){try{sessionStorage.setItem(draftKey(),JSON.stringify({answers:state.answers,requestId:state.requestId,step:state.step,formId:state.hermesForm,questions:state.hermesQuestions}));}catch{}}
function loadDraft(){try{const d=JSON.parse(sessionStorage.getItem(draftKey())||'null');if(d?.formId){state.hermesForm=d.formId;state.hermesQuestions=d.questions||{};state.answers=d.answers||{};state.requestId=d.requestId||newId();state.step=Math.min(6,Math.max(0,d.step||0));return;}}catch{}state.answers={};state.step=0;state.requestId=newId();state.hermesForm=newId();state.hermesQuestions={};saveDraft();}
function syncHealthAlert(level=''){
 const root=document.documentElement;
 if(level)root.dataset.healthAlert=level;
 else delete root.dataset.healthAlert;
}
function evaluateDraftHealth(){
 const vals=Object.values(state.answers).map(Number).filter(v=>v>=1&&v<=5);
 if(!vals.length)return {level:'',answered:0,avg:0,projected:0};
 const avg=vals.reduce((a,b)=>a+b,0)/vals.length;
 const projected=Math.round(avg*6);
 const level=projected<=12?'urgent':projected<=18?'attention':projected<=24?'watch':'good';
 return {level,answered:vals.length,avg,projected};
}
function liveHealthAlertBanner(){
 const h=evaluateDraftHealth();
 syncHealthAlert(h.level);
 const meta={
  urgent:['Peringatan: Kondisi UMKM Terindikasi Kurang Sehat / Tidak Sehat','Rata-rata jawaban sementara '+number(h.avg)+'/5 (proyeksi skor '+h.projected+'/30 · Kurang Sehat). Tetap jawab jujur agar sistem menyusun prioritas perbaikan yang paling tepat.','alert'],
  attention:['Perhatian: Kondisi UMKM Berada di Kategori Cukup Sehat','Rata-rata jawaban sementara '+number(h.avg)+'/5 (proyeksi skor '+h.projected+'/30 · Cukup Sehat). Masih ada beberapa aspek yang perlu intervensi perbaikan.','status'],
  watch:['Baik: Kondisi UMKM Berada di Kategori Sehat','Rata-rata jawaban sementara '+number(h.avg)+'/5 (proyeksi skor '+h.projected+'/30 · Sehat). Lanjutkan mengisi agar rekomendasi perbaikan makin tajam.','status'],
  good:['Luar Biasa: Kondisi UMKM Berada di Kategori Sangat Sehat','Rata-rata jawaban sementara '+number(h.avg)+'/5 (proyeksi skor '+h.projected+'/30 · Sangat Sehat). Pertahankan praktik baik yang sudah berjalan!','status']
 }[h.level];
 if(!meta)return `<div id="live-health-alert" hidden></div>`;
 return `<div class="health-alert-banner ${h.level}" id="live-health-alert" role="${meta[2]}"><span class="alert-pulse" aria-hidden="true"></span><div><strong>${meta[0]}</strong><p>${meta[1]}</p></div></div>`;
}
function assessment(){const business=state.assessmentMember||state.user;const f=factors[state.step],answered=Object.keys(state.answers).length;
return heading('EVALUASI MANDIRI','Bagaimana kondisi usahamu?','Gunakan kondisi satu bulan terakhir. Pilih jawaban yang paling mendekati kenyataan.')+`<div class="assessment-grid"><aside class="assessment-guide"><div class="mini-business">${userAvatar(business.business_name,business.avatar_data)}<div><strong>${esc(business.business_name)}</strong><small>${esc(business.id_umkm)}</small></div></div><ol class="factor-nav">${factors.map((x,i)=>`<li><button data-step="${i}" ${state.step===i?'aria-current="step"':''} class="${state.step===i?'selected':''}"><span>${state.answers[x.key]?icon('check'):String(i+1).padStart(2,'0')}</span>${x.name}</button></li>`).join('')}<li><button data-step="6" class="${state.step===6?'selected':''}"><span>✓</span>Tinjau & kirim</button></li></ol><div class="soft-note">${icon('help')} Draf tersimpan sementara di tab ini. Hasil baru masuk ke riwayat setelah berhasil dikirim.</div></aside><section class="panel questionnaire"><div class="flex-between"><span class="eyebrow">${f?'FAKTOR '+String(state.step+1).padStart(2,'0')+' / 06':'TINJAU PENILAIAN'}</span><span class="muted tiny">${answered} dari 6 terisi</span></div><progress value="${answered}" max="6" aria-label="Faktor yang terisi"></progress>${f?`<div id="hermes-question">${hermesQuestionMarkup(f)}</div>`:`<h2>Periksa sebelum menyimpan.</h2><p class="question-context">Pastikan jawaban sesuai kondisi usaha. Kamu dapat kembali ke faktor mana pun untuk memperbaikinya.</p><div class="review-list">${factors.map((x,i)=>`<button data-step="${i}"><span>${x.name}${state.answers[x.key]&&state.hermesQuestions[x.key]?`<small class="hermes-selected-answer">${esc(state.hermesQuestions[x.key].choices[state.answers[x.key]-1])}</small>`:''}</span><strong>${state.answers[x.key]||'Belum diisi'}${state.answers[x.key]?' / 5':''}</strong><span class="text-link">Ubah</span></button>`).join('')}</div><div class="soft-note">Setelah dikirim, NadiUMKM menghitung skor dan menyusun saran berdasarkan jawabanmu. Hasilnya tersimpan di riwayat usaha.</div>`}<div class="form-error" role="alert" hidden></div><div class="wizard-actions"><button class="btn secondary" data-action="previous" ${state.step===0?'disabled':''}>← Sebelumnya</button>${f?`<button class="btn" data-action="next" ${!state.answers[f.key]?'disabled':''}>${state.step===5?'Tinjau jawaban':'Selanjutnya'} ${icon('arrow')}</button>`:`<button class="btn" data-action="submit-assessment" ${answered!==6?'disabled':''}>Proses penilaian ${icon('arrow')}</button>`}</div><p class="tiny muted">Pertanyaan dan pilihan jawaban disesuaikan dengan jenis usaha dan peranmu.</p></section></div>`;}
function history(){const filtered=state.rows.filter(r=>!state.filter||r.category===state.filter);return heading('CATATAN PERKEMBANGAN','Riwayat penilaian','Bandingkan kondisi usaha dari waktu ke waktu.',state.rows.length?`<a href="api.php?action=export" class="btn secondary">${icon('download')} Unduh CSV</a>`:'')+`<section class="panel"><div class="panel-heading"><div><h2>Evaluasi usahamu</h2><p>${filtered.length} dari ${state.rows.length} evaluasi terbaru</p></div><label class="filter"><span class="sr-only">Filter kategori</span><select id="history-filter"><option value="">Semua kategori</option>${[['SANGAT_SEHAT','Sangat Sehat'],['SEHAT','Sehat'],['CUKUP_SEHAT','Cukup Sehat'],['KURANG_SEHAT','Kurang Sehat']].map(([v,t])=>`<option value="${v}" ${state.filter===v?'selected':''}>${t}</option>`).join('')}</select></label></div>${filtered.length?historyTable(filtered):empty(state.rows.length?'Belum ada hasil pada kategori ini.':'Riwayatmu dimulai di sini.',state.rows.length?'Pilih kategori lain untuk melihat hasil yang tersimpan.':'Hasil penilaian akan tersimpan di halaman ini.',!state.rows.length)}</section>`;}
function resultPage(id,member=null){const historyRoute=member?'assessment-history':'history',overviewRoute=member?'team/overview':'dashboard';const r=state.rows.find(x=>String(x.id)===id);if(!r){syncHealthAlert('');return empty('Hasil tidak ditemukan.','Kembali ke riwayat untuk memilih hasil penilaian milik usahamu.',false)+btn('Kembali ke riwayat',historyRoute);}const prev=state.rows[state.rows.indexOf(r)+1];const level=tone(r);syncHealthAlert(level);
const statusCopy={
 urgent:['PERINGATAN: UMKM Anda Terindikasi Kurang Sehat / Tidak Sehat (Skor '+r.total_score+'/30)','Segera jalankan prioritas tindakan di bawah ini bersama tim dan lakukan evaluasi ulang setelah perbaikan dilakukan.','alert'],
 attention:['PERHATIAN: UMKM Anda Berada pada Kategori Cukup Sehat (Skor '+r.total_score+'/30)','Fondasi usaha sudah terbentuk, namun beberapa aspek penting perlu segera diperbaiki bersama tim.','status'],
 watch:['BAIK: UMKM Anda Berada pada Kategori Sehat (Skor '+r.total_score+'/30)','Pengelolaan usaha sudah berjalan baik. Perkuat satu atau dua faktor terendah untuk mencapai Sangat Sehat.','status'],
 good:['SANGAT BAIK: UMKM Anda Berada pada Kategori Sangat Sehat (Skor '+r.total_score+'/30)','Kerja keras tim terbukti optimal. Pertahankan kebiasaan baik ini dan jadikan standar operasional rutin.','status']
}[level];
const statusStrip=`<div class="health-alert-banner ${level}" role="${statusCopy[2]}"><span class="alert-pulse" aria-hidden="true"></span><div><strong>${statusCopy[0]}</strong><p>${statusCopy[1]}</p></div></div>`;
return heading('HASIL EVALUASI',esc((member||state.user).business_name),date(r.created_at)+' WIB · Evaluasi #'+r.id+(r.submitted_by?' · Diisi oleh '+esc(r.submitted_by)+' (Karyawan)':''),`<button class="btn secondary" data-action="print">Cetak hasil ↗</button>`)+statusStrip+`<section class="result-banner ${level}"><div><span class="eyebrow">SKOR PENGELOLAAN USAHA</span><div class="big-score">${r.total_score}<span>/ 30</span></div></div><div><h2>${esc(r.result.status_label)}</h2><span class="pill">${esc(r.result.label)}</span><p>${r.total_score>=25?'Pertahankan kebiasaan yang sudah baik dan tinjau secara berkala.':'Masih ada ruang untuk perbaikan. Mulai dari faktor dengan nilai terendah.'}</p></div></section><div class="dashboard-grid"><section class="panel"><div class="panel-heading"><div><h2>Enam aspek usahamu</h2><p>Setiap aspek menggunakan skala 1–5.</p></div></div>${radar(r.answers)}</section><section class="panel"><div class="panel-heading"><div><h2>Rincian penilaian</h2><p>${prev?'Perubahan dibanding evaluasi sebelumnya.':'Evaluasi pertama yang tercatat.'}</p></div></div><div class="factor-results">${factors.map(f=>{const delta=prev?r.answers[f.key]-prev.answers[f.key]:null;return `<div><div class="flex-between"><span>${f.name}</span><strong>${r.answers[f.key]}<small>/5</small> ${delta!==null?`<em class="delta">${delta>0?'+':''}${delta}</em>`:''}</strong></div>${r.result.hermes?.pilihan?.[f.key]?`<small class="hermes-selected-answer">${esc(r.result.hermes.pilihan[f.key].jawaban)}</small>`:'' }<div class="bar-track"><span style="width:${r.answers[f.key]*20}%"></span></div></div>`;}).join('')}</div></section></div>${r.result.hermes?`<section class="panel">${hermesFeedback(r.result.hermes)}</section>`:''}<section class="panel"><div class="panel-heading"><div><h2>Prioritas tindakan</h2><p>${r.result.hermes?.prioritas_faktor?'Saran NadiUMKM untuk dua faktor yang paling perlu ditinjau.':'Saran awal untuk dua faktor terendah. Jika nilainya sama, urutan mengikuti urutan faktor.'}</p></div>${icon('leaf')}</div><div class="two-grid">${priorities(r)}</div></section><div class="notice">Hasil berasal dari jawaban mandiri dan aturan skor pembelajaran. Gunakan sebagai bahan refleksi, bukan jaminan keberhasilan usaha atau hasil audit.</div><div class="actions">${btn('Lihat riwayat',historyRoute,true)}${btn('Kembali ke ringkasan',overviewRoute)}</div>`;}
function profilePage(){const u=state.user;return heading('IDENTITAS USAHA','Profil usahamu','Informasi ini membantu memberi konteks pada setiap penilaian.')+`<div class="profile-grid"><section class="panel"><form id="profile-form"><div class="panel-heading"><div><h2>Informasi pemilik & usaha</h2><p>Perbarui saat ada perubahan.</p></div></div>${field('Nama pemilik / pengelola','owner_name','text',u.owner_name,'maxlength="80"')}${field('Nama usaha','business_name','text',u.business_name,'maxlength="100"')}<div class="two-grid">${sectorSelect(u.sector)}${field('Kota / kabupaten','city','text',u.city,'maxlength="80"')}</div>${field('Jumlah pekerja selain pemilik','employees','number',u.employees,'min="0" max="9999" step="1"')}<div class="form-error" role="alert" hidden></div><button type="submit" class="btn">Simpan perubahan ${icon('check')}</button></form></section><aside class="panel profile-summary">${userAvatar(u.business_name,u.avatar_data,'large')}<h2>${esc(u.business_name)}</h2><p>${esc(u.sector)} · ${esc(u.city)}</p><hr><dl><dt>ID usaha</dt><dd>${esc(u.id_umkm)}</dd><dt>Email akun</dt><dd>${esc(u.email)}</dd><dt>Bergabung</dt><dd>${date(u.created_at)} WIB</dd></dl><p class="soft-note">ID usaha dibuat otomatis dan tetap sama pada setiap penilaian. Jika lupa kata sandi, gunakan tautan Lupa kata sandi di halaman Masuk.</p></aside></div>`;}
function guide(){return heading('PANDUAN PENGGUNA','Penilaian yang lebih bermakna.','Pahami apa yang dinilai, cara menjawab, dan cara membaca hasilnya.')+`<section class="panel guide-intro"><span class="icon-box">${icon('help')}</span><div><h2>Nilai keadaan nyata, bukan keadaan ideal.</h2><p>Gunakan kegiatan satu bulan terakhir sebagai acuan. Baca lima pilihan jawaban pada setiap faktor dan pilih yang paling mendekati keadaan usaha. Jika dikelola sendiri, sesuaikan dengan kebiasaan kerjamu sebagai pemilik.</p></div></section><div class="two-grid">${factors.map((f,i)=>`<section class="panel"><span class="eyebrow">FAKTOR 0${i+1}</span><h2>${f.name}</h2><p class="muted">${f.example}</p></section>`).join('')}</div><section class="panel"><h2>Bagaimana hasil dihitung?</h2><p class="muted">Enam nilai dijumlahkan dengan bobot yang sama. Total terendah 6 dan tertinggi 30. Perhitungan dilakukan melalui n8n.</p><div class="table-scroll"><table><thead><tr><th>Total</th><th>Kategori</th><th>Arah tindak lanjut</th></tr></thead><tbody><tr><td>25–30</td><td>Sangat Sehat</td><td>Best Practice</td></tr><tr><td>19–24</td><td>Sehat</td><td>Perlu Perhatian</td></tr><tr><td>13–18</td><td>Cukup Sehat</td><td>Perlu Intervensi</td></tr><tr><td>6–12</td><td>Kurang Sehat</td><td>Prioritas Intervensi</td></tr></tbody></table></div><p class="tiny muted">Dasar: enam faktor dan ambang skor pada modul kuliah Dashboard Kesehatan UMKM. Pedoman jawaban dan saran tindakan adalah rancangan pembelajaran NadiUMKM.</p></section><section class="panel"><h2>Pertanyaan yang sering muncul</h2>${[['Apakah ini sertifikat kesehatan usaha?','Bukan. Ini evaluasi mandiri untuk membantu refleksi pengelolaan usaha berdasarkan aturan pembelajaran.'],['Siapa yang bisa melihat penilaian saya?','Pemilik dan karyawan aktif yang disetujui dapat melihat riwayat UMKM yang sama. Pengelola server tetap memiliki akses administratif ke database.'],['Kapan sebaiknya mengisi lagi?','Lakukan setelah kamu menjalankan perbaikan, misalnya bulan berikutnya, dengan acuan kondisi yang konsisten.'],['Mengapa hasil belum muncul?','Pastikan koneksi tersedia. Jika layanan sedang tidak aktif, jawaban tetap ada di tab formulir. Kirim ulang setelah layanan aktif; pengiriman ulang dengan identitas yang sama tidak membuat riwayat ganda.']].map(([q,a])=>`<details><summary>${q}</summary><p>${a}</p></details>`).join('')}</section>`;}
const assistantStoragePrefix='nadi-assistant-v1:';
const assistantConversations=new Map();
const assistantHistoryLimit=30;

function clearAssistantHistory(){
 assistantConversations.clear();
 try{
  for(const key of Object.keys(sessionStorage)){
   if(key.startsWith(assistantStoragePrefix))sessionStorage.removeItem(key);
  }
 }catch{}
}

function assistantPage(member){
 const examples=member
  ? ['Apa yang harus saya lakukan sebagai karyawan?','Apa yang perlu saya tulis dalam laporan kendala?','Bagaimana cara mencatat stok harian agar tidak selisih?']
  : ['Pesanan warung sering terlambat saat jam makan siang. Sebutkan tiga langkah yang bisa dicoba minggu ini dan satu cara mengukur hasilnya.','Apa itu Perbandingan UMKM?','Bagaimana cara mengatur jadwal pengingat?','Bagaimana membagi tugas tim saat pesanan ramai?'];
 return heading('','Asisten AI','Tanyakan cara menangani kendala, menyusun laporan, atau mengatur pekerjaan harian.',btn('Kembali ke ringkasan',member?'team/overview':'dashboard',true))
  + `<section class="panel assistant-panel" aria-label="Percakapan dengan Asisten AI">
  <div class="assistant-header"><div class="assistant-intro"><span class="icon-box">${icon('spark')}</span><div><h2>Asisten NadiUMKM</h2><p>Pilih pertanyaan contoh atau tulis pertanyaanmu sendiri.</p></div></div><button class="btn secondary assistant-clear" type="button" id="assistant-clear" hidden>Bersihkan chat</button></div>
  <details class="assistant-suggestions" open><summary>Contoh pertanyaan</summary><div class="assistant-examples">${examples.map(question=>`<button class="btn secondary" type="button" data-chat-example>${esc(question)}</button>`).join('')}</div></details>
  <div class="assistant-log" role="log" aria-label="Percakapan"></div>
  <form id="assistant-form"><label for="assistant-message">Pertanyaanmu</label>
    <textarea id="assistant-message" name="message" maxlength="1000" rows="2" required placeholder="Tulis pertanyaanmu di sini…"></textarea>
    <div class="assistant-actions"><p class="muted">Tekan <b>Enter</b> untuk kirim · <b>Shift + Enter</b> untuk baris baru.</p><button class="btn" type="submit">Kirim pertanyaan ${icon('arrow')}</button></div>
    <p class="assistant-status" role="status"></p><p class="assistant-error" role="alert" hidden></p>
  </form></section>`;
}

function bindAssistant(member){
 const accountKey=member?`employee:${member.id}`:`owner:${state.user.id}`;
 const storageKey=assistantStoragePrefix+accountKey;
 let conversation=assistantConversations.get(accountKey);
 if(!conversation){
  let turns=[];
  try{
   const saved=JSON.parse(sessionStorage.getItem(storageKey)??'[]');
   if(Array.isArray(saved))turns=saved.filter(turn=>typeof turn?.question==='string'&&typeof turn.reply==='string').slice(-assistantHistoryLimit);
  }catch{}
  conversation={turns,pending:'',draft:'',error:''};
  assistantConversations.set(accountKey,conversation);
 }
 const form=$('#assistant-form');
 const message=form.elements.message;
 const button=form.querySelector('button[type="submit"]');
 const clearBtn=$('#assistant-clear');
 const log=$('.assistant-log');
 const suggestions=$('.assistant-suggestions');
 const status=form.querySelector('.assistant-status');
 const errorBox=form.querySelector('.assistant-error');
 for(const example of document.querySelectorAll('[data-chat-example]')){
  example.addEventListener('click',()=>{
   if(button.disabled)return;
   conversation.draft=message.value=example.textContent;
   message.focus();
  });
 }
 message.addEventListener('input',()=>{conversation.draft=message.value;});
 message.addEventListener('keydown',event=>{
  if(event.key==='Enter'&&!event.shiftKey&&!event.isComposing){
   event.preventDefault();
   if(!button.disabled&&message.value.trim())form.requestSubmit();
  }
 });
 clearBtn?.addEventListener('click',()=>{
  if(conversation.pending||!conversation.turns.length)return;
  if(!confirm('Bersihkan riwayat percakapan di tab ini?'))return;
  conversation.turns=[];
  conversation.error='';
  try{sessionStorage.removeItem(storageKey);}catch{}
  suggestions.open=true;
  redraw();
  message.focus();
 });
 function append(author,text,truncated=false){
  const bubble=document.createElement('div');
  bubble.className=author==='Kamu'?'assistant-bubble user-bubble':'assistant-bubble';
  const label=document.createElement('strong');
  label.textContent=author;
  const body=document.createElement('p');
  body.textContent=truncated?text.replace(/(?:^|\r?\n)[ \t]*(?:\d+[.)]|[-*•])[ \t]*$/u,'').trimEnd():text;
  bubble.append(label,body);
  if(truncated){
   const note=document.createElement('small');
   note.textContent='Jawaban ini menampilkan bagian yang selesai.';
   bubble.append(note);
  }
  log.append(bubble);
  return bubble;
 }
 function appendTyping(){
  const bubble=document.createElement('div');
  bubble.className='assistant-bubble';
  const label=document.createElement('strong');
  label.textContent='Asisten NadiUMKM';
  const typing=document.createElement('div');
  typing.className='assistant-typing';
  typing.innerHTML='<span class="assistant-dots" aria-hidden="true"><i></i><i></i><i></i></span><span>Sedang menyusun jawaban…</span>';
  bubble.append(label,typing);
  log.append(bubble);
  return bubble;
 }
 function redraw(scrollToAnswer=false){
  if(!form.isConnected)return;
  log.replaceChildren();
  let lastAnswer;
  for(const {question,reply,truncated} of conversation.turns){
   append('Kamu',question);
   lastAnswer=append('Asisten NadiUMKM',reply,truncated);
  }
  if(conversation.pending){
   append('Kamu',conversation.pending);
   lastAnswer=appendTyping();
  }
  if(conversation.pending||conversation.turns.length)suggestions.open=false;
  if(clearBtn)clearBtn.hidden=Boolean(conversation.pending)||!conversation.turns.length;
  message.value=conversation.pending||conversation.draft;
  message.readOnly=button.disabled=Boolean(conversation.pending);
  status.textContent=conversation.pending?'Asisten sedang menyiapkan jawaban…':'';
  errorBox.textContent=conversation.error;
  errorBox.hidden=!conversation.error;
  if(scrollToAnswer||conversation.pending)lastAnswer?.scrollIntoView({block:'nearest'});
 }
 conversation.redraw=redraw;
 redraw();
 form.addEventListener('submit',async event=>{
  event.preventDefault();
  const question=message.value.trim();
  if(!question||conversation.pending)return;
  conversation.pending=question;
  conversation.draft=question;
  conversation.error='';
  redraw();
  let answered=false;
  try{
   const recent_questions=conversation.turns.slice(-3).map(turn=>turn.question);
   const answer=await api('team_chat',{message:question,recent_questions});
   if(assistantConversations.get(accountKey)!==conversation)return;
   conversation.turns.push({question,reply:answer.reply,truncated:answer.truncated===true});
   conversation.turns=conversation.turns.slice(-assistantHistoryLimit);
   conversation.draft='';
   try{sessionStorage.setItem(storageKey,JSON.stringify(conversation.turns));}catch{}
   answered=true;
  }catch(error){
   conversation.error=error.message;
  }finally{
   conversation.pending='';
   if(assistantConversations.get(accountKey)===conversation)conversation.redraw(answered);
  }
 });
}

async function render(){
 const version=++state.routeVersion;const route=(location.hash.slice(1)||'home').split('/');const page=route[0];
 syncHealthAlert('');
 state.assessmentMember=null;
 if(state.isAdmin && page!=='sus' && (page!=='team'||route[1]!=='admin')){location.hash='team/admin';return;}
 if(page==='sus'){await susPage(version);return;}
 if(page==='assistant'){
  const loading='<main class="boot" role="status">Memuat Asisten AI…</main>';
  if(!state.user)$('#app').innerHTML=loading;
  try{
   const access=await api('team_state');
   if(version!==state.routeVersion)return;
   if(access.admin){state.isAdmin=true;location.hash='team/admin';return;}
   if(access.owner&&!state.user){
    const session=await api('session');
    if(version!==state.routeVersion)return;
    state.user=session.user;
   }
   if(!access.member&&(!access.owner||!state.user)){location.hash='login';return;}
   if(access.member&&access.member.status!=='approved'){location.hash='team/overview';return;}
   $('#app').innerHTML=shell(assistantPage(access.member),'assistant',access.member);
   bindAssistant(access.member);
   window.scrollTo(0,0);
   $('#main').focus({preventScroll:true});
  }catch(error){
   if(version===state.routeVersion)$('#app').innerHTML=`<main id="main" class="boot"><p role="alert">${esc(error.message)}</p><a href="#home">Kembali ke beranda</a></main>`;
  }
  return;
 }
 if(page==='assessment-history'){
  try {
   const data=await api('assessment_history');
   if(version!==state.routeVersion)return;
   if(!data.member){location.hash=route[1]?'result/'+route[1]:'history';return;}
   state.rows=data.assessments;
   const content=route[1]?resultPage(route[1],data.member):heading('','Riwayat penilaian','Lihat evaluasi yang disimpan oleh pemilik dan tim usahamu.')+`<section class="panel">${state.rows.length?historyTable(state.rows,'assessment-history'):empty('Belum ada penilaian.','Hasil akan muncul setelah tim menyimpan penilaian pertama.',false)}</section>`;
   $('#app').innerHTML=shell(content,'assessment-history',data.member);
   window.scrollTo(0,0);
  } catch(error) {
   if(version===state.routeVersion)$('#app').innerHTML=`<main class="boot"><p role="alert">${esc(error.message)}</p><a href="#team/overview">Kembali ke ringkasan</a></main>`;
  }
  return;
 }
 if(page==='team'){
  const [,section,detail]=route;
  const loading='<p role="status">Memuat tim dan laporan…</p>';
  if(state.user)$('#app').innerHTML=shell(loading,'team');
  try{
   const data=await window.NadiTeam.load();
   if(version!==state.routeVersion)return;
   if(!data.owner&&!data.member&&!data.admin){state.isAdmin=false;location.hash=['members','admin'].includes(section)?'login':'login/karyawan';return;}
   if((data.owner||data.admin)&&!state.user){const session=await api('session');if(version!==state.routeVersion)return;state.user=session.user;}
   if(data.owner&&Array.isArray(data.members)&&Array.isArray(data.reports)){
    state.teamCounts={pending_members:data.members.filter(m=>m.status==='pending').length,new_reports:data.reports.filter(r=>r.status==='new').length};
   }
   if(data.member)state.user=null;
   state.isAdmin=Boolean(data.admin);
   if(state.isAdmin&&section!=='admin'){location.hash='team/admin';return;}
   if(section==='admin'&&!data.admin){location.hash=state.user?'team':'team/overview';notify('Panel ini memerlukan akun admin.');return;}
   const member=data.member;
   const active=state.isAdmin?'team/admin':member?'team/'+(section||'overview'):'team';
   const teamHeading=state.isAdmin?heading('PENGELOLAAN SITUS','Panel Admin','Kelola akun dan akses NadiUMKM.'):member?null:heading('OPERASIONAL USAHA','Tim dan laporan','Tinjau laporan, kelola anggota, dan atur jadwal.',btn('Kembali ke ringkasan','dashboard',true));
   $('#app').innerHTML=shell(`${teamHeading??''}<div class="team-workspace"><p id="team-alert" role="status" aria-live="polite"></p><div id="team-content">${loading}</div></div>`,active,member);
   const main=$('#main');
   window.scrollTo(0,0);
   await window.NadiTeam.mount(main,data,section,detail);
   if(version===state.routeVersion)main.focus({preventScroll:true});
  }catch(error){
   if(version!==state.routeVersion)return;
   const message=`<p class="notice error" role="alert">${esc(error.message)}</p>`;
   const target=$('#team-content');
   if(target)target.innerHTML=message;
   else $('#app').innerHTML=state.user?shell(message,'team'):`<main id="main" class="boot">${message}<a href="#login/karyawan">Masuk sebagai karyawan</a></main>`;
  }
  return;
 }
 if(page==='assessment'&&route[1]==='karyawan'){
  $('#app').innerHTML='<p class="boot" role="status">Memeriksa izin penilaian…</p>';
  const back='<a class="back-link" href="#team/overview">← Kembali ke ringkasan</a>';
  try{
   const {member}=await api('team_state');
   if(version!==state.routeVersion)return;
   if(!member){location.hash='login/karyawan';return;}
   if(member.status!=='approved'||Number(member.can_assess)!==1)throw new Error('Pemilik perlu memberi izin mengisi penilaian.');
   state.assessmentMember=member;
   loadDraft();
   $('#app').innerHTML=shell(`<div class="team-return">${back}</div>`+assessment(),'assessment/karyawan',member);
   window.scrollTo(0,0);
   loadHermesQuestion();
  }catch(error){if(version===state.routeVersion)$('#app').innerHTML=`<main id="main" class="boot"><p role="alert">${esc(error.message)}</p>${back}</main>`;}
  return;
 }
 if(page==='home'){$('#app').innerHTML=landing();window.scrollTo(0,0);return;}
 if(page==='login'||page==='register'||page==='forgot'){
  const employee=route[1]==='karyawan';
  const register=page==='register';
  if(!employee) state.employeeApplicationSent=false;
  let businesses=[], catalogError='';
  if(employee&&register&&!state.employeeApplicationSent){
   $('#app').innerHTML='<p class="boot" role="status">Memuat daftar UMKM…</p>';
   try{businesses=(await api('team_catalog')).businesses;if(!businesses.length)catalogError='Belum ada UMKM terdaftar. Minta pemilik mendaftarkan usahanya terlebih dahulu.';}
   catch(error){catalogError=error.message;}
  }
  if(version!==state.routeVersion)return;
  $('#app').innerHTML=auth(page,employee,businesses,catalogError);window.scrollTo(0,0);return;
 }
 if(!state.user){location.hash='login';return;}
 try {const data=await api('dashboard');if(version!==state.routeVersion)return;state.user=data.user;state.rows=data.assessments;state.teamCounts=data.team_counts||state.teamCounts;
 if(page==='assessment')loadDraft();const content=page==='dashboard'?dashboard():page==='assessment'?assessment():page==='history'?history():page==='profile'?profilePage():page==='guide'?guide():page==='result'?resultPage(route[1]):empty('Halaman tidak ditemukan.','Gunakan menu untuk kembali ke ruang usaha.',false);
 $('#app').innerHTML=shell(content,page);window.scrollTo(0,0);if(page==='assessment')loadHermesQuestion();
 }catch(e){if(version!==state.routeVersion)return;$('#app').innerHTML=shell(`<div class="notice error" role="alert">${esc(e.message)}</div><button class="btn" data-action="reload">Coba lagi</button>`,page);}
}
function wizardRender(){saveDraft();$('#main').innerHTML=assessment();loadHermesQuestion();$('#main').focus({preventScroll:true});window.scrollTo(0,0);}
function showFormError(el,message){const e=el.querySelector('.form-error');if(e){e.textContent=message;e.hidden=false;e.scrollIntoView({block:'nearest'});}else notify(message);}
function passwordRating(value){
 if(!value)return {level:0,label:'Belum diisi'};
 const valid=[...value].length>=7&&/[0-9]/.test(value)&&new TextEncoder().encode(value).length<=72;
 const simple=/^(?:[0-9]+|[a-z]+)$/i.test(value)||/(.)\1{3}/.test(value)||/^(?:password|qwerty|abcdef|admin|123456)/i.test(value);
 if(!valid||simple)return {level:1,label:'Lemah'};
 const kinds=[/[a-z]/,/[A-Z]/,/[0-9]/,/[^a-zA-Z0-9]/].filter(re=>re.test(value)).length;
 if([...value].length>=14&&kinds>=3)return {level:4,label:'Sangat kuat'};
 if([...value].length>=10&&kinds>=3||[...value].length>=14&&kinds>=2)return {level:3,label:'Kuat'};
 return {level:2,label:'Cukup'};
}
function updatePasswordFeedback(){
 const form=document.querySelector('#auth-form[data-mode="register"],#auth-form[data-mode="reset"]');if(!form)return;
 const input=form.elements.password,confirm=form.elements.password_confirm,value=input.value;
 const valid=[...value].length>=7&&/[0-9]/.test(value)&&new TextEncoder().encode(value).length<=72;
 input.setCustomValidity(value&&!valid?'Gunakan minimal 7 karakter, mengandung angka (0–9), maksimal 72 byte.':'');
 confirm.setCustomValidity(confirm.value&&confirm.value!==value?'Ulangi kata sandi yang sama.':'');
 input.setAttribute('aria-describedby','password-rule strength-label');
 confirm.setAttribute('aria-describedby','password-match');
 const rating=passwordRating(value);form.querySelector('.strength-row').dataset.strength=rating.level;
 form.querySelector('#strength-label').textContent=rating.label;
 const message=form.querySelector('#password-match');
 message.textContent=confirm.value?(confirm.value===value?'Kata sandi cocok.':'Kata sandi belum cocok.') : '';
 message.className='tiny '+(confirm.value===value?'match-ok':'match-error');
}
document.addEventListener('input',e=>{if(['password','password_confirm'].includes(e.target.name))updatePasswordFeedback();});
document.addEventListener('change',e=>{if(['password','password_confirm'].includes(e.target.name))updatePasswordFeedback();});
document.addEventListener('change',e=>{if(e.target.name==='score'){const f=factors[state.step];state.answers[f.key]=Number(e.target.value);state.requestId=newId();saveDraft();document.querySelectorAll('.answer').forEach(el=>el.classList.toggle('chosen',el.querySelector('input').checked));$('[data-action="next"]').disabled=false;const n=Object.keys(state.answers).length;$('.questionnaire progress').value=n;$('.questionnaire .tiny').textContent=n+' dari 6 terisi';}if(e.target.id==='history-filter'){state.filter=e.target.value;$('#main').innerHTML=history();}});
document.addEventListener('click',async e=>{
 if(e.target.closest('.sidebar .nav-item')){
  $('#sidebar')?.classList.remove('open');
  $('.menu-toggle')?.setAttribute('aria-expanded','false');
 }
 const skip=e.target.closest('.skip');if(skip){e.preventDefault();const main=$('#main');if(main){main.setAttribute('tabindex','-1');main.focus();main.scrollIntoView({block:'start'});}return;}
 const pass=e.target.closest('[data-password]');if(pass){const input=document.querySelector(`input[name="${pass.dataset.password}"]`);input.type=input.type==='password'?'text':'password';pass.textContent=input.type==='password'?'Lihat':'Sembunyikan';pass.setAttribute('aria-label',input.type==='password'?'Tampilkan kata sandi':'Sembunyikan kata sandi');return;}
 const scroll=e.target.closest('[data-scroll]');if(scroll&&(location.hash==='#home'||!location.hash)){e.preventDefault();document.getElementById(scroll.dataset.scroll)?.scrollIntoView({behavior:'smooth'});return;}
 const step=e.target.closest('[data-step]');if(step&&!state.busy){state.step=Number(step.dataset.step);wizardRender();return;}
 const el=e.target.closest('[data-action]');if(!el)return;const action=el.dataset.action;
 if(action==='send-registration-code'||action==='send-reset-code'){
  const isReset=action==='send-reset-code';
  const form=el.closest('form');
  const email=form.elements.email;
  const owner=form.elements.owner_id;
  if(state.busy||!email.reportValidity()||(!isReset&&owner&&!owner.reportValidity()))return;
  const submittedEmail=email.value.trim();
  const status=form.querySelector('[data-registration-status]');
  const code=form.elements.verification_code;
  state.busy=true;el.disabled=true;el.textContent='Mengirim kode…';
  form.querySelector('.form-error').hidden=true;
  try{
   await api(isReset?'password_reset_send_code':'registration_send_code',{email:submittedEmail,role:form.dataset.role,owner_id:owner?.value});
   status.textContent=isReset
    ? 'Jika '+submittedEmail+' terdaftar pada peran ini, kode 6 angka telah dikirim dan berlaku 10 menit.'
    : 'Kode dikirim ke '+submittedEmail+'. Berlaku 10 menit.';
   code.value='';
   code.focus();
  }catch(err){showFormError(form,err.message);}
  finally{state.busy=false;el.disabled=false;el.textContent='Kirim ulang kode';}
  return;
 }
 if(action==='menu'){const open=$('#sidebar').classList.toggle('open');el.setAttribute('aria-expanded',String(open));return;}
 if(action==='print'){window.print();return;}
 if(action==='reload'){render();return;}
 if(action==='previous'){state.step=Math.max(0,state.step-1);wizardRender();return;}
 if(action==='next'){if(!state.answers[factors[state.step].key])return;state.step++;wizardRender();return;}
 if(action==='logout'){try{const r=await api('logout',{});clearAssistantHistory();state.csrf=r.csrf;state.user=null;state.isAdmin=false;state.rows=[];state.answers={};location.hash=el.dataset.member==='true'?'login/karyawan':'login';}catch(err){notify(err.message);}return;}
 if(action==='submit-assessment'&&!state.busy){state.busy=true;el.disabled=true;el.textContent='Menghitung skor dan menyusun solusi…';document.querySelectorAll('[data-step],[data-action="previous"]').forEach(x=>x.disabled=true);
 const memberSubmission=Boolean(state.assessmentMember),savedDraftKey=draftKey();
 try{const r=await api('assess',{request_id:state.requestId,answers:state.answers,form_id:state.hermesForm});try{sessionStorage.removeItem(savedDraftKey);}catch{}state.answers={};const savedMsg=r.email_sent?'Penilaian disimpan & laporan hasil dikirim ke Gmail pemilik.':'Penilaian berhasil disimpan.';if(memberSubmission){location.hash='assessment-history/'+r.id;notify(savedMsg);return;}location.hash='result/'+r.id;notify(savedMsg);}
 catch(err){showFormError($('#main'),err.message);el.disabled=false;el.innerHTML='Coba kirim lagi '+icon('arrow');if(err.status===409&&!$('[data-hermes-restart]'))el.insertAdjacentHTML('beforebegin','<button type="button" class="btn secondary" data-hermes-restart>Mulai ulang</button>');}
 finally{state.busy=false;document.querySelectorAll('[data-step],[data-action="previous"]').forEach(x=>x.disabled=false);}
 }
});
document.addEventListener('submit',async e=>{
 const form=e.target;if(!['auth-form','profile-form'].includes(form.id))return;e.preventDefault();if(state.busy)return;
 if(form.dataset.mode==='register'||form.dataset.mode==='reset'){updatePasswordFeedback();if(!form.reportValidity())return;}
 const body=Object.fromEntries(new FormData(form));if(form.dataset.mode==='register')body.consent=form.elements.consent.checked;if(form.id==='profile-form')body.employees=Number(body.employees);
 const button=form.querySelector('button[type="submit"]'),old=button.innerHTML;button.disabled=true;button.textContent='Mohon tunggu…';state.busy=true;form.querySelector('.form-error').hidden=true;
 try{
  if(form.dataset.mode==='reset'){
   body.role=form.dataset.role;
   await api('password_reset_confirm',body);
   notify('Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
   location.hash=form.dataset.role==='employee'?'login/karyawan':'login';
   return;
  }
  if(form.dataset.role==='employee'){
   const res=await api('team_'+form.dataset.mode,body);
   if(form.dataset.mode==='login'){state.user=null;state.isAdmin=false;if(res.activated)notify('Kode undangan terverifikasi! Selamat bergabung di tim.');location.hash='team/overview';return;}
   state.employeeApplicationSent=true;
   await render();
   return;
  }
  const r=await api(form.id==='profile-form'?'profile':form.dataset.mode,body);state.user=r.user;
  if(form.id==='profile-form'){notify('Profil usaha diperbarui.');await render();}else{state.isAdmin=r.destination==='team/admin';location.hash=state.isAdmin?'team/admin':'dashboard';}
 }
 catch(err){
  showFormError(form,err.message);
  if(err.data?.invite_required){
   const box=form.querySelector('[data-invite-box]');
   box?.classList.add('is-required');
   form.elements.invite_code?.focus();
  }
  if(form.dataset.mode==='register')notify(err.message);
 }finally{state.busy=false;button.disabled=false;button.innerHTML=old;}
});
window.addEventListener('hashchange',render);
(async()=>{try{const r=await api('session');state.csrf=r.csrf;state.user=r.user;state.isAdmin=Boolean(r.is_admin);state.configured=r.configured;await render();}catch(e){$('#app').innerHTML=`<main id="main" class="boot"><span class="brand-mark">N.</span><h1>NadiUMKM</h1><p class="notice error">${esc(e.message)}</p><button class="btn" onclick="location.reload()">Muat ulang</button></main>`;}})();
