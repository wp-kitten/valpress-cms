<?php

namespace Database\Seeders;

use App\Core\ValPress;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if ( Valpress::appHasUsers() ) {
            return;
        }

        $users = config( 'valpress.users', [] );

        foreach ( $users as $roleSlug => $userData ) {
            $user = User::query()->firstOrCreate(
                [ 'email' => $userData[ 'email' ] ],
                [
                    'name' => $userData[ 'name' ],
                    'password' => Hash::make( $userData[ 'password' ] ),
                    'email_verified_at' => now(),
                ]
            );

            $role = Role::query()->where( 'slug', $roleSlug )->first();
            if ( $role && !$user->roles->contains( $role->id ) ) {
                $user->roles()->attach( $role->id );
            }
        }
    }
}
