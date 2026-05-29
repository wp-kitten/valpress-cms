<?php

namespace App\Core;

class ShortcodeManager
{
    /**
     * Registered shortcodes.
     *
     * @var array
     */
    protected static array $shortcodes = [];

    /**
     * Add a new shortcode.
     *
     * @param string $tag
     * @param callable $callback
     */
    public static function add( string $tag, callable $callback ): void
    {
        static::$shortcodes[ $tag ] = $callback;
    }

    /**
     * Remove a shortcode.
     *
     * @param string $tag
     */
    public static function remove( string $tag ): void
    {
        unset( static::$shortcodes[ $tag ] );
    }

    /**
     * Parse and process shortcodes in content.
     *
     * @param string $content
     * @return string
     */
    public static function process( string $content ): string
    {
        if ( empty( static::$shortcodes ) ) {
            return $content;
        }

        $pattern = static::getShortcodeRegex();

        return preg_replace_callback( "/$pattern/", [ static::class, 'doShortcodeTag' ], $content );
    }

    /**
     * Regular expression for finding shortcodes.
     *
     * @return string
     */
    protected static function getShortcodeRegex(): string
    {
        $tags = array_keys( static::$shortcodes );
        $tagregexp = join( '|', array_map( 'preg_quote', $tags ) );

        // This regex is inspired by WordPress's get_shortcode_regex()
        return
            '\\['                              // Opening bracket
            . '(\\[?)'                         // 1: Optional second opening bracket for escaping
            . "($tagregexp)"                   // 2: Shortcode name
            . '(?![\\w-])'                     // Not followed by word character or hyphen
            . '('                              // 3: Unroll the loop: Inside the opening tag
            . '[^\\]\\/]*'                 // Not a closing bracket or forward slash
            . '(?:'
            . '\\/(?!\\])'             // A forward slash not followed by a closing bracket
            . '[^\\]\\/]*'             // Not a closing bracket or forward slash
            . ')*'
            . ')'
            . '(?:'
            . '(\\/)'                      // 4: Self-closing slash
            . '\\]'                        // Closing bracket
            . '|'
            . '\\]'                        // Closing bracket
            . '(?:'
            . '('                      // 5: Unroll the loop: Content between tags
            . '[^\\[]*'            // Not an opening bracket
            . '(?:'
            . '\\[(?!\\/\\2\\])' // An opening bracket not followed by the closing tag
            . '[^\\[]*'        // Not an opening bracket
            . ')*'
            . ')'
            . '\\[\\/\\2\\]'           // Closing tag
            . ')?'
            . ')'
            . '(\\]?)';                        // 6: Optional second closing bracket for escaping
    }

    /**
     * Callback for preg_replace_callback to handle each shortcode tag.
     *
     * @param array $m
     * @return string
     */
    protected static function doShortcodeTag( array $m ): string
    {
        // allow [[foo]] syntax for escaping a shortcode
        if ( $m[ 1 ] == '[' && $m[ 6 ] == ']' ) {
            return substr( $m[ 0 ], 1, -1 );
        }

        $tag = $m[ 2 ];
        $attr = static::parseAttributes( $m[ 3 ] );
        $content = isset( $m[ 5 ] ) ? $m[ 5 ] : null;

        return $m[ 1 ] . call_user_func( static::$shortcodes[ $tag ], $attr, $content, $tag ) . $m[ 6 ];
    }

    /**
     * Parse attributes from shortcode tag.
     *
     * @param string $text
     * @return array
     */
    protected static function parseAttributes( string $text ): array
    {
        $attributes = [];
        $pattern = '/([\w-]+)\s*=\s*"([^"]*)"(?:\s|$)|([\w-]+)\s*=\s*\'([^\']*)\'(?:\s|$)|([\w-]+)\s*=\s*([^\s\'"]+)(?:\s|$)|"([^"]*)"(?:\s|$)|(\S+)(?:\s|$)/';
        $text = preg_replace( "/[\x{00a0}\x{200b}]+/u", " ", $text );

        if ( preg_match_all( $pattern, $text, $match, PREG_SET_ORDER ) ) {
            foreach ( $match as $m ) {
                if ( !empty( $m[ 1 ] ) ) {
                    $attributes[ strtolower( $m[ 1 ] ) ] = stripcslashes( $m[ 2 ] );
                }
                elseif ( !empty( $m[ 3 ] ) ) {
                    $attributes[ strtolower( $m[ 3 ] ) ] = stripcslashes( $m[ 4 ] );
                }
                elseif ( !empty( $m[ 5 ] ) ) {
                    $attributes[ strtolower( $m[ 5 ] ) ] = stripcslashes( $m[ 6 ] );
                }
                elseif ( isset( $m[ 7 ] ) && strlen( $m[ 7 ] ) ) {
                    $attributes[] = stripcslashes( $m[ 7 ] );
                }
                elseif ( isset( $m[ 8 ] ) && strlen( $m[ 8 ] ) ) {
                    $attributes[] = stripcslashes( $m[ 8 ] );
                }
            }
        }
        else {
            $attributes = ltrim( $text );
        }

        return is_array( $attributes ) ? $attributes : [ $attributes ];
    }
}
