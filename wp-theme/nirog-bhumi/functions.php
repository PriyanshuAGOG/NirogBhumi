<?php
require_once get_template_directory() . '/inc/invoice-pdf.php';
require_once get_template_directory() . '/inc/data-admin.php';
require_once get_template_directory() . '/inc/takeaway-email.php';
require_once get_template_directory() . '/inc/cal-integration.php';
require_once get_template_directory() . '/inc/dashboard.php';
require_once get_template_directory() . '/inc/email-templates.php';
require_once get_template_directory() . '/inc/store-settings.php';
require_once get_template_directory() . '/inc/store-catalogue.php';
require_once get_template_directory() . '/inc/store-seeder.php';
require_once get_template_directory() . '/inc/store.php';
require_once get_template_directory() . '/inc/education-seeder.php';
require_once get_template_directory() . '/inc/site.php';
require_once get_template_directory() . '/inc/faqs.php';
foreach (['setup', 'people', 'batches', 'invites', 'courses', 'joining', 'refunds', 'messages', 'reminders', 'view', 'admin'] as $nirog_wow_part) {
  require_once get_template_directory() . '/inc/wow/' . $nirog_wow_part . '.php';
}
unset($nirog_wow_part);

function nirog_bhumi_setup() {
  add_theme_support('title-tag');
  add_theme_support('post-thumbnails');
  add_theme_support('woocommerce');
  add_theme_support('wc-product-gallery-zoom');
  add_theme_support('wc-product-gallery-lightbox');
  add_theme_support('wc-product-gallery-slider');
  register_nav_menus(['primary' => __('Primary Menu', 'nirog-bhumi')]);
}
add_action('after_setup_theme', 'nirog_bhumi_setup');

function nirog_bhumi_assets() {
  wp_enqueue_style('nirog-bhumi-style', get_template_directory_uri() . '/assets/css/styles.css', [], '0.1.0');
  wp_enqueue_style('nirog-bhumi-overrides', get_template_directory_uri() . '/assets/css/overrides.css', ['nirog-bhumi-style'], '0.1.9');
  wp_enqueue_script('nirog-bhumi-main', get_template_directory_uri() . '/assets/js/main.js', [], '0.1.1', true);
}
add_action('wp_enqueue_scripts', 'nirog_bhumi_assets');

function nirog_bhumi_settings_defaults() {
  return [
    'consultation_product_id' => 0,
    'consultation_calendar_url' => home_url('/consultation-calendar/'),
    'consultation_clear_cart' => 'yes',
    'invoice_legal_name' => 'Nirog Bhumi Pvt. Ltd.',
    'invoice_address' => '18, Keshev Vihar, Gopalpura Bypass, Durgapura, Jaipur - 302018, Rajasthan',
    'invoice_gstin' => '08AALCN5409N1ZW',
    'invoice_cin' => 'U86900RJ2026PTC113272',
    'invoice_state' => 'Rajasthan',
    'invoice_state_code' => '08',
    'invoice_sac' => '999319',
    'invoice_gst_rate' => '18',
    'invoice_email' => 'info@nirogbhumi.com',
    'invoice_phone' => '+91 7357542882',
    'takeaway_booklet_url' => '',
    'takeaway_feedback_url' => home_url('/consultation-feedback/'),
    'consultation_duration_minutes' => 30,
    'takeaway_email_delay_minutes' => 10,
    'cal_webhook_secret' => '',
    'cal_autosend' => 'yes',
    'calcom_event_slug' => '',
    'calcom_webhook_secret' => '',
  ];
}

/**
 * The invoice_email setting was saved on the live site as
 * gk@nirogbhumi.com, before info@nirogbhumi.com became the address printed
 * on tax invoices. Changing the default above does nothing for a value
 * already saved in the database, so correct it once, in place, the same
 * versioned-option-guard pattern used elsewhere in this file. Never touches
 * the setting if an admin has since pointed it at some other address.
 */
function nirog_bhumi_fix_invoice_email_address() {
  if (get_option('nirog_bhumi_invoice_email_fix_v1') === '1') {
    return;
  }
  $settings = get_option('nirog_bhumi_settings', []);
  if (is_array($settings) && isset($settings['invoice_email']) && 'gk@nirogbhumi.com' === $settings['invoice_email']) {
    $settings['invoice_email'] = 'info@nirogbhumi.com';
    update_option('nirog_bhumi_settings', $settings);
  }
  update_option('nirog_bhumi_invoice_email_fix_v1', '1');
}
add_action('init', 'nirog_bhumi_fix_invoice_email_address', 20);

function nirog_bhumi_get_settings() {
  $saved = get_option('nirog_bhumi_settings', []);
  return wp_parse_args(is_array($saved) ? $saved : [], nirog_bhumi_settings_defaults());
}

/**
 * Pages temporarily hidden from the whole website. They are not linked in the
 * UI and are also unreachable by direct URL (visitors are redirected home).
 * Remove a slug from this list to bring a page back.
 */
function nirog_bhumi_hidden_pages() {
  return apply_filters('nirog_bhumi_hidden_pages', ['branding', 'shipping-delivery-policy']);
}

function nirog_bhumi_block_hidden_pages() {
  if (is_admin()) {
    return;
  }
  $hidden = nirog_bhumi_hidden_pages();
  $blocked = is_page($hidden);
  if ($blocked) {
    wp_safe_redirect(home_url('/'), 302);
    exit;
  }
}
add_action('template_redirect', 'nirog_bhumi_block_hidden_pages');

/**
 * Email addresses notified immediately whenever any website form is submitted.
 * Edit the list here (or via the filter) to change who receives lead alerts.
 */
function nirog_bhumi_lead_notification_recipients() {
  $recipients = ['priyanshu@nirogbhumi.com', 'gk@nirogbhumi.com'];
  $recipients = apply_filters('nirog_bhumi_lead_recipients', $recipients);
  return array_values(array_unique(array_filter(array_map('sanitize_email', (array) $recipients))));
}

function nirog_bhumi_sanitize_settings($input) {
  return [
    'consultation_product_id' => isset($input['consultation_product_id']) ? absint($input['consultation_product_id']) : 0,
    'consultation_calendar_url' => !empty($input['consultation_calendar_url']) ? esc_url_raw($input['consultation_calendar_url']) : home_url('/consultation-calendar/'),
    'consultation_clear_cart' => !empty($input['consultation_clear_cart']) ? 'yes' : 'no',
    'invoice_legal_name' => isset($input['invoice_legal_name']) ? sanitize_text_field($input['invoice_legal_name']) : 'Nirog Bhumi Pvt. Ltd.',
    'invoice_address' => isset($input['invoice_address']) ? sanitize_textarea_field($input['invoice_address']) : '',
    'invoice_gstin' => isset($input['invoice_gstin']) ? strtoupper(sanitize_text_field($input['invoice_gstin'])) : '',
    'invoice_cin' => isset($input['invoice_cin']) ? strtoupper(sanitize_text_field($input['invoice_cin'])) : '',
    'invoice_state' => isset($input['invoice_state']) ? sanitize_text_field($input['invoice_state']) : 'Rajasthan',
    'invoice_state_code' => isset($input['invoice_state_code']) ? str_pad(substr(preg_replace('/\D/', '', $input['invoice_state_code']), 0, 2), 2, '0', STR_PAD_LEFT) : '08',
    'invoice_sac' => isset($input['invoice_sac']) ? sanitize_text_field($input['invoice_sac']) : '999319',
    'invoice_gst_rate' => isset($input['invoice_gst_rate']) ? (string) max(0, min(100, (float) $input['invoice_gst_rate'])) : '18',
    'invoice_email' => isset($input['invoice_email']) ? sanitize_email($input['invoice_email']) : 'info@nirogbhumi.com',
    'invoice_phone' => isset($input['invoice_phone']) ? sanitize_text_field($input['invoice_phone']) : '+91 7357542882',
    'takeaway_booklet_url' => !empty($input['takeaway_booklet_url']) ? esc_url_raw($input['takeaway_booklet_url']) : '',
    'takeaway_feedback_url' => !empty($input['takeaway_feedback_url']) ? esc_url_raw($input['takeaway_feedback_url']) : home_url('/consultation-feedback/'),
    'consultation_duration_minutes' => isset($input['consultation_duration_minutes']) ? max(1, absint($input['consultation_duration_minutes'])) : 30,
    'takeaway_email_delay_minutes' => isset($input['takeaway_email_delay_minutes']) ? max(0, absint($input['takeaway_email_delay_minutes'])) : 10,
    'cal_webhook_secret' => isset($input['cal_webhook_secret']) ? sanitize_text_field($input['cal_webhook_secret']) : '',
    'cal_autosend' => !empty($input['cal_autosend']) ? 'yes' : 'no',
    'calcom_event_slug' => isset($input['calcom_event_slug']) ? trim(sanitize_text_field($input['calcom_event_slug']), " \t\n\r\0\x0B/") : '',
    'calcom_webhook_secret' => isset($input['calcom_webhook_secret']) ? trim(sanitize_text_field($input['calcom_webhook_secret'])) : '',
  ];
}

function nirog_bhumi_register_settings() {
  register_setting('nirog_bhumi_settings_group', 'nirog_bhumi_settings', 'nirog_bhumi_sanitize_settings');
}
add_action('admin_init', 'nirog_bhumi_register_settings');

function nirog_bhumi_admin_settings_page() {
  add_options_page(
    __('Nirog Bhumi Setup', 'nirog-bhumi'),
    __('Nirog Bhumi Setup', 'nirog-bhumi'),
    'manage_options',
    'nirog-bhumi-setup',
    'nirog_bhumi_render_settings_page'
  );
}
add_action('admin_menu', 'nirog_bhumi_admin_settings_page');

function nirog_bhumi_render_settings_page() {
  $settings = nirog_bhumi_get_settings();
  ?>
  <div class="wrap">
    <h1><?php esc_html_e('Nirog Bhumi Setup', 'nirog-bhumi'); ?></h1>
    <p><?php esc_html_e('Manage consultation operations and invoice identity details.', 'nirog-bhumi'); ?></p>
    <form method="post" action="options.php">
      <?php settings_fields('nirog_bhumi_settings_group'); ?>
      <table class="form-table" role="presentation">
        <tr>
          <th scope="row"><label for="nirog-consultation-product-id"><?php esc_html_e('Consultation product ID', 'nirog-bhumi'); ?></label></th>
          <td>
            <input id="nirog-consultation-product-id" name="nirog_bhumi_settings[consultation_product_id]" type="number" min="0" class="regular-text" value="<?php echo esc_attr($settings['consultation_product_id']); ?>">
            <p class="description"><?php esc_html_e('Enter the WooCommerce product ID for the Rs. 500 consultation product.', 'nirog-bhumi'); ?></p>
            <?php
            $cp_id = (int) $settings['consultation_product_id'];
            if ($cp_id) {
              $cp = function_exists('wc_get_product') ? wc_get_product($cp_id) : null;
              if (!$cp || !$cp->exists()) {
                echo '<p style="color:#b32d2e;font-weight:600">' . esc_html__('This product ID does not exist. Consultation payment is broken right now.', 'nirog-bhumi') . '</p>';
              } elseif ('publish' !== $cp->get_status()) {
                echo '<p style="color:#b32d2e;font-weight:600">' . esc_html(sprintf(__('Product #%d ("%s") is not published (status: %s). Consultation payment is broken right now.', 'nirog-bhumi'), $cp_id, $cp->get_name(), $cp->get_status())) . '</p>';
              } elseif (!$cp->is_purchasable()) {
                echo '<p style="color:#b32d2e;font-weight:600">' . esc_html(sprintf(__('Product #%d ("%s") is not purchasable. Consultation payment is broken right now.', 'nirog-bhumi'), $cp_id, $cp->get_name())) . '</p>';
              } else {
                echo '<p style="color:#2e7d32;font-weight:600">' . esc_html(sprintf(__('OK - resolves to "%s", published and purchasable.', 'nirog-bhumi'), $cp->get_name())) . '</p>';
              }
            } else {
              echo '<p style="color:#b32d2e;font-weight:600">' . esc_html__('No product ID set. Consultation payment is broken right now.', 'nirog-bhumi') . '</p>';
            }
            ?>
          </td>
        </tr>
        <tr>
          <th scope="row"><label for="nirog-calendar-url"><?php esc_html_e('Calendar page URL', 'nirog-bhumi'); ?></label></th>
          <td>
            <input id="nirog-calendar-url" name="nirog_bhumi_settings[consultation_calendar_url]" type="url" class="regular-text code" value="<?php echo esc_attr($settings['consultation_calendar_url']); ?>">
            <p class="description"><?php esc_html_e('Keep the protected scheduling page at /consultation-calendar/. Add the booking calendar inside that page.', 'nirog-bhumi'); ?></p>
          </td>
        </tr>
        <tr>
          <th scope="row"><?php esc_html_e('Empty cart before consultation checkout', 'nirog-bhumi'); ?></th>
          <td>
            <label><input name="nirog_bhumi_settings[consultation_clear_cart]" type="checkbox" value="yes" <?php checked($settings['consultation_clear_cart'], 'yes'); ?>> <?php esc_html_e('Recommended for the consultation-only checkout flow.', 'nirog-bhumi'); ?></label>
          </td>
        </tr>
        <tr><th colspan="2"><h2><?php esc_html_e('Invoice identity', 'nirog-bhumi'); ?></h2><p class="description"><?php esc_html_e('Use the legal business and tax details confirmed by your accountant.', 'nirog-bhumi'); ?></p></th></tr>
        <tr><th scope="row"><label for="nirog-invoice-name"><?php esc_html_e('Legal business name', 'nirog-bhumi'); ?></label></th><td><input id="nirog-invoice-name" name="nirog_bhumi_settings[invoice_legal_name]" type="text" class="regular-text" value="<?php echo esc_attr($settings['invoice_legal_name']); ?>"></td></tr>
        <tr><th scope="row"><label for="nirog-invoice-address"><?php esc_html_e('Business address', 'nirog-bhumi'); ?></label></th><td><textarea id="nirog-invoice-address" name="nirog_bhumi_settings[invoice_address]" rows="4" class="large-text"><?php echo esc_textarea($settings['invoice_address']); ?></textarea></td></tr>
        <tr><th scope="row"><label for="nirog-invoice-gstin"><?php esc_html_e('GSTIN', 'nirog-bhumi'); ?></label></th><td><input id="nirog-invoice-gstin" name="nirog_bhumi_settings[invoice_gstin]" type="text" class="regular-text" value="<?php echo esc_attr($settings['invoice_gstin']); ?>"></td></tr>
        <tr><th scope="row"><label for="nirog-invoice-cin"><?php esc_html_e('CIN', 'nirog-bhumi'); ?></label></th><td><input id="nirog-invoice-cin" name="nirog_bhumi_settings[invoice_cin]" type="text" class="regular-text" value="<?php echo esc_attr($settings['invoice_cin']); ?>"></td></tr>
        <tr><th scope="row"><label for="nirog-invoice-state"><?php esc_html_e('Business state', 'nirog-bhumi'); ?></label></th><td><input id="nirog-invoice-state" name="nirog_bhumi_settings[invoice_state]" type="text" class="regular-text" value="<?php echo esc_attr($settings['invoice_state']); ?>"></td></tr>
        <tr><th scope="row"><label for="nirog-invoice-state-code"><?php esc_html_e('Business state code', 'nirog-bhumi'); ?></label></th><td><input id="nirog-invoice-state-code" name="nirog_bhumi_settings[invoice_state_code]" type="text" inputmode="numeric" maxlength="2" class="small-text" value="<?php echo esc_attr($settings['invoice_state_code']); ?>"></td></tr>
        <tr><th scope="row"><label for="nirog-invoice-sac"><?php esc_html_e('Service accounting code (SAC)', 'nirog-bhumi'); ?></label></th><td><input id="nirog-invoice-sac" name="nirog_bhumi_settings[invoice_sac]" type="text" class="regular-text" value="<?php echo esc_attr($settings['invoice_sac']); ?>"></td></tr>
        <tr><th scope="row"><label for="nirog-invoice-gst-rate"><?php esc_html_e('GST rate (%)', 'nirog-bhumi'); ?></label></th><td><input id="nirog-invoice-gst-rate" name="nirog_bhumi_settings[invoice_gst_rate]" type="number" min="0" max="100" step="0.01" class="small-text" value="<?php echo esc_attr($settings['invoice_gst_rate']); ?>"><p class="description"><?php esc_html_e('For Rajasthan customers the rate is divided equally between CGST and SGST. For other states the full rate is applied as IGST.', 'nirog-bhumi'); ?></p></td></tr>
        <tr><th scope="row"><label for="nirog-invoice-email"><?php esc_html_e('Invoice email', 'nirog-bhumi'); ?></label></th><td><input id="nirog-invoice-email" name="nirog_bhumi_settings[invoice_email]" type="email" class="regular-text" value="<?php echo esc_attr($settings['invoice_email']); ?>"></td></tr>
        <tr><th scope="row"><label for="nirog-invoice-phone"><?php esc_html_e('Invoice phone', 'nirog-bhumi'); ?></label></th><td><input id="nirog-invoice-phone" name="nirog_bhumi_settings[invoice_phone]" type="text" class="regular-text" value="<?php echo esc_attr($settings['invoice_phone']); ?>"></td></tr>
        <tr><th colspan="2"><h2><?php esc_html_e('Post-consultation takeaway email', 'nirog-bhumi'); ?></h2><p class="description"><?php esc_html_e('Sent automatically once the consultation end time has passed, only for paid orders. The end time is calculated from the consultation duration, and the email goes out after the delay below.', 'nirog-bhumi'); ?></p></th></tr>
        <tr><th scope="row"><label for="nirog-takeaway-booklet"><?php esc_html_e('Takeaway booklet link', 'nirog-bhumi'); ?></label></th><td><input id="nirog-takeaway-booklet" name="nirog_bhumi_settings[takeaway_booklet_url]" type="url" class="regular-text code" value="<?php echo esc_attr($settings['takeaway_booklet_url']); ?>" placeholder="https://nirogbhumi.com/your-booklet.pdf"><p class="description"><?php esc_html_e('Optional. A direct link to a booklet PDF or page. If you upload a PDF below, the uploaded file is used instead of this link.', 'nirog-bhumi'); ?></p></td></tr>
        <tr><th scope="row"><label for="nirog-takeaway-feedback"><?php esc_html_e('Feedback form link', 'nirog-bhumi'); ?></label></th><td><input id="nirog-takeaway-feedback" name="nirog_bhumi_settings[takeaway_feedback_url]" type="url" class="regular-text code" value="<?php echo esc_attr($settings['takeaway_feedback_url']); ?>"><p class="description"><?php esc_html_e('Defaults to the hidden feedback form at /consultation-feedback/.', 'nirog-bhumi'); ?></p></td></tr>
        <tr><th scope="row"><label for="nirog-consultation-duration"><?php esc_html_e('Consultation duration (minutes)', 'nirog-bhumi'); ?></label></th><td><input id="nirog-consultation-duration" name="nirog_bhumi_settings[consultation_duration_minutes]" type="number" min="1" class="small-text" value="<?php echo esc_attr($settings['consultation_duration_minutes']); ?>"></td></tr>
        <tr><th scope="row"><label for="nirog-takeaway-delay"><?php esc_html_e('Email delay after end (minutes)', 'nirog-bhumi'); ?></label></th><td><input id="nirog-takeaway-delay" name="nirog_bhumi_settings[takeaway_email_delay_minutes]" type="number" min="0" class="small-text" value="<?php echo esc_attr($settings['takeaway_email_delay_minutes']); ?>"></td></tr>
        <tr><th colspan="2"><h2><?php esc_html_e('Cal.com calendar integration', 'nirog-bhumi'); ?></h2><p class="description"><?php esc_html_e('Pull the consultation date/time automatically from Cal.com bookings. In Cal.com add a webhook (Booking Created, Rescheduled, Cancelled) to the Subscriber URL below, with the same secret.', 'nirog-bhumi'); ?></p></th></tr>
        <tr><th scope="row"><?php esc_html_e('Webhook subscriber URL', 'nirog-bhumi'); ?></th><td><input type="text" class="large-text code" readonly onclick="this.select()" value="<?php echo esc_attr(nirog_bhumi_cal_webhook_url()); ?>"><p class="description"><?php esc_html_e('Paste this into the Cal.com webhook "Subscriber URL" field.', 'nirog-bhumi'); ?></p></td></tr>
        <tr><th scope="row"><label for="nirog-cal-secret"><?php esc_html_e('Cal.com webhook secret', 'nirog-bhumi'); ?></label></th><td><input id="nirog-cal-secret" name="nirog_bhumi_settings[cal_webhook_secret]" type="text" class="regular-text code" value="<?php echo esc_attr($settings['cal_webhook_secret']); ?>"><p class="description"><?php esc_html_e('Use the same secret you set on the Cal.com webhook. Recommended for security.', 'nirog-bhumi'); ?></p></td></tr>
        <tr><th scope="row"><?php esc_html_e('Auto-send for Cal.com bookings', 'nirog-bhumi'); ?></th><td><label><input name="nirog_bhumi_settings[cal_autosend]" type="checkbox" value="yes" <?php checked($settings['cal_autosend'], 'yes'); ?>> <?php esc_html_e('Send the takeaway email for Cal.com bookings automatically, without waiting for manual payment verification.', 'nirog-bhumi'); ?></label></td></tr>
        <tr><th colspan="2"><h2><?php esc_html_e('Automated booking widget (optional upgrade)', 'nirog-bhumi'); ?></h2><p class="description"><?php esc_html_e('Fill this in and the calendar page automatically embeds a Cal.com widget pre-filled with the customer\'s name and email, tagged to their exact consultation entry - no manual embed code needed on the Calendar page, and no admin action needed to record the slot. Leave blank to keep using the "Cal.com calendar integration" section above with a manually embedded calendar.', 'nirog-bhumi'); ?></p></th></tr>
        <tr>
          <th scope="row"><label for="nirog-calcom-slug"><?php esc_html_e('Cal.com event link', 'nirog-bhumi'); ?></label></th>
          <td>
            <input id="nirog-calcom-slug" name="nirog_bhumi_settings[calcom_event_slug]" type="text" class="regular-text code" placeholder="your-username/consultation" value="<?php echo esc_attr($settings['calcom_event_slug']); ?>">
            <p class="description"><?php esc_html_e('The part of your Cal.com booking URL after cal.com/, e.g. gautam-khandelwal/consultation.', 'nirog-bhumi'); ?></p>
          </td>
        </tr>
        <tr>
          <th scope="row"><label for="nirog-calcom-secret"><?php esc_html_e('Automated widget webhook secret', 'nirog-bhumi'); ?></label></th>
          <td>
            <input id="nirog-calcom-secret" name="nirog_bhumi_settings[calcom_webhook_secret]" type="text" class="regular-text code" value="<?php echo esc_attr($settings['calcom_webhook_secret']); ?>">
            <p class="description">
              <?php
              printf(
                /* translators: %s: webhook endpoint URL */
                esc_html__('This is a separate webhook from the one above. In Cal.com go to Settings > Developer > Webhooks, add a second endpoint pointing to %s, choose Booking Created/Rescheduled/Cancelled, set a secret, and paste the same secret here.', 'nirog-bhumi'),
                '<code>' . esc_html(rest_url('nirogbhumi/v1/calcom-webhook')) . '</code>'
              );
              ?>
            </p>
          </td>
        </tr>
      </table>
      <?php submit_button(); ?>
    </form>

    <hr style="margin:32px 0">
    <h2><?php esc_html_e('Takeaway booklet file', 'nirog-bhumi'); ?></h2>
    <p class="description" style="max-width:640px"><?php esc_html_e('Upload the consultation takeaway booklet as a PDF. This file is stored in your media uploads and is linked directly inside the takeaway email. Uploading a new PDF here replaces the current booklet immediately — you do not need to re-install the theme.', 'nirog-bhumi'); ?></p>
    <?php
    $booklet_url  = (string) get_option('nirog_bhumi_booklet_url', '');
    $booklet_file = (string) get_option('nirog_bhumi_booklet_file', '');
    $booklet_size = ($booklet_file && file_exists($booklet_file)) ? size_format(filesize($booklet_file)) : '';
    ?>
    <table class="form-table" role="presentation">
      <tr>
        <th scope="row"><?php esc_html_e('Current booklet', 'nirog-bhumi'); ?></th>
        <td>
          <?php if ($booklet_url) : ?>
            <p style="margin:0 0 6px"><span class="dashicons dashicons-media-document" style="color:#2e7d32"></span>
              <a href="<?php echo esc_url($booklet_url); ?>" target="_blank"><?php esc_html_e('View uploaded booklet (PDF)', 'nirog-bhumi'); ?></a>
              <?php if ($booklet_size) : ?><span class="description"> &mdash; <?php echo esc_html($booklet_size); ?></span><?php endif; ?>
            </p>
            <p class="description"><?php esc_html_e('This uploaded file is currently used in the takeaway email.', 'nirog-bhumi'); ?></p>
          <?php else : ?>
            <p class="description"><?php esc_html_e('No PDF uploaded yet. The takeaway email is using the booklet link above, or the booklet bundled with the theme.', 'nirog-bhumi'); ?></p>
          <?php endif; ?>
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="nirog-booklet-file"><?php esc_html_e('Upload / replace booklet', 'nirog-bhumi'); ?></label></th>
        <td>
          <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data" style="margin-bottom:14px">
            <input type="hidden" name="action" value="nirog_upload_booklet">
            <?php wp_nonce_field('nirog_upload_booklet'); ?>
            <input id="nirog-booklet-file" type="file" name="nirog_booklet_file" accept="application/pdf,.pdf" required>
            <?php submit_button(__('Upload booklet', 'nirog-bhumi'), 'primary', 'submit', false); ?>
            <p class="description"><?php esc_html_e('Select a PDF file, then click Upload booklet. Large PDFs are fine as long as your server upload limit allows them.', 'nirog-bhumi'); ?></p>
          </form>
          <?php if ($booklet_url) : ?>
          <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('<?php echo esc_js(__('Remove the uploaded booklet? The email will fall back to the link above or the theme default.', 'nirog-bhumi')); ?>');">
            <input type="hidden" name="action" value="nirog_upload_booklet">
            <input type="hidden" name="nirog_remove_booklet" value="1">
            <?php wp_nonce_field('nirog_upload_booklet'); ?>
            <?php submit_button(__('Remove uploaded booklet', 'nirog-bhumi'), 'delete', 'submit', false); ?>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    </table>
  </div>
  <?php
}

function nirog_bhumi_consultation_product_id() {
  $settings = nirog_bhumi_get_settings();
  return (int) $settings['consultation_product_id'];
}

/**
 * Self-healing consultation product. If Settings > Nirog Bhumi Setup's
 * consultation product ID does not currently resolve to a published,
 * purchasable product - never set, deleted, or trashed (e.g. by the
 * retired-products cleanup bug that trashed it once already) - find or
 * create the real one and point Settings at it automatically. No manual
 * wp-admin Products > Trash step required.
 *
 * wc_get_product_id_by_sku() deliberately excludes trashed posts
 * (WooCommerce core filters post_status != 'trash'), which is exactly why
 * a trashed consultation product reads as "does not exist" everywhere
 * else in this file - so recovery here queries the database directly
 * instead, so a trashed product is found and restored (preserving its
 * original ID, price and order history) rather than leaving the site
 * broken or spawning a duplicate.
 */
function nirog_bhumi_ensure_consultation_product() {
  if (!class_exists('WooCommerce') || !function_exists('wc_get_product')) {
    return;
  }
  $product_id = nirog_bhumi_consultation_product_id();
  if ($product_id) {
    $product = wc_get_product($product_id);
    if ($product && $product->exists() && 'publish' === $product->get_status() && $product->is_purchasable()) {
      return; // Already fine - nothing to do.
    }
  }

  global $wpdb;
  $sku = 'CONSULT-500';
  $found_id = (int) $wpdb->get_var($wpdb->prepare(
    "SELECT posts.ID FROM {$wpdb->posts} posts
     LEFT JOIN {$wpdb->postmeta} meta ON posts.ID = meta.post_id
     WHERE meta.meta_key = '_sku' AND meta.meta_value = %s AND posts.post_type = 'product'
     ORDER BY posts.ID DESC LIMIT 1",
    $sku
  ));

  if ($found_id) {
    // Recover the original product exactly as it was configured (price,
    // name, etc.) rather than overwriting it - only its publish status
    // needs fixing.
    $previous_status = get_post_status($found_id);
    if ($previous_status !== 'publish') {
      if ($previous_status === 'trash') {
        wp_untrash_post($found_id);
      }
      wp_update_post(['ID' => $found_id, 'post_status' => 'publish']);
    }
    $resolved_id = $found_id;
    $recovery_note = 'restored product #' . $found_id . ' from ' . ('trash' === $previous_status ? 'trash' : ('status "' . $previous_status . '"'));
  } else {
    // Truly never existed (or was permanently deleted) - create it fresh
    // with sensible defaults; the admin can adjust name/price afterwards.
    $product = new WC_Product_Simple();
    $product->set_name(__('30-Minute Consultation', 'nirog-bhumi'));
    $product->set_sku($sku);
    $product->set_regular_price('500');
    $product->set_status('publish');
    $product->set_virtual(true);
    $product->set_catalog_visibility('hidden');
    $product->set_reviews_allowed(false);
    $resolved_id = (int) $product->save();
    $recovery_note = 'created a brand new product #' . $resolved_id . ' (none existed under SKU ' . $sku . ')';
  }

  if (!$resolved_id) {
    return;
  }

  $settings = nirog_bhumi_get_settings();
  $settings['consultation_product_id'] = $resolved_id;
  update_option('nirog_bhumi_settings', $settings);

  $throttle_key = 'nirog_bhumi_consultation_product_recovered_alert';
  if (!get_transient($throttle_key)) {
    set_transient($throttle_key, 1, HOUR_IN_SECONDS);
    $admin_email = get_option('admin_email');
    if ($admin_email) {
      wp_mail(
        $admin_email,
        __('Consultation payment was broken and has been auto-fixed', 'nirog-bhumi'),
        sprintf(
          "Consultation payment stopped working because the product Settings pointed to was missing or unpublished.\n\nThe website automatically fixed this: %s, and Settings > Nirog Bhumi Setup now points to product #%d.\n\nPlease double-check its name and price (should be Rs. 500) in WooCommerce > Products.",
          $recovery_note,
          $resolved_id
        )
      );
    }
  }
}
add_action('init', 'nirog_bhumi_ensure_consultation_product', 37);

function nirog_bhumi_cart_is_consultation_only() {
  // The cart cannot be read before WordPress has loaded, and never matters in wp-admin.
  if (!did_action('wp_loaded') || (is_admin() && !wp_doing_ajax())) {
    return false;
  }
  if (!function_exists('WC') || !WC()->cart || WC()->cart->is_empty()) {
    return false;
  }
  $product_id = nirog_bhumi_consultation_product_id();
  if (!$product_id) {
    return false;
  }
  foreach (WC()->cart->get_cart() as $cart_item) {
    if (empty($cart_item['product_id']) || (int) $cart_item['product_id'] !== $product_id) {
      return false;
    }
  }
  return true;
}

function nirog_bhumi_consultation_checkout_fields($fields) {
  if (!nirog_bhumi_cart_is_consultation_only()) {
    return $fields;
  }
  // The address is asked for here, before payment, because the invoice needs it.
  $allowed = ['billing_first_name', 'billing_last_name', 'billing_email', 'billing_phone', 'billing_country', 'billing_state', 'billing_address_1', 'billing_city', 'billing_postcode'];
  foreach (array_keys($fields['billing'] ?? []) as $key) {
    if (!in_array($key, $allowed, true)) {
      unset($fields['billing'][$key]);
    }
  }
  $fields['shipping'] = [];
  $fields['order'] = [];
  if (isset($fields['billing']['billing_first_name'])) {
    $fields['billing']['billing_first_name']['label'] = __('First name', 'nirog-bhumi');
    $fields['billing']['billing_first_name']['priority'] = 10;
  }
  if (isset($fields['billing']['billing_last_name'])) {
    $fields['billing']['billing_last_name']['label'] = __('Last name', 'nirog-bhumi');
    $fields['billing']['billing_last_name']['priority'] = 20;
  }
  if (isset($fields['billing']['billing_email'])) {
    $fields['billing']['billing_email']['label'] = __('Email', 'nirog-bhumi');
    $fields['billing']['billing_email']['priority'] = 30;
  }
  if (isset($fields['billing']['billing_phone'])) {
    $fields['billing']['billing_phone']['label'] = __('Phone / WhatsApp', 'nirog-bhumi');
    $fields['billing']['billing_phone']['priority'] = 35;
  }
  $fields['billing']['billing_gstin'] = ['type' => 'text', 'label' => __('GSTIN, for businesses', 'nirog-bhumi'), 'required' => false, 'class' => ['form-row-wide'], 'maxlength' => 20, 'priority' => 100];
  return $fields;
}
add_filter('woocommerce_checkout_fields', 'nirog_bhumi_consultation_checkout_fields', 30);

/** On the consultation checkout the state comes straight after the country. */
function nirog_bhumi_consultation_address_order($fields) {
  if (function_exists('WC') && WC()->cart && nirog_bhumi_cart_is_consultation_only() && isset($fields['state'])) {
    $fields['state']['priority'] = 45;
  }
  return $fields;
}
add_filter('woocommerce_default_address_fields', 'nirog_bhumi_consultation_address_order', 30);

function nirog_bhumi_consultation_billing_consent() {
  if (nirog_bhumi_cart_is_consultation_only()) {
    nirog_consent_html('your name, email, phone, address and, if you give one, your GSTIN', 'to take payment, make your invoice, charge the right tax and hold your consultation', 'billing_data_consent');
  }
}
add_action('woocommerce_checkout_after_customer_details', 'nirog_bhumi_consultation_billing_consent');

function nirog_bhumi_consultation_billing_check() {
  if (!nirog_bhumi_cart_is_consultation_only()) {
    return;
  }
  if (empty($_POST['billing_data_consent'])) {
    wc_add_notice(__('Please tick the box so that we may use these details for your booking and invoice.', 'nirog-bhumi'), 'error');
  }
  $gstin = strtoupper(preg_replace('/\s+/', '', sanitize_text_field(wp_unslash($_POST['billing_gstin'] ?? ''))));
  if ('' !== $gstin && !preg_match('/^[0-9]{2}[A-Z0-9]{13}$/', $gstin)) {
    wc_add_notice(__('A GSTIN has 15 letters and numbers. Please check it, or leave it empty.', 'nirog-bhumi'), 'error');
  }
}
add_action('woocommerce_checkout_process', 'nirog_bhumi_consultation_billing_check');

function nirog_bhumi_consultation_coupons_enabled($enabled) {
  if (!$enabled) {
    return $enabled;
  }
  return nirog_bhumi_cart_is_consultation_only() ? false : $enabled;
}
add_filter('woocommerce_coupons_enabled', 'nirog_bhumi_consultation_coupons_enabled', 30);

function nirog_bhumi_customer_payment_error($message) {
  $plain = wp_strip_all_tags((string) $message);
  if (stripos($plain, 'authentication failed') !== false || stripos($plain, 'order creation failed') !== false) {
    return __('Payment could not be started. Please try again shortly or contact Nirog Bhumi for assistance.', 'nirog-bhumi');
  }
  return $message;
}
add_filter('woocommerce_add_error', 'nirog_bhumi_customer_payment_error', 20);

function nirog_bhumi_consultation_is_virtual($needs_shipping, $product) {
  return $product && (int) $product->get_id() === nirog_bhumi_consultation_product_id() ? false : $needs_shipping;
}
add_filter('woocommerce_product_needs_shipping', 'nirog_bhumi_consultation_is_virtual', 10, 2);

/**
 * The consultation product is a booking slot, not stock - it must never be
 * blockable by "out of stock", a stray stock quantity of 0, or someone
 * turning on stock management for it by mistake in wp-admin. Force it
 * in-stock and unmanaged, the same way is_purchasable() and needs_shipping
 * are already forced above, so a booking can never fail to add to the cart
 * for a stock reason.
 */
function nirog_bhumi_consultation_always_in_stock($stock_status, $product) {
  return $product && (int) $product->get_id() === nirog_bhumi_consultation_product_id() ? 'instock' : $stock_status;
}
add_filter('woocommerce_product_get_stock_status', 'nirog_bhumi_consultation_always_in_stock', 10, 2);
add_filter('woocommerce_product_variation_get_stock_status', 'nirog_bhumi_consultation_always_in_stock', 10, 2);

function nirog_bhumi_consultation_unmanaged_stock($manage_stock, $product) {
  return $product && (int) $product->get_id() === nirog_bhumi_consultation_product_id() ? false : $manage_stock;
}
add_filter('woocommerce_product_get_manage_stock', 'nirog_bhumi_consultation_unmanaged_stock', 10, 2);

/**
 * The consultation fee is Rs. 500 + 18% GST = Rs. 590, exactly as already
 * shown on the consultation page, the payment page and the invoice PDF.
 * Force the cart line total to Rs. 590 regardless of whatever price is set
 * on the WooCommerce product itself, so the amount charged at the gateway
 * (PhonePe, etc.) can never drift out of sync with what the site promises
 * and what the invoice states. WooCommerce's own tax engine is left off for
 * this line (no separate tax line added on top) since the invoice PDF
 * already computes and prints the CGST/SGST/IGST breakdown independently.
 */
function nirog_bhumi_force_consultation_price($cart) {
  if (is_admin() && !defined('DOING_AJAX')) {
    return;
  }
  if (did_action('woocommerce_before_calculate_totals') >= 2) {
    return;
  }
  $product_id = nirog_bhumi_consultation_product_id();
  if (!$product_id || !$cart) {
    return;
  }
  foreach ($cart->get_cart() as $cart_item) {
    if (!empty($cart_item['product_id']) && (int) $cart_item['product_id'] === $product_id && isset($cart_item['data'])) {
      $cart_item['data']->set_price(590);
    }
  }
}
add_action('woocommerce_before_calculate_totals', 'nirog_bhumi_force_consultation_price', 20, 1);

/**
 * Only PhonePe is a live, configured payment gateway on this site. Hide any
 * other gateway (e.g. Razorpay, if its plugin is installed/enabled but not
 * actually set up) so customers are never shown a choice and are taken
 * straight to the one working payment option at checkout.
 */
function nirog_bhumi_hide_unused_gateways($gateways) {
  foreach (['razorpay', 'woo-razorpay', 'razorpaycheckout'] as $gateway_id) {
    unset($gateways[$gateway_id]);
  }
  return $gateways;
}
add_filter('woocommerce_available_payment_gateways', 'nirog_bhumi_hide_unused_gateways', 20);

function nirog_bhumi_consultation_calendar_url() {
  return home_url('/consultation-calendar/');
}

/**
 * Render an automatic Cal.com inline booking widget, prefilled with the
 * customer's saved name and email and tagged with the consultation entry ID
 * so the Cal.com webhook can write the confirmed slot straight back into
 * WordPress. Returns an empty string when no Cal.com event link is
 * configured, so the calendar page can fall back to manual page content.
 */
function nirog_bhumi_render_calcom_embed($entry_id) {
  $settings = nirog_bhumi_get_settings();
  $cal_link = (string) ($settings['calcom_event_slug'] ?? '');
  if (!$cal_link) {
    return '';
  }
  $entry_id = absint($entry_id);
  $name = $entry_id ? (string) get_post_meta($entry_id, 'name', true) : '';
  $email = $entry_id ? (string) get_post_meta($entry_id, 'email', true) : '';
  $reference = $entry_id ? nirog_bhumi_consultation_reference($entry_id) : '';
  ob_start();
  ?>
  <div id="nb-calcom-inline" class="nb-calcom-inline" style="width:100%;min-height:640px;overflow:auto"></div>
  <script type="text/javascript">
  (function (C, A, L) {
    let p = function (a, ar) { a.q.push(ar); };
    let d = C.document;
    C.Cal = C.Cal || function () {
      let cal = C.Cal;
      let ar = arguments;
      if (!cal.loaded) {
        cal.ns = {};
        cal.q = cal.q || [];
        d.head.appendChild(d.createElement("script")).src = A;
        cal.loaded = true;
      }
      if (ar[0] === L) {
        const api = function () { p(api, arguments); };
        const namespace = ar[1];
        api.q = api.q || [];
        if (typeof namespace === "string") {
          cal.ns[namespace] = cal.ns[namespace] || api;
          p(cal.ns[namespace], ar);
          p(cal, ["initNamespace", namespace]);
        } else {
          p(cal, ar);
        }
        return;
      }
      p(cal, ar);
    };
  })(window, "https://app.cal.com/embed/embed.js", "init");
  Cal("init", { origin: "https://cal.com" });
  Cal("inline", {
    elementOrSelector: "#nb-calcom-inline",
    calLink: <?php echo wp_json_encode($cal_link); ?>,
    config: {
      name: <?php echo wp_json_encode($name); ?>,
      email: <?php echo wp_json_encode($email); ?>,
      "metadata[nbEntryId]": <?php echo wp_json_encode((string) $entry_id); ?>,
      "metadata[nbReference]": <?php echo wp_json_encode($reference); ?>
    }
  });
  Cal("ui", { hideEventTypeDetails: false, layout: "month_view" });
  </script>
  <?php
  return (string) ob_get_clean();
}

/**
 * Receive Cal.com booking webhooks from the automated inline widget above and
 * write the confirmed slot, meeting link and joining details straight into
 * the matching consultation entry - removing the need for anyone to type the
 * appointment time into WordPress by hand. Cal.com is told which entry a
 * booking belongs to via the metadata[nbEntryId] field passed into the embed.
 *
 * This is a separate, more precise webhook than nirog_bhumi_cal_webhook() in
 * inc/cal-integration.php (which matches by attendee email for a manually
 * embedded calendar). Once the slot is written here, the existing
 * post-consultation takeaway-email schedule is armed the same way it would
 * be for a manually recorded booking, so the 5-minute sweep in
 * inc/takeaway-email.php still finds and sends it on time.
 */
function nirog_bhumi_register_calcom_webhook_route() {
  register_rest_route('nirogbhumi/v1', '/calcom-webhook', [
    'methods' => 'POST',
    'callback' => 'nirog_bhumi_handle_calcom_webhook',
    'permission_callback' => '__return_true',
  ]);
}
add_action('rest_api_init', 'nirog_bhumi_register_calcom_webhook_route');

function nirog_bhumi_handle_calcom_webhook($request) {
  $settings = nirog_bhumi_get_settings();
  $secret = (string) ($settings['calcom_webhook_secret'] ?? '');
  $raw_body = $request->get_body();
  $signature = (string) $request->get_header('x-cal-signature-256');
  if (!$secret || !$signature || !hash_equals(hash_hmac('sha256', $raw_body, $secret), $signature)) {
    return new WP_REST_Response(['message' => 'Invalid signature'], 401);
  }
  $payload = json_decode($raw_body, true);
  if (!is_array($payload)) {
    return new WP_REST_Response(['message' => 'Invalid payload'], 400);
  }
  $trigger = sanitize_text_field($payload['triggerEvent'] ?? '');
  $booking = is_array($payload['payload'] ?? null) ? $payload['payload'] : [];
  $metadata = is_array($booking['metadata'] ?? null) ? $booking['metadata'] : [];
  $entry_id = absint($metadata['nbEntryId'] ?? 0);
  if (!$entry_id || get_post_type($entry_id) !== 'nb_consultation') {
    return new WP_REST_Response(['message' => 'No matching consultation entry'], 200);
  }

  if (in_array($trigger, ['BOOKING_CREATED', 'BOOKING_RESCHEDULED'], true)) {
    $start = sanitize_text_field($booking['startTime'] ?? '');
    // Cal.com sends startTime as a full ISO 8601 UTC timestamp, so strtotime()
    // here is safe (the offset is explicit in the string itself). Both the
    // date and time are then derived from it in the SAME timezone
    // (wp_timezone(), i.e. the site's configured local time), so a booking
    // near midnight can never end up with a date from one timezone paired
    // against a time from another.
    $timestamp = $start ? strtotime($start) : false;
    if ($timestamp) {
      update_post_meta($entry_id, 'slot_date', wp_date('Y-m-d', $timestamp, wp_timezone()));
      update_post_meta($entry_id, 'slot_time', wp_date('H:i', $timestamp, wp_timezone()));
    }
    $meeting_url = '';
    if (!empty($booking['videoCallData']['url'])) {
      $meeting_url = esc_url_raw($booking['videoCallData']['url']);
    } elseif (!empty($booking['location']) && filter_var($booking['location'], FILTER_VALIDATE_URL)) {
      $meeting_url = esc_url_raw($booking['location']);
    }
    if ($meeting_url) {
      update_post_meta($entry_id, 'meeting_url', $meeting_url);
    }
    update_post_meta($entry_id, 'meeting_details', sanitize_textarea_field(__('Confirmed via Cal.com. Check your email for the calendar invite and joining link.', 'nirog-bhumi')));
    update_post_meta($entry_id, '_nb_calcom_booking_uid', sanitize_text_field($booking['uid'] ?? ''));
    // Bridge into the existing takeaway-email automation so the 10-minutes-
    // after-session-ends email still fires for bookings made through this
    // automated widget, exactly as it does for the manual-embed Cal.com flow.
    if ($timestamp && function_exists('nirog_bhumi_sync_takeaway_schedule_for_entry')) {
      nirog_bhumi_sync_takeaway_schedule_for_entry($entry_id);
    }
  } elseif ($trigger === 'BOOKING_CANCELLED') {
    update_post_meta($entry_id, 'slot_date', '');
    update_post_meta($entry_id, 'slot_time', '');
    update_post_meta($entry_id, 'meeting_url', '');
    update_post_meta($entry_id, 'meeting_details', __('The consultation slot was cancelled. Please book a new time.', 'nirog-bhumi'));
    if (get_post_meta($entry_id, 'takeaway_email_sent_status', true) !== 'sent') {
      update_post_meta($entry_id, 'takeaway_email_sent_status', 'skipped');
    }
  }

  return new WP_REST_Response(['message' => 'ok'], 200);
}

function nirog_bhumi_consultation_checkout_url() {
  if (!function_exists('wc_get_checkout_url') || !nirog_bhumi_consultation_product_id()) {
    return '';
  }
  return add_query_arg('nb_start_consultation_checkout', '1', home_url('/consultation-payment/'));
}

function nirog_bhumi_ensure_checkout_page() {
  if (!class_exists('WooCommerce')) {
    return 0;
  }
  $checkout_id = (int) get_option('woocommerce_checkout_page_id');
  if ($checkout_id > 0 && get_post_status($checkout_id) === 'publish') {
    nirog_bhumi_prepare_checkout_page($checkout_id);
    return $checkout_id;
  }
  $checkout_page = get_page_by_path('checkout');
  if ($checkout_page && $checkout_page->post_status === 'publish') {
    update_option('woocommerce_checkout_page_id', $checkout_page->ID);
    nirog_bhumi_prepare_checkout_page($checkout_page->ID);
    return (int) $checkout_page->ID;
  }
  $checkout_id = wp_insert_post([
    'post_type' => 'page',
    'post_status' => 'publish',
    'post_title' => __('Checkout', 'nirog-bhumi'),
    'post_name' => 'checkout',
    'post_content' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->',
  ]);
  if (!is_wp_error($checkout_id) && $checkout_id) {
    update_option('woocommerce_checkout_page_id', $checkout_id);
    return (int) $checkout_id;
  }
  return 0;
}
add_action('init', 'nirog_bhumi_ensure_checkout_page', 30);

function nirog_bhumi_prepare_checkout_page($checkout_id) {
  $content = (string) get_post_field('post_content', $checkout_id);
  if (!trim($content) || has_block('woocommerce/checkout', $content)) {
    wp_update_post([
      'ID' => $checkout_id,
      'post_content' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->',
    ]);
    clean_post_cache($checkout_id);
  }
}

function nirog_bhumi_register_consultations() {
  register_post_type('nb_consultation', [
    'labels' => [
      'name' => __('Consultation Entries', 'nirog-bhumi'),
      'singular_name' => __('Consultation Entry', 'nirog-bhumi'),
      'menu_name' => __('Consultations', 'nirog-bhumi'),
      'view_item' => __('View Consultation Entry', 'nirog-bhumi'),
    ],
    'public' => false,
    'show_ui' => true,
    'show_in_menu' => true,
    'menu_icon' => 'dashicons-clipboard',
    'capability_type' => 'post',
    'supports' => ['title'],
  ]);
}
add_action('init', 'nirog_bhumi_register_consultations');

function nirog_bhumi_clean_field($key) {
  return isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
}

function nirog_bhumi_clean_textarea($key) {
  return isset($_POST[$key]) ? sanitize_textarea_field(wp_unslash($_POST[$key])) : '';
}

/**
 * Normalise a country calling code into "+<digits>" form. Some mobile
 * browsers' "tel-country-code" autofill (and some keyboards on
 * inputmode="tel" fields) submit only the digits, without the leading "+" -
 * the old strict regex (must already start with "+") silently discarded any
 * value that didn't already have the plus sign and fell back to +91,
 * quietly overwriting a real non-Indian country code. This instead keeps
 * whatever digits were actually typed and reattaches the "+", only falling
 * back to +91 when nothing usable was submitted at all.
 */
function nirog_bhumi_normalize_country_code($raw) {
  $digits = preg_replace('/\D/', '', (string) $raw);
  $digits = substr($digits, 0, 4);
  return $digits !== '' ? '+' . $digits : '+91';
}

function nirog_bhumi_consultation_edit_entry() {
  $entry_id = isset($_REQUEST['consultation_entry_id']) ? absint(wp_unslash($_REQUEST['consultation_entry_id'])) : 0;
  if (!$entry_id && isset($_GET['entry'])) {
    $entry_id = absint(wp_unslash($_GET['entry']));
  }
  if (!$entry_id || get_post_type($entry_id) !== 'nb_consultation' || empty($_COOKIE['nb_consultation_edit_token'])) {
    return 0;
  }
  $token = sanitize_text_field(wp_unslash($_COOKIE['nb_consultation_edit_token']));
  $token_hash = (string) get_post_meta($entry_id, '_nb_edit_token_hash', true);
  return $token_hash && wp_check_password($token, $token_hash) ? $entry_id : 0;
}

function nirog_bhumi_consultation_cookie_entry() {
  if (empty($_COOKIE['nb_consultation_entry']) || empty($_COOKIE['nb_consultation_edit_token'])) {
    return 0;
  }
  $entry_id = absint(wp_unslash($_COOKIE['nb_consultation_entry']));
  if (!$entry_id || get_post_type($entry_id) !== 'nb_consultation') {
    return 0;
  }
  $token = sanitize_text_field(wp_unslash($_COOKIE['nb_consultation_edit_token']));
  $token_hash = (string) get_post_meta($entry_id, '_nb_edit_token_hash', true);
  return $token_hash && wp_check_password($token, $token_hash) ? $entry_id : 0;
}

function nirog_bhumi_consultation_reference($entry_id) {
  return 'NB-CONS-' . str_pad((string) absint($entry_id), 6, '0', STR_PAD_LEFT);
}

function nirog_bhumi_consultation_status_token($entry_id) {
  $email = (string) get_post_meta($entry_id, 'email', true);
  return hash_hmac('sha256', absint($entry_id) . '|' . strtolower($email), wp_salt('auth'));
}

function nirog_bhumi_consultation_status_url($entry_id) {
  return add_query_arg([
    'entry' => absint($entry_id),
    'access' => nirog_bhumi_consultation_status_token($entry_id),
  ], home_url('/consultation-status/'));
}

function nirog_bhumi_consultation_invoice_url($entry_id) {
  if (function_exists('nirog_bhumi_consultation_pdf_url')) {
    return nirog_bhumi_consultation_pdf_url($entry_id);
  }
  return add_query_arg([
    'entry' => absint($entry_id),
    'access' => nirog_bhumi_consultation_status_token($entry_id),
  ], home_url('/consultation-invoice/'));
}

function nirog_bhumi_consultation_status_access($entry_id, $token) {
  if (!$entry_id || get_post_type($entry_id) !== 'nb_consultation') {
    return false;
  }
  return hash_equals(nirog_bhumi_consultation_status_token($entry_id), sanitize_text_field((string) $token));
}

function nirog_bhumi_ensure_consultation_status_page() {
  if (!get_page_by_path('consultation-status')) {
    wp_insert_post([
      'post_type' => 'page',
      'post_status' => 'publish',
      'post_title' => __('Consultation Status', 'nirog-bhumi'),
      'post_name' => 'consultation-status',
      'post_content' => '',
    ]);
  }
  if (!get_page_by_path('consultation-invoice')) {
    wp_insert_post([
      'post_type' => 'page',
      'post_status' => 'publish',
      'post_title' => __('Consultation Invoice', 'nirog-bhumi'),
      'post_name' => 'consultation-invoice',
      'post_content' => '',
    ]);
  }
  if (!get_page_by_path('consultation-feedback')) {
    wp_insert_post([
      'post_type' => 'page',
      'post_status' => 'publish',
      'post_title' => __('Consultation Feedback', 'nirog-bhumi'),
      'post_name' => 'consultation-feedback',
      'post_content' => '',
    ]);
  }
}
add_action('init', 'nirog_bhumi_ensure_consultation_status_page', 35);

/** Ensure the dedicated policy pages exist (for payment-gateway verification). */
function nirog_bhumi_ensure_policy_pages() {
  $pages = [
    'cancellation-refund-policy' => __('Cancellation & Refund Policy', 'nirog-bhumi'),
    'return-policy' => __('Return Policy', 'nirog-bhumi'),
    'shipping-delivery-policy' => __('Shipping & Delivery Policy', 'nirog-bhumi'),
  ];
  foreach ($pages as $slug => $title) {
    if (!get_page_by_path($slug)) {
      wp_insert_post([
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => $title,
        'post_name' => $slug,
        'post_content' => '',
      ]);
    }
  }
}
add_action('init', 'nirog_bhumi_ensure_policy_pages', 36);

/**
 * Ensure the hidden quick yoga interest page exists at /interest. It is
 * deliberately not linked from navigation, footer or any menu, and is
 * marked noindex/nofollow below - visitors only reach it via a direct
 * link that we share ourselves.
 */
function nirog_bhumi_ensure_interest_page() {
  if (!get_page_by_path('interest')) {
    wp_insert_post([
      'post_type' => 'page',
      'post_status' => 'publish',
      'post_title' => __('Yoga Interest', 'nirog-bhumi'),
      'post_name' => 'interest',
      'post_content' => '',
    ]);
  }
}
add_action('init', 'nirog_bhumi_ensure_interest_page', 36);

/** Last-updated date shown on policy pages. */
function nirog_bhumi_policy_last_updated() {
  return '25 June 2026';
}

/** Shared contact / grievance redressal block for policy pages. */
function nirog_bhumi_policy_contact_block() {
  ?>
  <section class="legal-split legal-intro-only">
    <div>
      <p class="eyebrow"><?php esc_html_e('Contact & Grievance Redressal', 'nirog-bhumi'); ?></p>
      <h2><?php esc_html_e('Reach the Nirog Bhumi team', 'nirog-bhumi'); ?></h2>
      <p><?php esc_html_e('For questions, complaints, grievances, refund or return requests, privacy requests or support, please contact our Grievance Officer.', 'nirog-bhumi'); ?></p>
      <p>
        <strong><?php esc_html_e('Grievance Officer:', 'nirog-bhumi'); ?></strong> Priyanshu Agarwal<br>
        <strong><?php esc_html_e('Legal Entity:', 'nirog-bhumi'); ?></strong> Nirog Bhumi Private Limited<br>
        <strong><?php esc_html_e('Registered Office:', 'nirog-bhumi'); ?></strong> 18 Keshev Vihar, Gopalpura Bypass, Durgapura, Jaipur - 302018, Rajasthan, India<br>
        <strong>GSTIN:</strong> 08AALCN5409N1ZW<br>
        <strong><?php esc_html_e('Email:', 'nirog-bhumi'); ?></strong> <a href="mailto:priyanshu@nirogbhumi.com">priyanshu@nirogbhumi.com</a><br>
        <strong><?php esc_html_e('Phone:', 'nirog-bhumi'); ?></strong> +91 9588810249<br>
        <strong><?php esc_html_e('Working Hours:', 'nirog-bhumi'); ?></strong> <?php esc_html_e('Monday to Friday, 9:00 AM to 6:00 PM, excluding public holidays.', 'nirog-bhumi'); ?>
      </p>
      <p><?php esc_html_e('We will endeavour to acknowledge grievances within 48 hours and resolve them within a reasonable time in accordance with applicable law.', 'nirog-bhumi'); ?></p>
    </div>
  </section>
  <?php
}

function nirog_bhumi_private_consultation_robots($robots) {
  if (is_page(['consultation-payment', 'consultation-status', 'consultation-invoice', 'consultation-calendar', 'consultation-feedback', 'approach', 'mission', 'interest'])) {
    $robots['noindex'] = true;
    $robots['nofollow'] = true;
  }
  return $robots;
}
add_filter('wp_robots', 'nirog_bhumi_private_consultation_robots');

function nirog_bhumi_invoice_financial_year() {
  $year = (int) wp_date('Y');
  $month = (int) wp_date('n');
  $start = $month >= 4 ? $year : $year - 1;
  return $start . '-' . substr((string) ($start + 1), -2);
}

function nirog_bhumi_install_invoice_sequence_table() {
  global $wpdb;
  $table = $wpdb->prefix . 'nb_invoice_sequences';
  $charset = $wpdb->get_charset_collate();
  require_once ABSPATH . 'wp-admin/includes/upgrade.php';
  dbDelta("CREATE TABLE {$table} (
    financial_year varchar(7) NOT NULL,
    last_number bigint(20) unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY  (financial_year)
  ) ENGINE=InnoDB {$charset};");
  if (nirog_bhumi_invoice_sequence_table_exists()) {
    update_option('nirog_bhumi_invoice_sequence_version', '2');
    return true;
  }
  return false;
}
add_action('after_switch_theme', 'nirog_bhumi_install_invoice_sequence_table');

function nirog_bhumi_invoice_sequence_table_exists() {
  global $wpdb;
  $table = $wpdb->prefix . 'nb_invoice_sequences';
  return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table;
}

function nirog_bhumi_maybe_install_invoice_sequence_table() {
  if (get_option('nirog_bhumi_invoice_sequence_version') !== '2' || !nirog_bhumi_invoice_sequence_table_exists()) {
    return nirog_bhumi_install_invoice_sequence_table();
  }
  return true;
}
add_action('init', 'nirog_bhumi_maybe_install_invoice_sequence_table', 36);

/**
 * One-time rollout reset for invoice numbering. Clears any earlier test-invoice
 * guards and resets the sequential counter for the current financial year so the
 * next issued invoice starts the live series at 001.
 */
function nirog_bhumi_reset_invoice_numbering_for_rollout() {
  if (get_option('nirog_bhumi_invoice_rollout') === '2') {
    return;
  }
  $financial_year = nirog_bhumi_invoice_financial_year();
  $fy_key = str_replace('-', '_', $financial_year);
  delete_option('nirog_bhumi_test_invoice_000_' . $fy_key);
  delete_option('nirog_bhumi_test_invoice_1_' . $fy_key);
  delete_option('nirog_bhumi_test_invoice_2_' . $fy_key);
  if (nirog_bhumi_invoice_sequence_table_exists()) {
    global $wpdb;
    $table = $wpdb->prefix . 'nb_invoice_sequences';
    $wpdb->query($wpdb->prepare("UPDATE {$table} SET last_number = 0 WHERE financial_year = %s", $financial_year));
  }
  update_option('nirog_bhumi_invoice_rollout', '2');
}
add_action('init', 'nirog_bhumi_reset_invoice_numbering_for_rollout', 37);

/**
 * Second one-time rollout step. A handful of test invoices were issued after
 * 001 while wiring up the automated payment flow. Void that gap once: set
 * the counter for the current financial year back to 1, so the next invoice
 * actually issued to a real customer is 002. Runs once (versioned option
 * guard), same pattern as the reset above.
 */
function nirog_bhumi_reset_invoice_numbering_to_002() {
  if (get_option('nirog_bhumi_invoice_rollout_v3') === '1') {
    return;
  }
  if (nirog_bhumi_invoice_sequence_table_exists()) {
    global $wpdb;
    $table = $wpdb->prefix . 'nb_invoice_sequences';
    $financial_year = nirog_bhumi_invoice_financial_year();
    $wpdb->query($wpdb->prepare("UPDATE {$table} SET last_number = 1 WHERE financial_year = %s", $financial_year));
  }
  update_option('nirog_bhumi_invoice_rollout_v3', '1');
}
add_action('init', 'nirog_bhumi_reset_invoice_numbering_to_002', 38);

function nirog_bhumi_next_sequential_invoice_number() {
  global $wpdb;
  if (!nirog_bhumi_maybe_install_invoice_sequence_table()) {
    return '';
  }
  $table = $wpdb->prefix . 'nb_invoice_sequences';
  $financial_year = nirog_bhumi_invoice_financial_year();
  $query = $wpdb->prepare(
    "INSERT INTO {$table} (financial_year, last_number) VALUES (%s, LAST_INSERT_ID(1)) ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + 1)",
    $financial_year
  );
  if ($wpdb->query($query) === false) {
    return '';
  }
  $sequence = (int) $wpdb->get_var('SELECT LAST_INSERT_ID()');
  if ($sequence < 1) {
    return '';
  }
  $invoice_number = $financial_year . '/' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
  return ['number' => $invoice_number, 'financial_year' => $financial_year, 'sequence' => $sequence];
}

function nirog_bhumi_assign_sequential_invoice_number($post_id) {
  $existing = (string) get_post_meta($post_id, 'invoice_number', true);
  if ($existing) {
    return $existing;
  }
  $lock_key = 'nirog_bhumi_invoice_lock_' . absint($post_id);
  $lock_acquired = add_option($lock_key, time(), '', false);
  if (!$lock_acquired && (int) get_option($lock_key) < time() - 120) {
    delete_option($lock_key);
    $lock_acquired = add_option($lock_key, time(), '', false);
  }
  if (!$lock_acquired) {
    for ($attempt = 0; $attempt < 20; $attempt++) {
      usleep(50000);
      $existing = (string) get_post_meta($post_id, 'invoice_number', true);
      if ($existing) return $existing;
    }
    return '';
  }
  try {
    $existing = (string) get_post_meta($post_id, 'invoice_number', true);
    if ($existing) return $existing;
    $invoice = nirog_bhumi_next_sequential_invoice_number();
    if (!$invoice) return '';
    $invoice_number = $invoice['number'];
    update_post_meta($post_id, 'invoice_number', $invoice_number);
    update_post_meta($post_id, 'invoice_financial_year', $invoice['financial_year']);
    update_post_meta($post_id, 'invoice_sequence', $invoice['sequence']);
    delete_post_meta($post_id, '_nb_test_invoice');
    return $invoice_number;
  } finally {
    delete_option($lock_key);
  }
}

function nirog_bhumi_assign_woocommerce_order_invoice($order_id) {
  if (!function_exists('wc_get_order')) {
    return;
  }
  $order = wc_get_order($order_id);
  if (!$order || !$order->is_paid() || $order->get_meta('_nb_invoice_number')) {
    return;
  }
  $invoice = nirog_bhumi_next_sequential_invoice_number();
  if (!$invoice) {
    return;
  }
  $order->update_meta_data('_nb_invoice_number', $invoice['number']);
  $order->update_meta_data('_nb_invoice_financial_year', $invoice['financial_year']);
  $order->update_meta_data('_nb_invoice_sequence', $invoice['sequence']);
  $order->save();
}
/*
 * Only woocommerce_payment_complete - fired exactly once, exactly when
 * WC_Order::payment_complete() confirms the gateway has actually received
 * payment. The order_status_processing/completed hooks were also wired to
 * this earlier, but some gateway integrations move an order to "processing"
 * status before payment is truly confirmed (or an admin can set that status
 * manually), which was generating and emailing invoices for unpaid or later-
 * cancelled orders. is_paid() alone, checked inside the function below, is
 * the reliable signal.
 */
add_action('woocommerce_payment_complete', 'nirog_bhumi_assign_woocommerce_order_invoice');

/**
 * Fully automate the consultation payment step. As soon as WooCommerce marks
 * the order paid - regardless of which gateway processed it (PhonePe,
 * Razorpay, etc.) - verify the linked consultation entry, record the
 * transaction reference and send the invoice email, with no admin action.
 */
function nirog_bhumi_auto_verify_consultation_payment($order_id) {
  if (!function_exists('wc_get_order')) {
    return;
  }
  $order = wc_get_order($order_id);
  if (!$order || !nirog_bhumi_order_has_consultation_product($order)) {
    return;
  }
  if (!$order->is_paid()) {
    return;
  }
  $entry_id = absint($order->get_meta('_nb_consultation_entry_id'));
  if (!$entry_id || get_post_type($entry_id) !== 'nb_consultation') {
    return;
  }
  if (get_post_meta($entry_id, 'payment_status', true) === 'verified') {
    return;
  }
  $reference = $order->get_transaction_id();
  if (!$reference) {
    $reference = sprintf('Order #%s via %s', $order->get_order_number(), $order->get_payment_method_title() ?: __('online payment', 'nirog-bhumi'));
  }
  update_post_meta($entry_id, 'payment_status', 'verified');
  update_post_meta($entry_id, 'status', 'verified');
  update_post_meta($entry_id, 'payment_reference', sanitize_text_field($reference));
  update_post_meta($entry_id, 'payment_verified_at', current_time('mysql'));
  update_post_meta($entry_id, '_nb_wc_order_id', $order->get_id());
  if (function_exists('nirog_bhumi_send_consultation_invoice')) {
    nirog_bhumi_send_consultation_invoice($entry_id);
  }
}
add_action('woocommerce_payment_complete', 'nirog_bhumi_auto_verify_consultation_payment', 20);

function nirog_bhumi_woocommerce_invoice_email_field($fields, $sent_to_admin, $order) {
  $invoice_number = $order ? $order->get_meta('_nb_invoice_number') : '';
  if ($invoice_number) {
    $fields['nb_invoice_number'] = ['label' => __('Invoice number', 'nirog-bhumi'), 'value' => $invoice_number];
  }
  return $fields;
}
add_filter('woocommerce_email_order_meta_fields', 'nirog_bhumi_woocommerce_invoice_email_field', 10, 3);

function nirog_bhumi_consultation_whatsapp_url($entry_id) {
  $message = 'Hello, I would like to book a 30-minute consultation with Gautam Khandelwal. Please share the payment details with me.';
  return 'https://wa.me/917357542882?text=' . rawurlencode($message);
}

function nirog_bhumi_consultation_payment_setup_error_message($code) {
  $messages = [
    'missing-product' => __('Payment is not set up correctly on our end (the consultation product could not be found). We have been notified - please try again shortly, or contact us directly.', 'nirog-bhumi'),
    'not-purchasable' => __('Payment is not available right now. Please contact us directly and we will get this sorted.', 'nirog-bhumi'),
    'add-to-cart-failed' => __('We could not add the consultation fee to your cart just now. Please try again, or contact us if this keeps happening.', 'nirog-bhumi'),
    'woocommerce-missing' => __('Payment is not available right now. Please contact us directly.', 'nirog-bhumi'),
  ];
  return $messages[$code] ?? '';
}

function nirog_bhumi_render_consultation_payment_actions($entry_id) {
  if (!$entry_id) {
    return '<p>' . esc_html__('Please complete the consultation form to continue.', 'nirog-bhumi') . '</p>';
  }
  $status = (string) get_post_meta($entry_id, 'payment_status', true);
  $status_url = nirog_bhumi_consultation_status_url($entry_id);
  if ($status === 'verified') {
    return '<a class="pill primary" href="' . esc_url($status_url) . '">' . esc_html__('View consultation status', 'nirog-bhumi') . '</a>';
  }
  $setup_error = isset($_GET['payment_setup']) ? sanitize_key(wp_unslash($_GET['payment_setup'])) : '';
  $setup_message = $setup_error ? nirog_bhumi_consultation_payment_setup_error_message($setup_error) : '';
  $checkout_url = nirog_bhumi_consultation_checkout_url();
  if ($checkout_url) {
    $retry_notice = $setup_message ? '<p class="payment-error">' . esc_html($setup_message) . '</p>' : '';
    return $retry_notice . '<a class="pill primary" href="' . esc_url($checkout_url) . '">' . esc_html__('Pay Rs. 590 securely', 'nirog-bhumi') . '</a>';
  }
  $message = $setup_message ?: __('Payment is not available right now. Please contact us at priyanshu@nirogbhumi.com.', 'nirog-bhumi');
  return '<p class="payment-error">' . esc_html($message) . '</p>';
}

function nirog_bhumi_consultation_edit_url() {
  $entry_id = !empty($_COOKIE['nb_consultation_entry']) ? absint(wp_unslash($_COOKIE['nb_consultation_entry'])) : 0;
  if (!$entry_id || empty($_COOKIE['nb_consultation_edit_token'])) {
    return home_url('/consultation/#consultation-form');
  }
  return add_query_arg(['edit_consultation' => '1', 'entry' => $entry_id], home_url('/consultation/')) . '#consultation-form';
}

function nirog_bhumi_consultation_edit_data() {
  $entry_id = nirog_bhumi_consultation_edit_entry();
  if (!$entry_id) {
    return [];
  }
  $keys = ['name', 'email', 'country_code', 'phone', 'age', 'billing_address', 'billing_city', 'billing_state', 'billing_state_code', 'billing_postcode', 'billing_country', 'customer_gstin', 'concern', 'fasting', 'postmeal', 'hba1c', 'bp', 'height', 'body', 'medicines', 'conditions', 'food', 'lifestyle', 'goal', 'consultation_disclaimer', 'data_processing_consent', 'followup_consent'];
  $data = ['consultation_entry_id' => $entry_id];
  foreach ($keys as $key) {
    $data[$key] = (string) get_post_meta($entry_id, $key, true);
  }
  return $data;
}

function nirog_bhumi_ajax_consultation_edit_data() {
  nocache_headers();
  $data = nirog_bhumi_consultation_edit_data();
  if (!$data) {
    wp_send_json_error(['message' => __('This edit link has expired. Please complete the form again.', 'nirog-bhumi')], 403);
  }
  wp_send_json_success($data);
}
add_action('wp_ajax_nopriv_nirog_consultation_edit_data', 'nirog_bhumi_ajax_consultation_edit_data');
add_action('wp_ajax_nirog_consultation_edit_data', 'nirog_bhumi_ajax_consultation_edit_data');

function nirog_bhumi_handle_consultation_form() {
  if (!isset($_POST['nirog_consultation_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nirog_consultation_nonce'])), 'nirog_consultation_submit')) {
    wp_die(esc_html__('Security check failed. Please go back and submit the consultation form again.', 'nirog-bhumi'));
  }

  $name = nirog_bhumi_clean_field('name');
  $email = sanitize_email(nirog_bhumi_clean_field('email'));
  $country_code = nirog_bhumi_clean_field('country_code');
  $country_code = nirog_bhumi_normalize_country_code($country_code);
  $phone = nirog_bhumi_clean_field('phone');

  if (!$name || !$email || !$phone) {
    wp_safe_redirect(add_query_arg('consultation_error', 'missing', wp_get_referer() ?: home_url('/consultation/')));
    exit;
  }

  $post_id = nirog_bhumi_consultation_edit_entry();
  $is_update = (bool) $post_id;
  $post_data = [
    'post_type' => 'nb_consultation',
    'post_status' => 'private',
    'post_title' => sprintf('%s - %s', $name, current_time('d M Y H:i')),
  ];
  if ($is_update) {
    $post_data['ID'] = $post_id;
    $post_id = wp_update_post($post_data, true);
  } else {
    $post_id = wp_insert_post($post_data, true);
  }

  if (is_wp_error($post_id) || !$post_id) {
    wp_die(esc_html__('Could not save the consultation request. Please try again.', 'nirog-bhumi'));
  }

  $fields = [
    'name' => $name,
    'email' => $email,
    'country_code' => $country_code,
    'phone' => $phone,
    'age' => nirog_bhumi_clean_field('age'),
    'billing_address' => nirog_bhumi_clean_field('billing_address'),
    'billing_city' => nirog_bhumi_clean_field('billing_city'),
    'billing_state' => nirog_bhumi_clean_field('billing_state'),
    'billing_state_code' => str_pad(substr(preg_replace('/\D/', '', nirog_bhumi_clean_field('billing_state_code')), 0, 2), 2, '0', STR_PAD_LEFT),
    'billing_postcode' => nirog_bhumi_clean_field('billing_postcode'),
    'billing_country' => nirog_bhumi_clean_field('billing_country') ?: 'India',
    'customer_gstin' => strtoupper(nirog_bhumi_clean_field('customer_gstin')),
    'concern' => nirog_bhumi_clean_field('concern'),
    'fasting' => nirog_bhumi_clean_field('fasting'),
    'postmeal' => nirog_bhumi_clean_field('postmeal'),
    'hba1c' => nirog_bhumi_clean_field('hba1c'),
    'bp' => nirog_bhumi_clean_field('bp'),
    'height' => nirog_bhumi_clean_field('height'),
    'body' => nirog_bhumi_clean_field('body'),
    'medicines' => nirog_bhumi_clean_textarea('medicines'),
    'conditions' => nirog_bhumi_clean_textarea('conditions'),
    'food' => nirog_bhumi_clean_textarea('food'),
    'lifestyle' => nirog_bhumi_clean_textarea('lifestyle'),
    'goal' => nirog_bhumi_clean_textarea('goal'),
    'consultation_disclaimer' => isset($_POST['consultation_disclaimer']) ? 'yes' : 'no',
    'contact_data_consent' => isset($_POST['contact_data_consent']) ? 'yes' : 'no',
    'data_processing_consent' => isset($_POST['data_processing_consent']) ? 'yes' : 'no',
    'followup_consent' => isset($_POST['followup_consent']) ? 'yes' : 'no',
  ];

  foreach ($fields as $key => $value) {
    // Billing details come from the checkout. A form without them leaves them be.
    if ((0 === strpos($key, 'billing_') || 'customer_gstin' === $key) && !isset($_POST[$key])) {
      continue;
    }
    update_post_meta($post_id, $key, $value);
  }
  if (!$is_update && !get_post_meta($post_id, 'payment_status', true)) {
    update_post_meta($post_id, 'payment_status', 'pending');
  }

  if (!empty($_FILES['reports']['name'][0])) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $attachment_ids = (array) get_post_meta($post_id, 'report_attachment_ids', true);
    foreach ($_FILES['reports']['name'] as $index => $filename) {
      if (!$filename) {
        continue;
      }
      $file = [
        'name' => $_FILES['reports']['name'][$index],
        'type' => $_FILES['reports']['type'][$index],
        'tmp_name' => $_FILES['reports']['tmp_name'][$index],
        'error' => $_FILES['reports']['error'][$index],
        'size' => $_FILES['reports']['size'][$index],
      ];
      $_FILES['nb_report_upload'] = $file;
      $attachment_id = media_handle_upload('nb_report_upload', $post_id);
      if (!is_wp_error($attachment_id)) {
        $attachment_ids[] = $attachment_id;
      }
    }
    if ($attachment_ids) {
      update_post_meta($post_id, 'report_attachment_ids', $attachment_ids);
    }
  }

  $lead_recipients = nirog_bhumi_lead_notification_recipients();
  if ($lead_recipients) {
    $subject = $is_update ? __('Updated consultation response - %s', 'nirog-bhumi') : __('New consultation request - %s', 'nirog-bhumi');
    wp_mail($lead_recipients, sprintf($subject, $name), sprintf("Name: %s
Email: %s
Phone: %s %s
Concern: %s

View in WordPress dashboard: %s", $name, $email, $country_code, $phone, $fields['concern'], admin_url('post.php?post=' . $post_id . '&action=edit')));
  }

  $prefill = [
    'name' => $name,
    'email' => $email,
    'country_code' => $country_code,
    'phone' => $phone,
  ];
  $cookie_value = rawurlencode(base64_encode(wp_json_encode($prefill)));
  $edit_token = !empty($_COOKIE['nb_consultation_edit_token']) && $is_update ? sanitize_text_field(wp_unslash($_COOKIE['nb_consultation_edit_token'])) : wp_generate_password(32, false, false);
  if (!$is_update) {
    update_post_meta($post_id, '_nb_edit_token_hash', wp_hash_password($edit_token));
  }
  setcookie('nb_consultation_entry', (string) $post_id, time() + DAY_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);
  setcookie('nb_consultation_prefill', $cookie_value, time() + DAY_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);
  setcookie('nb_consultation_edit_token', $edit_token, time() + DAY_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);

  // Two forms now share this one handler: the short "name, email, phone"
  // form on /consultation/ (stage "contact", the default - goes to
  // payment, exactly as before this was split into two forms), and the
  // fuller health/lifestyle form shown on /consultation-calendar/ after
  // payment is verified (stage "details" - goes back to that same page
  // instead of to payment, since payment is already done by then).
  $stage = nirog_bhumi_clean_field('nb_form_stage') ?: 'contact';
  if ('details' === $stage) {
    wp_safe_redirect(add_query_arg(['details_saved' => '1'], nirog_bhumi_consultation_calendar_url()));
    exit;
  }

  wp_safe_redirect(add_query_arg([
    'consultation_saved' => '1',
    'entry' => $post_id,
  ], home_url('/consultation-payment/')));
  exit;
}
add_action('admin_post_nopriv_nirog_consultation_submit', 'nirog_bhumi_handle_consultation_form');
add_action('admin_post_nirog_consultation_submit', 'nirog_bhumi_handle_consultation_form');

function nirog_bhumi_get_consultation_prefill() {
  $entry_id = nirog_bhumi_consultation_cookie_entry();
  if ($entry_id) {
    return [
      'name' => (string) get_post_meta($entry_id, 'name', true),
      'email' => (string) get_post_meta($entry_id, 'email', true),
      'phone' => (string) get_post_meta($entry_id, 'phone', true),
    ];
  }
  if (empty($_COOKIE['nb_consultation_prefill'])) {
    return [];
  }
  $decoded = json_decode(base64_decode(rawurldecode(wp_unslash($_COOKIE['nb_consultation_prefill']))), true);
  return is_array($decoded) ? $decoded : [];
}

function nirog_bhumi_prefill_checkout_value($value, $input) {
  if ($value || !nirog_bhumi_cart_is_consultation_only()) {
    return $value;
  }
  $prefill = nirog_bhumi_get_consultation_prefill();
  if (!$prefill) {
    return $value;
  }
  if ($input === 'billing_email' && !empty($prefill['email'])) {
    return $prefill['email'];
  }
  if ($input === 'billing_phone' && !empty($prefill['phone'])) {
    return $prefill['phone'];
  }
  if ($input === 'billing_first_name' && !empty($prefill['name'])) {
    $parts = preg_split('/\s+/', trim($prefill['name']));
    return $parts ? $parts[0] : $value;
  }
  if ($input === 'billing_last_name' && !empty($prefill['name'])) {
    $parts = preg_split('/\s+/', trim($prefill['name']));
    if (count($parts) > 1) {
      array_shift($parts);
      return implode(' ', $parts);
    }
  }
  return $value;
}
add_filter('woocommerce_checkout_get_value', 'nirog_bhumi_prefill_checkout_value', 10, 2);

function nirog_bhumi_order_has_consultation_product($order) {
  if (!$order || !is_a($order, 'WC_Order')) {
    return false;
  }
  $product_id = nirog_bhumi_consultation_product_id();
  if (!$product_id) {
    return false;
  }
  foreach ($order->get_items() as $item) {
    if ((int) $item->get_product_id() === $product_id) {
      return true;
    }
  }
  return false;
}

function nirog_bhumi_attach_consultation_entry_to_order($order, $data) {
  if (!is_a($order, 'WC_Order') || !function_exists('WC') || !WC()->cart) {
    return;
  }
  $product_id = nirog_bhumi_consultation_product_id();
  if (!$product_id) {
    return;
  }
  $has_consultation = false;
  foreach (WC()->cart->get_cart() as $cart_item) {
    if (!empty($cart_item['product_id']) && (int) $cart_item['product_id'] === $product_id) {
      $has_consultation = true;
      break;
    }
  }
  if (!$has_consultation) {
    return;
  }
  $entry_id = nirog_bhumi_consultation_cookie_entry();
  if ($entry_id) {
    $order->update_meta_data('_nb_consultation_entry_id', $entry_id);
    nirog_bhumi_save_consultation_billing($entry_id, $order);
  }
}

/** Copies the checkout address to the booking, where its invoice reads it. */
function nirog_bhumi_save_consultation_billing($entry_id, $order) {
  $country = $order->get_billing_country() ?: 'IN';
  $state = $order->get_billing_state();
  $states = (array) (WC()->countries->get_states($country) ?: []);
  $codes = nirog_bhumi_india_gst_state_codes();
  $gstin = strtoupper(preg_replace('/\s+/', '', sanitize_text_field(wp_unslash($_POST['billing_gstin'] ?? ''))));
  $order->update_meta_data('_nb_customer_gstin', $gstin);
  $values = [
    'billing_address' => $order->get_billing_address_1(),
    'billing_city' => $order->get_billing_city(),
    'billing_state' => html_entity_decode($states[$state] ?? $state, ENT_QUOTES, 'UTF-8'),
    'billing_state_code' => 'IN' === $country ? ($codes[$state] ?? '') : '97',
    'billing_postcode' => $order->get_billing_postcode(),
    'billing_country' => html_entity_decode(WC()->countries->get_countries()[$country] ?? $country, ENT_QUOTES, 'UTF-8'),
    'customer_gstin' => $gstin,
  ];
  foreach ($values as $key => $value) {
    update_post_meta($entry_id, $key, $value);
  }
}
add_action('woocommerce_checkout_create_order', 'nirog_bhumi_attach_consultation_entry_to_order', 10, 2);

/**
 * A broken consultation payment setup (deleted product, wrong ID, etc.)
 * silently blocks every booking on the site until someone happens to
 * notice - so the first time it happens, email the admin immediately
 * instead of only showing the customer an error. Rate-limited to once per
 * hour per reason so a stuck setting does not spam the inbox on every
 * retry.
 */
function nirog_bhumi_alert_admin_consultation_payment_broken($reason) {
  $throttle_key = 'nirog_bhumi_consultation_payment_alert_' . $reason;
  if (get_transient($throttle_key)) {
    return;
  }
  set_transient($throttle_key, 1, HOUR_IN_SECONDS);
  $admin_email = get_option('admin_email');
  if (!$admin_email) {
    return;
  }
  wp_mail(
    $admin_email,
    __('Consultation payment is broken on the website', 'nirog-bhumi'),
    sprintf(
      "A visitor just tried to pay for a consultation and it failed: %s\n\nCheck Settings > Nirog Bhumi (consultation_product_id) and the product itself in WooCommerce > Products.\n\nThis will block every consultation booking until fixed.",
      $reason
    )
  );
}

function nirog_bhumi_maybe_start_consultation_checkout() {
  if (empty($_GET['nb_start_consultation_checkout'])) {
    return;
  }
  if (!nirog_bhumi_consultation_cookie_entry()) {
    wp_safe_redirect(add_query_arg('consultation_step', 'form-required', home_url('/consultation/#consultation-form')));
    exit;
  }
  if (!function_exists('WC') || !function_exists('wc_get_checkout_url')) {
    nirog_bhumi_alert_admin_consultation_payment_broken('woocommerce-missing');
    wp_safe_redirect(add_query_arg('payment_setup', 'woocommerce-missing', home_url('/consultation-payment/')));
    exit;
  }
  $product_id = nirog_bhumi_consultation_product_id();
  if (!$product_id) {
    nirog_bhumi_alert_admin_consultation_payment_broken('missing-product (not set in Settings)');
    wp_safe_redirect(add_query_arg('payment_setup', 'missing-product', home_url('/consultation-payment/')));
    exit;
  }
  // The ID in Settings can go stale (product deleted, moved to trash, or
  // never published) without anything else noticing, since nothing reads
  // it until a customer actually clicks Pay. Check it here instead of
  // letting WC()->cart->add_to_cart() fail silently below and sending the
  // customer to a checkout page with nothing in the cart.
  $consultation_product = wc_get_product($product_id);
  if (!$consultation_product || !$consultation_product->exists() || 'publish' !== $consultation_product->get_status()) {
    nirog_bhumi_alert_admin_consultation_payment_broken('missing-product (ID ' . $product_id . ' does not exist or is not published)');
    wp_safe_redirect(add_query_arg('payment_setup', 'missing-product', home_url('/consultation-payment/')));
    exit;
  }
  if (!$consultation_product->is_purchasable()) {
    nirog_bhumi_alert_admin_consultation_payment_broken('not-purchasable (product ID ' . $product_id . ')');
    wp_safe_redirect(add_query_arg('payment_setup', 'not-purchasable', home_url('/consultation-payment/')));
    exit;
  }
  if (null === WC()->cart) {
    wc_load_cart();
  }
  $prefill = nirog_bhumi_get_consultation_prefill();
  if (WC()->customer && $prefill) {
    $parts = preg_split('/\s+/', trim($prefill['name'] ?? ''));
    $first_name = $parts ? array_shift($parts) : '';
    WC()->customer->set_billing_first_name($first_name);
    WC()->customer->set_billing_last_name($parts ? implode(' ', $parts) : '');
    WC()->customer->set_billing_email($prefill['email'] ?? '');
    WC()->customer->set_billing_phone($prefill['phone'] ?? '');
    WC()->customer->save();
  }
  $settings = nirog_bhumi_get_settings();
  if (!empty($settings['consultation_clear_cart']) && $settings['consultation_clear_cart'] === 'yes') {
    WC()->cart->empty_cart();
  }
  $cart_id = WC()->cart->generate_cart_id($product_id);
  $already_in_cart = (bool) WC()->cart->find_product_in_cart($cart_id);
  $added = $already_in_cart ? true : WC()->cart->add_to_cart($product_id, 1);
  if (!$added) {
    // add_to_cart() already queued a wc_add_notice() explaining why (out of
    // stock, etc.) - land back on the payment page instead of an empty
    // checkout so that notice is actually visible to the customer.
    nirog_bhumi_alert_admin_consultation_payment_broken('add-to-cart-failed (product ID ' . $product_id . ')');
    wp_safe_redirect(add_query_arg('payment_setup', 'add-to-cart-failed', home_url('/consultation-payment/')));
    exit;
  }
  $checkout_id = nirog_bhumi_ensure_checkout_page();
  $checkout_url = $checkout_id ? get_permalink($checkout_id) : wc_get_checkout_url();
  wp_safe_redirect($checkout_url);
  exit;
}
add_action('template_redirect', 'nirog_bhumi_maybe_start_consultation_checkout', 5);

function nirog_bhumi_paid_consultation_order_from_request() {
  if (empty($_GET['order']) || empty($_GET['key']) || !function_exists('wc_get_order')) {
    return false;
  }
  $order = wc_get_order(absint(wp_unslash($_GET['order'])));
  $key = sanitize_text_field(wp_unslash($_GET['key']));
  if (!$order || !hash_equals((string) $order->get_order_key(), $key)) {
    return false;
  }
  if (!$order->is_paid()) {
    return false;
  }
  return nirog_bhumi_order_has_consultation_product($order) ? $order : false;
}

function nirog_bhumi_protect_consultation_flow() {
  if (is_admin() || current_user_can('manage_woocommerce')) {
    return;
  }
  if (is_page('consultation-payment') && !nirog_bhumi_consultation_cookie_entry()) {
    wp_safe_redirect(add_query_arg('consultation_step', 'form-required', home_url('/consultation/#consultation-form')));
    exit;
  }
  if (function_exists('is_checkout') && is_checkout() && !is_wc_endpoint_url('order-received') && nirog_bhumi_cart_is_consultation_only() && !nirog_bhumi_consultation_cookie_entry()) {
    WC()->cart->empty_cart();
    wp_safe_redirect(add_query_arg('consultation_step', 'form-required', home_url('/consultation/#consultation-form')));
    exit;
  }
  if (is_page('consultation-calendar')) {
    $has_paid_order = (bool) nirog_bhumi_paid_consultation_order_from_request();
    $cookie_entry = nirog_bhumi_consultation_cookie_entry();
    $entry_verified = $cookie_entry && get_post_meta($cookie_entry, 'payment_status', true) === 'verified';
    if (!$has_paid_order && !$entry_verified) {
      wp_safe_redirect(add_query_arg('consultation_step', 'payment-required', home_url('/consultation/')));
      exit;
    }
    nocache_headers();
  }
}
add_action('template_redirect', 'nirog_bhumi_protect_consultation_flow', 12);

function nirog_bhumi_maybe_redirect_consultation_to_calendar() {
  if (!function_exists('is_wc_endpoint_url') || !is_wc_endpoint_url('order-received')) {
    return;
  }
  $order_id = absint(get_query_var('order-received'));
  if (!$order_id) {
    return;
  }
  $order = wc_get_order($order_id);
  if (!$order || !nirog_bhumi_order_has_consultation_product($order)) {
    return;
  }
  if (!$order->is_paid() && !in_array($order->get_status(), ['processing', 'completed'], true)) {
    return;
  }
  $calendar_url = nirog_bhumi_consultation_calendar_url();
  if (!$calendar_url) {
    return;
  }
  wp_safe_redirect(add_query_arg([
    'booking' => 'paid',
    'order' => $order_id,
    'key' => $order->get_order_key(),
  ], $calendar_url));
  exit;
}
add_action('template_redirect', 'nirog_bhumi_maybe_redirect_consultation_to_calendar', 20);

function nirog_bhumi_consultation_metaboxes() {
  add_meta_box('nb_consultation_details', __('Consultation Details', 'nirog-bhumi'), 'nirog_bhumi_render_consultation_metabox', 'nb_consultation', 'normal', 'high');
  add_meta_box('nb_consultation_booking', __('Payment and Appointment', 'nirog-bhumi'), 'nirog_bhumi_render_consultation_booking_metabox', 'nb_consultation', 'side', 'high');
  add_meta_box('nb_consultation_privacy', __('Privacy and Erasure', 'nirog-bhumi'), 'nirog_bhumi_render_consultation_privacy_metabox', 'nb_consultation', 'side', 'default');
}
add_action('add_meta_boxes', 'nirog_bhumi_consultation_metaboxes');

function nirog_bhumi_render_consultation_metabox($post) {
  $fields = [
    'name' => 'Name',
    'email' => 'Email',
    'country_code' => 'Country code',
    'phone' => 'Phone / WhatsApp',
    'age' => 'Age',
    'billing_address' => 'Billing address',
    'billing_city' => 'Billing city',
    'billing_state' => 'Billing state',
    'billing_state_code' => 'State code',
    'billing_postcode' => 'Postal code',
    'billing_country' => 'Country',
    'customer_gstin' => 'Customer GSTIN',
    'concern' => 'Primary concern',
    'fasting' => 'Fasting sugar',
    'postmeal' => 'Post-meal sugar',
    'hba1c' => 'HbA1c',
    'bp' => 'Blood pressure',
    'height' => 'Height',
    'body' => 'Weight / waist',
    'medicines' => 'Current medication or insulin',
    'conditions' => 'Other health conditions',
    'food' => 'Food routine',
    'lifestyle' => 'Sleep, stress and activity',
    'goal' => 'Main goal',
    'consultation_disclaimer' => 'Consultation disclaimer',
    'data_processing_consent' => 'Data consent',
    'followup_consent' => 'Follow-up consent',
  ];
  echo '<div class="nb-admin-details">';
  foreach ($fields as $key => $label) {
    $value = get_post_meta($post->ID, $key, true);
    echo '<p><strong>' . esc_html($label) . ':</strong><br>' . nl2br(esc_html($value ?: '-')) . '</p>';
  }
  $attachments = (array) get_post_meta($post->ID, 'report_attachment_ids', true);
  if ($attachments) {
    echo '<p><strong>' . esc_html__('Uploaded reports:', 'nirog-bhumi') . '</strong><br>';
    foreach ($attachments as $attachment_id) {
      echo '<a href="' . esc_url(wp_get_attachment_url($attachment_id)) . '" target="_blank" rel="noopener">' . esc_html(get_the_title($attachment_id)) . '</a><br>';
    }
    echo '</p>';
  }
  echo '</div>';
}

function nirog_bhumi_render_consultation_booking_metabox($post) {
  wp_nonce_field('nirog_consultation_booking_save', 'nirog_consultation_booking_nonce');
  $status = get_post_meta($post->ID, 'payment_status', true) ?: 'pending';
  $reference = nirog_bhumi_consultation_reference($post->ID);
  $payment_reference = (string) get_post_meta($post->ID, 'payment_reference', true);
  $slot_date = (string) get_post_meta($post->ID, 'slot_date', true);
  $slot_time = (string) get_post_meta($post->ID, 'slot_time', true);
  $meeting_details = (string) get_post_meta($post->ID, 'meeting_details', true);
  $meeting_url = (string) get_post_meta($post->ID, 'meeting_url', true);
  $invoice_number = (string) get_post_meta($post->ID, 'invoice_number', true);
  $invoice_sent_at = (string) get_post_meta($post->ID, 'invoice_sent_at', true);
  $invoice_error = (string) get_post_meta($post->ID, 'invoice_error', true);
  $invoice_action_url = wp_nonce_url(admin_url('admin-post.php?action=nirog_retry_invoice&post_id=' . $post->ID), 'nirog_retry_invoice_' . $post->ID);
  ?>
  <div class="nb-booking-admin">
    <p><strong><?php esc_html_e('Reference', 'nirog-bhumi'); ?></strong><br><?php echo esc_html($reference); ?></p>
    <p><label for="nb-payment-status"><strong><?php esc_html_e('Payment status', 'nirog-bhumi'); ?></strong></label><br>
      <select id="nb-payment-status" name="nb_payment_status" style="width:100%"><option value="pending" <?php selected($status, 'pending'); ?>><?php esc_html_e('Pending', 'nirog-bhumi'); ?></option><option value="verified" <?php selected($status, 'verified'); ?>><?php esc_html_e('Verified', 'nirog-bhumi'); ?></option></select></p>
    <p><label for="nb-payment-reference"><strong><?php esc_html_e('Payment reference', 'nirog-bhumi'); ?></strong></label><input id="nb-payment-reference" name="nb_payment_reference" type="text" value="<?php echo esc_attr($payment_reference); ?>" style="width:100%"></p>
    <p><label for="nb-slot-date"><strong><?php esc_html_e('Consultation date', 'nirog-bhumi'); ?></strong></label><input id="nb-slot-date" name="nb_slot_date" type="date" value="<?php echo esc_attr($slot_date); ?>" style="width:100%"></p>
    <p><label for="nb-slot-time"><strong><?php esc_html_e('Consultation time', 'nirog-bhumi'); ?></strong></label><input id="nb-slot-time" name="nb_slot_time" type="time" value="<?php echo esc_attr($slot_time); ?>" style="width:100%"></p>
    <p><label for="nb-meeting-details"><strong><?php esc_html_e('Meeting details', 'nirog-bhumi'); ?></strong></label><textarea id="nb-meeting-details" name="nb_meeting_details" rows="3" style="width:100%"><?php echo esc_textarea($meeting_details); ?></textarea></p>
    <p><label for="nb-meeting-url"><strong><?php esc_html_e('Meeting link', 'nirog-bhumi'); ?></strong></label><input id="nb-meeting-url" name="nb_meeting_url" type="url" value="<?php echo esc_attr($meeting_url); ?>" style="width:100%"></p>
    <?php if ($invoice_number) : ?><p><strong><?php esc_html_e('Invoice', 'nirog-bhumi'); ?></strong><br><?php echo esc_html($invoice_number); ?><?php if (get_post_meta($post->ID, '_nb_test_invoice', true) === 'yes') : ?> <em><?php esc_html_e('(test)', 'nirog-bhumi'); ?></em><?php endif; ?></p><p class="description"><?php esc_html_e('Issued invoice numbers are permanent and cannot be reused.', 'nirog-bhumi'); ?></p><?php endif; ?>
    <?php if ($invoice_sent_at) : ?><p style="color:#22712f"><strong><?php esc_html_e('Invoice email sent', 'nirog-bhumi'); ?></strong><br><?php echo esc_html($invoice_sent_at); ?></p><?php endif; ?>
    <?php if ($invoice_error) : ?><div style="padding:10px;border-left:4px solid #b32d2e;background:#fff1f0"><strong><?php esc_html_e('Invoice error', 'nirog-bhumi'); ?></strong><br><?php echo esc_html($invoice_error); ?></div><?php endif; ?>
    <p><a class="button button-primary" href="<?php echo esc_url($invoice_action_url); ?>"><?php echo esc_html($status === 'verified' ? ($invoice_sent_at ? __('Generate and resend invoice', 'nirog-bhumi') : __('Generate and send invoice', 'nirog-bhumi')) : __('Verify payment, generate and send', 'nirog-bhumi')); ?></a></p>
    <?php if ($status === 'verified' && $invoice_number) : ?><p><a class="button" href="<?php echo esc_url(nirog_bhumi_consultation_pdf_url($post->ID)); ?>"><?php esc_html_e('Download invoice PDF', 'nirog-bhumi'); ?></a></p><?php endif; ?>
    <p><a href="<?php echo esc_url(nirog_bhumi_consultation_status_url($post->ID)); ?>" target="_blank" rel="noopener"><?php esc_html_e('Open customer status page', 'nirog-bhumi'); ?></a></p>
    <?php
    $takeaway_status = (string) get_post_meta($post->ID, 'takeaway_email_sent_status', true);
    $takeaway_sent_at = (string) get_post_meta($post->ID, 'takeaway_email_sent_at', true);
    $takeaway_scheduled = (string) get_post_meta($post->ID, 'takeaway_email_scheduled_time', true);
    $takeaway_url = wp_nonce_url(admin_url('admin-post.php?action=nirog_send_takeaway&entry=' . $post->ID), 'nirog_send_takeaway_' . $post->ID);
    ?>
    <hr>
    <p><strong><?php esc_html_e('Takeaway email', 'nirog-bhumi'); ?></strong><br>
      <?php echo esc_html($takeaway_status ? ucfirst($takeaway_status) : __('Not scheduled', 'nirog-bhumi')); ?>
      <?php if ($takeaway_scheduled && $takeaway_status !== 'sent') : ?><br><span class="description"><?php esc_html_e('Scheduled for', 'nirog-bhumi'); ?>: <?php echo esc_html($takeaway_scheduled); ?></span><?php endif; ?>
      <?php if ($takeaway_sent_at) : ?><br><span class="description" style="color:#22712f"><?php esc_html_e('Sent at', 'nirog-bhumi'); ?>: <?php echo esc_html($takeaway_sent_at); ?></span><?php endif; ?>
    </p>
    <p><a class="button" href="<?php echo esc_url($takeaway_url); ?>"><?php echo esc_html($takeaway_sent_at ? __('Resend takeaway email now', 'nirog-bhumi') : __('Send takeaway email now', 'nirog-bhumi')); ?></a></p>
    <p class="description"><?php esc_html_e('Sends the booklet + feedback email immediately. Mark payment Verified and Update the entry first.', 'nirog-bhumi'); ?></p>
  </div>
  <?php
}

function nirog_bhumi_send_consultation_invoice($post_id) {
  update_post_meta($post_id, 'invoice_generation_attempted_at', current_time('mysql'));
  $email = sanitize_email((string) get_post_meta($post_id, 'email', true));
  if (!$email) {
    update_post_meta($post_id, 'invoice_error', __('A valid customer email address is required before the invoice can be sent.', 'nirog-bhumi'));
    return false;
  }
  $name = (string) get_post_meta($post_id, 'name', true);
  $invoice_number = nirog_bhumi_assign_sequential_invoice_number($post_id);
  if (!$invoice_number) {
    update_post_meta($post_id, 'invoice_error', __('Invoice number could not be allocated.', 'nirog-bhumi'));
    return false;
  }
  $verified_at = (string) get_post_meta($post_id, 'payment_verified_at', true);
  $slot_date = (string) get_post_meta($post_id, 'slot_date', true);
  $slot_time = (string) get_post_meta($post_id, 'slot_time', true);
  $status_url = nirog_bhumi_consultation_status_url($post_id);
  $invoice_url = nirog_bhumi_consultation_invoice_url($post_id);
  $invoice_data = function_exists('nirog_bhumi_consultation_invoice_data') ? nirog_bhumi_consultation_invoice_data($post_id) : ['total' => 500];
  $pdf_path = function_exists('nirog_bhumi_create_consultation_invoice_pdf') ? nirog_bhumi_create_consultation_invoice_pdf($post_id, true) : '';
  if (!$pdf_path || !is_readable($pdf_path)) {
    update_post_meta($post_id, 'invoice_error', __('Invoice PDF could not be generated. Check invoice settings and file permissions.', 'nirog-bhumi'));
    return false;
  }
  update_post_meta($post_id, 'invoice_pdf_generated_at', current_time('mysql'));
  $calendar_url = function_exists('nirog_bhumi_consultation_calendar_url') ? nirog_bhumi_consultation_calendar_url() : home_url('/consultation-calendar/');
  $slot_line = $slot_date
    ? '<p><strong>Consultation:</strong> ' . esc_html(nirog_bhumi_local_date(get_option('date_format'), $slot_date)) . ($slot_time ? ' at ' . esc_html(nirog_bhumi_local_date(get_option('time_format'), $slot_date . ' ' . $slot_time)) : '') . ' IST</p>'
    : '<p><strong>Next step:</strong> <a href="' . esc_url($calendar_url) . '">Choose your consultation slot</a>.</p>';
  $templates = function_exists('nirog_bhumi_get_email_templates') ? nirog_bhumi_get_email_templates() : [];
  $tokens = [
    'name' => esc_html($name),
    'invoice_number' => esc_html($invoice_number),
    'reference' => esc_html(nirog_bhumi_consultation_reference($post_id)),
    'amount' => esc_html(number_format((float) $invoice_data['total'], 2)),
    'payment_date' => esc_html($verified_at ? nirog_bhumi_local_date(get_option('date_format'), $verified_at) : wp_date(get_option('date_format'))),
    'slot_line' => $slot_line,
    'invoice_url' => esc_url($invoice_url),
    'status_url' => esc_url($status_url),
  ];
  $subject_template = $templates['consultation_subject'] ?? 'Payment confirmed - {{invoice_number}}';
  $body_template = $templates['consultation_body'] ?? '';
  $subject = function_exists('nirog_bhumi_render_email_template') ? nirog_bhumi_render_email_template($subject_template, $tokens) : sprintf(__('Payment confirmed - %s', 'nirog-bhumi'), $invoice_number);
  $body = '<div style="font-family:Arial,sans-serif;max-width:640px;margin:auto;color:#263126">' . (function_exists('nirog_bhumi_render_email_template') ? nirog_bhumi_render_email_template($body_template, $tokens) : '') . '</div>';
  $attachments = [$pdf_path];
  $sent = wp_mail($email, $subject, $body, ['Content-Type: text/html; charset=UTF-8'], $attachments);
  if ($sent) {
    update_post_meta($post_id, 'invoice_sent_at', current_time('mysql'));
    delete_post_meta($post_id, 'invoice_error');
    delete_option('nirog_bhumi_last_mail_error');
    delete_option('nirog_bhumi_last_mail_error_at');
  } else {
    $last_error = get_option('nirog_bhumi_last_mail_error');
    update_post_meta($post_id, 'invoice_error', $last_error ? $last_error : __('WordPress could not send the invoice email. Configure authenticated SMTP and use Generate and send to retry.', 'nirog-bhumi'));
  }
  return $sent;
}

function nirog_bhumi_save_consultation_booking($post_id) {
  if (!isset($_POST['nirog_consultation_booking_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nirog_consultation_booking_nonce'])), 'nirog_consultation_booking_save')) {
    return;
  }
  if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE || !current_user_can('edit_post', $post_id)) {
    return;
  }
  $old_status = (string) get_post_meta($post_id, 'payment_status', true);
  $status = isset($_POST['nb_payment_status']) && sanitize_key(wp_unslash($_POST['nb_payment_status'])) === 'verified' ? 'verified' : 'pending';
  update_post_meta($post_id, 'payment_status', $status);
  update_post_meta($post_id, 'status', $status);
  update_post_meta($post_id, 'payment_reference', isset($_POST['nb_payment_reference']) ? sanitize_text_field(wp_unslash($_POST['nb_payment_reference'])) : '');
  update_post_meta($post_id, 'slot_date', isset($_POST['nb_slot_date']) ? sanitize_text_field(wp_unslash($_POST['nb_slot_date'])) : '');
  update_post_meta($post_id, 'slot_time', isset($_POST['nb_slot_time']) ? sanitize_text_field(wp_unslash($_POST['nb_slot_time'])) : '');
  update_post_meta($post_id, 'meeting_details', isset($_POST['nb_meeting_details']) ? sanitize_textarea_field(wp_unslash($_POST['nb_meeting_details'])) : '');
  update_post_meta($post_id, 'meeting_url', isset($_POST['nb_meeting_url']) ? esc_url_raw(wp_unslash($_POST['nb_meeting_url'])) : '');
  if ($status === 'verified' && (!$old_status || $old_status !== 'verified')) {
    update_post_meta($post_id, 'payment_verified_at', current_time('mysql'));
  }
  $resend = !empty($_POST['nb_resend_invoice']);
  if ($status === 'verified' && ($old_status !== 'verified' || $resend || !get_post_meta($post_id, 'invoice_sent_at', true))) {
    nirog_bhumi_send_consultation_invoice($post_id);
  }
  if (function_exists('nirog_bhumi_sync_takeaway_schedule_from_entry')) {
    nirog_bhumi_sync_takeaway_schedule_from_entry($post_id);
  }
  if (function_exists('nirog_bhumi_sync_takeaway_schedule_for_entry')) {
    nirog_bhumi_sync_takeaway_schedule_for_entry($post_id);
  }
}
add_action('save_post_nb_consultation', 'nirog_bhumi_save_consultation_booking');
function nirog_bhumi_register_anonymous_health_metrics() {
  register_post_type('nb_health_metric', [
    'labels' => [
      'name' => __('Anonymous Health Metrics', 'nirog-bhumi'),
      'singular_name' => __('Anonymous Health Metric', 'nirog-bhumi'),
      'menu_name' => __('Anonymous Metrics', 'nirog-bhumi'),
    ],
    'public' => false,
    'show_ui' => true,
    'show_in_menu' => 'edit.php?post_type=nb_consultation',
    'supports' => ['title'],
    'capability_type' => 'post',
    'map_meta_cap' => true,
  ]);
}
add_action('init', 'nirog_bhumi_register_anonymous_health_metrics', 25);

function nirog_bhumi_age_band($age) {
  $age = absint($age);
  if (!$age) return 'Not recorded';
  if ($age < 30) return 'Under 30';
  if ($age < 40) return '30-39';
  if ($age < 50) return '40-49';
  if ($age < 60) return '50-59';
  return '60+';
}

function nirog_bhumi_render_consultation_privacy_metabox($post) {
  $status = get_post_meta($post->ID, 'privacy_status', true);
  if ($status === 'anonymised') {
    echo '<p><strong>' . esc_html__('Anonymised', 'nirog-bhumi') . '</strong></p><p>' . esc_html__('Direct identifiers, free-text health notes, access tokens and uploaded reports have been removed.', 'nirog-bhumi') . '</p>';
    return;
  }
  $has_invoice = (bool) get_post_meta($post->ID, 'invoice_number', true);
  echo '<p>' . esc_html__('Creates a separate anonymous metrics record and irreversibly removes identifiable health information and uploaded reports.', 'nirog-bhumi') . '</p>';
  if ($has_invoice) {
    echo '<p><strong>' . esc_html__('Legal invoice hold:', 'nirog-bhumi') . '</strong> ' . esc_html__('The minimum identity and payment fields required for the issued invoice remain restricted in this record. Health details are still removed.', 'nirog-bhumi') . '</p>';
  }
  $confirm_message = esc_js(__('This cannot be undone. An anonymous metrics record will be created and identifiable health data will be erased. Continue?', 'nirog-bhumi'));
  $anonymise_url = wp_nonce_url(
    admin_url('admin-post.php?action=nirog_anonymise_consultation&entry_id=' . $post->ID),
    'nirog_anonymise_consultation_' . $post->ID,
    'nirog_anonymise_nonce'
  );
  echo '<p><a href="' . esc_url($anonymise_url) . '" class="button button-secondary" onclick="return confirm(\'' . $confirm_message . '\');">' . esc_html__('Anonymise health record', 'nirog-bhumi') . '</a></p>';
}

function nirog_bhumi_anonymise_consultation_record() {
  $entry_id = isset($_REQUEST['entry_id']) ? absint($_REQUEST['entry_id']) : 0;
  if (!$entry_id || get_post_type($entry_id) !== 'nb_consultation' || !current_user_can('delete_post', $entry_id)) {
    wp_die(esc_html__('You are not allowed to anonymise this record.', 'nirog-bhumi'));
  }
  check_admin_referer('nirog_anonymise_consultation_' . $entry_id, 'nirog_anonymise_nonce');

  if (get_post_meta($entry_id, 'privacy_status', true) === 'anonymised') {
    wp_safe_redirect(admin_url('post.php?post=' . $entry_id . '&action=edit&nb_privacy=already'));
    exit;
  }

  $created = get_post_time('U', true, $entry_id);
  $quarter = wp_date('Y', $created) . ' Q' . (string) ceil(((int) wp_date('n', $created)) / 3);
  $anonymous_id = wp_insert_post([
    'post_type' => 'nb_health_metric',
    'post_status' => 'private',
    'post_title' => sprintf(__('Anonymous health metrics - %s', 'nirog-bhumi'), $quarter),
  ], true);
  if (is_wp_error($anonymous_id) || !$anonymous_id) {
    wp_die(esc_html__('The anonymous metrics record could not be created. No source data was changed.', 'nirog-bhumi'));
  }

  $metrics = [
    'age_band' => nirog_bhumi_age_band(get_post_meta($entry_id, 'age', true)),
    'concern' => get_post_meta($entry_id, 'concern', true),
    'fasting' => get_post_meta($entry_id, 'fasting', true),
    'postmeal' => get_post_meta($entry_id, 'postmeal', true),
    'hba1c' => get_post_meta($entry_id, 'hba1c', true),
    'bp' => get_post_meta($entry_id, 'bp', true),
    'height' => get_post_meta($entry_id, 'height', true),
    'body' => get_post_meta($entry_id, 'body', true),
    'collection_quarter' => $quarter,
  ];
  foreach ($metrics as $key => $value) {
    if ($value !== '') update_post_meta($anonymous_id, $key, sanitize_text_field((string) $value));
  }
  update_post_meta($anonymous_id, 'anonymised_at', current_time('mysql', true));

  foreach ((array) get_post_meta($entry_id, 'report_attachment_ids', true) as $attachment_id) {
    wp_delete_attachment(absint($attachment_id), true);
  }

  $has_invoice = (bool) get_post_meta($entry_id, 'invoice_number', true);
  $erase_keys = [
    'age', 'concern', 'fasting', 'postmeal', 'hba1c', 'bp', 'height', 'body', 'medicines', 'conditions', 'food', 'lifestyle', 'goal',
    'consultation_disclaimer', 'data_processing_consent', 'followup_consent', 'report_attachment_ids', '_nb_edit_token_hash',
    'status_token_hash', 'appointment_date', 'appointment_time', 'meeting_details', 'meeting_url'
  ];
  if (!$has_invoice) {
    $erase_keys = array_merge($erase_keys, ['name', 'email', 'country_code', 'phone', 'billing_address', 'billing_city', 'billing_state', 'billing_state_code', 'billing_postcode', 'billing_country', 'customer_gstin', 'payment_reference', 'payment_verified_at']);
  }
  foreach ($erase_keys as $key) delete_post_meta($entry_id, $key);

  update_post_meta($entry_id, 'privacy_status', 'anonymised');
  update_post_meta($entry_id, 'anonymised_at', current_time('mysql', true));
  wp_update_post([
    'ID' => $entry_id,
    'post_title' => $has_invoice ? sprintf(__('Restricted invoice record - %s', 'nirog-bhumi'), get_post_meta($entry_id, 'invoice_number', true)) : sprintf(__('Anonymised request - %d', 'nirog-bhumi'), $entry_id),
  ]);

  wp_safe_redirect(admin_url('post.php?post=' . $entry_id . '&action=edit&nb_privacy=done'));
  exit;
}
add_action('admin_post_nirog_anonymise_consultation', 'nirog_bhumi_anonymise_consultation_record');

function nirog_bhumi_anonymous_metric_metaboxes() {
  add_meta_box('nb_anonymous_metric_details', __('Anonymous Health Metrics', 'nirog-bhumi'), function ($post) {
    $labels = ['age_band' => 'Age band', 'concern' => 'Primary concern', 'fasting' => 'Fasting sugar', 'postmeal' => 'Post-meal sugar', 'hba1c' => 'HbA1c', 'bp' => 'Blood pressure', 'height' => 'Height', 'body' => 'Weight / waist', 'collection_quarter' => 'Collection quarter'];
    foreach ($labels as $key => $label) echo '<p><strong>' . esc_html($label) . ':</strong><br>' . esc_html(get_post_meta($post->ID, $key, true) ?: '-') . '</p>';
    echo '<p class="description">' . esc_html__('This record intentionally contains no name, email, phone, files, free-text notes or source-entry identifier.', 'nirog-bhumi') . '</p>';
  }, 'nb_health_metric', 'normal', 'high');
}
add_action('add_meta_boxes', 'nirog_bhumi_anonymous_metric_metaboxes');

function nirog_bhumi_protect_issued_invoice_from_trash($trash, $post) {
  if ($post && $post->post_type === 'nb_consultation' && get_post_meta($post->ID, 'invoice_number', true)) {
    return false;
  }
  return $trash;
}
add_filter('pre_trash_post', 'nirog_bhumi_protect_issued_invoice_from_trash', 10, 2);

function nirog_bhumi_protect_issued_invoice_from_delete($delete, $post) {
  if ($post && $post->post_type === 'nb_consultation' && get_post_meta($post->ID, 'invoice_number', true)) {
    return false;
  }
  return $delete;
}
add_filter('pre_delete_post', 'nirog_bhumi_protect_issued_invoice_from_delete', 10, 2);

function nirog_bhumi_consultation_columns($columns) {
  return [
    'cb' => $columns['cb'],
    'title' => __('Entry', 'nirog-bhumi'),
    'nb_phone' => __('Phone', 'nirog-bhumi'),
    'nb_concern' => __('Concern', 'nirog-bhumi'),
    'nb_payment' => __('Payment', 'nirog-bhumi'),
    'date' => $columns['date'],
  ];
}
add_filter('manage_nb_consultation_posts_columns', 'nirog_bhumi_consultation_columns');

function nirog_bhumi_consultation_column_content($column, $post_id) {
  if ($column === 'nb_phone') {
    echo esc_html(get_post_meta($post_id, 'phone', true));
  }
  if ($column === 'nb_concern') {
    echo esc_html(get_post_meta($post_id, 'concern', true));
  }
  if ($column === 'nb_payment') {
    echo esc_html(get_post_meta($post_id, 'payment_status', true) === 'verified' ? __('Verified', 'nirog-bhumi') : __('Pending', 'nirog-bhumi'));
  }
}
add_action('manage_nb_consultation_posts_custom_column', 'nirog_bhumi_consultation_column_content', 10, 2);

function nirog_bhumi_register_form_entries() {
  register_post_type('nb_form_entry', [
    'labels' => [
      'name' => __('Form Entries', 'nirog-bhumi'),
      'singular_name' => __('Form Entry', 'nirog-bhumi'),
      'menu_name' => __('Form Entries', 'nirog-bhumi'),
    ],
    'public' => false,
    'show_ui' => true,
    'show_in_menu' => true,
    'menu_icon' => 'dashicons-feedback',
    'supports' => ['title'],
  ]);
}
add_action('init', 'nirog_bhumi_register_form_entries');

function nirog_bhumi_handle_form_entry() {
  if (!isset($_POST['nirog_form_entry_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nirog_form_entry_nonce'])), 'nirog_form_entry_submit')) {
    wp_die(esc_html__('Security check failed. Please go back and submit the form again.', 'nirog-bhumi'));
  }

  if (nirog_bhumi_clean_field('data_consent') !== 'yes') {
    wp_die(esc_html__('Please go back and tick the data protection box, so that we may keep your details.', 'nirog-bhumi'), '', ['response' => 400, 'back_link' => true]);
  }

  $form_type = nirog_bhumi_clean_field('form_type') ?: 'Website form';
  $name = nirog_bhumi_clean_field('name');
  $email = sanitize_email(nirog_bhumi_clean_field('email'));
  $country_code = nirog_bhumi_clean_field('country_code');
  $country_code = nirog_bhumi_normalize_country_code($country_code);
  $phone = nirog_bhumi_clean_field('phone');
  $title_name = $name ?: ($email ?: __('Website entry', 'nirog-bhumi'));

  $post_id = wp_insert_post([
    'post_type' => 'nb_form_entry',
    'post_status' => 'private',
    'post_title' => sprintf('%s - %s - %s', $form_type, $title_name, current_time('d M Y H:i')),
  ]);

  if (is_wp_error($post_id) || !$post_id) {
    wp_die(esc_html__('Could not save the form entry. Please try again.', 'nirog-bhumi'));
  }

  update_post_meta($post_id, 'form_type', $form_type);
  update_post_meta($post_id, 'consent_at', current_time('mysql'));
  update_post_meta($post_id, 'consent_version', NIROG_CONSENT_VERSION);
  foreach ($_POST as $key => $value) {
    if (in_array($key, ['action', 'nirog_form_entry_nonce', '_wp_http_referer'], true)) {
      continue;
    }
    $clean_key = sanitize_key($key);
    if (is_array($value)) {
      update_post_meta($post_id, $clean_key, array_map('sanitize_text_field', wp_unslash($value)));
    } else {
      update_post_meta($post_id, $clean_key, sanitize_textarea_field(wp_unslash($value)));
    }
  }

  foreach ($_FILES as $field => $file_group) {
    if (empty($file_group['name'])) {
      continue;
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $attachment_ids = [];
    if (is_array($file_group['name'])) {
      foreach ($file_group['name'] as $index => $filename) {
        if (!$filename) {
          continue;
        }
        $_FILES['nb_generic_upload'] = [
          'name' => $file_group['name'][$index],
          'type' => $file_group['type'][$index],
          'tmp_name' => $file_group['tmp_name'][$index],
          'error' => $file_group['error'][$index],
          'size' => $file_group['size'][$index],
        ];
        $attachment_id = media_handle_upload('nb_generic_upload', $post_id);
        if (!is_wp_error($attachment_id)) {
          $attachment_ids[] = $attachment_id;
        }
      }
    } else {
      $attachment_id = media_handle_upload($field, $post_id);
      if (!is_wp_error($attachment_id)) {
        $attachment_ids[] = $attachment_id;
      }
    }
    if ($attachment_ids) {
      update_post_meta($post_id, sanitize_key($field) . '_attachment_ids', $attachment_ids);
    }
  }

  $lead_recipients = nirog_bhumi_lead_notification_recipients();
  if ($lead_recipients) {
    wp_mail($lead_recipients, sprintf(__('New %s entry - %s', 'nirog-bhumi'), $form_type, $title_name), sprintf("Form: %s
Name: %s
Email: %s
Phone: %s %s

View in WordPress dashboard: %s", $form_type, $name, $email, $country_code, $phone, admin_url('post.php?post=' . $post_id . '&action=edit')));
  }

  $back = sanitize_key(nirog_bhumi_clean_field('back'));
  if (in_array($back, ['diabetes', 'yoga'], true)) {
    wp_safe_redirect(add_query_arg('form_saved', $back, home_url('/coming-next/')) . '#tell-' . $back);
    exit;
  }
  wp_safe_redirect(add_query_arg('form_saved', '1', wp_get_referer() ?: home_url('/')));
  exit;
}
add_action('admin_post_nopriv_nirog_form_entry_submit', 'nirog_bhumi_handle_form_entry');
add_action('admin_post_nirog_form_entry_submit', 'nirog_bhumi_handle_form_entry');

function nirog_bhumi_form_entry_metaboxes() {
  add_meta_box('nb_form_entry_details', __('Entry Details', 'nirog-bhumi'), 'nirog_bhumi_render_form_entry_metabox', 'nb_form_entry', 'normal', 'high');
  add_meta_box('nb_form_entry_privacy', __('Privacy and Erasure', 'nirog-bhumi'), 'nirog_bhumi_render_form_entry_privacy_metabox', 'nb_form_entry', 'side', 'default');
}
add_action('add_meta_boxes', 'nirog_bhumi_form_entry_metaboxes');

function nirog_bhumi_render_form_entry_metabox($post) {
  $meta = get_post_meta($post->ID);
  echo '<div class="nb-admin-details">';
  foreach ($meta as $key => $values) {
    if (str_starts_with($key, '_')) {
      continue;
    }
    $value = maybe_unserialize($values[0]);
    echo '<p><strong>' . esc_html(ucwords(str_replace('_', ' ', $key))) . ':</strong><br>';
    if (str_ends_with($key, '_attachment_ids')) {
      foreach ((array) $value as $attachment_id) {
        echo '<a href="' . esc_url(wp_get_attachment_url($attachment_id)) . '" target="_blank" rel="noopener">' . esc_html(get_the_title($attachment_id)) . '</a><br>';
      }
    } else {
      echo nl2br(esc_html(is_array($value) ? implode(', ', $value) : $value));
    }
    echo '</p>';
  }
  echo '</div>';
}

function nirog_bhumi_render_form_entry_privacy_metabox($post) {
  if (get_post_meta($post->ID, 'privacy_status', true) === 'anonymised') {
    echo '<p><strong>' . esc_html__('Anonymised', 'nirog-bhumi') . '</strong></p><p>' . esc_html__('Personal fields and uploaded files have been permanently removed.', 'nirog-bhumi') . '</p>';
    return;
  }
  $message = esc_js(__('This cannot be undone. Personal fields and uploaded files will be erased. Continue?', 'nirog-bhumi'));
  echo '<p>' . esc_html__('Removes personal fields and files while retaining only non-identifying aggregate fields in a separate anonymous record.', 'nirog-bhumi') . '</p>';
  $anonymise_url = wp_nonce_url(
    admin_url('admin-post.php?action=nirog_anonymise_form_entry&entry_id=' . $post->ID),
    'nirog_anonymise_form_entry_' . $post->ID,
    'nirog_anonymise_nonce'
  );
  echo '<p><a href="' . esc_url($anonymise_url) . '" class="button button-secondary" onclick="return confirm(\'' . $message . '\');">' . esc_html__('Anonymise form entry', 'nirog-bhumi') . '</a></p>';
}

function nirog_bhumi_anonymise_form_entry() {
  $entry_id = isset($_REQUEST['entry_id']) ? absint($_REQUEST['entry_id']) : 0;
  if (!$entry_id || get_post_type($entry_id) !== 'nb_form_entry' || !current_user_can('delete_post', $entry_id)) {
    wp_die(esc_html__('You are not allowed to anonymise this record.', 'nirog-bhumi'));
  }
  check_admin_referer('nirog_anonymise_form_entry_' . $entry_id, 'nirog_anonymise_nonce');
  if (get_post_meta($entry_id, 'privacy_status', true) === 'anonymised') {
    wp_safe_redirect(admin_url('post.php?post=' . $entry_id . '&action=edit&nb_privacy=already'));
    exit;
  }

  $created = get_post_time('U', true, $entry_id);
  $quarter = wp_date('Y', $created) . ' Q' . (string) ceil(((int) wp_date('n', $created)) / 3);
  $anonymous_id = wp_insert_post([
    'post_type' => 'nb_health_metric',
    'post_status' => 'private',
    'post_title' => sprintf(__('Anonymous form metrics - %s', 'nirog-bhumi'), $quarter),
  ], true);
  if (is_wp_error($anonymous_id) || !$anonymous_id) {
    wp_die(esc_html__('The anonymous record could not be created. No source data was changed.', 'nirog-bhumi'));
  }

  $retain = ['form_type', 'program', 'program_choice', 'concern', 'experience', 'collection_quarter'];
  foreach ($retain as $key) {
    $value = $key === 'collection_quarter' ? $quarter : get_post_meta($entry_id, $key, true);
    if (is_scalar($value) && $value !== '') update_post_meta($anonymous_id, $key, sanitize_text_field((string) $value));
  }
  update_post_meta($anonymous_id, 'anonymised_at', current_time('mysql', true));

  foreach (get_post_meta($entry_id) as $key => $values) {
    if (str_ends_with($key, '_attachment_ids')) {
      foreach ((array) maybe_unserialize($values[0]) as $attachment_id) wp_delete_attachment(absint($attachment_id), true);
    }
    delete_post_meta($entry_id, $key);
  }
  update_post_meta($entry_id, 'privacy_status', 'anonymised');
  update_post_meta($entry_id, 'anonymised_at', current_time('mysql', true));
  wp_update_post(['ID' => $entry_id, 'post_title' => sprintf(__('Anonymised form entry - %d', 'nirog-bhumi'), $entry_id)]);
  wp_safe_redirect(admin_url('post.php?post=' . $entry_id . '&action=edit&nb_privacy=done'));
  exit;
}
add_action('admin_post_nirog_anonymise_form_entry', 'nirog_bhumi_anonymise_form_entry');
function nirog_bhumi_form_entry_columns($columns) {
  return [
    'cb' => $columns['cb'],
    'title' => __('Entry', 'nirog-bhumi'),
    'nb_form_type' => __('Form', 'nirog-bhumi'),
    'nb_phone' => __('Phone', 'nirog-bhumi'),
    'date' => $columns['date'],
  ];
}
add_filter('manage_nb_form_entry_posts_columns', 'nirog_bhumi_form_entry_columns');

function nirog_bhumi_form_entry_column_content($column, $post_id) {
  if ($column === 'nb_form_type') {
    echo esc_html(get_post_meta($post_id, 'form_type', true));
  }
  if ($column === 'nb_phone') {
    echo esc_html(get_post_meta($post_id, 'phone', true));
  }
}

/** "Form" filter dropdown on the Form Entries admin list, so the NB Dashboard's "View all" links can land pre-filtered (e.g. to just Yoga Interest). */
function nirog_bhumi_form_entry_type_filter($post_type) {
  if ($post_type !== 'nb_form_entry' || !current_user_can('manage_options')) {
    return;
  }
  global $wpdb;
  $types = $wpdb->get_col($wpdb->prepare(
    "SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
     JOIN {$wpdb->posts} p ON p.ID = pm.post_id
     WHERE pm.meta_key = %s AND p.post_type = %s AND pm.meta_value != ''
     ORDER BY pm.meta_value ASC",
    'form_type', 'nb_form_entry'
  ));
  $selected = isset($_GET['nb_form_type']) ? sanitize_text_field(wp_unslash($_GET['nb_form_type'])) : '';
  echo '<select name="nb_form_type"><option value="">' . esc_html__('All forms', 'nirog-bhumi') . '</option>';
  foreach ($types as $type) {
    echo '<option value="' . esc_attr($type) . '"' . selected($selected, $type, false) . '>' . esc_html($type) . '</option>';
  }
  echo '</select>';
}
add_action('restrict_manage_posts', 'nirog_bhumi_form_entry_type_filter');

function nirog_bhumi_form_entry_type_query($query) {
  if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'nb_form_entry') {
    return;
  }
  $selected = isset($_GET['nb_form_type']) ? sanitize_text_field(wp_unslash($_GET['nb_form_type'])) : '';
  if ($selected === '') {
    return;
  }
  $query->set('meta_query', [['key' => 'form_type', 'value' => $selected]]);
}
add_action('pre_get_posts', 'nirog_bhumi_form_entry_type_query');
add_action('manage_nb_form_entry_posts_custom_column', 'nirog_bhumi_form_entry_column_content', 10, 2);

function nirog_bhumi_register_education_articles() {
  register_post_type('nb_education_post', [
    'labels' => [
      'name' => __('Education Articles', 'nirog-bhumi'),
      'singular_name' => __('Education Article', 'nirog-bhumi'),
      'menu_name' => __('Education Articles', 'nirog-bhumi'),
      'add_new_item' => __('Add New Education Article', 'nirog-bhumi'),
      'edit_item' => __('Edit Education Article', 'nirog-bhumi'),
      'view_item' => __('View Education Article', 'nirog-bhumi'),
      'all_items' => __('All Education Articles', 'nirog-bhumi'),
    ],
    'public' => true,
    'show_ui' => true,
    'show_in_menu' => true,
    'menu_icon' => 'dashicons-welcome-learn-more',
    'show_in_rest' => true,
    'has_archive' => true,
    'rewrite' => ['slug' => 'education-articles', 'with_front' => false],
    'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'author', 'revisions', 'comments'],
  ]);

  register_taxonomy('nb_education_topic', ['nb_education_post'], [
    'labels' => [
      'name' => __('Education Topics', 'nirog-bhumi'),
      'singular_name' => __('Education Topic', 'nirog-bhumi'),
    ],
    'public' => true,
    'show_ui' => true,
    'show_in_rest' => true,
    'hierarchical' => true,
    'rewrite' => ['slug' => 'education-topic', 'with_front' => false],
  ]);
}
add_action('init', 'nirog_bhumi_register_education_articles');

/**
 * Every education article should take comments, however it is created (a
 * new post in wp-admin, the REST API, or a code-seeded article like the
 * fibre one) - regardless of the site-wide "allow comments on new posts"
 * default under Settings > Discussion, which a reader has no reason to
 * expect governs this one content type. Runs on every save, so changing
 * it by hand afterwards on an individual article (e.g. to close comments
 * on one specific post) is still respected on later edits of that post.
 */
function nirog_bhumi_force_education_comments_open($data, $postarr) {
  if (($data['post_type'] ?? '') === 'nb_education_post' && empty($postarr['ID'])) {
    $data['comment_status'] = 'open';
  }
  return $data;
}
add_filter('wp_insert_post_data', 'nirog_bhumi_force_education_comments_open', 10, 2);

/**
 * One-time migration: open comments on every education article that
 * already existed before comment support was added to the post type, so
 * nothing published earlier is silently left without the comment box.
 */
function nirog_bhumi_open_comments_on_existing_education_posts() {
  if (get_option('nirog_bhumi_education_comments_opened') === '1') {
    return;
  }
  if (!post_type_exists('nb_education_post')) {
    return;
  }
  $posts = get_posts([
    'post_type' => 'nb_education_post',
    'post_status' => 'any',
    'posts_per_page' => -1,
    'fields' => 'ids',
  ]);
  foreach ($posts as $post_id) {
    if (get_post_field('comment_status', $post_id) !== 'open') {
      wp_update_post(['ID' => $post_id, 'comment_status' => 'open']);
    }
  }
  update_option('nirog_bhumi_education_comments_opened', '1');
}
add_action('init', 'nirog_bhumi_open_comments_on_existing_education_posts', 32);

/** Threaded "Reply" links on an education article need this script loaded. */
function nirog_bhumi_education_comment_reply_script() {
  if (is_singular('nb_education_post') && comments_open() && get_option('thread_comments')) {
    wp_enqueue_script('comment-reply');
  }
}
add_action('wp_enqueue_scripts', 'nirog_bhumi_education_comment_reply_script');

/**
 * The comment form's DPDP Act data-consent checkbox (comments.php) is
 * required in the HTML, but that is only a client-side check - enforce it
 * server-side too, so a direct POST to wp-comments-post.php (bypassing the
 * browser) cannot record a comment without consent having been given.
 */
function nirog_bhumi_require_comment_consent($commentdata) {
  if (empty($_POST['wp-comment-cookies-consent'])) {
    wp_die(
      esc_html__('Please confirm the data consent checkbox before posting your comment.', 'nirog-bhumi'),
      esc_html__('Comment Not Submitted', 'nirog-bhumi'),
      ['response' => 400, 'back_link' => true]
    );
  }
  return $commentdata;
}
add_filter('preprocess_comment', 'nirog_bhumi_require_comment_consent');

/**
 * The four fixed education categories used on the Education page. The term
 * names here must match the vertical headings rendered in page-education.php
 * so that published articles land under the right category automatically.
 */
function nirog_bhumi_education_topics() {
  return [
    'Movement, Exercise & Yoga',
    'Lifestyle',
    'Food',
    'Miscellaneous',
  ];
}

/**
 * Normalise a topic name to a comparison key so category matching is robust to
 * casing, surrounding whitespace, punctuation and HTML-encoded ampersands
 * (WordPress can return "Movement, Exercise &amp; Yoga"). e.g. both
 * "Movement, Exercise & Yoga" and "movement, exercise &amp; yoga" become
 * "movementexerciseyoga".
 */
function nirog_bhumi_education_topic_key($name) {
  $decoded = html_entity_decode((string) $name, ENT_QUOTES, 'UTF-8');
  return preg_replace('/[^a-z0-9]+/', '', strtolower($decoded));
}

/**
 * Seed the four education topics once so the editor always offers a fixed,
 * foolproof list to assign an article to.
 */
function nirog_bhumi_seed_education_topics() {
  if (get_option('nirog_bhumi_education_topics_seeded') === '4') {
    return;
  }
  foreach (nirog_bhumi_education_topics() as $topic) {
    if (!term_exists($topic, 'nb_education_topic')) {
      wp_insert_term($topic, 'nb_education_topic');
    }
  }
  update_option('nirog_bhumi_education_topics_seeded', '4');
}
add_action('init', 'nirog_bhumi_seed_education_topics', 30);

/**
 * One-time migration from the old six education topics to the new four,
 * run once so any article already published under the old scheme keeps its
 * place under the right new category instead of falling through to the
 * fallback topic. Simple 1:1 renames keep the term (and its posts) intact;
 * "How to Eat", "What to Eat" and "What to Avoid" all collapse into the one
 * new "Food" term, so their posts are reassigned before the now-redundant
 * terms are deleted.
 */
function nirog_bhumi_migrate_education_topics_to_four() {
  if (get_option('nirog_bhumi_education_topics_migrated') === '4') {
    return;
  }
  if (!taxonomy_exists('nb_education_topic')) {
    return;
  }

  $renames = [
    'Movement' => 'Movement, Exercise & Yoga',
    'Recovery, Stress & Tracking' => 'Lifestyle',
    'Foundations of Health' => 'Miscellaneous',
    'How to Eat' => 'Food',
  ];
  foreach ($renames as $old_name => $new_name) {
    $term = get_term_by('name', $old_name, 'nb_education_topic');
    if ($term && !is_wp_error($term)) {
      wp_update_term($term->term_id, 'nb_education_topic', ['name' => $new_name, 'slug' => sanitize_title($new_name)]);
    }
  }

  $food_term = get_term_by('name', 'Food', 'nb_education_topic');
  $merge_into_food = ['What to Eat', 'What to Avoid'];
  foreach ($merge_into_food as $old_name) {
    $term = get_term_by('name', $old_name, 'nb_education_topic');
    if (!$term || is_wp_error($term)) {
      continue;
    }
    if ($food_term && !is_wp_error($food_term)) {
      $posts = get_posts([
        'post_type' => 'nb_education_post',
        'post_status' => 'any',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'tax_query' => [['taxonomy' => 'nb_education_topic', 'field' => 'term_id', 'terms' => $term->term_id]],
      ]);
      foreach ($posts as $post_id) {
        wp_set_post_terms($post_id, [(int) $food_term->term_id], 'nb_education_topic', true);
      }
    }
    wp_delete_term($term->term_id, 'nb_education_topic');
  }

  update_option('nirog_bhumi_education_topics_migrated', '4');
}
add_action('init', 'nirog_bhumi_migrate_education_topics_to_four', 29);

/**
 * Render the published Nirog Bhumi articles for one education category as
 * edu-cards that sit alongside the curated external articles.
 *
 * @param WP_Post[] $posts       Published nb_education_post objects for the category.
 * @param int       $start_index Number of external cards already shown in the vertical.
 * @return string HTML for the matching article cards.
 */
function nirog_bhumi_education_cards_html($posts, $start_index = 0) {
  if (empty($posts)) {
    return '';
  }
  $html = '';
  $index = (int) $start_index;
  foreach ($posts as $nb_post) {
    $index++;
    $title = get_the_title($nb_post);
    $excerpt = wp_strip_all_tags(get_the_excerpt($nb_post));
    if (!$excerpt) {
      $excerpt = wp_trim_words(wp_strip_all_tags((string) $nb_post->post_content), 26);
    }
    $topics = wp_get_post_terms($nb_post->ID, 'nb_education_topic', ['fields' => 'names']);
    $topic_text = !is_wp_error($topics) && $topics ? implode(', ', $topics) : '';
    $search_text = strtolower(trim($topic_text . ' ' . $title . ' nirog bhumi ' . $excerpt));
    $html .= '<article class="edu-card" data-edu-card data-nb-own data-search="' . esc_attr($search_text) . '">'
      . '<div><span>' . esc_html(str_pad((string) $index, 2, '0', STR_PAD_LEFT)) . '</span><small>Nirog Bhumi</small></div>'
      . '<h3>' . esc_html($title) . '</h3>'
      . '<p>' . esc_html($excerpt) . '</p>'
      . '<a href="' . esc_url(get_permalink($nb_post)) . '">Read article</a>'
      . '</article>';
  }
  return $html;
}

/**
 * Custom markup for one comment in the education article comment list (see
 * comments.php, passed as wp_list_comments()'s 'callback'). Per the
 * documented pattern for a custom callback, this outputs the opening tag
 * and the comment's own content only - WordPress's Walker_Comment closes
 * the tag afterwards (and recurses into any replies) on its own.
 */
function nirog_bhumi_education_comment_callback($comment, $args, $depth) {
  $tag = ('div' === $args['style']) ? 'div' : 'li';
  $is_pending = '0' === $comment->comment_approved;
  ?>
  <<?php echo esc_html($tag); ?> id="comment-<?php comment_ID(); ?>" <?php comment_class('nb-comment' . ($is_pending ? ' nb-comment-pending' : '')); ?>>
    <div class="nb-comment-body">
      <div class="nb-comment-meta">
        <?php echo get_avatar($comment, 44); ?>
        <div>
          <p class="nb-comment-author"><?php comment_author(); ?></p>
          <p class="nb-comment-date"><a href="<?php echo esc_url(get_comment_link($comment)); ?>"><?php
            /* translators: 1: comment date, 2: comment time */
            printf(esc_html__('%1$s at %2$s', 'nirog-bhumi'), get_comment_date('', $comment), get_comment_time());
          ?></a></p>
        </div>
      </div>
      <?php if ($is_pending) : ?>
        <p class="nb-comment-pending-note"><em><?php esc_html_e('Your comment is awaiting moderation.', 'nirog-bhumi'); ?></em></p>
      <?php endif; ?>
      <div class="nb-comment-content"><?php comment_text(); ?></div>
      <?php
      comment_reply_link(array_merge($args, [
        'add_below' => 'comment',
        'depth' => $depth,
        'max_depth' => $args['max_depth'],
        'reply_text' => __('Reply', 'nirog-bhumi'),
        'class' => 'nb-comment-reply-link',
      ]));
      ?>
    </div>
  <?php
}

/** An account is only made on our own form when the data protection box is ticked. */
add_filter('woocommerce_registration_errors', function ($errors) {
  if (isset($_POST['register']) && empty($_POST['data_consent'])) {
    $errors->add('data_consent', __('Please tick the data protection box to create an account.', 'nirog-bhumi'));
  }
  return $errors;
});
