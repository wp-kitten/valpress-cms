<?php

namespace App\Core;

use App\Models\Setting;

/**
 * ValPressOne class.
 *
 * This helper class is only used to notify the admin user for various actions
 */
class ValPressOne
{
    public static function notify(): void
    {
        if ( vp_is_administrator() ) {
            self::setTestDatabase();
        }
    }

    private static function setTestDatabase(): void
    {
        $fields = [
            Setting::get( 'test_db_host' ),
            Setting::get( 'test_db_host' ),
            Setting::get( 'test_db_port' ),
            Setting::get( 'test_db_database' ),
            Setting::get( 'test_db_username' ),
            Setting::get( 'test_db_password' ),
        ];

        if ( vp_oneEmpty( $fields ) ) {

            add_action( 'valpress-admin-notifications', function () {

                $message = __(
                    'Please set up the :link_start test database:link_end connection details in the settings page',
                    [
                        'link_start' => '<a href="' . route( 'admin.settings.index', [ 'tab' => 'test-database' ] ) . '">',
                        'link_end' => '</a>',
                    ]
                );
                self::showNotification( $message );
            } );
        }
    }

    public static function showNotification( string $content ): void
    {
        ?>
        <div class="alert alert-warning d-flex align-items-center justify-content-between" role="alert">
            <div>
                <?php echo $content; ?>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?php echo __( 'Close' ); ?>"></button>
        </div>
        <?php
    }
}
