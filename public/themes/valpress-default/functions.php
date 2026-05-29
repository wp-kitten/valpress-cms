<?php

// Default theme functions
// Resources like Controllers and Routes are automatically registered by ThemeManager::bootTheme()
// following the standard directory structure:
// - src/Controllers -> ValPress::registerControllers()
// - routes/web.php -> ValPress::registerRoutes()

use App\Core\ScriptManager;

add_action( 'after_setup_theme', function () {
    // Theme-specific setup after registration
} );

add_action( 'valpress_enqueue_scripts', function () {
    ScriptManager::enqueueScript( 'bootstrap5', asset( '3rd-party/bootstrap/js/bootstrap.bundle.min.js' ), [], '5.3.3', true );

    // Enqueue Common Blog Styles
    ScriptManager::enqueueStyle( 'valpress-blog-common', asset( 'themes/valpress-default/res/css/frontend.css' ), [], '1.0.0' );

    // Enqueue View Specific Styles
    if ( is_home() ) {
        ScriptManager::enqueueStyle( 'valpress-home', asset( 'themes/valpress-default/res/css/home.css' ), [ 'valpress-blog-common' ], '1.0.0' );
    }

    if ( is_blog() || ( request()->route() && str_ends_with( request()->route()->getName() ?? '', '.archive' ) ) ) {
        ScriptManager::enqueueStyle( 'valpress-blog-view', asset( 'themes/valpress-default/res/css/blog-view.css' ), [ 'valpress-blog-common' ], '1.0.0' );
    }

    if ( request()->routeIs( 'post.show' ) || request()->routeIs( 'page.show' ) || ( request()->route() && str_ends_with( request()->route()->getName() ?? '', '.show' ) ) ) {
        ScriptManager::enqueueStyle( 'valpress-single', asset( 'themes/valpress-default/res/css/single.css' ), [ 'valpress-blog-common' ], '1.0.0' );
    }

    if ( request()->routeIs( 'search' ) ) {
        ScriptManager::enqueueStyle( 'valpress-search', asset( 'themes/valpress-default/res/css/search.css' ), [ 'valpress-blog-common' ], '1.0.0' );
    }

    if ( request()->routeIs( 'category.show' ) ) {
        ScriptManager::enqueueStyle( 'valpress-category', asset( 'themes/valpress-default/res/css/category.css' ), [ 'valpress-blog-common' ], '1.0.0' );
    }

    if ( request()->routeIs( 'tag.show' ) ) {
        ScriptManager::enqueueStyle( 'valpress-tag', asset( 'themes/valpress-default/res/css/tag.css' ), [ 'valpress-blog-common' ], '1.0.0' );
    }

    if ( request()->routeIs( 'post.show' ) || ( request()->route() && str_ends_with( request()->route()->getName() ?? '', '.show' ) ) ) {
        ScriptManager::enqueueStyle( 'valpress-comments', asset( 'themes/valpress-default/res/css/comments.css' ), [ 'valpress-blog-common' ], '1.0.0' );
    }

    if ( auth()->check() && auth()->user()->hasRole( 'administrator' ) ) {
        if ( is_blog() || ( request()->route() && str_ends_with( request()->route()->getName() ?? '', '.archive' ) ) ) {
            ScriptManager::enqueueStyle( 'blog-settings', asset( 'themes/valpress-default/res/css/blog-settings.css' ), [], '1.0.0' );
        }
    }

    // Enqueue Global Footer Styles
    $show_blog_footer = !is_home();
    $show_blog_footer = apply_filters( 'valpress_show_blog_footer', $show_blog_footer );
    if ( $show_blog_footer ) {
        ScriptManager::enqueueStyle( 'valpress-footer', asset( 'themes/valpress-default/res/css/footer.css' ), [], '1.0.0' );
    }
} );

add_action( 'valpress_after_content', function () {
    if ( auth()->check() && auth()->user()->hasRole( 'administrator' ) ) {
        if ( is_blog() ) {
            echo view( 'partials.blog-settings-modal', [ 'post_type' => 'blog' ] )->render();
        }
    }
} );

if ( !function_exists( 'valpress_favicon' ) ) {
    /**
     * Outputs the default favicon link tag.
     */
    function valpress_favicon(): string
    {
        $favicon = App\Models\Setting::get( 'favicon', 'favicon.svg' );

        return __( '<link rel="icon" href=":href" type=":type"/>', [
            'href' => asset( $favicon ) . '?v=' . ( file_exists( public_path( $favicon ) ) ? filemtime( public_path( $favicon ) ) : time() ),
            'type' => str_ends_with( $favicon, '.svg' ) ? 'image/svg+xml' : ( str_ends_with( $favicon, '.png' ) ? 'image/png' : 'image/x-icon' ),
        ] );
    }
}

add_filter( 'body_classes', function ( $classes ) {
    return array_merge( $classes, [ 'valpress-default-theme' ] );
} );

add_filter( 'valpress_get_featured_image_url', function ( $url, $post, $size = 'full' ) {
    if ( empty( $url ) ) {
        $url = asset( 'assets/img/featured-image-placeholder.svg' );
    }
    return $url;
}, 12, 3 );

// Comments hooks
add_action( 'valpress_post_single_comments', function ( $post ) {
    // 1. Display comments list
    echo view( 'partials.comments-list', compact( 'post' ) )->render();

    // 2. Display comment form
    echo view( 'partials.comment-form', compact( 'post' ) )->render();
} );

// Global Footer Hooks
add_action( 'valpress_render_footer', function () {
    get_footer( 'partials.footer' );
} );

add_action( 'valpress_footer:section_1', function () {
    echo view( 'partials.footer.section-1' );
} );
add_action( 'valpress_footer:section_2', function () {
    echo view( 'partials.footer.section-2' );
} );
add_action( 'valpress_footer:section_3', function () {
    echo view( 'partials.footer.section-3' );
} );

add_action( 'valpress_footer:bottom', function () {
    // Use this to output content after the footer sections
} );

/**
 * Display the search form via a hook.
 */
add_action( 'valpress_search_form', function ( $args = [] ) {
    echo view( 'partials.search-form', $args )->render();
} );

// Add the shortcode processing to the content
add_filter( 'the_content', function ( $content ) {
    // Process shortcodes
    return do_shortcode( $content );
} );
