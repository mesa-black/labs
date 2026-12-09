---
title: "Legal notice and privacy"
standfirst: "Who publishes this blog, where it is hosted, what the server keeps of your visit, and who else receives what."
key: legal
slug: legal
updated: 2026-12-09
---

## Publisher

BLACKMESA, a French *société par actions simplifiée* (simplified joint-stock company) with a share capital of €1, registered in the French national business register (Registre national des entreprises) under SIREN 982 207 466, with its registered office at 9 rue des Colonnes, 75002 Paris, France. EU VAT number: FR60 982 207 466.

Director of publication: Jérôme Nadaud, president. Contact: [hello@mesa.black](mailto:hello@mesa.black), or by post to BlackMesa, 9 rue des Colonnes, 75002 Paris, France.

## Host

OVH SAS (OVHcloud), 2 rue Kellermann, 59100 Roubaix, France. SIREN 424 761 419. The server is in France.

## Source code

This blog's code is public, under the MIT licence: [github.com/mesa-black/labs](https://github.com/mesa-black/labs). BlackMesa's other projects are too, at [github.com/mesa-black](https://github.com/mesa-black).

## What the server keeps

No cookies, no audience measurement, no script or font from anywhere else: everything a page loads comes from this site. The server's entry point (Traefik) writes one line per request: the time, the address of the page asked for, the response and how long it took. **Never your IP address**, nor anything else that identifies you. These lines are there to diagnose an outage. They are neither archived nor sent anywhere: the server keeps at most 50 MB of them and deletes the oldest beyond that, which comes to a few weeks at the current rate.

## Who receives what

| Third party | What for | What it receives | When |
|---|---|---|---|
| OVH SAS (France) | Hosting | Connections to the site | Always |
| Gandi (France) | Domain name, DNS | DNS queries for mesa.black, sent by your resolver | Always |
| Apple iCloud (United States, CLOUD Act and FISA) | Receiving our mail | The messages you write to us | If you write to an @mesa.black address |
| GitHub (United States) | Source code, vulnerability reports | Whatever you post there | If you go there |
| Certum (Poland), GlobalSign (Belgium), DigiCert (United States) | Timestamping the cryptographic inventory | A SHA-256 digest of our files, nothing about you | At each seal |
| OpenTimestamps calendars | Anchoring in Bitcoin | A digest of our files, nothing about you | At each seal |

None of them receives a cookie, an identifier or a profile of you: there are none.

## Your rights

This site keeps nothing about you: no account, no sign-up, no IP address. So there is nothing of yours to look up, correct or erase. If you have written to us, you can ask to see, correct or erase your message by writing to [hello@mesa.black](mailto:hello@mesa.black) or to BlackMesa, 9 rue des Colonnes, 75002 Paris, France. You can also complain to the [CNIL](https://www.cnil.fr/en), the French data protection authority.

## Security

To report a vulnerability: the [`/.well-known/security.txt`](/.well-known/security.txt) file, in the RFC 9116 format, which points to private reporting on GitHub. The site also publishes its [cryptographic inventory](/audit/en/report.html), signed and timestamped by Sablier.
