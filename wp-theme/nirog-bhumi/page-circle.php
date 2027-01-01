<?php
/** What a friend sees when they open a WoW Circle link. */
$circle = nirog_wow_circle_by_code(get_query_var('nb_circle'));
$accepts = $circle && nirog_wow_circle_accepts($circle);
$key = isset($_GET['i']) ? sanitize_key($_GET['i']) : '';
$invite = $circle ? (nirog_wow_invites($circle)[$key] ?? null) : null;
if ($invite && (!empty($invite['member']) || !empty($invite['no']))) {
  $invite = null; // Used already.
}
if ($invite && 'POST' !== $_SERVER['REQUEST_METHOD']) {
  nirog_wow_form_state(['errors' => [], 'values' => ['name' => $invite['name'], 'email' => $invite['email']]]);
}
$lead = $circle ? (int) nirog_wow_get($circle, 'lead') : 0;
$name = $lead ? nirog_wow_first_name($lead) : '';
$gift = $circle && 'all' === nirog_wow_get($circle, 'pay');
$regular = (int) nirog_wow_setting('regular_price');
$price = $circle ? nirog_wow_circle_join_price($circle) : 0;
if (!$accepts) {
  status_header($circle ? 200 : 404);
}
get_header(); ?>
<main class="nw nw-p-circle">
<?php if (!$accepts) : ?>
<section class="nw-sec nw-sec--soft"><div class="nw-wrap nw-stack" style="min-height: 380px; justify-content: center"><h1 class="nw-h1"><?php echo esc_html($circle ? $name . '’s Circle is complete.' : 'We could not find this Circle.'); ?></h1><p class="nw-lead"><?php echo $circle ? 'You can still join WoW by yourself, or begin a Circle of your own.' : 'Please check the link with the person who sent it. You can also join WoW by yourself.'; ?></p><a href="<?php echo esc_url(home_url('/wow/join/')); ?>" class="nw-btn">Join WoW</a></div></section>
<?php elseif (isset($_GET['no'])) : ?>
<section class="nw-sec nw-sec--soft"><div class="nw-wrap nw-stack" style="min-height: 380px; justify-content: center"><h1 class="nw-h1">Thank you for telling us.</h1><p class="nw-lead">We will not write to you about this again.</p><a href="<?php echo esc_url(home_url('/education/')); ?>" class="nw-btn">Read our free articles</a></div></section>
<?php else : ?>
<section class="nw-sec nw-sec--soft" style="padding-top: clamp(40px, 5vw, 64px)">
<div class="nw-wrap nw-split nw-split--middle">
<div class="nw-stack" style="gap: 22px">
<img src="<?php echo nb_img('wow-logo.svg'); ?>" width="1558" height="608" alt="WoW, What we Eat, Our Way" class="nw-wow-logo ph-logo" style="margin-left: -8px">
<h1 class="nw-h1 ph-h1" style="font-size: clamp(40px, 4.6vw, 58px)"><?php echo esc_html($name); ?> has saved you a place in a WoW Circle.</h1>
<p class="nw-lead">Eight weeks online to make friends with food again. No forbidden foods, no calorie counting, and good company. <?php echo esc_html(nirog_wow_begins(nirog_wow_get($circle, 'batch'))); ?></p>
<div class="nw-list nw-full">
<?php
$members = nirog_wow_circle_members($circle);
$taken = array_filter($members, function ($id) { return 'unclaimed' !== nirog_wow_get($id, 'status'); });
foreach ($taken as $id) : ?>
<p class="nw-row nw-row--ends nw-soft-row"><strong class="nw-strong"><?php echo esc_html(nirog_wow_first_name($id)); ?></strong><span>Joined</span></p>
<?php endforeach; ?>
<p class="nw-row nw-row--ends nw-soft-row"><strong class="nw-strong">You</strong><span>Your place is waiting</span></p>
<?php for ($i = count($taken) + 1; $i < (int) nirog_wow_get($circle, 'size'); $i++) : ?>
<p class="nw-row nw-row--ends nw-soft-row"><span>One more friend</span><span>Waiting to join</span></p>
<?php endfor; ?>
</div>
<a href="<?php echo esc_url(home_url('/wow/#watch')); ?>" class="nw-link">First, watch what WoW is</a>
</div>
<div class="nw-card">
<form method="post" class="nw-form" data-once>
<input type="hidden" name="nb_wow_do" value="circle"><?php wp_nonce_field('nb_wow_circle', 'nb_wow_nonce'); if ($invite) : ?><input type="hidden" name="i" value="<?php echo esc_attr($key); ?>"><?php endif; ?>
<?php if ($gift) : ?>
<div><h2 class="nw-h3 nw-h3--big">Your place is already paid</h2><p class="nw-p"><?php echo esc_html($name); ?> has paid for you. Just add your details.</p></div>
<?php else : ?>
<div><h2 class="nw-h3 nw-h3--big">Your Circle price is <?php echo esc_html(nirog_wow_rupees($price)); ?></h2><p class="nw-p"><?php if ($price < $regular) : ?><s class="nw-muted"><?php echo esc_html(nirog_wow_rupees($regular)); ?></s> <strong class="nw-strong"><?php echo (int) round((1 - $price / $regular) * 100); ?>% off</strong> <?php endif; ?>GST included.</p></div>
<?php endif; ?>
<?php nirog_wow_form_alert(); nirog_wow_detail_fields('Email'); nirog_wow_declaration_fields(); nirog_privacy_notice($gift ? 'gift' : 'wow'); ?>
<button type="submit" class="nw-btn nw-btn--big"><?php echo $gift ? 'Take my place' : 'Pay ' . esc_html(nirog_wow_rupees($price)) . ' and join ' . esc_html($name); ?></button>
<p class="nw-small"><strong class="nw-strong">7-day money-back guarantee,</strong> counted from the first lesson.<?php if (!$gift) : ?> The Circle price is for people who go through WoW together. <a href="<?php echo esc_url(home_url('/faqs/#circle')); ?>">How does the Circle work?</a><?php endif; ?></p>
</form>
<?php if ($invite) : ?><form method="post" style="padding-top: 12px"><input type="hidden" name="nb_wow_do" value="decline"><input type="hidden" name="i" value="<?php echo esc_attr($key); ?>"><?php wp_nonce_field('nb_wow_decline', 'nb_wow_nonce', false); ?><button class="nw-plain-button">Not this time, thank you</button></form><?php endif; ?>
</div>
</div>
</section>
<?php endif; ?>
</main>
<?php get_footer(); ?>
