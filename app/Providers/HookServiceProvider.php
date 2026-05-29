<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

class HookServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        try {
            DB::connection()->getPdo();
            if ( Schema::hasTable( 'options' ) ) {
                do_action( 'valpress_init' );
            }
        }
        catch ( Throwable $e ) {
            // Database not ready, skip valpress_init
        }
    }
}
