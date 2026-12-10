<?php
declare(strict_types=1);
// Canje de licencias de campaña (regalo Pro) y reseñas de Órbita. Registro en SQLite fuera de la raíz web.
require_once __DIR__ . '/promo-db.php';
require_once __DIR__ . '/releases.php';
require_once dirname(__DIR__) . '/_site.php';

function promo_rate(string $bucket, int $max): bool {
    $file = sys_get_temp_dir() . '/orbita-promo-' . $bucket . '-' . hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')) . '.json';
    $fh = @fopen($file, 'c+');
    if ($fh === false || !flock($fh, LOCK_EX)) return false;
    $raw = stream_get_contents($fh); $now = time();
    $t = is_string($raw) ? json_decode($raw, true) : [];
    $t = is_array($t) ? array_values(array_filter($t, fn($x) => is_int($x) && $x > $now - 600)) : [];
    $limited = count($t) >= $max;
    if (!$limited) $t[] = $now;
    ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($t)); flock($fh, LOCK_UN); fclose($fh);
    return $limited;
}

function promo_url(string $lc, string $page, string $qs = ''): string {
    return PROMO_BASE . '/' . ($lc === 'es' ? '' : $lc . '/') . $page . $qs;
}

function promo_mail(string $email, string $subject, string $body): bool {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email)) return false;
    $headers = "From: Órbita <noreply@davidvazguijarro.es>\r\nReply-To: vazguijarro@gmail.com\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
    $headers = "From: =?UTF-8?B?" . base64_encode('Órbita') . "?= <noreply@davidvazguijarro.es>\r\nReply-To: vazguijarro@gmail.com\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
    return @mail($email, '=?UTF-8?B?' . base64_encode($subject) . '?=', str_replace("\n", "\r\n", $body), $headers);
}

/** Pide la reseña por correo, una sola vez, a quien canjeó una campaña hace 7 días o más y aún no ha escrito la suya.
 *  Sin cron: lo llaman las apps al comprobar actualizaciones y el panel; como mucho una pasada por hora. */
function promo_send_review_requests(int $limit = 15): int {
    $stamp = sys_get_temp_dir() . '/orbita-review-mail-' . substr(hash('sha256', __DIR__), 0, 10) . '.stamp';
    if (is_file($stamp) && time() - (int)@filemtime($stamp) < 3600) return 0;
    @touch($stamp);
    $sent = 0;
    try {
        $db = promo_db();
        $rows = $db->query("SELECT r.* FROM redemptions r LEFT JOIN reviews v ON v.redemption=r.id WHERE r.source='campaign' AND r.asked=0 AND r.created<=" . (time() - 7 * 86400) . ' AND v.redemption IS NULL ORDER BY r.created LIMIT ' . (int)$limit)->fetchAll();
        foreach ($rows as $r) {
            $lc = isset(SITE_LANGS[(string)$r['lang']]) ? (string)$r['lang'] : 'es';
            $P = site_section($lc, 'promo');
            $link = 'https://davidvazguijarro.es' . promo_url($lc, 'resena', '?r=' . $r['token']);
            if (promo_mail((string)$r['email'], (string)($P['rm_subject'] ?? ''), strtr((string)($P['rm_body'] ?? ''), ['{review}' => $link]))) {
                $db->prepare('UPDATE redemptions SET asked=? WHERE id=?')->execute([time(), (int)$r['id']]);
                $sent++;
            }
        }
    } catch (Throwable $e) { /* se reintenta en la siguiente pasada */ }
    return $sent;
}

function promo_stars(int $n, string $label): string {
    $s = '<span class="rstars" role="img" aria-label="' . h($label) . '">';
    for ($i = 1; $i <= 5; $i++) $s .= '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"' . ($i <= $n ? ' class="on"' : '') . '><path d="m12 2.8 2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.7l-5.9 3.1 1.2-6.5L2.5 9.7l6.6-.9z"/></svg>';
    return $s . '</span>';
}

/** Página con la cabecera y el estilo de la web de Órbita. $body se inserta tal cual (ya escapado). */
function promo_page(string $lc, string $page, string $title, string $body, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex, nofollow');
    $L = site_section($lc, 'orbita');
    echo '<!doctype html><html lang="' . h(site_html_lang($lc)) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . h($title) . ' · Órbita</title>'
        . '<link rel="icon" href="' . PROMO_BASE . '/assets/orbita.webp"><link rel="stylesheet" href="' . PROMO_BASE . '/assets/orbita.css"><link rel="stylesheet" href="' . PROMO_BASE . '/assets/promo.css"></head><body>'
        . '<header><a class="brand" href="' . h(promo_url($lc, '')) . '"><img src="' . PROMO_BASE . '/assets/orbita.webp" alt="">Órbita</a><nav><details class="langsel"><summary aria-label="Idioma / Language">' . site_flag($lc) . '<span>' . h(SITE_LANGS[$lc]) . '</span></summary><ul>';
    $qs = isset($_GET['r']) && is_string($_GET['r']) && preg_match('/^[0-9a-f]{32}$/D', $_GET['r']) ? '?r=' . $_GET['r'] : '';
    foreach (SITE_LANGS as $k => $nm) echo '<li><a href="' . h(promo_url($k, $page, $qs)) . '" hreflang="' . h($k) . '"' . ($k === $lc ? ' aria-current="true"' : '') . '>' . site_flag($k) . '<span>' . h($nm) . '</span></a></li>';
    echo '</ul></details></nav></header><main class="promo">' . $body . '</main>'
        . '<footer><a href="' . h(promo_url($lc, '')) . '" class="brand"><img alt="" src="' . PROMO_BASE . '/assets/orbita.webp">Órbita</a><span>© 2026 David Vaz Guijarro</span><a href="' . h(promo_url($lc, 'privacidad')) . '">' . h((string)($L['foot_privacy'] ?? '')) . '</a></footer></body></html>';
}

function promo_lang(): string {
    $c = (string)($_GET['lang'] ?? 'es');
    return isset(SITE_LANGS[$c]) ? $c : 'es';
}

/** Reseñas aprobadas para la landing. */
function promo_approved_reviews(int $limit = 12): array {
    try {
        $cfg = orbita_config_path();
        $dir = $cfg !== null ? dirname($cfg) : __DIR__ . '/data';
        if (!is_file($dir . '/orbita-promo.sqlite')) return [];
        return promo_db()->query("SELECT rating,title,body,name FROM reviews WHERE status='approved' ORDER BY updated DESC LIMIT " . (int)$limit)->fetchAll();
    } catch (Throwable $e) { return []; }
}

/** Plazas libres en campañas abiertas y sin caducar (0 = no hay campaña activa). */
function promo_campaign_left(): int {
    try {
        $cfg = orbita_config_path();
        $dir = $cfg !== null ? dirname($cfg) : __DIR__ . '/data';
        if (!is_file($dir . '/orbita-promo.sqlite')) return 0;
        return (int)promo_db()->query('SELECT COALESCE(SUM(c.max_uses - (SELECT COUNT(*) FROM redemptions r WHERE r.campaign=c.code)),0) FROM campaigns c WHERE c.closed=0 AND c.expires>' . time())->fetchColumn();
    } catch (Throwable $e) { return 0; }
}

/** Sumas de comprobación del instalador publicado (null si no hay ninguno). Salen de la versión actual registrada en el panel. */
function promo_dmg_sums(): ?array {
    $r = release_current();
    if ($r !== null) return ['sha256' => (string)$r['sha256'], 'md5' => (string)$r['md5'], 'version' => (string)$r['version']];
    // Archivo subido a mano por FTP (método anterior): se calculan y se guardan en caché según su fecha.
    $file = __DIR__ . '/Orbita.dmg';
    if (!is_file($file) || (int)filesize($file) < 1000000) return null;
    $cache = sys_get_temp_dir() . '/orbita-dmg-' . (int)filemtime($file) . '-' . (int)filesize($file) . '.json';
    $c = is_file($cache) ? json_decode((string)@file_get_contents($cache), true) : null;
    if (is_array($c) && isset($c['sha256'], $c['md5'])) return $c;
    $c = ['sha256' => (string)hash_file('sha256', $file), 'md5' => (string)hash_file('md5', $file)];
    if ($c['sha256'] === '' || $c['md5'] === '') return null;
    @file_put_contents($cache, json_encode($c), LOCK_EX);
    return $c;
}

/** ZarpaFTP está disponible cuando tiene enlace de App Store válido y la fecha de lanzamiento ya ha llegado. */
function promo_zarpa_url(string $lang): ?string {
    $dir = dirname(__DIR__) . '/zarpaftp';
    $file = is_file($dir . '/data/config.json') ? $dir . '/data/config.json' : null;
    $c = $file !== null ? json_decode((string)@file_get_contents($file), true) : null;
    if (!is_array($c)) return null;
    $store = (string)($c['appstore'] ?? '');
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', (string)($c['launch_date'] ?? ''), new DateTimeZone('Europe/Madrid'));
    $launch = $day ? $day->getTimestamp() : false;
    if (!preg_match('~^https://apps[.]apple[.]com/[^?#]*id[0-9]+(?:[/?#]|$)~D', $store) || $launch === false || $launch > time()) return null;
    $url = SITE_URL . site_zarpa_path($lang);
    return $url;
}
