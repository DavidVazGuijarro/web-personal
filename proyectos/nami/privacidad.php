<?php
declare(strict_types=1);
require __DIR__ . '/_nami.php';
$lang = site_lang();
$S = site_strings($lang);
$T = nm_texts($lang);
site_page_start($lang, '/proyectos/nami/privacidad.php', $T['privacy'] . ' · Nami', $T['pv_desc'], $S);
nm_styles();
?>
<section class="hero compact"><div class="wrap narrow"><h1><?= h($T['privacy']) ?></h1><p class="lead"><?= h($T['pv_upd']) ?></p></div></section>
<section><div class="wrap narrow legal">
<?php foreach ($T['pv'] as [$title, $items]): ?>
<h2><?= h($title) ?></h2>
<?php foreach ($items as $p): ?><p><?= h($p) ?></p><?php endforeach; ?>
<?php endforeach; ?>
<p><a href="https://policies.google.com/privacy" rel="noopener">Google</a> · <a href="https://www.apple.com/legal/privacy/" rel="noopener">Apple</a> · <a href="https://www.aepd.es" rel="noopener">AEPD</a></p>
<?php nm_links($lang, $T); ?>
</div></section>
<?php site_page_end($lang, $S);
