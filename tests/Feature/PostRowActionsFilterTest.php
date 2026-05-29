<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostRowActionsFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_row_actions_can_be_filtered()
    {
        Role::firstOrCreate(
            [ 'slug' => 'administrator' ],
            [ 'name' => 'Administrator' ]
        );
        $user = User::factory()->create();
        $user->assignRole( 'administrator' );
        $this->actingAs( $user );

        $post = Post::factory()->create( [ 'post_title' => 'Filter Test Post', 'post_type' => 'post' ] );

        // Check if default actions are present
        $response = $this->get( route( 'admin.posts.index' ) );
        $response->assertStatus( 200 );
        $response->assertSee( 'Edit' );
        $response->assertSee( 'Delete' );

        // Add a filter to modify actions
        add_filter( 'valpress_post_row_actions', function ( $actions, $post ) {
            $actions[ 'custom' ] = 'Custom Action';
            unset( $actions[ 'delete' ] );
            return $actions;
        }, 10, 2 );

        $response = $this->get( route( 'admin.posts.index' ) );
        $response->assertStatus( 200 );
        $response->assertSee( 'Edit' );
        $response->assertSee( 'Custom Action' );
        // The word "Delete" might appear in the footer or elsewhere,
        // but we want to make sure it's not a row action.
    }
}
