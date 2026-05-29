jQuery( function ($) {
    // Tooltips initialization
    const tooltipTriggerList = [].slice.call( document.querySelectorAll( '[data-bs-toggle="tooltip"]' ) );
    tooltipTriggerList.map( function (tooltipTriggerEl) {
        return new bootstrap.Tooltip( tooltipTriggerEl );
    } );

    // Date & Time Custom Previews
    function updateDatePreview() {
        const formatRadio = $( 'input[name="date_format_radio"]:checked' );
        if ( formatRadio.length === 0 ) {
            return;
        }
        const format = formatRadio.val();
        const customFormat = $( '#date_format_custom' ).val();
        const finalFormat = format === 'custom' ? customFormat : format;

        $( '#date_format' ).val( finalFormat );

        if ( format === 'custom' && customFormat ) {
            $.get( window.VALPRESS_SETTINGS.preview_format_route, {
                format: customFormat,
                type: 'date'
            }, function (data) {
                $( '#date_custom_preview' ).text( '(' + data.preview + ')' );
            } );
        }
        else {
            $( '#date_custom_preview' ).text( '' );
        }
    }

    $( 'input[name="date_format_radio"], #date_format_custom' ).on( 'change input', updateDatePreview );

    function updateTimePreview() {
        const formatRadio = $( 'input[name="time_format_radio"]:checked' );
        if ( formatRadio.length === 0 ) {
            return;
        }
        const format = formatRadio.val();
        const customFormat = $( '#time_format_custom' ).val();
        const finalFormat = format === 'custom' ? customFormat : format;

        $( '#time_format' ).val( finalFormat );

        if ( format === 'custom' && customFormat ) {
            $.get( window.VALPRESS_SETTINGS.preview_format_route, {
                format: customFormat,
                type: 'time'
            }, function (data) {
                $( '#time_custom_preview' ).text( '(' + data.preview + ')' );
            } );
        }
        else {
            $( '#time_custom_preview' ).text( '' );
        }
    }

    $( 'input[name="time_format_radio"], #time_format_custom' ).on( 'change input', updateTimePreview );

    // Reset Section Logic
    $( '.reset-section' ).on( 'click', function (e) {
        e.stopPropagation();
        const section = $( this ).data( 'section' );
        if ( confirm( window.VALPRESS_SETTINGS.lang.reset_confirm ) ) {
            $( `#section-${section} [data-default]` ).each( function () {
                const $el = $( this );
                if ( $el.is( 'input[type="text"], input[type="email"], select' ) ) {
                    $el.val( $el.data( 'default' ) ).trigger( 'change' );
                }
                else if ( $el.is( 'input[type="hidden"]' ) ) {
                    $el.val( $el.data( 'default' ) );
                    if ( $el.attr( 'id' ) === 'date_format' ) {
                        $( `#df_${$el.val()}` ).prop( 'checked', true );
                    }
                    if ( $el.attr( 'id' ) === 'time_format' ) {
                        $( `#tf_${$el.val()}` ).prop( 'checked', true );
                    }
                }
            } );
        }
    } );

    // Site Title Live Preview
    $( '#site_title' ).on( 'input', function () {
        $( '.site-title-preview' ).text( $( this ).val() );
    } );

    // Handle collapse icon rotation
    $( '.collapse' ).on( 'show.bs.collapse', function () {
        $( `[data-bs-target="#${this.id}"] .bi-chevron-down` ).removeClass( 'rotate-n90' );
    } ).on( 'hide.bs.collapse', function () {
        $( `[data-bs-target="#${this.id}"] .bi-chevron-down` ).addClass( 'rotate-n90' );
    } );

    // Sorting Logic
    $( '#sort-asc' ).on( 'click', function () {
        const items = $( '#regional-settings-list .setting-item' ).get();
        items.sort( function (a, b) {
            return $( a ).data( 'name' ).localeCompare( $( b ).data( 'name' ) );
        } );
        $.each( items, function (i, item) {
            $( '#regional-settings-list' ).append( item );
        } );
    } );

    $( '#sort-desc' ).on( 'click', function () {
        const items = $( '#regional-settings-list .setting-item' ).get();
        items.sort( function (a, b) {
            return $( b ).data( 'name' ).localeCompare( $( a ).data( 'name' ) );
        } );
        $.each( items, function (i, item) {
            $( '#regional-settings-list' ).append( item );
        } );
    } );

    $( '.toggle-post-type-status' ).on( 'change', function () {
        const id = $( this ).data( 'id' );
        const $checkbox = $( this );

        $checkbox.prop( 'disabled', true );

        $.post( window.VALPRESS_SETTINGS.toggle_post_type_route.replace( ':id', id ), {
                _token: window.VALPRESS_SETTINGS.csrf_token
            } )
            .done( function (response) {
                if ( response.success ) {
                    // Refresh admin menu
                    $.get( window.VALPRESS_SETTINGS.render_menu_route, { active_id: 'settings-post-types' }, function (menuResponse) {
                        if ( menuResponse.success ) {
                            $( '.sidebar-sticky' ).html( menuResponse.html );
                        }
                    } );
                }
            } )
            .fail( function () {
                $checkbox.prop( 'checked', !$checkbox.prop( 'checked' ) );
                alert( window.VALPRESS_SETTINGS.lang.toggle_failed );
            } )
            .always( function () {
                $checkbox.prop( 'disabled', false );
            } );
    } );

    // Post-Type Management
    const postTypeModalElement = document.getElementById( 'addPostTypeModal' );
    if ( postTypeModalElement ) {
        const postTypeModal = bootstrap.Modal.getOrCreateInstance( postTypeModalElement );
        const modalTitle = document.getElementById( 'addPostTypeModalLabel' );
        const submitBtn = document.querySelector( '#addPostTypeModal button[type="submit"]' );
        const ptIdInput = document.getElementById( 'pt_id' );
        const ptNameInput = document.getElementById( 'pt_name' );
        const ptSingularInput = document.getElementById( 'pt_singular' );
        const ptIconInput = document.getElementById( 'pt_icon' );
        const ptIconPreview = document.getElementById( 'pt_icon_preview' );
        const ptOrderInput = document.getElementById( 'pt_order' );
        const ptEnabledInput = document.getElementById( 'pt_enabled' );

        let isSlugModified = false;

        function slugify(text) {
            return text.toLowerCase()
                .normalize( 'NFD' )
                .replace( /[\u0300-\u036f]/g, '' )
                .replace( /[^a-z0-9\s-]/g, '' )
                .replace( /[\s-]+/g, '_' )
                .replace( /^-+|-+$/g, '' );
        }

        ptSingularInput.addEventListener( 'input', function () {
            if ( !isSlugModified && !ptIdInput.readOnly ) {
                ptIdInput.value = slugify( this.value );
            }
        } );

        ptIdInput.addEventListener( 'input', function () {
            isSlugModified = this.value !== '';
        } );

        const iconPickerModalElement = document.getElementById( 'iconPickerModal' );
        const iconPickerModal = bootstrap.Modal.getOrCreateInstance( iconPickerModalElement );
        const iconsContainer = document.getElementById( 'icons-container' );
        const iconSearch = document.getElementById( 'icon-search' );

        document.getElementById( 'pt_icon' ).addEventListener( 'click', () => iconPickerModal.show() );
        document.getElementById( 'pt_icon_select_btn' ).addEventListener( 'click', () => iconPickerModal.show() );
        let allIcons = [];

        function updateIconPreview(icon) {
            ptIconPreview.innerHTML = `<i class="bi ${icon}"></i>`;
        }

        // Reset modal for "Add New"
        const addNewBtn = document.querySelector( '[data-bs-target="#addPostTypeModal"]' );
        if ( addNewBtn ) {
            addNewBtn.addEventListener( 'click', function () {
                modalTitle.innerText = window.VALPRESS_SETTINGS.lang.register_post_type;
                submitBtn.innerText = window.VALPRESS_SETTINGS.lang.register;
                ptIdInput.value = '';
                ptIdInput.readOnly = false;
                isSlugModified = false;
                ptNameInput.value = '';
                ptSingularInput.value = '';
                ptIconInput.value = 'bi-pin-angle';
                updateIconPreview( 'bi-pin-angle' );
                ptOrderInput.value = '20';
                ptEnabledInput.checked = true;
            } );
        }

        // Fill modal for "Edit"
        document.querySelectorAll( '.edit-post-type' ).forEach( button => {
            button.addEventListener( 'click', function () {
                modalTitle.innerText = window.VALPRESS_SETTINGS.lang.edit_post_type;
                submitBtn.innerText = window.VALPRESS_SETTINGS.lang.save_changes;
                ptIdInput.value = this.dataset.id;
                ptIdInput.readOnly = true;
                isSlugModified = true;
                ptNameInput.value = this.dataset.name;
                ptSingularInput.value = this.dataset.singular;
                ptIconInput.value = this.dataset.icon;
                updateIconPreview( this.dataset.icon );
                ptOrderInput.value = this.dataset.order;
                ptEnabledInput.checked = this.dataset.enabled === '1';

                postTypeModal.show();
            } );
        } );

        // Icon Picker Logic
        function renderIcons(icons) {
            iconsContainer.innerHTML = '';
            const fragment = document.createDocumentFragment();
            icons.forEach( icon => {
                const iconClass = `bi-${icon}`;
                const div = document.createElement( 'div' );
                div.className = 'icon-item p-2 border rounded text-center';
                div.style.width = '45px';
                div.style.height = '45px';
                div.style.cursor = 'pointer';
                div.style.fontSize = '1.2rem';
                div.title = iconClass;
                div.dataset.icon = icon;
                div.innerHTML = `<i class="bi bi-${icon}"></i>`;
                div.onclick = function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    ptIconInput.value = iconClass;
                    updateIconPreview( iconClass );
                    iconPickerModal.hide();
                };
                fragment.appendChild( div );
            } );

            iconsContainer.appendChild( fragment );

            if ( icons.length === 0 ) {
                iconsContainer.innerHTML = '<div class="text-muted py-5">' + window.VALPRESS_SETTINGS.lang.no_icons_found + '</div>';
            }
        }

        iconPickerModalElement.addEventListener( 'show.bs.modal', function () {
            if ( allIcons.length === 0 ) {
                fetch( window.VALPRESS_SETTINGS.icons_list_route )
                    .then( response => response.json() )
                    .then( data => {
                        allIcons = data;
                        renderIcons( allIcons );
                    } );
            }
            else {
                iconSearch.value = '';
                const items = iconsContainer.querySelectorAll( '.icon-item' );
                items.forEach( item => item.classList.remove( 'd-none' ) );
                const noIconsMsg = iconsContainer.querySelector( '.text-muted' );
                if ( noIconsMsg ) {
                    renderIcons( allIcons );
                }
            }
        } );

        iconSearch.addEventListener( 'input', function () {
            const search = this.value.toLowerCase().replace( /^bi-/, '' );
            const items = iconsContainer.querySelectorAll( '.icon-item' );
            let count = 0;

            items.forEach( item => {
                const icon = item.dataset.icon.toLowerCase();
                if ( icon.includes( search ) ) {
                    item.classList.remove( 'd-none' );
                    count++;
                }
                else {
                    item.classList.add( 'd-none' );
                }
            } );

            let noIconsMsg = iconsContainer.querySelector( '.no-icons-found' );
            if ( count === 0 ) {
                if ( !noIconsMsg ) {
                    noIconsMsg = document.createElement( 'div' );
                    noIconsMsg.className = 'text-muted py-5 no-icons-found w-100 text-center';
                    noIconsMsg.innerText = window.VALPRESS_SETTINGS.lang.no_icons_found;
                    iconsContainer.appendChild( noIconsMsg );
                }
            }
            else if ( noIconsMsg ) {
                noIconsMsg.remove();
            }
        } );

        iconPickerModalElement.addEventListener( 'hidden.bs.modal', function () {
            if ( document.querySelector( '.modal.show' ) ) {
                document.body.classList.add( 'modal-open' );
            }
        } );
    }
} );
