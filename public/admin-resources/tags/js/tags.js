jQuery( function ($) {
    let timer;
    $( '#name' ).on( 'input', function () {
        clearTimeout( timer );
        const title = $( this ).val();
        const id = window.VALPRESS_TAGS ? window.VALPRESS_TAGS.tag_id : '';
        const for_pt = window.VALPRESS_TAGS ? window.VALPRESS_TAGS.for : 'post';

        if ( title ) {
            timer = setTimeout( function () {
                $.get( window.VALPRESS_TAGS.check_slug_route, {
                    title: title,
                    id: id,
                    for: for_pt
                }, function (data) {
                    $( '#slug' ).val( data.slug );
                } );
            }, 500 );
        }
    } );
} );
