<?php
declare(strict_types=1);
// Reseña de Órbita (1–5 estrellas, título y texto) identificada por el enlace personal recibido al canjear la licencia.
require __DIR__ . '/promo.php';
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Madrid');

$lc = promo_lang();
$P = site_section($lc, 'promo');
$p = fn(string $k) => (string)($P[$k] ?? '');
// Reseña desde la propia app: se identifica con la clave de licencia canjeada (no con el enlace personal). Respuesta en JSON.
if ((string)($_REQUEST['json'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $out = fn(array $d) => print(json_encode($d, JSON_UNESCAPED_UNICODE));
    $lic = trim((string)($_REQUEST['license'] ?? ''));
    $jr = null;
    if ($lic !== '' && strlen($lic) < 600 && extension_loaded('pdo_sqlite')) {
        try { $q = promo_db()->prepare('SELECT * FROM redemptions WHERE license=?'); $q->execute([$lic]); $jr = $q->fetch() ?: null; } catch (Throwable $e) { $jr = null; }
    }
    if ($jr === null) { $out(['ok' => false, 'message' => $p('v_bad')]); exit; }
    $jdb = promo_db();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $rating = (int)($_POST['rating'] ?? 0);
        $title = trim(preg_replace('/\s+/u', ' ', (string)($_POST['title'] ?? '')) ?? '');
        $text = trim((string)($_POST['body'] ?? ''));
        $name = trim(preg_replace('/\s+/u', ' ', (string)($_POST['name'] ?? '')) ?? '');
        if (promo_rate('review', 20)) { $out(['ok' => false, 'message' => $p('e_wait')]); exit; }
        if ($rating < 1 || $rating > 5 || $title === '' || $text === '' || mb_strlen($title) > 100 || mb_strlen($text) > 2000 || mb_strlen($name) > 40) { $out(['ok' => false, 'message' => $p('v_err')]); exit; }
        $now = time();
        $jdb->prepare("INSERT INTO reviews(redemption,rating,title,body,name,status,created,updated) VALUES(?,?,?,?,?,'pending',?,?)
            ON CONFLICT(redemption) DO UPDATE SET rating=excluded.rating,title=excluded.title,body=excluded.body,name=excluded.name,status='pending',updated=excluded.updated")
            ->execute([$jr['id'], $rating, $title, $text, $name, $now, $now]);
        $out(['ok' => true, 'message' => $p('v_saved_h')]);
        exit;
    }
    $cr = $jdb->prepare('SELECT rating,title,body,name FROM reviews WHERE redemption=?'); $cr->execute([$jr['id']]);
    $cr = $cr->fetch() ?: ['rating' => 0, 'title' => '', 'body' => '', 'name' => ''];
    $labels = [];
    foreach (['v_h1', 'v_intro', 'v_rating', 'v_title', 'v_text', 'v_name', 'v_name_hint', 'v_send'] as $k) $labels[$k] = $p($k);
    $out(['ok' => true, 'review' => ['rating' => (int)$cr['rating'], 'title' => (string)$cr['title'], 'body' => (string)$cr['body'], 'name' => (string)$cr['name']], 'labels' => $labels]);
    exit;
}

$token = (string)($_GET['r'] ?? '');
$red = null;
if (preg_match('/^[0-9a-f]{32}$/D', $token) && extension_loaded('pdo_sqlite')) {
    try { $q = promo_db()->prepare('SELECT * FROM redemptions WHERE token=?'); $q->execute([$token]); $red = $q->fetch() ?: null; } catch (Throwable $e) { $red = null; }
}
if ($red === null) { promo_page($lc, 'resena', $p('v_h1'), '<h1>' . h($p('v_h1')) . '</h1><p class="err" role="alert">' . h($p('v_bad')) . '</p>', 404); exit; }

$db = promo_db();
$cur = $db->prepare('SELECT * FROM reviews WHERE redemption=?'); $cur->execute([$red['id']]); $cur = $cur->fetch() ?: ['rating' => 0, 'title' => '', 'body' => '', 'name' => ''];
$err = ''; $saved = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $rating = (int)($_POST['rating'] ?? 0);
    $title = trim(preg_replace('/\s+/u', ' ', (string)($_POST['title'] ?? '')) ?? '');
    $text = trim((string)($_POST['body'] ?? ''));
    $name = trim(preg_replace('/\s+/u', ' ', (string)($_POST['name'] ?? '')) ?? '');
    $cur = ['rating' => $rating, 'title' => $title, 'body' => $text, 'name' => $name];
    if (promo_rate('review', 20)) $err = $p('e_wait');
    elseif ($rating < 1 || $rating > 5 || $title === '' || $text === '' || mb_strlen($title) > 100 || mb_strlen($text) > 2000 || mb_strlen($name) > 40) $err = $p('v_err');
    else {
        $now = time();
        // Editar una reseña ya publicada la devuelve a revisión.
        $db->prepare("INSERT INTO reviews(redemption,rating,title,body,name,status,created,updated) VALUES(?,?,?,?,?,'pending',?,?)
            ON CONFLICT(redemption) DO UPDATE SET rating=excluded.rating,title=excluded.title,body=excluded.body,name=excluded.name,status='pending',updated=excluded.updated")
            ->execute([$red['id'], $rating, $title, $text, $name, $now, $now]);
        $saved = true;
    }
}

if ($saved) {
    promo_page($lc, 'resena', $p('v_saved_h'), '<h1>' . h($p('v_saved_h')) . '</h1><p>' . h($p('v_saved_p')) . '</p><p><a class="btn" href="' . h(promo_url($lc, '')) . '">Órbita</a></p>');
    exit;
}

$stars = '<fieldset class="rate"><legend>' . h($p('v_rating')) . '</legend><div class="stars">';
for ($i = 5; $i >= 1; $i--) {
    $stars .= '<input type="radio" name="rating" id="s' . $i . '" value="' . $i . '"' . ((int)$cur['rating'] === $i ? ' checked' : '') . ' required><label for="s' . $i . '" title="' . h(str_replace('{n}', (string)$i, $p('v_stars'))) . '"><span class="sr">' . h(str_replace('{n}', (string)$i, $p('v_stars'))) . '</span>'
        . '<svg viewBox="0 0 24 24" width="34" height="34" aria-hidden="true"><path d="m12 2.8 2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.7l-5.9 3.1 1.2-6.5L2.5 9.7l6.6-.9z"/></svg></label>';
}
$stars .= '</div></fieldset>';
$body = '<h1>' . h($p('v_h1')) . '</h1><p>' . h($p('v_intro')) . '</p>'
    . ($err !== '' ? '<p class="err" role="alert">' . h($err) . '</p>' : '')
    . '<form method="post" action="' . h(promo_url($lc, 'resena', '?r=' . $token)) . '">' . $stars
    . '<label>' . h($p('v_title')) . '<input name="title" required maxlength="100" value="' . h((string)$cur['title']) . '"></label>'
    . '<label>' . h($p('v_text')) . '<textarea name="body" required rows="6" maxlength="2000">' . h((string)$cur['body']) . '</textarea></label>'
    . '<label>' . h($p('v_name')) . '<input name="name" maxlength="40" autocomplete="off" value="' . h((string)$cur['name']) . '"><small>' . h($p('v_name_hint')) . '</small></label>'
    . '<button class="btn primary" type="submit">' . h($p('v_send')) . '</button></form><p class="note">' . h($p('priv')) . '</p>';
promo_page($lc, 'resena', $p('v_h1'), $body);
