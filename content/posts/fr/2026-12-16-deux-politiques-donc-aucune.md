---
title: "Notre courrier avait deux politiques. Donc aucune."
standfirst: "Avant de mesurer comment voyage le courrier de 115 organisations françaises, nous avons regardé le nôtre. Notre domaine publiait deux politiques anti-usurpation au lieu d'une, ce qui revient à n'en publier aucune, et rien n'obligeait un serveur à nous écrire chiffré. Voici ce que nous avons trouvé, ce que nous avons corrigé le 8 décembre, et ce qui ne va toujours pas."
key: deux-politiques-donc-aucune
date: 2026-12-16
slug: deux-politiques-donc-aucune
---

Le [relevé n° 3 de l'Observatoire post-quantique](https://observatoire.mesa.black/releve/3), publié aujourd'hui, pose une question simple à 115 organisations françaises : votre courrier voyage-t-il en lettre scellée ou en carte postale ? Chaque relevé commence par nous, mesurés avec les mêmes outils que les autres. Pour celui-ci, nous avons donc commencé par regarder notre propre courrier. Ce n'était pas joli.

## Trois enregistrements qui protègent un nom de domaine

Un courriel qui arrive « de » `labs@mesa.black` ne prouve rien par lui-même : l'adresse d'expédition s'écrit comme on veut, comme celle d'une lettre. Trois enregistrements, publiés dans le [DNS](https://observatoire.mesa.black/comprendre#g-dns) du domaine, permettent au serveur qui reçoit de vérifier.

- **[SPF](https://observatoire.mesa.black/comprendre#g-spf)** liste les serveurs autorisés à envoyer pour le domaine.
- **[DKIM](https://observatoire.mesa.black/comprendre#g-dkim)** fait signer chaque message par le serveur qui l'envoie ; la clé publique est dans le DNS.
- **[DMARC](https://observatoire.mesa.black/comprendre#g-dmarc)** dit quoi faire d'un message qui se réclame du domaine sans passer ces vérifications : le laisser passer (`p=none`), le mettre en indésirables (`p=quarantine`) ou le refuser (`p=reject`). Il dit aussi à qui envoyer les rapports qui décrivent ce qui a été reçu en son nom.

Nos SPF et DKIM étaient en ordre. Notre DMARC, non.

## Deux politiques, donc aucune

Sous `_dmarc.mesa.black`, il y avait deux enregistrements DMARC. L'un envoyait les rapports à une adresse, l'autre à une seconde. Le second avait été ajouté en pensant qu'il servait à faire arriver le courrier chez notre hébergeur de messagerie. Il ne servait pas à ça : DMARC ne joue aucun rôle dans l'acheminement d'un message, seulement dans le sort d'un message usurpé et dans l'envoi des rapports.

Le problème est dans la norme. La [RFC 7489](https://www.rfc-editor.org/rfc/rfc7489#section-6.6.3), qui définit DMARC, prévoit qu'un serveur qui trouve plusieurs enregistrements pour un domaine abandonne la recherche, et n'applique pas DMARC du tout. Elle ne choisit pas le premier, ni le plus strict : elle s'arrête. Deux politiques valent donc zéro. N'importe qui pouvait envoyer un message au nom de `mesa.black`, et le serveur d'en face n'avait aucune consigne pour le refuser.

Il y avait un second défaut, plus discret. Quand les rapports d'un domaine partent vers une adresse d'un *autre* domaine, cet autre domaine doit publier qu'il les accepte, faute de quoi les serveurs qui respectent la norme ne les envoient pas. Ce n'était pas le cas. La seconde adresse n'aurait donc jamais rien reçu.

**Ce que nous avons fait :** un seul enregistrement, avec les deux adresses de rapport, et l'autorisation publiée côté destinataire. La politique est passée de rien à `p=quarantine`. Avant de le faire, nous avons vérifié que les deux services qui écrivent en notre nom, notre messagerie et celui qui envoie la lettre de [l'Observatoire](https://observatoire.mesa.black/), signent bien en DKIM pour `mesa.black`. Sans cette vérification, la lettre de l'Observatoire serait partie en indésirables.

## Rien n'obligeait à nous écrire chiffré

Entre deux [serveurs de courrier](https://observatoire.mesa.black/comprendre#g-mx), le chiffrement est une proposition. Le serveur qui envoie demande « parles-tu TLS ? » ; si la réponse est oui, la suite est chiffrée. C'est [STARTTLS](https://observatoire.mesa.black/comprendre#g-starttls). Mais cette question et sa réponse circulent en clair. Quelqu'un placé sur le trajet peut effacer le « oui », et les deux serveurs continuent en clair sans s'en rendre compte. C'est la carte postale du relevé.

Deux mécanismes permettent à un domaine de dire « ne me livrez que chiffré ».

- **[DANE](https://observatoire.mesa.black/comprendre#g-dane)** épingle le certificat du serveur dans le DNS, signé en [DNSSEC](https://observatoire.mesa.black/comprendre#g-dns). Notre zone est signée, mais DANE se publie sur le domaine des serveurs de courrier, et les nôtres appartiennent à notre hébergeur, pas à nous. Cette empreinte s'écrit en 64 caractères que personne ne compare à l'œil : pour un site web, [Stellar](https://stellar.mesa.black/?lang=fr) lit le même enregistrement et le dessine en constellation.
- **[MTA-STS](https://observatoire.mesa.black/comprendre#g-mta-sts)** est celui qui nous restait. Le domaine publie une politique, sur un site en https à une adresse fixe, qui liste ses serveurs de courrier et dit si le chiffrement est exigé. Un enregistrement DNS annonce que cette politique existe.

Nous n'avions ni l'un ni l'autre, ni **[TLS-RPT](https://observatoire.mesa.black/comprendre#g-tls-rpt)**, l'enregistrement qui dit où envoyer un rapport quand un serveur n'a pas réussi à nous livrer chiffré.

**Ce que nous avons fait :** la politique MTA-STS est servie sur [`mta-sts.mesa.black`](https://mta-sts.mesa.black/.well-known/mta-sts.txt), par le même serveur que ce blog, et ce sous-domaine ne répond rien d'autre. Elle est en mode `testing` : un expéditeur qui la respecte nous signale un échec au lieu de refuser le message. TLS-RPT envoie ces signalements à une adresse que nous lisons.

Un détail de mise en place, parce qu'il nous a surpris. Nous avions interrogé le nom `mta-sts.mesa.black` avant de le créer, pour vérifier qu'il n'existait pas. Le [résolveur public](https://observatoire.mesa.black/comprendre#g-resolveur) de Quad9 a retenu la réponse « ce nom n'existe pas », comme la norme l'y autorise, pour la durée que notre zone lui indique : trois heures. Cloudflare et Google voyaient le nouveau nom quelques minutes après sa création ; Quad9, non. Un expéditeur qui passe par lui aurait trouvé l'annonce de la politique, mais pas la politique.

## Le reste, le même jour

Deux corrections plus petites, sur ce site :

- un fichier [`security.txt`](/.well-known/security.txt), au format de la [RFC 9116](https://www.rfc-editor.org/rfc/rfc9116), qui dit où signaler une faille. [L'Observatoire](https://observatoire.mesa.black/) en avait [un](https://observatoire.mesa.black/.well-known/security.txt), pas ce blog ;
- deux en-têtes, `Cross-Origin-Opener-Policy` et `Cross-Origin-Resource-Policy`. Le premier empêche une page ouverte depuis ce site d'agir sur sa fenêtre, le second empêche un autre site d'intégrer ce que celui-ci sert. [L'Observatoire](https://observatoire.mesa.black/) les avait aussi.

## Ce qui ne va toujours pas

- **MTA-STS n'impose encore rien.** En mode `testing`, un serveur qui nous écrit peut toujours le faire en clair ; nous le saurons seulement par ses rapports. Nous passerons en mode `enforce` quand quelques semaines de rapports n'auront signalé aucun échec. Nous n'avons pas pu vérifier nous-mêmes les certificats des serveurs de courrier de notre hébergeur : le port qu'ils utilisent est bloqué depuis nos postes de travail.
- **DMARC met en indésirables, il ne refuse pas.** Même raisonnement : `p=reject` quand les rapports auront montré qu'aucun message légitime n'échoue.
- **Notre courrier est hébergé par une entreprise américaine.** Il est donc soumis au [CLOUD Act](https://observatoire.mesa.black/comprendre#g-cloud-act), qui permet à la justice américaine de l'exiger, et à la section 702 du [FISA](https://observatoire.mesa.black/comprendre#g-fisa), qui permet au renseignement américain de le collecter, comme celui de la plupart des organisations que le relevé mesure. Le relevé le reproche aux autres ; il nous le reproche aussi, dans le même paragraphe.

## Ce que ça dit des autres

Rien de tout cela n'était visible de l'intérieur. Les messages arrivaient, les nôtres partaient, aucune alerte ne s'affichait nulle part. Un DMARC en double ne casse rien : il désactive une protection en silence. C'est précisément le genre de défaut qu'on ne trouve qu'en regardant de l'extérieur, avec les mêmes outils qu'un tiers.

C'est ce que fait le relevé n° 3 pour 115 organisations, et la question vaut pour la vôtre. Trois commandes suffisent à commencer :

    dig +short TXT _dmarc.votre-domaine.fr
    dig +short TXT _mta-sts.votre-domaine.fr
    dig +short TXT _smtp._tls.votre-domaine.fr

Plus d'une ligne à la première : vous n'avez pas de DMARC. Aucune ligne aux deux suivantes : rien n'oblige à vous écrire chiffré.

## Sources

- **Normes** : [RFC 7489](https://www.rfc-editor.org/rfc/rfc7489) (DMARC, et en particulier [la section 6.6.3](https://www.rfc-editor.org/rfc/rfc7489#section-6.6.3) pour les enregistrements multiples et [la section 7.1](https://www.rfc-editor.org/rfc/rfc7489#section-7.1) pour les rapports vers un autre domaine), [RFC 8461](https://www.rfc-editor.org/rfc/rfc8461) (MTA-STS), [RFC 8460](https://www.rfc-editor.org/rfc/rfc8460) (TLS-RPT), [RFC 9116](https://www.rfc-editor.org/rfc/rfc9116) (`security.txt`).
- **Chez nous** : [le glossaire de l'Observatoire](https://observatoire.mesa.black/comprendre#glossaire), [le relevé n° 3](https://observatoire.mesa.black/releve/3), notre [politique MTA-STS](https://mta-sts.mesa.black/.well-known/mta-sts.txt), et [l'inventaire cryptographique de ce site](/audit/report.html).
