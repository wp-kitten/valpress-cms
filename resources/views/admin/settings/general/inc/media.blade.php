<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="bi bi-images me-2"></i>{{ __('Media Settings') }}</h5>
    </div>
    <div class="card-body">
        <div class="mb-4">
            <h6 class="fw-bold text-primary mb-3">{{ __('Storage Configuration') }}</h6>
            <div class="row mb-3">
                <label for="filesystem_disk" class="col-sm-3 col-form-label fw-bold">{{ __('Storage Disk') }}</label>
                <div class="col-sm-9">
                    <select name="filesystem_disk" id="filesystem_disk" class="form-select">
                        <option value="public" {{ ($settings['filesystem_disk'] ?? 'public') == 'public' ? 'selected' : '' }}>{{ __('Local (Public)') }}</option>
                        <option value="s3" {{ ($settings['filesystem_disk'] ?? '') == 's3' ? 'selected' : '' }}>{{ __('AWS S3') }}</option>
                    </select>
                    <div class="form-text text-muted">
                        {{ __('Choose where to store your media files. Changing this will only affect new uploads.') }}
                    </div>
                </div>
            </div>
        </div>

        <div id="s3-settings" style="{{ ($settings['filesystem_disk'] ?? '') == 's3' ? '' : 'display: none;' }}">
            <hr class="my-4">
            <h6 class="fw-bold text-primary mb-3">{{ __('AWS S3 Settings') }}</h6>

            <div class="mb-3 row">
                <label for="aws_access_key_id" class="col-sm-3 col-form-label fw-bold">{{ __('Access Key ID') }}</label>
                <div class="col-sm-9">
                    <input type="text" name="aws_access_key_id" id="aws_access_key_id" class="form-control" value="{{ $settings['aws_access_key_id'] ?? '' }}">
                </div>
            </div>

            <div class="mb-3 row">
                <label for="aws_secret_access_key" class="col-sm-3 col-form-label fw-bold">{{ __('Secret Access Key') }}</label>
                <div class="col-sm-9">
                    <input type="password" name="aws_secret_access_key" id="aws_secret_access_key" class="form-control" value="{{ $settings['aws_secret_access_key'] ?? '' }}">
                </div>
            </div>

            <div class="mb-3 row">
                <label for="aws_default_region" class="col-sm-3 col-form-label fw-bold">{{ __('Default Region') }}</label>
                <div class="col-sm-9">
                    <input type="text" name="aws_default_region" id="aws_default_region" class="form-control" value="{{ $settings['aws_default_region'] ?? 'us-east-1' }}">
                </div>
            </div>

            <div class="mb-3 row">
                <label for="aws_bucket" class="col-sm-3 col-form-label fw-bold">{{ __('Bucket Name') }}</label>
                <div class="col-sm-9">
                    <input type="text" name="aws_bucket" id="aws_bucket" class="form-control" value="{{ $settings['aws_bucket'] ?? '' }}">
                </div>
            </div>

            <div class="mb-3 row">
                <label for="aws_url" class="col-sm-3 col-form-label fw-bold">{{ __('S3 URL (Optional)') }}</label>
                <div class="col-sm-9">
                    <input type="text" name="aws_url" id="aws_url" class="form-control" value="{{ $settings['aws_url'] ?? '' }}" placeholder="https://bucket.s3.region.amazonaws.com">
                </div>
            </div>
        </div>

        @php do_action('valpress_admin_settings_media', $settings); @endphp

        <hr class="my-4">
        <h6 class="fw-bold text-danger mb-3">{{ __('Maintenance & Migration') }}</h6>
        <div class="row">
            <div class="col-sm-3 fw-bold">{{ __('Migrate Legacy Media') }}</div>
            <div class="col-sm-9">
                <p class="text-muted small">
                    {{ __('If you have media files stored in the old "posts" table format, you can migrate them to the new dedicated media table.') }}
                </p>
                <button type="button" id="migrate-media-btn" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-arrow-repeat me-1"></i> {{ __('Start Migration') }}
                </button>
                <div id="migration-status" class="mt-2 small" style="display: none;"></div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener( 'DOMContentLoaded', function () {
        const diskSelect = document.getElementById( 'filesystem_disk' );
        const s3Settings = document.getElementById( 's3-settings' );

        diskSelect.addEventListener( 'change', function () {
            if ( this.value === 's3' ) {
                s3Settings.style.display = 'block';
            }
            else {
                s3Settings.style.display = 'none';
            }
        } );

        const migrateBtn = document.getElementById( 'migrate-media-btn' );
        const statusDiv = document.getElementById( 'migration-status' );

        migrateBtn.addEventListener( 'click', function () {
            if ( !confirm( '{{ __("This will create entries in the new media table for all existing attachments. Continue?") }}' ) ) {
                return;
            }

            migrateBtn.disabled = true;
            statusDiv.style.display = 'block';
            statusDiv.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>{{ __("Migrating...") }}';

            fetch( '{{ route("admin.media.migrate") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            } )
                .then( response => response.json() )
                .then( data => {
                    if ( data.success ) {
                        statusDiv.innerHTML = '<span class="text-success"><i class="bi bi-check-circle me-1"></i>' + data.message + '</span>';
                    }
                    else {
                        statusDiv.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-circle me-1"></i>' + data.message + '</span>';
                        migrateBtn.disabled = false;
                    }
                } )
                .catch( error => {
                    statusDiv.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-circle me-1"></i>{{ __("An error occurred during migration.") }}</span>';
                    migrateBtn.disabled = false;
                } );
        } );
    } );
</script>
