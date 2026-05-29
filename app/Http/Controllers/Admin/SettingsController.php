<?php

namespace App\Http\Controllers\Admin;

use App\Core\PostType;
use App\Core\ScriptManager;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function testDbConnection( Request $request )
    {
        $data = $request->validate( [
            'test_db_connection' => 'required|string',
            'test_db_host' => 'required|string',
            'test_db_port' => 'nullable|string',
            'test_db_database' => 'required|string',
            'test_db_username' => 'required|string',
            'test_db_password' => 'nullable|string',
        ] );

        $config = [
            'driver' => $data[ 'test_db_connection' ],
            'host' => $data[ 'test_db_host' ],
            'port' => $data[ 'test_db_port' ] ?? ( $data[ 'test_db_connection' ] === 'mysql' ? '3306' : '5432' ),
            'database' => $data[ 'test_db_database' ],
            'username' => $data[ 'test_db_username' ],
            'password' => $data[ 'test_db_password' ] ?? '',
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
        ];

        if ( $data[ 'test_db_connection' ] === 'mysql' ) {
            $config[ 'charset' ] = 'utf8mb4';
            $config[ 'collation' ] = 'utf8mb4_unicode_ci';
        }

        // Security check: ensure a test database is different from the current database
        $currentConn = config( 'database.default' );
        $currentDb = config( "database.connections.{$currentConn}.database" );
        $currentHost = config( "database.connections.{$currentConn}.host" );

        $isSameHost = ( $config[ 'host' ] === $currentHost ) ||
            ( ( $config[ 'host' ] === '127.0.0.1' || $config[ 'host' ] === 'localhost' ) &&
                ( $currentHost === '127.0.0.1' || $currentHost === 'localhost' ) );

        // For SQLite, the database is a path. We should try to normalize it if possible, but at least direct match.
        if ( $config[ 'database' ] === $currentDb && ( $isSameHost || $config[ 'driver' ] === 'sqlite' ) ) {
            return response()->json( [
                'success' => false,
                'message' => __( 'Security Error: You cannot use the production database as your test database. Please specify a different database.' ),
            ] );
        }

        // Create a temporary connection
        Config::set( 'database.connections.temp_test_connection', $config );

        try {
            DB::connection( 'temp_test_connection' )->getPdo();
            return response()->json( [
                'success' => true,
                'message' => __( 'Connection successful!' ),
            ] );
        }
        catch ( Exception $e ) {
            return response()->json( [
                'success' => false,
                'message' => __( 'Connection failed: ' ) . $e->getMessage(),
            ] );
        }
    }

    public function index( $tab = 'general' )
    {
        if ( $tab === 'general' ) {
            ScriptManager::enqueueScript( 'general-settings', asset( 'admin-resources/settings/general-settings.js' ), [ 'jquery' ] );
        }
        elseif ( $tab === 'test-database' ) {
            ScriptManager::enqueueScript( 'test-db-settings', asset( 'admin-resources/settings/test-db-settings.js' ), [ 'jquery' ] );
        }

        $settings = Setting::all()->pluck( 'setting_value', 'setting_key' )->toArray();
        $post_types = PostType::all();

        // Default settings if not set in DB
        $defaults = [
            'site_title' => config( 'app.name', 'ValPress' ),
            'site_description' => 'ValPress CMS — The next generation of content management. Fast, simple, and powerful',
            'admin_email' => 'admin@example.com',
            'registration_enabled' => '0',
            'default_role' => 'subscriber',
            'posts_per_page' => '10',
            'max_reply_depth' => '5',
            'site_language' => get_option( 'site_language', config( 'app.locale', 'en' ) ),
            'filesystem_disk' => 'public',
            'enable_maintenance_mode' => '0',
            'force_https' => '0',
            'limit_login_attempts' => '5',
            'login_notification_admin' => '0',
            'heartbeat_logout_time' => '30',
            'maintenance_title' => __( 'Under Maintenance' ),
            'maintenance_content' => __( 'We are currently performing maintenance. Please check back later.' ),
        ];

        $settings = array_merge( $defaults, $settings );

        return view( 'admin.settings', compact( 'settings', 'tab', 'post_types' ) );
    }

    public function update( Request $request, $tab = 'general' )
    {
        $data = $request->except( '_token' );

        // Handle export - move this BEFORE validation
        if ( isset( $data[ 'export_settings' ] ) ) {
            $settings = Setting::all()->pluck( 'setting_value', 'setting_key' )->toArray();

            // Cast numeric settings to integers for better JSON representation
            $numeric_settings = [ 'registration_enabled', 'posts_per_page', 'menu_order' ];
            foreach ( $settings as $key => &$value ) {
                if ( in_array( $key, $numeric_settings ) || is_numeric( $value ) && (string)(int)$value === $value ) {
                    $value = (int)$value;
                }
            }
            unset( $value );

            $json = json_encode( $settings, JSON_PRETTY_PRINT );
            return response( $json )
                ->header( 'Content-Type', 'application/json' )
                ->header( 'Content-Disposition', 'attachment; filename=settings_export.json' );
        }

        // Handle import
        if ( $request->hasFile( 'import_file' ) ) {
            $file = $request->file( 'import_file' );
            try {
                $importData = json_decode( file_get_contents( $file->getRealPath() ), true );
                if ( is_array( $importData ) ) {
                    foreach ( $importData as $key => $value ) {
                        Setting::set( $key, $value );
                    }
                    return redirect()->back()->with( 'success', __( 'Settings imported successfully.' ) );
                }
            }
            catch ( Exception $e ) {
                return redirect()->back()->with( 'error', __( 'Invalid import file: ' ) . $e->getMessage() );
            }
            return redirect()->back()->with( 'error', __( 'Invalid import file.' ) );
        }

        if ( $tab == 'general' ) {
            $request->validate( [
                'admin_email' => 'required|email',
                'site_title' => 'required|string|max:255',
                'date_format' => 'required|string',
                'time_format' => 'required|string',
                'favicon_file' => 'nullable|file|mimes:ico,png,svg|max:2048',
            ] );

            if ( $request->hasFile( 'favicon_file' ) ) {
                $file = $request->file( 'favicon_file' );
                $extension = $file->getClientOriginalExtension();
                $filename = 'favicon.' . $extension;

                // Move to the public directory
                $file->move( public_path(), $filename );

                // Also, save the filename in settings for reference
                Setting::set( 'favicon', $filename );
            }
        }

        // Ensure checkboxes are set to 0 if unchecked
        $checkboxes = [ 'registration_enabled', 'require_email_confirmation', 'anyone_can_comment', 'enable_maintenance_mode' ];
        foreach ( $checkboxes as $checkbox ) {
            if ( !isset( $data[ $checkbox ] ) ) {
                $data[ $checkbox ] = '0';
            }
        }

        foreach ( $data as $key => $value ) {
            // Skip radio buttons and other helper fields
            if ( str_ends_with( $key, '_radio' ) || str_ends_with( $key, '_custom' ) ) {
                continue;
            }
            if ( $key === 'site_language' ) {
                update_option( $key, $value );
                // Force update session and cookie to reflect the new site language immediately
                session()->put( 'locale', $value );
                cookie()->queue( cookie()->forever( 'valpress_locale', $value ) );
                continue;
            }

            Setting::set( $key, $value );
        }

        if ( $tab === 'test-database' ) {
            // Security check: ensure the test database is different from the current database
            $currentConn = config( 'database.default' );
            $currentDb = config( "database.connections.{$currentConn}.database" );
            $currentHost = config( "database.connections.{$currentConn}.host" );

            $testDb = $data[ 'test_db_database' ] ?? '';
            $testHost = $data[ 'test_db_host' ] ?? '';
            $testDriver = $data[ 'test_db_connection' ] ?? '';

            $isSameHost = ( $testHost === $currentHost ) ||
                ( ( $testHost === '127.0.0.1' || $testHost === 'localhost' ) &&
                    ( $currentHost === '127.0.0.1' || $currentHost === 'localhost' ) );

            if ( $testDb === $currentDb && ( $isSameHost || $testDriver === 'sqlite' ) ) {
                return redirect()->back()->with( 'error', __( 'Security Error: You cannot use the production database as your test database. Please specify a different database.' ) );
            }

            $this->updatePhpUnitXml( $data );
        }

        return redirect()->back()->with( 'success', __( 'Settings updated successfully.' ) );
    }

    protected function updatePhpUnitXml( array $data )
    {
        $path = base_path( 'phpunit.xml' );
        if ( !file_exists( $path ) ) {
            return;
        }

        $content = file_get_contents( $path );

        $replacements = [
            'DB_CONNECTION' => $data[ 'test_db_connection' ] ?? 'mysql',
            'DB_HOST' => $data[ 'test_db_host' ] ?? '127.0.0.1',
            'DB_PORT' => $data[ 'test_db_port' ] ?? ( ( $data[ 'test_db_connection' ] ?? 'mysql' ) === 'mysql' ? '3306' : '5432' ),
            'DB_DATABASE' => $data[ 'test_db_database' ] ?? '',
            'DB_USERNAME' => $data[ 'test_db_username' ] ?? '',
            'DB_PASSWORD' => $data[ 'test_db_password' ] ?? '',
            'DB_CHARSET' => ( ( $data[ 'test_db_connection' ] ?? 'mysql' ) === 'mysql' ) ? 'utf8mb4' : 'utf8',
            'DB_COLLATION' => ( ( $data[ 'test_db_connection' ] ?? 'mysql' ) === 'mysql' ) ? 'utf8mb4_unicode_ci' : 'utf8_unicode_ci',
        ];

        foreach ( $replacements as $envName => $value ) {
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

        file_put_contents( $path, $content );
    }

    public function previewFormat( Request $request )
    {
        $format = $request->get( 'format' );

        try {
            return response()->json( [
                'preview' => date( $format ),
            ] );
        }
        catch ( Exception $e ) {
            return response()->json( [
                'preview' => __( 'Invalid format' ),
            ] );
        }
    }
}
