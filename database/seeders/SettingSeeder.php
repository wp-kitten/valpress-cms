<?php

namespace Database\Seeders;

use App\Core\ValPress;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        if ( ValPress::appHasSettings() ) {
            return;
        }

        $users = config( 'valpress.users', [] );

        $settings = [
            'site_title' => 'ValPress CMS',
            'site_description' => 'ValPress CMS — The next generation of content management. Fast, simple, and powerful',
            'admin_email' => $users[ 'administrator' ][ 'email' ] ?? 'admin@example.com',
            'registration_enabled' => '0',
            'default_role' => 'subscriber',
            'posts_per_page' => '10',
            'comments_per_page' => '10',
            'show_on_front' => 'posts',
            'page_on_front' => '',
            'page_for_posts' => '',
            'default_post_category' => '1',
            'default_comment_moderation' => 'pending',
            'require_email_confirmation' => '0',
            'anyone_can_comment' => '0',
            'enable_maintenance_mode' => '0',
            'maintenance_title' => __( 'Under Maintenance' ),
            'maintenance_content' => __( 'We are currently performing maintenance. Please check back later.' ),
            'favicon' => '',
            'timezone' => 'UTC',
            'date_format' => 'F j, Y',
            'time_format' => 'g:i a',
        ];

        foreach ( $settings as $key => $value ) {
            Setting::set( $key, $value );
        }
    }
}
