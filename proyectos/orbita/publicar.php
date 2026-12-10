<?php
declare(strict_types=1);
// Publicación automática de una versión de Órbita desde release.sh (sin pasar por el panel). Con producto=zarpaftp guarda una copia privada de ZarpaFTP.
// Requiere la clave `release_token` en orbita-private.php. Sube el DMG, guarda la firma y las novedades y la marca como actual.
require_once __DIR__ . '/releases.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function out(int $code, array $body): never { http_response_code($code); echo json_encode($body, JSON_UNESCAPED_UNICODE); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(405, ['ok' => false, 'error' => 'Método no permitido.']);
$cfgPath = orbita_config_path();
$cfg = $cfgPath !== null ? (array)(include $cfgPath) : [];
$token = (string)($cfg['release_token'] ?? '');
$given = (string)($_POST['token'] ?? '');
if ($token === '' || strlen($token) < 24) out(503, ['ok' => false, 'error' => 'Falta release_token (mínimo 24 caracteres) en orbita-private.php.']);
if ($given === '' || !hash_equals($token, $given)) { usleep(400000); out(403, ['ok' => false, 'error' => 'Token no válido.']); }

if (($_POST['producto'] ?? '') === 'zarpaftp') {
    // Copia de seguridad privada de una versión de ZarpaFTP (la sube su release.sh). No se ofrece al público.
    if (($_POST['accion'] ?? '') === 'estado') {
        $best = null;
        foreach (promo_db()->query('SELECT version, build FROM zarpaftp_builds')->fetchAll() as $r)
            if ($best === null || version_compare((string)$r['version'], (string)$best['version'], '>')) $best = $r;
        out(200, ['ok' => true, 'mas_alta' => $best === null ? null : ['version' => (string)$best['version'], 'build' => (int)$best['build']]]);
    }
    $f = $_FILES['file'] ?? null;
    if (!is_array($f) || (int)($f['error'] ?? 1) !== UPLOAD_ERR_OK) out(400, ['ok' => false, 'error' => 'No llegó el DMG (código ' . (int)($f['error'] ?? -1) . '; revisa upload_max_filesize del hosting).']);
    $err = zbuild_add(promo_db(), (string)$f['tmp_name'], trim((string)($_POST['version'] ?? '')), (int)($_POST['build'] ?? 0), trim((string)($_POST['notes'] ?? '')), ($_POST['reemplazar'] ?? '') === '1');
    if ($err !== null) out(400, ['ok' => false, 'error' => $err]);
    out(200, ['ok' => true, 'copia' => 'zarpaftp', 'version' => trim((string)$_POST['version']), 'build' => (int)$_POST['build']]);
}

if (($_POST['accion'] ?? '') === 'estado') {
    // Versión más alta publicada (la consulta release.sh antes de preguntar qué versión sacar).
    $best = null;
    foreach (promo_db()->query('SELECT version, build FROM releases')->fetchAll() as $r) {
        if ($best === null || version_compare((string)$r['version'], (string)$best['version'], '>')) $best = $r;
    }
    out(200, ['ok' => true, 'mas_alta' => $best === null ? null : ['version' => (string)$best['version'], 'build' => (int)$best['build']]]);
}

$version = trim((string)($_POST['version'] ?? ''));
$build = (int)($_POST['build'] ?? 0);
$sig = trim((string)($_POST['sig'] ?? ''));
$notes = trim((string)($_POST['notes'] ?? ''));
if ($notes !== '' && !is_array(json_decode($notes, true))) out(400, ['ok' => false, 'error' => 'Las novedades no son un JSON válido.']);
if ($sig !== '' && !preg_match('~^[A-Za-z0-9+/=]{40,120}$~D', $sig)) out(400, ['ok' => false, 'error' => 'Firma no válida.']);
$f = $_FILES['file'] ?? null;
if (!is_array($f) || (int)($f['error'] ?? 1) !== UPLOAD_ERR_OK) out(400, ['ok' => false, 'error' => 'No llegó el DMG (código ' . (int)($f['error'] ?? -1) . '; revisa upload_max_filesize del hosting).']);

$db = promo_db();
$q = $db->prepare('SELECT id FROM releases WHERE version=?'); $q->execute([$version]);
$id = $q->fetchColumn();
if ($id !== false) {
    $err = release_replace($db, (int)$id, (string)$f['tmp_name'], $build);
    if ($err === null && $notes !== '') $db->prepare('UPDATE releases SET notes=? WHERE id=?')->execute([$notes, (int)$id]);
    $action = 'actualizada';
} else {
    $err = release_add($db, (string)$f['tmp_name'], $version, $build, $notes, false);
    $action = 'creada';
}
if ($err !== null) out(400, ['ok' => false, 'error' => $err]);
if ($sig !== '') $db->prepare('UPDATE releases SET ed_signature=? WHERE version=?')->execute([$sig, $version]);
// Solo pasa a ser la «actual» si es la versión más alta (subir una 1.0.1 teniendo la 1.1.0 no la retrocede).
$highest = $version;
foreach ($db->query('SELECT version FROM releases')->fetchAll(PDO::FETCH_COLUMN) as $v) if (version_compare((string)$v, $highest, '>')) $highest = (string)$v;
$hasCurrent = (int)$db->query('SELECT COUNT(*) FROM releases WHERE current=1')->fetchColumn() > 0;
$isCurrent = false;
if ($highest === $version || !$hasCurrent) {
    $db->beginTransaction(); $db->exec('UPDATE releases SET current=0');
    $db->prepare('UPDATE releases SET current=1 WHERE version=?')->execute([$version]); $db->commit();
    $isCurrent = true;
}
out(200, ['ok' => true, 'version' => $version, 'accion' => $action, 'firma' => $sig !== '', 'actual' => $isCurrent]);
