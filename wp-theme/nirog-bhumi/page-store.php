<?php
/**
 * Store landing page.
 *
 * Reads the live WooCommerce catalogue and honours the store status set in
 * WooCommerce > Nirog Bhumi Store, so the same page carries the site from
 * pre-launch through to a working shop. Only physical goods are sold here -
 * consultations and programmes are promoted with a plain signpost card
 * between shelves, never as catalogue products.
 */

get_header();

$woo_ready = function_exists('nirog_bhumi_woocommerce_active') && nirog_bhumi_woocommerce_active();
$show_catalogue = $woo_ready && nirog_bhumi_store_catalogue_is_visible();
$selling = $woo_ready && nirog_bhumi_store_selling_is_open();
?>
<main>
<?php if (!$show_catalogue) : ?>

  <section class="store-coming-soon">
    <div>
      <p class="eyebrow"><?php esc_html_e('Store', 'nirog-bhumi'); ?></p>
      <h1><?php esc_html_e('Coming soon.', 'nirog-bhumi'); ?></h1>
      <p class="store-coming-soon-note"><?php esc_html_e('The cure kit, food staples and practice tools we use in our programmes are being prepared for sale. Until then, a consultation is the place to start.', 'nirog-bhumi'); ?></p>
      <div class="hero-buttons">
        <a class="pill primary" href="<?php echo esc_url(home_url('/consultation/')); ?>"><?php esc_html_e('Book Consultation', 'nirog-bhumi'); ?></a>
        <?php if (nirog_bhumi_programmes_visible()) : ?><a class="pill ghost" href="<?php echo esc_url(home_url('/programmes/')); ?>"><?php esc_html_e('See Programs', 'nirog-bhumi'); ?></a><?php endif; ?>
      </div>
    </div>
  </section>

<?php else : ?>

<section class="store-page-minimal">

  <?php if (!$selling) : ?>
    <p class="store-status-banner">
      <?php echo 'preview' === nirog_bhumi_store_status()
        ? esc_html__('The store is in preview. Everything can be browsed, but ordering is not open yet.', 'nirog-bhumi')
        : esc_html__('Store preview, visible to shop managers only. Visitors still see the Coming soon page.', 'nirog-bhumi'); ?>
    </p>
  <?php endif; ?>

  <?php
  $nb_all_products = wc_get_products([
    'status' => 'publish',
    'limit' => -1,
    'orderby' => 'menu_order',
    'order' => 'ASC',
    'visibility' => 'visible',
  ]);
  ?>

  <header class="nbx-store-head">
    <h1>Tools for your daily practice</h1>
    <p>Naturopathy and acupressure essentials, dispatched from Jaipur.</p>
  </header>

  <?php get_template_part('template-parts/store-category-tiles'); ?>

  <?php if ($nb_all_products) : ?>
    <section class="store-shelf nbx-store-shelf">
      <div class="store-shelf-grid products" data-nbx-products>
        <?php
        foreach ($nb_all_products as $nb_product) {
          $post_object = get_post($nb_product->get_id());
          if (!$post_object) {
            continue;
          }
          setup_postdata($GLOBALS['post'] = $post_object); // phpcs:ignore
          // setup_postdata() does not set the WooCommerce product global.
          wc_setup_product_data($post_object);
          wc_get_template_part('content', 'product');
        }
        wp_reset_postdata();
        ?>
      </div>
    </section>
  <?php endif; ?>

  <?php
  if (function_exists('nirog_bhumi_render_store_promo_card')) {
    nirog_bhumi_render_store_promo_card('consultation', 'left');
  }
  ?>

  <section class="store-legal-note">
    <p><?php esc_html_e('Nirog Bhumi products support daily wellness routines. They do not diagnose, treat or cure any condition, and they do not replace medical advice, diagnosis or prescribed medication. Speak with your doctor before changing medication, diet or activity.', 'nirog-bhumi'); ?></p>
  </section>

</section>

<?php endif; ?>
</main>
<?php
get_footer();
