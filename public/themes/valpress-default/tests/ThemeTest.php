<?php

namespace Themes\Tests\ValPressDefault;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_loads_correctly()
    {
        $response = $this->get( route( 'home' ) );
        $response->assertStatus( 200 );
        $response->assertSee( 'ValPress' );
    }

    public function test_blog_page_loads_correctly()
    {
        $response = $this->get( route( 'blog' ) );
        $response->assertStatus( 200 );
    }
}
