@extends('layouts.admin')

@section('title', __('Media Library') . ' - ValPress')
@section('page_title', __('Media Library'))

@section('page_actions')
    <div class="d-flex align-items-center gap-2">
        @if($disk === 'public' && isset($uploadsSize))
            <div class="badge bg-light text-dark border me-2 d-none d-md-block">
                <i class="bi bi-hdd me-1"></i>
                {{ __('Uploads size: :size', ['size' => valpress_format_size($uploadsSize)]) }}
            </div>
        @endif
        <small class="text-muted d-none d-md-block">{{ __('Max: :size', ['size' => valpress_format_size(valpress_max_upload_size())]) }}</small>
        <button type="button" class="btn btn-sm btn-primary" id="upload-new-btn">
            <i class="bi bi-upload me-1"></i>{{ __('Upload') }}
        </button>
        <form id="upload-form" class="d-none">
            <input type="file" id="media-file" multiple accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.zip">
        </form>
        <button type="button" class="btn btn-sm btn-outline-danger d-none" id="bulk-delete-btn">
            <i class="bi bi-trash me-1"></i>{{ __('Delete Selected') }}
        </button>
    </div>
@endsection

@section('content')
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" id="media-search" class="form-control border-start-0" placeholder="{{ __('Search files...') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select id="media-filter-type" class="form-select">
                        <option value="all">{{ __('All Media Types') }}</option>
                        <option value="image">{{ __('Images') }}</option>
                        <option value="video">{{ __('Videos') }}</option>
                        <option value="document">{{ __('Documents') }}</option>
                    </select>
                </div>
                <div class="col-md-5 text-md-end">
                    <div class="btn-group" role="group">
                        <input type="radio" class="btn-check" name="media-view" id="view-grid" checked>
                        <label class="btn btn-outline-secondary btn-sm" for="view-grid"><i class="bi bi-grid"></i></label>
                        <input type="radio" class="btn-check" name="media-view" id="view-list">
                        <label class="btn btn-outline-secondary btn-sm" for="view-list"><i class="bi bi-list-ul"></i></label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="drop-zone" class="mb-4 d-none">
        <div class="py-5 border-2 border-dashed border-primary rounded bg-primary bg-opacity-10 text-center">
            <i class="bi bi-cloud-arrow-up display-4 text-primary"></i>
            <h4 class="mt-2">{{ __('Drop files here to upload') }}</h4>
        </div>
    </div>

    <div id="media-gallery" class="row g-3">
        <!-- Media items will be loaded here -->
    </div>

    <div id="media-pagination" class="mt-4"></div>

    <!-- Media Details Modal -->
    <div class="modal fade" id="mediaDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">{{ __('Attachment Details') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body p-0" id="media-details-body">
                    <!-- Details will be loaded here via JS -->
                </div>
            </div>
        </div>
    </div>

    <style>
        .media-card {
            transition: all 0.2s;
            cursor: pointer;
            border: 2px solid transparent;
        }

        .media-card:hover {
            transform: translateY(-3px);
        }

        .media-card.selected {
            border-color: var(--bs-primary);
        }

        .media-card .card-img-top {
            height: 160px;
            object-fit: cover;
        }

        .border-dashed {
            border-style: dashed !important;
        }

        .file-icon {
            font-size: 3rem;
        }
    </style>

    <script>
        window.VALPRESS_MEDIA = {
            list_route: "{{ route('admin.media.list') }}",
            upload_route: "{{ route('admin.media.upload') }}",
            csrf_token: "{{ csrf_token() }}",
            lang: {
                file_too_large: "{{ __('File is too large. Maximum allowed size is :size.', ['size' => valpress_format_size(valpress_max_upload_size())]) }}",
                upload_failed: "{{ __('Upload failed') }}",
                url_label: "{{ __('URL') }}",
                file_size: "{{ __('File Size') }}",
                dimensions: "{{ __('Dimensions') }}",
                upload_date: "{{ __('Upload Date') }}",
                mime_type: "{{ __('MIME Type') }}",
                delete_confirm: "{{ __('Are you sure you want to delete this file?') }}",
                copy_success: "{{ __('URL copied to clipboard!') }}",
                no_files: "{{ __('No files found') }}"
            }
        };
    </script>
@endsection
