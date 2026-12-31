<?php
/** Our philosophy. */
get_header(); ?>
<main class="nw nw-p-phil">
<section class="ph-kiss" style="background: #f4d272; padding: clamp(48px, 5vw, 72px) clamp(24px, 5vw, 64px) 0">
<div class="nw-wrap">
<div style="display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 20px 56px"><h1 class="nw-h1" style="flex: 1 1 560px; max-width: 13em">Our philosophy of health? One big KISS.</h1><div style="flex: 0 1 auto"><p style="margin: 0 0 4px; font-size: 21px; line-height: 32px">No, mango. Not that kind.</p><p class="nw-p" style="font-family: 'Tiro Devanagari Hindi', Georgia, serif; font-size: clamp(30px, 3.4vw, 44px); line-height: 1.25"><span style="color: #a8391f">K</span>eep <span style="color: #a8391f">I</span>t <span style="color: #a8391f">S</span>imple, <span style="color: #a8391f">S</span>illy.</p></div></div>
<img src="<?php echo nb_img('kiss-parade.webp'); ?>" width="2160" height="720" alt="A cheerful parade: the sun in red shoes, a startled man hiding behind his yoga mat, a mango blowing him kisses, a woman with a potted plant, a man in a red turban and a tortoise" class="nw-img" style="margin-top: clamp(8px, 2vw, 24px)" fetchpriority="high" decoding="async">
</div>
</section>
<section class="nw-sec nw-sec--mid">
<div class="nw-wrap" style="display: flex; flex-direction: column; align-items: flex-start; gap: 40px">
<div class="nw-wrap nw-split" style="width: 100%; align-items: end"><h2 class="nw-h2">Keeping good health is simple but not easy.</h2><div class="nw-stack" style="gap: 10px"><p class="nw-lead">Eat real food. Move. Sleep on time. Rest. You do not need a degree to understand it. Doing it every day is the hard part, and that is where we help.</p></div></div>
<div class="nw-full"><img src="<?php echo nb_img('bed-to-mat.webp'); ?>" width="1800" height="795" alt="A man in bed looks across a mountain range at a yoga mat. The sign beside the mat says 2 steps." class="nw-img" style="aspect-ratio: 1200 / 440; object-fit: cover; object-position: bottom" loading="lazy" decoding="async"><p class="nw-caption">The longest journey in the world: from bed to yoga mat.</p></div>
</div>
</section>
<section class="nw-sec nw-sec--mid nw-sec--soft">
<div class="nw-wrap" style="display: flex; flex-direction: column; align-items: flex-start; gap: 32px">
<div class="nw-stack" style="gap: 14px"><h2 class="nw-h2">Nature has already made the timetable.</h2><p class="nw-lead">Your body has its own clock, called the circadian rhythm. It keeps time with the sun. Morning light wakes it up, and darkness tells it to rest.</p></div>
<div class="nw-full nw-day" data-day-slider>
<div class="nw-day__sky" data-sky>
<div class="nw-day__hill" data-hill></div>
<img src="<?php echo nb_img('day-sunrise.webp'); ?>" width="960" height="780" alt="A man stretches at sunrise beside a rooster" class="nw-day__scene is-on" data-scene loading="lazy" decoding="async"><img src="<?php echo nb_img('day-midday.webp'); ?>" width="960" height="780" alt="A man eats a mango under a mango tree" class="nw-day__scene" data-scene loading="lazy" decoding="async"><img src="<?php echo nb_img('day-evening.webp'); ?>" width="960" height="780" alt="Two friends and a dog go for an evening walk" class="nw-day__scene" data-scene loading="lazy" decoding="async"><img src="<?php echo nb_img('day-night.webp'); ?>" width="960" height="780" alt="A man fast asleep in bed" class="nw-day__scene" data-scene loading="lazy" decoding="async">
<img src="<?php echo nb_img('sun.webp'); ?>" width="450" height="450" alt="" class="nw-day__sun" data-sun loading="lazy" decoding="async"><img src="<?php echo nb_img('moon.webp'); ?>" width="330" height="360" alt="" class="nw-day__moon" data-moon loading="lazy" decoding="async">
</div>
<p style="margin: 20px 0 0; font-weight: 500">Drag the slider to take the sun from morning to night.</p>
<input type="range" min="0" max="100" step="1" value="9" aria-label="Move the sun across the day" aria-valuetext="Sunrise" data-day-range>
<div class="nw-day__steps">
<button type="button" data-day="9" aria-pressed="true">Sunrise</button><button type="button" data-day="38" aria-pressed="false">Midday</button><button type="button" data-day="68" aria-pressed="false">Evening</button><button type="button" data-day="92" aria-pressed="false">Night</button>
</div>
<div aria-live="polite" style="margin-top: 24px; min-height: 104px"><h3 class="nw-h3" style="font-size: clamp(26px, 2.8vw, 36px); line-height: 1.3" data-day-head>Wake up with the sun.</h3><p style="margin: 6px 0 0; font-size: 20px; line-height: 32px" data-day-say>It has never once pressed snooze.</p></div>
</div>
</div>
</section>
<section class="nw-sec nw-sec--mid">
<div class="nw-wrap nw-split nw-split--middle ph-flip">
<div><img src="<?php echo nb_img('mango-packet.webp'); ?>" width="1350" height="750" alt="A worried mango looks at a pink packet labelled mango flavour, 0% mango. The packet looks away." class="nw-img" loading="lazy" decoding="async"><p class="nw-caption">“Have we met?”</p></div>
<div class="nw-stack"><h2 class="nw-h2">Eat food that nature would recognise.</h2><p class="nw-lead">The closer your food is to the way it grew, the better. Food that comes with a long list of ingredients can be a guest - a once in a month visitor. It should not be family.</p></div>
</div>
</section>
<section class="nw-sec nw-sec--mid nw-sec--soft">
<div class="nw-wrap" style="display: flex; flex-direction: column; gap: 40px">
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap: 24px 64px; align-items: end"><h2 class="nw-h2">Lunch is not a maths exam.</h2><div style="display: flex; flex-direction: column; gap: 10px"><p class="nw-lead">Most of us do not need to count every gram of protein or every calorie. Choose food that is local, seasonal and less processed. Then put the calculator away and enjoy it.</p><p class="nw-small">If your doctor has given you a target, please follow it.</p></div></div>
<div><img src="<?php echo nb_img('lunch-maths.webp'); ?>" width="1800" height="885" alt="A man with a calculator weighs a single pea while his full plate waits. Across the table, a grandmother smiles contentedly beside her empty plate." class="nw-img" loading="lazy" decoding="async"><p class="nw-caption">He is still counting. Grandmother has finished her lunch.</p></div>
</div>
</section>
<section style="background: #f8f6ef; padding: clamp(56px, 6vw, 76px) clamp(24px, 5vw, 64px)">
<div class="nw-wrap" style="display: flex; flex-wrap: wrap-reverse; align-items: center; gap: 32px 56px">
<div style="flex: 3 1 min(100%, 520px); min-width: 0"><img src="<?php echo nb_img('lonely-chair.webp'); ?>" width="1800" height="855" alt="A sad office chair reaches out as people leave it behind: one walks, one dances, one carries a basket of vegetables and a grandmother climbs the stairs." class="nw-img" loading="lazy" decoding="async"><p class="nw-caption">The chair will miss you. Go anyway.</p></div>
<div style="flex: 2 1 min(100%, 320px); min-width: 0; display: flex; flex-direction: column; gap: 14px"><h2 class="nw-h2">Move. Move. Just move.</h2><p class="nw-p ph-lead" style="font-size: 20px; line-height: 32px">You do not need a gym, heavy dumbbells or a marathon. Walk to the market. Take the stairs. Carry the vegetables home. Dance in the kitchen.</p><p class="nw-p ph-lead" style="font-size: 20px; line-height: 32px">Whatever you do, do not sit all day.</p><p class="nw-small">If you have pain, a heart condition or trouble with balance, ask your doctor what is safe for you.</p></div>
</div>
</section>
<section style="background: #dfe0f0; padding: clamp(56px, 6vw, 76px) clamp(24px, 5vw, 64px)">
<div class="nw-wrap" style="display: flex; flex-wrap: wrap; align-items: center; gap: 32px 56px">
<div style="flex: 2 1 min(100%, 320px); min-width: 0; display: flex; flex-direction: column; gap: 14px"><h2 class="nw-h2">Good sleep needs no gadget.</h2><p class="nw-p ph-lead" style="font-size: 20px; line-height: 32px">Move through the day, and you will be ready for bed at night. Eat an early, light dinner. Put the phone away and switch off the TV one hour before bed.</p><p class="nw-p ph-lead" style="font-size: 20px; line-height: 32px">Then sleep, and wake up with the sun.</p><p class="nw-small">If you take insulin or other diabetes medicine, ask your doctor before changing your dinner. See them too if you snore loudly or sleep badly for weeks.</p></div>
<div style="flex: 3 1 min(100%, 520px); min-width: 0"><img src="<?php echo nb_img('gadgets-asleep.webp'); ?>" width="1800" height="840" alt="A man sleeps soundly under a moonlit window. In the next room, a phone, a television and a smart watch sleep in a bed of their own." class="nw-img" loading="lazy" decoding="async"><p class="nw-caption">The gadgets have their own room.</p></div>
</div>
</section>
<section style="background: #dcebe6; padding: clamp(56px, 6vw, 76px) clamp(24px, 5vw, 64px)">
<div class="nw-wrap" style="display: flex; flex-direction: column; align-items: flex-start; gap: 40px">
<div class="nw-wrap nw-split" style="width: 100%; align-items: end"><h2 class="nw-h2">Be concerned. Not stressed.</h2><p class="nw-lead">Get your tests done. See your doctor. Notice how you feel. Then go and enjoy your day. Worrying about your health every hour is a strange way to look after it.</p></div>
<div class="nw-wrap nw-split" style="width: 100%">
<div><img src="<?php echo nb_img('plant-stressed.webp'); ?>" width="1080" height="930" alt="A woman pulls a frightened plant out of its pot to check its roots with a magnifying glass" class="nw-img" loading="lazy" decoding="async"><p class="nw-caption">Stressed: digs it up every hour to check the roots.</p></div>
<div><img src="<?php echo nb_img('plant-concerned.webp'); ?>" width="1080" height="930" alt="The same woman sits with a cup of tea beside a happy plant in the sun" class="nw-img" loading="lazy" decoding="async"><p class="nw-caption">Concerned: waters it, then sits with it.</p></div>
</div>
</div>
</section>
<section class="nw-sec nw-sec--mid">
<div class="nw-wrap" style="display: flex; flex-direction: column; align-items: flex-start; gap: 40px">
<div class="nw-wrap nw-split" style="width: 100%; align-items: end"><h2 class="nw-h2">Find your people. The real ones.</h2><div class="nw-stack" style="gap: 10px"><p class="nw-lead">Eat together. Walk together. Laugh at the same old joke. Good company is good for your health.</p><p class="nw-note nw-note--16">Across <a href="https://journals.plos.org/plosmedicine/article?id=10.1371/journal.pmed.1000316">148 studies</a>, people with stronger relationships had 50% higher odds of survival.</p></div></div>
<div class="nw-full"><img src="<?php echo nb_img('friends-bench.webp'); ?>" width="1800" height="810" alt="Four friends laugh on a bench around a bowl of fruit, while a sad phone stands alone" class="nw-img" loading="lazy" decoding="async"><p class="nw-caption">The phone has been asked to wait outside.</p></div>
</div>
</section>
<section style="background: #f4d272; padding: clamp(56px, 6vw, 76px) clamp(24px, 5vw, 64px)">
<div class="nw-wrap nw-split nw-split--middle">
<div><img src="<?php echo nb_img('tortoise.webp'); ?>" width="630" height="390" alt="A smiling tortoise carries a rolled yoga mat on its shell" class="nw-img" style="max-width: 460px; margin: 0 auto" loading="lazy" decoding="async"></div>
<div class="nw-stack" style="gap: 24px"><h2 class="nw-h2" style="font-size: clamp(38px, 4.4vw, 56px)">Start small. Stay consistent. Easy does it.</h2><div class="nw-actions"><a href="<?php echo esc_url(home_url('/wow/')); ?>" class="nw-btn">See the WoW programme</a><a href="<?php echo esc_url(home_url('/consultation/')); ?>" class="nw-btn nw-btn--ghost">Book a consultation</a></div><p class="nw-small">We work alongside your doctor. Please do not stop or change a medicine without asking them.</p></div>
</div>
</section>
</main>
<?php get_footer(); ?>
