<?php

use App\Providers\HookServiceProvider;
use App\Providers\ModuleServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure( basePath: dirname( __DIR__ ) )
    ->withProviders( [
        ModuleServiceProvider::class,
        HookServiceProvider::class,
    ] )
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware( function ( Middleware $middleware ): void {
        $middleware->alias( [
            'permission' => App\Http\Middleware\CheckPermission::class,
            'administrator' => App\Http\Middleware\EnsureAdministrator::class,
        ] );
        $middleware->encryptCookies( except: [
            'valpress_frontend_locale',
        ] );
        $middleware->validateCsrfTokens( except: [
            'admin/updates/run',
        ] );
        $middleware->appendToGroup( 'web', [
            App\Http\Middleware\CheckForMaintenance::class,
        ] );
    } )
    ->withExceptions( function ( Exceptions $exceptions ): void {
        $exceptions->render( function ( NotFoundHttpException $e, \Illuminate\Http\Request $request ) {
            if ( !$request->is( 'admin/*' ) && !$request->is( 'api/*' ) ) {
                return response()->view( 'errors.404', [], 404 );
            }
        } );

        $exceptions->render( function ( AccessDeniedHttpException $e, \Illuminate\Http\Request $request ) {
            if ( !$request->is( 'admin/*' ) && !$request->is( 'api/*' ) ) {
                return response()->view( 'errors.403', [], 403 );
            }
        } );
    } )->create();
