jQuery( function ($) {
    let timer;
    $( '#name' ).on( 'input', function () {
        clearTimeout( timer );
        const title = $( this ).val();
        const for_pt = window.VALPRESS_CATEGORIES ? window.VALPRESS_CATEGORIES.for : 'post';
        if ( title ) {
            timer = setTimeout( function () {
                $.get( window.VALPRESS_CATEGORIES.check_slug_route, {
                    title: title,
                    id: window.VALPRESS_CATEGORIES.category_id,
                    for: for_pt
                }, function (data) {
                    $( '#slug' ).val( data.slug );
                } );
            }, 500 );
        }
    } );
} );
