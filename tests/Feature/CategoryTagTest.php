<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTagTest extends TestCase
{
    use RefreshDatabase;

    public function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_post_can_have_categories()
    {
        $post = Post::factory()->create( [ 'post_type' => 'post' ] );
        $category = Category::create( [
            'name' => 'News',
            'slug' => 'news',
        ] );

        $post->categories()->attach( $category );

        $this->assertCount( 1, $post->categories );
        $this->assertEquals( 'News', $post->categories->first()->name );
    }

    public function test_post_can_have_tags()
    {
        $post = Post::factory()->create( [ 'post_type' => 'post' ] );
        $tag = Tag::create( [
            'name' => 'Tutorial',
            'slug' => 'tutorial',
        ] );

        $post->tags()->attach( $tag );

        $this->assertCount( 1, $post->tags );
        $this->assertEquals( 'Tutorial', $post->tags->first()->name );
    }

    public function test_categories_are_hierarchical()
    {
        $parent = Category::create( [
            'name' => 'Parent',
            'slug' => 'parent',
        ] );

        $child = Category::create( [
            'name' => 'Child',
            'slug' => 'child',
            'parent_id' => $parent->id,
        ] );

        $this->assertEquals( $parent->id, $child->parent->id );
        $this->assertCount( 1, $parent->children );
        $this->assertEquals( 'Child', $parent->children->first()->name );
    }
}
