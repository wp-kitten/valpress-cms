<?php

use App\Core\Hooks;
use App\Core\PostType;
use App\Core\ShortcodeManager;
use App\Core\ValPress;
use App\Models\Comment;
use App\Models\Media;
use App\Models\Option;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

if ( !function_exists( 'add_action' ) ) {
    function add_action( string $tag, callable $function_to_add, int $priority = 10, int $accepted_args = 1 ): void
    {
        Hooks::addAction( $tag, $function_to_add, $priority, $accepted_args );
    }
}

if ( !function_exists( 'do_action' ) ) {
    function do_action( string $tag, ...$arg ): void
    {
        Hooks::doAction( $tag, ...$arg );
    }
}

if ( !function_exists( 'add_filter' ) ) {
    function add_filter( string $tag, callable $function_to_add, int $priority = 10, int $accepted_args = 1 ): void
    {
        Hooks::addFilter( $tag, $function_to_add, $priority, $accepted_args );
    }
}

if ( !function_exists( 'apply_filters' ) ) {
    function apply_filters( string $tag, $value, ...$arg )
    {
        return Hooks::applyFilters( $tag, $value, ...$arg );
    }
}

if ( !function_exists( 'register_post_type' ) ) {
    function register_post_type( string $post_type, array $args = [] )
    {
        // For backwards compatibility and core registration
        return PostType::register( $post_type, $args );
    }
}

if ( !function_exists( 'valpress' ) ) {
    /**
     * Get the ValPress core instance or access its methods.
     */
    function valpress(): ValPress
    {
        return new ValPress();
    }
}

if ( !function_exists( 'valpress_check_subscription' ) ) {
    /**
     * Helper to check if a product has an active subscription.
     */
    function valpress_check_subscription( string $slug, string $type = ValPress::TYPE_PLUGIN ): bool
    {
        return valpress()->marketplace()->hasActiveSubscription( $slug, $type );
    }
}

if ( !function_exists( 'get_option' ) ) {
    function get_option( string $option, $default = false )
    {
        try {
            if ( !Schema::hasTable( 'options' ) ) {
                return $default;
            }
            $optionModel = Option::query()->where( 'option_name', $option )->first();
            return ( $optionModel && !is_null( $optionModel->option_value ) ) ? $optionModel->option_value : $default;
        }
        catch ( Throwable $e ) {
            return $default;
        }
    }
}

if ( !function_exists( 'get_setting' ) ) {
    function get_setting( string $key, $default = false )
    {
        try {
            if ( !Schema::hasTable( 'settings' ) ) {
                return $default;
            }
            $optionModel = Setting::query()->where( 'setting_key', $key )->first();
            return ( $optionModel && !is_null( $optionModel->setting_value ) ) ? $optionModel->setting_value : $default;
        }
        catch ( Throwable $e ) {
            return $default;
        }
    }
}

if ( !function_exists( 'update_option' ) ) {
    function update_option( string $option, $value, $autoload = null ): bool
    {
        try {
            if ( !Schema::hasTable( 'options' ) ) {
                return false;
            }
            $data = [ 'option_value' => $value ];
            if ( $autoload !== null ) {
                $data[ 'autoload' ] = $autoload;
            }

            return Option::query()->updateOrCreate( [ 'option_name' => $option ], $data )->wasRecentlyCreated || true;
        }
        catch ( Throwable $e ) {
            return false;
        }
    }
}

if ( !function_exists( 'delete_option' ) ) {
    function delete_option( string $option ): bool
    {
        try {
            if ( !Schema::hasTable( 'options' ) ) {
                return false;
            }
            return Option::query()->where( 'option_name', $option )->delete() > 0;
        }
        catch ( Throwable $e ) {
            return false;
        }
    }
}

if ( !function_exists( 'valpress_format_date' ) ) {
    /**
     * Format a date based on regional settings.
     *
     * @param mixed $date Date string, timestamp, or Carbon instance
     * @param string|null $format Optional format override. If null, uses the default from settings.
     * @return string
     */
    function valpress_format_date( $date, ?string $format = null ): string
    {
        if ( !$date ) {
            return '';
        }

        try {
            if ( !$date instanceof Carbon ) {
                $date = Carbon::parse( $date );
            }

            // Apply timezone from settings
            $timezone = Setting::get( 'timezone', config( 'app.timezone', 'UTC' ) );
            $date->timezone( $timezone );

            if ( !$format ) {
                $format = Setting::get( 'date_format', 'F j, Y' );
            }

            return $date->format( $format );
        }
        catch ( Throwable $e ) {
            return (string)$date;
        }
    }
}

if ( !function_exists( 'valpress_format_time' ) ) {
    /**
     * Format a time based on regional settings.
     *
     * @param mixed $date Date string, timestamp, or Carbon instance
     * @param string|null $format Optional format override. If null, uses the default from settings.
     * @return string
     */
    function valpress_format_time( $date, ?string $format = null ): string
    {
        if ( !$date ) {
            return '';
        }

        try {
            if ( !$date instanceof Carbon ) {
                $date = Carbon::parse( $date );
            }

            // Apply timezone from settings
            $timezone = Setting::get( 'timezone', config( 'app.timezone', 'UTC' ) );
            $date->timezone( $timezone );

            if ( !$format ) {
                $format = Setting::get( 'time_format', 'g:i a' );
            }

            return $date->format( $format );
        }
        catch ( Throwable $e ) {
            return (string)$date;
        }
    }
}

if ( !function_exists( 'valpress_format_datetime' ) ) {
    /**
     * Format a date and time based on regional settings.
     *
     * @param mixed $date Date string, timestamp, or Carbon instance
     * @param string|null $format Optional format override.
     * @return string
     */
    function valpress_format_datetime( $date, ?string $format = null ): string
    {
        if ( !$date ) {
            return '';
        }

        if ( $format ) {
            return valpress_format_date( $date, $format );
        }

        $date_format = Setting::get( 'date_format', 'F j, Y' );
        $time_format = Setting::get( 'time_format', 'g:i a' );

        return valpress_format_date( $date, "{$date_format} {$time_format}" );
    }
}

if ( !function_exists( 'is_in_role' ) ) {
    function is_in_role( $user, array $roles ): bool
    {
        foreach ( $roles as $role ) {
            if ( $user->hasRole( $role ) ) {
                return true;
            }
        }
        return false;
    }
}

if ( !function_exists( 'is_post_author' ) ) {
    function is_post_author( $post, $user ): bool
    {
        return ( $user->id === $post->author_id );
    }
}

if ( !function_exists( 'valpress_max_upload_size' ) ) {
    /**
     * Get the maximum upload size in bytes.
     * Based on php.ini settings: upload_max_filesize and post_max_size.
     */
    function valpress_max_upload_size(): int
    {
        $max_upload = valpress_parse_size( ini_get( 'upload_max_filesize' ) );
        $max_post = valpress_parse_size( ini_get( 'post_max_size' ) );
        $memory_limit = valpress_parse_size( ini_get( 'memory_limit' ) );

        return min( $max_upload, $max_post, $memory_limit );
    }
}

if ( !function_exists( 'valpress_parse_size' ) ) {
    /**
     * Parse a human-readable size string (like '2M', '512K', '1G') into bytes.
     */
    function valpress_parse_size( $size ): int
    {
        $unit = preg_replace( '/[^bkmgtpe]/i', '', $size );
        $size = preg_replace( '/[^0-9\.]/', '', $size );
        if ( $unit ) {
            return round( $size * pow( 1024, stripos( 'bkmgtpe', $unit[ 0 ] ) ) );
        }
        return round( $size );
    }
}

if ( !function_exists( 'valpress_format_size' ) ) {
    /**
     * Format a size in bytes to a human-readable format.
     */
    function valpress_format_size( $bytes, $precision = 2 ): string
    {
        $units = [ 'B', 'KB', 'MB', 'GB', 'TB' ];
        $bytes = max( $bytes, 0 );
        $pow = floor( ( $bytes ? log( $bytes ) : 0 ) / log( 1024 ) );
        $pow = min( $pow, count( $units ) - 1 );
        $bytes /= pow( 1024, $pow );

        return round( $bytes, $precision ) . $units[ $pow ];
    }
}

if ( !function_exists( 'valpress_get_post_excerpt' ) ) {
    /**
     * Get the post excerpt as plain text.
     * If the excerpt is JSON (blocks), it will be converted to plain text.
     */
    function valpress_get_post_excerpt( $post, $limit = 200 ): string
    {
        if ( is_numeric( $post ) ) {
            $post = Post::query()->find( $post );
        }

        if ( !is_object( $post ) ) {
            return '';
        }

        $excerpt = $post->post_excerpt ?? '';

        if ( empty( $excerpt ) ) {
            // Try to generate excerpt from content blocks
            $content = $post->post_content ?? '';
            if ( !empty( $content ) && str_starts_with( $content, '[{' ) ) {
                $blocks = json_decode( $content, true );
                $text = '';
                if ( is_array( $blocks ) ) {
                    foreach ( $blocks as $block ) {
                        if ( isset( $block[ 'type' ] ) && in_array( $block[ 'type' ], [ 'text', 'heading', 'rich-text' ] ) ) {
                            $content = $block[ 'content' ] ?? '';
                            // Handle encoded content (like in rich-text)
                            if ( is_string( $content ) && str_contains( $content, '%' ) ) {
                                $decoded = rawurldecode( $content );
                                if ( $decoded !== false ) {
                                    $content = $decoded;
                                }
                            }
                            $text .= $content . ' ';
                        }
                    }
                }
                $excerpt = $text;
            }
            else {
                $excerpt = $content;
            }
        }
        elseif ( valpress_is_json( $excerpt ) ) {
            $excerpt = valpress_blocks_to_text( $excerpt );
        }

        return apply_filters( 'valpress_get_post_excerpt', Str::limit( strip_tags( $excerpt ), $limit ), $post, $limit );
    }
}

if ( !function_exists( 'valpress_is_json' ) ) {
    /**
     * Check if a string is a valid JSON.
     */
    function valpress_is_json( $string ): bool
    {
        if ( !is_string( $string ) || empty( $string ) ) {
            return false;
        }
        json_decode( $string );
        return ( json_last_error() == JSON_ERROR_NONE );
    }
}

if ( !function_exists( 'valpress_blocks_to_text' ) ) {
    /**
     * Convert JSON blocks to plain text.
     */
    function valpress_blocks_to_text( $json_blocks ): string
    {
        $blocks = json_decode( $json_blocks, true );
        if ( !is_array( $blocks ) ) {
            return '';
        }

        $text = '';
        foreach ( $blocks as $block ) {
            if ( isset( $block[ 'content' ] ) ) {
                $content = $block[ 'content' ];
                // Handle encoded content (like in rich-text)
                if ( is_string( $content ) && str_contains( $content, '%' ) ) {
                    $decoded = rawurldecode( $content );
                    if ( $decoded !== false ) {
                        $content = $decoded;
                    }
                }
                $text .= $content . ' ';
            }
        }

        return trim( $text );
    }
}

if ( !function_exists( 'plugin_exists' ) ) {
    function plugin_exists( string $pluginSlug ): bool
    {
        return is_dir( public_path( 'plugins/' . $pluginSlug ) );
    }
}

if ( !function_exists( 'is_plugin_active' ) ) {
    function is_plugin_active( string $pluginSlug ): bool
    {
        $activePlugins = get_option( 'active_plugins', [] );
        return in_array( $pluginSlug, $activePlugins );
    }
}

if ( !function_exists( 'theme_exists' ) ) {
    function theme_exists( string $themeSlug ): bool
    {
        return is_dir( public_path( 'themes/' . $themeSlug ) );
    }
}

if ( !function_exists( 'is_theme_active' ) ) {
    function is_theme_active( string $themeSlug ): bool
    {
        $activeTheme = get_option( 'active_theme', 'valpress-default' );
        return ( $activeTheme === $themeSlug );
    }
}

if ( !function_exists( 'plugins_url' ) ) {
    function plugins_url( string $pluginDirName, string $pathToAsset = null ): string
    {
        return asset( 'plugins/' . trim( $pluginDirName . '/' . ltrim( $pathToAsset ?? '', '/' ), '/' ) );
    }
}

if ( !function_exists( 'themes_url' ) ) {
    function themes_url( string $themeDirName, string $pathToAsset = null ): string
    {
        return asset( 'themes/' . trim( $themeDirName . '/' . ltrim( $pathToAsset ?? '', '/' ), '/' ) );
    }
}

if ( !function_exists( 'plugin_dir' ) ) {
    function plugin_dir( string $pluginDirName, string $pathToAsset = null ): string
    {
        return public_path( 'plugins/' . trim( $pluginDirName . '/' . ltrim( $pathToAsset ?? '', '/' ), '/' ) );
    }
}

if ( !function_exists( 'theme_dir' ) ) {
    function theme_dir( string $themeDirName, string $pathToAsset = null ): string
    {
        return public_path( 'themes/' . trim( $themeDirName . '/' . ltrim( $pathToAsset ?? '', '/' ), '/' ) );
    }
}

if ( !function_exists( 'is_admin' ) ) {
    /**
     * Check if the current request is for the admin area.
     * @return bool Returns true if the current request is for the admin area.
     */
    function is_admin(): bool
    {
        return request()->is( 'admin', 'admin/*' );
    }
}

if ( !function_exists( 'valpress_menu_types' ) ) {
    /**
     * Get the available menu types.
     * @return array
     */
    function valpress_menu_types(): array
    {
        $types = config( 'valpress.menu_types', [
            'horizontal' => 'Horizontal',
            'dropdown' => 'Dropdown',
            'megamenu' => 'Mega Menu',
        ] );

        // Translate the types
        foreach ( $types as $key => $label ) {
            $types[ $key ] = __( $label );
        }

        if ( !class_exists( Hooks::class ) ) {
            return $types;
        }

        return apply_filters( 'valpress_menu_types', $types );
    }
}

if ( !function_exists( 'has_featured_image' ) ) {
    /**
     * Check if a post has a featured image.
     *
     * @param mixed $post Post object or ID
     * @return bool
     */
    function has_featured_image( $post ): bool
    {
        if ( is_numeric( $post ) ) {
            $post = Post::query()->find( $post );
        }

        if ( !is_object( $post ) ) {
            return apply_filters( 'valpress_has_featured_image', false, $post );
        }

        $url = valpress_get_featured_image_url( $post );
        $has = !empty( $url );

        return apply_filters( 'valpress_has_featured_image', $has, $post );
    }
}

if ( !function_exists( 'the_featured_image' ) ) {
    /**
     * Display the featured image for a post.
     *
     * @param mixed $post Post object or ID
     * @param string $size Image size
     * @param array $attr Attributes for the image tag
     * @param bool $useAlternative Whether to return a default image if no featured image exists
     * @return void
     */
    function the_featured_image( $post, $size = 'full', $attr = [], bool $useAlternative = false ): void
    {
        echo get_the_featured_image( $post, $size, $attr, $useAlternative );
    }
}

if ( !function_exists( 'get_the_featured_image' ) ) {
    /**
     * Get the featured image HTML for a post.
     *
     * @param mixed $post Post object or ID
     * @param string $size Image size
     * @param array $attr Attributes for the image tag
     * @param bool $useAlternative Whether to return a default image if no featured image exists
     * @return string
     */
    function get_the_featured_image( $post, $size = 'full', $attr = [], bool $useAlternative = false ): string
    {
        $url = get_featured_image_url( $post, $size, $useAlternative );
        if ( empty( $url ) ) {
            return '';
        }

        $default_attr = [
            'src' => $url,
            'class' => 'attachment-' . $size . ' size-' . $size . ' wp-post-image',
            'alt' => '',
            'loading' => 'lazy',
        ];

        $attr = array_merge( $default_attr, $attr );
        $attributes = '';
        foreach ( $attr as $name => $value ) {
            $attributes .= ' ' . $name . '="' . e( $value ) . '"';
        }

        $html = '<img' . $attributes . ' />';

        return apply_filters( 'valpress_the_featured_image', $html, $post, $size, $attr );
    }
}

if ( !function_exists( 'get_featured_image_url' ) ) {
    /**
     * Get the featured image URL for a post.
     *
     * @param mixed $post Post object or ID
     * @param string $size Image size (default: 'full')
     * @param bool $useAlternative Whether to return a default image if no featured image exists
     * @return string
     */
    function get_featured_image_url( int|Post $post, string $size = 'full', bool $useAlternative = false ): string
    {
        $url = valpress_get_featured_image_url( $post, $size );

        if ( empty( $url ) ) {
            return $useAlternative ? asset( 'assets/img/featured-image-placeholder.svg' ) : '';
        }

        return $url;
    }
}

if ( !function_exists( 'valpress_get_featured_image_url' ) ) {
    /**
     * Get the featured image URL for a post.
     *
     * @param int|Post $post Post object or ID
     * @param string $size Image size
     * @return string|null
     */
    function valpress_get_featured_image_url( $post, string $size = 'full' ): ?string
    {
        $url = null;

        if ( is_numeric( $post ) ) {
            // First, check if it's a Media ID
            $media = Media::query()->find( $post );
            if ( $media ) {
                $url = _valpress_resolve_media_url( $media, $size );
                // We return directly here because we specifically passed a Media ID
                return apply_filters( 'valpress_get_featured_image_url', $url, $post, $size );
            }

            // If not a Media ID, assume it's a Post ID
            $post = Post::query()->find( $post );
        }

        if ( !is_object( $post ) ) {
            return apply_filters( 'valpress_get_featured_image_url', null, $post, $size );
        }

        $featuredImage = null;
        if ( method_exists( $post, 'getMeta' ) ) {
            $featuredImage = $post->getMeta( '_featured_image' );
        }
        elseif ( isset( $post->getMeta ) && is_callable( $post->getMeta ) ) {
            $featuredImage = ( $post->getMeta )( '_featured_image' );
        }
        elseif ( isset( $post->featured_image ) ) {
            $featuredImage = $post->featured_image;
        }
        $url = null;
        if ( $featuredImage ) {
            if ( is_numeric( $featuredImage ) ) {
                $media = Media::query()->find( $featuredImage );
                if ( $media ) {
                    $url = _valpress_resolve_media_url( $media, $size );
                }
            }
            else {
                $url = str_starts_with( $featuredImage, 'http' ) ? $featuredImage : asset( 'uploads/' . ltrim( $featuredImage, '/' ) );
            }
        }

        if ( !$url ) {
            // Try to find the first image in content if no featured image
            $content = $post->post_content ?? '';
            if ( !empty( $content ) && str_starts_with( $content, '[{' ) ) {
                $blocks = json_decode( $content, true );
                if ( is_array( $blocks ) ) {
                    foreach ( $blocks as $block ) {
                        if ( isset( $block[ 'type' ] ) && $block[ 'type' ] === 'image' && !empty( $block[ 'content' ] ) ) {
                            $url = str_starts_with( $block[ 'content' ], 'http' ) ? $block[ 'content' ] : asset( 'uploads/' . ltrim( $block[ 'content' ], '/' ) );
                            break;
                        }
                    }
                }
            }
        }

        return apply_filters( 'valpress_get_featured_image_url', $url, $post, $size );
    }
}

/**
 * Internal helper to resolve media URL with size support.
 * @internal
 */
function _valpress_resolve_media_url( $media, string $size = 'full' ): string
{
    if ( $size !== 'full' && !empty( $media->metadata ) && isset( $media->metadata[ 'sizes' ][ $size ] ) ) {
        $sizeData = $media->metadata[ 'sizes' ][ $size ];
        $folder = dirname( $media->path );
        $sizePath = ( $folder === '.' ? '' : $folder . '/' ) . $sizeData[ 'file' ];
        return Storage::disk( $media->disk )->url( $sizePath );
    }

    return $media->url;
}

if ( !function_exists( 'valpress_get_user_avatar' ) ) {
    /**
     * Get user avatar HTML (CSS based).
     */
    function valpress_get_user_avatar( $userOrName, int $size = 48, string $class = '' ): string
    {
        $name = $userOrName;
        $color = null;

        if ( is_object( $userOrName ) ) {
            $name = $userOrName->name ?? $userOrName->author_name ?? 'A';

            // Distinct color for Admin/Editor
            $user = null;
            if ( $userOrName instanceof User ) {
                $user = $userOrName;
            }
            elseif ( $userOrName instanceof Comment && $userOrName->user ) {
                $user = $userOrName->user;
            }

            if ( $user && ( $user->hasRole( 'administrator' ) || $user->hasRole( 'editor' ) ) ) {
                $color = '#333333'; // Dark grey/black for Admin/Editor
            }
        }

        $initials = '';
        $words = explode( ' ', $name );
        foreach ( $words as $w ) {
            $initials .= strtoupper( substr( $w, 0, 1 ) );
        }
        $initials = substr( $initials, 0, 2 );

        if ( !$color ) {
            // Generate a consistent color based on the name
            $hash = md5( $name );
            $colors = [
                '#f44336', '#e91e63', '#9c27b0', '#673ab7', '#3f51b5',
                '#2196f3', '#03a9f4', '#00bcd4', '#009688', '#4caf50',
                '#8bc34a', '#cddc39', '#ffeb3b', '#ffc107', '#ff9800',
                '#ff5722', '#795548', '#9e9e9e', '#607d8b',
            ];
            $color = $colors[ hexdec( substr( $hash, 0, 8 ) ) % count( $colors ) ];
        }

        $style = "width: {$size}px; height: {$size}px; line-height: {$size}px; background-color: {$color}; color: #fff; text-align: center; border-radius: 50%; display: inline-block; font-weight: bold; font-size: " . ( $size * 0.4 ) . "px; user-select: none; flex-shrink: 0;";

        return '<div class="valpress-avatar ' . $class . '" style="' . $style . '" title="' . e( $name ) . '">' . e( $initials ) . '</div>';
    }
}

if ( !function_exists( 'valpress_get_permalink' ) ) {
    /**
     * Get the frontend URL for a given post or page.
     */
    function valpress_get_permalink( $post, bool $relative = false ): string
    {
        if ( !is_object( $post ) ) {
            return $relative ? '/' : url( '/' );
        }

        $type = valpress_get_post_type( $post );
        $url = $relative ? '/' : url( '/' );

        if ( $type === 'page' ) {
            $url = $relative ? '/' . $post->post_slug : url( '/' . $post->post_slug );
            // Check if it's the home page
            $homePageId = get_option( 'home_page' );
            if ( $homePageId == $post->id ) {
                $url = $relative ? '/' : url( '/' );
            }
        }
        elseif ( $type === 'post' ) {
            if ( empty( $post->post_slug ) ) {
                return $relative ? '/' : url( '/' );
            }
            $url = route( 'post.show', $post->post_slug, !$relative );
        }

        return apply_filters( 'valpress_get_permalink', $url, $post, $type, $relative );
    }
}

if ( !function_exists( 'valpress_get_post_type' ) ) {
    /**
     * Get the entity type for a given object.
     */
    function valpress_get_post_type( $post ): string
    {
        $type = 'post';
        if ( is_object( $post ) ) {
            $className = get_class( $post );
            if ( $className === 'App\Models\Category' ) {
                $type = 'category';
            }
            elseif ( $className === 'App\Models\Tag' ) {
                $type = 'tag';
            }
            elseif ( $className === 'App\Models\PostType' ) {
                $type = 'cpt';
            }
            elseif ( isset( $post->post_type ) ) {
                $type = $post->post_type;
            }
        }

        return apply_filters( 'valpress_get_post_type', $type, $post );
    }
}

if ( !function_exists( 'valpress_get_edit_route' ) ) {
    /**
     * Get the edit route for a given entity type and ID.
     */
    function valpress_get_edit_route( string $type, $id ): string
    {
        if ( $type === 'category' ) {
            $url = route( 'admin.categories.edit', $id );
        }
        elseif ( $type === 'tag' ) {
            $url = route( 'admin.tags.edit', $id );
        }
        else {
            $url = route( 'admin.posts.edit', $id );
        }

        return apply_filters( 'valpress_get_edit_route', $url, $type, $id );
    }
}

if ( !function_exists( 'valpress_get_create_route' ) ) {
    /**
     * Get the create route for a given entity type and locale.
     */
    function valpress_get_create_route( string $type, string $locale, $post = null ): string
    {
        if ( $type === 'category' ) {
            $url = route( 'admin.categories.index', [ 'locale' => $locale ] );
        }
        elseif ( $type === 'tag' ) {
            $url = route( 'admin.tags.index', [ 'locale' => $locale ] );
        }
        else {
            $post_type = $post->post_type ?? $type;
            if ( $post_type === 'cpt' && is_object( $post ) ) {
                $post_type = valpress_get_post_type( $post );
            }
            $url = route( 'admin.posts.create', [ 'post_type' => $post_type, 'locale' => $locale ] );
        }

        return apply_filters( 'valpress_get_create_route', $url, $type, $locale, $post );
    }
}

if ( !function_exists( 'valpress_get_plugin_config' ) ) {
    /**
     * Load the configuration file for a plugin.
     */
    function valpress_get_plugin_config( string $pluginSlug ): array
    {
        $configPath = public_path( "plugins/{$pluginSlug}/config.php" );
        if ( file_exists( $configPath ) ) {
            return include $configPath;
        }
        return [];
    }
}

if ( !function_exists( 'is_home' ) ) {
    /**
     * Check if the current page is the front page.
     */
    function is_home(): bool
    {
        if ( is_admin() ) {
            return false;
        }

        return request()->is( '/' );
    }
}

if ( !function_exists( 'is_blog' ) ) {
    /**
     * Check if the current page is the blog listing page.
     */
    function is_blog(): bool
    {
        if ( is_admin() ) {
            return false;
        }

        $frontPageContent = Setting::get( 'front_page_content', 'blog' );
        $postsPageId = Setting::get( 'posts_page' );

        // If the front page is set to display blog
        if ( is_home() && $frontPageContent === 'blog' ) {
            return true;
        }

        // If we are on a specific page designated as the posts page
        if ( $postsPageId ) {
            $post = Post::query()->where( 'id', $postsPageId )->first();
            if ( $post && ( request()->is( $post->post_slug ) || request()->is( "blog/{$post->post_slug}" ) ) ) {
                return true;
            }
        }

        return false;
    }
}

if ( !function_exists( 'get_navbar' ) ) {
    /**
     * Renders the theme navbar.
     * @throws Throwable
     */
    function get_navbar( string $viewPath, array $vars = [] ): void
    {
        // ThemeManager handles the view namespacing if needed, but here we can use a relative path or name
        // Usually, themes might have a specific way to call their partials.
        // Given how ThemeManager works, it might be better to use view() with the correct name.
        echo view( $viewPath )->with( $vars )->render();
    }
}

if ( !function_exists( 'get_footer' ) ) {
    /**
     * Renders the theme footer.
     * @throws Throwable
     */
    function get_footer( string $viewPath, array $vars = [] ): void
    {
        echo view( $viewPath )->with( $vars )->render();
    }
}

if ( !function_exists( 'valpress_get_footer' ) ) {
    /**
     * Handles global footer rendering.
     */
    function valpress_get_footer(): void
    {
        if ( is_admin() ) {
            return;
        }

        $show_blog_footer = !is_home();
        $show_blog_footer = apply_filters( 'valpress_show_blog_footer', $show_blog_footer );

        if ( $show_blog_footer ) {
            do_action( 'valpress_render_footer' );
        }
    }
}

if ( !function_exists( 'is_single' ) ) {
    /**
     * Check if the current request is for a single post.
     * @return bool
     */
    function is_single(): bool
    {
        $routeName = request()->route()?->getName();
        return $routeName === 'post.show' || ( str_contains( $routeName ?? '', '.show' ) && $routeName !== 'page.show' );
    }
}

if ( !function_exists( 'is_page' ) ) {
    /**
     * Check if the current request is for a single page.
     * @return bool
     */
    function is_page(): bool
    {
        return request()->route()?->getName() === 'page.show';
    }
}

if ( !function_exists( 'body_class' ) ) {
    function body_class( array $classes = [] ): string
    {
        $bodyClasses = apply_filters( 'body_classes', $classes );
        return implode( ' ', $bodyClasses );
    }
}

if ( !function_exists( 'get_the_content' ) ) {
    function get_the_content( $post ): string
    {
        if ( $post && !empty( $post->post_content ) && $post->post_content !== '[]' ) {
            return $post->post_content;
        }
        return '';
    }
}

if ( !function_exists( 'do_shortcode' ) ) {
    /**
     * Parse and process shortcodes in content.
     *
     * @param string $content
     * @return string
     */
    function do_shortcode( string $content ): string
    {
        return ShortcodeManager::process( $content );
    }
}

if ( !function_exists( 'add_shortcode' ) ) {
    /**
     * Add a new shortcode.
     *
     * @param string $tag
     * @param callable $callback
     */
    function add_shortcode( string $tag, callable $callback ): void
    {
        ShortcodeManager::add( $tag, $callback );
    }
}

if ( !function_exists( 'is_under_maintenance' ) ) {
    function is_under_maintenance(): bool
    {
        if ( Schema::hasTable( 'settings' ) ) {
            return (bool)get_setting( 'enable_maintenance_mode' );
        }
        return false;
    }
}

if ( !function_exists( 'valpress_asset' ) ) {
    /**
     * Get the URL for a Vite asset from the manifest.
     * Supports both full resource paths and shorthand names (e.g., 'app.css').
     *
     * @param string $path
     * @return string
     */
    function valpress_asset( string $path ): string
    {
        static $manifest = null;

        if ( $manifest === null ) {
            $manifestPath = public_path( 'build/manifest.json' );
            if ( file_exists( $manifestPath ) ) {
                $manifest = json_decode( file_get_contents( $manifestPath ), true );
            }
            else {
                $manifest = [];
            }
        }

        // Try an exact match (e.g., 'resources/css/app.css')
        if ( isset( $manifest[ $path ] ) ) {
            return asset( 'build/' . $manifest[ $path ][ 'file' ] );
        }

        // Try shorthand match (e.g., 'app.css')
        foreach ( $manifest as $entry ) {
            if ( isset( $entry[ 'name' ] ) ) {
                $ext = pathinfo( $entry[ 'file' ], PATHINFO_EXTENSION );
                if ( $entry[ 'name' ] . '.' . $ext === $path ) {
                    return asset( 'build/' . $entry[ 'file' ] );
                }
            }
            // Some entries might have a 'names' array
            if ( isset( $entry[ 'names' ] ) && is_array( $entry[ 'names' ] ) ) {
                if ( in_array( $path, $entry[ 'names' ] ) ) {
                    return asset( 'build/' . $entry[ 'file' ] );
                }
            }
        }

        return asset( $path );
    }
}

if ( !function_exists( 'isLocalhost' ) ) {
    /**
     * Check to see whether the current request is from localhost or not.
     *
     * @return bool
     */
    function isLocalhost(): bool
    {

        if ( app()->runningInConsole() ) {
            $host = parse_url( config( 'app.url' ), PHP_URL_HOST );
        }
        else {
            $host = request()->getHost();
        }

        if ( !$host ) {
            return false;
        }

        $localHosts = [ '127.0.0.1', '::1', 'localhost' ];
        if ( in_array( $host, $localHosts ) ) {
            return true;
        }

        return Str::endsWith( $host, [ '.local', '.test' ] );
    }
}

function vp_is_administrator()
{
    if ( !auth()->check() ) {
        return false;
    }

    $user = auth()->user();
    return $user->hasPermission( 'manage_users' );
}

/**
 * Check to see whether the specified array has empty values
 */
function vp_oneEmpty( array $array, bool $assoc = false ): bool
{
    if ( empty( $array ) ) {
        return false;
    }

    if ( !$assoc ) {
        foreach ( $array as $item ) {
            if ( empty( $item ) ) {
                return true;
            }
        }
        return false;
    }

    foreach ( $array as $key => $values ) {
        foreach ( $values as $item ) {
            if ( empty( $item ) ) {
                return true;
            }
        }
    }
    return false;
}
