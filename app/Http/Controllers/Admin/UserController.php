<?php

namespace App\Http\Controllers\Admin;

use App\Core\AdminMenu;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index( Request $request )
    {
        AdminMenu::setActive( 'users_all' );

        $query = User::with( 'roles' );

        if ( $request->has( 's' ) && !empty( $request->get( 's' ) ) ) {
            $search = $request->get( 's' );
            $query->where( function ( $q ) use ( $search ) {
                $q->where( 'name', 'like', "%{$search}%" )
                    ->orWhere( 'email', 'like', "%{$search}%" );
            } );
        }

        if ( $request->has( 'role' ) && !empty( $request->get( 'role' ) ) ) {
            $roleSlug = $request->get( 'role' );
            $query->whereHas( 'roles', function ( $q ) use ( $roleSlug ) {
                $q->where( 'slug', $roleSlug );
            } );
        }

        $users = $query->latest()->paginate( 20 );
        $roles = Role::all();

        return view( 'admin.users.index', compact( 'users', 'roles' ) );
    }

    public function create()
    {
        AdminMenu::setActive( 'users_add' );
        $roles = Role::all();
        return view( 'admin.users.create', compact( 'roles' ) );
    }

    public function store( Request $request )
    {
        $request->validate( [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'roles' => 'required|array',
        ] );

        $user = User::create( [
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make( $request->password ),
        ] );

        $user->roles()->sync( $request->roles );

        return redirect()->route( 'admin.users.index' )
            ->with( 'success', __( 'ui.user_created_successfully' ) );
    }

    public function edit( $id )
    {
        AdminMenu::setActive( 'users_all' );
        $user = User::findOrFail( $id );
        $roles = Role::all();
        return view( 'admin.users.edit', compact( 'user', 'roles' ) );
    }

    public function update( Request $request, $id )
    {
        $user = User::findOrFail( $id );

        $request->validate( [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique( 'users' )->ignore( $user->id ),
            ],
            'password' => 'nullable|string|min:8|confirmed',
            'roles' => 'required|array',
        ] );

        $user->name = $request->name;
        $user->email = $request->email;

        if ( $request->filled( 'password' ) ) {
            $user->password = Hash::make( $request->password );
        }

        $user->save();
        $user->roles()->sync( $request->roles );

        return redirect()->route( 'admin.users.index' )
            ->with( 'success', __( 'ui.user_updated_successfully' ) );
    }

    public function destroy( $id )
    {
        $user = User::findOrFail( $id );

        if ( $user->id === auth()->id() ) {
            return redirect()->route( 'admin.users.index' )
                ->with( 'error', __( 'ui.cannot_delete_self' ) );
        }

        $adminEmail = Setting::get( 'admin_email' );
        if ( $user->email === $adminEmail ) {
            return redirect()->route( 'admin.users.index' )
                ->with( 'error', __( 'ui.cannot_delete_main_admin' ) );
        }

        $user->delete();

        return redirect()->route( 'admin.users.index' )
            ->with( 'success', __( 'ui.user_deleted_successfully' ) );
    }
}
