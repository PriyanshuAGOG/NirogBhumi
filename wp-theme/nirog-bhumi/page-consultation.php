<?php
/** Consultation. The form posts to the same consultation system as before. */
// The consultation system sends people back here with one of these when something is missing.
$notice = '';
if (!empty($_GET['consultation_error'])) {
  $notice = 'Please fill in every detail and tick both boxes, so that we can book your session.';
} elseif ('form-required' === ($_GET['consultation_step'] ?? '')) {
  $notice = 'Please fill in this short form first. Payment comes next.';
} elseif ('payment-required' === ($_GET['consultation_step'] ?? '')) {
  $notice = 'Please finish your payment first. You can then choose your time.';
}
get_header(); ?>
<main class="nw nw-p-cons">
<section class="nw-sec nw-sec--soft" style="padding-top: clamp(36px, 4.5vw, 60px)">
<div class="nw-wrap nw-split">
<div class="nw-stack ph-photo-first" style="gap: 24px">
<h1 class="nw-h1 ph-h1" style="font-size: clamp(42px, 4.8vw, 62px)">If You Have Diabetes or Prediabetes, Talk to Gautam.</h1>
<p class="nw-lead">A 30-minute session, one on one and online. Leave with practical steps you can start the same day.</p>
<p class="nw-p"><strong class="nw-strong" style="font-size: 34px; line-height: 40px">₹590</strong> for 30 minutes<br><span class="nw-muted">GST included</span></p>
<img src="<?php echo nb_img('gautam-garden.jpg'); ?>" width="1280" height="1280" alt="Gautam Khandelwal, who takes the consultations" class="ph-hero__photo" style="display: block; width: 100%; aspect-ratio: 16 / 11; object-fit: cover; object-position: 50% 45%; border-radius: 2px" fetchpriority="high" decoding="async">
</div>
<div id="consultation-form" data-bar-hide class="ph-card" style="background: #f8f6ef; padding: clamp(24px, 3.4vw, 44px); border-radius: 2px">
<form class="nw-form" data-step-form data-wp-form="true" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
<input type="hidden" name="action" value="nirog_consultation_submit"><input type="hidden" name="nb_form_stage" value="contact"><input type="hidden" name="consultation_entry_id" value=""><?php wp_nonce_field('nirog_consultation_submit', 'nirog_consultation_nonce'); ?>
<div><h2 class="nw-h3 nw-h3--big">Book your session</h2><p class="nw-p">Pay first, then choose your time.</p></div>
<?php if ($notice) : ?><p class="nw-alert" role="alert"><?php echo esc_html($notice); ?></p><?php endif; ?>
<div class="nw-form" data-step-panel>
<div><label for="n" class="nw-label">Your name</label><input id="n" name="name" type="text" autocomplete="name" required class="nw-input"></div>
<div><label for="e" class="nw-label">Email</label><input id="e" name="email" type="email" autocomplete="email" required class="nw-input"></div>
<div class="nw-phone"><div><label for="cc" class="nw-label">Code</label><input id="cc" name="country_code" type="text" inputmode="tel" autocomplete="tel-country-code" value="+91" pattern="\+?[0-9]{1,4}" required class="nw-input"></div><div><label for="ph" class="nw-label">WhatsApp number</label><input id="ph" name="phone" type="text" inputmode="tel" autocomplete="tel-national" pattern="[0-9 \(\)\-]{6,20}" required class="nw-input"></div></div>
<p class="nw-note">Booking from outside India? Change +91 to your country code.</p>
<label class="nw-check" style="font-size: 15px; line-height: 23px"><input type="checkbox" name="consultation_disclaimer" required class="nw-check__box" style="margin-top: 2px"><span>I understand that this consultation is for education and lifestyle guidance only. It is not emergency care, diagnosis, a prescription or a replacement for my doctor. I will not start, stop or change any medicine because of this session without my doctor’s consent.</span></label>
<label class="nw-check" style="font-size: 15px; line-height: 23px"><input type="checkbox" name="contact_data_consent" required class="nw-check__box" style="margin-top: 2px"><span>I agree that Nirog Bhumi may use my name, email and phone number to schedule this session, take payment and contact me about it, as set out in the <a target="_blank" rel="noopener" href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">Privacy Policy</a> and <a target="_blank" rel="noopener" href="<?php echo esc_url(nirog_data_notice_url()); ?>">data protection notice</a>.</span></label>
</div>
<button type="submit" class="nw-btn nw-btn--big">Continue to payment, ₹590</button>
<p class="nw-small" data-form-status role="status"></p>
<p class="nw-small">You can cancel or reschedule up to 24 hours before your session.</p>
</form>
<?php if (!empty($_GET['edit_consultation']) && !empty($_GET['entry'])) : ?><script>
document.addEventListener('DOMContentLoaded',function(){
  var form=document.querySelector('[data-step-form]');
  if(!form)return;
  var url=<?php echo wp_json_encode(add_query_arg(['action'=>'nirog_consultation_edit_data','entry'=>absint(wp_unslash($_GET['entry']))],admin_url('admin-ajax.php'))); ?>;
  fetch(url,{credentials:'same-origin',cache:'no-store'}).then(function(response){return response.json();}).then(function(result){
    if(!result.success)throw new Error(result.data&&result.data.message?result.data.message:'Unable to load the saved response.');
    Object.keys(result.data).forEach(function(name){
      var field=form.elements.namedItem(name);if(!field)return;
      if(field.type==='checkbox')field.checked=result.data[name]==='yes';else field.value=result.data[name]||'';
    });
    var status=form.querySelector('[data-form-status]');if(status)status.textContent='Your saved response is ready to edit. Submit again to update it.';
  }).catch(function(error){var status=form.querySelector('[data-form-status]');if(status)status.textContent=error.message;});
});
</script><?php endif; ?>
</div>
</div>
</section>
<section class="nw-sec">
<div class="nw-wrap nw-split">
<div class="nw-stack"><h2 class="nw-h2">Is a consultation right for you?</h2></div>
<div class="nw-list ph-says" style="font-family: 'Tiro Devanagari Hindi', Georgia, serif; font-size: 25px; line-height: 36px">
<p class="nw-row">You have type 2 diabetes or prediabetes.</p><p class="nw-row">You want to know how to put diabetes into remission, naturally.</p><p class="nw-row">You want to know about the lifestyle changes that can help.</p>
<p class="nw-row">Your reports are worrying you, and you want to talk to someone who understands the condition.</p>
<p class="nw-row">You are unsure where to begin.</p>
</div>
</div>
</section>
<section class="nw-sec nw-sec--soft">
<div class="nw-wrap nw-split">
<h2 class="nw-h2">What happens in your thirty minutes</h2>
<div style="border-top: 1px solid #304535">
<div style="padding: 20px 0; border-bottom: 1px solid #d8d0c0"><h3 class="nw-h4">We listen</h3><p class="nw-p">Your health history, daily routine, movement, food, sleep, stress.</p></div><div style="padding: 20px 0; border-bottom: 1px solid #d8d0c0"><h3 class="nw-h4">We look at your reports</h3><p class="nw-p">We go through them with you and explain what they show, in plain words.</p></div><div style="padding: 20px 0; border-bottom: 1px solid #d8d0c0"><h3 class="nw-h4">We agree on first steps</h3><p class="nw-p">A few practical changes you can begin the same day.</p></div>
<a href="#consultation-form" class="nw-btn" style="margin-top: 28px">Book for ₹590</a>
</div>
</div>
</section>
<section class="nw-sec">
<div class="nw-wrap nw-split">
<div class="nw-stack"><h2 class="nw-h2">Keep these ready</h2><p class="nw-text">You do not need every item. Bring what you have.</p></div>
<div class="nw-list">
<p class="nw-row">Recent HbA1c and blood sugar readings, and other reports</p>
<p class="nw-row">A list of your current medicines</p>
<p class="nw-row">Changes in your weight and blood pressure over the past few years</p>
<p class="nw-row">Your lifestyle - how you move and usual sleep and work times</p><p class="nw-row">Your diet - what you eat, how you eat, meal timings</p>
</div>
</div>
<div class="nw-wrap" style="margin-top: 48px"><p class="nw-p" style="background: #eee8dc; padding: 22px 26px; border-radius: 2px"><strong class="nw-strong">This is not emergency care.</strong> For chest pain, fainting, confusion, or very high or low blood sugar, go to a hospital at once.</p></div>
</section>
<section class="nw-sec nw-sec--short nw-sec--soft">
<div class="nw-wrap nw-split nw-split--middle">
<h2 class="nw-h2">Your doctor comes first.</h2>
<div class="nw-stack" style="gap: 14px"><p class="nw-lead">Please do not change any medicine, dose or treatment without your doctor’s consent.</p><p class="nw-text">Your doctor carries the responsibility for your treatment. It would be unfair to them, and unsafe for you, to make changes they do not know about. Share what we discuss, and decide together.</p></div>
</div>
</section>
<section class="nw-sec">
<div class="nw-wrap nw-split nw-split--one">
<div class="nw-stack ph-split-head"><h2 class="nw-h2">Before you book</h2><a href="#consultation-form" class="nw-btn">Book a consultation, ₹590</a></div>
<div class="nw-list"><?php nirog_faqs_html(nirog_faq_top('consultation'), true); ?></div>
</div>
</section>
<div class="ph-only nw-sticky is-away" data-bar><div class="nw-sticky__in"><div class="nw-sticky__text"><strong class="ph-bar-price">₹590</strong>30 minutes with Gautam</div><a href="#consultation-form" class="nw-btn">Book</a></div></div>
</main>
<?php get_footer(); ?>
