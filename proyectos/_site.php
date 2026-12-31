<?php
declare(strict_types=1);
// Piezas comunes de la portada (/) y del listado (/proyectos/). No es accesible desde fuera.

const SITE_URL = 'https://davidvazguijarro.es';
const CONTACT_TO = 'vazguijarro@gmail.com';   // Destino del formulario de contacto.
const SITE_LANGS = ['es' => 'Español', 'en' => 'English', 'ca' => 'Català', 'de' => 'Deutsch', 'fr' => 'Français', 'it' => 'Italiano', 'gl' => 'Galego', 'pt' => 'Português', 'nl' => 'Nederlands', 'pl' => 'Polski', 'ru' => 'Русский', 'tr' => 'Türkçe', 'ja' => '日本語', 'zh' => '简体中文'];

if (!function_exists('h')) { function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } }

/** Edad actual (nacido el 31/01/1999), calculada en hora de Madrid. */
function site_age(): int {
    $tz = new DateTimeZone('Europe/Madrid');
    return (new DateTime('1999-01-31', $tz))->diff(new DateTime('now', $tz))->y;
}

function site_lang(): string {
    $l = (string)($_GET['lang'] ?? 'es');
    return isset(SITE_LANGS[$l]) ? $l : 'es';
}

/** URL de una página de la web con el idioma elegido (es sin parámetro). */
function site_url(string $path, string $lang): string {
    return $path . ($lang === 'es' ? '' : '?lang=' . $lang);
}

/** Sección ('site', 'orbita'…) del JSON de un idioma, con español como respaldo para claves que falten. */
function site_section(string $lang, string $section): array {
    static $cache = [];
    $k = $section . ':' . $lang;
    if (!isset($cache[$k])) {
        $load = function (string $l) use ($section): array {
            $j = json_decode((string)@file_get_contents(__DIR__ . '/lang/' . $l . '.json'), true);
            return is_array($j) && is_array($j[$section] ?? null) ? $j[$section] : [];
        };
        $cache[$k] = array_replace($load('es'), $lang === 'es' ? [] : $load($lang));
    }
    return $cache[$k];
}

function site_strings(string $lang): array { return site_section($lang, 'site'); }

/** Bandera del idioma (mismas banderas que la web de ZarpaFTP). */
function site_flag(string $code): string {
    static $flags = null;
    $flags ??= json_decode((string)@file_get_contents(__DIR__ . '/zarpaftp/data/flags.json'), true) ?: [];
    return '<svg class="flag" viewBox="0 0 30 20" width="22" height="15" aria-hidden="true"><g>' . ($flags[$code] ?? '') . '</g><rect width="30" height="20" fill="none" stroke="currentColor" stroke-opacity=".25"/></svg>';
}

/** Código BCP 47 para el atributo lang de la página. */
function site_html_lang(string $code): string { return $code === 'zh' ? 'zh-Hans' : ($code === 'pt' ? 'pt-PT' : $code); }

/** Configuración regional para Open Graph. */
function site_og_locale(string $code): string {
    return ['es' => 'es_ES', 'en' => 'en_US', 'ca' => 'ca_ES', 'de' => 'de_DE', 'fr' => 'fr_FR', 'it' => 'it_IT', 'gl' => 'gl_ES', 'pt' => 'pt_PT', 'nl' => 'nl_NL', 'pl' => 'pl_PL', 'ru' => 'ru_RU', 'tr' => 'tr_TR', 'ja' => 'ja_JP', 'zh' => 'zh_CN'][$code] ?? 'es_ES';
}

/** Datos estructurados JSON-LD (una etiqueta script). */
function site_ld(array $data): string {
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>' . "\n";
}

/** Idiomas que la web de ZarpaFTP tiene activos ahora (según la versión que muestra); si no se puede leer, solo español e inglés. */
function site_zarpa_langs(): array {
    static $langs = null;
    if ($langs !== null) return $langs;
    $dir = __DIR__ . '/zarpaftp/data';
    $cfg = json_decode((string)@file_get_contents(is_file($dir . '/config.json') ? $dir . '/config.json' : $dir . '/config.example.json'), true);
    $all = json_decode((string)@file_get_contents($dir . '/languages.json'), true);
    $version = is_array($cfg) ? (string)($cfg['version'] ?? '1.0.0') : '1.0.0';
    $langs = ['es', 'en'];
    foreach (is_array($all) ? $all : [] as $l) {
        $c = (string)($l['code'] ?? '');
        if ($c !== '' && isset(SITE_LANGS[$c]) && version_compare($version, (string)($l['since'] ?? '999'), '>=') && is_file(__DIR__ . '/zarpaftp/lang/' . $c . '.json')) $langs[] = $c;
    }
    return $langs = array_values(array_unique($langs));
}

/** Ruta de la web de ZarpaFTP en el idioma pedido; si ZarpaFTP aún no lo tiene, en inglés. */
function site_zarpa_path(string $lang): string {
    if (!in_array($lang, site_zarpa_langs(), true)) $lang = 'en';
    return '/proyectos/zarpaftp/' . ($lang === 'es' ? '' : $lang . '/');
}

function site_projects(string $lang, array $S): array {
    return [
        ['name' => 'ZarpaFTP', 'img' => '/proyectos/zarpaftp/assets/zarpaftp.webp', 'text' => $S['zarpa_p'],
         'url' => site_zarpa_path($lang)],
        ['name' => 'Órbita', 'img' => '/proyectos/orbita/assets/orbita.webp', 'text' => $S['orbita_p'],
         'url' => '/proyectos/orbita/' . ($lang === 'es' ? '' : $lang . '/')],
        ['name' => 'Nami', 'img' => '/proyectos/nami/assets/nami.webp', 'text' => $S['nami_p'],
         'url' => site_url('/proyectos/nami/', $lang)],
    ];
}

/** Idioma para una página de error: prefijo /xx/ de la URL, ?lang= o Accept-Language; si nada coincide, inglés. */
function site_error_lang(): string {
    $uri = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (preg_match('~^/proyectos/(?:orbita|zarpaftp)/([a-z]{2})(?:/|$)~', $uri, $m) && isset(SITE_LANGS[$m[1]])) return $m[1];
    $q = (string)($_GET['lang'] ?? '');
    if (isset(SITE_LANGS[$q])) return $q;
    foreach (explode(',', (string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')) as $part) {
        $tag = strtolower(trim(explode(';', $part)[0]));
        $base = substr($tag, 0, 2);
        if (isset(SITE_LANGS[$base])) return $base;
    }
    return 'en';
}

/** Página 404 traducida (estado 404, sin indexar) y fin del script. */
function site_not_found(?string $lang = null): never {
    $lang = $lang !== null && isset(SITE_LANGS[$lang]) ? $lang : site_error_lang();
    $S = site_strings($lang);
    http_response_code(404);
    header('Cache-Control: no-store');
    $GLOBALS['site_noindex'] = true;
    site_page_start($lang, '/proyectos/', (string)$S['nf_h'] . ' · ' . $S['name'], (string)$S['nf_p'], $S);
    ?><section class="hero compact"><div class="wrap"><h1><?= h($S['nf_h']) ?></h1><p class="lead"><?= h($S['nf_p']) ?></p><p><a class="btn" href="<?= h(site_url('/', $lang)) ?>"><?= h($S['nf_btn']) ?></a></p></div></section>
<?php
    site_page_end($lang, $S);
    exit;
}

function site_page_start(string $lang, string $path, string $title, string $desc, array $S): void {
    $canon = SITE_URL . $path;
    ?><!doctype html>
<html lang="<?= h(site_html_lang($lang)) ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (!empty($GLOBALS['site_noindex'])): ?><meta name="robots" content="noindex"><?php endif; ?><title><?= h($title) ?></title><meta name="description" content="<?= h($desc) ?>">
<link rel="canonical" href="<?= h($canon . ($lang === 'es' ? '' : '?lang=' . $lang)) ?>">
<?php foreach (SITE_LANGS as $lc => $nm): ?><link rel="alternate" hreflang="<?= h($lc) ?>" href="<?= h($canon . ($lc === 'es' ? '' : '?lang=' . $lc)) ?>">
<?php endforeach; ?><link rel="alternate" hreflang="x-default" href="<?= h($canon) ?>">
<meta property="og:title" content="<?= h($title) ?>"><meta property="og:description" content="<?= h($desc) ?>"><meta property="og:url" content="<?= h($canon . ($lang === 'es' ? '' : '?lang=' . $lang)) ?>"><meta property="og:type" content="website">
<meta property="og:site_name" content="<?= h($S['name']) ?>"><meta property="og:locale" content="<?= h(site_og_locale($lang)) ?>"><meta property="og:image" content="<?= h(SITE_URL) ?>/proyectos/zarpaftp/assets/zarpaftp.webp">
<meta name="twitter:card" content="summary"><meta name="twitter:site" content="@davidvaz1999"><meta name="twitter:title" content="<?= h($title) ?>"><meta name="twitter:description" content="<?= h($desc) ?>">
<?php if ($path === '/'): ?><?= site_ld(['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'WebSite', '@id' => SITE_URL . '/#web', 'url' => SITE_URL . '/', 'name' => $S['name'], 'inLanguage' => site_html_lang($lang)],
    ['@type' => 'Person', '@id' => SITE_URL . '/#yo', 'name' => $S['name'], 'jobTitle' => $S['role'], 'url' => SITE_URL . '/', 'sameAs' => ['https://x.com/davidvaz1999'], 'homeLocation' => ['@type' => 'Place', 'name' => 'Badalona, Barcelona, España']],
]]) ?><?php elseif ($path === '/proyectos/'): ?><?= site_ld(['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'CollectionPage', 'name' => $title, 'description' => $desc, 'url' => $canon, 'inLanguage' => site_html_lang($lang), 'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'item' => ['@type' => 'SoftwareApplication', 'name' => 'ZarpaFTP', 'applicationCategory' => 'DeveloperApplication', 'operatingSystem' => 'macOS', 'url' => SITE_URL . site_zarpa_path($lang)]],
        ['@type' => 'ListItem', 'position' => 2, 'item' => ['@type' => 'SoftwareApplication', 'name' => 'Órbita', 'applicationCategory' => 'DeveloperApplication', 'operatingSystem' => 'macOS', 'url' => SITE_URL . '/proyectos/orbita/' . ($lang === 'es' ? '' : $lang . '/')]],
        ['@type' => 'ListItem', 'position' => 3, 'item' => ['@type' => 'SoftwareApplication', 'name' => 'Nami', 'applicationCategory' => 'HealthApplication', 'operatingSystem' => 'iOS, Android', 'url' => SITE_URL . site_url('/proyectos/nami/', $lang)]],
    ]]],
    ['@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => $S['name'], 'item' => SITE_URL . '/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $S['projects'], 'item' => $canon],
    ]],
]]) ?><?php endif; ?><link rel="icon" href="/proyectos/zarpaftp/assets/zarpaftp.webp" type="image/webp">
<link rel="stylesheet" href="/proyectos/assets/site.css"></head><body>
<header class="top"><div class="wrap bar"><a class="brand" href="<?= h(site_url('/', $lang)) ?>"><?= h($S['name']) ?></a>
<nav><a href="<?= h(site_url('/', $lang)) ?>#sobre-mi"><?= h($S['about']) ?></a><a href="<?= h(site_url('/proyectos/', $lang)) ?>"><?= h($S['projects']) ?></a><a href="<?= h(site_url('/', $lang)) ?>#contacto"><?= h($S['contact']) ?></a>
<details class="langsel"><summary aria-label="Idioma / Language"><?= site_flag($lang) ?><span><?= h(SITE_LANGS[$lang]) ?></span></summary><ul>
<?php foreach (SITE_LANGS as $lc => $nm): ?><li><a href="<?= h(site_url($path, $lc)) ?>" hreflang="<?= h($lc) ?>"<?= $lc === $lang ? ' aria-current="true"' : '' ?>><?= site_flag($lc) ?><span><?= h($nm) ?></span></a></li>
<?php endforeach; ?></ul></details></nav></div></header>
<main>
<?php
}

function site_project_cards(string $lang, array $S): void {
    ?><div class="cards"><?php foreach (site_projects($lang, $S) as $p): ?>
<a class="pcard" href="<?= h($p['url']) ?>"><img src="<?= h($p['img']) ?>" alt="" width="64" height="64"><span><strong><?= h($p['name']) ?></strong><em><?= h($p['text']) ?></em></span>
<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
<?php endforeach; ?></div><?php
}

function site_page_end(string $lang, array $S): void {
    ?></main>
<footer><div class="wrap foot"><span><?= h($S['rights']) ?></span><span><a href="<?= h(site_url('/proyectos/', $lang)) ?>"><?= h($S['projects']) ?></a> · <a class="xlink" href="https://x.com/davidvaz1999" rel="noopener" aria-label="X (@davidvaz1999)" title="@davidvaz1999"><?= site_x_icon() ?></a></span></div></footer>
</body></html>
<?php
}

/** Logo de X (SVG). */
function site_x_icon(int $size = 18): string {
    return '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="currentColor" aria-hidden="true"><path d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.8L17.8 3zm-1.1 16.2h1.7L7.3 4.7H5.5l11.2 14.5z"/></svg>';
}

// ---------------------------------------------------------------- Formulario de contacto

function contact_key(): string {
    return hash('sha256', __FILE__ . '|' . php_uname('n') . '|' . (string)@filesize(__FILE__));
}

/** Marca de tiempo firmada: sirve para descartar envíos instantáneos de bots. */
function contact_token(): string {
    $t = (string)time();
    return $t . '.' . hash_hmac('sha256', $t, contact_key());
}

function contact_token_ok(string $tok): bool {
    $p = explode('.', $tok, 2);
    if (count($p) !== 2 || !ctype_digit($p[0])) return false;
    if (!hash_equals(hash_hmac('sha256', $p[0], contact_key()), $p[1])) return false;
    $age = time() - (int)$p[0];
    return $age >= 3 && $age <= 7200;
}

/** Máximo 3 mensajes cada 10 minutos por dirección IP. */
function contact_rate_ok(): bool {
    $file = sys_get_temp_dir() . '/dv-contact-' . hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')) . '.json';
    $now = time();
    $hits = [];
    $raw = @file_get_contents($file);
    if ($raw !== false) { $d = json_decode($raw, true); if (is_array($d)) $hits = array_values(array_filter($d, fn($x) => is_int($x) && $now - $x < 600)); }
    if (count($hits) >= 3) return false;
    $hits[] = $now;
    @file_put_contents($file, json_encode($hits), LOCK_EX);
    return true;
}

/**
 * Procesa el formulario si llega un POST. Devuelve estado ('', 'ok', 'invalid', 'wait', 'fail') y los valores enviados.
 */
function contact_handle(string $lang): array {
    $r = ['status' => '', 'reason' => 'general', 'name' => '', 'email' => '', 'message' => ''];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_POST['form'] ?? '') !== 'contact') return $r;

    $line = fn($v, int $max): string => mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$v)), 0, $max);
    $reason = (string)($_POST['reason'] ?? 'general');
    $r['reason'] = in_array($reason, ['general', 'zarpaftp', 'orbita', 'nami', 'work', 'other'], true) ? $reason : 'general';
    $r['name'] = $line($_POST['name'] ?? '', 100);
    $r['email'] = $line($_POST['email'] ?? '', 150);
    $r['message'] = mb_substr(trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)($_POST['message'] ?? ''))), 0, 3000);

    // Cebo para bots: este campo está oculto y debe llegar vacío.
    if (trim((string)($_POST['website'] ?? '')) !== '') { $r['status'] = 'ok'; return $r; }
    if (!contact_token_ok((string)($_POST['t'] ?? ''))) { $r['status'] = 'invalid'; return $r; }
    if ($r['name'] === '' || !filter_var($r['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($r['message']) < 10) { $r['status'] = 'invalid'; return $r; }
    if (!contact_rate_ok()) { $r['status'] = 'wait'; return $r; }

    $label = ['general' => 'General', 'zarpaftp' => 'ZarpaFTP', 'orbita' => 'Órbita', 'nami' => 'Nami', 'work' => 'Colaboración', 'other' => 'Otro'][$r['reason']];
    $subject = '=?UTF-8?B?' . base64_encode('Contacto web [' . $label . ']: ' . $r['name']) . '?=';
    $body = "Motivo: {$label}\nNombre: {$r['name']}\nCorreo: {$r['email']}\nIdioma de la web: {$lang}\n\n{$r['message']}\n";
    $headers = implode("\r\n", [
        'From: Web David Vaz <noreply@davidvazguijarro.es>',
        'Reply-To: ' . $r['email'],
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'X-Mailer: PHP/' . PHP_VERSION,
    ]);
    $r['status'] = @mail(CONTACT_TO, $subject, $body, $headers) ? 'ok' : 'fail';
    return $r;
}
