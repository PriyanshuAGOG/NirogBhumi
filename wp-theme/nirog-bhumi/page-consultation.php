<?php
/**
 * Consultation booking: the form is visible without scrolling.
 */
get_header();
$step = isset($_GET['consultation_step']) ? sanitize_key(wp_unslash($_GET['consultation_step'])) : '';
$notices = [
  'form-required' => 'Please fill in this short form first.',
  'payment-required' => 'Please complete payment to choose your time.',
];
?>
<main class="nbx">
<section class="nbx-consult">
  <div class="nbx-wrap nbx-consult-grid">
    <div class="nbx-consult-intro">
      <?php if (isset($notices[$step])) : ?><p class="nbx-notice"><?php echo esc_html($notices[$step]); ?></p><?php endif; ?>
      <p class="eyebrow">Founder-led &middot; Online</p>
      <h1>Diabetes consultation with Gautam Khandelwal</h1>
      <p class="nbx-lead">30 minutes on your history, routine and reports, so you know what to do next.</p>
    </div>
    <?php get_template_part('template-parts/booking-form'); ?>
    <div class="nbx-consult-more">
      <ul class="nbx-ticks">
        <li>Understand what may be driving your sugar</li>
        <li>Get simple actions for food, sleep, movement and stress</li>
        <li>Know which next step suits you, with no obligation</li>
      </ul>
      <div class="nbx-mini-founder">
        <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/founder-gautam.jpg'); ?>" alt="Gautam Khandelwal" width="72" height="72">
        <p><strong>Gautam Khandelwal</strong><br>Founder. Over 26 years of personal practice and study in naturopathy.</p>
      </div>
    </div>
  </div>
</section>
<section class="nbx-section nbx-alt">
  <div class="nbx-wrap nbx-narrow">
    <h2>Before you book</h2>
    <?php nirog_bhumi_render_faqs(nirog_bhumi_quick_faqs()); ?>
  </div>
</section>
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
</main>
<?php get_footer(); ?>
