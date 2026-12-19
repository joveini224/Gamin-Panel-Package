@extends('core::layouts.admin')

@section('title', __('media::media.page_title'))
@section('page_id', 'mediaPage')

@section('content')
  <x-core::ui.page-header
    :title="__('media::media.heading')"
    :subtitle="__('media::media.subtitle')"
  />

  @if ($errors->any())
    @push('scripts')
      <script>
        document.addEventListener('DOMContentLoaded', () => {
          window.GaminoApp?.toast(@json($errors->first()), 'danger');
        });
      </script>
    @endpush
  @endif

  <div class="row g-3">
    <!-- Sidebar: Upload + Folders -->
    <div class="col-12 col-lg-3 d-flex flex-column gap-3">
      <!-- Upload Card -->
      <x-core::ui.card
        :title="__('media::media.upload_title')"
        icon="bi-cloud-arrow-up"
      >
        <form method="POST" action="{{ route('media.upload') }}" enctype="multipart/form-data">
          @csrf

          <div class="mb-3">
            <label for="mediaUploadFiles" class="form-label fw-medium">{{ __('media::media.select_files') }}</label>
            <input type="file" id="mediaUploadFiles" name="files[]" class="form-control" multiple required />
          </div>

          <x-core::form.select
            name="visibility"
            id="mediaUploadVisibility"
            :label="__('media::media.visibility_label')"
            :options="[
              'public' => __('media::media.visibility_public'),
              'private' => __('media::media.visibility_private'),
            ]"
            selected="public"
          />

          <x-core::form.select
            name="folder_id"
            id="mediaUploadFolder"
            :label="__('media::media.folder_label')"
            :placeholder="__('media::media.root_folder')"
            :options="$folderOptions"
            :selected="$currentFolderId"
          />

          <x-core::ui.button
            type="submit"
            variant="primary"
            icon="bi-upload"
            :block="true"
            :label="__('media::media.upload_btn')"
          />
        </form>
      </x-core::ui.card>

      <!-- Folders Card -->
      <x-core::ui.card
        :title="__('media::media.folders')"
        icon="bi-folder2-open"
      >
        <div class="list-group list-group-flush mb-3">
          <a href="{{ route('media.index') }}" @class(['list-group-item list-group-item-action d-flex align-items-center gap-2 rounded-2 border-0 px-2 py-2 small', 'active' => $currentFolderId === null])>
            <i class="bi bi-grid"></i>
            <span>{{ __('media::media.all_files') }}</span>
          </a>

          @foreach ($folders as $folder)
            <div class="d-flex align-items-center justify-content-between gap-1">
              <a href="{{ route('media.index', ['folder_id' => $folder->encodedId()]) }}" @class(['list-group-item list-group-item-action d-flex align-items-center gap-2 rounded-2 border-0 px-2 py-2 small flex-grow-1', 'active' => $currentFolderId === $folder->id])>
                <i class="bi bi-folder-fill"></i>
                <span class="text-truncate">{{ $folder->name }}</span>
              </a>
              <form
                method="POST"
                action="{{ route('media.folders.destroy', $folder) }}"
                data-confirm-delete="{{ __('media::media.confirm_delete_folder', ['name' => $folder->name]) }}"
              >
                @csrf
                @method('DELETE')
                <button type="submit" class="gamino-media-folder-delete-btn" aria-label="{{ __('media::media.delete') }}">
                  <i class="bi bi-trash3"></i>
                </button>
              </form>
            </div>
          @endforeach
        </div>

        <form method="POST" action="{{ route('media.folders.store') }}" class="d-flex gap-2">
          @csrf
          <input type="text" name="name" class="form-control form-control-sm" placeholder="{{ __('media::media.folder_name_placeholder') }}" required />
          <x-core::ui.button type="submit" variant="outline-primary" size="sm" icon="bi-folder-plus" aria-label="{{ __('media::media.create_folder') }}" />
        </form>
      </x-core::ui.card>
    </div>

    <!-- Main: Filters + Media Grid -->
    <div class="col-12 col-lg-9 d-flex flex-column gap-3">
      <!-- Filter Bar -->
      <x-core::ui.card body-class="p-3">
        <form method="GET" action="{{ route('media.index') }}" class="row g-2 align-items-end">
          @if ($currentFolderId !== null)
            <input type="hidden" name="folder_id" value="{{ $encodedCurrentFolderId }}" />
          @endif

          <div class="col-12 col-md-5">
            <x-core::form.input
              name="search"
              id="mediaFilterSearch"
              icon="bi-search"
              :value="$filters['search']"
              :placeholder="__('media::media.search_placeholder')"
              wrapper-class="mb-0"
              :preserve-old="false"
            />
          </div>

          <div class="col-6 col-md-3">
            <x-core::form.select
              name="type"
              id="mediaFilterType"
              :placeholder="__('media::media.all_types')"
              :options="[
                'image' => __('media::media.type_image'),
                'document' => __('media::media.type_document'),
                'video' => __('media::media.type_video'),
                'audio' => __('media::media.type_audio'),
              ]"
              :selected="$filters['type']"
              wrapper-class="mb-0"
              :preserve-old="false"
            />
          </div>

          <div class="col-6 col-md-2">
            <x-core::form.select
              name="visibility"
              id="mediaFilterVisibility"
              :placeholder="__('media::media.all_visibility')"
              :options="[
                'public' => __('media::media.visibility_public'),
                'private' => __('media::media.visibility_private'),
              ]"
              :selected="$filters['visibility']"
              wrapper-class="mb-0"
              :preserve-old="false"
            />
          </div>

          <div class="col-12 col-md-2">
            <x-core::ui.button
              type="submit"
              variant="primary"
              :block="true"
              icon="bi-funnel"
              :label="__('media::media.filter_btn')"
            />
          </div>
        </form>
      </x-core::ui.card>

      <!-- Media Items Grid -->
      @if ($mediaItems->isEmpty())
        <x-core::ui.card body-class="text-center py-5 text-muted">
          <i class="bi bi-folder2-open fs-1 d-block mb-2 opacity-50"></i>
          <div>{{ __('media::media.empty') }}</div>
        </x-core::ui.card>
      @else
        <div class="row g-3">
          @foreach ($mediaItems as $item)
            <div class="col-12 col-sm-6 col-xl-4">
              <div class="card h-100 card-hover overflow-hidden">
                <div class="bg-body-tertiary d-flex align-items-center justify-content-center position-relative p-2" style="height: 170px;">
                  @if ($item->isImage())
                    <img
                      src="{{ $item->hasVariant('thumb') ? $item->url('thumb') : $item->url() }}"
                      alt="{{ $item->alt ?? $item->original_name }}"
                      class="w-100 h-100 object-fit-contain"
                    />
                  @else
                    <div class="text-center text-body-secondary">
                      <i class="bi bi-file-earmark-text fs-1 d-block"></i>
                      <span class="small text-uppercase fw-semibold ltr-inline">{{ $item->extension }}</span>
                    </div>
                  @endif

                  <div class="position-absolute top-0 end-0 p-2 d-flex gap-1">
                    <x-core::ui.badge
                      :variant="$item->isPublic() ? 'success' : 'warning'"
                      :text="$item->isPublic() ? __('media::media.visibility_public') : __('media::media.visibility_private')"
                    />
                  </div>
                </div>

                <div class="card-body p-3 d-flex flex-column gap-2">
                  <div class="fw-semibold small text-truncate" title="{{ $item->original_name }}">{{ $item->original_name }}</div>
                  <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 0.75rem;">
                    <span class="ltr-inline">{{ $item->humanSize() }}</span>
                    <span class="ltr-inline badge bg-secondary-subtle text-secondary-emphasis">{{ $item->disk }}</span>
                  </div>

                  <div class="d-flex flex-wrap gap-1 pt-2 border-top mt-auto">
                    <a href="{{ $item->indirectUrl(download: true) }}" class="btn btn-sm btn-light-subtle-border" title="{{ __('media::media.download') }}">
                      <i class="bi bi-download"></i>
                    </a>
                    <button
                      type="button"
                      class="btn btn-sm btn-light-subtle-border"
                      data-copy-text="{{ $item->indirectUrl() }}"
                      data-copied-label="{{ __('media::media.copied') }}"
                      title="{{ __('media::media.indirect_link') }}"
                    >
                      <i class="bi bi-link-45deg"></i>
                    </button>
                    <button
                      type="button"
                      class="btn btn-sm btn-light-subtle-border"
                      data-generate-temp-link="{{ route('media.temporary-link', $item) }}"
                      data-copied-label="{{ __('media::media.copied') }}"
                      title="{{ __('media::media.temporary_link') }}"
                    >
                      <i class="bi bi-clock-history"></i>
                    </button>
                    <form
                      method="POST"
                      action="{{ route('media.destroy', $item) }}"
                      class="ms-auto"
                      data-confirm-delete="{{ __('media::media.confirm_delete_file', ['name' => $item->original_name]) }}"
                    >
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('media::media.delete') }}">
                        <i class="bi bi-trash3"></i>
                      </button>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          @endforeach
        </div>

        <div class="mt-2">
          {{ $mediaItems->links() }}
        </div>
      @endif
    </div>
  </div>
@endsection
