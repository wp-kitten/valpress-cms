<?php

namespace App\Core;

use App\Models\Category;
use App\Models\Permission;
use App\Models\PostType as PostTypeModel;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class ValPress
{
    public const VERSION = '0.3';
    public const TYPE_PLUGIN = 'plugin';
    public const TYPE_THEME = 'theme';

    /**
     * Check if a version is compatible with the current CMS version.
     *
     * @param string $compatMin Minimum compatible version from plugin/theme.
     * @return bool
     */
    public static function isCompatible( string $compatMin ): bool
    {
        $cmsMajor = (int)explode( '.', static::VERSION )[ 0 ];
        $compatMajor = (int)explode( '.', $compatMin )[ 0 ];

        // A plugin or theme is compatible if its compat_min value is:
        // 1. Not greater than 1 major release ahead of the CMS major version.
        // 2. Not more than 2 major releases behind the CMS major version.
        return $compatMajor <= ( $cmsMajor + 1 ) && $compatMajor >= ( $cmsMajor - 2 );
    }

    /**
     * Register a routes file.
     *
     * @param string $path Absolute path to the routes file.
     * @param array $options Route group options (middleware, prefix, etc.).
     */
    public static function registerRoutes( string $path, array $options = [] ): void
    {
        if ( File::exists( $path ) ) {
            Route::group( $options, function () use ( $path ) {
                require $path;
            } );
        }
    }

    /**
     * Register a directory for views.
     *
     * @param string $path Absolute path to the views directory.
     * @param string|null $namespace Optional namespace for the views.
     */
    public static function registerViews( string $path, ?string $namespace = null ): void
    {
        if ( is_dir( $path ) ) {
            if ( $namespace ) {
                View::addNamespace( $namespace, $path );
            }
            else {
                View::addLocation( $path );
            }
        }
    }

    /**
     * Register a directory for translations.
     *
     * @param string $path Absolute path to the translations directory.
     * @param string $namespace Namespace for the translations.
     */
    public static function registerTranslations( string $path, string $namespace ): void
    {
        if ( is_dir( $path ) ) {
            app( 'translator' )->addNamespace( $namespace, $path );
        }
    }

    /**
     * Register a directory for migrations.
     *
     * @param string $path Absolute path to the migrations directory.
     */
    public static function registerMigrations( string $path ): void
    {
        if ( is_dir( $path ) ) {
            app( 'migrator' )->path( $path );
        }
    }

    /**
     * Register a directory for assets.
     *
     * @param string $path Absolute path to the assets directory.
     * @param string $namespace Namespace for the assets.
     */
    public static function registerAssets( string $path, string $namespace ): void
    {
        // This is a placeholder for asset management if needed.
        // Usually assets are just in the public folder.
    }

    /**
     * Register a seeder.
     *
     * @param string $class Full class name of the seeder.
     */
    public static function registerSeeder( string $class ): void
    {
        // This can be used to collect seeders to be run during installation/update.
        add_filter( 'valpress_registered_seeders', function ( $seeders ) use ( $class ) {
            $seeders[] = $class;
            return $seeders;
        } );
    }

    /**
     * Register a directory for controllers.
     *
     * @param string $path Absolute path to the controllers directory.
     */
    public static function registerControllers( string $path ): void
    {
        static::loadClasses( $path );
    }

    /**
     * Register a directory for models.
     *
     * @param string $path Absolute path to the models directory.
     */
    public static function registerModels( string $path ): void
    {
        static::loadClasses( $path );
    }

    /**
     * Register a directory for middleware.
     *
     * @param string $path Absolute path to the middleware directory.
     */
    public static function registerMiddleware( string $path ): void
    {
        static::loadClasses( $path );
    }

    /**
     * Register a directory for seeders.
     *
     * @param string $path Absolute path to the seeders directory.
     */
    public static function registerSeeders( string $path ): void
    {
        static::loadClasses( $path );
    }

    /**
     * Register a directory for services.
     * @param string $path
     * @return void
     */
    public static function registerServices( string $path ): void
    {
        static::loadClasses( $path );
    }

    /**
     * Get the marketplace instance.
     * @return ValPressApi
     */
    public function marketplace(): ValPressApi
    {
        return new ValPressApi();
    }

    /**
     * Get the ValPress API URL.
     * @return string
     */
    public function apiUrl(): string
    {
        return rtrim( config( 'valpress.api_url', 'https://api.valpress.net' ), '/' );
    }

    /**
     * Get the ValPress ValPressApi URL.
     * @return string
     */
    public function marketUrl(): string
    {
        return rtrim( config( 'valpress.market_url', 'https://market.valpress.net' ), '/' );
    }

    /**
     * Get the ValPress main site URL.
     * @return string
     */
    public function siteUrl(): string
    {
        return rtrim( config( 'valpress.site_url', 'https://valpress.net' ), '/' );
    }

    /**
     * Get the ValPress services URL.
     * @return string
     */
    public function servicesUrl(): string
    {
        return rtrim( config( 'valpress.services_url', 'https://services.valpress.net/api' ), '/' );
    }

    /**
     * Check if the test database is configured.
     * @return bool
     */
    public function isTestDbConfigured(): bool
    {
        $connection = get_setting( 'test_db_connection' );
        if ( !$connection ) {
            return false;
        }

        // Replicate logic from UpdateController to ensure it's not the production DB
        $config = [
            'host' => get_setting( 'test_db_host', '127.0.0.1' ),
            'database' => get_setting( 'test_db_database' ),
            'driver' => $connection,
        ];

        $currentConn = config( 'database.default' );
        $currentDb = config( "database.connections.{$currentConn}.database" );
        $currentHost = config( "database.connections.{$currentConn}.host" );

        $isSameHost = ( $config[ 'host' ] === $currentHost ) ||
            ( ( $config[ 'host' ] === '127.0.0.1' || $config[ 'host' ] === 'localhost' ) &&
                ( $currentHost === '127.0.0.1' || $currentHost === 'localhost' ) );

        if ( $config[ 'database' ] === $currentDb && ( $isSameHost || $config[ 'driver' ] === 'sqlite' ) ) {
            return false;
        }

        return true;
    }

    /**
     * Internal helper to load classes from a directory.
     */
    protected static function loadClasses( string $path ): void
    {
        if ( is_dir( $path ) ) {
            $files = File::allFiles( $path );
            foreach ( $files as $file ) {
                if ( $file->getExtension() === 'php' ) {
                    require_once $file->getRealPath();
                }
            }
        }
    }

    /**
     * Register a generic directory for classes.
     *
     * @param string $path Absolute path to the directory.
     */
    public static function registerClasses( string $path ): void
    {
        static::loadClasses( $path );
    }

    /*
     * Installer / Updater helper functions
     *
     * These functions are used by the installer and updater to determine
     * if the app has already been installed so the Updater will not create the default
     * content types, roles, users, etc
     * ==============================
     */
    public static function appHasRoles(): bool
    {
        if ( Schema::hasTable( 'roles' ) ) {
            return ( Role::query()->count() > 0 );
        }
        return false;
    }

    public static function appHasUsers(): bool
    {
        if ( Schema::hasTable( 'users' ) ) {
            return ( User::query()->count() > 0 );
        }
        return false;
    }

    public static function appHasPostTypes(): bool
    {
        if ( Schema::hasTable( 'post_types' ) ) {
            return ( PostTypeModel::query()->count() > 0 );
        }
        return false;
    }

    public static function appHasPermissions(): bool
    {
        if ( Schema::hasTable( 'permissions' ) ) {
            return ( Permission::query()->count() > 0 );
        }
        return false;
    }

    public static function appHasCategories(): bool
    {
        if ( Schema::hasTable( 'categories' ) ) {
            return ( Category::query()->count() > 0 );
        }
        return false;
    }

    public static function appHasSettings(): bool
    {
        if ( Schema::hasTable( 'settings' ) ) {
            return ( Setting::query()->count() > 0 );
        }
        return false;
    }
}
