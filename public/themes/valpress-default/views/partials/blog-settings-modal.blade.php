@php use App\Models\PostType; @endphp
@if(auth()->check() && auth()->user()->hasRole('administrator'))
    @php
        $pt = $post_type ?? 'blog';
        $cpt = null;
        if($pt !== 'blog') {
            $cpt = PostType::query()->where('slug', $pt)->first();
        }
        $blog_layout = App\Models\Setting::get($pt . '_layout', 'grid');
        $sidebar_position = App\Models\Setting::get($pt . '_sidebar_position', 'right');
        $show_search = App\Models\Setting::get($pt . '_show_search', '1');
        $show_categories = App\Models\Setting::get($pt . '_show_categories', '1');
        $show_latest_posts = App\Models\Setting::get($pt . '_show_latest_posts', '1');
        $show_tags = App\Models\Setting::get($pt . '_show_tags', '1');
        $show_newsletter = App\Models\Setting::get($pt . '_show_newsletter', '1');
    @endphp

        <!-- Blog Settings Modal -->
    <div class="modal fade" id="blogSettingsModal" tabindex="-1" aria-labelledby="blogSettingsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title fw-bold" id="blogSettingsModalLabel">
                        <i class="bi bi-gear-fill me-2"></i>{{ ($post_type ?? 'blog') === 'blog' ? __('Blog') : ($cpt->name ?? ucfirst($post_type ?? '')) }} {{ __('Customization') }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="d-flex align-items-start h-100">
                        <div class="nav flex-column nav-pills me-0 bg-light p-3 h-100 border-end" id="v-pills-tab" role="tablist" aria-orientation="vertical" style="width: 200px; min-height: 400px;">
                            <button class="nav-link active text-start mb-2" id="v-pills-layout-tab" data-bs-toggle="pill" data-bs-target="#v-pills-layout" type="button" role="tab" aria-controls="v-pills-layout" aria-selected="true">
                                <i class="bi bi-grid-fill me-2"></i>{{ __('Layout') }}
                            </button>
                            <button class="nav-link text-start mb-2" id="v-pills-sidebar-tab" data-bs-toggle="pill" data-bs-target="#v-pills-sidebar" type="button" role="tab" aria-controls="v-pills-sidebar" aria-selected="false">
                                <i class="bi bi-layout-sidebar me-2"></i>{{ __('Sidebar') }}
                            </button>
                            <button class="nav-link text-start" id="v-pills-widgets-tab" data-bs-toggle="pill" data-bs-target="#v-pills-widgets" type="button" role="tab" aria-controls="v-pills-widgets" aria-selected="false">
                                <i class="bi bi-list-check me-2"></i>{{ __('Widgets') }}
                            </button>
                        </div>
                        <div class="tab-content flex-grow-1 p-4" id="v-pills-tabContent">
                            <!-- Layout Tab -->
                            <div class="tab-pane fade show active" id="v-pills-layout" role="tabpanel" aria-labelledby="v-pills-layout-tab">
                                <h5 class="fw-bold mb-4">{{ __('Post Listing Layout') }}</h5>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="layout-option @if($blog_layout == 'grid') active @endif" data-value="grid">
                                            <div class="layout-preview grid-preview">
                                                <span></span><span></span><span></span><span></span>
                                            </div>
                                            <div class="mt-2 fw-bold text-center">{{ __('Grid Layout') }}</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="layout-option @if($blog_layout == 'list') active @endif" data-value="list">
                                            <div class="layout-preview list-preview">
                                                <span></span><span></span><span></span>
                                            </div>
                                            <div class="mt-2 fw-bold text-center">{{ __('List Layout') }}</div>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="blog_layout" id="blog_layout_input" value="{{ $blog_layout }}">
                            </div>

                            <!-- Sidebar Tab -->
                            <div class="tab-pane fade" id="v-pills-sidebar" role="tabpanel" aria-labelledby="v-pills-sidebar-tab">
                                <h5 class="fw-bold mb-4">{{ __('Sidebar Position') }}</h5>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="sidebar-pos-option @if($sidebar_position == 'left') active @endif" data-value="left">
                                            <div class="layout-preview sidebar-left-preview">
                                                <div class="preview-sidebar"></div>
                                                <div class="preview-content"></div>
                                            </div>
                                            <div class="mt-2 fw-bold text-center">{{ __('Left Sidebar') }}</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="sidebar-pos-option @if($sidebar_position == 'right') active @endif" data-value="right">
                                            <div class="layout-preview sidebar-right-preview">
                                                <div class="preview-content"></div>
                                                <div class="preview-sidebar"></div>
                                            </div>
                                            <div class="mt-2 fw-bold text-center">{{ __('Right Sidebar') }}</div>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="blog_sidebar_position" id="blog_sidebar_position_input" value="{{ $sidebar_position }}">
                            </div>

                            <!-- Widgets Tab -->
                            <div class="tab-pane fade" id="v-pills-widgets" role="tabpanel" aria-labelledby="v-pills-widgets-tab">
                                <h5 class="fw-bold mb-4">{{ __('Visible Widgets') }}</h5>
                                <div class="list-group list-group-flush">
                                    <div class="list-group-item border-0 px-0 d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0 fw-bold">{{ __('Search Widget') }}</h6>
                                            <small class="text-muted">{{ __('Show search bar in sidebar') }}</small>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="blog_show_search" @if($show_search == '1') checked @endif>
                                        </div>
                                    </div>
                                    <div class="list-group-item border-0 px-0 d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0 fw-bold">{{ __('Categories Widget') }}</h6>
                                            <small class="text-muted">{{ __('Show category list') }}</small>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="blog_show_categories" @if($show_categories == '1') checked @endif>
                                        </div>
                                    </div>
                                    <div class="list-group-item border-0 px-0 d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0 fw-bold">{{ __('Latest Posts Widget') }}</h6>
                                            <small class="text-muted">{{ __('Show recent articles') }}</small>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="blog_show_latest_posts" @if($show_latest_posts == '1') checked @endif>
                                        </div>
                                    </div>
                                    <div class="list-group-item border-0 px-0 d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0 fw-bold">{{ __('Popular Tags Widget') }}</h6>
                                            <small class="text-muted">{{ __('Show tag cloud') }}</small>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="blog_show_tags" @if($show_tags == '1') checked @endif>
                                        </div>
                                    </div>
                                    <div class="list-group-item border-0 px-0 d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0 fw-bold">{{ __('Newsletter Widget') }}</h6>
                                            <small class="text-muted">{{ __('Show subscription box') }}</small>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="blog_show_newsletter" @if($show_newsletter == '1') checked @endif>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top p-3">
                    <button type="button" class="btn btn-outline-secondary px-4 fw-bold" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="button" id="saveBlogSettings" class="btn btn-primary px-4 fw-bold shadow-sm">
                        <span class="spinner-border spinner-border-sm d-none me-2" role="status" aria-hidden="true"></span>
                        {{ __('Save Changes') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Settings Button -->
    <button class="btn btn-primary shadow-lg rounded-circle position-fixed blog-settings-btn d-flex align-items-center justify-content-center"
            style="bottom: 30px; right: 30px; width: 60px; height: 60px; z-index: 1050;"
            data-bs-toggle="modal" data-bs-target="#blogSettingsModal" title="{{ __('Blog Settings') }}">
        <i class="bi bi-gear-fill fs-4"></i>
    </button>

    <script>
        document.addEventListener( 'DOMContentLoaded', function () {
            // Layout selection
            document.querySelectorAll( '.layout-option' ).forEach( el => {
                el.addEventListener( 'click', function () {
                    document.querySelectorAll( '.layout-option' ).forEach( opt => opt.classList.remove( 'active' ) );
                    this.classList.add( 'active' );
                    const input = document.getElementById( 'blog_layout_input' );
                    input.value = this.dataset.value;
                } );
            } );

            // Sidebar position selection
            document.querySelectorAll( '.sidebar-pos-option' ).forEach( el => {
                el.addEventListener( 'click', function () {
                    document.querySelectorAll( '.sidebar-pos-option' ).forEach( opt => opt.classList.remove( 'active' ) );
                    this.classList.add( 'active' );
                    const input = document.getElementById( 'blog_sidebar_position_input' );
                    input.value = this.dataset.value;
                } );
            } );

            // Save settings
            document.getElementById( 'saveBlogSettings' ).addEventListener( 'click', function () {
                const btn = this;
                const spinner = btn.querySelector( '.spinner-border' );

                btn.disabled = true;
                spinner.classList.remove( 'd-none' );

                const layoutInput = document.getElementById( 'blog_layout_input' );
                const sidebarInput = document.getElementById( 'blog_sidebar_position_input' );

                const settings = {
                    post_type: '{{ $pt }}',
                    layout: layoutInput.value,
                    sidebar_position: sidebarInput.value,
                    show_search: document.querySelector( 'input[name="blog_show_search"]' ).checked ? '1' : '0',
                    show_categories: document.querySelector( 'input[name="blog_show_categories"]' ).checked ? '1' : '0',
                    show_latest_posts: document.querySelector( 'input[name="blog_show_latest_posts"]' ).checked ? '1' : '0',
                    show_tags: document.querySelector( 'input[name="blog_show_tags"]' ).checked ? '1' : '0',
                    show_newsletter: document.querySelector( 'input[name="blog_show_newsletter"]' ).checked ? '1' : '0',
                    _token: '{{ csrf_token() }}'
                };

                fetch( '{{ route("admin.blog.settings.save") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify( settings )
                } )
                    .then( response => response.json() )
                    .then( data => {
                        if ( data.success ) {
                            location.reload();
                        }
                        else {
                            alert( "{{__('Error saving settings')}}" );
                            btn.disabled = false;
                            spinner.classList.add( 'd-none' );
                        }
                    } )
                    .catch( error => {
                        console.error( 'Error:', error );
                        alert( "{{__('An unexpected error occurred. Check console for details.')}}" );

                        btn.disabled = false;
                        spinner.classList.add( 'd-none' );
                    } );
            } );
        } );
    </script>
@endif
