<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header d-flex align-items-center">
                <div class="d-flex align-items-center">
                    <h5 class="modal-title me-3">{{ __('Live Preview') }}</h5>
                    <div id="preview-device-info" class="badge bg-dark text-white p-2 d-none d-sm-inline-block">
                        <span id="preview-device-title">Desktop</span>: <span id="preview-device-size">100%</span>
                    </div>
                </div>
                <div class="ms-auto me-3">
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-secondary active" id="preview-desktop">
                            <i class="bi bi-display"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="preview-tablet">
                            <i class="bi bi-tablet"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="preview-mobile">
                            <i class="bi bi-phone"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="preview-mobile-small">
                            <i class="bi bi-phone-vibrate"></i>
                        </button>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body p-0 bg-light" style="overflow: auto;">
                <div class="preview-container border shadow-sm mx-auto my-4 bg-white" id="preview-frame" style="width: 100%; transition: width 0.3s ease; min-height: calc(100vh - 120px);">
                    <div id="preview-content">
                        <!-- Preview content goes here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
