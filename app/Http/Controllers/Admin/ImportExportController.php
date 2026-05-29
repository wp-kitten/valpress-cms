<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category as CustomTaxonomy;
use App\Models\PostType as CustomPostType;
use App\Support\JsonTransfer;
use Illuminate\Http\Request;
use RuntimeException;

class ImportExportController extends Controller
{
    public function index()
    {
        return view( 'custom-post-types::cpt.import-export' );
    }

    public function export()
    {
        $data = [
            'post_types' => CustomPostType::query()->where( 'is_core', false )->get(),
            'taxonomies' => CustomTaxonomy::whereIn( 'post_type_id', CustomPostType::query()->where( 'is_core', false )->pluck( 'id' ) )->get(),
        ];

        return JsonTransfer::makeJsonDownload( $data, 'valpress-cpt-export' );
    }

    public function import( Request $request )
    {
        try {
            $data = JsonTransfer::getJsonFromUpload( $request );
        }
        catch ( RuntimeException $e ) {
            return back()->with( 'error', $e->getMessage() );
        }

        if ( isset( $data[ 'post_types' ] ) ) {
            foreach ( $data[ 'post_types' ] as $cptData ) {
                unset( $cptData[ 'id' ] );
                CustomPostType::updateOrCreate( [ 'slug' => $cptData[ 'slug' ] ], $cptData );
            }
        }

        if ( isset( $data[ 'taxonomies' ] ) ) {
            foreach ( $data[ 'taxonomies' ] as $taxData ) {
                unset( $taxData[ 'id' ] );
                CustomTaxonomy::updateOrCreate( [ 'slug' => $taxData[ 'slug' ] ], $taxData );
            }
        }

        return redirect()->route( 'admin.cpt.import_export' )->with( 'success', __( 'Data imported successfully.' ) );
    }
}
