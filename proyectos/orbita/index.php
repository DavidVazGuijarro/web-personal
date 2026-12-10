<?php
declare(strict_types=1);
// Web de Órbita: landing y privacidad en 14 idiomas. Textos en ../lang/<idioma>.json (sección "orbita").
require dirname(__DIR__) . '/_site.php';
require __DIR__ . '/promo.php';

const ORBITA_BASE = '/proyectos/orbita';
$code = (string)($_GET['lang'] ?? 'es');
$page = ($_GET['page'] ?? '') === 'privacidad' ? 'privacidad' : '';
$notFound = !isset(SITE_LANGS[$code]);
if ($notFound) site_not_found();
$L = site_section($code, 'orbita');
$cur = (string)($L['cur'] ?? '{n} €'); $dec = (string)($L['dec'] ?? ',');
$money = fn(float $v) => str_replace('{n}', number_format($v, 2, $dec, ''), $cur);
$money0 = fn(int $v) => str_replace('{n}', (string)$v, $cur);
$ctx = ['{pro}' => $money(12.99), '{min}' => $money0(3), '{n}' => (string)count(SITE_LANGS), '{langs}' => implode(', ', SITE_LANGS)];
$ctx['{pro}'] = $money(12.99);
$f = fn(string $k) => $k === 'rights' ? '© 2026 David Vaz Guijarro' : strtr((string)($L[$k] ?? ''), $ctx);

function ourl(string $lc, string $page = ''): string {
    $path = ORBITA_BASE . '/' . ($lc === 'es' ? '' : $lc . '/') . $page;
    return $path;
}
$canon = SITE_URL . ourl($code, $page);
$title = $page === 'privacidad' ? $f('pv_meta_title') : $f('title');
$desc = $page === 'privacidad' ? $f('pv_desc') : $f('desc');
$lcQuery = $code === 'es' ? '' : '?lang=' . $code;
$cafe = ORBITA_BASE . '/cafe.php' . $lcQuery;
$cafeMonthly = ORBITA_BASE . '/cafe.php?' . ($code === 'es' ? '' : 'lang=' . $code . '&') . 'monthly=1';
$withLang = fn(string $anchor) => $cafe . $anchor;
?><!doctype html>
<html lang="<?= h(site_html_lang($code)) ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?></title><meta name="description" content="<?= h($desc) ?>">
<link rel="canonical" href="<?= h($canon) ?>">
<?php foreach (SITE_LANGS as $lc => $nm): ?><link rel="alternate" hreflang="<?= h($lc === 'zh' ? 'zh-Hans' : ($lc === 'pt' ? 'pt-PT' : $lc)) ?>" href="<?= h(SITE_URL . ourl($lc, $page)) ?>">
<?php endforeach; ?><link rel="alternate" hreflang="x-default" href="<?= h(SITE_URL . ourl('es', $page)) ?>">
<meta property="og:title" content="<?= h($title) ?>"><meta property="og:description" content="<?= h($desc) ?>"><meta property="og:url" content="<?= h($canon) ?>"><meta property="og:type" content="website">
<meta property="og:site_name" content="Órbita"><meta property="og:locale" content="<?= h(site_og_locale($code)) ?>"><meta property="og:image" content="<?= h(SITE_URL . ORBITA_BASE) ?>/assets/orbita.webp">
<meta name="twitter:card" content="summary"><meta name="twitter:site" content="@davidvaz1999"><meta name="twitter:title" content="<?= h($title) ?>"><meta name="twitter:description" content="<?= h($desc) ?>">
<?php if ($notFound): ?><meta name="robots" content="noindex"><?php endif; ?>
<?php
$faq = [];
for ($i = 1; $i <= 7; $i++) if ($f('q' . $i) !== '' && $f('a' . $i) !== '') $faq[] = ['@type' => 'Question', 'name' => $f('q' . $i), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f('a' . $i))]];
$crumbs = ['@type' => 'BreadcrumbList', 'itemListElement' => array_values(array_filter([
    ['@type' => 'ListItem', 'position' => 1, 'name' => $f('nav_projects') ?: 'Proyectos', 'item' => SITE_URL . '/proyectos/' . ($code === 'es' ? '' : '?lang=' . $code)],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Órbita', 'item' => SITE_URL . ourl($code, '')],
    $page === 'privacidad' ? ['@type' => 'ListItem', 'position' => 3, 'name' => $f('pv_title'), 'item' => $canon] : null,
]))];
$graph = [$crumbs];
if ($page === '') {
    $graph[] = ['@type' => 'SoftwareApplication', 'name' => 'Órbita', 'description' => $desc, 'operatingSystem' => 'macOS 14+', 'applicationCategory' => 'DeveloperApplication', 'image' => SITE_URL . ORBITA_BASE . '/assets/orbita.webp', 'url' => $canon, 'inLanguage' => array_map('site_html_lang', array_keys(SITE_LANGS)), 'author' => ['@type' => 'Person', 'name' => 'David Vaz Guijarro', 'url' => SITE_URL . '/'], 'offers' => [['@type' => 'Offer', 'name' => 'Free', 'price' => 0, 'priceCurrency' => 'EUR'], ['@type' => 'Offer', 'name' => 'Pro', 'price' => 12.99, 'priceCurrency' => 'EUR']]];
    if ($faq) $graph[] = ['@type' => 'FAQPage', 'mainEntity' => $faq];
}
if (!$notFound) echo site_ld(['@context' => 'https://schema.org', '@graph' => $graph]);
?>
<link rel="icon" href="<?= ORBITA_BASE ?>/assets/orbita.webp">
<link rel="stylesheet" href="<?= ORBITA_BASE ?>/assets/orbita.css"><link rel="stylesheet" href="<?= ORBITA_BASE ?>/assets/projects.css"><link rel="stylesheet" href="<?= ORBITA_BASE ?>/assets/promo.css"></head>
<body>
<?php
$langsel = function () use ($code, $page): void { ?>
<details class="langsel"><summary aria-label="Idioma / Language"><?= site_flag($code) ?><span><?= h(SITE_LANGS[$code]) ?></span></summary><ul>
<?php foreach (SITE_LANGS as $lc => $nm): ?><li><a href="<?= h(ourl($lc, $page)) ?>" hreflang="<?= h($lc) ?>"<?= $lc === $code ? ' aria-current="true"' : '' ?>><?= site_flag($lc) ?><span><?= h($nm) ?></span></a></li>
<?php endforeach; ?></ul></details><?php };
if ($page === 'privacidad'): ?>
<header><a class="brand" href="<?= h(ourl($code)) ?>"><img src="<?= ORBITA_BASE ?>/assets/orbita.webp" alt="">Órbita</a><nav><?php $langsel(); ?></nav></header>
<main class="legal"><h1><?= h($f('pv_title')) ?></h1><p class="upd"><?= h($f('pv_upd')) ?></p>
<?php for ($i = 1; $i <= 6; $i++): ?><h2><?= h($f("pv_h$i")) ?></h2><p><?= h($f("pv_p$i")) ?></p>
<?php endfor; ?><h2><?= h($f('pv_hc')) ?></h2><p><?= h($f('pv_contact')) ?> <a href="https://x.com/davidvaz1999" rel="noopener">@davidvaz1999</a>.</p>
<p><a href="<?= h(ourl($code)) ?>"><?= h($f('pv_back')) ?></a></p></main>
<footer><a href="<?= h(ourl($code)) ?>" class="brand"><img alt="" src="<?= ORBITA_BASE ?>/assets/orbita.webp">Órbita</a><span><?= h($f('rights')) ?></span><a href="<?= h(site_url('/proyectos/', $code)) ?>"><?= h($f('foot_projects')) ?></a></footer>
</body></html>
<?php exit; endif; ?>
<?php $left = promo_campaign_left(); $PG = $left > 0 ? site_section($code, 'promo') : []; $giftUrl = promo_url($code, 'canjear');
if ($left > 0): ?><a class="giftbar" href="<?= h($giftUrl) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C11 3 12 8 12 8s1-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg><span><?= h(str_replace('{n}', (string)$left, (string)$PG['gift_top'])) ?></span><strong><?= h((string)$PG['gift_btn']) ?> →</strong></a>
<?php endif; ?>
<div class="sky">
<header><a class="brand" href="<?= h(ourl($code)) ?>"><img src="<?= ORBITA_BASE ?>/assets/orbita.webp" alt="">Órbita</a>
<nav><a href="#funciones"><?= h($f('nav_features')) ?></a><a href="#niveles"><?= h($f('nav_plans')) ?></a><a href="#preguntas"><?= h($f('nav_faq')) ?></a><a href="#proyectos"><?= h($f('nav_projects')) ?></a><?php $langsel(); ?></nav></header>
<svg class="orbit" aria-hidden="true" viewBox="0 0 1350 680" fill="none"><g transform="rotate(-16 675 340)" stroke="#8974e8" stroke-opacity=".29"><ellipse cx="675" cy="340" rx="705" ry="206"/><ellipse cx="675" cy="340" rx="756" ry="242" stroke-dasharray="3 8"/></g><defs><radialGradient id="ball" cx=".28" cy=".2" r=".82"><stop stop-color="#f8eeff"/><stop offset=".48" stop-color="#9976ff"/><stop offset="1" stop-color="#4330bb"/></radialGradient></defs><circle cx="1150" cy="61" r="17" fill="url(#ball)"/><circle cx="165" cy="352" r="10" fill="url(#ball)"/><path fill="#9277ef" d="M225 95q0 15 15 15-15 0-15 15 0-15-15-15 15 0 15-15M1090 292q0 12 12 12-12 0-12 12 0-12-12-12 12 0 12-12"/></svg>
<section class="intro"><img class="appicon" src="<?= ORBITA_BASE ?>/assets/orbita.webp" alt="" width="90" height="90"><div class="tag"><?= h($f('tag')) ?></div>
<h1><?= h($f('h1a')) ?> <em><?= h($f('h1b')) ?></em></h1><p><?= h($f('intro')) ?></p>
<div class="noads"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/></svg><span><strong><?= h($f('noads_b')) ?></strong> <?= h($f('noads_t')) ?></span></div>
<div class="actions"><a class="btn primary" id="download" href="#niveles"><span><?= h($f('cta_compare')) ?></span></a><?php if ($left > 0): ?><a class="btn gift" href="<?= h($giftUrl) ?>"><?= h((string)$PG['gift_btn']) ?></a><?php endif; ?><a class="btn" href="#demo"><?= h($f('cta_explore')) ?> ↓</a></div>
<div class="hint" id="note"><?= h($f('hint')) ?></div></section>
<figure id="demo"><div class="app"><div class="bar"><div class="lights"><i></i><i></i><i></i></div><span><?= h($f('demo_title')) ?></span><span class="branch">main</span></div>
<div class="work"><aside><strong><?= h($f('explorer')) ?></strong><div class="folder">⌄　<?= h($f('demo_site')) ?></div><div id="files"></div></aside>
<div style="min-width:0"><div class="tabs" aria-label="<?= h($f('tabs_aria')) ?>"></div><pre tabindex="0" aria-label="<?= h($f('code_aria')) ?>"></pre></div></div>
<div class="status"><span>main　 <?= h($f('saved')) ?></span><span id="lang"></span></div></div><figcaption><?= h($f('caption')) ?></figcaption></figure></div>
<main>
<section class="section" id="funciones"><div class="tag"><?= h($f('f_tag')) ?></div><h2><?= h($f('f_h2a')) ?><br><?= h($f('f_h2b')) ?></h2>
<div class="features"><article><div class="mark">&lt;/&gt;</div><h3><?= h($f('f1_h')) ?></h3><p><?= h($f('f1_p')) ?></p></article>
<article><div class="mark">±</div><h3><?= h($f('f2_h')) ?></h3><p><?= h($f('f2_p')) ?></p></article>
<article><div class="mark">&uarr;</div><h3><?= h($f('f3_h')) ?></h3><p><?= h($f('f3_p')) ?></p></article></div></section>
<?php $sums = promo_dmg_sums(); if ($sums !== null): $PI = site_section($code, 'promo'); ?>
<section class="section install" id="instalar"><h2><?= h((string)$PI['in_h2']) ?></h2>
<ol class="steps"><li><?= h((string)$PI['in_s1']) ?></li><li><?= h((string)$PI['in_s2']) ?></li></ol><p class="muted"><?= h((string)$PI['in_s3']) ?></p>
<details class="verify"><summary><?= h((string)$PI['in_vh']) ?></summary><p><?= h((string)$PI['in_vp']) ?></p>
<dl class="sums"><dt>SHA-256</dt><dd><code><?= h($sums['sha256']) ?></code></dd><dt>MD5</dt><dd><code><?= h($sums['md5']) ?></code></dd></dl>
<pre class="cmd"><code>shasum -a 256 ~/Downloads/Orbita.dmg
md5 ~/Downloads/Orbita.dmg</code></pre></details></section>
<?php endif; ?>
<section class="section" id="niveles"><h2><?= h($f('p_h2')) ?></h2><p><?= h($f('p_intro')) ?></p>
<?php if ($left > 0): ?><div class="giftcard"><div><div class="tag"><?= h((string)$PG['gift_tag']) ?></div><h3><?= h(str_replace('{n}', (string)$left, (string)$PG['gift_top'])) ?></h3><p><?= h((string)$PG['gift_p']) ?></p><ol class="giftsteps"><li><?= h((string)$PG['gift_s1']) ?></li><li><?= h((string)$PG['gift_s2']) ?></li><li><?= h((string)$PG['gift_s3']) ?></li></ol></div><a class="btn primary" href="<?= h($giftUrl) ?>"><?= h((string)$PG['gift_btn']) ?></a></div><?php endif; ?>
<div class="plans"><article class="plan featured"><h3>Pro</h3><div class="price"><?= h($money(12.99)) ?></div><div class="once"><?= h($f('forever')) ?></div><ul><?php foreach (['pro_l1','pro_l2','pro_l3'] as $k): ?><li><?= h($f($k)) ?></li><?php endforeach; ?></ul><a class="btn primary" href="<?= h($withLang('#vida')) ?>"><?= h($f('pro_cta')) ?></a></article>
<article class="plan"><h3>Free</h3><div class="price"><?= h($money0(0)) ?></div><div class="once"><?= h($f('forever')) ?></div><ul><?php foreach (['free_l1','free_l2','free_l3'] as $k): ?><li><?= h($f($k)) ?></li><?php endforeach; ?></ul></article></div>
<div id="comparar" class="comparison"><table><thead><tr><th><?= h($f('cmp_feature')) ?></th><th>Pro</th><th>Free</th></tr></thead><tbody>
<tr><th scope="row"><?= h($f('cmp_r1')) ?></th><td>∞</td><td>1</td></tr><tr><th scope="row"><?= h($f('cmp_r2')) ?></th><td>✓</td><td>—</td></tr><tr><th scope="row"><?= h($f('cmp_r3')) ?></th><td>✓</td><td>—</td></tr><tr><th scope="row"><?= h($f('cmp_r4')) ?></th><td>✓</td><td>—</td></tr></tbody></table></div></section>
<?php $rvs = promo_approved_reviews(); if ($rvs): $PR = site_section($code, 'promo'); ?>
<section class="section" id="opiniones"><h2><?= h((string)($PR['rv_h2'] ?? '')) ?></h2><p><?= h((string)($PR['rv_note'] ?? '')) ?></p><div class="reviews">
<?php foreach ($rvs as $rv): ?><figure class="review"><?= promo_stars((int)$rv['rating'], str_replace('{n}', (string)(int)$rv['rating'], (string)($PR['v_stars'] ?? ''))) ?><h3><?= h((string)$rv['title']) ?></h3><p><?= h((string)$rv['body']) ?></p><cite><?= h($rv['name'] !== '' ? (string)$rv['name'] : (string)($PR['rv_anon'] ?? '')) ?></cite></figure>
<?php endforeach; ?></div></section>
<?php endif; ?>
<section class="section faq" id="preguntas"><h2><?= h($f('faq_h2')) ?></h2><div>
<?php for ($i = 1; $i <= 7; $i++): if ($i === 5) continue; ?><details><summary><?= h($f("q$i")) ?></summary><p<?= $i === 2 ? ' id="install"' : '' ?>><?= h($f("a$i")) ?></p></details>
<?php endfor; ?></div></section>
<section class="project-pair" id="proyectos"><h2><?= h($f('more_h')) ?></h2><article class="project-tile"><img src="<?= ORBITA_BASE ?>/assets/zarpaftp.webp" alt="" width="72" height="72"><div><h3>ZarpaFTP</h3><p><?= h($f('zarpa_p')) ?></p><?php $zUrl = promo_zarpa_url($code); if ($zUrl === null): ?><p><strong><?= h((string)(site_section($code, 'promo')['expected'] ?? '')) ?></strong></p><?php endif; ?></div><?php if ($zUrl !== null): ?><a class="btn" href="<?= h($zUrl) ?>"><?= h($f('zarpa_cta')) ?> →</a><?php else: ?><a class="btn" href="<?= h(site_zarpa_path($code)) ?>"><?= h((string)(site_section($code, 'promo')['soon'] ?? '')) ?> →</a><?php endif; ?></article></section>
</main>
<footer><a href="#" class="brand"><img alt="" src="<?= ORBITA_BASE ?>/assets/orbita.webp">Órbita</a><span><?= h($f('rights')) ?></span><a href="<?= h(ourl($code, 'privacidad')) ?>"><?= h($f('foot_privacy')) ?></a><a href="<?= h(site_url('/proyectos/', $code)) ?>"><?= h($f('foot_projects')) ?></a><a href="https://x.com/davidvaz1999">X · @davidvaz1999</a></footer>
<?php
$html = "<!doctype html>\n<html lang=\"" . site_html_lang($code) . "\">\n  <head>\n    <title>" . $f('code_title') . "</title>\n    <link rel=\"stylesheet\" href=\"style.css\">\n    <script defer src=\"app.js\"></script>\n  </head>\n  <body>\n    <h1>" . $f('code_h') . "</h1>\n    <button>" . $f('code_btn') . "</button>\n  </body>\n</html>";
$css = "body {\n  display: grid;\n  place-content: center;\n  min-height: 100vh;\n  background: #17172a;\n  color: #eeeaff;\n  font-family: system-ui;\n}\n\nbutton {\n  background: #85ecff;\n  border-radius: 12px;\n}";
$js = "const button = document.querySelector(\"button\");\nconst title = document.querySelector(\"h1\");\n\nfunction greet() {\n  title.textContent = " . json_encode($f('code_hi'), JSON_UNESCAPED_UNICODE) . ";\n  button.textContent = " . json_encode($f('code_back'), JSON_UNESCAPED_UNICODE) . ";\n  button.onclick = () => location.reload();\n}\n\nbutton.addEventListener(\"click\", greet);";
$samples = [['index.html', 'HTML', '<>', $html], ['style.css', 'CSS', '#', $css], ['app.js', 'JavaScript', 'JS', $js]];
?>
<script>
const samples=<?= json_encode($samples, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
const T=<?= json_encode(['spaces' => $f('spaces'), 'dl_btn' => $f('dl_btn'), 'dl_note' => isset($sums['version']) ? preg_replace('/\b1\.0\b/', (string)$sums['version'], $f('dl_note'), 1) : $f('dl_note'), 'dl_install' => $f('dl_install')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
const $=s=>document.querySelector(s);
function select(i){
 document.querySelectorAll('[data-i]').forEach(b=>b.setAttribute('aria-pressed',String(+b.dataset.i===i)));
 const pre=$('pre');pre.replaceChildren();pre.scrollLeft=0;
 samples[i][3].split('\n').forEach((line,j)=>{
 const row=document.createElement('span');row.dataset.line=j+1;
 line.split(/("[^"]*"|<\/?[\w!]+|\b(?:function|const|return)\b|[\w-]+(?=:)|#[a-f0-9]{6})/gi).forEach((part,k)=>{
 if(!(k%2)){row.append(part);return}
 const el=document.createElement(part.startsWith('"')?'i':part.startsWith('<')||part.includes('-')?'u':'b');el.textContent=part;row.append(el)
 });pre.append(row)});
 $('#lang').textContent='UTF-8　 ·　 '+samples[i][1]+'　 ·　 '+T.spaces;
}
for(const parent of [$('#files'),$('.tabs')])samples.forEach(([name,lang,sym],i)=>{const b=document.createElement('button');b.dataset.i=i;const s=document.createElement('span');s.setAttribute('aria-hidden','true');s.className='sym '+['','css','js'][i];s.textContent=sym;b.append(s,name);b.onclick=()=>select(i);parent.append(b)});select(0);
if(location.protocol.startsWith('http'))fetch('<?= ORBITA_BASE ?>/Orbita.dmg',{method:'HEAD',cache:'no-store'}).then(r=>{
 if(!r.ok||r.redirected||/text\/html/i.test(r.headers.get('content-type')||'')||r.headers.get('content-length')==='0')return;
 $('#download').href='<?= ORBITA_BASE ?>/Orbita.dmg';$('#download span').textContent=T.dl_btn;$('#note').textContent=T.dl_note;$('#install').textContent=T.dl_install;
}).catch(()=>{});
</script>
</body>
</html>
