<?php
declare(strict_types=1);
// Canje autoservicio de licencias Pro de campaña: código de campaña + correo + código de dispositivo.
require __DIR__ . '/promo.php';
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Madrid');

$lc = promo_lang();
$P = site_section($lc, 'promo');
$p = fn(string $k) => (string)($P[$k] ?? '');
$extensions = extension_loaded('sodium') && extension_loaded('pdo_sqlite');
$cfgPath = orbita_config_path();
$c = $cfgPath !== null ? require $cfgPath : [];
if (!is_array($c)) $c = [];
$mode = $extensions ? stripe_mode($c, true) : null;
$secret = $mode['secret'] ?? (string)base64_decode((string)($c['secret'] ?? ''), true);

$err = ''; $vals = ['code' => '', 'email' => '', 'device' => ''];
$done = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $vals = ['code' => trim((string)($_POST['code'] ?? '')), 'email' => strtolower(trim((string)($_POST['email'] ?? ''))), 'device' => trim((string)($_POST['device'] ?? ''))];
    if ((string)($_POST['website'] ?? '') !== '') { http_response_code(204); exit; }
    $norm = promo_code_norm($vals['code']);
    $device = orbitaDeviceCode($vals['device']);
    if (!$extensions || strlen($secret) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) $err = 'e_fail';
    elseif (promo_rate('redeem', 12)) $err = 'e_wait';
    elseif (strlen($vals['email']) > 120 || !filter_var($vals['email'], FILTER_VALIDATE_EMAIL)) $err = 'e_email';
    elseif ($device === null) $err = 'e_device';
    elseif ($norm !== '' && !preg_match('/^ORB[A-Z0-9]{12}$/D', $norm)) $err = 'e_code';
    else {
        try {
            $db = promo_db();
            $db->exec('BEGIN IMMEDIATE');
            $auto = $norm === '';
            if ($auto) {
                // Sin código: se usa la campaña abierta que antes caduca y aún tiene plazas.
                $camp = $db->query('SELECT c.* FROM campaigns c WHERE c.closed=0 AND c.expires>' . time() . ' AND c.max_uses > (SELECT COUNT(*) FROM redemptions r WHERE r.campaign=c.code) ORDER BY c.expires ASC, c.rowid ASC LIMIT 1')->fetch();
            } else { $camp = $db->prepare('SELECT * FROM campaigns WHERE code=?'); $camp->execute([$norm]); $camp = $camp->fetch(); }
            if (!$camp && !$auto) { $db->exec('ROLLBACK'); $err = 'e_code'; }
            else {
                $q = $db->prepare('SELECT * FROM redemptions WHERE device=? OR email=?'); $q->execute([$device, $vals['email']]); $ex = $q->fetchAll();
                if ($ex) {
                    // Mismo Mac y mismo correo: se devuelve la misma clave sin gastar plaza.
                    if (count($ex) === 1 && $ex[0]['device'] === $device && $ex[0]['email'] === $vals['email']) { $db->exec('COMMIT'); $done = $ex[0]; }
                    else { $db->exec('ROLLBACK'); $err = 'e_used'; }
                } elseif (!$camp) { $db->exec('ROLLBACK'); $err = 'e_expired'; }
                elseif ((int)$camp['closed'] === 1 || (int)$camp['expires'] < time()) { $db->exec('ROLLBACK'); $err = 'e_expired'; }
                else {
                    $norm = (string)$camp['code'];
                    $n = $db->prepare('SELECT COUNT(*) FROM redemptions WHERE campaign=?'); $n->execute([$norm]);
                    if ((int)$n->fetchColumn() >= (int)$camp['max_uses']) { $db->exec('ROLLBACK'); $err = 'e_full'; }
                    else {
                        $key = orbitaGiftLicense($vals['email'], $device, $secret);
                        if ($key === null) { $db->exec('ROLLBACK'); $err = 'e_fail'; }
                        else {
                            $token = bin2hex(random_bytes(16));
                            $db->prepare('INSERT INTO redemptions(campaign,email,device,license,token,lang,created) VALUES(?,?,?,?,?,?,?)')->execute([$norm, $vals['email'], $device, $key, $token, $lc, time()]);
                            $db->exec('COMMIT');
                            $done = ['license' => $key, 'token' => $token, 'email' => $vals['email']];
                            $link = 'https://davidvazguijarro.es' . promo_url($lc, 'resena', '?r=' . $token);
                            promo_mail($vals['email'], $p('m_subject'), strtr($p('m_body'), ['{key}' => $key, '{review}' => $link]));
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            try { promo_db()->exec('ROLLBACK'); } catch (Throwable $e2) {}
            $err = 'e_fail';
        }
    }
}

// Canje desde la propia app: misma lógica, respuesta en JSON y mensajes en el idioma de la app.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (string)($_POST['json'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if ($done !== null) {
        echo json_encode(['ok' => true, 'license' => (string)$done['license'], 'review' => 'https://davidvazguijarro.es' . promo_url($lc, 'resena', '?r=' . $done['token'])], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    } else {
        $e = $err !== '' ? $err : 'e_fail';
        echo json_encode(['ok' => false, 'error' => $e, 'message' => $p($e)], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($done !== null) {
    $link = promo_url($lc, 'resena', '?r=' . $done['token']);
    $body = '<h1>' . h($p('ok_h')) . '</h1><p>' . h($p('ok_p')) . '</p><textarea readonly rows="4" class="key" onclick="this.select()" aria-label="Pro">' . h((string)$done['license']) . '</textarea>'
        . '<p class="note">' . h($p('ok_mail')) . '</p><p>' . h($p('ok_review')) . '</p><p><a class="btn primary" href="' . h($link) . '">' . h($p('ok_review_btn')) . '</a></p>';
    promo_page($lc, 'canjear', $p('ok_h'), $body);
    exit;
}

$body = '<h1>' . h($p('r_h1')) . '</h1><p>' . h($p('r_intro')) . '</p>'
    . ($err !== '' ? '<p class="err" role="alert">' . h($p($err)) . '</p>' : '')
    . '<form method="post" action="' . h(promo_url($lc, 'canjear')) . '" autocomplete="off">'
    . '<label>' . h($p('r_code')) . '<input name="code" maxlength="40" spellcheck="false" autocapitalize="characters" placeholder="ORB-XXXX-XXXX-XXXX" value="' . h($vals['code']) . '"></label>'
    . '<label>' . h($p('r_email')) . '<input type="email" name="email" required maxlength="120" autocomplete="email" value="' . h($vals['email']) . '"></label>'
    . '<label>' . h($p('r_device')) . '<input name="device" required maxlength="48" spellcheck="false" value="' . h($vals['device']) . '"><small>' . h($p('r_hint')) . '</small></label>'
    . '<div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>'
    . '<button class="btn primary" type="submit">' . h($p('r_btn')) . '</button></form><p class="note">' . h($p('priv')) . '</p>'
    // La app puede abrir esta página con #d=<código de dispositivo>: el fragmento no llega al servidor.
    . '<script>(function(){var m=location.hash.match(/d=([0-9a-fA-F]{32})/),i=document.querySelector("input[name=device]");if(m&&i&&!i.value)i.value=m[1].toLowerCase()})()</script>';
promo_page($lc, 'canjear', $p('r_h1'), $body, $err !== '' ? 400 : 200);
