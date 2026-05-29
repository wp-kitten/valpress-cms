<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0">{{ __('Test Database Credentials') }}</h6>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-4">
            {{ __('Enter the credentials for your test database. This database will be used to run the automated tests for future updates before applying them
             to your live site, ensuring a more reliable update process.') }}
        </p>

        <div class="mb-3 row">
            <label for="test_db_connection" class="col-sm-3 col-form-label fw-bold">{{ __('DB Connection') }}</label>
            <div class="col-sm-9">
                <select name="test_db_connection" id="test_db_connection" class="form-select">
                    <option value="mysql" {{ ($settings['test_db_connection'] ?? '') == 'mysql' ? 'selected' : '' }}>MySQL</option>
                    <option value="pgsql" {{ ($settings['test_db_connection'] ?? '') == 'pgsql' ? 'selected' : '' }}>PostgreSQL</option>
                    <option value="sqlite" {{ ($settings['test_db_connection'] ?? '') == 'sqlite' ? 'selected' : '' }}>SQLite</option>
                    <option value="sqlsrv" {{ ($settings['test_db_connection'] ?? '') == 'sqlsrv' ? 'selected' : '' }}>SQL Server</option>
                </select>
            </div>
        </div>

        <div class="mb-3 row">
            <label for="test_db_host" class="col-sm-3 col-form-label fw-bold">{{ __('DB Host') }}</label>
            <div class="col-sm-9">
                <input type="text" name="test_db_host" id="test_db_host" class="form-control" value="{{ $settings['test_db_host'] ?? '127.0.0.1' }}">
            </div>
        </div>

        <div class="mb-3 row">
            <label for="test_db_port" class="col-sm-3 col-form-label fw-bold">{{ __('DB Port') }}</label>
            <div class="col-sm-9">
                <input type="text" name="test_db_port" id="test_db_port" class="form-control" value="{{ $settings['test_db_port'] ?? '' }}" placeholder="3306 / 5432">
            </div>
        </div>

        <div class="mb-3 row">
            <label for="test_db_database" class="col-sm-3 col-form-label fw-bold">{{ __('DB Database') }}</label>
            <div class="col-sm-9">
                <input type="text" name="test_db_database" id="test_db_database" class="form-control" value="{{ $settings['test_db_database'] ?? '' }}">
            </div>
        </div>

        <div class="mb-3 row">
            <label for="test_db_username" class="col-sm-3 col-form-label fw-bold">{{ __('DB Username') }}</label>
            <div class="col-sm-9">
                <input type="text" name="test_db_username" id="test_db_username" class="form-control" value="{{ $settings['test_db_username'] ?? '' }}">
            </div>
        </div>

        <div class="mb-3 row">
            <label for="test_db_password" class="col-sm-3 col-form-label fw-bold">{{ __('DB Password') }}</label>
            <div class="col-sm-9">
                <input type="password" name="test_db_password" id="test_db_password" class="form-control" value="{{ $settings['test_db_password'] ?? '' }}">
            </div>
        </div>

        <div class="row">
            <div class="col-sm-9 offset-sm-3">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-test-db-connection">
                    <i class="bi bi-database-check me-2"></i>{{ __('Test Connection') }}
                </button>
                <div id="test-db-connection-status" class="mt-2 small"></div>
            </div>
        </div>
    </div>
</div>
