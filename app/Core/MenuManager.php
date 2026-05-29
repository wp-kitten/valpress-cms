<?php

namespace App\Core;

use App\Models\Menu;
use Illuminate\Support\Collection;

class MenuManager
{
    protected static array $menus = [];

    /**
     * Register a menu location.
     */
    public static function registerMenuLocation( string $location, string $description ): void
    {
        static::$menus[ $location ] = [
            'description' => $description,
            'items' => [],
        ];
    }

    /**
     * Get all registered menu locations.
     */
    public static function getMenuLocations(): array
    {
        return static::$menus;
    }

    /**
     * Render a menu for a specific location.
     */
    public static function renderMenu( string $location, array $args = [] ): string
    {
        $menu = static::getMenuByLocation( $location );
        if ( !$menu ) {
            return '';
        }

        $defaults = [
            'container' => 'ul',
            'container_class' => 'navbar-nav',
            'item_class' => 'nav-item',
            'link_class' => 'nav-link',
            'type' => $menu->type ?? array_key_first( valpress_menu_types() ), // Use menu type from database if available
        ];

        $args = array_merge( $defaults, $args );

        // Allow developers to filter menu arguments
        $args = Hooks::applyFilters( 'valpress_nav_menu_args', $args, $location );

        $items = $menu->items ?? [];

        // Allow developers to filter menu items
        $items = Hooks::applyFilters( 'valpress_nav_menu_items', $items, $location, $args );

        if ( empty( $items ) || ( $items instanceof Collection && $items->isEmpty() ) ) {
            return '';
        }

        return static::generateHtml( $items, $args );
    }

    /**
     * Get menu by location (from database).
     * This is a placeholder until the Menu model is implemented.
     */
    protected static function getMenuByLocation( string $location ): ?Menu
    {
        // This will be implemented when we have the database structure
        if ( !class_exists( '\App\Models\Menu' ) ) {
            return null;
        }
        return Menu::query()->where( 'location', $location )->first();
    }

    /**
     * Generate HTML for the menu.
     */
    protected static function generateHtml( iterable $items, array $args ): string
    {
        $html = "<{$args['container']} class=\"{$args['container_class']}\">";
        foreach ( $items as $item ) {
            $html .= static::generateItemHtml( $item, $args );
        }
        $html .= "</{$args['container']}>";
        return $html;
    }

    protected static function generateItemHtml( $item, array $args ): string
    {
        $hasChildren = count( $item->children ?? [] ) > 0;
        $itemClass = $args[ 'item_class' ];
        $linkClass = $args[ 'link_class' ];
        $extraAttrs = '';

        // Check if active
        $currentUrl = request()->url();
        $itemUrl = $item->url;
        // Basic matching could be improved with regex or full URL comparison if needed
        if ( $currentUrl === $itemUrl || request()->is( trim( parse_url( $itemUrl, PHP_URL_PATH ), '/' ) ) ) {
            $linkClass .= ' active';
        }

        $isMegaMenu = ( ( $item->type ?? 'link' ) === 'megamenu' || ( $args[ 'type' ] ?? array_key_first( valpress_menu_types() ) ) === 'megamenu' );

        // If the item itself is marked as megamenu, we handle its children differently
        if ( $isMegaMenu && $hasChildren ) {
            $itemClass .= ' megamenu-item dropdown'; // Bootstrap needs dropdown for toggle
            $linkClass .= ' dropdown-toggle';
            $extraAttrs = ' data-bs-toggle="dropdown" aria-expanded="false"';
        }
        elseif ( $hasChildren ) {
            // Default to dropdown if there are children
            $itemClass .= ' dropdown';
            $linkClass .= ' dropdown-toggle';
            $extraAttrs = ' data-bs-toggle="dropdown" aria-expanded="false"';
        }

        $html = "<li class=\"{$itemClass}\">";
        $html .= "<a class=\"{$linkClass}\" href=\"{$item->url}\"{$extraAttrs}>{$item->title}</a>";

        if ( $hasChildren ) {
            if ( $isMegaMenu ) {
                $html .= '<div class="dropdown-menu megamenu-content p-4">';
                $html .= static::generateMegaMenuHtml( $item->children, $args );
                $html .= '</div>';
            }
            else {
                $html .= '<ul class="dropdown-menu">';
                foreach ( $item->children as $child ) {
                    $childHasChildren = count( $child->children ?? [] ) > 0;
                    if ( $childHasChildren ) {
                        // Recursively render a child if it has its own children
                        $html .= static::generateItemHtml( $child, [
                            'item_class' => 'dropdown-item dropdown-submenu',
                            'link_class' => 'dropdown-item dropdown-toggle',
                            'container' => 'ul',
                            'container_class' => '',
                            'type' => $args[ 'type' ],
                        ] );
                    }
                    else {
                        $childUrl = $child->url;
                        $childActive = ( request()->url() === $childUrl || request()->is( trim( parse_url( $childUrl, PHP_URL_PATH ), '/' ) ) ) ? ' active' : '';
                        $html .= "<li><a class=\"dropdown-item{$childActive}\" href=\"{$child->url}\">{$child->title}</a></li>";
                    }
                }
                $html .= '</ul>';
            }
        }

        $html .= '</li>';

        return $html;
    }

    protected static function generateMegaMenuHtml( iterable $items, array $args ): string
    {
        $html = '<div class="row">';

        foreach ( $items as $item ) {
            $html .= '<div class="col-md">';
            $url = $item->url;
            $activeClass = ( request()->url() === $url || request()->is( trim( parse_url( $url, PHP_URL_PATH ), '/' ) ) ) ? ' active' : '';

            // First level child of megamenu acts as a column heading
            $html .= "<h6 class=\"dropdown-header ps-0 fw-bold\"><a href=\"{$url}\" class=\"text-dark text-decoration-none{$activeClass}\">{$item->title}</a></h6>";

            if ( count( $item->children ?? [] ) > 0 ) {
                $html .= '<ul class="list-unstyled">';
                foreach ( $item->children as $child ) {
                    $childUrl = $child->url;
                    $childActive = ( request()->url() === $childUrl || request()->is( trim( parse_url( $childUrl, PHP_URL_PATH ), '/' ) ) ) ? ' active' : '';
                    $html .= "<li><a href=\"{$childUrl}\" class=\"dropdown-item ps-0{$childActive}\">{$child->title}</a></li>";
                }
                $html .= '</ul>';
            }
            $html .= '</div>';
        }

        $html .= '</div>';
        return $html;
    }
}
