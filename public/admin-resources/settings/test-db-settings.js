$( function () {
    $( '#btn-test-db-connection' ).on( 'click', function () {
        const $btn = $( this );
        const $status = $( '#test-db-connection-status' );

        $btn.prop( 'disabled', true ).html( '<span class="spinner-border spinner-border-sm me-2"></span>Testing...' );
        $status.removeClass( 'text-success text-danger' ).text( '' );

        $.post( '/admin/settings/test-db-connection', {
                _token: $( 'input[name="_token"]' ).val(),
                test_db_connection: $( '#test_db_connection' ).val(),
                test_db_host: $( '#test_db_host' ).val(),
                test_db_port: $( '#test_db_port' ).val(),
                test_db_database: $( '#test_db_database' ).val(),
                test_db_username: $( '#test_db_username' ).val(),
                test_db_password: $( '#test_db_password' ).val()
            } )
            .done( function (response) {
                if ( response.success ) {
                    $status.addClass( 'text-success' ).text( response.message );
                }
                else {
                    $status.addClass( 'text-danger' ).text( response.message );
                }
            } )
            .fail( function (xhr) {
                let message = 'An error occurred.';
                if ( xhr.responseJSON && xhr.responseJSON.message ) {
                    message = xhr.responseJSON.message;
                }
                $status.addClass( 'text-danger' ).text( message );
            } )
            .always( function () {
                $btn.prop( 'disabled', false ).html( '<i class="bi bi-database-check me-2"></i>Test Connection' );
            } );
    } );
} );
