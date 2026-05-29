<?php

namespace Tests\Unit;

use App\Core\Hooks;
use App\Core\PostType;
use ReflectionProperty;
use Tests\TestCase;

class PostTypeTest extends TestCase
{
    protected function shouldSeedPostTypes(): bool
    {
        return false;
    }

    public function setUp(): void
    {
        parent::setUp();
        // Reset post types
        $reflection = new ReflectionProperty( PostType::class, 'post_types' );
        $reflection->setAccessible( true );
        $reflection->setValue( null, [] );

        // Reset hooks too as register calls do_action
        $reflectionActions = new ReflectionProperty( Hooks::class, 'actions' );
        $reflectionActions->setAccessible( true );
        $reflectionActions->setValue( null, [] );
    }

    public function test_register_post_type()
    {
        $args = [
            'labels' => [ 'name' => 'Books' ],
            'public' => true,
        ];

        PostType::register( 'book', $args );

        $this->assertTrue( PostType::exists( 'book' ) );
        $this->assertEquals( 'Books', PostType::get( 'book' )[ 'labels' ][ 'name' ] );
    }

    public function test_register_post_type_defaults()
    {
        PostType::register( 'movie' );

        $data = PostType::get( 'movie' );
        $this->assertTrue( $data[ 'public' ] );
        $this->assertEquals( 'Movies', $data[ 'labels' ][ 'name' ] );
    }

    public function test_all_post_types()
    {
        PostType::register( 'post' );
        PostType::register( 'page' );

        $all = PostType::all();
        $this->assertTrue( isset( $all[ 'post' ] ) );
        $this->assertTrue( isset( $all[ 'page' ] ) );
    }
}
