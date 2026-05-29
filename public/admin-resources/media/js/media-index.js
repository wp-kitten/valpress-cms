jQuery( function ($) {
    let currentPage = 1;
    let selectedItems = [];
    let currentView = 'grid';

    function loadMedia(page = 1) {
        currentPage = page;
        const search = $( '#media-search' ).val();
        const type = $( '#media-filter-type' ).val();

        $.get( window.VALPRESS_MEDIA.list_route, {
            page: page,
            s: search,
            type: type
        }, function (data) {
            const gallery = $( '#media-gallery' );
            gallery.empty();

            const items = ( data && data.data ) ? data.data : [];
            if ( items.length === 0 ) {
                gallery.append( '<div class="col-12 text-center py-5 text-muted"><i class="bi bi-folder-x display-1 d-block mb-3"></i><h4>' + ( window.VALPRESS_MEDIA.lang.no_files || 'No files found' ) + '</h4></div>' );
            }
            else {
                if ( currentView === 'grid' ) {
                    gallery.removeClass( 'media-list-view' );
                    items.forEach( item => {
                        const isSelected = selectedItems.includes( item.id );
                        const isImage = item.post_mime_type.startsWith( 'image/' );
                        let preview = '';

                        if ( isImage ) {
                            preview = `<img src="${item.full_url}" class="card-img-top" alt="${item.post_title}">`;
                        }
                        else {
                            let icon = 'bi-file-earmark';
                            if ( item.post_mime_type.startsWith( 'video/' ) ) {
                                icon = 'bi-file-earmark-play';
                            }
                            if ( item.post_mime_type === 'application/pdf' ) {
                                icon = 'bi-file-earmark-pdf';
                            }
                            if ( item.post_mime_type.includes( 'zip' ) ) {
                                icon = 'bi-file-earmark-zip';
                            }

                            preview = `<div class="card-img-top d-flex align-items-center justify-content-center bg-light text-muted">
                                    <i class="bi ${icon} file-icon"></i>
                                   </div>`;
                        }

                        gallery.append( `
                        <div class="col-md-2 col-sm-4 col-6">
                            <div class="card media-card h-100 ${isSelected ? 'selected' : ''}" data-id="${item.id}" data-item='${JSON.stringify( item ).replace( /'/g, "&apos;" )}'>
                                ${preview}
                                <div class="card-footer p-2 small text-truncate bg-white border-top-0">
                                    ${item.post_title}
                                </div>
                            </div>
                        </div>
                    ` );
                    } );
                }
                else {
                    gallery.addClass( 'media-list-view' );
                    let table = `<div class="col-12">
                        <div class="card shadow-sm border-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 50px;"></th>
                                            <th>${window.VALPRESS_MEDIA.lang.file_name || 'File'}</th>
                                            <th>${window.VALPRESS_MEDIA.lang.upload_date}</th>
                                            <th>${window.VALPRESS_MEDIA.lang.file_size}</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>`;
                    gallery.append( table );
                    const tbody = gallery.find( 'tbody' );

                    items.forEach( item => {
                        const isSelected = selectedItems.includes( item.id );
                        const isImage = item.post_mime_type.startsWith( 'image/' );
                        let preview = '';
                        if ( isImage ) {
                            preview = `<img src="${item.full_url}" style="width: 40px; height: 40px; object-fit: cover;" class="rounded" alt="${item.post_title}">`;
                        }
                        else {
                            preview = `<div style="width: 40px; height: 40px;" class="bg-light d-flex align-items-center justify-content-center rounded text-muted"><i class="bi bi-file-earmark"></i></div>`;
                        }

                        tbody.append( `
                            <tr class="media-card ${isSelected ? 'table-primary selected' : ''}" data-id="${item.id}" data-item='${JSON.stringify( item ).replace( /'/g, "&apos;" )}'>
                                <td>${preview}</td>
                                <td><span class="fw-semibold">${item.post_title}</span><br><small class="text-muted">${item.post_mime_type}</small></td>
                                <td>${item.upload_date}</td>
                                <td>${formatBytes( item.file_size )}</td>
                            </tr>
                        ` );
                    } );
                }
            }

            renderPagination( data );
            updateBulkActions();
        } );
    }

    function renderPagination(data) {
        const container = $( '#media-pagination' );
        container.empty();

        if ( data.last_page <= 1 ) {
            return;
        }

        let html = '<nav aria-label="Media pagination"><ul class="pagination justify-content-center">';
        for ( let i = 1; i <= data.last_page; i++ ) {
            html += `<li class="page-item ${i === data.current_page ? 'active' : ''}">
                        <a class="page-link" href="#" data-page="${i}">${i}</a>
                     </li>`;
        }
        html += '</ul></nav>';
        container.append( html );
    }

    $( '#media-pagination' ).on( 'click', '.page-link', function (e) {
        e.preventDefault();
        loadMedia( $( this ).data( 'page' ) );
    } );

    $( '#media-search' ).on( 'input', function () {
        clearTimeout( this.searchTimer );
        this.searchTimer = setTimeout( () => loadMedia( 1 ), 500 );
    } );

    $( '#media-filter-type' ).on( 'change', () => loadMedia( 1 ) );

    $( 'input[name="media-view"]' ).on( 'change', function () {
        currentView = $( this ).attr( 'id' ) === 'view-grid' ? 'grid' : 'list';
        loadMedia( currentPage );
    } );

    $( '#upload-new-btn' ).click( function () {
        $( '#media-file' ).click();
    } );

    $( '#media-file' ).change( function () {
        handleUpload( this.files );
    } );

    function handleUpload(files) {
        if ( !files || files.length === 0 ) {
            return;
        }

        const maxSize = 10 * 1024 * 1024; // 10MB
        let uploadsCompleted = 0;

        Array.from( files ).forEach( file => {
            if ( file.size > maxSize ) {
                alert( `${file.name}: ${window.VALPRESS_MEDIA.lang.file_too_large}` );
                return;
            }

            const formData = new FormData();
            formData.append( 'file', file );
            formData.append( '_token', window.VALPRESS_MEDIA.csrf_token );

            $.ajax( {
                url: window.VALPRESS_MEDIA.upload_route,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (data) {
                    uploadsCompleted++;
                    if ( uploadsCompleted === files.length ) {
                        loadMedia( 1 );
                        $( '#upload-form' )[0].reset();
                    }
                },
                error: function (xhr) {
                    alert( `${file.name}: ${window.VALPRESS_MEDIA.lang.upload_failed}` );
                }
            } );
        } );
    }

    // Drag and drop
    const dropZone = $( '#drop-zone' );
    $( document ).on( 'dragover', function (e) {
        e.preventDefault();
        dropZone.removeClass( 'd-none' );
    } );

    dropZone.on( 'dragleave', function (e) {
        dropZone.addClass( 'd-none' );
    } );

    dropZone.on( 'drop', function (e) {
        e.preventDefault();
        dropZone.addClass( 'd-none' );
        handleUpload( e.originalEvent.dataTransfer.files );
    } );

    // Media Details
    $( document ).on( 'click', '.media-card', function (e) {
        if ( e.ctrlKey || e.metaKey ) {
            const id = $( this ).data( 'id' );
            if ( selectedItems.includes( id ) ) {
                selectedItems = selectedItems.filter( i => i !== id );
                $( this ).removeClass( 'selected table-primary' );
            }
            else {
                selectedItems.push( id );
                $( this ).addClass( 'selected' );
                if ( currentView === 'list' ) {
                    $( this ).addClass( 'table-primary' );
                }
            }
            updateBulkActions();
            return;
        }

        const item = $( this ).data( 'item' );
        const isImage = item.post_mime_type.startsWith( 'image/' );

        let previewHtml = '';
        if ( isImage ) {
            previewHtml = `<div class="p-4 bg-light text-center"><img src="${item.full_url}" class="img-fluid rounded shadow-sm" style="max-height: 400px;"></div>`;
        }
        else {
            previewHtml = `<div class="p-5 bg-light text-center"><i class="bi bi-file-earmark-text display-1 text-muted"></i></div>`;
        }

        const detailsHtml = `
            <div class="row g-0">
                <div class="col-lg-7 border-end">
                    ${previewHtml}
                </div>
                <div class="col-lg-5 p-4">
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-uppercase">${window.VALPRESS_MEDIA.lang.url_label}</label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" value="${item.full_url}" id="media-url-input" readonly>
                            <button class="btn btn-outline-primary" type="button" id="copy-url-btn"><i class="bi bi-clipboard"></i></button>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label text-muted small mb-0">${window.VALPRESS_MEDIA.lang.file_size}</label>
                            <p class="mb-0 fw-semibold">${formatBytes( item.file_size )}</p>
                        </div>
                        ${item.dimensions ? `
                        <div class="col-6">
                            <label class="form-label text-muted small mb-0">${window.VALPRESS_MEDIA.lang.dimensions}</label>
                            <p class="mb-0 fw-semibold">${item.dimensions}px</p>
                        </div>` : ''}
                        <div class="col-6">
                            <label class="form-label text-muted small mb-0">${window.VALPRESS_MEDIA.lang.upload_date}</label>
                            <p class="mb-0 fw-semibold">${item.upload_date}</p>
                        </div>
                        <div class="col-6">
                            <label class="form-label text-muted small mb-0">${window.VALPRESS_MEDIA.lang.mime_type}</label>
                            <p class="mb-0 fw-semibold text-truncate" title="${item.post_mime_type}">${item.post_mime_type}</p>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-top">
                        <button type="button" class="btn btn-danger btn-sm w-100 js-delete-media" data-id="${item.id}">
                            <i class="bi bi-trash me-1"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;

        $( '#media-details-body' ).html( detailsHtml );
        let modalEl = document.getElementById( 'mediaDetailsModal' );
        let modal = bootstrap.Modal.getInstance( modalEl ) || new bootstrap.Modal( modalEl );
        modal.show();
    } );

    $( document ).on( 'click', '#copy-url-btn', function () {
        const input = document.getElementById( 'media-url-input' );
        input.select();
        document.execCommand( 'copy' );
        $( this ).html( '<i class="bi bi-check2"></i>' ).addClass( 'btn-success' ).removeClass( 'btn-outline-primary' );
        setTimeout( () => {
            $( this ).html( '<i class="bi bi-clipboard"></i>' ).removeClass( 'btn-success' ).addClass( 'btn-outline-primary' );
        }, 2000 );
    } );

    $( document ).on( 'click', '.js-delete-media', function () {
        if ( confirm( window.VALPRESS_MEDIA.lang.delete_confirm ) ) {
            const id = $( this ).data( 'id' );
            deleteMedia( [id] );
        }
    } );

    function deleteMedia(ids) {
        let deletedCount = 0;
        ids.forEach( id => {
            $.ajax( {
                url: `/admin/media/${id}`,
                type: 'POST',
                data: {
                    _token: window.VALPRESS_MEDIA.csrf_token,
                    _method: 'DELETE'
                },
                success: function () {
                    deletedCount++;
                    selectedItems = selectedItems.filter( i => i !== id );
                    if ( deletedCount === ids.length ) {
                        loadMedia( currentPage );
                        const modal = bootstrap.Modal.getInstance( document.getElementById( 'mediaDetailsModal' ) );
                        if ( modal ) {
                            modal.hide();
                        }
                    }
                }
            } );
        } );
    }

    function updateBulkActions() {
        const btn = $( '#bulk-delete-btn' );
        if ( selectedItems.length > 0 ) {
            btn.removeClass( 'd-none' );
            btn.html( `<i class="bi bi-trash me-1"></i>${window.VALPRESS_MEDIA.lang.delete_confirm.replace( '?', '' )} (${selectedItems.length})` );
        }
        else {
            btn.addClass( 'd-none' );
        }
    }

    $( '#bulk-delete-btn' ).click( function () {
        if ( confirm( window.VALPRESS_MEDIA.lang.delete_confirm ) ) {
            deleteMedia( selectedItems );
        }
    } );

    function formatBytes(bytes, decimals = 2) {
        if ( !bytes || bytes === 0 ) {
            return '0 Bytes';
        }
        const k = 1024;
        const dm = decimals < 0 ? 0 : decimals;
        const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.floor( Math.log( bytes ) / Math.log( k ) );
        return parseFloat( ( bytes / Math.pow( k, i ) ).toFixed( dm ) ) + ' ' + sizes[i];
    }

    loadMedia();
} );
