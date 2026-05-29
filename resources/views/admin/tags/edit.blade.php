@extends('layouts.admin')

@section('title', __('Edit Tag') . ' - ValPress')
@section('page_title', __('Edit Tag'))

@section('admin_head')
    <script>
        window.VALPRESS_TAGS = {
            check_slug_route: "{{ route('admin.tags.checkSlug') }}",
            tag_id: "{{ $tag->id }}",
            for: "{{ $for ?? 'post' }}"
        };
    </script>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.tags.update', ['tag' => $tag->id, 'for' => $for ?? 'post']) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="post_type_id" class="form-label">{{ __('Post Type') }}</label>
                            <select name="post_type_id" id="post_type_id" class="form-select">
                                @foreach($postTypes as $pt)
                                    <option value="{{ $pt->id }}" {{ $tag->post_type_id == $pt->id ? 'selected' : '' }}>
                                        {{ __($pt->labels['name'] ?? $pt->name) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="name" class="form-label">{{ __('Name') }}</label>
                            <input type="text" name="name" id="name" class="form-control" value="{{ $tag->name }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="slug" class="form-label">{{ __('Slug') }}</label>
                            <input type="text" name="slug" id="slug" class="form-control" value="{{ $tag->slug }}" required>
                        </div>
                        <div class="d-flex justify-content-between">
                            <button type="submit" class="btn btn-primary">{{ __('Update Tag') }}</button>
                            <a href="{{ route('admin.tags.index', ['for' => $for ?? 'post']) }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @php do_action('valpress_admin_after_tag_fields', $tag); @endphp
    </div>
@endsection
