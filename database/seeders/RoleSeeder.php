<?php

namespace Database\Seeders;

use App\Core\ValPress;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        if ( Valpress::appHasRoles() ) {
            return;
        }

        // Load roles and permissions from config and allow filtering
        $roles = config( 'valpress.roles', [] );
        $roles = apply_filters( 'valpress_roles_permissions', $roles );

        foreach ( $roles as $slug => $data ) {
            $role = Role::query()->firstOrCreate( [ 'slug' => $slug ], [ 'name' => $data[ 'name' ] ] );

            if ( !empty( $data[ 'permissions' ] ) ) {
                $permissionIds = Permission::query()->whereIn( 'slug', $data[ 'permissions' ] )->pluck( 'id' )->toArray();
                $role->permissions()->sync( $permissionIds );
            }
            else {
                $role->permissions()->detach();
            }
        }
    }
}
