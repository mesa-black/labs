---
title: "Silence is not an answer"
standfirst: "On 8 December, a public DNS resolver gave us nothing back, and we took it to be remembering a name that did not exist yet. It was not answering at all: Quad9 left France on 24 November rather than obey a blocking order. What we misread, what a resolver really says, and the one we ended up running ourselves."
key: un-silence-n-est-pas-une-reponse
date: 2026-12-10
slug: silence-is-not-an-answer
---

On 8 December we were setting up the encryption policy for our mail, the subject of a post we are preparing. It is served from a new name, `mta-sts.mesa.black`. To check it could be seen, we asked three [public resolvers](https://observatoire.mesa.black/comprendre#g-resolveur) for its address:

```
$ for r in 9.9.9.9 1.1.1.1 8.8.8.8; do echo "$r: $(dig +short A mta-sts.mesa.black @$r)"; done
9.9.9.9:
1.1.1.1: 164.132.255.21
8.8.8.8: 164.132.255.21
```

Cloudflare (1.1.1.1) and Google (8.8.8.8) gave the address; Quad9 (9.9.9.9), nothing. We had queried the name before creating it, and a resolver may keep "this name does not exist" for as long as our zone tells it to: three hours. The explanation was obvious. We had written it into that post in preparation.

It was wrong. We took it out before publishing it.

## What `+short` does not say

`dig +short` prints only the data of the answer. A name that does not exist has none: an empty line. A server that refuses to answer gives none either: an empty line too. Without `+short`, the difference is spelled out in the header:

```
$ dig mesa.black @9.9.9.9
;; ->>HEADER<<- opcode: QUERY, status: REFUSED, id: 64692
```

`NXDOMAIN` would mean "this name does not exist". `REFUSED` means "I will not answer you". On the evening of 9 December, one of us set their computer to Quad9: nothing opened any more, no site, no name. The answer carried a reason, in a field few tools display, the extended DNS error (RFC 8914), code 18, "Prohibited":

> Service unavailable due to French legal constraints

## Why Quad9 no longer answers in France

Quad9 is a Swiss non-profit foundation. Its resolver keeps no addresses of those who query it and blocks domains known to spread malware. On 22 October [it announced](https://quad9.net/news/blog/au-revoir-france/) that it would stop answering users located in France on 24 November.

The cause is a court ruling obtained by beIN Sports, a broadcaster of matches, against the sites that stream them without rights. The judge orders Quad9 to stop resolving those names for users in France, under a penalty of €1,000 a day, according to Quad9. The legal basis is article L. 333-10 of the French sports code, which lets the judge impose measures on anyone able to help stop the piracy of a competition. According to the courts, a DNS resolver is one of them.

Quad9 refuses for two reasons. The first is principle: it will not alter a DNS answer on behalf of a rights holder. The second is practical: it does not know who is in France. It can only guess from the IP address, which shuts out people who are not there and lets through people who are. Rather than block those names, it stopped answering any address it places in France. It has appealed.

It is not the first. In June 2024, Cisco [withdrew its OpenDNS resolver from France](https://torrentfreak.com/opendns-suspends-service-in-france-due-to-canal-piracy-blocking-order-240629/) for the same reason, after rulings obtained by Canal+. Google and Cloudflare, named in the same rulings, apply the blocks; the Paris court of appeal [upheld them](https://torrentfreak.com/google-cloudflare-cisco-lose-pirate-site-dns-blocking-appeal-in-france/) in 2026.

## The European resolver does the same, more widely

[DNS4EU](https://www.joindns4.eu/) is the public resolver launched in 2025 with European Union funds, run by a consortium led by the Czech company Whalebone. It has an "unfiltered" version, which blocks neither malware nor ads.

In April 2026, the Paris judicial court ordered it, at Canal+'s request, to block 37 names streaming MotoGP and Formula 1. Whalebone had not appeared at the hearing. It [applied the ruling](https://torrentfreak.com/eu-funded-dns-provider-must-block-pirate-sites-french-court-rules/), and not only in France: "These blocks apply globally across our resolver tiers", the unfiltered version included, as its own page says: "[Court-ordered domain blocks apply to every variant, including this one](https://www.joindns4.eu/for-public)". A French ruling thus applies to whoever queries it from Berlin or Lisbon.

## Keeping silent is not lying

The [DNS](https://observatoire.mesa.black/comprendre#g-dns) has a protection against false answers: DNSSEC, which signs a domain's data. A resolver that checks the signatures says so with a flag, `ad`, on each answer it has checked. It also refuses an answer whose signature does not hold. The domain `dnssec-failed.org` is badly signed on purpose, for this very test:

```
$ dig dnssec-failed.org @86.54.11.100
;; ->>HEADER<<- opcode: QUERY, status: SERVFAIL, id: 24286
```

DNSSEC keeps a resolver from inventing an address for a signed domain without it showing. It does not keep it from keeping silent, and a "this name does not exist" answer for an unsigned domain proves nothing at all. Most pirate sites do not sign their names: blocking them does not show, unless the resolver says so.

It can say so. The same RFC 8914 has a code for a name blocked on outside orders, 16, "Censored". Quad9 did as much, in its own way: its refusal is explicit, dated, reasoned. A silence would have been far less so, and we misread it, at that.

## What we chose

First, DNS4EU, unfiltered version (`86.54.11.100`). We tested it from our network:

- it checks DNSSEC: the `ad` flag on `mesa.black`, a failure on `dnssec-failed.org`, and it returns the checked [DANE](https://observatoire.mesa.black/comprendre#g-dane) fingerprints our tool needs;
- it does not pass our address on to the servers it queries: Google, queried through it, sees only the resolver's address, without the piece of the client's address that the ECS option (EDNS Client Subnet) allows.

We chose it knowing that it applies French blocking rulings, and more widely than they require. No large public resolver that answers from France escapes them. The only one that would answer what each domain's servers say, taking nothing away, would be a resolver of our own. That was one more service to maintain; we set it up the same night.

It is [Unbound](https://nlnetlabs.nl/projects/unbound/about/), the resolver from NLnet Labs, a Dutch foundation, on our own server. It asks each domain's servers itself, from the root down. Its rules fit in five lines: it blocks nothing, it checks DNSSEC, it keeps no trace of the queries, it passes on nothing of our address, and it answers us alone. Our workstations reach it through an encrypted WireGuard tunnel, and nothing else on the internet can query it: a resolver open to all serves to amplify attacks on third parties, and answering strangers is a responsibility we have not taken on.

Those rules, why each one, and what actually runs are public, [on GitHub](https://github.com/mesa-black/resolver): our server deploys it from that repository, and every change will be dated there.

Same tests, same results, through the tunnel: the `ad` flag, a failure on `dnssec-failed.org`, checked DANE fingerprints, and Google sees only our server's address. DNS4EU remains our fallback: if our server goes down, switching the tunnel off is enough.

And we now read the header, not just the addresses.
