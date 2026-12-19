/* ==========================================================================
   DataTable — Session State (Clean URLs), Live Updates, Polling & Confirm
   ========================================================================== */
(function (window, document) {
  "use strict";

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
  const controllers = new Map();
  const pollTimers = new Map();
  let popstateBound = false;

  async function confirmSubmission(root, message) {
    const title = root?.dataset.confirmTitle || "Confirm";
    const yesText = root?.dataset.confirmYes || "Yes";
    const cancelText = root?.dataset.confirmCancel || "Cancel";
    const isRtl = document.documentElement.getAttribute("dir") === "rtl";

    if (window.Swal && typeof window.Swal.fire === "function") {
      const result = await window.Swal.fire({
        title,
        text: message,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#dc3545",
        confirmButtonText: yesText,
        cancelButtonText: cancelText,
        reverseButtons: isRtl,
      });
      return Boolean(result.isConfirmed);
    }

    return window.confirm(message);
  }

  function buildFormUrl(form) {
    const baseUrl = form.getAttribute("action") || window.location.pathname;
    const url = new URL(baseUrl, window.location.origin);
    const formData = new FormData(form);
    url.search = "";

    formData.forEach((value, key) => {
      const strVal = String(value ?? "").trim();
      if (strVal !== "") {
        url.searchParams.append(key, strVal);
      }
    });

    return url.toString();
  }

  async function postStateAndReload(root, payloadOrFormData, options = {}) {
    const stateUrl = root.getAttribute("data-dt-state-url");
    const tableKey = root.getAttribute("data-dt-table-key");
    if (!stateUrl || !tableKey) return;

    const isLive = root.getAttribute("data-dt-live") === "true";
    let body;

    if (payloadOrFormData instanceof FormData) {
      body = payloadOrFormData;
      if (!body.has("table_key")) body.append("table_key", tableKey);
    } else {
      body = new FormData();
      body.append("table_key", tableKey);
      Object.entries(payloadOrFormData || {}).forEach(([k, v]) => {
        if (v !== undefined && v !== null) {
          body.append(k, String(v));
        }
      });
    }

    root.classList.add("is-dt-loading");

    try {
      const response = await fetch(stateUrl, {
        method: "POST",
        headers: {
          Accept: "application/json",
          "X-CSRF-TOKEN": csrfToken,
          "X-Requested-With": "XMLHttpRequest",
        },
        body,
      });

      if (!response.ok) {
        root.classList.remove("is-dt-loading");
        return;
      }

      const cleanUrl = window.location.pathname;
      if (isLive) {
        await fetchLive(root, cleanUrl, { pushHistory: true, replaceState: true, ...options });
      } else {
        window.location.href = cleanUrl;
      }
    } catch {
      root.classList.remove("is-dt-loading");
    }
  }

  async function fetchLive(root, targetUrl, options = {}) {
    const uid = root.getAttribute("data-datatable-root");
    if (!uid) return;

    const prevController = controllers.get(uid);
    if (prevController) prevController.abort();

    const controller = new AbortController();
    controllers.set(uid, controller);

    const filterBoxOpen = Boolean(root.querySelector(".collapse.show[id$='_filters']"));
    root.classList.add("is-dt-loading");

    try {
      const response = await fetch(targetUrl, {
        method: "GET",
        headers: {
          "X-Requested-With": "XMLHttpRequest",
          Accept: "text/html",
        },
        signal: controller.signal,
      });

      if (!response.ok) {
        window.location.href = targetUrl;
        return;
      }

      const html = await response.text();
      const doc = new DOMParser().parseFromString(html, "text/html");
      const freshRoot = doc.querySelector(`[data-datatable-root="${uid}"]`);

      if (!freshRoot) {
        window.location.href = targetUrl;
        return;
      }

      root.innerHTML = freshRoot.innerHTML;
      root.dataset.dtBound = "false";
      root.classList.remove("is-dt-loading");

      if (filterBoxOpen && !options.closeFilterBox) {
        const nextBox = root.querySelector(".collapse[id$='_filters']");
        if (nextBox) {
          nextBox.classList.add("show");
          const toggleBtn = root.querySelector(`[data-bs-target="#${nextBox.id}"]`);
          toggleBtn?.setAttribute("aria-expanded", "true");
        }
      }

      if (options.pushHistory !== false && window.history && typeof window.history.replaceState === "function") {
        if (options.replaceState) {
          window.history.replaceState({ dtUid: uid }, "", targetUrl);
        } else {
          window.history.pushState({ dtUid: uid }, "", targetUrl);
        }
      }

      initDataTable(root);
      window.RequestValidator?.init(root);
    } catch (err) {
      root.classList.remove("is-dt-loading");
      if (err?.name !== "AbortError" && !options.silent) {
        window.location.href = targetUrl;
      }
    }
  }

  function setupPolling(root) {
    const uid = root.getAttribute("data-datatable-root");
    const seconds = Number(root.getAttribute("data-dt-poll") || 0);
    if (!uid) return;

    const existing = pollTimers.get(uid);
    if (existing) {
      clearInterval(existing);
      pollTimers.delete(uid);
    }

    if (seconds <= 0 || root.getAttribute("data-dt-live") !== "true") return;

    const timer = setInterval(() => {
      if (document.hidden) return;
      if (!document.body.contains(root)) {
        clearInterval(timer);
        pollTimers.delete(uid);
        return;
      }
      if (root.querySelector("[data-dt-select-row]:checked")) return;

      const target = root.getAttribute("data-dt-session") === "true" ? window.location.pathname : window.location.href;
      fetchLive(root, target, { pushHistory: false, silent: true });
    }, seconds * 1000);

    pollTimers.set(uid, timer);
  }

  function initDataTable(root) {
    if (root.dataset.dtBound === "true") return;
    root.dataset.dtBound = "true";

    const isLive = root.getAttribute("data-dt-live") === "true";
    const useSession = root.getAttribute("data-dt-session") === "true";
    const selectAll = root.querySelector("[data-dt-select-all]");
    const rowChecks = Array.from(root.querySelectorAll("[data-dt-select-row]"));
    const bulkBar = root.querySelector("[data-dt-bulk-bar]");
    const selectedLabel = root.querySelector("[data-dt-selected-label]");
    const template = root.dataset.selectedTemplate || ":count selected";

    function syncBulkUI() {
      const selectedIds = rowChecks.filter((cb) => cb.checked).map((cb) => cb.value);

      if (selectAll) {
        selectAll.checked = rowChecks.length > 0 && selectedIds.length === rowChecks.length;
        selectAll.indeterminate = selectedIds.length > 0 && selectedIds.length < rowChecks.length;
      }

      if (bulkBar) {
        if (selectedIds.length > 0) {
          bulkBar.classList.remove("d-none");
          bulkBar.classList.add("d-flex");
        } else {
          bulkBar.classList.add("d-none");
          bulkBar.classList.remove("d-flex");
        }
      }

      if (selectedLabel) {
        selectedLabel.textContent = template.replace(":count", String(selectedIds.length));
      }

      root.querySelectorAll("[data-dt-bulk-inputs]").forEach((holder) => {
        holder.innerHTML = "";
        selectedIds.forEach((id) => {
          const input = document.createElement("input");
          input.type = "hidden";
          input.name = "ids[]";
          input.value = id;
          holder.appendChild(input);
        });
      });
    }

    selectAll?.addEventListener("change", () => {
      rowChecks.forEach((cb) => {
        cb.checked = selectAll.checked;
      });
      syncBulkUI();
    });

    rowChecks.forEach((cb) => {
      cb.addEventListener("change", syncBulkUI);
    });

    // Confirmation intercept for row actions & bulk forms
    root.querySelectorAll("form[data-dt-confirm]").forEach((form) => {
      form.addEventListener("submit", async (e) => {
        if (form.dataset.dtConfirmed === "true") return;
        e.preventDefault();

        const msg = form.getAttribute("data-dt-confirm");
        const ok = await confirmSubmission(root, msg);
        if (ok) {
          form.dataset.dtConfirmed = "true";
          form.submit();
        }
      });
    });

    // Filter form, per-page, sort, remove-filter, reset & pagination
    const filterForm = root.querySelector("form[data-dt-filter-form]");
    if (filterForm) {
      filterForm.querySelectorAll("[data-dt-auto-submit]").forEach((el) => {
        el.addEventListener("change", () => {
          if (useSession) {
            postStateAndReload(root, { action: "per_page", per_page: el.value });
          } else if (isLive) {
            fetchLive(root, buildFormUrl(filterForm), { replaceState: false });
          } else {
            filterForm.submit();
          }
        });
      });

      filterForm.addEventListener("submit", (e) => {
        if (window.RequestValidator && !window.RequestValidator.validateForm(filterForm)) {
          e.preventDefault();
          return;
        }

        if (useSession) {
          e.preventDefault();
          postStateAndReload(root, new FormData(filterForm));
        } else if (isLive) {
          e.preventDefault();
          fetchLive(root, buildFormUrl(filterForm), { replaceState: false });
        }
      });
    }

    // Session state action buttons (sort, remove_filter, remove_search, reset)
    if (useSession) {
      root.querySelectorAll("[data-dt-state-action]").forEach((btn) => {
        btn.addEventListener("click", (e) => {
          e.preventDefault();
          const action = btn.getAttribute("data-dt-state-action");
          const payload = { action };

          if (action === "remove_filter") {
            payload.filter_key = btn.getAttribute("data-dt-filter-key") || "";
          } else if (action === "sort") {
            payload.sort = btn.getAttribute("data-dt-sort") || "";
            payload.dir = btn.getAttribute("data-dt-dir") || "";
          }

          postStateAndReload(root, payload);
        });
      });

      root.querySelectorAll("[data-dt-pagination] a.page-link").forEach((link) => {
        link.addEventListener("click", (e) => {
          const href = link.getAttribute("href");
          if (!href || href === "#") return;
          e.preventDefault();
          const parsed = new URL(href, window.location.origin);
          const pageVal = Array.from(parsed.searchParams.entries()).find(([k]) => k === "page" || k.endsWith("_page"))?.[1] || "1";
          postStateAndReload(root, { action: "page", page: pageVal });
        });
      });
    } else if (isLive) {
      root.querySelectorAll("a[data-dt-live-link], [data-dt-pagination] a.page-link").forEach((link) => {
        link.addEventListener("click", (e) => {
          const href = link.getAttribute("href");
          if (!href || href === "#") return;
          e.preventDefault();
          fetchLive(root, href, { replaceState: false });
        });
      });
    }

    // Initialize row action dropdowns with Popper strategy: 'fixed' and native Bootstrap autoClose
    if (window.bootstrap && window.bootstrap.Dropdown) {
      root.querySelectorAll("[data-dt-row-dropdown]").forEach((toggle) => {
        window.bootstrap.Dropdown.getOrCreateInstance(toggle, {
          autoClose: true,
          popperConfig(defaultConfig) {
            return {
              ...defaultConfig,
              strategy: "fixed",
            };
          },
        });
      });
    }

    setupPolling(root);
    syncBulkUI();
  }

  function initAll(container = document) {
    container.querySelectorAll("[data-datatable-root]").forEach(initDataTable);

    if (!popstateBound) {
      popstateBound = true;
      window.addEventListener("popstate", () => {
        document.querySelectorAll('[data-datatable-root][data-dt-live="true"]').forEach((root) => {
          const target = root.getAttribute("data-dt-session") === "true" ? window.location.pathname : window.location.href;
          fetchLive(root, target, { pushHistory: false, silent: true });
        });
      });
    }
  }

  window.PanelDataTable = {
    init: initAll,
    reload: (root) => {
      const target = root.getAttribute("data-dt-session") === "true" ? window.location.pathname : window.location.href;
      return fetchLive(root, target, { pushHistory: false });
    },
  };
  document.addEventListener("DOMContentLoaded", () => initAll(document));
})(window, document);
