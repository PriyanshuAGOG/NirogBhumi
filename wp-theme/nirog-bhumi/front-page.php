<?php
/**
 * Homepage: promise, evidence, the method as a visual, first step, founder,
 * store, questions and the booking form on the same page.
 */
get_header();
$uri = get_template_directory_uri();
$causes = nirog_bhumi_root_causes();
?>
<main class="nbx">

<section class="nbx-hero">
  <div class="nbx-wrap nbx-hero-grid">
    <div class="nbx-hero-copy">
      <p class="eyebrow">Naturopathy-led diabetes care &middot; Jaipur &amp; online</p>
      <h1>Reverse Diabetes, <em>Naturally</em></h1>
      <p class="nbx-lead">A nature-based plan that works on what drives Type 2 diabetes &mdash; food, movement, sleep and stress &mdash; alongside your doctor.</p>
      <div class="nbx-actions">
        <a class="pill primary" href="#consultation-form">Book consultation &middot; &#8377;590</a>
        <a class="pill ghost" href="#method">See how it works</a>
      </div>
      <ul class="nbx-trust">
        <li><?php echo nirog_bhumi_icon('leaf'); ?>26+ years of personal practice &amp; study</li>
        <li><?php echo nirog_bhumi_icon('clock'); ?>30-minute one-to-one session</li>
        <li><?php echo nirog_bhumi_icon('shield'); ?>Works alongside your doctor</li>
      </ul>
    </div>
    <figure class="nbx-hero-figure">
      <img src="<?php echo esc_url($uri . '/assets/img/yoga-meditation-cutout.webp'); ?>" alt="Gautam Khandelwal, founder of Nirog Bhumi, seated in meditation" width="542" height="589" fetchpriority="high">
    </figure>
  </div>
</section>

<section class="nbx-section nbx-evidence" aria-labelledby="evidence-title">
  <div class="nbx-wrap">
    <h2 id="evidence-title">Type 2 diabetes is not always a one-way road.</h2>
    <div class="nbx-stats">
      <div><strong>46%</strong><p>of people in a UK weight-management trial were in remission after 1 year, against 4% with usual care.<sup>1</sup></p></div>
      <div><strong>36%</strong><p>were still in remission after 2 years, against 3% with usual care.<sup>2</sup></p></div>
      <div><strong>&lt;6.5%</strong><p>HbA1c, at least 3 months after stopping sugar-lowering medicine, is how remission is defined.<sup>3</sup></p></div>
    </div>
    <p class="nbx-sources">These figures come from the DiRECT trial, which used a medically supervised low-calorie diet in people diagnosed within 6 years and not on insulin. It did not study Nirog Bhumi, and results vary. Sources:
      <a href="https://doi.org/10.1016/S0140-6736(17)33102-1" rel="noopener" target="_blank">1. Lean et al., Lancet 2018</a> &middot;
      <a href="https://doi.org/10.1016/S2213-8587(19)30068-3" rel="noopener" target="_blank">2. Lean et al., Lancet Diabetes Endocrinol 2019</a> &middot;
      <a href="https://doi.org/10.2337/dci21-0034" rel="noopener" target="_blank">3. Riddle et al., Diabetes Care 2021</a>
    </p>
  </div>
</section>

<section class="nbx-section" id="method" aria-labelledby="method-title">
  <div class="nbx-wrap">
    <p class="eyebrow">How we work</p>
    <h2 id="method-title">High sugar has roots. We work on them.</h2>
    <p class="nbx-sub">Tap the one that sounds like you.</p>
    <div class="nbx-method" data-nbx-tabs>
      <div class="nbx-tabs" role="tablist" aria-label="Drivers of high blood sugar">
        <?php $first = true; foreach ($causes as $key => $cause) : ?>
          <button type="button" class="nbx-tab tone-<?php echo esc_attr($cause['tone']); ?>" role="tab" id="tab-<?php echo esc_attr($key); ?>" aria-controls="panel-<?php echo esc_attr($key); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>"><?php echo nirog_bhumi_icon($cause['icon']); ?><span><?php echo esc_html($cause['title']); ?></span></button>
        <?php $first = false; endforeach; ?>
      </div>
      <?php foreach ($causes as $key => $cause) : ?>
        <div class="nbx-panel tone-<?php echo esc_attr($cause['tone']); ?>" role="tabpanel" id="panel-<?php echo esc_attr($key); ?>" aria-labelledby="tab-<?php echo esc_attr($key); ?>">
          <div class="nbx-step"><span>What happens</span><h3><?php echo esc_html($cause['title']); ?></h3><p><?php echo esc_html($cause['happens']); ?></p></div>
          <div class="nbx-step"><span>What we do</span><ul><?php foreach ($cause['do'] as $icon => $label) : ?><li><i><?php echo nirog_bhumi_icon($icon); ?></i><?php echo esc_html($label); ?></li><?php endforeach; ?></ul></div>
          <div class="nbx-step nbx-aim"><span>What we work toward</span><p><?php echo esc_html($cause['aim']); ?></p></div>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="nbx-note">Naturopathy routines, Ayurveda-informed guidance and acupressure are supporting practices. Research on their direct effect on blood sugar is still limited. Progress is checked with HbA1c, sugar readings, waist, weight and sleep.</p>
    <p class="nbx-center"><a class="nbx-link" href="<?php echo esc_url(home_url('/reverse-diabetes-naturally/')); ?>">Read the full guide to reversing diabetes naturally &rarr;</a></p>
  </div>
</section>

<section class="nbx-section nbx-alt" aria-labelledby="steps-title">
  <div class="nbx-wrap">
    <h2 id="steps-title">Your first step takes about a minute.</h2>
    <ol class="nbx-journey">
      <li><b>1</b><h3>Book</h3><p>Name, email, phone and a secure payment.</p></li>
      <li><b>2</b><h3>Pick your time</h3><p>Choose a slot and share your reports and routine.</p></li>
      <li><b>3</b><h3>Meet for 30 minutes</h3><p>Leave with clear actions suited to your life.</p></li>
    </ol>
  </div>
</section>

<section class="nbx-section" aria-labelledby="founder-title">
  <div class="nbx-wrap nbx-founder">
    <img src="<?php echo esc_url($uri . '/assets/img/founder-gautam.jpg'); ?>" alt="Gautam Khandelwal, naturopathy practitioner in Jaipur" loading="lazy">
    <div>
      <p class="eyebrow">Who you will meet</p>
      <h2 id="founder-title">Gautam Khandelwal</h2>
      <p>Founder of Nirog Bhumi, with over 26 years of personal practice, study and lived experience in naturopathy and natural healing.</p>
      <a class="nbx-link" href="<?php echo esc_url(home_url('/founder-story/')); ?>">Read the founder's story &rarr;</a>
    </div>
  </div>
</section>

<?php get_template_part('template-parts/store-promo-strip'); ?>

<section class="nbx-section nbx-alt nbx-close" id="book">
  <div class="nbx-wrap nbx-close-grid">
    <div>
      <h2>Questions, answered.</h2>
      <?php nirog_bhumi_render_faqs(nirog_bhumi_quick_faqs()); ?>
    </div>
    <?php get_template_part('template-parts/booking-form'); ?>
  </div>
</section>

</main>
<?php get_footer(); ?>
