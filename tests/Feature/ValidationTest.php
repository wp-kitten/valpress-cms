<?php

namespace Tests\Feature;

use App\Core\PluginManager;
use App\Core\ThemeManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ValidationTest extends TestCase
{
    use RefreshDatabase;

    protected $pluginManager;
    protected $themeManager;

    public function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->pluginManager = new PluginManager();
        $this->themeManager = new ThemeManager();
    }

    public function test_plugin_validation_fails_without_config()
    {
        $tempDir = storage_path( 'app/test_plugin_no_config' );
        if ( File::exists( $tempDir ) ) {
            File::deleteDirectory( $tempDir );
        }
        File::makeDirectory( $tempDir, 0755, true );

        $result = $this->pluginManager->validate( $tempDir );

        $this->assertIsArray( $result );
        $this->assertContains( 'The config.php file is missing.', $result );

        File::deleteDirectory( $tempDir );
    }

    public function test_plugin_validation_fails_with_missing_fields()
    {
        $tempDir = storage_path( 'app/test_plugin_missing_fields' );
        if ( File::exists( $tempDir ) ) {
            File::deleteDirectory( $tempDir );
        }
        File::makeDirectory( $tempDir, 0755, true );

        $configContent = "<?php return ['name' => 'Test Plugin'];";
        File::put( $tempDir . '/config.php', $configContent );

        $result = $this->pluginManager->validate( $tempDir );

        $this->assertIsArray( $result );
        // plugin_slug, short_description, long_description, version, author, compat_min, screenshot, thumbnail
        $this->assertCount( 8, $result );

        File::deleteDirectory( $tempDir );
    }

    public function test_plugin_validation_passes_with_correct_config()
    {
        $tempDir = storage_path( 'app/test_plugin_correct' );
        if ( File::exists( $tempDir ) ) {
            File::deleteDirectory( $tempDir );
        }
        File::makeDirectory( $tempDir, 0755, true );

        $configContent = "<?php return [
            'plugin_slug' => 'test_plugin_correct',
            'name' => 'Test Plugin',
            'short_description' => 'Short',
            'long_description' => 'Long',
            'version' => '1.0.0',
            'author' => 'Author',
            'compat_min' => '1.0.0',
            'screenshot' => 'screenshot.png',
            'thumbnail' => 'thumbnail.png'
        ];";
        File::put( $tempDir . '/config.php', $configContent );
        File::put( $tempDir . '/screenshot.png', '' );
        File::put( $tempDir . '/thumbnail.png', '' );

        $result = $this->pluginManager->validate( $tempDir );

        $this->assertTrue( $result );

        File::deleteDirectory( $tempDir );
    }

    public function test_theme_validation_passes_with_correct_config()
    {
        $tempDir = storage_path( 'app/test_theme_correct' );
        if ( File::exists( $tempDir ) ) {
            File::deleteDirectory( $tempDir );
        }
        File::makeDirectory( $tempDir, 0755, true );

        $configContent = "<?php return [
            'name' => 'Test Theme',
            'short_description' => 'Short',
            'long_description' => 'Long',
            'version' => '1.0.0',
            'author' => 'Author',
            'compat_min' => '1.0.0',
            'screenshot' => 'screenshot.png',
            'thumbnail' => 'thumbnail.png'
        ];";
        File::put( $tempDir . '/config.php', $configContent );
        File::put( $tempDir . '/screenshot.png', '' );
        File::put( $tempDir . '/thumbnail.png', '' );

        $result = $this->themeManager->validate( $tempDir );

        $this->assertTrue( $result );

        File::deleteDirectory( $tempDir );
    }

    public function test_plugin_validation_fails_with_unsupported_php_version()
    {
        $tempDir = storage_path( 'app/test_plugin_php_unsup' );
        if ( File::exists( $tempDir ) ) {
            File::deleteDirectory( $tempDir );
        }
        File::makeDirectory( $tempDir, 0755, true );

        $configContent = "<?php return [
            'plugin_slug' => 'test_plugin_php_unsup',
            'name' => 'Test Plugin',
            'short_description' => 'Short',
            'long_description' => 'Long',
            'version' => '1.0.0',
            'author' => 'Author',
            'compat_min' => '1.0.0',
            'screenshot' => 'screenshot.png',
            'thumbnail' => 'thumbnail.png',
            'php_min' => '99.0.0'
        ];";
        File::put( $tempDir . '/config.php', $configContent );
        File::put( $tempDir . '/screenshot.png', '' );
        File::put( $tempDir . '/thumbnail.png', '' );

        $result = $this->pluginManager->validate( $tempDir );

        $this->assertIsArray( $result );
        $this->assertStringContainsString( 'The plugin requires at least PHP version 99.0.0.', $result[ 0 ] );

        File::deleteDirectory( $tempDir );
    }

    public function test_theme_validation_fails_with_unsupported_php_version()
    {
        $tempDir = storage_path( 'app/test_theme_php_unsup' );
        if ( File::exists( $tempDir ) ) {
            File::deleteDirectory( $tempDir );
        }
        File::makeDirectory( $tempDir, 0755, true );

        $configContent = "<?php return [
            'name' => 'Test Theme',
            'short_description' => 'Short',
            'long_description' => 'Long',
            'version' => '1.0.0',
            'author' => 'Author',
            'compat_min' => '1.0.0',
            'screenshot' => 'screenshot.png',
            'thumbnail' => 'thumbnail.png',
            'php_min' => '99.0.0'
        ];";
        File::put( $tempDir . '/config.php', $configContent );
        File::put( $tempDir . '/screenshot.png', '' );
        File::put( $tempDir . '/thumbnail.png', '' );

        $result = $this->themeManager->validate( $tempDir );

        $this->assertIsArray( $result );
        $this->assertStringContainsString( 'The theme requires at least PHP version 99.0.0.', $result[ 0 ] );

        File::deleteDirectory( $tempDir );
    }
}
