<?php
declare(strict_types=1);
// Historial público de versiones de Órbita.
require __DIR__ . '/promo.php';
require_once __DIR__ . '/releases.php';
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Madrid');
$lc = promo_lang();
$T = [
 'es' => ['Novedades', 'Lo que ha cambiado en cada versión de Órbita.', 'Añadido', 'Mejorado', 'Corregido', 'Eliminado', 'Todavía no hay novedades publicadas.'],
 'en' => ['What’s new', 'What changed in each version of Órbita.', 'Added', 'Improved', 'Fixed', 'Removed', 'No release notes published yet.'],
 'ca' => ['Novetats', 'Què ha canviat a cada versió d’Órbita.', 'Afegit', 'Millorat', 'Corregit', 'Eliminat', 'Encara no hi ha novetats publicades.'],
 'de' => ['Neuigkeiten', 'Was sich in jeder Version von Órbita geändert hat.', 'Neu', 'Verbessert', 'Behoben', 'Entfernt', 'Noch keine Versionshinweise veröffentlicht.'],
 'fr' => ['Nouveautés', 'Ce qui a changé dans chaque version d’Órbita.', 'Ajouté', 'Amélioré', 'Corrigé', 'Supprimé', 'Aucune note de version publiée pour le moment.'],
 'it' => ['Novità', 'Cosa è cambiato in ogni versione di Órbita.', 'Aggiunto', 'Migliorato', 'Corretto', 'Rimosso', 'Nessuna novità pubblicata finora.'],
 'gl' => ['Novidades', 'O que cambiou en cada versión de Órbita.', 'Engadido', 'Mellorado', 'Corrixido', 'Eliminado', 'Aínda non hai novidades publicadas.'],
 'pt' => ['Novidades', 'O que mudou em cada versão do Órbita.', 'Adicionado', 'Melhorado', 'Corrigido', 'Removido', 'Ainda não há novidades publicadas.'],
 'nl' => ['Nieuw', 'Wat er in elke versie van Órbita is veranderd.', 'Toegevoegd', 'Verbeterd', 'Opgelost', 'Verwijderd', 'Nog geen release-notities gepubliceerd.'],
 'pl' => ['Nowości', 'Co zmieniło się w każdej wersji Órbity.', 'Dodano', 'Ulepszono', 'Naprawiono', 'Usunięto', 'Nie opublikowano jeszcze informacji o wersjach.'],
 'ru' => ['Что нового', 'Что изменилось в каждой версии Órbita.', 'Добавлено', 'Улучшено', 'Исправлено', 'Удалено', 'Заметок о версиях пока нет.'],
 'tr' => ['Yenilikler', 'Órbita’nın her sürümünde neyin değiştiği.', 'Eklendi', 'İyileştirildi', 'Düzeltildi', 'Kaldırıldı', 'Henüz yayımlanmış sürüm notu yok.'],
 'ja' => ['新機能', 'Órbita の各バージョンでの変更点。', '追加', '改善', '修正', '削除', 'リリースノートはまだありません。'],
 'zh' => ['新功能', 'Órbita 各版本的更改内容。', '新增', '改进', '修复', '移除', '尚未发布更新说明。'],
];
$t = $T[$lc] ?? $T['en'];
$kinds = ['added' => $t[2], 'improved' => $t[3], 'fixed' => $t[4], 'removed' => $t[5]];
$body = '<h1>' . h($t[0]) . '</h1><p>' . h($t[1]) . '</p>';
$list = release_changelog($lc);
if (!$list) $body .= '<p>' . h($t[6]) . '</p>';
foreach ($list as $r) {
    $body .= '<h2>' . h($r['version']) . ' <small style="font-weight:400;opacity:.65">' . h($r['date']) . '</small></h2>';
    foreach ($kinds as $k => $label) {
        if (empty($r['changes'][$k])) continue;
        $body .= '<h3>' . h($label) . '</h3><ul>';
        foreach ($r['changes'][$k] as $line) $body .= '<li>' . h($line) . '</li>';
        $body .= '</ul>';
    }
}
promo_page($lc, 'novedades', $t[0], $body);
