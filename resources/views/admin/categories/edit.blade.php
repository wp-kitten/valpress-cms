@extends('layouts.admin')

@section('title', __('Edit Category') . ' - ValPress')
@section('page_title', __('Edit Category'))

@section('content')
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.categories.update', ['category' => $category->id, 'for' => $for ?? 'post']) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="post_type_id" class="form-label">{{ __('Post Type') }}</label>
                            <select name="post_type_id" id="post_type_id" class="form-select">
                                @foreach($postTypes as $pt)
                                    <option value="{{ $pt->id }}" {{ $category->post_type_id == $pt->id ? 'selected' : '' }}>
                                        {{ __($pt->labels['name'] ?? $pt->name) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="name" class="form-label">{{ __('Name') }}</label>
                            <input type="text" name="name" id="name" class="form-control" value="{{ $category->name }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="slug" class="form-label">{{ __('Slug') }}</label>
                            <input type="text" name="slug" id="slug" class="form-control" value="{{ $category->slug }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="parent_id" class="form-label">{{ __('Parent Category') }}</label>
                            <select name="parent_id" id="parent_id" class="form-select">
                                <option value="">{{ __('None') }}</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ $category->parent_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">{{ __('Description') }}</label>
                            <textarea name="description" id="description" class="form-control" rows="5">{{ $category->description }}</textarea>
                        </div>
                        <div class="d-flex justify-content-between">
                            <button type="submit" class="btn btn-primary">{{ __('Update Category') }}</button>
                            <a href="{{ route('admin.categories.index', ['for' => $for ?? 'post']) }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @php do_action('valpress_admin_after_category_fields', $category); @endphp
    </div>

    <script>
        window.VALPRESS_CATEGORIES = {
            check_slug_route: "{{ route('admin.categories.checkSlug') }}",
            category_id: "{{ $category->id }}",
            for: "{{ $for ?? 'post' }}"
        };
    </script>
@endsection
