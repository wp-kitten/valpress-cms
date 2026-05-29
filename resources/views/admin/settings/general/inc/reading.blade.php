@php use App\Models\Post; @endphp
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="bi bi-book me-2"></i>{{ __('Reading Settings') }}</h5>
    </div>
    <div class="card-body">
        <div class="mb-3 row">
            <label for="posts_per_page" class="col-sm-3 col-form-label fw-bold">{{ __('Posts per page') }}</label>
            <div class="col-sm-9">
                <input type="number" name="posts_per_page" id="posts_per_page" class="form-control" value="{{ $settings['posts_per_page'] ?? '10' }}">
            </div>
        </div>

        <div class="mb-3 row">
            <label for="comments_per_page" class="col-sm-3 col-form-label fw-bold">{{ __('Number of comments per page') }}</label>
            <div class="col-sm-9">
                <input type="number" name="comments_per_page" id="comments_per_page" class="form-control" value="{{ $settings['comments_per_page'] ?? '10' }}">
            </div>
        </div>

        <div class="mb-3 row">
            <label for="max_reply_depth" class="col-sm-3 col-form-label fw-bold">{{ __('Maximum comment depth') }}</label>
            <div class="col-sm-9">
                <input type="number" name="max_reply_depth" id="max_reply_depth" class="form-control" value="{{ $settings['max_reply_depth'] ?? '5' }}" min="1">
                <div class="form-text small">{{ __('Number of allowed levels for nested comments.') }}</div>
            </div>
        </div>

        <div class="mb-3 row">
            <label for="home_page" class="col-sm-3 col-form-label fw-bold">{{ __('Home Page') }}</label>
            <div class="col-sm-9">
                <select name="home_page" id="home_page" class="form-select">
                    <option value="">{{ __('-- Select --') }}</option>
                    @foreach(Post::query()->where('post_type', 'page')->where('post_status', 'publish')->get() as $page)
                        <option value="{{ $page->id }}" {{ ($settings['home_page'] ?? '') == $page->id ? 'selected' : '' }}>{{ $page->post_title }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mb-3 row">
            <label for="posts_page" class="col-sm-3 col-form-label fw-bold">{{ __('Posts Page') }}</label>
            <div class="col-sm-9">
                <select name="posts_page" id="posts_page" class="form-select">
                    <option value="">{{ __('-- Select --') }}</option>
                    @foreach(Post::query()->where('post_type', 'page')->where('post_status', 'publish')->get() as $page)
                        <option value="{{ $page->id }}" {{ ($settings['posts_page'] ?? '') == $page->id ? 'selected' : '' }}>{{ $page->post_title }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mb-3 row">
            <label class="col-sm-3 col-form-label fw-bold">{{ __('Front Page Content') }}</label>
            <div class="col-sm-9">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="radio" name="front_page_content" id="front_page_content_blog" value="blog" {{ ($settings['front_page_content'] ?? 'blog') == 'blog' ? 'checked' : '' }}>
                    <label class="form-check-label" for="front_page_content_blog">
                        {{ __('Blog page') }}
                    </label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="front_page_content" id="front_page_content_home" value="home" {{ ($settings['front_page_content'] ?? 'blog') == 'home' ? 'checked' : '' }}>
                    <label class="form-check-label" for="front_page_content_home">
                        {{ __('Home page') }}
                    </label>
                </div>
            </div>
        </div>

        @php do_action('valpress_admin_settings_reading', $settings); @endphp
    </div>
</div>
