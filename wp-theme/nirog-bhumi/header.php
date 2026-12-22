<!doctype html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="page-frame">
<header class="nb-header">
  <a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img-logo.png'); ?>" alt="<?php bloginfo('name'); ?>" width="300" height="69" loading="eager" decoding="async"></a>
  <button class="menu" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="primary-navigation" data-menu-toggle><span></span><span></span></button>
  <nav id="primary-navigation" data-menu><div class="nav-dropdown" data-nav-dropdown><button class="nav-dropdown-toggle" type="button" aria-expanded="false" aria-haspopup="true" data-nav-dropdown-toggle>About</button><div class="nav-dropdown-menu"><a href="<?php echo esc_url(home_url('/about/')); ?>">About Us</a><a href="<?php echo esc_url(home_url('/founder-story/')); ?>">Founder's Story</a></div></div><?php if (nirog_bhumi_programmes_visible()) : ?><a href="<?php echo esc_url(home_url('/programmes/')); ?>">Our Programs</a><?php endif; ?><a href="<?php echo esc_url(home_url('/#method')); ?>">How it works</a><a href="<?php echo esc_url(home_url('/consultation/')); ?>">Consultation</a><?php if (function_exists('nirog_bhumi_store_catalogue_is_visible') && nirog_bhumi_store_catalogue_is_visible()) : ?><a href="<?php echo esc_url(home_url('/store/')); ?>">Store</a><?php endif; ?><a href="<?php echo esc_url(home_url('/education/')); ?>">Learn</a><a href="<?php echo esc_url(home_url('/faqs/')); ?>">FAQs</a></nav>
  <span class="nb-header-end"><a class="nbx-header-book" href="<?php echo esc_url(is_front_page() || is_page('consultation') ? '#consultation-form' : home_url('/consultation/')); ?>">Book<span> consultation</span></a><?php do_action('nirog_bhumi_header_end'); ?></span>
</header>
