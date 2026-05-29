<?php

namespace App\Http\Controllers\Admin;

use App\Core\PluginManager;
use App\Core\ThemeManager;
use App\Core\ValPress;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use DB;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PDO;
use Symfony\Component\Process\Process;
use ZipArchive;

class UpdateController extends Controller
{
    protected function getTestDbConfig(): ?array
    {
        if ( !valpress()->isTestDbConfigured() ) {
            return null;
        }

        return [
            'driver' => Setting::get( 'test_db_connection' ),
            'host' => Setting::get( 'test_db_host', '127.0.0.1' ),
            'port' => Setting::get( 'test_db_port' ),
            'database' => Setting::get( 'test_db_database' ),
            'username' => Setting::get( 'test_db_username' ),
            'password' => Setting::get( 'test_db_password' ),
        ];
    }

    protected function getUpdateUrl(): string
    {
        return valpress()->apiUrl();
    }

    protected function shouldVerifySsl(): bool
    {
        return (bool)config( 'valpress.verify_ssl', true );
    }

    protected function getPhpBinary(): string
    {
        $php = PHP_BINARY;

        // If PHP_BINARY is not a php executable (e.g. it's httpd.exe in some environments),
        // we try to find the real PHP executable.
        $filename = pathinfo( $php, PATHINFO_FILENAME );
        if ( strtolower( $filename ) !== 'php' && strtolower( $filename ) !== 'php-cgi' ) {
            // Check if 'php' is in the path
            $process = ( PHP_OS_FAMILY === 'Windows' ) ? new Process( [ 'where', 'php' ] ) : new Process( [ 'which', 'php' ] );
            try {
                $process->run();
                if ( $process->isSuccessful() ) {
                    $lines = explode( PHP_EOL, trim( $process->getOutput() ) );
                    $php = trim( $lines[ 0 ] );
                }
            }
            catch ( Exception $e ) {
                // Ignore
            }
        }

        if ( PHP_OS_FAMILY === 'Windows' && str_contains( $php, ' ' ) && !str_starts_with( $php, '"' ) ) {
            $php = '"' . $php . '"';
        }

        return $php;
    }

    protected function logUpdateEvent( string $message, string $level = 'info', array $context = [] ): void
    {
        if ( !valpress()->isTestDbConfigured() ) {
            return;
        }

        $processType = $context[ 'process_type' ] ?? session( 'current_update_process_type', 'update' );
        $productType = $context[ 'product_type' ] ?? session( 'current_update_product_type', 'core' );

        $optionName = ( $processType === 'verification' ) ? 'valpress_verification_log' : 'valpress_update_process_log';

        $log = get_option( $optionName, [] );
        if ( !is_array( $log ) ) {
            $log = [];
        }

        // Limit log size to last 500 entries to prevent option bloat
        if ( count( $log ) >= 500 ) {
            array_shift( $log );
        }

        $log[] = [
            'timestamp' => now()->format( 'Y-m-d H:i:s' ),
            'level' => $level,
            'message' => $message,
            'context' => array_merge( $context, [
                'process_type' => $processType,
                'product_type' => $productType,
            ] ),
        ];

        update_option( $optionName, $log );
    }

    protected function startNewUpdateLog( string $type, string $productType = 'core' ): void
    {
        if ( !valpress()->isTestDbConfigured() ) {
            return;
        }

        $processType = ( strtolower( $type ) === 'verification' ) ? 'verification' : 'update';
        $optionName = ( $processType === 'verification' ) ? 'valpress_verification_log' : 'valpress_update_process_log';

        session( [
            'current_update_process_type' => $processType,
            'current_update_product_type' => $productType,
        ] );

        update_option( $optionName, [
            [
                'timestamp' => now()->format( 'Y-m-d H:i:s' ),
                'level' => 'info',
                'message' => __( 'Starting new :product :type process...', [ 'product' => ucfirst( $productType ), 'type' => $type ] ),
                'context' => [
                    'process' => $type,
                    'process_type' => $processType,
                    'product_type' => $productType,
                    'start_time' => microtime( true ),
                ],
            ],
        ] );
    }

    public function index()
    {
        $currentVersion = ValPress::VERSION;
        $lastCheck = get_option( 'valpress_last_update_check' );
        $updateInfo = get_option( 'valpress_update_info' );
        $testDbConfig = $this->getTestDbConfig();

        $lastVerified = get_option( 'valpress_last_verified_update' );
        if ( $lastVerified ) {
            $isolatedDir = storage_path( 'updates/valpress-new' );
            $lastVerified[ 'isolated_dir_exists' ] = File::isDirectory( $isolatedDir );
        }

        return view( 'admin.updates', compact( 'currentVersion', 'lastCheck', 'updateInfo', 'testDbConfig', 'lastVerified' ) );
    }

    public function dismiss()
    {
        return response()->json( [ 'success' => true ] );
    }

    public function check( Request $request )
    {
        // Clear last verified update info when checking for updates again
        delete_option( 'valpress_last_verified_update' );

        $currentVersion = ValPress::VERSION;
        $siteUrl = config( 'app.url' );
        $apiUrl = $this->getUpdateUrl();

        $force = true;

        // 1. Check for Core Updates
        $coreResponse = [];
        $coreError = null;
        try {
            $requestClient = Http::acceptJson()->timeout( 15 );

            if ( !$this->shouldVerifySsl() || isLocalhost() ) {
                $requestClient = $requestClient->withoutVerifying();
            }

            $response = $requestClient->get( $apiUrl . '/api/v1/core/check', [
                'version' => $currentVersion,
                'site_url' => $siteUrl,
            ] );
            if ( $response->successful() ) {
                $coreResponse = $response->json();
                if ( empty( $coreResponse ) ) {
                    $coreError = __( 'Invalid response from update server.' );
                }
                elseif ( !empty( $coreResponse[ 'update_available' ] ) ) {
                    $coreResponse[ 'latest_version' ] = $coreResponse[ 'latest_version' ] ?? null;
                }
                // Ensure download_url is set for the update verification if it's available
                if ( !empty( $coreResponse[ 'download_url' ] ) ) {
                    session( [ 'update_download_url' => $coreResponse[ 'download_url' ] ] );
                }
            }
            else {
                $coreError = __( 'Core update check failed with status code: :status', [ 'status' => $response->status() ] );
                Log::warning( "Core update check failed with status code: {$response->status()}. Response: {$response->body()}" );
            }
        }
        catch ( Exception $e ) {
            $coreError = __( 'Core update check failed: :error', [ 'error' => $e->getMessage() ] );
            Log::error( 'Core update check failed: ' . $e->getMessage() );
        }

        // 2. Check for Theme Updates
        $themeUpdates = [];
        try {
            $themesForValPress = [];
            $allThemes = app( ThemeManager::class )->getThemes( true );
            foreach ( $allThemes as $slug => $data ) {
                $version = $data[ 'Version' ] ?? '0.0.0';
                $customUpdateUrl = $data[ 'UpdateURL' ] ?? null;

                if ( $customUpdateUrl ) {
                    try {
                        $requestClient = Http::asJson();
                        if ( !$this->shouldVerifySsl() || isLocalhost() ) {
                            $requestClient = $requestClient->withoutVerifying();
                        }
                        $response = $requestClient->get( $customUpdateUrl, [
                            'slug' => $slug,
                            'version' => $version,
                            'site_url' => $siteUrl,
                            'core_version' => $currentVersion,
                        ] );
                        if ( $response->successful() ) {
                            $updateData = $response->json();
                            if ( !empty( $updateData ) && ( $updateData[ 'update_available' ] ?? false ) ) {
                                if ( !isset( $updateData[ 'version' ] ) ) {
                                    $updateData[ 'version' ] = $updateData[ 'latest_version' ] ?? $updateData[ 'new_version' ] ?? null;
                                }
                                if ( !isset( $updateData[ 'warning' ] ) ) {
                                    $updateData[ 'warning' ] = $updateData[ 'warning' ] ?? null;
                                }
                                $themeUpdates[] = $updateData;
                            }
                        }
                    }
                    catch ( Exception $e ) {
                        Log::error( "Theme custom update check failed for {$slug}: " . $e->getMessage() );
                    }
                }
                else {
                    $themesForValPress[] = [
                        'slug' => $slug,
                        'version' => $version,
                        'license_key' => valpress()->marketplace()->getLicenseKey( $slug ),
                    ];
                }
            }

            if ( !empty( $themesForValPress ) ) {
                $requestClient = Http::asJson();
                if ( !$this->shouldVerifySsl() || isLocalhost() ) {
                    $requestClient = $requestClient->withoutVerifying();
                }
                $response = $requestClient->post( $apiUrl . '/api/v1/themes/check', [
                    'site_url' => $siteUrl,
                    'themes' => $themesForValPress,
                    'core_version' => $currentVersion,
                ] );
                if ( $response->successful() ) {
                    $valpressThemeResponse = $response->json();
                    $updates = $valpressThemeResponse[ 'updates' ] ?? [];

                    foreach ( $updates as $index => &$update ) {
                        if ( !( $update[ 'update_available' ] ?? false ) ) {
                            unset( $updates[ $index ] );
                            continue;
                        }

                        if ( !isset( $update[ 'version' ] ) ) {
                            $update[ 'version' ] = $update[ 'latest_version' ] ?? $update[ 'new_version' ] ?? null;
                        }

                        if ( !isset( $update[ 'warning' ] ) ) {
                            $update[ 'warning' ] = $update[ 'warning' ] ?? null;
                        }
                    }

                    $themeUpdates = array_merge( $themeUpdates, array_values( $updates ) );
                }
            }
        }
        catch ( Exception $e ) {
            Log::error( 'Themes update check failed: ' . $e->getMessage() );
        }

        // 3. Check for Plugin Updates
        $pluginUpdates = [];
        try {
            $pluginsForValPress = [];
            $allPlugins = app( PluginManager::class )->getPlugins();
            foreach ( $allPlugins as $slug => $data ) {
                $version = $data[ 'Version' ] ?? '0.0.0';
                $customUpdateUrl = $data[ 'UpdateURL' ] ?? null;

                if ( $customUpdateUrl ) {
                    try {
                        $requestClient = Http::asJson();
                        if ( !$this->shouldVerifySsl() || isLocalhost() ) {
                            $requestClient = $requestClient->withoutVerifying();
                        }
                        $response = $requestClient->get( $customUpdateUrl, [
                            'slug' => $slug,
                            'version' => $version,
                            'site_url' => $siteUrl,
                            'core_version' => $currentVersion,
                        ] );
                        if ( $response->successful() ) {
                            $updateData = $response->json();
                            if ( !empty( $updateData ) && ( $updateData[ 'update_available' ] ?? false ) ) {
                                if ( !isset( $updateData[ 'version' ] ) ) {
                                    $updateData[ 'version' ] = $updateData[ 'latest_version' ] ?? $updateData[ 'new_version' ] ?? null;
                                }
                                if ( !isset( $updateData[ 'warning' ] ) ) {
                                    $updateData[ 'warning' ] = $updateData[ 'warning' ] ?? null;
                                }
                                $pluginUpdates[] = $updateData;
                            }
                        }
                    }
                    catch ( Exception $e ) {
                        Log::error( "Plugin custom update check failed for {$slug}: " . $e->getMessage() );
                    }
                }
                else {
                    $pluginsForValPress[] = [
                        'slug' => $slug,
                        'version' => $version,
                        'license_key' => valpress()->marketplace()->getLicenseKey( $slug ),
                    ];
                }
            }

            if ( !empty( $pluginsForValPress ) ) {
                $requestClient = Http::asJson();
                if ( !$this->shouldVerifySsl() || isLocalhost() ) {
                    $requestClient = $requestClient->withoutVerifying();
                }
                $response = $requestClient->post( $apiUrl . '/api/v1/plugins/check', [
                    'site_url' => $siteUrl,
                    'plugins' => $pluginsForValPress,
                    'core_version' => $currentVersion,
                ] );
                if ( $response->successful() ) {
                    $valpressPluginResponse = $response->json();
                    $updates = $valpressPluginResponse[ 'updates' ] ?? [];

                    foreach ( $updates as $index => &$update ) {
                        if ( !( $update[ 'update_available' ] ?? false ) ) {
                            unset( $updates[ $index ] );
                            continue;
                        }

                        if ( !isset( $update[ 'version' ] ) ) {
                            $update[ 'version' ] = $update[ 'latest_version' ] ?? $update[ 'new_version' ] ?? null;
                        }

                        if ( !isset( $update[ 'warning' ] ) ) {
                            $update[ 'warning' ] = $update[ 'warning' ] ?? null;
                        }
                    }

                    $pluginUpdates = array_merge( $pluginUpdates, array_values( $updates ) );
                }
            }
        }
        catch ( Exception $e ) {
            Log::error( 'Plugins update check failed: ' . $e->getMessage() );
        }

        // Combine results
        $updateInfo = [
            'success' => true,
            'current_version' => $currentVersion,
            'latest_info' => $coreResponse,
            'core_error' => $coreError,
            'theme_updates' => $themeUpdates,
            'plugin_updates' => $pluginUpdates,
            'latest_version' => $coreResponse[ 'latest_version' ] ?? null,
            'total_updates' => ( ( !empty( $coreResponse ) && ( $coreResponse[ 'update_available' ] ?? false ) ) ? 1 : 0 ) +
                count( $themeUpdates ) +
                count( $pluginUpdates ),
        ];

        // Compatibility check for Core (or force check)
        if ( $force || ( !empty( $coreResponse ) && ( $coreResponse[ 'update_available' ] ?? false ) ) ) {
            $updateInfo[ 'compatibility' ] = $this->checkCompatibility( $coreResponse[ 'compatibility' ] ?? [] );
        }
        else {
            $updateInfo[ 'compatibility' ] = [ 'compatible' => true, 'details' => [] ];
        }

        update_option( 'valpress_last_update_check', time() );
        update_option( 'valpress_update_info', $updateInfo );

        $updateInfo[ 'has_test_db' ] = !empty( $this->getTestDbConfig() );

        return response()->json( $updateInfo );
    }

    protected function checkCompatibility( array $requires ): array
    {
        $results = [
            'compatible' => true,
            'details' => [
                'breaking_changes' => null,
                'php' => [
                    'required' => $requires[ 'php_min' ] ?? '8.2.0',
                    'current' => PHP_VERSION,
                    'status' => true,
                ],
                'extensions' => [],
                'libraries' => [],
                'disk_space' => [
                    'required' => ( $requires[ 'disk_space_mb' ] ?? 100 ) . ' MB',
                    'current' => '',
                    'status' => true,
                ],
                'shell' => [
                    'shell_execution_supported' => false,
                    'commands' => [],
                ],
                'writable' => [],
                'database' => null,
            ],
        ];

        // 1. PHP Version check (always run)
        $phpRequired = $requires[ 'php_min' ] ?? '8.2.0';
        $phpCompatible = version_compare( PHP_VERSION, str_replace( '>=', '', $phpRequired ), '>=' );
        $results[ 'details' ][ 'php' ][ 'status' ] = $phpCompatible;
        if ( !$phpCompatible ) {
            $results[ 'compatible' ] = false;
        }

        // 2. Disk Space check (always run)
        $diskRequiredMb = $requires[ 'disk_space_mb' ] ?? 100;
        $freeSpace = disk_free_space( base_path() ) / ( 1024 * 1024 );
        $diskCompatible = $freeSpace >= $diskRequiredMb;
        $results[ 'details' ][ 'disk_space' ] = [
            'required' => $diskRequiredMb . ' MB',
            'current' => round( $freeSpace, 2 ) . ' MB',
            'status' => $diskCompatible,
        ];
        if ( !$diskCompatible ) {
            $results[ 'compatible' ] = false;
        }

        // Check for breaking changes
        if ( isset( $requires[ 'has_breaking_changes' ] ) && $requires[ 'has_breaking_changes' ] === true ) {
            $results[ 'compatible' ] = false;
            $results[ 'details' ][ 'breaking_changes' ] = [
                'status' => false,
                'message' => __( 'This update contains breaking changes and cannot be applied automatically.' ),
            ];
        }

        // Check Extensions
        $extensions = $requires[ 'extensions' ] ?? [];
        foreach ( $extensions as $ext ) {
            $status = extension_loaded( $ext );
            $results[ 'details' ][ 'extensions' ][ $ext ] = $status;
            if ( !$status ) {
                $results[ 'compatible' ] = false;
            }
        }

        // Check Libraries
        if ( isset( $requires[ 'libraries' ] ) ) {
            foreach ( $requires[ 'libraries' ] as $lib ) {
                $status = extension_loaded( $lib );
                $results[ 'details' ][ 'libraries' ][ $lib ] = $status;
                if ( !$status ) {
                    $results[ 'compatible' ] = false;
                }
            }
        }

        // Check Shell Capabilities
        $isShellSupported = $this->isShellExecutionSupported();
        $results[ 'details' ][ 'shell' ] = [
            'shell_execution_supported' => $isShellSupported,
            'commands' => [],
        ];

        if ( !$isShellSupported ) {
            $results[ 'compatible' ] = false;
        }

        $shellCommands = $requires[ 'shell_commands' ] ?? [];
        if ( $isShellSupported ) {
            foreach ( $shellCommands as $cmd ) {
                $status = $this->checkCommand( $cmd );
                $results[ 'details' ][ 'shell' ][ 'commands' ][ $cmd ] = $status;
                if ( !$status ) {
                    $results[ 'compatible' ] = false;
                }
            }
        }

        // Check Writable Directories
        $writableDirs = $requires[ 'writable_directories' ] ?? [];
        foreach ( $writableDirs as $dir ) {
            $path = base_path( $dir );
            $isWritable = is_writable( $path );
            $results[ 'details' ][ 'writable' ][ $dir ] = $isWritable;
            if ( !$isWritable ) {
                $results[ 'compatible' ] = false;
            }
        }

        // Check Database Versions
        $dbRequires = $requires[ 'database' ] ?? [];
        $dbConnection = config( 'database.default' );
        $dbDriver = config( "database.connections.{$dbConnection}.driver" );

        // Map driver to requirements key and extension
        $driverMap = [
            'mysql' => [ 'key' => 'mysql', 'ext' => 'pdo_mysql' ],
            'mariadb' => [ 'key' => 'mariadb', 'ext' => 'pdo_mysql' ],
            'sqlite' => [ 'key' => 'sqlite', 'ext' => 'pdo_sqlite' ],
            'pgsql' => [ 'key' => 'pgsql', 'ext' => 'pdo_pgsql' ],
            'sqlsrv' => [ 'key' => 'sqlsrv', 'ext' => 'pdo_sqlsrv' ],
        ];

        $dbInfo = $driverMap[ $dbDriver ] ?? null;
        if ( $dbInfo ) {
            $reqKey = $dbInfo[ 'key' ];
            $dbExt = $dbInfo[ 'ext' ];

            // Check if the driver extension is loaded
            if ( !extension_loaded( $dbExt ) ) {
                $results[ 'compatible' ] = false;
                $results[ 'details' ][ 'extensions' ][ $dbExt ] = false;
            }

            // Look for driver-specific requirement in 'database' or legacy keys
            $requiredDbVer = null;
            if ( isset( $dbRequires[ $reqKey ] ) ) {
                $requiredDbVer = $dbRequires[ $reqKey ];
            }
            elseif ( $reqKey === 'mariadb' && isset( $dbRequires[ 'mysql' ] ) ) {
                $requiredDbVer = $dbRequires[ 'mysql' ];
            }
            elseif ( $reqKey === 'mysql' && isset( $requires[ 'mysql_min' ] ) ) {
                $requiredDbVer = $requires[ 'mysql_min' ];
            }
            elseif ( $reqKey === 'sqlite' && isset( $requires[ 'sqlite_min' ] ) ) {
                $requiredDbVer = $requires[ 'sqlite_min' ];
            }
            elseif ( $reqKey === 'pgsql' && isset( $requires[ 'postgresql_min' ] ) ) {
                $requiredDbVer = $requires[ 'postgresql_min' ];
            }

            if ( $requiredDbVer ) {
                $requiredDbVerValue = str_replace( '>=', '', $requiredDbVer );
                $currentDbVer = '';

                try {
                    $pdo = DB::connection()->getPdo();
                    $currentDbVer = $pdo->getAttribute( PDO::ATTR_SERVER_VERSION );
                }
                catch ( Exception $e ) {
                    Log::error( "Could not get database version: " . $e->getMessage() );
                }

                if ( $currentDbVer ) {
                    $dbCompatible = version_compare( $currentDbVer, $requiredDbVerValue, '>=' );
                    $results[ 'details' ][ 'database' ] = [
                        'driver' => $dbDriver,
                        'required' => $requiredDbVer,
                        'current' => $currentDbVer,
                        'status' => $dbCompatible,
                    ];
                    if ( !$dbCompatible ) {
                        $results[ 'compatible' ] = false;
                    }
                }
            }
        }

        return $results;
    }

    protected function isShellExecutionSupported(): bool
    {
        // We use Symfony Process instead of shell_exec for better compatibility
        // Symfony Process internally uses proc_open, which might be enabled even if shell_exec is not.
        if ( !function_exists( 'proc_open' ) ) {
            return false;
        }

        // Try a simple command to see if it works
        try {
            // Try the current PHP binary as it's most likely to be available and functional
            $phpBinary = PHP_BINARY;
            if ( PHP_OS_FAMILY === 'Windows' && str_contains( $phpBinary, ' ' ) && !str_starts_with( $phpBinary, '"' ) ) {
                $phpBinary = '"' . $phpBinary . '"';
            }

            $process = Process::fromShellCommandline( $phpBinary . ' -v' );
            $process->run();
            if ( $process->isSuccessful() ) {
                return true;
            }

            // Fallback to 'php' if PHP_BINARY failed for some reason
            $process = Process::fromShellCommandline( 'php -v' );
            $process->run();
            if ( $process->isSuccessful() ) {
                return true;
            }

            // Final fallback to a basic shell command
            if ( PHP_OS_FAMILY === 'Windows' ) {
                $process = Process::fromShellCommandline( 'cmd /c echo test' );
            }
            else {
                $process = Process::fromShellCommandline( 'echo test' );
            }

            $process->run();

            return $process->isSuccessful();
        }
        catch ( Exception $e ) {
            return false;
        }
    }

    protected function checkCommand( string $command ): bool
    {
        // If the command is 'php', we can also check the current PHP binary
        if ( $command === 'php' ) {
            try {
                $phpBinary = PHP_BINARY;
                if ( PHP_OS_FAMILY === 'Windows' && str_contains( $phpBinary, ' ' ) && !str_starts_with( $phpBinary, '"' ) ) {
                    $phpBinary = '"' . $phpBinary . '"';
                }
                $process = Process::fromShellCommandline( $phpBinary . ' -v' );
                $process->run();
                if ( $process->isSuccessful() ) {
                    return true;
                }
            }
            catch ( Exception $e ) {
                // Ignore and continue with path check
            }
        }

        // On Windows 'where', on Linux 'which'
        $checker = ( PHP_OS_FAMILY === 'Windows' ) ? 'where' : 'which';

        try {
            $process = new Process( [ $checker, $command ] );
            $process->run();
            return $process->isSuccessful();
        }
        catch ( Exception $e ) {
            return false;
        }
    }

    public function runUpdate( Request $request )
    {
        $version = $request->get( 'version' );
        $phase = $request->get( 'phase', 'simulate' ); // 'simulate', 'actual' or 'verify_step'
        $type = $request->get( 'type', 'core' ); // 'core', 'plugin', or 'theme'
        $slug = $request->get( 'slug' );

        if ( $type === 'plugin' || $type === 'theme' ) {
            return response()->json( [ 'success' => false, 'message' => __( 'Direct updates for plugins and themes are disabled.' ) ], 403 );
        }

        if ( $phase === 'simulate' ) {
            return $this->verifyUpdate( $version );
        }

        if ( $phase === 'verify_step' ) {
            return $this->verifyUpdateStep( $request );
        }

        if ( $phase === 'actual_step' ) {
            return $this->performActualUpdateStep( $request );
        }

        return $this->performActualUpdate( $version );
    }

    protected function verifyUpdateStep( Request $request )
    {
        $step = $request->get( 'step', 'init' );
        $isolatedDir = storage_path( 'updates/valpress-new' );
        $zipPath = storage_path( 'updates/update.zip' );

        try {
            switch ( $step ) {
                case 'init':
                    $this->startNewUpdateLog( 'Verification', 'core' );
                    $this->startNewUpdateLog( 'Update', 'core' ); // Reset both logs at the start of verification
                    $this->logUpdateEvent( __( 'Initializing verification process.' ), 'info', [ 'step' => 'init' ] );

                    if ( !File::isDirectory( storage_path( 'updates' ) ) ) {
                        File::makeDirectory( storage_path( 'updates' ), 0755, true );
                    }
                    $testDbConfig = $this->getTestDbConfig();
                    if ( !$testDbConfig ) {
                        $this->logUpdateEvent( __( 'Test database is not configured.' ), 'error', [ 'step' => 'init' ] );
                        throw new Exception( 'Test database is not configured or is invalid (cannot use the production database for verification). Real-life verification requires a dedicated test database.' );
                    }
                    $this->logUpdateEvent( __( 'Test database configuration found.' ), 'success', [ 'step' => 'init' ] );
                    return response()->json( [ 'success' => true, 'next_step' => 'download', 'message' => __( 'Initializing verification...' ) ] );

                case 'download':
                    $this->logUpdateEvent( __( 'Downloading update ZIP...' ), 'info', [ 'step' => 'download' ] );
                    $downloadUrl = session( 'update_download_url' );
                    if ( !$downloadUrl ) {
                        $updateInfo = get_option( 'valpress_update_info' );
                        $downloadUrl = $updateInfo[ 'latest_info' ][ 'download_url' ] ?? $updateInfo[ 'latest_version_download_url' ] ?? null;
                    }

                    if ( !$downloadUrl ) {
                        // Final fallback: check the API again
                        $this->check( $request );
                        $downloadUrl = session( 'update_download_url' );
                    }

                    if ( !$downloadUrl ) {
                        $this->logUpdateEvent( __( 'Download URL not found.' ), 'error', [ 'step' => 'download' ] );
                        throw new Exception( 'Download URL not found. Please check for updates again.' );
                    }

                    $this->logUpdateEvent( __( 'Downloading from: :url', [ 'url' => $downloadUrl ] ), 'info', [ 'step' => 'download' ] );

                    $requestClient = Http::asJson();
                    if ( !$this->shouldVerifySsl() || isLocalhost() ) {
                        $requestClient = $requestClient->withoutVerifying();
                    }
                    $response = $requestClient->get( $downloadUrl );
                    if ( !$response->successful() ) {
                        $this->logUpdateEvent( __( 'Failed to download update. Status: :status', [ 'status' => $response->status() ] ), 'error', [ 'step' => 'download' ] );
                        throw new Exception( 'Failed to download update from ' . $downloadUrl );
                    }
                    File::put( $zipPath, $response->body() );
                    $this->logUpdateEvent( __( 'Update downloaded successfully.' ), 'success', [ 'step' => 'download' ] );
                    return response()->json( [ 'success' => true, 'next_step' => 'extract', 'message' => __( 'Update downloaded.' ) ] );

                case 'extract':
                    $this->logUpdateEvent( __( 'Extracting update ZIP...' ), 'info', [ 'step' => 'extract' ] );
                    if ( File::isDirectory( $isolatedDir ) ) {
                        File::deleteDirectory( $isolatedDir );
                    }
                    File::makeDirectory( $isolatedDir, 0755, true );

                    if ( !class_exists( 'ZipArchive' ) ) {
                        $this->logUpdateEvent( __( 'ZipArchive extension missing.' ), 'error', [ 'step' => 'extract' ] );
                        throw new Exception( 'ZipArchive extension is required for updates.' );
                    }

                    $zip = new ZipArchive();
                    if ( $zip->open( $zipPath ) === true ) {
                        $zip->extractTo( $isolatedDir );
                        $zip->close();
                        $this->logUpdateEvent( __( 'Update extracted successfully to isolated directory.' ), 'success', [ 'step' => 'extract' ] );
                    }
                    else {
                        $this->logUpdateEvent( __( 'Failed to open update ZIP.' ), 'error', [ 'step' => 'extract' ] );
                        throw new Exception( 'Failed to open update ZIP file.' );
                    }
                    File::delete( $zipPath );
                    return response()->json( [ 'success' => true, 'next_step' => 'prepare_env', 'message' => __( 'Update extracted.' ) ] );

                case 'prepare_env':
                    $this->logUpdateEvent( __( 'Preparing environment for test...' ), 'info', [ 'step' => 'prepare_env' ] );
                    $testDbConfig = $this->getTestDbConfig();
                    $isolatedEnv = $isolatedDir . DIRECTORY_SEPARATOR . '.env';
                    $isolatedEnvExample = $isolatedDir . DIRECTORY_SEPARATOR . '.env.example';

                    if ( File::exists( $isolatedEnvExample ) ) {
                        File::copy( $isolatedEnvExample, $isolatedEnv );
                    }
                    else {
                        // Fallback if .env.example is missing in the zip for some reason
                        File::put( $isolatedEnv, "" );
                    }

                    $envContent = File::get( $isolatedEnv );
                    $replacements = [
                        'APP_NAME' => 'ValPressVerification',
                        'APP_ENV' => 'testing',
                        'APP_KEY' => config( 'app.key' ),
                        'APP_DEBUG' => 'true',
                        'APP_URL' => config( 'app.url' ),
                        'DB_CONNECTION' => $testDbConfig[ 'driver' ],
                        'DB_HOST' => $testDbConfig[ 'host' ] ?? '127.0.0.1',
                        'DB_PORT' => $testDbConfig[ 'port' ] ?? '',
                        'DB_DATABASE' => $testDbConfig[ 'database' ],
                        'DB_USERNAME' => $testDbConfig[ 'username' ],
                        'DB_PASSWORD' => $testDbConfig[ 'password' ],
                    ];

                    foreach ( $replacements as $key => $value ) {
                        if ( preg_match( "/^{$key}=.*/m", $envContent ) ) {
                            $envContent = preg_replace( "/^{$key}=.*/m", "{$key}={$value}", $envContent );
                        }
                        else {
                            $envContent .= "\n{$key}={$value}";
                        }
                    }

                    File::put( $isolatedEnv, $envContent );
                    $this->updatePhpUnitXml( $isolatedDir, $testDbConfig );
                    $this->logUpdateEvent( __( 'Isolated .env and phpunit.xml updated.' ), 'success', [ 'step' => 'prepare_env' ] );
                    return response()->json( [ 'success' => true, 'next_step' => 'migrate', 'message' => __( 'Environment prepared.' ) ] );

                case 'migrate':
                    $this->logUpdateEvent( __( 'Running migrations on test database...' ), 'info', [ 'step' => 'migrate' ] );
                    $php = $this->getPhpBinary();
                    $testDbConfig = $this->getTestDbConfig();
                    $env = [
                        'APP_ENV' => 'testing',
                        'DB_CONNECTION' => $testDbConfig[ 'driver' ],
                        'DB_HOST' => $testDbConfig[ 'host' ] ?? '127.0.0.1',
                        'DB_PORT' => $testDbConfig[ 'port' ] ?? '',
                        'DB_DATABASE' => $testDbConfig[ 'database' ],
                        'DB_USERNAME' => $testDbConfig[ 'username' ],
                        'DB_PASSWORD' => $testDbConfig[ 'password' ],
                        'CACHE_STORE' => 'array',
                        'SESSION_DRIVER' => 'array',
                    ];
                    $migrateResult = $this->runProcess( [ $php, 'artisan', 'migrate:fresh', '--force' ], $isolatedDir, $env );
                    if ( !$migrateResult[ 'success' ] ) {
                        $this->logUpdateEvent( __( 'Migration failed: :error', [ 'error' => $migrateResult[ 'error' ] ] ), 'error', [ 'step' => 'migrate' ] );
                        throw new Exception( 'Failed to run migrations on test database: ' . $migrateResult[ 'error' ] );
                    }
                    $this->logUpdateEvent( __( 'Migrations successful.' ), 'success', [ 'step' => 'migrate' ] );
                    return response()->json( [ 'success' => true, 'next_step' => 'test', 'message' => __( 'Migrations successful.' ) ] );

                case 'test':
                    $this->logUpdateEvent( __( 'Running automated tests...' ), 'info', [ 'step' => 'test' ] );
                    $php = $this->getPhpBinary();
                    $testDbConfig = $this->getTestDbConfig();
                    $env = [
                        'APP_ENV' => 'testing',
                        'DB_CONNECTION' => $testDbConfig[ 'driver' ],
                        'DB_HOST' => $testDbConfig[ 'host' ] ?? '127.0.0.1',
                        'DB_PORT' => $testDbConfig[ 'port' ] ?? '',
                        'DB_DATABASE' => $testDbConfig[ 'database' ],
                        'DB_USERNAME' => $testDbConfig[ 'username' ],
                        'DB_PASSWORD' => $testDbConfig[ 'password' ],
                        'CACHE_STORE' => 'array',
                        'SESSION_DRIVER' => 'array',
                        'MAIL_MAILER' => 'array',
                    ];

                    // Seed core post types first
                    $this->runProcess( [ $php, 'artisan', 'db:seed', '--class=CorePostTypesSeeder', '--force' ], $isolatedDir, $env );

                    $testResult = $this->runProcess( [ $php, 'artisan', 'test' ], $isolatedDir, $env );
                    if ( !$testResult[ 'success' ] ) {
                        $this->logUpdateEvent( __( 'Tests failed.' ), 'error', [ 'step' => 'test', 'output' => $testResult[ 'output' ] ] );
                        throw new Exception( 'Automated tests failed on the new version. Output: ' . $testResult[ 'output' ] . ' Error: ' . $testResult[ 'error' ] );
                    }
                    $this->logUpdateEvent( __( 'Automated tests passed.' ), 'success', [ 'step' => 'test' ] );
                    return response()->json( [ 'success' => true, 'next_step' => 'compare', 'message' => __( 'Tests passed.' ) ] );

                case 'compare':
                    $this->logUpdateEvent( __( 'Comparing files for modifications...' ), 'info', [ 'step' => 'compare' ] );
                    $modifiedFiles = $this->getModifiedCoreFiles( $isolatedDir );

                    if ( !empty( $modifiedFiles ) ) {
                        $this->logUpdateEvent( __( 'Detected :count modified core files.', [ 'count' => count( $modifiedFiles ) ] ), 'warning', [ 'step' => 'compare', 'files' => $modifiedFiles ] );
                    }
                    else {
                        $this->logUpdateEvent( __( 'No core modifications detected.' ), 'success', [ 'step' => 'compare' ] );
                    }

                    // Cleanup test database
                    $this->logUpdateEvent( __( 'Cleaning up test database...' ), 'info', [ 'step' => 'compare' ] );
                    $this->cleanupTestDatabase();

                    $log = get_option( 'valpress_verification_log', [] );
                    $startTime = $log[ 0 ][ 'context' ][ 'start_time' ] ?? null;
                    $durationText = '';
                    if ( $startTime ) {
                        $duration = microtime( true ) - $startTime;
                        $durationText = ' (' . number_format( $duration, 2 ) . 's)';
                    }

                    $this->logUpdateEvent( __( 'Verification completed successfully:duration', [ 'duration' => $durationText ] ), 'success', [ 'step' => 'compare' ] );

                    // Store verification success info
                    $updateInfo = get_option( 'valpress_update_info' );
                    $latestVersion = $updateInfo[ 'latest_info' ][ 'latest_version' ] ?? null;
                    if ( $latestVersion ) {
                        update_option( 'valpress_last_verified_update', [
                            'type' => 'core',
                            'version' => $latestVersion,
                            'verified_at' => now()->toDateTimeString(),
                            'isolated_dir_exists' => File::isDirectory( $isolatedDir ),
                        ] );
                    }

                    return response()->json( [
                        'success' => true,
                        'message' => __( 'Verification completed successfully.' ),
                        'modified_files' => $modifiedFiles,
                        'can_proceed' => true,
                        'done' => true,
                    ] );

                default:
                    throw new Exception( 'Invalid verification step: ' . $step );
            }
        }
        catch ( Exception $e ) {
            $this->logUpdateEvent( __( 'Verification failed: :error', [ 'error' => $e->getMessage() ] ), 'error', [ 'step' => $step ] );
            Log::error( "Verification step {$step} failed: " . $e->getMessage() );
            return response()->json( [
                'success' => false,
                'message' => __( 'Verification failed at step :step: :error', [ 'step' => $step, 'error' => $e->getMessage() ] ),
            ], 500 );
        }
    }

    protected function performExtensionUpdate( $type, $slug, $version )
    {
        session( [
            'current_update_process_type' => 'update',
            'current_update_product_type' => $type,
        ] );
        $this->logUpdateEvent( __( 'Starting update for :type :slug to version :version.', [ 'type' => $type, 'slug' => $slug, 'version' => $version ] ), 'info', [ 'type' => $type, 'slug' => $slug, 'version' => $version ] );

        try {
            // Check for warnings first
            $updateInfo = get_option( 'valpress_update_info' );
            $updates = ( $type === 'plugin' ) ? ( $updateInfo[ 'plugin_updates' ] ?? [] ) : ( $updateInfo[ 'theme_updates' ] ?? [] );
            $update = collect( $updates )->firstWhere( 'slug', $slug );

            if ( $update && !empty( $update[ 'warning' ] ) ) {
                $this->logUpdateEvent( __( 'Update blocked by warning: :warning', [ 'warning' => $update[ 'warning' ] ] ), 'error' );
                return response()->json( [
                    'success' => false,
                    'message' => __( 'Update blocked by warning: :warning', [ 'warning' => $update[ 'warning' ] ] ),
                ], 403 );
            }

            // Perform real update for plugins/themes
            $downloadUrl = $update[ 'download_url' ] ?? null;
            if ( !$downloadUrl ) {
                $this->logUpdateEvent( __( 'Download URL not found for :slug.', [ 'slug' => $slug ] ), 'error' );
                throw new Exception( 'Download URL not found for ' . $slug );
            }

            $this->logUpdateEvent( __( 'Downloading from: :url', [ 'url' => $downloadUrl ] ), 'info' );

            $requestClient = Http::asJson();
            if ( !$this->shouldVerifySsl() || isLocalhost() ) {
                $requestClient = $requestClient->withoutVerifying();
            }

            $response = $requestClient->get( $downloadUrl );
            if ( !$response->successful() ) {
                $this->logUpdateEvent( __( 'Failed to download extension. Status: :status', [ 'status' => $response->status() ] ), 'error' );
                throw new Exception( 'Failed to download extension from ' . $downloadUrl );
            }

            $tempPath = storage_path( 'updates/extensions/' . $slug );
            if ( File::isDirectory( $tempPath ) ) {
                File::deleteDirectory( $tempPath );
            }
            File::makeDirectory( $tempPath, 0755, true );

            $zipPath = $tempPath . '.zip';
            File::put( $zipPath, $response->body() );
            $this->logUpdateEvent( __( 'Extension downloaded.' ), 'success' );

            $zip = new ZipArchive();
            if ( $zip->open( $zipPath ) === true ) {
                $zip->extractTo( $tempPath );
                $zip->close();
                $this->logUpdateEvent( __( 'Extension extracted.' ), 'success' );
            }
            else {
                $this->logUpdateEvent( __( 'Failed to open extension ZIP file.' ), 'error' );
                throw new Exception( 'Failed to open extension ZIP file.' );
            }
            File::delete( $zipPath );

            // Copy extracted files to destination
            $destPath = ( $type === 'plugin' ) ? public_path( 'plugins/' . $slug ) : public_path( 'themes/' . $slug );
            $this->logUpdateEvent( __( 'Copying files to :path...', [ 'path' => $destPath ] ), 'info' );
            File::copyDirectory( $tempPath, $destPath );
            File::deleteDirectory( $tempPath );
            $this->logUpdateEvent( __( 'Files copied successfully.' ), 'success' );

            // Refresh cache
            $this->logUpdateEvent( __( 'Refreshing system cache...' ), 'info' );
            $artisan = base_path( 'artisan' );
            if ( File::exists( $artisan ) ) {
                $php = $this->getPhpBinary();
                $this->runProcess( [ $php, $artisan, 'config:cache' ], base_path() );
                $this->runProcess( [ $php, $artisan, 'route:cache' ], base_path() );
                $this->runProcess( [ $php, $artisan, 'view:cache' ], base_path() );
            }

            // Refresh update info after successful update
            $this->check( request() );

            $optionName = ( session( 'current_update_process_type' ) === 'verification' ) ? 'valpress_verification_log' : 'valpress_update_process_log';
            $log = get_option( $optionName, [] );
            $startTime = $log[ 0 ][ 'context' ][ 'start_time' ] ?? null;
            $durationText = '';
            if ( $startTime ) {
                $duration = microtime( true ) - $startTime;
                $durationText = ' (' . number_format( $duration, 2 ) . 's)';
            }

            $this->logUpdateEvent( __( ':type :slug updated successfully to version :version:duration', [ 'type' => ucfirst( $type ), 'slug' => $slug, 'version' => $version, 'duration' => $durationText ] ), 'success' );

            return response()->json( [
                'success' => true,
                'message' => __( ':Type :slug updated successfully to version :version.', [
                    'Type' => ucfirst( $type ),
                    'slug' => $slug,
                    'version' => $version,
                ] ),
            ] );
        }
        catch ( Exception $e ) {
            $this->logUpdateEvent( __( 'Extension update failed: :error', [ 'error' => $e->getMessage() ] ), 'error' );
            Log::error( "Extension update failed for {$slug}: " . $e->getMessage() );
            return response()->json( [
                'success' => false,
                'message' => __( 'Update failed: :error', [ 'error' => $e->getMessage() ] ),
            ], 500 );
        }
    }

    protected function verifyUpdate( $version )
    {
        $isolatedDir = storage_path( 'updates/valpress-new' );
        $zipPath = storage_path( 'updates/update.zip' );

        try {
            // 0. Ensure updates directory exists
            if ( !File::isDirectory( storage_path( 'updates' ) ) ) {
                File::makeDirectory( storage_path( 'updates' ), 0755, true );
            }

            // 1. Download the update
            $downloadUrl = session( 'update_download_url' );
            if ( !$downloadUrl ) {
                // Try to get it from options if the session is lost
                $updateInfo = get_option( 'valpress_update_info' );
                $downloadUrl = $updateInfo[ 'latest_info' ][ 'download_url' ] ?? null;
            }

            if ( !$downloadUrl ) {
                throw new Exception( 'Download URL not found. Please check for updates again.' );
            }

            $requestClient = Http::asJson();
            if ( !$this->shouldVerifySsl() || isLocalhost() ) {
                $requestClient = $requestClient->withoutVerifying();
            }

            $response = $requestClient->get( $downloadUrl );
            if ( !$response->successful() ) {
                throw new Exception( 'Failed to download update from ' . $downloadUrl );
            }
            File::put( $zipPath, $response->body() );

            // 2. Extract to the isolated directory
            if ( File::isDirectory( $isolatedDir ) ) {
                File::deleteDirectory( $isolatedDir );
            }
            File::makeDirectory( $isolatedDir, 0755, true );

            if ( !class_exists( 'ZipArchive' ) ) {
                throw new Exception( 'ZipArchive extension is required for updates.' );
            }

            $zip = new ZipArchive();
            if ( $zip->open( $zipPath ) === true ) {
                $zip->extractTo( $isolatedDir );
                $zip->close();
            }
            else {
                throw new Exception( 'Failed to open update ZIP file.' );
            }
            File::delete( $zipPath );

            // Create temporary .env for the isolated directory
            $testDbConfig = $this->getTestDbConfig();
            if ( !$testDbConfig ) {
                throw new Exception( 'Test database is not configured or is invalid (cannot use the production database for verification). Real-life verification requires a dedicated test database.' );
            }

            $isolatedEnv = $isolatedDir . DIRECTORY_SEPARATOR . '.env';
            $isolatedEnvExample = $isolatedDir . DIRECTORY_SEPARATOR . '.env.example';

            if ( File::exists( $isolatedEnvExample ) ) {
                File::copy( $isolatedEnvExample, $isolatedEnv );
            }
            else {
                File::put( $isolatedEnv, "" );
            }

            $envContent = File::get( $isolatedEnv );
            $replacements = [
                'APP_NAME' => 'ValPressVerification',
                'APP_ENV' => 'testing',
                'APP_KEY' => config( 'app.key' ),
                'APP_DEBUG' => 'true',
                'APP_URL' => config( 'app.url' ),
                'DB_CONNECTION' => $testDbConfig[ 'driver' ],
                'DB_HOST' => $testDbConfig[ 'host' ] ?? '127.0.0.1',
                'DB_PORT' => $testDbConfig[ 'port' ] ?? '',
                'DB_DATABASE' => $testDbConfig[ 'database' ],
                'DB_USERNAME' => $testDbConfig[ 'username' ],
                'DB_PASSWORD' => $testDbConfig[ 'password' ],
            ];

            foreach ( $replacements as $key => $value ) {
                if ( preg_match( "/^{$key}=.*/m", $envContent ) ) {
                    $envContent = preg_replace( "/^{$key}=.*/m", "{$key}={$value}", $envContent );
                }
                else {
                    $envContent .= "\n{$key}={$value}";
                }
            }

            File::put( $isolatedEnv, $envContent );
            $this->updatePhpUnitXml( $isolatedDir, $testDbConfig );

            // 4. Run installation and tests in the isolated directory
            $php = $this->getPhpBinary();
            $env = [
                'APP_ENV' => 'testing',
                'DB_CONNECTION' => $testDbConfig[ 'driver' ],
                'DB_HOST' => $testDbConfig[ 'host' ] ?? '127.0.0.1',
                'DB_PORT' => $testDbConfig[ 'port' ] ?? '',
                'DB_DATABASE' => $testDbConfig[ 'database' ],
                'DB_USERNAME' => $testDbConfig[ 'username' ],
                'DB_PASSWORD' => $testDbConfig[ 'password' ],
                'CACHE_STORE' => 'array',
                'SESSION_DRIVER' => 'array',
                'MAIL_MAILER' => 'array',
            ];

            // Run migrations on the test database
            $migrateResult = $this->runProcess( [ $php, 'artisan', 'migrate:fresh', '--force' ], $isolatedDir, $env );
            if ( !$migrateResult[ 'success' ] ) {
                throw new Exception( 'Failed to run migrations on test database: ' . $migrateResult[ 'error' ] );
            }

            // Seed core post types first
            $this->runProcess( [ $php, 'artisan', 'db:seed', '--class=CorePostTypesSeeder', '--force' ], $isolatedDir, $env );

            // Run tests
            $testResult = $this->runProcess( [ $php, 'artisan', 'test' ], $isolatedDir, $env );
            if ( !$testResult[ 'success' ] ) {
                throw new Exception( 'Automated tests failed on the new version. Output: ' . $testResult[ 'output' ] . ' Error: ' . $testResult[ 'error' ] );
            }

            // 5. Compare files
            Log::info( "Verification Step 5: Comparing files with current installation..." );
            $modifiedFiles = $this->getModifiedCoreFiles( $isolatedDir );

            // 6. Cleanup test database
            $this->cleanupTestDatabase();

            return response()->json( [
                'success' => true,
                'message' => __( 'Verification completed successfully. All tests passed on the test database.' ),
                'modified_files' => $modifiedFiles,
                'can_proceed' => true,
            ] );
        }
        catch ( Exception $e ) {
            // Cleanup on failure
            if ( File::exists( $zipPath ) ) {
                File::delete( $zipPath );
            }

            if ( File::isDirectory( $isolatedDir ) ) {
                File::deleteDirectory( $isolatedDir );
            }

            return response()->json( [
                'success' => false,
                'message' => __( 'Verification failed: :error', [ 'error' => $e->getMessage() ] ),
            ], 500 );
        }
    }

    protected function performActualUpdateStep( Request $request )
    {
        $step = $request->get( 'step', 'init' );
        $version = $request->get( 'version' );
        $isolatedDir = storage_path( 'updates/valpress-new' );

        try {
            switch ( $step ) {
                case 'init':
                    $this->logUpdateEvent( __( 'Initializing actual update process for version :version.', [ 'version' => $version ] ), 'info', [ 'step' => 'init' ] );
                    if ( !File::isDirectory( $isolatedDir ) ) {
                        $this->logUpdateEvent( __( 'Isolated update directory missing.' ), 'error', [ 'step' => 'init' ] );
                        throw new Exception( 'Isolated update directory not found. Please run verification first.' );
                    }

                    // 1. Enable maintenance mode
                    Setting::set( 'enable_maintenance_mode', '1' );
                    $this->logUpdateEvent( __( 'Maintenance mode enabled.' ), 'warning', [ 'step' => 'init' ] );

                    return response()->json( [ 'success' => true, 'next_step' => 'copy_files', 'message' => __( 'Maintenance mode enabled. Preparing to copy files...' ) ] );

                case 'copy_files':
                    $this->logUpdateEvent( __( 'Identifying new seeders and copying core files...' ), 'info', [ 'step' => 'copy_files' ] );
                    // 1. Identify new seeders before we copy the new files
                    $newSeeders = [];
                    $isolatedSeedersDir = $isolatedDir . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seeders';
                    $currentSeedersDir = database_path( 'seeders' );

                    if ( File::isDirectory( $isolatedSeedersDir ) ) {
                        $files = File::files( $isolatedSeedersDir );
                        foreach ( $files as $file ) {
                            $filename = $file->getFilename();
                            if ( !File::exists( $currentSeedersDir . DIRECTORY_SEPARATOR . $filename ) ) {
                                $content = File::get( $file->getRealPath() );
                                if ( preg_match( '/class\s+(\w+)/i', $content, $matches ) ) {
                                    $newSeeders[] = $matches[ 1 ];
                                }
                            }
                        }
                    }
                    session( [ 'update_new_seeders' => $newSeeders ] );
                    if ( !empty( $newSeeders ) ) {
                        $this->logUpdateEvent( __( 'Found :count new seeders.', [ 'count' => count( $newSeeders ) ] ), 'info', [ 'step' => 'copy_files', 'seeders' => $newSeeders ] );
                    }

                    // 2. Copy all items that are part of ValPress Core
                    $itemsToCopy = [
                        'app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes', 'tests', 'vendor',
                        'artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json',
                    ];

                    foreach ( $itemsToCopy as $item ) {
                        $src = $isolatedDir . DIRECTORY_SEPARATOR . $item;
                        $dst = base_path( $item );
                        if ( File::isDirectory( $src ) ) {
                            if ( !File::exists( $dst ) ) {
                                File::makeDirectory( $dst, 0755, true );
                            }
                            File::copyDirectory( $src, $dst );
                        }
                        elseif ( File::exists( $src ) ) {
                            File::copy( $src, $dst );
                        }
                    }
                    $this->logUpdateEvent( __( 'Core files copied successfully.' ), 'success', [ 'step' => 'copy_files' ] );
                    return response()->json( [ 'success' => true, 'next_step' => 'migrate', 'message' => __( 'Files copied. Running migrations...' ) ] );

                case 'migrate':
                    $this->logUpdateEvent( __( 'Running migrations on production database...' ), 'info', [ 'step' => 'migrate' ] );
                    $artisan = base_path( 'artisan' );
                    if ( File::exists( $artisan ) ) {
                        $php = $this->getPhpBinary();
                        $this->runProcess( [ $php, $artisan, 'migrate' ], base_path() );
                    }
                    $this->logUpdateEvent( __( 'Migrations complete.' ), 'success', [ 'step' => 'migrate' ] );
                    return response()->json( [ 'success' => true, 'next_step' => 'seed', 'message' => __( 'Migrations complete. Running seeders...' ) ] );

                case 'seed':
                    $newSeeders = session( 'update_new_seeders', [] );
                    $artisan = base_path( 'artisan' );
                    if ( File::exists( $artisan ) && !empty( $newSeeders ) ) {
                        $this->logUpdateEvent( __( 'Running :count new seeders...', [ 'count' => count( $newSeeders ) ] ), 'info', [ 'step' => 'seed' ] );
                        $php = $this->getPhpBinary();
                        foreach ( $newSeeders as $seederClass ) {
                            $this->runProcess( [ $php, $artisan, 'db:seed', '--class=' . $seederClass, '--force' ], base_path() );
                        }
                    }
                    $this->logUpdateEvent( __( 'Seeders complete.' ), 'success', [ 'step' => 'seed' ] );
                    return response()->json( [ 'success' => true, 'next_step' => 'cache', 'message' => __( 'Seeders complete. Refreshing cache...' ) ] );

                case 'cache':
                    $this->logUpdateEvent( __( 'Refreshing system cache...' ), 'info', [ 'step' => 'cache' ] );
                    $artisan = base_path( 'artisan' );
                    if ( File::exists( $artisan ) ) {
                        $php = $this->getPhpBinary();
                        $this->runProcess( [ $php, $artisan, 'config:cache' ], base_path() );
                        $this->runProcess( [ $php, $artisan, 'route:cache' ], base_path() );
                        $this->runProcess( [ $php, $artisan, 'view:cache' ], base_path() );
                    }
                    $this->logUpdateEvent( __( 'Cache refreshed.' ), 'success', [ 'step' => 'cache' ] );
                    return response()->json( [ 'success' => true, 'next_step' => 'finalize', 'message' => __( 'Cache refreshed. Finalizing...' ) ] );

                case 'finalize':
                    $this->logUpdateEvent( __( 'Finalizing update...' ), 'info', [ 'step' => 'finalize' ] );
                    delete_option( 'valpress_update_info' );
                    delete_option( 'valpress_last_verified_update' );
                    session()->forget( 'update_new_seeders' );

                    // 1. Disable maintenance mode
                    Setting::set( 'enable_maintenance_mode', '0' );
                    $this->logUpdateEvent( __( 'Maintenance mode disabled.' ), 'info', [ 'step' => 'finalize' ] );

                    try {
                        File::deleteDirectory( $isolatedDir );
                    }
                    catch ( Exception $e ) {
                        Log::warning( 'Failed to remove isolated directory: ' . $e->getMessage() );
                    }

                    $log = get_option( 'valpress_update_process_log', [] );
                    $startTime = $log[ 0 ][ 'context' ][ 'start_time' ] ?? null;
                    $durationText = '';
                    if ( $startTime ) {
                        $duration = microtime( true ) - $startTime;
                        $durationText = ' (' . number_format( $duration, 2 ) . 's)';
                    }

                    $this->logUpdateEvent( __( 'ValPress has been updated to version :version:duration', [ 'version' => $version, 'duration' => $durationText ] ), 'success', [ 'step' => 'finalize' ] );

                    return response()->json( [
                        'success' => true,
                        'done' => true,
                        'message' => __( 'ValPress has been updated to version :version.', [ 'version' => $version ] ),
                    ] );

                default:
                    throw new Exception( 'Invalid update step: ' . $step );
            }
        }
        catch ( Exception $e ) {
            $this->logUpdateEvent( __( 'Actual update failed: :error', [ 'error' => $e->getMessage() ] ), 'error', [ 'step' => $step ] );
            Log::error( "Update step {$step} failed: " . $e->getMessage() );
            return response()->json( [
                'success' => false,
                'message' => __( 'Update failed at step :step: :error', [ 'step' => $step, 'error' => $e->getMessage() ] ),
            ], 500 );
        }
    }

    protected function performActualUpdate( $version )
    {
        $isolatedDir = storage_path( 'updates/valpress-new' );
        $artisan = base_path( 'artisan' );
        $php = $this->getPhpBinary();

        try {
            // 0. Enable maintenance mode
            Setting::set( 'enable_maintenance_mode', '1' );

            // Copy new files from the isolated directory into the current installation
            if ( !File::isDirectory( $isolatedDir ) ) {
                throw new Exception( 'Isolated update directory not found: ' . $isolatedDir . '. Please run verification first.' );
            }

            // 1. Identify new seeders before we copy the new files
            $newSeeders = [];
            $isolatedSeedersDir = $isolatedDir . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seeders';
            $currentSeedersDir = database_path( 'seeders' );

            if ( File::isDirectory( $isolatedSeedersDir ) ) {
                $files = File::files( $isolatedSeedersDir );
                foreach ( $files as $file ) {
                    $filename = $file->getFilename();
                    if ( !File::exists( $currentSeedersDir . DIRECTORY_SEPARATOR . $filename ) ) {
                        // Extract the class name from the file
                        $content = File::get( $file->getRealPath() );
                        if ( preg_match( '/class\s+(\w+)/i', $content, $matches ) ) {
                            $newSeeders[] = $matches[ 1 ];
                        }
                    }
                }
            }

            // 2. Copy all items that are part of ValPress Core
            $itemsToCopy = [
                'app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes', 'tests', 'vendor',
                'artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json',
            ];

            foreach ( $itemsToCopy as $item ) {
                $src = $isolatedDir . DIRECTORY_SEPARATOR . $item;
                $dst = base_path( $item );
                if ( File::isDirectory( $src ) ) {
                    // Ensure destination directory exists
                    if ( !File::exists( $dst ) ) {
                        File::makeDirectory( $dst, 0755, true );
                    }
                    File::copyDirectory( $src, $dst );
                }
                elseif ( File::exists( $src ) ) {
                    File::copy( $src, $dst );
                }
            }

            // Finalize update: migrations, caches, version bump, seeders
            $artisan = base_path( 'artisan' );
            if ( File::exists( $artisan ) ) {
                $php = $this->getPhpBinary();

                // 3. Run migrations
                $this->runProcess( [ $php, $artisan, 'migrate' ], base_path() );

                // 4. Cache/clear
                $this->runProcess( [ $php, $artisan, 'config:cache' ], base_path() );
                $this->runProcess( [ $php, $artisan, 'route:cache' ], base_path() );
                $this->runProcess( [ $php, $artisan, 'view:cache' ], base_path() );

                // 5. Run new seeders
                foreach ( $newSeeders as $seederClass ) {
                    $this->runProcess( [ $php, $artisan, 'db:seed', '--class=' . $seederClass, '--force' ], base_path() );
                }
            }

            delete_option( 'valpress_update_info' );

            // Cleanup isolated directory
            try {
                File::deleteDirectory( $isolatedDir );
            }
            catch ( Exception $e ) {
                Log::warning( 'Failed to remove isolated directory: ' . $e->getMessage() );
            }

            return response()->json( [
                'success' => true,
                'message' => __( 'ValPress has been updated to version :version.', [ 'version' => $version ] ),
            ] );
        }
        catch ( Exception $e ) {
            Log::error( 'Actual update failed: ' . $e->getMessage() );
            return response()->json( [
                'success' => false,
                'message' => __( 'Update failed: :error. Please restore from the latest backup if needed.', [ 'error' => $e->getMessage() ] ),
            ], 500 );
        }
        finally {
            // 6. Disable maintenance mode
            Setting::set( 'enable_maintenance_mode', '0' );
        }
    }

    protected function updatePhpUnitXml( string $basePath, array $testDbConfig )
    {
        $path = $basePath . DIRECTORY_SEPARATOR . 'phpunit.xml';
        if ( !File::exists( $path ) ) {
            return;
        }

        $content = File::get( $path );

        $replacements = [
            'DB_CONNECTION' => $testDbConfig[ 'driver' ],
            'DB_HOST' => $testDbConfig[ 'host' ] ?? '127.0.0.1',
            'DB_PORT' => $testDbConfig[ 'port' ] ?? ( $testDbConfig[ 'driver' ] === 'mysql' ? '3306' : '5432' ),
            'DB_DATABASE' => $testDbConfig[ 'database' ],
            'DB_USERNAME' => $testDbConfig[ 'username' ],
            'DB_PASSWORD' => $testDbConfig[ 'password' ],
            'DB_CHARSET' => ( $testDbConfig[ 'driver' ] === 'mysql' ) ? 'utf8mb4' : 'utf8',
            'DB_COLLATION' => ( $testDbConfig[ 'driver' ] === 'mysql' ) ? 'utf8mb4_unicode_ci' : 'utf8_unicode_ci',
        ];

        foreach ( $replacements as $envName => $value ) {
            $value = (string)$value; // Ensure it's a string
            $value = htmlspecialchars( $value, ENT_QUOTES );

            // 1. Try to match commented out first: <!-- <env name="ENV_NAME" value="..."/> -->
            $commentedPattern = '/<!--\s*(<env\s+name="' . preg_quote( $envName, '/' ) . '"\s+value="[^"]*"\s*\/>)\s*-->/i';
            if ( preg_match( $commentedPattern, $content ) ) {
                $replacement = '<env name="' . $envName . '" value="' . $value . '"/>';
                $content = preg_replace( $commentedPattern, $replacement, $content );
                continue;
            }

            // 2. Match active one: <env name="ENV_NAME" value="..."/>
            $pattern = '/<env\s+name="' . preg_quote( $envName, '/' ) . '"\s+value="[^"]*"\s*\/>/i';
            if ( preg_match( $pattern, $content ) ) {
                $replacement = '<env name="' . $envName . '" value="' . $value . '"/>';
                $content = preg_replace( $pattern, $replacement, $content );
            }
        }

        File::put( $path, $content );
    }

    protected function cleanupTestDatabase(): void
    {
        $testDbConfig = $this->getTestDbConfig();
        if ( !$testDbConfig ) {
            return;
        }

        try {
            $isolatedDir = storage_path( 'updates/valpress-new' );
            if ( !File::isDirectory( $isolatedDir ) ) {
                return;
            }

            $php = $this->getPhpBinary();
            $env = [
                'APP_ENV' => 'testing',
                'DB_CONNECTION' => $testDbConfig[ 'driver' ],
                'DB_HOST' => $testDbConfig[ 'host' ] ?? '127.0.0.1',
                'DB_PORT' => $testDbConfig[ 'port' ] ?? '',
                'DB_DATABASE' => $testDbConfig[ 'database' ],
                'DB_USERNAME' => $testDbConfig[ 'username' ],
                'DB_PASSWORD' => $testDbConfig[ 'password' ],
                'CACHE_STORE' => 'array',
                'SESSION_DRIVER' => 'array',
            ];

            // Use migrate:fresh to drop all tables.
            // We run it with a command that doesn't actually need to do anything else.
            // Since we're in the isolated directory of the new version, this is safe.
            $this->runProcess( [ $php, 'artisan', 'db:wipe', '--force' ], $isolatedDir, $env );
        }
        catch ( Exception $e ) {
            Log::warning( "Failed to cleanup test database: " . $e->getMessage() );
        }
    }

    protected function getModifiedCoreFiles( ?string $isolatedDir = null ): array
    {
        if ( !$isolatedDir || !File::isDirectory( $isolatedDir ) ) {
            return [];
        }

        $modifiedFiles = [];
        $itemsToCheck = [ 'app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes' ];

        foreach ( $itemsToCheck as $item ) {
            $currentPath = base_path( $item );
            $newPath = $isolatedDir . DIRECTORY_SEPARATOR . $item;

            if ( !File::exists( $currentPath ) || !File::exists( $newPath ) ) {
                continue;
            }

            if ( File::isDirectory( $currentPath ) ) {
                $modifiedFiles = array_merge( $modifiedFiles, $this->compareDirectories( $currentPath, $newPath, $item ) );
            }
            else {
                if ( md5_file( $currentPath ) !== md5_file( $newPath ) ) {
                    $modifiedFiles[] = $item;
                }
            }
        }

        return $modifiedFiles;
    }

    protected function compareDirectories( string $currentDir, string $newDir, string $relativePath ): array
    {
        $modifiedFiles = [];
        $files = File::allFiles( $newDir );

        foreach ( $files as $file ) {
            $subPath = $file->getRelativePathname();
            $currentFile = $currentDir . DIRECTORY_SEPARATOR . $subPath;
            $newFile = $file->getRealPath();

            $displayPath = $relativePath . DIRECTORY_SEPARATOR . $subPath;

            if ( File::exists( $currentFile ) ) {
                if ( md5_file( $currentFile ) !== md5_file( $newFile ) ) {
                    $modifiedFiles[] = $displayPath;
                }
            }
            else {
                // If it's a new file that should be part of the core, we count it as "modified" (or added)
                // In the context of "modifications detected", it's relevant.
                $modifiedFiles[] = $displayPath;
            }
        }

        return $modifiedFiles;
    }

    protected function runProcess( array $cmd, ?string $cwd = null, array $env = [] ): array
    {
        try {
            // On Windows, Symfony Process might try to write to C:\Windows if temp vars are not set properly
            // We ensure TMP and TEMP are set to a writable directory.
            if ( PHP_OS_FAMILY === 'Windows' ) {
                $tempDir = sys_get_temp_dir();
                $env[ 'TMP' ] = $tempDir;
                $env[ 'TEMP' ] = $tempDir;
            }

            $process = new Process( $cmd, $cwd, $env, null, 300 );
            $process->run();
            return [
                'success' => $process->isSuccessful(),
                'output' => $process->getOutput(),
                'error' => $process->getErrorOutput(),
                'exit_code' => $process->getExitCode(),
            ];
        }
        catch ( Exception $e ) {
            return [ 'success' => false, 'output' => '', 'error' => $e->getMessage(), 'exit_code' => -1 ];
        }
    }
}
