<?php
/** FAQs: every question, from inc/faqs.php. */
get_header(); ?>
<main class="nw nw-p-faqs">
<section class="nw-sec" style="padding-bottom: 24px"><div class="nw-wrap" style="display: flex; flex-direction: column; align-items: flex-start; gap: 20px"><h1 class="nw-h1">Questions, answered honestly</h1><p class="nw-lead">If yours is not here, <a href="<?php echo esc_url(nb_whatsapp_url()); ?>">ask us on WhatsApp</a>.</p></div></section>
<?php foreach (nirog_faq_list() as $nb_key => $nb_group) : ?>
<section id="<?php echo esc_attr($nb_key); ?>" style="padding: clamp(32px, 4vw, 52px) clamp(24px, 5vw, 64px)"><div class="nw-wrap nw-split"><div class="nw-stack ph-split-head"><h2 class="nw-h2" style="font-size: clamp(30px, 3.2vw, 40px)"><?php echo esc_html($nb_group['title']); ?></h2><?php if ('wow' === $nb_key) : ?><a href="<?php echo esc_url(home_url('/wow/join/')); ?>" class="nw-btn">Join WoW</a><?php elseif (in_array($nb_key, ['consultation', 'unsure'], true)) : ?><a href="<?php echo esc_url(home_url('/consultation/')); ?>" class="nw-btn">Book a consultation, ₹590</a><?php endif; ?></div><div class="nw-list"><?php nirog_faqs_html($nb_group['questions'], 'wow' === $nb_key); ?></div></div></section>
<?php endforeach; ?>
<div style="height: 40px"></div>
</main>
<?php get_footer(); ?>
