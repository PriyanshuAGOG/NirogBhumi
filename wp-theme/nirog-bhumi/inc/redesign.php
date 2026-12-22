<?php
/**
 * Redesign helpers: programme visibility, icons, homepage and consultation
 * content, and the assets for the new layout.
 */

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Programmes are hidden for now. To bring every programme page, link and FAQ
 * back, return true here (or add the filter from a plugin).
 */
function nirog_bhumi_programmes_visible() {
  return (bool) apply_filters('nirog_bhumi_programmes_visible', false);
}

function nirog_bhumi_programme_slugs() {
  return ['programmes', '6-month-healing', '6-month-diabetes-reversal', 'yoga-programme', 'yoga-interest-form', 'diabetes-interest-form', 'interest-form', 'interest'];
}

add_filter('nirog_bhumi_hidden_pages', function ($slugs) {
  return nirog_bhumi_programmes_visible() ? $slugs : array_merge($slugs, nirog_bhumi_programme_slugs());
});

function nirog_bhumi_redesign_assets() {
  $dir = get_template_directory();
  $uri = get_template_directory_uri();
  wp_enqueue_style('nirog-bhumi-redesign', $uri . '/assets/css/redesign.css', ['nirog-bhumi-overrides'], (string) filemtime($dir . '/assets/css/redesign.css'));
  wp_enqueue_script('nirog-bhumi-redesign', $uri . '/assets/js/redesign.js', [], (string) filemtime($dir . '/assets/js/redesign.js'), true);
}
add_action('wp_enqueue_scripts', 'nirog_bhumi_redesign_assets', 20);

function nirog_bhumi_icon($name) {
  $paths = [
    'organ' => '<path d="M4 9c3-3 8-4 12-3 3 .7 4.500 2.500 4 5-.6 3-3.500 3-6 3.500-2 .4-2.500 4-5.500 4C5.500 18.500 3 14 4 9Z"/><path d="M13 6.200c-.5 3 .2 5.500 1 8.200"/>',
    'processed' => '<path d="M6 8h12l-1.200 12H7.200L6 8Z"/><path d="M5 8h14M9 8l1-4h5"/><path d="M9.500 12.500h5"/>',
    'sleep' => '<path d="M19.500 14.500A8 8 0 0 1 9.500 4.500a8 8 0 1 0 10 10Z"/><path d="M15 5h4l-4 4h4"/>',
    'stress' => '<path d="M13 3 5 13h6l-1 8 9-11h-6l0-7Z"/>',
    'food' => '<path d="M5 19c0-8 5-13 14-14 0 9-5 14-13 14"/><path d="M5 19c3-5 6-7 10-9"/>',
    'yoga' => '<circle cx="12" cy="4.500" r="2"/><path d="M12 7.500v7M5 9c2 2 4 2.500 7 2.500S17 11 19 9M4 20c3-4 5-5.500 8-5.500s5 1.500 8 5.500"/>',
    'breath' => '<path d="M3 9h11a3 3 0 1 0-3-3M3 13h15a3 3 0 1 1-3 3M3 17h6"/>',
    'acupressure' => '<path d="M8 13V5a1.500 1.500 0 0 1 3 0v6-1a1.500 1.500 0 0 1 3 0v1a1.500 1.500 0 0 1 3 0v1a1.500 1.500 0 0 1 3 0v3c0 4-2.500 6-6 6-3 0-4.500-1.500-6.500-4.500L3 13.500c-.8-1.500.8-2.800 2.200-1.500L8 14.500"/>',
    'habit' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16M8.500 15l2.500 2 4.500-4"/>',
    'clock' => '<circle cx="12" cy="12" r="8.500"/><path d="M12 7v5l3.500 2"/>',
    'shield' => '<path d="M12 3 5 6v5c0 5 3 8 7 10 4-2 7-5 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
    'leaf' => '<path d="M12 21v-8M12 13C6 13 4 9 4 5c5 0 8 2 8 8Zm0 0c6 0 8-4 8-8-5 0-8 2-8 8Z"/>',
    'pot' => '<path d="M6 10h11c0 5-2 8-5.500 8S6 15 6 10Z"/><path d="M17 12l5-3M8 10c0-2 1.500-3 3.500-3s3.500 1 3.500 3M8 21h7"/>',
    'grid' => '<rect x="4" y="4" width="7" height="7" rx="1.500"/><rect x="13" y="4" width="7" height="7" rx="1.500"/><rect x="4" y="13" width="7" height="7" rx="1.500"/><rect x="13" y="13" width="7" height="7" rx="1.500"/>',
  ];
  return '<svg class="nbx-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? $paths['leaf']) . '</svg>';
}

/** The four drivers shown in the homepage visual. */
function nirog_bhumi_root_causes() {
  return [
    'organ' => [
      'icon' => 'organ', 'tone' => 'fire', 'title' => 'Fat in liver & pancreas',
      'happens' => 'Research suggests that extra fat stored in these organs makes it harder for insulin to be released and to do its job.',
      'do' => ['food' => 'Fibre-rich plant food', 'yoga' => 'Yoga & daily movement', 'habit' => 'Steady weight habits'],
      'aim' => 'Better insulin sensitivity and a healthier waist and weight.',
    ],
    'processed' => [
      'icon' => 'processed', 'tone' => 'earth', 'title' => 'Ultra-processed food',
      'happens' => 'Refined and packaged foods raise sugar quickly and make it easy to eat more than the body needs.',
      'do' => ['food' => 'Whole foods, fibre first', 'clock' => 'Meal timing', 'habit' => 'One habit at a time'],
      'aim' => 'Smaller sugar spikes after meals.',
    ],
    'sleep' => [
      'icon' => 'sleep', 'tone' => 'space', 'title' => 'Poor sleep',
      'happens' => 'Even a few nights of short sleep can reduce the way the body handles glucose.',
      'do' => ['clock' => 'Early, light dinner', 'sleep' => 'Fixed sleep time', 'breath' => 'Yoga Nidra'],
      'aim' => 'Deeper rest and steadier morning readings.',
    ],
    'stress' => [
      'icon' => 'stress', 'tone' => 'air', 'title' => 'Ongoing stress',
      'happens' => 'Stress hormones such as cortisol signal the liver to release more glucose into the blood.',
      'do' => ['breath' => 'Pranayama', 'yoga' => 'Meditation', 'acupressure' => 'Acupressure self-care'],
      'aim' => 'A calmer nervous system and fewer cravings.',
    ],
  ];
}

/** Questions shown on the homepage and consultation page. */
function nirog_bhumi_quick_faqs() {
  return [
    'Can Type 2 diabetes really go into remission?' => 'For many people, yes, though not for everyone. An international consensus defines remission as an HbA1c below 6.5% measured at least three months after stopping glucose-lowering medicine. Remission is not a permanent cure and needs continued care and monitoring.',
    'Do I have to stop my diabetes medicines?' => 'No. Do not stop or change any medicine or insulin on your own. If your readings improve, only your treating doctor should change your prescription.',
    'What happens in the 30-minute consultation?' => 'We go through your diabetes history, food, sleep, stress, movement and current medicines, and you leave with simple actions you can begin right away.',
    'What does it cost?' => 'The consultation is Rs. 590, which is Rs. 500 plus 18% GST, paid online before you choose your time.',
    'What should I keep ready?' => 'Your recent HbA1c, fasting and after-meal sugar readings, a list of medicines, and any relevant reports.',
    'Who should check with a doctor first?' => 'Anyone on insulin, or with kidney, heart or eye disease, pregnancy, recent surgery or foot ulcers. This is not emergency care.',
  ];
}

function nirog_bhumi_render_faqs($faqs) {
  echo '<div class="nbx-faqs">';
  foreach ($faqs as $question => $answer) {
    printf('<details><summary>%s</summary><p>%s</p></details>', esc_html($question), esc_html($answer));
  }
  echo '</div>';
}

/* Keep hidden and private pages out of the XML sitemaps. */
function nirog_bhumi_unlisted_slugs() {
  return array_merge(nirog_bhumi_hidden_pages(), [
    'consultation-payment', 'consultation-status', 'consultation-invoice', 'consultation-calendar', 'consultation-intake',
    'consultation-feedback', 'cart', 'checkout', 'my-account', 'approach', 'mission', 'blog',
    'policies-2', 'shipping-delivery-policy-2', 'return-policy-2', 'cancellation-refund-policy-2', 'medical-disclaimer-2', 'privacy-policy-2', 'terms-and-conditions-2',
    '30-minute-consultation', '30-min-consultation',
  ]);
}
