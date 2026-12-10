<?php
declare(strict_types=1);
// Panel privado único de davidvazguijarro.es/proyectos: Órbita (pagos, licencias, regalos) y ZarpaFTP (versión, precios, enlaces).
// Contraseña: 'admin_hash' en orbita-private.php (fuera de la raíz web). Si no existe, se admite el de ZarpaFTP (data/config.json).

require dirname(__DIR__) . '/orbita/orbita-license.php';
require dirname(__DIR__) . '/zarpaftp/lib.php';
require dirname(__DIR__) . '/orbita/promo-db.php';
require dirname(__DIR__) . '/orbita/releases.php';
require dirname(__DIR__) . '/orbita/promo.php';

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
$tab = in_array($tabQ, ['zarpaftp', 'promo', 'versiones', 'licencias'], true) ? $tabQ : 'orbita';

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

:root{color-scheme:light dark;--bg:#f6f6fb;--bg2:#ecebf7;--surface:#fff;--surface2:#faf9ff;--line:#dcd9e8;--line2:#ecebf3;--text:#242138;--muted:#59566c;--pri:#5140ae;--pri-h:#43349a;--pri-soft:#e8e3ff;--pri-soft-h:#dcd4ff;--pri-text:#35258a;--link:#493aa8;--ok-bg:#d8f3e4;--ok:#17643e;--bad-bg:#fbdcdc;--bad:#a12729;--warn-bg:#fff0c2;--warn:#664d03;--code:#f3f2f9;--shadow:0 1px 2px rgba(36,33,56,.05),0 8px 24px -12px rgba(36,33,56,.18)}
@media (prefers-color-scheme:dark){:root{--bg:#15131f;--bg2:#1b1829;--surface:#1f1c2e;--surface2:#242136;--line:#3a3552;--line2:#2c2840;--text:#ece9f8;--muted:#a9a4c2;--pri:#7d6df0;--pri-h:#8c7ef5;--pri-soft:#2f2a52;--pri-soft-h:#3a3466;--pri-text:#d2cbff;--link:#b3a8ff;--ok-bg:#173a2a;--ok:#7be0a8;--bad-bg:#432024;--bad:#ff9a9d;--warn-bg:#40340f;--warn:#f3d27a;--code:#171526;--shadow:0 1px 2px rgba(0,0,0,.3),0 10px 28px -14px rgba(0,0,0,.6)}}
*{box-sizing:border-box}
body{margin:0;color:var(--text);background:radial-gradient(1200px 380px at 50% -120px,var(--bg2),transparent),var(--bg);font:15px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased}
main{width:min(100% - 32px,1100px);margin:auto;padding:28px 0 64px}
h1{font-size:26px;letter-spacing:-.03em;margin:0 0 2px;line-height:1.2}
h2{font-size:13px;margin:34px 0 12px;text-transform:uppercase;letter-spacing:.09em;color:var(--muted);font-weight:700}
h3{margin:0}
a{color:var(--link);text-underline-offset:3px}
.muted,.hint{color:var(--muted)}.hint{font-size:13px}
.top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.top .muted{font-size:14px}
.tabs{display:inline-flex;gap:4px;margin:0 0 22px;flex-wrap:wrap;padding:5px;background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow)}
.tabs .btn{background:transparent;color:var(--muted);padding:8px 15px;border-radius:10px;font-size:14px}
.tabs .btn:hover{background:var(--pri-soft);color:var(--pri-text)}
.tabs .btn:not(.alt){background:var(--pri);color:#fff;box-shadow:0 2px 8px -2px rgba(81,64,174,.5)}
.card{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:20px 22px;box-shadow:var(--shadow)}
.box{max-width:420px;margin:12vh auto}
.card p:first-child{margin-top:0}.card p:last-child{margin-bottom:0}
label{display:grid;gap:6px;font-weight:600;font-size:14px;margin:12px 0}
input,select,textarea{font:inherit;color:var(--text);padding:10px 12px;border:1px solid var(--line);border-radius:10px;width:100%;background:var(--surface);transition:border-color .15s,box-shadow .15s}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--pri);box-shadow:0 0 0 3px color-mix(in srgb,var(--pri) 25%,transparent)}
input[type=checkbox]{width:auto;accent-color:var(--pri)}
input[type=file]{padding:8px;background:var(--surface2)}
input[type=file]::file-selector-button{font:inherit;font-weight:600;border:0;border-radius:8px;padding:6px 12px;margin-right:10px;background:var(--pri-soft);color:var(--pri-text);cursor:pointer}
button,.btn{font:inherit;font-weight:650;border:0;border-radius:10px;padding:10px 16px;background:var(--pri);color:#fff;cursor:pointer;text-decoration:none;display:inline-block;transition:background .15s,transform .05s,box-shadow .15s}
button:hover,.btn:hover{background:var(--pri-h)}button:active,.btn:active{transform:translateY(1px)}
button:focus-visible,.btn:focus-visible,summary:focus-visible,a:focus-visible{outline:3px solid color-mix(in srgb,var(--pri) 45%,transparent);outline-offset:2px}
.btn.alt,button.alt{background:var(--pri-soft);color:var(--pri-text)}.btn.alt:hover,button.alt:hover{background:var(--pri-soft-h)}
.err,.okmsg{margin:0 0 16px;padding:11px 14px;border-radius:12px;font-weight:600;font-size:14px}
.err{color:var(--bad);background:var(--bad-bg)}.okmsg{color:var(--ok);background:var(--ok-bg)}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px}
.stat{background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:16px 18px;box-shadow:var(--shadow);color:var(--muted);font-size:13px}
.stat b{display:block;font-size:26px;letter-spacing:-.02em;color:var(--text);margin-bottom:2px;font-variant-numeric:tabular-nums}
.filters,.row{display:flex;gap:10px;flex-wrap:wrap;align-items:end}.filters label{margin:0;flex:1;min-width:150px}.row select,.row input{max-width:260px}
.wrap{overflow-x:auto;border:1px solid var(--line);border-radius:14px;background:var(--surface);box-shadow:var(--shadow)}
table{border-collapse:collapse;width:100%;min-width:640px;background:transparent;border:0}
th,td{padding:11px 14px;text-align:left;border-bottom:1px solid var(--line2);vertical-align:top}
th{font-size:11.5px;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);background:var(--surface2);position:sticky;top:0;white-space:nowrap}
tbody tr:last-child td{border-bottom:0}tbody tr:hover td{background:color-mix(in srgb,var(--pri-soft) 35%,transparent)}
tr.cur td{background:var(--pri-soft)}
.tag{display:inline-block;padding:2px 10px;border-radius:99px;font-size:12px;font-weight:650;background:var(--pri-soft);color:var(--pri-text);white-space:nowrap}
.paid{background:var(--ok-bg);color:var(--ok)}.refunded,.disputed{background:var(--bad-bg);color:var(--bad)}.unverified{background:var(--warn-bg);color:var(--warn)}
.tag.off{background:var(--line2);color:var(--muted)}
code{font:12px/1.5 ui-monospace,SFMono-Regular,Menlo,monospace;word-break:break-all;display:block;background:var(--code);padding:8px 10px;border-radius:8px;margin-top:6px;user-select:all}
p code{display:inline;padding:1px 6px}
details summary{cursor:pointer;color:var(--link)}
fieldset{border:1px solid var(--line)!important;border-radius:12px!important}legend{padding:0 6px;color:var(--muted);font-size:13px;font-weight:600}
.vlist{display:grid;gap:14px}.vcard{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:18px 20px;box-shadow:var(--shadow)}.vcard.cur{border-color:var(--pri);box-shadow:0 0 0 3px color-mix(in srgb,var(--pri) 18%,transparent),var(--shadow)}
.vcard header{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.vcard h3{font-size:24px;letter-spacing:-.02em}.vtags{display:flex;gap:6px;flex-wrap:wrap}
.vmeta{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px 18px;margin:14px 0 4px}.vmeta dt{font-size:11.5px;text-transform:uppercase;letter-spacing:.07em;color:var(--muted)}.vmeta dd{margin:2px 0 0;font-weight:650;font-variant-numeric:tabular-nums}
.vacts{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:12px}.vacts form{margin:0}.vhint{font-size:13px;color:var(--muted)}
button.danger{color:var(--bad)}
.vtools{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;padding-top:14px;border-top:1px solid var(--line2)}
.vtools details{flex:0 0 auto}.vtools details[open]{flex:1 1 100%}.vtools summary{list-style:none;display:inline-block;padding:7px 13px;border:1px solid var(--line);border-radius:99px;font-size:13.5px;font-weight:600;color:var(--pri-text);background:var(--surface2);transition:background .15s}
.vtools summary::-webkit-details-marker{display:none}.vtools summary:hover{background:var(--pri-soft)}.vtools details[open] summary{background:var(--pri-soft)}
.vpanel{margin-top:10px;padding:14px 16px;border:1px solid var(--line2);border-radius:12px;background:var(--surface2)}.vpanel label{margin:0 0 10px}.vpanel b{display:block;margin-top:8px;font-size:11.5px;text-transform:uppercase;letter-spacing:.07em;color:var(--muted)}
@media (max-width:640px){main{padding-top:18px}.card{padding:16px}h1{font-size:22px}.tabs{display:flex}.tabs .btn{flex:1 1 auto;text-align:center}}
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
    if ($do === 'prices') {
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
        else {
            // Queda anotada en el registro de licencias (pestaña Licencias), sin entrar en el reparto automático de peticiones de reseña.
            try {
                promo_db()->prepare("INSERT OR IGNORE INTO redemptions(campaign,email,device,license,token,lang,created,source) VALUES('MANUAL',?,?,?,?,'es',?,'manual')")
                    ->execute([strtolower(trim((string)($_POST['email'] ?? ''))), (string)orbitaDeviceCode((string)($_POST['device'] ?? '')), $gift, bin2hex(random_bytes(16)), time()]);
            } catch (Throwable $e) { /* el registro es opcional */ }
            if (!empty($_POST['send'])) $giftMail = orbitaSendGiftMail((string)($_POST['email'] ?? ''), $gift) ? 'ok' : 'fail';
        }
    }
}
if ($post && $csrfOk && ($_POST['action'] ?? '') === 'hash' && strlen((string)($_POST['password'] ?? '')) >= 12) {
    $hashLine = password_hash((string)$_POST['password'], PASSWORD_DEFAULT);
}
$hashOut = $hashLine !== '' ? '<p class="okmsg">Sustituye la línea admin_hash de orbita-private.php por esta:</p><code>\'admin_hash\' =&gt; \'' . $H(str_replace("'", "\\'", $hashLine)) . '\',</code>' : '';

$logout = '<form method="post" action="' . $H($self) . '">' . $csrfField . '<input type="hidden" name="action" value="logout"><button class="btn alt">Salir</button></form>';
$tabs = '<div class="tabs"><a class="btn' . ($tab === 'orbita' ? '' : ' alt') . '" href="' . $H($self) . '">Órbita</a><a class="btn' . ($tab === 'zarpaftp' ? '' : ' alt') . '" href="' . $H($self) . '?s=zarpaftp">ZarpaFTP</a><a class="btn' . ($tab === 'promo' ? '' : ' alt') . '" href="' . $H($self) . '?s=promo">Campañas y reseñas</a><a class="btn' . ($tab === 'versiones' ? '' : ' alt') . '" href="' . $H($self) . '?s=versiones">Versiones</a><a class="btn' . ($tab === 'licencias' ? '' : ' alt') . '" href="' . $H($self) . '?s=licencias">Licencias</a></div>';

// ================================================================ CAMPAÑAS Y RESEÑAS
if ($tab === 'licencias') {
    $ln = ''; $le = '';
    $db = null;
    try { $db = promo_db(); } catch (Throwable $e) { $le = 'No se puede abrir la base de datos (¿está activada la extensión pdo_sqlite y es escribible la carpeta de orbita-private.php?).'; }
    if ($db !== null && $post && $csrfOk && (string)($_POST['do'] ?? '') === 'resend') {
        $q0 = $db->prepare('SELECT * FROM redemptions WHERE id=?'); $q0->execute([(int)($_POST['id'] ?? 0)]); $r0 = $q0->fetch();
        if (!$r0) $le = 'No existe ese canje.';
        else {
            $lc0 = isset(SITE_LANGS[(string)$r0['lang']]) ? (string)$r0['lang'] : 'es';
            $P0 = site_section($lc0, 'promo');
            $link0 = 'https://davidvazguijarro.es' . promo_url($lc0, 'resena', '?r=' . $r0['token']);
            if (promo_mail((string)$r0['email'], (string)$P0['m_subject'], strtr((string)$P0['m_body'], ['{key}' => (string)$r0['license'], '{review}' => $link0]))) $ln = 'Clave reenviada a ' . $r0['email'] . '.';
            else $le = 'No se ha podido enviar el correo (mail() ha fallado). Copia la clave y envíasela tú.';
        }
    }
    $items = [];
    if ($db !== null) {
        foreach ($db->query('SELECT r.*, c.label FROM redemptions r LEFT JOIN campaigns c ON c.code=r.campaign ORDER BY r.id DESC')->fetchAll() as $r1) {
            $items[] = ['created' => (int)$r1['created'], 'type' => $r1['source'] === 'manual' ? 'Regalo manual' : 'Regalo · ' . (string)$r1['label'], 'email' => (string)$r1['email'],
                        'device' => (string)$r1['device'], 'key' => (string)$r1['license'], 'id' => (int)$r1['id'], 'resend' => $r1['source'] !== 'manual', 'ref' => ''];
        }
    }
    $stripeNote = '';
    if ($mode === null) $stripeNote = 'Las compras de Stripe no se muestran porque Stripe no está configurado en orbita-private.php.';
    else {
        $sessions = orbitaAdminSessions($mode);
        if ($sessions === null) $stripeNote = 'No se han podido leer las compras de Stripe ahora mismo; recarga en un momento.';
        else foreach ($sessions as $s) {
            $r2 = orbitaAdminRow($s, $mode);
            if ($r2 === null || $r2['key'] === null) continue;
            $kn = ['pro' => 'Compra Pro', 'monthly' => 'Pro mensual (antigua)', 'coffee' => 'Colaborador (antiguo)'][$r2['kind']] ?? (string)$r2['kind'];
            $items[] = ['created' => (int)$r2['created'], 'type' => $kn . ($r2['status'] !== 'paid' ? ' · ' . (['refunded' => 'devuelta', 'disputed' => 'disputada', 'unverified' => 'sin verificar'][$r2['status']] ?? $r2['status']) : ''),
                        'email' => (string)$r2['email'], 'device' => '', 'key' => (string)$r2['key'], 'id' => 0, 'resend' => false, 'ref' => (string)$r2['id']];
        }
    }
    usort($items, fn($a, $b) => $b['created'] <=> $a['created']);
    $lq = trim((string)($_GET['q'] ?? ''));
    if ($lq !== '') $items = array_values(array_filter($items, function ($i) use ($lq) {
        foreach ([$i['email'], $i['device'], $i['key'], $i['ref'], $i['type']] as $f) if ($f !== '' && stripos($f, $lq) !== false) return true;
        return false;
    }));
    if (($_GET['csv'] ?? '') === '1') {
        $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v;
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="orbita-licencias-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Fecha', 'Tipo', 'Correo', 'Dispositivo', 'Clave'], ';');
        foreach ($items as $i) fputcsv($out, [date('Y-m-d H:i', $i['created']), $safe($i['type']), $safe($i['email']), $i['device'], $i['key']], ';');
        fclose($out); exit;
    }
    $body = '<div class="top"><div><h1>Panel de proyectos</h1><span class="muted">Licencias de Órbita: compradas y regaladas</span></div>' . $logout . '</div>' . $tabs;
    if ($ln !== '') $body .= '<p class="okmsg" role="status">' . $H($ln) . '</p>';
    if ($le !== '') $body .= '<p class="err" role="alert">' . $H($le) . '</p>';
    if ($stripeNote !== '') $body .= '<p class="muted">' . $H($stripeNote) . '</p>';
    $body .= '<form class="filters" method="get" action="' . $H($self) . '"><input type="hidden" name="s" value="licencias"><label>Buscar por correo, dispositivo, clave o sesión<input name="q" value="' . $H($lq) . '" maxlength="200"></label><button>Buscar</button> <a class="btn alt" href="' . $H($self) . '?s=licencias&amp;csv=1' . ($lq !== '' ? '&amp;q=' . rawurlencode($lq) : '') . '">Descargar CSV</a></form>
<p class="muted">' . count($items) . ' licencias. Las compras llevan la clave que se calcula con tu clave secreta; las regaladas, la que se generó al canjear o al regalarla.</p>
<div class="wrap"><table><thead><tr><th>Fecha</th><th>Tipo</th><th>Correo</th><th>Dispositivo</th><th>Clave</th><th></th></tr></thead><tbody>';
    foreach ($items as $i) {
        $body .= '<tr><td>' . $H(date('d/m/Y H:i', $i['created'])) . '</td><td><span class="tag">' . $H($i['type']) . '</span></td><td>' . ($i['email'] !== '' ? $H($i['email']) : '<span class="muted">sin correo</span>') . ($i['ref'] !== '' ? '<br><small class="muted">' . $H($i['ref']) . '</small>' : '') . '</td><td>' . ($i['device'] !== '' ? '<small>' . $H($i['device']) . '</small>' : '<span class="muted">—</span>') . '</td><td><details><summary>Ver clave</summary><code style="word-break:break-all">' . $H($i['key']) . '</code></details></td><td>' .
            ($i['resend'] ? '<form method="post" action="?s=licencias" onsubmit="return confirm(\'¿Reenviar la clave por correo?\')">' . $csrfField . '<input type="hidden" name="do" value="resend"><input type="hidden" name="id" value="' . (int)$i['id'] . '"><button class="alt" style="padding:6px 10px;margin:2px">Reenviar por correo</button></form>' : '') . '</td></tr>';
    }
    if (!$items) $body .= '<tr><td colspan="6" class="muted">No hay licencias con este filtro.</td></tr>';
    $body .= '</tbody></table></div>';
    adminPage('Licencias', $body);
    exit;
}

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
        } elseif ($do === 'delred') {
            $rid = (int)($_POST['id'] ?? 0);
            $db->prepare('DELETE FROM reviews WHERE redemption=?')->execute([$rid]);
            $db->prepare('DELETE FROM redemptions WHERE id=?')->execute([$rid]);
            $pn = 'Canje eliminado: ese correo y ese Mac pueden volver a canjear.';
        } elseif ($do === 'delcamp') {
            $cc = promo_code_norm((string)($_POST['code'] ?? ''));
            $n = $db->prepare('SELECT COUNT(*) FROM redemptions WHERE campaign=?'); $n->execute([$cc]);
            if ((int)$n->fetchColumn() > 0) $pe = 'Esa campaña tiene canjes. Elimina antes sus canjes en el registro (o déjala cerrada).';
            else { $db->prepare('DELETE FROM campaigns WHERE code=?')->execute([$cc]); $pn = 'Campaña eliminada.'; }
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
                . '<td><form method="post" action="?s=promo">' . $csrfField . '<input type="hidden" name="do" value="camp"><input type="hidden" name="code" value="' . $H($c2['code']) . '"><input type="hidden" name="closed" value="' . ((int)$c2['closed'] ? 0 : 1) . '"><button class="alt">' . ((int)$c2['closed'] ? 'Reabrir' : 'Cerrar') . '</button></form> <form method="post" action="?s=promo" style="display:inline" onsubmit="return confirm(\'¿Eliminar esta campaña?\')">' . $csrfField . '<input type="hidden" name="do" value="delcamp"><input type="hidden" name="code" value="' . $H($c2['code']) . '"><button class="alt">Eliminar</button></form></td></tr>';
        }
        if (!$camps) $body .= '<tr><td colspan="6" class="muted">Aún no hay campañas.</td></tr>';
        $body .= '</tbody></table></div>';
        $reds = $db->query('SELECT r.*, c.label, v.rating, v.status AS vstatus FROM redemptions r LEFT JOIN campaigns c ON c.code=r.campaign LEFT JOIN reviews v ON v.redemption=r.id ORDER BY r.id DESC LIMIT 1000')->fetchAll();
        $body .= '<h2>Registro de canjes</h2><p><a class="btn alt" href="?s=promo&amp;csv=1">Descargar CSV</a></p><div class="wrap"><table><thead><tr><th>Fecha</th><th>Campaña</th><th>Correo</th><th>Dispositivo</th><th>Idioma</th><th>Reseña</th><th></th></tr></thead><tbody>';
        $stl = ['pending' => 'Pendiente', 'approved' => 'Visible', 'hidden' => 'Oculta'];
        foreach ($reds as $r) $body .= '<tr><td>' . $H(date('d/m/Y H:i', (int)$r['created'])) . '</td><td>' . $H((string)$r['label']) . '</td><td>' . $H($r['email']) . '</td><td><small>' . $H($r['device']) . '</small></td><td>' . $H($r['lang']) . '</td><td>' . ($r['rating'] !== null ? (int)$r['rating'] . ' / 5 · ' . $H($stl[$r['vstatus']] ?? '') : '<span class="muted">—</span>') . '</td><td><form method="post" action="?s=promo" onsubmit="return confirm(\'¿Eliminar este canje y su reseña?\')">' . $csrfField . '<input type="hidden" name="do" value="delred"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="alt" style="padding:6px 10px;margin:2px">Eliminar</button></form></td></tr>';
        if (!$reds) $body .= '<tr><td colspan="7" class="muted">Todavía nadie ha canjeado una licencia.</td></tr>';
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
    if (isset($_GET['zdl'])) {   // descarga de una copia privada de ZarpaFTP (solo con la sesión del panel)
        try {
            $q = promo_db()->prepare('SELECT * FROM zarpaftp_builds WHERE id=?'); $q->execute([(int)$_GET['zdl']]); $zr = $q->fetch();
            $zp = is_array($zr) ? zbuild_dir() . '/' . $zr['file'] : '';
            if (is_array($zr) && is_file($zp)) {
                header_remove('Content-Security-Policy');
                header('Content-Type: application/x-apple-diskimage');
                header('Content-Disposition: attachment; filename="' . $zr['file'] . '"');
                header('Content-Length: ' . filesize($zp));
                readfile($zp); exit;
            }
        } catch (Throwable $e) { /* se muestra la página con el aviso */ }
        $ve = 'No se encuentra esa copia.';
    }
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
                $res = release_add($db, (string)$f['tmp_name'], $version, (int)($_POST['build'] ?? 0), release_notes_from_post($_POST), !empty($_POST['current']));
                if ($res === null && ($sig = trim((string)($_POST['sig'] ?? ''))) !== '' && preg_match('~^[A-Za-z0-9+/=]{40,120}$~D', $sig)) $db->prepare('UPDATE releases SET ed_signature=? WHERE version=?')->execute([$sig, $version]);
                if ($res === null) $vn = "Versión $version publicada."; else $ve = $res;
            }
        } elseif ($do === 'replace') {
            $f = $_FILES['dmg'] ?? null;
            $err = is_array($f) ? (int)($f['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) $ve = "El archivo supera el límite del servidor (upload_max_filesize = $upMax, post_max_size = $postMax).";
            elseif ($err !== UPLOAD_ERR_OK) $ve = 'No se recibió el archivo. Elige un .dmg e inténtalo de nuevo.';
            else {
                $res = release_replace($db, (int)($_POST['id'] ?? 0), (string)$f['tmp_name'], (int)($_POST['build'] ?? 0));
                if ($res === null) $vn = 'Archivo de la versión sustituido. Las sumas MD5 y SHA-256 se han recalculado.'; else $ve = $res;
            }
        } elseif ($do === 'sig') {
            $sig = trim((string)($_POST['sig'] ?? ''));
            if ($sig !== '' && !preg_match('~^[A-Za-z0-9+/=]{40,120}$~D', $sig)) $ve = 'La firma no tiene el formato esperado (cadena base64 de unos 88 caracteres).';
            else { $db->prepare('UPDATE releases SET ed_signature=? WHERE id=?')->execute([$sig, (int)($_POST['id'] ?? 0)]); $vn = 'Firma de actualización guardada.'; }
        } elseif ($do === 'notes') {
            $db->prepare('UPDATE releases SET notes=? WHERE id=?')->execute([release_notes_from_post($_POST), (int)($_POST['id'] ?? 0)]);
            $vn = 'Novedades de la versión guardadas.';
        } elseif ($do === 'current') {
            $db->beginTransaction(); $db->exec('UPDATE releases SET current=0');
            $db->prepare('UPDATE releases SET current=1 WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]); $db->commit();
            $vn = 'Versión actual cambiada.';
        } elseif ($do === 'zdelete') {
            $q = $db->prepare('SELECT * FROM zarpaftp_builds WHERE id=?'); $q->execute([(int)($_POST['id'] ?? 0)]); $r = $q->fetch();
            if (!$r) $ve = 'No existe esa copia.';
            else { @unlink(zbuild_dir() . '/' . $r['file']); $db->prepare('DELETE FROM zarpaftp_builds WHERE id=?')->execute([(int)$r['id']]); $vn = 'Copia ' . $r['version'] . ' (compilación ' . $r['build'] . ') eliminada.'; }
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
        $notesFields = function (array $cur = []) use ($H): string {
            $o = '<fieldset style="flex-basis:100%;border:1px solid #8884;border-radius:8px;margin-top:8px"><legend>Novedades (una por línea; todo opcional)</legend>';
            foreach (['es' => 'Español', 'en' => 'English (si falta, se muestra el español)'] as $lc => $nm) {
                $o .= '<details' . ($lc === 'es' ? ' open' : '') . ' style="margin:4px 0"><summary>' . $H($nm) . '</summary>';
                foreach (RELEASE_KINDS as $k => $lab) $o .= '<label>' . $H($lab) . '<textarea name="n_' . $lc . '_' . $k . '" rows="3" maxlength="2000" style="width:100%">' . $H(implode("\n", (array)($cur[$lc][$k] ?? []))) . '</textarea></label>';
                $o .= '</details>';
            }
            return $o . '</fieldset>';
        };
        $body .= '<h2>Órbita · instalador DMG (descarga directa)</h2><div class="card"><p class="muted">Enlace público fijo: <a href="https://davidvazguijarro.es/proyectos/orbita/Orbita.dmg" target="_blank" rel="noopener">davidvazguijarro.es/proyectos/orbita/Orbita.dmg</a>. Siempre entrega la versión marcada como actual; la web de Órbita pasa sola a «Descargar» y enseña sus sumas MD5 y SHA-256. Las apps instaladas avisan cuando la versión actual es más nueva que la suya. No subas un <code>Orbita.dmg</code> por FTP: si existe, tiene prioridad sobre este panel. Límite de subida del servidor: ' . $H($upMax) . ' por archivo (' . $H($postMax) . ' por envío).</p>
<form method="post" action="?s=versiones" enctype="multipart/form-data" class="row">' . $csrfField . '<input type="hidden" name="do" value="upload"><label>Archivo .dmg<input type="file" name="dmg" accept=".dmg" required></label><label>Versión (p. ej. 1.0.1)<input name="version" maxlength="12" required pattern="[0-9]{1,3}\.[0-9]{1,3}(\.[0-9]{1,3})?"></label><label>Compilación<input type="number" name="build" min="1" max="999999" value="' . $next . '" required></label><label>Firma de actualización automática (opcional)<input name="sig" maxlength="120" autocomplete="off"></label><label><span><input type="checkbox" name="current" value="1" checked style="width:auto"> Marcar como versión actual</span></label><button>Subir versión</button>' . $notesFields() . '</form></div>';
        $body .= '<h2>Versiones publicadas</h2><div class="vlist">';
        $others = count($rows) > 1;
        foreach ($rows as $r) {
            $isCur = (int)$r['current'] === 1;
            $id = (int)$r['id'];
            $hasSig = trim((string)($r['ed_signature'] ?? '')) !== '';
            $nt = release_notes_parse((string)$r['notes']);
            $hasNotes = false;
            foreach ($nt as $lang) foreach ((array)$lang as $list) if (!empty($list)) $hasNotes = true;
            $tags = ($isCur ? '<span class="tag paid">Actual</span>' : '')
                . ($hasSig ? '<span class="tag paid">Firmada</span>' : '<span class="tag unverified">Sin firma</span>')
                . ($hasNotes ? '<span class="tag">Con novedades</span>' : '<span class="tag off">Sin novedades</span>');
            $acts = '';
            if (!$isCur) {
                $acts .= '<form method="post" action="?s=versiones">' . $csrfField . '<input type="hidden" name="do" value="current"><input type="hidden" name="id" value="' . $id . '"><button>Marcar como actual</button></form>'
                    . '<form method="post" action="?s=versiones" onsubmit="return confirm(\'¿Eliminar la versión ' . $H($r['version']) . ' y su archivo?\')">' . $csrfField . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . $id . '"><button class="alt danger">Eliminar</button></form>';
            } else {
                $acts .= '<span class="vhint">' . ($others ? 'Es la versión actual. Para eliminarla, marca antes otra como actual.' : 'Es la única versión publicada.') . '</span>';
            }
            $tools = '<details><summary>Reemplazar DMG</summary><div class="vpanel"><form method="post" action="?s=versiones" enctype="multipart/form-data">' . $csrfField . '<input type="hidden" name="do" value="replace"><input type="hidden" name="id" value="' . $id . '"><label>Nuevo archivo .dmg<input type="file" name="dmg" accept=".dmg" required></label><label>Compilación<input type="number" name="build" min="1" max="999999" value="' . (int)$r['build'] . '" required></label><button onclick="return confirm(\'¿Sustituir el DMG de la versión ' . $H($r['version']) . '?\')">Sustituir</button></form></div></details>'
                . '<details><summary>Firma de actualización</summary><div class="vpanel"><form method="post" action="?s=versiones">' . $csrfField . '<input type="hidden" name="do" value="sig"><input type="hidden" name="id" value="' . $id . '"><label>Firma EdDSA (Sparkle)<input name="sig" maxlength="120" value="' . $H((string)($r['ed_signature'] ?? '')) . '" autocomplete="off"></label><button>Guardar firma</button></form></div></details>'
                . '<details><summary>Novedades</summary><div class="vpanel"><form method="post" action="?s=versiones">' . $csrfField . '<input type="hidden" name="do" value="notes"><input type="hidden" name="id" value="' . $id . '">' . $notesFields($nt) . '<button>Guardar novedades</button></form></div></details>'
                . '<details><summary>Huellas del archivo</summary><div class="vpanel"><b>MD5</b><code>' . $H($r['md5']) . '</code><b>SHA-256</b><code>' . $H($r['sha256']) . '</code></div></details>';
            $body .= '<article class="vcard' . ($isCur ? ' cur' : '') . '"><header><h3>' . $H($r['version']) . '</h3><div class="vtags">' . $tags . '</div></header>'
                . '<dl class="vmeta"><div><dt>Compilación</dt><dd>' . (int)$r['build'] . '</dd></div><div><dt>Publicada</dt><dd>' . $H(date('d/m/Y H:i', (int)$r['created'])) . '</dd></div><div><dt>Tamaño</dt><dd>' . $H(release_fmt_size((int)$r['size'])) . '</dd></div><div><dt>Descargas</dt><dd>' . (int)$r['downloads'] . '</dd></div></dl>'
                . '<div class="vacts">' . $acts . '</div><div class="vtools">' . $tools . '</div></article>';
        }
        if (!$rows) $body .= '<p class="muted">Todavía no has subido ninguna versión.</p>';
        $body .= '</div>';
        $zrows = $db->query('SELECT * FROM zarpaftp_builds ORDER BY id DESC')->fetchAll();
        $body .= '<h2>ZarpaFTP · copias de seguridad (privadas)</h2><div class="card"><p class="muted">Cada versión que compilas con <code>release.sh</code> guarda aquí su DMG, fuera de la raíz web; si repites una versión, la sustituye. No se ofrece al público: solo se puede descargar desde este panel. Se conservan las últimas ' . ZBUILD_KEEP . '.</p></div><div class="vlist">';
        foreach ($zrows as $z) {
            $zid = (int)$z['id']; $zok = is_file(zbuild_dir() . '/' . $z['file']);
            $zn = trim((string)$z['notes']);
            $body .= '<article class="vcard"><header><h3>' . $H($z['version']) . '</h3><div class="vtags"><span class="tag">Compilación ' . (int)$z['build'] . '</span>' . ($zok ? '' : '<span class="tag refunded">Archivo no encontrado</span>') . '</div></header>'
                . '<dl class="vmeta"><div><dt>Subida</dt><dd>' . $H(date('d/m/Y H:i', (int)$z['created'])) . '</dd></div><div><dt>Tamaño</dt><dd>' . $H(release_fmt_size((int)$z['size'])) . '</dd></div><div><dt>Archivo</dt><dd style="font-size:12px;word-break:break-all">' . $H($z['file']) . '</dd></div></dl>'
                . '<div class="vacts">' . ($zok ? '<a class="btn" href="?s=versiones&amp;zdl=' . $zid . '">Descargar DMG</a>' : '')
                . '<form method="post" action="?s=versiones" onsubmit="return confirm(\'¿Eliminar esta copia y su archivo?\')">' . $csrfField . '<input type="hidden" name="do" value="zdelete"><input type="hidden" name="id" value="' . $zid . '"><button class="alt danger">Eliminar</button></form></div>'
                . '<div class="vtools">' . ($zn !== '' ? '<details><summary>Cambios (changelog)</summary><div class="vpanel"><pre style="white-space:pre-wrap;margin:0;font:13px/1.5 inherit">' . $H($zn) . '</pre></div></details>' : '')
                . '<details><summary>Huellas del archivo</summary><div class="vpanel"><b>MD5</b><code>' . $H($z['md5']) . '</code><b>SHA-256</b><code>' . $H($z['sha256']) . '</code></div></details></div></article>';
        }
        if (!$zrows) $body .= '<p class="muted">Todavía no hay copias. Aparecerán al ejecutar release.sh de ZarpaFTP.</p>';
        $body .= '</div>';
        $body .= '<h2>Órbita · Mac App Store</h2><div class="card"><p class="muted">Cuando Órbita esté en la App Store, la propia app consulta a Apple si hay una versión nueva y avisa; no hace falta registrar nada aquí.</p></div>';
    }
    adminPage('Versiones', $body);
    exit;
}

// ================================================================ ZARPAFTP
if ($tab === 'zarpaftp') {
    $meta = read_json(DATA . '/features.json');
    $langsMeta = read_json(DATA . '/languages.json');
    $cur = '1.0.0';
    $siteBase = '/proyectos/zarpaftp/';

    $body = '<div class="top"><div><h1>Panel de proyectos</h1><span class="muted">ZarpaFTP</span></div>' . $logout . '</div>' . $tabs;
    if ($notice !== '') $body .= '<p class="okmsg" role="status">' . $H($notice) . '</p>';
    if ($noticeErr !== '') $body .= '<p class="err" role="alert">' . $H($noticeErr) . '</p>';
    $body .= '<h2>Versión de la web</h2><div class="card"><p>La web de ZarpaFTP muestra la versión <strong>1.0.0</strong> con todas las funciones y los ' . count(languages_for('1.0.0')) . ' idiomas. <a href="' . $H($siteBase) . '" target="_blank" rel="noopener">Ver la web</a></p></div>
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
