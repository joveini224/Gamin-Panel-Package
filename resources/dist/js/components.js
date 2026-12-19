/* ==========================================================================
   Gamino Panel v3.0 — Advanced UI Components Engine
   1. GaminoSelect: Searchable, Multi-Select, Rich Avatar/Icon, Grouped & Creatable
   2. GaminoUploader: Live Avatar, Single Cover, Multi-Gallery & File Uploaders + Lightbox
   3. Interactive Inputs: OTP, Currency Formatter, Number Stepper, Tags, Form Wizard
   ========================================================================== */

(function (window, document) {
  "use strict";

  function formatBytes(bytes) {
    if (!bytes || bytes === 0) return "0 KB";
    const kb = bytes / 1024;
    if (kb < 1024) return kb.toFixed(1) + " KB";
    return (kb / 1024).toFixed(2) + " MB";
  }

  /* ========================================================================
     1. GAMINOSELECT — Custom Select Engine
     ======================================================================== */
  const selectInstances = [];

  class GaminoSelectInstance {
    constructor(selectEl) {
      this.selectEl = selectEl;
      this.isMultiple = selectEl.multiple;
      this.isSearchable = selectEl.getAttribute("data-searchable") !== "false";
      this.isClearable = selectEl.getAttribute("data-clearable") === "true";
      this.isCreatable = selectEl.getAttribute("data-creatable") === "true";
      this.searchQuery = "";
      this.isOpen = false;
      this.buildDOM();
      this.render();
    }

    getPlaceholder() {
      const isFa = window.GaminoApp ? window.GaminoApp.isFa() : true;
      return (
        (isFa
          ? this.selectEl.getAttribute("data-placeholder-fa")
          : this.selectEl.getAttribute("data-placeholder-en")) ||
        this.selectEl.getAttribute("data-placeholder") ||
        (isFa ? "انتخاب کنید..." : "Select option...")
      );
    }

    getOptionLabel(opt) {
      const isFa = window.GaminoApp ? window.GaminoApp.isFa() : true;
      const fa = opt.getAttribute("data-fa");
      const en = opt.getAttribute("data-en");
      if (fa && en) return isFa ? fa : en;
      return opt.textContent.trim();
    }

    buildDOM() {
      this.selectEl.classList.add("d-none");

      this.wrap = document.createElement("div");
      this.wrap.className = "gamino-select";

      this.trigger = document.createElement("div");
      this.trigger.className = "gamino-select-trigger";
      this.trigger.tabIndex = 0;

      this.menu = document.createElement("div");
      this.menu.className = "gamino-select-menu";

      if (this.isSearchable || this.isCreatable) {
        const searchBox = document.createElement("div");
        searchBox.className = "gamino-select-search-box";
        this.searchInput = document.createElement("input");
        this.searchInput.type = "text";
        this.searchInput.className = "gamino-select-search-input";
        searchBox.appendChild(this.searchInput);
        this.menu.appendChild(searchBox);

        this.searchInput.addEventListener("input", () => {
          this.searchQuery = this.searchInput.value;
          this.renderOptions();
        });
        this.searchInput.addEventListener("click", (e) => e.stopPropagation());
      }

      if (this.isMultiple) {
        this.actionsBar = document.createElement("div");
        this.actionsBar.className = "gamino-select-actions-bar";
        this.menu.appendChild(this.actionsBar);
      }

      this.optionsList = document.createElement("div");
      this.optionsList.className = "gamino-select-options";
      this.menu.appendChild(this.optionsList);

      this.wrap.appendChild(this.trigger);
      this.wrap.appendChild(this.menu);
      this.selectEl.parentNode.insertBefore(this.wrap, this.selectEl.nextSibling);

      this.trigger.addEventListener("click", (e) => {
        if (e.target.closest("[data-remove-val]") || e.target.closest("[data-clear-all]")) return;
        this.toggle();
      });

      this.trigger.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
          e.preventDefault();
          this.toggle();
        } else if (e.key === "Escape") {
          this.close();
        }
      });

      /* Sync automatically when parent <form> is reset */
      const parentForm = this.selectEl.closest("form");
      if (parentForm) {
        parentForm.addEventListener("reset", () => {
          setTimeout(() => this.render(), 0);
        });
      }
    }

    open() {
      selectInstances.forEach((inst) => {
        if (inst !== this) inst.close();
      });
      this.isOpen = true;
      this.wrap.classList.add("open");
      if (this.searchInput) {
        const isFa = window.GaminoApp ? window.GaminoApp.isFa() : true;
        this.searchInput.placeholder = this.isCreatable
          ? isFa ? "جستجو یا تایپ گزینه جدید..." : "Search or type new..."
          : isFa ? "جستجو در گزینه‌ها..." : "Search options...";
        this.searchInput.value = "";
        this.searchQuery = "";
        this.renderOptions();
        setTimeout(() => this.searchInput.focus(), 20);
      }
    }

    close() {
      this.isOpen = false;
      this.wrap.classList.remove("open");
    }

    toggle() {
      if (this.isOpen) this.close();
      else this.open();
    }

    getSelectedOptions() {
      return Array.from(this.selectEl.options).filter((o) => o.selected && o.value !== "");
    }

    renderTrigger() {
      const selected = this.getSelectedOptions();
      let html = "";

      if (!selected.length) {
        html += `<span class="gamino-select-placeholder">${this.getPlaceholder()}</span>`;
      } else if (this.isMultiple) {
        selected.forEach((opt) => {
          html += `
            <span class="gamino-select-chip">
              <span>${this.getOptionLabel(opt)}</span>
              <button type="button" data-remove-val="${opt.value}" aria-label="Remove">&times;</button>
            </span>`;
        });
      } else {
        const opt = selected[0];
        const avatar = opt.getAttribute("data-avatar");
        const tone = opt.getAttribute("data-tone") || "primary";
        const icon = opt.getAttribute("data-icon");
        const dot = opt.getAttribute("data-dot");
        let prefix = "";
        if (avatar) {
          prefix = `<span class="avatar avatar-xs tone-${tone}">${avatar}</span>`;
        } else if (icon) {
          prefix = `<i class="bi ${icon} text-muted"></i>`;
        } else if (dot) {
          prefix = `<span class="badge-dot" style="background:${dot}"></span>`;
        }
        html += `<span class="d-inline-flex align-items-center gap-2">${prefix}<span>${this.getOptionLabel(opt)}</span></span>`;
      }

      if (this.isClearable && selected.length > 0) {
        html += `<button type="button" class="gamino-select-clear" data-clear-all="1" title="Clear">&times;</button>`;
      }

      html += `<i class="bi bi-chevron-down gamino-select-chevron"></i>`;
      this.trigger.innerHTML = html;

      this.trigger.querySelectorAll("[data-remove-val]").forEach((btn) => {
        btn.addEventListener("click", (e) => {
          e.stopPropagation();
          const val = btn.getAttribute("data-remove-val");
          const opt = Array.from(this.selectEl.options).find((o) => o.value === val);
          if (opt) opt.selected = false;
          this.notifyChange();
          this.render();
        });
      });

      const clearBtn = this.trigger.querySelector("[data-clear-all]");
      if (clearBtn) {
        clearBtn.addEventListener("click", (e) => {
          e.stopPropagation();
          Array.from(this.selectEl.options).forEach((o) => (o.selected = false));
          if (!this.isMultiple) this.selectEl.value = "";
          this.notifyChange();
          this.render();
        });
      }
    }

    renderOptions() {
      const isFa = window.GaminoApp ? window.GaminoApp.isFa() : true;
      const q = this.searchQuery.trim().toLowerCase();

      if (this.actionsBar) {
        this.actionsBar.innerHTML = `
          <button type="button" data-act="all">${isFa ? "انتخاب همه" : "Select All"}</button>
          <button type="button" data-act="none" class="text-muted">${isFa ? "پاک کردن همه" : "Clear All"}</button>
        `;
        this.actionsBar.querySelector('[data-act="all"]').onclick = (e) => {
          e.stopPropagation();
          Array.from(this.selectEl.options).forEach((o) => {
            if (o.value !== "") o.selected = true;
          });
          this.notifyChange();
          this.render();
        };
        this.actionsBar.querySelector('[data-act="none"]').onclick = (e) => {
          e.stopPropagation();
          Array.from(this.selectEl.options).forEach((o) => (o.selected = false));
          this.notifyChange();
          this.render();
        };
      }

      let html = "";
      let visibleCount = 0;

      const buildOptionItem = (opt) => {
        if (opt.value === "" && !this.isMultiple) return "";
        const label = this.getOptionLabel(opt);
        const sub = isFa ? opt.getAttribute("data-sub-fa") || opt.getAttribute("data-sub") : opt.getAttribute("data-sub-en") || opt.getAttribute("data-sub");
        if (q && !label.toLowerCase().includes(q) && !(sub && sub.toLowerCase().includes(q)) && !opt.value.toLowerCase().includes(q)) {
          return "";
        }
        visibleCount++;
        const avatar = opt.getAttribute("data-avatar");
        const tone = opt.getAttribute("data-tone") || "primary";
        const icon = opt.getAttribute("data-icon");
        const dot = opt.getAttribute("data-dot");
        let lead = "";
        if (avatar) lead = `<span class="avatar avatar-xs tone-${tone}">${avatar}</span>`;
        else if (icon) lead = `<i class="bi ${icon} text-muted"></i>`;
        else if (dot) lead = `<span class="badge-dot" style="background:${dot}"></span>`;

        return `
          <div class="gamino-select-option ${opt.selected ? "selected" : ""}" data-opt-val="${opt.value}">
            <div class="d-flex align-items-center gap-2 overflow-hidden">
              ${lead}
              <div class="overflow-hidden">
                <div class="text-truncate">${label}</div>
                ${sub ? `<div class="text-muted text-truncate" style="font-size:0.74rem; font-weight:400;">${sub}</div>` : ""}
              </div>
            </div>
            ${opt.selected ? `<i class="bi bi-check2 fw-bold"></i>` : ""}
          </div>`;
      };

      Array.from(this.selectEl.children).forEach((child) => {
        if (child.tagName === "OPTGROUP") {
          const groupLabel = isFa
            ? child.getAttribute("data-label-fa") || child.label
            : child.getAttribute("data-label-en") || child.label;
          let groupItemsHtml = "";
          Array.from(child.children).forEach((opt) => {
            groupItemsHtml += buildOptionItem(opt);
          });
          if (groupItemsHtml) {
            html += `<div class="gamino-select-group-title">${groupLabel}</div>${groupItemsHtml}`;
          }
        } else if (child.tagName === "OPTION") {
          html += buildOptionItem(child);
        }
      });

      if (this.isCreatable && q && !Array.from(this.selectEl.options).some((o) => this.getOptionLabel(o).toLowerCase() === q)) {
        html += `
          <div class="gamino-select-option text-primary fw-semibold" data-create-val="${this.searchQuery.trim()}">
            <span><i class="bi bi-plus-circle me-1"></i> ${isFa ? `افزودن «${this.searchQuery.trim()}»` : `Create "${this.searchQuery.trim()}"`}</span>
          </div>`;
        visibleCount++;
      }

      if (visibleCount === 0) {
        html = `<div class="gamino-select-empty">${isFa ? "نتیجه‌ای یافت نشد" : "No matching options"}</div>`;
      }

      this.optionsList.innerHTML = html;

      this.optionsList.querySelectorAll("[data-opt-val]").forEach((row) => {
        row.addEventListener("click", (e) => {
          e.stopPropagation();
          const val = row.getAttribute("data-opt-val");
          const opt = Array.from(this.selectEl.options).find((o) => o.value === val);
          if (!opt) return;
          if (this.isMultiple) {
            opt.selected = !opt.selected;
            this.notifyChange();
            this.render();
          } else {
            this.selectEl.value = val;
            this.notifyChange();
            this.render();
            this.close();
          }
        });
      });

      const createRow = this.optionsList.querySelector("[data-create-val]");
      if (createRow) {
        createRow.addEventListener("click", (e) => {
          e.stopPropagation();
          const newText = createRow.getAttribute("data-create-val");
          const newOpt = new Option(newText, newText, true, true);
          this.selectEl.add(newOpt);
          this.searchQuery = "";
          if (this.searchInput) this.searchInput.value = "";
          this.notifyChange();
          this.render();
          if (!this.isMultiple) this.close();
        });
      }
    }

    notifyChange() {
      this.selectEl.dispatchEvent(new Event("change", { bubbles: true }));
    }

    render() {
      this.renderTrigger();
      this.renderOptions();
    }
  }

  function initAllGaminoSelects() {
    document.querySelectorAll("select[data-gamino-select]").forEach((el) => {
      if (el._gaminoSelect) {
        el._gaminoSelect.render();
        return;
      }
      const inst = new GaminoSelectInstance(el);
      el._gaminoSelect = inst;
      selectInstances.push(inst);
    });
  }

  document.addEventListener("click", (e) => {
    if (!e.target.closest(".gamino-select")) {
      selectInstances.forEach((inst) => inst.close());
    }
  });

  window.addEventListener("gamino:dirchange", () => {
    selectInstances.forEach((inst) => inst.render());
  });

  /* ========================================================================
     2. GAMINOUPLOADER — Live Image, Avatar, Gallery & Document Uploaders
     ======================================================================== */
  function openLightbox(src, title) {
    let modalEl = document.getElementById("gaminoImageLightboxModal");
    if (!modalEl) {
      modalEl = document.createElement("div");
      modalEl.id = "gaminoImageLightboxModal";
      modalEl.className = "modal fade";
      modalEl.tabIndex = -1;
      modalEl.innerHTML = `
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <div class="modal-content border-0 shadow-lg overflow-hidden">
            <div class="modal-header py-2 px-3">
              <h6 class="modal-title small fw-bold" id="gaminoLightboxCaption">پیش‌نمایش تصویر</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2 bg-dark text-center">
              <img id="gaminoLightboxImg" src="" alt="Preview" style="max-width:100%; max-height:76vh; border-radius:6px; object-fit:contain;" />
            </div>
          </div>
        </div>`;
      document.body.appendChild(modalEl);
    }
    document.getElementById("gaminoLightboxImg").src = src;
    document.getElementById("gaminoLightboxCaption").textContent = title || "Preview";
    if (window.bootstrap) {
      window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
  }

  /* 2A. Avatar Uploader (Circular/Rounded Live Photo Preview) */
  function initAvatarUploaders() {
    document.querySelectorAll("[data-avatar-uploader]").forEach((wrap) => {
      if (wrap._bound) return;
      wrap._bound = true;

      const fileInput = wrap.querySelector('input[type="file"]');
      const previewBox = wrap.querySelector(".js-avatar-preview");
      const pickBtn = wrap.querySelector(".js-avatar-pick-btn");
      const removeBtn = wrap.querySelector(".js-avatar-remove-btn");

      if (!fileInput || !previewBox) return;

      const applyImage = (dataUrl) => {
        wrap.dataset.avatarDataUrl = dataUrl || "";
        if (dataUrl) {
          previewBox.innerHTML = `<img src="${dataUrl}" alt="Avatar" />`;
          previewBox.classList.add("has-image");
          if (removeBtn) removeBtn.classList.remove("d-none");
        } else {
          const fallback = previewBox.getAttribute("data-fallback") || `<i class="bi bi-camera fs-4 text-muted"></i>`;
          previewBox.innerHTML = fallback;
          previewBox.classList.remove("has-image");
          if (removeBtn) removeBtn.classList.add("d-none");
        }
      };

      wrap._setAvatar = applyImage;

      const handleFile = (file) => {
        if (!file) return;
        if (!file.type.startsWith("image/")) {
          window.GaminoApp?.toast(window.GaminoApp.isFa() ? "لطفاً یک فایل تصویری معتبر (JPG, PNG, WEBP) انتخاب کنید." : "Please select a valid image file.", "danger");
          return;
        }
        if (file.size > 5 * 1024 * 1024) {
          window.GaminoApp?.toast(window.GaminoApp.isFa() ? "حجم تصویر نباید بیشتر از ۵ مگابایت باشد." : "Image must be under 5MB.", "warning");
          return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
          applyImage(ev.target.result);
          window.GaminoApp?.toast(window.GaminoApp.isFa() ? "پیش‌نمایش تصویر بارگذاری شد." : "Avatar preview updated.", "info");
        };
        reader.readAsDataURL(file);
      };

      previewBox.addEventListener("click", () => fileInput.click());
      if (pickBtn) pickBtn.addEventListener("click", () => fileInput.click());
      fileInput.addEventListener("change", () => {
        if (fileInput.files && fileInput.files[0]) handleFile(fileInput.files[0]);
      });

      previewBox.addEventListener("dragover", (e) => { e.preventDefault(); previewBox.style.borderColor = "var(--brand-500)"; });
      previewBox.addEventListener("dragleave", () => { previewBox.style.borderColor = ""; });
      previewBox.addEventListener("drop", (e) => {
        e.preventDefault();
        previewBox.style.borderColor = "";
        if (e.dataTransfer.files && e.dataTransfer.files[0]) handleFile(e.dataTransfer.files[0]);
      });

      if (removeBtn) {
        removeBtn.addEventListener("click", () => {
          fileInput.value = "";
          applyImage("");
        });
      }
    });
  }

  /* 2B. Single Cover / Banner Image Uploader with Live Resolution & Lightbox */
  function initCoverUploaders() {
    document.querySelectorAll("[data-cover-uploader]").forEach((container) => {
      if (container._bound) return;
      container._bound = true;

      const dropzone = container.querySelector(".js-cover-dropzone");
      const fileInput = container.querySelector('input[type="file"]');
      const previewCard = container.querySelector(".js-cover-preview-card");
      const imgEl = container.querySelector(".js-cover-img");
      const metaEl = container.querySelector(".js-cover-meta");
      const zoomBtn = container.querySelector(".js-cover-zoom");
      const changeBtn = container.querySelector(".js-cover-change");
      const removeBtn = container.querySelector(".js-cover-remove");

      if (!dropzone || !fileInput || !previewCard || !imgEl) return;

      let currentSrc = "";
      let currentName = "";

      const handleCover = (file) => {
        if (!file || !file.type.startsWith("image/")) {
          window.GaminoApp?.toast(window.GaminoApp.isFa() ? "فقط فایل‌های تصویری مجاز هستند." : "Only image files are allowed.", "danger");
          return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
          currentSrc = ev.target.result;
          currentName = file.name;
          const probe = new Image();
          probe.onload = () => {
            imgEl.src = currentSrc;
            if (metaEl) {
              metaEl.textContent = `${file.name} • ${probe.naturalWidth}×${probe.naturalHeight}px • ${formatBytes(file.size)}`;
            }
            dropzone.classList.add("d-none");
            previewCard.classList.remove("d-none");
          };
          probe.src = currentSrc;
        };
        reader.readAsDataURL(file);
      };

      dropzone.addEventListener("click", () => fileInput.click());
      dropzone.addEventListener("dragover", (e) => { e.preventDefault(); dropzone.classList.add("dragover"); });
      dropzone.addEventListener("dragleave", () => dropzone.classList.remove("dragover"));
      dropzone.addEventListener("drop", (e) => {
        e.preventDefault();
        dropzone.classList.remove("dragover");
        if (e.dataTransfer.files[0]) handleCover(e.dataTransfer.files[0]);
      });

      fileInput.addEventListener("change", () => {
        if (fileInput.files[0]) handleCover(fileInput.files[0]);
      });

      if (zoomBtn) zoomBtn.addEventListener("click", () => currentSrc && openLightbox(currentSrc, currentName));
      imgEl.addEventListener("click", () => currentSrc && openLightbox(currentSrc, currentName));
      if (changeBtn) changeBtn.addEventListener("click", () => fileInput.click());
      if (removeBtn) {
        removeBtn.addEventListener("click", () => {
          currentSrc = "";
          fileInput.value = "";
          imgEl.src = "";
          previewCard.classList.add("d-none");
          dropzone.classList.remove("d-none");
        });
      }
    });
  }

  /* 2C. Multi-Image Gallery Dropzone with Grid Thumbnails */
  function initGalleryUploaders() {
    document.querySelectorAll("[data-gallery-uploader]").forEach((container) => {
      if (container._bound) return;
      container._bound = true;

      const dropzone = container.querySelector(".js-gallery-dropzone");
      const fileInput = container.querySelector('input[type="file"]');
      const grid = container.querySelector(".js-gallery-grid");
      if (!dropzone || !fileInput || !grid) return;

      let items = [];

      const renderGrid = () => {
        grid.innerHTML = items
          .map(
            (item, idx) => `
            <div class="gallery-thumb-card">
              <img src="${item.src}" alt="${item.name}" class="gallery-thumb-img" data-zoom-idx="${idx}" />
              <button type="button" class="gallery-thumb-remove" data-del-idx="${idx}" title="حذف">&times;</button>
              <div class="gallery-thumb-meta ltr-inline w-100">${item.name} (${item.size})</div>
            </div>`
          )
          .join("");

        grid.querySelectorAll("[data-del-idx]").forEach((btn) => {
          btn.addEventListener("click", () => {
            items.splice(Number(btn.getAttribute("data-del-idx")), 1);
            renderGrid();
          });
        });

        grid.querySelectorAll("[data-zoom-idx]").forEach((img) => {
          img.addEventListener("click", () => {
            const it = items[Number(img.getAttribute("data-zoom-idx"))];
            if (it) openLightbox(it.src, it.name);
          });
        });
      };

      const addFiles = (fileList) => {
        Array.from(fileList).forEach((file) => {
          if (!file.type.startsWith("image/")) return;
          const reader = new FileReader();
          reader.onload = (ev) => {
            items.push({ name: file.name, size: formatBytes(file.size), src: ev.target.result });
            renderGrid();
          };
          reader.readAsDataURL(file);
        });
      };

      dropzone.addEventListener("click", () => fileInput.click());
      dropzone.addEventListener("dragover", (e) => { e.preventDefault(); dropzone.classList.add("dragover"); });
      dropzone.addEventListener("dragleave", () => dropzone.classList.remove("dragover"));
      dropzone.addEventListener("drop", (e) => {
        e.preventDefault();
        dropzone.classList.remove("dragover");
        if (e.dataTransfer.files.length) addFiles(e.dataTransfer.files);
      });
      fileInput.addEventListener("change", () => {
        if (fileInput.files.length) addFiles(fileInput.files);
        fileInput.value = "";
      });
    });
  }

  /* 2D. Document & Mixed Attachment File Uploader (Thumbnail or File Badge + Progress) */
  function initDocumentUploaders() {
    document.querySelectorAll("[data-file-uploader]").forEach((container) => {
      if (container._bound) return;
      container._bound = true;

      const dropzone = container.querySelector(".js-file-dropzone");
      const fileInput = container.querySelector('input[type="file"]');
      const listEl = container.querySelector(".js-file-list");
      if (!dropzone || !fileInput || !listEl) return;

      const addDocumentFiles = (fileList) => {
        Array.from(fileList).forEach((file) => {
          const ext = (file.name.split(".").pop() || "FILE").toUpperCase().slice(0, 4);
          const row = document.createElement("div");
          row.className = "file-upload-item";

          const isImage = file.type.startsWith("image/");
          row.innerHTML = `
            <div class="file-thumb-box ${isImage ? "" : "tone-primary"}">
              ${isImage ? `<i class="bi bi-image"></i>` : `<span>${ext}</span>`}
            </div>
            <div class="flex-grow-1 overflow-hidden">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small fw-semibold text-truncate ltr-inline">${file.name}</span>
                <span class="text-muted" style="font-size:0.73rem">${formatBytes(file.size)}</span>
              </div>
              <div class="progress" style="height: 4px;">
                <div class="progress-bar bg-primary js-prog" style="width: 25%; transition: width 0.35s ease;"></div>
              </div>
            </div>
            <button type="button" class="btn-action danger js-remove-file" title="Remove"><i class="bi bi-x-lg"></i></button>
          `;

          if (isImage) {
            const reader = new FileReader();
            reader.onload = (ev) => {
              const thumbBox = row.querySelector(".file-thumb-box");
              thumbBox.innerHTML = `<img src="${ev.target.result}" alt="${file.name}" style="cursor:zoom-in" />`;
              thumbBox.onclick = () => openLightbox(ev.target.result, file.name);
            };
            reader.readAsDataURL(file);
          }

          row.querySelector(".js-remove-file").addEventListener("click", () => row.remove());
          listEl.appendChild(row);

          setTimeout(() => {
            const prog = row.querySelector(".js-prog");
            if (prog) {
              prog.style.width = "100%";
              prog.classList.replace("bg-primary", "bg-success");
            }
          }, 260);
        });
      };

      dropzone.addEventListener("click", () => fileInput.click());
      dropzone.addEventListener("dragover", (e) => { e.preventDefault(); dropzone.classList.add("dragover"); });
      dropzone.addEventListener("dragleave", () => dropzone.classList.remove("dragover"));
      dropzone.addEventListener("drop", (e) => {
        e.preventDefault();
        dropzone.classList.remove("dragover");
        if (e.dataTransfer.files.length) addDocumentFiles(e.dataTransfer.files);
      });
      fileInput.addEventListener("change", () => {
        if (fileInput.files.length) addDocumentFiles(fileInput.files);
        fileInput.value = "";
      });
    });
  }

  /* ========================================================================
     3. EXTRA INTERACTIVE CONTROLS (Currency, OTP, Stepper, Wizard, Loading Btn)
     ======================================================================== */
  function initExtraControls() {
    /* Live 3-Digit Currency Separator */
    document.querySelectorAll("[data-currency-input]").forEach((inp) => {
      inp.addEventListener("input", () => {
        const digits = inp.value.replace(/[^\d]/g, "");
        inp.value = digits ? Number(digits).toLocaleString("en-US") : "";
      });
    });

    /* 6-Digit OTP Auto-Focus Boxes */
    document.querySelectorAll("[data-otp-group]").forEach((group) => {
      const boxes = Array.from(group.querySelectorAll(".otp-box"));
      boxes.forEach((box, idx) => {
        box.addEventListener("input", () => {
          box.value = box.value.replace(/[^\d]/g, "").slice(-1);
          if (box.value && idx < boxes.length - 1) boxes[idx + 1].focus();
        });
        box.addEventListener("keydown", (e) => {
          if (e.key === "Backspace" && !box.value && idx > 0) boxes[idx - 1].focus();
        });
        box.addEventListener("paste", (e) => {
          const pasted = (e.clipboardData.getData("text") || "").replace(/[^\d]/g, "");
          if (pasted) {
            e.preventDefault();
            boxes.forEach((b, i) => (b.value = pasted[i] || ""));
            boxes[Math.min(pasted.length, boxes.length - 1)].focus();
          }
        });
      });
    });

    /* Number Stepper (+ / -) */
    document.querySelectorAll("[data-stepper]").forEach((wrap) => {
      const inp = wrap.querySelector("input");
      const dec = wrap.querySelector('[data-step="-1"]');
      const inc = wrap.querySelector('[data-step="1"]');
      if (!inp) return;
      const step = (delta) => {
        const min = Number(inp.min || 0);
        const max = Number(inp.max || 999);
        const next = Math.min(max, Math.max(min, (Number(inp.value) || 0) + delta));
        inp.value = next;
      };
      dec?.addEventListener("click", () => step(-1));
      inc?.addEventListener("click", () => step(1));
    });

    /* Multi-Step Form Wizard */
    document.querySelectorAll("[data-form-wizard]").forEach((wiz) => {
      let current = 0;
      const indicators = Array.from(wiz.querySelectorAll(".wizard-step"));
      const panes = Array.from(wiz.querySelectorAll("[data-wizard-pane]"));
      const prevBtn = wiz.querySelector("[data-wizard-prev]");
      const nextBtn = wiz.querySelector("[data-wizard-next]");

      const syncWizard = () => {
        indicators.forEach((el, idx) => {
          el.classList.toggle("active", idx === current);
          el.classList.toggle("done", idx < current);
        });
        panes.forEach((p, idx) => p.classList.toggle("d-none", idx !== current));
        if (prevBtn) prevBtn.disabled = current === 0;
        if (nextBtn) {
          const isFa = window.GaminoApp ? window.GaminoApp.isFa() : true;
          nextBtn.innerHTML =
            current === panes.length - 1
              ? `<i class="bi bi-check2-circle"></i> <span>${isFa ? "ثبت نهایی" : "Finish"}</span>`
              : `<span>${isFa ? "مرحله بعد" : "Next Step"}</span> <i class="bi bi-arrow-left rtl-flip"></i>`;
        }
      };

      prevBtn?.addEventListener("click", () => {
        if (current > 0) {
          current--;
          syncWizard();
        }
      });

      nextBtn?.addEventListener("click", () => {
        if (current < panes.length - 1) {
          current++;
          syncWizard();
        } else {
          window.GaminoApp?.toast(window.GaminoApp.isFa() ? "فرم چندمرحله‌ای با موفقیت تکمیل شد!" : "Wizard completed!", "success");
          current = 0;
          syncWizard();
        }
      });

      syncWizard();
      window.addEventListener("gamino:dirchange", syncWizard);
    });

    /* Reusable Password Show/Hide Component ([data-toggle-password]) */
    document.querySelectorAll("[data-toggle-password]").forEach((btn) => {
      if (btn._bound) return;
      btn._bound = true;
      btn.addEventListener("click", () => {
        const wrap = btn.closest(".input-with-icon") || btn.parentElement;
        const inp = wrap ? wrap.querySelector("input") : null;
        if (!inp) return;
        const isPwd = inp.type === "password";
        inp.type = isPwd ? "text" : "password";
        btn.innerHTML = `<i class="bi ${isPwd ? "bi-eye-slash" : "bi-eye"}"></i>`;
      });
    });

    /* Reusable Print Trigger ([data-action="print"]) */
    document.querySelectorAll('[data-action="print"]').forEach((btn) => {
      if (btn._bound) return;
      btn._bound = true;
      btn.addEventListener("click", () => window.print());
    });

    /* Declarative SweetAlert2 Form Delete Interceptor (Laravel <form method="POST" data-confirm-delete> Ready) */
    document.querySelectorAll("form[data-confirm-delete]").forEach((frm) => {
      if (frm._bound) return;
      frm._bound = true;
      frm.addEventListener("submit", (e) => {
        if (frm.dataset.confirmed === "1") return;
        e.preventDefault();
        window.GaminoApp?.confirmDelete({
          text: frm.getAttribute("data-confirm-delete") || undefined,
          onConfirm: () => {
            frm.dataset.confirmed = "1";
            frm.submit();
          }
        });
      });
    });

    /* Loading Button Demo */
    document.querySelectorAll("[data-loading-btn]").forEach((btn) => {
      btn.addEventListener("click", () => {
        if (btn.disabled) return;
        const orig = btn.innerHTML;
        btn.disabled = true;
        const isFa = window.GaminoApp ? window.GaminoApp.isFa() : true;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm"></span> <span>${isFa ? "در حال پردازش..." : "Processing..."}</span>`;
        setTimeout(() => {
          btn.disabled = false;
          btn.innerHTML = orig;
          window.GaminoApp?.toast(isFa ? "عملیات با موفقیت انجام شد." : "Completed successfully.", "success");
        }, 1200);
      });
    });
  }

  /* ========================================================================
     4. GAMINOTABS — Standalone Reusable Tabs Engine (Laravel Blade Ready)
        - Declarative [data-component="tabs"] with [data-tab-key] & [data-tab-pane]
        - Supports panel switching OR filter/action mode (no panes required)
        - Optional URL query sync via data-tabs-sync-url="tab"
        - RTL/LTR Keyboard Navigation (ArrowLeft / ArrowRight / Home / End)
        - Prev / Next buttons ([data-tab-prev] / [data-tab-next])
        - Form validation helper: GaminoTabs.focusFirstInvalidTab(form)
     ======================================================================== */
  const tabInstances = new Map();

  class GaminoTabsInstance {
    constructor(rootEl) {
      this.root = rootEl;
      this.id = rootEl.getAttribute("data-tabs-id") || rootEl.id || "tabs-" + Math.random().toString(36).slice(2, 7);
      this.syncUrlParam = rootEl.getAttribute("data-tabs-sync-url") || "tab";
      this.mode = rootEl.getAttribute("data-tabs-mode") || "client"; // "reload" | "client"
      this.orientation = rootEl.getAttribute("data-tabs-orientation") || "horizontal";
      this.buttons = Array.from(rootEl.querySelectorAll(":scope .gamino-tabs-nav [data-tab-key]")).filter(
        (btn) => btn.closest('[data-component="tabs"]') === rootEl
      );
      this.panes = Array.from(rootEl.querySelectorAll(":scope [data-tab-pane]")).filter(
        (pane) => pane.closest('[data-component="tabs"]') === rootEl
      );
      this.prevBtn = rootEl.querySelector("[data-tab-prev]");
      this.nextBtn = rootEl.querySelector("[data-tab-next]");
      this.activeKey = "";

      this.syncReloadLinks();
      this.bindEvents();
      this.hydrateInitial();
    }

    buildTabUrl(key) {
      try {
        const url = new URL(window.location.href);
        url.searchParams.set(this.syncUrlParam, key);
        return url.toString();
      } catch (e) {
        return `?${this.syncUrlParam}=${encodeURIComponent(key)}`;
      }
    }

    syncReloadLinks() {
      if (this.mode !== "reload") return;
      this.buttons.forEach((btn) => {
        const key = btn.getAttribute("data-tab-key");
        if (btn.tagName === "A" && key) {
          btn.setAttribute("href", this.buildTabUrl(key));
        }
      });
    }

    bindEvents() {
      this.buttons.forEach((btn, idx) => {
        btn.addEventListener("click", (e) => {
          const key = btn.getAttribute("data-tab-key");
          if (this.mode === "reload") {
            e.preventDefault();
            if (key === this.activeKey) return;
            const targetUrl = (btn.tagName === "A" && btn.getAttribute("href")) ? btn.href : this.buildTabUrl(key);
            if (window.GaminoApp && typeof window.GaminoApp.navigateTo === "function") {
              window.GaminoApp.navigateTo(targetUrl);
            } else {
              window.location.href = targetUrl;
            }
            return;
          }
          if (btn.tagName === "A" && btn.getAttribute("href") && !btn.getAttribute("href").startsWith("#")) {
            return;
          }
          e.preventDefault();
          this.activate(key, { updateUrl: true, emit: true });
        });

        btn.addEventListener("keydown", (e) => {
          const isRTL = document.documentElement.getAttribute("dir") === "rtl";
          const isVertical = this.orientation === "vertical";
          let nextIdx = null;
          if (isVertical) {
            if (e.key === "ArrowDown") nextIdx = idx + 1;
            else if (e.key === "ArrowUp") nextIdx = idx - 1;
          } else {
            if (e.key === "ArrowRight") nextIdx = isRTL ? idx - 1 : idx + 1;
            else if (e.key === "ArrowLeft") nextIdx = isRTL ? idx + 1 : idx - 1;
          }
          if (e.key === "Home") nextIdx = 0;
          else if (e.key === "End") nextIdx = this.buttons.length - 1;

          if (nextIdx !== null && this.buttons.length > 0) {
            e.preventDefault();
            const wrapped = (nextIdx + this.buttons.length) % this.buttons.length;
            const targetBtn = this.buttons[wrapped];
            targetBtn.focus();
            if (this.mode !== "reload") {
              this.activate(targetBtn.getAttribute("data-tab-key"), { updateUrl: true, emit: true });
            }
          }
        });
      });

      this.prevBtn?.addEventListener("click", () => {
        const curIdx = this.getActiveIndex();
        if (curIdx > 0) {
          this.activate(this.buttons[curIdx - 1].getAttribute("data-tab-key"), { updateUrl: true, emit: true });
        }
      });

      this.nextBtn?.addEventListener("click", () => {
        const curIdx = this.getActiveIndex();
        if (curIdx < this.buttons.length - 1) {
          this.activate(this.buttons[curIdx + 1].getAttribute("data-tab-key"), { updateUrl: true, emit: true });
        }
      });
    }

    hydrateInitial() {
      let initialKey = "";
      if (this.syncUrlParam) {
        const urlParams = new URLSearchParams(window.location.search);
        const fromUrl = urlParams.get(this.syncUrlParam);
        if (fromUrl && this.buttons.some((b) => b.getAttribute("data-tab-key") === fromUrl)) {
          initialKey = fromUrl;
        }
      }
      if (!initialKey) {
        const activeBtn = this.buttons.find((b) => b.classList.contains("active")) || this.buttons[0];
        initialKey = activeBtn ? activeBtn.getAttribute("data-tab-key") : "";
      }
      if (initialKey) {
        this.activate(initialKey, { updateUrl: false, emit: false });
      }
    }

    getActiveIndex() {
      return this.buttons.findIndex((b) => b.getAttribute("data-tab-key") === this.activeKey);
    }

    activate(key, opts = { updateUrl: true, emit: true }) {
      const targetBtn = this.buttons.find((b) => b.getAttribute("data-tab-key") === key);
      if (!targetBtn) return false;

      this.activeKey = key;
      const idx = this.buttons.indexOf(targetBtn);

      this.buttons.forEach((btn) => {
        const isActive = btn === targetBtn;
        btn.classList.toggle("active", isActive);
        btn.setAttribute("aria-selected", isActive ? "true" : "false");
        btn.setAttribute("tabindex", isActive ? "0" : "-1");
      });

      let activePane = null;
      this.panes.forEach((pane) => {
        const isMatch = pane.getAttribute("data-tab-pane") === key;
        pane.classList.toggle("active", isMatch);
        pane.hidden = !isMatch;
        if (isMatch) activePane = pane;
      });

      if (this.prevBtn) this.prevBtn.disabled = idx <= 0;
      if (this.nextBtn) this.nextBtn.disabled = idx >= this.buttons.length - 1;

      if (opts.updateUrl && this.syncUrlParam && window.history && window.history.replaceState) {
        try {
          const url = new URL(window.location.href);
          url.searchParams.set(this.syncUrlParam, key);
          window.history.replaceState({}, "", url.toString());
        } catch (e) {}
      }

      if (opts.emit) {
        this.root.dispatchEvent(
          new CustomEvent("gamino:tabchange", {
            bubbles: true,
            detail: { tabsId: this.id, key, index: idx, button: targetBtn, pane: activePane }
          })
        );
      }

      return true;
    }

    setTabError(key, hasError) {
      const btn = this.buttons.find((b) => b.getAttribute("data-tab-key") === key);
      if (btn) btn.classList.toggle("has-error", Boolean(hasError));
    }

    clearErrors() {
      this.buttons.forEach((b) => b.classList.remove("has-error"));
    }
  }

  function initAllGaminoTabs() {
    document.querySelectorAll('[data-component="tabs"]').forEach((el) => {
      if (el._gaminoTabs) return;
      const inst = new GaminoTabsInstance(el);
      el._gaminoTabs = inst;
      tabInstances.set(inst.id, inst);
    });
  }

  const GaminoTabs = {
    init: initAllGaminoTabs,

    getInstance(idOrEl) {
      if (typeof idOrEl === "string") return tabInstances.get(idOrEl) || null;
      return idOrEl && idOrEl._gaminoTabs ? idOrEl._gaminoTabs : null;
    },

    activate(idOrEl, key, opts) {
      const inst = this.getInstance(idOrEl);
      return inst ? inst.activate(key, opts) : false;
    },

    focusFirstInvalidTab(formEl) {
      if (!formEl) return false;
      const tabsEl = formEl.querySelector('[data-component="tabs"]');
      if (!tabsEl || !tabsEl._gaminoTabs) return false;
      const inst = tabsEl._gaminoTabs;
      let firstInvalidKey = null;
      let firstInvalidField = null;

      inst.panes.forEach((pane) => {
        const key = pane.getAttribute("data-tab-pane");
        const invalidEl = pane.querySelector(":invalid");
        inst.setTabError(key, Boolean(invalidEl));
        if (invalidEl && !firstInvalidKey) {
          firstInvalidKey = key;
          firstInvalidField = invalidEl;
        }
      });

      if (firstInvalidKey) {
        inst.activate(firstInvalidKey, { updateUrl: true, emit: true });
        if (firstInvalidField && typeof firstInvalidField.focus === "function") {
          setTimeout(() => firstInvalidField.focus(), 60);
        }
        return true;
      }
      return false;
    },

    syncFormTabErrors(formEl) {
      if (!formEl) return;
      const tabsEl = formEl.querySelector('[data-component="tabs"]');
      if (!tabsEl || !tabsEl._gaminoTabs) return;
      const inst = tabsEl._gaminoTabs;
      inst.panes.forEach((pane) => {
        const key = pane.getAttribute("data-tab-pane");
        inst.setTabError(key, Boolean(pane.querySelector(":invalid")));
      });
    }
  };

  window.GaminoTabs = GaminoTabs;

  /* ========================================================================
     5. GAMINOFILTERS — Collapsible Filter Card Controller (Laravel Blade Ready)
        - Declarative [data-component="filter-card"] with Bootstrap .collapse
        - Control initial state via:
            data-filter-open="true"  -> always open on load
            data-filter-open="false" -> always closed on load
            data-filter-open="auto"  -> open if any filter is active, else closed
        - Server-side Blade override: adding class="collapse show" also works
        - Programmatic API: GaminoComponents.filters.open / close / toggle / syncAutoState
     ======================================================================== */
  const filterCardInstances = [];

  class GaminoFilterCardInstance {
    constructor(cardEl) {
      this.card = cardEl;
      this.toggleBtn = cardEl.querySelector('[data-bs-toggle="collapse"]');
      const targetSel = this.toggleBtn?.getAttribute("data-bs-target") || this.toggleBtn?.getAttribute("href");
      this.collapseEl =
        cardEl.querySelector("[data-filter-collapse]") ||
        (targetSel ? document.querySelector(targetSel) : null) ||
        cardEl.querySelector(".collapse");
      this.stateLabelEl = cardEl.querySelector("[data-filter-state-label]");
      this.formEl = cardEl.querySelector('[data-component="filter-form"]') || cardEl.querySelector("form");
      this.mode = (cardEl.getAttribute("data-filter-open") || "auto").toLowerCase();

      if (!this.collapseEl) return;

      this.bindEvents();
      this.applyInitialState();
    }

    isOpen() {
      return Boolean(this.collapseEl && this.collapseEl.classList.contains("show"));
    }

    hasActiveFormValues() {
      if (!this.formEl) return false;
      const fields = this.formEl.querySelectorAll("input, select, textarea");
      for (const field of fields) {
        if (field.disabled || field.type === "hidden" || field.type === "submit" || field.type === "button") continue;
        if (field.name === "per_page" || field.hasAttribute("data-filter-ignore")) continue;
        if (field.type === "checkbox" || field.type === "radio") {
          if (field.checked && !field.defaultChecked) return true;
        } else {
          const val = (field.value || "").trim();
          const defVal = field.getAttribute("data-default-value") ?? (field.tagName === "SELECT" ? "all" : "");
          if (val !== "" && val !== defVal) return true;
        }
      }
      return false;
    }

    syncStateLabel(openState) {
      const expanded = typeof openState === "boolean" ? openState : this.isOpen();
      if (this.toggleBtn) {
        this.toggleBtn.setAttribute("aria-expanded", expanded ? "true" : "false");
        this.toggleBtn.classList.toggle("collapsed", !expanded);
      }
      if (this.stateLabelEl) {
        const isFa = window.GaminoApp ? window.GaminoApp.isFa() : true;
        this.stateLabelEl.textContent = expanded
          ? isFa ? "بستن فیلترها" : "Hide filters"
          : isFa ? "نمایش فیلترها" : "Show filters";
      }
    }

    setOpen(shouldOpen, animate = true) {
      if (!this.collapseEl) return;
      const target = Boolean(shouldOpen);
      if (animate && window.bootstrap && window.bootstrap.Collapse) {
        const inst = window.bootstrap.Collapse.getOrCreateInstance(this.collapseEl, { toggle: false });
        if (target) inst.show();
        else inst.hide();
      } else {
        this.collapseEl.classList.remove("collapsing");
        this.collapseEl.classList.toggle("show", target);
        this.syncStateLabel(target);
      }
    }

    setHasActiveFilters(hasActive) {
      this.card.classList.toggle("has-active-filters", Boolean(hasActive));
    }

    syncAutoState(hasActive, animate = false) {
      this.setHasActiveFilters(hasActive);
      if (this.mode === "true") {
        this.setOpen(true, animate);
      } else if (this.mode === "false") {
        this.setOpen(false, animate);
      } else {
        const serverForcedShow = this.collapseEl.hasAttribute("data-server-open");
        this.setOpen(Boolean(hasActive || serverForcedShow), animate);
      }
    }

    applyInitialState() {
      if (this.collapseEl.classList.contains("show")) {
        this.collapseEl.setAttribute("data-server-open", "1");
      }
      if (this.mode === "true") {
        this.setOpen(true, false);
      } else if (this.mode === "false") {
        this.setOpen(false, false);
      } else {
        const shouldOpen = this.collapseEl.classList.contains("show") || this.hasActiveFormValues();
        this.setOpen(shouldOpen, false);
      }
      this.syncStateLabel();
    }

    bindEvents() {
      this.collapseEl.addEventListener("show.bs.collapse", () => this.syncStateLabel(true));
      this.collapseEl.addEventListener("shown.bs.collapse", () => this.syncStateLabel(true));
      this.collapseEl.addEventListener("hide.bs.collapse", () => this.syncStateLabel(false));
      this.collapseEl.addEventListener("hidden.bs.collapse", () => this.syncStateLabel(false));
    }
  }

  function initAllFilterCards() {
    document.querySelectorAll('[data-component="filter-card"]').forEach((el) => {
      if (el._gaminoFilterCard) {
        el._gaminoFilterCard.syncStateLabel();
        return;
      }
      const inst = new GaminoFilterCardInstance(el);
      el._gaminoFilterCard = inst;
      filterCardInstances.push(inst);
    });
  }

  window.addEventListener("gamino:dirchange", () => {
    filterCardInstances.forEach((inst) => inst.syncStateLabel());
  });

  const GaminoFilterCards = {
    init: initAllFilterCards,
    getInstance(el) {
      const card = typeof el === "string" ? document.querySelector(el) : el;
      return card && card._gaminoFilterCard ? card._gaminoFilterCard : null;
    },
    open(el, animate = true) {
      this.getInstance(el)?.setOpen(true, animate);
    },
    close(el, animate = true) {
      this.getInstance(el)?.setOpen(false, animate);
    },
    toggle(el) {
      const inst = this.getInstance(el);
      if (inst) inst.setOpen(!inst.isOpen(), true);
    },
    setHasActiveFilters(el, hasActive) {
      this.getInstance(el)?.setHasActiveFilters(hasActive);
    },
    syncAutoState(el, hasActive, animate = false) {
      this.getInstance(el)?.syncAutoState(hasActive, animate);
    }
  };

  const GaminoComponents = {
    openLightbox,
    refreshSelects: initAllGaminoSelects,
    tabs: GaminoTabs,
    filters: GaminoFilterCards,
    init() {
      initAllGaminoSelects();
      initAvatarUploaders();
      initCoverUploaders();
      initGalleryUploaders();
      initDocumentUploaders();
      initExtraControls();
      initAllGaminoTabs();
      initAllFilterCards();
    }
  };

  window.GaminoComponents = GaminoComponents;

  document.addEventListener("DOMContentLoaded", () => {
    GaminoComponents.init();
  });
})(window, document);
