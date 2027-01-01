<?php
/** Homepage. */
$p = nirog_wow_prices();
get_header(); ?>
<main class="nw nw-p-home">
<section class="ph-hero" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 440px), 1fr)); background: #eee8dc">
<div class="ph-hero__text" style="display: flex; flex-direction: column; justify-content: center; align-items: flex-start; gap: 26px; padding: clamp(44px, 6vw, 84px) clamp(24px, 5vw, 64px)">
<h1 class="nw-h1" style="font-size: clamp(46px, 5.8vw, 76px); text-align: start">Eat Well. Enjoy It Too.</h1>
<p class="nw-lead">Learn how to eat well without any restrictive diets, with the help of yoga, meditation and journalling, in our eight-week WoW programme.</p>
<div class="nw-actions">
<a href="<?php echo esc_url(home_url('/wow/')); ?>" class="nw-btn">See the WoW programme</a>
</div>
<p class="nw-note nw-note--16">WoW comes with a 7-day money-back guarantee.</p>
</div>
<img src="<?php echo nb_img('gautam-garden.jpg'); ?>" width="1280" height="1280" alt="Gautam Khandelwal smiling in a garden, arms folded" class="ph-hero__photo" style="display: block; width: 100%; height: 100%; min-height: 380px; max-height: 780px; object-fit: cover; object-position: 50% 62%" fetchpriority="high" decoding="async">
</section>
<section class="nw-sec">
<div class="nw-wrap nw-split">
<div class="nw-stack"><h2 class="nw-h2">Why you should join <img src="<?php echo nb_img('wow-mark.svg'); ?>" width="1558" height="466" alt="WoW" style="display: inline-block; width: auto; height: 1.15em; vertical-align: -0.11em; margin: 0 0.06em" loading="lazy" decoding="async"></h2><p class="nw-lead">Your health depends to a great extent on the quality and quantity of food you consume. When it is right, your blood sugar, blood pressure and cholesterol are more likely to stay in a healthy range.</p></div>
<div style="border-top: 1px solid #304535">
<div style="padding: 20px 0; border-bottom: 1px solid #d8d0c0"><h3 class="nw-h4">Knowing what to eat is the easy part</h3><p class="nw-p">The hard part is dealing with cravings, and the guilt that follows.</p></div>
<div style="padding: 20px 0; border-bottom: 1px solid #d8d0c0"><h3 class="nw-h4">That is where <img src="<?php echo nb_img('wow-mark.svg'); ?>" width="1558" height="466" alt="WoW" style="display: inline-block; width: auto; height: 1.15em; vertical-align: -0.11em; margin: 0 0.06em" loading="lazy" decoding="async"> comes in</h3><p class="nw-p">You learn to differentiate between real hunger and cravings, so that good choices come more easily. This is done through gentle tools like meditation, yoga and journalling, rather than through restrictive diets.</p></div>
</div>
</div>
</section>
<section class="nw-sec nw-sec--soft">
<div class="nw-wrap nw-flip" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap: 48px 72px; align-items: center">
<div class="nw-stack" style="gap: 24px">
<img src="<?php echo nb_img('wow-logo.svg'); ?>" width="1558" height="608" alt="WoW, What we Eat, Our Way" class="nw-wow-logo" loading="lazy" decoding="async">
<h2 class="nw-h2">Come, let us make friends with food again.</h2>
<p class="nw-lead">Eight weeks online to quiet the food noise and eat with calm.</p>
<a href="<?php echo esc_url(home_url('/wow/#watch')); ?>" class="nw-btn">Watch the video and see what you get</a>
</div>
<a href="<?php echo esc_url(home_url('/wow/#watch')); ?>" aria-label="Watch the WoW video" class="ph-cover" style="position: relative; display: block"><img src="<?php echo nb_img('wow-video-cover-2.jpg'); ?>" srcset="<?php echo nb_img('wow-video-cover-2-800.jpg'); ?> 800w, <?php echo nb_img('wow-video-cover-2.jpg'); ?> 1600w" sizes="(max-width: 1040px) 100vw, 560px" width="1600" height="900" alt="WoW. Let us make friends with food again. Gautam smiles beside a plate of vegetables, paneer and roti." style="display: block; width: 100%; height: auto; border-radius: 2px" loading="lazy" decoding="async"><span aria-hidden="true" style="position: absolute; left: 20px; bottom: 20px; width: 72px; height: 72px; border-radius: 50%; background: #f8f6ef; display: flex; align-items: center; justify-content: center"><svg width="26" height="28" viewBox="0 0 26 28"><path d="M4 2v24l20-12z" fill="#314936"></path></svg></span></a>
</div>
</section>
<section class="nw-sec">
<div class="nw-wrap nw-split nw-split--one">
<div class="nw-stack ph-split-head"><h2 class="nw-h2">Frequently asked Questions</h2></div>
<div class="nw-list"><?php nirog_faqs_html(nirog_faq_top('home'), true); ?><?php nirog_faqs_all_link(); ?></div>
</div>
</section>
<?php $nb_articles = nirog_site_articles(); if ($nb_articles) : ?>
<section class="nw-sec nw-sec--soft nw-cards" data-cards aria-labelledby="nw-learn-more">
<div class="nw-wrap">
<div class="nw-cards__head"><div class="nw-stack" style="gap: 14px"><h2 class="nw-h2" id="nw-learn-more">Learn more</h2><p class="nw-lead">Short reading on food, sleep and movement, in plain words.</p></div><div class="nw-cards__nav" hidden><button type="button" data-cards-back aria-label="Earlier articles"><svg aria-hidden="true" width="22" height="22" viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 11H4M10 5l-6 6 6 6"/></svg></button><button type="button" data-cards-next aria-label="More articles"><svg aria-hidden="true" width="22" height="22" viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 11h14M12 5l6 6-6 6"/></svg></button></div></div>
<ul class="nw-cards__row" data-cards-row>
<?php foreach ($nb_articles as $nb_article) : ?>
<li><a class="nw-card" href="<?php echo esc_url($nb_article['url']); ?>"<?php echo $nb_article['away'] ? ' target="_blank" rel="noopener"' : ''; ?>><span class="nw-card__topic"><?php echo esc_html($nb_article['topic']); ?></span><span class="nw-h3"><?php echo esc_html($nb_article['title']); ?></span><span class="nw-card__say"><?php echo esc_html($nb_article['say']); ?></span><span class="nw-card__go">Read article<?php if ($nb_article['away']) : ?><span class="nw-sr"> (opens in a new tab)</span><?php endif; ?></span></a></li>
<?php endforeach; ?>
<li><a class="nw-card nw-card--all" href="<?php echo esc_url(home_url('/education/')); ?>"><span class="nw-h3">There is more to read</span><span class="nw-card__say">Every article, with good reading from other places too.</span><span class="nw-card__go">Read all articles</span></a></li>
</ul>
</div>
</section>
<?php endif; ?>
</main>
<?php get_footer(); ?>
