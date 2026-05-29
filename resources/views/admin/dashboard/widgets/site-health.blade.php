@php
    $siteHealth = $data['site_health'] ?? null;
@endphp

@if($siteHealth)
    <div class="health-check-widget">
        <div class="site-health-progress-wrapper site-health-status-{{ $siteHealth['status'] }}">
            <div class="site-health-progress-label">!</div>
        </div>
        <div class="site-health-details">
            @if($siteHealth['total'] === 0)
                <p>{{ __('health.no_issues_detected') }}</p>
            @elseif($siteHealth['critical'] > 0)
                <p>{{ __('health.critical_issues_found', ['count' => $siteHealth['critical']]) }}</p>
            @else
                <p>{{ __('health.issues_found', ['count' => $siteHealth['total']]) }}</p>
            @endif
            <a href="{{ route('admin.site_health.index') }}" class="small fw-bold text-decoration-none">{{ __('health.view_site_health') }}</a>
        </div>
    </div>
@else
    <p class="text-muted small mb-0">{{ __('health.no_issues_detected') }}</p>
@endif
