<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrator
{
    /**
     * Handle an incoming request.
     *
     * @param Closure(Request): (Response) $next
     */
    public function handle( Request $request, Closure $next ): Response
    {
        if ( !vp_is_administrator() ) {
            abort( 403, __( 'You do not have permission to perform this action.' ) );
        }

        return $next( $request );
    }
}
