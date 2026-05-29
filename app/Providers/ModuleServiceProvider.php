<?php

namespace App\Providers;

use App\Core\PluginManager;
use App\Core\ThemeManager;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton( PluginManager::class, function () {
            return new PluginManager();
        } );

        $this->app->singleton( ThemeManager::class, function () {
            return new ThemeManager();
        } );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $themeManager = $this->app->make( ThemeManager::class );
        $themeManager->bootTheme();

        $pluginManager = $this->app->make( PluginManager::class );
        $pluginManager->loadPlugins();

        $themeManager->loadPluginOverrides();

        // Register ValPressApi Settings in Admin Menu
        add_filter( 'valpress_admin_menu_items', function ( $items ) {
            if ( valpress()->isTestDbConfigured() ) {
                $items[ 'settings_update_log' ] = [
                    'id' => 'settings_update_log',
                    'title' => __( 'Update Log' ),
                    'url' => route( 'admin.settings.update_log' ),
                    'icon' => 'bi-circle',
                    'order' => 110,
                    'parent' => 'settings',
                ];
            }

            $items[ 'settings_security' ] = [
                'id' => 'settings_security',
                'title' => __( 'Security' ),
                'url' => route( 'admin.settings.security' ),
                'icon' => 'bi-circle',
                'order' => 120,
                'parent' => 'settings',
            ];
            return $items;
        }, 11 );

        // Register plugin migrations
        if ( $this->app->runningInConsole() ) {
            foreach ( $pluginManager->getActivePluginPaths() as $path ) {
                $migrationPath = $path . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations';
                if ( is_dir( $migrationPath ) ) {
                    $this->loadMigrationsFrom( $migrationPath );
                }
            }
        }
    }
}
