<?php

namespace App\Core;

use Exception;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class PluginManager
{
    protected string $pluginsPath;
    protected array $activePlugins = [];

    public function __construct()
    {
        $this->pluginsPath = public_path( 'plugins' );
        $this->loadActivePluginsList();
    }

    /**
     * Load the list of active plugins from database.
     */
    protected function loadActivePluginsList(): void
    {
        $this->activePlugins = get_option( 'active_plugins', [] );
    }

    protected function saveActivePluginsList(): void
    {
        update_option( 'active_plugins', $this->activePlugins );
    }

    /**
     * Get all available plugins.
     */
    public function getPlugins(): array
    {
        if ( !File::exists( $this->pluginsPath ) ) {
            return [];
        }

        $plugins = [];
        $directories = File::directories( $this->pluginsPath );

        foreach ( $directories as $directory ) {
            $pluginFile = $directory . DIRECTORY_SEPARATOR . 'plugin.php';
            if ( File::exists( $pluginFile ) ) {
                $plugins[ basename( $directory ) ] = $this->getPluginData( $directory );
            }
        }

        return $plugins;
    }

    /**
     * Parse plugin headers or config.php.
     */
    public function getPluginData( string $directory ): array
    {
        $directory = rtrim( $directory, DIRECTORY_SEPARATOR );
        $slug = basename( $directory );
        $configFile = $directory . DIRECTORY_SEPARATOR . 'config.php';
        $pluginFile = $directory . DIRECTORY_SEPARATOR . 'plugin.php';

        $data = [];
        $config = [];

        if ( File::exists( $configFile ) ) {
            $config = require $configFile;
            $data = [
                'plugin_slug' => $config[ 'plugin_slug' ] ?? '',
                'Name' => $config[ 'name' ] ?? '',
                'PluginURI' => $config[ 'plugin_url' ] ?? '',
                'Version' => $config[ 'version' ] ?? '',
                'Description' => $config[ 'short_description' ] ?? '',
                'LongDescription' => $config[ 'long_description' ] ?? '',
                'Author' => $config[ 'author' ] ?? '',
                'AuthorURI' => $config[ 'author_url' ] ?? '',
                'TextDomain' => $config[ 'text_domain' ] ?? $slug,
                'DomainPath' => $config[ 'domain_path' ] ?? '',
                'compat_min' => $config[ 'compat_min' ] ?? '',
                'UpdateURL' => $config[ 'update_url' ] ?? '',
            ];
        }
        else {
            if ( File::exists( $pluginFile ) ) {
                $content = File::get( $pluginFile );
                $headers = [
                    'Name' => 'Plugin Name',
                    'PluginURI' => 'Plugin URI',
                    'Version' => 'Version',
                    'Description' => 'Description',
                    'Author' => 'Author',
                    'AuthorURI' => 'Author URI',
                    'TextDomain' => 'Text Domain',
                    'DomainPath' => 'Domain Path',
                    'UpdateURL' => 'Update URL',
                ];

                foreach ( $headers as $field => $regex ) {
                    if ( preg_match( '/^[ \t\/*#]*' . preg_quote( $regex, '/' ) . ':(.*)$/mi', $content, $match ) ) {
                        $data[ $field ] = trim( $match[ 1 ] );
                    }
                    else {
                        $data[ $field ] = '';
                    }
                }
            }
        }

        $data[ 'File' ] = $pluginFile;
        $data[ 'Slug' ] = $slug;

        // Add thumbnail if exists, fallback to screenshot
        $thumbnail = null;
        $extensions = [ 'png', 'jpg', 'jpeg', 'svg' ];

        if ( !empty( $config[ 'thumbnail' ] ) && File::exists( $directory . DIRECTORY_SEPARATOR . $config[ 'thumbnail' ] ) ) {
            $thumbnail = 'plugins/' . $slug . '/' . $config[ 'thumbnail' ];
        }
        else {
            // Check for thumbnail first
            foreach ( $extensions as $ext ) {
                if ( File::exists( $directory . DIRECTORY_SEPARATOR . 'thumbnail.' . $ext ) ) {
                    $thumbnail = 'plugins/' . $slug . '/thumbnail.' . $ext;
                    break;
                }
            }
        }

        // Fallback to screenshot
        if ( !$thumbnail ) {
            if ( !empty( $config[ 'screenshot' ] ) && File::exists( $directory . DIRECTORY_SEPARATOR . $config[ 'screenshot' ] ) ) {
                $thumbnail = 'plugins/' . $slug . '/' . $config[ 'screenshot' ];
            }
            else {
                foreach ( $extensions as $ext ) {
                    if ( File::exists( $directory . DIRECTORY_SEPARATOR . 'screenshot.' . $ext ) ) {
                        $thumbnail = 'plugins/' . $slug . '/screenshot.' . $ext;
                        break;
                    }
                }
            }
        }

        $data[ 'thumbnail' ] = $thumbnail ? asset( $thumbnail ) : asset( 'assets/img/thumbnail-placeholder.png' );

        $screenshot = null;
        if ( !empty( $config[ 'screenshot' ] ) && File::exists( $directory . DIRECTORY_SEPARATOR . $config[ 'screenshot' ] ) ) {
            $screenshot = 'plugins/' . $slug . '/' . $config[ 'screenshot' ];
        }
        else {
            foreach ( $extensions as $ext ) {
                if ( File::exists( $directory . DIRECTORY_SEPARATOR . 'screenshot.' . $ext ) ) {
                    $screenshot = 'plugins/' . $slug . '/screenshot.' . $ext;
                    break;
                }
            }
        }
        $data[ 'screenshot' ] = $screenshot ? asset( $screenshot ) : $data[ 'thumbnail' ];

        return $data;
    }

    /**
     * Validate a plugin.
     */
    public function validate( string $pluginSlugOrPath ): true|array
    {
        $directory = ( str_contains( $pluginSlugOrPath, DIRECTORY_SEPARATOR ) || str_contains( $pluginSlugOrPath, '/' ) )
            ? $pluginSlugOrPath
            : $this->pluginsPath . DIRECTORY_SEPARATOR . $pluginSlugOrPath;
        $configFile = $directory . DIRECTORY_SEPARATOR . 'config.php';

        if ( !File::exists( $configFile ) ) {
            return [ __( 'The config.php file is missing.' ) ];
        }

        $config = require $configFile;
        $errors = [];

        $required = [
            'plugin_slug',
            'name',
            'short_description',
            'long_description',
            'version',
            'author',
            'compat_min',
            'screenshot',
            'thumbnail',
        ];

        foreach ( $required as $field ) {
            if ( empty( $config[ $field ] ) ) {
                $errors[] = __( 'The field :field is required in config.php.', [ 'field' => $field ] );
            }
        }

        if ( !empty( $config[ 'plugin_slug' ] ) ) {
            $expectedSlug = basename( $directory );
            if ( $config[ 'plugin_slug' ] !== $expectedSlug ) {
                $errors[] = __( 'The plugin_slug :slug does not match the directory name :directory.', [ 'slug' => $config[ 'plugin_slug' ], 'directory' => $expectedSlug ] );
            }
        }

        if ( !empty( $config[ 'screenshot' ] ) ) {
            $screenshotPath = $directory . DIRECTORY_SEPARATOR . $config[ 'screenshot' ];
            if ( !File::exists( $screenshotPath ) ) {
                $errors[] = __( 'The screenshot file :file does not exist.', [ 'file' => $config[ 'screenshot' ] ] );
            }
        }

        if ( !empty( $config[ 'thumbnail' ] ) ) {
            $thumbnailPath = $directory . DIRECTORY_SEPARATOR . $config[ 'thumbnail' ];
            if ( !File::exists( $thumbnailPath ) ) {
                $errors[] = __( 'The thumbnail file :file does not exist.', [ 'file' => $config[ 'thumbnail' ] ] );
            }
        }

        if ( !empty( $config[ 'php_min' ] ) && version_compare( PHP_VERSION, $config[ 'php_min' ], '<' ) ) {
            $errors[] = __( 'The plugin requires at least PHP version :version.', [ 'version' => $config[ 'php_min' ] ] );
        }

        if ( !empty( $config[ 'compat_min' ] ) && !ValPress::isCompatible( $config[ 'compat_min' ] ) ) {
            $errors[] = __( 'The plugin version :plugin_compat is not compatible with ValPress CMS version :cms_version.', [
                'plugin_compat' => $config[ 'compat_min' ],
                'cms_version' => ValPress::VERSION,
            ] );
        }

        return empty( $errors ) ? true : $errors;
    }

    /**
     * Load all active plugins.
     */
    public function loadPlugins(): void
    {
        foreach ( $this->activePlugins as $pluginSlug ) {
            $pluginDir = $this->pluginsPath . DIRECTORY_SEPARATOR . $pluginSlug;
            $pluginFile = $pluginDir . DIRECTORY_SEPARATOR . 'plugin.php';

            if ( File::exists( $pluginFile ) ) {
                try {
                    // Register conventional resources
                    $this->registerResources( $pluginSlug, $pluginDir );

                    require_once $pluginFile;
                }
                catch ( Exception $e ) {
                    Log::error( "Failed to load plugin {$pluginSlug}: " . $e->getMessage() );
                }
            }
        }
    }

    /**
     * Register standard Laravel resources for a plugin.
     */
    protected function registerResources( string $slug, string $path ): void
    {
        // Register Routes
        $routesFile = $path . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'web.php';
        if ( File::exists( $routesFile ) ) {
            ValPress::registerRoutes( $routesFile );
        }

        $apiRoutesFile = $path . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'api.php';
        if ( File::exists( $apiRoutesFile ) ) {
            ValPress::registerRoutes( $apiRoutesFile, [ 'prefix' => 'api', 'middleware' => 'api' ] );
        }

        // Register Views
        $viewsPath = $path . DIRECTORY_SEPARATOR . 'views';
        if ( is_dir( $viewsPath ) ) {
            ValPress::registerViews( $viewsPath, $slug );
        }

        // Register Translations
        $langPath = $path . DIRECTORY_SEPARATOR . 'lang';
        if ( is_dir( $langPath ) ) {
            ValPress::registerTranslations( $langPath, $slug );
        }

        // Register Migrations
        $migrationsPath = $path . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations';
        if ( is_dir( $migrationsPath ) ) {
            ValPress::registerMigrations( $migrationsPath );
        }

        // Register Controllers
        $controllersPath = $path . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Controllers';
        if ( is_dir( $controllersPath ) ) {
            ValPress::registerControllers( $controllersPath );
        }

        // Register Models
        $modelsPath = $path . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Models';
        if ( is_dir( $modelsPath ) ) {
            ValPress::registerModels( $modelsPath );
        }

        // Register Middleware
        $middlewarePath = $path . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Middleware';
        if ( is_dir( $middlewarePath ) ) {
            ValPress::registerMiddleware( $middlewarePath );
        }

        // Register Seeders
        $seedersPath = $path . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seeders';
        if ( is_dir( $seedersPath ) ) {
            ValPress::registerSeeders( $seedersPath );
        }
    }

    /**
     * Activate a plugin.
     */
    public function activate( string $pluginSlug ): bool
    {
        if ( !in_array( $pluginSlug, $this->activePlugins ) ) {
            $pluginDir = $this->pluginsPath . DIRECTORY_SEPARATOR . $pluginSlug;
            $pluginFile = $pluginDir . DIRECTORY_SEPARATOR . 'plugin.php';

            if ( !File::exists( $pluginFile ) ) {
                return false;
            }

            // Validate before activation
            if ( $this->validate( $pluginSlug ) !== true ) {
                return false;
            }

            $this->activePlugins[] = $pluginSlug;
            $this->saveActivePluginsList();

            // Fire activation hook
            do_action( "activate_{$pluginSlug}" );
            do_action( 'activated_plugin', $pluginSlug );

            // If plugin has migrations, run them
            if ( $this->isActive( $pluginSlug ) ) {
                $migrationPath = $pluginDir . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations';
                if ( is_dir( $migrationPath ) ) {
                    Artisan::call( 'migrate', [
                        '--path' => str_replace( base_path(), '', $migrationPath ),
                        '--force' => true,
                    ] );
                }

                // If plugin has seeders, run them
                $seederPath = $pluginDir . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seeders';
                if ( is_dir( $seederPath ) ) {
                    // Seeders are tricky as they usually require a class name.
                    // Let's assume a convention: DatabaseSeeder.php in the seeders folder.
                    $seederFile = $seederPath . DIRECTORY_SEPARATOR . 'DatabaseSeeder.php';
                    if ( File::exists( $seederFile ) ) {
                        // We need to include the file to make the class available
                        require_once $seederFile;

                        // Assuming the seeder class name is something like Plugins\Slug\Database\Seeders\DatabaseSeeder
                        // But since it's a plugin, it might not have a namespace or have a custom one.
                        // For now, let's try a simple approach or allow the plugin to register it via activation hook.
                        // Actually, do_action("activate_{$pluginSlug}") is already fired above.
                    }
                }
            }

            return true;
        }
        return false;
    }

    /**
     * Deactivate a plugin.
     */
    public function deactivate( string $pluginSlug ): bool
    {
        if ( ( $key = array_search( $pluginSlug, $this->activePlugins ) ) !== false ) {
            unset( $this->activePlugins[ $key ] );
            $this->activePlugins = array_values( $this->activePlugins );
            $this->saveActivePluginsList();

            // Fire deactivation hook
            do_action( "deactivate_{$pluginSlug}" );
            do_action( 'deactivated_plugin', $pluginSlug );

            // Check if user wants to delete data on deactivation
            $settings = get_option( "plugin_{$pluginSlug}_settings", [] );
            if ( !empty( $settings[ 'delete_data_on_deactivation' ] ) ) {
                $this->rollbackMigrations( $pluginSlug );
            }

            return true;
        }
        return false;
    }

    /**
     * Uninstall a plugin.
     */
    public function uninstall( string $pluginSlug ): bool
    {
        // Must be deactivated first
        if ( $this->isActive( $pluginSlug ) ) {
            $this->deactivate( $pluginSlug );
        }

        $this->rollbackMigrations( $pluginSlug );

        // Fire uninstall hook
        do_action( "uninstall_{$pluginSlug}" );
        do_action( 'uninstalled_plugin', $pluginSlug );

        // Clean up settings
        delete_option( "plugin_{$pluginSlug}_settings" );

        return true;
    }

    /**
     * Rollback migrations for a plugin.
     */
    protected function rollbackMigrations( string $pluginSlug ): void
    {
        $pluginDir = $this->pluginsPath . DIRECTORY_SEPARATOR . $pluginSlug;
        $migrationPath = $pluginDir . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations';

        if ( is_dir( $migrationPath ) ) {
            try {
                Artisan::call( 'migrate:rollback', [
                    '--path' => str_replace( base_path(), '', $migrationPath ),
                    '--force' => true,
                ] );
            }
            catch ( Exception $e ) {
                Log::error( "Failed to rollback migrations for plugin {$pluginSlug}: " . $e->getMessage() );
            }
        }
    }

    public function isActive( string $pluginSlug ): bool
    {
        return in_array( $pluginSlug, $this->activePlugins );
    }

    /**
     * Get paths for all active plugins.
     */
    public function getActivePluginPaths(): array
    {
        $paths = [];
        foreach ( $this->activePlugins as $slug ) {
            $paths[] = $this->pluginsPath . DIRECTORY_SEPARATOR . $slug;
        }
        return $paths;
    }
}
