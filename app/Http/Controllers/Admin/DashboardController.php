<?php

namespace App\Http\Controllers\Admin;

use App\Core\AdminMenu;
use App\Core\DashboardWidget;
use App\Core\PostType;
use App\Core\ScriptManager;
use App\Core\ValPressHealthCheck;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index()
    {
        ScriptManager::enqueueStyle( 'dashboard-home', asset( 'admin-resources/dashboard/home/css/dashboard.css' ) );
        ScriptManager::enqueueScript( 'sortablejs', asset( '3rd-party/sortablejs/Sortable.min.js' ), [], '1.15.0' );
        ScriptManager::enqueueScript( 'dashboard-widgets', asset( 'admin-resources/dashboard/home/js/dashboard-widgets.js' ), [ 'sortablejs' ], '1.0' );

        $this->registerCoreWidgets();

        $post_types = PostType::all( true );

        // At a Glance counts
        $counts = Cache::remember( 'dashboard_counts', 1800, function () {
            return [
                'post' => Post::query()->where( 'post_type', 'post' )->count(),
                'page' => Post::query()->where( 'post_type', 'page' )->count(),
                'category' => Category::query()->count(),
                'tag' => Tag::query()->count(),
                'comment_pending' => Comment::query()->where( 'status', 'pending' )->count(),
                'subscriber' => User::whereHas( 'roles', function ( $query ) {
                    $query->where( 'slug', 'subscriber' );
                } )->count(),
            ];
        } );

        // Activity data
        $recent_posts = Cache::remember( 'dashboard_recent_posts', 1800, function () {
            return Post::query()->where( 'post_type', 'post' )
                ->where( 'post_status', 'publish' )
                ->orderByRaw( 'COALESCE(published_at, created_at) DESC' )
                ->take( 5 )
                ->get();
        } );

        $recent_pages = Cache::remember( 'dashboard_recent_pages', 1800, function () {
            return Post::query()->where( 'post_type', 'page' )
                ->where( 'post_status', 'publish' )
                ->orderByRaw( 'COALESCE(published_at, created_at) DESC' )
                ->take( 5 )
                ->get();
        } );

        $recent_comments = Cache::remember( 'dashboard_recent_comments', 1800, function () {
            return Comment::with( 'post' )
                ->latest()
                ->take( 5 )
                ->get();
        } );

        $widgets = DashboardWidget::all();
        $widgetData = [
            'post_types' => $post_types,
            'counts' => $counts,
            'recent_posts' => $recent_posts,
            'recent_pages' => $recent_pages,
            'recent_comments' => $recent_comments,
        ];

        if ( auth()->user()?->hasRole( 'administrator' ) ) {
            ValPressHealthCheck::runIfStale();
            $widgetData[ 'site_health' ] = ValPressHealthCheck::getStatus();
        }

        return view( 'admin.dashboard', compact(
            'post_types',
            'counts',
            'recent_posts',
            'recent_pages',
            'recent_comments',
            'widgets',
            'widgetData'
        ) );
    }

    protected function registerCoreWidgets(): void
    {
        DashboardWidget::register( 'dashboard_right_now', 'At a Glance', 'admin.dashboard.widgets.at-a-glance', [ 'priority' => 10, 'column' => 'col1' ] );
        DashboardWidget::register( 'dashboard_site_health', 'Site Health Status', 'admin.dashboard.widgets.site-health', [ 'priority' => 20, 'column' => 'col2' ] );
        DashboardWidget::register( 'dashboard_activity', 'Activity', 'admin.dashboard.widgets.activity', [ 'priority' => 30, 'column' => 'col3' ] );
        DashboardWidget::register( 'dashboard_quick_press', 'Quick Draft', 'admin.dashboard.widgets.quick-draft', [ 'priority' => 40, 'column' => 'col4' ] );
    }

    public function saveWidgetsOrder( Request $request )
    {
        $order = $request->input( 'order', [] );
        $user_id = auth()->id();

        if ( !empty( $order ) ) {
            update_option( "dashboard_widgets_order_{$user_id}", $order );
        }

        return response()->json( [ 'success' => true ] );
    }

    public function renderMenu( Request $request )
    {
        if ( $request->has( 'active_id' ) ) {
            AdminMenu::setActive( $request->get( 'active_id' ) );
        }

        return response()->json( [
            'success' => true,
            'html' => AdminMenu::render(),
        ] );
    }
}
