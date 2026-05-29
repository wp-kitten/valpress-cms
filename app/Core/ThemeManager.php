<?php

namespace App\Core;

use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;

class ThemeManager
{
    protected string $themesPath;
    protected ?string $activeTheme = null;

    public function __construct()
    {
        $this->themesPath = public_path( 'themes' );
        $this->loadActiveTheme();
    }

    /**
     * Load the active theme from the database.
     */
    protected function loadActiveTheme(): void
    {
        $this->activeTheme = get_option( 'active_theme' );

        if ( !$this->activeTheme || !$this->themeExists( $this->activeTheme ) ) {
            $this->activateDefaultTheme();
        }
    }

    public function activateDefaultTheme(): void
    {
        // Try valpress-child
        if ( $this->themeExists( 'valpress-child' ) ) {
            $this->setActiveTheme( 'valpress-child' );
            return;
        }

        // Try valpress-default
        if ( $this->themeExists( 'valpress-default' ) ) {
            $this->setActiveTheme( 'valpress-default' );
            return;
        }

        // Try the first available theme
        $themes = $this->getThemes( true );
        if ( !empty( $themes ) ) {
            $firstTheme = array_key_first( $themes );
            $this->setActiveTheme( $firstTheme );
            return;
        }
        // No themes found - handled in controller/middleware usually
    }

    public function themeExists( string $themeSlug ): bool
    {
        return File::exists( $this->themesPath . DIRECTORY_SEPARATOR . $themeSlug );
    }

    public function setActiveTheme( string $themeSlug ): bool
    {
        $themeDir = $this->themesPath . DIRECTORY_SEPARATOR . $themeSlug;
        if ( File::exists( $themeDir ) ) {
            // Validate before activation
            if ( $this->validate( $themeDir ) !== true ) {
                return false;
            }

            // Check if it's a child theme
            $configFile = $themeDir . DIRECTORY_SEPARATOR . 'config.php';
            $activeTheme = $themeSlug;
            $childTheme = null;
            if ( File::exists( $configFile ) ) {
                $config = require $configFile;
                if ( !empty( $config[ 'template' ] ) ) {
                    $activeTheme = $config[ 'template' ];
                    $childTheme = $themeSlug;
                }
            }

            if ( $childTheme ) {
                update_option( 'active_child_theme', $childTheme );
            }
            else {
                delete_option( 'active_child_theme' );
            }

            $this->activeTheme = $activeTheme;
            update_option( 'active_theme', $activeTheme );

            do_action( 'switch_theme', $themeSlug );

            return true;
        }
        return false;
    }

    public function getActiveTheme(): ?string
    {
        $childTheme = get_option( 'active_child_theme' );
        if ( $childTheme && $this->themeExists( $childTheme ) ) {
            return $childTheme;
        }

        return $this->activeTheme;
    }

    public function getThemes( bool $includeParents = false ): array
    {
        if ( !File::exists( $this->themesPath ) ) {
            return [];
        }

        $themes = [];
        $directories = File::directories( $this->themesPath );
        $parentThemes = [];
        $activeThemeSlug = $this->getActiveTheme();

        foreach ( $directories as $directory ) {
            $slug = basename( $directory );
            $configFile = $directory . DIRECTORY_SEPARATOR . 'config.php';

            $data = [];
            $config = [];
            if ( File::exists( $configFile ) ) {
                $config = require $configFile;
                $data = [
                    'Name' => $config[ 'name' ] ?? $slug,
                    'Version' => $config[ 'version' ] ?? '',
                    'Description' => $config[ 'short_description' ] ?? '',
                    'Author' => $config[ 'author' ] ?? '',
                    'AuthorURI' => $config[ 'author_url' ] ?? '',
                    'compat_min' => $config[ 'compat_min' ] ?? '',
                    'UpdateURL' => $config[ 'update_url' ] ?? '',
                ];

                if ( !empty( $config[ 'template' ] ) ) {
                    $parentThemes[] = $config[ 'template' ];
                }
            }
            else {
                $data = [
                    'Name' => $slug,
                ];
            }
            $data[ 'Slug' ] = $slug;

            // In some cases (e.g. during a redirect back after activation), the option might be in a different state
            // than the object's property. Re-fetching getActiveTheme() inside the loop or using it as is should be fine.
            $data[ 'active' ] = ( $slug === $activeThemeSlug );

            // Add thumbnail if exists, fallback to screenshot
            $thumbnail = null;
            $extensions = [ 'png', 'jpg', 'jpeg', 'svg' ];

            if ( !empty( $config[ 'thumbnail' ] ) && File::exists( $directory . DIRECTORY_SEPARATOR . $config[ 'thumbnail' ] ) ) {
                $thumbnail = 'themes/' . $slug . '/' . $config[ 'thumbnail' ];
            }
            else {
                // Check for thumbnail first
                foreach ( $extensions as $ext ) {
                    if ( File::exists( $directory . DIRECTORY_SEPARATOR . 'thumbnail.' . $ext ) ) {
                        $thumbnail = 'themes/' . $slug . '/thumbnail.' . $ext;
                        break;
                    }
                }
            }

            // Fallback to screenshot
            if ( !$thumbnail ) {
                if ( !empty( $config[ 'screenshot' ] ) && File::exists( $directory . DIRECTORY_SEPARATOR . $config[ 'screenshot' ] ) ) {
                    $thumbnail = 'themes/' . $slug . '/' . $config[ 'screenshot' ];
                }
                else {
                    foreach ( $extensions as $ext ) {
                        if ( File::exists( $directory . DIRECTORY_SEPARATOR . 'screenshot.' . $ext ) ) {
                            $thumbnail = 'themes/' . $slug . '/screenshot.' . $ext;
                            break;
                        }
                    }
                }
            }

            $data[ 'thumbnail' ] = $thumbnail ? asset( $thumbnail ) : asset( 'assets/img/thumbnail-placeholder.png' );

            $screenshot = null;
            if ( !empty( $config[ 'screenshot' ] ) && File::exists( $directory . DIRECTORY_SEPARATOR . $config[ 'screenshot' ] ) ) {
                $screenshot = 'themes/' . $slug . '/' . $config[ 'screenshot' ];
            }
            else {
                foreach ( $extensions as $ext ) {
                    if ( File::exists( $directory . DIRECTORY_SEPARATOR . 'screenshot.' . $ext ) ) {
                        $screenshot = 'themes/' . $slug . '/screenshot.' . $ext;
                        break;
                    }
                }
            }
            $data[ 'screenshot' ] = $screenshot ? asset( $screenshot ) : $data[ 'thumbnail' ];

            $themes[ $slug ] = $data;
        }

        // Filter out parent themes that have at least one child theme
        if ( !$includeParents ) {
            foreach ( $parentThemes as $parentSlug ) {
                // Only unset if the parent is not the active theme (standalone)
                // But according to requirements, we only show children if a theme has children.
                if ( isset( $themes[ $parentSlug ] ) ) {
                    unset( $themes[ $parentSlug ] );
                }
            }
        }

        return $themes;
    }

    /**
     * Validate a theme.
     */
    public function validate( string $directory )
    {
        $configFile = $directory . DIRECTORY_SEPARATOR . 'config.php';

        if ( !File::exists( $configFile ) ) {
            return [ __( 'The config.php file is missing.' ) ];
        }

        $config = require $configFile;
        $errors = [];

        $required = [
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

        if ( !empty( $config[ 'screenshot' ] ) && !File::exists( $directory . DIRECTORY_SEPARATOR . $config[ 'screenshot' ] ) ) {
            $errors[] = __( 'The screenshot file :file does not exist.', [ 'file' => $config[ 'screenshot' ] ] );
        }

        if ( !empty( $config[ 'thumbnail' ] ) && !File::exists( $directory . DIRECTORY_SEPARATOR . $config[ 'thumbnail' ] ) ) {
            $errors[] = __( 'The thumbnail file :file does not exist.', [ 'file' => $config[ 'thumbnail' ] ] );
        }

        if ( !empty( $config[ 'php_min' ] ) && version_compare( PHP_VERSION, $config[ 'php_min' ], '<' ) ) {
            $errors[] = __( 'The theme requires at least PHP version :version.', [ 'version' => $config[ 'php_min' ] ] );
        }

        if ( !empty( $config[ 'compat_min' ] ) && !ValPress::isCompatible( $config[ 'compat_min' ] ) ) {
            $errors[] = __( 'The theme version :theme_compat is not compatible with ValPress CMS version :cms_version.', [
                'theme_compat' => $config[ 'compat_min' ],
                'cms_version' => ValPress::VERSION,
            ] );
        }

        return empty( $errors ) ? true : $errors;
    }

    /**
     * Bootstrap the active theme.
     * Sets up view paths and template hierarchy.
     */
    public function bootTheme(): void
    {
        $activeTheme = $this->activeTheme;
        $childTheme = get_option( 'active_child_theme' );

        if ( $childTheme && $this->themeExists( $childTheme ) ) {
            $activeTheme = $childTheme;
        }

        if ( !$activeTheme ) {
            return;
        }

        $themePath = $this->themesPath . DIRECTORY_SEPARATOR . $activeTheme;

        if ( !File::exists( $themePath ) ) {
            return;
        }

        // Check if it's a child theme
        $configFile = $themePath . DIRECTORY_SEPARATOR . 'config.php';
        $parentTheme = null;
        if ( File::exists( $configFile ) ) {
            $config = require $configFile;
            $parentTheme = $config[ 'template' ] ?? null;
        }

        // Add a parent theme path if it exists FIRST (so the child theme can prepend after it and take precedence)
        if ( $parentTheme ) {
            $parentPath = $this->themesPath . DIRECTORY_SEPARATOR . $parentTheme;
            if ( File::exists( $parentPath ) ) {
                $parentViewPath = $parentPath . DIRECTORY_SEPARATOR . 'views';
                if ( File::exists( $parentViewPath ) ) {
                    $this->addViewLocation( $parentViewPath );
                }
                else {
                    $this->addViewLocation( $parentPath );
                }

                // Register parent theme resources
                $this->registerResources( $parentTheme, $parentPath );
            }
        }

        // Add a child theme path if it exists
        $themeViewPath = $themePath . DIRECTORY_SEPARATOR . 'views';
        if ( File::exists( $themeViewPath ) ) {
            $this->addViewLocation( $themeViewPath );
        }
        else {
            $this->addViewLocation( $themePath );
        }

        // Register active theme resources
        $this->registerResources( $activeTheme, $themePath );

        // Load theme functions if they exist
        $functionsFile = $themePath . DIRECTORY_SEPARATOR . 'functions.php';
        if ( File::exists( $functionsFile ) ) {
            require_once $functionsFile;
        }

        // If the parent theme has functions, load them too (WP does this)
        if ( $parentTheme ) {
            $parentFunctions = $this->themesPath . DIRECTORY_SEPARATOR . $parentTheme . DIRECTORY_SEPARATOR . 'functions.php';
            if ( File::exists( $parentFunctions ) ) {
                require_once $parentFunctions;
            }
        }

        do_action( 'after_setup_theme' );
    }

    /**
     * Register standard Laravel resources for a theme.
     */
    protected function registerResources( string $slug, string $path ): void
    {
        // Register Routes
        $routesFile = $path . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'web.php';
        if ( File::exists( $routesFile ) ) {
            ValPress::registerRoutes( $routesFile );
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

        // Register Seeders
        $seedersPath = $path . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seeders';
        if ( is_dir( $seedersPath ) ) {
            ValPress::registerSeeders( $seedersPath );
        }

        // Register Services
        $servicesPath = $path . DIRECTORY_SEPARATOR . 'services';
        if ( is_dir( $servicesPath ) ) {
            ValPress::registerServices( $servicesPath );
        }
    }

    /**
     * Allow theme to override plugin views.
     * Looks for themes/{theme}/plugins/{plugin-slug}/...
     * @throws FileNotFoundException
     */
    public function loadPluginOverrides(): void
    {
        $pluginManager = app( PluginManager::class );
        $activePlugins = $pluginManager->getPlugins();
        $activeTheme = $this->getActiveTheme();

        foreach ( $activePlugins as $slug => $plugin ) {
            if ( !$pluginManager->isActive( $slug ) ) {
                continue;
            }

            $namespace = $plugin[ 'TextDomain' ] ?: $slug;

            // Check if it's a child theme
            $themePath = $this->themesPath . DIRECTORY_SEPARATOR . $activeTheme;
            $configFile = $themePath . DIRECTORY_SEPARATOR . 'config.php';
            $parentTheme = null;
            if ( File::exists( $configFile ) ) {
                $config = require $configFile;
                $parentTheme = $config[ 'template' ] ?? null;
            }

            if ( $parentTheme ) {
                $parentOverridePath = $this->themesPath . DIRECTORY_SEPARATOR . $parentTheme . DIRECTORY_SEPARATOR . 'plugins' . DIRECTORY_SEPARATOR . $slug;
                if ( File::exists( $parentOverridePath ) ) {
                    View::prependNamespace( $namespace, $parentOverridePath );
                }
            }

            // Then check the active theme (child or standalone) so it takes precedence
            $overridePath = $this->themesPath . DIRECTORY_SEPARATOR . $activeTheme . DIRECTORY_SEPARATOR . 'plugins' . DIRECTORY_SEPARATOR . $slug;

            if ( File::exists( $overridePath ) ) {
                View::prependNamespace( $namespace, $overridePath );
            }
        }
    }

    /**
     * Locate a template based on WP-like hierarchy.
     */
    public function getTemplate( array $templates = [] ): ?string
    {
        // Add default templates based on type
        // e.g. for 'single', templates could be ['single-post.blade.php', 'single.blade.php']

        foreach ( $templates as $template ) {
            if ( View::exists( $template ) ) {
                return $template;
            }
        }

        return null;
    }

    /**
     * Prepends a view location to the finder.
     */
    protected function addViewLocation( string $path ): void
    {
        View::getFinder()->prependLocation( $path );
    }
}
