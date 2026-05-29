<div class="modal fade" id="addBlockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Select Block Type') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <input type="text" id="js-block-search" class="form-control" placeholder="{{ __('Search blocks...') }}">
                </div>
                <div class="accordion" id="blockCategoriesAccordion">
                    @php do_action('valpress_post_editor_block_categories'); @endphp
                </div>
            </div>
        </div>
    </div>
</div>
