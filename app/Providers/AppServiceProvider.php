<?php

namespace App\Providers;

use App\Core\AdminMenu;
use App\Core\MenuManager;
use App\Core\PostType;
use App\Core\ScriptManager;
use App\Mail\AdminLoginNotification;
use App\Models\Post;
use App\Models\Setting;
use Exception;
use Illuminate\Auth\Events\Login;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        $this->configureRuntimeStorage();

        if ( class_exists( MenuManager::class ) ) {
            MenuManager::registerMenuLocation( 'primary', 'Primary Navigation' );
            MenuManager::registerMenuLocation( 'footer', 'Footer Navigation' );
        }

        $this->registerPostTypes();
        $this->registerAdminMenu();
        $this->registerTaxonomyFilters();
        $this->registerMenuPostTypeHooks();
        $this->registerPostEditorHooks();
        $this->registerHeartbeat();
        $this->registerLoginNotifications();
        $this->registerBladeDirectives();
    }

    protected function registerBladeDirectives(): void
    {
        Blade::if( 'can_vp', function ( $permission ) {
            return auth()->check() && ( auth()->user()->hasRole( 'administrator' ) || auth()->user()->hasPermission( $permission ) );
        } );
    }

    protected function registerLoginNotifications(): void
    {
        Event::listen( Login::class, function ( Login $event ) {
            $user = $event->user;

            if ( Setting::get( 'login_notification_admin', '0' ) === '1' && $user->hasRole( 'administrator' ) ) {
                $adminEmail = Setting::get( 'admin_email' );

                if ( $adminEmail ) {
                    try {
                        Mail::to( $adminEmail )->send( new AdminLoginNotification( $user, request()->ip() ) );
                    }
                    catch ( Exception $e ) {
                        // Log or ignore
                    }
                }
            }
        } );
    }

    protected function registerHeartbeat(): void
    {
        add_action( 'admin_enqueue_scripts', function () {
            ScriptManager::enqueueScript(
                'heartbeat',
                asset( 'admin-resources/admin/js/heartbeat.js' ),
                [ 'bootstrap5' ],
                '1.0',
                true
            );
        } );
    }

    protected function registerPostEditorHooks(): void
    {
        add_action( 'valpress_post_editor_sidebar', function ( $post ) {
            echo view( 'admin.posts.inc.featured-image', compact( 'post' ) )->render();
        } );
    }

    protected function configureRuntimeStorage(): void
    {
        try {
            if ( Schema::hasTable( 'settings' ) ) {
                $disk = Setting::get( 'filesystem_disk', 'public' );
                if ( $disk === 's3' ) {
                    config( [
                        'filesystems.disks.s3.key' => Setting::get( 'aws_access_key_id' ),
                        'filesystems.disks.s3.secret' => Setting::get( 'aws_secret_access_key' ),
                        'filesystems.disks.s3.region' => Setting::get( 'aws_default_region' ),
                        'filesystems.disks.s3.bucket' => Setting::get( 'aws_bucket' ),
                        'filesystems.disks.s3.url' => Setting::get( 'aws_url' ),
                    ] );
                }
            }
        }
        catch ( Exception $e ) {
            // Database isn't ready or settings table missing
        }
    }

    protected function registerMenuPostTypeHooks(): void
    {
        add_action( 'valpress_edit_menu_post_types', function () {
            $post_types = [ 'page', 'post' ];
            foreach ( $post_types as $slug ) {
                $args = PostType::get( $slug );
                if ( !$args ) {
                    continue;
                }

                $items = Post::query()
                    ->where( 'post_type', $slug )
                    ->where( 'post_status', 'publish' )
                    ->latest()
                    ->limit( 20 )
                    ->get();

                if ( $items->isEmpty() ) {
                    continue;
                }

                echo view( 'admin.menus.partials.post-type-accordion', [
                    'slug' => $slug,
                    'title' => __( $args[ 'labels' ][ 'name' ] ),
                    'items' => $items,
                ] )->render();
            }
        }, 5 );
    }

    protected function registerTaxonomyFilters(): void
    {
        add_filter( 'valpress_categories_enabled', function ( $enabled, $post_type ) {
            if ( $post_type === 'post' ) {
                return true;
            }
            // Check if it's a custom post type
            $cpt = \App\Models\PostType::query()->where( 'slug', $post_type )->where( 'is_core', false )->first();
            return $cpt !== null;
        }, 10, 2 );

        add_filter( 'valpress_tags_enabled', function ( $enabled, $post_type ) {
            if ( $post_type === 'post' ) {
                return true;
            }
            // Check if it's a custom post type
            $cpt = \App\Models\PostType::query()->where( 'slug', $post_type )->where( 'is_core', false )->first();
            return $cpt !== null;
        }, 10, 2 );

        add_filter( 'valpress_featured_image_enabled', function ( $enabled, $post_type ) {
            if ( $post_type === 'page' ) {
                return false;
            }
            return $enabled;
        }, 10, 2 );
    }

    protected function registerPostTypes(): void
    {
        register_post_type( 'post', [
            'labels' => [
                'name' => 'ui.posts',
                'singular_name' => 'Post',
            ],
            'menu_icon' => 'bi-pin-angle',
            'menu_order' => 5,
            'is_core' => true,
        ] );

        register_post_type( 'page', [
            'labels' => [
                'name' => 'ui.pages',
                'singular_name' => 'Page',
            ],
            'menu_icon' => 'bi-file-earmark-text',
            'menu_order' => 6,
            'show_in_menu' => true,
            'is_core' => true,
        ] );
    }

    protected function registerAdminMenu(): void
    {
        AdminMenu::add( 'dashboard', 'ui.dashboard', fn() => route( 'admin.dashboard' ), 'bi-speedometer2', 1 );
        AdminMenu::add( 'dashboard-home', 'Home', fn() => route( 'admin.dashboard' ), 'bi-circle', 1, 'dashboard' );
        AdminMenu::add( 'updates', 'Updates', fn() => route( 'admin.updates.index' ), 'bi-circle', 10, 'dashboard', 'manage_options' );
        AdminMenu::add( 'site-health', 'health.site_health', fn() => route( 'admin.site_health.index' ), 'bi-circle', 15, 'dashboard' );

        add_filter( 'valpress_admin_menu_badge_updates', function ( $badge ) {
            $updateInfo = get_option( 'valpress_update_info' );
            $totalUpdates = $updateInfo[ 'total_updates' ] ?? 0;
            if ( $totalUpdates > 0 ) {
                return ' <span class="badge rounded-pill bg-danger ms-1" style="font-size: 0.65rem;">' . $totalUpdates . '</span>';
            }
            return $badge;
        } );

        AdminMenu::add( 'categories', 'Categories', fn() => route( 'admin.categories.index', [ 'for' => 'post' ] ), 'bi-collection', 12, null, 'manage_categories' );
        AdminMenu::add( 'tags', 'Tags', fn() => route( 'admin.tags.index', [ 'for' => 'post' ] ), 'bi-tags', 13, null, 'manage_categories' );
        AdminMenu::add( 'comments', 'Comments', fn() => route( 'admin.comments.index' ), 'bi-chat-left-text', 14, null, 'edit_posts' );
        AdminMenu::add( 'media', 'ui.media', fn() => route( 'admin.media.index' ), 'bi-images', 15, null, 'upload_files' );
        AdminMenu::add( 'menus', 'ui.menus', fn() => route( 'admin.menus.index' ), 'bi-list', 20, null, 'manage_themes' );
        AdminMenu::add( 'plugins', 'ui.plugins', fn() => route( 'admin.plugins.index' ), 'bi-plug', 25, null, 'manage_plugins' );
        AdminMenu::add( 'themes', 'ui.themes', fn() => route( 'admin.themes.index' ), 'bi-palette', 30, null, 'manage_themes' );

        AdminMenu::add( 'users', 'ui.users', fn() => route( 'admin.users.index' ), 'bi-people', 35, null, 'manage_users' );
        AdminMenu::add( 'users_all', 'All Users', fn() => route( 'admin.users.index' ), 'bi-circle', 5, 'users', 'manage_users' );
        AdminMenu::add( 'users_add', 'Add New User', fn() => route( 'admin.users.create' ), 'bi-circle', 10, 'users', 'manage_users' );

        AdminMenu::add( 'roles', 'ui.roles', fn() => route( 'admin.roles.index' ), 'bi-shield-check', 40, null, 'manage_roles' );
        AdminMenu::add( 'roles_all', 'All Roles', fn() => route( 'admin.roles.index' ), 'bi-circle', 5, 'roles', 'manage_roles' );
        AdminMenu::add( 'roles_add', 'Add New Role', fn() => route( 'admin.roles.create' ), 'bi-circle', 10, 'roles', 'manage_roles' );

        AdminMenu::add( 'settings', 'ui.settings', fn() => route( 'admin.settings.index' ), 'bi-gear', 100, null, 'manage_options' );
        AdminMenu::add( 'settings-general', 'General', fn() => route( 'admin.settings.index', [ 'tab' => 'general' ] ), 'bi-circle', 5, 'settings', 'manage_options' );
        AdminMenu::add( 'settings-membership', 'Membership', fn() => route( 'admin.settings.index', [ 'tab' => 'membership' ] ), 'bi-circle', 10, 'settings', 'manage_options' );
        AdminMenu::add( 'settings-writing', 'Writing', fn() => route( 'admin.settings.index', [ 'tab' => 'writing' ] ), 'bi-circle', 15, 'settings', 'manage_options' );
        AdminMenu::add( 'settings-reading', 'Reading', fn() => route( 'admin.settings.index', [ 'tab' => 'reading' ] ), 'bi-circle', 20, 'settings', 'manage_options' );
        AdminMenu::add( 'settings-media', 'Media', fn() => route( 'admin.settings.index', [ 'tab' => 'media' ] ), 'bi-circle', 25, 'settings', 'manage_options' );
        AdminMenu::add( 'settings-test-database', 'Test Database', fn() => route( 'admin.settings.index', [ 'tab' => 'test-database' ] ), 'bi-circle', 30, 'settings', 'manage_options' );

        add_filter( 'valpress_admin_menu_items', function ( $items ) {
            $post_types = PostType::all( true );

            // Sort by menu_order
            uasort( $post_types, fn( $a, $b ) => ( (int)( $a[ 'menu_order' ] ?? 10 ) ) <=> ( (int)( $b[ 'menu_order' ] ?? 10 ) ) );

            foreach ( $post_types as $post_type => $args ) {
                if ( ( isset( $args[ 'show_in_menu' ] ) && !$args[ 'show_in_menu' ] ) ) {
                    continue;
                }

                $items[ "post_type_{$post_type}" ] = [
                    'id' => "post_type_{$post_type}",
                    'title' => $args[ 'labels' ][ 'name' ],
                    'url' => fn() => route( 'admin.posts.index', [ 'post_type' => $post_type ] ),
                    'icon' => $args[ 'menu_icon' ] ?? 'bi-pin-angle',
                    'order' => (int)( $args[ 'menu_order' ] ?? 5 ),
                    'parent' => null,
                ];

                // Add the "All Posts/Pages" item
                $items[ "post_type_{$post_type}_all" ] = [
                    'id' => "post_type_{$post_type}_all",
                    'title' => __( 'All :name', [ 'name' => __( $args[ 'labels' ][ 'name' ] ) ] ),
                    'url' => fn() => route( 'admin.posts.index', [ 'post_type' => $post_type ] ),
                    'icon' => 'bi-circle',
                    'order' => 1,
                    'parent' => "post_type_{$post_type}",
                ];

                // Add the "Add New" item
                $items[ "post_type_{$post_type}_add" ] = [
                    'id' => "post_type_{$post_type}_add",
                    'title' => __( 'Add New :name', [ 'name' => __( $args[ 'labels' ][ 'singular_name' ] ?? $args[ 'labels' ][ 'name' ] ) ] ),
                    'url' => fn() => route( 'admin.posts.create', [ 'post_type' => $post_type ] ),
                    'icon' => 'bi-circle',
                    'order' => 2,
                    'parent' => "post_type_{$post_type}",
                ];
            }

            return $items;
        } );

        add_filter( 'valpress_admin_menu_items', function ( array $items ): array {
            if ( !auth()->user()?->hasRole( 'administrator' ) ) {
                unset( $items[ 'site-health' ] );
            }

            return $items;
        } );

        add_filter( 'valpress_dashboard_widgets', function ( array $widgets ): array {
            if ( !auth()->user()?->hasRole( 'administrator' ) ) {
                unset( $widgets[ 'dashboard_site_health' ] );
            }

            return $widgets;
        } );
    }
}
