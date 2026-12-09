<?php
declare(strict_types=1);
// Piezas comunes de la portada (/) y del listado (/proyectos/). No es accesible desde fuera.

const SITE_URL = 'https://davidvazguijarro.es';
const CONTACT_EMAIL = '';   // Opcional: si se rellena, aparece como enlace de contacto.
const SITE_LANGS = ['es' => 'Español', 'ca' => 'Català', 'en' => 'English'];

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function site_lang(): string {
    $l = (string)($_GET['lang'] ?? 'es');
    return isset(SITE_LANGS[$l]) ? $l : 'es';
}

/** URL de una página de la web con el idioma elegido (es sin parámetro). */
function site_url(string $path, string $lang): string {
    return $path . ($lang === 'es' ? '' : '?lang=' . $lang);
}

function site_strings(string $lang): array {
    static $all = [
        'es' => [
            'name' => 'David Vaz Guijarro',
            'home' => 'Inicio', 'projects' => 'Proyectos', 'about' => 'Sobre mí', 'contact' => 'Contacto',
            'role' => 'Desarrollador · Badalona',
            'h1' => 'Hago apps para Mac y webs que resuelven problemas concretos.',
            'lead' => 'Soy David, desarrollador de Badalona. Diseño y mantengo mis propios proyectos, de principio a fin.',
            'cta' => 'Ver proyectos',
            'about_h' => 'Quién soy',
            'about_p1' => 'Soy desarrollador y vivo en Badalona, cerca de Barcelona. Construyo aplicaciones nativas para macOS y proyectos web propios, y me ocupo del diseño, el código y el mantenimiento.',
            'about_p2' => 'Me gustan las herramientas sencillas, rápidas y que respetan a quien las usa: sin anuncios ni seguimiento innecesario.',
            'assoc_h' => 'Más allá del código',
            'assoc_p' => 'Soy cofundador y presidente de la Associació Cultural Besòs Canalla, en Badalona.',
            'assoc_cta' => 'Conocer la asociación',
            'proj_h' => 'Proyectos', 'proj_all' => 'Todos los proyectos',
            'proj_lead' => 'Lo que estoy construyendo ahora mismo.',
            'zarpa_p' => 'Cliente SFTP, FTPS y FTP nativo para Mac. Rápido, claro y disponible en 14 idiomas.',
            'orbita_p' => 'Editor de código nativo para Mac con Git, SFTP y SQLite. Sin anuncios.',
            'open' => 'Abrir', 'contact_h' => 'Contacto', 'contact_p' => 'Puedes escribirme por aquí:',
            'meta_home' => 'David Vaz Guijarro, desarrollador en Badalona. Apps para Mac y proyectos web propios.',
            'meta_proj' => 'Proyectos de David Vaz Guijarro: ZarpaFTP y Órbita, apps nativas para Mac.',
            'rights' => '© 2026 David Vaz Guijarro',
        ],
        'ca' => [
            'name' => 'David Vaz Guijarro',
            'home' => 'Inici', 'projects' => 'Projectes', 'about' => 'Sobre mi', 'contact' => 'Contacte',
            'role' => 'Desenvolupador · Badalona',
            'h1' => 'Faig apps per a Mac i webs que resolen problemes concrets.',
            'lead' => 'Soc el David, desenvolupador de Badalona. Dissenyo i mantinc els meus propis projectes, de principi a fi.',
            'cta' => 'Veure projectes',
            'about_h' => 'Qui soc',
            'about_p1' => 'Soc desenvolupador i visc a Badalona, a prop de Barcelona. Construeixo aplicacions natives per a macOS i projectes web propis, i m\'ocupo del disseny, el codi i el manteniment.',
            'about_p2' => 'M\'agraden les eines senzilles, ràpides i que respecten qui les fa servir: sense anuncis ni seguiment innecessari.',
            'assoc_h' => 'Més enllà del codi',
            'assoc_p' => 'Soc cofundador i president de l\'Associació Cultural Besòs Canalla, a Badalona.',
            'assoc_cta' => 'Conèixer l\'associació',
            'proj_h' => 'Projectes', 'proj_all' => 'Tots els projectes',
            'proj_lead' => 'El que estic construint ara mateix.',
            'zarpa_p' => 'Client SFTP, FTPS i FTP natiu per a Mac. Ràpid, clar i disponible en 14 idiomes.',
            'orbita_p' => 'Editor de codi natiu per a Mac amb Git, SFTP i SQLite. Sense anuncis.',
            'open' => 'Obrir', 'contact_h' => 'Contacte', 'contact_p' => 'Pots escriure\'m per aquí:',
            'meta_home' => 'David Vaz Guijarro, desenvolupador a Badalona. Apps per a Mac i projectes web propis.',
            'meta_proj' => 'Projectes de David Vaz Guijarro: ZarpaFTP i Òrbita, apps natives per a Mac.',
            'rights' => '© 2026 David Vaz Guijarro',
        ],
        'en' => [
            'name' => 'David Vaz Guijarro',
            'home' => 'Home', 'projects' => 'Projects', 'about' => 'About', 'contact' => 'Contact',
            'role' => 'Developer · Badalona, Spain',
            'h1' => 'I build Mac apps and websites that solve specific problems.',
            'lead' => 'I\'m David, a developer from Badalona. I design and maintain my own projects, from start to finish.',
            'cta' => 'See projects',
            'about_h' => 'About me',
            'about_p1' => 'I\'m a developer based in Badalona, near Barcelona. I build native macOS apps and web projects of my own, and I take care of the design, the code and the upkeep.',
            'about_p2' => 'I like tools that are simple, fast and respectful of the people who use them: no ads and no needless tracking.',
            'assoc_h' => 'Beyond code',
            'assoc_p' => 'I\'m a co-founder and the president of Associació Cultural Besòs Canalla, in Badalona.',
            'assoc_cta' => 'Visit the association',
            'proj_h' => 'Projects', 'proj_all' => 'All projects',
            'proj_lead' => 'What I\'m building right now.',
            'zarpa_p' => 'A native SFTP, FTPS and FTP client for Mac. Fast, clear and available in 14 languages.',
            'orbita_p' => 'A native code editor for Mac with Git, SFTP and SQLite. No ads.',
            'open' => 'Open', 'contact_h' => 'Contact', 'contact_p' => 'You can reach me here:',
            'meta_home' => 'David Vaz Guijarro, developer in Badalona. Mac apps and web projects of his own.',
            'meta_proj' => 'Projects by David Vaz Guijarro: ZarpaFTP and Órbita, native Mac apps.',
            'rights' => '© 2026 David Vaz Guijarro',
        ],
    ];
    return $all[$lang];
}

/** Proyectos publicados, con su enlace en el idioma elegido. */
function site_projects(string $lang, array $S): array {
    $zarpaLang = $lang === 'es' ? '' : $lang . '/';
    return [
        ['name' => 'ZarpaFTP', 'img' => '/proyectos/zarpaftp/assets/zarpaftp.webp', 'text' => $S['zarpa_p'],
         'url' => '/proyectos/zarpaftp/' . $zarpaLang],
        ['name' => 'Órbita', 'img' => '/proyectos/orbita/assets/orbita.webp', 'text' => $S['orbita_p'],
         'url' => '/proyectos/orbita/' . ($lang === 'en' ? 'en/' : '')],
    ];
}

function site_page_start(string $lang, string $path, string $title, string $desc, array $S): void {
    $canon = SITE_URL . $path;
    ?><!doctype html>
<html lang="<?= h($lang) ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?></title><meta name="description" content="<?= h($desc) ?>">
<link rel="canonical" href="<?= h($canon . ($lang === 'es' ? '' : '?lang=' . $lang)) ?>">
<?php foreach (SITE_LANGS as $lc => $nm): ?><link rel="alternate" hreflang="<?= h($lc) ?>" href="<?= h($canon . ($lc === 'es' ? '' : '?lang=' . $lc)) ?>">
<?php endforeach; ?><link rel="alternate" hreflang="x-default" href="<?= h($canon) ?>">
<meta property="og:title" content="<?= h($title) ?>"><meta property="og:description" content="<?= h($desc) ?>"><meta property="og:url" content="<?= h($canon) ?>"><meta property="og:type" content="website">
<link rel="icon" href="/proyectos/zarpaftp/assets/zarpaftp.webp" type="image/webp">
<link rel="stylesheet" href="/proyectos/assets/site.css"></head><body>
<header class="top"><div class="wrap bar"><a class="brand" href="<?= h(site_url('/', $lang)) ?>"><?= h($S['name']) ?></a>
<nav><a href="<?= h(site_url('/', $lang)) ?>#sobre-mi"><?= h($S['about']) ?></a><a href="<?= h(site_url('/proyectos/', $lang)) ?>"><?= h($S['projects']) ?></a><a href="<?= h(site_url('/', $lang)) ?>#contacto"><?= h($S['contact']) ?></a>
<details class="langsel"><summary><?= h(SITE_LANGS[$lang]) ?></summary><ul>
<?php foreach (SITE_LANGS as $lc => $nm): ?><li><a href="<?= h(site_url($path, $lc)) ?>" hreflang="<?= h($lc) ?>"<?= $lc === $lang ? ' aria-current="true"' : '' ?>><?= h($nm) ?></a></li>
<?php endforeach; ?></ul></details></nav></div></header>
<main>
<?php
}

function site_project_cards(string $lang, array $S): void {
    ?><div class="cards"><?php foreach (site_projects($lang, $S) as $p): ?>
<a class="pcard" href="<?= h($p['url']) ?>"><img src="<?= h($p['img']) ?>" alt="" width="64" height="64"><span><strong><?= h($p['name']) ?></strong><em><?= h($p['text']) ?></em></span>
<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
<?php endforeach; ?></div><?php
}

function site_page_end(string $lang, array $S): void {
    ?></main>
<footer><div class="wrap foot"><span><?= h($S['rights']) ?></span><span><a href="<?= h(site_url('/proyectos/', $lang)) ?>"><?= h($S['projects']) ?></a> · <a href="https://x.com/davidvaz1999" rel="noopener">X · @davidvaz1999</a></span></div></footer>
</body></html>
<?php
}
