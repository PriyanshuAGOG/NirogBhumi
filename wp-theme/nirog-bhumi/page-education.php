<?php
/** Learn. The address stays /education/, so that existing links keep working. */
// Short titles for the first articles, in the order of the design. Any article
// published later in WordPress appears above them with its own title and excerpt.
$nb_words = [
  'beyond-self-blame-a-kinder-more-practical-way-to-care-for-your-health' => ['Beyond self-blame: a kinder way to care for your health', 'Caring for yourself without the harsh inner voice.'],
  'can-meditation-help-us-eat-real-food' => ['Can meditation help us eat real food?', 'What ultra-processed food does, and how awareness helps.'],
  'the-most-ignored-medicine-for-diabetes-sleep' => ['The most ignored medicine for diabetes: sleep', 'Why sleep matters as much as food and movement.'],
  'is-fibre-the-superfood-for-reversing-type-2-diabetes' => ['Is fibre the superfood for type 2 diabetes?', 'How whole plant foods help you reach enough fibre.'],
  'the-indian-diabetes-reversal-plate-a-practical-guide-to-glucose-balance' => ['The Indian plate for glucose balance', 'A practical guide to building an everyday meal.'],
];
$nb_posts = get_posts(['post_type' => 'nb_education_post', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'DESC']);
$nb_order = array_flip(array_keys($nb_words));
$nb_new = array_filter($nb_posts, function ($post) use ($nb_order) { return !isset($nb_order[$post->post_name]); });
$nb_known = array_filter($nb_posts, function ($post) use ($nb_order) { return isset($nb_order[$post->post_name]); });
usort($nb_known, function ($a, $b) use ($nb_order) { return $nb_order[$a->post_name] <=> $nb_order[$b->post_name]; });
$nb_posts = array_merge($nb_new, $nb_known);
$nb_schema = array_map(function ($post) {
  return [
    '@type' => 'BlogPosting', 'headline' => get_the_title($post), 'url' => get_permalink($post),
    'datePublished' => get_the_date('c', $post), 'dateModified' => get_the_modified_date('c', $post),
    'author' => ['@type' => 'Person', 'name' => get_the_author_meta('display_name', (int) $post->post_author)],
    'publisher' => ['@type' => 'Organization', 'name' => 'Nirog Bhumi'],
  ];
}, $nb_posts);
get_header(); ?>
<main class="nw nw-p-learn">
<?php if ($nb_posts) : ?>
<script type="application/ld+json"><?php echo wp_json_encode(['@context' => 'https://schema.org', '@type' => 'Blog', 'name' => 'Nirog Bhumi articles', 'blogPost' => $nb_schema], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
<?php endif; ?>
<section class="nw-sec" style="padding-bottom: 48px">
<div class="nw-wrap nw-split" style="align-items: end"><h1 class="nw-h1">Understand your food and your body, in plain words.</h1><p class="nw-lead">Short reading on cravings, food, sleep and movement.</p></div>
</section>
<section class="nw-sec nw-sec--tight-top">
<div class="nw-wrap" style="border-top: 1px solid #304535">
<?php foreach ($nb_posts as $nb_post) : ?>
<a href="<?php echo esc_url(get_permalink($nb_post)); ?>" class="ph-article" style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 6px 64px; padding: 26px 0; border-bottom: 1px solid #d8d0c0; text-decoration: none"><span style="flex: 3 1 460px; margin: 0; font-family: 'Tiro Devanagari Hindi', Georgia, serif; font-weight: 400; font-size: 28px; line-height: 38px"><?php echo esc_html($nb_words[$nb_post->post_name][0] ?? get_the_title($nb_post)); ?></span><span class="nw-f2-300"><?php echo esc_html($nb_words[$nb_post->post_name][1] ?? wp_trim_words(get_the_excerpt($nb_post), 14)); ?></span></a>
<?php endforeach; ?>
</div>
</section>
<section class="nw-sec nw-sec--dark">
<div class="nw-wrap" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 32px 64px">
<div style="flex: 999 1 460px; display: flex; flex-direction: column; align-items: flex-start; gap: 20px"><h2 class="nw-h2">Reading helps. Practice changes things.</h2><p class="nw-lead">WoW gives you one short video and one small practice every day, for eight weeks.</p><a href="<?php echo esc_url(home_url('/wow/')); ?>" class="nw-btn nw-btn--light">See the WoW programme</a></div>
<img src="<?php echo nb_img('wow-logo-on-dark.svg'); ?>" width="1558" height="608" alt="WoW, What we Eat, Our Way" class="nw-wow-logo" loading="lazy" decoding="async">
</div>
</section>
<section class="nw-sec">
<div class="nw-wrap nw-split">
<div class="nw-stack"><h2 class="nw-h2">Good reading from elsewhere</h2><p class="nw-text">These belong to their publishers. We may not agree with every recommendation, such as eggs or other animal foods, as we favour whole, plant-based food.</p></div>
<div class="nw-list">
<details open class="nw-faq"><summary class="nw-faq__q">Eating and food</summary><ul class="nw-p" style="padding: 0 0 22px; list-style: none"><li class="nw-li"><a href="https://archive.nytimes.com/economix.blogs.nytimes.com/2009/05/05/obesity-and-the-fastness-of-food/">Obesity and the fastness of food</a>, The New York Times</li><li class="nw-li"><a href="https://timesofindia.indiatimes.com/life-style/health-fitness/health-news/how-slow-chewing-can-help-prevent-diabetes-and-other-health-issues/articleshow/112176800.cms">How slow chewing can help prevent diabetes</a>, Times of India</li><li class="nw-li"><a href="https://www.nytimes.com/2024/04/02/well/eat/vegetables-carbs-food-sequence.html">Vegetables before carbs and food sequence</a>, The New York Times</li><li class="nw-li"><a href="https://diabetesjournals.org/care/article/38/7/e98/30914/Food-Order-Has-a-Significant-Impact-on">Food order and glucose after meals</a>, Diabetes Care</li><li class="nw-li"><a href="https://www.nytimes.com/2023/12/19/well/eat/eating-late-night-health.html">Is it bad to eat late at night?</a>, The New York Times</li><li class="nw-li"><a href="https://www.medicalnewstoday.com/articles/time-restricted-eating-early-window-best-metabolism">Early eating windows</a>, Medical News Today</li><li class="nw-li"><a href="https://www.nytimes.com/2024/09/18/well/eat/inflammation-food-diet.html">The foods that fight inflammation</a>, The New York Times</li><li class="nw-li"><a href="https://www.medicalnewstoday.com/articles/low-carb-diet-may-eliminate-need-for-drugs-in-type-2-diabetes">Low-carb diet and type 2 diabetes drugs</a>, Medical News Today</li><li class="nw-li"><a href="https://www.medicalnewstoday.com/articles/food-preservatives-linked-to-type-2-diabetes-and-cancer-studies-warn">Food preservatives, diabetes and cancer</a>, Medical News Today</li><li class="nw-li"><a href="https://www.globalfoodresearchprogram.org/wp-content/uploads/2023/11/GFRP_FactSheet_UltraProcessedFoods_2023_11.pdf">Ultra-processed foods: a global threat</a>, Global Food Research Program</li><li class="nw-li"><a href="https://www.economist.com/science-and-technology/2026/04/10/are-sugar-substitutes-healthier-than-the-real-thing">Are sugar substitutes healthier?</a>, The Economist</li></ul></details>
<details class="nw-faq"><summary class="nw-faq__q">Sleep and mind</summary><ul class="nw-p" style="padding: 0 0 22px; list-style: none"><li class="nw-li"><a href="https://www.medicalnewstoday.com/articles/sleep-is-more-important-for-longevity-than-diet-exercise-social-ties">Sleep and longevity</a>, Medical News Today</li><li class="nw-li"><a href="https://www.medicalnewstoday.com/articles/mindfulness-may-be-as-effective-as-antidepressant-relieving-anxiety-symptoms">Mindfulness and anxiety symptoms</a>, Medical News Today</li></ul></details>
<details class="nw-faq"><summary class="nw-faq__q">Movement</summary><ul class="nw-p" style="padding: 0 0 22px; list-style: none"><li class="nw-li"><a href="https://medicalxpress.com/news/2022-09-muscle-glucose-fat-fuel-metabolism.html">A muscle that burns glucose while you sit</a>, Medical Xpress</li><li class="nw-li"><a href="https://timesofindia.indiatimes.com/india/just-move-your-heels-a-3-min-trick-may-reduce-post-meal-sugar-spike/articleshow/128284378.cms">Move your heels after a meal</a>, Times of India</li><li class="nw-li"><a href="https://timesofindia.indiatimes.com/life-style/health-plus/bollywood-template-of-big-biceps-6-pack-isnt-fitness-living-healthy-is/articleshow/129633763.cms">Why a six-pack is not fitness</a>, Times of India</li></ul></details>
</div>
</div>
</section>
<section class="nw-sec nw-sec--soft" style="padding-top: 48px; padding-bottom: 48px">
<div class="nw-wrap" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 24px 64px"><div class="nw-f420"><h2 class="nw-h3 nw-h3--big">Have a question about your own health?</h2><p class="nw-text">Articles are for learning, and are not personal medical advice.</p></div><a href="<?php echo esc_url(home_url('/consultation/')); ?>" class="nw-btn">Book a consultation, ₹590</a></div>
</section>
</main>
<?php get_footer(); ?>
