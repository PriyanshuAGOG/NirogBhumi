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
  'wow' => ['/wow/', 'WoW'],
  'consultation' => ['/consultation/', 'Consultation'],
  'about' => ['', 'About', ['our-philosophy' => ['/our-philosophy/', 'Our philosophy'], 'founder-story' => ['/founder-story/', 'Founder’s story']]],
  'education' => ['/education/', 'Learn'],
  'faqs' => ['/faqs/', 'FAQs'],
];
$nb_menu_link = function ($slug, $link) {
  echo '<a href="' . esc_url(home_url($link[0])) . '"' . (is_page($slug) ? ' aria-current="page"' : '') . '>' . esc_html($link[1]) . '</a>';
};
?>
<header class="nw-header<?php echo is_page(['wow', 'join', 'circle', 'my-place', 'consultation', 'consultation-payment', 'consultation-calendar', 'checkout']) ? ' nw-header--quiet' : ''; ?>">
  <a class="nw-header__logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Nirog Bhumi, home"><img src="<?php echo nb_img('logo.png'); ?>" alt="Nirog Bhumi" width="300" height="69"></a>
  <nav class="nw-nav" aria-label="Main">
    <div class="nw-nav__links"><?php foreach ($nb_links as $nb_slug => $nb_link) : if (empty($nb_link[2])) { $nb_menu_link($nb_slug, $nb_link); continue; } ?><div class="nw-drop" data-drop><button type="button" aria-expanded="false" aria-controls="nw-drop-<?php echo esc_attr($nb_slug); ?>"><?php echo esc_html($nb_link[1]); ?></button><div class="nw-drop__panel" id="nw-drop-<?php echo esc_attr($nb_slug); ?>"><?php foreach ($nb_link[2] as $nb_sub => $nb_item) { $nb_menu_link($nb_sub, $nb_item); } ?></div></div><?php endforeach; ?></div>
    <?php do_action('nirog_bhumi_header_end'); ?>
    <a class="nw-nav__join" href="<?php echo esc_url(home_url('/wow/join/')); ?>">Join WoW</a>
    <details class="nw-menu"><summary><span class="nw-menu__word">Menu</span><span class="nw-menu__word nw-menu__word--close">Close</span></summary><div class="nw-menu__panel"><?php foreach ($nb_links as $nb_slug => $nb_link) : if (empty($nb_link[2])) { $nb_menu_link($nb_slug, $nb_link); continue; } ?><details class="nw-sub"<?php echo is_page(array_keys($nb_link[2])) ? ' open' : ''; ?>><summary><?php echo esc_html($nb_link[1]); ?></summary><?php foreach ($nb_link[2] as $nb_sub => $nb_item) { $nb_menu_link($nb_sub, $nb_item); } ?></details><?php endforeach; ?><div class="nw-menu__more"><a class="nw-btn" href="<?php echo esc_url(home_url('/wow/join/')); ?>">Join WoW, <?php echo esc_html(nirog_wow_rupees(nirog_wow_prices()['base'])); ?></a><a class="nw-btn nw-btn--ghost" href="<?php echo esc_url(home_url('/consultation/')); ?>">Book a consultation, ₹590</a><a class="nw-menu__ask" href="<?php echo esc_url(nb_whatsapp_url()); ?>">Ask us on WhatsApp</a></div></div></details>
  </nav>
</header>
<div class="page-frame" id="content">
