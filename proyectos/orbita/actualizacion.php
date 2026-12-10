<?php
declare(strict_types=1);
// Última versión publicada del instalador de Órbita. La consulta la app para avisar de actualizaciones. Sin datos personales.
require __DIR__ . '/releases.php';
require dirname(__DIR__) . '/_site.php';
require __DIR__ . '/promo.php';
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');
// Las peticiones de reseña pendientes se envían después de contestar a la app.
register_shutdown_function(function () { if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request(); promo_send_review_requests(); });
$r = release_current();
if ($r === null) { echo json_encode(['available' => false]); exit; }
$lang = (string)($_GET['lang'] ?? 'es');
$lang = isset(SITE_LANGS[$lang]) ? $lang : 'es';
echo json_encode([
    'available' => true,
    'version' => $r['version'],
    'build' => (int)$r['build'],
    'notes' => '',
    'released' => (int)$r['created'],
    'size' => (int)$r['size'],
    'md5' => $r['md5'],
    'sha256' => $r['sha256'],
    'download' => 'https://davidvazguijarro.es/proyectos/orbita/Orbita.dmg',
    'page' => 'https://davidvazguijarro.es/proyectos/orbita/' . ($lang === 'es' ? '' : $lang . '/') . '#instalar',
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
