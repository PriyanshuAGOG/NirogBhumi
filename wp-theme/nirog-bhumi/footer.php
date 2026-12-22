<footer class="nb-footer">
  <div class="footer-mark">
    <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/nirog-bhumi-logo.png'); ?>" alt="<?php bloginfo('name'); ?>" width="300" height="69" loading="lazy" decoding="async">
  </div>
  <div class="footer-links">
    <div><h3>Care</h3><?php if (nirog_bhumi_programmes_visible()) : ?><a href="<?php echo esc_url(home_url('/6-month-healing/')); ?>">6 Months Diabetes Reversal Program</a><a href="<?php echo esc_url(home_url('/yoga-programme/')); ?>">Yoga for Diabetes</a><?php endif; ?><a href="<?php echo esc_url(home_url('/consultation/')); ?>">Consultation</a><?php if (function_exists('nirog_bhumi_store_catalogue_is_visible') && nirog_bhumi_store_catalogue_is_visible()) : ?><a href="<?php echo esc_url(home_url('/store/')); ?>">Store</a><?php endif; ?></div>
    <div><h3>Nirog Bhumi</h3><a href="<?php echo esc_url(home_url('/about/')); ?>">About</a><a href="<?php echo esc_url(home_url('/founder-story/')); ?>">Founder's Story</a><a href="<?php echo esc_url(home_url('/reverse-diabetes-naturally/')); ?>">Reverse Diabetes Naturally</a><a href="<?php echo esc_url(home_url('/natural-wellness/')); ?>">Natural Wellness</a><a href="<?php echo esc_url(home_url('/education/')); ?>">Education</a><a href="<?php echo esc_url(home_url('/careers/')); ?>">Careers</a></div>
    <div><h3>Support</h3><a href="<?php echo esc_url(home_url('/faqs/')); ?>">FAQs</a><a href="<?php echo esc_url(home_url('/terms-and-conditions/')); ?>">Terms &amp; Conditions</a><a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">Privacy Policy</a><a href="<?php echo esc_url(home_url('/cancellation-refund-policy/')); ?>">Cancellation &amp; Refund</a><a href="<?php echo esc_url(home_url('/return-policy/')); ?>">Return Policy</a><a href="<?php echo esc_url(home_url('/medical-disclaimer/')); ?>">Medical Disclaimer</a><a href="<?php echo esc_url(home_url('/policies/')); ?>">All Policies</a></div>
  </div>
  <p class="fine">Wellness education only. Nirog Bhumi does not replace medical advice, diagnosis or treatment. Speak with your doctor before changing medication, diet or activity.</p>
</footer>
</div>
<?php if (is_front_page() || is_page(['reverse-diabetes-naturally', 'natural-wellness', 'faqs', 'education', 'about', 'founder-story'])) : ?>
<div class="nbx-sticky" data-nbx-sticky><a class="pill primary" href="<?php echo esc_url(is_front_page() ? '#consultation-form' : home_url('/consultation/')); ?>">Book consultation &middot; &#8377;590</a></div>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>