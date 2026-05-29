<?php

namespace Tests\Unit;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_post()
    {
        $user = User::factory()->create();
        $post = Post::create( [
            'author_id' => $user->id,
            'post_title' => 'Test Post',
            'post_content' => 'Test Content',
            'post_type' => 'post',
            'post_status' => 'publish',
            'post_slug' => 'test-post',
        ] );

        $this->assertDatabaseHas( 'posts', [
            'id' => $post->id,
            'post_title' => 'Test Post',
        ] );
    }

    public function test_post_belongs_to_author()
    {
        $user = User::factory()->create();
        $post = Post::factory()->create( [ 'author_id' => $user->id ] );

        $this->assertInstanceOf( User::class, $post->author );
        $this->assertEquals( $user->id, $post->author->id );
    }

    public function test_post_meta_operations()
    {
        $post = Post::factory()->create();

        $post->updateMeta( 'test_key', 'test_value' );
        $this->assertEquals( 'test_value', $post->getMeta( 'test_key' ) );

        $post->updateMeta( 'test_key', 'updated_value' );
        $this->assertEquals( 'updated_value', $post->getMeta( 'test_key' ) );
    }
}
