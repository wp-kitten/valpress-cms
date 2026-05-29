<?php

use App\Core\ValPressOne;

add_action( 'admin_init', function () {
    ValPressOne::notify();
} );

add_action( 'valpress_admin_post_editor', function ( string $content ) {
    ?>
    <div id="page-builder">
        <textarea id="post_content_blocks_textarea" name="post_content_blocks" rows="20" style="width:100%; margin: 0; padding: 2px;"><?php echo $content; ?></textarea>
    </div>
    <?php
} );
