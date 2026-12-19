/* ==========================================================================
   Reusable Nested Drag & Drop Tree Component (<x-core::ui.nested-tree>)
   ========================================================================== */

(function (window, document) {
  "use strict";

  const instances = new WeakMap();

  function escapeHtml(value) {
    return String(value ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }

  function showToast(message, type) {
    if (!message) {
      return;
    }

    if (window.GaminoApp && typeof window.GaminoApp.toast === "function") {
      window.GaminoApp.toast(message, type || "success");
    }
  }

  function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute("content") || "" : "";
  }

  class NestedTreeInstance {
    constructor(rootEl) {
      this.root = rootEl;
      this.config = this.parseConfig(rootEl.getAttribute("data-config"));
      this.rootList = rootEl.querySelector(":scope > [data-tree-list]");
      this.emptyEl = rootEl.querySelector("[data-tree-empty]");
      this.saveBtn = rootEl.querySelector('[data-tree-action="save"]');
      this.saveLabel = rootEl.querySelector("[data-tree-save-label]");
      this.dirtyBadge = rootEl.querySelector("[data-tree-dirty-badge]");

      this.draggedItem = null;
      this.dropTarget = null;
      this.dropPosition = null; // 'before' | 'inside' | 'after'
      this.dirty = false;
      this.saving = false;

      this.bindEvents();
      this.refreshControls();
    }

    parseConfig(raw) {
      try {
        return JSON.parse(raw || "{}");
      } catch (e) {
        return {};
      }
    }

    t(key, fallback) {
      return (this.config.i18n && this.config.i18n[key]) || fallback || key;
    }

    bindEvents() {
      this.root.addEventListener("click", (event) => {
        const actionBtn = event.target.closest("[data-tree-action]");
        if (!actionBtn || !this.root.contains(actionBtn)) {
          return;
        }

        const action = actionBtn.getAttribute("data-tree-action");
        if (action === "expand-all") {
          this.expandAll();
          return;
        }
        if (action === "collapse-all") {
          this.collapseAll();
          return;
        }
        if (action === "save") {
          this.save();
          return;
        }

        const itemEl = actionBtn.closest("[data-tree-item]");
        if (!itemEl) {
          return;
        }

        if (action === "toggle") {
          itemEl.classList.toggle("is-collapsed");
        } else if (action === "indent") {
          this.indentItem(itemEl);
        } else if (action === "outdent") {
          this.outdentItem(itemEl);
        } else if (action === "edit") {
          this.emit("nested-tree:edit", {
            id: itemEl.getAttribute("data-id"),
            node: this.getNodePayload(itemEl),
            element: itemEl,
          });
        } else if (action === "delete") {
          this.emit("nested-tree:delete", {
            id: itemEl.getAttribute("data-id"),
            node: this.getNodePayload(itemEl),
            element: itemEl,
          });
        }
      });

      this.root.addEventListener("dragstart", (event) => this.onDragStart(event));
      this.root.addEventListener("dragover", (event) => this.onDragOver(event));
      this.root.addEventListener("dragleave", (event) => this.onDragLeave(event));
      this.root.addEventListener("drop", (event) => this.onDrop(event));
      this.root.addEventListener("dragend", () => this.onDragEnd());
    }

    onDragStart(event) {
      const card = event.target.closest("[data-tree-card]");
      if (!card || !this.root.contains(card)) {
        return;
      }

      // Avoid starting drag when clicking action buttons
      if (event.target.closest("button:not([data-tree-handle])")) {
        event.preventDefault();
        return;
      }

      const itemEl = card.closest("[data-tree-item]");
      if (!itemEl) {
        return;
      }

      this.draggedItem = itemEl;
      itemEl.classList.add("is-dragging");

      if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = "move";
        event.dataTransfer.setData("text/plain", itemEl.getAttribute("data-id") || "");
      }
    }

    onDragOver(event) {
      if (!this.draggedItem) {
        return;
      }

      const card = event.target.closest("[data-tree-card]");
      if (!card || !this.root.contains(card)) {
        return;
      }

      const targetItem = card.closest("[data-tree-item]");
      if (!targetItem || targetItem === this.draggedItem || this.draggedItem.contains(targetItem)) {
        this.clearDropIndicators();
        return;
      }

      event.preventDefault();
      if (event.dataTransfer) {
        event.dataTransfer.dropEffect = "move";
      }

      const rect = card.getBoundingClientRect();
      const offsetY = event.clientY - rect.top;
      const ratio = rect.height > 0 ? offsetY / rect.height : 0.5;

      let position = "inside";
      if (ratio < 0.28) {
        position = "before";
      } else if (ratio > 0.72) {
        position = "after";
      }

      // Check maxDepth constraint before allowing drop
      const targetParentList = position === "inside"
        ? targetItem.querySelector(":scope > [data-tree-list]")
        : targetItem.parentElement;

      if (!this.canMoveInto(this.draggedItem, targetParentList)) {
        // Fallback from 'inside' to 'after' if nesting would exceed maxDepth
        if (position === "inside" && this.canMoveInto(this.draggedItem, targetItem.parentElement)) {
          position = "after";
        } else {
          this.clearDropIndicators();
          return;
        }
      }

      this.setDropIndicator(targetItem, position);
    }

    onDragLeave(event) {
      if (!this.draggedItem) {
        return;
      }
      if (!this.root.contains(event.relatedTarget)) {
        this.clearDropIndicators();
      }
    }

    onDrop(event) {
      if (!this.draggedItem || !this.dropTarget || !this.dropPosition) {
        this.clearDropIndicators();
        return;
      }

      event.preventDefault();

      const item = this.draggedItem;
      const target = this.dropTarget;
      const position = this.dropPosition;

      this.clearDropIndicators();

      if (item === target || item.contains(target)) {
        return;
      }

      if (position === "before") {
        target.parentElement.insertBefore(item, target);
      } else if (position === "after") {
        target.parentElement.insertBefore(item, target.nextElementSibling);
      } else if (position === "inside") {
        const childList = target.querySelector(":scope > [data-tree-list]");
        if (childList) {
          target.classList.remove("is-collapsed");
          childList.appendChild(item);
        }
      }

      this.handleStructureChanged();
    }

    onDragEnd() {
      if (this.draggedItem) {
        this.draggedItem.classList.remove("is-dragging");
      }
      this.draggedItem = null;
      this.clearDropIndicators();
    }

    setDropIndicator(targetItem, position) {
      if (this.dropTarget === targetItem && this.dropPosition === position) {
        return;
      }

      this.clearDropIndicators();
      this.dropTarget = targetItem;
      this.dropPosition = position;

      const card = targetItem.querySelector(":scope > [data-tree-card]");
      if (card) {
        card.classList.add("drop-" + position);
      }
    }

    clearDropIndicators() {
      if (this.dropTarget) {
        const card = this.dropTarget.querySelector(":scope > [data-tree-card]");
        if (card) {
          card.classList.remove("drop-before", "drop-inside", "drop-after");
        }
      }
      this.dropTarget = null;
      this.dropPosition = null;
    }

    getListDepth(listEl) {
      let depth = 1;
      let current = listEl;
      while (current && current !== this.rootList) {
        const parentList = current.parentElement ? current.parentElement.closest("[data-tree-list]") : null;
        if (!parentList) {
          break;
        }
        depth += 1;
        current = parentList;
      }
      return depth;
    }

    getSubtreeHeight(itemEl) {
      const childList = itemEl.querySelector(":scope > [data-tree-list]");
      if (!childList) {
        return 1;
      }
      const children = Array.from(childList.children).filter((el) => el.matches("[data-tree-item]"));
      if (children.length === 0) {
        return 1;
      }
      let maxChildHeight = 0;
      for (const child of children) {
        const h = this.getSubtreeHeight(child);
        if (h > maxChildHeight) {
          maxChildHeight = h;
        }
      }
      return 1 + maxChildHeight;
    }

    canMoveInto(itemEl, destinationList) {
      const maxDepth = Number(this.config.maxDepth || 0);
      if (maxDepth <= 0) {
        return true;
      }
      if (!destinationList) {
        return false;
      }
      const targetDepth = this.getListDepth(destinationList);
      const subtreeHeight = this.getSubtreeHeight(itemEl);
      return targetDepth + subtreeHeight - 1 <= maxDepth;
    }

    indentItem(itemEl) {
      const prevSibling = itemEl.previousElementSibling;
      if (!prevSibling || !prevSibling.matches("[data-tree-item]")) {
        return;
      }

      const targetChildList = prevSibling.querySelector(":scope > [data-tree-list]");
      if (!targetChildList) {
        return;
      }

      if (!this.canMoveInto(itemEl, targetChildList)) {
        showToast(this.t("max_depth_reached"), "warning");
        return;
      }

      prevSibling.classList.remove("is-collapsed");
      targetChildList.appendChild(itemEl);
      this.handleStructureChanged();
    }

    outdentItem(itemEl) {
      const parentList = itemEl.parentElement;
      if (!parentList || parentList === this.rootList) {
        return;
      }

      const parentItem = parentList.closest("[data-tree-item]");
      if (!parentItem || !parentItem.parentElement) {
        return;
      }

      parentItem.parentElement.insertBefore(itemEl, parentItem.nextElementSibling);
      this.handleStructureChanged();
    }

    expandAll() {
      this.root.querySelectorAll("[data-tree-item].is-collapsed").forEach((el) => {
        el.classList.remove("is-collapsed");
      });
    }

    collapseAll() {
      this.root.querySelectorAll("[data-tree-item]").forEach((el) => {
        const childList = el.querySelector(":scope > [data-tree-list]");
        if (childList && childList.querySelector("[data-tree-item]")) {
          el.classList.add("is-collapsed");
        }
      });
    }

    handleStructureChanged() {
      this.refreshControls();
      this.setDirty(true);

      this.emit("nested-tree:change", {
        flat: this.serialize(),
        tree: this.serializeTree(),
        dirty: this.dirty,
      });

      if (this.config.autoSave && this.config.saveUrl) {
        this.save();
      }
    }

    setDirty(isDirty) {
      this.dirty = Boolean(isDirty);
      if (this.dirtyBadge) {
        this.dirtyBadge.classList.toggle("d-none", !this.dirty);
      }
      if (this.saveBtn && !this.saving) {
        this.saveBtn.disabled = !this.dirty;
      }
    }

    refreshControls() {
      const items = this.root.querySelectorAll("[data-tree-item]");
      const hasItems = items.length > 0;

      if (this.emptyEl) {
        this.emptyEl.classList.toggle("d-none", hasItems);
      }
      if (this.rootList) {
        this.rootList.classList.toggle("d-none", !hasItems);
      }

      items.forEach((itemEl) => {
        const childList = itemEl.querySelector(":scope > [data-tree-list]");
        const hasChildren = Boolean(childList && childList.querySelector(":scope > [data-tree-item]"));
        const toggleBtn = itemEl.querySelector(':scope > [data-tree-card] [data-tree-action="toggle"]');
        if (toggleBtn) {
          toggleBtn.classList.toggle("invisible", !hasChildren);
        }

        const indentBtn = itemEl.querySelector(':scope > [data-tree-card] [data-tree-action="indent"]');
        if (indentBtn) {
          const prev = itemEl.previousElementSibling;
          const canIndent = Boolean(
            prev &&
            prev.matches("[data-tree-item]") &&
            this.canMoveInto(itemEl, prev.querySelector(":scope > [data-tree-list]"))
          );
          indentBtn.disabled = !canIndent;
        }

        const outdentBtn = itemEl.querySelector(':scope > [data-tree-card] [data-tree-action="outdent"]');
        if (outdentBtn) {
          outdentBtn.disabled = itemEl.parentElement === this.rootList;
        }
      });
    }

    serialize(listEl, parentId) {
      const targetList = listEl || this.rootList;
      const currentParentId = parentId === undefined ? null : parentId;
      const result = [];

      if (!targetList) {
        return result;
      }

      const directItems = Array.from(targetList.children).filter((el) => el.matches("[data-tree-item]"));
      directItems.forEach((itemEl, index) => {
        const rawId = itemEl.getAttribute("data-id");
        const numericId = Number(rawId);
        const id = Number.isNaN(numericId) ? rawId : numericId;

        result.push({
          id: id,
          parent_id: currentParentId,
          sort_order: index,
        });

        const childList = itemEl.querySelector(":scope > [data-tree-list]");
        if (childList) {
          result.push(...this.serialize(childList, id));
        }
      });

      return result;
    }

    serializeTree(listEl) {
      const targetList = listEl || this.rootList;
      if (!targetList) {
        return [];
      }

      return Array.from(targetList.children)
        .filter((el) => el.matches("[data-tree-item]"))
        .map((itemEl, index) => {
          const rawId = itemEl.getAttribute("data-id");
          const numericId = Number(rawId);
          const id = Number.isNaN(numericId) ? rawId : numericId;
          const childList = itemEl.querySelector(":scope > [data-tree-list]");

          return {
            id: id,
            sort_order: index,
            children: childList ? this.serializeTree(childList) : [],
          };
        });
    }

    async save() {
      if (!this.config.saveUrl || this.saving) {
        return false;
      }

      const flat = this.serialize();
      this.saving = true;

      if (this.saveBtn) {
        this.saveBtn.disabled = true;
      }
      if (this.saveLabel) {
        this.saveLabel.textContent = this.t("saving", "Saving...");
      }

      try {
        const response = await fetch(this.config.saveUrl, {
          method: this.config.saveMethod || "PUT",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-TOKEN": getCsrfToken(),
            "X-Requested-With": "XMLHttpRequest",
          },
          body: JSON.stringify({ items: flat }),
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
          throw new Error(data.message || this.t("save_error"));
        }

        this.setDirty(false);
        showToast(data.message || this.t("saved"), "success");
        this.emit("nested-tree:saved", { response: data, flat: flat });
        return true;
      } catch (error) {
        showToast(error.message || this.t("save_error"), "danger");
        this.emit("nested-tree:error", { error: error });
        return false;
      } finally {
        this.saving = false;
        if (this.saveLabel) {
          this.saveLabel.textContent = this.t("save_order", "Save Order");
        }
        if (this.saveBtn) {
          this.saveBtn.disabled = !this.dirty;
        }
      }
    }

    getNodePayload(itemEl) {
      try {
        return JSON.parse(itemEl.getAttribute("data-payload") || "{}");
      } catch (e) {
        return {};
      }
    }

    findItem(id) {
      return this.root.querySelector(`[data-tree-item][data-id="${CSS.escape(String(id))}"]`);
    }

    addNode(node, parentId) {
      const li = this.buildNodeElement(node);
      let targetList = this.rootList;

      if (parentId !== undefined && parentId !== null && parentId !== "") {
        const parentItem = this.findItem(parentId);
        const childList = parentItem ? parentItem.querySelector(":scope > [data-tree-list]") : null;
        if (childList) {
          parentItem.classList.remove("is-collapsed");
          targetList = childList;
        }
      }

      if (targetList) {
        targetList.appendChild(li);
      }

      this.refreshControls();
      return li;
    }

    updateNode(id, node) {
      const itemEl = this.findItem(id);
      if (!itemEl) {
        return null;
      }

      const payload = { ...this.getNodePayload(itemEl), ...node };
      delete payload.children;
      itemEl.setAttribute("data-payload", JSON.stringify(payload));

      const isActive = payload.is_active === undefined ? true : Boolean(payload.is_active);
      itemEl.classList.toggle("is-inactive", !isActive);

      const titleEl = itemEl.querySelector(":scope > [data-tree-card] [data-tree-title]");
      if (titleEl) {
        titleEl.textContent = payload.title || "";
      }

      const subtitle = payload.subtitle ?? payload.url ?? "";
      const subtitleEl = itemEl.querySelector(":scope > [data-tree-card] [data-tree-subtitle]");
      if (subtitleEl) {
        subtitleEl.textContent = subtitle;
        subtitleEl.classList.toggle("d-none", !subtitle);
      }

      const iconEl = itemEl.querySelector(":scope > [data-tree-card] [data-tree-icon]");
      if (iconEl) {
        if (payload.icon) {
          iconEl.innerHTML = `<i class="bi ${escapeHtml(payload.icon)}"></i>`;
          iconEl.classList.remove("d-none");
        } else {
          iconEl.innerHTML = "";
          iconEl.classList.add("d-none");
        }
      }

      const badgeEl = itemEl.querySelector(":scope > [data-tree-card] [data-tree-badge]");
      if (badgeEl) {
        if (payload.badge) {
          const variant = payload.badge_variant || "secondary";
          badgeEl.className = `badge text-bg-${variant}-subtle text-${variant}-emphasis border border-${variant}-subtle`;
          badgeEl.textContent = payload.badge;
        } else {
          badgeEl.className = "badge d-none";
          badgeEl.textContent = "";
        }
      }

      const inactiveBadge = itemEl.querySelector(":scope > [data-tree-card] [data-tree-inactive-badge]");
      if (inactiveBadge) {
        inactiveBadge.classList.toggle("d-none", isActive);
      }

      return itemEl;
    }

    removeNode(id) {
      const itemEl = this.findItem(id);
      if (!itemEl) {
        return false;
      }
      itemEl.remove();
      this.refreshControls();
      return true;
    }

    buildNodeElement(node) {
      const payload = { ...node };
      delete payload.children;

      const isActive = payload.is_active === undefined ? true : Boolean(payload.is_active);
      const subtitle = payload.subtitle ?? payload.url ?? "";
      const badgeVariant = payload.badge_variant || "secondary";

      const li = document.createElement("li");
      li.className = `nested-tree-item ${isActive ? "" : "is-inactive"}`;
      li.setAttribute("data-tree-item", "");
      li.setAttribute("data-id", String(payload.id));
      li.setAttribute("data-payload", JSON.stringify(payload));

      li.innerHTML = `
        <div class="nested-tree-card" draggable="true" data-tree-card>
          <div class="nested-tree-card-main">
            <button type="button" class="nested-tree-handle" title="${escapeHtml(this.t("drag_handle"))}" aria-label="${escapeHtml(this.t("drag_handle"))}" data-tree-handle>
              <i class="bi bi-grip-vertical"></i>
            </button>
            ${this.config.collapsible !== false ? `
              <button type="button" class="nested-tree-toggle invisible" title="${escapeHtml(this.t("toggle_children"))}" aria-label="${escapeHtml(this.t("toggle_children"))}" data-tree-action="toggle">
                <i class="bi bi-chevron-down"></i>
              </button>
            ` : ""}
            <span class="nested-tree-icon ${payload.icon ? "" : "d-none"}" data-tree-icon>
              ${payload.icon ? `<i class="bi ${escapeHtml(payload.icon)}"></i>` : ""}
            </span>
            <div class="nested-tree-meta min-w-0 flex-grow-1">
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="nested-tree-title fw-medium text-truncate" data-tree-title>${escapeHtml(payload.title || "")}</span>
                <span class="badge ${payload.badge ? `text-bg-${escapeHtml(badgeVariant)}-subtle text-${escapeHtml(badgeVariant)}-emphasis border border-${escapeHtml(badgeVariant)}-subtle` : "d-none"}" data-tree-badge>${escapeHtml(payload.badge || "")}</span>
                <span class="badge text-bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle ${isActive ? "d-none" : ""}" data-tree-inactive-badge>${escapeHtml(this.t("inactive"))}</span>
              </div>
              <div class="nested-tree-subtitle small text-body-secondary text-truncate ${subtitle ? "" : "d-none"}" dir="auto" data-tree-subtitle>${escapeHtml(subtitle)}</div>
            </div>
          </div>
          <div class="nested-tree-actions d-flex align-items-center gap-1 flex-shrink-0">
            ${this.config.showIndentButtons !== false ? `
              <button type="button" class="btn btn-sm btn-icon btn-light-subtle-border" title="${escapeHtml(this.t("outdent"))}" data-tree-action="outdent">
                <i class="bi bi-text-indent-right"></i>
              </button>
              <button type="button" class="btn btn-sm btn-icon btn-light-subtle-border" title="${escapeHtml(this.t("indent"))}" data-tree-action="indent">
                <i class="bi bi-text-indent-left"></i>
              </button>
            ` : ""}
            ${this.config.editable !== false ? `
              <button type="button" class="btn btn-sm btn-icon btn-light-subtle-border text-primary" title="${escapeHtml(this.t("edit"))}" data-tree-action="edit">
                <i class="bi bi-pencil"></i>
              </button>
            ` : ""}
            ${this.config.deletable !== false ? `
              <button type="button" class="btn btn-sm btn-icon btn-light-subtle-border text-danger" title="${escapeHtml(this.t("delete"))}" data-tree-action="delete">
                <i class="bi bi-trash3"></i>
              </button>
            ` : ""}
          </div>
        </div>
        <ol class="nested-tree-list nested-tree-children" data-tree-list data-parent-id="${escapeHtml(payload.id)}"></ol>
      `;

      return li;
    }

    emit(name, detail) {
      this.root.dispatchEvent(new CustomEvent(name, { bubbles: true, detail: detail }));
    }
  }

  const NestedTree = {
    init(el) {
      if (!el) {
        return null;
      }
      if (instances.has(el)) {
        return instances.get(el);
      }
      const instance = new NestedTreeInstance(el);
      instances.set(el, instance);
      return instance;
    },

    initAll(scope) {
      (scope || document).querySelectorAll("[data-nested-tree]").forEach((el) => {
        this.init(el);
      });
    },

    getInstance(elOrSelector) {
      const el = typeof elOrSelector === "string" ? document.querySelector(elOrSelector) : elOrSelector;
      return el ? (instances.get(el) || this.init(el)) : null;
    },
  };

  window.NestedTree = NestedTree;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => NestedTree.initAll());
  } else {
    NestedTree.initAll();
  }
})(window, document);
