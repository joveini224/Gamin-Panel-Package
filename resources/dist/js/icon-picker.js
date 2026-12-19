/* ==========================================================================
   Reusable Bootstrap Icon Picker (<x-core::form.icon-picker>)
   ========================================================================== */

(function (window, document) {
  "use strict";

  const ICON_CATEGORIES = [
    {
      key: "all",
      fa: "همه",
      en: "All",
      icons: [],
    },
    {
      key: "navigation",
      fa: "ناوبری و منو",
      en: "Navigation",
      icons: [
        "bi-house", "bi-house-door", "bi-grid", "bi-grid-1x2", "bi-list", "bi-list-ul",
        "bi-list-nested", "bi-menu-button-wide", "bi-compass", "bi-map", "bi-signpost-2",
        "bi-diagram-3", "bi-layers", "bi-box-arrow-up-right", "bi-link-45deg", "bi-arrow-left-right",
        "bi-chevron-down", "bi-bookmark", "bi-bookmarks", "bi-pin-angle",
      ],
    },
    {
      key: "content",
      fa: "محتوا و صفحات",
      en: "Content",
      icons: [
        "bi-file-earmark-text", "bi-newspaper", "bi-journal-text", "bi-book", "bi-book-half",
        "bi-folder", "bi-folder2-open", "bi-tags", "bi-tag", "bi-card-text",
        "bi-blockquote-right", "bi-pencil-square", "bi-info-circle", "bi-question-circle",
        "bi-lightbulb", "bi-megaphone", "bi-calendar-event", "bi-clock",
      ],
    },
    {
      key: "commerce",
      fa: "فروشگاه و مالی",
      en: "Commerce",
      icons: [
        "bi-bag", "bi-bag-check", "bi-cart", "bi-cart3", "bi-shop", "bi-shop-window",
        "bi-box-seam", "bi-boxes", "bi-gift", "bi-percent", "bi-credit-card",
        "bi-wallet2", "bi-cash-coin", "bi-receipt", "bi-truck", "bi-award",
      ],
    },
    {
      key: "users",
      fa: "کاربران و ارتباطات",
      en: "Users & Contact",
      icons: [
        "bi-person", "bi-person-circle", "bi-people", "bi-person-badge", "bi-headset",
        "bi-telephone", "bi-envelope", "bi-chat-dots", "bi-chat-left-text", "bi-send",
        "bi-bell", "bi-geo-alt", "bi-building", "bi-briefcase", "bi-hand-thumbs-up", "bi-heart",
      ],
    },
    {
      key: "media",
      fa: "رسانه و گرافیک",
      en: "Media",
      icons: [
        "bi-image", "bi-images", "bi-camera", "bi-camera-video", "bi-play-circle",
        "bi-music-note-beamed", "bi-mic", "bi-palette", "bi-brush", "bi-stars",
        "bi-star", "bi-fire", "bi-lightning-charge", "bi-trophy",
      ],
    },
    {
      key: "social",
      fa: "شبکه‌های اجتماعی",
      en: "Social",
      icons: [
        "bi-instagram", "bi-telegram", "bi-whatsapp", "bi-youtube", "bi-linkedin",
        "bi-twitter-x", "bi-github", "bi-facebook", "bi-tiktok", "bi-discord",
        "bi-globe", "bi-globe2", "bi-share", "bi-rss",
      ],
    },
    {
      key: "system",
      fa: "سیستم و تنظیمات",
      en: "System",
      icons: [
        "bi-gear", "bi-sliders", "bi-shield-check", "bi-shield-lock", "bi-lock",
        "bi-key", "bi-search", "bi-funnel", "bi-speedometer2", "bi-bar-chart",
        "bi-graph-up", "bi-cpu", "bi-code-slash", "bi-terminal", "bi-cloud",
        "bi-download", "bi-upload", "bi-check-circle", "bi-exclamation-triangle",
      ],
    },
  ];

  const ALL_ICONS = Array.from(
    new Set(ICON_CATEGORIES.flatMap((cat) => cat.icons))
  );
  ICON_CATEGORIES[0].icons = ALL_ICONS;

  let modalEl = null;
  let modalInstance = null;
  let activeWrapper = null;
  let activeCategory = "all";
  let searchQuery = "";

  function isFa() {
    return (document.documentElement.lang || "fa").toLowerCase().startsWith("fa");
  }

  function sanitizeIconClass(raw) {
    const cleaned = String(raw || "").trim();
    if (!cleaned) {
      return "";
    }
    return cleaned.startsWith("bi-") ? cleaned : cleaned;
  }

  function syncWrapper(wrapper) {
    if (!wrapper) {
      return;
    }
    const input = wrapper.querySelector("[data-icon-picker-input]");
    const previewIcon = wrapper.querySelector("[data-icon-picker-preview-icon]");
    const clearBtn = wrapper.querySelector("[data-icon-picker-clear]");
    if (!input) {
      return;
    }

    const val = sanitizeIconClass(input.value);
    if (previewIcon) {
      previewIcon.className = val
        ? `bi ${val}`
        : "bi bi-emoji-smile opacity-50";
    }
    if (clearBtn) {
      clearBtn.classList.toggle("d-none", !val);
    }
  }

  function ensureModal() {
    if (modalEl) {
      return modalEl;
    }

    const fa = isFa();
    modalEl = document.createElement("div");
    modalEl.className = "modal fade";
    modalEl.id = "gaminoIconPickerModal";
    modalEl.tabIndex = -1;
    modalEl.setAttribute("aria-hidden", "true");
    modalEl.style.zIndex = "1085";

    modalEl.innerHTML = `
      <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header py-3">
            <h5 class="modal-title d-flex align-items-center gap-2 fs-6 fw-bold">
              <i class="bi bi-grid-3x3-gap text-primary"></i>
              <span>${fa ? "انتخاب آیکون (Bootstrap Icons)" : "Pick an Icon (Bootstrap Icons)"}</span>
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="${fa ? "بستن" : "Close"}"></button>
          </div>
          <div class="modal-body pt-3">
            <div class="input-group input-group-sm mb-3">
              <span class="input-group-text bg-transparent"><i class="bi bi-search"></i></span>
              <input
                type="text"
                class="form-control"
                id="gaminoIconPickerSearch"
                placeholder="${fa ? "جستجوی نام آیکون... (مثلاً house, cart, phone, star)" : "Search icons... (e.g. house, cart, phone, star)"}"
                autocomplete="off"
                dir="ltr"
              />
            </div>

            <div class="d-flex flex-wrap gap-1 mb-3" id="gaminoIconPickerTabs"></div>
            <div class="gamino-icon-picker-grid" id="gaminoIconPickerGrid"></div>
            <div class="text-center text-body-secondary small py-4 d-none" id="gaminoIconPickerEmpty">
              ${fa ? "آیکونی با این عبارت یافت نشد." : "No icons matched your search."}
            </div>
          </div>
          <div class="modal-footer py-2 justify-content-between">
            <button type="button" class="btn btn-sm btn-outline-danger" id="gaminoIconPickerClearModalBtn">
              <i class="bi bi-x-circle me-1"></i>${fa ? "حذف آیکون" : "Remove Icon"}
            </button>
            <button type="button" class="btn btn-sm btn-light-subtle-border" data-bs-dismiss="modal">
              ${fa ? "بستن" : "Close"}
            </button>
          </div>
        </div>
      </div>
    `;

    document.body.appendChild(modalEl);

    const searchInput = modalEl.querySelector("#gaminoIconPickerSearch");
    searchInput.addEventListener("input", (event) => {
      searchQuery = String(event.target.value || "").trim().toLowerCase();
      renderGrid();
    });

    modalEl.querySelector("#gaminoIconPickerTabs").addEventListener("click", (event) => {
      const btn = event.target.closest("[data-icon-cat]");
      if (!btn) {
        return;
      }
      activeCategory = btn.getAttribute("data-icon-cat") || "all";
      renderTabs();
      renderGrid();
    });

    modalEl.querySelector("#gaminoIconPickerGrid").addEventListener("click", (event) => {
      const btn = event.target.closest("[data-icon-choice]");
      if (!btn || !activeWrapper) {
        return;
      }
      const chosen = btn.getAttribute("data-icon-choice") || "";
      setWrapperValue(activeWrapper, chosen);
      if (modalInstance) {
        modalInstance.hide();
      }
    });

    modalEl.querySelector("#gaminoIconPickerClearModalBtn").addEventListener("click", () => {
      if (activeWrapper) {
        setWrapperValue(activeWrapper, "");
      }
      if (modalInstance) {
        modalInstance.hide();
      }
    });

    modalEl.addEventListener("shown.bs.modal", () => {
      // Ensure backdrop sits below this modal when opened on top of another modal
      const backdrops = document.querySelectorAll(".modal-backdrop");
      if (backdrops.length > 1) {
        backdrops[backdrops.length - 1].style.zIndex = "1080";
      }
      searchInput.focus();
    });

    modalInstance = window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;
    return modalEl;
  }

  function renderTabs() {
    const tabsEl = modalEl?.querySelector("#gaminoIconPickerTabs");
    if (!tabsEl) {
      return;
    }
    const fa = isFa();
    tabsEl.innerHTML = ICON_CATEGORIES.map((cat) => {
      const active = cat.key === activeCategory ? "btn-primary" : "btn-light-subtle-border";
      return `<button type="button" class="btn btn-sm ${active}" data-icon-cat="${cat.key}">${fa ? cat.fa : cat.en}</button>`;
    }).join("");
  }

  function renderGrid() {
    const gridEl = modalEl?.querySelector("#gaminoIconPickerGrid");
    const emptyEl = modalEl?.querySelector("#gaminoIconPickerEmpty");
    if (!gridEl || !emptyEl) {
      return;
    }

    const currentVal = activeWrapper
      ? sanitizeIconClass(activeWrapper.querySelector("[data-icon-picker-input]")?.value)
      : "";

    const categoryObj = ICON_CATEGORIES.find((c) => c.key === activeCategory) || ICON_CATEGORIES[0];
    const sourceList = searchQuery ? ALL_ICONS : categoryObj.icons;
    const filtered = searchQuery
      ? sourceList.filter((icon) => icon.toLowerCase().includes(searchQuery))
      : sourceList;

    if (filtered.length === 0) {
      gridEl.innerHTML = "";
      emptyEl.classList.remove("d-none");
      return;
    }

    emptyEl.classList.add("d-none");
    gridEl.innerHTML = filtered.map((icon) => {
      const isSelected = icon === currentVal;
      const shortName = icon.replace(/^bi-/, "");
      return `
        <button
          type="button"
          class="gamino-icon-picker-cell ${isSelected ? "is-selected" : ""}"
          data-icon-choice="${icon}"
          title="${icon}"
        >
          <i class="bi ${icon}"></i>
          <span>${shortName}</span>
        </button>
      `;
    }).join("");
  }

  function setWrapperValue(wrapper, value) {
    const input = wrapper?.querySelector("[data-icon-picker-input]");
    if (!input) {
      return;
    }
    input.value = sanitizeIconClass(value);
    syncWrapper(wrapper);
    input.dispatchEvent(new Event("input", { bubbles: true }));
    input.dispatchEvent(new Event("change", { bubbles: true }));
  }

  function openForWrapper(wrapper) {
    activeWrapper = wrapper;
    ensureModal();
    activeCategory = "all";
    searchQuery = "";
    const searchInput = modalEl.querySelector("#gaminoIconPickerSearch");
    if (searchInput) {
      searchInput.value = "";
    }
    renderTabs();
    renderGrid();
    if (modalInstance) {
      modalInstance.show();
    }
  }

  // Global delegated listeners so dynamic/modal pickers always work
  document.addEventListener("click", (event) => {
    const openBtn = event.target.closest("[data-icon-picker-open]");
    if (openBtn) {
      const wrapper = openBtn.closest("[data-icon-picker]");
      if (wrapper) {
        openForWrapper(wrapper);
      }
      return;
    }

    const clearBtn = event.target.closest("[data-icon-picker-clear]");
    if (clearBtn) {
      const wrapper = clearBtn.closest("[data-icon-picker]");
      if (wrapper) {
        setWrapperValue(wrapper, "");
      }
    }
  });

  document.addEventListener("input", (event) => {
    if (event.target.matches("[data-icon-picker-input]")) {
      syncWrapper(event.target.closest("[data-icon-picker]"));
    }
  });

  document.addEventListener("reset", (event) => {
    const form = event.target;
    if (form && form.querySelectorAll) {
      setTimeout(() => {
        form.querySelectorAll("[data-icon-picker]").forEach(syncWrapper);
      }, 0);
    }
  });

  window.GaminoIconPicker = {
    setValue(inputOrSelector, value) {
      const input = typeof inputOrSelector === "string"
        ? document.querySelector(inputOrSelector)
        : inputOrSelector;
      const wrapper = input?.closest("[data-icon-picker]");
      if (wrapper) {
        input.value = sanitizeIconClass(value);
        syncWrapper(wrapper);
      }
    },
    sync(scope) {
      (scope || document).querySelectorAll("[data-icon-picker]").forEach(syncWrapper);
    },
  };
})(window, document);
