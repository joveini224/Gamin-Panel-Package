/* ==========================================================================
   GaminoMedia — Reusable File Manager Modal API (Forms & CKEditor Ready)
   ========================================================================== */
(function (window, document) {
  "use strict";

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
  let currentOptions = {};
  let currentState = { page: 1, lastPage: 1, total: 0, search: "", folderId: "" };
  let currentFolders = [];
  let currentItems = [];
  let selectedMap = new Map();
  let bsModal = null;

  let cropperInstance = null;
  let cropObjectUrl = null;
  let cropQueue = [];
  let cropQueueIndex = 0;
  let cropReadyFiles = [];
  let cropCompleteCallback = null;
  let cropStandaloneModal = false;

  function getModalEl() {
    return document.getElementById("gaminoMediaModal");
  }

  function isFa() {
    if (window.GaminoApp && typeof window.GaminoApp.isFa === "function") {
      return window.GaminoApp.isFa();
    }
    return document.documentElement.getAttribute("lang") !== "en";
  }

  function getI18nMap() {
    const modalEl = getModalEl();
    if (!modalEl || !modalEl.dataset.i18n) return {};
    try {
      return JSON.parse(modalEl.dataset.i18n) || {};
    } catch {
      return {};
    }
  }

  function t(key, replacements = {}, fallback = "") {
    const dict = getI18nMap();
    let value = dict[key] || fallback;
    Object.entries(replacements).forEach(([k, v]) => {
      value = value.replaceAll(`:${k}`, String(v));
    });
    return value;
  }

  function escapeHtml(str) {
    return String(str ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#039;");
  }

  function showToast(message, variant = "success") {
    if (message && window.GaminoApp && typeof window.GaminoApp.toast === "function") {
      window.GaminoApp.toast(message, variant);
    }
  }

  function showAlert(message) {
    if (window.GaminoApp && typeof window.GaminoApp.toast === "function") {
      window.GaminoApp.toast(message, "danger");
      return;
    }
    const alertEl = document.getElementById("gaminoMediaModalAlert");
    if (!alertEl) return;
    alertEl.textContent = message;
    alertEl.classList.remove("d-none");
  }

  function clearAlert() {
    const alertEl = document.getElementById("gaminoMediaModalAlert");
    if (!alertEl) return;
    alertEl.textContent = "";
    alertEl.classList.add("d-none");
  }

  async function extractErrorMessage(response, fallback) {
    try {
      const data = await response.json();
      if (data?.errors) {
        const firstKey = Object.keys(data.errors)[0];
        if (firstKey && Array.isArray(data.errors[firstKey]) && data.errors[firstKey][0]) {
          return data.errors[firstKey][0];
        }
      }
      if (data?.message) return data.message;
    } catch {
      // ignore non-json responses
    }
    return fallback;
  }

  async function confirmDelete(message) {
    if (window.Swal && typeof window.Swal.fire === "function") {
      const result = await window.Swal.fire({
        title: t("confirmDeleteTitle", {}, "Confirm Delete"),
        text: message,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#dc3545",
        confirmButtonText: t("confirmDeleteBtn", {}, "Delete"),
        cancelButtonText: t("cancelBtn", {}, "Cancel"),
        reverseButtons: isFa(),
      });
      return Boolean(result.isConfirmed);
    }
    return window.confirm(message);
  }

  function parseAspectRatio(raw) {
    if (raw === undefined || raw === null || raw === "" || raw === "free") {
      return NaN;
    }
    if (typeof raw === "number") {
      return Number.isFinite(raw) && raw > 0 ? raw : NaN;
    }
    const str = String(raw).trim();
    if (str.includes("/")) {
      const [w, h] = str.split("/").map(Number);
      if (Number.isFinite(w) && Number.isFinite(h) && w > 0 && h > 0) {
        return w / h;
      }
      return NaN;
    }
    const num = Number(str);
    return Number.isFinite(num) && num > 0 ? num : NaN;
  }

  function isCropEnabled() {
    const modalEl = getModalEl();
    if (typeof currentOptions.crop === "boolean") {
      return currentOptions.crop;
    }
    return modalEl?.dataset.cropEnabled === "true";
  }

  function getConfiguredAspectRatioRaw() {
    const modalEl = getModalEl();
    if (currentOptions.cropAspectRatio !== undefined && currentOptions.cropAspectRatio !== null && currentOptions.cropAspectRatio !== "") {
      return String(currentOptions.cropAspectRatio);
    }
    return modalEl?.dataset.cropAspectRatio || "";
  }

  function buildFolderTree(folders) {
    const byParent = new Map();
    const byId = new Map();

    folders.forEach((f) => {
      const id = String(f.id);
      byId.set(id, f);
      const pid = f.parent_id ? String(f.parent_id) : "";
      if (!byParent.has(pid)) byParent.set(pid, []);
      byParent.get(pid).push(f);
    });

    const flattened = [];
    function walk(parentId, depth, visited = new Set()) {
      const children = byParent.get(parentId) || [];
      children.forEach((folder) => {
        const id = String(folder.id);
        if (visited.has(id)) return;
        visited.add(id);
        flattened.push({ ...folder, depth });
        walk(id, depth + 1, visited);
      });
    }

    walk("", 0);

    // Include any orphaned folders whose parent wasn't in the set
    folders.forEach((f) => {
      if (!flattened.some((item) => String(item.id) === String(f.id))) {
        flattened.push({ ...f, depth: 0 });
      }
    });

    return { flattened, byId };
  }

  function renderFolders(folders) {
    currentFolders = Array.isArray(folders) ? folders : [];
    const { flattened, byId } = buildFolderTree(currentFolders);
    const currentVal = String(currentState.folderId || "");
    const allLabel = t("allFolders", {}, getModalEl()?.dataset.allFoldersText || "All Files");

    // 1. Sync dropdown select
    const select = document.getElementById("gaminoMediaModalFolder");
    if (select) {
      select.innerHTML =
        `<option value="">${escapeHtml(allLabel)}</option>` +
        flattened
          .map((f) => {
            const prefix = f.depth > 0 ? `${"— ".repeat(f.depth)}` : "";
            return `<option value="${f.id}" ${String(f.id) === currentVal ? "selected" : ""}>${escapeHtml(prefix + f.name)}</option>`;
          })
          .join("");
    }

    // 2. Render sidebar folder tree
    const listEl = document.getElementById("gaminoMediaModalFolderList");
    if (listEl) {
      const deleteTitle = escapeHtml(t("deleteFolder", {}, "Delete folder"));
      const allActive = currentVal === "" ? "active" : "";

      let html = `
        <button type="button" class="list-group-item list-group-item-action d-flex align-items-center gap-2 rounded-2 border-0 px-2 py-2 small ${allActive}" data-modal-folder-select="">
          <i class="bi bi-grid"></i>
          <span class="text-truncate">${escapeHtml(allLabel)}</span>
        </button>`;

      flattened.forEach((f) => {
        const isActive = String(f.id) === currentVal;
        const padStyle = f.depth > 0 ? `style="padding-inline-start: ${0.5 + f.depth * 0.9}rem;"` : "";
        html += `
          <div class="d-flex align-items-center gap-1">
            <button type="button" class="list-group-item list-group-item-action d-flex align-items-center gap-2 rounded-2 border-0 px-2 py-2 small flex-grow-1 overflow-hidden ${isActive ? "active" : ""}" data-modal-folder-select="${f.id}" ${padStyle}>
              <i class="bi ${isActive ? "bi-folder2-open" : "bi-folder-fill"} flex-shrink-0"></i>
              <span class="text-truncate">${escapeHtml(f.name)}</span>
            </button>
            <button type="button" class="gamino-media-folder-delete-btn" data-modal-folder-delete="${f.id}" data-modal-folder-name="${escapeHtml(f.name)}" title="${deleteTitle}" aria-label="${deleteTitle}">
              <i class="bi bi-trash3"></i>
            </button>
          </div>`;
      });

      listEl.innerHTML = html;

      listEl.querySelectorAll("[data-modal-folder-select]").forEach((btn) => {
        btn.addEventListener("click", () => {
          const folderId = btn.getAttribute("data-modal-folder-select") || "";
          fetchMedia({ page: 1, folderId });
        });
      });

      listEl.querySelectorAll("[data-modal-folder-delete]").forEach((btn) => {
        btn.addEventListener("click", (e) => {
          e.stopPropagation();
          const folderId = btn.getAttribute("data-modal-folder-delete");
          const folderName = btn.getAttribute("data-modal-folder-name") || "";
          if (folderId) {
            deleteFolderFromModal(folderId, folderName);
          }
        });
      });
    }

    // 3. Render breadcrumb
    const breadcrumbWrap = document.getElementById("gaminoMediaModalBreadcrumbWrap");
    const breadcrumbEl = document.getElementById("gaminoMediaModalBreadcrumb");
    if (breadcrumbWrap && breadcrumbEl) {
      if (!currentVal) {
        breadcrumbWrap.classList.add("d-none");
        breadcrumbEl.innerHTML = "";
      } else {
        const trail = [];
        let cursor = byId.get(String(currentVal));
        const guard = new Set();
        while (cursor && !guard.has(String(cursor.id))) {
          guard.add(String(cursor.id));
          trail.unshift(cursor);
          cursor = cursor.parent_id ? byId.get(String(cursor.parent_id)) : null;
        }

        const crumbs = [
          `<li class="breadcrumb-item"><a href="#" class="text-decoration-none" data-breadcrumb-folder="">${escapeHtml(allLabel)}</a></li>`,
          ...trail.map((f, idx) =>
            idx === trail.length - 1
              ? `<li class="breadcrumb-item active" aria-current="page">${escapeHtml(f.name)}</li>`
              : `<li class="breadcrumb-item"><a href="#" class="text-decoration-none" data-breadcrumb-folder="${f.id}">${escapeHtml(f.name)}</a></li>`
          ),
        ];

        breadcrumbEl.innerHTML = crumbs.join("");
        breadcrumbWrap.classList.remove("d-none");

        breadcrumbEl.querySelectorAll("[data-breadcrumb-folder]").forEach((link) => {
          link.addEventListener("click", (e) => {
            e.preventDefault();
            const fid = link.getAttribute("data-breadcrumb-folder") || "";
            fetchMedia({ page: 1, folderId: fid });
          });
        });
      }
    }
  }

  async function fetchMedia(overrides = {}) {
    const modalEl = getModalEl();
    if (!modalEl) return;

    clearAlert();
    currentState = { ...currentState, ...overrides };

    const grid = document.getElementById("gaminoMediaModalGrid");
    if (grid) {
      grid.innerHTML = `<div class="col-12 text-center py-5 text-muted small">${escapeHtml(t("loading", {}, modalEl.dataset.loadingText || "Loading..."))}</div>`;
    }

    const url = new URL(modalEl.dataset.indexUrl, window.location.origin);
    const params = {
      page: currentState.page,
      search: currentState.search,
      folder_id: currentState.folderId,
      type: currentOptions.type || "",
      visibility: currentOptions.visibility || "",
    };

    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== "") {
        url.searchParams.set(key, String(value));
      }
    });

    const response = await fetch(url.toString(), {
      headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
    });

    if (!response.ok) return;
    const payload = await response.json();

    renderFolders(payload.folders || []);
    updatePagination(payload.meta || { current_page: 1, last_page: 1, total: 0 });
    renderGrid(payload.data || []);
  }

  function updatePagination(meta) {
    const modalEl = getModalEl();
    const prevBtn = document.getElementById("gaminoMediaModalPrevBtn");
    const nextBtn = document.getElementById("gaminoMediaModalNextBtn");
    const pageInfo = document.getElementById("gaminoMediaModalPageInfo");

    currentState.page = Number(meta.current_page || 1);
    currentState.lastPage = Number(meta.last_page || 1);
    currentState.total = Number(meta.total || 0);

    if (prevBtn) prevBtn.disabled = currentState.page <= 1;
    if (nextBtn) nextBtn.disabled = currentState.page >= currentState.lastPage;

    if (pageInfo) {
      const tpl = t(
        "paginationTemplate",
        { current: currentState.page, last: currentState.lastPage, total: currentState.total },
        modalEl?.dataset.paginationTemplate || ":current / :last (:total)"
      );
      pageInfo.textContent = tpl
        .replace(":current", String(currentState.page))
        .replace(":last", String(currentState.lastPage))
        .replace(":total", String(currentState.total));
    }
  }

  function renderGrid(items) {
    currentItems = Array.isArray(items) ? items : [];
    const modalEl = getModalEl();
    const grid = document.getElementById("gaminoMediaModalGrid");
    if (!grid) return;

    if (!currentItems.length) {
      grid.innerHTML = `<div class="col-12 text-center py-5 text-muted small">${escapeHtml(t("empty", {}, modalEl?.dataset.emptyText || "No files"))}</div>`;
      return;
    }

    const deleteLabel = escapeHtml(t("delete", {}, "Delete"));

    grid.innerHTML = currentItems
      .map((item) => {
        const itemId = String(item.id);
        const isSelected = selectedMap.has(itemId);
        const safeName = escapeHtml(item.original_name);
        const safeAlt = escapeHtml(item.alt || item.original_name || "");
        const preview = item.is_image
          ? `<img src="${escapeHtml(item.thumb_url || item.url)}" alt="${safeAlt}" class="w-100 h-100 object-fit-contain" loading="lazy" />`
          : `<div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted"><i class="bi bi-file-earmark fs-2"></i><span class="small text-uppercase">${escapeHtml(item.extension)}</span></div>`;

        return `
          <div class="col-6 col-sm-4 col-md-4 col-xl-3">
            <div class="card h-100 position-relative gamino-media-card ${isSelected ? "border-primary border-2 shadow-sm" : ""}" data-media-card-id="${item.id}">
              <div class="bg-body-tertiary d-flex align-items-center justify-content-center p-2 overflow-hidden position-relative" style="height:135px;">
                ${preview}
                ${isSelected ? `<span class="gamino-media-check-badge"><i class="bi bi-check-lg"></i></span>` : ""}
                <button
                  type="button"
                  class="gamino-media-delete-btn"
                  data-media-delete-id="${item.id}"
                  data-media-delete-name="${safeName}"
                  title="${deleteLabel}"
                  aria-label="${deleteLabel}"
                >
                  <i class="bi bi-trash3"></i>
                </button>
              </div>
              <div class="card-body p-2">
                <div class="small fw-medium text-truncate" title="${safeName}">${safeName}</div>
                <div class="text-muted ltr-inline" style="font-size:0.72rem;">${escapeHtml(item.human_size)}</div>
              </div>
            </div>
          </div>`;
      })
      .join("");

    grid.querySelectorAll("[data-media-card-id]").forEach((card) => {
      card.addEventListener("click", () => {
        const id = String(card.getAttribute("data-media-card-id") || "");
        const item = currentItems.find((i) => String(i.id) === id);
        if (!item) return;

        if (!currentOptions.multiple) {
          selectedMap.clear();
          selectedMap.set(id, item);
        } else if (selectedMap.has(id)) {
          selectedMap.delete(id);
        } else {
          selectedMap.set(id, item);
        }

        renderGrid(currentItems);
        updateConfirmButton();
      });
    });

    grid.querySelectorAll("[data-media-delete-id]").forEach((btn) => {
      btn.addEventListener("click", (e) => {
        e.stopPropagation();
        const id = String(btn.getAttribute("data-media-delete-id") || "");
        const name = btn.getAttribute("data-media-delete-name") || "";
        if (id) {
          deleteMediaFromModal(id, name);
        }
      });
    });
  }

  function updateConfirmButton() {
    const btn = document.getElementById("gaminoMediaModalConfirmBtn");
    if (btn) btn.disabled = selectedMap.size === 0;
  }

  async function deleteMediaFromModal(mediaId, mediaName) {
    const modalEl = getModalEl();
    const template = modalEl?.dataset.destroyUrlTemplate;
    if (!template) return;

    const confirmed = await confirmDelete(
      t("confirmDeleteFile", { name: mediaName }, `Are you sure you want to delete "${mediaName}"?`)
    );
    if (!confirmed) return;

    clearAlert();
    const url = template.replace("__ID__", String(mediaId));
    const response = await fetch(url, {
      method: "DELETE",
      headers: {
        Accept: "application/json",
        "X-CSRF-TOKEN": csrfToken,
        "X-Requested-With": "XMLHttpRequest",
      },
    });

    if (!response.ok) {
      const msg = await extractErrorMessage(response, t("deleteFailed", {}, "Deletion failed."));
      showAlert(msg);
      return;
    }

    try {
      const resData = await response.json();
      if (resData?.message) showToast(resData.message, "success");
    } catch {
      // ignore
    }

    selectedMap.delete(String(mediaId));
    updateConfirmButton();

    const nextPage = currentItems.length <= 1 && currentState.page > 1 ? currentState.page - 1 : currentState.page;
    fetchMedia({ page: nextPage });
  }

  async function createFolderFromModal(name) {
    const modalEl = getModalEl();
    const endpoint = modalEl?.dataset.folderStoreUrl;
    if (!endpoint || !name.trim()) return;

    clearAlert();
    const payload = {
      name: name.trim(),
      parent_id: currentState.folderId ? currentState.folderId : null,
    };

    const response = await fetch(endpoint, {
      method: "POST",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        "X-CSRF-TOKEN": csrfToken,
        "X-Requested-With": "XMLHttpRequest",
      },
      body: JSON.stringify(payload),
    });

    if (!response.ok) {
      const msg = await extractErrorMessage(response, t("folderCreateFailed", {}, "Could not create folder."));
      showAlert(msg);
      return;
    }

    const input = document.getElementById("gaminoMediaModalNewFolderName");
    if (input) input.value = "";

    let createdId = currentState.folderId;
    try {
      const result = await response.json();
      if (result?.data?.id) {
        createdId = String(result.data.id);
      }
      if (result?.message) {
        showToast(result.message, "success");
      }
    } catch {
      // keep current folder
    }

    fetchMedia({ page: 1, folderId: createdId });
  }

  async function deleteFolderFromModal(folderId, folderName) {
    const modalEl = getModalEl();
    const template = modalEl?.dataset.folderDestroyUrlTemplate;
    if (!template) return;

    const confirmed = await confirmDelete(
      t("confirmDeleteFolder", { name: folderName }, `Are you sure you want to delete folder "${folderName}"?`)
    );
    if (!confirmed) return;

    clearAlert();
    const url = template.replace("__ID__", String(folderId));
    const response = await fetch(url, {
      method: "DELETE",
      headers: {
        Accept: "application/json",
        "X-CSRF-TOKEN": csrfToken,
        "X-Requested-With": "XMLHttpRequest",
      },
    });

    if (!response.ok) {
      const msg = await extractErrorMessage(response, t("deleteFailed", {}, "Deletion failed."));
      showAlert(msg);
      return;
    }

    try {
      const resData = await response.json();
      if (resData?.message) showToast(resData.message, "success");
    } catch {
      // ignore
    }

    // If active folder or an ancestor of active folder was deleted, reset to All Files
    let nextFolderId = currentState.folderId;
    if (String(folderId) === String(currentState.folderId)) {
      nextFolderId = "";
    } else if (currentState.folderId) {
      const byId = new Map(currentFolders.map((f) => [String(f.id), f]));
      let cursor = byId.get(String(currentState.folderId));
      const guard = new Set();
      while (cursor && !guard.has(String(cursor.id))) {
        guard.add(String(cursor.id));
        if (String(cursor.parent_id) === String(folderId)) {
          nextFolderId = "";
          break;
        }
        cursor = cursor.parent_id ? byId.get(String(cursor.parent_id)) : null;
      }
    }

    fetchMedia({ page: 1, folderId: nextFolderId });
  }

  async function uploadFromModal(fileList) {
    const modalEl = getModalEl();
    if (!modalEl || !fileList?.length) return;

    clearAlert();
    const formData = new FormData();
    Array.from(fileList).forEach((f) => formData.append("files[]", f));
    if (currentOptions.visibility) formData.append("visibility", currentOptions.visibility);
    if (currentOptions.type) formData.append("type", currentOptions.type);
    if (currentState.folderId) formData.append("folder_id", currentState.folderId);

    const response = await fetch(modalEl.dataset.uploadUrl, {
      method: "POST",
      headers: {
        Accept: "application/json",
        "X-CSRF-TOKEN": csrfToken,
        "X-Requested-With": "XMLHttpRequest",
      },
      body: formData,
    });

    if (!response.ok) {
      const msg = await extractErrorMessage(response, t("uploadFailed", {}, "File upload failed."));
      showAlert(msg);
      return;
    }

    try {
      const resData = await response.json();
      if (resData?.message) showToast(resData.message, "success");
    } catch {
      // ignore
    }

    fetchMedia({ page: 1 });
  }

  /* ------------------------------------------------------------------------
     Crop Workflow
     ------------------------------------------------------------------------ */
  function destroyCropper() {
    if (cropperInstance) {
      cropperInstance.destroy();
      cropperInstance = null;
    }
    if (cropObjectUrl) {
      URL.revokeObjectURL(cropObjectUrl);
      cropObjectUrl = null;
    }
  }

  function exitCropView() {
    destroyCropper();
    cropQueue = [];
    cropQueueIndex = 0;
    cropReadyFiles = [];
    cropCompleteCallback = null;
    const wasStandalone = cropStandaloneModal;
    cropStandaloneModal = false;

    document.getElementById("gaminoMediaModalCropper")?.classList.add("d-none");
    document.getElementById("gaminoMediaModalBrowser")?.classList.remove("d-none");
    document.getElementById("gaminoMediaModalFooter")?.classList.remove("d-none");

    if (wasStandalone) {
      bsModal?.hide();
    }
  }

  function highlightActiveRatioButton(rawRatio) {
    const group = document.getElementById("gaminoMediaModalCropRatios");
    if (!group) return;
    const target = rawRatio && rawRatio !== "" ? String(rawRatio) : "free";
    group.querySelectorAll("[data-crop-ratio]").forEach((btn) => {
      const isMatch = btn.getAttribute("data-crop-ratio") === target;
      btn.classList.toggle("active", isMatch);
    });
  }

  function isCroppableImageFile(file) {
    if (!file) return false;
    if (file.type && file.type.startsWith("image/")) return true;
    return /\.(jpe?g|png|gif|webp)$/i.test(file.name || "");
  }

  function loadCurrentCropItem() {
    if (cropQueueIndex >= cropQueue.length) {
      const filesToUpload = [...cropReadyFiles];
      const onComplete = cropCompleteCallback;
      exitCropView();
      if (filesToUpload.length) {
        if (typeof onComplete === "function") {
          onComplete(filesToUpload);
        } else {
          uploadFromModal(filesToUpload);
        }
      }
      return;
    }

    destroyCropper();

    const file = cropQueue[cropQueueIndex];
    const imgEl = document.getElementById("gaminoMediaModalCropImage");
    const counterEl = document.getElementById("gaminoMediaModalCropCounter");
    const filenameEl = document.getElementById("gaminoMediaModalCropFilename");

    if (!imgEl) {
      exitCropView();
      return;
    }

    if (counterEl) {
      counterEl.textContent = t(
        "cropQueueTemplate",
        { current: cropQueueIndex + 1, total: cropQueue.length },
        `${cropQueueIndex + 1} / ${cropQueue.length}`
      );
    }
    if (filenameEl) {
      filenameEl.textContent = file.name;
    }

    const rawRatio = getConfiguredAspectRatioRaw();
    const aspectRatio = parseAspectRatio(rawRatio);
    highlightActiveRatioButton(Number.isNaN(aspectRatio) ? "free" : rawRatio);

    cropObjectUrl = URL.createObjectURL(file);
    imgEl.onload = () => {
      imgEl.onload = null;
      if (cropperInstance) {
        cropperInstance.destroy();
      }
      cropperInstance = new window.Cropper(imgEl, {
        aspectRatio,
        viewMode: 1,
        autoCropArea: 0.9,
        responsive: true,
        background: true,
        checkOrientation: true,
      });
    };
    imgEl.src = cropObjectUrl;
  }

  function startCropSession(files, options = {}) {
    const images = files.filter(isCroppableImageFile);
    const nonImages = files.filter((f) => !isCroppableImageFile(f));

    if (!images.length) {
      if (typeof options.onComplete === "function") {
        options.onComplete(files);
      } else {
        uploadFromModal(files);
      }
      return;
    }

    cropQueue = images;
    cropQueueIndex = 0;
    cropReadyFiles = [...nonImages];
    cropCompleteCallback = options.onComplete || null;
    cropStandaloneModal = Boolean(options.standalone);

    clearAlert();
    document.getElementById("gaminoMediaModalBrowser")?.classList.add("d-none");
    document.getElementById("gaminoMediaModalFooter")?.classList.add("d-none");
    document.getElementById("gaminoMediaModalCropper")?.classList.remove("d-none");

    const modalEl = getModalEl();
    if (cropStandaloneModal && modalEl && window.bootstrap) {
      bsModal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
      modalEl.addEventListener("shown.bs.modal", () => loadCurrentCropItem(), { once: true });
      bsModal.show();
    } else {
      loadCurrentCropItem();
    }
  }

  function matchesRequiredType(file, requiredType) {
    if (!requiredType) return true;
    const mime = (file?.type || "").toLowerCase();
    const isImg = isCroppableImageFile(file);
    const isVid = mime.startsWith("video/") || /\.(mp4|webm)$/i.test(file?.name || "");
    const isAud = mime.startsWith("audio/") || /\.(mp3|wav)$/i.test(file?.name || "");

    if (requiredType === "image") return isImg;
    if (requiredType === "video") return isVid;
    if (requiredType === "audio") return isAud;
    if (requiredType === "document") return !isImg && !isVid && !isAud;
    return true;
  }

  function handleSelectedUploadFiles(fileList) {
    const files = Array.from(fileList || []);
    if (!files.length) return;

    const requiredType = currentOptions.type || "";
    if (requiredType) {
      const invalidFile = files.find((f) => !matchesRequiredType(f, requiredType));
      if (invalidFile) {
        const keyMap = {
          image: "typeMismatchImage",
          video: "typeMismatchVideo",
          audio: "typeMismatchAudio",
          document: "typeMismatchDocument",
        };
        showAlert(t(keyMap[requiredType] || "uploadFailed", {}, "File type is not allowed here."));
        return;
      }
    }

    if (!isCropEnabled()) {
      uploadFromModal(files);
      return;
    }

    if (typeof window.Cropper !== "function") {
      console.warn("GaminoMedia: Cropper.js is not loaded; uploading original files.");
      uploadFromModal(files);
      return;
    }

    startCropSession(files);
  }

  function confirmCurrentCrop() {
    if (!cropperInstance || cropQueueIndex >= cropQueue.length) return;

    const originalFile = cropQueue[cropQueueIndex];
    const mime = originalFile.type === "image/png" || originalFile.type === "image/webp"
      ? originalFile.type
      : (originalFile.type === "image/gif" ? "image/png" : "image/jpeg");
    const quality = mime === "image/jpeg" || mime === "image/webp" ? 0.9 : undefined;
    const targetExt = mime === "image/png" ? "png" : (mime === "image/webp" ? "webp" : "jpg");
    const baseName = originalFile.name.replace(/\.[^.]+$/, "") || "image";
    const outputName = originalFile.type === mime ? originalFile.name : `${baseName}.${targetExt}`;

    const canvas = cropperInstance.getCroppedCanvas({
      imageSmoothingEnabled: true,
      imageSmoothingQuality: "high",
    });

    if (!canvas) {
      cropReadyFiles.push(originalFile);
      cropQueueIndex += 1;
      loadCurrentCropItem();
      return;
    }

    canvas.toBlob(
      (blob) => {
        if (blob) {
          const croppedFile = new File([blob], outputName, {
            type: mime,
            lastModified: Date.now(),
          });
          cropReadyFiles.push(croppedFile);
        } else {
          cropReadyFiles.push(originalFile);
        }
        cropQueueIndex += 1;
        loadCurrentCropItem();
      },
      mime,
      quality
    );
  }

  function skipCurrentCrop() {
    if (cropQueueIndex < cropQueue.length) {
      cropReadyFiles.push(cropQueue[cropQueueIndex]);
      cropQueueIndex += 1;
      loadCurrentCropItem();
    }
  }

  /* ------------------------------------------------------------------------
     Open Modal & Event Binding
     ------------------------------------------------------------------------ */
  function open(options = {}) {
    const modalEl = getModalEl();
    if (!modalEl || !window.bootstrap) return;

    exitCropView();
    clearAlert();

    currentOptions = options;
    currentState = {
      page: 1,
      lastPage: 1,
      total: 0,
      search: "",
      folderId: options.folderId ? String(options.folderId) : "",
    };
    selectedMap.clear();
    updateConfirmButton();

    const searchInput = document.getElementById("gaminoMediaModalSearch");
    if (searchInput) searchInput.value = "";

    const uploadInput = document.getElementById("gaminoMediaModalUploadInput");
    if (uploadInput) {
      if (options.accept) {
        uploadInput.setAttribute("accept", options.accept);
      } else if (options.type === "image") {
        uploadInput.setAttribute("accept", "image/*");
      } else {
        uploadInput.removeAttribute("accept");
      }
    }

    bsModal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
    bsModal.show();

    fetchMedia({ page: 1 });
  }

  function bindEvents() {
    const modalEl = getModalEl();
    if (modalEl) {
      modalEl.addEventListener("hidden.bs.modal", () => {
        exitCropView();
        clearAlert();
      });
    }

    const confirmBtn = document.getElementById("gaminoMediaModalConfirmBtn");
    if (confirmBtn) {
      confirmBtn.addEventListener("click", () => {
        const files = Array.from(selectedMap.values());
        if (typeof currentOptions.onSelect === "function") {
          currentOptions.onSelect(files);
        }
        bsModal?.hide();
      });
    }

    const searchInput = document.getElementById("gaminoMediaModalSearch");
    if (searchInput) {
      let timer = null;
      searchInput.addEventListener("input", () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
          fetchMedia({ page: 1, search: searchInput.value.trim() });
        }, 250);
      });
    }

    const folderSelect = document.getElementById("gaminoMediaModalFolder");
    if (folderSelect) {
      folderSelect.addEventListener("change", () => {
        fetchMedia({ page: 1, folderId: folderSelect.value });
      });
    }

    const createFolderForm = document.getElementById("gaminoMediaModalCreateFolderForm");
    if (createFolderForm) {
      createFolderForm.addEventListener("submit", (e) => {
        e.preventDefault();
        const input = document.getElementById("gaminoMediaModalNewFolderName");
        if (input && input.value.trim()) {
          createFolderFromModal(input.value.trim());
        }
      });
    }

    const prevBtn = document.getElementById("gaminoMediaModalPrevBtn");
    if (prevBtn) {
      prevBtn.addEventListener("click", () => {
        if (currentState.page > 1) fetchMedia({ page: currentState.page - 1 });
      });
    }

    const nextBtn = document.getElementById("gaminoMediaModalNextBtn");
    if (nextBtn) {
      nextBtn.addEventListener("click", () => {
        if (currentState.page < currentState.lastPage) fetchMedia({ page: currentState.page + 1 });
      });
    }

    const uploadInput = document.getElementById("gaminoMediaModalUploadInput");
    if (uploadInput) {
      uploadInput.addEventListener("change", () => {
        handleSelectedUploadFiles(uploadInput.files);
        uploadInput.value = "";
      });
    }

    // Standalone Media page upload input (#mediaUploadFiles) crop support when global crop is enabled
    const pageUploadInput = document.getElementById("mediaUploadFiles");
    if (pageUploadInput) {
      pageUploadInput.addEventListener("change", () => {
        const files = Array.from(pageUploadInput.files || []);
        if (!files.length) return;
        const modalEl = getModalEl();
        if (modalEl?.dataset.cropEnabled !== "true" || typeof window.Cropper !== "function") return;
        if (!files.some(isCroppableImageFile)) return;

        currentOptions = {};
        startCropSession(files, {
          standalone: true,
          onComplete(processedFiles) {
            if (typeof DataTransfer === "function") {
              const dt = new DataTransfer();
              processedFiles.forEach((f) => dt.items.add(f));
              pageUploadInput.files = dt.files;
            }
          },
        });
      });
    }

    // Crop controls
    document.querySelectorAll("#gaminoMediaModalCropRatios [data-crop-ratio]").forEach((btn) => {
      btn.addEventListener("click", () => {
        if (!cropperInstance) return;
        const raw = btn.getAttribute("data-crop-ratio") || "free";
        cropperInstance.setAspectRatio(parseAspectRatio(raw));
        highlightActiveRatioButton(raw);
      });
    });

    document.getElementById("gaminoMediaModalCropRotateLeft")?.addEventListener("click", () => {
      cropperInstance?.rotate(-90);
    });
    document.getElementById("gaminoMediaModalCropRotateRight")?.addEventListener("click", () => {
      cropperInstance?.rotate(90);
    });
    document.getElementById("gaminoMediaModalCropZoomIn")?.addEventListener("click", () => {
      cropperInstance?.zoom(0.1);
    });
    document.getElementById("gaminoMediaModalCropZoomOut")?.addEventListener("click", () => {
      cropperInstance?.zoom(-0.1);
    });
    document.getElementById("gaminoMediaModalCropReset")?.addEventListener("click", () => {
      cropperInstance?.reset();
    });
    document.getElementById("gaminoMediaModalCropCancelBtn")?.addEventListener("click", () => {
      exitCropView();
    });
    document.getElementById("gaminoMediaModalCropSkipBtn")?.addEventListener("click", () => {
      skipCurrentCrop();
    });
    document.getElementById("gaminoMediaModalCropConfirmBtn")?.addEventListener("click", () => {
      confirmCurrentCrop();
    });

    // Picker bindings
    document.querySelectorAll("[data-media-picker]").forEach((picker) => {
      const isMultiple = picker.dataset.multiple === "true";
      const input = picker.querySelector("[data-media-picker-input]");
      const thumbBox = picker.querySelector("[data-media-picker-thumb]");
      const labelEl = picker.querySelector("[data-media-picker-label]");
      const galleryEl = picker.querySelector("[data-media-picker-gallery]");
      const emptyEl = picker.querySelector("[data-media-picker-empty]");
      const countEl = picker.querySelector("[data-media-picker-count]");
      const openBtn = picker.querySelector("[data-media-picker-open]");
      const clearBtn = picker.querySelector("[data-media-picker-clear]");

      let galleryItems = [];
      if (isMultiple && picker.dataset.initialItems) {
        try {
          const parsed = JSON.parse(picker.dataset.initialItems);
          if (Array.isArray(parsed)) galleryItems = parsed;
        } catch {
          galleryItems = [];
        }
      }

      function renderGallery() {
        if (!isMultiple || !galleryEl) return;

        input.value = galleryItems.map((f) => String(f.id)).join(",");
        const hasItems = galleryItems.length > 0;

        galleryEl.classList.toggle("d-none", !hasItems);
        emptyEl?.classList.toggle("d-none", hasItems);
        clearBtn?.classList.toggle("d-none", !hasItems);

        if (countEl) {
          countEl.textContent = String(galleryItems.length);
          countEl.classList.toggle("d-none", !hasItems);
        }

        galleryEl.innerHTML = galleryItems
          .map((item) => {
            const safeId = escapeHtml(String(item.id));
            const safeName = escapeHtml(item.original_name || "");
            const thumb = item.is_image
              ? `<img src="${escapeHtml(item.thumb_url || item.url)}" alt="${safeName}" class="w-100 h-100 object-fit-cover" />`
              : `<div class="w-100 h-100 d-flex align-items-center justify-content-center text-secondary"><i class="bi bi-file-earmark fs-4"></i></div>`;

            return `
              <div class="col-4" data-gallery-tile="${safeId}">
                <div class="position-relative border rounded-2 bg-body overflow-hidden" style="aspect-ratio: 1 / 1;" title="${safeName}">
                  ${thumb}
                  <button
                    type="button"
                    class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1 p-0 d-inline-flex align-items-center justify-content-center rounded-circle shadow-sm"
                    style="width: 22px; height: 22px; font-size: 0.7rem;"
                    data-gallery-remove="${safeId}"
                  >
                    <i class="bi bi-x-lg"></i>
                  </button>
                </div>
              </div>`;
          })
          .join("");
      }

      if (isMultiple && galleryEl) {
        galleryEl.addEventListener("click", (e) => {
          const removeBtn = e.target.closest("[data-gallery-remove]");
          if (!removeBtn) return;
          const targetId = String(removeBtn.getAttribute("data-gallery-remove") || "");
          galleryItems = galleryItems.filter((item) => String(item.id) !== targetId);
          renderGallery();
        });
      }

      openBtn?.addEventListener("click", () => {
        const cropAttr = picker.dataset.crop;
        const openOpts = {
          multiple: isMultiple,
          type: picker.dataset.type || "",
          visibility: picker.dataset.visibility || "public",
          accept: picker.dataset.accept || "",
          cropAspectRatio: picker.dataset.cropAspectRatio || "",
          onSelect(files) {
            if (!files.length) return;

            if (isMultiple) {
              files.forEach((f) => {
                const fid = String(f.id);
                if (!galleryItems.some((existing) => String(existing.id) === fid)) {
                  galleryItems.push(f);
                }
              });
              renderGallery();
              return;
            }

            input.value = String(files[0].id);
            const first = files[0];

            if (thumbBox) {
              thumbBox.innerHTML = first.is_image
                ? `<img src="${escapeHtml(first.thumb_url || first.url)}" alt="${escapeHtml(first.original_name)}" class="w-100 h-100 object-fit-contain" />`
                : `<i class="bi bi-file-earmark fs-4 text-secondary"></i>`;
            }

            if (labelEl) {
              labelEl.classList.remove("text-muted");
              labelEl.textContent = first.original_name;
            }

            clearBtn?.classList.remove("d-none");
          },
        };

        if (cropAttr === "true") {
          openOpts.crop = true;
        } else if (cropAttr === "false") {
          openOpts.crop = false;
        }

        open(openOpts);
      });

      clearBtn?.addEventListener("click", () => {
        if (isMultiple) {
          galleryItems = [];
          renderGallery();
          return;
        }

        input.value = "";
        if (thumbBox) {
          thumbBox.innerHTML = `<i class="bi bi-image fs-4 text-secondary"></i>`;
        }
        if (labelEl) {
          labelEl.classList.add("text-muted");
          labelEl.textContent = picker.dataset.emptyLabel || "";
        }
        clearBtn.classList.add("d-none");
      });
    });

    document.querySelectorAll("[data-copy-text]").forEach((btn) => {
      btn.addEventListener("click", async () => {
        const text = btn.getAttribute("data-copy-text");
        if (text && navigator.clipboard) {
          await navigator.clipboard.writeText(text);
          btn.classList.add("btn-success");
          const copiedLabel = btn.getAttribute("data-copied-label");
          if (copiedLabel) showToast(copiedLabel, "info");
          setTimeout(() => btn.classList.remove("btn-success"), 1200);
        }
      });
    });

    document.querySelectorAll("[data-generate-temp-link]").forEach((btn) => {
      btn.addEventListener("click", async () => {
        const endpoint = btn.getAttribute("data-generate-temp-link");
        if (!endpoint) return;
        const response = await fetch(endpoint, {
          method: "POST",
          headers: {
            Accept: "application/json",
            "X-CSRF-TOKEN": csrfToken,
            "X-Requested-With": "XMLHttpRequest",
          },
        });
        if (!response.ok) return;
        const data = await response.json();
        if (data.url && navigator.clipboard) {
          await navigator.clipboard.writeText(data.url);
          btn.classList.add("btn-success");
          const copiedLabel = btn.getAttribute("data-copied-label");
          if (copiedLabel) showToast(copiedLabel, "info");
          setTimeout(() => btn.classList.remove("btn-success"), 1200);
        }
      });
    });
  }

  window.GaminoMedia = { open };
  document.addEventListener("DOMContentLoaded", bindEvents);
})(window, document);
