---
title: "The fake Ameli passed every check"
standfirst: "On 16 December, a message from “Ameli”, France's national health insurance, told us a sum was waiting for us. It was signed, came from the real servers of a real company, and passed DMARC. What gave it away, no mail client looked at: the name it showed, and the way that name was spelled. We taught Facteur to read it."
key: le-faux-ameli
date: 2026-12-21
slug: the-fake-ameli
---

On the morning of 16 December, a message arrived in one of our mailboxes: “InfosAmeli — Une somme liée à votre dossier est en attente”, a sum linked to your file is pending. The logo, colours and layout of Ameli, France's national health insurance, and a button to “view my file”. The kind of message everyone has received. This one had one peculiarity: nothing, technically, told it apart from a real one.

## It passed every check

In [last week's piece](/en/two-policies-so-none/), we explained the three records that protect a domain name: SPF, DKIM and DMARC. This message passed all three. The server that received it said so itself, in its headers: `dmarc=pass`.

It did not come from a fraudster's server. It came from the real sending servers of an American clinic, through its real emailing provider, signed with its real key. Most likely a hacked sending account: the fraudster did not spoof the clinic's domain, he used it.

DMARC did exactly what it is asked to do. It guarantees that the domain in the address, here the clinic's, was not spoofed. It says nothing of the **name** before the address, that “InfosAmeli” anyone can write as they please. And that name is what mail clients show in large, while they hide the address.

## lnfosAmeIi

We wanted to catch these messages automatically: compare the name shown with brands that are often imitated, and check that the sending domain is the brand's. Ameli writes from `ameli.fr` and `assurance-maladie.fr`; an “Ameli” writing from an American clinic's domain is lying.

The first try found nothing. The name was not “InfosAmeli”. It was **“lnfosAmeIi”**: a lowercase l for the capital I at the start, a capital I for the lowercase l at the end. On screen, in most fonts, the two words look the same. To a filter looking for “Ameli”, they have nothing in common.

That is no accident: it is made to get past keyword filters, mail clients' and ours alike.

## What Facteur does

[Facteur](https://facteur.mesa.black/en/) already read the DMARC reports one receives about one's own domain. Since its [version 0.2.0](https://github.com/mesa-black/facteur/releases/tag/v0.2.0), it also reads the mail one receives, with a command, `facteur sender`. It reads a message's headers, never its content, and answers:

```
From: lnfosAmeIi <contact@m.example.com>
  receiver.example checked the domain m.example.com: DMARC pass.
  ✗ The name imitates Ameli with look-alike letters: lnfosAmeIi.
  ✗ Claims to be Ameli, but writes from m.example.com.
    Ameli writes from ameli.fr, assurance-maladie.fr.
```

It compares names as they read, not letter by letter: I, l, i, 1 and | count as one, so do O and 0, “rn” counts as “m”, and Cyrillic or Greek letters drawn like Latin ones are read as those. A name that looks like “Ameli” only once these letters are confused is a disguised name, and that is a signal in itself: nobody spells their own name with an l for an I.

It knows about twenty brands often imitated in France, with the domains they really write from: the health insurance, the tax office, the traffic-fines agency, family benefits, La Poste, carriers, Amazon, PayPal, Netflix, Apple, Microsoft… The list is a plain file, and you can add your own. It leaves out, on purpose, brands whose domain is also a public mailbox (`orange.fr`, `laposte.net`, `icloud.com`, `gmail.com`): anybody can hold an address there, and the alarm would mean nothing.

The DMARC verdict, Facteur does not redo: it reads the one your own provider wrote at the top of the message, and ignores any a sender might have slipped in lower down.

In Apple Mail, an “Every Message” rule runs Facteur on each message that arrives, and turns red those that borrow an identity. Since it has been running here, it has turned the fake Ameli red, and no real message.

## What it does not solve

A brand the list does not know passes unnoticed. A fraudster imitating your regional bank, or a supplier nobody thought of adding, triggers nothing. Facteur narrows the trick; it does not end it.

The list, though, is open. A brand left out, a domain missing: propose them on GitHub, with a pull request on [`brands.txt`](https://github.com/mesa-black/facteur/blob/main/brands.txt). The [contribution guide](https://github.com/mesa-black/facteur/blob/main/CONTRIBUTING.md) says what a line holds and which source to give for each domain. And Apple Mail is only a start: Thunderbird and Outlook are on the way.

The gesture that always works is still the simplest: before clicking, look at the address's domain, not the name. Mail clients hide it; clicking on the name is often enough to see it.

And two useful gestures when one arrives:

- report it (in France, on [signal-spam.fr](https://www.signal-spam.fr) or [phishing-initiative.fr](https://phishing-initiative.fr)), so that the link is blocked sooner in browsers;
- warn the company whose account was used. Its address is public: the one its own DMARC record names to receive reports (`rua=`). That morning, an American clinic was sending fake Ameli messages without knowing it.

Facteur is free software (MIT licence), works offline, and runs on macOS, Linux and Windows: [facteur.mesa.black](https://facteur.mesa.black/en/).
