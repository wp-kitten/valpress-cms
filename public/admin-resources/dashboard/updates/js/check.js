jQuery( function ($) {
    if ( typeof ( window.UPDATES_PAGE_LOCALE ) === 'undefined' ) {
        console.error( 'UPDATES_PAGE_LOCALE is missing.' );
        return;
    }

    const pageLocale = window.UPDATES_PAGE_LOCALE;
    const $btnCheck = $( '#btn-check-updates' );
    const $infoContainer = $( '#update-info-container' );
    const $updateAvailable = $( '#update-available' );
    const $noUpdateAvailable = $( '#no-update-available' );
    const $latestVersion = $( '#latest-version' );
    const $compatibilityBody = $( '#compatibility-results' );
    const $actionContainer = $( '#update-action-container' );
    const $releaseNotesCard = $( '#release-notes-card' );

    if ( pageLocale.lastVerified && pageLocale.lastVerified.isolated_dir_exists ) {
        const lv = pageLocale.lastVerified;
        $infoContainer.removeClass( 'd-none' );
        $updateAvailable.removeClass( 'd-none' );
        $noUpdateAvailable.addClass( 'd-none' );
        $latestVersion.text( lv.version );

        // We don't have compatibility results cached here, but we know it's compatible enough to have been verified
        renderUpdateAction( true, lv.version, true );
        $( '#verification-results' ).removeClass( 'd-none' );
        $( '#verification-success' ).removeClass( 'd-none' );
        $( '#btn-verify-update' ).addClass( 'd-none' );

        // Hide compatibility card as we don't have the data and it's redundant after verification
        $( '#compatibility-card' ).addClass( 'd-none' );
    }

    $btnCheck.on( 'click', function () {
        $btnCheck.prop( 'disabled', true ).html( '<span class="spinner-border spinner-border-sm me-2"></span>' + pageLocale.checkingForUpdates );

        $.get( pageLocale.updateCheckUrl + '?force=true' )
            .done( function (response) {
                if ( response.success ) {
                    $infoContainer.removeClass( 'd-none' );
                    $( '#last-checked-date' ).text( new Date().toLocaleString() );

                    if ( response.core_error ) {
                        $infoContainer.removeClass( 'd-none' );
                        $updateAvailable.addClass( 'd-none' );
                        $noUpdateAvailable.addClass( 'd-none' );
                        $releaseNotesCard.addClass( 'd-none' );

                        let $errorAlert = $( '#core-update-error' );
                        if ( $errorAlert.length === 0 ) {
                            $errorAlert = $( `
                                <div class="alert alert-danger border-0 shadow-sm mb-4" id="core-update-error">
                                    <h6 class="alert-heading fw-bold"><i class="bi bi-exclamation-octagon-fill me-2"></i>${pageLocale.coreError}</h6>
                                    <p class="mb-0" id="core-update-error-message"></p>
                                </div>
                            ` );
                            $updateAvailable.before( $errorAlert );
                        }
                        $( '#core-update-error-message' ).text( response.core_error );
                        $errorAlert.removeClass( 'd-none' );
                    }
                    else {
                        $( '#core-update-error' ).addClass( 'd-none' );
                    }

                    if ( ( response.latest_info && response.latest_info.update_available ) ) {
                        $updateAvailable.removeClass( 'd-none' );
                        $noUpdateAvailable.addClass( 'd-none' );
                        $( '#extensions-updates-list-container' ).addClass( 'd-none' );
                        $( '#core-update-available-alert' ).removeClass( 'd-none' );

                        if ( response.latest_info.changelog ) {
                            $( '#changelog-container' ).removeClass( 'd-none' );
                            $( '#changelog-content' ).html( response.latest_info.changelog );
                        }
                        else {
                            $( '#changelog-container' ).addClass( 'd-none' );
                        }

                        $( '#btn-verify-update' ).removeClass( 'd-none' ).prop( 'disabled', false );
                        $( '#verification-results' ).addClass( 'd-none' );
                        const latestVersion = response.latest_version || ( response.latest_info ? response.latest_info.latest_version : null );
                        $latestVersion.text( latestVersion );

                        renderCompatibility( response.compatibility );
                        const shellSupported = ( response.compatibility.details && response.compatibility.details.shell ) ? response.compatibility.details.shell.shell_execution_supported : false;
                        renderUpdateAction( response.compatibility.compatible && shellSupported, latestVersion, response.has_test_db );
                        renderExtensionsUpdates( response.plugin_updates, response.theme_updates );

                        if ( response.latest_info.has_tests === false ) {
                            $( '#core-update-tests-warning' ).removeClass( 'd-none' );
                        }
                        else {
                            $( '#core-update-tests-warning' ).addClass( 'd-none' );
                        }

                        if ( response.latest_info.release_notes_url ) {
                            $releaseNotesCard.removeClass( 'd-none' );
                            $( '#release-notes-link' ).attr( 'href', response.latest_info.release_notes_url );
                            $( '#release-notes-container' ).removeClass( 'd-none' );
                            $( '#release-notes-url' ).attr( 'href', response.latest_info.release_notes_url );
                        }
                        else {
                            $( '#release-notes-container' ).addClass( 'd-none' );
                        }
                    }
                    else {
                        $updateAvailable.addClass( 'd-none' );
                        $noUpdateAvailable.removeClass( 'd-none' );
                        $releaseNotesCard.addClass( 'd-none' );
                    }
                }
            } )
            .fail( function () {
                alert( pageLocale.errorCheckingUpdates );
            } )
            .always( function () {
                $btnCheck.prop( 'disabled', false ).html( '<i class="bi bi-search me-2"></i>' + pageLocale.checkForUpdates );
            } );
    } );

    function renderCompatibility(compat) {
        $compatibilityBody.empty();

        const details = ( compat && compat.details ) ? compat.details : {};

        // Breaking Changes
        if ( details.breaking_changes && details.breaking_changes.message !== undefined ) {
            addRow(
                pageLocale.breakingChanges,
                pageLocale.none,
                details.breaking_changes.message,
                !!details.breaking_changes.status
            );
        }

        // PHP Result (defensive defaults)
        const php = details.php || { required: '—', current: '—', status: true };
        addRow( pageLocale.phpVersion, php.required || '—', php.current || '—', !!php.status );

        // Extensions
        if ( details.extensions ) {
            Object.entries( details.extensions ).forEach( ([ext, status]) => {
                addRow( pageLocale.extension + ": " + ext, pageLocale.installed, status ? pageLocale.yes : pageLocale.no, !!status );
            } );
        }

        // Libraries
        if ( details.libraries ) {
            Object.entries( details.libraries ).forEach( ([lib, status]) => {
                addRow( pageLocale.library + ": " + lib, pageLocale.installed, status ? pageLocale.yes : pageLocale.no, !!status );
            } );
        }

        // Disk Space
        const disk = details.disk_space || { required: '—', current: '—', status: true };
        addRow( pageLocale.diskSpace, disk.required || '—', disk.current || '—', !!disk.status );

        // Shell Capabilities
        const shell = details.shell || { shell_execution_supported: false, commands: {} };
        addRow( pageLocale.shellExecutionSupported, pageLocale.available, shell.shell_execution_supported ? pageLocale.yes : pageLocale.no, !!shell.shell_execution_supported );

        if ( shell.shell_execution_supported && shell.commands ) {
            Object.entries( shell.commands ).forEach( ([cmd, status]) => {
                addRow( pageLocale.command + ": " + cmd, pageLocale.available, status ? pageLocale.yes : pageLocale.no, !!status );
            } );
        }

        // Writable Directories
        if ( details.writable ) {
            Object.entries( details.writable ).forEach( ([dir, status]) => {
                addRow( pageLocale.writable + ": " + dir, pageLocale.writable, status ? pageLocale.yes : pageLocale.no, !!status );
            } );
        }

        // Database
        if ( details.database && details.database.driver ) {
            addRow( pageLocale.database + ": " + details.database.driver, details.database.required ?? '—', details.database.current ?? '—', !!details.database.status );
        }
    }

    function addRow(name, required, current, status) {
        const icon = status ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger';
        $compatibilityBody.append( `
            <tr>
                <td>${name}</td>
                <td>${required}</td>
                <td>${current}</td>
                <td class="text-center"><i class="bi ${icon}"></i></td>
            </tr>
        ` );
    }

    function renderUpdateAction(isCompatible, version, hasTestDb) {
        $actionContainer.empty();
        if ( isCompatible ) {
            let verifyButton = '';
            let directButton = '';

            if ( hasTestDb ) {
                verifyButton = `
                    <div>
                        <button type="button" class="btn btn-primary btn-lg px-5" id="btn-verify-update" data-version="${version}">
                            <i class="bi bi-play-circle me-2"></i>${pageLocale.checkUpdateProcess}
                        </button>
                        <p class="small text-muted mt-2 mb-0">${pageLocale.simulateUpdateDescription || 'Verify the update process in a safe environment.'}</p>
                    </div>
                `;
            }
            else {
                directButton = `
                    <div class="text-end" style="width: 100%; max-width: none;">
                        <button type="button" class="btn btn-outline-danger btn-run-actual-update" id="btn-run-actual-update" data-version="${version}" data-manual="true">
                            <i class="bi bi-exclamation-triangle me-2"></i>Update Directly
                        </button>
                        <p class="small text-danger mt-1 mb-0" style="font-size: 0.75rem;">
                            ${pageLocale.updateDirectlyWarning || 'Choosing this action might result in data loss.'}
                        </p>
                    </div>
                `;
            }

            $actionContainer.append( `
                        <div class="d-flex justify-content-between align-items-center">
                            ${verifyButton}
                            ${directButton}
                        </div>
                        <div id="verification-results" class="mt-3 d-none">
                            <div class="alert alert-danger d-none" id="verification-error">
                                <i class="bi bi-exclamation-octagon me-2"></i><span id="verification-error-message"></span>
                            </div>
                            <div class="alert alert-success d-none" id="verification-success">
                                <i class="bi bi-check-circle me-2"></i>${pageLocale.simulationSuccessful || 'Verification successful!'}
                            </div>
                            <div class="alert alert-warning d-none" id="verification-warning">
                                <i class="bi bi-exclamation-triangle me-2"></i>${pageLocale.coreModificationsDetected || 'Modifications detected.'}
                                <ul class="mt-2 mb-0 small" id="modified-files-list"></ul>
                            </div>
                            <button type="button" class="btn btn-success btn-lg px-5 mt-2 btn-run-actual-update" id="btn-run-actual-update" data-version="${version}">
                                <i class="bi bi-download me-2"></i>${pageLocale.updateNow || 'Update Now'}
                            </button>
                        </div>
            ` );
        }
        else {
            $actionContainer.append( `
                            <div class="alert alert-danger border-0 shadow-sm">
                                <h6 class="alert-heading fw-bold"><i class="bi bi-exclamation-octagon-fill me-2"></i>${pageLocale.incompatibleVersionTitle || 'Incompatible System'}</h6>
                                <p class="mb-0">${pageLocale.incompatibleVersion || 'Your system does not meet the requirements for this update.'}</p>
                        </div>
            ` );
        }
    }

    function renderExtensionsUpdates(pluginUpdates, themeUpdates) {
        let $extensionsContainer = $( '#extensions-updates-container' );
        if ( $extensionsContainer.length === 0 ) {
            $extensionsContainer = $( '<div id="extensions-updates-container" class="mt-5"></div>' );
            $updateAvailable.append( $extensionsContainer );
        }
        $extensionsContainer.empty();

        if ( ( pluginUpdates && pluginUpdates.length > 0 ) || ( themeUpdates && themeUpdates.length > 0 ) ) {
            $extensionsContainer.append( `<h5>${pageLocale.extensionsUpdates || 'Extensions Updates'}</h5>` );
            $extensionsContainer.append( `<p class="text-muted small">${pageLocale.extensionsUpdatesDescription || 'The following plugins and themes have updates available. You can update them from their respective pages.'}</p>` );

            if ( pluginUpdates && pluginUpdates.length > 0 ) {
                $extensionsContainer.append( `<h6 class="mt-3">${pageLocale.plugins || 'Plugins'}</h6>` );
                const $pluginList = $( '<ul class="list-group list-group-flush shadow-sm"></ul>' );
                pluginUpdates.forEach( plugin => {
                    $pluginList.append( `
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold">${plugin.name || plugin.slug}</span>
                                    <span class="badge bg-light text-dark ms-2">v${plugin.version || plugin.latest_version || plugin.new_version || '???'}</span>
                                </div>
                                ${plugin.requires ? `<div class="small text-muted mt-1">Requires PHP: ${plugin.requires.php || '—'}</div>` : ''}
                                ${plugin.warning ? `<div class="alert alert-warning py-1 px-2 small mt-2 mb-0"><i class="bi bi-exclamation-triangle-fill me-1"></i>${plugin.warning}</div>` : ''}
                            </div>
                            <div class="ms-3">
                                <a href="${pageLocale.pluginsUrl || '/admin/plugins'}" class="btn btn-sm btn-outline-primary">${pageLocale.managePlugins || 'Manage'}</a>
                            </div>
                        </li>
                    ` );
                } );
                $extensionsContainer.append( $pluginList );
            }

            if ( themeUpdates && themeUpdates.length > 0 ) {
                $extensionsContainer.append( `<h6 class="mt-4">${pageLocale.themes || 'Themes'}</h6>` );
                const $themeList = $( '<ul class="list-group list-group-flush shadow-sm"></ul>' );
                themeUpdates.forEach( theme => {
                    $themeList.append( `
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold">${theme.name || theme.slug}</span>
                                    <span class="badge bg-light text-dark ms-2">v${theme.version || theme.latest_version || theme.new_version || '???'}</span>
                                </div>
                                ${theme.requires ? `<div class="small text-muted mt-1">Requires PHP: ${theme.requires.php || '—'}</div>` : ''}
                                ${theme.warning ? `<div class="alert alert-warning py-1 px-2 small mt-2 mb-0"><i class="bi bi-exclamation-triangle-fill me-1"></i>${theme.warning}</div>` : ''}
                            </div>
                            <div class="ms-3">
                                <a href="${pageLocale.themesUrl || '/admin/themes'}" class="btn btn-sm btn-outline-primary">${pageLocale.manageThemes || 'Manage'}</a>
                            </div>
                        </li>
                    ` );
                } );
                $extensionsContainer.append( $themeList );
            }
        }
    }

    $( document ).on( 'click', '#btn-verify-update', function () {
        const version = $( this ).data( 'version' );
        const $btn = $( this );
        const $overlay = $( '#update-overlay' );
        const $overlayMessage = $( '#overlay-message' );

        $btn.prop( 'disabled', true ).addClass( 'd-none' );
        $overlay.removeClass( 'd-none' );
        $overlayMessage.text( pageLocale.verifying );

        $( '#verification-results' ).addClass( 'd-none' );
        $( '#verification-error' ).addClass( 'd-none' );
        $( '#verification-success' ).addClass( 'd-none' );
        $( '#verification-warning' ).addClass( 'd-none' );

        function runStep(step) {
            $.post( pageLocale.updateRunUrl, {
                    _token: pageLocale.csrfToken,
                    version: version,
                    phase: 'verify_step',
                    step: step
                } )
                .done( function (response) {
                    if ( response.success ) {
                        if ( response.message ) {
                            $overlayMessage.text( response.message );
                        }

                        if ( response.done ) {
                            $overlay.fadeOut( 400, function () {
                                $( this ).addClass( 'd-none' );
                            } );
                            $( '#verification-results' ).removeClass( 'd-none' );
                            if ( response.can_proceed ) {
                                $( '#verification-success' ).removeClass( 'd-none' );
                                $( '#verification-warning' ).addClass( 'd-none' );
                            }
                            else {
                                $( '#verification-success' ).addClass( 'd-none' );
                                $( '#verification-warning' ).removeClass( 'd-none' );
                                const $list = $( '#modified-files-list' );
                                $list.empty();
                                ( response.modified_files || [] ).forEach( file => {
                                    $list.append( `<li>${file}</li>` );
                                } );
                            }
                            $btn.addClass( 'd-none' );
                        }
                        else if ( response.next_step ) {
                            runStep( response.next_step );
                        }
                    }
                } )
                .fail( function (xhr) {
                    const response = xhr.responseJSON;
                    const message = response && response.message ? response.message : pageLocale.verificationFailed;
                    $overlay.fadeOut( 400, function () {
                        $( this ).addClass( 'd-none' );
                    } );
                    $( '#verification-results' ).removeClass( 'd-none' );
                    $( '#verification-error' ).removeClass( 'd-none' );
                    $( '#verification-error-message' ).text( message );
                    $btn.prop( 'disabled', false ).removeClass( 'd-none' );
                } );
        }

        runStep( 'init' );
    } );

    $( document ).on( 'click', '.btn-run-actual-update', function () {
        const isManual = $( this ).data( 'manual' ) === true;
        let warning = pageLocale.confirmUpdate;

        if ( isManual ) {
            warning = pageLocale.updateDirectlyWarningMessage || "WARNING: You are about to perform the update directly on the live site without verifying it in the test environment. This may lead to unforeseen issues. Are you sure you want to proceed at your own risk?";
        }

        if ( !confirm( warning ) ) {
            return;
        }

        const version = $( this ).data( 'version' );
        const $btn = $( this );
        const $overlay = $( '#update-overlay' );
        const $overlayMessage = $( '#overlay-message' );

        $btn.prop( 'disabled', true );

        $overlay.removeClass( 'd-none' ).fadeIn( 200 );
        $overlayMessage.text( pageLocale.updatingValPress || pageLocale.updating );

        function runActualStep(step) {
            $.post( pageLocale.updateRunUrl, {
                    _token: pageLocale.csrfToken,
                    version: version,
                    phase: 'actual_step',
                    step: step
                } )
                .done( function (response) {
                    if ( response.success ) {
                        if ( response.message ) {
                            $overlayMessage.text( response.message );
                        }

                        if ( response.done ) {
                            alert( response.message );
                            location.reload();
                        }
                        else if ( response.next_step ) {
                            runActualStep( response.next_step );
                        }
                    }
                } )
                .fail( function (xhr) {
                    const response = xhr.responseJSON;
                    const message = response && response.message ? response.message : pageLocale.updateFailed;
                    $overlay.fadeOut( 400, function () {
                        $( this ).addClass( 'd-none' );
                    } );
                    alert( message );
                    $btn.prop( 'disabled', false );
                } );
        }

        runActualStep( 'init' );
    } );
    $( document ).on( 'submit', 'form[action*="updates/run"]', function (e) {
        const $form = $( this );
        const $btn = $form.find( 'button[type="submit"]' );

        // We only handle core update through other handlers, but if this form is ever used,
        // we should ensure it's not blocked if it's not plugin/theme.
        // However, since we removed plugin/theme update buttons, this might be redundant.
        if ( $form.find( 'input[name="type"]' ).val() === 'core' ) {
            return;
        }

        e.preventDefault();

        const data = $form.serialize();
        const originalHtml = $btn.html();

        $btn.prop( 'disabled', true ).html( '<span class="spinner-border spinner-border-sm"></span>' );

        $.post( $form.attr( 'action' ), data )
            .done( function (response) {
                if ( response.success ) {
                    alert( response.message );
                    location.reload();
                }
                else {
                    alert( response.message || 'Update failed' );
                    $btn.prop( 'disabled', false ).html( originalHtml );
                }
            } )
            .fail( function (xhr) {
                const response = xhr.responseJSON;
                alert( response && response.message ? response.message : 'Update failed' );
                $btn.prop( 'disabled', false ).html( originalHtml );
            } );
    } );
} );
