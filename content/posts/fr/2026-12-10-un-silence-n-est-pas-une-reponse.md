---
title: "Un silence n'est pas une réponse"
standfirst: "Le 8 décembre, un résolveur DNS public ne nous a rien répondu, et nous avons cru qu'il gardait en mémoire un nom qui n'existait pas encore. Il ne répondait plus du tout : Quad9 a quitté la France le 24 novembre, plutôt que d'obéir à une décision de blocage. Ce que nous avions mal lu, ce que dit vraiment un résolveur, et celui que nous avons fini par monter nous-mêmes."
key: un-silence-n-est-pas-une-reponse
date: 2026-12-10
slug: un-silence-n-est-pas-une-reponse
---

Le 8 décembre, nous mettions en place la politique de chiffrement de notre courrier, sujet d'un article que nous préparons. Elle se sert depuis un nouveau nom, `mta-sts.mesa.black`. Pour vérifier qu'il était visible, nous avons demandé son adresse à trois [résolveurs publics](https://observatoire.mesa.black/comprendre#g-resolveur) :

```
$ for r in 9.9.9.9 1.1.1.1 8.8.8.8; do echo "$r: $(dig +short A mta-sts.mesa.black @$r)"; done
9.9.9.9:
1.1.1.1: 164.132.255.21
8.8.8.8: 164.132.255.21
```

Cloudflare (1.1.1.1) et Google (8.8.8.8) donnaient l'adresse ; Quad9 (9.9.9.9), rien. Nous avions interrogé ce nom avant de le créer, et un résolveur a le droit de garder « ce nom n'existe pas » pendant la durée que notre zone lui indique : trois heures. L'explication allait de soi. Nous l'avions écrite dans cet article en préparation.

Elle était fausse. Nous l'avons retirée avant de le publier.

## Ce que `+short` ne dit pas

`dig +short` n'affiche que les données de la réponse. Un nom qui n'existe pas n'en a pas : ligne vide. Un serveur qui refuse de répondre n'en donne pas non plus : ligne vide aussi. Sans `+short`, la différence est en toutes lettres, dans l'en-tête :

```
$ dig mesa.black @9.9.9.9
;; ->>HEADER<<- opcode: QUERY, status: REFUSED, id: 64692
```

`NXDOMAIN` voudrait dire « ce nom n'existe pas ». `REFUSED` veut dire « je ne vous réponds pas ». Le 9 décembre au soir, l'un de nous a réglé son ordinateur sur Quad9 : plus rien ne s'ouvrait, aucun site, aucun nom. La réponse portait une explication, dans un champ que peu d'outils affichent, l'erreur DNS étendue (RFC 8914), code 18, « Prohibited » :

> Service unavailable due to French legal constraints

## Pourquoi Quad9 ne répond plus en France

Quad9 est une fondation suisse à but non lucratif. Son résolveur ne garde pas les adresses de ceux qui l'interrogent et bloque les domaines connus pour diffuser des logiciels malveillants. Le 22 octobre, [elle a annoncé](https://quad9.net/news/blog/au-revoir-france/) qu'elle cesserait de répondre aux utilisateurs situés en France le 24 novembre.

La cause est une décision de justice obtenue par beIN Sports, diffuseur de matchs, contre les sites qui les retransmettent sans droits. Le juge ordonne à Quad9 de ne plus résoudre ces noms pour les utilisateurs en France, sous astreinte : 1 000 € par jour, selon Quad9. La base légale est l'article L. 333-10 du code du sport, qui permet au juge d'imposer des mesures à toute personne en mesure d'aider à faire cesser le piratage d'une compétition. Selon les tribunaux, un résolveur DNS en fait partie.

Quad9 refuse pour deux raisons. La première est de principe : elle ne veut pas modifier une réponse DNS pour le compte d'un ayant droit. La seconde est pratique : elle ne sait pas qui est en France. Elle ne le devine qu'à l'adresse IP, ce qui exclut des gens qui n'y sont pas et laisse passer des gens qui y sont. Plutôt que de bloquer ces noms, elle a cessé de répondre à toute adresse qu'elle situe en France. Elle a fait appel.

Elle n'est pas la première. En juin 2024, Cisco avait [retiré son résolveur OpenDNS de France](https://torrentfreak.com/opendns-suspends-service-in-france-due-to-canal-piracy-blocking-order-240629/) pour la même raison, après des décisions obtenues par Canal+. Google et Cloudflare, visés par les mêmes décisions, appliquent les blocages ; la cour d'appel de Paris [les a confirmées](https://torrentfreak.com/google-cloudflare-cisco-lose-pirate-site-dns-blocking-appeal-in-france/) en 2026.

## Le résolveur européen fait pareil, en plus large

[DNS4EU](https://www.joindns4.eu/) est le résolveur public lancé en 2025 avec des fonds de l'Union européenne, exploité par un consortium mené par l'entreprise tchèque Whalebone. Il a une version « non filtrée », qui ne bloque ni logiciels malveillants ni publicités.

En avril 2026, le tribunal judiciaire de Paris lui a ordonné, à la demande de Canal+, de bloquer 37 noms qui diffusaient la MotoGP et la Formule 1. Whalebone ne s'était pas présentée à l'audience. Elle [a appliqué la décision](https://torrentfreak.com/eu-funded-dns-provider-must-block-pirate-sites-french-court-rules/), et pas seulement en France : « These blocks apply globally across our resolver tiers », y compris la version non filtrée, comme le dit sa propre page : « [Court-ordered domain blocks apply to every variant, including this one](https://www.joindns4.eu/for-public) ». Une décision française s'applique ainsi à qui l'interroge depuis Berlin ou Lisbonne.

## Se taire n'est pas mentir

Le [DNS](https://observatoire.mesa.black/comprendre#g-dns) a une protection contre les fausses réponses : DNSSEC, qui signe les données d'un domaine. Un résolveur qui vérifie les signatures le dit par un drapeau, `ad`, sur chaque réponse vérifiée. Il refuse aussi une réponse dont la signature ne tient pas. Le domaine `dnssec-failed.org` est volontairement mal signé, pour faire ce test :

```
$ dig dnssec-failed.org @86.54.11.100
;; ->>HEADER<<- opcode: QUERY, status: SERVFAIL, id: 24286
```

DNSSEC empêche un résolveur d'inventer une adresse pour un domaine signé sans que cela se voie. Il ne l'empêche pas de se taire, et une réponse « ce nom n'existe pas » pour un domaine non signé ne prouve rien du tout. La plupart des sites pirates ne signent pas leurs noms : les bloquer ne se voit pas, sauf si le résolveur le dit.

Il peut le dire. La même RFC 8914 prévoit un code pour un nom bloqué sur ordre extérieur, le 16, « Censored ». C'est ce que Quad9 a fait, à sa façon : son refus est explicite, daté, motivé. Un silence l'aurait été beaucoup moins, et nous l'avions d'ailleurs mal lu.

## Ce que nous avons choisi

D'abord DNS4EU, version non filtrée (`86.54.11.100`). Nous l'avons testé depuis notre réseau :

- il vérifie DNSSEC : drapeau `ad` sur `mesa.black`, échec sur `dnssec-failed.org`, et il donne les empreintes [DANE](https://observatoire.mesa.black/comprendre#g-dane) vérifiées dont notre outil a besoin ;
- il ne transmet pas notre adresse aux serveurs qu'il interroge : Google, interrogé à travers lui, ne voit que l'adresse du résolveur, sans le morceau d'adresse du client que permet l'option ECS (EDNS Client Subnet).

Nous l'avions choisi en sachant qu'il applique les décisions françaises de blocage, et plus largement qu'elles ne le demandent. Aucun grand résolveur public qui répond depuis la France n'y échappe. Le seul qui répondrait ce que disent les serveurs de chaque domaine, sans rien y retrancher, serait un résolveur à nous. C'était un service de plus à maintenir ; nous l'avons monté la nuit même.

C'est [Unbound](https://nlnetlabs.nl/projects/unbound/about/), le résolveur de NLnet Labs, une fondation néerlandaise, sur notre serveur. Il interroge lui-même les serveurs de chaque domaine, depuis la racine. Ses règles tiennent en cinq lignes : il ne bloque rien, il vérifie DNSSEC, il ne garde aucune trace des questions, il ne transmet rien de notre adresse, et il ne répond qu'à nous. Nos postes l'atteignent par un tunnel chiffré WireGuard, et rien d'autre, sur Internet, ne peut l'interroger : un résolveur ouvert à tous sert à amplifier des attaques contre des tiers, et répondre à des inconnus est une responsabilité que nous n'avons pas prise.

Ces règles, leur justification et ce qui tourne réellement sont publics, [sur GitHub](https://github.com/mesa-black/resolver) : c'est de ce dépôt que notre serveur le déploie, et chaque changement y sera daté.

Mêmes tests, mêmes résultats, à travers le tunnel : drapeau `ad`, échec sur `dnssec-failed.org`, empreintes DANE vérifiées, et Google ne voit que l'adresse de notre serveur. DNS4EU reste notre solution de repli : si notre serveur tombe, il suffit de couper le tunnel.

Et nous lisons désormais l'en-tête, pas seulement les adresses.
