/* ==========================================================================
   Gamino Panel v4.0 — Component-Oriented, Livewire-Ready CRUD Controllers
   - Submittable & Resettable Filter Forms
   - Sortable Table Columns with Livewire-style Loading Indicator
   - Row Action Dropdowns with Semantic Hover Highlights
   - SweetAlert2 Delete Confirmations
   ========================================================================== */

(function (window, document) {
  "use strict";

  function statusBadgeHTML(status) {
    const isFa = window.GaminoApp.isFa();
    const map = {
      active: { cls: "bg-success-subtle text-success-emphasis", dot: "bg-success", fa: "فعال", en: "Active" },
      pending: { cls: "bg-warning-subtle text-warning-emphasis", dot: "bg-warning", fa: "در انتظار", en: "Pending" },
      suspended: { cls: "bg-danger-subtle text-danger-emphasis", dot: "bg-danger", fa: "مسدود", en: "Suspended" },
      inactive: { cls: "bg-secondary-subtle text-secondary-emphasis", dot: "bg-secondary", fa: "غیرفعال", en: "Inactive" }
    };
    const item = map[status] || map.inactive;
    return `<span class="badge ${item.cls} rounded-pill fw-medium px-2 py-1 d-inline-flex align-items-center gap-1">
      <span class="rounded-circle d-inline-block ${item.dot}" style="width:6px;height:6px;"></span>
      <span>${isFa ? item.fa : item.en}</span>
    </span>`;
  }

  function roleBadgeHTML(roleSlug) {
    const isFa = window.GaminoApp.isFa();
    const role = window.GaminoStore.getRoleBySlug(roleSlug);
    if (!role) return `<span class="badge bg-body-secondary text-body border fw-medium">${roleSlug}</span>`;
    return `<span class="badge bg-body-secondary text-body border fw-medium px-2 py-1">${isFa ? role.nameFa : role.nameEn}</span>`;
  }

  function roleBadgesHTML(userOrSlugs) {
    const slugs = Array.isArray(userOrSlugs)
      ? userOrSlugs
      : window.GaminoStore.getUserRoleSlugs(userOrSlugs);
    if (!slugs.length) return "";
    return `<div class="d-inline-flex flex-wrap align-items-center gap-1">${slugs.map((s) => roleBadgeHTML(s)).join("")}</div>`;
  }

  function userAvatarInnerHTML(user) {
    if (user && user.avatarDataUrl) {
      return `<img src="${user.avatarDataUrl}" alt="" />`;
    }
    return window.GaminoStore.getInitials(user, window.GaminoApp.prefs.lang);
  }

  function flashLoadingBar(tableContainer) {
    if (!tableContainer) return;
    const bar = tableContainer.querySelector("[data-lw-loading]");
    if (!bar) return;
    bar.classList.remove("d-none");
    clearTimeout(bar._timer);
    bar._timer = setTimeout(() => bar.classList.add("d-none"), 220);
  }

  function syncSortHeaders(tableContainer, sortCol, sortDir) {
    if (!tableContainer) return;
    tableContainer.querySelectorAll("[data-sort-col]").forEach((th) => {
      const col = th.getAttribute("data-sort-col");
      const icon = th.querySelector(".sort-icon");
      const active = col === sortCol && Boolean(sortDir);
      th.classList.toggle("is-sorted", active);
      th.setAttribute("aria-sort", active ? (sortDir === "asc" ? "ascending" : "descending") : "none");
      if (icon) {
        icon.className = active
          ? `bi ${sortDir === "asc" ? "bi-sort-up" : "bi-sort-down"} sort-icon`
          : "bi bi-arrow-down-up sort-icon";
      }
    });
  }

  /* ========================================================================
     1. DASHBOARD CONTROLLER
     ======================================================================== */
  let growthChart = null;
  let rolesChart = null;

  function initDashboard() {
    const root = document.getElementById("dashboardPage");
    if (!root) return;

    let currentPeriod = "monthly";

    function renderKPIsAndRecent() {
      const isFa = window.GaminoApp.isFa();
      const users = window.GaminoStore.getUsers();
      const roles = window.GaminoStore.getRoles();
      const activeUsers = users.filter((u) => u.status === "active").length;
      const twoFaUsers = users.filter((u) => u.twoFactor).length;

      const setEl = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = window.GaminoApp.toLocaleDigits(val);
      };

      setEl("kpiTotalUsers", users.length + 1240);
      setEl("kpiActiveUsers", activeUsers + 1180);
      setEl("kpiTotalRoles", roles.length);
      setEl("kpiTwoFaRate", Math.round((twoFaUsers / Math.max(users.length, 1)) * 100) + "%");

      const tbody = document.getElementById("dashboardRecentUsersBody");
      if (tbody) {
        tbody.innerHTML = users
          .slice(0, 5)
          .map((u) => {
            const fullName = window.GaminoStore.getFullName(u, window.GaminoApp.prefs.lang);
            const joined = isFa ? u.joinedAtFa : u.joinedAtEn;
            return `
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-3">
                    <div class="avatar avatar-sm tone-${u.avatarTone}">${userAvatarInnerHTML(u)}</div>
                    <div>
                      <a href="user-detail.html?id=${u.id}" class="fw-semibold text-body text-decoration-none d-block">${fullName}</a>
                      <span class="text-muted small ltr-inline">${u.email}</span>
                    </div>
                  </div>
                </td>
                <td>${roleBadgesHTML(u)}</td>
                <td>${statusBadgeHTML(u.status)}</td>
                <td class="text-muted small">${joined}</td>
              </tr>`;
          })
          .join("");
      }
    }

    function renderCharts() {
      if (!window.Chart) return;
      const isDark = window.GaminoApp.prefs.theme === "dark";
      const isFa = window.GaminoApp.isFa();
      const isRTL = window.GaminoApp.isRTL();
      const fontFamily = isRTL ? "Vazirmatn, sans-serif" : "Inter, sans-serif";
      const gridColor = isDark ? "rgba(148, 163, 184, 0.1)" : "rgba(15, 23, 42, 0.05)";
      const textColor = isDark ? "#9ca3af" : "#6b7280";
      const brandHex = getComputedStyle(document.documentElement).getPropertyValue("--brand-600").trim() || "#4f46e5";

      const growthCanvas = document.getElementById("userGrowthChart");
      if (growthCanvas) {
        if (growthChart) growthChart.destroy();
        const ctx = growthCanvas.getContext("2d");
        const gradient = ctx.createLinearGradient(0, 0, 0, 270);
        gradient.addColorStop(0, "rgba(79, 70, 229, 0.18)");
        gradient.addColorStop(1, "rgba(79, 70, 229, 0.0)");

        const labels =
          currentPeriod === "monthly"
            ? isFa
              ? ["فروردین", "اردیبهشت", "خرداد", "تیر", "مرداد", "شهریور", "مهر", "آبان", "آذر"]
              : ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"]
            : isFa
              ? ["شنبه", "یکشنبه", "دوشنبه", "سه‌شنبه", "چهارشنبه", "پنج‌شنبه", "جمعه"]
              : ["Sat", "Sun", "Mon", "Tue", "Wed", "Thu", "Fri"];

        const seriesSignups =
          currentPeriod === "monthly"
            ? [120, 168, 154, 210, 245, 230, 295, 340, 392]
            : [38, 52, 49, 64, 71, 58, 44];

        growthChart = new window.Chart(ctx, {
          type: "line",
          data: {
            labels,
            datasets: [
              {
                label: isFa ? "کاربران جدید" : "New Signups",
                data: seriesSignups,
                borderColor: brandHex,
                backgroundColor: gradient,
                borderWidth: 2.2,
                fill: true,
                tension: 0.38,
                pointRadius: 2.5,
                pointHoverRadius: 5
              }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
              tooltip: { rtl: isRTL, titleFont: { family: fontFamily }, bodyFont: { family: fontFamily } }
            },
            scales: {
              x: { reverse: isRTL, grid: { display: false }, ticks: { color: textColor, font: { family: fontFamily, size: 11 } } },
              y: { position: isRTL ? "right" : "left", grid: { color: gridColor }, ticks: { color: textColor, font: { family: fontFamily, size: 11 } } }
            }
          }
        });
      }

      const rolesCanvas = document.getElementById("rolesDonutChart");
      if (rolesCanvas) {
        if (rolesChart) rolesChart.destroy();
        const roles = window.GaminoStore.getRoles();
        const users = window.GaminoStore.getUsers();
        const counts = roles.map((r) => users.filter((u) => window.GaminoStore.userHasRole(u, r.slug)).length || 1);

        rolesChart = new window.Chart(rolesCanvas.getContext("2d"), {
          type: "doughnut",
          data: {
            labels: roles.map((r) => (isFa ? r.nameFa : r.nameEn)),
            datasets: [{ data: counts, backgroundColor: ["#4f46e5", "#0ea5e9", "#8b5cf6", "#10b981", "#f59e0b", "#cbd5e1"], borderWidth: 0 }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: "74%",
            plugins: {
              legend: {
                rtl: isRTL,
                position: "bottom",
                labels: { color: textColor, usePointStyle: true, boxWidth: 8, padding: 12, font: { family: fontFamily, size: 11 } }
              },
              tooltip: { rtl: isRTL, titleFont: { family: fontFamily }, bodyFont: { family: fontFamily } }
            }
          }
        });
      }
    }

    document.querySelectorAll("[data-chart-period]").forEach((btn) => {
      btn.addEventListener("click", () => {
        document.querySelectorAll("[data-chart-period]").forEach((b) => b.classList.remove("active"));
        btn.classList.add("active");
        currentPeriod = btn.getAttribute("data-chart-period");
        renderCharts();
      });
    });

    renderKPIsAndRecent();
    renderCharts();
    window.addEventListener("gamino:dirchange", () => { renderKPIsAndRecent(); renderCharts(); });
    window.addEventListener("gamino:themechange", renderCharts);
    window.addEventListener("gamino:datachange", () => { renderKPIsAndRecent(); renderCharts(); });
  }

  /* ========================================================================
     2. USERS LIST CRUD CONTROLLER (Submittable Filter + Column Sort + Dropdown + SweetAlert2)
     ======================================================================== */
  function initUsersList() {
    const root = document.getElementById("usersListPage");
    if (!root) return;

    const filterCard = root.querySelector('[data-component="filter-card"]');
    const filterForm = root.querySelector('[data-component="filter-form"]');
    const tableComponent = root.querySelector('[data-component="data-table"]');
    const roleFilterSelect = filterForm?.querySelector('[name="role"]');
    const statusFilterSelect = filterForm?.querySelector('[name="status"]');
    const perPageSelect = tableComponent?.querySelector('[data-per-page-select]') || root.querySelector('[name="per_page"]');
    const searchInput = filterForm?.querySelector('[name="search"]');
    const resetFilterBtn = filterForm?.querySelector('[data-action="reset-filters"]');
    const activeFilterBadge = root.querySelector("[data-active-filters-badge]");

    const selectAllCb = document.getElementById("selectAllUsersCb");
    const bulkBar = document.getElementById("usersBulkBar");
    const bulkCountEl = document.getElementById("usersBulkCount");

    /* Hydrate initial filters from URL query string (Laravel GET ready) */
    const urlParams = new URLSearchParams(window.location.search);

    let state = {
      search: urlParams.get("search") || "",
      role: urlParams.get("role") || "all",
      status: urlParams.get("status") || "all",
      perPage: Number(urlParams.get("per_page")) || 6,
      sortCol: "",
      sortDir: "",
      page: 1,
      selectedIds: new Set()
    };

    function populateRoleFilter() {
      if (!roleFilterSelect) return;
      const isFa = window.GaminoApp.isFa();
      const prev = roleFilterSelect.value || state.role;
      const roles = window.GaminoStore.getRoles();
      roleFilterSelect.innerHTML =
        `<option value="all">${isFa ? "همه نقش‌ها" : "All Roles"}</option>` +
        roles.map((r) => `<option value="${r.slug}">${isFa ? r.nameFa : r.nameEn}</option>`).join("");
      roleFilterSelect.value = prev;
      window.GaminoComponents?.refreshSelects();
    }

    if (searchInput && state.search) searchInput.value = state.search;
    if (statusFilterSelect && state.status !== "all") statusFilterSelect.value = state.status;
    if (perPageSelect) perPageSelect.value = String(state.perPage);

    function getFilteredAndSortedUsers() {
      const isFa = window.GaminoApp.isFa();
      const q = state.search.trim().toLowerCase();
      let list = window.GaminoStore.getUsers().filter((u) => {
        if (state.role !== "all" && !window.GaminoStore.userHasRole(u, state.role)) return false;
        if (state.status !== "all" && u.status !== state.status) return false;
        if (q) {
          const hay = `${u.firstNameFa} ${u.lastNameFa} ${u.firstNameEn} ${u.lastNameEn} ${u.email} ${u.phone} ${u.username}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });

      if (state.sortCol && state.sortDir) {
        const dir = state.sortDir === "asc" ? 1 : -1;
        list = [...list].sort((a, b) => {
          let va = "";
          let vb = "";
          if (state.sortCol === "name") {
            va = window.GaminoStore.getFullName(a, window.GaminoApp.prefs.lang);
            vb = window.GaminoStore.getFullName(b, window.GaminoApp.prefs.lang);
          } else if (state.sortCol === "phone") {
            va = a.phone || "";
            vb = b.phone || "";
          } else if (state.sortCol === "role") {
            va = window.GaminoStore.getUserRoleSlugs(a).join(",");
            vb = window.GaminoStore.getUserRoleSlugs(b).join(",");
          } else if (state.sortCol === "status") {
            va = a.status || "";
            vb = b.status || "";
          } else if (state.sortCol === "joined") {
            va = a.joinedAtEn || a.joinedAtFa || "";
            vb = b.joinedAtEn || b.joinedAtFa || "";
          }
          return String(va).localeCompare(String(vb), isFa ? "fa" : "en") * dir;
        });
      }

      return list;
    }

    function getActiveFiltersCount() {
      return (
        (state.search.trim() ? 1 : 0) +
        (state.role !== "all" ? 1 : 0) +
        (state.status !== "all" ? 1 : 0)
      );
    }

    function syncUsersFilterUrl() {
      if (!window.history || !window.history.replaceState) return;
      try {
        const url = new URL(window.location.href);
        if (state.search.trim()) url.searchParams.set("search", state.search.trim());
        else url.searchParams.delete("search");
        if (state.role !== "all") url.searchParams.set("role", state.role);
        else url.searchParams.delete("role");
        if (state.status !== "all") url.searchParams.set("status", state.status);
        else url.searchParams.delete("status");
        if (state.perPage !== 6) url.searchParams.set("per_page", String(state.perPage));
        else url.searchParams.delete("per_page");
        window.history.replaceState({}, "", url.toString());
      } catch (e) {}
    }

    function updateActiveFilterIndicator() {
      const activeCount = getActiveFiltersCount();
      if (activeFilterBadge) {
        activeFilterBadge.classList.toggle("d-none", activeCount === 0);
        activeFilterBadge.textContent = window.GaminoApp.isFa()
          ? `${window.GaminoApp.toLocaleDigits(activeCount)} فیلتر فعال`
          : `${activeCount} active`;
      }
      if (resetFilterBtn) {
        resetFilterBtn.disabled = activeCount === 0;
      }
      window.GaminoComponents?.filters?.setHasActiveFilters(filterCard, activeCount > 0);
    }

    function render() {
      const isFa = window.GaminoApp.isFa();
      populateRoleFilter();
      updateActiveFilterIndicator();
      syncSortHeaders(tableComponent, state.sortCol, state.sortDir);

      const filtered = getFilteredAndSortedUsers();
      const totalPages = Math.max(1, Math.ceil(filtered.length / state.perPage));
      if (state.page > totalPages) state.page = totalPages;
      const startIdx = (state.page - 1) * state.perPage;
      const pageItems = filtered.slice(startIdx, startIdx + state.perPage);

      const tbody = document.getElementById("usersTableBody");
      if (tbody) {
        if (!pageItems.length) {
          tbody.innerHTML = `
            <tr>
              <td colspan="7">
                <div class="empty-state">
                  <div class="empty-state-icon"><i class="bi bi-people"></i></div>
                  <h6 class="fw-bold mb-1">${isFa ? "کاربری مطابق با فیلترها یافت نشد" : "No matching users found"}</h6>
                  <p class="text-muted small mb-0">${isFa ? "فیلترهای اعمال شده را ویرایش یا پاک کنید." : "Adjust or clear the applied filters."}</p>
                </div>
              </td>
            </tr>`;
        } else {
          tbody.innerHTML = pageItems
            .map((u) => {
              const checked = state.selectedIds.has(u.id) ? "checked" : "";
              const fullName = window.GaminoStore.getFullName(u, window.GaminoApp.prefs.lang);
              const joined = isFa ? u.joinedAtFa : u.joinedAtEn;
              const nextStatusText =
                u.status === "active"
                  ? isFa ? "مسدودسازی حساب" : "Suspend User"
                  : isFa ? "فعال‌سازی حساب" : "Activate User";

              return `
                <tr data-row-key="user-${u.id}" class="${checked ? "row-selected" : ""}">
                  <td class="no-print"><input class="form-check-input js-user-row-cb" type="checkbox" value="${u.id}" ${checked}></td>
                  <td>
                    <div class="d-flex align-items-center gap-3">
                      <div class="avatar avatar-md tone-${u.avatarTone}">${userAvatarInnerHTML(u)}</div>
                      <div>
                        <a href="user-detail.html?id=${u.id}" class="fw-semibold text-body text-decoration-none d-block">${fullName}</a>
                        <span class="text-muted small ltr-inline">${u.email}</span>
                      </div>
                    </div>
                  </td>
                  <td class="text-muted"><span class="ltr-inline">${u.phone}</span></td>
                  <td>${roleBadgesHTML(u)}</td>
                  <td>${statusBadgeHTML(u.status)}</td>
                  <td class="text-muted small">${joined}</td>
                  <td class="text-end no-print">
                    <!-- @component('components.action-dropdown') -->
                    <div class="dropdown d-inline-block">
                      <button type="button" class="action-dropdown-toggle" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false">
                        <span>${isFa ? "عملیات" : "Actions"}</span>
                        <i class="bi bi-chevron-down" style="font-size:0.7rem;"></i>
                      </button>
                      <ul class="dropdown-menu dropdown-menu-end action-dropdown-menu">
                        <li>
                          <a class="dropdown-item action-item-view" href="user-detail.html?id=${u.id}&tab=overview">
                            <i class="bi bi-eye"></i>
                            <span>${isFa ? "مشاهده پروفایل" : "View Profile"}</span>
                          </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                          <a class="dropdown-item action-item-edit" href="user-form.html?id=${u.id}&tab=identity">
                            <i class="bi bi-person-vcard"></i>
                            <span>${isFa ? "اطلاعات هویتی" : "Identity & Profile"}</span>
                          </a>
                        </li>
                        <li>
                          <a class="dropdown-item action-item-edit" href="user-form.html?id=${u.id}&tab=contact">
                            <i class="bi bi-building"></i>
                            <span>${isFa ? "تماس و سازمانی" : "Contact & Org"}</span>
                          </a>
                        </li>
                        <li>
                          <a class="dropdown-item action-item-edit" href="user-form.html?id=${u.id}&tab=security">
                            <i class="bi bi-shield-lock"></i>
                            <span>${isFa ? "نقش، رمز و امنیت" : "Role & Security"}</span>
                          </a>
                        </li>
                        <li>
                          <a class="dropdown-item action-item-edit" href="user-form.html?id=${u.id}&tab=documents">
                            <i class="bi bi-folder2-open"></i>
                            <span>${isFa ? "مدارک و پیوست‌ها" : "Documents"}</span>
                          </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                          <button type="button" class="dropdown-item action-item-status js-toggle-user-status" data-id="${u.id}">
                            <i class="bi ${u.status === "active" ? "bi-slash-circle" : "bi-check2-circle"}"></i>
                            <span>${nextStatusText}</span>
                          </button>
                        </li>
                        <li>
                          <button type="button" class="dropdown-item action-item-delete js-delete-user" data-id="${u.id}">
                            <i class="bi bi-trash3"></i>
                            <span>${isFa ? "حذف کاربر" : "Delete User"}</span>
                          </button>
                        </li>
                      </ul>
                    </div>
                    <!-- @endcomponent -->
                  </td>
                </tr>`;
            })
            .join("");
        }
      }

      const infoEl = document.getElementById("usersPaginationInfo");
      if (infoEl) {
        const from = filtered.length ? startIdx + 1 : 0;
        const to = Math.min(startIdx + state.perPage, filtered.length);
        infoEl.textContent = isFa
          ? `نمایش ${window.GaminoApp.toLocaleDigits(from)} تا ${window.GaminoApp.toLocaleDigits(to)} از ${window.GaminoApp.toLocaleDigits(filtered.length)} رکورد`
          : `Showing ${from}–${to} of ${filtered.length} records`;
      }

      const pagEl = document.getElementById("usersPaginationControls");
      if (pagEl) {
        let html = `<li class="page-item ${state.page <= 1 ? "disabled" : ""}"><button class="page-link" type="button" data-page="${state.page - 1}"><i class="bi bi-chevron-right rtl-flip"></i></button></li>`;
        for (let p = 1; p <= totalPages; p++) {
          html += `<li class="page-item ${p === state.page ? "active" : ""}"><button class="page-link" type="button" data-page="${p}">${window.GaminoApp.toLocaleDigits(p)}</button></li>`;
        }
        html += `<li class="page-item ${state.page >= totalPages ? "disabled" : ""}"><button class="page-link" type="button" data-page="${state.page + 1}"><i class="bi bi-chevron-left rtl-flip"></i></button></li>`;
        pagEl.innerHTML = html;
      }

      if (bulkBar) bulkBar.classList.toggle("show", state.selectedIds.size > 0);
      if (bulkCountEl) bulkCountEl.textContent = window.GaminoApp.toLocaleDigits(state.selectedIds.size);

      bindDynamicEvents(pageItems);
    }

    function bindDynamicEvents(pageItems) {
      document.querySelectorAll(".js-user-row-cb").forEach((cb) => {
        cb.addEventListener("change", () => {
          const id = Number(cb.value);
          if (cb.checked) state.selectedIds.add(id);
          else state.selectedIds.delete(id);
          if (selectAllCb) selectAllCb.checked = pageItems.length > 0 && pageItems.every((u) => state.selectedIds.has(u.id));
          render();
        });
      });

      document.querySelectorAll(".js-toggle-user-status").forEach((btn) => {
        btn.addEventListener("click", () => {
          const u = window.GaminoStore.getUserById(btn.getAttribute("data-id"));
          if (!u) return;
          u.status = u.status === "active" ? "suspended" : "active";
          window.GaminoStore.saveUser(u);
          flashLoadingBar(tableComponent);
          render();
          window.GaminoApp.toast(window.GaminoApp.isFa() ? "وضعیت کاربر بروزرسانی شد." : "User status updated.", "info");
        });
      });

      document.querySelectorAll(".js-delete-user").forEach((btn) => {
        btn.addEventListener("click", () => {
          const id = Number(btn.getAttribute("data-id"));
          const user = window.GaminoStore.getUserById(id);
          if (!user) return;
          const isFa = window.GaminoApp.isFa();
          const fullName = window.GaminoStore.getFullName(user, window.GaminoApp.prefs.lang);

          window.GaminoApp.confirmDelete({
            title: isFa ? "حذف حساب کاربری" : "Delete User Account?",
            text: isFa
              ? `آیا از حذف دائمی کاربر <strong>«${fullName}»</strong> اطمینان دارید؟`
              : `Are you sure you want to permanently delete <strong>${fullName}</strong>?`,
            onConfirm: () => {
              window.GaminoStore.deleteUser(id);
              state.selectedIds.delete(id);
              window.GaminoApp.syncCustomizerUI();
              flashLoadingBar(tableComponent);
              render();
              if (window.Swal) {
                window.Swal.fire({
                  icon: "success",
                  title: isFa ? "حذف شد!" : "Deleted!",
                  text: isFa ? "حساب کاربری با موفقیت حذف گردید." : "User has been deleted.",
                  timer: 1600,
                  showConfirmButton: false
                });
              }
            }
          });
        });
      });

      document.querySelectorAll("#usersPaginationControls [data-page]").forEach((btn) => {
        btn.addEventListener("click", () => {
          const next = Number(btn.getAttribute("data-page"));
          if (next >= 1) {
            state.page = next;
            flashLoadingBar(tableComponent);
            render();
          }
        });
      });
    }

    /* Instant Per-Page Selector in Table Footer */
    perPageSelect?.addEventListener("change", () => {
      state.perPage = Number(perPageSelect.value) || 6;
      state.page = 1;
      syncUsersFilterUrl();
      flashLoadingBar(tableComponent);
      render();
    });

    /* Submittable Filter Form */
    filterForm?.addEventListener("submit", (e) => {
      e.preventDefault();
      state.search = searchInput ? searchInput.value : "";
      state.role = roleFilterSelect ? roleFilterSelect.value : "all";
      state.status = statusFilterSelect ? statusFilterSelect.value : "all";
      state.page = 1;
      syncUsersFilterUrl();
      flashLoadingBar(tableComponent);
      render();
    });

    /* Reset Filters Button */
    resetFilterBtn?.addEventListener("click", () => {
      filterForm.reset();
      if (searchInput) searchInput.value = "";
      if (roleFilterSelect) roleFilterSelect.value = "all";
      if (statusFilterSelect) statusFilterSelect.value = "all";
      state.search = "";
      state.role = "all";
      state.status = "all";
      state.page = 1;
      syncUsersFilterUrl();
      window.GaminoComponents?.refreshSelects();
      flashLoadingBar(tableComponent);
      render();
    });

    /* Column Sorting (Livewire wire:click="sortBy(...)" Pattern) */
    tableComponent?.querySelectorAll("[data-sort-col]").forEach((th) => {
      th.addEventListener("click", () => {
        const col = th.getAttribute("data-sort-col");
        if (state.sortCol !== col) {
          state.sortCol = col;
          state.sortDir = "asc";
        } else if (state.sortDir === "asc") {
          state.sortDir = "desc";
        } else {
          state.sortCol = "";
          state.sortDir = "";
        }
        flashLoadingBar(tableComponent);
        render();
      });
    });

    selectAllCb?.addEventListener("change", () => {
      const filtered = getFilteredAndSortedUsers();
      const startIdx = (state.page - 1) * state.perPage;
      const pageItems = filtered.slice(startIdx, startIdx + state.perPage);
      pageItems.forEach((u) => {
        if (selectAllCb.checked) state.selectedIds.add(u.id);
        else state.selectedIds.delete(u.id);
      });
      render();
    });

    document.getElementById("bulkDeleteUsersBtn")?.addEventListener("click", () => {
      const count = state.selectedIds.size;
      if (!count) return;
      const isFa = window.GaminoApp.isFa();
      window.GaminoApp.confirmDelete({
        title: isFa ? "حذف گروهی کاربران" : "Delete Selected Users?",
        text: isFa
          ? `آیا از حذف <strong>${window.GaminoApp.toLocaleDigits(count)} کاربر</strong> انتخاب شده مطمئن هستید؟`
          : `Delete <strong>${count}</strong> selected users?`,
        onConfirm: () => {
          window.GaminoStore.deleteUsers([...state.selectedIds]);
          state.selectedIds.clear();
          if (selectAllCb) selectAllCb.checked = false;
          window.GaminoApp.syncCustomizerUI();
          flashLoadingBar(tableComponent);
          render();
          window.GaminoApp.toast(isFa ? "حذف گروهی انجام شد." : "Selected users deleted.");
        }
      });
    });

    document.getElementById("exportUsersCsvBtn")?.addEventListener("click", () => {
      const rows = getFilteredAndSortedUsers();
      const csvLines = [
        ["ID", "Full Name", "Username", "Email", "Phone", "Roles", "Status"].join(","),
        ...rows.map((u) => [u.id, `"${u.firstNameFa} ${u.lastNameFa}"`, u.username, u.email, u.phone, `"${window.GaminoStore.getUserRoleSlugs(u).join(" | ")}"`, u.status].join(","))
      ];
      const blob = new Blob(["\uFEFF" + csvLines.join("\n")], { type: "text/csv;charset=utf-8;" });
      const link = document.createElement("a");
      link.href = URL.createObjectURL(blob);
      link.download = "users-export.csv";
      link.click();
    });

    render();
    window.GaminoComponents?.filters?.syncAutoState(filterCard, getActiveFiltersCount() > 0, false);
    window.addEventListener("gamino:dirchange", render);
    window.addEventListener("gamino:datachange", render);
  }

  /* ========================================================================
     3. USER CREATE (No Tabs) & EDIT/MANAGE (Independent Vertical Tabs)
     ======================================================================== */
  function initUserForm() {
    const pageRoot = document.getElementById("userFormPage");
    if (!pageRoot) return;

    const createSection = document.getElementById("userCreateSection");
    const editSection = document.getElementById("userEditTabsSection");
    const createForm = document.getElementById("userCreateForm");

    const params = new URLSearchParams(window.location.search);
    const editId = params.get("id");
    let existingUser = editId ? window.GaminoStore.getUserById(editId) : null;

    function populateRoleSelect(selectEl, selectedSlugs) {
      if (!selectEl) return;
      const isFa = window.GaminoApp.isFa();
      const roles = window.GaminoStore.getRoles();
      const currentSelected = Array.from(selectEl.selectedOptions).map((o) => o.value).filter(Boolean);
      const targetSlugs = Array.isArray(selectedSlugs)
        ? selectedSlugs
        : selectedSlugs
          ? [selectedSlugs]
          : currentSelected;
      const slugSet = new Set(targetSlugs);

      selectEl.innerHTML = roles
        .map((r) => `<option value="${r.slug}" data-sub="${r.slug}" ${slugSet.has(r.slug) ? "selected" : ""}>${isFa ? r.nameFa : r.nameEn}</option>`)
        .join("");
      window.GaminoComponents?.refreshSelects();
    }

    function getSelectedRoleSlugs(selectEl) {
      if (!selectEl) return [];
      return Array.from(selectEl.selectedOptions).map((o) => o.value).filter(Boolean);
    }

    function wirePasswordTools(container) {
      if (!container) return;
      const pwdInput = container.querySelector('[name="password"]');
      const genBtn = container.querySelector("[data-generate-password]");
      const bars = container.querySelectorAll(".strength-bar");

      const evaluateStrength = (val) => {
        let score = 0;
        if (val.length >= 8) score++;
        if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
        if (/\d/.test(val)) score++;
        if (/[^A-Za-z0-9]/.test(val)) score++;
        const colors = ["#ef4444", "#f59e0b", "#0ea5e9", "#10b981"];
        bars.forEach((b, idx) => {
          b.style.backgroundColor = idx < score ? colors[score - 1] : "var(--admin-border)";
        });
      };

      pwdInput?.addEventListener("input", (e) => evaluateStrength(e.target.value));
      genBtn?.addEventListener("click", () => {
        const chars = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%";
        let generated = "";
        for (let i = 0; i < 12; i++) generated += chars[Math.floor(Math.random() * chars.length)];
        if (pwdInput) {
          pwdInput.type = "text";
          pwdInput.value = generated;
          evaluateStrength(generated);
        }
        const confirmPwd = container.querySelector('[name="password_confirmation"]');
        if (confirmPwd) {
          confirmPwd.type = "text";
          confirmPwd.value = generated;
        }
        window.GaminoApp.toast(window.GaminoApp.isFa() ? "رمز عبور امن تولید شد." : "Strong password generated.", "info");
      });
    }

    /* ---------------- MODE A: CREATE USER (NO TABS) ---------------- */
    if (!existingUser) {
      createSection?.classList.remove("d-none");
      editSection?.classList.add("d-none");

      if (createForm) {
        const roleSelect = createForm.querySelector('[name="roles[]"]');
        populateRoleSelect(roleSelect, ["member"]);
        wirePasswordTools(createForm);

        createForm.addEventListener("submit", (e) => {
          e.preventDefault();
          const selectedRoles = getSelectedRoleSlugs(roleSelect);
          if (!createForm.checkValidity() || !selectedRoles.length) {
            createForm.classList.add("was-validated");
            window.GaminoApp.toast(
              !selectedRoles.length
                ? window.GaminoApp.isFa() ? "لطفاً حداقل یک نقش برای کاربر انتخاب کنید." : "Please select at least one role."
                : window.GaminoApp.isFa() ? "لطفاً فیلدهای الزامی را تکمیل کنید." : "Please fill required fields.",
              "danger"
            );
            return;
          }

          window.GaminoStore.saveUser({
            firstNameFa: createForm.querySelector('[name="first_name"]').value.trim(),
            lastNameFa: createForm.querySelector('[name="last_name"]').value.trim(),
            firstNameEn: createForm.querySelector('[name="first_name"]').value.trim(),
            lastNameEn: createForm.querySelector('[name="last_name"]').value.trim(),
            username: createForm.querySelector('[name="username"]').value.trim(),
            email: createForm.querySelector('[name="email"]').value.trim(),
            phone: createForm.querySelector('[name="phone"]').value.trim(),
            roleSlugs: selectedRoles,
            roleSlug: selectedRoles[0] || "member",
            status: createForm.querySelector('[name="status"]')?.value || "active"
          });

          window.GaminoApp.toast(window.GaminoApp.isFa() ? "کاربر جدید با موفقیت ایجاد شد." : "User created successfully!", "success");
          setTimeout(() => {
            if (window.GaminoApp.navigateTo) window.GaminoApp.navigateTo("users.html");
            else window.location.href = "users.html";
          }, 450);
        });

        window.addEventListener("gamino:dirchange", () => populateRoleSelect(roleSelect));
      }
      return;
    }

    /* ---------------- MODE B: EDIT / MANAGE USER (INDEPENDENT VERTICAL TABS) ---------------- */
    createSection?.classList.add("d-none");
    editSection?.classList.remove("d-none");

    const titleEl = document.getElementById("userFormPageTitle");
    const identityForm = editSection.querySelector('[data-user-tab-form="identity"]');
    const contactForm = editSection.querySelector('[data-user-tab-form="contact"]');
    const securityForm = editSection.querySelector('[data-user-tab-form="security"]');
    const documentsForm = editSection.querySelector('[data-user-tab-form="documents"]');

    const avatarWrap = identityForm?.querySelector("[data-avatar-uploader]");
    const citySelect = contactForm?.querySelector('[name="city"]');
    const deptMultiSelect = contactForm?.querySelector('[name="departments[]"]');
    const roleSelect = securityForm?.querySelector('[name="roles[]"]');

    function renderUserBanner() {
      const fullName = window.GaminoStore.getFullName(existingUser, window.GaminoApp.prefs.lang);
      if (titleEl) {
        titleEl.setAttribute("data-fa", `مدیریت کاربر: ${existingUser.firstNameFa} ${existingUser.lastNameFa}`);
        titleEl.setAttribute("data-en", `Manage User: ${existingUser.firstNameEn} ${existingUser.lastNameEn}`);
      }
      const avatarEl = document.getElementById("editBannerAvatar");
      if (avatarEl) {
        avatarEl.innerHTML = userAvatarInnerHTML(existingUser);
        avatarEl.className = `avatar avatar-lg tone-${existingUser.avatarTone}`;
      }
      const nameEl = document.getElementById("editBannerName");
      if (nameEl) nameEl.textContent = fullName;
      const emailEl = document.getElementById("editBannerEmail");
      if (emailEl) emailEl.textContent = existingUser.email;
      const badgesEl = document.getElementById("editBannerBadges");
      if (badgesEl) badgesEl.innerHTML = `${roleBadgesHTML(existingUser)} ${statusBadgeHTML(existingUser.status)}`;
      const detailLink = document.getElementById("editBannerDetailLink");
      if (detailLink) detailLink.href = `user-detail.html?id=${existingUser.id}&tab=overview`;
      window.GaminoApp.applyTranslations();
    }

    /* Hydrate Tab 1: Identity */
    if (identityForm) {
      identityForm.querySelector('[name="first_name"]').value = existingUser.firstNameFa || "";
      identityForm.querySelector('[name="last_name"]').value = existingUser.lastNameFa || "";
      identityForm.querySelector('[name="username"]').value = existingUser.username || "";
      identityForm.querySelector('[name="national_id"]').value = existingUser.nationalId || "";
      identityForm.querySelector('[name="bio"]').value = existingUser.bioFa || "";
      if (avatarWrap && existingUser.avatarDataUrl && avatarWrap._setAvatar) {
        avatarWrap._setAvatar(existingUser.avatarDataUrl);
      }

      identityForm.addEventListener("submit", (e) => {
        e.preventDefault();
        if (!identityForm.checkValidity()) {
          identityForm.classList.add("was-validated");
          window.GaminoApp.toast(window.GaminoApp.isFa() ? "لطفاً فیلدهای الزامی بخش هویتی را تکمیل کنید." : "Please fill required identity fields.", "danger");
          return;
        }
        existingUser = window.GaminoStore.saveUser({
          id: existingUser.id,
          firstNameFa: identityForm.querySelector('[name="first_name"]').value.trim(),
          lastNameFa: identityForm.querySelector('[name="last_name"]').value.trim(),
          firstNameEn: identityForm.querySelector('[name="first_name"]').value.trim(),
          lastNameEn: identityForm.querySelector('[name="last_name"]').value.trim(),
          username: identityForm.querySelector('[name="username"]').value.trim(),
          nationalId: identityForm.querySelector('[name="national_id"]').value.trim(),
          bioFa: identityForm.querySelector('[name="bio"]').value.trim(),
          bioEn: identityForm.querySelector('[name="bio"]').value.trim(),
          avatarDataUrl: avatarWrap ? (avatarWrap.dataset.avatarDataUrl ?? existingUser.avatarDataUrl ?? "") : (existingUser.avatarDataUrl || "")
        });
        renderUserBanner();
        window.GaminoApp.toast(window.GaminoApp.isFa() ? "اطلاعات هویتی با موفقیت ذخیره شد." : "Identity info saved!", "success");
      });
    }

    /* Hydrate Tab 2: Contact & Organization */
    if (contactForm) {
      contactForm.querySelector('[name="email"]').value = existingUser.email || "";
      contactForm.querySelector('[name="phone"]').value = existingUser.phone || "";
      if (citySelect) citySelect.value = existingUser.cityFa || "تهران";
      if (deptMultiSelect && Array.isArray(existingUser.departments)) {
        Array.from(deptMultiSelect.options).forEach((opt) => {
          opt.selected = existingUser.departments.includes(opt.value);
        });
      }
      const typeRadio = contactForm.querySelector(`input[name="account_type"][value="${existingUser.accountType || "internal"}"]`);
      if (typeRadio) typeRadio.checked = true;

      contactForm.addEventListener("submit", (e) => {
        e.preventDefault();
        if (!contactForm.checkValidity()) {
          contactForm.classList.add("was-validated");
          window.GaminoApp.toast(window.GaminoApp.isFa() ? "لطفاً ایمیل و موبایل معتبر وارد کنید." : "Please enter valid contact details.", "danger");
          return;
        }
        const selectedDepts = deptMultiSelect ? Array.from(deptMultiSelect.selectedOptions).map((o) => o.value) : [];
        const selectedDeptLabels = deptMultiSelect ? Array.from(deptMultiSelect.selectedOptions).map((o) => o.textContent.trim()) : [];
        const checkedAccountType = contactForm.querySelector('input[name="account_type"]:checked')?.value || "internal";

        existingUser = window.GaminoStore.saveUser({
          id: existingUser.id,
          email: contactForm.querySelector('[name="email"]').value.trim(),
          phone: contactForm.querySelector('[name="phone"]').value.trim(),
          cityFa: citySelect ? citySelect.value : "تهران",
          cityEn: citySelect ? citySelect.value : "Tehran",
          departments: selectedDepts,
          departmentFa: selectedDeptLabels[0] || existingUser.departmentFa || "عمومی",
          departmentEn: selectedDepts[0] || existingUser.departmentEn || "General",
          accountType: checkedAccountType
        });
        renderUserBanner();
        window.GaminoApp.toast(window.GaminoApp.isFa() ? "اطلاعات تماس و سازمانی ذخیره شد." : "Contact info saved!", "success");
      });
    }

    /* Hydrate Tab 3: Role, Status & Security */
    if (securityForm) {
      populateRoleSelect(roleSelect, window.GaminoStore.getUserRoleSlugs(existingUser));
      wirePasswordTools(securityForm);

      const statusRadio = securityForm.querySelector(`input[name="status"][value="${existingUser.status || "active"}"]`);
      if (statusRadio) statusRadio.checked = true;
      const twoFaCb = securityForm.querySelector('[name="two_factor"]');
      if (twoFaCb) twoFaCb.checked = Boolean(existingUser.twoFactor);

      securityForm.addEventListener("submit", (e) => {
        e.preventDefault();
        const selectedRoles = getSelectedRoleSlugs(roleSelect);
        if (!securityForm.checkValidity() || !selectedRoles.length) {
          securityForm.classList.add("was-validated");
          window.GaminoApp.toast(
            !selectedRoles.length
              ? window.GaminoApp.isFa() ? "لطفاً حداقل یک نقش برای کاربر انتخاب کنید." : "Please select at least one role."
              : window.GaminoApp.isFa() ? "لطفاً تنظیمات امنیتی را بررسی کنید." : "Please check security fields.",
            "danger"
          );
          return;
        }
        const checkedStatus = securityForm.querySelector('input[name="status"]:checked')?.value || "active";
        existingUser = window.GaminoStore.saveUser({
          id: existingUser.id,
          roleSlugs: selectedRoles,
          roleSlug: selectedRoles[0] || existingUser.roleSlug,
          status: checkedStatus,
          twoFactor: Boolean(securityForm.querySelector('[name="two_factor"]')?.checked)
        });
        renderUserBanner();
        window.GaminoApp.toast(window.GaminoApp.isFa() ? "نقش‌ها و تنظیمات امنیتی ذخیره شد." : "Roles & security settings saved!", "success");
      });
    }

    /* Hydrate Tab 4: Documents */
    if (documentsForm) {
      documentsForm.addEventListener("submit", (e) => {
        e.preventDefault();
        window.GaminoApp.toast(window.GaminoApp.isFa() ? "مدارک و پیوست‌های کاربر ذخیره شد." : "User documents saved!", "success");
      });
    }

    renderUserBanner();
    window.GaminoComponents?.refreshSelects();
    window.addEventListener("gamino:dirchange", () => {
      populateRoleSelect(roleSelect);
      renderUserBanner();
    });
  }

  /* ========================================================================
     4. USER DETAIL CONTROLLER (With SweetAlert2 Delete)
     ======================================================================== */
  function initUserDetail() {
    const root = document.getElementById("userDetailPage");
    if (!root) return;

    const params = new URLSearchParams(window.location.search);
    const id = params.get("id") || 101;
    const user = window.GaminoStore.getUserById(id) || window.GaminoStore.getUsers()[0];
    if (!user) return;

    function render() {
      const isFa = window.GaminoApp.isFa();
      const fullName = window.GaminoStore.getFullName(user, window.GaminoApp.prefs.lang);
      const effectivePermissions = window.GaminoStore.getUserEffectivePermissions(user);

      const avatarEl = document.getElementById("detailUserAvatar");
      if (avatarEl) {
        avatarEl.innerHTML = userAvatarInnerHTML(user);
        avatarEl.className = `avatar avatar-xl tone-${user.avatarTone}`;
      }

      const setTxt = (elId, txt) => {
        const el = document.getElementById(elId);
        if (el) el.textContent = txt;
      };

      setTxt("detailUserFullName", fullName);
      setTxt("detailUserEmail", user.email);
      setTxt("detailUserUsername", "@" + user.username);
      setTxt("detailUserPhone", user.phone);
      setTxt("detailUserNationalId", user.nationalId);
      setTxt("detailUserDept", isFa ? user.departmentFa : user.departmentEn);
      setTxt("detailUserCity", isFa ? user.cityFa : user.cityEn);
      setTxt("detailUserJoined", isFa ? user.joinedAtFa : user.joinedAtEn);
      setTxt("detailUserLastLogin", isFa ? user.lastLoginFa : user.lastLoginEn);
      setTxt("detailUserBio", (isFa ? user.bioFa : user.bioEn) || (isFa ? "یادداشتی ثبت نشده است." : "No notes recorded."));
      setTxt("detailActivityCreated", isFa ? user.joinedAtFa : user.joinedAtEn);

      const twoFaBadge = document.getElementById("detailUserTwoFaBadge");
      if (twoFaBadge) {
        twoFaBadge.innerHTML = user.twoFactor
          ? `<span class="badge bg-success-subtle text-success-emphasis rounded-pill px-3 py-2">${isFa ? "فعال" : "Enabled"}</span>`
          : `<span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-2">${isFa ? "غیرفعال" : "Disabled"}</span>`;
      }

      const permsCountEl = document.getElementById("detailPermsCount");
      if (permsCountEl) {
        permsCountEl.textContent = window.GaminoApp.toLocaleDigits(effectivePermissions.length);
      }

      const badgesWrap = document.getElementById("detailUserBadges");
      if (badgesWrap) badgesWrap.innerHTML = `${roleBadgesHTML(user)} ${statusBadgeHTML(user.status)}`;

      const editBtn = document.getElementById("detailEditUserLink");
      if (editBtn) editBtn.href = `user-form.html?id=${user.id}&tab=identity`;

      const permsContainer = document.getElementById("detailEffectivePermissions");
      if (permsContainer) {
        const catalog = window.GaminoStore.getPermissionsCatalog();
        permsContainer.innerHTML = catalog
          .map((mod) => {
            const granted = mod.actions.filter((a) => effectivePermissions.includes(a.key));
            return `
              <div class="col-12 col-md-6">
                <div class="p-3 rounded-3 border h-100">
                  <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-semibold small"><i class="bi ${mod.icon} text-muted me-1"></i> ${isFa ? mod.titleFa : mod.titleEn}</span>
                    <span class="text-muted small">${window.GaminoApp.toLocaleDigits(granted.length)}/${window.GaminoApp.toLocaleDigits(mod.actions.length)}</span>
                  </div>
                  <div class="d-flex flex-wrap gap-1">
                    ${
                      granted.length
                        ? granted.map((g) => `<span class="badge-outline"><i class="bi bi-check2 text-success"></i>${isFa ? g.labelFa : g.labelEn}</span>`).join("")
                        : `<span class="text-muted small">${isFa ? "بدون دسترسی" : "No access"}</span>`
                    }
                  </div>
                </div>
              </div>`;
          })
          .join("");
      }
    }

    document.getElementById("detailDeleteUserBtn")?.addEventListener("click", () => {
      const isFa = window.GaminoApp.isFa();
      const fullName = window.GaminoStore.getFullName(user, window.GaminoApp.prefs.lang);
      window.GaminoApp.confirmDelete({
        title: isFa ? "حذف حساب کاربری" : "Delete User?",
        text: isFa ? `آیا از حذف کاربر <strong>«${fullName}»</strong> مطمئن هستید؟` : `Delete <strong>${fullName}</strong>?`,
        onConfirm: () => {
          window.GaminoStore.deleteUser(user.id);
          if (window.GaminoApp.navigateTo) window.GaminoApp.navigateTo("users.html");
          else window.location.href = "users.html";
        }
      });
    });

    render();
    window.addEventListener("gamino:dirchange", render);
  }

  /* ========================================================================
     5. ROLES LIST CRUD CONTROLLER (Submittable Filter + Sort + Dropdown + SweetAlert2)
     ======================================================================== */
  function initRolesList() {
    const root = document.getElementById("rolesListPage");
    if (!root) return;

    const filterCard = root.querySelector('[data-component="filter-card"]');
    const filterForm = root.querySelector('[data-component="filter-form"]');
    const tableComponent = root.querySelector('[data-component="data-table"]');
    const searchInput = filterForm?.querySelector('[name="search"]');
    const typeSelect = filterForm?.querySelector('[name="type"]');
    const statusSelect = filterForm?.querySelector('[name="status"]');
    const perPageSelect = tableComponent?.querySelector('[data-per-page-select]') || root.querySelector('[name="per_page"]');
    const resetFilterBtn = filterForm?.querySelector('[data-action="reset-filters"]');
    const activeFilterBadge = root.querySelector("[data-active-filters-badge]");

    /* Hydrate initial filters from URL query string (Laravel GET ready) */
    const urlParams = new URLSearchParams(window.location.search);

    let state = {
      search: urlParams.get("search") || "",
      type: urlParams.get("type") || "all",
      status: urlParams.get("status") || "all",
      perPage: Number(urlParams.get("per_page")) || 10,
      page: 1,
      sortCol: "",
      sortDir: ""
    };

    if (searchInput && state.search) searchInput.value = state.search;
    if (typeSelect && state.type !== "all") typeSelect.value = state.type;
    if (statusSelect && state.status !== "all") statusSelect.value = state.status;
    if (perPageSelect) perPageSelect.value = String(state.perPage);
    window.GaminoComponents?.refreshSelects();

    function getFilteredAndSortedRoles() {
      const isFa = window.GaminoApp.isFa();
      const roles = window.GaminoStore.getRoles();
      const users = window.GaminoStore.getUsers();
      const q = state.search.trim().toLowerCase();

      let list = roles.filter((r) => {
        if (state.type === "system" && !r.isSystem) return false;
        if (state.type === "custom" && r.isSystem) return false;
        if (state.status !== "all" && r.status !== state.status) return false;
        if (q && !`${r.nameFa} ${r.nameEn} ${r.slug}`.toLowerCase().includes(q)) return false;
        return true;
      });

      if (state.sortCol && state.sortDir) {
        const dir = state.sortDir === "asc" ? 1 : -1;
        list = [...list].sort((a, b) => {
          if (state.sortCol === "members") {
            const ca = users.filter((u) => window.GaminoStore.userHasRole(u, a.slug)).length;
            const cb = users.filter((u) => window.GaminoStore.userHasRole(u, b.slug)).length;
            return (ca - cb) * dir;
          }
          if (state.sortCol === "permissions") {
            return (a.permissions.length - b.permissions.length) * dir;
          }
          let va = "";
          let vb = "";
          if (state.sortCol === "name") {
            va = isFa ? a.nameFa : a.nameEn;
            vb = isFa ? b.nameFa : b.nameEn;
          } else if (state.sortCol === "type") {
            va = a.isSystem ? "1" : "2";
            vb = b.isSystem ? "1" : "2";
          } else if (state.sortCol === "status") {
            va = a.status;
            vb = b.status;
          } else if (state.sortCol === "created") {
            va = a.createdAtEn || a.createdAtFa;
            vb = b.createdAtEn || b.createdAtFa;
          }
          return String(va).localeCompare(String(vb), isFa ? "fa" : "en") * dir;
        });
      }

      return list;
    }

    function getActiveFiltersCount() {
      return (
        (state.search.trim() ? 1 : 0) +
        (state.type !== "all" ? 1 : 0) +
        (state.status !== "all" ? 1 : 0)
      );
    }

    function syncRolesFilterUrl() {
      if (!window.history || !window.history.replaceState) return;
      try {
        const url = new URL(window.location.href);
        if (state.search.trim()) url.searchParams.set("search", state.search.trim());
        else url.searchParams.delete("search");
        if (state.type !== "all") url.searchParams.set("type", state.type);
        else url.searchParams.delete("type");
        if (state.status !== "all") url.searchParams.set("status", state.status);
        else url.searchParams.delete("status");
        if (state.perPage !== 10) url.searchParams.set("per_page", String(state.perPage));
        else url.searchParams.delete("per_page");
        window.history.replaceState({}, "", url.toString());
      } catch (e) {}
    }

    function updateFilterBadge() {
      const count = getActiveFiltersCount();
      if (activeFilterBadge) {
        activeFilterBadge.classList.toggle("d-none", count === 0);
        activeFilterBadge.textContent = window.GaminoApp.isFa()
          ? `${window.GaminoApp.toLocaleDigits(count)} فیلتر فعال`
          : `${count} active`;
      }
      if (resetFilterBtn) resetFilterBtn.disabled = count === 0;
      window.GaminoComponents?.filters?.setHasActiveFilters(filterCard, count > 0);
    }

    function render() {
      const isFa = window.GaminoApp.isFa();
      const users = window.GaminoStore.getUsers();
      updateFilterBadge();
      syncSortHeaders(tableComponent, state.sortCol, state.sortDir);

      const filteredRoles = getFilteredAndSortedRoles();
      const totalPages = Math.max(1, Math.ceil(filteredRoles.length / state.perPage));
      if (state.page > totalPages) state.page = totalPages;
      const startIdx = (state.page - 1) * state.perPage;
      const pageRoles = filteredRoles.slice(startIdx, startIdx + state.perPage);
      const tbody = document.getElementById("rolesTableBody");
      if (!tbody) return;

      if (!filteredRoles.length) {
        tbody.innerHTML = `
          <tr>
            <td colspan="7">
              <div class="empty-state">
                <div class="empty-state-icon"><i class="bi bi-shield-lock"></i></div>
                <h6 class="fw-bold mb-1">${isFa ? "نقشی مطابق با فیلترها یافت نشد" : "No roles found"}</h6>
                <p class="text-muted small mb-0">${isFa ? "فیلترهای جستجو را تغییر دهید یا پاک کنید." : "Clear or modify your search filters."}</p>
              </div>
            </td>
          </tr>`;
      } else {
        tbody.innerHTML = pageRoles
        .map((r) => {
          const assigned = users.filter((u) => window.GaminoStore.userHasRole(u, r.slug));
          return `
            <tr data-row-key="role-${r.id}">
              <td>
                <a href="role-detail.html?id=${r.id}" class="fw-semibold text-body text-decoration-none d-block">${isFa ? r.nameFa : r.nameEn}</a>
                <span class="font-mono text-muted small">${r.slug}</span>
              </td>
              <td>
                <span class="badge ${r.isSystem ? "bg-info-subtle text-info-emphasis" : "bg-primary-subtle text-primary-emphasis"} rounded-pill fw-medium px-2 py-1">
                  ${r.isSystem ? (isFa ? "سیستمی" : "System") : (isFa ? "سفارشی" : "Custom")}
                </span>
              </td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar-group">
                    ${assigned.slice(0, 3).map((u) => `<span class="avatar avatar-xs tone-${u.avatarTone}">${userAvatarInnerHTML(u)}</span>`).join("")}
                  </div>
                  <span class="text-muted small">${window.GaminoApp.toLocaleDigits(assigned.length)} ${isFa ? "نفر" : "users"}</span>
                </div>
              </td>
              <td><span class="badge bg-body-secondary text-body border fw-medium">${window.GaminoApp.toLocaleDigits(r.permissions.length)} ${isFa ? "مجوز" : "perms"}</span></td>
              <td>${statusBadgeHTML(r.status)}</td>
              <td class="text-muted small">${isFa ? r.createdAtFa : r.createdAtEn}</td>
              <td class="text-end no-print">
                <!-- @component('components.action-dropdown') -->
                <div class="dropdown d-inline-block">
                  <button type="button" class="action-dropdown-toggle" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false">
                    <span>${isFa ? "عملیات" : "Actions"}</span>
                    <i class="bi bi-chevron-down" style="font-size:0.7rem;"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end action-dropdown-menu">
                    <li>
                      <a class="dropdown-item action-item-view" href="role-detail.html?id=${r.id}">
                        <i class="bi bi-eye"></i>
                        <span>${isFa ? "مشاهده جزئیات و اعضا" : "View Details"}</span>
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item action-item-edit" href="role-form.html?id=${r.id}">
                        <i class="bi bi-pencil-square"></i>
                        <span>${isFa ? "ویرایش مشخصات نقش" : "Edit Role Info"}</span>
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item action-item-edit" href="role-permissions.html?id=${r.id}">
                        <i class="bi bi-shield-check"></i>
                        <span>${isFa ? "مدیریت دسترسی‌ها" : "Manage Permissions"}</span>
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item action-item-copy" href="role-form.html?clone=${r.id}">
                        <i class="bi bi-copy"></i>
                        <span>${isFa ? "کپی‌برداری از نقش" : "Duplicate Role"}</span>
                      </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                      <button type="button" class="dropdown-item action-item-delete js-delete-role" data-id="${r.id}">
                        <i class="bi bi-trash3"></i>
                        <span>${isFa ? "حذف نقش" : "Delete Role"}</span>
                      </button>
                    </li>
                  </ul>
                </div>
                <!-- @endcomponent -->
              </td>
            </tr>`;
        })
        .join("");
      }

      const infoEl = document.getElementById("rolesCountSummary");
      if (infoEl) {
        const from = filteredRoles.length ? startIdx + 1 : 0;
        const to = Math.min(startIdx + state.perPage, filteredRoles.length);
        infoEl.textContent = isFa
          ? `نمایش ${window.GaminoApp.toLocaleDigits(from)} تا ${window.GaminoApp.toLocaleDigits(to)} از ${window.GaminoApp.toLocaleDigits(filteredRoles.length)} نقش`
          : `Showing ${from}–${to} of ${filteredRoles.length} roles`;
      }

      const pagEl = document.getElementById("rolesPaginationControls");
      if (pagEl) {
        let html = `<li class="page-item ${state.page <= 1 ? "disabled" : ""}"><button class="page-link" type="button" data-page="${state.page - 1}"><i class="bi bi-chevron-right rtl-flip"></i></button></li>`;
        for (let p = 1; p <= totalPages; p++) {
          html += `<li class="page-item ${p === state.page ? "active" : ""}"><button class="page-link" type="button" data-page="${p}">${window.GaminoApp.toLocaleDigits(p)}</button></li>`;
        }
        html += `<li class="page-item ${state.page >= totalPages ? "disabled" : ""}"><button class="page-link" type="button" data-page="${state.page + 1}"><i class="bi bi-chevron-left rtl-flip"></i></button></li>`;
        pagEl.innerHTML = html;

        pagEl.querySelectorAll("[data-page]").forEach((btn) => {
          btn.addEventListener("click", () => {
            const next = Number(btn.getAttribute("data-page"));
            if (next >= 1 && next <= totalPages) {
              state.page = next;
              flashLoadingBar(tableComponent);
              render();
            }
          });
        });
      }

      document.querySelectorAll(".js-delete-role").forEach((btn) => {
        btn.addEventListener("click", () => {
          const role = window.GaminoStore.getRoleById(btn.getAttribute("data-id"));
          if (!role) return;
          if (role.isSystem) {
            window.GaminoApp.alertSwal({
              icon: "error",
              title: isFa ? "غیرقابل حذف" : "Protected System Role",
              text: isFa ? "نقش‌های سیستمی هسته قابل حذف نیستند. در صورت نیاز می‌توانید از آن کپی بگیرید." : "Core system roles cannot be deleted."
            });
            return;
          }
          const roleTitle = isFa ? role.nameFa : role.nameEn;
          window.GaminoApp.confirmDelete({
            title: isFa ? "حذف نقش سفارشی" : "Delete Role?",
            text: isFa ? `آیا از حذف نقش <strong>«${roleTitle}»</strong> اطمینان دارید؟` : `Delete role <strong>${roleTitle}</strong>?`,
            onConfirm: () => {
              const res = window.GaminoStore.deleteRole(role.id);
              if (res.ok) {
                window.GaminoApp.syncCustomizerUI();
                flashLoadingBar(tableComponent);
                render();
                if (window.Swal) {
                  window.Swal.fire({
                    icon: "success",
                    title: isFa ? "حذف شد!" : "Deleted!",
                    text: isFa ? "نقش مورد نظر با موفقیت حذف شد." : "Role deleted successfully.",
                    timer: 1500,
                    showConfirmButton: false
                  });
                }
              }
            }
          });
        });
      });
    }

    perPageSelect?.addEventListener("change", () => {
      state.perPage = Number(perPageSelect.value) || 10;
      state.page = 1;
      syncRolesFilterUrl();
      flashLoadingBar(tableComponent);
      render();
    });

    filterForm?.addEventListener("submit", (e) => {
      e.preventDefault();
      state.search = searchInput ? searchInput.value : "";
      state.type = typeSelect ? typeSelect.value : "all";
      state.status = statusSelect ? statusSelect.value : "all";
      state.page = 1;
      syncRolesFilterUrl();
      flashLoadingBar(tableComponent);
      render();
    });

    resetFilterBtn?.addEventListener("click", () => {
      filterForm.reset();
      if (searchInput) searchInput.value = "";
      if (typeSelect) typeSelect.value = "all";
      if (statusSelect) statusSelect.value = "all";
      state.search = "";
      state.type = "all";
      state.status = "all";
      state.page = 1;
      syncRolesFilterUrl();
      window.GaminoComponents?.refreshSelects();
      flashLoadingBar(tableComponent);
      render();
    });

    tableComponent?.querySelectorAll("[data-sort-col]").forEach((th) => {
      th.addEventListener("click", () => {
        const col = th.getAttribute("data-sort-col");
        if (state.sortCol !== col) {
          state.sortCol = col;
          state.sortDir = "asc";
        } else if (state.sortDir === "asc") {
          state.sortDir = "desc";
        } else {
          state.sortCol = "";
          state.sortDir = "";
        }
        flashLoadingBar(tableComponent);
        render();
      });
    });

    document.getElementById("exportRolesCsvBtn")?.addEventListener("click", () => {
      const rows = getFilteredAndSortedRoles();
      const csvLines = [
        ["ID", "Role Name", "Slug", "Type", "Permissions Count", "Status"].join(","),
        ...rows.map((r) => [r.id, `"${r.nameFa}"`, r.slug, r.isSystem ? "System" : "Custom", r.permissions.length, r.status].join(","))
      ];
      const blob = new Blob(["\uFEFF" + csvLines.join("\n")], { type: "text/csv;charset=utf-8;" });
      const link = document.createElement("a");
      link.href = URL.createObjectURL(blob);
      link.download = "roles-export.csv";
      link.click();
    });

    render();
    window.GaminoComponents?.filters?.syncAutoState(filterCard, getActiveFiltersCount() > 0, false);
    window.addEventListener("gamino:dirchange", render);
    window.addEventListener("gamino:datachange", render);
  }

  /* ========================================================================
     6. ROLE FORM CONTROLLER (Role Metadata Only — Permissions on Separate Page)
     ======================================================================== */
  function initRoleForm() {
    const form = document.getElementById("roleCrudForm");
    if (!form) return;

    const params = new URLSearchParams(window.location.search);
    const editId = params.get("id");
    const cloneId = params.get("clone");
    const editingRole = editId ? window.GaminoStore.getRoleById(editId) : null;
    const cloningRole = !editingRole && cloneId ? window.GaminoStore.getRoleById(cloneId) : null;

    const sourceRole = editingRole || cloningRole;
    if (sourceRole) {
      if (editingRole) {
        const titleEl = document.getElementById("roleFormPageTitle");
        if (titleEl) {
          titleEl.setAttribute("data-fa", `ویرایش نقش: ${editingRole.nameFa}`);
          titleEl.setAttribute("data-en", `Edit Role: ${editingRole.nameEn}`);
        }
        const permsLink = document.getElementById("roleFormPermsLink");
        if (permsLink) {
          permsLink.href = `role-permissions.html?id=${editingRole.id}`;
          permsLink.classList.remove("d-none");
        }
      }
      form.querySelector('[name="name_fa"]').value = editingRole ? sourceRole.nameFa : `${sourceRole.nameFa} (کپی)`;
      form.querySelector('[name="name_en"]').value = editingRole ? sourceRole.nameEn : `${sourceRole.nameEn} Copy`;
      form.querySelector('[name="slug"]').value = editingRole ? sourceRole.slug : `${sourceRole.slug}_copy`;
      form.querySelector('[name="description"]').value = sourceRole.descFa || "";

      const statusRad = form.querySelector(`input[name="status"][value="${sourceRole.status || "active"}"]`);
      if (statusRad) statusRad.checked = true;

      const scopesSelect = form.querySelector('[name="scopes[]"]');
      if (scopesSelect && Array.isArray(sourceRole.scopes)) {
        Array.from(scopesSelect.options).forEach((o) => {
          o.selected = sourceRole.scopes.includes(o.value);
        });
      }

      window.GaminoApp.applyTranslations();
      window.GaminoComponents?.refreshSelects();
    }

    form.addEventListener("submit", (e) => {
      e.preventDefault();
      if (!form.checkValidity()) {
        form.classList.add("was-validated");
        window.GaminoApp.toast(window.GaminoApp.isFa() ? "لطفاً فیلدهای الزامی فرم نقش را تکمیل کنید." : "Please fill required role fields.", "danger");
        return;
      }

      const scopesSelect = form.querySelector('[name="scopes[]"]');
      const scopes = scopesSelect ? Array.from(scopesSelect.selectedOptions).map((o) => o.value) : [];
      const checkedStatus = form.querySelector('input[name="status"]:checked')?.value || "active";
      const preservedPermissions = editingRole
        ? editingRole.permissions
        : cloningRole
          ? [...cloningRole.permissions]
          : ["dashboard.view"];

      window.GaminoStore.saveRole({
        id: editingRole ? editingRole.id : undefined,
        nameFa: form.querySelector('[name="name_fa"]').value.trim(),
        nameEn: form.querySelector('[name="name_en"]').value.trim() || form.querySelector('[name="name_fa"]').value.trim(),
        slug: form.querySelector('[name="slug"]').value.trim(),
        guardName: form.querySelector('[name="guard_name"]')?.value || "web",
        scopes,
        status: checkedStatus,
        descFa: form.querySelector('[name="description"]').value.trim(),
        descEn: form.querySelector('[name="description"]').value.trim(),
        permissions: preservedPermissions
      });
      window.GaminoApp.toast(window.GaminoApp.isFa() ? "مشخصات نقش با موفقیت ذخیره شد." : "Role saved!");
      setTimeout(() => {
        if (window.GaminoApp.navigateTo) window.GaminoApp.navigateTo("roles.html");
        else window.location.href = "roles.html";
      }, 450);
    });
  }

  /* ========================================================================
     6B. DEDICATED ROLE PERMISSIONS CONTROLLER (role-permissions.html)
     ======================================================================== */
  function initRolePermissions() {
    const root = document.getElementById("rolePermissionsPage");
    if (!root) return;

    const form = document.getElementById("rolePermissionsForm");
    const params = new URLSearchParams(window.location.search);
    const id = params.get("id") || 1;
    const role = window.GaminoStore.getRoleById(id) || window.GaminoStore.getRoles()[0];
    if (!role) return;

    const selectedPerms = new Set(role.permissions || []);
    let filterQuery = "";

    function renderHeader() {
      const isFa = window.GaminoApp.isFa();
      const titleEl = document.getElementById("rolePermsPageTitle");
      if (titleEl) {
        titleEl.setAttribute("data-fa", `مدیریت دسترسی‌ها: ${role.nameFa}`);
        titleEl.setAttribute("data-en", `Manage Permissions: ${role.nameEn}`);
      }
      const nameEl = document.getElementById("rolePermsName");
      if (nameEl) nameEl.textContent = isFa ? role.nameFa : role.nameEn;
      const slugEl = document.getElementById("rolePermsSlug");
      if (slugEl) slugEl.textContent = role.slug;
      const descEl = document.getElementById("rolePermsDesc");
      if (descEl) descEl.textContent = isFa ? role.descFa : role.descEn;
      const badgesEl = document.getElementById("rolePermsBadges");
      if (badgesEl) {
        const typeBadge = `<span class="badge ${role.isSystem ? "bg-info-subtle text-info-emphasis" : "bg-primary-subtle text-primary-emphasis"} rounded-pill fw-medium px-2 py-1">${role.isSystem ? (isFa ? "سیستمی" : "System") : (isFa ? "سفارشی" : "Custom")}</span>`;
        badgesEl.innerHTML = `${typeBadge} ${statusBadgeHTML(role.status)}`;
      }
      const editInfoLink = document.getElementById("rolePermsEditInfoLink");
      if (editInfoLink) editInfoLink.href = `role-form.html?id=${role.id}`;
      window.GaminoApp.applyTranslations();
    }

    function renderMatrix() {
      const isFa = window.GaminoApp.isFa();
      const catalog = window.GaminoStore.getPermissionsCatalog();
      const container = document.getElementById("permissionMatrixBody");
      if (!container) return;

      const q = filterQuery.trim().toLowerCase();
      const filtered = catalog.filter(
        (m) =>
          !q ||
          m.titleFa.includes(q) ||
          m.titleEn.toLowerCase().includes(q) ||
          m.actions.some((a) => a.labelFa.includes(q) || a.labelEn.toLowerCase().includes(q))
      );

      container.innerHTML = filtered
        .map((mod) => {
          const allChecked = mod.actions.every((a) => selectedPerms.has(a.key));
          return `
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <i class="bi ${mod.icon} text-muted"></i>
                  <div>
                    <div class="fw-semibold">${isFa ? mod.titleFa : mod.titleEn}</div>
                    <div class="font-mono text-muted" style="font-size:0.72rem">${mod.module}.*</div>
                  </div>
                </div>
              </td>
              <td>
                <div class="form-check form-switch">
                  <input class="form-check-input js-module-toggle" type="checkbox" data-module="${mod.module}" ${allChecked ? "checked" : ""}>
                </div>
              </td>
              <td>
                <div class="d-flex flex-wrap gap-3">
                  ${mod.actions
                    .map(
                      (act) => `
                    <label class="form-check d-inline-flex align-items-center gap-2 m-0">
                      <input class="form-check-input m-0 js-perm-cb" type="checkbox" name="permissions[]" value="${act.key}" ${selectedPerms.has(act.key) ? "checked" : ""}>
                      <span class="small">${isFa ? act.labelFa : act.labelEn}</span>
                    </label>`
                    )
                    .join("")}
                </div>
              </td>
            </tr>`;
        })
        .join("");

      const total = window.GaminoStore.getAllPermissionKeys().length;
      const countEl = document.getElementById("selectedPermsCounter");
      if (countEl) {
        countEl.textContent = isFa
          ? `${window.GaminoApp.toLocaleDigits(selectedPerms.size)} از ${window.GaminoApp.toLocaleDigits(total)} مجوز`
          : `${selectedPerms.size} / ${total} permissions`;
      }
      const master = document.getElementById("selectAllPermissionsSwitch");
      if (master) master.checked = selectedPerms.size === total;

      container.querySelectorAll(".js-perm-cb").forEach((cb) => {
        cb.addEventListener("change", () => {
          if (cb.checked) selectedPerms.add(cb.value);
          else selectedPerms.delete(cb.value);
          renderMatrix();
        });
      });

      container.querySelectorAll(".js-module-toggle").forEach((sw) => {
        sw.addEventListener("change", () => {
          const mod = catalog.find((m) => m.module === sw.getAttribute("data-module"));
          mod?.actions.forEach((a) => (sw.checked ? selectedPerms.add(a.key) : selectedPerms.delete(a.key)));
          renderMatrix();
        });
      });
    }

    document.getElementById("selectAllPermissionsSwitch")?.addEventListener("change", (e) => {
      if (e.target.checked) window.GaminoStore.getAllPermissionKeys().forEach((k) => selectedPerms.add(k));
      else selectedPerms.clear();
      renderMatrix();
    });

    document.getElementById("permSearchInput")?.addEventListener("input", (e) => {
      filterQuery = e.target.value;
      renderMatrix();
    });

    form?.addEventListener("submit", (e) => {
      e.preventDefault();
      window.GaminoStore.saveRole({
        id: role.id,
        permissions: [...selectedPerms]
      });
      window.GaminoApp.toast(window.GaminoApp.isFa() ? "دسترسی‌های نقش با موفقیت ذخیره شد." : "Role permissions saved!", "success");
    });

    renderHeader();
    renderMatrix();
    window.addEventListener("gamino:dirchange", () => {
      renderHeader();
      renderMatrix();
    });
  }

  /* ========================================================================
     7. ROLE DETAIL CONTROLLER
     ======================================================================== */
  function initRoleDetail() {
    const root = document.getElementById("roleDetailPage");
    if (!root) return;

    const params = new URLSearchParams(window.location.search);
    const id = params.get("id") || 1;
    const role = window.GaminoStore.getRoleById(id) || window.GaminoStore.getRoles()[0];
    if (!role) return;

    function render() {
      const isFa = window.GaminoApp.isFa();
      const users = window.GaminoStore.getUsersByRole(role.slug);

      const setTxt = (elId, txt) => {
        const el = document.getElementById(elId);
        if (el) el.textContent = txt;
      };

      setTxt("roleDetailTitle", isFa ? role.nameFa : role.nameEn);
      setTxt("roleDetailSlug", role.slug);
      setTxt("roleDetailDesc", isFa ? role.descFa : role.descEn);
      setTxt("roleDetailCreated", isFa ? role.createdAtFa : role.createdAtEn);
      setTxt("roleDetailMembersCount", window.GaminoApp.toLocaleDigits(users.length));
      setTxt("roleDetailPermsCount", window.GaminoApp.toLocaleDigits(role.permissions.length));

      const editLink = document.getElementById("roleDetailEditLink");
      if (editLink) editLink.href = `role-form.html?id=${role.id}`;

      const permsLink = document.getElementById("roleDetailPermsLink");
      if (permsLink) permsLink.href = `role-permissions.html?id=${role.id}`;

      const permsWrap = document.getElementById("roleDetailPermsGrid");
      if (permsWrap) {
        permsWrap.innerHTML = window.GaminoStore.getPermissionsCatalog()
          .map((mod) => {
            const active = mod.actions.filter((a) => role.permissions.includes(a.key));
            return `
              <div class="col-12 col-md-6">
                <div class="p-3 border rounded-3 h-100">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-semibold small">${isFa ? mod.titleFa : mod.titleEn}</span>
                    <span class="text-muted small">${window.GaminoApp.toLocaleDigits(active.length)}/${window.GaminoApp.toLocaleDigits(mod.actions.length)}</span>
                  </div>
                  <div class="d-flex flex-wrap gap-1">
                    ${mod.actions
                      .map((a) => {
                        const has = role.permissions.includes(a.key);
                        return `<span class="badge-outline" style="${has ? "" : "opacity:0.4"}">
                          <i class="bi ${has ? "bi-check2 text-success" : "bi-dash"}"></i>${isFa ? a.labelFa : a.labelEn}
                        </span>`;
                      })
                      .join("")}
                  </div>
                </div>
              </div>`;
          })
          .join("");
      }

      const membersBody = document.getElementById("roleDetailMembersBody");
      if (membersBody) {
        membersBody.innerHTML = users.length
          ? users
              .map(
                (u) => `
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <span class="avatar avatar-sm tone-${u.avatarTone}">${userAvatarInnerHTML(u)}</span>
                    <div>
                      <a href="user-detail.html?id=${u.id}" class="fw-semibold text-body text-decoration-none d-block">${window.GaminoStore.getFullName(u, window.GaminoApp.prefs.lang)}</a>
                      <small class="text-muted ltr-inline">${u.email}</small>
                    </div>
                  </div>
                </td>
                <td>${statusBadgeHTML(u.status)}</td>
                <td class="text-end"><a href="user-detail.html?id=${u.id}" class="btn-action"><i class="bi bi-eye"></i></a></td>
              </tr>`
              )
              .join("")
          : `<tr><td colspan="3" class="text-center text-muted py-3">${isFa ? "بدون عضو" : "No members"}</td></tr>`;
      }
    }

    document.getElementById("roleDetailDeleteBtn")?.addEventListener("click", () => {
      const isFa = window.GaminoApp.isFa();
      if (role.isSystem) {
        window.GaminoApp.alertSwal({
          icon: "error",
          title: isFa ? "غیرقابل حذف" : "Protected Role",
          text: isFa ? "نقش‌های سیستمی هسته قابل حذف نیستند." : "System roles cannot be deleted."
        });
        return;
      }
      window.GaminoApp.confirmDelete({
        title: isFa ? "حذف نقش" : "Delete Role?",
        text: isFa ? `آیا از حذف نقش <strong>«${role.nameFa}»</strong> مطمئن هستید؟` : `Delete <strong>${role.nameEn}</strong>?`,
        onConfirm: () => {
          window.GaminoStore.deleteRole(role.id);
          if (window.GaminoApp.navigateTo) window.GaminoApp.navigateTo("roles.html");
          else window.location.href = "roles.html";
        }
      });
    });

    render();
    window.addEventListener("gamino:dirchange", render);
  }

  document.addEventListener("DOMContentLoaded", () => {
    initDashboard();
    initUsersList();
    initUserForm();
    initUserDetail();
    initRolesList();
    initRoleForm();
    initRolePermissions();
    initRoleDetail();
  });
})(window, document);
