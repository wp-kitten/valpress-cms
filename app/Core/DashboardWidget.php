<?php

namespace App\Core;

class DashboardWidget
{
    protected static array $widgets = [];

    /**
     * Register a dashboard widget.
     *
     * @param string $id Unique identifier for the widget.
     * @param string $title Translatable title of the widget.
     * @param callable|string $callback Callback function or view name to render the widget.
     * @param array $args Additional arguments (e.g., priority, width).
     */
    public static function register( string $id, string $title, $callback, array $args = [] ): void
    {
        $defaults = [
            'priority' => 10,
            'width' => 'col-12', // bootstrap class (full width of its container)
        ];

        static::$widgets[ $id ] = array_replace_recursive( $defaults, $args, [
            'id' => $id,
            'title' => $title,
            'callback' => $callback,
        ] );
    }

    /**
     * Remove a registered widget.
     */
    public static function unregister( string $id ): void
    {
        unset( static::$widgets[ $id ] );
    }

    /**
     * Get all registered widgets, sorted by priority and user preference.
     */
    public static function all(): array
    {
        $widgets = static::$widgets;

        // Allow plugins to filter widgets
        $widgets = apply_filters( 'valpress_dashboard_widgets', $widgets );

        // Get user preferences for widget order
        $user_id = auth()->id();
        $order = get_option( "dashboard_widgets_order_{$user_id}", [] );

        if ( !empty( $order ) && is_array( $order ) ) {
            // $order is now expected to be an array of arrays: ['col1' => [...], 'col2' => [...], ...]
            $columns = [ 'col1', 'col2', 'col3', 'col4' ];
            foreach ( $columns as $col ) {
                if ( isset( $order[ $col ] ) && is_array( $order[ $col ] ) ) {
                    foreach ( $order[ $col ] as $id ) {
                        if ( isset( $widgets[ $id ] ) ) {
                            $widgets[ $id ][ 'column' ] = $col;
                        }
                    }
                }
            }

            $sorted = [];
            $flat_order = [];
            foreach ( $columns as $col ) {
                if ( isset( $order[ $col ] ) ) {
                    $flat_order = array_merge( $flat_order, $order[ $col ] );
                }
            }

            if ( empty( $flat_order ) && is_array( $order ) ) {
                $flat_order = $order;
            }

            foreach ( $flat_order as $id ) {
                if ( isset( $widgets[ $id ] ) ) {
                    $sorted[ $id ] = $widgets[ $id ];
                    unset( $widgets[ $id ] );
                }
            }
            $widgets = array_merge( $sorted, $widgets );
        }
        else {
            // Sort by priority if no user preference
            uasort( $widgets, fn( $a, $b ) => $a[ 'priority' ] <=> $b[ 'priority' ] );
        }

        return $widgets;
    }

    /**
     * Render a widget's content.
     */
    public static function render( array $widget, array $data = [] ): string
    {
        $callback = $widget[ 'callback' ];

        if ( is_callable( $callback ) ) {
            return call_user_func( $callback, $data );
        }

        if ( is_string( $callback ) && view()->exists( $callback ) ) {
//            dd( $data );
            return view( $callback )->with( [ 'data' => $data ] )->render();
        }

        return '';
    }
}
