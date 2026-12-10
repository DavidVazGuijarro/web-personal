<?php
declare(strict_types=1);
// Copia de seguridad privada de cada compilación de ZarpaFTP (la sube release.sh). No se ofrece ni se enlaza desde ninguna página.
// Usa el mismo release_token de orbita-private.php. Los DMG se guardan FUERA de la raíz web (junto a orbita-private.php);
// si no existe ese archivo, en data/backups con acceso web denegado.
require_once __DIR__ . '/../orbita/orbita-license.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function out(int $code, array $body): never { http_response_code($code); echo json_encode($body, JSON_UNESCAPED_UNICODE); exit; }

const KEEP_LAST = 40;   // se conservan las últimas 40 copias; las más antiguas se borran

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(405, ['ok' => false, 'error' => 'Método no permitido.']);
$cfgPath = orbita_config_path();
$cfg = $cfgPath !== null ? (array)(include $cfgPath) : [];
$token = (string)($cfg['release_token'] ?? '');
$given = (string)($_POST['token'] ?? '');
if ($token === '' || strlen($token) < 24) out(503, ['ok' => false, 'error' => 'Falta release_token (mínimo 24 caracteres) en orbita-private.php.']);
if ($given === '' || !hash_equals($token, $given)) { usleep(400000); out(403, ['ok' => false, 'error' => 'Token no válido.']); }

$version = trim((string)($_POST['version'] ?? ''));
$build = trim((string)($_POST['build'] ?? ''));
if (!preg_match('/^[0-9]{1,3}(?:\.[0-9]{1,3}){1,2}$/D', $version) || !preg_match('/^[0-9]{1,6}$/D', $build)) out(400, ['ok' => false, 'error' => 'Versión o compilación no válidas.']);
$f = $_FILES['file'] ?? null;
if (!is_array($f) || (int)($f['error'] ?? 1) !== UPLOAD_ERR_OK) out(400, ['ok' => false, 'error' => 'No llegó el DMG (código ' . (int)($f['error'] ?? -1) . '; revisa upload_max_filesize del hosting).']);
if ((int)$f['size'] < 100000) out(400, ['ok' => false, 'error' => 'El archivo es demasiado pequeño para ser un DMG.']);

$dir = ($cfgPath !== null ? dirname($cfgPath) : __DIR__ . '/data') . '/zarpaftp-backups';
if (!is_dir($dir)) @mkdir($dir, 0750, true);
if ($cfgPath === null && is_dir($dir)) @file_put_contents($dir . '/.htaccess', "Require all denied\n");
if (!is_dir($dir) || !is_writable($dir)) out(500, ['ok' => false, 'error' => 'No se puede escribir en la carpeta de copias.']);

$name = sprintf('ZarpaFTP-%s-b%s-%s.dmg', $version, $build, gmdate('Ymd-His'));
if (!move_uploaded_file((string)$f['tmp_name'], $dir . '/' . $name)) out(500, ['ok' => false, 'error' => 'No se pudo guardar el DMG.']);
@chmod($dir . '/' . $name, 0640);

$all = glob($dir . '/ZarpaFTP-*.dmg') ?: [];
sort($all);   // el nombre lleva la fecha al final, así que el orden alfabético por versión/fecha basta para podar las más viejas por fecha de subida
usort($all, fn($a, $b) => filemtime($a) <=> filemtime($b));
$removed = 0;
while (count($all) > KEEP_LAST) { if (@unlink((string)array_shift($all))) $removed++; }

out(200, ['ok' => true, 'archivo' => $name, 'bytes' => (int)$f['size'], 'copias' => count($all), 'borradas' => $removed]);
