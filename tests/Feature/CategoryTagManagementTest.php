<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTagManagementTest extends TestCase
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

    public function test_admin_can_see_categories_list()
    {
        $this->actingAs( $this->user );

        Category::create( [ 'name' => 'News', 'slug' => 'news' ] );

        $response = $this->get( route( 'admin.categories.index' ) );

        $response->assertStatus( 200 );
        $response->assertSee( 'News' );
    }

    public function test_admin_can_create_category()
    {
        $this->actingAs( $this->user );
        $data = [
            'name' => 'New Category',
            'slug' => 'new-category',
            'description' => 'A new category description',
        ];

        $response = $this->post( route( 'admin.categories.store' ), $data );

        $response->assertRedirect();
        $this->assertDatabaseHas( 'categories', [ 'name' => 'New Category' ] );
    }

    public function test_admin_can_update_category()
    {
        $this->actingAs( $this->user );
        $category = Category::create( [ 'name' => 'Old Name', 'slug' => 'old-name' ] );

        $data = [
            'name' => 'Updated Name',
            'slug' => 'updated-name',
        ];

        $response = $this->put( route( 'admin.categories.update', $category->id ), $data );

        $response->assertRedirect();
        $this->assertDatabaseHas( 'categories', [ 'id' => $category->id, 'name' => 'Updated Name' ] );
    }

    public function test_admin_can_delete_category()
    {
        $this->actingAs( $this->user );
        $category = Category::create( [ 'name' => 'Delete Me', 'slug' => 'delete-me' ] );

        $response = $this->delete( route( 'admin.categories.destroy', $category->id ) );

        $response->assertRedirect();
        $this->assertDatabaseMissing( 'categories', [ 'id' => $category->id ] );
    }

    public function test_admin_can_see_tags_list()
    {
        $this->actingAs( $this->user );
        Tag::create( [ 'name' => 'Tutorial', 'slug' => 'tutorial' ] );

        $response = $this->get( route( 'admin.tags.index' ) );

        $response->assertStatus( 200 );
        $response->assertSee( 'Tutorial' );
    }

    public function test_admin_can_create_tag()
    {
        $this->actingAs( $this->user );
        $data = [
            'name' => 'New Tag',
            'slug' => 'new-tag',
        ];

        $response = $this->post( route( 'admin.tags.store' ), $data );

        $response->assertRedirect();
        $this->assertDatabaseHas( 'tags', [ 'name' => 'New Tag' ] );
    }

    public function test_admin_can_update_tag()
    {
        $this->actingAs( $this->user );
        $tag = Tag::create( [ 'name' => 'Old Tag', 'slug' => 'old-tag' ] );

        $data = [
            'name' => 'Updated Tag',
            'slug' => 'updated-tag',
        ];

        $response = $this->put( route( 'admin.tags.update', $tag->id ), $data );

        $response->assertRedirect();
        $this->assertDatabaseHas( 'tags', [ 'id' => $tag->id, 'name' => 'Updated Tag' ] );
    }

    public function test_admin_can_delete_tag()
    {
        $this->actingAs( $this->user );
        $tag = Tag::create( [ 'name' => 'Delete Tag', 'slug' => 'delete-tag' ] );

        $response = $this->delete( route( 'admin.tags.destroy', $tag->id ) );

        $response->assertRedirect();
        $this->assertDatabaseMissing( 'tags', [ 'id' => $tag->id ] );
    }

    public function test_admin_can_create_category_via_ajax()
    {
        $this->actingAs( $this->user );
        $data = [ 'name' => 'AJAX Cat' ];

        $response = $this->postJson( route( 'admin.categories.ajaxStore' ), $data );

        $response->assertStatus( 200 );
        $response->assertJson( [ 'success' => true ] );
        $this->assertDatabaseHas( 'categories', [ 'name' => 'AJAX Cat' ] );
    }

    public function test_admin_can_create_tag_via_ajax()
    {
        $this->actingAs( $this->user );
        $data = [ 'name' => 'AJAX Tag' ];

        $response = $this->postJson( route( 'admin.tags.ajaxStore' ), $data );

        $response->assertStatus( 200 );
        $response->assertJson( [ 'success' => true ] );
        $this->assertDatabaseHas( 'tags', [ 'name' => 'AJAX Tag' ] );
    }
}
