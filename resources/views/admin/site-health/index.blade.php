@php use Carbon\Carbon; @endphp
@extends('layouts.admin')

@section('title', __('health.site_health') . ' - ValPress')
@section('page_title', __('health.site_health'))

@section('content')
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="health-check-widget mb-0 flex-grow-1">
                    <div class="site-health-progress-wrapper site-health-status-{{ $health['status'] }}">
                        <div class="site-health-progress-label">{{ $health['label'] }}</div>
                    </div>
                    <div class="site-health-details">
                        @if($health['total'] === 0)
                            <p>{{ __('health.no_issues_detected') }}</p>
                        @elseif($health['critical'] > 0)
                            <p>{{ __('health.critical_issues_found', ['count' => $health['critical']]) }}</p>
                        @else
                            <p>{{ __('health.issues_found', ['count' => $health['total']]) }}</p>
                        @endif
                        @if($lastRun)
                            <p class="small text-muted mb-0">{{ __('health.last_checked', ['time' => Carbon::createFromTimestamp($lastRun)->diffForHumans()]) }}</p>
                        @endif
                    </div>
                </div>
                <form action="{{ route('admin.site_health.run') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-arrow-clockwise"></i> {{ __('health.run_health_check') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">{{ __('health.site_health_status') }}</h5>
        </div>
        <div class="card-body p-0">
            @if($health['issues']->isEmpty())
                <div class="p-4 text-center text-muted">
                    <i class="bi bi-check-circle display-4 text-success d-block mb-3"></i>
                    {{ __('health.no_issues') }}
                </div>
            @else
                <div class="list-group list-group-flush">
                    @foreach($health['issues'] as $issue)
                        <div class="list-group-item">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        @if($issue->severity === 'critical')
                                            <span class="badge bg-danger">{{ __('health.severity_critical') }}</span>
                                        @else
                                            <span class="badge bg-warning text-dark">{{ __('health.severity_recommended') }}</span>
                                        @endif
                                        <strong>{{ $issue->title }}</strong>
                                    </div>
                                    <p class="text-muted small mb-0">
                                        @if($issue->check_id === 'php_version' && !empty($issue->meta))
                                            {{ __('health.php_version_description', ['required' => $issue->meta['required'] ?? '', 'current' => $issue->meta['current'] ?? '']) }}
                                        @elseif($issue->check_id === 'storage_not_writable' && !empty($issue->meta['path']))
                                            {{ __('health.storage_not_writable_description', ['path' => $issue->meta['path']]) }}
                                        @elseif($issue->check_id === 'cache_not_writable' && !empty($issue->meta['path']))
                                            {{ __('health.cache_not_writable_description', ['path' => $issue->meta['path']]) }}
                                        @elseif($issue->check_id === 'pending_updates' && !empty($issue->meta['count']))
                                            {{ __('health.pending_updates_description', ['count' => $issue->meta['count']]) }}
                                        @else
                                            {{ $issue->description }}
                                        @endif
                                    </p>
                                </div>
                                <form action="{{ route('admin.site_health.mark_fixed', $issue) }}" method="POST" class="js-mark-fixed-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        {{ __('health.mark_as_fixed') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <script>
        document.querySelectorAll( '.js-mark-fixed-form' ).forEach( function (form) {
            form.addEventListener( 'submit', function (e) {
                if ( !confirm( @json(__('health.confirm_mark_fixed')) ) ) {
                    e.preventDefault();
                }
            } );
        } );
    </script>
@endsection
