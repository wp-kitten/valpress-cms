<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;

class UnderMaintenanceController extends Controller
{
    public function maintenance()
    {
        if ( !is_under_maintenance() ) {
            return redirect()->to( '/' );
        }

        $title = get_setting( 'maintenance_title', __( 'We’ll be back soon!' ) );
        $content = get_setting( 'maintenance_message', __( 'Sorry for the inconvenience but we’re performing some maintenance at the moment. We’ll be back online shortly!' ) );

        return view( 'errors.maintenance', compact( 'title', 'content' ) );
    }
}
