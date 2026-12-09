---
title: "Mentions légales et confidentialité"
standfirst: "Qui publie ce blog, où il est hébergé, ce que le serveur garde de votre passage, et qui d'autre reçoit quoi."
key: legal
slug: mentions-legales
updated: 2026-12-09
---

## Éditeur

BLACKMESA, société par actions simplifiée au capital de 1 €, immatriculée au Registre national des entreprises sous le numéro SIREN 982 207 466, dont le siège est au 9 rue des Colonnes, 75002 Paris. TVA intracommunautaire : FR60 982 207 466.

Directeur de la publication : Jérôme Nadaud, président. Contact : [hello@mesa.black](mailto:hello@mesa.black), ou par courrier à BlackMesa, 9 rue des Colonnes, 75002 Paris.

## Hébergeur

OVH SAS (OVHcloud), 2 rue Kellermann, 59100 Roubaix, France. SIREN 424 761 419. Le serveur est en France.

## Code source

Le code de ce blog est public, sous licence MIT : [github.com/mesa-black/labs](https://github.com/mesa-black/labs). Les autres projets de BlackMesa le sont aussi, sur [github.com/mesa-black](https://github.com/mesa-black).

## Ce que le serveur garde

Aucun cookie, aucune mesure d'audience, aucun script ni police venant d'ailleurs : tout ce qu'une page charge vient de ce site. Le point d'entrée du serveur (Traefik) écrit une ligne par requête : l'heure, l'adresse de la page demandée, la réponse et sa durée. **Jamais votre adresse IP**, ni rien qui vous identifie. Ces lignes servent à diagnostiquer une panne. Elles ne sont ni archivées ni envoyées ailleurs : le serveur en garde au plus 50 Mo et efface les plus anciennes au-delà, soit quelques semaines au rythme actuel.

## Qui reçoit quoi

| Tiers | Pour | Ce qu'il reçoit | Quand |
|---|---|---|---|
| OVH SAS (France) | Hébergement | Les connexions au site | Toujours |
| Gandi (France) | Nom de domaine, DNS | Les questions DNS sur mesa.black, posées par votre résolveur | Toujours |
| Apple iCloud (États-Unis, CLOUD Act et FISA) | Réception de notre courrier | Les messages que vous nous écrivez | Si vous écrivez à une adresse en @mesa.black |
| GitHub (États-Unis) | Code source, signalement de failles | Ce que vous y publiez | Si vous y allez |
| Certum (Pologne), GlobalSign (Belgique), DigiCert (États-Unis) | Horodatage de l'inventaire cryptographique | Une empreinte SHA-256 de nos fichiers, rien de vous | À chaque sceau |
| Calendriers OpenTimestamps | Ancrage dans Bitcoin | Une empreinte de nos fichiers, rien de vous | À chaque sceau |

Aucun de ces tiers ne reçoit de cookie, d'identifiant ou de profil de vous : il n'y en a pas.

## Vos droits

Ce site ne garde rien qui vous concerne : pas de compte, pas d'inscription, pas d'adresse IP. Il n'y a donc rien de vous à consulter, rectifier ou effacer. Si vous nous avez écrit, vous pouvez demander l'accès à votre message, sa rectification ou son effacement en écrivant à [hello@mesa.black](mailto:hello@mesa.black) ou à BlackMesa, 9 rue des Colonnes, 75002 Paris. Vous pouvez aussi saisir la [CNIL](https://www.cnil.fr/).

## Sécurité

Pour signaler une faille : le fichier [`/.well-known/security.txt`](/.well-known/security.txt), au format de la RFC 9116, qui renvoie au signalement privé sur GitHub. Le site publie aussi son [inventaire cryptographique](/audit/report.html), signé et horodaté par Sablier.
