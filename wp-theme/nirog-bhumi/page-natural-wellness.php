<?php
/** Holistic wellness through the five elements. */
get_header();
$elements = [
  ['earth', 'Earth', 'food', 'Food grown from the soil', 'Eat mostly whole plant foods, in season. Spend a little time outdoors, on grass or in a garden.'],
  ['water', 'Water', 'pot', 'Hydration and cleansing', 'Drink water through the day according to thirst. Keep bathing and gentle nasal cleansing part of the routine, using clean, previously boiled or sterile water for jal neti.'],
  ['fire', 'Fire', 'clock', 'Sunlight and digestion', 'Take gentle morning light. Eat at regular times and keep dinner early and light.'],
  ['air', 'Air', 'breath', 'Breath and movement', 'Walk daily. Practise slow breathing or pranayama for a few minutes.'],
  ['space', 'Space', 'sleep', 'Rest and stillness', 'Protect your sleep. Leave short gaps in the day with no screen and no noise.'],
];
?>
<main class="nbx">
<article class="nbx-guide">
  <header>
    <p class="eyebrow">Natural wellness</p>
    <h1>Holistic health through the five elements</h1>
    <p class="nbx-lead">Naturopathy and Ayurveda describe life through earth, water, fire, air and space. This is a traditional way of seeing health, not a laboratory measure, and it makes a memorable daily checklist.</p>
  </header>
  <div class="nbx-elements">
    <?php foreach ($elements as [$tone, $name, $icon, $title, $text]) : ?>
      <section class="nbx-element tone-<?php echo esc_attr($tone); ?>">
        <i><?php echo nirog_bhumi_icon($icon); ?></i>
        <span><?php echo esc_html($name); ?></span>
        <h2><?php echo esc_html($title); ?></h2>
        <p><?php echo esc_html($text); ?></p>
      </section>
    <?php endforeach; ?>
  </div>
  <section class="nbx-safety"><h2>A gentle caution</h2><p>Natural habits support health; they do not replace diagnosis or treatment. If you have a medical condition or take medicine, speak with your doctor before changing your routine.</p></section>
  <section><h2>Living with high blood sugar?</h2>
    <p>Read our <a class="nbx-link" href="<?php echo esc_url(home_url('/reverse-diabetes-naturally/')); ?>">guide to reversing Type 2 diabetes naturally</a>, with sources.</p>
    <p><a class="pill primary" href="<?php echo esc_url(home_url('/consultation/')); ?>">Book consultation &middot; &#8377;590</a></p>
  </section>
</article>
</main>
<?php get_footer(); ?>
