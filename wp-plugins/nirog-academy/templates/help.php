<?php
/**
 * Help Center.
 *
 * @var array $docs
 */
use NirogBhumi\Academy\Frontend\Router;

defined('ABSPATH') || exit;

$support_email = (string) nba()->settings->get('support_email');
$whatsapp = (string) nba()->settings->get('support_whatsapp');
?>
<div class="nba-wrap nba-page">
  <header class="nba-pagehead" style="border-bottom:0">
    <span class="nba-eyebrow"><?php esc_html_e('Help', 'nirog-academy'); ?></span>
    <h1 class="nba-title"><?php echo wp_kses(__('How can we <em>help</em>?', 'nirog-academy'), ['em' => []]); ?></h1>
    <input type="search" class="nba-help-search" placeholder="<?php esc_attr_e('Search the guides', 'nirog-academy'); ?>" aria-label="<?php esc_attr_e('Search the guides', 'nirog-academy'); ?>">
  </header>
  <?php
  $sections = [];
  foreach ($docs as $doc) {
    $sections[$doc['category']][] = $doc;
  }
  foreach ($sections as $category => $items) : ?>
    <section class="nba-help-section">
      <h2 class="nba-eyebrow nba-help-cat"><?php echo esc_html(\NirogBhumi\Academy\Support\Docs::category_label((string) $category)); ?></h2>
      <ul class="nba-list">
        <?php foreach ($items as $doc) : ?>
          <li class="nba-help-item" data-search="<?php echo esc_attr(mb_strtolower($doc['title'] . ' ' . $doc['summary'] . ' ' . \NirogBhumi\Academy\Support\Docs::plain($doc))); ?>">
            <a class="nba-list-row nba-help-row" href="<?php echo esc_url(Router::url('help/' . $doc['slug'])); ?>">
              <span><span class="nba-h3" style="display:block"><?php echo esc_html($doc['title']); ?></span><?php if ($doc['summary']) : ?><p><?php echo esc_html($doc['summary']); ?></p><?php endif; ?></span>
              <span aria-hidden="true">→</span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endforeach; ?>
  <p class="nba-muted nba-help-none" hidden><?php esc_html_e('Nothing found. Try another word, or write to us below.', 'nirog-academy'); ?></p>
  <section class="nba-contact">
    <div>
      <h2 class="nba-h2"><?php esc_html_e('Still stuck?', 'nirog-academy'); ?></h2>
      <p class="nba-muted"><?php esc_html_e('Write to us and tell us what you were trying to do. A screenshot helps.', 'nirog-academy'); ?></p>
    </div>
    <div style="display:flex;gap:12px;flex-wrap:wrap">
      <?php if ($support_email) : ?><a class="nba-btn nba-btn-line" href="mailto:<?php echo esc_attr($support_email); ?>"><?php esc_html_e('Email us', 'nirog-academy'); ?></a><?php endif; ?>
      <?php if ($whatsapp) : ?><a class="nba-btn" href="<?php echo esc_url('https://wa.me/' . $whatsapp); ?>" target="_blank" rel="noopener"><?php esc_html_e('Chat on WhatsApp', 'nirog-academy'); ?></a><?php endif; ?>
    </div>
  </section>
</div>
