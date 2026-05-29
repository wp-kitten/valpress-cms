<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SecuritySettingsController extends Controller
{
    public function index()
    {
        $settings = [
            'force_https' => Setting::get( 'force_https', '0' ),
            'limit_login_attempts' => Setting::get( 'limit_login_attempts', 5 ),
            'login_notification_admin' => Setting::get( 'login_notification_admin', '0' ),
            'heartbeat_logout_time' => Setting::get( 'heartbeat_logout_time', 30 ),
        ];

        return view( 'admin.settings.security', compact( 'settings' ) );
    }

    public function save( Request $request )
    {
        $rules = [
            'limit_login_attempts' => 'required|integer|min:3|max:20',
            'force_https' => 'nullable|boolean',
            'login_notification_admin' => 'nullable|boolean',
            'heartbeat_logout_time' => 'required|integer|min:30|max:90',
        ];

        // Allow developers to add their own validation rules
        $rules = apply_filters( 'valpress_security_settings_validation_rules', $rules, $request );

        $request->validate( $rules );

        Setting::set( 'limit_login_attempts', $request->limit_login_attempts );
        Setting::set( 'force_https', $request->boolean( 'force_https' ) ? '1' : '0' );
        Setting::set( 'login_notification_admin', $request->boolean( 'login_notification_admin' ) ? '1' : '0' );
        Setting::set( 'heartbeat_logout_time', $request->heartbeat_logout_time );

        // Allow developers to save their own settings
        do_action( 'valpress_security_settings_save', $request );

        return back()->with( 'success', __( 'Security settings saved successfully.' ) );
    }
}
