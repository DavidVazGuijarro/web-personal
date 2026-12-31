<?php
declare(strict_types=1);
require __DIR__ . '/proyectos/_site.php';
$lang = site_lang();
$S = site_strings($lang);
$form = contact_handle($lang);
if ($form['status'] === 'ok' && ($_POST['website'] ?? '') === '') {
    header('Location: ' . site_url('/', $lang) . (strpos(site_url('/', $lang), '?') === false ? '?' : '&') . 'sent=1#contacto', true, 303);
    exit;
}
if ($form['status'] === '' && in_array($_GET['reason'] ?? '', ['general', 'zarpaftp', 'orbita', 'nami', 'work', 'other'], true)) $form['reason'] = (string)$_GET['reason'];
site_page_start($lang, '/', $S['name'] . ' · ' . $S['role'], $S['meta_home'], $S);
?>
<section class="hero"><div class="wrap">
<p class="role"><?= h($S['role']) ?></p>
<h1><?= h($S['h1']) ?></h1>
<p class="lead"><?= h($S['lead']) ?></p>
<a class="btn" href="<?= h(site_url('/proyectos/', $lang)) ?>"><?= h($S['cta']) ?></a>
</div></section>
<section id="sobre-mi" class="alt"><div class="wrap narrow">
<h2><?= h($S['about_h']) ?></h2>
<p><?= h(str_replace('{age}', (string)site_age(), $S['about_p1'])) ?></p>
<p><?= h($S['about_p2']) ?></p>
<p><?= h($S['about_ai']) ?></p>
<p><?= h($S['about_p3']) ?></p>
<p><?= h($S['about_p4']) ?></p>
<p><?= h($S['about_p5']) ?></p>
<p><?= h($S['about_open']) ?> <a href="<?= h(site_url('/', $lang) . (strpos(site_url('/', $lang), '?') === false ? '?' : '&') . 'reason=work') ?>#contacto"><?= h($S['about_open_cta']) ?> &rarr;</a></p>
</div></section>
<section id="proyectos"><div class="wrap">
<h2><?= h($S['proj_h']) ?></h2>
<?php site_project_cards($lang, $S); ?>
<p class="more"><a href="<?= h(site_url('/proyectos/', $lang)) ?>"><?= h($S['proj_all']) ?> &rarr;</a></p>
</div></section>
<section id="contacto" class="alt"><div class="wrap narrow">
<h2><?= h($S['contact_h']) ?></h2>
<p><?= h($S['contact_p']) ?></p>
<?php $sent = isset($_GET['sent']); $st = $sent ? 'ok' : $form['status']; ?>
<?php if ($st === 'ok'): ?><p class="notice ok" role="status"><?= h($S['f_ok']) ?></p>
<?php else: ?>
<?php if ($st !== ''): ?><p class="notice err" role="alert"><?= h($S['f_' . $st]) ?></p><?php endif; ?>
<form class="contact" method="post" action="<?= h(site_url('/', $lang)) ?>#contacto">
<input type="hidden" name="form" value="contact"><input type="hidden" name="t" value="<?= h(contact_token()) ?>">
<div class="hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<label><?= h($S['f_reason']) ?><select name="reason"><?php foreach ($S['reasons'] as $k => $nm): ?><option value="<?= h($k) ?>"<?= $form['reason'] === $k ? ' selected' : '' ?>><?= h($nm) ?></option><?php endforeach; ?></select></label>
<label><?= h($S['f_name']) ?><input type="text" name="name" maxlength="100" required autocomplete="name" value="<?= h($form['name']) ?>"></label>
<label><?= h($S['f_email']) ?><input type="email" name="email" maxlength="150" required autocomplete="email" value="<?= h($form['email']) ?>"></label>
<label><?= h($S['f_msg']) ?><textarea name="message" rows="6" maxlength="3000" required minlength="10"><?= h($form['message']) ?></textarea></label>
<div class="send"><button class="btn" type="submit"><?= h($S['f_send']) ?></button><span class="note"><?= h($S['f_note']) ?></span>
<a class="xlink" href="https://x.com/davidvaz1999" rel="noopener" aria-label="X (@davidvaz1999)" title="@davidvaz1999"><?= site_x_icon(22) ?></a></div>
</form>
<?php endif; ?>
</div></section>
<?php site_page_end($lang, $S);
