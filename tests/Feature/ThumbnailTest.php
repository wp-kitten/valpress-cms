<?php

namespace Tests\Feature;

use App\Core\PluginManager;
use App\Core\ThemeManager;
use Tests\TestCase;

class ThumbnailTest extends TestCase
{
    public function test_plugin_manager_returns_default_thumbnail()
    {
        $pluginManager = new PluginManager();
        $plugins = $pluginManager->getPlugins();

        foreach ( $plugins as $plugin ) {
            $this->assertNotNull( $plugin[ 'thumbnail' ] );
        }
    }

    public function test_theme_manager_returns_default_thumbnail()
    {
        $themeManager = new ThemeManager();
        $themes = $themeManager->getThemes();

        foreach ( $themes as $theme ) {
            $this->assertNotNull( $theme[ 'thumbnail' ] );
            // valpress-default should have screenshot.svg
            if ( $theme[ 'Slug' ] === 'valpress-default' ) {
                $this->assertStringContainsString( 'screenshot.svg', $theme[ 'thumbnail' ] );
            }
        }
    }
}
