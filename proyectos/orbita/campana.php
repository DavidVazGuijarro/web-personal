<?php
declare(strict_types=1);
// Estado público que consulta la app Órbita: plazas libres de la campaña de regalo y, cuando ZarpaFTP ya está a la venta,
// el enlace a su página. No expone datos personales.
require __DIR__ . '/promo.php';
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Madrid');

/** ZarpaFTP está disponible cuando tiene enlace de App Store válido y la fecha de lanzamiento ya ha llegado. */
function campana_zarpa_url(string $lang): ?string {
    $dir = dirname(__DIR__) . '/zarpaftp';
    $file = is_file($dir . '/data/config.json') ? $dir . '/data/config.json' : null;
    $c = $file !== null ? json_decode((string)@file_get_contents($file), true) : null;
    if (!is_array($c)) return null;
    $store = (string)($c['appstore'] ?? '');
    $launch = strtotime((string)($c['launch_date'] ?? ''));
    if (!preg_match('~^https://apps[.]apple[.]com/[^?#]*id[0-9]+(?:[/?#]|$)~D', $store) || $launch === false || $launch > time()) return null;
    $url = 'https://davidvazguijarro.es/proyectos/zarpaftp/';
    // Solo los idiomas que ZarpaFTP ya tiene activos en su versión actual; si no, la portada en español.
    $langs = json_decode((string)@file_get_contents($dir . '/data/languages.json'), true);
    foreach (is_array($langs) ? $langs : [] as $l) {
        if (($l['code'] ?? '') === $lang && $lang !== 'es' && version_compare((string)($c['version'] ?? '1.0.0'), (string)($l['since'] ?? '999'), '>=') && is_file($dir . '/lang/' . $lang . '.json')) $url .= $lang . '/';
    }
    return $url;
}

$zarpa = campana_zarpa_url((string)($_GET['lang'] ?? 'es'));
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');
echo json_encode(['left' => promo_campaign_left(), 'zarpa' => $zarpa !== null, 'zarpa_url' => $zarpa]);
