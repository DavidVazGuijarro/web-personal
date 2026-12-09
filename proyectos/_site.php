<?php
declare(strict_types=1);
// Piezas comunes de la portada (/) y del listado (/proyectos/). No es accesible desde fuera.

const SITE_URL = 'https://davidvazguijarro.es';
const CONTACT_TO = 'vazguijarro@gmail.com';   // Destino del formulario de contacto.
const SITE_LANGS = ['es' => 'Español', 'ca' => 'Català', 'en' => 'English'];

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Edad actual (nacido el 31/01/1999), calculada en hora de Madrid. */
function site_age(): int {
    $tz = new DateTimeZone('Europe/Madrid');
    return (new DateTime('1999-01-31', $tz))->diff(new DateTime('now', $tz))->y;
}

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
            'about_p1' => 'Tengo {age} años, soy desarrollador y vivo en Badalona, cerca de Barcelona. Construyo aplicaciones nativas para macOS y proyectos web propios, y me ocupo del diseño, el código y el mantenimiento.',
            'about_ai' => 'Me apoyo en herramientas de IA como Claude y Codex para desarrollar más rápido.',
            'about_open' => 'Estoy abierto a propuestas para hacer otras apps. Si tienes una idea, cuéntamela.',
            'about_open_cta' => 'Cuéntame tu idea',
            'about_p2' => 'Trabajo sobre todo con PHP, SQLite y JavaScript sin frameworks, y despliego en hosting compartido: prefiero lo simple, rápido y fácil de mantener. En el Mac, con Swift y SwiftUI.',
            'about_p3' => 'Entre mis proyectos está Nestpic, una plataforma para guardar y compartir álbumes de fotos y vídeos.',
            'about_p4' => 'Fuera del código me gustan la electrónica con ESP32, la fotografía con dron, el rap y los parques temáticos, sobre todo PortAventura.',
            'about_p5' => 'Me importa que las herramientas respeten a quien las usa: sin anuncios ni seguimiento innecesario.',
            'proj_h' => 'Proyectos', 'proj_all' => 'Todos los proyectos',
            'proj_lead' => 'Lo que estoy construyendo ahora mismo.',
            'zarpa_p' => 'Cliente SFTP, FTPS y FTP nativo para Mac. Rápido, claro y disponible en 14 idiomas.',
            'orbita_p' => 'Editor de código nativo para Mac con Git, SFTP y SQLite. Sin anuncios.',
            'open' => 'Abrir',
            'contact_h' => 'Contacto', 'contact_p' => 'Puedes escribirme desde aquí:',
            'f_reason' => 'Motivo',
            'reasons' => ['general' => 'Consulta general', 'zarpaftp' => 'ZarpaFTP', 'orbita' => 'Órbita', 'work' => 'Colaboración o trabajo', 'other' => 'Otro'],
            'f_name' => 'Nombre',
            'f_email' => 'Correo electrónico',
            'f_msg' => 'Mensaje',
            'f_send' => 'Enviar mensaje',
            'f_ok' => 'Gracias, mensaje enviado. Te responderé en cuanto pueda.',
            'f_invalid' => 'Revisa los datos: necesito un nombre, un correo válido y un mensaje de al menos 10 caracteres.',
            'f_wait' => 'Has enviado varios mensajes seguidos. Inténtalo de nuevo en unos minutos.',
            'f_fail' => 'No he podido enviar el mensaje. Inténtalo de nuevo más tarde.',
            'f_note' => 'Solo uso tu mensaje para responderte.',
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
            'about_p1' => 'Tinc {age} anys, soc desenvolupador i visc a Badalona, a prop de Barcelona. Construeixo aplicacions natives per a macOS i projectes web propis, i m\'ocupo del disseny, el codi i el manteniment.',
            'about_ai' => 'Em recolzo en eines d\'IA com Claude i Codex per desenvolupar més ràpid.',
            'about_open' => 'Estic obert a propostes per fer altres apps. Si tens una idea, explica-me-la.',
            'about_open_cta' => 'Explica\'m la teva idea',
            'about_p2' => 'Treballo sobretot amb PHP, SQLite i JavaScript sense frameworks, i desplego en allotjament compartit: prefereixo el que és simple, ràpid i fàcil de mantenir. Al Mac, amb Swift i SwiftUI.',
            'about_p3' => 'Entre els meus projectes hi ha Nestpic, una plataforma per guardar i compartir àlbums de fotos i vídeos.',
            'about_p4' => 'Fora del codi m\'agraden l\'electrònica amb ESP32, la fotografia amb dron, el rap i els parcs temàtics, sobretot PortAventura.',
            'about_p5' => 'Em preocupa que les eines respectin qui les fa servir: sense anuncis ni seguiment innecessari.',
            'proj_h' => 'Projectes', 'proj_all' => 'Tots els projectes',
            'proj_lead' => 'El que estic construint ara mateix.',
            'zarpa_p' => 'Client SFTP, FTPS i FTP natiu per a Mac. Ràpid, clar i disponible en 14 idiomes.',
            'orbita_p' => 'Editor de codi natiu per a Mac amb Git, SFTP i SQLite. Sense anuncis.',
            'open' => 'Obrir',
            'contact_h' => 'Contacte', 'contact_p' => 'Pots escriure\'m des d\'aquí:',
            'f_reason' => 'Motiu',
            'reasons' => ['general' => 'Consulta general', 'zarpaftp' => 'ZarpaFTP', 'orbita' => 'Òrbita', 'work' => 'Col·laboració o feina', 'other' => 'Altre'],
            'f_name' => 'Nom',
            'f_email' => 'Correu electrònic',
            'f_msg' => 'Missatge',
            'f_send' => 'Envia el missatge',
            'f_ok' => 'Gràcies, missatge enviat. Et respondré tan aviat com pugui.',
            'f_invalid' => 'Revisa les dades: necessito un nom, un correu vàlid i un missatge d\'almenys 10 caràcters.',
            'f_wait' => 'Has enviat diversos missatges seguits. Torna-ho a provar d\'aquí a uns minuts.',
            'f_fail' => 'No he pogut enviar el missatge. Torna-ho a provar més tard.',
            'f_note' => 'Només faig servir el teu missatge per respondre\'t.',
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
            'about_p1' => 'I\'m {age}, a developer based in Badalona, near Barcelona. I build native macOS apps and web projects of my own, and I take care of the design, the code and the upkeep.',
            'about_ai' => 'I use AI tools such as Claude and Codex to build faster.',
            'about_open' => 'I\'m open to proposals for building other apps. If you have an idea, tell me about it.',
            'about_open_cta' => 'Tell me your idea',
            'about_p2' => 'I mostly work with PHP, SQLite and vanilla JavaScript, and deploy to shared hosting: I prefer things that are simple, fast and easy to maintain. On the Mac, I use Swift and SwiftUI.',
            'about_p3' => 'Among my projects is Nestpic, a platform for storing and sharing photo and video albums.',
            'about_p4' => 'Away from code I enjoy ESP32 electronics, drone photography, rap music and theme parks, especially PortAventura.',
            'about_p5' => 'I care about tools that respect the people who use them: no ads and no needless tracking.',
            'proj_h' => 'Projects', 'proj_all' => 'All projects',
            'proj_lead' => 'What I\'m building right now.',
            'zarpa_p' => 'A native SFTP, FTPS and FTP client for Mac. Fast, clear and available in 14 languages.',
            'orbita_p' => 'A native code editor for Mac with Git, SFTP and SQLite. No ads.',
            'open' => 'Open',
            'contact_h' => 'Contact', 'contact_p' => 'You can write to me here:',
            'f_reason' => 'Reason',
            'reasons' => ['general' => 'General enquiry', 'zarpaftp' => 'ZarpaFTP', 'orbita' => 'Órbita', 'work' => 'Collaboration or work', 'other' => 'Other'],
            'f_name' => 'Name',
            'f_email' => 'Email',
            'f_msg' => 'Message',
            'f_send' => 'Send message',
            'f_ok' => 'Thanks, your message has been sent. I\'ll get back to you as soon as I can.',
            'f_invalid' => 'Please check the form: I need a name, a valid email and a message of at least 10 characters.',
            'f_wait' => 'You\'ve sent several messages in a row. Please try again in a few minutes.',
            'f_fail' => 'I couldn\'t send the message. Please try again later.',
            'f_note' => 'I only use your message to reply to you.',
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
<footer><div class="wrap foot"><span><?= h($S['rights']) ?></span><span><a href="<?= h(site_url('/proyectos/', $lang)) ?>"><?= h($S['projects']) ?></a> · <a class="xlink" href="https://x.com/davidvaz1999" rel="noopener" aria-label="X (@davidvaz1999)" title="@davidvaz1999"><?= site_x_icon() ?></a></span></div></footer>
</body></html>
<?php
}

/** Logo de X (SVG). */
function site_x_icon(int $size = 18): string {
    return '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="currentColor" aria-hidden="true"><path d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.8L17.8 3zm-1.1 16.2h1.7L7.3 4.7H5.5l11.2 14.5z"/></svg>';
}

// ---------------------------------------------------------------- Formulario de contacto

function contact_key(): string {
    return hash('sha256', __FILE__ . '|' . php_uname('n') . '|' . (string)@filesize(__FILE__));
}

/** Marca de tiempo firmada: sirve para descartar envíos instantáneos de bots. */
function contact_token(): string {
    $t = (string)time();
    return $t . '.' . hash_hmac('sha256', $t, contact_key());
}

function contact_token_ok(string $tok): bool {
    $p = explode('.', $tok, 2);
    if (count($p) !== 2 || !ctype_digit($p[0])) return false;
    if (!hash_equals(hash_hmac('sha256', $p[0], contact_key()), $p[1])) return false;
    $age = time() - (int)$p[0];
    return $age >= 3 && $age <= 7200;
}

/** Máximo 3 mensajes cada 10 minutos por dirección IP. */
function contact_rate_ok(): bool {
    $file = sys_get_temp_dir() . '/dv-contact-' . hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')) . '.json';
    $now = time();
    $hits = [];
    $raw = @file_get_contents($file);
    if ($raw !== false) { $d = json_decode($raw, true); if (is_array($d)) $hits = array_values(array_filter($d, fn($x) => is_int($x) && $now - $x < 600)); }
    if (count($hits) >= 3) return false;
    $hits[] = $now;
    @file_put_contents($file, json_encode($hits), LOCK_EX);
    return true;
}

/**
 * Procesa el formulario si llega un POST. Devuelve estado ('', 'ok', 'invalid', 'wait', 'fail') y los valores enviados.
 */
function contact_handle(string $lang): array {
    $r = ['status' => '', 'reason' => 'general', 'name' => '', 'email' => '', 'message' => ''];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_POST['form'] ?? '') !== 'contact') return $r;

    $line = fn($v, int $max): string => mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$v)), 0, $max);
    $reason = (string)($_POST['reason'] ?? 'general');
    $r['reason'] = in_array($reason, ['general', 'zarpaftp', 'orbita', 'work', 'other'], true) ? $reason : 'general';
    $r['name'] = $line($_POST['name'] ?? '', 100);
    $r['email'] = $line($_POST['email'] ?? '', 150);
    $r['message'] = mb_substr(trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)($_POST['message'] ?? ''))), 0, 3000);

    // Cebo para bots: este campo está oculto y debe llegar vacío.
    if (trim((string)($_POST['website'] ?? '')) !== '') { $r['status'] = 'ok'; return $r; }
    if (!contact_token_ok((string)($_POST['t'] ?? ''))) { $r['status'] = 'invalid'; return $r; }
    if ($r['name'] === '' || !filter_var($r['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($r['message']) < 10) { $r['status'] = 'invalid'; return $r; }
    if (!contact_rate_ok()) { $r['status'] = 'wait'; return $r; }

    $label = ['general' => 'General', 'zarpaftp' => 'ZarpaFTP', 'orbita' => 'Órbita', 'work' => 'Colaboración', 'other' => 'Otro'][$r['reason']];
    $subject = '=?UTF-8?B?' . base64_encode('Contacto web [' . $label . ']: ' . $r['name']) . '?=';
    $body = "Motivo: {$label}\nNombre: {$r['name']}\nCorreo: {$r['email']}\nIdioma de la web: {$lang}\n\n{$r['message']}\n";
    $headers = implode("\r\n", [
        'From: Web David Vaz <noreply@davidvazguijarro.es>',
        'Reply-To: ' . $r['email'],
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'X-Mailer: PHP/' . PHP_VERSION,
    ]);
    $r['status'] = @mail(CONTACT_TO, $subject, $body, $headers) ? 'ok' : 'fail';
    return $r;
}
