<?php
declare(strict_types=1);
// Entrega el instalador de Órbita (versión actual, o ?v=1.0.1) desde la carpeta privada. /Orbita.dmg apunta aquí
// cuando no hay un archivo físico con ese nombre.
require __DIR__ . '/releases.php';
ini_set('display_errors', '0');

$method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
if (!in_array($method, ['GET', 'HEAD'], true)) { http_response_code(405); header('Allow: GET, HEAD'); exit; }
$r = null;
try {
    $db = promo_db();
    $v = (string)($_GET['v'] ?? '');
    if ($v !== '' && release_version_ok($v)) { $q = $db->prepare('SELECT * FROM releases WHERE version=?'); $q->execute([$v]); $r = $q->fetch() ?: null; }
    elseif ($v === '') $r = release_current($db);
} catch (Throwable $e) { $r = null; }
$path = is_array($r) ? release_dir() . '/' . $r['file'] : '';
if ($r === null || !is_file($path)) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'No disponible'; exit; }

$name = ($_GET['v'] ?? '') === '' ? 'Orbita.dmg' : $r['file'];
header('Content-Type: application/x-apple-diskimage');
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . $name . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300');
header('ETag: "' . $r['sha256'] . '"');
if ($method === 'HEAD') exit;
try { $db->prepare('UPDATE releases SET downloads=downloads+1 WHERE id=?')->execute([$r['id']]); } catch (Throwable $e) {}
while (ob_get_level() > 0) ob_end_clean();
readfile($path);
