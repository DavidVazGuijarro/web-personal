<?php
declare(strict_types=1);
// Base de datos y códigos de campaña (sin dependencias de la web pública, también la usa el panel).
require_once __DIR__ . '/orbita-license.php';

const PROMO_BASE = '/proyectos/orbita';

function promo_db(): PDO {
    static $db = null;
    if ($db instanceof PDO) return $db;
    $cfg = orbita_config_path();
    $dir = $cfg !== null ? dirname($cfg) : __DIR__ . '/data';
    if (!is_dir($dir)) { @mkdir($dir, 0750, true); }
    if ($cfg === null && is_dir($dir) && !is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    $db = new PDO('sqlite:' . $dir . '/orbita-promo.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA journal_mode=WAL; PRAGMA busy_timeout=5000');
    $db->exec("CREATE TABLE IF NOT EXISTS campaigns(code TEXT PRIMARY KEY, label TEXT NOT NULL, max_uses INTEGER NOT NULL, expires INTEGER NOT NULL, closed INTEGER NOT NULL DEFAULT 0, created INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS redemptions(id INTEGER PRIMARY KEY AUTOINCREMENT, campaign TEXT NOT NULL, email TEXT NOT NULL UNIQUE, device TEXT NOT NULL UNIQUE, license TEXT NOT NULL, token TEXT NOT NULL UNIQUE, lang TEXT NOT NULL, created INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS releases(id INTEGER PRIMARY KEY AUTOINCREMENT, version TEXT NOT NULL UNIQUE, build INTEGER NOT NULL DEFAULT 0, notes TEXT NOT NULL DEFAULT '', file TEXT NOT NULL, size INTEGER NOT NULL, md5 TEXT NOT NULL, sha256 TEXT NOT NULL, created INTEGER NOT NULL, current INTEGER NOT NULL DEFAULT 0, downloads INTEGER NOT NULL DEFAULT 0);
CREATE TABLE IF NOT EXISTS zarpaftp_builds(id INTEGER PRIMARY KEY AUTOINCREMENT, version TEXT NOT NULL UNIQUE, build INTEGER NOT NULL, notes TEXT NOT NULL DEFAULT '', file TEXT NOT NULL UNIQUE, size INTEGER NOT NULL, md5 TEXT NOT NULL, sha256 TEXT NOT NULL, created INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS reviews(redemption INTEGER PRIMARY KEY, rating INTEGER NOT NULL, title TEXT NOT NULL, body TEXT NOT NULL, name TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'pending', created INTEGER NOT NULL, updated INTEGER NOT NULL)");
    $cols = array_column($db->query('PRAGMA table_info(redemptions)')->fetchAll(), 'name');
    // source: campaign (canje) o manual (regalo del panel); asked: fecha del correo que pide la reseña (0 = aún no).
    if (!in_array('source', $cols, true)) $db->exec("ALTER TABLE redemptions ADD COLUMN source TEXT NOT NULL DEFAULT 'campaign'");
    if (!in_array('asked', $cols, true)) $db->exec('ALTER TABLE redemptions ADD COLUMN asked INTEGER NOT NULL DEFAULT 0');
    // Firma EdDSA de Sparkle del DMG de cada versión (vacía = no se ofrece por actualización automática).
    $rcols = array_column($db->query('PRAGMA table_info(releases)')->fetchAll(), 'name');
    if (!in_array('ed_signature', $rcols, true)) $db->exec("ALTER TABLE releases ADD COLUMN ed_signature TEXT NOT NULL DEFAULT ''");
    return $db;
}

function promo_code_norm(string $s): string { return strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $s)); }
function promo_code_fmt(string $n): string { return 'ORB-' . implode('-', str_split(substr($n, 3), 4)); }
function promo_new_code(): string {
    $al = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $s = 'ORB';
    for ($i = 0; $i < 12; $i++) $s .= $al[random_int(0, 31)];
    return $s;
}

