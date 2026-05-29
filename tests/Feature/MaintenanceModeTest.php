<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    public function setUp(): void
    {
        parent::setUp();
        // Create the administrator role
        $this->adminRole = Role::create( [
            'name' => 'Administrator',
            'slug' => 'administrator',
        ] );

        // Create an administrator
        $this->admin = User::factory()->create();
        $this->admin->roles()->attach( $this->adminRole );
    }

    public function test_guests_are_redirected_to_maintenance_page_when_enabled()
    {
        Setting::set( 'enable_maintenance_mode', '1' );

        $response = $this->get( '/' );
        $response->assertRedirect( route( 'app.maintenance' ) );

        $response = $this->get( '/maintenance' );
        $response->assertStatus( 200 );
        $response->assertSee( 'We’ll be back soon!' );
    }

    public function test_guests_can_access_site_when_maintenance_disabled()
    {
        Setting::set( 'enable_maintenance_mode', '0' );

        $response = $this->get( '/' );
        $response->assertStatus( 200 );
    }

    public function test_admins_can_access_frontend_when_maintenance_enabled()
    {
        Setting::set( 'enable_maintenance_mode', '1' );

        $this->actingAs( $this->admin );

        $response = $this->get( '/' );
        // Should not be redirected to maintenance
        $response->assertStatus( 200 );
    }

    public function test_admin_area_is_accessible_when_maintenance_enabled()
    {
        Setting::set( 'enable_maintenance_mode', '1' );

        $this->actingAs( $this->admin );
        $response = $this->get( '/admin' );
        // It might redirect if there are other middlewares, but it should not be blocked by CheckForMaintenance
        $response->assertStatus( 200 );
    }

    public function test_login_page_is_accessible_when_maintenance_enabled()
    {
        Setting::set( 'enable_maintenance_mode', '1' );

        $response = $this->get( '/login' );
        $response->assertStatus( 200 );
    }
}
