<?php
/** Questions. */
$p = nirog_wow_prices();
$start = nirog_wow_timestamp(nirog_wow_setting('start_date'));
get_header(); ?>
<main class="nw nw-p-faqs">
<section class="nw-sec" style="padding-bottom: 24px"><div class="nw-wrap" style="display: flex; flex-direction: column; align-items: flex-start; gap: 20px"><h1 class="nw-h1">Questions, answered honestly</h1><p class="nw-lead">If yours is not here, <a href="<?php echo esc_url(nb_whatsapp_url()); ?>">ask us on WhatsApp</a>.</p></div></section>
<section style="padding: clamp(32px, 4vw, 52px) clamp(24px, 5vw, 64px)"><div class="nw-wrap nw-split"><div class="nw-stack ph-split-head"><h2 class="nw-h2" style="font-size: clamp(30px, 3.2vw, 40px)">WoW programme</h2><a href="<?php echo esc_url(home_url('/wow/join/')); ?>" class="nw-btn">Join WoW</a></div><div class="nw-list"><details open class="nw-faq"><summary class="nw-faq__q">What is WoW?</summary><p class="nw-faq__a">An eight-week online programme about how you eat, rather than what you must not eat. It rests on meditation, yoga and journalling.</p></details>
<details class="nw-faq"><summary class="nw-faq__q">Is it a diet?</summary><p class="nw-faq__a">No. There is no diet chart, no forbidden food and no calorie counting.</p></details>
<details class="nw-faq"><summary class="nw-faq__q">When does it begin?</summary><p class="nw-faq__a"><?php echo $start && $start > time() ? 'We begin on ' . esc_html(nirog_wow_date($start)) . '.' : ($start ? 'Lessons have begun, and you can still join.' : 'We will announce the start date soon. Everyone who joins gets it by email.'); ?><?php if ($p['founding']) : ?> The first <?php echo (int) $p['total_places']; ?> people join at the founding price of <?php echo esc_html(nirog_wow_rupees($p['base'])); ?>.<?php endif; ?></p></details>
<details class="nw-faq"><summary class="nw-faq__q">How does the 7-day money-back guarantee work?</summary><p class="nw-faq__a">Your seven days begin with the first lesson. In that time, press the refund button on your own WoW page, or send our team one private WhatsApp message, and we return your full fee, including GST.</p></details>
<details class="nw-faq"><summary class="nw-faq__q">What is a WoW Circle?</summary><p class="nw-faq__a">Three or five people who join together. Each person gets an extra <?php echo (int) nirog_wow_setting('circle3'); ?>% off in a Circle of three and <?php echo (int) nirog_wow_setting('circle5'); ?>% off in a Circle of five. You can pay for everyone, or each person can pay their own share.</p></details>
<details class="nw-faq"><summary class="nw-faq__q">What if my Circle is not full?</summary><p class="nw-faq__a">It stays open for seven days. After that you can invite someone else, pay the small difference, or take a full refund. The same choice is yours if your Circle becomes smaller in the first week.</p></details>
<details class="nw-faq"><summary class="nw-faq__q">Can I join if I have diabetes?</summary><p class="nw-faq__a">Yes. WoW is not a treatment, so keep your doctor involved and never change a medicine on your own. If you are pregnant, please do not join.</p></details></div></div></section>
<?php foreach (nirog_faq_list() as $key => $group) : ?>
<section style="padding: clamp(32px, 4vw, 52px) clamp(24px, 5vw, 64px)"><div class="nw-wrap nw-split"><div class="nw-stack ph-split-head"><h2 class="nw-h2" style="font-size: clamp(30px, 3.2vw, 40px)"><?php echo esc_html($group['title']); ?></h2><?php if ('consultation' === $key) : ?><a href="<?php echo esc_url(home_url('/consultation/')); ?>" class="nw-btn">Book a consultation, ₹590</a><?php endif; ?></div><div class="nw-list"><?php nirog_faqs([$key]); ?></div></div></section>
<?php endforeach; ?>
<div style="height: 40px"></div>
</main>
<?php get_footer(); ?>
