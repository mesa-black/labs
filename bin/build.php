<?php

declare(strict_types=1);

/*
 * Builds the whole site: content/posts/<lang>/*.md -> public/.
 *
 * Deliberately a script and not a framework. There is no runtime in production:
 * the output is plain files a web server hands over, so the blog cannot be down
 * for an application reason and has no attack surface of its own.
 *
 * The URL scheme mirrors showmetherex.com — French at the root, /en and /es below
 * — so a reader moving between the two sites keeps their bearings.
 *
 * Where the line now sits: the day we need pagination, tags and search on top of
 * this, we stop extending it and move to an off-the-shelf generator.
 *
 *   php bin/build.php            build into public/
 *   php bin/build.php --drafts   include drafts and posts dated in the future
 */

require __DIR__.'/../vendor/autoload.php';

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;
use League\CommonMark\Extension\FrontMatter\Output\RenderedContentWithFrontMatter;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\SmartPunct\SmartPunctExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use Twig\Environment as Twig;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;

const ROOT = __DIR__.'/..';

// The sharing cards: GD and two font files, no browser and no ImageMagick.
require __DIR__.'/cards.php';
const OUT = ROOT.'/public';

/** French sits at the root; the others take a prefix, exactly like showmetherex.com. */
const LOCALES = ['fr', 'en', 'es'];
const DEFAULT_LOCALE = 'fr';

$site = [
    'name' => 'BlackMesa Labs',
    'url' => rtrim(getenv('SITE_URL') ?: 'http://localhost:8000', '/'),
    // Where a reader answers. No comment form: that would need a runtime, a
    // database, moderation and the storage of other people's names — every one
    // of which this site exists without. An address costs a line, and it
    // filters on its own: whoever takes the trouble to write has something to
    // say.
    //
    // Empty until the mailbox exists. iCloud has no catch-all on a custom
    // domain: every address is created by hand, and verification can take a
    // day. Publishing one before then would bounce the first reader who wrote,
    // which is worse than publishing none — so the line below is the switch,
    // and the block disappears from every page while it is empty.
    'reply' => '',
    // Every piece is signed: a name a reader can hold to what is written, and
    // the places where the work behind it can be checked.
    'author' => [
        'name' => 'Jérôme Nadaud',
        'links' => [
            ['label' => 'GitHub', 'url' => 'https://github.com/jnadaud'],
            ['label' => 'BlackMesa', 'url' => 'https://github.com/mesa-black'],
            ['label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/in/jeromenadaud'],
        ],
    ],
];

/** Everything the templates say in their own voice, per language. */
$strings = [
    'fr' => [
        'tagline' => "Notes d'ingénierie : ce qu'on a construit, ce qu'on a cassé, ce qu'on en a tiré.",
        'feed' => 'Flux', 'nav_audit' => 'Audit', 'nav_services' => 'Services', 'card_kicker' => 'Notes d’ingénierie', 'reply' => 'Une remarque, une correction, un désaccord ?', 'minutes' => 'min', 'reading' => 'min de lecture',
        'draft' => 'brouillon', 'elsewhere' => 'sur Show me the REX',
        'corrections' => 'Corrections',
        'corrections_seal' => "Une correction de texte ne change pas l'empreinte de l'inventaire cryptographique de ce site : elle porte sur les constats que l'analyse trouve, pas sur la prose d'un article. Si une correction la déplaçait un jour, ce serait dit ici.",
        'back' => 'Tous les articles', 'toc' => 'Sommaire', 'language' => 'Langue',
        'crossover_pointer' => 'Publié sur Show me the REX',
        'crossover_also' => 'Aussi publié comme REX',
        'crossover_read' => 'Lire le retour d’expérience complet',
        'crossover_see' => 'Voir la fiche REX',
        'crossover_note' => 'Show me the REX est la plateforme de retours d’expérience Tech, data et IA que nous éditons.',
        'footer_agency' => 'BlackMesa — conseil et ingénierie logicielle.',
        'footer_smtr' => 'Nos retours d’expérience clients sont publiés sur',
        'footer_stellar' => 'Les clés publiques, illisibles en base64, dessinées en constellations :', 'footer_stellar_link' => 'Stellar',
        'footer_capsule' => 'Un mot de passe à transmettre, chiffré dans le navigateur, lisible une seule fois puis effacé :',
        'footer_observatoire' => 'Chaque mois, ce que les grandes organisations françaises exposent au déchiffrement quantique :', 'footer_observatoire_link' => 'l’Observatoire post-quantique', 'signature_observatoire' => 'Observatoire',
        'footer_audit' => 'Inventaire cryptographique de ce site, signé',
        'footer_audit_hint' => 'vérifiable sans nous',
        'footer_etat' => 'Disponibilité de ce site sur 90 jours, mesurée de l\'extérieur toutes les cinq minutes et inscrite au', 'footer_etat_link' => 'registre', 'footer_etat_alt' => 'la bande des 90 derniers jours',
        'footer_legal' => 'Mentions légales et confidentialité', 'updated' => 'Mis à jour le',
    ],
    'en' => [
        'tagline' => 'Engineering notes: what we built, what we broke, what we took away.',
        'feed' => 'Feed', 'nav_audit' => 'Audit', 'nav_services' => 'Services', 'card_kicker' => 'Engineering notes', 'reply' => 'A remark, a correction, a disagreement?', 'minutes' => 'min', 'reading' => 'min read',
        'draft' => 'draft', 'elsewhere' => 'on Show me the REX',
        'corrections' => 'Corrections',
        'corrections_seal' => "A correction to the text does not move the digest of this site's cryptographic inventory: that digest covers the findings the analysis makes, not the prose of an article. If a correction ever moved it, it would be said here.",
        'back' => 'All posts', 'toc' => 'Contents', 'language' => 'Language',
        'crossover_pointer' => 'Published on Show me the REX',
        'crossover_also' => 'Also published as a case study',
        'crossover_read' => 'Read the full case study',
        'crossover_see' => 'See the case study',
        'crossover_note' => 'Show me the REX is the Tech, data and AI case-study platform we run.',
        'footer_agency' => 'BlackMesa — software consulting and engineering.',
        'footer_smtr' => 'Our client case studies are published on',
        'footer_stellar' => 'Public keys, unreadable in base64, drawn as constellations:', 'footer_stellar_link' => 'Stellar',
        'footer_capsule' => 'A password to pass on, encrypted in the browser, readable once and then erased:',
        'footer_observatoire' => 'Every month, what large French organisations leave open to quantum decryption:', 'footer_observatoire_link' => 'the post-quantum Observatory (in French)', 'signature_observatoire' => 'Observatory',
        'footer_audit' => 'This site’s cryptographic inventory, signed',
        'footer_audit_hint' => 'verifiable without us',
        'footer_etat' => 'This site\'s availability over 90 days, measured from outside every five minutes and written in the', 'footer_etat_link' => 'ledger', 'footer_etat_alt' => 'the strip of the last 90 days',
        'footer_legal' => 'Legal notice and privacy', 'updated' => 'Last updated',
    ],
    'es' => [
        'tagline' => 'Notas de ingeniería: lo que construimos, lo que rompimos, lo que aprendimos.',
        'feed' => 'Feed', 'nav_audit' => 'Auditoría', 'nav_services' => 'Servicios', 'card_kicker' => 'Notas de ingeniería', 'reply' => '¿Una observación, una corrección, un desacuerdo?', 'minutes' => 'min', 'reading' => 'min de lectura',
        'draft' => 'borrador', 'elsewhere' => 'en Show me the REX',
        'corrections' => 'Correcciones',
        'corrections_seal' => "Una corrección del texto no cambia la huella del inventario criptográfico de este sitio: esa huella cubre los hallazgos que encuentra el análisis, no la prosa de un artículo. Si alguna corrección la moviera algún día, se diría aquí.",
        'back' => 'Todos los artículos', 'toc' => 'Índice', 'language' => 'Idioma',
        'crossover_pointer' => 'Publicado en Show me the REX',
        'crossover_also' => 'También publicado como caso',
        'crossover_read' => 'Leer el caso completo',
        'crossover_see' => 'Ver el caso',
        'crossover_note' => 'Show me the REX es la plataforma de casos de Tech, datos e IA que editamos.',
        'footer_agency' => 'BlackMesa — consultoría e ingeniería de software.',
        'footer_smtr' => 'Nuestros casos de clientes se publican en',
        'footer_stellar' => 'Las claves públicas, ilegibles en base64, dibujadas como constelaciones:', 'footer_stellar_link' => 'Stellar',
        'footer_capsule' => 'Una contraseña que transmitir, cifrada en el navegador, legible una sola vez y luego borrada:',
        'footer_observatoire' => 'Cada mes, lo que las grandes organizaciones francesas dejan expuesto al descifrado cuántico:', 'footer_observatoire_link' => 'el Observatorio poscuántico (en francés)', 'signature_observatoire' => 'Observatorio',
        'footer_audit' => 'Inventario criptográfico de este sitio, firmado',
        'footer_audit_hint' => 'verificable sin nosotros',
        'footer_etat' => 'Disponibilidad de este sitio en los últimos 90 días, medida desde fuera cada cinco minutos y anotada en el', 'footer_etat_link' => 'registro', 'footer_etat_alt' => 'la franja de los últimos 90 días',
        'footer_legal' => 'Aviso legal y privacidad', 'updated' => 'Actualizado el',
    ],
];

$months = [
    'fr' => [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
    'en' => [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    'es' => [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'],
];

$withDrafts = \in_array('--drafts', $argv, true);

// --as-of=YYYY-MM-DD builds the site as it will be on that day. That is what
// lets future publications be prepared from the workstation and checked before
// they come out: the server builds nothing, it switches a link.
$asOf = 'today';
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--as-of=')) {
        $asOf = substr($arg, 8);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $asOf) !== 1) {
            $fail("--as-of attend une date AAAA-MM-JJ, reçu \"$asOf\"");
        }
    }
}
// Fixed once and for all: a build that straddles midnight must not publish half
// the translations of a scheduled piece.
$now = new DateTimeImmutable($asOf.' 23:59:59');

// --release-dates builds nothing: it lists the publication dates still ahead,
// one per line. The deployment uses it to know how many dated versions it has
// to prepare.
if (\in_array('--release-dates', $argv, true)) {
    $dates = [];
    foreach (glob(ROOT.'/content/posts/*/*.md') ?: [] as $file) {
        $head = (string) file_get_contents($file, false, null, 0, 2048);
        if (preg_match('/^draft:\s*true\s*$/m', $head) === 1) {
            continue;
        }
        if (preg_match('/^date:\s*(\d{4}-\d{2}-\d{2})/m', $head, $m) === 1 && $m[1] > date('Y-m-d')) {
            $dates[$m[1]] = true;
        }
    }
    $dates = array_keys($dates);
    sort($dates);
    echo implode("\n", $dates), $dates === [] ? '' : "\n";
    exit(0);
}

$fail = static function (string $message): void {
    fwrite(\STDERR, "✗ $message\n");
    exit(1);
};

// ---------------------------------------------------------------- markdown
$env = new Environment([
    'html_input' => 'allow',
    'allow_unsafe_links' => false,
    // An id on each heading and nothing else: no pilcrow next to the titles.
    // The ids are what the contents in the margin point to.
    'heading_permalink' => ['insert' => 'none', 'apply_id_to_heading' => true, 'id_prefix' => '', 'fragment_prefix' => ''],
]);
$env->addExtension(new CommonMarkCoreExtension());
$env->addExtension(new FrontMatterExtension());
$env->addExtension(new SmartPunctExtension());
// Tables. The stylesheet has styled `.prose table` since it was written, and
// nothing could produce one: a markdown table rendered as a paragraph full of
// pipes. Part of league/commonmark already installed, so no new dependency.
$env->addExtension(new TableExtension());
$env->addExtension(new HeadingPermalinkExtension());
$markdown = new MarkdownConverter($env);


/**
 * Links the FIRST mention of "Show me the REX" in a piece to the platform, in
 * the reader's language. Not every one: ten identical links on a page reads
 * badly, and search engines see stuffing.
 *
 * The HTML is walked with tags and text kept apart, so a link is never written
 * inside a link or inside a code block.
 */
function linkBrandOnce(string $html, string $locale): string
{
    $url = 'https://showmetherex.com'.($locale === DEFAULT_LOCALE ? '/' : "/$locale/");
    $parts = preg_split('/(<[^>]+>)/', $html, -1, \PREG_SPLIT_DELIM_CAPTURE) ?: [];
    $inside = 0;
    $done = false;

    foreach ($parts as $i => $part) {
        if ($part === '') {
            continue;
        }

        if ($part[0] === '<') {
            if (preg_match('#^<(a|code|pre)[\s>]#i', $part) === 1) {
                ++$inside;
            } elseif (preg_match('#^</(a|code|pre)>#i', $part) === 1) {
                $inside = max(0, $inside - 1);
            }

            continue;
        }

        if ($done || $inside > 0) {
            continue;
        }

        $parts[$i] = preg_replace_callback(
            '/Show me the REX/i',
            static function (array $m) use ($url, &$done): string {
                $done = true;

                return sprintf('<a href="%s" target="_blank" rel="noopener">%s</a>', $url, $m[0]);
            },
            $part,
            1,
        );
    }

    return implode('', $parts);
}

/**
 * Opens anything that leaves this site in a new tab.
 *
 * Reading a piece and following a link out of it are two different intents, and
 * a reader who wanted the second rarely wanted to lose the first. Navigation
 * inside the blog is untouched: moving from the home page to a piece, or back,
 * is the same intent continuing, and a new tab per article would be a mess of
 * tabs within a minute.
 *
 * `rel="noopener"` because the opened page must not reach back into this one.
 * Not `noreferrer`: the platform these links mostly point at deserves to see
 * where its readers came from, and stripping that would hide our own traffic
 * from ourselves.
 */
function externalLinksInNewTab(string $html, string $site): string
{
    $host = parse_url($site, \PHP_URL_HOST) ?: '';

    return (string) preg_replace_callback(
        '#<a\s([^>]*?)href="(https?://[^"]+)"([^>]*)>#i',
        static function (array $m) use ($host): string {
            // Already carrying a target, or pointing back at this site: leave it.
            if (stripos($m[1].$m[3], 'target=') !== false
                || parse_url($m[2], \PHP_URL_HOST) === $host) {
                return $m[0];
            }

            return sprintf('<a %shref="%s"%s target="_blank" rel="noopener">', $m[1], $m[2], $m[3]);
        },
        $html,
    );
}

/**
 * One line of markdown, without the paragraph around it: a correction note has
 * to be able to link to what it corrects with.
 */
$inline = static fn (string $md): string => externalLinksInNewTab(
    (string) preg_replace('#^<p>(.*)</p>\s*$#s', '$1', (string) $markdown->convert($md)),
    $site['url'],
);

// ---------------------------------------------------------------- read posts
$byLocale = array_fill_keys(LOCALES, []);

foreach (LOCALES as $locale) {
    foreach (glob(ROOT."/content/posts/$locale/*.md") ?: [] as $file) {
        $rendered = $markdown->convert(file_get_contents($file));
        $meta = $rendered instanceof RenderedContentWithFrontMatter ? $rendered->getFrontMatter() : [];
        $name = basename($file);

        foreach (['title', 'date', 'key'] as $required) {
            if (empty($meta[$required])) {
                $fail("$locale/$name: missing \"$required\" in the front matter");
            }
        }

        $draft = (bool) ($meta['draft'] ?? false);
        if ($draft && !$withDrafts) {
            continue;
        }

        $date = \is_int($meta['date'])
            ? (new DateTimeImmutable())->setTimestamp($meta['date'])
            : new DateTimeImmutable((string) $meta['date']);

        // The date is a publication date: a piece dated in the future waits for
        // its day. That is what allows writing ahead without keeping a "ready
        // but not published" state anywhere but in the file itself. It comes out
        // on the first build run on or after that date.
        if ($date > $now && !$withDrafts) {
            continue;
        }

        $rexUrl = (string) ($meta['rex'] ?? '');
        $pointer = (bool) ($meta['pointer'] ?? false);
        if ($pointer && $rexUrl === '') {
            $fail("$locale/$name: a pointer post needs a \"rex\" URL");
        }

        // A table is the one block that can outgrow a phone screen: give each its
        // own scroll container rather than letting the whole page slide sideways.
        $html = str_replace(['<table>', '</table>'], ['<div class="scroll"><table>', '</table></div>'], (string) $rendered);
        $html = linkBrandOnce($html, $locale);
        $html = externalLinksInNewTab($html, $site['url']);

        // Contents, from the sections as rendered. Under three sections a piece
        // is read in one go and a list of two links is noise: none at all.
        preg_match_all('#<h2 id="([^"]+)">(.*?)</h2>#s', $html, $sections, \PREG_SET_ORDER);
        $toc = \count($sections) < 3 ? [] : array_map(
            static fn (array $h): array => [
                'id' => $h[1],
                'title' => html_entity_decode(strip_tags($h[2]), \ENT_QUOTES | \ENT_HTML5, 'UTF-8'),
            ],
            $sections,
        );

        $slug = (string) ($meta['slug'] ?? preg_replace('/^\d{4}-\d{2}-\d{2}-/', '', basename($file, '.md')));

        $byLocale[$locale][] = [
            'key' => (string) $meta['key'],
            'slug' => $slug,
            'url' => ($locale === DEFAULT_LOCALE ? '' : "/$locale")."/$slug/",
            'title' => (string) $meta['title'],
            'standfirst' => (string) ($meta['standfirst'] ?? ''),
            // Dated corrections, rendered at the foot of the piece. A mechanism
            // rather than a habit: a convention held by prose is a convention
            // that gets a different shape every time and is skipped once in
            // three. Each entry is a date and what changed — and the footer says
            // in every language why the site's signed inventory did not move,
            // which is the question a reader of this blog actually asks.
            'corrections' => array_values(array_map(
                // The YAML parser hands back a timestamp for a bare date, the
                // same way it does for the piece's own `date` — handled there,
                // and it has to be handled here too.
                static fn (array $c): array => [
                    'date' => \is_int($c['date'] ?? null)
                        ? (new DateTimeImmutable())->setTimestamp($c['date'])
                        : new DateTimeImmutable((string) ($c['date'] ?? 'now')),
                    'note' => $inline((string) ($c['note'] ?? '')),
                ],
                // Loud rather than filtered. A correction silently dropped for
                // a missing field is the exact failure this block exists to
                // prevent: a reader left with the uncorrected version while the
                // author believes it was published.
                array_map(
                    static function ($c) use ($fail, $locale, $name) {
                        if (!\is_array($c) || ($c['note'] ?? '') === '' || ($c['date'] ?? '') === '') {
                            $fail("$locale/$name: a correction needs both a \"date\" and a \"note\"");
                        }

                        return $c;
                    },
                    (array) ($meta['corrections'] ?? []),
                ),
            )),
            'date' => $date,
            'draft' => $draft,
            'rex' => $rexUrl,
            'pointer' => $pointer,
            'canonical' => $pointer ? $rexUrl : '',
            'html' => $html,
            'toc' => $toc,
            // Reading time from the rendered text: the markdown still carries
            // syntax the reader never sees.
            //
            // Counted as Unicode letters, not with str_word_count(): that one
            // works on bytes and asks the C library which bytes are letters, so
            // "déjà" was one word on a machine and two on another, and the same
            // post read 16 minutes when built on the workstation and 15 in the
            // container. A word is a run of letters (with their combining marks),
            // joined by apostrophes or hyphens. Entities are decoded first, or
            // "&amp;" would count as the word "amp".
            'words' => $words = preg_match_all(
                "/\\p{L}[\\p{L}\\p{Mn}'’-]*/u",
                html_entity_decode(strip_tags($html), \ENT_QUOTES | \ENT_HTML5, 'UTF-8'),
            ),
            'minutes' => max(1, (int) round($words / 200)),
        ];
    }

    usort($byLocale[$locale], static fn (array $a, array $b): int => $b['date'] <=> $a['date']);
}

if ($byLocale[DEFAULT_LOCALE] === []) {
    $fail('no post to build (use --drafts to include drafts)');
}

// ---------------------------------------------------------------- read pages
// content/pages/<lang>/*.md: what is not a piece. No date of publication, no
// card, no place on the home page or in the feed; reached from the footer. The
// legal notice (key "legal"), which has to exist in every language the footer
// is printed in, and the house's own page (key "services"), reached from beside
// the name. A page may name its template: the services page is laid out from
// the data in its front matter rather than from prose.
$standalone = array_fill_keys(LOCALES, []);
$pageUrls = [];
foreach (LOCALES as $locale) {
    foreach (glob(ROOT."/content/pages/$locale/*.md") ?: [] as $file) {
        $rendered = $markdown->convert(file_get_contents($file));
        $meta = $rendered instanceof RenderedContentWithFrontMatter ? $rendered->getFrontMatter() : [];
        $name = basename($file);

        foreach (['title', 'key', 'updated'] as $required) {
            if (empty($meta[$required])) {
                $fail("pages/$locale/$name: missing \"$required\" in the front matter");
            }
        }

        $slug = (string) ($meta['slug'] ?? basename($file, '.md'));
        $url = ($locale === DEFAULT_LOCALE ? '' : "/$locale")."/$slug/";
        $html = str_replace(['<table>', '</table>'], ['<div class="scroll"><table>', '</table></div>'], (string) $rendered);

        $standalone[$locale][] = [
            'key' => (string) $meta['key'],
            'url' => $url,
            'title' => (string) $meta['title'],
            'standfirst' => (string) ($meta['standfirst'] ?? ''),
            'updated' => \is_int($meta['updated'])
                ? (new DateTimeImmutable())->setTimestamp($meta['updated'])
                : new DateTimeImmutable((string) $meta['updated']),
            'html' => externalLinksInNewTab($html, $site['url']),
            'template' => (string) ($meta['template'] ?? 'page'),
            'data' => $meta,
        ];
        $pageUrls[(string) $meta['key']][$locale] = $url;
    }
}

// Which languages a given piece exists in, so a page can offer the others and
// declare its hreflang alternates.
$translations = [];
foreach ($byLocale as $locale => $posts) {
    foreach ($posts as $post) {
        $translations[$post['key']][$locale] = $post['url'];
    }
}

// ---------------------------------------------------------------- render
$twig = new Twig(new FilesystemLoader(ROOT.'/templates'), [
    'autoescape' => 'html',
    'strict_variables' => true,
]);
// The stylesheet is cached for an hour under its URL: a URL that follows its
// content is what makes a change show up on the next page load, not an hour later.
$twig->addGlobal('style_url', '/style.css?v='.substr(hash_file('sha256', ROOT.'/assets/style.css'), 0, 10));
$twig->addFilter(new TwigFilter('long_date', static function (DateTimeImmutable $d, string $locale) use ($months): string {
    $day = $d->format('j');
    $month = $months[$locale][(int) $d->format('n')];
    $year = $d->format('Y');

    return match ($locale) {
        'en' => "$month $day, $year",
        'es' => "$day de $month de $year",
        default => "$day $month $year",
    };
}));

$write = static function (string $path, string $html): void {
    $full = OUT.'/'.ltrim($path, '/');
    @mkdir(\dirname($full), 0o755, true);
    file_put_contents($full, $html);
    // str_pad does not truncate, so a long slug glued the size onto the path and
    // the column stopped being a column. One space is kept whatever the length.
    $size = number_format(\strlen($html) / 1024, 1).' KB';
    echo '  ', str_pad(mb_strimwidth($path, 0, 48, '…'), 49), str_pad($size, 9, ' ', \STR_PAD_LEFT), "\n";
};

// A fresh public/ every time: no stale page survives a renamed slug.
if (is_dir(OUT)) {
    foreach (new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(OUT, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    ) as $item) {
        $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    }
}
@mkdir(OUT, 0o755, true);

/** Every page of every language, for one sitemap covering the whole site. */
$pages = [];
$homes = [];
foreach (LOCALES as $locale) {
    if ($byLocale[$locale] !== []) {
        $homes[$locale] = $locale === DEFAULT_LOCALE ? '/' : "/$locale/";
    }
}

foreach (LOCALES as $locale) {
    $posts = $byLocale[$locale];
    if ($posts === []) {
        continue;
    }

    $prefix = $locale === DEFAULT_LOCALE ? '' : "/$locale";
    $context = [
        'site' => $site,
        'locale' => $locale,
        'locales' => LOCALES,
        't' => $strings[$locale],
        'home' => $prefix.'/',
        'feed_url' => $prefix.'/feed.xml',
        // The platform is trilingual too: send the reader to their own language
        // rather than landing them in French.
        'audit_published' => is_file(ROOT.'/assets/audit/report.html'),
        'audit_url' => '/audit'.($locale === DEFAULT_LOCALE ? '' : "/$locale").'/report.html',
        'smtr_url' => 'https://showmetherex.com'.($locale === DEFAULT_LOCALE ? '/' : "/$locale/"),
        'translations' => $translations,
        'legal_url' => $pageUrls['legal'][$locale] ?? null,
        'services_url' => $pageUrls['services'][$locale] ?? null,
    ];

    echo "Building $locale (", \count($posts), " post(s))\n";

    // The home page had no card, so every link to the site itself — the one
    // people actually paste — unfurled as an empty rectangle while every article
    // had an image. It carries the tagline rather than a title, because that is
    // what the page is: there is no single article to name.
    $homeCard = '/cards/'.$locale.'/index.png';
    @mkdir(\dirname(OUT.$homeCard), 0o755, true);
    // The host as the kicker and nothing in the foot: the card already carries
    // the house name in its bottom corner, and the first version put it there
    // twice — read on the rendered image, which is the only place that kind of
    // mistake is visible.
    draw([
        'title' => $strings[$locale]['tagline'],
        'kicker' => parse_url($site['url'], \PHP_URL_HOST) ?: $site['name'],
        'footer' => '',
        'out' => OUT.$homeCard,
    ]);

    $write(ltrim($prefix.'/index.html', '/'), $twig->render('index.html.twig', $context + [
        'posts' => $posts,
        'page_url' => $prefix.'/',
        'og_image' => $homeCard,
        // Already computed for the sitemap, and never rendered in the page: the
        // three home pages declared no alternates, so nothing told a search
        // engine they were the same page in three languages. Every article said
        // so; the page they all link back to did not.
        'homes' => $homes,
    ]));
    $pages[] = ['url' => $prefix.'/', 'lastmod' => $posts[0]['date']->format('Y-m-d'), 'alternates' => $homes];

    foreach ($posts as $post) {
        // The sharing card, drawn here rather than hand-made: one per piece and
        // per language, carrying that piece's title. A single house card would
        // say the same thing about every article, and no card at all is an
        // empty thumbnail on every platform that unfurls a link.
        $card = '/cards/'.$locale.'/'.basename(rtrim($post['url'], '/')).'.png';
        @mkdir(\dirname(OUT.$card), 0o755, true);
        draw([
            'title' => $post['title'],
            'kicker' => $strings[$locale]['card_kicker'],
            'footer' => $twig->getFilter('long_date')->getCallable()($post['date'], $locale)
                .' · '.$post['minutes'].' '.$strings[$locale]['reading'],
            'out' => OUT.$card,
        ]);

        $write(ltrim($post['url'], '/').'index.html', $twig->render('post.html.twig', $context + ['post' => $post, 'page_url' => $post['url'], 'og_image' => $card]));
        $pages[] = ['url' => $post['url'], 'lastmod' => $post['date']->format('Y-m-d'), 'alternates' => $translations[$post['key']]];
    }

    foreach ($standalone[$locale] as $page) {
        $extra = [];
        if ($page['template'] !== 'page') {
            // A page shared on its own, so it gets its card like a piece does.
            $card = '/cards/'.$locale.'/'.basename(rtrim($page['url'], '/')).'.png';
            @mkdir(\dirname(OUT.$card), 0o755, true);
            draw(['title' => (string) ($page['data']['card'] ?? $page['title']), 'kicker' => 'BlackMesa', 'footer' => '', 'out' => OUT.$card]);
            $extra['og_image'] = $card;
        }
        $write(ltrim($page['url'], '/').'index.html', $twig->render($page['template'].'.html.twig', $context + $extra + [
            'page' => $page, 'page_url' => $page['url'], 'siblings' => $pageUrls[$page['key']],
        ]));
        $pages[] = ['url' => $page['url'], 'lastmod' => $page['updated']->format('Y-m-d'), 'alternates' => $pageUrls[$page['key']]];
    }

    $write(ltrim($prefix.'/feed.xml', '/'), $twig->render('feed.xml.twig', $context + ['posts' => \array_slice($posts, 0, 20)]));
}

// Crawlers: one sitemap for the whole site, and a robots.txt that says so.
$write('sitemap.xml', $twig->render('sitemap.xml.twig', ['site' => $site, 'pages' => $pages]));
$write('robots.txt', implode("\n", [
    'User-agent: *',
    'Allow: /',
    '',
    '# Answer engines are welcome: being quoted is the point of writing this.',
    '# Flip these to Disallow to opt out.',
    'User-agent: GPTBot',
    'Allow: /',
    'User-agent: ClaudeBot',
    'Allow: /',
    'User-agent: PerplexityBot',
    'Allow: /',
    '',
    'Sitemap: '.$site['url'].'/sitemap.xml',
    '',
]));
// Where to report a vulnerability (RFC 9116), as the Observatory already does.
// Expires is a promise to read this file again: same date as the Observatory's,
// so both are renewed together.
$write('.well-known/security.txt', implode("\n", [
    'Contact: https://github.com/mesa-black/labs/security/advisories/new',
    'Expires: 2027-10-20T00:00:00.000Z',
    'Preferred-Languages: fr, en, es',
    'Canonical: '.$site['url'].'/.well-known/security.txt',
    // Also as on the Observatory: what to expect once a report is sent.
    'Policy: https://github.com/mesa-black/labs/security/policy',
    '',
]));
// The site's declaration to Sablier (sablier.json): what it holds, with which
// cryptography, and how long each part must stay confidential, with its
// signature by the repository's key. Copied byte for byte, where a program
// looking for what the site declares would look; `sablier verify
// sablier.json.sig --declare=sablier.json` checks the pair.
// And the same decisions in the format of draft-nadaud-crypto-declaration
// (`make declaration`): what the site says about itself, bound to the domain by
// the TXT record at _crypto-declaration.mesa.black.
foreach (['sablier.json', 'sablier.json.sig', 'crypto-declaration.json', 'crypto-declaration.json.sig'] as $file) {
    $write('.well-known/'.$file, (string) file_get_contents(ROOT.'/'.$file));
}
// MTA-STS (RFC 8461): senders must reach our mail exchangers over TLS, with a
// valid certificate. Served on mta-sts.mesa.black only (container/Caddyfile),
// and the TXT record _mta-sts.mesa.black announces it: change its id whenever
// this changes. Lines end in CRLF, as the RFC's grammar writes them. Testing
// first, with a day's max_age: failures are reported (TLS-RPT), nothing is
// refused yet.
$write('.well-known/mta-sts.txt', implode("\r\n", [
    'version: STSv1',
    'mode: testing',
    'mx: mx01.mail.icloud.com',
    'mx: mx02.mail.icloud.com',
    'max_age: 86400',
    '',
]));
$write('404.html', $twig->render('404.html.twig', [
    'site' => $site, 'locale' => DEFAULT_LOCALE, 'locales' => LOCALES,
    't' => $strings[DEFAULT_LOCALE], 'home' => '/', 'feed_url' => '/feed.xml',
    'audit_published' => is_file(ROOT.'/assets/audit/report.html'),
    'audit_url' => '/audit/report.html',
    'smtr_url' => 'https://showmetherex.com/',
    'translations' => $translations, 'page_url' => '/404.html',
    'legal_url' => $pageUrls['legal'][DEFAULT_LOCALE] ?? null,
    'services_url' => $pageUrls['services'][DEFAULT_LOCALE] ?? null,
]));

copy(ROOT.'/assets/style.css', OUT.'/style.css');
// The contour map behind every page, drawn by bin/topo.py.
copy(ROOT.'/assets/topo.svg', OUT.'/topo.svg');
echo '  ', str_pad('style.css', 48), number_format(filesize(OUT.'/style.css') / 1024, 1), " KB\n";

// The web fonts, served from the site itself. Only the WOFF2: the TTF next to
// them are for the sharing cards (bin/cards.php), drawn here and never sent.
@mkdir(OUT.'/fonts', 0o755, true);
$fontBytes = 0;
foreach (glob(ROOT.'/assets/fonts/*.woff2') ?: [] as $font) {
    copy($font, OUT.'/fonts/'.basename($font));
    $fontBytes += filesize($font);
}
echo '  ', str_pad('fonts/ (woff2)', 48), number_format($fontBytes / 1024, 1), " KB\n";

// The site's cryptographic inventory, produced by `make audit` and copied as
// is. These are self-contained signed documents: rebuilding them here would take
// them outside the scope of the signature, which covers findings and not a
// layout.
if (is_dir(ROOT.'/assets/audit')) {
    // One subdirectory per language beyond the default, so the copy walks.
    $walk = static function (string $from, string $to) use (&$walk): void {
        @mkdir($to, 0o755, true);
        foreach (glob($from.'/*') ?: [] as $artefact) {
            $target = $to.'/'.basename($artefact);
            if (is_dir($artefact)) {
                $walk($artefact, $target);

                continue;
            }
            copy($artefact, $target);
            echo '  ', str_pad(ltrim(str_replace(OUT, '', $target), '/'), 48),
                number_format(filesize($artefact) / 1024, 1), " KB\n";
        }
    };
    $walk(ROOT.'/assets/audit', OUT.'/audit');
}

echo "\n✓ public/ is ready", $withDrafts ? ' (drafts included — do not deploy)' : '', "\n";
