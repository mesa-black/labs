---
title: "Le faux Ameli passait toutes les vérifications"
standfirst: "Le 16 décembre, un message « Ameli » nous annonçait qu'une somme nous attendait. Il était signé, venait des vrais serveurs d'une vraie entreprise, et passait DMARC. Ce qui le trahissait, aucune messagerie ne le regardait : le nom affiché, et la façon dont il était écrit. Nous avons appris à Facteur à le lire."
key: le-faux-ameli
date: 2026-12-21
slug: le-faux-ameli
---

Le 16 décembre au matin, un message est arrivé dans une de nos boîtes : « InfosAmeli — Une somme liée à votre dossier est en attente ». Le logo, les couleurs, la mise en page de l'Assurance Maladie, un bouton « Consulter mon dossier ». Le genre de message que tout le monde a déjà reçu. Celui-ci avait une particularité : rien, techniquement, ne le distinguait d'un vrai.

## Il passait toutes les vérifications

Dans [l'article de la semaine dernière](/deux-politiques-donc-aucune/), nous expliquions les trois enregistrements qui protègent un nom de domaine : SPF, DKIM et DMARC. Ce message les passait tous. Le serveur qui l'a reçu l'a écrit lui-même dans ses en-têtes : `dmarc=pass`.

Il ne venait pas d'un serveur de fraudeur. Il venait des vrais serveurs d'envoi d'une clinique américaine, par son vrai prestataire d'emailing, signé avec sa vraie clé. Un compte d'envoi piraté, très probablement : le fraudeur n'a pas usurpé le domaine de la clinique, il s'en est servi.

DMARC a donc fait exactement ce qu'on lui demande. Il garantit que le domaine affiché dans l'adresse, ici celui de la clinique, n'a pas été usurpé. Il ne dit rien du **nom** qui précède l'adresse, ce « InfosAmeli » que chacun peut écrire comme il veut. Or c'est ce nom que les messageries affichent en grand, et l'adresse qu'elles cachent.

## lnfosAmeIi

Nous avons voulu repérer ces messages automatiquement : comparer le nom affiché aux marques souvent imitées, et vérifier que le domaine qui envoie est bien celui de la marque. Ameli écrit depuis `ameli.fr` et `assurance-maladie.fr` ; un « Ameli » qui écrit depuis le domaine d'une clinique américaine ment.

Le premier essai n'a rien trouvé. Le nom n'était pas « InfosAmeli ». C'était **« lnfosAmeIi »** : un l minuscule à la place du I majuscule du début, un I majuscule à la place du l minuscule de la fin. À l'écran, dans la plupart des polices, les deux mots sont identiques. Pour un filtre qui cherche « Ameli », ils n'ont rien en commun.

Ce n'est pas un hasard : c'est fait pour passer les filtres par mots-clés, ceux des messageries comme le nôtre.

## Ce que fait Facteur

[Facteur](https://facteur.mesa.black/) lisait déjà les rapports DMARC qu'on reçoit sur son propre domaine. Depuis sa [version 0.2.0](https://github.com/mesa-black/facteur/releases/tag/v0.2.0), il lit aussi le courrier qu'on reçoit, avec une commande, `facteur sender`. Elle lit les en-têtes d'un message, jamais son contenu, et répond :

```
De : lnfosAmeIi <contact@m.example.com>
  receiver.example a vérifié le domaine m.example.com : DMARC pass.
  ✗ Le nom imite Ameli avec des lettres trompeuses : lnfosAmeIi.
  ✗ Se présente comme Ameli, mais écrit depuis m.example.com.
    Ameli écrit depuis ameli.fr, assurance-maladie.fr.
```

Il compare les noms tels qu'on les lit, pas lettre par lettre : I, l, i, 1 et | se valent, O et 0 aussi, « rn » vaut « m », et les lettres cyrilliques ou grecques qui ressemblent aux latines sont ramenées à elles. Un nom qui ne ressemble à « Ameli » qu'une fois ces lettres confondues est un nom déguisé, et c'est un signal à lui seul : personne n'écrit son propre nom avec un l à la place du I.

Il connaît une vingtaine de marques souvent imitées en France, avec les domaines depuis lesquels elles écrivent vraiment : l'Assurance Maladie, les impôts, l'ANTAI, la CAF, La Poste, les transporteurs, Amazon, PayPal, Netflix, Apple, Microsoft… La liste est un simple fichier, et on peut y ajouter les siennes. Elle laisse de côté, exprès, les marques dont le domaine est aussi une boîte grand public (`orange.fr`, `laposte.net`, `icloud.com`, `gmail.com`) : n'importe qui peut y avoir une adresse, et l'alerte n'aurait pas de sens.

Le verdict DMARC, lui, Facteur ne le refait pas : il lit celui que votre propre fournisseur a écrit en tête du message, et ignore ceux qu'un expéditeur aurait glissés plus bas.

Dans Apple Mail, une règle « Tous les messages » lance Facteur sur chaque message qui arrive, et passe en rouge ceux qui empruntent une identité. Depuis qu'elle tourne chez nous, elle a passé en rouge le faux Ameli, et aucun vrai message.

## Ce que ça ne règle pas

Une marque que la liste ne connaît pas passe inaperçue. Un fraudeur qui imite votre banque régionale, ou un fournisseur que personne n'a pensé à ajouter, ne déclenchera rien. Facteur réduit la ruse ; il ne l'abolit pas.

La liste, elle, est ouverte. Une marque oubliée, un domaine qui manque : proposez-les sur GitHub, par une pull request sur [`brands.txt`](https://github.com/mesa-black/facteur/blob/main/brands.txt). Le [guide de contribution](https://github.com/mesa-black/facteur/blob/main/CONTRIBUTING.md) dit ce qu'une ligne contient et quelle source donner pour chaque domaine. Et Apple Mail n'est qu'un début : Thunderbird et Outlook sont en route.

Le geste qui marche à tous les coups reste le plus simple : avant de cliquer, regarder le domaine de l'adresse, pas le nom. Les messageries le cachent ; il suffit souvent de cliquer sur le nom pour le voir.

Et deux gestes utiles quand on en reçoit un :

- le signaler sur [signal-spam.fr](https://www.signal-spam.fr) ou [phishing-initiative.fr](https://phishing-initiative.fr), pour que le lien soit bloqué plus vite dans les navigateurs ;
- prévenir l'entreprise dont le compte a servi. Son adresse est publique : c'est celle que son propre enregistrement DMARC désigne pour recevoir les rapports (`rua=`). Ce matin-là, une clinique américaine envoyait de faux messages Ameli sans le savoir.

Facteur est libre (licence MIT), sans réseau, et tourne sur macOS, Linux et Windows : [facteur.mesa.black](https://facteur.mesa.black/).
