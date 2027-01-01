<?php
/** FAQs: the WoW questions, from inc/faqs.php. */
get_header(); ?>
<main class="nw nw-p-faqs">
<section class="nw-sec" style="padding-bottom: 24px"><div class="nw-wrap" style="display: flex; flex-direction: column; align-items: flex-start; gap: 20px"><h1 class="nw-h1">Questions, answered honestly</h1><p class="nw-lead">If yours is not here, <a href="<?php echo esc_url(nb_whatsapp_url()); ?>">ask us on WhatsApp</a>.</p></div></section>
<section style="padding: clamp(12px, 2vw, 24px) clamp(24px, 5vw, 64px) clamp(32px, 4vw, 52px)"><div class="nw-wrap nw-split nw-split--one"><div class="nw-list"><?php foreach (nirog_faq_groups() as $nb_group) { nirog_faqs_html($nb_group['questions'], true); } ?></div></div></section>
<div style="height: 40px"></div>
</main>
<?php get_footer(); ?>
