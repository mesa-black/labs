# BlackMesa Labs

BlackMesa's engineering blog. **Markdown in, static HTML out, no runtime in production.**

## Why not a CMS

The published site is a folder of files. No database, no admin interface, no
authentication, no backup to watch: the blog cannot fall over for an application reason,
and it has no attack surface of its own. The price is that you write in a text editor
rather than in a browser — which is what we were doing anyway.

**The threshold for changing our minds is written down, and it has already moved once.** It
said: pagination, tags, multilingual and search → switch to Hugo. Multilingual arrived and
cost ~80 lines, which is less than the migration it would have triggered. So we did it
here, and the threshold tightened: **pagination, tags or search → we stop and switch.**
Written down so that next time the question is settled in a minute instead of being
reopened.

## Getting started

```bash
make install     # Composer dependencies
make serve       # build with drafts + http://localhost:8000
```

| Command | Effect |
|---|---|
| `make build` | Builds `public/` — **published posts only** |
| `make drafts` | Same, including drafts. Never deploy this |
| `make serve` | `drafts` + local server on port 8000 |
| `make preview` | The site as of a given date, served locally: `make preview DATE=2026-10-08` |
| `make clean` | Removes `public/` |
| `make deps` | Checks `composer.lock` against the advisory database |
| `make help` | Lists every target — also what plain `make` does |

No PHP on the workstation is needed: without one, the Makefile runs the PHP the image is
built with (the Dockerfile's `php` stage), in a Podman container built on first use. A local
build and the published one then cannot disagree — they once did, on reading times,
because two PHPs counted words differently.

That PHP is **8.5**, in the image and in CI alike. `composer.json` still says `>=8.4`; only
8.5 is built and tested.

`make build` fails when no post is published: deliberately, so that an empty site cannot be
deployed unnoticed.

`make preview` exists because any build rewrites `public/` for a single date, with the
deployed site's URLs, and silently replaces a preview of a future state. (One version per
release date is built by the image, in the Dockerfile, not here.) With no argument it shows
the furthest scheduled date, so a preview carries everything queued, and it prints which
date it is showing.

## Writing a post

A file in `content/posts/<language>/`, named `YYYY-MM-DD-slug.md`:

```markdown
---
title: "The title, as it will be displayed"
standfirst: "One opening sentence. Optional but recommended."
key: my-post               # ties the translations together
date: 2026-09-27
slug: my-post              # optional: otherwise taken from the filename
draft: true                # remove to publish
---

The body in markdown. `##` become the subheadings.
```

### Two kinds of post

A **full post** lives here and is authoritative here.

A **pointer** introduces, in a few paragraphs, a case study published on
[Show me the REX](https://showmetherex.com) and links to it without copying the text:

```markdown
---
title: "…"
date: 2026-09-25
pointer: true
rex: https://showmetherex.com/feedback/the-slug
---
```

The **first** mention of "Show me the REX" in a post's body automatically becomes a link to
the platform, in the reader's language. The first only: ten identical links on one page
reads badly, and search engines see stuffing. The HTML is walked with tags and text kept
apart, so a link is never written inside a link or inside a code block.

This is deliberate and it is not cosmetic: **the same text published on two domains, and
search engines ignore one of them**. A pointer therefore emits a `canonical` tag towards
SMTR, which stays the source. New engineering subjects are canonical here and do not go to
SMTR — which is the entire reason this blog exists.

`title`, `date` and `key` are required — the build stops, naming the offending file, rather
than publishing an incomplete post.

### Three languages

French at the root, English under `/en/`, Spanish under `/es/` — **the same URL scheme as
showmetherex.com**, so that a reader moving between the two sites is not lost.

Translations of one post recognise each other by their shared `key`, and each has its own
`slug`: an English title deserves an English URL. The language selector then jumps to the
translation of the same post rather than to the home page. A language the post does not
exist in stays visible but inert — more honest than hiding it.

`hreflang` tags are generated from the translations actually present.

### Publishing

```bash
make drafts-list                              # which drafts, which scheduled pieces, which keys
make publish KEY=le-code-qu-on-n-ecrit-pas    # draft: true removed everywhere, audit, commit, push
make unpublish KEY=...                        # back to draft, commit, push
make push [M="message"]                       # whatever changed under content/: commit, push
```

**Publishing is a push.** The site is a container image that CI builds from what is in Git,
and k3s-stack (our private infrastructure repository) deploys it to mesa.black through
Argo CD: nothing on the workstation talks to the server any more. About five minutes after
the push, the new version is online — without an interruption.

`make push` is for everything else: drafts saved, a typo fixed, a dated correction. A draft
is never built, so pushing one publishes nothing. `NO_PUSH=1` commits without pushing, to
look before it leaves.

`publish` acts on **every language of one post** at once, through their shared `key`. That
is the point: a post left in draft in a single language shows greyed out in the selector,
and nobody notices for weeks. The script also warns when a language is missing.

It rewrites the `draft` line only: a publish/unpublish round trip leaves the file identical
byte for byte.

### Scheduling a publication

The front matter's `date` **is** the publication date. A post dated in the future comes out
on its own, **on that day at 07:00 Paris time** — in the morning, when people read. Publish
it whenever it is ready, as long as it is pushed before its date:

```bash
make drafts-list      # the drafts, and separately, the scheduled posts
```

A draft and a scheduled post are two distinct states, and confusing them leads to
rewriting a text that was already reviewed. A draft is not finished; a scheduled post is,
and it is waiting its turn.

Publishing everything on the same day is the best way to lose a reader: they read one, see
six left, and close the tab. Spreading publications out gives a reason to come back.

Reading time is computed on the rendered text rather than on the markdown: syntax the
reader never sees does not count.

## Structure

```
bin/build.php         the generator, in full
bin/cards.php         the sharing cards (PNG), drawn at build time
bin/publish.php       drafts-list, publish, unpublish: rewrites the `draft` lines
content/posts/        the posts, in markdown, one folder per language
templates/            the Twig templates (base, list, post, Atom feed)
assets/style.css      one stylesheet, with no build step
assets/audit/         this site's own cryptographic inventory, signed — see below
public/               the output — generated, never versioned
Dockerfile            the image: every dated version of the site, served by Caddy
container/Caddyfile   Caddy inside the image: :8080, plain HTTP, the site's headers
container/labs-switch the sidecar that points at the version whose date has come
.github/workflows/    ci.yml (every push), daily.yml (every morning), and the two
                      reusable checks both call: dependencies.yml, wire.yml
.sablier/             CI's references: baseline.json (source), wire.json (TLS)
sablier.json          what this repository declares to Sablier, plus its .sig
sablier.probe.txt     the last TLS negotiation `make audit` saw, kept for diffing
```

`public/` is emptied on every build: a page whose slug changed cannot survive the next
generation.

## The design

**One family played on its weights** rather than a display face and a text face: the
hierarchy comes from weight and tracking. **Archivo** serves headings and body alike. **IBM
Plex Mono** is strictly reserved for what comes from a machine — commands, versions, code
excerpts — so that the reader learns that monospaced text was not written for them.

**Cream** ground, almost-black ink. **Teal is the accent** (links, subheadings, highlighting
of important passages), **amber marks what is wrong** or unfinished: a draft, a warning. No
colour is decorative.

Post bodies are **justified with automatic hyphenation** — justification alone, in a narrow
column, digs white rivers. Hyphenation relies on the page's `lang`, hence its presence on
`<html>`. Headings are never justified: they are distributed with `text-wrap: balance`.
Below 34rem justification is switched off: even hyphenated, a phone column fills with
holes.

Light and dark themes through CSS tokens, including when the visitor lets their system
decide. The dark one is warm too, to stay consistent with the cream.

**Above 86rem the empty margin carries something**: on a post, its contents (three
sections or more, sticky while the text scrolls); on a listing, each piece's date and
reading time beside its title. No script, the text column does not move, and below that
width nothing changes. Headings get ids, so every section has its own address.

The footer links to the **post-quantum Observatory** (observatoire.mesa.black). It is
French only, so in English and Spanish the link says so and carries `hreflang="fr"`.

## SEO and answer engines

Generated on every build, with nothing to maintain:

- **`sitemap.xml`** covering the three languages, each URL carrying its alternates;
- **`robots.txt`** declaring the sitemap and **explicitly allowing the answer engines'
  crawlers** (GPTBot, ClaudeBot, PerplexityBot). That is a choice: being cited is the
  reason to write here. Turning those lines into `Disallow` is all it takes to change our
  minds;
- **`canonical`** on every page — towards the case study for a pointer, self-referencing
  otherwise;
- reciprocal **`hreflang`** plus `x-default` towards French;
- **Open Graph** and Twitter Card, so a link pasted on LinkedIn does not come out bare;
- **JSON-LD** `BlogPosting` on posts (title, standfirst, date, language, author, word
  count) and `Blog` on the home pages. That is what lets an answer engine cite correctly:
  who wrote it, when, for which organisation;
- a **404 page** in the site's style.

What helps as much without being a tag: a standfirst that sums the post up at the top of
the page, explicit subheadings, short paragraphs. Extractable text is cited better than
flowing text.

**Sharing cards are generated, one per piece and per language.** `bin/cards.php` draws a
1200×630 PNG at build time with gd and the two vendored faces: a kicker, the piece's
title, and the date with the reading time. `og:image` points at it. Nothing to design per
article, nothing to forget: a piece that exists has a card, and a piece that is withdrawn
takes its card with it.

The three home pages have one too, carrying the tagline rather than a title — they had
none for days, so the link people actually paste, the site itself, was the one that
unfurled as an empty rectangle while every article had an image.

## This site's own cryptographic inventory

The blog that writes about [Sablier](https://github.com/mesa-black/sablier) is read by it,
and publishes the result:

```bash
make audit       # scans this repository, signs the report, verifies it
```

Three artefacts land in `assets/audit/` and the build copies them to `/audit/`, linked from
the footer of every page. `make publish` runs `audit`, because a site that displays its own
inventory has to serve a current one — an inventory published once goes wrong without
warning. It keeps the result **only when the findings changed**: when they did not, Sablier
keeps the original signature and timestamp tokens — the oldest attestation is the one worth
having — and a re-run only re-renders the pages with a new date, which is noise in Git, not
information. `NO_AUDIT=1` skips it; CI still compares the source with its reference and
refuses to build the image if new cryptography appears.

Scanned with no declaration it returns nothing at all: a static generator encrypts nothing,
signs nothing, hashes nothing. All of this site's cryptography is in its transport and in
the keys that deliver it — CI's deploy key (`K3S_STACK_DEPLOY_KEY`, write access to
k3s-stack and nothing else) and the run's own `GITHUB_TOKEN` for ghcr.io; the workstation
deploys nothing — and none of them is a file here. So `sablier.json` declares what
this repository is — almost everything in it is written to be served in the clear, and the
confidentiality owed is zero, by construction rather than by neglect — and it declares the
probe host, because the real cryptography is negotiated rather than written.

The report is signed by the key whose public halves are in `sablier.json`; the private
halves live outside the repository. Changing the expected key is therefore a commit
somebody reads, which is what makes the signature worth anything. Anybody can check it
without us:

```bash
curl -O https://mesa.black/audit/report.html
curl -O https://mesa.black/audit/report.html.sig
curl -O https://raw.githubusercontent.com/mesa-black/labs/main/sablier.json
sablier verify report.html.sig --declare=sablier.json
```

What that establishes is printed in the report itself, and so is what it does not: the
signature covers the digest of the findings, not the bytes of the page. A report displays
its own signature, so it cannot contain it. Tying the two together means replaying the scan
on the same state of this repository and comparing the digest — which this repository being
public is what makes possible.

## CI

`ci.yml` runs on every push and pull request: **build** (the site builds, has pages and
cards, and `--release-dates` prints dates only), **dependencies** (`composer audit
--locked`), **cryptography in the source** (Sablier against `.sablier/baseline.json`) and
**cryptography on the wire** (a TLS probe of mesa.black against `.sablier/wire.json`). On
main only, and once the first three pass, **Image** builds and pushes to ghcr.io and
**Deploy via Argo CD** commits the new tag and digest to k3s-stack. The probe is not a
prerequisite: it measures the live server, which a commit here does not change.

`daily.yml`, at 06:17 UTC, runs only dependencies and the TLS probe — the two things that
change without a commit (a new advisory, a renewed certificate). Both are reusable
workflows (`dependencies.yml`, `wire.yml`), written once and called from either file.

Runners are pinned to `ubuntu-26.04`, except the probe, kept on `ubuntu-24.04`: it
measures what that client and the server agree on, and its reference was captured from
that image. Its client does not offer ML-KEM, so the probe cannot see whether mesa.black
still does; `make audit` checks that half from a client that offers it (`wire.yml` says
why). Actions are on their Node 24 majors.

## The server

The site runs on mesa.black as a container in **k3s**, deployed by **Argo CD** from
k3s-stack, a private repository (`spoke/apps/labs`), which documents the
whole chain. In short:

```
push here ──► CI: build · dependencies · cryptography (source) · TLS probe (not blocking)
          └─► main only: Image ──► ghcr.io/mesa-black/labs:<sha>@sha256:<digest>
          └─► Deploy via Argo CD: commits tag + digest to k3s-stack (spoke/apps/labs)
          └─► Argo CD syncs ──► rolling update on mesa.black
```

- `Dockerfile`: PHP builds **one complete version of the site per publication date still
  ahead**, plus today's; Caddy serves them on :8080 as a non-root user, with the site's
  headers (`container/Caddyfile`).
- `container/labs-switch`, a sidecar in the pod: every minute it points the served
  directory at the newest version whose date has come — at 07:00 Paris, from the local
  hour, so that the two nights a year the clocks change do not move it. What comes out on
  Saturday is already built and in the image today; the workstation can be off.
- Rolling back is a `git revert` of the `labs: deploy` commit in k3s-stack.

In front of the pod, since 2026-10-14: Traefik in the cluster terminates TLS (certificates
from cert-manager, ECDSA P-256), redirects `www` and the bare IP, and routes to the pod's
Service — all declared in k3s-stack (`spoke/apps/labs/ingress.yaml`). Host Caddy, and the
`make provision` / `deploy/provision.sh` that configured it, are gone (git history keeps
them).

The old path — dated releases uploaded by rsync under `/var/www/labs`, switched by
`labs-release.timer` — was removed on 2026-10-14 as well.

## License

BlackMesa Labs is released under the [MIT License](LICENSE).

The typefaces in `assets/fonts/` (Archivo, Instrument Serif, IBM Plex Mono) are not part of it and keep their own licence, the SIL Open Font License.
