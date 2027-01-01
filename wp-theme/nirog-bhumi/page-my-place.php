<?php
/**
 * A person's own WoW page. The link carries a private key, so nobody has to
 * remember a password to see their Circle, pay, or ask for a refund.
 */
$id = nirog_wow_member_by_token(isset($_GET['k']) ? sanitize_text_field(wp_unslash($_GET['k'])) : '');
$status = $id ? nirog_wow_get($id, 'status') : '';
$order = $id ? wc_get_order((int) nirog_wow_get($id, 'order')) : null;
$circle = $id ? (int) nirog_wow_get($id, 'circle') : 0;
$done = isset($_GET['done']) ? sanitize_key($_GET['done']) : '';
$start = $id ? nirog_wow_timestamp(nirog_wow_batch_start(nirog_wow_get($id, 'batch'))) : 0;
$form = function ($do) use ($id) {
  echo '<input type="hidden" name="nb_wow_do" value="' . esc_attr($do) . '"><input type="hidden" name="k" value="' . esc_attr(nirog_wow_get($id, 'token')) . '">';
  wp_nonce_field('nb_wow_' . $do, 'nb_wow_nonce', false);
};
$billing = $id && isset($_GET['step']) && 'billing' === $_GET['step'] ? nirog_wow_billing_order($id, isset($_GET['o']) ? absint($_GET['o']) : 0) : null;
// A payment can take a few seconds to be confirmed after someone returns.
$confirming = $id && 'pending' === $status && $order && $order->has_status(['pending', 'on-hold']) && isset($_GET['welcome']) && time() - (int) nirog_wow_get($id, 'pay_started') < 20 * MINUTE_IN_SECONDS;
if ($confirming) {
  add_action('wp_head', function () { echo '<meta http-equiv="refresh" content="6">'; });
}
add_action('wp_head', function () { echo '<meta name="referrer" content="no-referrer">'; });
get_header(); ?>
<main class="nw nw-p-place">
<?php if (!$id) : ?>
<section class="nw-sec nw-sec--soft"><div class="nw-wrap nw-split">
<div class="nw-stack"><h1 class="nw-h1">Open your WoW page</h1><p class="nw-lead">See your start date, your lessons, your Circle and your money-back guarantee.</p></div>
<div class="nw-card">
<?php if (isset($_GET['sent'])) : ?>
<div role="status" class="nw-stack"><h2 class="nw-h3 nw-h3--big">Please check your email.</h2><p class="nw-text">If this email has a place in WoW, the link is on its way. Look in the spam folder too. If you do not find it, <a href="<?php echo esc_url(nb_whatsapp_url('Namaste. I cannot find the link to my WoW page.')); ?>">message us on WhatsApp</a>.</p></div>
<?php else : ?>
<form method="post" class="nw-form"><input type="hidden" name="nb_wow_do" value="find"><?php wp_nonce_field('nb_wow_find', 'nb_wow_nonce', false); ?>
<p class="nw-text">Write the email you joined with, and we will send you the link.</p>
<div><label for="f-email" class="nw-label">Email</label><input id="f-email" name="email" type="email" autocomplete="email" required class="nw-input"></div>
<p class="nb-privacy">We use this email only to send you your link, as our <a href="<?php echo esc_url(nirog_data_notice_url()); ?>">data protection notice</a> says.</p>
<button class="nw-btn">Send me the link</button></form>
<?php endif; ?>
</div></div></section>

<?php elseif ($billing) :
  $errors = nirog_wow_form_state()['errors'];
  $bad = function ($field) use ($errors) {
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="e-' . $field . '"' : '';
  };
  $value = function ($key, $default = '') { return esc_attr(nirog_wow_form_value($key, $default)); };
  $country = nirog_wow_form_value('bill_country', 'IN');
  $total = nirog_wow_rupees($billing->get_total()); ?>
<section class="nw-sec nw-sec--soft"><div class="nw-wrap nw-split">
<div class="nw-stack"><h1 class="nw-h1">Billing details</h1><p class="nw-lead">One last step. These go on your invoice.</p><p class="nw-price__now nw-p"><?php echo esc_html($total); ?></p><p class="nw-note nw-note--16">GST included. Nothing has been charged yet.</p></div>
<form method="post" class="nw-card nw-stack" data-once><?php $form('billing'); nirog_wow_form_alert(); ?><input type="hidden" name="o" value="<?php echo (int) $billing->get_id(); ?>">
<div><label for="b-name" class="nw-label">Name on the invoice</label><input id="b-name" name="bill_name" type="text" autocomplete="name" required maxlength="80" class="nw-input" value="<?php echo $value('bill_name', nirog_wow_get($id, 'name')); ?>"<?php echo $bad('bill_name'); ?>><?php echo nirog_wow_error_html('bill_name'); ?></div>
<div><label for="b-address" class="nw-label">Address</label><input id="b-address" name="bill_address" type="text" autocomplete="address-line1" required maxlength="160" class="nw-input" value="<?php echo $value('bill_address'); ?>"<?php echo $bad('bill_address'); ?>><?php echo nirog_wow_error_html('bill_address'); ?></div>
<div><label for="b-city" class="nw-label">City</label><input id="b-city" name="bill_city" type="text" autocomplete="address-level2" required maxlength="60" class="nw-input" value="<?php echo $value('bill_city'); ?>"<?php echo $bad('bill_city'); ?>><?php echo nirog_wow_error_html('bill_city'); ?></div>
<div><label for="b-country" class="nw-label">Country</label><select id="b-country" name="bill_country" autocomplete="country" required class="nw-input" data-bill-country<?php echo $bad('bill_country'); ?>><?php foreach (WC()->countries->get_countries() as $code => $name) : ?><option value="<?php echo esc_attr($code); ?>"<?php selected($country, $code); ?>><?php echo esc_html($name); ?></option><?php endforeach; ?></select><?php echo nirog_wow_error_html('bill_country'); ?></div>
<?php
  // A list where the country has states, a plain box where it does not.
  $all_states = array_filter((array) WC()->countries->get_states());
  foreach ($all_states as $code => $list) {
    $all_states[$code] = array_map(function ($name) { return html_entity_decode($name, ENT_QUOTES, 'UTF-8'); }, $list);
  }
  $states = $all_states[$country] ?? []; ?>
<div data-bill-states="<?php echo esc_attr(wp_json_encode($all_states)); ?>"><label for="b-state" class="nw-label" data-state-label><?php echo $states ? 'State' : 'State or region (optional)'; ?></label>
<select id="b-state" name="bill_state" autocomplete="address-level1" class="nw-input" data-state-list<?php echo $states ? ' required' : ' hidden disabled'; ?><?php echo $bad('bill_state'); ?>><option value="">Choose your state</option><?php foreach ($states as $code => $name) : ?><option value="<?php echo esc_attr($code); ?>"<?php selected(nirog_wow_form_value('bill_state'), $code); ?>><?php echo esc_html($name); ?></option><?php endforeach; ?></select>
<input name="bill_state" type="text" autocomplete="address-level1" maxlength="60" class="nw-input" aria-label="State or region" data-state-text value="<?php echo $states ? '' : $value('bill_state'); ?>"<?php echo $states ? ' hidden disabled' : ''; ?>><?php echo nirog_wow_error_html('bill_state'); ?></div>
<div><label for="b-postcode" class="nw-label" data-postcode-label><?php echo 'IN' === $country ? 'PIN code' : 'Postal code (optional)'; ?></label><input id="b-postcode" name="bill_postcode" type="text" autocomplete="postal-code" <?php echo 'IN' === $country ? 'required ' : ''; ?>maxlength="12" class="nw-input" value="<?php echo $value('bill_postcode'); ?>"<?php echo $bad('bill_postcode'); ?>><?php echo nirog_wow_error_html('bill_postcode'); ?></div>
<div><label for="b-gstin" class="nw-label">GSTIN (optional, for businesses)</label><input id="b-gstin" name="bill_gstin" type="text" autocomplete="off" maxlength="20" class="nw-input" value="<?php echo $value('bill_gstin'); ?>"<?php echo $bad('bill_gstin'); ?>><?php echo nirog_wow_error_html('bill_gstin'); ?></div>
<div><?php nirog_consent_html('your name, address and, if you give one, your GSTIN', 'to make your invoice, charge the right tax and keep our accounts'); echo nirog_wow_error_html('consent'); ?></div>
<button class="nw-btn nw-btn--big">Continue to pay <?php echo esc_html($total); ?></button>
</form>
</div></section>

<?php elseif ($confirming) : ?>
<section class="nw-sec nw-sec--soft"><div class="nw-wrap nw-stack" style="min-height: 380px; justify-content: center" role="status"><h1 class="nw-h1">We are confirming your payment.</h1><p class="nw-lead">This usually takes a few seconds. The page will refresh by itself.</p><p class="nw-text">If money has left your account, please do not pay again. We will email you as soon as it is confirmed.</p><a class="nw-link" href="<?php echo esc_url(nirog_wow_place_url($id)); ?>">I did not finish paying</a></div></section>

<?php elseif (in_array($status, ['pending', 'lapsed'], true)) :
  $known = nirog_wow_get($id, 'name') && nirog_wow_get($id, 'email'); // Nobody pays for a place that has no person in it.
  $p = nirog_wow_prices();
  $friend = 'friend' === nirog_wow_get($id, 'role');
  $places = $circle && !$friend && 'all' === nirog_wow_get($circle, 'pay') ? (int) nirog_wow_get($circle, 'size') : 1;
  $can = $friend ? nirog_wow_circle_accepts($circle) : nirog_wow_is_open();
  $price = $friend ? ($can ? nirog_wow_circle_join_price($circle) : 0) : nirog_wow_each($p['base'], $circle ? (int) nirog_wow_get($circle, 'size') : 1) * $places; ?>
<section class="nw-sec nw-sec--soft"><div class="nw-wrap nw-split">
<div class="nw-stack"><h1 class="nw-h1">Your place is not paid for yet.</h1><p class="nw-lead"><?php echo $known ? 'Your details are saved, so you need not fill in the details again.' : 'We do not have your name and email with this place, so please fill them in once.'; ?></p><p class="nw-text">If money has left your account, please do not pay again. <a href="<?php echo esc_url(nb_whatsapp_url('Namaste. I paid for WoW, but my page says that it is not paid.')); ?>">Message us</a> and we will look into it.</p></div>
<div class="nw-card nw-stack">
<?php if (!$known) : ?>
<h2 class="nw-h3">Please add your details.</h2><p class="nw-text">It takes about two minutes.</p><a class="nw-btn" href="<?php echo esc_url($friend && $can ? nirog_wow_circle_url($circle) : home_url('/wow/join/')); ?>">Fill in my details</a>
<?php elseif ($can) : ?>
<p class="nw-p"><?php echo $circle ? esc_html($places > 1 ? 'A Circle of ' . $places . ', all places' : 'Your place in a Circle') : 'One place in WoW'; ?></p>
<p class="nw-price__now nw-p"><?php echo esc_html(nirog_wow_rupees($price)); ?></p>
<p class="nw-note nw-note--16">GST included. 7-day money-back guarantee.</p>
<form method="post" data-once><?php $form('pay'); ?><button class="nw-btn nw-btn--big">Pay <?php echo esc_html(nirog_wow_rupees($price)); ?> and join</button></form>
<?php nirog_wow_places_html(); nirog_privacy_line(); ?>
<?php else : ?>
<h2 class="nw-h3">This is no longer open.</h2><p class="nw-text">You can still join WoW by yourself.</p><a class="nw-btn" href="<?php echo esc_url(home_url('/wow/join/')); ?>">Join WoW</a>
<?php endif; ?>
</div></div></section>

<?php elseif ('refunded' === $status) : ?>
<section class="nw-sec nw-sec--soft"><div class="nw-wrap nw-stack" style="min-height: 380px; justify-content: center"><h1 class="nw-h1">Your place has ended.</h1><p class="nw-lead">The money has gone back to the way it was paid. It usually arrives within 7 to 14 working days.</p><p class="nw-text">Thank you for trying WoW. You are always welcome back.</p><a class="nw-btn" href="<?php echo esc_url(home_url('/education/')); ?>">Read our free articles</a></div></section>

<?php else :
  $owes = nirog_wow_member_owes($id);
  $lessons = nirog_wow_lessons_url();
  $batch = nirog_wow_get($id, 'batch');
  $group = nirog_wow_batch_group($batch);
  $end = nirog_wow_guarantee_end($id);
  $can_refund = nirog_wow_can_refund($id);
  $new = isset($_GET['welcome']);
  $is_lead = $circle && (int) nirog_wow_get($circle, 'lead') === $id;
  $gift = $circle && 'all' === nirog_wow_get($circle, 'pay');
  $accepts = $circle && nirog_wow_circle_accepts($circle); ?>
<section class="nw-sec nw-sec--soft" style="padding-top: clamp(36px, 4.5vw, 60px); padding-bottom: clamp(44px, 5vw, 64px)"><div class="nw-wrap nw-split">
<div class="nw-stack" style="gap: 22px">
<?php if ('refund_requested' === $status) : ?>
<h1 class="nw-h1 ph-h1" style="font-size: clamp(40px, 4.4vw, 54px)">We have your refund request.</h1>
<p class="nw-lead"><?php echo esc_html(nirog_wow_rupees((float) nirog_wow_get((int) nirog_wow_get($id, 'refund_by') ?: $id, 'refund_amount'))); ?> will go back to the way it was paid, usually within 7 to 14 working days. We will email you when it is sent.</p>
<form method="post"><?php $form('keep'); ?><button class="nw-btn nw-btn--ghost">I have changed my mind, keep my place</button></form>
<?php elseif ($owes) : ?>
<h1 class="nw-h1 ph-h1" style="font-size: clamp(40px, 4.4vw, 54px)">Your Circle is smaller than planned. You choose.</h1>
<p class="nw-lead">Your price was for <?php echo (int) nirog_wow_get($circle, 'size'); ?> people, and there are <?php echo (int) nirog_wow_circle_count($circle); ?> of you now. <?php echo 'paused' === $status ? 'Your lessons are resting until you choose.' : 'Please choose by ' . esc_html(nirog_wow_date(nirog_wow_get($circle, 'decide_by'))) . '.'; ?></p>
<?php elseif ($new && $circle && !$is_lead) : ?>
<h1 class="nw-h1 ph-h1" style="font-size: clamp(40px, 4.4vw, 54px)">You are in <?php $lead = (int) nirog_wow_get($circle, 'lead'); echo esc_html(nirog_wow_get($lead, 'name') ? nirog_wow_first_name($lead) : 'your friend'); ?>’s Circle.</h1>
<?php elseif ($new && $circle) : ?>
<h1 class="nw-h1 ph-h1" style="font-size: clamp(40px, 4.4vw, 54px)">Your Circle has begun. Now bring them in.</h1>
<?php elseif ($new) : ?>
<img src="<?php echo nb_img('wow-mark.svg'); ?>" width="1558" height="466" alt="WoW" style="width: 220px; height: auto"><h1 class="nw-h1">You are in. Welcome to WoW.</h1>
<?php else : ?>
<h1 class="nw-h1 ph-h1" style="font-size: clamp(40px, 4.4vw, 54px)"><?php echo esc_html(nirog_wow_get($id, 'name') ? 'Namaste, ' . nirog_wow_first_name($id) . '.' : 'Your WoW page'); ?></h1>
<?php endif; ?>
<?php if ('difference' === $done && !$owes) : ?><p class="nw-alert nw-alert--good" role="status">Thank you. Your place is settled.</p><?php endif; ?>
<?php if ('more' === $done) : ?><p class="nw-alert nw-alert--good" role="status">Your new places are ready. Share your link with your people.</p><?php endif; ?>
<?php if ('refund' === $done && 'refund_requested' !== $status && nirog_wow_waiting_seats($id)) : ?><p class="nw-alert nw-alert--good" role="status">We have your refund request for <?php echo esc_html(nirog_wow_rupees((float) nirog_wow_get($id, 'refund_amount'))); ?>. It will go back to the way it was paid, usually within 7 to 14 working days. Your own place stays open.</p><?php endif; ?>
<?php if ('keep' === $done) : ?><p class="nw-alert nw-alert--good" role="status">We are glad you are staying.</p><?php endif; ?>
<?php if ($new) : ?><p class="nw-lead"><?php echo $order ? 'Your payment is confirmed and you' : 'You'; ?> are enrolled in WoW. <?php echo esc_html(nirog_wow_begins($batch)); ?></p><p class="nw-text">We have sent an email with <?php echo $order ? 'your receipt and ' : ''; ?>the link to this page. Please keep it, as the link is only for you.</p><?php endif; ?>

<?php if ($owes && 'refund_requested' !== $status) : ?>
<div class="nw-list nw-full">
<div class="nw-row nw-soft-row"><h2 class="nw-h4">Invite someone else</h2><p class="nw-p">If the place fills, nobody pays anything more.</p><?php if ($accepts) : ?><p class="nw-p" style="padding-top: 12px"><a class="nw-btn" href="<?php echo nirog_wow_link(nirog_wow_share_url($circle)); ?>">Share on WhatsApp</a></p><?php endif; ?></div>
<div class="nw-row nw-soft-row"><h2 class="nw-h4">Pay the difference of <?php echo esc_html(nirog_wow_rupees($owes)); ?></h2><p class="nw-p">Carry on as you are. We will not ask again.</p><form method="post" data-once style="padding-top: 12px"><?php $form('difference'); ?><button class="nw-btn nw-btn--ghost">Pay <?php echo esc_html(nirog_wow_rupees($owes)); ?></button></form><?php nirog_privacy_line(); ?></div>
<?php if ($can_refund) : ?><div class="nw-row nw-soft-row"><h2 class="nw-h4">Take a full refund</h2><p class="nw-p">We will not ask why. <a href="#refund">Ask for my refund</a></p></div><?php endif; ?>
</div>
<?php endif; ?>

<?php if ('refund_requested' !== $status) : ?>
<div class="nw-list nw-full">
<p class="nw-row nw-row--ends nw-soft-row"><span>Your batch</span><strong class="nw-strong"><?php echo esc_html($batch); ?></strong></p>
<p class="nw-row nw-row--ends nw-soft-row"><span>First lesson</span><strong class="nw-strong" style="text-align: right"><?php echo esc_html(nirog_wow_begins_short($batch)); ?></strong></p>
<p class="nw-row nw-row--ends nw-soft-row"><span>Money-back guarantee</span><strong class="nw-strong" style="text-align: right"><?php echo $end ? (time() <= $end ? 'Until ' . esc_html(nirog_wow_date($end)) : 'Ended on ' . esc_html(nirog_wow_date($end))) : '7 days from the first lesson'; ?></strong></p>
<?php foreach (nirog_wow_member_orders($id) as $paid) : if (!$paid->get_meta('_nb_invoice_number')) { continue; } ?>
<p class="nw-row nw-row--ends nw-soft-row"><span>Paid <?php echo esc_html(nirog_wow_rupees($paid->get_total())); ?></span><a href="<?php echo esc_url(nirog_bhumi_order_invoice_pdf_url($paid->get_id())); ?>">Invoice <?php echo esc_html($paid->get_meta('_nb_invoice_number')); ?></a></p>
<?php endforeach; ?>
</div>
<?php if ('active' === $status && ($lessons || $group)) : ?><div class="nw-actions"><?php if ($lessons) : ?><a class="nw-btn" href="<?php echo esc_url($lessons); ?>">Open my lessons</a><?php endif; ?><?php if ($group) : ?><a class="nw-btn nw-btn--ghost" href="<?php echo esc_url($group); ?>">Join the WhatsApp group</a><?php endif; ?></div><?php endif; ?>
<?php endif; ?>
</div>

<div class="nw-card nw-stack">
<?php if ($circle) : $size = (int) nirog_wow_get($circle, 'size'); $members = nirog_wow_circle_members($circle); ?>
<h2 class="nw-h3">Your Circle</h2>
<div class="nw-list nw-full">
<?php $spare = 0; foreach ($members as $m) : $open_place = 'unclaimed' === nirog_wow_get($m, 'status'); $spare += $open_place ? 1 : 0; ?>
<p class="nw-row nw-row--ends"><?php echo $m === $id ? '<strong class="nw-strong">You</strong>' : '<span>' . esc_html(!nirog_wow_get($m, 'name') ? 'Place kept for a friend' : nirog_wow_first_name($m)) . '</span>'; ?><span class="<?php echo $open_place ? 'nw-muted' : ''; ?>"><?php echo $open_place ? 'Paid. Waiting for details' : ('refund_requested' === nirog_wow_get($m, 'status') ? 'Refund asked' : 'Joined'); ?></span></p>
<?php endforeach; if (!$gift) : for ($i = count($members); $i < $size; $i++) : ?>
<?php if ($i - count($members) >= 4) : ?><p class="nw-row nw-row--ends"><span>And <?php echo $size - $i; ?> more</span><span class="nw-muted">Waiting to join</span></p><?php break; endif; ?>
<p class="nw-row nw-row--ends"><span>Place <?php echo (int) $i + 1; ?></span><span class="nw-muted">Waiting to join</span></p>
<?php endfor; endif; ?>
</div>
<?php if ($back = nirog_wow_coming_back($id)) : ?><p class="nw-alert nw-alert--good">Your Circle has brought your price down. If all of you stay, we return <?php echo esc_html(nirog_wow_rupees($back)); ?> to you after the first week of lessons.</p><?php endif; ?>
<?php if ($accepts && 'refund_requested' !== $status) : ?>
<p class="nw-text nw-strong"><?php echo $gift ? 'Share this link so that the others can add their details. They pay nothing.' : 'Share the link with your Circle mates.'; ?></p>
<p class="nw-p nw-full" style="box-sizing: border-box; border: 1px solid #7d877b; padding: 12px 18px; border-radius: 2px; overflow-wrap: anywhere" data-copy-text><?php echo esc_html(nirog_wow_circle_url($circle)); ?></p>
<button type="button" class="nw-plain-button" data-copy>Copy the link</button>
<?php endif; ?>
<?php if ($can_pay_more = nirog_wow_more_places($id)) : ?>
<details class="nw-faq nw-full"><summary class="nw-faq__q">Pay for more places</summary><form method="post" class="nw-form" data-once style="padding-bottom: 20px"><?php $form('more'); ?>
<div><label for="c-more" class="nw-label">How many more?</label><select id="c-more" name="more" class="nw-input"><?php for ($n = 1; $n <= $can_pay_more; $n++) : ?><option value="<?php echo $n; ?>"><?php echo esc_html((1 === $n ? 'One more place' : $n . ' more places') . ', ' . nirog_wow_rupees(nirog_wow_more_price($circle, $n))); ?></option><?php endfor; ?></select></div>
<p class="nw-text">From three places the price is <?php echo esc_html(nirog_wow_rupees(nirog_wow_each((int) nirog_wow_get($circle, 'base'), 3))); ?> each, and from five it is <?php echo esc_html(nirog_wow_rupees(nirog_wow_each((int) nirog_wow_get($circle, 'base'), 5))); ?> each, for every place. What you have paid is already taken off.</p>
<button class="nw-btn nw-btn--ghost">Pay and add them</button><?php nirog_privacy_line(); ?></form></details>
<?php endif; ?>
<?php elseif ('active' === $status && nirog_wow_can_start_circle($id)) :
  $base = (int) nirog_wow_get($id, 'base'); $each3 = nirog_wow_each($base, 3); $each5 = nirog_wow_each($base, 5); ?>
<h2 class="nw-h3">Would you like company?</h2>
<p class="nw-text">Habits are easier to change as a group. Invite family or friends. From three people, everyone gets the reduced Circle price, and we return your difference after the first week.</p>
<form method="post" class="nw-form nw-full"><?php $form('start_circle'); ?>
<div><label for="c-people" class="nw-label">How many of you, counting yourself?</label><input id="c-people" name="people" type="number" inputmode="numeric" min="2" max="<?php echo (int) nirog_wow_setting('circle_max'); ?>" value="3" class="nw-input"></div>
<p class="nw-text">Your friends pay <?php echo esc_html(nirog_wow_rupees($each3)); ?> each when you are three or four, and <?php echo esc_html(nirog_wow_rupees($each5)); ?> each when you are five or more.</p>
<button class="nw-btn">Get my Circle link</button></form>
<?php else : ?>
<h2 class="nw-h3">Here is how a good first week looks</h2>
<div class="nw-list nw-full"><p class="nw-row">An hour in the morning for your practice</p><p class="nw-row">One short video in the evening</p><p class="nw-row">Ten quiet minutes with your journal</p></div>
<p class="nw-text">Missed a day? Begin again from today. Nobody is counting.</p>
<?php endif; ?>
</div>
</div></section>

<?php if ($circle && $accepts && 'active' === $status) :
  $told = get_transient('nirog_wow_told_' . $id);
  delete_transient('nirog_wow_told_' . $id);
  $invites = nirog_wow_invites($circle); ?>
<section class="nw-sec nw-sec--short" id="invite" style="border-bottom: 1px solid #d8d0c0"><div class="nw-wrap nw-split">
<div class="nw-stack"><h2 class="nw-h2">Want to invite more people?</h2><p class="nw-text">Write their name and email, and we will send them a kind invitation from you. We write once, and you can send one reminder. We do not use their email for anything else.</p><p class="nw-text">Prefer WhatsApp? <a href="<?php echo nirog_wow_link(nirog_wow_share_url($circle)); ?>">Share your link there</a>. Anyone in your Circle can invite others too.</p></div>
<div class="nw-stack">
<?php if ($told) : ?><p class="nw-alert<?php echo 'good' === $told[0] ? ' nw-alert--good' : ''; ?>" role="status"><?php echo esc_html($told[1]); ?></p><?php endif; ?>
<form method="post" class="nw-form nw-full" data-once><?php $form('invite'); ?>
<div class="nw-invites" data-invites><div class="nw-invite"><label><span class="nw-label">Their name</span><input name="iname[]" type="text" maxlength="60" required autocomplete="off" class="nw-input"></label><label><span class="nw-label">Their email</span><input name="iemail[]" type="email" required autocomplete="off" class="nw-input"></label></div></div>
<button type="button" class="nw-plain-button" data-invite-add hidden>Add another person</button>
<div class="nb-consent"><label><input type="checkbox" name="invite_permission" value="yes" required><span>I have their permission to give Nirog Bhumi their name and email for this invitation. See our <a target="_blank" rel="noopener" href="<?php echo esc_url(nirog_data_notice_url()); ?>">data protection notice</a>.</span></label></div>
<div><button class="nw-btn">Send the invitation</button></div></form>
<?php if ($invites) : ?><div class="nw-list nw-full">
<?php foreach ($invites as $key => $invite) : $mine = (int) $invite['by'] === $id; ?>
<div class="nw-row nw-row--ends"><span style="flex: 1"><?php echo esc_html($invite['name']); ?><?php if ($mine && $invite['email']) : ?><br><span class="nw-muted" style="overflow-wrap: anywhere"><?php echo esc_html($invite['email']); ?></span><?php endif; ?></span><span style="text-align: right"><?php echo esc_html(nirog_wow_invite_status($invite)); ?><?php if ($mine && nirog_wow_can_remind($invite)) : ?><form method="post" data-once><?php $form('remind'); ?><input type="hidden" name="i" value="<?php echo esc_attr($key); ?>"><button class="nw-plain-button" style="padding: 4px 0">Send one reminder</button></form><?php endif; ?></span></div>
<?php endforeach; ?></div><?php endif; ?>
</div></div></section>
<?php endif; ?>

<section class="nw-sec nw-sec--short" id="refund"><div class="nw-wrap nw-split">
<div class="nw-stack"><h2 class="nw-h2">Your <span style="white-space: nowrap">money-back</span> guarantee</h2><p class="nw-text"><?php
if ('refund_requested' === $status) { echo 'Your request is with our team. There is nothing more to do.'; }
elseif ($can_refund) { echo 'If WoW is not for you, we return ' . ($gift && !$is_lead ? 'the fee to the person who paid it' : 'your money') . '. You do not need to give a reason.'; }
else { echo 'Your first week is over, so the fee can no longer be returned. If something is not working for you, please tell us. We would like to put it right.'; } ?></p>
<a class="nw-link" href="<?php echo esc_url(nb_whatsapp_url(nirog_wow_get($id, 'name') ? 'Namaste. I am ' . nirog_wow_get($id, 'name') . ', and I have a question about WoW.' : 'Namaste. I have a question about WoW.')); ?>">Talk to us on WhatsApp</a></div>
<?php if ($can_refund && 'refund_requested' !== $status) : $seats = nirog_wow_refundable_seats($id); $payer = nirog_wow_payer($id); ?>
<details class="nw-faq"<?php echo 'refund' === $done ? ' open' : ''; ?>><summary class="nw-faq__q">Ask for a refund</summary>
<form method="post" class="nw-form" data-once style="padding-bottom: 24px"><?php $form('refund'); ?>
<?php if (count($seats) > 1) : ?>
<fieldset class="nw-fieldset"><legend style="padding: 0 0 8px">Which places would you like to give back?</legend>
<?php foreach ($seats as $seat) : ?><label class="nw-check" style="padding: 6px 0"><input type="checkbox" name="seats[]" value="<?php echo (int) $seat; ?>" class="nw-check__box" data-seat><span><?php echo esc_html($seat === $id ? 'My own place' : ('unclaimed' === nirog_wow_get($seat, 'status') ? 'A place nobody has used yet' : nirog_wow_first_name($seat) . '’s place')); ?></span></label><?php endforeach; ?>
<?php $steps = []; for ($n = 1; $n <= count($seats); $n++) { $steps[$n] = nirog_wow_rupees(nirog_wow_refund_adds($id, array_slice($seats, 0, $n))); } ?>
<p class="nw-text" style="padding-top: 8px" data-refund-steps="<?php echo esc_attr(wp_json_encode($steps)); ?>" aria-live="polite">You get back what you paid, less the Circle price of the places that stay. All of them together: <?php echo esc_html(end($steps)); ?>.</p></fieldset>
<?php else : ?>
<p class="nw-text"><?php echo $gift && !$is_lead ? 'Your place will close, and ' . esc_html(nirog_wow_first_name($payer)) . ' will get the money for it back.' : 'You will get back ' . esc_html(nirog_wow_rupees(nirog_wow_refund_adds($id, $seats))) . (nirog_wow_waiting_seats($id) ? ' more, so that all your money is returned.' : ', which is what you paid.'); ?></p>
<?php endif; ?>
<div><label for="r-why" class="nw-label">Is there anything we could do better? You can leave this empty.</label><textarea id="r-why" name="reason" rows="3" class="nw-input"></textarea></div>
<div><button class="nw-btn nw-btn--ghost">Ask for my refund</button></div>
</form></details>
<?php endif; ?>
</div></section>
<?php endif; ?>
</main>
<?php get_footer(); ?>
