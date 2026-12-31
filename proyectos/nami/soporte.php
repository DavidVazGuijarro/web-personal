<?php
declare(strict_types=1);
require __DIR__ . '/_nami.php';
$lang = site_lang();
$S = site_strings($lang);
$T = nm_texts($lang);
$path = '/proyectos/nami/soporte.php';
$idea = ($_GET['motivo'] ?? '') === 'sugerencia';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') $_POST['reason'] = 'nami';
$form = contact_handle($lang);
$q = fn(string $extra): string => site_url($path, $lang) . ($lang === 'es' ? '?' : '&') . $extra;
if ($form['status'] === 'ok' && ($_POST['website'] ?? '') === '') {
    header('Location: ' . $q('sent=1') . '#contacto', true, 303);
    exit;
}
site_page_start($lang, $path, $T['support'] . ' · Nami', $T['sp_desc'], $S);
nm_styles();
$st = isset($_GET['sent']) ? 'ok' : $form['status'];
?>
<section class="hero compact"><div class="wrap narrow"><h1><?= h($T['support']) ?></h1><p class="lead"><?= h($T['sp_lead']) ?></p></div></section>
<section><div class="wrap narrow faq">
<?php foreach ($T['faq'] as [$question, $answer]): ?><details><summary><?= h($question) ?></summary><p><?= h($answer) ?></p></details><?php endforeach; ?>
</div></section>
<section id="contacto" class="alt"><div class="wrap narrow">
<h2><?= h($idea ? $T['idea_h'] : $S['contact_h']) ?></h2>
<p><?= h($T['sp_note']) ?></p>
<?php if ($st === 'ok'): ?><p class="notice ok" role="status"><?= h($S['f_ok']) ?></p>
<?php else: ?>
<?php if ($st !== ''): ?><p class="notice err" role="alert"><?= h($S['f_' . $st]) ?></p><?php endif; ?>
<form class="contact" method="post" action="<?= h(site_url($path, $lang)) ?>#contacto">
<input type="hidden" name="form" value="contact"><input type="hidden" name="t" value="<?= h(contact_token()) ?>">
<div class="hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<label><?= h($S['f_name']) ?><input type="text" name="name" maxlength="100" required autocomplete="name" value="<?= h($form['name']) ?>"></label>
<label><?= h($S['f_email']) ?><input type="email" name="email" maxlength="150" required autocomplete="email" value="<?= h($form['email']) ?>"></label>
<label><?= h($idea ? $T['idea_h'] : $S['f_msg']) ?><textarea name="message" rows="6" maxlength="3000" required minlength="10"><?= h($form['message']) ?></textarea></label>
<div class="send"><button class="btn" type="submit"><?= h($S['f_send']) ?></button><span class="note"><?= h($S['f_note']) ?></span></div>
</form>
<?php endif; ?>
<?php nm_links($lang, $T); ?>
</div></section>
<?php site_page_end($lang, $S);
