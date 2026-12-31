<?php
/** Page not found. */
get_header(); ?>
<main class="nw">
<section class="nw-sec"><div class="nw-wrap nw-stack" style="min-height: 320px; justify-content: center"><h1 class="nw-h1">This page has wandered off.</h1><p class="nw-lead">Nothing is broken. Here is where most people want to go.</p><div class="nw-actions"><a href="<?php echo esc_url(home_url('/wow/')); ?>" class="nw-btn">See the WoW programme</a><a href="<?php echo esc_url(home_url('/consultation/')); ?>" class="nw-btn nw-btn--ghost">Book a consultation</a></div></div></section>
</main>
<?php get_footer(); ?>
