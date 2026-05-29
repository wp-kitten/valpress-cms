@extends('layouts.admin')

@section('title', __('Plugins') . ' - ValPress')
@section('page_title', __('Plugins'))

@section('page_actions')
    <div class="btn-group me-3" role="group" aria-label="{{ __('Layout') }}">
        <button type="button" class="btn btn-outline-primary active" id="view-grid" title="{{ __('Grid View') }}">
            <i class="bi bi-grid-3x3-gap-fill"></i>
        </button>
        <button type="button" class="btn btn-outline-primary" id="view-list" title="{{ __('List View') }}">
            <i class="bi bi-view-list"></i>
        </button>
    </div>
    <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#uploadPluginModal">
        <i class="bi bi-plus-lg me-1"></i> {{ __('Add New') }}
    </button>
@endsection

@section('admin_head')
    <style>
        /* Card Styles */
        .plugin-card {
            transition: all 0.3s cubic-bezier(.25, .8, .25, 1);
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .plugin-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .plugin-card.inactive {
            opacity: 0.8;
            background-color: #f8f9fa;
        }

        .plugin-card.inactive .plugin-image-container {
            filter: grayscale(100%);
            opacity: 0.6;
        }

        .plugin-image-container {
            height: 160px;
            background-color: #f0f2f5;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .plugin-card .card-img-top {
            height: 100%;
            width: 100%;
            object-fit: cover;
        }

        .plugin-card .card-body {
            padding: 1.25rem;
        }

        .plugin-card .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #334155;
        }

        .plugin-card .card-text {
            color: #64748b;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .plugin-card .card-footer {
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
        #plugins-list-container {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .plugin-table th {
            background-color: #f8fafc;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.025em;
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .plugin-table td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .plugin-table tr:last-child td {
            border-bottom: none;
        }

        .plugin-table tr.inactive td {
            background-color: #fcfcfc;
            color: #94a3b8;
        }

        .plugin-table tr.inactive .plugin-name {
            color: #94a3b8;
        }

        .plugin-table .plugin-icon {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            object-fit: cover;
            background-color: #f1f5f9;
        }

        .plugin-name {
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
    <div id="plugins-grid-container" class="view-transition">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-4 g-4">
            @forelse($plugins as $slug => $plugin)
                <div class="col">
                    <div class="card h-100 plugin-card {{ $plugin['active'] ? 'active' : 'inactive' }}">
                        <div class="plugin-image-container">
                            <img src="{{ $plugin['screenshot'] }}" class="card-img-top" alt="{{ $plugin['Name'] }}">
                            @if($plugin['active'])
                                <span class="status-badge bg-primary text-white shadow-sm">{{ __('Active') }}</span>
                            @else
                                <span class="status-badge bg-secondary text-white shadow-sm">{{ __('Inactive') }}</span>
                            @endif
                        </div>
                        <div class="card-body">
                            <h5 class="card-title d-flex align-items-center justify-content-between">
                                <span class="text-truncate" title="{{ $plugin['Name'] }}">{{ $plugin['Name'] }}</span>
                                @if(!empty($plugin['update']))
                                    <span class="badge bg-warning text-dark ms-2 pulse-warning" style="font-size: 0.65rem;">{{ __('Update') }}</span>
                                @endif
                            </h5>
                            <div class="card-text mb-3">
                                <div class="small mb-2">
                                    <span class="text-muted">{{ __('Version') }}:</span> {{ $plugin['Version'] ?: '—' }}
                                    @if($plugin['Author'])
                                        <span class="mx-1 text-muted">|</span>
                                        <span class="text-muted">{{ __('By') }}:</span>
                                        @if($plugin['AuthorURI'])
                                            <a href="{{ $plugin['AuthorURI'] }}" target="_blank" class="text-decoration-none">{{ $plugin['Author'] }}</a>
                                        @else
                                            {{ $plugin['Author'] }}
                                        @endif
                                    @endif
                                </div>
                                <p class="mb-0 text-muted line-clamp-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 3em;">
                                    {{ $plugin['Description'] ?? __('No description available.') }}
                                </p>
                            </div>

                            @if(!empty($plugin['update']) && !empty($plugin['update']['warning']))
                                <div class="alert alert-warning py-1 px-2 small mb-0 mt-2">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                    {{ Str::limit($plugin['update']['warning'], 60) }}
                                </div>
                            @endif
                        </div>
                        <div class="card-footer d-flex justify-content-between align-items-center">
                            <div class="d-flex gap-1">
                                @if($plugin['active'])
                                    <form action="{{ route('admin.plugins.deactivate', $slug) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill px-3">{{ __('Deactivate') }}</button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.plugins.activate', $slug) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">{{ __('Activate') }}</button>
                                    </form>
                                @endif
                            </div>
                            <div>
                                @if(!$plugin['active'])
                                    <form action="{{ route('admin.plugins.destroy', $slug) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Are you sure you want to delete this plugin? This action cannot be undone.') }}');">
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
            @empty
                <div class="col-12 text-center py-5">
                    <img src="{{ asset('assets/img/empty-state.svg') }}" alt="No plugins" class="mb-3" style="width: 150px; opacity: 0.5;">
                    <h5 class="text-muted">{{ __('No plugins installed.') }}</h5>
                </div>
            @endforelse
        </div>
    </div>

    {{-- List View (Table) --}}
    <div id="plugins-list-container" class="d-none view-transition">
        <div class="table-responsive">
            <table class="table plugin-table mb-0">
                <thead>
                    <tr>
                        <th style="width: 60px;"></th>
                        <th>{{ __('Plugin') }}</th>
                        <th>{{ __('Description') }}</th>
                        <th>{{ __('Version') }}</th>
                        <th>{{ __('Author') }}</th>
                        <th class="text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($plugins as $slug => $plugin)
                        <tr class="{{ $plugin['active'] ? 'active' : 'inactive' }}">
                            <td>
                                <img src="{{ $plugin['thumbnail'] }}" class="plugin-icon shadow-sm" alt="{{ $plugin['Name'] }}">
                            </td>
                            <td>
                                <span class="plugin-name">{{ $plugin['Name'] }}</span>
                                @if($plugin['active'])
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill small" style="font-size: 0.65rem;">{{ __('Active') }}</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill small" style="font-size: 0.65rem;">{{ __('Inactive') }}</span>
                                @endif
                                @if(!empty($plugin['update']))
                                    <span class="badge bg-warning text-dark rounded-pill ms-1" style="font-size: 0.65rem;">{{ __('Update') }}</span>
                                @endif
                            </td>
                            <td class="small">
                                {{ Str::limit($plugin['Description'], 100) }}
                                @if(!empty($plugin['update']) && !empty($plugin['update']['warning']))
                                    <div class="text-warning mt-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-exclamation-triangle-fill"></i> {{ $plugin['update']['warning'] }}
                                    </div>
                                @endif
                            </td>
                            <td class="small">{{ $plugin['Version'] }}</td>
                            <td class="small">
                                @if($plugin['AuthorURI'])
                                    <a href="{{ $plugin['AuthorURI'] }}" target="_blank" class="text-decoration-none">{{ $plugin['Author'] }}</a>
                                @else
                                    {{ $plugin['Author'] }}
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    @if($plugin['active'])
                                        <form action="{{ route('admin.plugins.deactivate', $slug) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning">{{ __('Deactivate') }}</button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.plugins.activate', $slug) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary">{{ __('Activate') }}</button>
                                        </form>

                                        <form action="{{ route('admin.plugins.destroy', $slug) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Are you sure you want to delete this plugin?') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Upload Plugin Modal -->
    <div class="modal fade" id="uploadPluginModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">{{ __('Upload Plugin') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <form action="{{ route('admin.plugins.upload') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="plugin_zip" class="form-label fw-semibold">{{ __('Plugin ZIP File') }}</label>
                            <input type="file" class="form-control" id="plugin_zip" name="plugin_zip" accept=".zip" required>
                            <div class="form-text mt-2">{{ __('Upload a plugin in ZIP format. It must contain a single folder with a plugin.php file.') }}</div>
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
            const gridContainer = document.getElementById( 'plugins-grid-container' );
            const listContainer = document.getElementById( 'plugins-list-container' );
            const btnGrid = document.getElementById( 'view-grid' );
            const btnList = document.getElementById( 'view-list' );

            function setView(view) {
                if ( view === 'list' ) {
                    gridContainer.classList.add( 'd-none' );
                    listContainer.classList.remove( 'd-none' );
                    btnList.classList.add( 'active' );
                    btnGrid.classList.remove( 'active' );
                    localStorage.setItem( 'plugin-view-preference', 'list' );
                }
                else {
                    listContainer.classList.add( 'd-none' );
                    gridContainer.classList.remove( 'd-none' );
                    btnGrid.classList.add( 'active' );
                    btnList.classList.remove( 'active' );
                    localStorage.setItem( 'plugin-view-preference', 'grid' );
                }
            }

            btnGrid.addEventListener( 'click', () => setView( 'grid' ) );
            btnList.addEventListener( 'click', () => setView( 'list' ) );

            // Load preference
            const pref = localStorage.getItem( 'plugin-view-preference' ) || 'grid';
            setView( pref );
        } );
    </script>
@endsection
