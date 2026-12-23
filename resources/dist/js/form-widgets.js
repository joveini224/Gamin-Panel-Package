(function () {
  "use strict";

  function slugify(value) {
    return String(value || "")
      .trim()
      .toLowerCase()
      .replace(/[\u200c\s_]+/g, "-")
      .replace(/[^\p{L}\p{N}-]+/gu, "")
      .replace(/-+/g, "-")
      .replace(/^-+|-+$/g, "");
  }

  function toLatinDigits(str) {
    return String(str || "").replace(/[۰-۹٠-٩]/g, function (d) {
      var code = d.charCodeAt(0);
      return String(code >= 1776 ? code - 1776 : code - 1632);
    });
  }

  function jalaliToGregorian(jy, jm, jd) {
    jy = parseInt(jy, 10) + 1595;
    jm = parseInt(jm, 10);
    jd = parseInt(jd, 10);
    var days = -355668 + (365 * jy) + (Math.floor(jy / 33) * 8) + Math.floor(((jy % 33) + 3) / 4) + jd + (jm < 7 ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
    var gy = 400 * Math.floor(days / 146097);
    days %= 146097;
    if (days > 36524) {
      gy += 100 * Math.floor(--days / 36524);
      days %= 36524;
      if (days >= 365) days++;
    }
    gy += 4 * Math.floor(days / 1461);
    days %= 1461;
    if (days > 365) {
      gy += Math.floor((days - 1) / 365);
      days = (days - 1) % 365;
    }
    var gd = days + 1;
    var salA = [0, 31, ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    var gm = 0;
    for (gm = 1; gm <= 12 && gd > salA[gm]; gm++) {
      gd -= salA[gm];
    }
    return [gy, gm, gd];
  }

  function pad2(n) {
    return String(n).padStart(2, "0");
  }

  function parseJalaliDisplayToIso(displayValue, isDateTime) {
    var clean = toLatinDigits(displayValue).trim();
    if (!clean) return "";
    var m = clean.match(/^(1[234]\d{2})[\/\-](\d{1,2})[\/\-](\d{1,2})(?:[\sT](\d{1,2}):(\d{1,2})(?::(\d{1,2}))?)?$/);
    if (!m) return clean;
    var g = jalaliToGregorian(m[1], m[2], m[3]);
    var isoDate = g[0] + "-" + pad2(g[1]) + "-" + pad2(g[2]);
    if (isDateTime) {
      var hh = m[4] !== undefined ? pad2(m[4]) : "00";
      var mm = m[5] !== undefined ? pad2(m[5]) : "00";
      return isoDate + " " + hh + ":" + mm + ":00";
    }
    return isoDate;
  }

  function initJalaliPickers(root) {
    if (window.jalaliDatepicker && !window.__gaminoJdpStarted) {
      window.__gaminoJdpStarted = true;
      window.jalaliDatepicker.startWatch({
        time: true,
        autoShow: true,
        autoHide: true,
        hideAfterChange: true,
        showTodayBtn: true,
        showEmptyBtn: true
      });
    }

    root.querySelectorAll("[data-jalali-picker]").forEach(function (wrapper) {
      if (wrapper.dataset.gaminoJdpInit === "1") return;
      wrapper.dataset.gaminoJdpInit = "1";

      var hidden = wrapper.querySelector("[data-jalali-hidden]");
      var display = wrapper.querySelector("[data-jalali-display]");
      var clearBtn = wrapper.querySelector("[data-jalali-clear]");
      var isDateTime = wrapper.getAttribute("data-jalali-mode") === "datetime";
      if (!hidden || !display) return;

      function syncHidden() {
        hidden.value = parseJalaliDisplayToIso(display.value, isDateTime);
        hidden.dispatchEvent(new Event("change", { bubbles: true }));
      }

      display.addEventListener("change", syncHidden);
      display.addEventListener("input", syncHidden);
      display.addEventListener("blur", syncHidden);

      if (clearBtn) {
        clearBtn.addEventListener("click", function () {
          display.value = "";
          hidden.value = "";
          hidden.dispatchEvent(new Event("change", { bubbles: true }));
        });
      }

      var form = wrapper.closest("form");
      if (form) {
        form.addEventListener("submit", syncHidden);
      }
    });
  }

  function initLocaleSwitchers(root) {
    root.querySelectorAll("[data-locale-switcher]").forEach(function (switcher) {
      if (switcher.dataset.gaminoLocaleInit === "1") return;
      switcher.dataset.gaminoLocaleInit = "1";

      var scope = switcher.getAttribute("data-locale-switcher") || "default";

      function activate(locale) {
        switcher.setAttribute("data-active-locale", locale);
        switcher.querySelectorAll("[data-locale-btn]").forEach(function (btn) {
          var isMatch = btn.getAttribute("data-locale-btn") === locale;
          btn.classList.toggle("btn-primary", isMatch);
          btn.classList.toggle("active", isMatch);
          btn.classList.toggle("btn-outline-secondary", !isMatch);
          btn.setAttribute("aria-pressed", isMatch ? "true" : "false");
        });

        document.querySelectorAll('[data-locale-scope="' + scope + '"][data-locale-pane]').forEach(function (pane) {
          var isMatch = pane.getAttribute("data-locale-pane") === locale;
          pane.classList.toggle("d-none", !isMatch);
        });
      }

      switcher.addEventListener("click", function (e) {
        var btn = e.target.closest("[data-locale-btn]");
        if (!btn) return;
        e.preventDefault();
        activate(btn.getAttribute("data-locale-btn"));
      });
    });
  }

  function initSlugWidgets(root) {
    root.querySelectorAll("[data-slug-wrapper]").forEach(function (wrapper) {
      if (wrapper.dataset.gaminoSlugInit === "1") return;
      wrapper.dataset.gaminoSlugInit = "1";

      var input = wrapper.querySelector("[data-slug-input]");
      var btn = wrapper.querySelector("[data-slug-generate]");
      if (!input) return;

      var sourceSelector = input.getAttribute("data-slug-source");
      var sourceEl = sourceSelector ? document.querySelector(sourceSelector) : null;
      var manuallyEdited = input.value.trim() !== "";

      input.addEventListener("input", function () {
        manuallyEdited = input.value.trim() !== "";
      });

      if (sourceEl) {
        sourceEl.addEventListener("input", function () {
          if (!manuallyEdited) {
            input.value = slugify(sourceEl.value);
          }
        });
      }

      if (btn && sourceEl) {
        btn.addEventListener("click", function () {
          input.value = slugify(sourceEl.value);
          manuallyEdited = false;
          input.dispatchEvent(new Event("change", { bubbles: true }));
        });
      }
    });
  }

  function initTagsWidgets(root) {
    root.querySelectorAll("[data-tags-widget]").forEach(function (widget) {
      if (widget.dataset.gaminoTagsInit === "1") return;
      widget.dataset.gaminoTagsInit = "1";

      var hidden = widget.querySelector("[data-tags-hidden]");
      var list = widget.querySelector("[data-tags-list]");
      var entry = widget.querySelector("[data-tags-entry]");
      var box = widget.querySelector("[data-tags-box]");
      if (!hidden || !list || !entry) return;

      function syncHidden() {
        var values = [];
        list.querySelectorAll("[data-tag-value]").forEach(function (el) {
          var v = (el.getAttribute("data-tag-value") || "").trim();
          if (v && values.indexOf(v) === -1) values.push(v);
        });
        hidden.value = values.join(",");
        hidden.dispatchEvent(new Event("change", { bubbles: true }));
      }

      function addTag(raw) {
        var parts = String(raw || "").split(/[،,]/);
        parts.forEach(function (part) {
          var val = part.trim();
          if (!val) return;
          var exists = Array.prototype.some.call(
            list.querySelectorAll("[data-tag-value]"),
            function (el) { return el.getAttribute("data-tag-value") === val; }
          );
          if (exists) return;

          var chip = document.createElement("span");
          chip.className = "badge text-bg-primary d-inline-flex align-items-center gap-1 gamino-tag-chip";
          chip.setAttribute("data-tag-value", val);

          var label = document.createElement("span");
          label.textContent = val;

          var removeBtn = document.createElement("button");
          removeBtn.type = "button";
          removeBtn.className = "btn-close btn-close-white";
          removeBtn.style.fontSize = "0.55rem";
          removeBtn.setAttribute("data-tag-remove", "");

          chip.appendChild(label);
          chip.appendChild(removeBtn);
          list.appendChild(chip);
        });
        syncHidden();
      }

      list.addEventListener("click", function (e) {
        var removeBtn = e.target.closest("[data-tag-remove]");
        if (!removeBtn) return;
        var chip = removeBtn.closest("[data-tag-value]");
        if (chip) {
          chip.remove();
          syncHidden();
        }
      });

      entry.addEventListener("keydown", function (e) {
        if (e.key === "Enter" || e.key === "," || e.key === "،") {
          e.preventDefault();
          if (entry.value.trim() !== "") {
            addTag(entry.value);
            entry.value = "";
          }
        } else if (e.key === "Backspace" && entry.value === "") {
          var chips = list.querySelectorAll("[data-tag-value]");
          if (chips.length > 0) {
            chips[chips.length - 1].remove();
            syncHidden();
          }
        }
      });

      entry.addEventListener("blur", function () {
        if (entry.value.trim() !== "") {
          addTag(entry.value);
          entry.value = "";
        }
      });

      if (box) {
        box.addEventListener("click", function () {
          entry.focus();
        });
      }
    });
  }

  var activeImageCallback = null;

  function setupEditorImageModal() {
    if (window.__gaminoEdImgInit) return;
    var modalEl = document.getElementById("gaminoEditorImageModal");
    if (!modalEl || !window.bootstrap) return;
    window.__gaminoEdImgInit = true;

    var bsModal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
    var urlInput = modalEl.querySelector("[data-ed-img-url]");
    var altInput = modalEl.querySelector("[data-ed-img-alt]");
    var previewBox = modalEl.querySelector("[data-ed-img-preview-box]");
    var previewImg = modalEl.querySelector("[data-ed-img-preview]");
    var browseBtn = modalEl.querySelector("[data-ed-img-browse]");
    var insertBtn = modalEl.querySelector("[data-ed-img-insert]");

    function updatePreview() {
      var val = (urlInput.value || "").trim();
      if (val) {
        previewImg.src = val;
        previewBox.classList.remove("d-none");
      } else {
        previewImg.src = "";
        previewBox.classList.add("d-none");
      }
    }

    urlInput.addEventListener("input", updatePreview);
    urlInput.addEventListener("change", updatePreview);

    if (browseBtn) {
      browseBtn.addEventListener("click", function () {
        if (window.GaminoMedia && typeof window.GaminoMedia.open === "function") {
          window.GaminoMedia.open({
            type: "image",
            multiple: false,
            onSelect: function (files) {
              var first = Array.isArray(files) ? files[0] : files;
              if (first && first.url) {
                urlInput.value = first.url;
                if (!altInput.value && first.original_name) {
                  altInput.value = first.original_name;
                }
                updatePreview();
              }
            }
          });
        }
      });
    }

    insertBtn.addEventListener("click", function () {
      var url = (urlInput.value || "").trim();
      var alt = (altInput.value || "").trim();
      if (url && typeof activeImageCallback === "function") {
        activeImageCallback(url, alt);
      }
      bsModal.hide();
    });

    window.GaminoOpenEditorImageModal = function (onInsert) {
      activeImageCallback = onInsert;
      urlInput.value = "";
      altInput.value = "";
      updatePreview();
      bsModal.show();
    };
  }

  var activeMediaCallback = null;

  function setupEditorMediaModal() {
    if (window.__gaminoEdMediaInit) return;
    var modalEl = document.getElementById("gaminoEditorMediaModal");
    if (!modalEl || !window.bootstrap) return;
    window.__gaminoEdMediaInit = true;

    var bsModal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
    var urlInput = modalEl.querySelector("[data-ed-media-url]");
    var titleInput = modalEl.querySelector("[data-ed-media-title]");
    var mimeInput = modalEl.querySelector("[data-ed-media-mime]");
    var browseBtn = modalEl.querySelector("[data-ed-media-browse]");
    var insertBtn = modalEl.querySelector("[data-ed-media-insert]");

    if (browseBtn) {
      browseBtn.addEventListener("click", function () {
        if (window.GaminoMedia && typeof window.GaminoMedia.open === "function") {
          window.GaminoMedia.open({
            multiple: false,
            onSelect: function (files) {
              var first = Array.isArray(files) ? files[0] : files;
              if (first && first.url) {
                urlInput.value = first.url;
                if (!titleInput.value && first.original_name) {
                  titleInput.value = first.original_name;
                }
                if (mimeInput) {
                  mimeInput.value = first.mime_type || "";
                }
              }
            }
          });
        }
      });
    }

    urlInput.addEventListener("input", function () {
      if (mimeInput) mimeInput.value = "";
    });

    insertBtn.addEventListener("click", function () {
      var url = (urlInput.value || "").trim();
      var title = (titleInput.value || "").trim();
      var mime = (mimeInput ? mimeInput.value : "").trim();
      if (url && typeof activeMediaCallback === "function") {
        activeMediaCallback(url, title, mime);
      }
      bsModal.hide();
    });

    window.GaminoOpenEditorMediaModal = function (onInsert) {
      activeMediaCallback = onInsert;
      urlInput.value = "";
      titleInput.value = "";
      if (mimeInput) mimeInput.value = "";
      bsModal.show();
    };
  }

  function buildEditorMediaHtml(url, title, mime) {
    var safeUrl = String(url).replace(/"/g, "&quot;");
    var safeTitle = String(title || url).replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
    var lowerUrl = String(url).toLowerCase();
    var lowerMime = String(mime || "").toLowerCase();

    // YouTube embed
    var ytMatch = String(url).match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]{6,})/);
    if (ytMatch) {
      return '<div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:8px;margin:1rem 0;"><iframe src="https://www.youtube.com/embed/' + ytMatch[1] + '" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allowfullscreen></iframe></div>';
    }

    // Aparat embed
    var aparatMatch = String(url).match(/aparat\.com\/v\/([a-zA-Z0-9_-]+)/);
    if (aparatMatch) {
      return '<div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:8px;margin:1rem 0;"><iframe src="https://www.aparat.com/video/video/embed/videohash/' + aparatMatch[1] + '/vt/frame" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allowfullscreen></iframe></div>';
    }

    // Video file
    if (lowerMime.indexOf("video/") === 0 || /\.(mp4|webm|ogg|mov)(\?|$)/i.test(lowerUrl)) {
      return '<p><video controls style="max-width:100%;height:auto;border-radius:8px;"><source src="' + safeUrl + '"' + (lowerMime ? ' type="' + lowerMime + '"' : '') + ' /></video></p>';
    }

    // Audio file
    if (lowerMime.indexOf("audio/") === 0 || /\.(mp3|wav|m4a|oga)(\?|$)/i.test(lowerUrl)) {
      return '<p><audio controls style="width:100%;"><source src="' + safeUrl + '"' + (lowerMime ? ' type="' + lowerMime + '"' : '') + ' /></audio></p>';
    }

    // Image file chosen through media modal
    if (lowerMime.indexOf("image/") === 0 || /\.(jpe?g|png|gif|webp|svg)(\?|$)/i.test(lowerUrl)) {
      return '<p><img src="' + safeUrl + '" alt="' + safeTitle + '" style="max-width:100%;height:auto;border-radius:8px;" /></p>';
    }

    // Fallback: downloadable file link (PDF, ZIP, DOCX, etc.)
    return '<p><a href="' + safeUrl + '" target="_blank" rel="noopener noreferrer">' + safeTitle + '</a></p>';
  }

  function initRichTextWidgets(root) {
    if (!window.SUNEDITOR) return;

    setupEditorImageModal();
    setupEditorMediaModal();

    var uiLocale = document.documentElement.getAttribute("lang") === "en" ? "en" : "fa";
    var langObj = (window.SUNEDITOR_LANG && (window.SUNEDITOR_LANG[uiLocale] || window.SUNEDITOR_LANG.fa || window.SUNEDITOR_LANG.en)) || undefined;

    var gaminoImagePlugin = {
      name: "gaminoImage",
      display: "command",
      title: uiLocale === "fa" ? "درج تصویر (فایل منیجر یا لینک)" : "Insert Image (File Manager or URL)",
      innerHTML: '<i class="bi bi-image" style="font-size: 1rem;"></i>',
      add: function (core, targetElement) {
        core.context.gaminoImage = { targetButton: targetElement };
      },
      action: function () {
        var core = this;
        if (typeof window.GaminoOpenEditorImageModal === "function") {
          window.GaminoOpenEditorImageModal(function (url, alt) {
            var safeUrl = String(url).replace(/"/g, "&quot;");
            var safeAlt = String(alt || "").replace(/"/g, "&quot;");
            var html = '<p><img src="' + safeUrl + '" alt="' + safeAlt + '" style="max-width:100%;height:auto;border-radius:8px;" /></p>';
            if (core.functions && typeof core.functions.insertHTML === "function") {
              core.functions.insertHTML(html, true, true);
            } else if (typeof core.insertHTML === "function") {
              core.insertHTML(html, true, true);
            }
          });
        }
      }
    };

    var gaminoMediaPlugin = {
      name: "gaminoMedia",
      display: "command",
      title: uiLocale === "fa" ? "درج رسانه (فایل منیجر یا لینک)" : "Insert Media (File Manager or URL)",
      innerHTML: '<i class="bi bi-camera-video" style="font-size: 1rem;"></i>',
      add: function (core, targetElement) {
        core.context.gaminoMedia = { targetButton: targetElement };
      },
      action: function () {
        var core = this;
        if (typeof window.GaminoOpenEditorMediaModal === "function") {
          window.GaminoOpenEditorMediaModal(function (url, title, mime) {
            var html = buildEditorMediaHtml(url, title, mime);
            if (core.functions && typeof core.functions.insertHTML === "function") {
              core.functions.insertHTML(html, true, true);
            } else if (typeof core.insertHTML === "function") {
              core.insertHTML(html, true, true);
            }
          });
        }
      }
    };

    root.querySelectorAll('textarea[data-rich-text="suneditor"]').forEach(function (textarea) {
      if (textarea.dataset.gaminoRtInit === "1") return;
      textarea.dataset.gaminoRtInit = "1";

      var dir = textarea.getAttribute("data-rt-dir") || document.documentElement.getAttribute("dir") || "rtl";
      var height = parseInt(textarea.getAttribute("data-rt-height") || "320", 10);

      var editor = window.SUNEDITOR.create(textarea, {
        lang: langObj,
        rtl: dir === "rtl",
        width: "100%",
        height: height,
        minHeight: "260px",
        placeholder: uiLocale === "fa" ? "متن خود را اینجا بنویسید..." : "Write your content here...",
        plugins: [gaminoImagePlugin, gaminoMediaPlugin],
        font: ["Vazirmatn", "Inter", "Tahoma", "Arial"],
        defaultStyle: dir === "rtl"
          ? "font-family: Vazirmatn, Tahoma, sans-serif; font-size: 14px; line-height: 1.9; direction: rtl; text-align: right;"
          : "font-family: Inter, system-ui, sans-serif; font-size: 14px; line-height: 1.75; direction: ltr; text-align: left;",
        buttonList: [
          ["undo", "redo"],
          ["formatBlock", "fontSize"],
          ["bold", "underline", "italic", "strike", "removeFormat"],
          ["fontColor", "hiliteColor"],
          ["align", "list", "outdent", "indent"],
          ["link", "gaminoImage", "gaminoMedia", "table", "blockquote", "horizontalRule"],
          ["fullScreen", "codeView"]
        ]
      });

      editor.onChange = function (contents) {
        textarea.value = contents;
      };

      var editableEl = editor.core && editor.core.context && editor.core.context.element && editor.core.context.element.wysiwyg;
      if (editableEl) {
        editableEl.setAttribute("dir", dir);
        editableEl.style.direction = dir;
        editableEl.style.textAlign = dir === "rtl" ? "right" : "left";
      }

      var toolbarEl = editor.core && editor.core.context && editor.core.context.element && editor.core.context.element.toolbar;
      if (toolbarEl && window.bootstrap && window.bootstrap.Tooltip) {
        toolbarEl.querySelectorAll("button.se-btn").forEach(function (btn) {
          var tipEl = btn.querySelector(".se-tooltip-text");
          var label = (tipEl && tipEl.textContent ? tipEl.textContent.trim() : "") || btn.getAttribute("aria-label") || btn.getAttribute("title") || "";
          if (label) {
            btn.removeAttribute("title");
            new window.bootstrap.Tooltip(btn, {
              title: label,
              placement: "top",
              container: "body",
              trigger: "hover"
            });
          }
        });
      }

      var form = textarea.closest("form");
      if (form) {
        form.addEventListener("submit", function () {
          textarea.value = editor.getContents();
        });
      }
    });
  }

  function initMediaPickerUrlMode(root) {
    root.querySelectorAll("[data-media-picker]").forEach(function (picker) {
      if (picker.dataset.gaminoUrlInit === "1") return;
      picker.dataset.gaminoUrlInit = "1";

      var toggleBtn = picker.querySelector("[data-media-picker-url-toggle]");
      var urlBox = picker.querySelector("[data-media-picker-url-box]");
      var urlInput = picker.querySelector("[data-media-picker-url-input]");
      var hiddenInput = picker.querySelector("[data-media-picker-input]");
      var thumbBox = picker.querySelector("[data-media-picker-thumb]");
      var labelEl = picker.querySelector("[data-media-picker-label]");
      var clearBtn = picker.querySelector("[data-media-picker-clear]");
      var openBtn = picker.querySelector("[data-media-picker-open]");

      if (!toggleBtn || !urlBox || !urlInput || !hiddenInput) return;

      toggleBtn.addEventListener("click", function () {
        urlBox.classList.toggle("d-none");
        if (!urlBox.classList.contains("d-none")) {
          urlInput.focus();
        }
      });

      if (openBtn) {
        openBtn.addEventListener("click", function () {
          urlInput.value = "";
          urlBox.classList.add("d-none");
        });
      }

      if (clearBtn) {
        clearBtn.addEventListener("click", function () {
          urlInput.value = "";
        });
      }

      function applyUrl() {
        var val = urlInput.value.trim();
        hiddenInput.value = val;
        if (val) {
          if (thumbBox) {
            var img = document.createElement("img");
            img.src = val;
            img.alt = val;
            img.className = "w-100 h-100 object-fit-contain";
            thumbBox.innerHTML = "";
            thumbBox.appendChild(img);
          }
          if (labelEl) {
            labelEl.classList.remove("text-muted");
            labelEl.textContent = val;
          }
          if (clearBtn) clearBtn.classList.remove("d-none");
        } else {
          if (thumbBox) thumbBox.innerHTML = '<i class="bi bi-image fs-4 text-secondary"></i>';
          if (labelEl) {
            labelEl.classList.add("text-muted");
            labelEl.textContent = picker.dataset.emptyLabel || "";
          }
          if (clearBtn) clearBtn.classList.add("d-none");
        }
      }

      urlInput.addEventListener("input", applyUrl);
      urlInput.addEventListener("change", applyUrl);
    });
  }

  function initRepeaterWidgets(root) {
    root.querySelectorAll("[data-repeater]").forEach(function (repeater) {
      if (repeater.dataset.gaminoRepeaterInit === "1") return;
      repeater.dataset.gaminoRepeaterInit = "1";

      var list = repeater.querySelector("[data-repeater-list]");
      var tpl = repeater.querySelector("[data-repeater-template]");
      var nextIndex = parseInt(repeater.getAttribute("data-repeater-next-index") || "0", 10);

      repeater.addEventListener("click", function (e) {
        if (e.target.closest("[data-repeater-add]")) {
          e.preventDefault();
          if (!tpl || !list) return;
          var html = tpl.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
          var temp = document.createElement("div");
          temp.innerHTML = html.trim();
          var node = temp.firstElementChild;
          if (node) {
            list.appendChild(node);
            initAll(node);
          }
          return;
        }

        var removeBtn = e.target.closest("[data-repeater-remove]");
        if (removeBtn) {
          e.preventDefault();
          var item = removeBtn.closest("[data-repeater-item]");
          if (item) item.remove();
          return;
        }

        var upBtn = e.target.closest("[data-repeater-up]");
        if (upBtn) {
          e.preventDefault();
          var cur = upBtn.closest("[data-repeater-item]");
          if (cur && cur.previousElementSibling) {
            cur.parentNode.insertBefore(cur, cur.previousElementSibling);
          }
          return;
        }

        var downBtn = e.target.closest("[data-repeater-down]");
        if (downBtn) {
          e.preventDefault();
          var curDown = downBtn.closest("[data-repeater-item]");
          if (curDown && curDown.nextElementSibling) {
            curDown.parentNode.insertBefore(curDown.nextElementSibling, curDown);
          }
        }
      });
    });
  }

  function initAll(root) {
    var scope = root || document;
    initLocaleSwitchers(scope);
    initJalaliPickers(scope);
    initSlugWidgets(scope);
    initTagsWidgets(scope);
    initRichTextWidgets(scope);
    initMediaPickerUrlMode(scope);
    initRepeaterWidgets(scope);
  }

  window.GaminoFormWidgets = {
    init: initAll,
    slugify: slugify,
    jalaliToGregorian: jalaliToGregorian,
    parseJalaliDisplayToIso: parseJalaliDisplayToIso
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () { initAll(document); });
  } else {
    initAll(document);
  }
})();
