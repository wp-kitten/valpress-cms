jQuery( function ($) {
    // Sanity checks: wait for required global variables
    if ( typeof window.POST_ROUTES === 'undefined' ) {
        console.error( 'POST_ROUTES is undefined. AJAX features will not work.' );
        return;
    }

    const titleInput = $( 'input[name="post_title"]' );
    const slugInput = $( 'input[name="post_slug"]' );
    const idPostInput = $( 'input[name="id"]' );
    const permalinkSlug = $( '#editable-post-name' );
    const $categoriesList = $( '#categories-list' );
    const $tagsList = $( '#tags-list' );
    const $isArchiveSwitch = $( '.js-is-archive-switch' );
    const $archiveOptions = $( '.archive-options' );
    const $postExcerptCard = $( 'textarea[name="post_excerpt"]' ).closest( '.card' );
    const $seoSettingsCard = $( 'input[name="seo_title"]' ).closest( '.card' );
    const $postContentBlocksHidden = $( '#post_content_blocks_hidden' );
    const $postContentBlocksTextarea = $( '#post_content_blocks_textarea' );
    const $pageBuilder = $( '#page-builder' );

    function getPostContent() {
        if ( $postContentBlocksTextarea.length && $pageBuilder.length && !$pageBuilder.hasClass( 'd-none' ) ) {
            return $postContentBlocksTextarea.val();
        }
        return $postContentBlocksHidden.val();
    }

    function toggleArchiveMode() {
        if ( $isArchiveSwitch.is( ':checked' ) ) {
            $archiveOptions.removeClass( 'd-none' );
            $pageBuilder.addClass( 'd-none' );
            $postExcerptCard.addClass( 'd-none' );
            $seoSettingsCard.addClass( 'd-none' );

            if ( !$( '#archive-notice' ).length ) {
                const noticeHtml = `
                    <div id="archive-notice" class="alert alert-info py-4 text-center">
                        <i class="bi bi-info-circle display-6 mb-3 d-block"></i>
                        <h5 class="fw-bold">${window.ValPressTranslations && window.ValPressTranslations['Archive Mode Active'] ? window.ValPressTranslations['Archive Mode Active'] : 'Archive Mode Active'}</h5>
                        <p class="mb-0">${window.ValPressTranslations && window.ValPressTranslations['This page is used as an archive. The content editor is disabled and its content will not be displayed on the frontend.'] ? window.ValPressTranslations['This page is used as an archive. The content editor is disabled and its content will not be displayed on the frontend.'] : 'This page is used as an archive. The content editor is disabled and its content will not be displayed on the frontend.'}</p>
                    </div>
                `;
                if ( $pageBuilder.length ) {
                    $pageBuilder.after( noticeHtml );
                }
                else {
                    // Fallback for pages without builder if any
                    $( 'input[name="post_title"]' ).closest( '.mb-3' ).after( noticeHtml );
                }
            }
        }
        else {
            $archiveOptions.addClass( 'd-none' );
            $pageBuilder.removeClass( 'd-none' );
            $postExcerptCard.removeClass( 'd-none' );
            $seoSettingsCard.removeClass( 'd-none' );
            $( '#archive-notice' ).remove();
        }
    }

    $isArchiveSwitch.on( 'change', toggleArchiveMode );
    toggleArchiveMode();

    titleInput.on( 'input', function () {
        const title = $( this ).val();
        const slug = title.toLowerCase()
            .normalize( 'NFD' )
            .replace( /[\u0300-\u036f]/g, '' )
            .replace( /[^a-z0-9\s-]/g, '' )
            .replace( /[\s-]+/g, '-' )
            .replace( /^-+|-+$/g, '' );
        slugInput.val( slug );
        permalinkSlug.text( slug );
    } );

    slugInput.on( 'input', function () {
        const slug = $( this ).val();
        permalinkSlug.text( slug );
    } );

    function updatePreview() {
        const title = titleInput.val();
        let content = getPostContent();

        // Allow plugins to provide the preview HTML (e.g., Page Builder rendering JSON to HTML)
        let previewBody = `<div class="row"><div class="col-12">${content}</div></div>`;
        if ( typeof window.applyFilters === 'function' ) {
            previewBody = window.applyFilters( 'valpress_admin_post_preview_body', previewBody, content );
        }

        let previewHtml = `<div class="container py-4">`;
        previewHtml += `<div class="row justify-content-center">`;
        previewHtml += `<div class="col-md-9">`;
        previewHtml += `<article>`;
        previewHtml += `<h1 class="mb-3">${title}</h1>`;
        previewHtml += `<div class="content-body">`;
        previewHtml += previewBody;
        previewHtml += `</div>`; // .content-body
        previewHtml += `</article>`;
        previewHtml += `</div>`; // .col-md-9
        previewHtml += `</div>`; // .row.justify-content-center
        previewHtml += `</div>`; // .container
        $( '#preview-content' ).html( previewHtml );
    }

    // Export updatePreview to window so plugins can trigger it
    window.updatePreview = updatePreview;

    $( '#preview-btn' ).click( function () {
        updatePreview();
        $( '#preview-desktop' ).click();
        ( bootstrap.Modal.getInstance( document.getElementById( 'previewModal' ) ) || new bootstrap.Modal( document.getElementById( 'previewModal' ) ) ).show();
    } );

    $( '#preview-desktop' ).click( function () {
        $( '.btn-group-sm .btn' ).removeClass( 'active' );
        $( this ).addClass( 'active' );
        $( '#preview-frame' ).css( 'width', '100%' );
        $( '#preview-device-title' ).text( __( 'Desktop' ) );
        $( '#preview-device-size' ).text( '100%' );
    } );

    $( '#preview-tablet' ).click( function () {
        $( '.btn-group-sm .btn' ).removeClass( 'active' );
        $( this ).addClass( 'active' );
        $( '#preview-frame' ).css( 'width', '768px' );
        $( '#preview-device-title' ).text( __( 'Tablet' ) );
        $( '#preview-device-size' ).text( '768x1024' );
    } );

    $( '#preview-mobile' ).click( function () {
        $( '.btn-group-sm .btn' ).removeClass( 'active' );
        $( this ).addClass( 'active' );
        $( '#preview-frame' ).css( 'width', '375px' );
        $( '#preview-device-title' ).text( __( 'Mobile' ) );
        $( '#preview-device-size' ).text( '375x667' );
    } );

    $( '#preview-mobile-small' ).click( function () {
        $( '.btn-group-sm .btn' ).removeClass( 'active' );
        $( this ).addClass( 'active' );
        $( '#preview-frame' ).css( 'width', '320px' );
        $( '#preview-device-title' ).text( __( 'Small Mobile' ) );
        $( '#preview-device-size' ).text( '320x568' );
    } );

    let autosaveTimer;
    let isAutosaving = false;

    function performAutosave() {
        if ( isAutosaving ) {
            return;
        }

        let currentId = idPostInput.val();
        const post_title = titleInput.val();
        if ( !post_title ) {
            return;
        }

        isAutosaving = true;

        $.post( window.POST_ROUTES.autosave, {
            id: currentId,
            post_title: post_title,
            post_type: $( 'input[name="post_type"]' ).val(),
            post_content_blocks: getPostContent(),
            post_excerpt: $( 'textarea[name="post_excerpt"]' ).val()
        }, function (response) {
            if ( response.success ) {
                if ( $( 'input[name="id"]' ).length === 0 ) {
                    $( '<input type="hidden" name="id" class="js-post-id">' ).val( response.id ).appendTo( '#post-editor-form' );
                }
                else {
                    $( 'input[name="id"]' ).val( response.id );
                }
                const msg = response.message || ( response.id ? __( 'Autosaved.' ) : __( 'Autosaved as draft.' ) );
                $( '#autosave-notification' ).text( msg ).fadeIn().delay( 3000 ).fadeOut();
            }
        } ).always( function () {
            isAutosaving = false;
        } );
    }

    $( document ).on( 'input change', '#post-editor-form input, #post-editor-form textarea', function () {
        if ( $( this ).attr( 'name' ) === 'post_title' ) {
            updatePreview();
        }
        clearTimeout( autosaveTimer );
        autosaveTimer = setTimeout( performAutosave, 5000 );
    } );
    setInterval( performAutosave, 60000 );

    $.ajaxSetup( {
        headers: {
            'X-CSRF-TOKEN': $( 'meta[name="csrf-token"]' ).attr( 'content' )
        }
    } );

    // Category & Tags Management
    $( '.js-add-category-btn' ).on( 'click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const name = $( '#new-category-name' ).val();
        const parentId = $( '#new-category-parent' ).val();
        if ( !name ) {
            return;
        }

        $.post( window.POST_ROUTES.category_ajax_store, {
            name: name,
            parent_id: parentId,
            for: window.POST_ROUTES.post_type
        }, function (response) {
            if ( response.success ) {
                const cat = response.category;
                const catHtml = `
                    <div class="badge bg-primary text-white category-badge d-flex align-items-center gap-1 p-2" data-id="${cat.id}" data-name="${cat.name}">
                        <span class="category-name js-category-select" style="cursor: default;">${cat.name}</span>
                        <input type="checkbox" name="categories[]" value="${cat.id}" class="category-checkbox d-none" checked>
                        <div class="category-edit-container d-none flex-grow-1 d-flex gap-1 align-items-center">
                            <input type="text" class="form-control form-control-sm category-edit-input" value="${cat.name}" style="width: 80px; height: 22px; font-size: 0.7rem; padding: 0 4px;">
                            <button type="button" class="btn btn-success p-0 px-1 js-save-category-edit" style="height: 22px; cursor: pointer;">
                                <i class="bi bi-check" style="font-size: 0.8rem;"></i></button>
                        </div>
                        <span class="category-controls d-flex gap-1 ms-1">
                            <i class="bi bi-pencil js-edit-category-btn" style="font-size: 0.75rem; cursor: pointer;"></i>
                            <i class="bi bi-x-lg js-delete-category-btn" style="font-size: 0.75rem; cursor: pointer;"></i>
                        </span>
                    </div>`;
                $categoriesList.append( catHtml );
                $( '#new-category-name' ).val( '' );
                $( '#new-category-parent' ).append( `<option value="${cat.id}">${cat.name}</option>` );
                const collapseEl = document.getElementById( 'add-category-form' );
                if ( collapseEl ) {
                    const bsCollapse = bootstrap.Collapse.getInstance( collapseEl ) || new bootstrap.Collapse( collapseEl );
                    bsCollapse.hide();
                }
            }
        } ).fail( function (xhr) {
            console.error( 'Error adding category:', xhr.responseText );
        } );
    } );

    $categoriesList.on( 'click', '.js-category-select', function () {
        const badge = $( this ).closest( '.category-badge' );
        const checkbox = badge.find( '.category-checkbox' );
        checkbox.prop( 'checked', !checkbox.prop( 'checked' ) );
        badge.toggleClass( 'bg-primary text-white', checkbox.prop( 'checked' ) );
        badge.toggleClass( 'bg-light text-dark border', !checkbox.prop( 'checked' ) );
    } );

    $categoriesList.on( 'click', '.js-edit-category-btn', function (e) {
        e.stopPropagation();
        const badge = $( this ).closest( '.category-badge' );
        badge.find( '.category-name, .category-controls' ).addClass( 'd-none' );
        badge.find( '.category-edit-container' ).removeClass( 'd-none' );
    } );

    $categoriesList.on( 'click', '.js-save-category-edit', function (e) {
        e.stopPropagation();
        const badge = $( this ).closest( '.category-badge' );
        const id = badge.data( 'id' );
        const newName = badge.find( '.category-edit-input' ).val();

        if ( !newName ) {
            return;
        }

        $.ajax( {
            url: `${window.POST_ROUTES.category_ajax_update}/${id}`,
            type: 'PUT',
            data: {
                name: newName
            },
            success: function (response) {
                if ( response.success ) {
                    const categoryName = response.category ? response.category.name : ( response.tag ? response.tag.name : '' );
                    badge.find( '.category-name' ).text( categoryName ).removeClass( 'd-none' );
                    badge.find( '.category-controls' ).removeClass( 'd-none' );
                    badge.find( '.category-edit-container' ).addClass( 'd-none' );
                    badge.data( 'name', categoryName );
                    // Update parent dropdown if needed (though it might be complicated to find the right option)
                    $( `#new-category-parent option[value="${id}"]` ).text( categoryName );
                }
            }
        } );
    } );

    $categoriesList.on( 'click', '.js-delete-category-btn', function (e) {
        e.stopPropagation();
        if ( !confirm( __( 'Are you sure you want to delete this category?' ) ) ) {
            return;
        }

        const badge = $( this ).closest( '.category-badge' );
        const id = badge.data( 'id' );

        $.ajax( {
            url: `${window.POST_ROUTES.category_ajax_update}/${id}`,
            type: 'DELETE',
            success: function (response) {
                if ( response.success ) {
                    badge.remove();
                    $( `#new-category-parent option[value="${id}"]` ).remove();
                }
            }
        } );
    } );

    $( '.js-add-tag-btn' ).on( 'click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const name = $( '#new-tag-name' ).val();
        if ( !name ) {
            return;
        }

        $.post( window.POST_ROUTES.tag_ajax_store, {
            name: name,
            for: window.POST_ROUTES.post_type
        }, function (response) {
            if ( response.success ) {
                const tag = response.tag;
                const tagHtml = `
                    <div class="badge bg-light text-dark border tag-badge d-flex align-items-center gap-1 p-2" data-id="${tag.id}" data-name="${tag.name}">
                        <span class="tag-name cursor-pointer js-tag-select">${tag.name}</span>
                        <input type="checkbox" name="tags[]" value="${tag.id}" class="tag-checkbox d-none">
                        <div class="tag-edit-container d-none flex-grow-1 d-flex gap-1 align-items-center">
                            <input type="text" class="form-control form-control-sm tag-edit-input" value="${tag.name}" style="width: 80px; height: 22px; font-size: 0.7rem; padding: 0 4px;">
                            <button type="button" class="btn btn-success p-0 px-1 js-save-tag-edit" style="height: 22px;">
                                <i class="bi bi-check" style="font-size: 0.8rem;"></i></button>
                        </div>
                        <span class="tag-controls d-flex gap-1 ms-1">
                            <i class="bi bi-pencil cursor-pointer js-edit-tag-btn" style="font-size: 0.75rem;"></i>
                            <i class="bi bi-x-lg cursor-pointer js-delete-tag-btn" style="font-size: 0.75rem;"></i>
                        </span>
                    </div>`;
                $tagsList.append( tagHtml );
                $( '#new-tag-name' ).val( '' );
                const collapseEl = document.getElementById( 'add-tag-form' );
                if ( collapseEl ) {
                    const bsCollapse = bootstrap.Collapse.getInstance( collapseEl ) || new bootstrap.Collapse( collapseEl );
                    bsCollapse.hide();
                }
            }
        } ).fail( function (xhr) {
            console.error( 'Error adding tag:', xhr.responseText );
        } );
    } );

    $tagsList.on( 'click', '.js-tag-select', function () {
        const badge = $( this ).closest( '.tag-badge' );
        const checkbox = badge.find( '.tag-checkbox' );
        checkbox.prop( 'checked', !checkbox.prop( 'checked' ) );
        badge.toggleClass( 'bg-primary text-white', checkbox.prop( 'checked' ) );
        badge.toggleClass( 'bg-light text-dark border', !checkbox.prop( 'checked' ) );
    } );

    $tagsList.on( 'click', '.js-edit-tag-btn', function (e) {
        e.stopPropagation();
        const badge = $( this ).closest( '.tag-badge' );
        badge.find( '.tag-name, .tag-controls' ).addClass( 'd-none' );
        badge.find( '.tag-edit-container' ).removeClass( 'd-none' );
    } );

    $tagsList.on( 'click', '.js-save-tag-edit', function (e) {
        e.stopPropagation();
        const badge = $( this ).closest( '.tag-badge' );
        const id = badge.data( 'id' );
        const newName = badge.find( '.tag-edit-input' ).val();

        if ( !newName ) {
            return;
        }

        $.ajax( {
            url: `${window.POST_ROUTES.tag_ajax_update}/${id}`,
            type: 'PUT',
            data: {
                name: newName
            },
            success: function (response) {
                if ( response.success ) {
                    const tagName = response.tag ? response.tag.name : ( response.category ? response.category.name : '' );
                    badge.find( '.tag-name' ).text( tagName ).removeClass( 'd-none' );
                    badge.find( '.tag-controls' ).removeClass( 'd-none' );
                    badge.find( '.tag-edit-container' ).addClass( 'd-none' );
                    badge.data( 'name', tagName );
                }
            }
        } );
    } );

    $tagsList.on( 'click', '.js-delete-tag-btn', function (e) {
        e.stopPropagation();
        if ( !confirm( __( 'Are you sure you want to delete this tag?' ) ) ) {
            return;
        }

        const badge = $( this ).closest( '.tag-badge' );
        const id = badge.data( 'id' );

        $.ajax( {
            url: `${window.POST_ROUTES.tag_ajax_update}/${id}`,
            type: 'DELETE',
            success: function (response) {
                if ( response.success ) {
                    badge.remove();
                }
            }
        } );
    } );

    $( '.js-suggest-tags-btn' ).on( 'click', function (e) {
        e.preventDefault();
        const content = blocks.map( b => b.content ).join( ' ' ).trim();
        if ( !content ) {
            console.log( 'No content to suggest tags from.' );
            return;
        }

        const exclude = [];
        $( '#tags-list .tag-badge' ).each( function () {
            exclude.push( $( this ).data( 'id' ) );
        } );

        $.get( window.POST_ROUTES.suggest_tags, {
            content: content,
            exclude: exclude
        }, function (response) {
            const suggestionsList = $( '#tag-suggestions .suggestions-list' );
            suggestionsList.empty();
            let addedCount = 0;
            if ( response.length > 0 ) {
                response.forEach( tag => {
                    // Only suggest if not already in the list
                    const tagId = tag.id;
                    const tagName = tag.name;
                    const exists = tag.exists;

                    if ( tagId && $( `#tags-list .tag-badge[data-id="${tagId}"]` ).length === 0 ) {
                        suggestionsList.append( `<span class="badge bg-info cursor-pointer js-suggest-tag-item" data-id="${tagId}" data-name="${tagName}">${tagName}</span>` );
                        addedCount++;
                    }
                    else if ( !tagId ) {
                        // For new potential tags, check by name
                        let alreadyPresent = false;
                        $( '#tags-list .tag-badge' ).each( function () {
                            if ( $( this ).data( 'name' ).toLowerCase() === tagName.toLowerCase() ) {
                                alreadyPresent = true;
                            }
                        } );
                        if ( !alreadyPresent ) {
                            suggestionsList.append( `<span class="badge bg-secondary cursor-pointer js-suggest-tag-item" data-id="" data-name="${tagName}">${tagName} <i class="bi bi-plus-circle"></i></span>` );
                            addedCount++;
                        }
                    }
                } );

                if ( addedCount > 0 ) {
                    $( '#tag-suggestions' ).fadeIn();
                }
                else {
                    console.log( 'No new tags to suggest.' );
                    $( '#tag-suggestions' ).fadeOut();
                }
            }
            else {
                console.log( 'No suggestions found.' );
                $( '#tag-suggestions' ).fadeOut();
            }
        } ).fail( function (xhr) {
            console.error( 'Error suggesting tags:', xhr.responseText );
        } );
    } );

    $( '#tag-suggestions' ).on( 'click', '.js-suggest-tag-item', function () {
        const $this = $( this );
        const tag = {
            id: $this.data( 'id' ),
            name: $this.data( 'name' )
        };

        if ( !tag.id ) {
            // Create the tag first via AJAX
            $.post( window.POST_ROUTES.tag_ajax_store, {
                name: tag.name
            }, function (response) {
                if ( response.success ) {
                    addTagToUI( response.tag );
                    $this.remove();
                    if ( $( '#tag-suggestions .suggestions-list' ).children().length === 0 ) {
                        $( '#tag-suggestions' ).fadeOut();
                    }
                }
            } );
        }
        else {
            addTagToUI( tag );
            $this.remove();
            if ( $( '#tag-suggestions .suggestions-list' ).children().length === 0 ) {
                $( '#tag-suggestions' ).fadeOut();
            }
        }
    } );

    function addTagToUI(tag) {
        const tagHtml = `
            <div class="badge bg-primary text-white tag-badge d-flex align-items-center gap-1 p-2" data-id="${tag.id}" data-name="${tag.name}">
                <span class="tag-name js-tag-select" style="cursor: default;">${tag.name}</span>
                <input type="checkbox" name="tags[]" value="${tag.id}" class="tag-checkbox d-none" checked>
                <div class="tag-edit-container d-none flex-grow-1 d-flex gap-1 align-items-center">
                    <input type="text" class="form-control form-control-sm tag-edit-input" value="${tag.name}" style="width: 80px; height: 22px; font-size: 0.7rem; padding: 0 4px;">
                    <button type="button" class="btn btn-success p-0 px-1 js-save-tag-edit" style="height: 22px; cursor: pointer;">
                        <i class="bi bi-check" style="font-size: 0.8rem;"></i></button>
                </div>
                <span class="tag-controls d-flex gap-1 ms-1">
                    <i class="bi bi-pencil js-edit-tag-btn" style="font-size: 0.75rem; cursor: pointer;"></i>
                    <i class="bi bi-x-lg js-delete-tag-btn" style="font-size: 0.75rem; cursor: pointer;"></i>
                </span>
            </div>`;

        // Remove existing badge with same ID if it exists (but unchecked)
        $tagsList.find( `.tag-badge[data-id="${tag.id}"]` ).remove();
        $tagsList.append( tagHtml );
    }

    updatePreview();
} );
