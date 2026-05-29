<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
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

    public function test_admin_can_see_general_settings()
    {
        $this->actingAs( $this->user );

        $response = $this->get( route( 'admin.settings.index', [ 'tab' => 'general' ] ) );

        $response->assertStatus( 200 );
        $response->assertSee( 'General' );
        $response->assertSee( 'site_title' );
    }

    public function test_admin_can_see_membership_settings()
    {
        $this->actingAs( $this->user );

        $response = $this->get( route( 'admin.settings.index', [ 'tab' => 'membership' ] ) );

        $response->assertStatus( 200 );
        $response->assertSee( 'Membership' );
        $response->assertSee( 'registration_enabled' );
    }

    public function test_admin_can_see_writing_settings()
    {
        $this->actingAs( $this->user );

        $response = $this->get( route( 'admin.settings.index', [ 'tab' => 'writing' ] ) );

        $response->assertStatus( 200 );
        $response->assertSee( 'Writing' );
    }

    public function test_admin_can_update_general_settings()
    {
        $this->actingAs( $this->user );

        $response = $this->post( route( 'admin.settings.update', [ 'tab' => 'general' ] ), [
            'site_title' => 'New Site Title',
            'admin_email' => 'new@example.com',
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i',
            'enable_maintenance_mode' => '1',
        ] );

        $response->assertRedirect();
        $this->assertEquals( 'New Site Title', Setting::get( 'site_title' ) );
        $this->assertEquals( '1', Setting::get( 'enable_maintenance_mode' ) );
    }

    public function test_admin_can_update_membership_settings()
    {
        $this->actingAs( $this->user );

        $response = $this->post( route( 'admin.settings.update', [ 'tab' => 'membership' ] ), [
            'registration_enabled' => '1',
            'require_email_confirmation' => '1',
            'default_role' => 'editor',
        ] );

        $response->assertRedirect();
        $this->assertEquals( '1', Setting::get( 'registration_enabled' ) );
        $this->assertEquals( '1', Setting::get( 'require_email_confirmation' ) );
        $this->assertEquals( 'editor', Setting::get( 'default_role' ) );
    }

    public function test_admin_can_update_writing_settings()
    {
        $this->actingAs( $this->user );

        $response = $this->post( route( 'admin.settings.update', [ 'tab' => 'writing' ] ), [
            'posts_per_page' => '20',
        ] );

        $response->assertRedirect();
        $this->assertEquals( '20', Setting::get( 'posts_per_page' ) );
    }
}
