<?php

namespace App\Http\Controllers\Admin;

use App\Core\PluginManager;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use ZipArchive;

class PluginController extends Controller
{
    protected PluginManager $pluginManager;

    public function __construct( PluginManager $pluginManager )
    {
        $this->pluginManager = $pluginManager;
    }

    public function index()
    {
        $plugins = $this->pluginManager->getPlugins();
        $updateInfo = get_option( 'valpress_update_info' );
        $pluginUpdates = $updateInfo[ 'plugin_updates' ] ?? [];

        foreach ( $plugins as $slug => &$plugin ) {
            $plugin[ 'active' ] = $this->pluginManager->isActive( $slug );
            $plugin[ 'update' ] = collect( $pluginUpdates )->firstWhere( 'slug', $slug );
        }

        // Sort: active first, then by name
        uasort( $plugins, function ( $a, $b ) {
            if ( $a[ 'active' ] && !$b[ 'active' ] ) {
                return -1;
            }
            if ( !$a[ 'active' ] && $b[ 'active' ] ) {
                return 1;
            }
            return strcasecmp( $a[ 'Name' ], $b[ 'Name' ] );
        } );

        return view( 'admin.plugins.index', compact( 'plugins' ) );
    }

    public function activate( $slug )
    {
        $validation = $this->pluginManager->validate( $slug );
        if ( $validation !== true ) {
            return redirect()->back()->with( 'error', __( 'Plugin activation failed: ' ) . implode( ', ', $validation ) );
        }

        if ( $this->pluginManager->activate( $slug ) ) {
            return redirect()->back()->with( 'success', __( 'Plugin activated successfully.' ) );
        }
        return redirect()->back()->with( 'error', __( 'Failed to activate plugin.' ) );
    }

    public function deactivate( $slug )
    {
        if ( $this->pluginManager->deactivate( $slug ) ) {
            return redirect()->back()->with( 'success', __( 'Plugin deactivated successfully.' ) );
        }
        return redirect()->back()->with( 'error', __( 'Failed to deactivate plugin.' ) );
    }

    public function upload( Request $request )
    {
        $request->validate( [
            'plugin_zip' => 'required|file|mimes:zip|max:5120', // 5MB max
        ] );

        $file = $request->file( 'plugin_zip' );
        $zip = new ZipArchive();
        $res = $zip->open( $file->getRealPath() );

        if ( $res === true ) {
            $pluginsPath = public_path( 'plugins' );

            // Extract to a temporary directory first to check structure
            $tempPath = storage_path( 'app/temp_plugin_' . time() );
            $zip->extractTo( $tempPath );
            $zip->close();

            $directories = File::directories( $tempPath );
            if ( count( $directories ) === 1 ) {
                $pluginDir = $directories[ 0 ];
                $slug = basename( $pluginDir );

                // Validate before installation
                $validation = $this->pluginManager->validate( $pluginDir );
                if ( $validation !== true ) {
                    File::deleteDirectory( $tempPath );
                    return redirect()->back()->with( 'error', __( 'Plugin validation failed: ' ) . implode( ', ', $validation ) );
                }

                if ( File::exists( $pluginDir . '/plugin.php' ) ) {
                    File::copyDirectory( $pluginDir, $pluginsPath . '/' . $slug );
                    File::deleteDirectory( $tempPath );
                    return redirect()->back()->with( 'success', __( 'Plugin uploaded successfully.' ) );
                }
            }
            else {
                // Check if plugin.php is in the root of the zip
                if ( File::exists( $tempPath . '/plugin.php' ) ) {
                    // This is probably a plugin without a containing folder in zip,
                    // which is not ideal but we can handle it if we want to enforce structure.
                    // For now, let's assume it should have a folder.
                    File::deleteDirectory( $tempPath );
                    return redirect()->back()->with( 'error', __( 'Invalid plugin structure. The zip should contain a single folder with a plugin.php file.' ) );
                }
            }

            File::deleteDirectory( $tempPath );
            return redirect()->back()->with( 'error', __( 'Invalid plugin structure.' ) );
        }
        else {
            return redirect()->back()->with( 'error', __( 'Could not open zip file.' ) );
        }
    }

    public function destroy( $slug )
    {
        if ( $this->pluginManager->isActive( $slug ) ) {
            return redirect()->back()->with( 'error', __( 'Cannot delete an active plugin. Please deactivate it first.' ) );
        }

        if ( $this->pluginManager->uninstall( $slug ) ) {
            $pluginPath = public_path( 'plugins/' . $slug );
            if ( File::exists( $pluginPath ) ) {
                File::deleteDirectory( $pluginPath );
            }
            return redirect()->back()->with( 'success', __( 'Plugin uninstalled and deleted successfully.' ) );
        }

        return redirect()->back()->with( 'error', __( 'Failed to uninstall plugin.' ) );
    }

    public function updateSettings( Request $request, $slug )
    {
        $settings = $request->get( 'settings', [] );
        update_option( "plugin_{$slug}_settings", $settings );

        return redirect()->back()->with( 'success', __( 'Plugin settings updated successfully.' ) );
    }
}
