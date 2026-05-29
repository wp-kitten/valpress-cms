document.addEventListener( 'DOMContentLoaded', function () {
    const sidebar = document.getElementById( 'sidebarMenu' );
    const mainContent = document.querySelector( 'main' );
    const collapseBtn = document.getElementById( 'collapse-menu' );

    if ( !sidebar || !collapseBtn ) {
        return;
    }

    // Load state from localStorage
    const isCollapsed = localStorage.getItem( 'valpress_sidebar_collapsed' ) === 'true';

    if ( isCollapsed ) {
        sidebar.classList.add( 'sidebar-collapsed' );
        if ( mainContent ) {
            mainContent.classList.add( 'content-expanded' );
        }
        updateCollapseIcon( true );
    }

    function updateCollapseIcon(collapsed) {
        const icon = collapseBtn.querySelector( 'i' );
        if ( collapsed ) {
            icon.classList.remove( 'bi-arrow-bar-left' );
            icon.classList.add( 'bi-arrow-bar-right' );
        }
        else {
            icon.classList.remove( 'bi-arrow-bar-right' );
            icon.classList.add( 'bi-arrow-bar-left' );
        }
    }

    collapseBtn.addEventListener( 'click', function () {
        sidebar.classList.toggle( 'sidebar-collapsed' );
        const currentlyCollapsed = sidebar.classList.contains( 'sidebar-collapsed' );

        if ( mainContent ) {
            mainContent.classList.toggle( 'content-expanded', currentlyCollapsed );
        }

        updateCollapseIcon( currentlyCollapsed );

        localStorage.setItem( 'valpress_sidebar_collapsed', currentlyCollapsed );

        // Dispatch window resize event to trigger any layout adjustments in other scripts
        window.dispatchEvent( new Event( 'resize' ) );
    } );

    // Redirect to first child when clicking parent menu items in collapsed sidebar
    sidebar.addEventListener( 'click', function (e) {
        if ( sidebar.classList.contains( 'sidebar-collapsed' ) ) {
            const navLink = e.target.closest( '.nav-link[data-bs-toggle="collapse"]' );
            if ( navLink ) {
                e.preventDefault();
                e.stopImmediatePropagation(); // Use stopImmediatePropagation to be even more aggressive

                // Find the first child link in the associated collapse element
                const targetId = navLink.getAttribute( 'href' ) || navLink.dataset.bsTarget;
                if ( targetId ) {
                    const collapseEl = document.querySelector( targetId );
                    if ( collapseEl ) {
                        // Temporarily disable transitions to avoid any flickering
                        collapseEl.style.transition = 'none';
                        const firstChildLink = collapseEl.querySelector( '.nav-link' );
                        if ( firstChildLink && firstChildLink.getAttribute( 'href' ) ) {
                            window.location.href = firstChildLink.getAttribute( 'href' );
                        }
                    }
                }
            }
        }
    }, true ); // Use capture to intercept before Bootstrap's data-api

    // Prevent Bootstrap collapse events when sidebar is collapsed
    sidebar.addEventListener( 'show.bs.collapse', function (e) {
        if ( sidebar.classList.contains( 'sidebar-collapsed' ) ) {
            e.preventDefault();
            e.stopPropagation();
        }
    }, true );

    sidebar.addEventListener( 'hide.bs.collapse', function (e) {
        if ( sidebar.classList.contains( 'sidebar-collapsed' ) ) {
            e.preventDefault();
            e.stopPropagation();
        }
    }, true );

    // Adjust fixed submenus top position on hover
    sidebar.addEventListener( 'mouseenter', function (e) {
        if ( !sidebar.classList.contains( 'sidebar-collapsed' ) ) {
            return;
        }

        const navItem = e.target.closest( '.nav-item' );
        if ( navItem ) {
            const collapse = navItem.querySelector( '.collapse' );
            if ( collapse ) {
                const rect = navItem.getBoundingClientRect();
                collapse.style.top = rect.top + 'px';
            }
        }
    }, true );
} );
