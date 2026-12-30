"use strict";

(() => {
  const STORAGE_KEY = "nadi-theme";
  const SUN_PATH = "M12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10M12 1v2m0 18v2M4.22 4.22l1.42 1.42m12.72 12.72 1.42 1.42M1 12h2m18 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42";
  const MOON_PATH = "M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z";

  function themeIcon(isDark) {
    return `<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${isDark ? SUN_PATH : MOON_PATH}"/></svg>`;
  }

  function getTheme() {
    return document.documentElement.dataset.theme === "dark" ? "dark" : "light";
  }

  function syncThemeControls(theme) {
    const isDark = theme === "dark";
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute("content", isDark ? "#0d1512" : "#143c32");

    document.querySelectorAll("[data-theme-toggle]").forEach((btn) => {
      btn.setAttribute("aria-pressed", String(isDark));
      btn.setAttribute("aria-label", isDark ? "Ganti ke tema terang" : "Ganti ke tema gelap");
      btn.setAttribute("title", isDark ? "Ganti ke tema terang" : "Ganti ke tema gelap");
      const iconWrap = btn.querySelector(".theme-toggle-icon");
      const labelWrap = btn.querySelector(".theme-toggle-label");
      if (iconWrap) iconWrap.innerHTML = themeIcon(isDark);
      if (labelWrap) labelWrap.textContent = isDark ? "Mode terang" : "Mode gelap";
    });

    document.querySelectorAll("[data-set-theme]").forEach((card) => {
      const active = card.dataset.setTheme === theme;
      card.classList.toggle("is-active", active);
      card.setAttribute("aria-pressed", String(active));
    });
  }

  function applyTheme(nextTheme, persist = true) {
    const theme = nextTheme === "dark" ? "dark" : "light";
    document.documentElement.dataset.theme = theme;
    if (persist) {
      try {
        localStorage.setItem(STORAGE_KEY, theme);
      } catch {}
    }
    syncThemeControls(theme);
  }

  window.themeToggleMarkup = function (extraClass = "") {
    const isDark = getTheme() === "dark";
    const cls = ["theme-toggle", extraClass].filter(Boolean).join(" ");
    return `<button type="button" class="${cls}" data-theme-toggle aria-pressed="${isDark}" aria-label="${isDark ? "Ganti ke tema terang" : "Ganti ke tema gelap"}" title="${isDark ? "Ganti ke tema terang" : "Ganti ke tema gelap"}"><span class="theme-toggle-icon" aria-hidden="true">${themeIcon(isDark)}</span><span class="theme-toggle-label">${isDark ? "Mode terang" : "Mode gelap"}</span></button>`;
  };

  window.NadiTheme = { get: getTheme, set: applyTheme };

  // Sinkronkan tema awal dari penyimpanan browser (default: terang).
  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    applyTheme(saved === "dark" ? "dark" : "light", false);
  } catch {
    applyTheme("light", false);
  }

  document.addEventListener("click", (e) => {
    const toggle = e.target.closest("[data-theme-toggle]");
    if (toggle) {
      applyTheme(getTheme() === "dark" ? "light" : "dark", true);
      return;
    }
    const setter = e.target.closest("[data-set-theme]");
    if (setter) {
      applyTheme(setter.dataset.setTheme, true);
    }
  });
})();
