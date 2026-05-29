@php use App\Core\DashboardWidget; @endphp

<div id="dashboard-widgets-wrapper" class="row">
    @for($i = 1; $i <= 4; $i++)
        @php $colName = 'col' . $i; @endphp
        <div class="col-xl-3 col-md-6 mb-4">
            <div id="dashboard-widgets-{{ $colName }}" class="sortable-widgets h-100" data-save-order-route="{{ route('admin.dashboard.save_widgets_order') }}" data-column="{{ $colName }}">
                @php $hasWidgets = false; @endphp
                @foreach($widgets as $id => $widget)
                    @if(($widget['column'] ?? 'col1') === $colName)
                        @php $hasWidgets = true; @endphp
                        <div class="widget-item mb-4" data-id="{{ $id }}">
                            <div id="{{ $id }}" class="postbox h-100 mb-0">
                                <div class="postbox-header d-flex justify-content-between align-items-center">
                                    <div class="handle me-2"><i class="bi bi-arrows-move"></i></div>
                                    <h2 class="flex-grow-1 text-truncate" title="{{ __($widget['title']) }}">{{ __($widget['title']) }}</h2>
                                </div>
                                <div class="inside">
                                    {!! DashboardWidget::render($widget, $data) !!}
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach

                {{-- Empty column placeholder --}}
                <div class="empty-column-placeholder {{ $hasWidgets ? 'd-none' : '' }}">
                    <div class="placeholder-content">
                        <i class="bi bi-plus-circle"></i>
                        <span>{{ __('Empty Column') }}</span>
                    </div>
                </div>
            </div>
        </div>
    @endfor
</div>
