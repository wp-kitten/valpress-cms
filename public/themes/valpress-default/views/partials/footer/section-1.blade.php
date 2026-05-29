<div class="col-lg-4">
    <h5 class="fw-bold text-white mb-4"><?php echo App\Models\Setting::get( 'site_title', 'ValPress' ); ?></h5>
    <p class="small pe-lg-5">
        <?php echo __( 'Sharing insights, experiences and technical guides about the modern web development and content management.' ); ?>
    </p>
    <div class="d-flex gap-3 fs-5 mt-4">
        <a href="#" class="text-secondary hover-white"><i class="bi bi-twitter-x"></i></a>
        <a href="#" class="text-secondary hover-white"><i class="bi bi-facebook"></i></a>
        <a href="#" class="text-secondary hover-white"><i class="bi bi-linkedin"></i></a>
        <a href="#" class="text-secondary hover-white"><i class="bi bi-github"></i></a>
    </div>
</div>

<div class="col-6 col-lg-2">
    <h6 class="text-white fw-bold mb-4 text-uppercase small"><?php echo __( 'Company' ); ?></h6>
    <ul class="list-unstyled small">
        <li class="mb-2"><a href="<?php echo route( 'home' ); ?>" class="text-secondary text-decoration-none hover-white"><?php echo __( 'Home' ); ?></a></li>
        <li class="mb-2"><a href="#" class="text-secondary text-decoration-none hover-white"><?php echo __( 'About Us' ); ?></a></li>
        <li class="mb-2"><a href="#" class="text-secondary text-decoration-none hover-white"><?php echo __( 'Contact' ); ?></a></li>
        <li class="mb-2"><a href="#" class="text-secondary text-decoration-none hover-white"><?php echo __( 'Privacy Policy' ); ?></a></li>
    </ul>
</div>

<div class="col-6 col-lg-2">
    <h6 class="text-white fw-bold mb-4 text-uppercase small"><?php echo __( 'Resources' ); ?></h6>
    <ul class="list-unstyled small">
        <li class="mb-2"><a href="<?php echo route( 'blog' ); ?>" class="text-secondary text-decoration-none hover-white"><?php echo __( 'Our Blog' ); ?></a>
        </li>
        <li class="mb-2"><a href="#" class="text-secondary text-decoration-none hover-white"><?php echo __( 'Documentation' ); ?></a></li>
        <li class="mb-2"><a href="#" class="text-secondary text-decoration-none hover-white"><?php echo __( 'Community' ); ?></a></li>
        <li class="mb-2"><a href="#" class="text-secondary text-decoration-none hover-white"><?php echo __( 'Help Center' ); ?></a></li>
    </ul>
</div>

<div class="col-6 col-lg-2">
    <?php
    $locale = app()->getLocale();
    $footer_categories = App\Models\Category::query();
    $footer_categories = apply_filters( 'valpress_filter_by_locale', $footer_categories, 'category', $locale );
    $footer_categories = $footer_categories->get()->filter( function ( $cat ) use ( $locale ) {
        $count_query = $cat->posts()->where( 'post_type', 'post' )->where( 'post_status', 'publish' );
        $count_query = apply_filters( 'valpress_filter_by_locale', $count_query, 'post', $locale );
        return $count_query->count() > 0;
    } )->take( 4 );
    ?>
    <h6 class="text-white fw-bold mb-4 text-uppercase small"><?php echo __( 'Categories' ); ?></h6>
    <ul class="list-unstyled small">
        <?php foreach ( $footer_categories as $cat ): ?>
        <li class="mb-2">
            <a href="<?php echo route( 'category.show', $cat->slug ); ?>" class="text-secondary text-decoration-none hover-white"><?php echo $cat->name; ?></a>
        </li>
        <?php endforeach; ?>
    </ul>
</div>
