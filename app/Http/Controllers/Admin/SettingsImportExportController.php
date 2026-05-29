<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\JsonTransfer;
use Illuminate\Http\Request;
use RuntimeException;

class SettingsImportExportController extends Controller
{
    /**
     * Export all application settings as a JSON download.
     */
    public function export()
    {
        $settings = Setting::all()->pluck( 'setting_value', 'setting_key' )->toArray();

        // Cast numeric-looking strings to numbers for nicer JSON
        foreach ( $settings as $key => &$value ) {
            if ( is_string( $value ) && is_numeric( $value ) ) {
                // Keep integers as int, floats as float
                $value = ( str_contains( $value, '.' ) ) ? (float)$value : (int)$value;
            }
        }
        unset( $value );

        return JsonTransfer::makeJsonDownload( $settings, 'valpress-settings' );
    }

    /**
     * Import settings from a JSON file upload.
     */
    public function import( Request $request )
    {
        try {
            $data = JsonTransfer::getJsonFromUpload( $request );

            foreach ( $data as $key => $value ) {
                // Only import scalar values to avoid unexpected structures
                if ( is_scalar( $value ) || $value === null ) {
                    Setting::set( $key, $value );
                }
            }

            return back()->with( 'success', __( 'Settings imported successfully.' ) );
        }
        catch ( RuntimeException $e ) {
            return back()->with( 'error', $e->getMessage() );
        }
    }
}
