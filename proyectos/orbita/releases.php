<?php
declare(strict_types=1);
// Versiones publicadas del instalador de Órbita (DMG): archivos fuera de la raíz web y registro en SQLite.
require_once __DIR__ . '/promo-db.php';

function release_dir(): string {
    $cfg = orbita_config_path();
    $dir = ($cfg !== null ? dirname($cfg) : __DIR__ . '/data') . '/orbita-releases';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    if ($cfg === null && is_dir($dir) && !is_file(dirname($dir) . '/.htaccess')) @file_put_contents(dirname($dir) . '/.htaccess', "Require all denied\n");
    return $dir;
}

function release_version_ok(string $v): bool { return (bool)preg_match('/^[0-9]{1,3}\.[0-9]{1,3}(?:\.[0-9]{1,3})?$/D', $v); }

/** Un DMG comprimido (UDZO) termina con un bloque «koly» de 512 bytes. */
function release_is_dmg(string $path): bool {
    $size = (int)@filesize($path);
    if ($size < 100000) return false;
    $fh = @fopen($path, 'rb');
    if ($fh === false) return false;
    fseek($fh, -512, SEEK_END);
    $tail = (string)fread($fh, 4);
    fclose($fh);
    return $tail === 'koly';
}

function release_current(?PDO $db = null): ?array {
    try {
        $db ??= promo_db();
        $r = $db->query('SELECT * FROM releases WHERE current=1 ORDER BY id DESC LIMIT 1')->fetch();
        return is_array($r) && is_file(release_dir() . '/' . $r['file']) ? $r : null;
    } catch (Throwable $e) { return null; }
}

/** Registra un DMG subido. Devuelve null si todo va bien o el texto del error. */
function release_add(PDO $db, string $tmp, string $version, int $build, string $notes, bool $makeCurrent): ?string {
    if (!release_version_ok($version)) return 'Versión no válida (usa el formato 1.0.1).';
    if ($build < 1 || $build > 999999) return 'El número de compilación debe estar entre 1 y 999999.';
    if (mb_strlen($notes) > 6000) return 'Las notas son demasiado largas.';
    if (!release_is_dmg($tmp)) return 'El archivo no parece un DMG comprimido válido (se espera el creado con make-dmg.sh).';
    $exists = $db->prepare('SELECT COUNT(*) FROM releases WHERE version=?'); $exists->execute([$version]);
    if ((int)$exists->fetchColumn() > 0) return "La versión $version ya existe. Elimínala antes de subirla otra vez.";
    $file = 'Orbita-' . $version . '.dmg';
    $dest = release_dir() . '/' . $file;
    if (!@move_uploaded_file($tmp, $dest) && !@rename($tmp, $dest)) return 'No se pudo guardar el archivo (¿es escribible la carpeta de orbita-private.php?).';
    @chmod($dest, 0640);
    $md5 = (string)hash_file('md5', $dest); $sha = (string)hash_file('sha256', $dest);
    $db->beginTransaction();
    if ($makeCurrent) $db->exec('UPDATE releases SET current=0');
    $db->prepare('INSERT INTO releases(version,build,notes,file,size,md5,sha256,created,current) VALUES(?,?,?,?,?,?,?,?,?)')
       ->execute([$version, $build, $notes, $file, (int)filesize($dest), $md5, $sha, time(), $makeCurrent ? 1 : 0]);
    $db->commit();
    return null;
}

/** Sustituye el DMG de una versión ya publicada (misma versión, notas, estado y contador de descargas). Devuelve null o el error. */
function release_replace(PDO $db, int $id, string $tmp, int $build): ?string {
    $q = $db->prepare('SELECT * FROM releases WHERE id=?'); $q->execute([$id]); $r = $q->fetch();
    if (!is_array($r)) return 'No existe esa versión.';
    if ($build < 1 || $build > 999999) return 'El número de compilación debe estar entre 1 y 999999.';
    if (!release_is_dmg($tmp)) return 'El archivo no parece un DMG comprimido válido (se espera el creado con make-dmg.sh).';
    $dest = release_dir() . '/' . $r['file'];
    $part = $dest . '.part';
    if (!@move_uploaded_file($tmp, $part) && !@rename($tmp, $part)) return 'No se pudo guardar el archivo (¿es escribible la carpeta de orbita-private.php?).';
    @chmod($part, 0640);
    if (!@rename($part, $dest)) { @unlink($part); return 'No se pudo sustituir el archivo anterior.'; }
    $db->prepare('UPDATE releases SET build=?, size=?, md5=?, sha256=?, created=? WHERE id=?')
       ->execute([$build, (int)filesize($dest), (string)hash_file('md5', $dest), (string)hash_file('sha256', $dest), time(), $id]);
    return null;
}

/** Copias de seguridad privadas de cada versión de ZarpaFTP: carpeta propia, fuera de la raíz web. Nunca se sirven al público. */
function zbuild_dir(): string {
    $cfg = orbita_config_path();
    $dir = ($cfg !== null ? dirname($cfg) : __DIR__ . '/data') . '/zarpaftp-builds';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    if ($cfg === null && is_dir($dir) && !is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    return $dir;
}

const ZBUILD_KEEP = 60;   // se conservan las últimas 60 copias

/** Guarda una compilación de ZarpaFTP (una copia por versión; con $replace sustituye la que ya exista de esa versión). Devuelve null o el error. */
function zbuild_add(PDO $db, string $tmp, string $version, int $build, string $notes, bool $replace = false): ?string {
    if (!release_version_ok($version)) return 'Versión no válida (usa el formato 1.0.1).';
    if ($build < 1 || $build > 999999) return 'El número de compilación debe estar entre 1 y 999999.';
    if (mb_strlen($notes) > 6000) $notes = mb_substr($notes, 0, 6000);
    if (!release_is_dmg($tmp)) return 'El archivo no parece un DMG comprimido válido.';
    $q = $db->prepare('SELECT id,file FROM zarpaftp_builds WHERE version=?'); $q->execute([$version]); $old = $q->fetch();
    if (is_array($old) && !$replace) return "La versión $version ya existe. Para sustituirla, confirma la sustitución al publicar.";
    $file = sprintf('ZarpaFTP-%s-b%d-%s.dmg', $version, $build, gmdate('Ymd-His'));
    $dest = zbuild_dir() . '/' . $file;
    if (!@move_uploaded_file($tmp, $dest) && !@rename($tmp, $dest)) return 'No se pudo guardar el archivo (¿es escribible la carpeta de orbita-private.php?).';
    @chmod($dest, 0640);
    $vals = [$build, $notes, $file, (int)filesize($dest), (string)hash_file('md5', $dest), (string)hash_file('sha256', $dest), time()];
    if (is_array($old)) {
        $db->prepare('UPDATE zarpaftp_builds SET build=?,notes=?,file=?,size=?,md5=?,sha256=?,created=? WHERE id=?')->execute([...$vals, (int)$old['id']]);
        if ($old['file'] !== $file) @unlink(zbuild_dir() . '/' . $old['file']);
    } else {
        $db->prepare('INSERT INTO zarpaftp_builds(build,notes,file,size,md5,sha256,created,version) VALUES(?,?,?,?,?,?,?,?)')->execute([...$vals, $version]);
    }
    // poda: se borran las más antiguas por encima del límite
    foreach ($db->query('SELECT id,file FROM zarpaftp_builds ORDER BY id DESC LIMIT -1 OFFSET ' . ZBUILD_KEEP)->fetchAll() as $o) {
        @unlink(zbuild_dir() . '/' . $o['file']); $db->prepare('DELETE FROM zarpaftp_builds WHERE id=?')->execute([(int)$o['id']]);
    }
    return null;
}

function release_fmt_size(int $b): string { return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : number_format($b / 1024, 0, ',', '.') . ' KB'; }

const RELEASE_KINDS = ['added' => 'Añadido', 'improved' => 'Mejorado', 'fixed' => 'Corregido', 'removed' => 'Eliminado'];

/** Notas guardadas -> ['es'=>['added'=>[..],..],'en'=>..]. Admite el texto libre antiguo (se trata como «mejorado» en español). */
function release_notes_parse(string $raw): array {
    $raw = trim($raw);
    if ($raw === '') return [];
    $j = json_decode($raw, true);
    if (is_array($j)) return $j;
    return ['es' => ['improved' => [$raw]]];
}

/** Construye el JSON de notas desde los campos del formulario (una línea por entrada). Devuelve '' si no hay nada. */
function release_notes_from_post(array $post): string {
    $out = [];
    foreach (['es', 'en'] as $lc) foreach (array_keys(RELEASE_KINDS) as $k) {
        $lines = [];
        foreach (preg_split('/\R/u', (string)($post["n_{$lc}_{$k}"] ?? '')) ?: [] as $l) {
            $l = trim(preg_replace('/\s+/u', ' ', $l) ?? '');
            if ($l !== '') $lines[] = mb_substr($l, 0, 240);
        }
        if ($lines) $out[$lc][$k] = array_slice($lines, 0, 30);
    }
    return $out ? json_encode($out, JSON_UNESCAPED_UNICODE) : '';
}

/** Historial en archivo: primero el de GitHub (clave `changelog_url`, y `github_token` si el repo es privado; caché de 1 h), si no `changelog.json` local. */
function release_file_entries(): array {
    $cfgPath = orbita_config_path();
    $cfg = $cfgPath !== null ? (array)(include $cfgPath) : [];
    $raw = null;
    $url = (string)($cfg['changelog_url'] ?? '');
    if ($url !== '' && str_starts_with($url, 'https://')) {
        $cache = ($cfgPath !== null ? dirname($cfgPath) : __DIR__ . '/data') . '/orbita-changelog-cache.json';
        if (is_file($cache) && time() - (int)filemtime($cache) < 3600) $raw = (string)file_get_contents($cache);
        else {
            $hdr = "User-Agent: orbita-web\r\n" . (($t = (string)($cfg['github_token'] ?? '')) !== '' ? "Authorization: Bearer $t\r\n" : '');
            $got = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 4, 'header' => $hdr]]));
            if (is_string($got) && is_array(json_decode($got, true))) { $raw = $got; @file_put_contents($cache, $got); }
            elseif (is_file($cache)) $raw = (string)file_get_contents($cache);   // GitHub no responde: se usa la última copia buena
        }
    }
    if ($raw === null && is_file(__DIR__ . '/changelog.json')) $raw = (string)file_get_contents(__DIR__ . '/changelog.json');
    $j = $raw !== null ? json_decode($raw, true) : null;
    return is_array($j) ? array_values(array_filter($j, 'is_array')) : [];
}

/** Cambios de cada versión en el idioma pedido (si falta: inglés, luego español). Más nueva primero. */
function release_changelog(string $lang, ?string $since = null): array {
    $by = [];   // versión => [notas por idioma, fecha]
    try {
        foreach (promo_db()->query('SELECT version,notes,created FROM releases')->fetchAll() as $r)
            $by[(string)$r['version']] = ['n' => release_notes_parse((string)$r['notes']), 'd' => date('Y-m-d', (int)$r['created'])];
    } catch (Throwable $e) { /* sin base de datos: solo el archivo */ }
    foreach (release_file_entries() as $e) {
        $v = (string)($e['version'] ?? '');
        if (!release_version_ok($v)) continue;
        $n = array_intersect_key($e, array_flip(array_keys(SITE_LANGS)));
        if ($n) $by[$v] = ['n' => $n, 'd' => (string)($e['date'] ?? ($by[$v]['d'] ?? ''))];   // el archivo manda sobre el panel
    }
    uksort($by, fn($a, $b) => version_compare($b, $a));
    $out = [];
    foreach ($by as $v => $x) {
        if ($since !== null && version_compare($v, $since, '<=')) continue;
        $pick = $x['n'][$lang] ?? $x['n']['en'] ?? $x['n']['es'] ?? [];
        $groups = [];
        foreach (array_keys(RELEASE_KINDS) as $k) if (!empty($pick[$k]) && is_array($pick[$k])) $groups[$k] = array_values(array_map('strval', $pick[$k]));
        if ($groups) $out[] = ['version' => $v, 'date' => $x['d'], 'changes' => $groups];
    }
    return $out;
}
