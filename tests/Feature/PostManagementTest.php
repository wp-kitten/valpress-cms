<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostManagementTest extends TestCase
{
    use RefreshDatabase;

    public function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(
            [ 'slug' => 'administrator' ],
            [ 'name' => 'Administrator' ]
        );
        $this->user = User::factory()->create();
        $this->user->assignRole( 'administrator' );
    }

    public function test_admin_can_see_posts_list()
    {
        $this->actingAs( $this->user );

        Post::factory()->count( 3 )->create( [ 'post_type' => 'post' ] );

        $response = $this->get( route( 'admin.posts.index' ) );

        $response->assertStatus( 200 );
        $response->assertViewHas( 'posts' );
    }

    public function test_admin_can_store_post()
    {
        $this->actingAs( $this->user );

        $postData = [
            'post_title' => 'New Test Post',
            'post_type' => 'post',
            'post_status' => 'publish',
            'comment_status' => 'open',
            'post_content_blocks' => json_encode( [
                [ 'type' => 'heading', 'content' => 'Hello World' ],
                [ 'type' => 'text', 'content' => 'This is a test block' ],
            ] ),
        ];

        $response = $this->post( route( 'admin.posts.store' ), $postData );

        $response->assertRedirect();
        $this->assertDatabaseHas( 'posts', [
            'post_title' => 'New Test Post',
            'post_content' => $postData[ 'post_content_blocks' ],
        ] );
    }

    public function test_admin_can_autosave_post()
    {
        $this->actingAs( $this->user );

        $autosaveData = [
            'post_title' => 'Autosave Test',
            'post_type' => 'post',
            'comment_status' => 'open',
            'post_content_blocks' => json_encode( [
                [ 'type' => 'text', 'content' => 'Autosave content' ],
            ] ),
        ];

        $response = $this->post( route( 'admin.posts.autosave' ), $autosaveData );

        $response->assertJson( [ 'success' => true ] );
        $this->assertDatabaseHas( 'posts', [
            'post_title' => 'Autosave Test',
            'post_status' => 'draft',
        ] );
    }

    public function test_autosave_updates_existing_post()
    {
        $this->actingAs( $this->user );
        $post = Post::factory()->create( [ 'post_title' => 'Original Title' ] );

        $autosaveData = [
            'id' => $post->id,
            'post_title' => 'Updated via Autosave',
            'post_type' => 'post',
            'post_content_blocks' => $post->post_content,
        ];

        $response = $this->post( route( 'admin.posts.autosave' ), $autosaveData );

        $response->assertJson( [ 'success' => true ] );
        $this->assertDatabaseHas( 'posts', [
            'id' => $post->id,
            'post_title' => 'Updated via Autosave',
        ] );
    }

    public function test_admin_can_bulk_delete_posts()
    {
        $this->actingAs( $this->user );
        $posts = Post::factory()->count( 3 )->create();
        $ids = $posts->pluck( 'id' )->toArray();

        $response = $this->post( route( 'admin.posts.bulk' ), [
            'action' => 'delete',
            'ids' => $ids,
        ] );

        $response->assertRedirect();
        foreach ( $ids as $id ) {
            $this->assertSoftDeleted( 'posts', [ 'id' => $id ] );
        }
    }

    public function test_admin_can_delete_single_post()
    {
        $this->actingAs( $this->user );
        $post = Post::factory()->create();

        $response = $this->delete( route( 'admin.posts.destroy', $post->id ) );

        $response->assertRedirect();
        $this->assertSoftDeleted( 'posts', [ 'id' => $post->id ] );
    }

    public function test_admin_can_bulk_delete_posts_with_delete_method()
    {
        $this->actingAs( $this->user );
        $posts = Post::factory()->count( 3 )->create();
        $ids = $posts->pluck( 'id' )->toArray();

        // Simulate what happened in the issue: DELETE request to bulk route
        $response = $this->delete( route( 'admin.posts.bulk' ), [
            'action' => 'delete',
            'ids' => $ids,
        ] );

        $response->assertRedirect();
        foreach ( $ids as $id ) {
            $this->assertSoftDeleted( 'posts', [ 'id' => $id ] );
        }
    }
}
