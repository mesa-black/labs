---
title: "Mors certa, hora incerta"
standfirst: "« La mort est certaine, son heure ne l'est pas. » C'est vrai d'un serveur, d'une clé, d'un algorithme. Voici ce que nos trois sites déclarent sur leur sécurité, ce qu'ils prouvent, ce que nous mesurons chaque jour, et la panne d'une heure que rien de tout cela n'a empêchée. Puis une proposition : que chaque site publie, à une adresse connue, une déclaration signée et datée de ce qu'il fait."
key: mors-certa-hora-incerta
date: 2027-01-06
slug: mors-certa-hora-incerta
---

Les cadrans solaires anciens portaient souvent une devise. L'une des plus fréquentes est *Mors certa, hora incerta* : la mort est certaine, son heure ne l'est pas.

Elle s'applique mot pour mot à ce que nous faisons. Notre serveur tombera : il est seul, il a un processeur et deux gigaoctets de mémoire. Nos clés seront remplacées, perdues ou volées. Les algorithmes qui protègent nos échanges aujourd'hui seront cassés, par un ordinateur quantique ou par une découverte que personne n'attend. Rien de cela n'est une hypothèse. Seule la date manque.

On peut en tirer deux attitudes. Attendre de connaître l'heure pour agir, et ce sera trop tard. Ou agir comme si elle était demain, et enregistrer chaque jour ce qui est vrai, pour pouvoir le prouver le jour où il ne le sera plus. Cet article décrit la seconde, telle que nous l'appliquons à `mesa.black`, `stellar.mesa.black` et `observatoire.mesa.black`, avec ce qui marche, ce qui ne marche pas encore, et ce qui a cassé.

## Ce que nos sites déclarent

Un site déclare déjà beaucoup de choses sans qu'on le lui demande, dans des endroits que peu de gens regardent : ses enregistrements DNS, les en-têtes de ses réponses, la poignée de main TLS. Tout se lit de l'extérieur, sans compte et sans nous croire.

**Le nom.** La zone `mesa.black` est signée (DNSSEC). Chaque site publie l'empreinte de sa clé dans notre zone DNS, signée (un enregistrement `TLSA`, ce qu'on appelle [DANE](https://observatoire.mesa.black/comprendre#g-dane)) : un résolveur qui la demande peut vérifier qu'elle vient bien de nous. Elle est mise à jour dans les cinq minutes qui suivent un renouvellement. Un enregistrement `CAA` dit qui a le droit de nous délivrer un certificat : un seul compte Let's Encrypt, le nôtre.

```
$ dig +short TLSA _443._tcp.mesa.black
3 1 1 930FBC5F41FA6154ABB0404F95AFE5E57CF52EF691436A67B0AB4702 BE2EBEA7
```

**La connexion.** TLS 1.3 seulement. L'échange de clés que votre navigateur négocie avec nous, s'il le connaît, est `X25519MLKEM768` : une moitié classique, une moitié post-quantique. [Ce que votre machine voit](/ce-que-votre-machine-voit/) explique comment le vérifier depuis votre propre navigateur. HSTS, et `mesa.black` figure avec ses sous-domaines dans la liste préchargée des navigateurs : une connexion en clair n'est jamais tentée.

**La page.** Une politique de sécurité du contenu (CSP) stricte sur les trois sites : rien ne s'exécute ni ne se charge qui ne vienne de chez nous, et sur l'Observatoire chaque script porte un jeton à usage unique. Les permissions du navigateur dont nous n'avons pas besoin (caméra, micro, position, paiement) sont refusées d'avance.

**Le contact.** Un fichier `security.txt` (RFC 9116) sur chacun des trois sites, qui dit à qui signaler une faille.

**Le courrier.** Une seule politique anti-usurpation (DMARC) depuis le 8 décembre, en mode `reject` : un message qui prétend venir de nous sans que nos serveurs l'aient envoyé doit être refusé, pas seulement rangé dans les indésirables. Une politique de chiffrement du transport (MTA-STS) en mode `enforce` : un serveur qui la respecte refuse de nous remettre un message s'il ne peut pas le faire chiffré, vers l'un de nos serveurs déclarés. Et des rapports d'échec (TLS-RPT), qui nous disent quand cela arrive. [Notre courrier avait deux politiques](/deux-politiques-donc-aucune/) raconte comment nous en sommes arrivés là.

**L'accès au serveur.** SSH n'accepte plus que deux échanges de clés, tous deux post-quantiques hybrides : `mlkem768x25519-sha256` et `sntrup761x25519-sha512`. Un client qui ne les connaît pas ne se connecte plus. Nous l'avons découvert en lisant l'offre de notre propre serveur : il les proposait en premier, mais le client choisit, et celui du Mac choisissait une courbe classique.

**Ce que nous gardons.** Chaque site dit ce que le serveur garde, et combien de temps : les [mentions légales](/mentions-legales/) de ce blog, celles de [Stellar](https://stellar.mesa.black/legal), la page [confidentialité](https://observatoire.mesa.black/confidentialite) de l'Observatoire. Stellar dit aussi ce que votre navigateur garde, et donne un bouton pour l'effacer.

**Le DNS que nous utilisons.** Notre propre résolveur, dont les règles, cinq lignes, sont publiques et datées [sur GitHub](https://github.com/mesa-black/resolver). [Un silence n'est pas une réponse](/un-silence-n-est-pas-une-reponse/) dit pourquoi.

Rien de tout cela n'est rare. Ce qui l'est, c'est de pouvoir le prouver, et de savoir le jour où ça cesse d'être vrai.

## Ce que nous prouvons

Une déclaration non signée est une phrase. Une phrase signée dit qui l'a écrite. Une phrase signée et datée par quelqu'un d'autre que nous dit aussi quand.

**Les rapports et les déclarations.** Chaque site publie l'inventaire de sa propre cryptographie, produit par [Sablier](https://github.com/mesa-black/sablier) : signé deux fois (Ed25519 et ML-DSA-65, post-quantique), daté par trois autorités d'horodatage et ancré dans Bitcoin par OpenTimestamps. Nous ne réexpliquons pas ici comment : [Une signature prouve qui et quoi. Jamais quand.](/quand/) et [Une date que personne n'a besoin de croire](/une-date-que-personne-n-a-besoin-de-croire/) le font.

**Les images.** Depuis le 11 décembre, chaque image que nos dépôts publics construisent porte une attestation de provenance (SLSA) : ce condensé a été construit par ce workflow, depuis ce commit, dans cette exécution. Elle est signée par Sigstore avec l'identité de l'exécution elle-même, sans clé à garder, et inscrite dans un journal public. N'importe qui peut la vérifier :

```
$ gh attestation verify oci://ghcr.io/mesa-black/stellar@sha256:… --owner mesa-black
```

Notre déploiement la vérifie avant de mettre une image en ligne. Une image qui ne la porte pas n'est jamais déployée, même quand c'est la faute de Sigstore : son journal a répondu par des erreurs plusieurs fois le 11 décembre. Nous avons ajouté des tentatives, espacées de deux puis cinq minutes, mais pas de contournement. Une seule image n'est pas attestée, celle qui sauvegarde nos coffres : construite dans un dépôt privé, elle ne peut pas l'être avec notre abonnement GitHub. Elle est analysée chaque jour, comme les autres.

**L'historique.** Ce que nous déployons est décrit dans des dépôts Git, et un déploiement est un commit. Ce que nous avons changé, et quand, est dans l'historique ; ce qui est public est vérifiable.

## Ce que nous mesurons chaque jour

Une preuve dit ce qui était vrai à une date. Elle ne dit rien du lendemain. Alors chaque jour, des tâches automatiques regardent nos sites de l'extérieur, comme le ferait n'importe qui, et échouent bruyamment si quelque chose a changé :

- **les journaux de certificats.** Tout certificat délivré pour `mesa.black` doit être inscrit dans des journaux publics (Certificate Transparency), sinon les navigateurs le refusent. Nous les lisons : un certificat qui n'est pas de Let's Encrypt, ou dont la clé n'est pas celle que nos serveurs présentent, est une alerte. C'est ainsi qu'un certificat obtenu à notre place se verrait ;
- **les attestations.** Chaque image en production est revérifiée contre le seul workflow autorisé à la construire ;
- **SSH.** L'offre d'échange de clés du serveur est relue, sans se connecter. Un algorithme de plus que les deux attendus fait échouer la tâche ;
- **les vulnérabilités connues.** Toutes nos images sont analysées (Trivy). Une faille de gravité haute ou critique, pour laquelle un correctif existe, bloque la construction : l'image n'est ni attestée ni déployée. Celles qui tournent sont réanalysées chaque jour, parce qu'une faille publiée demain concerne une image construite hier. La première analyse des trois sites, le 12 décembre, en a trouvé dans trois images sur quatre : 39 en tout, dont deux critiques. Nous les avons corrigées le jour même, avant de poser la barrière, sans quoi elle aurait bloqué notre propre mise en ligne. Caddy, le serveur de ce blog, est désormais recompilé par nos soins : même sa dernière version embarquait deux dépendances vulnérables ;
- **la mémoire du serveur.** Voir plus bas pourquoi.

Et l'[Observatoire](https://observatoire.mesa.black/), qui mesure la cryptographie de sites français, nous mesure en premier, avec les mêmes sondes.

## Ce que rien de cela n'a empêché

Le 11 décembre, nous avons voulu aller plus loin : que le cluster lui-même refuse de lancer une image non attestée. L'outil prévu pour cela, Kyverno, a été vérifié avant d'être installé, la politique testée, et mise en mode « observer seulement » pour ne rien bloquer.

Nos sites ont été indisponibles pendant environ une heure.

Ce n'était pas la politique, c'était l'installation. Ses composants ont rempli la mémoire du serveur, sa base de données interne n'a plus répondu à temps, le cluster a redémarré, et le point d'entrée du trafic a cessé de répondre. Nous avions dit qu'il n'y aurait pas de coupure. Nous avons tout retiré à la main, et la leçon est écrite dans le dépôt de l'infrastructure : rien qui touche tout le cluster n'arrive en production sans avoir été installé ailleurs d'abord, sa mémoire mesurée contre celle que le serveur a de libre. Le mode « observer seulement » protège les applications d'une politique. Il ne protège pas le serveur de l'outil qui l'applique.

Le redémarrage en a révélé une seconde, qui attendait depuis le premier jour : notre résolveur DNS ne pouvait plus démarrer. Sur ce serveur, l'outil WireGuard n'a le droit de lire ses clés que dans un seul dossier, et nous les mettions ailleurs. Il avait toujours fonctionné parce qu'il n'avait jamais redémarré. N'importe quel redémarrage l'aurait arrêté.

Toutes nos signatures étaient valides pendant cette heure-là. Toutes nos déclarations aussi. C'est la limite qu'il faut dire : **une signature prouve qui a dit quoi, et quand. Elle ne prouve pas que c'est vrai, ni que ça le restera.** Une déclaration n'est utile que si quelqu'un la confronte à la réalité, et c'est le rôle des mesures quotidiennes. Aucune d'elles ne regardait la mémoire du serveur. Depuis le 12 décembre, une le fait chaque jour, depuis l'extérieur : un utilisateur dédié, dont la seule clé ne peut rien faire d'autre que lire l'état de la mémoire, et une alerte sous 256 Mo libres. Elle a ses limites, et nous les disons : une mesure par jour ne voit pas un pic entre deux passages, et son heure n'est pas fixe : GitHub, qui la lance, la retarde parfois de plusieurs heures. Elle dit si le serveur avait de la marge à ce moment-là, pas qu'il n'en manquera jamais.

## Mors certa

Le chiffrement post-quantique est l'application la plus directe de la devise.

Un ordinateur quantique capable de casser les courbes elliptiques et RSA n'existe pas aujourd'hui. Personne ne sait quand il existera. Mais une conversation chiffrée enregistrée aujourd'hui pourra être lue ce jour-là, et il suffit pour cela de l'avoir gardée. L'heure est incertaine ; ce qui est enregistré, lui, est certain. C'est pourquoi l'échange de clés de nos sites et de SSH est hybride dès maintenant, et pas le jour où la menace sera confirmée.

Pour les signatures, c'est l'inverse. Une signature n'a pas besoin de rester secrète, elle a besoin de rester crédible. Celle qui sera cassée demain ne vaudra plus rien demain, mais elle aura valu quelque chose hier, à condition de pouvoir prouver qu'elle existait avant. C'est le rôle de l'ancrage dans Bitcoin : une preuve faite uniquement d'empreintes SHA-256, qui résistent bien mieux à un ordinateur quantique que les signatures qu'elles datent. Et c'est pour cela que nos rapports sont signés deux fois, une classique et une post-quantique : le jour où l'une tombe, l'autre tient encore.

La machine est incertaine. L'enregistrement, lui, ne l'est pas, à condition d'avoir été fait avant.

## Une proposition : que chaque site le déclare

Un site qui veut dire à qui signaler une faille a une adresse pour cela, `/.well-known/security.txt`, normalisée en 2022. Il n'en a aucune pour dire ce qu'il protège, combien de temps, et avec quoi.

Depuis le 11 décembre, nos trois sites publient la leur. Depuis le 15, dans un format que nous avons soumis à l'IETF : un Internet-Draft, [draft-nadaud-crypto-declaration](https://datatracker.ietf.org/doc/draft-nadaud-crypto-declaration/), qui propose l'adresse `/.well-known/crypto-declaration.json` :

```
https://mesa.black/.well-known/crypto-declaration.json
https://stellar.mesa.black/.well-known/crypto-declaration.json
https://observatoire.mesa.black/.well-known/crypto-declaration.json
```

Elle dit qui a déclaré quoi, et quand ; les années après lesquelles le site tient la cryptographie classique pour dépréciée, puis pour interdite ; les catégories de données qu'il protège et combien de temps chacune doit rester confidentielle ; et les clés qui signent nos rapports. Le document entier est signé, sous une forme canonique (JCS, RFC 8785) : reformater le fichier ne casse pas la signature, changer une durée la casse. Il l'est deux fois, en Ed25519 et en ML-DSA-65, et les deux signatures sont exigées. Et les clés sont liées au domaine par un enregistrement DNS signé en DNSSEC, `_crypto-declaration` : qui ne contrôle que le serveur web ne peut pas remplacer la déclaration et ses clés ensemble.

```
$ sablier check-declaration mesa.black
  valide : les deux signatures tiennent, et un enregistrement validé
  en DNSSEC lie les clés au domaine
```

Écrire ce format pour d'autres nous a appris quelque chose sur le précédent, `sablier.json`, que nos sites publient depuis le 11 décembre : n'importe qui pouvait le modifier, le signer avec sa propre clé et lire « valide ». Sablier le refuse depuis sa version 0.20. C'est ce que cet article dit des promesses, appliqué à la nôtre : elle ne vaut que si quelqu'un la vérifie.

Elle ne contient pas tout ce que la première partie de cet article énumère. Ce qu'un site négocie (TLS, DNSSEC, en-têtes) se mesure de l'extérieur et n'a pas besoin d'être déclaré ; ce qui ne se voit pas, si. Combien de temps une donnée doit rester secrète, ce que le serveur garde, qui en répond : c'est cela qu'aucune sonde ne peut deviner, et c'est cela qu'une déclaration signée et datée rend vérifiable plus tard, le jour où quelqu'un demandera « qu'aviez-vous promis, et quand ? ».

Nous présentons cette adresse comme une proposition, rien de plus. Un Internet-Draft n'est pas une norme : c'est un document que n'importe qui peut déposer, et que l'IETF archive. Nous l'avons soumis à la discussion ; l'enregistrement de l'adresse auprès de l'IANA (RFC 8615) viendra après. Le format est né dans un outil, le nôtre. S'il doit devenir commun, il faudra qu'il cesse d'être le nôtre, et c'est pour cela qu'il est maintenant écrit ailleurs que dans son code.

La seule idée que nous défendons est plus simple que le format : **un site devrait dire ce qu'il fait, à une adresse connue, sous une forme qu'une machine peut lire, signée par quelqu'un qui en répond, datée par quelqu'un d'autre.** **Pas parce que la déclaration empêchera la panne. Elle ne l'empêchera pas. Mais le jour où elle viendra, et elle viendra, on saura ce qui avait été promis, et depuis quand.**
