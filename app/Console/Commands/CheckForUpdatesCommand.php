<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\UpdateController;
use Illuminate\Console\Command;
use Illuminate\Http\Request;

class CheckForUpdatesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check-for-updates';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for available updates for ValPress core, plugins, and themes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ( get_option( 'enable_automatic_updates', '1' ) !== '1' ) {
            $this->info( 'Automatic update checks are disabled.' );
            return 0;
        }

        $this->info( 'Checking for updates...' );

        $controller = app( UpdateController::class );
        $request = new Request( [ 'force' => true ] );

        $response = $controller->check( $request );
        $data = $response->getData( true );

        if ( isset( $data[ 'success' ] ) && $data[ 'success' ] ) {
            $this->info( 'Update check completed successfully.' );
            $this->info( 'Total updates available: ' . ( $data[ 'total_updates' ] ?? 0 ) );

            if ( ( $data[ 'total_updates' ] ?? 0 ) > 0 ) {
                if ( $data[ 'latest_info' ][ 'update_available' ] ?? false ) {
                    $this->line( "- Core update available: {$data['latest_info']['latest_version']}" );
                }
                if ( !empty( $data[ 'plugin_updates' ] ) ) {
                    $this->line( "- Plugins updates available: " . count( $data[ 'plugin_updates' ] ) );
                }
                if ( !empty( $data[ 'theme_updates' ] ) ) {
                    $this->line( "- Themes updates available: " . count( $data[ 'theme_updates' ] ) );
                }
            }
        }
        else {
            $this->error( 'Update check failed.' );
            if ( isset( $data[ 'message' ] ) ) {
                $this->error( $data[ 'message' ] );
            }
        }

        return 0;
    }
}
