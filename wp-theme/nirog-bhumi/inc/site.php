<?php
/**
 * The redesigned site: which pages exist, which are hidden, what search
 * engines see, and small helpers the templates share.
 */

if (!defined('ABSPATH')) {
  exit;
}

const NIROG_SITE_VERSION = '1.8.2';

/* -------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------- */

function nb_img($file) {
  return esc_url(get_template_directory_uri() . '/assets/img/site/' . $file);
}

function nb_img_size($file) {
  static $sizes = [];
  if (!isset($sizes[$file])) {
    $size = @getimagesize(get_template_directory() . '/assets/img/site/' . $file); // phpcs:ignore WordPress.PHP.NoSilencedErrors
    $sizes[$file] = $size ? 'width="' . (int) $size[0] . '" height="' . (int) $size[1] . '"' : '';
  }
  return $sizes[$file];
}

/** The cards on the homepage, in this order: three of our articles, then two from other places, as on Learn. */
function nirog_site_articles() {
  $ours = [
    'can-meditation-help-us-eat-real-food' => 'What ultra-processed food does, and how awareness helps.',
    'beyond-self-blame-a-kinder-more-practical-way-to-care-for-your-health' => 'Caring for yourself without the harsh inner voice.',
    'is-fibre-the-superfood-for-reversing-type-2-diabetes' => 'How whole plant foods help you reach enough fibre.',
  ];
  $articles = [];
  foreach ($ours as $slug => $say) {
    $post = get_page_by_path($slug, OBJECT, 'nb_education_post');
    if (!$post || 'publish' !== $post->post_status) {
      continue;
    }
    $articles[] = ['title' => html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8'), 'url' => get_permalink($post), 'topic' => 'Nirog Bhumi', 'say' => $say, 'away' => false];
  }
  $articles[] = ['title' => 'How slow chewing can help prevent diabetes and other health issues', 'url' => 'https://timesofindia.indiatimes.com/life-style/health-fitness/health-news/how-slow-chewing-can-help-prevent-diabetes-and-other-health-issues/articleshow/112176800.cms', 'topic' => 'Times of India', 'say' => 'Why eating slowly helps you feel full sooner.', 'away' => true];
  $articles[] = ['title' => 'Bollywood template of big biceps and 6-pack is not fitness', 'url' => 'https://timesofindia.indiatimes.com/life-style/health-plus/bollywood-template-of-big-biceps-6-pack-isnt-fitness-living-healthy-is/articleshow/129633763.cms', 'topic' => 'Times of India', 'say' => 'Fitness is about healthy living, more than big muscles.', 'away' => true];
  return $articles;
}

/** The full notice under the Digital Personal Data Protection Act, 2023 is the first part of the privacy policy. */
function nirog_data_notice_url() {
  return home_url('/privacy-policy/#data-notice');
}

/** Bump this whenever the wording below changes, so each saved consent says which words were agreed to. */
const NIROG_CONSENT_VERSION = '2027-01';

/**
 * The notice and the unticked box shown wherever a form asks for personal details
 * (Digital Personal Data Protection Act, 2023). $what and $why are plain text.
 */
function nirog_consent_html($what, $why, $field = 'data_consent') {
  echo '<div class="nb-consent"><p><strong>Data protection notice.</strong> We collect ' . esc_html($what) . '. We use these only ' . esc_html($why) . ', and keep them only as long as needed for that or as the law requires. You can see, correct or delete your details, withdraw your consent or raise a complaint with us at <a href="mailto:priyanshu@nirogbhumi.com">priyanshu@nirogbhumi.com</a>. If we do not settle it, you can complain to the Data Protection Board of India. <a target="_blank" rel="noopener" href="' . esc_url(nirog_data_notice_url()) . '">Read the full notice</a>.</p>';
  echo '<label><input type="checkbox" name="' . esc_attr($field) . '" value="yes" required><span>I am 18 or older, and I consent to Nirog Bhumi using my details as described above.</span></label></div>';
}

/** One line beside a payment that has no tick boxes of its own. */
function nirog_privacy_line() {
  echo '<p class="nb-privacy">We use your details only as our <a href="' . esc_url(nirog_data_notice_url()) . '">data protection notice</a> says.</p>';
}

/** WooCommerce's own checkout and payment page, used by consultations. */
add_action('init', function () {
  remove_action('woocommerce_checkout_terms_and_conditions', 'wc_checkout_privacy_policy_text', 20);
  add_action('woocommerce_checkout_terms_and_conditions', 'nirog_privacy_line', 20);
});

/** Pages drawn in the new design, which use none of the older styles. */
function nirog_site_is_new_page() {
  return is_front_page() || is_404() || is_page(['wow', 'join', 'circle', 'my-place', 'consultation', 'coming-next', 'our-philosophy', 'founder-story', 'faqs', 'cancellation-refund-policy', 'careers']);
}

function nirog_site_assets() {
  $uri = get_template_directory_uri();
  if (nirog_site_is_new_page()) {
    foreach (['nirog-bhumi-style', 'nirog-bhumi-overrides', 'nirog-bhumi-store'] as $handle) {
      wp_dequeue_style($handle);
    }
    foreach (['nirog-bhumi-store-carousel', 'nirog-bhumi-store-shelf-carousel'] as $handle) {
      wp_dequeue_script($handle);
    }
    if (!is_page('consultation')) {
      wp_dequeue_script('nirog-bhumi-main');
    }
    wp_enqueue_style('nirog-shell', $uri . '/assets/css/shell.css', [], NIROG_SITE_VERSION);
    wp_enqueue_style('nirog-site', $uri . '/assets/css/site.css', ['nirog-shell'], NIROG_SITE_VERSION);
    wp_enqueue_style('nirog-phone', $uri . '/assets/css/phone.css', ['nirog-site'], NIROG_SITE_VERSION, '(max-width: 767px)');
    wp_enqueue_script('nirog-site', $uri . '/assets/js/site.js', [], NIROG_SITE_VERSION, ['strategy' => 'defer', 'in_footer' => true]);
    return;
  }
  wp_enqueue_style('nirog-shell', $uri . '/assets/css/shell.css', ['nirog-bhumi-overrides'], NIROG_SITE_VERSION);
  // Learn keeps the look it has always had, so nothing restyles it.
  if (!is_page('education')) {
    wp_enqueue_style('nirog-older-pages', $uri . '/assets/css/older-pages.css', ['nirog-shell'], NIROG_SITE_VERSION);
  }
  wp_enqueue_style('nirog-phone', $uri . '/assets/css/phone.css', ['nirog-shell'], NIROG_SITE_VERSION, '(max-width: 767px)');
  wp_enqueue_script('nirog-site', $uri . '/assets/js/site.js', [], NIROG_SITE_VERSION, ['strategy' => 'defer', 'in_footer' => true]);
}
add_action('wp_enqueue_scripts', 'nirog_site_assets', 40);

function nirog_site_preload_fonts() {
  foreach (['mukta-400-latin', 'tiro-regular-latin'] as $font) {
    echo '<link rel="preload" href="' . esc_url(get_template_directory_uri() . '/assets/fonts/' . $font . '.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
  }
}
add_action('wp_head', 'nirog_site_preload_fonts', 2);

/* -------------------------------------------------------------------------
 * Pages
 * ---------------------------------------------------------------------- */

/** Creates the pages the design needs. Runs once per version, and never changes a page that exists. */
function nirog_site_set_up_pages() {
  if (get_option('nirog_site_version') === NIROG_SITE_VERSION || wp_installing()) {
    return;
  }
  $wanted = [
    'wow' => 'WoW programme', 'wow/join' => 'Join WoW', 'wow/circle' => 'WoW Circle', 'wow/my-place' => 'My WoW page',
    'our-philosophy' => 'Our philosophy', 'consultation' => 'Consultation', 'coming-next' => 'Coming next', 'founder-story' => 'Founder’s story',
    'education' => 'Articles', 'faqs' => 'FAQs', 'cancellation-refund-policy' => 'Refunds', 'careers' => 'Careers',
  ];
  foreach ($wanted as $path => $title) {
    if (get_page_by_path($path)) {
      continue;
    }
    $parts = explode('/', $path);
    $parent = isset($parts[1]) ? get_page_by_path($parts[0]) : null;
    wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => end($parts), 'post_parent' => $parent ? $parent->ID : 0, 'comment_status' => 'closed']);
  }
  $learn = get_page_by_path('education');
  if ($learn && in_array(strtolower($learn->post_title), ['education', 'learn'], true)) {
    wp_update_post(['ID' => $learn->ID, 'post_title' => 'Articles']);
  }
  update_option('nirog_site_version', NIROG_SITE_VERSION);
  flush_rewrite_rules(false);
  nirog_wow_flush();
}
add_action('init', 'nirog_site_set_up_pages', 60);

function nirog_site_circle_links($vars) {
  $vars[] = 'nb_circle';
  return $vars;
}
add_filter('query_vars', 'nirog_site_circle_links');
add_action('init', function () {
  add_rewrite_rule('^wow/circle/([A-Za-z0-9-]+)/?$', 'index.php?pagename=wow/circle&nb_circle=$matches[1]', 'top');
});
add_filter('redirect_canonical', function ($url) {
  return get_query_var('nb_circle') ? false : $url;
});

/* -------------------------------------------------------------------------
 * Hidden parts of the site
 * ---------------------------------------------------------------------- */

function nirog_site_hides($what) {
  $settings = function_exists('nirog_wow_settings') ? nirog_wow_settings() : [];
  return 'no' !== ($settings['hide_' . $what] ?? 'yes');
}

/** Where each page that is put away sends its visitors for now. */
function nirog_site_redirects() {
  $to = ['about' => '/founder-story/', 'mission' => '/our-philosophy/', 'approach' => '/our-philosophy/'];
  if (nirog_site_hides('store')) {
    $to += ['store' => '/', 'shop' => '/', 'return-policy' => '/cancellation-refund-policy/'];
  }
  if (nirog_site_hides('programmes')) {
    foreach (['programmes', '6-month-healing', '6-month-diabetes-reversal', 'yoga-programme', 'interest', 'interest-form', 'diabetes-interest-form', 'yoga-interest-form'] as $slug) {
      $to[$slug] = '/coming-next/';
    }
  }
  return apply_filters('nirog_site_redirects', $to);
}

function nirog_site_redirect() {
  if (is_admin()) {
    return;
  }
  $staff = current_user_can('manage_woocommerce');
  if (is_page()) {
    $slug = (string) get_post_field('post_name', get_queried_object_id());
    $to = nirog_site_redirects()[$slug] ?? '';
    if ($to && !($staff && 'store' === $slug)) {
      wp_safe_redirect(home_url($to), 302);
      exit;
    }
    // Copies of the policy pages left over from an earlier import.
    if (preg_match('/^(policies|shipping-delivery-policy|return-policy|cancellation-refund-policy|medical-disclaimer|privacy-policy|terms-and-conditions)-2$/', $slug, $match) && get_page_by_path($match[1])) {
      wp_safe_redirect(home_url('/' . $match[1] . '/'), 301);
      exit;
    }
    if ('circle' === $slug && !get_query_var('nb_circle')) {
      wp_safe_redirect(home_url('/wow/join/'), 302);
      exit;
    }
  }
  if (function_exists('is_product') && is_product() && in_array(get_queried_object_id(), array_map('intval', (array) get_option('nirog_wow_products', [])), true)) {
    wp_safe_redirect(home_url('/wow/'), 302);
    exit;
  }
  if (nirog_site_hides('store') && !$staff && function_exists('is_woocommerce') && is_woocommerce()) {
    wp_safe_redirect(home_url('/'), 302);
    exit;
  }
  if (is_404()) {
    $path = trim((string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '', PHP_URL_PATH), '/');
    $home = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
    $path = $home && 0 === strpos($path, $home . '/') ? substr($path, strlen($home) + 1) : $path;
    $friendly = ['upcoming' => '/coming-next/', 'upcoming-programmes' => '/coming-next/', 'learn' => '/education/', 'join' => '/wow/join/', 'philosophy' => '/our-philosophy/', 'approach' => '/our-philosophy/', 'our-approach' => '/our-philosophy/', 'refunds' => '/cancellation-refund-policy/', 'expedition' => '/'];
    if (isset($friendly[$path])) {
      wp_safe_redirect(home_url($friendly[$path]), 'expedition' === $path ? 302 : 301);
      exit;
    }
  }
}
add_action('template_redirect', 'nirog_site_redirect', 5);

/** Personal pages, and pages kept only for later, stay out of search engines. */
function nirog_site_robots($robots) {
  if (is_page(['circle', 'my-place'])) {
    $robots['noindex'] = true;
    $robots['nofollow'] = true;
  }
  if (is_page('consultation')) { // Reached only from Coming next for now.
    $robots['noindex'] = true;
  }
  return $robots;
}
add_filter('wp_robots', 'nirog_site_robots');

/** The same for Rank Math, which prints its own robots tag. */
add_filter('rank_math/frontend/robots', function ($robots) {
  if (is_page(['circle', 'my-place', 'consultation', 'consultation-payment', 'consultation-status', 'consultation-invoice', 'consultation-calendar', 'consultation-feedback'])) {
    return ['index' => 'noindex', 'follow' => 'nofollow'];
  }
  return $robots;
});

add_filter('rank_math/sitemap/entry', function ($entry, $type, $object) {
  if ('post' !== $type || !is_object($object)) {
    return $entry;
  }
  $slug = $object->post_name ?? '';
  $kind = $object->post_type ?? get_post_type($object->ID ?? 0);
  if ('product' === $kind) {
    return nirog_site_hides('store') ? false : $entry;
  }
  $private = ['circle', 'my-place', 'consultation', 'cart', 'checkout', 'consultation-payment', 'consultation-status', 'consultation-invoice', 'consultation-calendar', 'consultation-feedback', 'consultation-intake'];
  return 'page' === $kind && (isset(nirog_site_redirects()[$slug]) || in_array($slug, $private, true) || in_array($slug, nirog_bhumi_hidden_pages(), true)) ? false : $entry;
}, 10, 3);

/* -------------------------------------------------------------------------
 * Titles and descriptions
 * ---------------------------------------------------------------------- */

function nirog_site_seo() {
  if (is_front_page()) {
    return ['Nirog Bhumi: eat well, and enjoy it too', 'Learn how to eat well without any restrictive diets, with the help of yoga, meditation and journalling, in our eight-week WoW programme.'];
  }
  $pages = [
    'wow' => ['WoW: an eight-week online programme to make friends with food', 'No forbidden foods and no calorie counting. Meditation, yoga and journalling for eight weeks, with a 7-day money-back guarantee.'],
    'join' => ['Join WoW | Nirog Bhumi', 'Join WoW alone, or bring family and friends as a Circle and everyone pays less. 7-day money-back guarantee.'],
    'consultation' => ['Diabetes consultation with Gautam Khandelwal, online | Nirog Bhumi', 'A 30-minute online session about your reports, food, sleep and routine, alongside your doctor. ₹590 including GST.'],
    'coming-next' => ['Coming next | Nirog Bhumi', 'The programmes we are preparing for people living with diabetes, and how to book a consultation today.'],
    'our-philosophy' => ['Our philosophy: keep it simple | Nirog Bhumi', 'Eat real food. Move. Sleep on time. Rest. Good health is simple but not easy, and that is where we help.'],
    'founder-story' => ['Gautam Khandelwal’s story | Nirog Bhumi', 'He grew up loving food, and overeating it. How his own health led Gautam Khandelwal to begin Nirog Bhumi.'],
    'education' => ['Learn about food, sleep and movement | Nirog Bhumi', 'Short readings on cravings, food, sleep and movement, from Nirog Bhumi and from other trusted sources.'],
    'faqs' => ['FAQs about WoW | Nirog Bhumi', 'Answers about the WoW programme: time, yoga, food, Circles and the 7-day money-back guarantee.'],
    'cancellation-refund-policy' => ['Refunds, in plain words | Nirog Bhumi', 'WoW comes with a full refund within seven days of the first lesson. How refunds work for Circles and consultations.'],
    'careers' => ['Careers | Nirog Bhumi', 'Send us your résumé. We are a small team in Jaipur, working online.'],
  ];
  return is_page() ? $pages[(string) get_post_field('post_name', get_queried_object_id())] ?? null : null;
}

/** Words typed into Rank Math for a page always win over these. */
function nirog_site_seo_typed($field) {
  return (string) get_post_meta(get_queried_object_id(), 'rank_math_' . $field, true) !== '';
}
add_filter('rank_math/frontend/title', function ($title) {
  $seo = nirog_site_seo();
  return $seo && !nirog_site_seo_typed('title') ? $seo[0] : $title;
}, 20);
add_filter('rank_math/frontend/description', function ($description) {
  $seo = nirog_site_seo();
  return $seo && !nirog_site_seo_typed('description') ? $seo[1] : $description;
}, 20);
add_filter('pre_get_document_title', function ($title) {
  $seo = nirog_site_seo();
  return $seo && !class_exists('RankMath') ? $seo[0] : $title;
});
add_action('wp_head', function () {
  $seo = nirog_site_seo();
  if ($seo && !class_exists('RankMath')) {
    echo '<meta name="description" content="' . esc_attr($seo[1]) . '">' . "\n";
  }
}, 3);
