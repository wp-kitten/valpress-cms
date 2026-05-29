<?php

namespace App\Core;

class ScriptManager
{
    protected static array $scripts = [];
    protected static array $styles = [];

    /**
     * Enqueue a script.
     */
    public static function enqueueScript( string $handle, string $src, array $deps = [], string $ver = '1.0', bool $in_footer = true ): void
    {
        static::$scripts[ $handle ] = [
            'src' => $src,
            'deps' => $deps,
            'ver' => $ver,
            'in_footer' => $in_footer,
        ];
    }

    /**
     * Dequeue a script.
     */
    public static function dequeueScript( string $handle ): void
    {
        unset( static::$scripts[ $handle ] );
    }

    /**
     * Enqueue a style.
     */
    public static function enqueueStyle( string $handle, string $src, array $deps = [], string $ver = '1.0' ): void
    {
        static::$styles[ $handle ] = [
            'src' => $src,
            'deps' => $deps,
            'ver' => $ver,
        ];
    }

    /**
     * Dequeue a style.
     */
    public static function dequeueStyle( string $handle ): void
    {
        unset( static::$styles[ $handle ] );
    }

    /**
     * Render enqueued styles.
     */
    public static function renderStyles(): string
    {
        $html = '';
        foreach ( static::$styles as $handle => $args ) {
            $src = $args[ 'src' ] . '?ver=' . $args[ 'ver' ];
            $html .= "<link rel=\"stylesheet\" id=\"{$handle}-css\" href=\"{$src}\" type=\"text/css\" media=\"all\" />\n";
        }
        return $html;
    }

    /**
     * Render enqueued scripts.
     */
    public static function renderScripts( bool $footer = true ): string
    {
        $html = '';
        foreach ( static::$scripts as $handle => $args ) {
            if ( $args[ 'in_footer' ] !== $footer ) {
                continue;
            }
            $src = $args[ 'src' ] . '?ver=' . $args[ 'ver' ];
            $html .= "<script type=\"text/javascript\" id=\"{$handle}-js\" src=\"{$src}\"></script>\n";
        }
        return $html;
    }
}
