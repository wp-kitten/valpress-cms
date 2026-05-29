<?php

namespace App\Core;

use Illuminate\Support\Facades\Request;

class AdminMenu
{
    protected static array $items = [];

    /**
     * Internal cache for active items.
     */
    protected static ?string $activeId = null;

    /**
     * Whether activeId was set manually.
     */
    protected static bool $manualActiveId = false;

    /**
     * Add a menu item.
     */
    public static function add( string $id, string $title, string|callable $url, string $icon = 'bi-circle', int $order = 10, ?string $parent = null, ?string $permission = null ): void
    {
        static::$items[ $id ] = [
            'id' => $id,
            'title' => $title,
            'url' => $url,
            'icon' => $icon,
            'order' => $order,
            'parent' => $parent,
            'permission' => $permission,
        ];
        static::$activeId = null; // Invalidate cache
    }

    /**
     * Remove a menu item.
     */
    public static function remove( string $id ): void
    {
        unset( static::$items[ $id ] );
        static::$activeId = null; // Invalidate cache
    }

    /**
     * Clear all menu items.
     */
    public static function clear(): void
    {
        static::$items = [];
        static::$activeId = null;
        static::$manualActiveId = false;
    }

    /**
     * Set the active item manually.
     */
    public static function setActive( string $id ): void
    {
        static::$activeId = $id;
        static::$manualActiveId = true;
    }

    /**
     * Get all menu items, filtered and sorted.
     */
    public static function getItems(): array
    {
        // Allow developers to add/remove items via filter
        $items = apply_filters( 'valpress_admin_menu_items', static::$items );

        // Filter by permissions
        $user = auth()->user();
        $items = array_filter( $items, function ( $item ) use ( $user ) {
            if ( !$user ) {
                return false;
            }

            // Administrator role bypasses all permission checks
            if ( $user->hasRole( 'administrator' ) ) {
                return true;
            }

            if ( !empty( $item[ 'permission' ] ) && !$user->hasPermission( $item[ 'permission' ] ) ) {
                return false;
            }

            return true;
        } );

        // Sort items by order before building tree
        uasort( $items, fn( $a, $b ) => ( $a[ 'order' ] ?? 10 ) <=> ( $b[ 'order' ] ?? 10 ) );

        // Resolve URLs if they are callables
        foreach ( $items as $id => &$item ) {
            if ( is_callable( $item[ 'url' ] ) ) {
                $item[ 'url' ] = call_user_func( $item[ 'url' ] );
            }
        }
        unset( $item );

        // Identify the single most active item if not already set
        if ( static::$activeId === null ) {
            static::findActiveItem( $items );
        }

        // Build tree structure
        $tree = [];
        $children = [];

        foreach ( $items as $item ) {
            if ( !empty( $item[ 'parent' ] ) ) {
                $children[] = $item;
            }
            else {
                $tree[ $item[ 'id' ] ] = $item;
                $tree[ $item[ 'id' ] ][ 'children' ] = [];
            }
        }

        foreach ( $children as $child ) {
            if ( isset( $tree[ $child[ 'parent' ] ] ) ) {
                $tree[ $child[ 'parent' ] ][ 'children' ][] = $child;
            }
        }

        // Final sort for each level
        uasort( $tree, fn( $a, $b ) => ( $a[ 'order' ] ?? 10 ) <=> ( $b[ 'order' ] ?? 10 ) );
        foreach ( $tree as &$item ) {
            if ( !empty( $item[ 'children' ] ) ) {
                usort( $item[ 'children' ], fn( $a, $b ) => ( $a[ 'order' ] ?? 10 ) <=> ( $b[ 'order' ] ?? 10 ) );
            }
        }
        unset( $item );

        // Apply final filter to allow absolute control over the tree
        return apply_filters( 'valpress_admin_menu_tree', $tree );
    }

    /**
     * Find and cache the most relevant active item.
     */
    protected static function findActiveItem( array $items ): void
    {
        if ( static::$manualActiveId ) {
            return;
        }

        static::$activeId = null;

        $currentUrl = Request::url();
        $fullUrl = Request::fullUrl();
        $currentPath = parse_url( $currentUrl, PHP_URL_PATH );
        parse_str( parse_url( $fullUrl, PHP_URL_QUERY ) ?? '', $currentQuery );

        $bestMatch = null;
        $bestScore = -1;

        foreach ( $items as $id => $item ) {
            $itemUrl = $item[ 'url' ];
            // Ensure itemUrl is absolute for comparison if it's just a path
            if ( !str_starts_with( $itemUrl, 'http' ) && !empty( $itemUrl ) ) {
                $itemUrl = url( $itemUrl );
            }
            $score = 0;

            if ( $fullUrl === $itemUrl || $currentUrl === $itemUrl ) {
                $score = 1000; // Increased to ensure it beats path matches
                // Prefer submenu items over parents on exact URL match
                if ( !empty( $item[ 'parent' ] ) ) {
                    $score += 1;
                }
            }
            else {
                $itemPath = parse_url( $itemUrl, PHP_URL_PATH );
                parse_str( parse_url( $itemUrl, PHP_URL_QUERY ) ?? '', $itemQuery );

                if ( $currentPath === $itemPath ) {
                    $score = 100; // Path matches exactly
                    // Match query parameters
                    $queryMatchCount = 0;
                    foreach ( $itemQuery as $key => $value ) {
                        if ( isset( $currentQuery[ $key ] ) && $currentQuery[ $key ] == $value ) {
                            $queryMatchCount++;
                        }
                        else {
                            $score = 0; // Required param missing or mismatch
                            break;
                        }
                    }
                    if ( $score > 0 ) {
                        $score += $queryMatchCount;
                    }
                }
                elseif ( str_starts_with( $currentPath, $itemPath . '/' ) ) {
                    $score = 10;
                    // For sub-paths, we give a boost for matching query params
                    // but we don't invalidate the score if they don't match,
                    // UNLESS there's a param in item but not in current,
                    // or it mismatches.
                    foreach ( $itemQuery as $key => $value ) {
                        if ( isset( $currentQuery[ $key ] ) ) {
                            if ( $currentQuery[ $key ] == $value ) {
                                $score += 2; // Match!
                            }
                            else {
                                $score = 0; // Mismatch
                                break;
                            }
                        }
                        // If param is in item but not in current,
                        // we keep score 10 but don't boost.
                        // This allows /admin/posts/edit/1 to match /admin/posts?post_type=post
                        // as a fallback if nothing else matches better.
                    }
                }
            }

            if ( $score > $bestScore ) {
                $bestScore = $score;
                $bestMatch = $id;
            }
            elseif ( $score > 0 && $score === $bestScore ) {
                // If scores are equal, prefer the one with longer URL (more specific)
                if ( strlen( $itemUrl ) > strlen( $items[ $bestMatch ][ 'url' ] ) ) {
                    $bestMatch = $id;
                }
            }
        }

        if ( $bestScore > 0 ) {
            static::$activeId = $bestMatch;
        }
    }

    /**
     * Check if a menu item is active.
     */
    public static function isActive( array $item ): bool
    {
        if ( static::$activeId === $item[ 'id' ] ) {
            return true;
        }

        // Check if any child is active
        if ( !empty( $item[ 'children' ] ) ) {
            foreach ( $item[ 'children' ] as $child ) {
                if ( static::isActive( $child ) ) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Render the admin menu.
     */
    public static function render(): string
    {
        $items = static::getItems();
        $html = '<ul class="nav flex-column">';

        foreach ( $items as $item ) {
            $isActive = static::isActive( $item );
            $hasChildren = !empty( $item[ 'children' ] );
            $collapseId = 'menu-' . $item[ 'id' ];

            $html .= '<li class="nav-item">';

            if ( $hasChildren ) {
                $html .= sprintf(
                    '<a class="nav-link d-flex justify-content-between align-items-center %s" href="#%s" data-bs-toggle="collapse" aria-expanded="%s">
                        <span class="nav-item-text"><i class="bi %s me-2"></i> <span>%s</span></span>
                        <i class="bi bi-chevron-down small transition-icon %s"></i>
                    </a>',
                    $isActive ? 'active' : '',
                    $collapseId,
                    $isActive ? 'true' : 'false',
                    $item[ 'icon' ],
                    __( $item[ 'title' ] ) . apply_filters( "valpress_admin_menu_badge_{$item['id']}", '' ),
                    $isActive ? '' : 'rotate-n90'
                );

                $html .= sprintf(
                    '<div class="collapse %s" id="%s">
                        <ul class="nav flex-column ms-3 mt-1">',
                    $isActive ? 'show' : '',
                    $collapseId
                );

                foreach ( $item[ 'children' ] as $child ) {
                    $isChildActive = static::isActive( $child );
                    $childIcon = $child[ 'icon' ] ?: 'bi-circle';
                    $html .= sprintf(
                        '<li class="nav-item">
                            <a class="nav-link py-1 %s" href="%s">
                                <i class="bi %s me-2 small"></i> %s
                            </a>
                        </li>',
                        $isChildActive ? 'active' : '',
                        $child[ 'url' ],
                        $childIcon,
                        __( $child[ 'title' ] ) . apply_filters( "valpress_admin_menu_badge_{$child['id']}", '' )
                    );
                }

                $html .= '</ul></div>';
            }
            else {
                $html .= sprintf(
                    '<a class="nav-link %s" href="%s">
                        <span class="nav-item-text"><i class="bi %s me-2"></i> <span>%s</span></span>
                    </a>',
                    $isActive ? 'active' : '',
                    $item[ 'url' ],
                    $item[ 'icon' ],
                    __( $item[ 'title' ] ) . apply_filters( "valpress_admin_menu_badge_{$item['id']}", '' )
                );
            }

            $html .= '</li>';
        }

        $html .= '</ul>';

        return $html;
    }
}
