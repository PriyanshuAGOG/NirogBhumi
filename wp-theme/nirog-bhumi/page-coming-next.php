<?php
/** Coming next: the programmes we are preparing, and the only link to consultations for now. */
get_header(); ?>
<main class="nw nw-p-next">
<section class="ph-kiss" style="background: #f4d272; padding: clamp(36px, 4vw, 52px) clamp(24px, 5vw, 64px)">
<div class="nw-wrap nw-split nw-split--middle">
<div class="nw-stack" style="gap: 20px"><h1 class="nw-h1">Coming next, one step at a time.</h1><p class="nw-lead">Good metabolic health begins with food, so we began with WoW. Here is what we are preparing after it.</p></div>
<div><img src="<?php echo nb_img('tortoise.webp'); ?>" width="630" height="390" alt="A smiling tortoise carries a rolled yoga mat on its shell" class="nw-img" style="max-width: 420px; margin: 0 auto" fetchpriority="high" decoding="async"></div>
</div>
</section>
<section class="nw-sec">
<div class="nw-wrap" style="display: flex; flex-direction: column; gap: 32px">
<h2 class="nw-h2">Programmes we are working on</h2>
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap: 40px 72px">
<div class="nw-stack" style="gap: 14px; border-top: 1px solid #304535; padding-top: 24px"><p class="nw-small">In preparation</p><h3 class="nw-h3 nw-h3--big">Diabetes Reversal Programme</h3><p class="nw-text">For people with type 2 diabetes. It will bring food, yoga, naturopathy, meditation, sleep and daily habits together, alongside your own doctor.</p><p class="nw-small">Some people with type 2 diabetes reach remission, which means their blood sugar stays below the diabetes range without medicine. It does not happen for everyone, and it is not a permanent cure.</p><a class="nw-btn nw-btn--ghost" href="<?php echo esc_url(nb_whatsapp_url('Namaste. Please tell me when the Diabetes Reversal Programme opens. My name is ')); ?>">Tell me when it opens</a></div>
<div class="nw-stack" style="gap: 14px; border-top: 1px solid #304535; padding-top: 24px"><p class="nw-small">In preparation</p><h3 class="nw-h3 nw-h3--big">Yoga for Diabetes</h3><p class="nw-text">A guided practice for people living with diabetes, with gentle postures, breathing, meditation and deep relaxation.</p><p class="nw-small">Some postures do not suit every condition. We will tell you which ones to leave out, and your doctor’s advice comes first.</p><a class="nw-btn nw-btn--ghost" href="<?php echo esc_url(nb_whatsapp_url('Namaste. Please tell me when Yoga for Diabetes opens. My name is ')); ?>">Tell me when it opens</a></div>
</div>
</div>
</section>
<section class="nw-sec nw-sec--soft" id="consultation">
<div class="nw-wrap" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 400px), 1fr)); gap: 40px 80px; align-items: center">
<img src="<?php echo nb_img('consultation.jpg'); ?>" <?php echo nb_img_size('consultation.jpg'); ?> alt="A one to one consultation at a desk" class="ph-wide" style="display: block; width: 100%; aspect-ratio: 5 / 4; object-fit: cover; object-position: 62% 50%; border-radius: 2px" loading="lazy" decoding="async">
<div class="nw-stack" style="gap: 24px"><h2 class="nw-h2">Need help with diabetes now?</h2><p class="nw-text">You do not have to wait. In a 30-minute online session, Gautam goes through your health history and lifestyle with you, one to one. You leave with practical steps you can begin the same day.</p><a href="<?php echo esc_url(home_url('/consultation/')); ?>" class="nw-btn">Book a consultation, ₹590</a><p class="nw-note">This is lifestyle guidance and not emergency care. Please do not change any medicine without asking your doctor.</p></div>
</div>
</section>
<section class="nw-sec">
<div class="nw-wrap nw-split nw-split--middle"><h2 class="nw-h2">Until then, begin with food.</h2><div class="nw-stack" style="gap: 24px"><p class="nw-lead">WoW is eight weeks online to understand your hunger and cravings. No forbidden foods and no calorie counting.</p><a href="<?php echo esc_url(home_url('/wow/')); ?>" class="nw-btn">See the WoW programme</a></div></div>
</section>
</main>
<?php get_footer(); ?>
