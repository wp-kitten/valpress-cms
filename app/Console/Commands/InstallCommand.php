<?php

namespace App\Console\Commands;

use App\Core\ThemeManager;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CorePostTypesSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class InstallCommand extends Command
{
    protected $signature = 'app:install {--name=} {--username=} {--password=} {--email=}';
    protected $description = 'Install ValPress CMS';

    public function handle(): int
    {
        $this->info( 'Starting ValPress installation...' );

        try {
            // Run Migrations
            $this->info( 'Running migrations...' );
            Artisan::call( 'migrate:fresh', [ '--force' => true ] );
            $this->info( Artisan::output() );

            // Run Specific Seeders
            $this->info( 'Creating roles and permissions...' );
            Artisan::call( 'db:seed', [
                '--class' => RoleSeeder::class,
                '--force' => true,
            ] );
            Artisan::call( 'db:seed', [
                '--class' => PermissionSeeder::class,
                '--force' => true,
            ] );
            $this->info( Artisan::output() );

            // Create the Admin User
            $this->info( 'Creating admin user...' );
            $username = $this->option( 'username' ) ?: 'admin';
            $password = $this->option( 'password' ) ?: 'password';
            $email = $this->option( 'email' ) ?: 'admin@example.com';

            $user = User::query()->firstOrCreate(
                [ 'email' => $email ],
                [
                    'name' => $username,
                    'password' => Hash::make( $password ),
                ]
            );

            $user->email_verified_at = now();

            // Assign the user as an administrator
            $role = Role::query()->where( 'slug', 'administrator' )->first();
            if ( $role && !$user->roles->contains( $role->id ) ) {
                $user->roles()->attach( $role->id );
            }

            // Run Remaining Seeders
            $this->info( 'Running seeders...' );
            Artisan::call( 'db:seed', [
                '--class' => CorePostTypesSeeder::class,
                '--force' => true,
            ] );
            Artisan::call( 'db:seed', [
                '--class' => CategorySeeder::class,
                '--force' => true,
            ] );
            Artisan::call( 'db:seed', [
                '--class' => SettingSeeder::class,
                '--force' => true,
            ] );
            $this->info( Artisan::output() );

            // Set Site Name
            $siteName = $this->option( 'name' ) ?: 'My ValPress Site';
            Setting::set( 'site_title', $siteName );

            // Set Admin Email
            Setting::set( 'admin_email', $email );

            // Set default theme
            $this->info( 'Activating default theme...' );
            $themeManager = app( ThemeManager::class );
            $themeManager->activateDefaultTheme();

            $activeTheme = $themeManager->getActiveTheme();
            $this->info( "Active theme: {$activeTheme}" );

            // Generate APP_KEY
            $this->info( 'Generating app key...' );
            Artisan::call( 'key:generate', [ '--force' => true ] );

            $this->info( 'ValPress installed successfully!' );
            return 0;
        }
        catch ( Exception $e ) {
            $this->error( 'Installation failed: ' . $e->getMessage() );
            Log::error( 'Installation failed', [ 'exception' => $e ] );
            return 1;
        }
    }

    protected function runMyCommand( array $command ): bool
    {
        $process = new Process( $command );
        $process->setTimeout( 600 ); // 10 minutes

        try {
            $process->mustRun( function ( $type, $buffer ) {
                $this->output->write( $buffer );
            } );
            return true;
        }
        catch ( Exception $e ) {
            $this->error( $e->getMessage() );
            return false;
        }
    }
}
