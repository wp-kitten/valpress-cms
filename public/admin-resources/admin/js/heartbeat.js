( function ($) {
    let inactivityTime = 0;

    // Use localized value or fallback to 30 minutes
    const logoutMinutes = ( window.ADMIN_LOCALE && window.ADMIN_LOCALE.heartbeatLogoutTime )
        ? window.ADMIN_LOCALE.heartbeatLogoutTime
        : 30;

    const maxInactivity = logoutMinutes * 60; // Convert to seconds
    const warningTime = maxInactivity - 60; // Show warning 1 minute before logout
    let warningShown = false;

    // Reset inactivity timer on user activity
    function resetTimer() {
        inactivityTime = 0;
        if ( warningShown ) {
            hideWarning();
            warningShown = false;
        }
    }

    // Events to monitor for activity
    const events = ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart'];
    events.forEach( event => {
        document.addEventListener( event, resetTimer, true );
    } );

    function showWarning() {
        if ( warningShown ) {
            return;
        }

        // Create toast element if it doesn't exist
        let toastEl = document.getElementById( 'heartbeat-warning-toast' );
        if ( !toastEl ) {
            const toastHtml = `
                <div id="heartbeat-warning-toast" class="toast align-items-center text-white bg-warning border-0 position-fixed bottom-0 end-0 m-3" role="alert" aria-live="assertive" aria-atomic="true" data-bs-autohide="false">
                    <div class="d-flex">
                        <div class="toast-body">
                            You have been inactive for a while. You will be logged out in 1 minute.
                            <div class="mt-2 pt-2 border-top">
                                <button type="button" class="btn btn-light btn-sm" id="heartbeat-stay-logged-in">Stay logged in</button>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                </div>
            `;
            document.body.insertAdjacentHTML( 'beforeend', toastHtml );
            toastEl = document.getElementById( 'heartbeat-warning-toast' );

            document.getElementById( 'heartbeat-stay-logged-in' ).addEventListener( 'click', function () {
                resetTimer();
                const toast = bootstrap.Toast.getInstance( toastEl );
                toast.hide();
            } );
        }

        const toast = new bootstrap.Toast( toastEl );
        toast.show();
        warningShown = true;
    }

    function hideWarning() {
        const toastEl = document.getElementById( 'heartbeat-warning-toast' );
        if ( toastEl ) {
            const toast = bootstrap.Toast.getInstance( toastEl );
            if ( toast ) {
                toast.hide();
            }
        }
    }

    function logout() {
        const logoutForm = document.getElementById( 'admin-logout-form' );
        if ( logoutForm ) {
            logoutForm.submit();
        }
        else {
            // Fallback
            window.location.href = '/logout';
        }
    }

    // Check inactivity every 10 seconds (internal precision)
    // The requirement says "run every minute to check user's activity"
    // But to show a warning at 4 minutes and logout at 5 minutes exactly,
    // we should check more frequently or align with the minute requirement.
    // "it will run every minute to check user's activity"

    setInterval( function () {
        inactivityTime += 60; // Increment by 1 minute

        if ( inactivityTime >= maxInactivity ) {
            logout();
        }
        else if ( inactivityTime >= warningTime ) {
            showWarning();
        }
    }, 60000 ); // Every 1 minute

} )( jQuery );
