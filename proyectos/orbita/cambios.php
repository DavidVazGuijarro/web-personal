<?php
declare(strict_types=1);
// Historial de cambios de Órbita (añadido, mejorado, corregido, eliminado) por versión, en el idioma pedido. Sin datos personales.
require __DIR__ . '/releases.php';
require dirname(__DIR__) . '/_site.php';
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');
$lang = (string)($_GET['lang'] ?? 'es');
$lang = isset(SITE_LANGS[$lang]) ? $lang : 'es';
$since = (string)($_GET['since'] ?? '');
echo json_encode(['releases' => release_changelog($lang, release_version_ok($since) ? $since : null)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
