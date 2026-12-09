<?php
declare(strict_types=1);
// Panel privado único de davidvazguijarro.es/proyectos: Órbita (pagos, licencias, regalos) y ZarpaFTP (versión, precios, enlaces).
// Contraseña: 'admin_hash' en orbita-private.php (fuera de la raíz web). Si no existe, se admite el de ZarpaFTP (data/config.json).

require dirname(__DIR__) . '/orbita/orbita-license.php';
require dirname(__DIR__) . '/zarpaftp/lib.php';
require dirname(__DIR__) . '/orbita/promo-db.php';
require dirname(__DIR__) . '/orbita/releases.php';

ini_set('display_errors', '0');
date_default_timezone_set('Europe/Madrid');
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');

$https = (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_name('proyectos_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));

$H = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$configPath = orbita_config_path();
$c = $configPath !== null ? require $configPath : [];
if (!is_array($c)) $c = [];
$zc = cfg();
$hash = (string)($c['admin_hash'] ?? '') !== '' ? (string)$c['admin_hash'] : (string)($zc['admin_hash'] ?? '');
$self = strtok((string)($_SERVER['REQUEST_URI'] ?? 'index.php'), '?');
$tabQ = (string)($_GET['s'] ?? '');
$tab = in_array($tabQ, ['zarpaftp', 'promo', 'versiones'], true) ? $tabQ : 'orbita';

/** Máximo 5 fallos de acceso cada 15 minutos por IP. */
function adminLocked(bool $record = false): bool {
    $file = sys_get_temp_dir() . '/orbita-admin-' . hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')) . '.json';
    $now = time();
    $raw = @file_get_contents($file);
    $d = $raw !== false ? json_decode($raw, true) : [];
    $hits = is_array($d) ? array_values(array_filter($d, fn($x) => is_int($x) && $now - $x < 900)) : [];
    if ($record) { $hits[] = $now; @file_put_contents($file, json_encode($hits), LOCK_EX); }
    return count($hits) >= 5;
}

function adminPage(string $title, string $body): void {
    $t = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . $t . ' · Proyectos</title><style>
*{box-sizing:border-box}body{margin:0;color:#242138;background:#f7f7fb;font:15px/1.5 system-ui,sans-serif}
main{width:min(100% - 32px,1100px);margin:auto;padding:24px 0 48px}
h1{font-size:28px;letter-spacing:-.03em;margin:0 0 4px}h2{font-size:18px;margin:28px 0 10px}
a{color:#493aa8}.muted,.hint{color:#59566c}.hint{font-size:13px}.top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.tabs{display:flex;gap:8px;margin:0 0 18px;flex-wrap:wrap}
.card{background:#fff;border:1px solid #dcd9e8;border-radius:16px;padding:20px}.box{max-width:420px;margin:12vh auto}
label{display:grid;gap:6px;font-weight:600;font-size:14px;margin:12px 0}input,select{font:inherit;padding:10px 12px;border:1px solid #bdb8d3;border-radius:10px;width:100%;background:#fff}
button,.btn{font:inherit;font-weight:650;border:0;border-radius:10px;padding:10px 16px;background:#5140ae;color:#fff;cursor:pointer;text-decoration:none;display:inline-block}
.btn.alt,button.alt{background:#e8e3ff;color:#302557}.err{color:#a12729}.okmsg{color:#17643e}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}.stat{background:#fff;border:1px solid #dcd9e8;border-radius:14px;padding:14px 16px}.stat b{display:block;font-size:24px;letter-spacing:-.02em}
.filters,.row{display:flex;gap:10px;flex-wrap:wrap;align-items:end}.filters label{margin:0;flex:1;min-width:150px}.row select,.row input{max-width:260px}
.wrap{overflow-x:auto}table{border-collapse:collapse;width:100%;min-width:640px;background:#fff;border:1px solid #dcd9e8;border-radius:14px}
th,td{padding:10px 12px;text-align:left;border-bottom:1px solid #ecebf3;vertical-align:top}th{font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:#59566c}
tr.cur td{background:#efeaff}
.tag{display:inline-block;padding:2px 9px;border-radius:99px;font-size:12px;font-weight:650;background:#e8e3ff;color:#35258a}
.paid{background:#d8f3e4;color:#17643e}.refunded,.disputed{background:#fbdcdc;color:#a12729}.unverified{background:#fff0c2;color:#664d03}
code{font:12px/1.5 ui-monospace,monospace;word-break:break-all;display:block;background:#f3f2f9;padding:8px;border-radius:8px;margin-top:6px;user-select:all}
p code{display:inline;padding:1px 5px}
details summary{cursor:pointer;color:#493aa8}
</style></head><body><main>' . $body . '</main></body></html>';
}

// ---------------------------------------------------------------- Sin configurar
if ($hash === '') {
    $generated = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $pw = (string)($_POST['password'] ?? '');
        if (strlen($pw) >= 12) $generated = password_hash($pw, PASSWORD_DEFAULT);
    }
    adminPage('Configurar acceso', '<div class="card box"><h1>Configurar el panel</h1>
<p class="muted">Aún no hay contraseña de administrador. Escribe una (mínimo 12 caracteres) y copia la línea resultante dentro de <b>orbita-private.php</b>, fuera de la raíz web.</p>
<form method="post" action="' . $H($self) . '"><input type="hidden" name="csrf" value="' . $H($_SESSION['csrf']) . '">
<label>Contraseña nueva<input type="password" name="password" minlength="12" required autocomplete="new-password"></label>
<button>Generar línea</button></form>' .
        ($generated !== '' ? '<p class="okmsg">Añade esta línea al array de orbita-private.php:</p><code>\'admin_hash\' =&gt; \'' . $H(str_replace("'", "\\'", $generated)) . '\',</code>' : '') . '</div>');
    exit;
}

// ---------------------------------------------------------------- Acceso
$post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
$csrfOk = $post && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));
$error = '';

if ($post && $csrfOk && ($_POST['action'] ?? '') === 'logout') {
    $_SESSION = []; session_destroy();
    header('Location: ' . $self, true, 303); exit;
}

if (empty($_SESSION['admin'])) {
    if ($post && $csrfOk && ($_POST['action'] ?? '') === 'login') {
        if (adminLocked()) {
            $error = 'Demasiados intentos. Espera unos minutos.';
        } elseif (password_verify((string)($_POST['password'] ?? ''), $hash)) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            $_SESSION['csrf'] = bin2hex(random_bytes(24));
            header('Location: ' . $self . ($tab !== 'orbita' ? '?s=' . $tab : ''), true, 303); exit;
        } else {
            adminLocked(true);
            usleep(400000);
            $error = 'Contraseña incorrecta.';
        }
    }
    adminPage('Acceso', '<div class="card box"><h1>Panel de proyectos</h1><p class="muted">Acceso privado.</p>' .
        ($error !== '' ? '<p class="err" role="alert">' . $H($error) . '</p>' : '') .
        '<form method="post" action="' . $H($self . ($tab !== 'orbita' ? '?s=' . $tab : '')) . '"><input type="hidden" name="csrf" value="' . $H($_SESSION['csrf']) . '"><input type="hidden" name="action" value="login">
<label>Contraseña<input type="password" name="password" required autofocus autocomplete="current-password"></label><button>Entrar</button></form></div>');
    exit;
}

$extensions = extension_loaded('sodium') && extension_loaded('curl');
$csrfField = '<input type="hidden" name="csrf" value="' . $H($_SESSION['csrf']) . '">';
$notice = ''; $noticeErr = '';

// ---------------------------------------------------------------- Acciones de ZarpaFTP
if ($post && $csrfOk && $tab === 'zarpaftp') {
    $do = (string)($_POST['do'] ?? '');
    $changed = false;
    if ($do === 'version') {
        $v = trim((string)($_POST['version'] ?? ''));
        if (ver_ok($v)) { $zc['version'] = $v; if (!in_array($v, $zc['versions'], true)) $zc['versions'][] = $v; $notice = "La web muestra ahora la versión $v."; $changed = true; } else $noticeErr = 'Versión no válida (usa el formato 1.2.0).';
    } elseif ($do === 'addversion') {
        $v = trim((string)($_POST['newversion'] ?? ''));
        if (ver_ok($v)) { if (!in_array($v, $zc['versions'], true)) $zc['versions'][] = $v; $notice = "Versión $v añadida."; $changed = true; } else $noticeErr = 'Versión no válida (usa el formato 1.7.0).';
    } elseif ($do === 'prices') {
        $date = trim((string)($_POST['launch_date'] ?? ''));
        if ($date !== '' && !launch_date($date)) $noticeErr = 'Introduce una fecha válida.';
        else { $zc['launch_date'] = $date; $notice = 'Fecha de lanzamiento guardada.'; $changed = true; }
    } elseif ($do === 'links') {
        $store = trim((string)($_POST['appstore'] ?? '')); $orb = trim((string)($_POST['orbita'] ?? '')); $site = trim((string)($_POST['site_url'] ?? ''));
        $okUrl = fn($u) => $u === '' || (bool)preg_match('#^https://[^\s"<>]+$#', $u);
        if (!$okUrl($store) || !$okUrl($orb) || !$okUrl($site) || $site === '') $noticeErr = 'Las direcciones deben empezar por https://';
        else { $zc['appstore'] = $store; $zc['orbita'] = $orb; $zc['site_url'] = $site; $notice = 'Enlaces guardados.'; $changed = true; }
    }
    if ($changed && !save_cfg($zc)) { $noticeErr = 'No se pudo guardar. Comprueba que la carpeta zarpaftp/data/ tenga permisos de escritura.'; $notice = ''; }
}

// ---------------------------------------------------------------- Acciones de Órbita
$gift = null; $giftError = ''; $giftMail = ''; $hashLine = '';
$mode = $extensions ? stripe_mode($c, true) : null;
$secret = $mode['secret'] ?? (string)base64_decode((string)($c['secret'] ?? ''), true);
if ($post && $csrfOk && $tab === 'orbita') {
    if (($_POST['action'] ?? '') === 'gift') {
        $gift = $extensions ? orbitaGiftLicense((string)($_POST['email'] ?? ''), (string)($_POST['device'] ?? ''), $secret) : null;
        if ($gift === null) $giftError = 'Revisa el correo y el código de dispositivo (32 caracteres hexadecimales) y que la clave secreta esté configurada.';
        elseif (!empty($_POST['send'])) $giftMail = orbitaSendGiftMail((string)($_POST['email'] ?? ''), $gift) ? 'ok' : 'fail';
    }
}
if ($post && $csrfOk && ($_POST['action'] ?? '') === 'hash' && strlen((string)($_POST['password'] ?? '')) >= 12) {
    $hashLine = password_hash((string)$_POST['password'], PASSWORD_DEFAULT);
}
$hashOut = $hashLine !== '' ? '<p class="okmsg">Sustituye la línea admin_hash de orbita-private.php por esta:</p><code>\'admin_hash\' =&gt; \'' . $H(str_replace("'", "\\'", $hashLine)) . '\',</code>' : '';

$logout = '<form method="post" action="' . $H($self) . '">' . $csrfField . '<input type="hidden" name="action" value="logout"><button class="btn alt">Salir</button></form>';
$tabs = '<div class="tabs"><a class="btn' . ($tab === 'orbita' ? '' : ' alt') . '" href="' . $H($self) . '">Órbita</a><a class="btn' . ($tab === 'zarpaftp' ? '' : ' alt') . '" href="' . $H($self) . '?s=zarpaftp">ZarpaFTP</a><a class="btn' . ($tab === 'promo' ? '' : ' alt') . '" href="' . $H($self) . '?s=promo">Campañas y reseñas</a><a class="btn' . ($tab === 'versiones' ? '' : ' alt') . '" href="' . $H($self) . '?s=versiones">Versiones</a></div>';

// ================================================================ CAMPAÑAS Y RESEÑAS
if ($tab === 'promo') {
    $pn = ''; $pe = '';
    $db = null;
    try { $db = promo_db(); } catch (Throwable $e) { $pe = 'No se puede abrir la base de datos (¿está activada la extensión pdo_sqlite y es escribible la carpeta de orbita-private.php?).'; }
    if ($db !== null && $post && $csrfOk) {
        $do = (string)($_POST['do'] ?? '');
        if ($do === 'newcamp') {
            $label = trim((string)($_POST['label'] ?? '')); $max = (int)($_POST['max'] ?? 0); $days = (int)($_POST['days'] ?? 0);
            if ($label === '' || mb_strlen($label) > 80 || $max < 1 || $max > 10000 || $days < 1 || $days > 365) $pe = 'Revisa el nombre (hasta 80 caracteres), las plazas (1–10000) y los días (1–365).';
            else { $code = promo_new_code(); $db->prepare('INSERT INTO campaigns(code,label,max_uses,expires,closed,created) VALUES(?,?,?,?,0,?)')->execute([$code, $label, $max, time() + $days * 86400, time()]); $pn = 'Campaña creada: ' . promo_code_fmt($code); }
        } elseif ($do === 'camp') {
            $db->prepare('UPDATE campaigns SET closed=? WHERE code=?')->execute([(int)($_POST['closed'] ?? 0) === 1 ? 1 : 0, promo_code_norm((string)($_POST['code'] ?? ''))]); $pn = 'Campaña actualizada.';
        } elseif ($do === 'review') {
            $st = (string)($_POST['status'] ?? '');
            $rid = (int)($_POST['id'] ?? 0);
            if ($st === 'delete') { $db->prepare('DELETE FROM reviews WHERE redemption=?')->execute([$rid]); $pn = 'Reseña eliminada.'; }
            elseif (in_array($st, ['approved', 'hidden', 'pending'], true)) { $db->prepare('UPDATE reviews SET status=? WHERE redemption=?')->execute([$st, $rid]); $pn = 'Reseña actualizada.'; }
        }
    }
    if ($db !== null && ($_GET['csv'] ?? '') === '1') {
        $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v;
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="orbita-canjes-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Fecha', 'Campaña', 'Correo', 'Dispositivo', 'Idioma', 'Valoración', 'Estado reseña'], ';');
        foreach ($db->query('SELECT r.created,c.label,r.email,r.device,r.lang,v.rating,v.status FROM redemptions r LEFT JOIN campaigns c ON c.code=r.campaign LEFT JOIN reviews v ON v.redemption=r.id ORDER BY r.id DESC') as $r)
            fputcsv($out, [date('Y-m-d H:i', (int)$r['created']), $safe($r['label']), $safe($r['email']), $r['device'], $r['lang'], $r['rating'], $r['status']], ';');
        fclose($out); exit;
    }
    $body = '<div class="top"><div><h1>Panel de proyectos</h1><span class="muted">Campañas de licencias y reseñas de Órbita</span></div>' . $logout . '</div>' . $tabs;
    if ($pn !== '') $body .= '<p class="okmsg" role="status">' . $H($pn) . '</p>';
    if ($pe !== '') $body .= '<p class="err" role="alert">' . $H($pe) . '</p>';
    if ($db !== null) {
        $url = 'https://davidvazguijarro.es/proyectos/orbita/canjear';
        $body .= '<h2>Nueva campaña</h2><div class="card"><p class="muted">Cada campaña genera un código largo y aleatorio. Quien lo use canjea una licencia Pro ligada a su Mac desde <a href="' . $H($url) . '" target="_blank" rel="noopener">' . $H($url) . '</a> (también existe en cada idioma, p. ej. <code>/en/canjear</code>).</p>
<form method="post" action="?s=promo" class="row">' . $csrfField . '<input type="hidden" name="do" value="newcamp"><label>Nombre (p. ej. Reddit ES)<input name="label" maxlength="80" required></label><label>Plazas<input type="number" name="max" min="1" max="10000" value="20" required></label><label>Días de validez<input type="number" name="days" min="1" max="365" value="30" required></label><button>Crear campaña</button></form></div>';
        $camps = $db->query('SELECT c.*, (SELECT COUNT(*) FROM redemptions r WHERE r.campaign=c.code) AS used FROM campaigns c ORDER BY created DESC')->fetchAll();
        $body .= '<h2>Campañas</h2><div class="wrap"><table><thead><tr><th>Nombre</th><th>Código</th><th>Usadas</th><th>Caduca</th><th>Estado</th><th></th></tr></thead><tbody>';
        foreach ($camps as $c2) {
            $exp = (int)$c2['expires']; $open = (int)$c2['closed'] === 0 && $exp >= time() && (int)$c2['used'] < (int)$c2['max_uses'];
            $body .= '<tr><td>' . $H($c2['label']) . '</td><td><code>' . $H(promo_code_fmt($c2['code'])) . '</code></td><td>' . (int)$c2['used'] . ' / ' . (int)$c2['max_uses'] . '</td><td>' . $H(date('d/m/Y', $exp)) . '</td><td><span class="tag ' . ($open ? 'paid' : 'refunded') . '">' . ($open ? 'Abierta' : ((int)$c2['closed'] ? 'Cerrada' : ($exp < time() ? 'Caducada' : 'Completa'))) . '</span></td>'
                . '<td><form method="post" action="?s=promo">' . $csrfField . '<input type="hidden" name="do" value="camp"><input type="hidden" name="code" value="' . $H($c2['code']) . '"><input type="hidden" name="closed" value="' . ((int)$c2['closed'] ? 0 : 1) . '"><button class="alt">' . ((int)$c2['closed'] ? 'Reabrir' : 'Cerrar') . '</button></form></td></tr>';
        }
        if (!$camps) $body .= '<tr><td colspan="6" class="muted">Aún no hay campañas.</td></tr>';
        $body .= '</tbody></table></div>';
        $reds = $db->query('SELECT r.*, c.label, v.rating, v.status AS vstatus FROM redemptions r LEFT JOIN campaigns c ON c.code=r.campaign LEFT JOIN reviews v ON v.redemption=r.id ORDER BY r.id DESC LIMIT 1000')->fetchAll();
        $body .= '<h2>Registro de canjes</h2><p><a class="btn alt" href="?s=promo&amp;csv=1">Descargar CSV</a></p><div class="wrap"><table><thead><tr><th>Fecha</th><th>Campaña</th><th>Correo</th><th>Dispositivo</th><th>Idioma</th><th>Reseña</th></tr></thead><tbody>';
        $stl = ['pending' => 'Pendiente', 'approved' => 'Visible', 'hidden' => 'Oculta'];
        foreach ($reds as $r) $body .= '<tr><td>' . $H(date('d/m/Y H:i', (int)$r['created'])) . '</td><td>' . $H((string)$r['label']) . '</td><td>' . $H($r['email']) . '</td><td><small>' . $H($r['device']) . '</small></td><td>' . $H($r['lang']) . '</td><td>' . ($r['rating'] !== null ? (int)$r['rating'] . ' / 5 · ' . $H($stl[$r['vstatus']] ?? '') : '<span class="muted">—</span>') . '</td></tr>';
        if (!$reds) $body .= '<tr><td colspan="6" class="muted">Todavía nadie ha canjeado una licencia.</td></tr>';
        $body .= '</tbody></table></div>';
        $revs = $db->query('SELECT v.*, r.email FROM reviews v JOIN redemptions r ON r.id=v.redemption ORDER BY CASE v.status WHEN \'pending\' THEN 0 WHEN \'approved\' THEN 1 ELSE 2 END, v.updated DESC')->fetchAll();
        $body .= '<h2>Reseñas</h2><p class="muted">Solo se muestran en la web de Órbita las marcadas como visibles. Si alguien edita una reseña, vuelve a quedar pendiente.</p><div class="wrap"><table><thead><tr><th>Valoración</th><th>Reseña</th><th>Estado</th><th></th></tr></thead><tbody>';
        foreach ($revs as $v) {
            $acts = '';
            foreach (['approved' => 'Mostrar', 'hidden' => 'Ocultar', 'delete' => 'Eliminar'] as $k => $lbl) if ($k !== $v['status'])
                $acts .= '<form method="post" action="?s=promo" style="display:inline">' . $csrfField . '<input type="hidden" name="do" value="review"><input type="hidden" name="id" value="' . (int)$v['redemption'] . '"><input type="hidden" name="status" value="' . $k . '"><button class="alt" style="padding:6px 10px;margin:2px">' . $lbl . '</button></form>';
            $body .= '<tr><td>' . str_repeat('★', (int)$v['rating']) . str_repeat('☆', 5 - (int)$v['rating']) . '</td><td><strong>' . $H($v['title']) . '</strong><br>' . nl2br($H($v['body'])) . '<br><small class="muted">' . $H($v['name'] !== '' ? $v['name'] : 'Anónimo') . ' · ' . $H($v['email']) . '</small></td><td><span class="tag ' . ($v['status'] === 'approved' ? 'paid' : ($v['status'] === 'hidden' ? 'refunded' : 'unverified')) . '">' . $H($stl[$v['status']] ?? $v['status']) . '</span></td><td>' . $acts . '</td></tr>';
        }
        if (!$revs) $body .= '<tr><td colspan="4" class="muted">Todavía no hay reseñas.</td></tr>';
        $body .= '</tbody></table></div>';
    }
    adminPage('Campañas y reseñas', $body);
    exit;
}

// ================================================================ VERSIONES (instaladores de Órbita)
if ($tab === 'versiones') {
    $vn = ''; $ve = '';
    $db = null;
    try { $db = promo_db(); } catch (Throwable $e) { $ve = 'No se puede abrir la base de datos (¿está activada la extensión pdo_sqlite y es escribible la carpeta de orbita-private.php?).'; }
    $upMax = (string)ini_get('upload_max_filesize'); $postMax = (string)ini_get('post_max_size');
    if ($post && !$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) $ve = "El archivo supera el límite del servidor (upload_max_filesize = $upMax, post_max_size = $postMax). Aumenta esos valores en el hosting (PHP) y vuelve a intentarlo.";
    if ($db !== null && $post && $csrfOk) {
        $do = (string)($_POST['do'] ?? '');
        if ($do === 'upload') {
            $f = $_FILES['dmg'] ?? null;
            $err = is_array($f) ? (int)($f['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) $ve = "El archivo supera el límite del servidor (upload_max_filesize = $upMax, post_max_size = $postMax).";
            elseif ($err !== UPLOAD_ERR_OK) $ve = 'No se recibió el archivo. Elige un .dmg e inténtalo de nuevo.';
            else {
                $version = trim((string)($_POST['version'] ?? ''));
                $res = release_add($db, (string)$f['tmp_name'], $version, (int)($_POST['build'] ?? 0), trim((string)($_POST['notes'] ?? '')), !empty($_POST['current']));
                if ($res === null) $vn = "Versión $version publicada."; else $ve = $res;
            }
        } elseif ($do === 'current') {
            $db->beginTransaction(); $db->exec('UPDATE releases SET current=0');
            $db->prepare('UPDATE releases SET current=1 WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]); $db->commit();
            $vn = 'Versión actual cambiada.';
        } elseif ($do === 'delete') {
            $q = $db->prepare('SELECT * FROM releases WHERE id=?'); $q->execute([(int)($_POST['id'] ?? 0)]); $r = $q->fetch();
            if (!$r) $ve = 'No existe esa versión.';
            elseif ((int)$r['current'] === 1) $ve = 'No se puede eliminar la versión actual. Marca otra como actual antes.';
            else { @unlink(release_dir() . '/' . $r['file']); $db->prepare('DELETE FROM releases WHERE id=?')->execute([(int)$r['id']]); $vn = 'Versión ' . $r['version'] . ' eliminada.'; }
        }
    }
    $body = '<div class="top"><div><h1>Panel de proyectos</h1><span class="muted">Versiones y descargas</span></div>' . $logout . '</div>' . $tabs;
    if ($vn !== '') $body .= '<p class="okmsg" role="status">' . $H($vn) . '</p>';
    if ($ve !== '') $body .= '<p class="err" role="alert">' . $H($ve) . '</p>';
    $storeOk = (bool)preg_match('~^https://apps[.]apple[.]com/[^?#]*id[0-9]+(?:[/?#]|$)~D', (string)($zc['appstore'] ?? '')) && price_stage((string)($zc['launch_date'] ?? '')) !== null;
    $body .= '<h2>ZarpaFTP</h2><div class="card">' . ($storeOk
        ? '<p><span class="tag paid">Disponible</span> Versión ' . $H($zc['version']) . ' en la Mac App Store. Los avisos de actualización los comprueba la propia app con Apple.</p>'
        : '<p><span class="tag refunded">Próximamente</span> ZarpaFTP aparecerá como disponible cuando tenga enlace de la App Store y fecha de lanzamiento (pestaña ZarpaFTP).</p>') . '</div>';
    if ($db !== null) {
        $cur = release_current($db);
        $rows = $db->query('SELECT * FROM releases ORDER BY id DESC')->fetchAll();
        $next = $rows ? (int)max(array_column($rows, 'build')) + 1 : 1;
        $body .= '<h2>Órbita · instalador DMG (descarga directa)</h2><div class="card"><p class="muted">Enlace público fijo: <a href="https://davidvazguijarro.es/proyectos/orbita/Orbita.dmg" target="_blank" rel="noopener">davidvazguijarro.es/proyectos/orbita/Orbita.dmg</a>. Siempre entrega la versión marcada como actual; la web de Órbita pasa sola a «Descargar» y enseña sus sumas MD5 y SHA-256. Las apps instaladas avisan cuando la versión actual es más nueva que la suya. No subas un <code>Orbita.dmg</code> por FTP: si existe, tiene prioridad sobre este panel. Límite de subida del servidor: ' . $H($upMax) . ' por archivo (' . $H($postMax) . ' por envío).</p>
<form method="post" action="?s=versiones" enctype="multipart/form-data" class="row">' . $csrfField . '<input type="hidden" name="do" value="upload"><label>Archivo .dmg<input type="file" name="dmg" accept=".dmg" required></label><label>Versión (p. ej. 1.0.1)<input name="version" maxlength="12" required pattern="[0-9]{1,3}\.[0-9]{1,3}(\.[0-9]{1,3})?"></label><label>Compilación<input type="number" name="build" min="1" max="999999" value="' . $next . '" required></label><label>Notas de la versión (opcional)<input name="notes" maxlength="2000"></label><label><span><input type="checkbox" name="current" value="1" checked style="width:auto"> Marcar como versión actual</span></label><button>Subir versión</button></form></div>';
        $body .= '<div class="wrap"><table><thead><tr><th>Versión</th><th>Compilación</th><th>Fecha</th><th>Tamaño</th><th>MD5</th><th>SHA-256</th><th>Descargas</th><th></th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $isCur = (int)$r['current'] === 1;
            $acts = (!$isCur ? '<form method="post" action="?s=versiones" style="display:inline">' . $csrfField . '<input type="hidden" name="do" value="current"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="alt" style="padding:6px 10px;margin:2px">Marcar actual</button></form><form method="post" action="?s=versiones" style="display:inline" onsubmit="return confirm(\'¿Eliminar esta versión y su archivo?\')">' . $csrfField . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="alt" style="padding:6px 10px;margin:2px">Eliminar</button></form>' : '');
            $body .= '<tr><td><strong>' . $H($r['version']) . '</strong> ' . ($isCur ? '<span class="tag paid">Actual</span>' : '') . ($r['notes'] !== '' ? '<br><small class="muted">' . $H($r['notes']) . '</small>' : '') . '</td><td>' . (int)$r['build'] . '</td><td>' . $H(date('d/m/Y H:i', (int)$r['created'])) . '</td><td>' . $H(release_fmt_size((int)$r['size'])) . '</td><td><small><code>' . $H($r['md5']) . '</code></small></td><td><small><code style="word-break:break-all">' . $H($r['sha256']) . '</code></small></td><td>' . (int)$r['downloads'] . '</td><td>' . $acts . '</td></tr>';
        }
        if (!$rows) $body .= '<tr><td colspan="8" class="muted">Todavía no has subido ninguna versión.</td></tr>';
        $body .= '</tbody></table></div>';
        $body .= '<h2>Órbita · Mac App Store</h2><div class="card"><p class="muted">Cuando Órbita esté en la App Store, la propia app consulta a Apple si hay una versión nueva y avisa; no hace falta registrar nada aquí.</p></div>';
    }
    adminPage('Versiones', $body);
    exit;
}

// ================================================================ ZARPAFTP
if ($tab === 'zarpaftp') {
    $meta = read_json(DATA . '/features.json');
    $langsMeta = read_json(DATA . '/languages.json');
    $versions = all_versions();
    if (!in_array($zc['version'], $versions, true)) { $versions[] = $zc['version']; usort($versions, 'version_compare'); }
    $cur = $zc['version'];
    $siteBase = '/proyectos/zarpaftp/';

    $body = '<div class="top"><div><h1>Panel de proyectos</h1><span class="muted">ZarpaFTP</span></div>' . $logout . '</div>' . $tabs;
    if ($notice !== '') $body .= '<p class="okmsg" role="status">' . $H($notice) . '</p>';
    if ($noticeErr !== '') $body .= '<p class="err" role="alert">' . $H($noticeErr) . '</p>';
    $body .= '<h2>Versión que muestra la web</h2><div class="card"><p>Ahora mismo: <strong>' . $H($cur) . '</strong>. Se muestran automáticamente las funciones y los idiomas que corresponden a esa versión. <a href="' . $H($siteBase) . '" target="_blank" rel="noopener">Ver la web</a></p>
<form method="post" class="row" action="?s=zarpaftp">' . $csrfField . '<input type="hidden" name="do" value="version"><select name="version" aria-label="Versión">';
    foreach ($versions as $v) $body .= '<option' . ($v === $cur ? ' selected' : '') . '>' . $H($v) . '</option>';
    $body .= '</select><button>Aplicar versión</button></form>
<form method="post" class="row" style="margin-top:12px" action="?s=zarpaftp">' . $csrfField . '<input type="hidden" name="do" value="addversion"><input name="newversion" placeholder="Nueva versión, p. ej. 1.7.0" pattern="\d+\.\d+\.\d+" aria-label="Nueva versión"><button class="alt">Añadir a la lista</button></form></div>
<h2>Qué muestra cada versión</h2><div class="wrap"><table><thead><tr><th>Versión</th><th>Funciones nuevas</th><th>Idiomas nuevos</th><th></th></tr></thead><tbody>';
    foreach ($versions as $v) {
        $f = array_filter($meta['features'] ?? [], fn($x) => $x['since'] === $v);
        $l = array_filter($langsMeta, fn($x) => $x['since'] === $v);
        $fn = array_map(fn($x) => (load_lang('es')['features'][$x['id']][0] ?? $x['id']), $f);
        $ln = array_map(fn($x) => (load_lang($x['code'])['name'] ?? $x['code']), $l);
        $body .= '<tr' . ($v === $cur ? ' class="cur"' : '') . '><td>' . $H($v) . ($v === $cur ? ' (actual)' : '') . '</td><td>' . ($fn ? $H(implode(', ', $fn)) : '—') . '</td><td>' . ($ln ? $H(implode(', ', $ln)) : '—') .
            '</td><td><a href="' . $H($siteBase) . '?v=' . $H($v) . '" target="_blank" rel="noopener">Vista previa</a></td></tr>';
    }
    $body .= '</tbody></table></div><p class="hint">Las funciones e idiomas de cada versión se definen en <code>zarpaftp/data/features.json</code> y <code>zarpaftp/data/languages.json</code> (campo <code>since</code>).</p>
<h2>Precio de lanzamiento en España</h2><div class="card"><p>Días 1–7: 4,99 €. Días 8–14: 7,99 €. Días 15–30: 10,99 €. Desde el día 31: 14,99 €. La web cuenta días naturales en Europe/Madrid. Programa los mismos cambios en App Store Connect.</p>
<form method="post" action="?s=zarpaftp">' . $csrfField . '<input type="hidden" name="do" value="prices"><label>Fecha del primer día de venta <input type="date" name="launch_date" value="' . $H($zc['launch_date']) . '"></label>
<p class="hint">Deja la fecha vacía para mostrar la campaña como próxima.</p><button>Guardar fecha</button></form></div>
<h2>Enlaces</h2><div class="card"><form method="post" action="?s=zarpaftp">' . $csrfField . '<input type="hidden" name="do" value="links">
<label>Mac App Store<input name="appstore" value="' . $H($zc['appstore']) . '"></label>
<label>Órbita (vacío = no mostrar la sección “otros proyectos”)<input name="orbita" value="' . $H($zc['orbita']) . '"></label>
<label>Dirección pública de la web de ZarpaFTP (para canonical e idiomas)<input name="site_url" value="' . $H($zc['site_url']) . '" required></label>
<button>Guardar enlaces</button></form></div>';
    $body .= '<h2>Cambiar la contraseña</h2><div class="card"><p class="muted">La contraseña es única para todo el panel y vive en <b>orbita-private.php</b>.</p><form method="post" action="?s=zarpaftp">' . $csrfField . '<input type="hidden" name="action" value="hash"><label>Contraseña nueva (mínimo 12 caracteres)<input type="password" name="password" minlength="12" autocomplete="new-password"></label><button class="alt">Generar línea para orbita-private.php</button></form>' . $hashOut . '</div>';
    adminPage('ZarpaFTP', $body);
    exit;
}

// ================================================================ ÓRBITA
$kinds = ['pro' => 'Pro', 'monthly' => 'Pro mensual', 'coffee' => 'Colaborador'];
$subLabels = ['active' => 'activa', 'trialing' => 'en prueba', 'past_due' => 'pago pendiente', 'canceled' => 'cancelada', 'unpaid' => 'impagada', 'incomplete_expired' => 'caducada'];
$statuses = ['paid' => 'Pagado', 'refunded' => 'Devuelto', 'disputed' => 'Disputado', 'unverified' => 'Sin verificar'];
$fk = (string)($_GET['tipo'] ?? '');
$q = trim((string)($_GET['q'] ?? ''));

$rows = []; $fetchError = '';
if ($mode === null) {
    $fetchError = 'Stripe no está configurado en orbita-private.php (stripe_live y secret).';
} else {
    $sessions = orbitaAdminSessions($mode);
    if ($sessions === null) $fetchError = 'Stripe no responde o la clave no tiene permiso de lectura. Prueba de nuevo en un momento.';
    else foreach ($sessions as $s) { $r = orbitaAdminRow($s, $mode); if ($r !== null) $rows[] = $r; }
}
usort($rows, fn($a, $b) => $b['created'] <=> $a['created']);

$sum = ['n' => 0, 'cents' => 0, 'n30' => 0, 'c30' => 0]; $byKind = [];
$since = time() - 30 * 86400;
foreach ($rows as $r) {
    if ($r['status'] !== 'paid') continue;
    $sum['n']++; $sum['cents'] += $r['cents'];
    if ($r['created'] >= $since) { $sum['n30']++; $sum['c30'] += $r['cents']; }
    $byKind[$r['kind']] = ($byKind[$r['kind']] ?? 0) + 1;
}

$view = array_values(array_filter($rows, function ($r) use ($fk, $q) {
    if ($fk !== '' && $r['kind'] !== $fk) return false;
    if ($q === '') return true;
    foreach ([$r['email'], $r['name'], $r['id'], (string)$r['key']] as $f) if ($f !== '' && stripos($f, $q) !== false) return true;
    return false;
}));

$eur = fn(int $cents) => number_format($cents / 100, 2, ',', '.') . ' €';

if (($_GET['csv'] ?? '') === '1') {
    $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v;
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="orbita-pagos-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Fecha', 'Tipo', 'Importe EUR', 'Estado', 'Nombre', 'Correo', 'Sesion de Stripe'], ';');
    foreach ($view as $r) fputcsv($out, [date('Y-m-d H:i', $r['created']), $kinds[$r['kind']] ?? $r['kind'], number_format($r['cents'] / 100, 2, ',', ''), $statuses[$r['status']] ?? $r['status'], $safe($r['name']), $safe($r['email']), $r['id']], ';');
    fclose($out);
    exit;
}

$qs = fn(array $over = []) => '?' . http_build_query(array_filter(array_merge(['tipo' => $fk, 'q' => $q], $over), fn($v) => $v !== ''));

$body = '<div class="top"><div><h1>Panel de proyectos</h1><span class="muted">Órbita · datos de Stripe</span></div>' . $logout . '</div>' . $tabs;
if ($fetchError !== '') $body .= '<p class="err" role="alert">' . $H($fetchError) . '</p>';
else {
    $body .= '<div class="stats"><div class="stat"><span class="muted">Pagos válidos</span><b>' . $sum['n'] . '</b></div>
<div class="stat"><span class="muted">Ingresos</span><b>' . $H($eur($sum['cents'])) . '</b></div>
<div class="stat"><span class="muted">Últimos 30 días</span><b>' . $sum['n30'] . ' · ' . $H($eur($sum['c30'])) . '</b></div>';
    foreach ($kinds as $k => $nm) if (!empty($byKind[$k])) $body .= '<div class="stat"><span class="muted">' . $H($nm) . '</span><b>' . $byKind[$k] . '</b></div>';
    $body .= '</div><h2>Compras</h2>
<form class="filters" method="get" action="' . $H($self) . '">
<label>Buscar por correo, nombre, sesión o clave<input name="q" value="' . $H($q) . '" maxlength="200"></label>
<label>Tipo<select name="tipo"><option value="">Todos</option>';
    foreach ($kinds as $k => $nm) $body .= '<option value="' . $H($k) . '"' . ($fk === $k ? ' selected' : '') . '>' . $H($nm) . '</option>';
    $body .= '</select></label><button>Filtrar</button> <a class="btn alt" href="' . $H($qs(['csv' => '1'])) . '">Descargar CSV</a></form>
<p class="muted">' . count($view) . ' resultados' . (count($rows) >= 500 ? ' (se muestran como máximo las 500 compras más recientes)' : '') . '.</p>
<div class="wrap"><table><thead><tr><th>Fecha</th><th>Tipo</th><th>Importe</th><th>Comprador</th><th>Estado</th><th>Licencia</th></tr></thead><tbody>';
    foreach ($view as $r) {
        $body .= '<tr><td>' . $H(date('d/m/Y H:i', $r['created'])) . '</td><td><span class="tag">' . $H($kinds[$r['kind']] ?? $r['kind']) . '</span></td><td>' . $H($eur($r['cents'])) . '</td><td>' .
            ($r['name'] !== '' ? $H($r['name']) . '<br>' : '') . ($r['email'] !== '' ? $H($r['email']) : '<span class="muted">sin correo</span>') . '<br><small class="muted">' . $H($r['id']) . '</small></td>' .
            '<td><span class="tag ' . $H($r['status']) . '">' . $H($statuses[$r['status']] ?? $r['status']) . '</span>' .
            ($r['kind'] === 'monthly' && $r['sub_status'] !== '' ? '<br><small class="muted">Suscripción ' . $H($subLabels[$r['sub_status']] ?? $r['sub_status']) . ($r['sub_until'] > 0 ? ' · hasta ' . $H(date('d/m/Y', $r['sub_until'])) : '') . '</small>' : '') . '</td><td>' .
            ($r['key'] !== null ? '<details><summary>Ver clave</summary><code>' . $H($r['key']) . '</code></details>' : '<span class="muted">—</span>') . '</td></tr>';
    }
    if (!$view) $body .= '<tr><td colspan="6" class="muted">No hay compras con estos filtros.</td></tr>';
    $body .= '</tbody></table></div>';
}
$body .= '<h2>Regalar una licencia Pro</h2><div class="card"><p class="muted">Pro sin caducidad, ligado al Mac de la persona. Pídele el código de dispositivo (Órbita → Ajustes → Licencia) y su correo. La clave solo funciona en ese Mac.</p>
<form method="post" action="' . $H($self) . '#regalo" id="regalo">' . $csrfField . '<input type="hidden" name="action" value="gift">
<label>Correo<input type="email" name="email" maxlength="120" required autocomplete="off" value="' . $H($gift !== null ? (string)($_POST['email'] ?? '') : '') . '"></label>
<label>Código de dispositivo<input name="device" maxlength="48" required autocomplete="off" spellcheck="false" placeholder="32 caracteres" value="' . $H($gift !== null ? (string)($_POST['device'] ?? '') : '') . '"></label>
<label style="display:flex;gap:8px;align-items:center;font-weight:500"><input type="checkbox" name="send" value="1" style="width:auto"' . (($gift === null || !empty($_POST['send'])) ? ' checked' : '') . '> Enviar la clave por correo a esa dirección</label>
<button>Generar clave</button></form>' .
    ($giftError !== '' ? '<p class="err" role="alert">' . $H($giftError) . '</p>' : '') .
    ($gift !== null ? '<p class="okmsg">Clave generada.' . ($giftMail === 'ok' ? ' Enviada por correo a ' . $H(strtolower(trim((string)($_POST['email'] ?? '')))) . '.' : ($giftMail === 'fail' ? '</p><p class="err" role="alert">No se ha podido enviar el correo (mail() ha fallado). Cópiala y envíasela tú.' : ' Envíasela a la persona para que la pegue en Órbita → Ajustes → Licencia.')) . '</p><code>' . $H($gift) . '</code>' : '') . '</div>';
$body .= '<h2>Cambiar la contraseña</h2><div class="card"><p class="muted">La contraseña es única para todo el panel y vive en <b>orbita-private.php</b>.</p><form method="post" action="' . $H($self) . '">' . $csrfField . '<input type="hidden" name="action" value="hash">
<label>Contraseña nueva (mínimo 12 caracteres)<input type="password" name="password" minlength="12" autocomplete="new-password"></label><button class="alt">Generar línea para orbita-private.php</button></form>';
$body .= $hashOut;
$body .= '</div><p class="muted">Las claves de licencia se calculan al momento con tu clave secreta y los pagos de Stripe; no se guarda nada en este servidor. Una clave regalada se puede volver a generar con el mismo correo y código.</p>';
adminPage('Órbita', $body);
