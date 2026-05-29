<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'setting_key',
        'setting_value',
        'setting_group',
    ];

    protected $casts = [
        'setting_value' => 'json',
    ];

    /**
     * Get a setting value by key.
     */
    public static function get( string $key, $default = null )
    {
        $setting = self::where( 'setting_key', $key )->first();

        if ( !$setting || $setting->setting_value === '' || $setting->setting_value === null ) {
            return $default;
        }

        return $setting->setting_value;
    }

    /**
     * Set a setting value.
     */
    public static function set( string $key, $value, string $group = 'general' )
    {
        return self::updateOrCreate(
            [ 'setting_key' => $key ],
            [ 'setting_value' => $value, 'setting_group' => $group ]
        );
    }
}
