<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_is_accessible_when_enabled()
    {
        Setting::set( 'registration_enabled', '1' );

        $response = $this->get( '/register' );

        $response->assertStatus( 200 );
        $response->assertSee( 'Create a new account' );
    }

    public function test_registration_page_returns_404_when_disabled()
    {
        Setting::set( 'registration_enabled', '0' );

        $response = $this->get( '/register' );

        $response->assertStatus( 404 );
    }

    public function test_registration_page_returns_404_when_setting_is_null()
    {
        // Delete the setting or set it to null if possible. Setting::set might not support deleting.
        // But the check in RegisterController handles null/false-y values.
        Setting::where( 'setting_key', 'registration_enabled' )->delete();

        $response = $this->get( '/register' );

        $response->assertStatus( 404 );
    }

    public function test_registration_link_is_visible_on_login_page_when_enabled()
    {
        Setting::set( 'registration_enabled', '1' );

        $response = $this->get( '/login' );

        $response->assertStatus( 200 );
        $response->assertSee( 'Register here' );
    }

    public function test_registration_link_is_hidden_on_login_page_when_disabled()
    {
        Setting::set( 'registration_enabled', '0' );

        $response = $this->get( '/login' );

        $response->assertStatus( 200 );
        $response->assertDontSee( 'Register here' );
    }

    public function test_registration_submission_fails_when_disabled()
    {
        Setting::set( 'registration_enabled', '0' );

        $response = $this->post( '/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ] );

        $response->assertStatus( 404 );
    }
}
