jQuery( function ($) {
    const containers = document.querySelectorAll( '.sortable-widgets' );
    if ( containers.length > 0 ) {
        const saveOrderRoute = containers[0].dataset.saveOrderRoute;

        containers.forEach( el => {
            Sortable.create( el, {
                group: 'dashboard-widgets',
                animation: 150,
                handle: '.handle',
                draggable: '.widget-item',
                ghostClass: 'widget-ghost',
                forceFallback: false,
                onStart: function () {
                    document.getElementById( 'dashboard-widgets-wrapper' ).classList.add( 'sorting-active' );
                },
                onAdd: function (evt) {
                    const placeholder = evt.to.querySelector( '.empty-column-placeholder' );
                    if ( placeholder ) {
                        placeholder.classList.add( 'd-none' );
                    }
                },
                onRemove: function (evt) {
                    const placeholder = evt.from.querySelector( '.empty-column-placeholder' );
                    if ( placeholder && evt.from.querySelectorAll( '.widget-item' ).length === 0 ) {
                        placeholder.classList.remove( 'd-none' );
                    }
                },
                onEnd: function () {
                    document.getElementById( 'dashboard-widgets-wrapper' ).classList.remove( 'sorting-active' );

                    const order = {
                        col1: [],
                        col2: [],
                        col3: [],
                        col4: []
                    };

                    document.querySelectorAll( '.sortable-widgets' ).forEach( colEl => {
                        const colName = colEl.dataset.column;
                        colEl.querySelectorAll( '.widget-item' ).forEach( item => {
                            order[colName].push( item.dataset.id );
                        } );

                        // Toggle placeholder visibility
                        const placeholder = colEl.querySelector( '.empty-column-placeholder' );
                        if ( placeholder ) {
                            if ( colEl.querySelectorAll( '.widget-item' ).length === 0 ) {
                                placeholder.classList.remove( 'd-none' );
                            }
                            else {
                                placeholder.classList.add( 'd-none' );
                            }
                        }
                    } );

                    fetch( saveOrderRoute, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector( 'meta[name="csrf-token"]' ).getAttribute( 'content' )
                        },
                        body: JSON.stringify( { order: order } )
                    } )
                        .then( response => response.json() )
                        .then( data => {
                            if ( data.success ) {
                                console.log( 'Order saved' );
                            }
                        } );
                }
            } );
        } );
    }
} );
