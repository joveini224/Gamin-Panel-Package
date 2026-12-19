@props([
    'id' => null,
    'items' => [],
    'saveUrl' => null,
    'saveMethod' => 'PUT',
    'maxDepth' => 4,
    'autoSave' => false,
    'editable' => true,
    'deletable' => true,
    'collapsible' => true,
    'showIndentButtons' => true,
    'showToolbar' => true,
    'showTip' => true,
    'emptyTitle' => null,
    'emptySubtitle' => null,
    'emptyIcon' => 'bi-diagram-3',
])

@php
  $treeId = $id ?: 'nestedTree_' . \Illuminate\Support\Str::random(6);
  $resolvedItems = $items instanceof \Illuminate\Support\Collection ? $items->values()->all() : array_values((array) $items);

  $treeConfig = [
      'id' => $treeId,
      'saveUrl' => $saveUrl,
      'saveMethod' => strtoupper((string) $saveMethod),
      'maxDepth' => (int) $maxDepth,
      'autoSave' => (bool) $autoSave,
      'editable' => (bool) $editable,
      'deletable' => (bool) $deletable,
      'collapsible' => (bool) $collapsible,
      'showIndentButtons' => (bool) $showIndentButtons,
      'i18n' => [
          'save_order' => __('core::tree.save_order'),
          'saving' => __('core::tree.saving'),
          'saved' => __('core::tree.saved'),
          'save_error' => __('core::tree.save_error'),
          'unsaved_changes' => __('core::tree.unsaved_changes'),
          'drag_handle' => __('core::tree.drag_handle'),
          'indent' => __('core::tree.indent'),
          'outdent' => __('core::tree.outdent'),
          'toggle_children' => __('core::tree.toggle_children'),
          'edit' => __('core::tree.edit'),
          'delete' => __('core::tree.delete'),
          'inactive' => __('core::tree.inactive'),
          'drop_inside_hint' => __('core::tree.drop_inside_hint'),
          'max_depth_reached' => __('core::tree.max_depth_reached', ['depth' => (int) $maxDepth]),
      ],
  ];
@endphp

<div
  id="{{ $treeId }}"
  {{ $attributes->merge(['class' => 'nested-tree-wrapper']) }}
  data-nested-tree
  data-config='@json($treeConfig)'
>
  @if ($showToolbar)
    <div class="nested-tree-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        @if ($collapsible)
          <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary" data-tree-action="expand-all">
              <i class="bi bi-arrows-expand me-1"></i>{{ __('core::tree.expand_all') }}
            </button>
            <button type="button" class="btn btn-outline-secondary" data-tree-action="collapse-all">
              <i class="bi bi-arrows-collapse me-1"></i>{{ __('core::tree.collapse_all') }}
            </button>
          </div>
        @endif

        <span class="badge text-bg-warning-subtle text-warning-emphasis border border-warning-subtle d-none" data-tree-dirty-badge>
          <i class="bi bi-dot"></i>{{ __('core::tree.unsaved_changes') }}
        </span>
      </div>

      <div class="d-flex align-items-center gap-2 flex-wrap">
        @isset($toolbar)
          {{ $toolbar }}
        @endisset

        @if ($saveUrl && ! $autoSave)
          <button type="button" class="btn btn-primary btn-sm" data-tree-action="save" disabled>
            <i class="bi bi-check2-circle me-1"></i>
            <span data-tree-save-label>{{ __('core::tree.save_order') }}</span>
          </button>
        @endif
      </div>
    </div>
  @endif

  @if ($showTip)
    <div class="nested-tree-tip small text-body-secondary mb-3 d-flex align-items-start gap-2">
      <i class="bi bi-info-circle text-primary mt-1"></i>
      <span>{{ __('core::tree.drag_tip') }}</span>
    </div>
  @endif

  <div class="nested-tree-empty text-center py-5 px-3 border rounded-3 bg-body-tertiary {{ count($resolvedItems) > 0 ? 'd-none' : '' }}" data-tree-empty>
    <div class="mb-2 text-body-secondary">
      <i class="bi {{ $emptyIcon }} fs-1 opacity-50"></i>
    </div>
    <h6 class="fw-semibold mb-1">{{ $emptyTitle ?: __('core::tree.empty_title') }}</h6>
    <p class="small text-body-secondary mb-0">{{ $emptySubtitle ?: __('core::tree.empty_subtitle') }}</p>
  </div>

  <ol class="nested-tree-list nested-tree-root {{ count($resolvedItems) === 0 ? 'd-none' : '' }}" data-tree-list data-parent-id="">
    @foreach ($resolvedItems as $node)
      <x-core::ui.nested-tree-node
        :node="$node"
        :editable="$editable"
        :deletable="$deletable"
        :collapsible="$collapsible"
        :show-indent-buttons="$showIndentButtons"
      />
    @endforeach
  </ol>
</div>
