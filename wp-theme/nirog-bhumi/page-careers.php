<?php
/** Careers. */
get_header(); ?>
<main class="nw nw-p-careers">
<section class="nw-sec"><div class="nw-wrap nw-split">
<div class="nw-stack" style="gap: 24px"><h1 class="nw-h1">Help people live well, naturally.</h1><p class="nw-lead">We have no open roles today. Send us your résumé, and we will keep it for when one opens.</p><p class="nw-text">We are a small team in Jaipur, working online.</p></div>
<div style="background: #eee8dc; padding: clamp(24px, 3.4vw, 44px); border-radius: 2px">
<?php if (!empty($_GET['form_saved'])) : ?>
<div role="status" class="nw-stack" style="min-height: 380px; justify-content: center"><h2 class="nw-h2">Thank you.</h2><p class="nw-lead">We will write to you if a suitable role opens.</p></div>
<?php else : ?>
<form class="nw-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
<input type="hidden" name="action" value="nirog_form_entry_submit"><input type="hidden" name="form_type" value="Career Resume"><?php wp_nonce_field('nirog_form_entry_submit', 'nirog_form_entry_nonce'); ?>
<div><label for="rn" class="nw-label">Your name</label><input id="rn" name="name" type="text" autocomplete="name" required class="nw-input"></div>
<div><label for="re" class="nw-label">Email</label><input id="re" name="email" type="email" autocomplete="email" required class="nw-input"></div>
<div><label for="rr" class="nw-label">Anything you would like to tell us (optional)</label><textarea id="rr" name="work" rows="3" class="nw-input"></textarea></div>
<div><label for="rf" class="nw-label" style="margin-bottom: 8px">Résumé, PDF or Word</label><input id="rf" name="resume" type="file" required accept=".pdf,.doc,.docx" style="font: 400 17px/28px Mukta, sans-serif; color: #304535; max-width: 100%"></div>
<?php nirog_consent_html('your name, email, résumé and anything else you tell us', 'to consider you for work with us and to contact you about it'); ?>
<button type="submit" class="nw-btn">Send my résumé</button>
</form>
<?php endif; ?>
</div></div></section>
</main>
<?php get_footer(); ?>
