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
    if (mb_strlen($notes) > 2000) return 'Las notas son demasiado largas (máximo 2000 caracteres).';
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

function release_fmt_size(int $b): string { return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : number_format($b / 1024, 0, ',', '.') . ' KB'; }
