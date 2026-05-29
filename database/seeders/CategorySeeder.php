<?php

namespace Database\Seeders;

use App\Core\ValPress;
use App\Models\Category;
use App\Models\PostType;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        if ( ValPress::appHasCategories() ) {
            return;
        }

        $postType = PostType::query()->where( 'slug', 'post' )->first();

        if ( $postType && !Category::query()->where( 'slug', 'uncategorized' )->where( 'post_type_id', $postType->id )->exists() ) {
            Category::create( [
                'name' => __( 'Uncategorized' ),
                'slug' => 'uncategorized',
                'description' => __( 'Default category' ),
                'post_type_id' => $postType->id,
            ] );
        }
    }
}
