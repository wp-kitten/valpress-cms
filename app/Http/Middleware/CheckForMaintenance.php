<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckForMaintenance
{
    /**
     * Handle an incoming request.
     */
    public function handle( Request $request, Closure $next )
    {
        if ( !is_under_maintenance() ) {
            return $next( $request );
        }

        // Allow access to admin area and authentication routes
        if ( $request->is( 'admin*' ) || $request->is( 'login' ) || $request->is( 'logout' ) || $request->is( 'register' ) || $request->is( 'password/*' ) || $request->is( 'maintenance' ) ) {
            return $next( $request );
        }

        // Allow administrators to see the frontend
        if ( auth()->check() && auth()->user()->hasRole( 'administrator' ) ) {
            return $next( $request );
        }

        // Redirect to the maintenance page
        return redirect()->route( 'app.maintenance' );
    }
}
