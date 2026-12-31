<?php
/** Join WoW, alone or as a Circle. The form is handled in inc/wow/joining.php. */
$p = nirog_wow_prices();
$open = 'yes' === nirog_wow_setting('open');
$people = (int) nirog_wow_form_value('people', isset($_GET['people']) ? (int) $_GET['people'] : 1);
$people = in_array($people, [1, 3, 5], true) ? $people : 1;
$pay = nirog_wow_form_value('pay', 'each');
$each = nirog_wow_each($p['base'], $people);
$now = $people > 1 && 'all' === $pay ? $each * $people : $each;
$full = $p['regular'] * ($people > 1 && 'all' === $pay ? $people : 1);
$start = nirog_wow_timestamp(nirog_wow_setting('start_date'));
$words = [3 => 'three', 5 => 'five'];
$choices = [
  1 => ['Just me', 'One place', $p['base']],
  3 => ['A Circle of three', 'You and two others. Extra ' . (int) nirog_wow_setting('circle3') . '% off each', $p['each3']],
  5 => ['A Circle of five', 'You and four others. Extra ' . (int) nirog_wow_setting('circle5') . '% off each', $p['each5']],
];
get_header(); ?>
<main class="nw nw-p-join">
<section class="nw-sec nw-sec--soft" style="padding-top: clamp(36px, 4vw, 56px)">
<div class="nw-wrap">
<?php if (!$open) : ?>
<div class="nw-stack" style="min-height: 420px; justify-content: center"><h1 class="nw-h1">Joining is closed for the moment.</h1><p class="nw-lead">Send us a message, and we will tell you when the next WoW begins.</p><a href="<?php echo esc_url(nb_whatsapp_url('Namaste. Please tell me when the next WoW begins.')); ?>" class="nw-btn">Tell me on WhatsApp</a></div>
<?php else : ?>
<div class="nw-join">
<form method="post" class="nw-join__form" data-join data-prices="<?php echo esc_attr(wp_json_encode(['1' => $p['base'], '3' => $p['each3'], '5' => $p['each5'], 'regular' => $p['regular']])); ?>">
<input type="hidden" name="nb_wow_do" value="join"><?php wp_nonce_field('nb_wow_join', 'nb_wow_nonce'); ?>
<div class="nw-stack" style="gap: 10px"><h1 class="nw-h1 ph-h1" style="font-size: clamp(40px, 4.4vw, 54px)">Join WoW</h1><p class="nw-p">It takes about two minutes. You are covered by the 7-day money-back guarantee.</p></div>
<?php nirog_wow_form_alert(); ?>
<fieldset class="nw-fieldset"><legend class="nw-h3" style="padding: 0 0 10px">Who is joining?</legend>
<div class="nw-list ph-choices">
<?php foreach ($choices as $size => [$title, $text, $price]) : ?>
<label class="nw-choice"><input type="radio" name="people" value="<?php echo (int) $size; ?>"<?php checked($people, $size); ?> class="nw-check__box"><span><span class="nw-h4"><?php echo esc_html($title); ?></span><br><?php echo esc_html($text); ?></span><span class="nw-choice__price"><?php if ($price < $p['regular']) : ?><s><span class="nw-sr">Regular price </span><?php echo esc_html(nirog_wow_rupees($p['regular'])); ?></s> <?php endif; ?><?php echo esc_html(nirog_wow_rupees($price)); ?></span></label>
<?php endforeach; ?>
</div></fieldset>
<fieldset class="nw-fieldset" data-pay<?php echo 1 === $people ? ' hidden' : ''; ?>><legend class="nw-h3" style="padding: 0 0 10px">How will your Circle pay?</legend>
<div class="nw-list ph-choices">
<label class="nw-check" style="padding: 16px 0; border-bottom: 1px solid #d8d0c0; font-size: 18px; line-height: 30px"><input type="radio" name="pay" value="each"<?php checked('all' !== $pay); ?> class="nw-check__box" style="margin-top: 5px"><span><strong class="nw-strong">Each of us pays our own, <span data-each><?php echo esc_html(nirog_wow_rupees($each)); ?></span></strong><br>You pay yours now, then share one link with the others.</span></label>
<label class="nw-check" style="padding: 16px 0; border-bottom: 1px solid #d8d0c0; font-size: 18px; line-height: 30px"><input type="radio" name="pay" value="all"<?php checked('all' === $pay); ?> class="nw-check__box" style="margin-top: 5px"><span><strong class="nw-strong">I will pay for all of us, <span data-all><?php echo esc_html(nirog_wow_rupees($each * max(3, $people))); ?></span></strong><br>All <span data-size><?php echo (int) max(3, $people); ?></span> places are held at once. A lovely gift for family.</span></label>
</div>
<p class="nw-note nw-note--16" style="margin-top: 16px">The Circle price is for people who go through WoW together. If someone drops out in the first week, you can invite another friend, pay the small difference, or take a full refund. <a href="<?php echo esc_url(home_url('/cancellation-refund-policy/')); ?>">How it works</a></p>
</fieldset>
<div class="nw-form"><h2 class="nw-h3">Your details</h2><?php nirog_wow_detail_fields(); ?></div>
<div style="display: flex; flex-direction: column; gap: 16px"><?php nirog_wow_declaration_fields(); ?></div>
<div class="ph-only ph-total"><p><span>To pay now</span><strong data-now><?php echo esc_html(nirog_wow_rupees($now)); ?></strong></p><p data-save-row<?php echo $full > $now ? '' : ' hidden'; ?>><span>You save</span><span data-save><?php echo esc_html(nirog_wow_rupees($full - $now)); ?></span></p></div>
<button type="submit" class="nw-btn nw-btn--big">Pay <span data-now><?php echo esc_html(nirog_wow_rupees($now)); ?></span> and join</button>
</form>
<aside class="nw-join__side">
<img src="<?php echo nb_img('wow-logo.svg'); ?>" width="1558" height="608" alt="WoW, What we Eat, Our Way" class="nw-wow-logo nw-wow-logo--small">
<div class="nw-list ph-sums" aria-live="polite">
<p class="nw-sum"><span data-who><?php echo esc_html(1 === $people ? 'One place' : ('all' === $pay ? 'A Circle of ' . $words[$people] . ', all places' : 'Your place in a Circle of ' . $words[$people])); ?></span><span data-full><?php echo esc_html(nirog_wow_rupees($full)); ?></span></p>
<p class="nw-sum nw-sum--save" data-save-row<?php echo $full > $now ? '' : ' hidden'; ?>><span>You save</span><strong class="nw-strong" data-save><?php echo esc_html(nirog_wow_rupees($full - $now)); ?></strong></p>
<p class="nw-sum nw-sum--total"><span>To pay now</span><span data-now><?php echo esc_html(nirog_wow_rupees($now)); ?></span></p>
<p class="nw-note">GST included. One payment for all eight weeks.</p>
<div class="ph-places" style="padding-top: 16px"><?php nirog_wow_places_html(); ?></div>
</div>
<?php if ($start && $start > time()) : ?><div><h2 class="nw-h4">We begin on <?php echo esc_html(nirog_wow_date($start)); ?></h2></div><?php endif; ?>
<div><h2 class="nw-h4">7-day money-back guarantee</h2><p class="nw-small">If you feel that WoW is not for you, we return your full fee if you cancel within 7 days of the beginning of the programme.</p></div>
<div><h2 class="nw-h4">What happens next</h2><p class="nw-small">You get an email and a WhatsApp message with your login and the group link. We will send your start date there too.</p></div>
</aside>
</div>
<?php endif; ?>
</div>
</section>
</main>
<?php get_footer(); ?>
