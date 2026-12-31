<!doctype html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="nw-skip" href="#content">Skip to the page</a>
<?php
$nb_links = [
  'wow' => ['/wow/', 'WoW programme', 'WoW programme'],
  'consultation' => ['/consultation/', 'Consultation', 'Consultation'],
  'our-philosophy' => ['/our-philosophy/', 'Our philosophy', 'Our philosophy'],
  'founder-story' => ['/founder-story/', 'Founder’s story', 'Founder’s story'],
  'education' => ['/education/', 'Learn', 'Learn'],
];
?>
<header class="nw-header">
  <a class="nw-header__logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Nirog Bhumi, home"><img src="<?php echo nb_img('logo.png'); ?>" alt="Nirog Bhumi" width="300" height="69"></a>
  <nav class="nw-nav" aria-label="Main">
    <div class="nw-nav__links"><?php foreach ($nb_links as $nb_slug => $nb_link) : ?><a href="<?php echo esc_url(home_url($nb_link[0])); ?>"<?php echo is_page($nb_slug) ? ' aria-current="page"' : ''; ?>><?php echo esc_html($nb_link[1]); ?></a><?php endforeach; ?></div>
    <?php do_action('nirog_bhumi_header_end'); ?>
    <a class="nw-nav__join" href="<?php echo esc_url(home_url('/wow/join/')); ?>">Join WoW</a>
    <details class="nw-menu"><summary>Menu</summary><div class="nw-menu__panel"><?php foreach ($nb_links as $nb_link) : ?><a href="<?php echo esc_url(home_url($nb_link[0])); ?>"><?php echo esc_html($nb_link[2]); ?></a><?php endforeach; ?></div></details>
  </nav>
</header>
<div class="page-frame" id="content">
