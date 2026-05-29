<div class="modal fade" id="mediaSelectorModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Select Media') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="mb-4 pb-4 border-bottom">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="mb-0">{{ __('Upload New Image') }}</h6>
                        <small class="text-muted">{{ __('Max upload size: 2MB') }}</small>
                    </div>
                    <form id="builder-upload-form" enctype="multipart/form-data">
                        @csrf
                        <div class="input-group">
                            <input type="file" name="file" id="builder-file-input" class="form-control" accept="image/*">
                            <button class="btn btn-outline-primary" type="submit" id="builder-upload-btn" disabled>{{ __('Upload') }}</button>
                        </div>
                    </form>
                </div>
                <div id="builder-media-gallery" class="row">
                    <!-- Media items will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>
