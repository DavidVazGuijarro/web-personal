<?php
declare(strict_types=1);
// Piezas comunes de la web de Nami. Usa la cabecera, el pie y el formulario de ../_site.php.
require __DIR__ . '/../_site.php';

/** Estas páginas están en español, catalán e inglés. */
function nm_lang(string $lang): string { return $lang === 'es' || $lang === 'ca' ? $lang : 'en'; }

function nm_texts(string $lang): array {
    $all = require __DIR__ . '/_textos.php';
    return $all[nm_lang($lang)];
}

function nm_styles(): void {
    ?><style>
:root{--ac:#c73d6b}@media(prefers-color-scheme:dark){:root{--ac:#f07aa3}}
.nmhead{display:flex;align-items:center;gap:20px;margin-bottom:24px}.nmhead img{border-radius:22px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;margin-top:24px}
.feat{background:var(--card);border:1px solid var(--bd);border-radius:20px;padding:22px}.feat h3{margin:12px 0 6px;font-size:18px}.feat p{color:var(--mut);margin:0;font-size:15px}
.feat svg{color:var(--ac)}
.legal h2{font-size:22px;margin:34px 0 10px}.legal li{margin-bottom:6px}
.faq details{border-bottom:1px solid var(--bd);padding:14px 0}.faq summary{cursor:pointer;font-weight:600}.faq p{margin:10px 0 0;color:var(--mut)}
.sub{display:flex;gap:20px;flex-wrap:wrap;margin-top:22px;font-weight:600}
</style><?php
}

function nm_links(string $lang, array $T): void {
    ?><p class="sub"><a href="<?= h(site_url('/proyectos/nami/', $lang)) ?>">Nami</a><a href="<?= h(site_url('/proyectos/nami/soporte.php', $lang)) ?>"><?= h($T['support']) ?></a><a href="<?= h(site_url('/proyectos/nami/privacidad.php', $lang)) ?>"><?= h($T['privacy']) ?></a></p><?php
}

/** Icono de trazo (SVG). */
function nm_icon(string $name): string {
    $d = [
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'chart' => '<path d="M4 19h16M5 15l4-5 4 3 6-7"/>',
        'people' => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20c0-3.5 2.7-5.5 6-5.5s6 2 6 5.5M16 5a3.5 3.5 0 010 7M18 15c2 .8 3 2.5 3 5"/>',
        'bolt' => '<path d="M13 3L5 14h6l-1 7 8-11h-6z"/>',
        'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/>',
        'watch' => '<rect x="6" y="6" width="12" height="12" rx="3"/><path d="M9 6l1-3h4l1 3M9 18l1 3h4l1-3M12 10v2l2 1"/>',
    ][$name];
    return '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}
