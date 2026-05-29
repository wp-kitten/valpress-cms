<?php

namespace Database\Seeders;

use App\Core\PostType;
use App\Core\ValPress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CorePostTypesSeeder extends Seeder
{
    public function run(): void
    {
        if ( ValPress::appHasPostTypes() ) {
            return;
        }

        // Load default post-types from core config
        $post_types = config( 'valpress.post_types', [] );

        // Allow developers to filter post-types via hooks (e.g., plugins/themes)
        $post_types = apply_filters( 'valpress_post_types', $post_types );

        foreach ( $post_types as $slug => $args ) {
            // Register in-memory for immediate use during seed session
            PostType::register( $slug, $args );

            // Persist to database
            DB::table( 'post_types' )->updateOrInsert(
                [ 'slug' => $slug ],
                [
                    'name' => $args[ 'labels' ][ 'name' ] ?? ucfirst( $slug . 's' ),
                    'singular_name' => $args[ 'labels' ][ 'singular_name' ] ?? ucfirst( $slug ),
                    'description' => $args[ 'description' ] ?? '',
                    'is_core' => $args[ 'is_core' ] ?? false,
                    'enabled' => $args[ 'enabled' ] ?? true,
                    'menu_icon' => $args[ 'menu_icon' ] ?? 'bi-pin-angle',
                    'menu_order' => $args[ 'menu_order' ] ?? 5,
                    'supports' => json_encode( $args[ 'supports' ] ?? [ 'title', 'editor', 'thumbnail', 'excerpt' ] ),
                ]
            );
        }
    }
}
