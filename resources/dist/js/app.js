/* ==========================================================================
   Gamino Panel - Core Shell, RTL/LTR Engine, Theme Manager & UI Utilities
   ========================================================================== */

(function (window, document) {
  "use strict";

  const PREFS_KEY = "gamino_admin_prefs_v1";
  const AUTH_KEY = "gamino_admin_auth_v1";

  const THEME_CONFIG = window.GAMINO_THEME_CONFIG || {};

  const FALLBACK_ACCENT_PRESETS = [
    { key: "indigo",  hex: "#4f46e5", fa: "نیلی (پیش‌فرض)", en: "Indigo" },
    { key: "royal",   hex: "#2563eb", fa: "آبی سلطنتی",     en: "Royal Blue" },
    { key: "cobalt",  hex: "#1d4ed8", fa: "آبی کبالت",      en: "Cobalt" },
    { key: "sky",     hex: "#0284c7", fa: "آبی آسمانی",     en: "Sky" },
    { key: "cyan",    hex: "#0891b2", fa: "فیروزه‌ای روشن", en: "Cyan" },
    { key: "ocean",   hex: "#0e7490", fa: "اقیانوسی",       en: "Ocean" },
    { key: "teal",    hex: "#0d9488", fa: "سبز آبی",        en: "Teal" },
    { key: "emerald", hex: "#059669", fa: "زمردی",          en: "Emerald" },
    { key: "green",   hex: "#16a34a", fa: "سبز کلاسیک",     en: "Green" },
    { key: "forest",  hex: "#15803d", fa: "سبز جنگلی",      en: "Forest" },
    { key: "lime",    hex: "#65a30d", fa: "سبز لیمویی",     en: "Lime" },
    { key: "olive",   hex: "#4d7c0f", fa: "زیتونی",         en: "Olive" },
    { key: "amber",   hex: "#d97706", fa: "کهربایی",        en: "Amber" },
    { key: "gold",    hex: "#b45309", fa: "طلایی تیره",     en: "Gold" },
    { key: "orange",  hex: "#ea580c", fa: "نارنجی",         en: "Orange" },
    { key: "coral",   hex: "#e0523c", fa: "مرجانی",         en: "Coral" },
    { key: "red",     hex: "#dc2626", fa: "قرمز",           en: "Red" },
    { key: "crimson", hex: "#b91c1c", fa: "زرشکی",          en: "Crimson" },
    { key: "rose",    hex: "#e11d48", fa: "رز",             en: "Rose" },
    { key: "pink",    hex: "#db2777", fa: "صورتی",          en: "Pink" },
    { key: "fuchsia", hex: "#c026d3", fa: "ارغوانی",        en: "Fuchsia" },
    { key: "purple",  hex: "#9333ea", fa: "بنفش",           en: "Purple" },
    { key: "violet",  hex: "#7c3aed", fa: "بنفش یاسی",      en: "Violet" },
    { key: "slate",   hex: "#334155", fa: "گرافیتی",        en: "Slate" }
  ];

  const ACCENT_PRESETS = Array.isArray(THEME_CONFIG.accents)
    ? THEME_CONFIG.accents
    : FALLBACK_ACCENT_PRESETS;

  const ALLOW_ACCENT_SWITCH = THEME_CONFIG.allowAccentSwitch !== false;
  const DEFAULT_THEME_MODE = THEME_CONFIG.defaultTheme === "dark" ? "dark" : "light";
  const DEFAULT_ACCENT = typeof THEME_CONFIG.defaultAccent === "string" && THEME_CONFIG.defaultAccent !== ""
    ? THEME_CONFIG.defaultAccent
    : "indigo";

  const VALID_ACCENTS = ACCENT_PRESETS.map((p) => p.key);

  const DEFAULT_PREFS = {
    dir: "rtl",
    lang: "fa",
    theme: DEFAULT_THEME_MODE,
    accent: DEFAULT_ACCENT,
    sidebarCollapsed: false
  };

  /* Bilingual Dictionary for Shell & Shared UI */
  const I18N = {
    fa: {
      "brand.name": "پنل گامینو",
      "brand.sub": "پنل مدیریت سازمانی",
      "nav.section.main": "منوی اصلی",
      "nav.dashboard": "داشبورد مدیریتی",
      "nav.userManagement": "مدیریت کاربران",
      "nav.users": "لیست کاربران",
      "nav.userCreate": "افزودن کاربر",
      "nav.roles": "نقش‌ها و دسترسی‌ها",
      "nav.roleCreate": "تعریف نقش جدید",
      "nav.section.uikit": "کامپوننت‌های پایه",
      "nav.forms": "فرم‌ها، سلکت و آپلودر",
      "nav.dataDisplay": "نمایش اطلاعات و جداول",
      "nav.uiElements": "المان‌های تعاملی و مودال",
      "topbar.search": "جستجو در صفحات، کاربران، نقش‌ها...",
      "topbar.dirToggle": "چپ‌چین (LTR)",
      "topbar.notifications": "اعلان‌های سیستم",
      "topbar.markAllRead": "خوانده شدن همه",
      "topbar.customizer": "تنظیمات ظاهر و جهت",
      "user.adminName": "امیرحسین رادمنش",
      "user.adminRole": "مدیر ارشد سیستم",
      "user.profile": "پروفایل کاربری من",
      "user.roles": "مدیریت سطوح دسترسی",
      "user.resetDemo": "بازنشانی داده‌های نمونه",
      "user.logout": "خروج از حساب",
      "customizer.title": "شخصی‌سازی قالب و چیدمان",
      "customizer.subtitle": "تغییر آنی راست‌چین/چپ‌چین، پوسته و رنگ سازمانی",
      "customizer.dirLabel": "جهت چیدمان صفحه (Direction)",
      "customizer.rtl": "راست‌چین (RTL)",
      "customizer.ltr": "چپ‌چین (LTR)",
      "customizer.langLabel": "زبان رابط کاربری (Language)",
      "customizer.themeLabel": "حالت نمایش (Color Mode)",
      "customizer.light": "روشن (Light)",
      "customizer.dark": "تیره (Dark)",
      "customizer.accentLabel": "رنگ اصلی برند (Primary Accent)",
      "customizer.sidebarLabel": "وضعیت سایدبار دسکتاپ",
      "customizer.sidebarExpanded": "حالت کامل",
      "customizer.sidebarCompact": "حالت فشرده",
      "customizer.resetBtn": "بازگردانی به تنظیمات پیش‌فرض",
      "footer.copy": "طراحی شده با Bootstrap 5.3 — معماری استاندارد دوجهته (RTL / LTR)",
      "footer.version": "نسخه ۲.۴.۰",
      "search.placeholder": "نام صفحه، نام کاربر، ایمیل یا نقش را تایپ کنید...",
      "search.quickLinks": "دسترسی سریع به صفحات",
      "status.active": "فعال",
      "status.inactive": "غیرفعال",
      "status.pending": "در انتظار تایید",
      "status.suspended": "مسدود شده"
    },
    en: {
      "brand.name": "Gamino Panel",
      "brand.sub": "Enterprise Control Panel",
      "nav.section.main": "Main Menu",
      "nav.dashboard": "Dashboard",
      "nav.userManagement": "User Management",
      "nav.users": "Users List",
      "nav.userCreate": "Create User",
      "nav.roles": "Roles & Permissions",
      "nav.roleCreate": "Create Role",
      "nav.section.uikit": "UI Components",
      "nav.forms": "Forms, Selects & Upload",
      "nav.dataDisplay": "Data & Tables",
      "nav.uiElements": "Interactive UI & Modals",
      "topbar.search": "Search pages, users, roles...",
      "topbar.dirToggle": "راست‌چین (RTL)",
      "topbar.notifications": "Notifications",
      "topbar.markAllRead": "Mark all read",
      "topbar.customizer": "Theme & RTL/LTR Settings",
      "user.adminName": "Amirhossein Radmanesh",
      "user.adminRole": "Super Administrator",
      "user.profile": "My Profile",
      "user.roles": "Manage Permissions",
      "user.resetDemo": "Reset Demo Data",
      "user.logout": "Sign Out",
      "customizer.title": "Theme & Layout Customizer",
      "customizer.subtitle": "Live switch between RTL/LTR, Dark Mode & Brand Accents",
      "customizer.dirLabel": "Layout Direction",
      "customizer.rtl": "Right-to-Left (RTL)",
      "customizer.ltr": "Left-to-Right (LTR)",
      "customizer.langLabel": "Interface Language",
      "customizer.themeLabel": "Color Mode",
      "customizer.light": "Light Mode",
      "customizer.dark": "Dark Mode",
      "customizer.accentLabel": "Brand Accent Color",
      "customizer.sidebarLabel": "Desktop Sidebar",
      "customizer.sidebarExpanded": "Expanded",
      "customizer.sidebarCompact": "Compact Rail",
      "customizer.resetBtn": "Reset Theme Defaults",
      "footer.copy": "Built with Bootstrap 5.3 — Native Bidirectional (RTL / LTR) Architecture",
      "footer.version": "v2.4.0",
      "search.placeholder": "Type a page name, user, email, or role...",
      "search.quickLinks": "Quick Navigation",
      "status.active": "Active",
      "status.inactive": "Inactive",
      "status.pending": "Pending",
      "status.suspended": "Suspended"
    }
  };

  function getPrefs() {
    try {
      const saved = JSON.parse(localStorage.getItem(PREFS_KEY) || "{}");
      return { ...DEFAULT_PREFS, ...saved };
    } catch (e) {
      return { ...DEFAULT_PREFS };
    }
  }

  function savePrefs(next) {
    const merged = { ...getPrefs(), ...next };
    try {
      localStorage.setItem(PREFS_KEY, JSON.stringify(merged));
    } catch (e) {
      // ignore storage errors
    }
    return merged;
  }

  const GaminoApp = {
    prefs: getPrefs(),

    t(key, fallback) {
      const lang = this.prefs.lang || "fa";
      return (I18N[lang] && I18N[lang][key]) || fallback || key;
    },

    isRTL() {
      return this.prefs.dir === "rtl";
    },

    isFa() {
      return document.documentElement.getAttribute("lang") !== "en";
    },

    toLocaleDigits(val) {
      const str = String(val ?? "");
      if (!this.isFa()) return str;
      const faDigits = ["۰", "۱", "۲", "۳", "۴", "۵", "۶", "۷", "۸", "۹"];
      return str.replace(/\d/g, (d) => faDigits[Number(d)]);
    },

    applyDirection(dir, syncLang) {
      const nextDir = dir === "ltr" ? "ltr" : "rtl";
      const nextLang = syncLang ? (nextDir === "rtl" ? "fa" : "en") : this.prefs.lang;
      this.prefs = savePrefs({ dir: nextDir, lang: nextLang });

      const html = document.documentElement;
      html.setAttribute("dir", nextDir);
      html.setAttribute("lang", nextLang);

      /* Toggle Bootstrap RTL vs LTR Stylesheet with Zero Flicker */
      const rtlLink = document.getElementById("bs-css-rtl");
      const ltrLink = document.getElementById("bs-css-ltr");
      if (rtlLink && ltrLink) {
        if (nextDir === "rtl") {
          rtlLink.removeAttribute("disabled");
          ltrLink.setAttribute("disabled", "disabled");
        } else {
          ltrLink.removeAttribute("disabled");
          rtlLink.setAttribute("disabled", "disabled");
        }
      }

      /* Update Offcanvas Position Class for Customizer so it always opens from inline-end */
      const customizerEl = document.getElementById("themeCustomizer");
      if (customizerEl) {
        customizerEl.classList.remove("offcanvas-start", "offcanvas-end");
        /* Bootstrap RTL maps offcanvas-end to left edge and LTR maps offcanvas-end to right edge (both inline-end!) */
        customizerEl.classList.add("offcanvas-end");
      }

      this.applyTranslations();
      this.syncCustomizerUI();
      window.dispatchEvent(new CustomEvent("gamino:dirchange", { detail: this.prefs }));
    },

    applyLanguage(lang) {
      const nextLang = lang === "en" ? "en" : "fa";
      this.prefs = savePrefs({ lang: nextLang });
      document.documentElement.setAttribute("lang", nextLang);
      this.applyTranslations();
      this.syncCustomizerUI();
      window.dispatchEvent(new CustomEvent("gamino:dirchange", { detail: this.prefs }));
    },

    applyTheme(theme) {
      const nextTheme = theme === "dark" ? "dark" : "light";
      this.prefs = savePrefs({ theme: nextTheme });
      document.documentElement.setAttribute("data-bs-theme", nextTheme);
      this.syncCustomizerUI();
      window.dispatchEvent(new CustomEvent("gamino:themechange", { detail: this.prefs }));
    },

    renderAccentSwatches() {
      const customizer = document.getElementById("themeCustomizer");
      if (!customizer || !ALLOW_ACCENT_SWITCH) return;
      const container = customizer.querySelector("[data-accent-container]")
        || customizer.querySelector("[data-set-accent]")?.parentElement;
      if (!container) return;
      container.className = "accent-swatch-grid pt-1";
      const isFa = this.isFa();
      container.innerHTML = ACCENT_PRESETS.map((preset) => {
        const label = isFa ? preset.fa : preset.en;
        return `<button type="button" class="accent-swatch" data-set-accent="${preset.key}" title="${label}" aria-label="${label}" style="background:${preset.hex}; color:${preset.hex};"><i class="bi bi-check-lg accent-swatch-check"></i></button>`;
      }).join("");
    },

    applyAccent(accent) {
      const nextAccent = (ALLOW_ACCENT_SWITCH && VALID_ACCENTS.includes(accent))
        ? accent
        : DEFAULT_ACCENT;
      this.prefs = savePrefs({ accent: nextAccent });
      document.documentElement.setAttribute("data-accent", nextAccent);
      this.syncCustomizerUI();
      window.dispatchEvent(new CustomEvent("gamino:themechange", { detail: this.prefs }));
    },

    setSidebarCollapsed(collapsed) {
      const flag = Boolean(collapsed);
      this.prefs = savePrefs({ sidebarCollapsed: flag });
      if (document.body) {
        document.body.classList.toggle("sidebar-collapsed", flag);
      }
      this.syncCustomizerUI();
    },

    applyTranslations() {
      // Localization is handled server-side via Laravel translation files and SetLocale middleware.
    },

    syncCustomizerUI() {
      /* Theme icon in topbar */
      const themeIcon = document.getElementById("topbarThemeIcon");
      if (themeIcon) {
        themeIcon.className = this.prefs.theme === "dark" ? "bi bi-sun" : "bi bi-moon-stars";
      }

      /* Customizer Active Buttons */
      document.querySelectorAll("[data-set-dir]").forEach((btn) => {
        btn.classList.toggle("active", btn.getAttribute("data-set-dir") === this.prefs.dir);
        btn.classList.toggle("btn-primary", btn.getAttribute("data-set-dir") === this.prefs.dir);
        btn.classList.toggle("btn-light-subtle-border", btn.getAttribute("data-set-dir") !== this.prefs.dir);
      });

      document.querySelectorAll("[data-set-lang]").forEach((btn) => {
        const active = btn.getAttribute("data-set-lang") === this.prefs.lang;
        btn.classList.toggle("btn-primary", active);
        btn.classList.toggle("btn-light-subtle-border", !active);
      });

      document.querySelectorAll("[data-set-theme]").forEach((btn) => {
        const active = btn.getAttribute("data-set-theme") === this.prefs.theme;
        btn.classList.toggle("btn-primary", active);
        btn.classList.toggle("btn-light-subtle-border", !active);
      });

      document.querySelectorAll("[data-set-sidebar]").forEach((btn) => {
        const isCompact = btn.getAttribute("data-set-sidebar") === "compact";
        const active = isCompact === Boolean(this.prefs.sidebarCollapsed);
        btn.classList.toggle("btn-primary", active);
        btn.classList.toggle("btn-light-subtle-border", !active);
      });

      const isFa = this.isFa();
      document.querySelectorAll("[data-set-accent]").forEach((btn) => {
        const key = btn.getAttribute("data-set-accent");
        btn.classList.toggle("active", key === this.prefs.accent);
        const preset = ACCENT_PRESETS.find((p) => p.key === key);
        if (preset) {
          const label = isFa ? preset.fa : preset.en;
          btn.setAttribute("title", label);
          btn.setAttribute("aria-label", label);
        }
      });

      /* Dynamic Sidebar Counters */
      if (window.GaminoStore) {
        const usersCountEl = document.getElementById("navUsersCount");
        const rolesCountEl = document.getElementById("navRolesCount");
        if (usersCountEl) {
          usersCountEl.textContent = this.toLocaleDigits(window.GaminoStore.getUsers().length);
        }
        if (rolesCountEl) {
          rolesCountEl.textContent = this.toLocaleDigits(window.GaminoStore.getRoles().length);
        }
      }
    },

    toast(message, variant = "success", duration = 4200) {
      if (!message) return;
      const normalized = variant === "error" ? "danger" : (["success", "danger", "warning", "info"].includes(variant) ? variant : "success");

      let container = document.getElementById("gaminoToastContainer");
      if (!container) {
        container = document.createElement("div");
        container.id = "gaminoToastContainer";
        container.className = "gamino-toastr-container";
        document.body.appendChild(container);
      }

      const icons = {
        success: "bi-check-circle-fill",
        danger: "bi-x-circle-fill",
        warning: "bi-exclamation-triangle-fill",
        info: "bi-info-circle-fill"
      };

      const toastEl = document.createElement("div");
      toastEl.className = `gamino-toastr-item gamino-toastr-${normalized}`;
      toastEl.setAttribute("role", "status");
      toastEl.setAttribute("aria-live", "polite");

      const content = document.createElement("div");
      content.className = "gamino-toastr-content";

      const iconWrap = document.createElement("span");
      iconWrap.className = "gamino-toastr-icon";
      iconWrap.innerHTML = `<i class="bi ${icons[normalized]}"></i>`;

      const textEl = document.createElement("div");
      textEl.className = "gamino-toastr-message";
      textEl.textContent = String(message);

      const closeBtn = document.createElement("button");
      closeBtn.type = "button";
      closeBtn.className = "gamino-toastr-close";
      closeBtn.setAttribute("aria-label", "Close");
      closeBtn.innerHTML = '<i class="bi bi-x-lg"></i>';

      const progressBar = document.createElement("div");
      progressBar.className = "gamino-toastr-progress";
      progressBar.style.animationDuration = `${duration}ms`;

      content.appendChild(iconWrap);
      content.appendChild(textEl);
      content.appendChild(closeBtn);
      toastEl.appendChild(content);
      toastEl.appendChild(progressBar);

      let remaining = duration;
      let startedAt = Date.now();
      let timerId = null;

      const dismiss = () => {
        if (toastEl.dataset.dismissed === "true") return;
        toastEl.dataset.dismissed = "true";
        if (timerId) clearTimeout(timerId);
        toastEl.classList.add("is-leaving");
        setTimeout(() => toastEl.remove(), 240);
      };

      const startTimer = () => {
        startedAt = Date.now();
        timerId = setTimeout(dismiss, remaining);
        progressBar.style.animationPlayState = "running";
      };

      toastEl.addEventListener("mouseenter", () => {
        if (timerId) clearTimeout(timerId);
        remaining = Math.max(300, remaining - (Date.now() - startedAt));
        progressBar.style.animationPlayState = "paused";
      });

      toastEl.addEventListener("mouseleave", startTimer);
      closeBtn.addEventListener("click", dismiss);

      container.appendChild(toastEl);
      requestAnimationFrame(() => toastEl.classList.add("is-visible"));
      startTimer();
    },

    /* Reusable SweetAlert2 Delete Confirmation (Laravel Form & JS Callback Ready) */
    confirmDelete({ title, text, confirmText, cancelText, onConfirm }) {
      const isFa = this.isFa();
      if (window.Swal) {
        window.Swal.fire({
          icon: "warning",
          title: title || (isFa ? "آیا از حذف مطمئن هستید؟" : "Are you sure?"),
          html: text || (isFa ? "این عملیات قابل بازگردانی نخواهد بود." : "This action cannot be undone."),
          showCancelButton: true,
          confirmButtonText: confirmText || (isFa ? "بله، حذف شود" : "Yes, delete it"),
          cancelButtonText: cancelText || (isFa ? "انصراف" : "Cancel"),
          buttonsStyling: false,
          customClass: {
            confirmButton: "btn btn-danger px-4",
            cancelButton: "btn btn-light-subtle-border px-4"
          }
        }).then((result) => {
          if (result.isConfirmed && typeof onConfirm === "function") {
            onConfirm();
          }
        });
      } else if (window.confirm(title || "Delete?")) {
        if (typeof onConfirm === "function") onConfirm();
      }
    },

    alertSwal({ icon = "info", title, text }) {
      const isFa = this.isFa();
      if (window.Swal) {
        window.Swal.fire({
          icon,
          title,
          text,
          confirmButtonText: isFa ? "متوجه شدم" : "OK",
          buttonsStyling: false,
          customClass: { confirmButton: "btn btn-primary px-4" }
        });
      } else {
        this.toast(text || title, icon === "error" ? "danger" : icon);
      }
    },

    initCommandSearch() {
      const searchInput = document.getElementById("globalSearchInput");
      const resultsBox = document.getElementById("globalSearchResults");
      const searchModalEl = document.getElementById("searchModal");
      if (!searchInput || !resultsBox || !searchModalEl) return;

      const pages = [
        { url: "index.html", icon: "bi-grid-1x2", fa: "داشبورد مدیریتی", en: "Admin Dashboard" },
        { url: "users.html", icon: "bi-people", fa: "لیست کاربران", en: "Users List" },
        { url: "user-form.html", icon: "bi-person-plus", fa: "افزودن کاربر جدید", en: "Create New User" },
        { url: "roles.html", icon: "bi-shield-lock", fa: "لیست نقش‌ها و دسترسی‌ها", en: "Roles & Permissions" },
        { url: "role-form.html", icon: "bi-shield-plus", fa: "افزودن نقش جدید", en: "Create New Role" },
        { url: "login.html", icon: "bi-box-arrow-in-left", fa: "صفحه ورود (لاگین)", en: "Login Page" }
      ];

      const renderResults = (q) => {
        const query = (q || "").trim().toLowerCase();
        const isEn = this.isFa() === false;
        let html = "";

        const matchedPages = pages.filter(
          (p) => !query || p.fa.includes(query) || p.en.toLowerCase().includes(query)
        );

        if (matchedPages.length) {
          html += `<div class="text-muted small fw-bold px-2 py-1">${isEn ? "Pages" : "صفحات پنل"}</div>`;
          matchedPages.slice(0, 6).forEach((p) => {
            html += `
              <a href="${p.url}" class="d-flex align-items-center justify-content-between p-2 rounded-3 text-decoration-none text-body sidebar-link">
                <span class="d-flex align-items-center gap-2">
                  <span class="avatar avatar-xs tone-primary rounded-2"><i class="bi ${p.icon}"></i></span>
                  <span>${isEn ? p.en : p.fa}</span>
                </span>
                <i class="bi bi-arrow-left-short fs-5 text-muted rtl-flip"></i>
              </a>`;
          });
        }

        if (query && window.GaminoStore) {
          const matchedUsers = window.GaminoStore.getUsers().filter((u) => {
            const hay = `${u.firstNameFa} ${u.lastNameFa} ${u.firstNameEn} ${u.lastNameEn} ${u.email} ${u.username}`.toLowerCase();
            return hay.includes(query);
          });

          if (matchedUsers.length) {
            html += `<div class="text-muted small fw-bold px-2 pt-3 pb-1">${isEn ? "Users" : "کاربران"}</div>`;
            matchedUsers.slice(0, 4).forEach((u) => {
              const name = window.GaminoStore.getFullName(u, this.prefs.lang);
              html += `
                <a href="user-detail.html?id=${u.id}" class="d-flex align-items-center justify-content-between p-2 rounded-3 text-decoration-none text-body sidebar-link">
                  <span class="d-flex align-items-center gap-2">
                    <span class="avatar avatar-xs tone-${u.avatarTone}">${window.GaminoStore.getInitials(u, this.prefs.lang)}</span>
                    <span>${name} <small class="text-muted ms-1">(${u.email})</small></span>
                  </span>
                  <span class="badge-soft tone-neutral">${isEn ? "Profile" : "مشاهده"}</span>
                </a>`;
            });
          }
        }

        if (!html) {
          html = `<div class="text-center text-muted py-4">${isEn ? "No matching results found." : "موردی مطابق با جستجوی شما یافت نشد."}</div>`;
        }
        resultsBox.innerHTML = html;
      };

      searchInput.addEventListener("input", (e) => renderResults(e.target.value));
      searchModalEl.addEventListener("shown.bs.modal", () => {
        renderResults(searchInput.value);
        searchInput.focus();
      });

      /* Keyboard Shortcut Ctrl+K / Cmd+K */
      document.addEventListener("keydown", (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
          e.preventDefault();
          if (window.bootstrap) {
            const modal = window.bootstrap.Modal.getOrCreateInstance(searchModalEl);
            modal.show();
          }
        }
      });
    },

    initShellEvents() {
      /* Sidebar Toggle (Desktop Collapse / Mobile Drawer) */
      const toggleBtn = document.getElementById("sidebarToggleBtn");
      const closeMobileBtn = document.getElementById("sidebarCloseMobileBtn");
      const backdrop = document.getElementById("sidebarBackdrop");

      if (toggleBtn) {
        toggleBtn.addEventListener("click", () => {
          if (window.innerWidth >= 992) {
            this.setSidebarCollapsed(!this.prefs.sidebarCollapsed);
          } else {
            document.body.classList.toggle("sidebar-mobile-open");
          }
        });
      }

      const closeMobile = () => document.body.classList.remove("sidebar-mobile-open");
      if (closeMobileBtn) closeMobileBtn.addEventListener("click", closeMobile);
      if (backdrop) backdrop.addEventListener("click", closeMobile);

      /* Expand sidebar automatically if user clicks a parent submenu item while collapsed on desktop */
      document.querySelectorAll('.admin-sidebar [data-bs-toggle="collapse"]').forEach((trigger) => {
        trigger.addEventListener("click", () => {
          if (window.innerWidth >= 992 && this.prefs.sidebarCollapsed) {
            this.setSidebarCollapsed(false);
          }
        });
      });

      /* Quick Topbar Theme Toggle */
      const quickThemeBtn = document.getElementById("topbarThemeToggle");
      if (quickThemeBtn) {
        quickThemeBtn.addEventListener("click", () => {
          this.applyTheme(this.prefs.theme === "dark" ? "light" : "dark");
        });
      }

      /* Customizer Controls */
      document.querySelectorAll("[data-set-theme]").forEach((btn) => {
        btn.addEventListener("click", () => {
          this.applyTheme(btn.getAttribute("data-set-theme"));
        });
      });

      document.querySelectorAll("[data-set-accent]").forEach((btn) => {
        btn.addEventListener("click", () => {
          this.applyAccent(btn.getAttribute("data-set-accent"));
        });
      });

      document.querySelectorAll("[data-set-sidebar]").forEach((btn) => {
        btn.addEventListener("click", () => {
          this.setSidebarCollapsed(btn.getAttribute("data-set-sidebar") === "compact");
        });
      });

      const resetThemeBtn = document.getElementById("resetThemePrefsBtn");
      if (resetThemeBtn) {
        resetThemeBtn.addEventListener("click", () => {
          localStorage.removeItem(PREFS_KEY);
          this.prefs = { ...DEFAULT_PREFS };
          this.applyTheme(DEFAULT_THEME_MODE);
          this.applyAccent(DEFAULT_ACCENT);
          this.setSidebarCollapsed(false);
          this.toast(this.isFa() ? "تنظیمات قالب به حالت پیش‌فرض بازگردانی شد." : "Theme preferences reset to default.", "info");
        });
      }

      document.querySelectorAll(".js-reset-demo-data").forEach((btn) => {
        btn.addEventListener("click", (e) => {
          e.preventDefault();
          if (window.GaminoStore) {
            window.GaminoStore.resetDemoData();
            this.syncCustomizerUI();
            window.dispatchEvent(new CustomEvent("gamino:datachange"));
            this.toast(
              this.isFa()
                ? "داده‌های نمونه کاربران و نقش‌ها بازنشانی شد."
                : "Demo users and roles have been reset.",
              "success"
            );
          }
        });
      });

      /* Bootstrap Tooltips */
      if (window.bootstrap && window.bootstrap.Tooltip) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
          new window.bootstrap.Tooltip(el);
        });
      }

      /* Logout Action Trigger ([data-action="logout"]) */
      document.querySelectorAll('[data-action="logout"]').forEach((btn) => {
        if (btn._logoutBound) return;
        btn._logoutBound = true;
        btn.addEventListener("click", (e) => {
          e.preventDefault();
          const form = btn.closest("form[data-confirm-logout]");
          this.logout({ form });
        });
      });
    },

    getAuthSession() {
      try {
        const raw = localStorage.getItem(AUTH_KEY);
        if (!raw) return { loggedIn: true, email: "info@gaminoit.ir" };
        return JSON.parse(raw);
      } catch (e) {
        return { loggedIn: true, email: "info@gaminoit.ir" };
      }
    },

    setAuthSession(session) {
      try {
        localStorage.setItem(AUTH_KEY, JSON.stringify(session));
      } catch (e) {}
    },

    logout({ form } = {}) {
      const isFa = this.isFa();
      const performLogout = () => {
        this.setAuthSession({ loggedIn: false, loggedOutAt: new Date().toISOString() });
        if (form) {
          form.submit();
          return;
        }
        if (typeof this.navigateTo === "function") {
          this.navigateTo("login.html?logged_out=1");
        } else {
          window.location.href = "login.html?logged_out=1";
        }
      };

      if (window.Swal) {
        window.Swal.fire({
          icon: "question",
          title: isFa ? "خروج از حساب کاربری" : "Sign Out?",
          text: isFa ? "آیا مطمئن هستید که می‌خواهید از پنل مدیریت خارج شوید؟" : "Are you sure you want to sign out of the admin panel?",
          showCancelButton: true,
          confirmButtonText: isFa ? "بله، خروج" : "Yes, Sign Out",
          cancelButtonText: isFa ? "انصراف" : "Cancel",
          buttonsStyling: false,
          customClass: {
            confirmButton: "btn btn-danger px-4",
            cancelButton: "btn btn-light-subtle-border px-4"
          }
        }).then((result) => {
          if (result.isConfirmed) performLogout();
        });
      } else if (window.confirm(isFa ? "آیا می‌خواهید از حساب کاربری خارج شوید؟" : "Sign out of the panel?")) {
        performLogout();
      }
    },

    initLoginPage() {
      const root = document.getElementById("loginPage");
      if (!root) return;

      const form = document.getElementById("loginForm");
      const emailInput = document.getElementById("loginEmail");
      const passwordInput = document.getElementById("loginPassword");
      const rememberCb = document.getElementById("loginRemember");
      const submitBtn = document.getElementById("loginSubmitBtn");
      const fillDemoBtn = document.getElementById("fillDemoLoginBtn");
      const forgotLink = document.getElementById("forgotPasswordLink");
      const loggedOutAlert = document.getElementById("loggedOutAlert");

      const params = new URLSearchParams(window.location.search);
      if (params.get("logged_out") === "1" && loggedOutAlert) {
        loggedOutAlert.classList.remove("d-none");
        loggedOutAlert.classList.add("d-flex");
      }

      fillDemoBtn?.addEventListener("click", () => {
        if (emailInput) emailInput.value = "info@gaminoit.ir";
        if (passwordInput) passwordInput.value = "12345678";
        form?.classList.remove("was-validated");
        this.toast(this.isFa() ? "اطلاعات حساب نمونه وارد شد." : "Demo credentials filled.", "info");
      });

      forgotLink?.addEventListener("click", (e) => {
        e.preventDefault();
        const isFa = this.isFa();
        this.alertSwal({
          icon: "info",
          title: isFa ? "بازیابی رمز عبور" : "Reset Password",
          text: isFa
            ? "در نسخه دمو می‌توانید از دکمه «پر کردن خودکار» برای ورود سریع استفاده کنید. در نسخه لاراول این لینک به مسیر بازیابی رمز عبور متصل می‌شود."
            : "In demo mode, use the Quick Fill button to sign in. In Laravel, connect this link to your password reset route."
        });
      });

      form?.addEventListener("submit", (e) => {
        if (!form.checkValidity()) {
          e.preventDefault();
          form.classList.add("was-validated");
          this.toast(this.isFa() ? "لطفاً ایمیل و رمز عبور معتبر وارد کنید." : "Please enter valid credentials.", "danger");
          return;
        }

        const isFa = this.isFa();
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.innerHTML = `<span class="spinner-border spinner-border-sm"></span><span>${isFa ? "در حال ورود..." : "Signing in..."}</span>`;
        }

        if (form.hasAttribute("data-server-submit")) {
          return;
        }

        e.preventDefault();

        this.setAuthSession({
          loggedIn: true,
          email: emailInput ? emailInput.value.trim() : "info@gaminoit.ir",
          remember: Boolean(rememberCb?.checked),
          loggedInAt: new Date().toISOString()
        });

        setTimeout(() => {
          if (typeof this.navigateTo === "function") {
            this.navigateTo("index.html");
          } else {
            window.location.href = "index.html";
          }
        }, 320);
      });
    },

    initPageTransitions() {
      const NAV_FLAG = "gamino_page_navigating";
      let progressEl = document.getElementById("gaminoPageProgress");
      let loaderEl = document.getElementById("gaminoPageLoader");

      if (!progressEl) {
        progressEl = document.createElement("div");
        progressEl.id = "gaminoPageProgress";
        progressEl.className = "gamino-page-progress";
        document.body.appendChild(progressEl);
      }

      if (!loaderEl) {
        loaderEl = document.createElement("div");
        loaderEl.id = "gaminoPageLoader";
        loaderEl.className = "gamino-page-loader";
        loaderEl.setAttribute("role", "status");
        loaderEl.setAttribute("aria-live", "polite");
        loaderEl.innerHTML = `
          <div class="gamino-page-loader-card">
            <span class="gamino-loader-ring" aria-hidden="true"></span>
            <span class="gamino-loader-text" id="gaminoPageLoaderText">${this.isFa() ? "در حال بارگذاری..." : "Loading..."}</span>
          </div>`;
        document.body.appendChild(loaderEl);
      }

      const showLoader = () => {
        const txtEl = document.getElementById("gaminoPageLoaderText");
        if (txtEl) txtEl.textContent = this.isFa() ? "در حال بارگذاری..." : "Loading...";
        progressEl.classList.add("is-active");
        loaderEl.classList.add("is-active");
      };

      const hideLoader = () => {
        progressEl.classList.remove("is-active");
        loaderEl.classList.remove("is-active");
      };

      /* If arriving from an internal navigation, briefly show and smoothly fade out */
      try {
        if (sessionStorage.getItem(NAV_FLAG) === "1") {
          sessionStorage.removeItem(NAV_FLAG);
          showLoader();
          requestAnimationFrame(() => {
            setTimeout(hideLoader, 160);
          });
        }
      } catch (e) {}

      this.showPageLoader = showLoader;
      this.hidePageLoader = hideLoader;
      this.navigateTo = (url) => {
        if (!url) return;
        try {
          sessionStorage.setItem(NAV_FLAG, "1");
        } catch (e) {}
        showLoader();
        setTimeout(() => {
          window.location.href = url;
        }, 120);
      };

      /* Intercept internal <a> clicks across all pages for smooth transition */
      document.addEventListener("click", (e) => {
        if (e.defaultPrevented) return;
        if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

        const link = e.target.closest("a[href]");
        if (!link) return;
        if (link.hasAttribute("download") || link.hasAttribute("data-no-loader")) return;

        const target = link.getAttribute("target");
        if (target && target !== "_self") return;

        const rawHref = (link.getAttribute("href") || "").trim();
        if (
          !rawHref ||
          rawHref.startsWith("#") ||
          rawHref.startsWith("javascript:") ||
          rawHref.startsWith("mailto:") ||
          rawHref.startsWith("tel:")
        ) {
          return;
        }

        let destUrl;
        try {
          destUrl = new URL(link.href, window.location.href);
        } catch (err) {
          return;
        }

        if (destUrl.origin !== window.location.origin) return;
        if (destUrl.href === window.location.href) return;

        e.preventDefault();
        this.navigateTo(destUrl.href);
      });

      /* Ensure loader hides when returning via browser Back/Forward cache */
      window.addEventListener("pageshow", () => {
        try {
          sessionStorage.removeItem(NAV_FLAG);
        } catch (e) {}
        hideLoader();
      });
    },

    init() {
      this.prefs = getPrefs();
      if (this.prefs.sidebarCollapsed) {
        document.body.classList.add("sidebar-collapsed");
      }
      this.initPageTransitions();
      this.renderAccentSwatches();
      this.applyAccent(this.prefs.accent);
      this.applyTheme(this.prefs.theme);
      this.syncCustomizerUI();
      this.initShellEvents();
      this.initCommandSearch();
      this.initLoginPage();
    }
  };

  window.GaminoApp = GaminoApp;

  document.addEventListener("DOMContentLoaded", () => {
    GaminoApp.init();
  });
})(window, document);
