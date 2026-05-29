<?php

namespace App\Core;

use App\Models\Setting;
use App\Models\SiteHealthIssue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ValPressHealthCheck
{
    protected const RUN_INTERVAL = 43200;

    /**
     * Run all health checks and sync results to the database.
     */
    public function run(): void
    {
        $failed = [];

        foreach ( $this->getChecks() as $check ) {
            $result = call_user_func( $check[ 'callback' ] );

            if ( $result !== true ) {
                $failed[] = [
                    'check_id' => $check[ 'id' ],
                    'severity' => $result[ 'severity' ] ?? 'recommended',
                    'meta' => $result[ 'meta' ] ?? null,
                ];
            }
        }

        $activeIds = array_column( $failed, 'check_id' );

        foreach ( $failed as $issue ) {
            SiteHealthIssue::query()->updateOrCreate(
                [ 'check_id' => $issue[ 'check_id' ] ],
                [
                    'severity' => $issue[ 'severity' ],
                    'meta' => $issue[ 'meta' ],
                    'detected_at' => now(),
                ]
            );
        }

        if ( !empty( $activeIds ) ) {
            SiteHealthIssue::query()->whereNotIn( 'check_id', $activeIds )->delete();
        }
        else {
            SiteHealthIssue::query()->delete();
        }

        update_option( 'site_health_last_run', time() );
    }

    /**
     * Run checks if the last run is older than the configured interval.
     */
    public static function runIfStale(): void
    {
        if ( static::shouldRun() ) {
            ( new static() )->run();
        }
    }

    public static function shouldRun(): bool
    {
        $last = (int)get_option( 'site_health_last_run', 0 );

        return ( time() - $last ) >= static::RUN_INTERVAL;
    }

    /**
     * @return array{status: string, label: string, issues: Collection, critical: int, recommended: int, total: int}
     */
    public static function getStatus(): array
    {
        $issues = SiteHealthIssue::query()->orderByDesc( 'detected_at' )->get();
        $critical = $issues->where( 'severity', 'critical' )->count();
        $recommended = $issues->where( 'severity', 'recommended' )->count();
        $total = $issues->count();

        if ( $critical > 0 ) {
            $status = 'critical';
            $label = __( 'health.needs_improvement' );
        }
        elseif ( $recommended > 0 ) {
            $status = 'recommended';
            $label = __( 'health.should_be_improved' );
        }
        else {
            $status = 'good';
            $label = __( 'health.good' );
        }

        return [
            'status' => $status,
            'label' => $label,
            'issues' => $issues,
            'critical' => $critical,
            'recommended' => $recommended,
            'total' => $total,
        ];
    }

    /**
     * @return array<int, array{id: string, callback: callable}>
     */
    protected function getChecks(): array
    {
        $checks = [
            [
                'id' => 'debug_enabled',
                'callback' => fn() => $this->checkDebugEnabled(),
            ],
            [
                'id' => 'php_version',
                'callback' => fn() => $this->checkPhpVersion(),
            ],
            [
                'id' => 'database_connection',
                'callback' => fn() => $this->checkDatabaseConnection(),
            ],
            [
                'id' => 'storage_not_writable',
                'callback' => fn() => $this->checkStorageWritable(),
            ],
            [
                'id' => 'cache_not_writable',
                'callback' => fn() => $this->checkCacheWritable(),
            ],
            [
                'id' => 'https_not_enabled',
                'callback' => fn() => $this->checkHttpsEnabled(),
            ],
            [
                'id' => 'pending_updates',
                'callback' => fn() => $this->checkPendingUpdates(),
            ],
            [
                'id' => 'default_admin_email',
                'callback' => fn() => $this->checkDefaultAdminEmail(),
            ],
            [
                'id' => 'registration_without_confirmation',
                'callback' => fn() => $this->checkRegistrationWithoutConfirmation(),
            ],
        ];

        return apply_filters( 'valpress_health_checks', $checks );
    }

    /**
     * @return true|array{severity: string, meta?: array}
     */
    protected function checkDebugEnabled(): bool|array
    {
        if ( islocalhost() ) {
            return true;
        }

        if ( !config( 'app.debug' ) ) {
            return true;
        }

        return [
            'severity' => 'critical',
        ];
    }

    /**
     * @return true|array{severity: string, meta?: array}
     */
    protected function checkPhpVersion(): bool|array
    {
        $required = '8.2.0';

        if ( version_compare( PHP_VERSION, $required, '>=' ) ) {
            return true;
        }

        return [
            'severity' => 'critical',
            'meta' => [
                'required' => $required,
                'current' => PHP_VERSION,
            ],
        ];
    }

    /**
     * @return true|array{severity: string, meta?: array}
     */
    protected function checkStorageWritable(): bool|array
    {
        $path = storage_path();

        if ( is_writable( $path ) ) {
            return true;
        }

        return [
            'severity' => 'critical',
            'meta' => [ 'path' => $path ],
        ];
    }

    /**
     * @return true|array{severity: string, meta?: array}
     */
    protected function checkCacheWritable(): bool|array
    {
        $path = base_path( 'bootstrap/cache' );

        if ( is_writable( $path ) ) {
            return true;
        }

        return [
            'severity' => 'critical',
            'meta' => [ 'path' => $path ],
        ];
    }

    /**
     * @return true|array{severity: string, meta?: array}
     */
    protected function checkHttpsEnabled(): bool|array
    {
        if ( isLocalhost() ) {
            return true;
        }

        if ( Setting::get( 'force_https', '0' ) === '1' ) {
            return true;
        }

        if ( request()->secure() ) {
            return true;
        }

        return [
            'severity' => 'recommended',
        ];
    }

    /**
     * @return true|array{severity: string, meta?: array}
     */
    protected function checkPendingUpdates(): bool|array
    {
        $updateInfo = get_option( 'valpress_update_info', [] );
        $totalUpdates = is_array( $updateInfo ) ? (int)( $updateInfo[ 'total_updates' ] ?? 0 ) : 0;

        if ( $totalUpdates <= 0 ) {
            return true;
        }

        return [
            'severity' => 'recommended',
            'meta' => [ 'count' => $totalUpdates ],
        ];
    }

    /**
     * @return true|array{severity: string, meta?: array}
     */
    protected function checkDefaultAdminEmail(): bool|array
    {
        $adminEmail = Setting::get( 'admin_email', '' );
        $users = config( 'valpress.users', [] );

        $default = $users[ 'administrator' ][ 'email' ] ?? '';

        if ( !Str::is( $default, $adminEmail, true ) ) {
            return true;
        }

        return [
            'severity' => 'recommended',
        ];
    }

    /**
     * @return true|array{severity: string, meta?: array}
     */
    protected function checkRegistrationWithoutConfirmation(): bool|array
    {
        $registrationEnabled = Setting::get( 'registration_enabled', '0' ) === '1';
        $requireConfirmation = Setting::get( 'require_email_confirmation', '0' ) === '1';

        if ( !$registrationEnabled || $requireConfirmation ) {
            return true;
        }

        return [
            'severity' => 'recommended',
        ];
    }

    /**
     * Verify the database connection is working.
     *
     * @return true|array{severity: string}
     */
    protected function checkDatabaseConnection(): bool|array
    {
        try {
            DB::connection()->getPdo();

            return true;
        }
        catch ( Throwable ) {
            return [
                'severity' => 'critical',
            ];
        }
    }
}
