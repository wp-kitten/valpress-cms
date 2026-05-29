<?php
/*
Plugin Name: ValPress Hello World
Description: A simple hello world plugin for ValPress.
Version: 1.0.0
Author: ValPress Team
*/

add_filter( 'the_content', function ( $content ) {
    return $content . '<div class="m-3 bg-light text-bg-light p-2"><p>Hello World! This is a content added by the Hello World plugin.</p></div>';
} );
