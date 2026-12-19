@php
  $cropEnabledDefault = (bool) config('media.image.crop_on_upload', false);
  $cropAspectRatioDefault = config('media.image.crop_aspect_ratio');
  $i18nPayload = [
    'loading' => __('media::media.modal_loading'),
    'empty' => __('media::media.empty'),
    'allFolders' => __('media::media.all_files'),
    'paginationTemplate' => __('media::media.pagination_summary', ['current' => ':current', 'last' => ':last', 'total' => ':total']),
    'delete' => __('media::media.delete'),
    'deleteFolder' => __('media::media.delete_folder'),
    'confirmDeleteTitle' => __('media::media.confirm_delete_title'),
    'confirmDeleteFile' => __('media::media.confirm_delete_file', ['name' => ':name']),
    'confirmDeleteFolder' => __('media::media.confirm_delete_folder', ['name' => ':name']),
    'confirmDeleteBtn' => __('media::media.confirm_delete_btn'),
    'cancelBtn' => __('media::media.modal_cancel'),
    'deleteFailed' => __('media::media.delete_failed'),
    'folderCreateFailed' => __('media::media.folder_create_failed'),
    'uploadFailed' => __('media::media.upload_failed'),
    'cropQueueTemplate' => __('media::media.crop_queue_status', ['current' => ':current', 'total' => ':total']),
    'typeMismatchImage' => __('media::media.errors.type_mismatch_image'),
    'typeMismatchVideo' => __('media::media.errors.type_mismatch_video'),
    'typeMismatchAudio' => __('media::media.errors.type_mismatch_audio'),
    'typeMismatchDocument' => __('media::media.errors.type_mismatch_document'),
  ];
@endphp

<div
  class="modal fade"
  id="novaMediaModal"
  tabindex="-1"
  aria-hidden="true"
  data-index-url="{{ route('media.index') }}"
  data-upload-url="{{ route('media.upload') }}"
  data-destroy-url-template="{{ route('media.destroy', ['media' => '__ID__']) }}"
  data-folder-store-url="{{ route('media.folders.store') }}"
  data-folder-destroy-url-template="{{ route('media.folders.destroy', ['folder' => '__ID__']) }}"
  data-crop-enabled="{{ $cropEnabledDefault ? 'true' : 'false' }}"
  data-crop-aspect-ratio="{{ $cropAspectRatioDefault ?? '' }}"
  data-loading-text="{{ __('media::media.modal_loading') }}"
  data-empty-text="{{ __('media::media.empty') }}"
  data-all-folders-text="{{ __('media::media.all_files') }}"
  data-pagination-template="{{ __('media::media.pagination_summary', ['current' => ':current', 'last' => ':last', 'total' => ':total']) }}"
  data-i18n='@json($i18nPayload)'
>
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
          <i class="bi bi-folder2-open text-primary"></i>
          <span>{{ __('media::media.modal_title') }}</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('core::common.close') }}"></button>
      </div>

      <div class="modal-body">
        <div id="novaMediaModalAlert" class="alert alert-danger py-2 px-3 small d-none mb-3" role="alert"></div>

        <!-- Browser View -->
        <div id="novaMediaModalBrowser" class="row g-3">
          <!-- Folders Sidebar -->
          <div class="col-12 col-lg-3">
            <div class="border rounded-3 p-2 bg-body-tertiary h-100 d-flex flex-column gap-2">
              <div class="d-flex align-items-center justify-content-between px-1 pt-1">
                <span class="small fw-semibold d-flex align-items-center gap-1">
                  <i class="bi bi-folder2 text-primary"></i>
                  <span>{{ __('media::media.folders') }}</span>
                </span>
              </div>

              <div id="novaMediaModalFolderList" class="list-group list-group-flush flex-grow-1 overflow-auto" style="max-height: 360px;"></div>

              <form id="novaMediaModalCreateFolderForm" class="d-flex gap-1 pt-2 border-top">
                <input
                  type="text"
                  id="novaMediaModalNewFolderName"
                  class="form-control form-control-sm"
                  placeholder="{{ __('media::media.folder_name_placeholder') }}"
                  maxlength="120"
                  required
                />
                <button
                  type="submit"
                  class="btn btn-sm btn-outline-primary flex-shrink-0"
                  id="novaMediaModalCreateFolderBtn"
                  title="{{ __('media::media.create_folder') }}"
                  aria-label="{{ __('media::media.create_folder') }}"
                >
                  <i class="bi bi-folder-plus"></i>
                </button>
              </form>
            </div>
          </div>

          <!-- Files Area -->
          <div class="col-12 col-lg-9 d-flex flex-column gap-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
              <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                <div class="input-with-icon flex-grow-1" style="min-width: 190px; max-width: 280px;">
                  <i class="bi bi-search input-icon-start"></i>
                  <input
                    type="text"
                    class="form-control form-control-sm has-start-icon"
                    id="novaMediaModalSearch"
                    placeholder="{{ __('media::media.search_placeholder') }}"
                  />
                </div>

                <select class="form-select form-select-sm" id="novaMediaModalFolder" style="width: auto; min-width: 160px;">
                  <option value="">{{ __('media::media.all_files') }}</option>
                </select>
              </div>

              <label class="btn btn-sm btn-primary mb-0 flex-shrink-0" id="novaMediaModalUploadLabel">
                <i class="bi bi-cloud-arrow-up me-1"></i>
                <span>{{ __('media::media.upload_btn') }}</span>
                <input type="file" id="novaMediaModalUploadInput" class="d-none" multiple />
              </label>
            </div>

            <nav aria-label="breadcrumb" id="novaMediaModalBreadcrumbWrap" class="d-none">
              <ol class="breadcrumb mb-0 small bg-body-tertiary rounded-2 px-2 py-1" id="novaMediaModalBreadcrumb"></ol>
            </nav>

            <div id="novaMediaModalGrid" class="row g-3"></div>
          </div>
        </div>

        <!-- Inline Crop View -->
        <div id="novaMediaModalCropper" class="d-none">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-crop text-primary"></i>
              <span class="fw-semibold">{{ __('media::media.crop_title') }}</span>
              <span class="badge bg-primary-subtle text-primary-emphasis" id="novaMediaModalCropCounter"></span>
            </div>
            <span class="small text-muted text-truncate ltr-inline" id="novaMediaModalCropFilename" style="max-width: 280px;"></span>
          </div>

          <div class="border rounded-3 bg-dark-subtle overflow-hidden d-flex align-items-center justify-content-center mb-3" style="height: 400px;">
            <img id="novaMediaModalCropImage" alt="" style="max-width: 100%; max-height: 400px; display: block;" />
          </div>

          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <div class="btn-group btn-group-sm" role="group" id="novaMediaModalCropRatios">
                <button type="button" class="btn btn-outline-secondary" data-crop-ratio="free">{{ __('media::media.crop_free') }}</button>
                <button type="button" class="btn btn-outline-secondary ltr-inline" data-crop-ratio="1">1:1</button>
                <button type="button" class="btn btn-outline-secondary ltr-inline" data-crop-ratio="4/3">4:3</button>
                <button type="button" class="btn btn-outline-secondary ltr-inline" data-crop-ratio="16/9">16:9</button>
              </div>

              <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-outline-secondary" id="novaMediaModalCropRotateLeft" title="{{ __('media::media.crop_rotate_left') }}">
                  <i class="bi bi-arrow-counterclockwise"></i>
                </button>
                <button type="button" class="btn btn-outline-secondary" id="novaMediaModalCropRotateRight" title="{{ __('media::media.crop_rotate_right') }}">
                  <i class="bi bi-arrow-clockwise"></i>
                </button>
                <button type="button" class="btn btn-outline-secondary" id="novaMediaModalCropZoomIn" title="{{ __('media::media.crop_zoom_in') }}">
                  <i class="bi bi-zoom-in"></i>
                </button>
                <button type="button" class="btn btn-outline-secondary" id="novaMediaModalCropZoomOut" title="{{ __('media::media.crop_zoom_out') }}">
                  <i class="bi bi-zoom-out"></i>
                </button>
                <button type="button" class="btn btn-outline-secondary" id="novaMediaModalCropReset" title="{{ __('media::media.crop_reset') }}">
                  <i class="bi bi-arrow-repeat"></i>
                </button>
              </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
              <button type="button" class="btn btn-sm btn-light-subtle-border" id="novaMediaModalCropCancelBtn">{{ __('media::media.crop_cancel') }}</button>
              <button type="button" class="btn btn-sm btn-outline-secondary" id="novaMediaModalCropSkipBtn">{{ __('media::media.crop_skip') }}</button>
              <button type="button" class="btn btn-sm btn-primary" id="novaMediaModalCropConfirmBtn">
                <i class="bi bi-check2 me-1"></i>
                <span>{{ __('media::media.crop_confirm') }}</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer d-flex flex-wrap align-items-center justify-content-between gap-2" id="novaMediaModalFooter">
        <div class="d-flex align-items-center gap-2" id="novaMediaModalPagination">
          <button type="button" class="btn btn-sm btn-light-subtle-border" id="novaMediaModalPrevBtn" disabled>
            <span>{{ __('media::media.pagination_prev') }}</span>
          </button>
          <span class="small text-muted" id="novaMediaModalPageInfo"></span>
          <button type="button" class="btn btn-sm btn-light-subtle-border" id="novaMediaModalNextBtn" disabled>
            <span>{{ __('media::media.pagination_next') }}</span>
          </button>
        </div>

        <div class="d-flex align-items-center gap-2">
          <button type="button" class="btn btn-light-subtle-border" data-bs-dismiss="modal">{{ __('media::media.modal_cancel') }}</button>
          <button type="button" class="btn btn-primary" id="novaMediaModalConfirmBtn" disabled>{{ __('media::media.modal_select') }}</button>
        </div>
      </div>
    </div>
  </div>
</div>
