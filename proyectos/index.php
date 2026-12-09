<?php
declare(strict_types=1);
require __DIR__ . '/_site.php';
$lang = site_lang();
$S = site_strings($lang);
site_page_start($lang, '/proyectos/', $S['projects'] . ' · ' . $S['name'], $S['meta_proj'], $S);
?>
<section class="hero compact"><div class="wrap"><h1><?= h($S['proj_h']) ?></h1><p class="lead"><?= h($S['proj_lead']) ?></p></div></section>
<section><div class="wrap"><?php site_project_cards($lang, $S); ?></div></section>
<?php site_page_end($lang, $S);
