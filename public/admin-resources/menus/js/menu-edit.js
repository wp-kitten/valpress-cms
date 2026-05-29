jQuery( function ($) {
    let isDirty = false;

    function setDirty(dirty = true) {
        isDirty = dirty;
        if ( isDirty ) {
            $( '#save-menu-items' ).removeClass( 'btn-primary' ).addClass( 'btn-warning' );
        }
        else {
            $( '#save-menu-items' ).removeClass( 'btn-warning' ).addClass( 'btn-primary' );
        }
    }

    function initSortable(el) {
        if ( !el || el.sortable ) {
            return;
        }
        el.sortable = new Sortable( el, {
            group: 'nested',
            animation: 150,
            fallbackOnBody: true,
            swapThreshold: 0.65,
            handle: '.drag-handle',
            ghostClass: 'ghost',
            chosenClass: 'chosen-drag',
            dragClass: 'sortable-drag',
            invertSwap: true,
            bubbleScroll: true,
            emptyInsertThreshold: 10,
            onStart: function (evt) {
                $( 'body' ).addClass( 'is-dragging' );
            },
            onEnd: function (evt) {
                $( 'body' ).removeClass( 'is-dragging' );
                updateStructure();
                setDirty();
            }
        } );
    }

    function initAllSortable() {
        initSortable( document.getElementById( 'menu-editor' ) );
        $( '.nested-sortable' ).each( function () {
            initSortable( this );
        } );
    }

    initAllSortable();

    function updateStructure() {
        function getItems(parentSelector) {
            let items = [];
            $( parentSelector ).children( '.menu-item-wrapper' ).each( function () {
                const $item = $( this );
                const itemData = {
                    title: $item.find( '.item-title' ).first().val(),
                    url: $item.find( '.item-url' ).first().val(),
                    type: $item.find( '.item-type' ).first().val(),
                    children: getItems( $item.find( '.menu-item-children' ).first() )
                };
                items.push( itemData );
            } );
            return items;
        }

        const fullStructure = getItems( '#menu-editor' );
        $( '#menu_structure' ).val( JSON.stringify( fullStructure ) );
    }

    // Add Pages/Posts to menu
    $( '.add-to-menu' ).click( function () {
        const type = $( this ).data( 'type' );
        const selector = `.${type}-checkbox:checked`;

        $( selector ).each( function () {
            const title = $( this ).data( 'title' );
            const url = $( this ).data( 'url' );
            addItemToMenu( title, url, false );
            $( this ).prop( 'checked', false );
        } );
        setDirty();
    } );

    // Add Custom Link
    $( '#add-custom-link' ).click( function () {
        const title = $( '#custom-link-title' ).val();
        const url = $( '#custom-link-url' ).val();
        if ( title && url ) {
            addItemToMenu( title, url );
            $( '#custom-link-title' ).val( '' );
            $( '#custom-link-url' ).val( '' );
            setDirty();
        }
    } );

    function addItemToMenu(title, url, isCustom = true) {
        let typeOptions = '';
        for ( const [value, label] of Object.entries( window.VALPRESS_MENU_EDIT.menu_types ) ) {
            typeOptions += `<option value="${value}">${label}</option>`;
        }

        const html = `
                <div class="menu-item-wrapper" data-id="" data-is-custom="${isCustom ? '1' : '0'}">
                    <div class="menu-item-handle">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-grip-vertical drag-handle me-2 fs-5 text-muted"></i>
                            <span class="fw-bold display-title">${title}</span>
                            <span class="badge bg-info ms-2 item-type-badge d-none"></span>
                        </div>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary edit-item"><i class="bi bi-pencil"></i></button>
                            <button type="button" class="btn btn-outline-danger remove-item"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                    <div class="item-settings card mb-3 d-none">
                        <div class="card-body">
                            <div class="mb-2">
                                <label class="small">${window.VALPRESS_MENU_EDIT.lang.nav_label}</label>
                                <input type="text" class="form-control form-control-sm item-title" value="${title}">
                            </div>
                            <div class="mb-2 item-url-wrapper ${isCustom ? '' : 'd-none'}">
                                <label class="small">${window.VALPRESS_MENU_EDIT.lang.url_label}</label>
                                <input type="text" class="form-control form-control-sm item-url" value="${url}">
                            </div>
                            <div class="mb-2">
                                <label class="small">${window.VALPRESS_MENU_EDIT.lang.menu_type}</label>
                                <select class="form-select form-select-sm item-type">
                                    ${typeOptions}
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="menu-item-children nested-sortable"></div>
                </div>
            `;
        const $newItem = $( html );
        $( '#menu-editor' ).append( $newItem );

        // Ensure nesting is possible for the new item
        const nestedSortable = $newItem.find( '.nested-sortable' )[0];
        if ( nestedSortable ) {
            initSortable( nestedSortable );
        }

        updateStructure();
    }

    // Toggle item settings
    $( document ).on( 'click', '.edit-item', function () {
        $( this ).closest( '.menu-item-wrapper' ).find( '.item-settings' ).first().toggleClass( 'd-none' );
    } );

    // Remove item
    $( document ).on( 'click', '.remove-item', function () {
        if ( confirm( window.VALPRESS_MENU_EDIT.lang.remove_confirm ) ) {
            $( this ).closest( '.menu-item-wrapper' ).remove();
            updateStructure();
            setDirty();
        }
    } );

    // Update display title on input change
    $( document ).on( 'input', '.item-title', function () {
        $( this ).closest( '.menu-item-wrapper' ).find( '.display-title' ).first().text( $( this ).val() );
        updateStructure();
        setDirty();
    } );

    $( document ).on( 'change', '.item-url, .item-type', function () {
        const $wrapper = $( this ).closest( '.menu-item-wrapper' );
        const type = $wrapper.find( '.item-type' ).val();
        const $badge = $wrapper.find( '.item-type-badge' ).first();
        const firstType = Object.keys( window.VALPRESS_MENU_EDIT.menu_types )[0];

        if ( type !== firstType ) {
            const label = window.VALPRESS_MENU_EDIT.menu_types[type] || ( type.charAt( 0 ).toUpperCase() + type.slice( 1 ) );
            $badge.text( label ).removeClass( 'd-none' );
        }
        else {
            $badge.addClass( 'd-none' );
        }

        updateStructure();
        setDirty();
    } );

    $( '#menu-settings-form' ).submit( function () {
        // No need to update structure here as settings don't save structure anymore
    } );

    function showToast(message, type = 'success') {
        const $toastEl = $( '#menu-toast' );
        const $messageEl = $( '#toast-message' );

        $messageEl.text( message );
        $toastEl.removeClass( 'bg-success bg-danger' ).addClass( 'bg-' + type );

        const toast = new bootstrap.Toast( $toastEl[0] );
        toast.show();
    }

    $( '#save-menu-items' ).click( function () {
        const $btn = $( this );
        const $spinner = $btn.find( '.spinner-border' );

        updateStructure();

        $btn.prop( 'disabled', true );
        $spinner.removeClass( 'd-none' );

        $.ajax( {
            url: window.VALPRESS_MENU_EDIT.update_url,
            method: 'PUT',
            data: {
                _token: window.VALPRESS_MENU_EDIT.csrf_token,
                menu_structure: $( '#menu_structure' ).val()
            },
            success: function (response) {
                if ( response.success ) {
                    setDirty( false );
                    showToast( response.message );
                }
            },
            error: function (xhr) {
                showToast( window.VALPRESS_MENU_EDIT.lang.save_error, 'danger' );
            },
            complete: function () {
                $btn.prop( 'disabled', false );
                $spinner.addClass( 'd-none' );
            }
        } );
    } );

    window.addEventListener( 'beforeunload', function (e) {
        if ( isDirty ) {
            e.preventDefault();
            e.returnValue = window.VALPRESS_MENU_EDIT.lang.unsaved_changes;
            return window.VALPRESS_MENU_EDIT.lang.unsaved_changes;
        }
    } );

    // Initial structure update
    updateStructure();
    setDirty( false );
} );
