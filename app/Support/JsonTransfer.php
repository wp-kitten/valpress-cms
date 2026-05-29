<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use RuntimeException;

class JsonTransfer
{
    /**
     * Build a JSON download response with a conventional filename.
     *
     * @param mixed $data Data to encode as JSON
     * @param string $filenameBase Base name without date or extension, e.g. "valpress-settings"
     */
    public static function makeJsonDownload( mixed $data, string $filenameBase )
    {
        $json = json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );

        return Response::make( $json, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . $filenameBase . '-' . date( 'Y-m-d' ) . '.json"',
        ] );
    }

    /**
     * Validate and parse an uploaded JSON file.
     *
     * @param Request $request
     * @param string $field The file input name; defaults to 'import_file'
     * @return array             Decoded associative array
     * @throws RuntimeException  When JSON is invalid or not an object/array
     */
    public static function getJsonFromUpload( Request $request, string $field = 'import_file' ): array
    {
        $request->validate( [
            $field => 'required|file|mimes:json',
        ] );

        $file = $request->file( $field );
        $content = file_get_contents( $file->getRealPath() );
        $data = json_decode( $content, true );

        if ( !is_array( $data ) ) {
            throw new RuntimeException( __( 'Invalid JSON file.' ) );
        }

        return $data;
    }
}
