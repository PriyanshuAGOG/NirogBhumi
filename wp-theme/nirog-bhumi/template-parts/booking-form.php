<?php
/**
 * The three-field consultation booking form, shared by the homepage and the
 * consultation page. Field names match nirog_bhumi_handle_consultation_form().
 */
defined('ABSPATH') || exit;
?>
<div class="nbx-book-card" id="consultation-form">
  <div class="nbx-book-head">
    <h2>Book your 30-minute session</h2>
    <p><strong>&#8377;590</strong> <span>(&#8377;500 + 18% GST)</span></p>
  </div>
  <form class="nbx-form" data-step-form data-wp-form="true" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="nirog_consultation_submit">
    <input type="hidden" name="nb_form_stage" value="contact">
    <input type="hidden" name="consultation_entry_id" value="">
    <?php wp_nonce_field('nirog_consultation_submit', 'nirog_consultation_nonce'); ?>
    <fieldset data-step-panel>
      <legend class="screen-reader-text">Your details</legend>
      <label>Full name<input required name="name" autocomplete="name"></label>
      <label>Email<input required type="email" name="email" autocomplete="email"></label>
      <div class="nbx-phone">
        <label>Code<input required name="country_code" value="+91" inputmode="tel" autocomplete="tel-country-code" pattern="\+?[0-9]{1,4}" aria-label="Country calling code"></label>
        <label>Phone / WhatsApp<input required name="phone" inputmode="tel" autocomplete="tel-national" pattern="[0-9 ()-]{6,20}"></label>
      </div>
      <label class="nbx-check"><input required type="checkbox" name="consultation_disclaimer"><span><strong>Consultation disclaimer:</strong> I understand that this 30-minute consultation is for educational and lifestyle guidance only. It is not emergency care, diagnosis, prescription, or a substitute for consultation with my treating physician. I will not start, stop, or change any medication based on this session without discussing it with my doctor.</span></label>
      <label class="nbx-check"><input required type="checkbox" name="contact_data_consent"><span>I consent to Nirog Bhumi collecting and processing my name, email and phone number to schedule this consultation, process payment, and contact me about it, as per the <a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">Privacy Policy</a>.</span></label>
    </fieldset>
    <button class="pill primary nbx-wide" type="submit">Continue to payment &rarr;</button>
    <p class="nbx-form-note">Next: pay securely, then pick your time.</p>
    <p data-form-status aria-live="polite"></p>
  </form>
</div>
