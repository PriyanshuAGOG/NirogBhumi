<?php
/**
 * "Shop by category" icon tiles for the store landing page: bordered
 * squares with a plain line icon and a label, not photography - matching
 * the clean "shop by concern" pattern used across Ayurvedic D2C stores.
 */

defined('ABSPATH') || exit;

$nb_shelf_terms = get_terms([
  'taxonomy' => 'product_cat',
  'hide_empty' => true,
  'exclude' => [(int) get_option('default_product_cat')],
  'orderby' => 'menu_order',
  'order' => 'ASC',
]);

if (is_wp_error($nb_shelf_terms) || !$nb_shelf_terms) {
  return;
}
?>
<?php $nb_icons = ['cure-kit-essentials' => ['pot', 'water'], 'acupressure' => ['acupressure', 'fire']]; ?>
<nav class="nbx-cats" aria-label="<?php esc_attr_e('Shop by category', 'nirog-bhumi'); ?>">
  <a class="nbx-cat tone-earth" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" data-nbx-filter="all" aria-current="true">
    <i><?php echo nirog_bhumi_icon('grid'); ?></i><span><?php esc_html_e('Everything', 'nirog-bhumi'); ?></span>
  </a>
  <?php foreach ($nb_shelf_terms as $nb_term) :
    [$nb_icon, $nb_tone] = $nb_icons[$nb_term->slug] ?? ['leaf', 'earth'];
    ?>
    <a class="nbx-cat tone-<?php echo esc_attr($nb_tone); ?>" href="<?php echo esc_url(get_term_link($nb_term)); ?>" data-nbx-filter="<?php echo esc_attr($nb_term->slug); ?>">
      <i><?php echo nirog_bhumi_icon($nb_icon); ?></i><span><?php echo esc_html($nb_term->name); ?> <small><?php echo (int) $nb_term->count; ?></small></span>
    </a>
  <?php endforeach; ?>
</nav>
