@extends('layouts.admin')

@section('page_title', __('Update Log'))

@section('page_actions')
    <div class="d-flex align-items-center gap-2">
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="productFilterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-tag me-1"></i>
                @php
                    $productLabel = match($productFilter) {
                        'core' => __('Core'),
                        'plugin' => __('Plugins'),
                        'theme' => __('Themes'),
                        default => __('All Products'),
                    };
                @endphp
                {{ $productLabel }}
            </button>
            <ul class="dropdown-menu" aria-labelledby="productFilterDropdown">
                <li>
                    <a class="dropdown-item {{ $productFilter === 'all' ? 'active' : '' }}" href="{{ route('admin.settings.update_log', ['type' => $type, 'product' => 'all']) }}">{{ __('All Products') }}</a>
                </li>
                <li>
                    <hr class="dropdown-divider">
                </li>
                <li>
                    <a class="dropdown-item {{ $productFilter === 'core' ? 'active' : '' }}" href="{{ route('admin.settings.update_log', ['type' => $type, 'product' => 'core']) }}">{{ __('Core') }}</a>
                </li>
                <li>
                    <a class="dropdown-item {{ $productFilter === 'plugin' ? 'active' : '' }}" href="{{ route('admin.settings.update_log', ['type' => $type, 'product' => 'plugin']) }}">{{ __('Plugins') }}</a>
                </li>
                <li>
                    <a class="dropdown-item {{ $productFilter === 'theme' ? 'active' : '' }}" href="{{ route('admin.settings.update_log', ['type' => $type, 'product' => 'theme']) }}">{{ __('Themes') }}</a>
                </li>
            </ul>
        </div>

        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="logTypeDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-filter me-1"></i>
                {{ $type === 'verification' ? __('Verification Log') : __('Update Log') }}
            </button>
            <ul class="dropdown-menu" aria-labelledby="logTypeDropdown">
                <li>
                    <a class="dropdown-item {{ $type === 'update' ? 'active' : '' }}" href="{{ route('admin.settings.update_log', ['type' => 'update', 'product' => $productFilter]) }}">{{ __('Update Log') }}</a>
                </li>
                <li>
                    <a class="dropdown-item {{ $type === 'verification' ? 'active' : '' }}" href="{{ route('admin.settings.update_log', ['type' => 'verification', 'product' => $productFilter]) }}">{{ __('Verification Log') }}</a>
                </li>
            </ul>
        </div>

        <div class="dropdown">
            <button class="btn btn-outline-primary dropdown-toggle" type="button" id="exportLogDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download me-1"></i> {{ __('Export Log') }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="exportLogDropdown">
                <li>
                    <a class="dropdown-item" href="{{ route('admin.settings.update_log.export', ['format' => 'json', 'type' => $type, 'product' => $productFilter]) }}">{{ __('Export as JSON') }}</a>
                </li>
                <li>
                    <a class="dropdown-item" href="{{ route('admin.settings.update_log.export', ['format' => 'csv', 'type' => $type, 'product' => $productFilter]) }}">{{ __('Export as CSV') }}</a>
                </li>
            </ul>
        </div>
    </div>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0">
                    {{ $type === 'verification' ? __('Last Verification Process Log') : __('Last Update Process Log') }}
                    @if($productFilter !== 'all')
                        <span class="text-muted ms-2">({{ $productLabel }})</span>
                    @endif
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 200px;">{{ __('Timestamp') }}</th>
                                <th style="width: 100px;">{{ __('Level') }}</th>
                                <th>{{ __('Message') }}</th>
                                <th>{{ __('Details') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($log as $entry)
                                <tr>
                                    <td class="text-muted small">{{ $entry['timestamp'] }}</td>
                                    <td>
                                        @php
                                            $badgeClass = match($entry['level']) {
                                                'success' => 'bg-success',
                                                'error' => 'bg-danger',
                                                'warning' => 'bg-warning text-dark',
                                                default => 'bg-info text-dark',
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }} text-capitalize">{{ $entry['level'] }}</span>
                                    </td>
                                    <td>{{ $entry['message'] }}</td>
                                    <td>
                                        @if(!empty($entry['context']))
                                            <button class="btn btn-sm btn-link p-0" type="button" data-bs-toggle="collapse" data-bs-target="#context-{{ $loop->index }}" aria-expanded="false">
                                                {{ __('View Details') }}
                                            </button>
                                            <div class="collapse mt-2" id="context-{{ $loop->index }}">
                                                <div class="card card-body bg-light border-0 p-2 small">
                                                    <pre class="mb-0"><code>{{ json_encode($entry['context'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="bi bi-journal-text fs-1 d-block mb-2"></i>
                                        {{ __('No log entries found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
