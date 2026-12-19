/**
 * JajanKu Bausasran — Utilitas UI Global
 * Menangani Dark/Light Mode, Skala Teks (A-/A/A+), Drawer Mobile, Modal, & Konfirmasi
 */
(function () {
  "use strict";

  const THEME_KEY = "bausasran_theme";
  const SCALE_KEY = "bausasran_scale";

  function applyTheme(theme) {
    const isDark = theme === "dark";
    document.documentElement.classList.toggle("dark", isDark);
    document.querySelectorAll("[data-theme-toggle]").forEach((btn) => {
      btn.setAttribute("aria-pressed", String(isDark));
      btn.setAttribute("aria-label", isDark ? "Aktifkan mode terang" : "Aktifkan mode gelap");
      const moon = btn.querySelector("[data-icon-moon]");
      const sun = btn.querySelector("[data-icon-sun]");
      if (moon) moon.hidden = isDark;
      if (sun) sun.hidden = !isDark;
    });
  }

  function applyScale(scale) {
    const allowed = ["100", "120", "140"];
    const val = allowed.includes(String(scale)) ? String(scale) : "100";
    document.documentElement.style.fontSize = (16 * Number(val)) / 100 + "px";
    document.querySelectorAll("[data-scale]").forEach((btn) => {
      btn.setAttribute("aria-pressed", String(btn.getAttribute("data-scale") === val));
    });
  }

  // Restore saved preferences on load
  try {
    applyTheme(localStorage.getItem(THEME_KEY) || "light");
    applyScale(localStorage.getItem(SCALE_KEY) || "100");
  } catch (e) {
    applyTheme("light");
    applyScale("100");
  }

  document.addEventListener("DOMContentLoaded", function () {
    // Re-sync icons and active buttons after DOM ready
    try {
      applyTheme(localStorage.getItem(THEME_KEY) || "light");
      applyScale(localStorage.getItem(SCALE_KEY) || "100");
    } catch (e) {}

    // Theme toggle
    document.querySelectorAll("[data-theme-toggle]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const next = document.documentElement.classList.contains("dark") ? "light" : "dark";
        applyTheme(next);
        try { localStorage.setItem(THEME_KEY, next); } catch (e) {}
      });
    });

    // Font scale buttons
    document.querySelectorAll("[data-scale]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const val = btn.getAttribute("data-scale");
        applyScale(val);
        try { localStorage.setItem(SCALE_KEY, val); } catch (e) {}
      });
    });

    // Mobile drawer menu
    const menuBtn = document.getElementById("menu-toggle");
    const mobileNav = document.getElementById("mobile-nav");
    if (menuBtn && mobileNav) {
      menuBtn.addEventListener("click", () => {
        const willOpen = mobileNav.hidden;
        mobileNav.hidden = !willOpen;
        menuBtn.setAttribute("aria-expanded", String(willOpen));
        menuBtn.setAttribute("aria-label", willOpen ? "Tutup menu navigasi" : "Buka menu navigasi");
      });
    }

    // Show/hide password
    document.querySelectorAll("[data-pw-toggle]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const targetId = btn.getAttribute("data-pw-toggle");
        const input = document.getElementById(targetId);
        if (!input) return;
        const show = input.type === "password";
        input.type = show ? "text" : "password";
        btn.setAttribute("aria-label", show ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
        const eyeOpen = btn.querySelector("[data-eye-open]");
        const eyeClosed = btn.querySelector("[data-eye-closed]");
        if (eyeOpen) eyeOpen.hidden = show;
        if (eyeClosed) eyeClosed.hidden = !show;
      });
    });

    // Close modal helpers
    document.querySelectorAll("[data-modal-close]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const id = btn.getAttribute("data-modal-close");
        const modal = document.getElementById(id);
        if (modal) modal.hidden = true;
      });
    });

    document.querySelectorAll(".modal-backdrop").forEach((backdrop) => {
      backdrop.addEventListener("click", (e) => {
        if (e.target === backdrop) backdrop.hidden = true;
      });
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") {
        document.querySelectorAll(".modal-backdrop:not([hidden])").forEach((m) => {
          m.hidden = true;
        });
      }
    });

    // Confirm delete / sensitive forms
    document.querySelectorAll("form[data-confirm]").forEach((form) => {
      form.addEventListener("submit", (e) => {
        const msg = form.getAttribute("data-confirm");
        if (msg && !window.confirm(msg)) {
          e.preventDefault();
        }
      });
    });

    // Image file live preview
    document.querySelectorAll("input[type='file'][data-preview]").forEach((input) => {
      input.addEventListener("change", () => {
        const target = document.getElementById(input.getAttribute("data-preview"));
        if (!target || !input.files || !input.files[0]) return;
        const file = input.files[0];
        if (file.size > 2 * 1024 * 1024) {
          alert("Ukuran file foto melebihi batas 2 MB. Pilih foto lain yang lebih kecil.");
          input.value = "";
          return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
          target.src = ev.target.result;
          target.hidden = false;
        };
        reader.readAsDataURL(file);
      });
    });
  });

  window.JajanKu = {
    openModal(id) {
      const m = document.getElementById(id);
      if (m) {
        m.hidden = false;
        const focusEl = m.querySelector("input:not([type='hidden']), button, select, textarea");
        if (focusEl) setTimeout(() => focusEl.focus(), 20);
      }
    },
    closeModal(id) {
      const m = document.getElementById(id);
      if (m) m.hidden = true;
    },
    fillDemo(email, password) {
      const e = document.getElementById("email-input");
      const p = document.getElementById("password-input");
      if (e) e.value = email;
      if (p) p.value = password;
    }
  };
})();
