<?php
declare(strict_types=1);
// Lista de actualizaciones para Sparkle: solo la versión actual, si tiene firma EdDSA guardada en el panel.
require __DIR__ . '/releases.php';
require dirname(__DIR__) . '/_site.php';
ini_set('display_errors', '0');
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=300');
$x = fn(string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
$r = release_current();
echo '<?xml version="1.0" encoding="utf-8"?>' . "\n" . '<rss version="2.0" xmlns:sparkle="http://www.andymatuschke.org/xml-namespaces/sparkle"><channel><title>Órbita</title><link>https://davidvazguijarro.es/proyectos/orbita/</link><description>Órbita</description><language>es</language>';
if ($r !== null && trim((string)$r['ed_signature']) !== '') {
    $v = (string)$r['version'];
    echo '<item><title>' . $x('Órbita ' . $v) . '</title><pubDate>' . gmdate('D, d M Y H:i:s +0000', (int)$r['created']) . '</pubDate>'
        . '<sparkle:version>' . (int)$r['build'] . '</sparkle:version><sparkle:shortVersionString>' . $x($v) . '</sparkle:shortVersionString>'
        . '<sparkle:minimumSystemVersion>14.0</sparkle:minimumSystemVersion>';
    // Novedades de esta versión en cada idioma que las tenga.
    foreach (array_keys(SITE_LANGS) as $lc) {
        $found = null;
        foreach (release_changelog($lc) as $e) if ($e['version'] === $v) { $found = $e; break; }
        if ($found === null) continue;
        $labels = ['added' => 'Añadido', 'improved' => 'Mejorado', 'fixed' => 'Corregido', 'removed' => 'Eliminado'];
        $html = '<body style="font-family:-apple-system,sans-serif;font-size:13px">';
        foreach ($labels as $k => $lab) {
            if (empty($found['changes'][$k])) continue;
            $html .= '<h4>' . htmlspecialchars($lab, ENT_QUOTES, 'UTF-8') . '</h4><ul>';
            foreach ($found['changes'][$k] as $line) $html .= '<li>' . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . '</li>';
            $html .= '</ul>';
        }
        echo '<description xml:lang="' . $x($lc) . '"><![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', $html . '</body>') . ']]></description>';
    }
    echo '<enclosure url="' . $x('https://davidvazguijarro.es/proyectos/orbita/descargas/Orbita-' . $v . '.dmg') . '" length="' . (int)$r['size'] . '" type="application/octet-stream" sparkle:edSignature="' . $x(trim((string)$r['ed_signature'])) . '"/></item>';
}
echo '</channel></rss>';
