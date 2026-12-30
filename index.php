<?php header('Cache-Control: no-cache'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <meta
    name="description"
    content="NadiUMKM membantu pemilik dan karyawan mencatat kondisi usaha, menindaklanjuti kendala, dan memantau perkembangan lewat evaluasi berkala."
  >

  <meta name="theme-color" content="#143c32">
  <script>
    try {
      const t = localStorage.getItem('nadi-theme');
      if (t === 'dark' || t === 'light') document.documentElement.dataset.theme = t;
    } catch {}
  </script>

  <title>NadiUMKM — Pahami usaha, mulai perbaikan</title>

  <link rel="icon" href="assets/logo.svg" type="image/svg+xml">

  <link rel="stylesheet" href="assets/style.css?v=11">
  <link rel="stylesheet" href="assets/landing.css?v=1">

  <link rel="stylesheet" href="assets/team.css?v=10">
  <link rel="stylesheet" href="assets/assistant.css?v=3">
  <script src="assets/theme.js?v=1" defer></script>
  <script src="assets/team.js?v=16" defer></script>
  <link rel="stylesheet" href="assets/assessment-hermes.css?v=3">
  <script src="assets/assessment-hermes.js?v=6" defer></script>
  <script src="assets/app.js?v=26" defer></script>
  <script src="assets/landing.js?v=7" defer></script>
  <script src="assets/assessment-copy.js?v=2" defer></script>
  <link rel="stylesheet" href="assets/dashboard-trend.css?v=1">
  <script src="assets/dashboard-trend.js?v=1" defer></script>
  <link rel="stylesheet" href="assets/benchmark.css?v=4">
  <script src="assets/benchmark.js?v=4" defer></script>
  <link rel="stylesheet" href="assets/history-enhancement.css?v=1">
  <script src="assets/history-enhancement.js?v=1" defer></script>
  <link rel="stylesheet" href="assets/profile-enhancement.css?v=2">
  <script src="assets/profile-enhancement.js?v=2" defer></script>
  <link rel="stylesheet" href="assets/guide-enhancement.css?v=1">
  <script src="assets/guide-enhancement.js?v=3" defer></script>
  <script src="assets/sus.js?v=3" defer></script>
  <link rel="stylesheet" href="assets/theme.css?v=1">
  <link rel="stylesheet" href="assets/health-themes.css?v=1">
</head>

<body>
  <a class="skip" href="#main">Lewati ke isi utama</a>

  <div id="app">
    <main id="main" class="boot">
      <span class="brand-mark">N.</span>
      <p>Menyiapkan ruang usahamu…</p>
    </main>
  </div>

  <div id="toast" role="status" aria-live="polite" hidden></div>

  <noscript>
    <p class="notice">
      Aktifkan JavaScript untuk menggunakan NadiUMKM.
    </p>
  </noscript>
</body>
</html>
