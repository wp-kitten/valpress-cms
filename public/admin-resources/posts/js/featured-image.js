( function ($) {
    'use strict';

    // Helper for translations if available, otherwise return string
    function __(key) {
        return ( window.ValPressTranslations && window.ValPressTranslations[key] ) ? window.ValPressTranslations[key] : key;
    }

    $( document ).on( 'click', '.js-select-featured-image', function () {
        window.activeMediaTarget = 'featured-image';
        if ( typeof window.loadMediaForBuilder === 'function' ) {
            window.loadMediaForBuilder();
        }
        const modalElement = document.getElementById( 'mediaSelectorModal' );
        if ( modalElement ) {
            ( bootstrap.Modal.getInstance( modalElement ) || new bootstrap.Modal( modalElement ) ).show();
        }
    } );

    $( document ).on( 'click', '.js-remove-featured-image', function () {
        $( '.js-featured-image-input' ).val( '' );
        $( '#featured-image-preview' ).addClass( 'd-none' ).empty();
        $( '#featured-image-placeholder' ).removeClass( 'd-none' );
        $( '.js-select-featured-image' ).text( __( 'Set Featured Image' ) );
        $( this ).remove();
    } );

    // Listen for media selection
    $( document ).on( 'valpress-media-selected', function (e, data) {
        if ( Array.isArray( data ) ) {
            data = data[0];
        }
        if ( window.activeMediaTarget === 'featured-image' ) {
            const mediaId = data.id;
            const fullDisplayUrl = data.full_url;

            $( '.js-featured-image-input' ).val( mediaId );
            $( '#featured-image-preview' ).removeClass( 'd-none' ).html( `<img src="${fullDisplayUrl}" class="img-fluid rounded shadow-sm" alt="Featured Image Preview">` );
            $( '#featured-image-placeholder' ).addClass( 'd-none' );

            // Update Change button text
            $( '.js-select-featured-image' ).text( __( 'Change Image' ) );

            // Add remove button if not exists
            if ( !$( '.js-remove-featured-image' ).length ) {
                $( '.featured-image-box .card-header' ).append( `
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 js-remove-featured-image" title="${__( 'Remove featured image' )}">
                        <i class="bi bi-x-circle"></i>
                    </button>
                ` );
            }

            const modalElement = document.getElementById( 'mediaSelectorModal' );
            if ( modalElement ) {
                const modal = bootstrap.Modal.getInstance( modalElement );
                if ( modal ) {
                    modal.hide();
                }
            }
        }
    } );

} )( jQuery );
