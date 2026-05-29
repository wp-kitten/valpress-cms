<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param Closure(Request): (Response) $next
     */
    public function handle( Request $request, Closure $next, string $permission ): Response
    {
        if ( !$request->user() ) {
            abort( 401 );
        }

        // Administrator role bypasses all permission checks
        if ( $request->user()->hasRole( 'administrator' ) ) {
            return $next( $request );
        }

        if ( !$request->user()->hasPermission( $permission ) ) {
            abort( 403, __( 'You do not have permission to perform this action.' ) );
        }

        return $next( $request );
    }
}
