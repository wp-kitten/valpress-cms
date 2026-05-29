<?php

namespace App\Http\Controllers\Admin;

use App\Core\ThemeManager;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use ZipArchive;

class ThemeController extends Controller
{
    protected ThemeManager $themeManager;

    public function __construct( ThemeManager $themeManager )
    {
        $this->themeManager = $themeManager;
    }

    public function index()
    {
        $themes = $this->themeManager->getThemes();
        $activeTheme = $this->themeManager->getActiveTheme();
        $updateInfo = get_option( 'valpress_update_info' );
        $themeUpdates = $updateInfo[ 'theme_updates' ] ?? [];

        foreach ( $themes as $slug => &$theme ) {
            $theme[ 'active' ] = ( $activeTheme === $slug );
            $theme[ 'update' ] = collect( $themeUpdates )->firstWhere( 'slug', $slug );
        }

        // Sort: active first, then by name
        uasort( $themes, function ( $a, $b ) {
            if ( $a[ 'active' ] && !$b[ 'active' ] ) {
                return -1;
            }
            if ( !$a[ 'active' ] && $b[ 'active' ] ) {
                return 1;
            }
            return strcasecmp( $a[ 'Name' ] ?? '', $b[ 'Name' ] ?? '' );
        } );

        return view( 'admin.themes.index', compact( 'themes', 'activeTheme' ) );
    }

    public function activate( $slug )
    {
        $themePath = public_path( 'themes/' . $slug );
        $validation = $this->themeManager->validate( $themePath );
        if ( $validation !== true ) {
            return redirect()->back()->with( 'error', __( 'Theme activation failed: ' ) . implode( ', ', $validation ) );
        }

        if ( $this->themeManager->setActiveTheme( $slug ) ) {
            return redirect()->back()->with( 'success', __( 'Theme activated successfully.' ) );
        }
        return redirect()->back()->with( 'error', __( 'Failed to activate theme.' ) );
    }

    public function upload( Request $request )
    {
        $request->validate( [
            'theme_zip' => 'required|file|mimes:zip|max:10240', // 10MB max for themes
        ] );

        $file = $request->file( 'theme_zip' );
        $zip = new ZipArchive;
        $res = $zip->open( $file->getRealPath() );

        if ( $res === true ) {
            $themesPath = public_path( 'themes' );

            // Extract to a temporary directory first to check structure
            $tempPath = storage_path( 'app/temp_theme_' . time() );
            $zip->extractTo( $tempPath );
            $zip->close();

            $directories = File::directories( $tempPath );
            if ( count( $directories ) === 1 ) {
                $themeDir = $directories[ 0 ];
                $slug = basename( $themeDir );

                // Validate before installation
                $validation = $this->themeManager->validate( $themeDir );
                if ( $validation !== true ) {
                    File::deleteDirectory( $tempPath );
                    return redirect()->back()->with( 'error', __( 'Theme validation failed: ' ) . implode( ', ', $validation ) );
                }

                // A theme should at least have index.blade.php or config.php
                if ( File::exists( $themeDir . '/index.blade.php' ) || File::exists( $themeDir . '/config.php' ) ) {
                    File::copyDirectory( $themeDir, $themesPath . '/' . $slug );
                    File::deleteDirectory( $tempPath );
                    return redirect()->back()->with( 'success', __( 'Theme uploaded successfully.' ) );
                }
            }

            File::deleteDirectory( $tempPath );
            return redirect()->back()->with( 'error', __( 'Invalid theme structure. The zip should contain a single folder with theme files.' ) );
        }
        else {
            return redirect()->back()->with( 'error', __( 'Could not open zip file.' ) );
        }
    }

    public function destroy( $slug )
    {
        if ( $this->themeManager->getActiveTheme() === $slug ) {
            return redirect()->back()->with( 'error', __( 'Cannot delete the active theme.' ) );
        }

        $themePath = public_path( 'themes/' . $slug );
        if ( File::exists( $themePath ) ) {
            File::deleteDirectory( $themePath );
            return redirect()->back()->with( 'success', __( 'Theme deleted successfully.' ) );
        }

        return redirect()->back()->with( 'error', __( 'Theme not found.' ) );
    }
}
