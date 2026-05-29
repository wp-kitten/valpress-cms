<?php

namespace App\Core;

use App\Models\PostType as PostTypeModel;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class PostType
{
    protected static array $post_types = [];
    protected static bool $loaded_from_db = false;

    protected static function loadFromDb(): void
    {
        if ( static::$loaded_from_db ) {
            return;
        }

        try {
            if ( Schema::hasTable( 'post_types' ) ) {
                $db_types = PostTypeModel::query()->where( 'enabled', true )->get();
                foreach ( $db_types as $type ) {
                    static::register( $type->slug, [
                        'labels' => [
                            'name' => $type->name,
                            'singular_name' => $type->singular_name ?: $type->name,
                        ],
                        'description' => $type->description,
                        'is_core' => $type->is_core,
                        'enabled' => $type->enabled,
                        'menu_icon' => $type->menu_icon,
                        'menu_order' => $type->menu_order,
                        'supports' => $type->supports ?: [ 'title', 'editor', 'thumbnail', 'excerpt' ],
                    ] );
                }
                static::$loaded_from_db = true;
            }
        }
        catch ( Throwable $e ) {
            // Database not ready or table missing
        }
    }

    /**
     * Register a post-type.
     */
    public static function register( string $post_type, array $args = [] ): array
    {
        $defaults = [
            'labels' => [
                'name' => Str::plural( ucfirst( $post_type ) ),
                'singular_name' => ucfirst( $post_type ),
            ],
            'public' => true,
            'has_archive' => true,
            'menu_position' => 5, // Old, maybe keep for compat
            'menu_icon' => 'bi-pin-angle',
            'menu_order' => 5,
            'show_in_menu' => true,
            'supports' => [ 'title', 'editor', 'thumbnail', 'excerpt' ],
            'is_core' => false,
            'enabled' => true,
            'type' => 'post',
        ];

        // Use array_replace_recursive to keep default labels if not provided
        $args = array_replace_recursive( $defaults, $args );
        $args[ 'post_type' ] = $post_type;

        static::$post_types[ $post_type ] = $args;

        // Allow plugins to hook into post-type registration
        do_action( 'registered_post_type', $post_type, $args );

        return $args;
    }

    /**
     * Get all registered post-types.
     */
    public static function all( bool $only_enabled = false ): array
    {
        static::loadFromDb();
        $post_types = static::$post_types;

        // Apply filter to allow plugins to modify the list of all post-types
        $post_types = apply_filters( 'valpress_all_post_types', $post_types );

        if ( $only_enabled ) {
            $post_types = array_filter( $post_types, function ( $args ) {
                return apply_filters( 'valpress_post_type_enabled', $args[ 'enabled' ] ?? true, $args );
            } );
        }

        return $post_types;
    }

    /**
     * Get a specific post-type.
     */
    public static function get( string $post_type )
    {
        static::loadFromDb();
        return static::$post_types[ $post_type ] ?? null;
    }

    /**
     * Check if a post-type is registered.
     */
    public static function exists( string $post_type ): bool
    {
        static::loadFromDb();
        return isset( static::$post_types[ $post_type ] );
    }
}
