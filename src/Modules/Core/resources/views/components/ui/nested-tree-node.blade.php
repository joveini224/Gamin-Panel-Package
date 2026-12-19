@props([
    'node',
    'editable' => true,
    'deletable' => true,
    'collapsible' => true,
    'showIndentButtons' => true,
])

@php
  $data = is_array($node) ? $node : (method_exists($node, 'toTreeArray') ? $node->toTreeArray() : (array) $node);

  $id = $data['id'] ?? '';
  $title = $data['title'] ?? '';
  $subtitle = $data['subtitle'] ?? ($data['url'] ?? null);
  $icon = $data['icon'] ?? null;
  $badge = $data['badge'] ?? null;
  $badgeVariant = $data['badge_variant'] ?? 'secondary';
  $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
  $children = $data['children'] ?? [];
  if ($children instanceof \Illuminate\Support\Collection) {
      $children = $children->values()->all();
  }
  $hasChildren = count($children) > 0;

  $payload = $data;
  unset($payload['children']);
@endphp

<li
  class="nested-tree-item {{ $isActive ? '' : 'is-inactive' }}"
  data-tree-item
  data-id="{{ $id }}"
  data-payload='@json($payload)'
>
  <div class="nested-tree-card" draggable="true" data-tree-card>
    <div class="nested-tree-card-main">
      <button
        type="button"
        class="nested-tree-handle"
        title="{{ __('core::tree.drag_handle') }}"
        aria-label="{{ __('core::tree.drag_handle') }}"
        data-tree-handle
      >
        <i class="bi bi-grip-vertical"></i>
      </button>

      @if ($collapsible)
        <button
          type="button"
          class="nested-tree-toggle {{ $hasChildren ? '' : 'invisible' }}"
          title="{{ __('core::tree.toggle_children') }}"
          aria-label="{{ __('core::tree.toggle_children') }}"
          data-tree-action="toggle"
        >
          <i class="bi bi-chevron-down"></i>
        </button>
      @endif

      @if ($icon)
        <span class="nested-tree-icon" data-tree-icon>
          <i class="bi {{ $icon }}"></i>
        </span>
      @else
        <span class="nested-tree-icon d-none" data-tree-icon></span>
      @endif

      <div class="nested-tree-meta min-w-0 flex-grow-1">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <span class="nested-tree-title fw-medium text-truncate" data-tree-title>{{ $title }}</span>

          @if ($badge)
            <span class="badge text-bg-{{ $badgeVariant }}-subtle text-{{ $badgeVariant }}-emphasis border border-{{ $badgeVariant }}-subtle" data-tree-badge>{{ $badge }}</span>
          @else
            <span class="badge d-none" data-tree-badge></span>
          @endif

          <span class="badge text-bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle {{ $isActive ? 'd-none' : '' }}" data-tree-inactive-badge>
            {{ __('core::tree.inactive') }}
          </span>
        </div>

        @if ($subtitle)
          <div class="nested-tree-subtitle small text-body-secondary text-truncate" dir="auto" data-tree-subtitle>{{ $subtitle }}</div>
        @else
          <div class="nested-tree-subtitle small text-body-secondary text-truncate d-none" dir="auto" data-tree-subtitle></div>
        @endif
      </div>
    </div>

    <div class="nested-tree-actions d-flex align-items-center gap-1 flex-shrink-0">
      @if ($showIndentButtons)
        <button
          type="button"
          class="btn btn-sm btn-icon btn-light-subtle-border"
          title="{{ __('core::tree.outdent') }}"
          data-tree-action="outdent"
        >
          <i class="bi bi-text-indent-right"></i>
        </button>
        <button
          type="button"
          class="btn btn-sm btn-icon btn-light-subtle-border"
          title="{{ __('core::tree.indent') }}"
          data-tree-action="indent"
        >
          <i class="bi bi-text-indent-left"></i>
        </button>
      @endif

      @if ($editable)
        <button
          type="button"
          class="btn btn-sm btn-icon btn-light-subtle-border text-primary"
          title="{{ __('core::tree.edit') }}"
          data-tree-action="edit"
        >
          <i class="bi bi-pencil"></i>
        </button>
      @endif

      @if ($deletable)
        <button
          type="button"
          class="btn btn-sm btn-icon btn-light-subtle-border text-danger"
          title="{{ __('core::tree.delete') }}"
          data-tree-action="delete"
        >
          <i class="bi bi-trash3"></i>
        </button>
      @endif
    </div>
  </div>

  <ol class="nested-tree-list nested-tree-children" data-tree-list data-parent-id="{{ $id }}">
    @foreach ($children as $child)
      <x-core::ui.nested-tree-node
        :node="$child"
        :editable="$editable"
        :deletable="$deletable"
        :collapsible="$collapsible"
        :show-indent-buttons="$showIndentButtons"
      />
    @endforeach
  </ol>
</li>
