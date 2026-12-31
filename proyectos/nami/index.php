<?php
declare(strict_types=1);
require __DIR__ . '/_nami.php';
$lang = site_lang();
$S = site_strings($lang);
$T = nm_texts($lang);
site_page_start($lang, '/proyectos/nami/', 'Nami · ' . $T['title'], $T['desc'], $S);
nm_styles();
?>
<section class="hero compact"><div class="wrap">
<div class="nmhead"><img src="/proyectos/nami/assets/nami.webp" alt="" width="96" height="96"><div><p class="role"><?= h($T['soon']) ?></p><h1>Nami</h1></div></div>
<p class="lead"><?= h($T['lead']) ?></p>
<?php nm_links($lang, $T); ?>
</div></section>
<section><div class="wrap"><div class="grid">
<?php foreach ($T['features'] as [$icon, $title, $text]): ?>
<div class="feat"><?= nm_icon($icon) ?><h3><?= h($title) ?></h3><p><?= h($text) ?></p></div>
<?php endforeach; ?>
</div></div></section>
<section class="alt"><div class="wrap narrow"><h2><?= h($T['price_h']) ?></h2><p><?= h($T['price_p']) ?></p><p><?= h($T['req']) ?></p><p><?= h($T['warning']) ?></p></div></section>
<?php site_page_end($lang, $S);
