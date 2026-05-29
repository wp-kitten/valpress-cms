<?php

namespace App\Http\Controllers\Admin;

use App\Core\AdminMenu;
use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        AdminMenu::setActive( 'roles_all' );
        $roles = Role::withCount( 'users' )->get();
        $protected_role_ids = $this->getProtectedRoleIds();

        return view( 'admin.roles.index', compact( 'roles', 'protected_role_ids' ) );
    }

    public function create()
    {
        AdminMenu::setActive( 'roles_add' );
        $permissions = Permission::all();
        return view( 'admin.roles.create', compact( 'permissions' ) );
    }

    public function store( Request $request )
    {
        $request->validate( [
            'name' => 'required|string|max:255|unique:roles',
            'description' => 'nullable|string',
            'permissions' => 'nullable|array',
        ] );

        $role = Role::create( [
            'name' => $request->name,
            'slug' => Str::slug( $request->name, '_' ),
            'description' => $request->description,
        ] );

        if ( $request->has( 'permissions' ) ) {
            $role->permissions()->sync( $request->permissions );
        }

        return redirect()->route( 'admin.roles.index' )
            ->with( 'success', __( 'ui.role_created_successfully' ) );
    }

    public function edit( $id )
    {
        AdminMenu::setActive( 'roles_all' );
        $role = Role::with( 'permissions' )->findOrFail( $id );
        $permissions = Permission::all();

        // Prevent editing protected roles in a way that breaks the system
        $is_protected = in_array( $role->id, $this->getProtectedRoleIds() );

        return view( 'admin.roles.edit', compact( 'role', 'permissions', 'is_protected' ) );
    }

    public function update( Request $request, $id )
    {
        $role = Role::findOrFail( $id );
        $is_protected = in_array( $role->id, $this->getProtectedRoleIds() );

        $request->validate( [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique( 'roles' )->ignore( $role->id ),
            ],
            'description' => 'nullable|string',
            'permissions' => 'nullable|array',
        ] );

        $role->name = $request->name;
        // Don't change slug for protected roles to prevent breaking checks
        if ( !$is_protected ) {
            $role->slug = Str::slug( $request->name, '_' );
        }
        $role->description = $request->description;
        $role->save();

        if ( $request->has( 'permissions' ) ) {
            // For administrator, we might want to ensure they always have manage_roles if they are editing
            // But the UI will handle showing it.
            $role->permissions()->sync( $request->permissions );
        }
        else {
            // Only sync empty if not protected to prevent lockout
            if ( !$is_protected ) {
                $role->permissions()->sync( [] );
            }
        }

        return redirect()->route( 'admin.roles.index' )
            ->with( 'success', __( 'ui.role_updated_successfully' ) );
    }

    public function destroy( $id )
    {
        $role = Role::findOrFail( $id );

        if ( in_array( $role->id, $this->getProtectedRoleIds() ) ) {
            return redirect()->route( 'admin.roles.index' )
                ->with( 'error', __( 'ui.cannot_delete_core_roles' ) );
        }

        // Reassign users or remove role from them
        $users = $role->users;
        $default_role_slug = Setting::get( 'default_role', 'subscriber' );
        $default_role = Role::where( 'slug', $default_role_slug )->first();

        foreach ( $users as $user ) {
            // Remove the role being deleted
            $user->roles()->detach( $role->id );

            // If user has no roles left, assign default role
            if ( $user->roles()->count() === 0 && $default_role ) {
                $user->roles()->attach( $default_role->id );
            }
        }

        $role->delete();

        return redirect()->route( 'admin.roles.index' )
            ->with( 'success', __( 'ui.role_deleted_successfully' ) );
    }

    /**
     * Get the IDs of roles that are protected from deletion and certain modifications.
     *
     * @return array
     */
    protected function getProtectedRoleIds(): array
    {
        $role_ids = [];

        // Add the role of the user specified in Settings > Admin email address
        $admin_email = Setting::get( 'admin_email' );
        if ( $admin_email ) {
            $admin_user = User::where( 'email', $admin_email )->first();
            if ( $admin_user ) {
                $admin_role_ids = $admin_user->roles()->pluck( 'roles.id' )->toArray();
                $role_ids = array_unique( array_merge( $role_ids, $admin_role_ids ) );
            }
        }

        // Add the default membership role
        $default_role_slug = Setting::get( 'default_role' );
        if ( $default_role_slug ) {
            $default_role = Role::where( 'slug', $default_role_slug )->first();
            if ( $default_role ) {
                $role_ids[] = $default_role->id;
            }
        }

        return array_unique( $role_ids );
    }
}
