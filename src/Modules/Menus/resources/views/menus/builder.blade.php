@extends('core::layouts.admin')

@section('title', $menu->name . ' - ' . __('menus::menus.builder_title'))
@section('page_id', 'menusBuilderPage')

@section('content')
  <x-core::ui.page-header
    :title="$menu->name"
    :subtitle="__('menus::menus.builder_subtitle')"
  >
    <x-slot:actions>
      <x-core::ui.button
        :href="route('menus.edit', $menu)"
        variant="light-subtle-border"
        size="sm"
        icon="bi-sliders"
        :label="__('menus::menus.tabs.settings')"
      />
      <x-core::ui.button
        :href="route('menus.index')"
        variant="light-subtle-border"
        size="sm"
        icon="bi-arrow-right"
        :icon-flip="true"
        :label="__('menus::menus.back_to_list')"
      />
    </x-slot:actions>
  </x-core::ui.page-header>

  <div class="row g-3">
    {{-- Add Custom Link Panel --}}
    <div class="col-12 col-lg-4">
        <x-core::ui.card :title="__('menus::menus.sections.add_item')" icon="bi-plus-circle" class="mb-3">
          <form id="addMenuItemForm" action="{{ route('menus.items.store', $menu) }}" method="POST" autocomplete="off">
            @csrf
            <input type="hidden" name="type" value="link" />

            <div class="mb-3">
              <x-core::form.input
                name="title"
                id="newItemTitle"
                :label="__('menus::menus.item_fields.title')"
                placeholder="مثلاً: صفحه اصلی"
                icon="bi-type"
                wrapper-class="mb-0"
                required
              />
            </div>

            <div class="mb-3">
              <x-core::form.input
                name="url"
                id="newItemUrl"
                :label="__('menus::menus.item_fields.url')"
                placeholder="/about"
                :hint="__('menus::menus.hints.url')"
                icon="bi-link-45deg"
                :ltr="true"
                wrapper-class="mb-0"
                required
              />
            </div>

            <div class="mb-3">
              <x-core::form.select
                name="target"
                id="newItemTarget"
                :label="__('menus::menus.item_fields.target')"
                :options="[
                  '_self' => __('menus::menus.targets._self'),
                  '_blank' => __('menus::menus.targets._blank'),
                ]"
                selected="_self"
                wrapper-class="mb-0"
              />
            </div>

            <div class="mb-3">
              <x-core::form.icon-picker
                name="icon"
                id="newItemIcon"
                :label="__('menus::menus.item_fields.icon')"
                placeholder="bi-house"
                wrapper-class="mb-0"
              />
            </div>

            <div class="mb-3">
              <x-core::form.input
                name="css_class"
                id="newItemCssClass"
                :label="__('menus::menus.item_fields.css_class')"
                placeholder="nav-highlight"
                :ltr="true"
                wrapper-class="mb-0"
              />
            </div>

            <div class="mb-3">
              <x-core::form.checkbox
                name="is_active"
                id="newItemIsActive"
                :label="__('menus::menus.item_fields.is_active')"
                :checked="true"
                :switch="true"
                wrapper-class="mb-0"
              />
            </div>

            <div class="d-grid">
              <x-core::ui.button
                type="submit"
                variant="primary"
                icon="bi-plus-lg"
                :label="__('menus::menus.actions.add_item')"
              />
            </div>

            <p class="small text-body-secondary mt-3 mb-0">
              <i class="bi bi-layers me-1"></i>{{ __('menus::menus.hints.future_sources') }}
            </p>
          </form>
        </x-core::ui.card>

        {{-- Frontend Usage Snippet --}}
        <x-core::ui.card :title="__('menus::menus.sections.frontend_usage')" icon="bi-code-slash">
          @php
            $bladeSnippet = '<x-menus::render slug="' . $menu->slug . '" />';
          @endphp
          <div class="bg-body-tertiary border rounded-2 p-2 d-flex align-items-center justify-content-between gap-2" dir="ltr">
            <code class="small text-break" id="menuBladeSnippet">{{ $bladeSnippet }}</code>
            <button
              type="button"
              class="btn btn-sm btn-light-subtle-border flex-shrink-0"
              id="copyMenuSnippetBtn"
              title="{{ __('menus::menus.actions.copy_snippet') }}"
            >
              <i class="bi bi-clipboard"></i>
            </button>
          </div>
          @if ($menu->location)
            <div class="small text-body-secondary mt-2" dir="ltr">
              <code>&lt;x-menus::render location="{{ $menu->location }}" /&gt;</code>
            </div>
          @endif
        </x-core::ui.card>
      </div>

      {{-- Reusable Nested Drag & Drop Tree --}}
      <div class="col-12 col-lg-8">
        <x-core::ui.card :title="__('menus::menus.sections.tree')" icon="bi-diagram-3">
          <x-core::ui.nested-tree
            id="menuBuilderTree"
            :items="$treeItems"
            :save-url="route('menus.items.reorder', $menu)"
            save-method="PUT"
            :max-depth="$maxDepth"
            :empty-title="__('menus::menus.empty_tree_title')"
            :empty-subtitle="__('menus::menus.empty_tree_subtitle')"
          />
        </x-core::ui.card>
      </div>
    </div>

  {{-- Edit Item Modal --}}
  <div class="modal fade" id="editMenuItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bi bi-pencil-square me-2 text-primary"></i>{{ __('menus::menus.actions.edit_item') }}
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('core::common.close') }}"></button>
        </div>

        <form id="editMenuItemForm" autocomplete="off">
          <div class="modal-body">
            <input type="hidden" name="id" id="editItemId" />
            <input type="hidden" name="type" id="editItemType" value="link" />

            <div class="mb-3">
              <label for="editItemTitle" class="form-label">{{ __('menus::menus.item_fields.title') }}</label>
              <input type="text" class="form-control" name="title" id="editItemTitle" required maxlength="150" />
            </div>

            <div class="mb-3">
              <label for="editItemUrl" class="form-label">{{ __('menus::menus.item_fields.url') }}</label>
              <input type="text" class="form-control" name="url" id="editItemUrl" dir="ltr" required maxlength="2048" />
            </div>

            <div class="mb-3">
              <label for="editItemTarget" class="form-label">{{ __('menus::menus.item_fields.target') }}</label>
              <select class="form-select" name="target" id="editItemTarget">
                <option value="_self">{{ __('menus::menus.targets._self') }}</option>
                <option value="_blank">{{ __('menus::menus.targets._blank') }}</option>
              </select>
            </div>

            <div class="mb-3">
              <x-core::form.icon-picker
                name="icon"
                id="editItemIcon"
                :label="__('menus::menus.item_fields.icon')"
                placeholder="bi-house"
                wrapper-class="mb-0"
                :preserve-old="false"
              />
            </div>

            <div class="mb-3">
              <label for="editItemCssClass" class="form-label">{{ __('menus::menus.item_fields.css_class') }}</label>
              <input type="text" class="form-control" name="css_class" id="editItemCssClass" dir="ltr" maxlength="120" />
            </div>

            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="editItemIsActive" value="1" />
              <label class="form-check-label" for="editItemIsActive">{{ __('menus::menus.item_fields.is_active') }}</label>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-light-subtle-border" data-bs-dismiss="modal">{{ __('menus::menus.actions.cancel') }}</button>
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-check2-circle me-1"></i>{{ __('menus::menus.actions.save_item') }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
(function () {
  const treeEl = document.getElementById("menuBuilderTree");
  const addForm = document.getElementById("addMenuItemForm");
  const editModalEl = document.getElementById("editMenuItemModal");
  const editForm = document.getElementById("editMenuItemForm");
  const copyBtn = document.getElementById("copyMenuSnippetBtn");
  const snippetEl = document.getElementById("menuBladeSnippet");

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
  const itemUrlTemplate = @json(route('menus.items.update', ['menu' => $menu, 'item' => '__ITEM_ID__']));
  const confirmDeleteTemplate = @json(__('menus::menus.confirm_delete_item', ['title' => '__TITLE__']));
  const i18n = {
    deleteTitle: @json(__('core::tree.delete')),
    cancel: @json(__('menus::menus.actions.cancel')),
    snippetCopied: @json(__('menus::menus.messages.snippet_copied')),
    requestError: @json(__('menus::menus.messages.request_error')),
  };

  function toast(message, type) {
    if (window.GaminoApp && typeof window.GaminoApp.toast === "function") {
      window.GaminoApp.toast(message, type || "success");
    }
  }

  function itemEndpoint(id) {
    return itemUrlTemplate.replace("__ITEM_ID__", encodeURIComponent(String(id)));
  }

  // Copy Blade snippet
  if (copyBtn && snippetEl) {
    copyBtn.addEventListener("click", async () => {
      try {
        await navigator.clipboard.writeText(snippetEl.textContent || "");
        toast(i18n.snippetCopied, "success");
      } catch (e) {}
    });
  }

  // Create new menu item
  if (addForm && treeEl) {
    addForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      const submitBtn = addForm.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;

      const formData = new FormData(addForm);
      const payload = {
        type: formData.get("type") || "link",
        title: formData.get("title"),
        url: formData.get("url"),
        target: formData.get("target") || "_self",
        icon: formData.get("icon") || null,
        css_class: formData.get("css_class") || null,
        is_active: addForm.querySelector("#newItemIsActive")?.checked ? 1 : 0,
      };

      try {
        const response = await fetch(addForm.action, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-TOKEN": csrfToken,
            "X-Requested-With": "XMLHttpRequest",
          },
          body: JSON.stringify(payload),
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
          throw new Error(data.message || i18n.requestError);
        }

        const tree = window.NestedTree.getInstance(treeEl);
        if (tree && data.item) {
          tree.addNode(data.item);
        }

        addForm.reset();
        const activeCheckbox = addForm.querySelector("#newItemIsActive");
        if (activeCheckbox) activeCheckbox.checked = true;

        toast(data.message, "success");
      } catch (error) {
        toast(error.message || i18n.requestError, "danger");
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }

  // Open Edit modal on tree edit event
  const editModal = editModalEl && window.bootstrap ? new window.bootstrap.Modal(editModalEl) : null;

  if (treeEl) {
    treeEl.addEventListener("nested-tree:edit", (event) => {
      const node = event.detail?.node || {};
      if (!editForm || !editModal) return;

      editForm.querySelector("#editItemId").value = node.id ?? "";
      editForm.querySelector("#editItemType").value = node.type || "link";
      editForm.querySelector("#editItemTitle").value = node.title || "";
      editForm.querySelector("#editItemUrl").value = node.url || "";
      editForm.querySelector("#editItemTarget").value = node.target || "_self";
      if (window.GaminoIconPicker) {
        window.GaminoIconPicker.setValue("#editItemIcon", node.icon || "");
      } else {
        editForm.querySelector("#editItemIcon").value = node.icon || "";
      }
      editForm.querySelector("#editItemCssClass").value = node.css_class || "";
      editForm.querySelector("#editItemIsActive").checked = node.is_active !== false;

      editModal.show();
    });

    // Delete item on tree delete event
    treeEl.addEventListener("nested-tree:delete", async (event) => {
      const id = event.detail?.id;
      const node = event.detail?.node || {};
      if (!id) return;

      const confirmText = confirmDeleteTemplate.replace("__TITLE__", node.title || "");
      let confirmed = false;

      if (window.Swal) {
        const result = await window.Swal.fire({
          title: i18n.deleteTitle,
          text: confirmText,
          icon: "warning",
          showCancelButton: true,
          confirmButtonText: i18n.deleteTitle,
          cancelButtonText: i18n.cancel,
          confirmButtonColor: "#dc2626",
        });
        confirmed = result.isConfirmed;
      } else {
        confirmed = window.confirm(confirmText);
      }

      if (!confirmed) return;

      try {
        const response = await fetch(itemEndpoint(id), {
          method: "DELETE",
          headers: {
            "Accept": "application/json",
            "X-CSRF-TOKEN": csrfToken,
            "X-Requested-With": "XMLHttpRequest",
          },
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
          throw new Error(data.message || i18n.requestError);
        }

        const tree = window.NestedTree.getInstance(treeEl);
        if (tree) {
          tree.removeNode(id);
        }
        toast(data.message, "success");
      } catch (error) {
        toast(error.message || i18n.requestError, "danger");
      }
    });
  }

  // Save edited item
  if (editForm && treeEl) {
    editForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      const id = editForm.querySelector("#editItemId").value;
      if (!id) return;

      const submitBtn = editForm.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;

      const payload = {
        type: editForm.querySelector("#editItemType").value || "link",
        title: editForm.querySelector("#editItemTitle").value,
        url: editForm.querySelector("#editItemUrl").value,
        target: editForm.querySelector("#editItemTarget").value || "_self",
        icon: editForm.querySelector("#editItemIcon").value || null,
        css_class: editForm.querySelector("#editItemCssClass").value || null,
        is_active: editForm.querySelector("#editItemIsActive").checked ? 1 : 0,
      };

      try {
        const response = await fetch(itemEndpoint(id), {
          method: "PUT",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-TOKEN": csrfToken,
            "X-Requested-With": "XMLHttpRequest",
          },
          body: JSON.stringify(payload),
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
          throw new Error(data.message || i18n.requestError);
        }

        const tree = window.NestedTree.getInstance(treeEl);
        if (tree && data.item) {
          tree.updateNode(id, data.item);
        }
        if (editModal) editModal.hide();
        toast(data.message, "success");
      } catch (error) {
        toast(error.message || i18n.requestError, "danger");
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }
})();
</script>
@endpush
