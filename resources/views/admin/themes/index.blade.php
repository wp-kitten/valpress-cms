@extends('layouts.admin')

@section('title', __('Themes') . ' - ValPress')
@section('page_title', __('Themes'))

@section('page_actions')
    <div class="btn-group me-3" role="group" aria-label="{{ __('Layout') }}">
        <button type="button" class="btn btn-outline-primary active" id="view-grid" title="{{ __('Grid View') }}">
            <i class="bi bi-grid-3x3-gap-fill"></i>
        </button>
        <button type="button" class="btn btn-outline-primary" id="view-list" title="{{ __('List View') }}">
            <i class="bi bi-view-list"></i>
        </button>
    </div>
    <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#uploadThemeModal">
        <i class="bi bi-plus-lg me-1"></i> {{ __('Add New') }}
    </button>
@endsection

@section('admin_head')
    <style>
        /* Card Styles */
        .theme-card {
            transition: all 0.3s cubic-bezier(.25, .8, .25, 1);
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .theme-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .theme-card.inactive {
            opacity: 0.8;
            background-color: #f8f9fa;
        }

        .theme-card.inactive .theme-image-container {
            filter: grayscale(100%);
            opacity: 0.6;
        }

        .theme-image-container {
            height: 200px;
            background-color: #f0f2f5;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .theme-card .card-img-top {
            height: 100%;
            width: 100%;
            object-fit: cover;
        }

        .theme-card .card-body {
            padding: 1.25rem;
        }

        .theme-card .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #334155;
        }

        .theme-card .card-text {
            color: #64748b;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .theme-card .card-footer {
            background-color: #fff;
            border-top: 1px solid #f1f5f9;
            padding: 1rem 1.25rem;
        }

        /* Active Badge */
        .status-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 10;
        }

        /* List View (Table) */
        #themes-list-container {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .theme-table th {
            background-color: #f8fafc;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.025em;
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .theme-table td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .theme-table tr:last-child td {
            border-bottom: none;
        }

        .theme-table tr.inactive td {
            background-color: #fcfcfc;
            color: #94a3b8;
        }

        .theme-table tr.inactive .theme-name {
            color: #94a3b8;
        }

        .theme-table .theme-icon {
            width: 80px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            background-color: #f1f5f9;
        }

        .theme-name {
            font-weight: 600;
            color: #334155;
            display: block;
        }

        /* Transitions */
        .view-transition {
            transition: opacity 0.2s ease-in-out;
        }
    </style>
@endsection

@section('content')
    {{-- Grid View --}}
    <div id="themes-grid-container" class="view-transition">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-4">
            @foreach($themes as $slug => $theme)
                <div class="col">
                    <div class="card h-100 theme-card {{ $theme['active'] ? 'active border-primary' : 'inactive' }}">
                        <div class="theme-image-container">
                            <img src="{{ $theme['screenshot'] }}" class="card-img-top" alt="{{ $theme['Name'] ?? $slug }}">
                            @if($theme['active'])
                                <span class="status-badge bg-primary text-white shadow-sm">{{ __('Active') }}</span>
                            @else
                                <span class="status-badge bg-secondary text-white shadow-sm">{{ __('Inactive') }}</span>
                            @endif
                        </div>
                        <div class="card-body">
                            <h5 class="card-title d-flex align-items-center justify-content-between">
                                <span class="text-truncate" title="{{ $theme['Name'] ?? $slug }}">{{ $theme['Name'] ?? $slug }}</span>
                                @if(!empty($theme['update']))
                                    <span class="badge bg-warning text-dark ms-2" style="font-size: 0.65rem;">{{ __('Update') }}</span>
                                @endif
                            </h5>
                            <div class="card-text mb-3">
                                <div class="small mb-2">
                                    <span class="text-muted">{{ __('Version') }}:</span> {{ $theme['Version'] ?? '—' }}
                                    @if(isset($theme['Author']))
                                        <span class="mx-1 text-muted">|</span>
                                        <span class="text-muted">{{ __('By') }}:</span> {{ $theme['Author'] }}
                                    @endif
                                </div>
                                <p class="mb-0 text-muted line-clamp-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 3em;">
                                    {{ $theme['Description'] ?? __('No description available.') }}
                                </p>
                            </div>

                            @if(!empty($theme['update']) && !empty($theme['update']['warning']))
                                <div class="alert alert-warning py-1 px-2 small mb-0 mt-2">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                    {{ Str::limit($theme['update']['warning'], 60) }}
                                </div>
                            @endif
                        </div>
                        <div class="card-footer d-flex justify-content-between align-items-center">
                            <div class="d-flex gap-1">
                                @if(!$theme['active'])
                                    <form action="{{ route('admin.themes.activate', $slug) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">{{ __('Activate') }}</button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" disabled>{{ __('Active') }}</button>
                                @endif
                            </div>
                            <div>
                                @if(!$theme['active'])
                                    <form action="{{ route('admin.themes.destroy', $slug) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Are you sure you want to delete this theme?') }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="{{ __('Delete') }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- List View (Table) --}}
    <div id="themes-list-container" class="d-none view-transition">
        <div class="table-responsive">
            <table class="table theme-table mb-0">
                <thead>
                    <tr>
                        <th style="width: 100px;"></th>
                        <th>{{ __('Theme') }}</th>
                        <th>{{ __('Description') }}</th>
                        <th>{{ __('Version') }}</th>
                        <th>{{ __('Author') }}</th>
                        <th class="text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($themes as $slug => $theme)
                        <tr class="{{ $theme['active'] ? 'active' : 'inactive' }}">
                            <td>
                                <img src="{{ $theme['thumbnail'] }}" class="theme-icon shadow-sm" alt="{{ $theme['Name'] ?? $slug }}">
                            </td>
                            <td>
                                <span class="theme-name">{{ $theme['Name'] ?? $slug }}</span>
                                @if($theme['active'])
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill small" style="font-size: 0.65rem;">{{ __('Active') }}</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill small" style="font-size: 0.65rem;">{{ __('Inactive') }}</span>
                                @endif
                                @if(!empty($theme['update']))
                                    <span class="badge bg-warning text-dark rounded-pill ms-1" style="font-size: 0.65rem;">{{ __('Update') }}</span>
                                @endif
                            </td>
                            <td class="small">
                                {{ Str::limit($theme['Description'] ?? '', 100) }}
                                @if(!empty($theme['update']) && !empty($theme['update']['warning']))
                                    <div class="text-warning mt-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-exclamation-triangle-fill"></i> {{ $theme['update']['warning'] }}
                                    </div>
                                @endif
                            </td>
                            <td class="small">{{ $theme['Version'] ?? '—' }}</td>
                            <td class="small">{{ $theme['Author'] ?? '—' }}</td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    @if(!$theme['active'])
                                        <form action="{{ route('admin.themes.activate', $slug) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary">{{ __('Activate') }}</button>
                                        </form>

                                        <form action="{{ route('admin.themes.destroy', $slug) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Are you sure you want to delete this theme?') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button class="btn btn-sm btn-outline-primary" disabled>{{ __('Active') }}</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Upload Theme Modal -->
    <div class="modal fade" id="uploadThemeModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">{{ __('Upload Theme') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <form action="{{ route('admin.themes.upload') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="theme_zip" class="form-label fw-semibold">{{ __('Theme ZIP File') }}</label>
                            <input type="file" class="form-control" id="theme_zip" name="theme_zip" accept=".zip" required>
                            <div class="form-text mt-2">{{ __('Upload a theme in ZIP format. It must contain a single folder with theme files.') }}</div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-0">
                        <button type="button" class="btn btn-link text-muted" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary px-4">{{ __('Upload & Install') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('admin_footer')
    <script>
        document.addEventListener( 'DOMContentLoaded', function () {
            const gridContainer = document.getElementById( 'themes-grid-container' );
            const listContainer = document.getElementById( 'themes-list-container' );
            const btnGrid = document.getElementById( 'view-grid' );
            const btnList = document.getElementById( 'view-list' );

            function setView(view) {
                if ( view === 'list' ) {
                    gridContainer.classList.add( 'd-none' );
                    listContainer.classList.remove( 'd-none' );
                    btnList.classList.add( 'active' );
                    btnGrid.classList.remove( 'active' );
                    localStorage.setItem( 'theme-view-preference', 'list' );
                }
                else {
                    listContainer.classList.add( 'd-none' );
                    gridContainer.classList.remove( 'd-none' );
                    btnGrid.classList.add( 'active' );
                    btnList.classList.remove( 'active' );
                    localStorage.setItem( 'theme-view-preference', 'grid' );
                }
            }

            btnGrid.addEventListener( 'click', () => setView( 'grid' ) );
            btnList.addEventListener( 'click', () => setView( 'list' ) );

            // Load preference
            const pref = localStorage.getItem( 'theme-view-preference' ) || 'grid';
            setView( pref );
        } );
    </script>
@endsection
