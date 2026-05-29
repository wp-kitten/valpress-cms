@extends('layouts.admin')

@section('title', __('Categories') . ' - ValPress')
@section('page_title', __('Categories'))

@section('content')
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">{{ __('Add New') }}</div>
                <div class="card-body">
                    <form action="{{ route('admin.categories.store', ['for' => $for ?? 'post']) }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="post_type_id" class="form-label fw-bold">{{ __('Post Type') }}</label>
                            <select name="post_type_id" id="post_type_id" class="form-select" onchange="window.location.href='?for=' + this.options[this.selectedIndex].getAttribute('data-slug')">
                                @foreach($postTypes as $pt)
                                    <option value="{{ $pt->id }}" data-slug="{{ $pt->slug }}" {{ ($for ?? 'post') == $pt->slug ? 'selected' : '' }}>
                                        {{ __($pt->labels['name'] ?? $pt->name) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="name" class="form-label fw-bold">{{ __('Name') }}</label>
                            <input type="text" name="name" id="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="slug" class="form-label fw-bold">{{ __('Slug') }}</label>
                            <input type="text" name="slug" id="slug" class="form-control">
                            <div class="form-text">{{ __('The "slug" is the URL-friendly version of the name.') }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="parent_id" class="form-label fw-bold">{{ __('Parent Category') }}</label>
                            <select name="parent_id" id="parent_id" class="form-select">
                                <option value="">{{ __('None') }}</option>
                                @foreach($allCategories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label fw-bold">{{ __('Description') }}</label>
                            <textarea name="description" id="description" class="form-control" rows="5"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('Add New') }}</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="d-flex align-items-center">
                    <label for="filter_for" class="me-2 mb-0">{{ __('Filter by Post Type:') }}</label>
                    <select id="filter_for" class="form-select form-select-sm" style="width: auto;" onchange="window.location.href='?for=' + this.value">
                        @foreach($postTypes as $pt)
                            <option value="{{ $pt->slug }}" {{ ($for ?? 'post') == $pt->slug ? 'selected' : '' }}>
                                {{ __($pt->labels['name'] ?? $pt->name) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="table-responsive bg-white p-3 border rounded shadow-sm">
                <style>
                    .row-actions {
                        visibility: hidden;
                    }

                    .taxonomy-row:hover .row-actions {
                        visibility: visible;
                    }

                    .taxonomy-row td {
                        vertical-align: middle;
                        padding: 8px 8px;
                    }
                </style>
                <table class="table table-hover table-sm mb-0">
                    <thead>
                        <tr>
                            <th scope="col" style="min-width: 200px;">{{ __('Name') }}</th>
                            <th scope="col">{{ __('Description') }}</th>
                            <th scope="col" style="width: 120px;">{{ __('Post Type') }}</th>
                            <th scope="col" style="width: 80px;">{{ __('Count') }}</th>
                            @php do_action('valpress_post_index_table_header', 'category'); @endphp
                            <th scope="col" style="width: 150px;">{{ __('Slug') }}</th>
                            <th scope="col" style="width: 150px;">{{ __('Parent') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $category)
                            <tr class="taxonomy-row">
                                <td>
                                    <div class="fw-bold">
                                        <a href="{{ route('admin.categories.edit', ['category' => $category->id, 'for' => $for ?? 'post']) }}" class="text-decoration-none text-dark">{{ $category->name }}</a>
                                    </div>
                                    <div class="row-actions mt-1 small">
                                        <a href="{{ route('admin.categories.edit', ['category' => $category->id, 'for' => $for ?? 'post']) }}" class="text-secondary text-decoration-none me-2" style="font-size: 0.875rem;">{{ __('Edit') }}</a>
                                        <span class="text-muted">|</span>
                                        <form action="{{ route('admin.categories.destroy', ['category' => $category->id, 'for' => $for ?? 'post']) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <a href="#" class="text-danger text-decoration-none ms-2" onclick="if(confirm('{{ __( 'Are you sure?' ) }}')) { this.closest('form').submit(); } return false;" style="font-size: 0.875rem;">{{ __( 'Delete' ) }}</a>
                                        </form>
                                    </div>
                                </td>
                                <td>{{ Str::limit($category->description, 50) }}</td>
                                <td>
                                    <span class="badge bg-info text-dark">
                                        {{ __($category->postType->labels['name'] ?? $category->postType->name ?? 'post') }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        {{ $category->posts_count }}
                                    </span>
                                </td>
                                @php do_action('valpress_post_index_table_row', $category); @endphp
                                <td>{{ $category->slug }}</td>
                                <td>{{ $category->parent->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center">{{ __('No categories found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                {{ $categories->appends(request()->query())->links() }}
            </div>
        </div>
    </div>

    <script>
        window.VALPRESS_CATEGORIES = {
            check_slug_route: "{{ route('admin.categories.checkSlug') }}",
            for: "{{ $for ?? 'post' }}"
        };
    </script>
@endsection
