<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UpdateLogController extends Controller
{
    public function index( Request $request )
    {
        abort_unless( valpress()->isTestDbConfigured(), 403 );

        $type = $request->get( 'type', 'update' );
        $productFilter = $request->get( 'product', 'all' );
        $optionName = ( $type === 'verification' ) ? 'valpress_verification_log' : 'valpress_update_process_log';

        $log = get_option( $optionName, [] );

        if ( $productFilter !== 'all' ) {
            $log = array_filter( $log, function ( $entry ) use ( $productFilter ) {
                return ( $entry[ 'context' ][ 'product_type' ] ?? '' ) === $productFilter;
            } );
        }

        return view( 'admin.settings.update-log', compact( 'log', 'type', 'productFilter' ) );
    }

    public function export( Request $request )
    {
        abort_unless( valpress()->isTestDbConfigured(), 403 );

        $format = $request->get( 'format', 'json' );
        $type = $request->get( 'type', 'update' );
        $productFilter = $request->get( 'product', 'all' );
        $optionName = ( $type === 'verification' ) ? 'valpress_verification_log' : 'valpress_update_process_log';

        $log = get_option( $optionName, [] );

        if ( $productFilter !== 'all' ) {
            $log = array_filter( $log, function ( $entry ) use ( $productFilter ) {
                return ( $entry[ 'context' ][ 'product_type' ] ?? '' ) === $productFilter;
            } );
            $log = array_values( $log );
        }

        if ( $format === 'csv' ) {
            return $this->exportCsv( $log, $type, $productFilter );
        }

        $filename = $type . ( $productFilter !== 'all' ? '_' . $productFilter : '' ) . '_log_' . now()->format( 'Ymd_His' ) . '.json';

        return response()->json( $log )
            ->header( 'Content-Disposition', 'attachment; filename="' . $filename . '"' );
    }

    protected function exportCsv( array $log, string $type, string $productFilter = 'all' ): StreamedResponse
    {
        $filename = $type . ( $productFilter !== 'all' ? '_' . $productFilter : '' ) . '_log_' . now()->format( 'Ymd_His' ) . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ( $log ) {
            $file = fopen( 'php://output', 'w' );
            fputcsv( $file, [ 'Timestamp', 'Level', 'Message', 'Context' ] );

            foreach ( $log as $entry ) {
                fputcsv( $file, [
                    $entry[ 'timestamp' ],
                    strtoupper( $entry[ 'level' ] ),
                    $entry[ 'message' ],
                    json_encode( $entry[ 'context' ] ),
                ] );
            }

            fclose( $file );
        };

        return response()->stream( $callback, 200, $headers );
    }
}
