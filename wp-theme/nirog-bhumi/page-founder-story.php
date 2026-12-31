<?php
/** Founder’s story. */
get_header(); ?>
<main class="nw nw-p-founder">
<section class="ph-hero ph-hero--text-first" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 440px), 1fr)); background: #eee8dc">
<div class="ph-hero__text" style="display: flex; flex-direction: column; justify-content: center; align-items: flex-start; gap: 24px; padding: clamp(44px, 6vw, 84px) clamp(24px, 5vw, 64px)">
<h1 class="nw-h1">He grew up loving food, and overeating it.</h1>
<p class="nw-lead">Gautam Khandelwal founded Nirog Bhumi after his own health forced him to begin again.</p>
<a href="<?php echo esc_url(home_url('/consultation/')); ?>" class="nw-btn">Talk to Gautam, ₹590</a>
</div>
<img src="<?php echo nb_img('gautam-tree-pose.jpg'); ?>" width="675" height="900" alt="Gautam Khandelwal in tree pose on a striped mat in a garden" class="ph-hero__photo" style="display: block; width: 100%; height: 100%; min-height: 380px; max-height: 640px; object-fit: cover; object-position: 50% 30%" fetchpriority="high" decoding="async">
</section>
<section class="nw-sec">
<div class="nw-wrap" style="border-top: 1px solid #304535">
<div class="ph-line" style="display: flex; flex-wrap: wrap; gap: 8px 64px; padding: 30px 0; border-bottom: 1px solid #d8d0c0"><p class="nw-p" style="flex: 1 1 220px; color: #5d6b5f">1976 onward</p><div class="nw-f3-480"><h2 class="nw-h3" style="margin-bottom: 8px">A food-loving childhood</h2><p class="nw-text">Food was at the centre of family life, and there was little discipline around it. Sweets, bread and cheese were favourites. Dental trouble came early, then digestive discomfort that kept returning.</p></div></div>
<div class="ph-line" style="display: flex; flex-wrap: wrap; gap: 8px 64px; padding: 30px 0; border-bottom: 1px solid #d8d0c0"><p class="nw-p" style="flex: 1 1 220px; color: #5d6b5f">Around the age of 25</p><div class="nw-f3-480"><h2 class="nw-h3" style="margin-bottom: 8px">When his health demanded attention</h2><p class="nw-text">By his mid-twenties the effects could no longer be ignored. A stay at a nature cure hospital became the turning point.</p></div></div>
<div class="ph-line" style="display: flex; flex-wrap: wrap; gap: 8px 64px; padding: 30px 0; border-bottom: 1px solid #d8d0c0"><p class="nw-p" style="flex: 1 1 220px; color: #5d6b5f">The turning point</p><div class="nw-f3-480"><h2 class="nw-h3" style="margin-bottom: 8px">Meeting his guru</h2><p class="nw-text">At the hospital he met the teacher who showed him that naturopathy is a way of living, and not only an answer to illness.</p></div></div>
<div class="ph-line" style="display: flex; flex-wrap: wrap; gap: 8px 64px; padding: 30px 0; border-bottom: 1px solid #d8d0c0"><p class="nw-p" style="flex: 1 1 220px; color: #5d6b5f">The next two decades</p><div class="nw-f3-480"><h2 class="nw-h3" style="margin-bottom: 8px">Learning slowly</h2><p class="nw-text">He learned, experimented and rebuilt his relationship with food, fasting, rest and daily rhythm.</p></div></div>
<div class="ph-line" style="display: flex; flex-wrap: wrap; gap: 8px 64px; padding: 30px 0; border-bottom: 1px solid #d8d0c0"><p class="nw-p" style="flex: 1 1 220px; color: #5d6b5f">Practice and service</p><div class="nw-f3-480"><h2 class="nw-h3" style="margin-bottom: 8px">Helping others</h2><p class="nw-text">He began guiding others, and saw that people need practical teaching and someone beside them.</p></div></div>
<div class="ph-line" style="display: flex; flex-wrap: wrap; gap: 8px 64px; padding: 30px 0; border-bottom: 1px solid #d8d0c0"><p class="nw-p" style="flex: 1 1 220px; color: #5d6b5f">Today</p><div class="nw-f3-480"><h2 class="nw-h3" style="margin-bottom: 8px">Why he made WoW</h2><p class="nw-text">He sees so many people struggling with food, and believes that hunger and cravings are simpler to understand than they appear. WoW is his gentler answer.</p></div></div>
</div>
</section>
<section class="nw-sec nw-sec--soft">
<div class="nw-wrap nw-split nw-split--middle">
<img src="<?php echo nb_img('gautam-meditation.jpg'); ?>" width="900" height="600" alt="Gautam Khandelwal sitting in meditation" class="ph-wide" style="display: block; width: 100%; aspect-ratio: 1; object-fit: cover; object-position: 50% 50%; border-radius: 2px" loading="lazy" decoding="async">
<div class="nw-stack" style="gap: 24px"><h2 class="nw-h2">Learn from someone who has lived it</h2><?php if (nirog_wow_setting('qualifications')) : ?><p class="nw-text"><?php echo nl2br(esc_html(nirog_wow_setting('qualifications'))); ?></p><?php endif; ?><p class="nw-text">In WoW, Gautam leads the morning practice and speaks in every daily video. In a consultation, you meet him one to one.</p>
<div class="nw-actions"><a href="<?php echo esc_url(home_url('/wow/')); ?>" class="nw-btn">Practise with Gautam in WoW</a><a href="<?php echo esc_url(home_url('/consultation/')); ?>" class="nw-btn nw-btn--ghost">Book a consultation</a></div>
<p class="nw-note">This is a personal story. It is not medical advice or a promise of results.</p></div>
</div>
</section>
</main>
<?php get_footer(); ?>
