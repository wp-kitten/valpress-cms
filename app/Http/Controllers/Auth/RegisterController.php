<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        if ( Setting::get( 'registration_enabled' ) == '0' || !Setting::get( 'registration_enabled' ) ) {
            abort( 404 );
        }

        return view( 'auth.register' );
    }

    public function register( Request $request )
    {
        if ( Setting::get( 'registration_enabled' ) == '0' || !Setting::get( 'registration_enabled' ) ) {
            abort( 404 );
        }

        $this->validator( $request->all() )->validate();

        $user = $this->create( $request->all() );

        Auth::login( $user );

        return redirect( '/admin' );
    }

    protected function validator( array $data )
    {
        return Validator::make( $data, [
            'name' => [ 'required', 'string', 'max:255' ],
            'email' => [ 'required', 'string', 'email', 'max:255', 'unique:users' ],
            'password' => [ 'required', 'string', 'min:8', 'confirmed' ],
        ] );
    }

    protected function create( array $data )
    {
        $user = User::create( [
            'name' => $data[ 'name' ],
            'email' => $data[ 'email' ],
            'password' => Hash::make( $data[ 'password' ] ),
        ] );

        // Assign default role from settings
        $defaultRoleSlug = Setting::get( 'default_role', 'subscriber' );
        $defaultRole = Role::query()->where( 'slug', $defaultRoleSlug )->first();
        if ( $defaultRole ) {
            $user->roles()->attach( $defaultRole->id );
        }

        return $user;
    }
}
