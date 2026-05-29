<?php

namespace App\Core;

class Hooks
{
    protected static array $actions = [];
    protected static array $filters = [];

    /**
     * Add an action.
     */
    public static function addAction( string $tag, callable $function_to_add, int $priority = 10, int $accepted_args = 1 ): void
    {
        static::addHook( 'actions', $tag, $function_to_add, $priority, $accepted_args );
    }

    /**
     * Do an action.
     */
    public static function doAction( string $tag, ...$arg ): void
    {
        if ( !isset( static::$actions[ $tag ] ) ) {
            return;
        }

        $hooks = static::$actions[ $tag ];
        ksort( $hooks );

        foreach ( $hooks as $priority => $functions ) {
            foreach ( $functions as $function ) {
                call_user_func_array( $function[ 'callback' ], array_slice( $arg, 0, $function[ 'accepted_args' ] ) );
            }
        }
    }

    /**
     * Add a filter.
     */
    public static function addFilter( string $tag, callable $function_to_add, int $priority = 10, int $accepted_args = 1 ): void
    {
        static::addHook( 'filters', $tag, $function_to_add, $priority, $accepted_args );
    }

    /**
     * Apply filters.
     */
    public static function applyFilters( string $tag, $value, ...$arg )
    {
        if ( !isset( static::$filters[ $tag ] ) ) {
            return $value;
        }

        $hooks = static::$filters[ $tag ];
        ksort( $hooks );

        foreach ( $hooks as $priority => $functions ) {
            foreach ( $functions as $function ) {
                $args = array_merge( [ $value ], array_slice( $arg, 0, $function[ 'accepted_args' ] - 1 ) );
                $value = call_user_func_array( $function[ 'callback' ], $args );
            }
        }

        return $value;
    }

    /**
     * Internal helper to add a hook.
     */
    protected static function addHook( string $type, string $tag, callable $function_to_add, int $priority, int $accepted_args ): void
    {
        if ( !isset( static::$$type[ $tag ] ) ) {
            static::$$type[ $tag ] = [];
        }

        if ( !isset( static::$$type[ $tag ][ $priority ] ) ) {
            static::$$type[ $tag ][ $priority ] = [];
        }

        static::$$type[ $tag ][ $priority ][] = [
            'callback' => $function_to_add,
            'accepted_args' => $accepted_args,
        ];
    }

    /**
     * Remove all hooks for a tag.
     * @internal For testing purposes.
     */
    public static function removeAllFilters( string $tag ): void
    {
        unset( static::$filters[ $tag ] );
    }

    /**
     * Remove all actions for a tag.
     * @internal For testing purposes.
     */
    public static function removeAllActions( string $tag ): void
    {
        unset( static::$actions[ $tag ] );
    }
}
