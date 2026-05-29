@php use App\Models\Category; @endphp
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="bi bi-pencil me-2"></i>{{ __('Writing Settings') }}</h5>
    </div>
    <div class="card-body">
        <div class="mb-3 row">
            <label for="default_post_category" class="col-sm-3 col-form-label fw-bold">{{ __('Default post category') }}</label>
            <div class="col-sm-9">
                <select name="default_post_category" id="default_post_category" class="form-select">
                    @foreach(Category::all() as $category)
                        <option value="{{ $category->id }}" {{ ($settings['default_post_category'] ?? '') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mb-3 row">
            <label for="default_post_status" class="col-sm-3 col-form-label fw-bold">{{ __('Default post status') }}</label>
            <div class="col-sm-9">
                <select name="default_post_status" id="default_post_status" class="form-select">
                    <option value="publish" {{ ($settings['default_post_status'] ?? 'publish') == 'publish' ? 'selected' : '' }}>{{ __('Published') }}</option>
                    <option value="draft" {{ ($settings['default_post_status'] ?? 'publish') == 'draft' ? 'selected' : '' }}>{{ __('Draft') }}</option>
                </select>
            </div>
        </div>

        <div class="mb-3 row">
            <label for="default_comment_status" class="col-sm-3 col-form-label fw-bold">{{ __('Default comments status') }}</label>
            <div class="col-sm-9">
                <select name="default_comment_status" id="default_comment_status" class="form-select">
                    <option value="open" {{ ($settings['default_comment_status'] ?? 'open') == 'open' ? 'selected' : '' }}>{{ __('Open') }}</option>
                    <option value="closed" {{ ($settings['default_comment_status'] ?? 'open') == 'closed' ? 'selected' : '' }}>{{ __('Closed') }}</option>
                </select>
            </div>
        </div>

        <div class="mb-3 row">
            <label for="default_comment_moderation" class="col-sm-3 col-form-label fw-bold">{{ __('Default comment status (Moderation)') }}</label>
            <div class="col-sm-9">
                <select name="default_comment_moderation" id="default_comment_moderation" class="form-select">
                    <option value="pending" {{ ($settings['default_comment_moderation'] ?? 'pending') == 'pending' ? 'selected' : '' }}>{{ __('Pending Moderation') }}</option>
                    <option value="spam" {{ ($settings['default_comment_moderation'] ?? 'pending') == 'spam' ? 'selected' : '' }}>{{ __('Spam') }}</option>
                    <option value="approve" {{ ($settings['default_comment_moderation'] ?? 'pending') == 'approve' ? 'selected' : '' }}>{{ __('Approve') }}</option>
                </select>
            </div>
        </div>

        <div class="mb-3 row">
            <label class="col-sm-3 col-form-label fw-bold">{{ __('Other Settings') }}</label>
            <div class="col-sm-9">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="anyone_can_comment" id="anyone_can_comment" value="1" {{ ($settings['anyone_can_comment'] ?? '0') == '1' ? 'checked' : '' }}>
                    <label class="form-check-label" for="anyone_can_comment">
                        {{ __('Anyone can comment') }}
                    </label>
                </div>
            </div>
        </div>

        @php do_action('valpress_admin_settings_writing', $settings); @endphp
    </div>
</div>
