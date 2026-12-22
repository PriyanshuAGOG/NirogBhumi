<?php
/**
 * Search-engine titles, descriptions, structured data and index control.
 *
 * Works with Rank Math (active on nirogbhumi.com) and falls back to core
 * WordPress when no SEO plugin is present. Anything typed into a page's own
 * Rank Math title or description box wins over the defaults below.
 */

if (!defined('ABSPATH')) {
  exit;
}

const NIROG_BHUMI_SEO_NAME = 'Nirog Bhumi';

function nirog_bhumi_seo_map() {
  return [
    'front' => ['Reverse Diabetes Naturally | Nirog Bhumi, Jaipur & Online', 'Naturopathy-led care for Type 2 diabetes: food, yoga, sleep and stress, alongside your doctor. Book a 30-minute consultation in Jaipur or online.'],
    'consultation' => ['Diabetes Consultation Online & Jaipur | Nirog Bhumi', 'Book a 30-minute diabetes consultation with naturopathy practitioner Gautam Khandelwal. Rs. 590 including GST.'],
    'reverse-diabetes-naturally' => ['How to Reverse Type 2 Diabetes Naturally: A Guide', 'What diabetes remission means, what research shows about food, weight, movement, sleep and stress, and how to start safely.'],
    'natural-wellness' => ['Natural Wellness & the Five Elements | Nirog Bhumi', 'Simple daily habits for holistic health, drawn from naturopathy and the five elements: food, movement, breath, water, sunlight and rest.'],
    'store' => ['Naturopathy & Acupressure Store | Nirog Bhumi', 'Jal neti pot, vijaysar wood tumbler, acupressure tools and naturopathy essentials, dispatched from Jaipur across India.'],
    'education' => ['Diabetes & Natural Health Articles | Nirog Bhumi', 'Plain-language articles on diabetes, food, fibre, sleep, stress and natural living.'],
    'faqs' => ['Diabetes Reversal FAQs | Nirog Bhumi', 'Answers on diabetes remission, medicines, safety, diet, yoga and the Nirog Bhumi consultation.'],
    'about' => ['About Nirog Bhumi | Natural Diabetes Care in Jaipur', 'Who we are and how we bring naturopathy, yoga, food and habit change to Type 2 diabetes.'],
    'founder-story' => ['Gautam Khandelwal, Founder | Nirog Bhumi', 'The story of the founder of Nirog Bhumi and the years of practice behind its approach.'],
  ];
}

/** [title, description] for the page being viewed, or null. */
function nirog_bhumi_seo_current() {
  $map = nirog_bhumi_seo_map();
  if (is_front_page()) {
    return $map['front'];
  }
  if (function_exists('is_shop') && is_shop()) {
    return $map['store'];
  }
  if (is_page()) {
    return $map[get_post_field('post_name', get_queried_object_id())] ?? null;
  }
  return null;
}

function nirog_bhumi_seo_value($current, $index, $meta_key) {
  $seo = nirog_bhumi_seo_current();
  if (!$seo) {
    return $current;
  }
  $id = get_queried_object_id();
  $custom = $id ? (string) get_post_meta($id, $meta_key, true) : '';
  return '' !== $custom ? $current : $seo[$index];
}

function nirog_bhumi_seo_title($title) {
  return nirog_bhumi_seo_value($title, 0, 'rank_math_title');
}

function nirog_bhumi_seo_description($description) {
  return nirog_bhumi_seo_value($description, 1, 'rank_math_description');
}

add_filter('rank_math/frontend/title', 'nirog_bhumi_seo_title');
add_filter('rank_math/frontend/description', 'nirog_bhumi_seo_description');
foreach (['facebook' => 'og', 'twitter' => 'twitter'] as $nb_network => $nb_prefix) {
  add_filter("rank_math/opengraph/{$nb_network}/{$nb_prefix}_title", 'nirog_bhumi_seo_title');
  add_filter("rank_math/opengraph/{$nb_network}/{$nb_prefix}_description", 'nirog_bhumi_seo_description');
}
add_filter('rank_math/opengraph/facebook/og_site_name', function () {
  return NIROG_BHUMI_SEO_NAME;
});

function nirog_bhumi_organization_schema() {
  return [
    '@type' => 'Organization',
    '@id' => home_url('/#organization'),
    'name' => NIROG_BHUMI_SEO_NAME,
    'url' => home_url('/'),
    'logo' => get_template_directory_uri() . '/assets/img/nirog-bhumi-logo.png',
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Jaipur', 'addressRegion' => 'Rajasthan', 'addressCountry' => 'IN'],
    'founder' => ['@type' => 'Person', 'name' => 'Gautam Khandelwal'],
  ];
}

/** Structured data for the consultation, the guides and the organisation. */
function nirog_bhumi_page_schema() {
  $graph = [];
  if (is_front_page() || is_page('consultation')) {
    $graph[] = [
      '@type' => 'Service',
      '@id' => home_url('/consultation/#service'),
      'name' => '30-minute diabetes lifestyle consultation',
      'serviceType' => 'Lifestyle consultation',
      'provider' => ['@id' => home_url('/#organization')],
      'areaServed' => 'IN',
      'offers' => ['@type' => 'Offer', 'price' => '590', 'priceCurrency' => 'INR', 'url' => home_url('/consultation/')],
    ];
  }
  if (is_page(['reverse-diabetes-naturally', 'natural-wellness'])) {
    $id = get_queried_object_id();
    $seo = nirog_bhumi_seo_current();
    $graph[] = [
      '@type' => 'Article',
      'headline' => $seo[0],
      'description' => $seo[1],
      'mainEntityOfPage' => get_permalink($id),
      'datePublished' => get_the_date('c', $id),
      'dateModified' => get_the_modified_date('c', $id),
      'author' => ['@id' => home_url('/#organization')],
      'publisher' => ['@id' => home_url('/#organization')],
    ];
  }
  return $graph;
}

add_filter('rank_math/json_ld', function ($data) {
  foreach ($data as $key => $node) {
    $type = (array) ($node['@type'] ?? []);
    if (array_intersect($type, ['Organization', 'WebSite'])) {
      $data[$key]['name'] = NIROG_BHUMI_SEO_NAME;
    }
    if (in_array('Organization', $type, true)) {
      $data[$key] = array_merge($data[$key], array_diff_key(nirog_bhumi_organization_schema(), ['@id' => 1, '@type' => 1]));
    }
    if (in_array('WebPage', $type, true) && nirog_bhumi_seo_current()) {
      $data[$key]['name'] = nirog_bhumi_seo_title($data[$key]['name'] ?? '');
    }
  }
  foreach (nirog_bhumi_page_schema() as $i => $node) {
    $data['nirog_bhumi_' . $i] = $node;
  }
  return $data;
}, 99);

/* Private, duplicate and hidden pages stay out of search results. */
function nirog_bhumi_is_unlisted() {
  if (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) {
    return true;
  }
  return is_singular() && in_array(get_post_field('post_name', get_queried_object_id()), nirog_bhumi_unlisted_slugs(), true);
}

add_filter('rank_math/frontend/robots', function ($robots) {
  if (nirog_bhumi_is_unlisted()) {
    $robots['index'] = 'noindex';
    $robots['follow'] = 'nofollow';
  }
  return $robots;
});

add_filter('rank_math/sitemap/entry', function ($entry, $type, $object) {
  if ('post' === $type && !empty($object->post_name) && in_array($object->post_name, nirog_bhumi_unlisted_slugs(), true)) {
    return false;
  }
  return $entry;
}, 10, 3);

/* Fallbacks when no SEO plugin is active. */
function nirog_bhumi_has_seo_plugin() {
  return class_exists('RankMath') || defined('WPSEO_VERSION');
}

add_filter('pre_get_document_title', function ($title) {
  if (nirog_bhumi_has_seo_plugin() || !nirog_bhumi_seo_current()) {
    return $title;
  }
  return nirog_bhumi_seo_current()[0];
});

add_filter('wp_robots', function ($robots) {
  if (!nirog_bhumi_has_seo_plugin() && nirog_bhumi_is_unlisted()) {
    $robots['noindex'] = true;
  }
  return $robots;
});

add_action('wp_head', function () {
  if (nirog_bhumi_has_seo_plugin()) {
    return;
  }
  $seo = nirog_bhumi_seo_current();
  if ($seo) {
    printf('<meta name="description" content="%s">' . "\n", esc_attr($seo[1]));
    printf('<meta property="og:title" content="%s">' . "\n", esc_attr($seo[0]));
    printf('<meta property="og:description" content="%s">' . "\n", esc_attr($seo[1]));
    printf('<meta property="og:site_name" content="%s">' . "\n", esc_attr(NIROG_BHUMI_SEO_NAME));
  }
  $graph = array_merge([nirog_bhumi_organization_schema()], nirog_bhumi_page_schema());
  echo '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph]) . "</script>\n";
}, 5);

/* Create the two guide pages once, so their addresses exist after upload. */
add_action('init', function () {
  if (get_option('nirog_bhumi_guides_version') === '1') {
    return;
  }
  $pages = ['reverse-diabetes-naturally' => 'Reverse Diabetes Naturally', 'natural-wellness' => 'Natural Wellness'];
  foreach ($pages as $slug => $title) {
    if (!get_page_by_path($slug)) {
      wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title]);
    }
  }
  update_option('nirog_bhumi_guides_version', '1');
}, 40);
