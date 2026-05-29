<?php

namespace Themes\ValpressDefault\Tests\Feature;

use App\Core\ThemeManager;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ChildThemeTest extends TestCase
{
    protected ThemeManager $themeManager;

    public function setUp(): void
    {
        parent::setUp();

        $this->themeManager = app( ThemeManager::class );

        // Ensure themes exist
        if ( !File::exists( public_path( 'themes/valpress-default' ) ) ) {
            $this->markTestSkipped( 'valpress-default theme not found' );
        }
        if ( !File::exists( public_path( 'themes/valpress-child' ) ) ) {
            $this->markTestSkipped( 'valpress-child theme not found' );
        }
    }

    public function test_activating_child_theme_sets_parent_as_active_theme()
    {
        $this->themeManager->setActiveTheme( 'valpress-child' );

        $this->assertEquals( 'valpress-default', get_option( 'active_theme' ) );
        $this->assertEquals( 'valpress-child', get_option( 'active_child_theme' ) );
        $this->assertEquals( 'valpress-child', $this->themeManager->getActiveTheme() );

        // Check if getThemes() correctly identifies active theme
        $themes = $this->themeManager->getThemes();
        $this->assertTrue( $themes[ 'valpress-child' ][ 'active' ] );
    }

    public function test_themes_listing_filters_out_parent_when_child_exists()
    {
        $themes = $this->themeManager->getThemes();

        $this->assertArrayHasKey( 'valpress-child', $themes );
        $this->assertArrayNotHasKey( 'valpress-default', $themes );
    }

    public function test_activating_parent_directly_if_it_has_child_is_discouraged_but_we_check_logic()
    {
        // If we activate valpress-default, active_child_theme should be cleared
        $this->themeManager->setActiveTheme( 'valpress-default' );

        $this->assertEquals( 'valpress-default', get_option( 'active_theme' ) );
        $this->assertTrue( empty( get_option( 'active_child_theme' ) ) );

        // Check if getThemes() correctly identifies active theme
        $themes = $this->themeManager->getThemes( true ); // Include parents to check default
        $this->assertTrue( $themes[ 'valpress-default' ][ 'active' ] );
    }
}
