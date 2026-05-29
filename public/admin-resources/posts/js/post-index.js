jQuery( function ($) {
    $( '#select-all' ).click( function () {
        $( '.post-checkbox' ).prop( 'checked', this.checked );
    } );

    $( '.js-delete-post' ).click( function (e) {
        e.preventDefault();
        var id = $( this ).data( 'id' );
        var title = $( this ).data( 'title' );
        if ( confirm( window.VALPRESS_POST_INDEX.lang.delete_confirm.replace( ':title', title ) ) ) {
            var form = $( '#single-delete-form' );
            form.attr( 'action', window.VALPRESS_POST_INDEX.delete_route.replace( ':id', id ) );
            form.submit();
        }
    } );
    $( '#bulk-actions-form' ).submit( function (e) {
        var action = $( 'select[name="action"]', this ).val();
        if ( !action ) {
            alert( window.VALPRESS_POST_INDEX.lang.no_action || 'Please select an action.' );
            return false;
        }

        if ( $( '.post-checkbox:checked' ).length === 0 ) {
            alert( window.VALPRESS_POST_INDEX.lang.no_selection || 'Please select at least one item.' );
            return false;
        }

        if ( !confirm( window.VALPRESS_POST_INDEX.lang.bulk_confirm ) ) {
            e.preventDefault();
            return false;
        }
    } );
} );
