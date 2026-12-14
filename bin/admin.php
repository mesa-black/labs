<?php

declare(strict_types=1);

/*
 * The workstation's admin: the pieces, their state, and the LinkedIn post that
 * goes with each. A router for PHP's built-in server, started by `make admin`:
 * /_admin/ is answered here, every other path falls through to public/, the
 * site built with its drafts.
 *
 * It never ships. The site declares — in sablier.json, signed, in its legal
 * notice and in a published piece — no accounts, no forms, no database. An
 * admin on mesa.black would make all three false; one on localhost changes
 * nothing anybody else can reach. The Dockerfile builds the site with
 * bin/build.php and copies public/ only, so this file never reaches the image.
 *
 * The post texts are files, content/linkedin/<key>.<locale>.txt: versioned like
 * the pieces, reviewed in a diff, and nothing to keep in a browser. Nothing is
 * sent to LinkedIn: the text is copied and pasted by hand, so no LinkedIn token
 * ever sits on a machine.
 *
 * A post with no piece behind it (a release, a repository) is one file per
 * language in content/linkedin/free/<key>.<locale>.txt, its title, date and
 * link in a front matter above the text.
 */

use Symfony\Component\Yaml\Yaml;

const ROOT = __DIR__.'/..';
const DEFAULT_LOCALE = 'fr';
const SITE = 'https://mesa.black';
const LIMIT = 3000;
// LinkedIn folds a post after three lines, behind "… voir plus". In characters
// that is about 210 on a computer and fewer on a phone: an approximation,
// shown as one.
const FOLD = 210;
const FREE = ROOT.'/content/linkedin/free';

require ROOT.'/vendor/autoload.php';

// -------------------------------------------------------------------- assets
const CSS = <<<'CSS'
@font-face { font-family: "Archivo"; src: url("/fonts/archivo-latin-400-normal.woff2") format("woff2"); font-weight: 400; }
@font-face { font-family: "Archivo"; src: url("/fonts/archivo-latin-600-normal.woff2") format("woff2"); font-weight: 600; }
@font-face { font-family: "Instrument Serif"; src: url("/fonts/instrument-serif-latin-400-normal.woff2") format("woff2"); }
@font-face { font-family: "IBM Plex Mono"; src: url("/fonts/ibm-plex-mono-latin-400-normal.woff2") format("woff2"); }
:root { --paper: #faf7f1; --surface: #f5f1e9; --ink: #14181a; --muted: #6b6558; --accent: #b24c00; --warn: #9c5510; --rule: #e2ddd1; --chip: #efe9dd; color-scheme: light dark; }
@media (prefers-color-scheme: dark) { :root { --paper: #15130e; --surface: #1d1a14; --ink: #ece7dc; --muted: #9d9687; --accent: #f08a3c; --warn: #e0a050; --rule: #2e2a22; --chip: #26221a; } }
* { box-sizing: border-box; }
body { margin: 0; background: var(--paper); color: var(--ink); font: 16px/1.55 "Archivo", "Helvetica Neue", Arial, sans-serif; }
header { display: flex; justify-content: space-between; align-items: baseline; gap: 1rem; flex-wrap: wrap; padding: 1rem; border-bottom: 1px solid var(--rule); }
header a { color: var(--muted); text-decoration: none; font-size: 14px; }
header .home { color: var(--ink); font-weight: 600; font-size: 16px; }
header .home span { color: var(--accent); font-weight: 400; font-size: 12px; letter-spacing: .08em; text-transform: uppercase; margin-left: .5rem; }
main { max-width: 72rem; margin: 0 auto; padding: 1.5rem 1rem 4rem; }
h1 { font: 400 2.2rem/1.1 "Instrument Serif", Georgia, serif; margin: .2rem 0 1rem; }
a { color: var(--accent); }
.hint, .crumb, .count { color: var(--muted); font-size: 14px; }
.crumb a { color: var(--muted); }
code { font: 13px "IBM Plex Mono", ui-monospace, monospace; background: var(--chip); padding: .1rem .3rem; border-radius: 3px; overflow-wrap: anywhere; }
.pieces { list-style: none; padding: 0; margin: 0; }
.pieces li { display: grid; grid-template-columns: 13rem 1fr auto; gap: .5rem 1rem; align-items: baseline; padding: .7rem 0; border-bottom: 1px solid var(--rule); }
.state { font-size: 12px; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); }
.scheduled .state, span.scheduled { color: var(--accent); }
.draft .state, span.draft { color: var(--warn); }
.links { display: flex; gap: .3rem .6rem; flex-wrap: wrap; font-size: 14px; }
.links .lang { font: 12px "IBM Plex Mono", monospace; text-transform: uppercase; }
.links .post { color: var(--muted); }
.links .post.has { color: var(--accent); }
.locale { display: inline-flex; gap: .35rem; align-items: baseline; }
.icon { display: inline-block; margin-right: .35rem; color: var(--warn); font-size: 15px; text-transform: none; }
.move { display: flex; gap: .4rem; align-items: center; margin-top: .4rem; }
.move input { font: 13px "IBM Plex Mono", monospace; color: var(--ink); background: var(--surface); border: 1px solid var(--rule); border-radius: 4px; padding: .2rem .35rem; }
.move button { font-size: 12px; padding: .25rem .6rem; }
@media (max-width: 760px) { .pieces li { grid-template-columns: 1fr; } }
.board { display: grid; grid-template-columns: 19rem minmax(0, 1fr); gap: 2.5rem; align-items: start; }
.board > aside { position: sticky; top: 1rem; background: var(--surface); border: 1px solid var(--rule); border-radius: 10px; padding: 1.1rem 1.2rem .6rem; }
.board > aside h2 { margin: 0 0 .2rem; font-size: 1.35rem; }
.board .pieces li { grid-template-columns: 11rem minmax(0, 1fr); }
.board .pieces li .links { grid-column: 2; }
@media (max-width: 1000px) { .board { grid-template-columns: 1fr; } .board > aside { position: static; } }
@media (max-width: 760px) { .board .pieces li { grid-template-columns: 1fr; } .board .pieces li .links { grid-column: auto; } }
.frise { list-style: none; margin: .8rem 0 0; padding: 0; }
.frise > li { position: relative; padding: 0 0 1.1rem 1.4rem; }
.frise > li::before { content: ""; position: absolute; left: 4px; top: .55rem; bottom: -.2rem; width: 2px; background: var(--rule); }
.frise > li:last-child::before { display: none; }
.frise > li::after { content: ""; position: absolute; left: 0; top: .3rem; width: 10px; height: 10px; border-radius: 50%; background: var(--paper); border: 2px solid var(--accent); }
.frise > li.next::after { background: var(--accent); box-shadow: 0 0 0 4px color-mix(in srgb, var(--accent) 22%, transparent); }
.frise > li.undated::after { border-color: var(--warn); border-style: dashed; }
.frise .when { display: flex; justify-content: space-between; gap: .5rem; font: 12px "IBM Plex Mono", monospace; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
.frise .when b { color: var(--ink); font-weight: 400; }
.frise .next .when b { color: var(--accent); }
.frise .item { display: block; margin-top: .3rem; }
.frise .kind { font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
.frise .item a { display: block; color: var(--ink); text-decoration: none; font: 400 1.15rem/1.2 "Instrument Serif", Georgia, serif; }
.frise .item a:hover { color: var(--accent); }
.chips { display: flex; gap: .25rem; margin-top: .25rem; }
.chips span { font: 11px "IBM Plex Mono", monospace; text-transform: uppercase; padding: 0 .35rem; border-radius: 3px; background: var(--chip); color: var(--muted); }
.chips span.ok { color: var(--accent); }
.split { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 34rem); gap: 2rem; align-items: start; }
@media (max-width: 900px) { .split { grid-template-columns: 1fr; } }
label { display: block; font-weight: 600; margin-bottom: .4rem; }
textarea { width: 100%; font: 15px/1.5 "Archivo", sans-serif; color: var(--ink); background: var(--surface); border: 1px solid var(--rule); border-radius: 6px; padding: .8rem; resize: vertical; }
.actions { display: flex; gap: .5rem; flex-wrap: wrap; margin: 1rem 0; }
button { font: 600 14px "Archivo", sans-serif; padding: .55rem 1rem; border-radius: 6px; border: 1px solid var(--rule); background: var(--surface); color: var(--ink); cursor: pointer; }
button[type=submit] { background: var(--accent); border-color: var(--accent); color: #fff; }
.saved { color: var(--accent); font-size: 14px; }
.checks { list-style: none; padding: 0; margin: .5rem 0; font-size: 14px; }
.checks li::before { content: "✓ "; color: var(--accent); }
.checks li.bad { color: var(--warn); }
.checks li.bad::before { content: "✗ "; }
details { font-size: 14px; color: var(--muted); }
.li { background: #fff; color: #191919; border: 1px solid #e0dfdc; border-radius: 8px; padding: 12px 0 8px; font: 14px/1.43 -apple-system, system-ui, "Segoe UI", Roboto, sans-serif; position: sticky; top: 1rem; }
.li-head { display: flex; gap: 8px; align-items: center; padding: 0 16px 8px; }
.li-head b { display: block; font-size: 14px; }
.li-head small { color: #666; font-size: 12px; }
.avatar { width: 48px; height: 48px; border-radius: 50%; background: #14181a; color: #f08a3c; display: grid; place-items: center; font-weight: 600; }
.li-text { padding: 0 16px 8px; white-space: pre-wrap; overflow-wrap: anywhere; }
.li-text .more { color: #666; cursor: pointer; }
.li-text .tag { color: #0a66c2; font-weight: 600; }
.li-card { display: block; text-decoration: none; color: inherit; background: #eef3f8; }
.li-card img { display: block; width: 100%; aspect-ratio: 1200 / 630; object-fit: cover; background: #ddd; }
.li-card span { display: block; padding: 8px 12px; }
.li-card b { display: block; font-size: 14px; font-weight: 600; }
.li-card small { color: #666; font-size: 12px; }
.li-card.bare span { border-top: 1px solid #e0dfdc; }
h2 { font: 400 1.6rem/1.2 "Instrument Serif", Georgia, serif; margin: 2.5rem 0 .5rem; }
.li .hint { padding: 8px 16px 0; margin: 0; font-size: 12px; color: #666; }
CSS;

const JS = <<<'JS'
const text = document.getElementById('text');
const preview = document.getElementById('preview');
const count = document.getElementById('count');
const checks = document.getElementById('checks');
const url = %URL%;
let open = false;
const esc = s => s.replace(/[&<>"]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
const tags = s => esc(s).replace(/(^|\s)(#[\p{L}\p{N}_]+)/gu, '$1<span class="tag">$2</span>');
function fold(s) {
  // Three lines or about %FOLD% characters, whichever comes first.
  let at = %FOLD%, nl = -1;
  for (let i = 0; i < 3; i++) { nl = s.indexOf('\n', nl + 1); if (nl < 0) break; }
  if (nl >= 0 && nl < at) return nl;
  if (s.length <= at) return -1;
  // At a word boundary, as LinkedIn does.
  const space = s.lastIndexOf(' ', at);
  return space > 0 ? space : at;
}
function render() {
  const s = text.value;
  const length = [...s].length;
  count.textContent = length;
  count.parentElement.style.color = length > %LIMIT% ? 'var(--warn)' : '';
  const at = fold(s);
  preview.innerHTML = at < 0 || open ? tags(s) : tags(s.slice(0, at).trimEnd()) + '<span class="more">' + %MORE% + '</span>';
  const more = preview.querySelector('.more');
  if (more) more.onclick = () => { open = true; render(); };
  const paragraphs = s.trim().split(/\n\s*\n/);
  const body = paragraphs.slice(0, -1).join('\n');
  const rules = [
    [s.trim() !== '', 'Un texte'],
    [length <= %LIMIT%, 'Sous la limite de %LIMIT% caractères'],
    [!/(^|\s)#[\p{L}\p{N}_]/u.test(body), 'Les hashtags seulement dans le dernier paragraphe'],
    [!/^\s*(→|->|➡|▶)/m.test(s), 'Pas de liste à flèches'],
    [s.includes(url), 'Le lien dans le texte (sinon, en premier commentaire)'],
  ];
  checks.innerHTML = rules.map(([ok, label]) => `<li class="${ok ? '' : 'bad'}">${label}</li>`).join('');
}
text.addEventListener('input', () => { open = false; render(); });
document.getElementById('copy').onclick = e => navigator.clipboard.writeText(text.value).then(() => { e.target.textContent = 'Copié'; });
document.getElementById('copy-url').onclick = e => navigator.clipboard.writeText(url).then(() => { e.target.textContent = 'Lien copié'; });
render();
JS;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', \PHP_URL_PATH) ?: '/';
if (!str_starts_with($path, '/_admin')) {
    return false;
}

/** @return array<string, array<string, array{key: string, locale: string, slug: string, title: string, standfirst: string, date: string, draft: bool, url: string, link: string, file: string, own_slug: bool, free: bool}>> */
function pieces(): array
{
    $byKey = [];
    foreach (glob(ROOT.'/content/posts/*/*.md') ?: [] as $file) {
        $text = (string) file_get_contents($file);
        if (preg_match('/\A---\n(.*?)\n---\n/s', $text, $m) !== 1) {
            continue;
        }
        $meta = Yaml::parse($m[1]);
        $locale = basename(\dirname($file));
        $date = \is_int($meta['date'] ?? null) ? date('Y-m-d', $meta['date']) : (string) ($meta['date'] ?? '');
        $slug = (string) ($meta['slug'] ?? preg_replace('/^\d{4}-\d{2}-\d{2}-/', '', basename($file, '.md')));
        $key = (string) ($meta['key'] ?? $slug);
        $byKey[$key][$locale] = [
            'key' => $key,
            'locale' => $locale,
            'slug' => $slug,
            'title' => (string) ($meta['title'] ?? $slug),
            'standfirst' => (string) ($meta['standfirst'] ?? ''),
            'date' => $date,
            'draft' => (bool) ($meta['draft'] ?? false),
            'url' => $url = ($locale === DEFAULT_LOCALE ? '' : "/$locale")."/$slug/",
            'link' => SITE.$url,
            'file' => $file,
            'own_slug' => isset($meta['slug']),
            'free' => false,
        ];
    }
    // French first, then the order the site lists its languages in.
    $order = array_flip(['fr', 'en', 'es']);
    foreach ($byKey as &$locales) {
        uksort($locales, static fn (string $a, string $b): int => ($order[$a] ?? 9) <=> ($order[$b] ?? 9));
    }
    unset($locales);
    uasort($byKey, static fn (array $a, array $b): int => strcmp(current($b)['date'], current($a)['date']));

    return $byKey;
}

/** @return array<string, array<string, array{key: string, locale: string, slug: string, title: string, standfirst: string, date: string, draft: bool, url: string, link: string, file: string, own_slug: bool, free: bool}>> */
function freePosts(): array
{
    $byKey = [];
    foreach (glob(FREE.'/*.txt') ?: [] as $file) {
        if (preg_match('/\A([a-z0-9-]+)\.([a-z]{2})\.txt\z/', basename($file), $n) !== 1
            || preg_match('/\A---\n(.*?)\n---\n/s', (string) file_get_contents($file), $m) !== 1) {
            continue;
        }
        $meta = Yaml::parse($m[1]);
        $date = \is_int($meta['date'] ?? null) ? date('Y-m-d', $meta['date']) : (string) ($meta['date'] ?? '');
        $link = (string) ($meta['link'] ?? '');
        $byKey[$n[1]][$n[2]] = [
            'key' => $n[1],
            'locale' => $n[2],
            'slug' => $n[1],
            'title' => (string) ($meta['title'] ?? $n[1]),
            'standfirst' => '',
            'date' => $date,
            'draft' => false,
            'url' => $link,
            'link' => $link,
            'file' => $file,
            'own_slug' => true,
            'free' => true,
        ];
    }
    uasort($byKey, static fn (array $a, array $b): int => strcmp(current($b)['date'], current($a)['date']));

    return $byKey;
}

/** @param array{key: string, locale: string, free: bool, file: string} $p */
function postFile(array $p): string
{
    return $p['free'] ? $p['file'] : ROOT."/content/linkedin/{$p['key']}.{$p['locale']}.txt";
}

/** The text of a post, without the front matter of a free one. */
function postText(array $p): string
{
    $text = is_file(postFile($p)) ? (string) file_get_contents(postFile($p)) : '';

    return $p['free'] ? (string) preg_replace('/\A---\n.*?\n---\n\n?/s', '', $text) : $text;
}

function e(string $s): string
{
    return htmlspecialchars($s, \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
}

/** @param array{date: string, draft: bool, free: bool} $p */
function state(array $p): array
{
    $today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Paris')))->format('Y-m-d');

    return match (true) {
        $p['draft'] => ['draft', 'brouillon'],
        $p['free'] => $p['date'] >= $today ? ['scheduled', 'prévu · '.$p['date'].' 07:00'] : ['live', 'passé · '.$p['date']],
        $p['date'] > $today => ['scheduled', 'programmé · '.$p['date'].' 07:00'],
        default => ['live', 'en ligne · '.$p['date']],
    };
}

function page(string $title, string $body): void
{
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; img-src 'self'; font-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">',
        '<title>', e($title), ' · admin local</title><style>', CSS, '</style></head><body>',
        '<header><a href="/_admin/" class="home">BlackMesa Labs <span>admin local</span></a><a href="/">le site (brouillons compris)</a></header>',
        '<main>', $body, '</main></body></html>';
}

/*
 * A new date for a post, in every language at once, as bin/publish.php does
 * for the draft flag: one language left at the old date is the mistake nobody
 * sees. The date line changes, and the file name's date prefix with it. A file
 * whose URL came from its name gets a slug line first, so that the URL stays
 * what it was.
 *
 * Only a draft or a scheduled post moves. A post already online keeps its date:
 * changing it would rewrite what readers already saw, which is what the dated
 * corrections are for. A scheduled post cannot be moved to today or before: it
 * would go online at the next deployment, not at 07:00.
 */
function moveDate(string $key, string $date): never
{
    $fail = static function (int $code, string $why): never {
        http_response_code($code);
        page('Date refusée', '<h1>Date refusée</h1><p>'.e($why).'</p><p><a href="/_admin/">Les posts</a></p>');
        exit;
    };
    $locales = (pieces() + freePosts())[$key] ?? $fail(404, 'Ce post n’existe pas.');
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $d) !== 1 || !checkdate((int) $d[2], (int) $d[3], (int) $d[1])) {
        $fail(422, 'Une date au format AAAA-MM-JJ.');
    }
    $first = $locales[DEFAULT_LOCALE] ?? current($locales);
    [$class] = state($first);
    $today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Paris')))->format('Y-m-d');
    if ($class === 'live') {
        $fail(409, 'Ce post est déjà en ligne : sa date ne change plus.');
    }
    if ($first['free'] && $date < $today) {
        $fail(422, 'Un post sans article se prévoit aujourd’hui ou plus tard.');
    }
    if (!$first['draft'] && !$first['free'] && $date <= $today) {
        $fail(422, 'Un post programmé doit garder une date future : aujourd’hui ou avant, il sortirait au prochain déploiement, pas à 07:00.');
    }

    foreach ($locales as $p) {
        $lines = file($p['file'], \FILE_IGNORE_NEW_LINES);
        for ($i = 1; $i < \count($lines) && $lines[$i] !== '---'; ++$i) {
            if (str_starts_with($lines[$i], 'date:')) {
                $lines[$i] = 'date: '.$date;
                if (!$p['own_slug']) {
                    array_splice($lines, $i + 1, 0, ['slug: '.$p['slug']]);
                }
                break;
            }
        }
        file_put_contents($p['file'], implode("\n", $lines)."\n");
        if ($p['free']) {
            continue;
        }
        $renamed = \dirname($p['file']).'/'.preg_replace('/^\d{4}-\d{2}-\d{2}-/', $date.'-', basename($p['file']));
        if ($renamed !== $p['file'] && !file_exists($renamed)) {
            rename($p['file'], $renamed);
        }
    }
    header('Location: /_admin/?moved='.rawurlencode($key), true, 303);
    exit;
}

/*
 * What is still to come, in the order it comes: each scheduled piece and each
 * free post on its day, the drafts after them with no day yet. Under each, the
 * languages whose LinkedIn text is written.
 */
function frise(array $all, array $free): string
{
    $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Paris'));
    $days = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
    $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $dated = $undated = [];
    foreach ($all + $free as $key => $locales) {
        $first = $locales[DEFAULT_LOCALE] ?? current($locales);
        [$class] = state($first);
        if ($class === 'draft') {
            $undated[$key] = $locales;
        } elseif ($class === 'scheduled') {
            $dated[$first['date'].' '.($first['free'] ? 1 : 0).' '.$key] = $locales;
        }
    }
    ksort($dated);
    $item = static function (array $locales, string $kind): string {
        $first = $locales[DEFAULT_LOCALE] ?? current($locales);
        $chips = '';
        foreach ($locales as $locale => $p) {
            $ok = trim(postText($p)) !== '';
            $chips .= '<span class="'.($ok ? 'ok' : '').'" title="'.($ok ? 'texte LinkedIn écrit' : 'pas encore de texte LinkedIn').'">'.e($locale).($ok ? ' ✓' : ' –').'</span>';
        }

        return '<span class="item"><span class="kind">'.e($kind).'</span><a href="/_admin/linkedin/'.e(rawurlencode($first['key'])).'/'.e($first['locale']).'">'.e($first['title']).'</a><span class="chips">'.$chips.'</span></span>';
    };
    $out = '';
    $next = true;
    foreach ($dated as $locales) {
        $first = $locales[DEFAULT_LOCALE] ?? current($locales);
        $day = new DateTimeImmutable($first['date'], new DateTimeZone('Europe/Paris'));
        $n = (int) $today->diff($day)->format('%r%a');
        $in = match (true) { $n === 0 => 'aujourd’hui', $n === 1 => 'demain', default => 'dans '.$n.' j' };
        $label = $days[(int) $day->format('w')].' '.(int) $day->format('j').' '.$months[(int) $day->format('n') - 1];
        $out .= '<li class="'.($next ? 'next' : '').'"><span class="when"><b>'.e($label).' · 07:00</b><span>'.e($in).'</span></span>'
            .$item($locales, $first['free'] ? 'post LinkedIn' : 'article + post LinkedIn').'</li>';
        $next = false;
    }
    foreach ($undated as $locales) {
        $out .= '<li class="undated"><span class="when"><b>sans date</b><span>✎ brouillon</span></span>'.$item($locales, 'article').'</li>';
    }

    return '<aside aria-label="À venir"><h2>À venir</h2><p class="hint">Ce qui reste à publier, dans l’ordre.</p>'
        .($out === '' ? '<p class="hint">Rien de prévu.</p>' : '<ol class="frise">'.$out.'</ol>').'</aside>';
}

// --------------------------------------------------------------- the writes
// Bound to 127.0.0.1, but a page open in the same browser can still post a form
// to localhost. A write is accepted only from this admin's own pages.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($site !== 'same-origin' || ($origin !== 'http://'.$host)) {
        http_response_code(403);
        exit('refused: not from this admin');
    }
    $key = (string) ($_POST['key'] ?? '');
    if ($path === '/_admin/date') {
        moveDate($key, (string) ($_POST['date'] ?? ''));
    }
    $locale = (string) ($_POST['locale'] ?? '');
    $p = (pieces() + freePosts())[$key][$locale] ?? null;
    if ($p === null) {
        http_response_code(404);
        exit('no such piece');
    }
    $text = str_replace("\r\n", "\n", (string) ($_POST['text'] ?? ''));
    @mkdir(ROOT.'/content/linkedin', 0o755, true);
    if ($p['free']) {
        // The front matter stays: emptying the text keeps the post's title and date.
        preg_match('/\A---\n.*?\n---\n/s', (string) file_get_contents($p['file']), $head);
        file_put_contents($p['file'], $head[0]."\n".(trim($text) === '' ? '' : rtrim($text)."\n"));
    } elseif (trim($text) === '') {
        @unlink(postFile($p));
    } else {
        file_put_contents(postFile($p), rtrim($text)."\n");
    }
    header('Location: /_admin/linkedin/'.rawurlencode($key).'/'.rawurlencode($locale).'?saved=1', true, 303);
    exit;
}

$all = pieces();
$free = array_diff_key(freePosts(), $all);

// ------------------------------------------------------------------ the list
if ($path === '/_admin' || $path === '/_admin/') {
    $rows = static function (array $posts): string {
    $rows = '';
    foreach ($posts as $key => $locales) {
        $first = $locales[DEFAULT_LOCALE] ?? current($locales);
        [$class, $label] = state($first);
        $links = '';
        foreach ($locales as $locale => $p) {
            $has = trim(postText($p)) !== '';
            $links .= '<span class="locale"><a class="lang" href="'.e($p['url']).'">'.e($locale).'</a>'
                .'<a class="post'.($has ? ' has' : '').'" href="/_admin/linkedin/'.e(rawurlencode($key)).'/'.e($locale).'">'
                .($has ? 'LinkedIn ✓' : 'LinkedIn').'</a></span>';
        }
        $icon = $class === 'draft' ? '<span class="icon" role="img" aria-label="brouillon" title="brouillon">✎</span>' : '';
        $move = $class === 'live' ? '' : '<form class="move" method="post" action="/_admin/date">'
            .'<input type="hidden" name="key" value="'.e($key).'">'
            .'<input type="date" name="date" value="'.e($first['date']).'" aria-label="nouvelle date" required>'
            .'<button type="submit">Changer la date</button></form>';
        $rows .= '<li class="'.$class.'"><span class="state">'.$icon.e($label).'</span>'
            .'<span class="title">'.e($first['title']).$move.'</span><span class="links">'.$links.'</span></li>';
    }

    return $rows;
    };
    $both = $all + $free;
    $frise = frise($all, $free);
    $moved = isset($_GET['moved'], $both[(string) $_GET['moved']])
        ? '<p class="saved">Nouvelle date enregistrée pour « '.e(current($both[(string) $_GET['moved']])['title']).' », dans toutes ses langues. Elle part avec le prochain <code>make push</code>.</p>'
        : '';
    page('Les posts', '<h1>Les posts</h1>'.$moved.'<div class="board">'.$frise.'<div><p class="hint">Du plus récent au plus ancien. Chaque langue ouvre la page telle qu’elle sera, depuis le site construit avec ses brouillons. Un brouillon ou un post programmé peut changer de date ; un post en ligne garde la sienne.</p><ul class="pieces">'.$rows($all).'</ul>'
        .'<h2>Posts sans article</h2><p class="hint">Une version, un dépôt : un post LinkedIn qui ne renvoie pas vers ce site. Un fichier par langue dans <code>content/linkedin/free/</code>, son titre, sa date et son lien en tête.</p>'
        .($free === [] ? '<p class="hint">Aucun pour l’instant.</p>' : '<ul class="pieces">'.$rows($free).'</ul>').'</div></div>');

    return true;
}

// ------------------------------------------------------ one LinkedIn post
if (preg_match('#^/_admin/linkedin/([^/]+)/([a-z]{2})$#', $path, $m) === 1 && isset(($all + $free)[rawurldecode($m[1])][$m[2]])) {
    $p = ($all + $free)[rawurldecode($m[1])][$m[2]];
    [$class, $label] = state($p);
    $text = postText($p);
    $url = $p['link'];
    $card = '/cards/'.$p['locale'].'/'.$p['slug'].'.png';
    $when = $p['free'] ? 'Prévu le '.$p['date'].', à 07:00 au plus tôt. Rien sur ce site ne dépend de lui : la carte du lien est celle que sert la page liée.' : match ($class) {
        'draft' => 'Brouillon : la page n’est pas en ligne. Pas de post avant sa publication, sinon l’aperçu du lien sera vide.',
        'scheduled' => 'La page sort le '.$p['date'].' à 07:00, heure de Paris : le post ce jour-là, à 07:00 au plus tôt.',
        default => 'La page est en ligne : l’aperçu du lien peut être vérifié dans l’inspecteur de LinkedIn.',
    };

    $body = '<p class="crumb"><a href="/_admin/">Les posts</a> · '.e($p['locale']).' · <span class="'.$class.'">'.e($label).'</span></p>'
        .'<h1>'.e($p['title']).'</h1>'
        .(isset($_GET['saved']) ? '<p class="saved">Enregistré dans '.e(substr(postFile($p), \strlen(ROOT) + 1)).'</p>' : '')
        .'<div class="split"><form method="post" action="/_admin/save">'
        .'<input type="hidden" name="key" value="'.e($p['key']).'"><input type="hidden" name="locale" value="'.e($p['locale']).'">'
        .'<label for="text">Le texte du post</label>'
        .'<textarea id="text" name="text" rows="18" spellcheck="true" lang="'.e($p['locale']).'">'.e($text).'</textarea>'
        .'<p class="count"><span id="count">0</span> / '.LIMIT.' caractères</p>'
        .'<ul class="checks" id="checks"></ul>'
        .'<div class="actions"><button type="submit">Enregistrer</button><button type="button" id="copy">Copier le texte</button><button type="button" id="copy-url">Copier le lien</button></div>'
        .'<p class="hint">'.($p['free'] ? 'Le lien' : 'Le lien de l’article').' : <code>'.e($url).'</code></p>'
        .'<p class="hint">'.e($when).'</p>'
        .'<details><summary>Règles de ton</summary><ul><li>Pour des praticiens : l’argument d’abord, pas les bases.</li><li>Pro et personnel, jamais un ton de marque.</li><li>Pas de listes à flèches.</li><li>Les hashtags sur une ligne, à la fin, jamais dans le texte.</li></ul></details>'
        .'</form>'
        .'<section class="li" aria-label="Aperçu du post"><div class="li-head"><span class="avatar">JN</span><span><b>Jérôme Nadaud</b><small>'.e(['fr' => 'Maintenant', 'en' => 'Now', 'es' => 'Ahora'][$p['locale']] ?? 'Now').' · 🌐</small></span></div>'
        .'<div class="li-text" id="preview"></div>'
        .($p['free']
            ? '<a class="li-card bare" href="'.e($url).'"><span><b>'.e($p['title']).'</b><small>'.e((string) parse_url($url, \PHP_URL_HOST)).'</small></span></a>'
            : '<a class="li-card" href="'.e($p['url']).'"><img src="'.e($card).'" alt=""><span><b>'.e($p['title']).'</b><small>mesa.black</small></span></a>')
        .'<p class="hint">Aperçu approché : LinkedIn replie le texte vers '.FOLD.' caractères (moins sur un téléphone) ; la carte est celle que le site sert, l’image comprise.</p></section></div>'
        .'<script>'.str_replace(['%LIMIT%', '%FOLD%', '%URL%', '%MORE%'], [(string) LIMIT, (string) FOLD, json_encode($url), json_encode(['fr' => '… voir plus', 'en' => '… see more', 'es' => '… ver más'][$p['locale']] ?? '… see more')], JS).'</script>';
    page($p['title'], $body);

    return true;
}

http_response_code(404);
page('Introuvable', '<h1>Introuvable</h1><p><a href="/_admin/">Les posts</a></p>');

return true;
