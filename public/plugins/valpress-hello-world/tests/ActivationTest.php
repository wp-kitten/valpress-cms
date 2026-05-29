<?php

namespace Plugins\HelloWorld\Tests;

use App\Core\PluginManager;
use Tests\TestCase;

class ActivationTest extends TestCase
{
    protected PluginManager $pluginManager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pluginManager = app( PluginManager::class );

        // Ensure the plugin is deactivated before each test
        if ( $this->pluginManager->isActive( 'valpress-hello-world' ) ) {
            $this->pluginManager->deactivate( 'valpress-hello-world' );
        }
    }

    public function test_plugin_can_be_activated_successfully()
    {
        $result = $this->pluginManager->activate( 'valpress-hello-world' );

        $this->assertTrue( $result );
        $this->assertTrue( $this->pluginManager->isActive( 'valpress-hello-world' ) );
    }

    public function test_plugin_can_be_deactivated_successfully()
    {
        $this->pluginManager->activate( 'valpress-hello-world' );

        $result = $this->pluginManager->deactivate( 'valpress-hello-world' );

        $this->assertTrue( $result );
        $this->assertFalse( $this->pluginManager->isActive( 'valpress-hello-world' ) );
    }
}
