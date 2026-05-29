<?php

namespace Database\Seeders;

use App\Core\ValPress;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        if ( Valpress::appHasPermissions() ) {
            return;
        }

        // Get roles from config and allow filtering to find all unique permissions
        $roles = config( 'valpress.roles', [] );
        $roles = apply_filters( 'valpress_roles_permissions', $roles );

        $uniquePermissions = [];
        foreach ( $roles as $role ) {
            if ( !empty( $role[ 'permissions' ] ) ) {
                foreach ( $role[ 'permissions' ] as $permissionSlug ) {
                    $uniquePermissions[ $permissionSlug ] = ucfirst( str_replace( '_', ' ', $permissionSlug ) );
                }
            }
        }

        foreach ( $uniquePermissions as $slug => $name ) {
            Permission::query()->firstOrCreate(
                [ 'slug' => $slug ],
                [ 'name' => $name ]
            );
        }

        // Sync permissions to roles
        foreach ( $roles as $roleSlug => $roleData ) {
            if ( !empty( $roleData[ 'permissions' ] ) ) {
                foreach ( $roleData[ 'permissions' ] as $permissionSlug ) {
                    $role = Role::query()->where( 'slug', $roleSlug )->first();
                    $role?->permissions()->syncWithoutDetaching(
                        Permission::query()->where( 'slug', $permissionSlug )->pluck( 'id' )->toArray()
                    );
                }
            }
        }
    }
}
