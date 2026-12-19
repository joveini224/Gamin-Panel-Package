<div class="modal fade" id="searchModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 0.9rem;">
      <div class="modal-header border-bottom py-3">
        <div class="input-with-icon w-100">
          <i class="bi bi-search input-icon-start"></i>
          <input type="text" id="globalSearchInput" class="form-control has-start-icon border-0 shadow-none bg-transparent" placeholder="{{ __('core::common.search_placeholder') }}" />
        </div>
        <button type="button" class="btn-close ms-2" data-bs-dismiss="modal" aria-label="{{ __('core::common.close') }}"></button>
      </div>
      <div class="modal-body p-3" id="globalSearchResults" style="max-height: 360px; overflow-y: auto;"></div>
    </div>
  </div>
</div>
