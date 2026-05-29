@php use App\Core\PluginManager; @endphp
@extends('layouts.admin')

@section('title', __('ui.settings') . ' - ValPress')
@section('page_title', __('ui.settings'))

@section('content')
    <div class="row" id="settings-page">
        <div class="col-md-12">
            <form action="{{ route('admin.settings.update', ['tab' => $tab]) }}" method="POST" id="settings-form" enctype="multipart/form-data">
                @csrf
                @if($tab == 'general')

                    @include('admin.settings.general.inc.site-identity')
                    @include('admin.settings.general.inc.administration')
                    @include('admin.settings.general.inc.regional-settings')


                    <div class="mb-3 row">
                        <div class="col-sm-12 text-end">
                            <div class="btn-group shadow-sm">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="bi bi-save me-2"></i>{{ __('ui.save') }}</button>
                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#exportImportModal">
                                    <i class="bi bi-arrow-left-right me-2"></i>{{ __('Export / Import') }}
                                </button>
                            </div>
                        </div>
                    </div>
                @elseif($tab == 'membership')
                    @include('admin.settings.general.inc.membership')
                    <div class="mb-3 row">
                        <div class="col-sm-12 text-end">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-2"></i>{{ __('ui.save') }}</button>
                        </div>
                    </div>
                @elseif($tab == 'writing')
                    @include('admin.settings.general.inc.writing')
                    <div class="mb-3 row">
                        <div class="col-sm-12 text-end">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-2"></i>{{ __('ui.save') }}</button>
                        </div>
                    </div>
                @elseif($tab == 'reading')
                    @include('admin.settings.general.inc.reading')
                    <div class="mb-3 row">
                        <div class="col-sm-12 text-end">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-2"></i>{{ __('ui.save') }}</button>
                        </div>
                    </div>
                @elseif($tab == 'media')
                    @include('admin.settings.general.inc.media')
                    <div class="mb-3 row">
                        <div class="col-sm-12 text-end">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-2"></i>{{ __('ui.save') }}</button>
                        </div>
                    </div>
                @elseif($tab == 'test-database')
                    @include('admin.settings.test-database.inc.test-db-credentials')
                    <div class="mb-3 row">
                        <div class="col-sm-12 text-end">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-2"></i>{{ __('ui.save') }}</button>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    </div>
    @if($tab == 'general')
        <!-- Export / Import Modal -->
        <div class="modal fade" id="exportImportModal" tabindex="-1" aria-labelledby="exportImportModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exportImportModalLabel">{{ __('Export / Import Settings') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted mb-3">{{ __('You can export the current settings to a JSON file or import settings from a previously exported JSON file.') }}</p>

                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <a href="{{ route('admin.settings.export') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-download me-2"></i>{{ __('Export') }}
                            </a>

                            <form action="{{ route('admin.settings.import') }}" method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-2">
                                @csrf
                                <input type="file" name="import_file" accept="application/json" class="form-control" style="max-width: 260px;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-upload me-2"></i>{{ __('Import') }}
                                </button>
                            </form>
                        </div>

                        <div class="form-text mt-3">{{ __('Export will download a JSON file. Import will upload a JSON file and apply its values to the current settings.') }}</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            window.VALPRESS_SETTINGS = {
                preview_format_route: "{{ route('admin.settings.preview_format') }}",
                render_menu_route: "{{ route('admin.render_menu') }}",
                csrf_token: "{{ csrf_token() }}",
                lang: {
                    reset_confirm: "{{ __('Reset this section to defaults?') }}",
                }
            };
        </script>
    @endif
@endsection
