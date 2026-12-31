<?php
/** Homepage. */
$p = nirog_wow_prices();
get_header(); ?>
<main class="nw nw-p-home">
<section class="ph-hero" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 440px), 1fr)); background: #eee8dc">
<div class="ph-hero__text" style="display: flex; flex-direction: column; justify-content: center; align-items: flex-start; gap: 26px; padding: clamp(44px, 6vw, 84px) clamp(24px, 5vw, 64px)">
<h1 class="nw-h1" style="font-size: clamp(46px, 5.8vw, 76px); text-align: start">Eat Well &amp; <br>Manage Diabetes, the Natural Way</h1>
<p class="nw-lead">Calm your cravings in our eight-week WoW programme, or talk to Gautam one on one about your diabetes.</p>
<div class="nw-actions">
<a href="<?php echo esc_url(home_url('/wow/')); ?>" class="nw-btn">See the WoW programme</a>
<a href="<?php echo esc_url(home_url('/consultation/')); ?>" class="nw-btn nw-btn--ghost">Book a consultation, ₹590</a>
</div>
<p class="nw-note nw-note--16">WoW comes with a 7-day money-back guarantee.</p>
</div>
<img src="<?php echo nb_img('gautam-garden.jpg'); ?>" width="1280" height="1280" alt="Gautam Khandelwal smiling in a garden, arms folded" class="ph-hero__photo" style="display: block; width: 100%; height: 100%; min-height: 380px; max-height: 780px; object-fit: cover; object-position: 50% 62%" fetchpriority="high" decoding="async">
</section>
<section class="nw-sec">
<div class="nw-wrap" style="display: flex; flex-direction: column; gap: 40px">
<h2 class="nw-h2">Where would you like to start?</h2>
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 400px), 1fr)); gap: 40px 64px" class="ph-offers">
<div class="nw-list ph-offer" style="padding-top: 28px; display: flex; flex-direction: column; align-items: flex-start; gap: 16px">
<h3 class="nw-h3 nw-h3--big">I want to be at peace with food.</h3>
<p class="nw-text">This programme is for you if you have tried diet after diet, or if you eat well all day and then snack your way through the evening. You can join with a health condition too, with your doctor informed. It is not for pregnancy or for anyone under 18.</p>
<?php nirog_wow_price_html($p['base'], $p['off1']); ?>
<?php nirog_wow_places_html(); ?>
<a href="<?php echo esc_url(home_url('/wow/join/')); ?>" class="nw-btn">Join WoW</a>
</div>
<div class="nw-list ph-offer" style="padding-top: 28px; display: flex; flex-direction: column; align-items: flex-start; gap: 16px">
<h3 class="nw-h3 nw-h3--big">I have diabetes or prediabetes.</h3>
<p class="nw-text">Talk to Gautam one to one about your reports, food, sleep and routine. We work alongside your doctor.</p>
<p class="nw-p"><strong class="nw-strong" style="font-size: 24px">₹590</strong> for 30 minutes, online</p>
<a href="<?php echo esc_url(home_url('/consultation/')); ?>" class="nw-btn">Book a consultation</a>
</div>
</div>
</div>
</section>
<?php $taster = nirog_wow_taster(); if ($taster) : ?>
<section class="nw-sec nw-sec--soft" style="padding-top: 48px; padding-bottom: 48px">
<div class="nw-wrap" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 24px 64px">
<div class="nw-f420"><h2 class="nw-h3 nw-h3--big">Meet Gautam first, free</h2><p class="nw-text">A live session on Zoom. <?php echo esc_html(str_replace(':00', '', wp_date('l j F Y, g:i a', $taster))); ?>, India time.</p></div>
<a href="<?php echo esc_url(nb_whatsapp_url('Namaste. Please save me a place in the free session with Gautam.')); ?>" class="nw-btn nw-btn--ghost">Save my place on WhatsApp</a>
</div>
</section>
<?php endif; ?>
<section class="nw-sec nw-sec--dark">
<div class="nw-wrap" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap: 48px 72px; align-items: center">
<div class="nw-stack" style="gap: 24px">
<img src="<?php echo nb_img('wow-logo-on-dark.svg'); ?>" width="1558" height="608" alt="WoW, What we Eat, Our Way" class="nw-wow-logo" loading="lazy" decoding="async">
<h2 class="nw-h2">Come, let us make friends with food again.</h2>
<p class="nw-lead">Eight weeks online to quiet the food noise and eat with calm.</p>
<a href="<?php echo esc_url(home_url('/wow/')); ?>" class="nw-btn nw-btn--light">Watch the video and see what you get</a>
</div>
<a href="<?php echo esc_url(home_url('/wow/')); ?>" aria-label="Watch the WoW video" class="ph-cover" style="position: relative; display: block"><img src="<?php echo nb_img('gautam-yellow.jpg'); ?>" width="1200" height="1000" alt="Gautam smiling, on a bright yellow background" style="display: block; width: 100%; aspect-ratio: 6 / 5; object-fit: cover; border-radius: 2px" loading="lazy" decoding="async"><span aria-hidden="true" style="position: absolute; left: 20px; bottom: 20px; width: 72px; height: 72px; border-radius: 50%; background: #f8f6ef; display: flex; align-items: center; justify-content: center"><svg width="26" height="28" viewBox="0 0 26 28"><path d="M4 2v24l20-12z" fill="#314936"></path></svg></span></a>
</div>
</section>
<section class="nw-sec">
<div class="nw-wrap" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 400px), 1fr)); gap: 40px 80px; align-items: center">
<img src="<?php echo nb_img('consultation.jpg'); ?>" <?php echo nb_img_size('consultation.jpg'); ?> alt="A one to one consultation at a desk" class="ph-wide" style="display: block; width: 100%; aspect-ratio: 5 / 4; object-fit: cover; object-position: 62% 50%; border-radius: 2px" loading="lazy" decoding="async">
<div class="nw-stack" style="gap: 24px">
<h2 class="nw-h2">Thirty minutes about you and clear next steps.</h2>
<p class="nw-text">In a consultation, Gautam goes through your health history and lifestyle - food, movement, sleep and stress. You leave with practical steps you can begin the same day.</p>
<div class="nw-list nw-full ph-steps">
<p class="nw-row">Leave your personal details</p>
<p class="nw-row">Choose a time that suits you</p><p class="nw-row">Pay ₹590</p>
<p class="nw-row">Meet Gautam online, with your reports ready</p>
</div>
<a href="<?php echo esc_url(home_url('/consultation/')); ?>" class="nw-btn">Book a consultation, ₹590</a>
</div>
</div>
</section>
<section class="nw-sec">
<div class="nw-wrap nw-split">
<div class="nw-stack ph-split-head"><h2 class="nw-h2">Frequently asked Questions</h2><a href="<?php echo esc_url(home_url('/faqs/')); ?>" class="nw-link">See all questions</a></div>
<div class="nw-list"><details open class="nw-faq"><summary class="nw-faq__q">I am not sure which programme is for me.</summary><p class="nw-faq__a">If you have diabetes or prediabetes, begin with a consultation. If you want a more calm relationship with food, begin with WoW.</p></details>
<details class="nw-faq"><summary class="nw-faq__q">Can you reverse my diabetes?</summary><p class="nw-faq__a">We cannot promise that. Some people with type 2 diabetes do reach remission, which means their blood sugar stays below the diabetes range without medicine. It does not happen for everyone, and it is not a permanent cure.</p></details>
<details class="nw-faq"><summary class="nw-faq__q">Will I have to stop my medicines?</summary><p class="nw-faq__a">No. Never stop or change a medicine on your own. Your own doctor makes that decision.</p></details>
<details class="nw-faq"><summary class="nw-faq__q">What if WoW is not for me?</summary><p class="nw-faq__a">Tell us within seven days of the beginning of the programme and we return your full fee.</p></details></div>
</div>
</section>
</main>
<?php get_footer(); ?>
