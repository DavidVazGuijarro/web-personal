<?php
declare(strict_types=1);
require __DIR__ . '/proyectos/_site.php';
$lang = site_lang();
$S = site_strings($lang);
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
<p><?= h($S['about_p1']) ?></p>
<p><?= h($S['about_p2']) ?></p>
</div></section>
<section id="proyectos"><div class="wrap">
<h2><?= h($S['proj_h']) ?></h2>
<?php site_project_cards($lang, $S); ?>
<p class="more"><a href="<?= h(site_url('/proyectos/', $lang)) ?>"><?= h($S['proj_all']) ?> &rarr;</a></p>
</div></section>
<section class="alt"><div class="wrap narrow">
<h2><?= h($S['assoc_h']) ?></h2>
<p><?= h($S['assoc_p']) ?></p>
<p><a href="https://besoscanalla.com" rel="noopener"><?= h($S['assoc_cta']) ?> &rarr;</a></p>
</div></section>
<section id="contacto"><div class="wrap narrow">
<h2><?= h($S['contact_h']) ?></h2>
<p><?= h($S['contact_p']) ?></p>
<ul class="links">
<li><a href="https://x.com/davidvaz1999" rel="noopener"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.8L17.8 3zm-1.1 16.2h1.7L7.3 4.7H5.5l11.2 14.5z"/></svg>X · @davidvaz1999</a></li>
<?php if (CONTACT_EMAIL !== ''): ?><li><a href="mailto:<?= h(CONTACT_EMAIL) ?>"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg><?= h(CONTACT_EMAIL) ?></a></li><?php endif; ?>
</ul>
</div></section>
<?php site_page_end($lang, $S);
