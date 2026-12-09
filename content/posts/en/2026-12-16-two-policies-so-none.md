---
title: "Our mail had two policies. So it had none."
standfirst: "Before measuring how the mail of 115 French organisations travels, we looked at our own. Our domain published two anti-spoofing policies instead of one, which amounts to publishing none, and nothing required a server to write to us encrypted. Here is what we found, what we fixed on 8 December, and what is still wrong."
key: deux-politiques-donc-aucune
date: 2026-12-16
slug: two-policies-so-none
---

[Relevé no. 3 of the Post-Quantum Observatory](https://observatoire.mesa.black/releve/3), published today, asks 115 French organisations a simple question: does your mail travel as a sealed letter or as a postcard? Every relevé starts with us, measured with the same tools as everyone else. So for this one we started by looking at our own mail. It was not pretty.

## Three records that protect a domain name

A message that arrives "from" `labs@mesa.black` proves nothing by itself: the sender address is written however one likes, as on a letter. Three records, published in the domain's [DNS](https://observatoire.mesa.black/comprendre#g-dns), let the receiving server check.

- **[SPF](https://observatoire.mesa.black/comprendre#g-spf)** lists the servers allowed to send for the domain.
- **[DKIM](https://observatoire.mesa.black/comprendre#g-dkim)** has each message signed by the server that sends it; the public key is in the DNS.
- **[DMARC](https://observatoire.mesa.black/comprendre#g-dmarc)** says what to do with a message that claims the domain without passing those checks: let it through (`p=none`), send it to spam (`p=quarantine`) or refuse it (`p=reject`). It also says where to send the reports that describe what was received in its name.

Our SPF and DKIM were in order. Our DMARC was not.

## Two policies, so none

Under `_dmarc.mesa.black` there were two DMARC records. One sent the reports to one address, the other to a second. The second had been added in the belief that it helped mail reach our mail provider. It did not: DMARC plays no part in delivering a message, only in what happens to a spoofed one and in sending reports.

The problem is in the standard. [RFC 7489](https://www.rfc-editor.org/rfc/rfc7489#section-6.6.3), which defines DMARC, says that a server finding several records for a domain stops looking, and does not apply DMARC at all. It does not pick the first, nor the strictest: it stops. Two policies are worth zero. Anyone could send a message in the name of `mesa.black`, and the server on the other side had no instruction to refuse it.

There was a second, quieter flaw. When a domain's reports go to an address on *another* domain, that other domain must publish that it accepts them, or servers that follow the standard do not send them. It did not. The second address would never have received anything.

**What we did:** one record, with both report addresses, and the authorisation published on the receiving side. The policy went from nothing to `p=quarantine`. Before that, we checked that both services that write in our name, our mail provider and the one that sends [the Observatory](https://observatoire.mesa.black/)'s newsletter, sign with DKIM for `mesa.black`. Without that check, the newsletter would have gone to spam.

## Nothing required anyone to write to us encrypted

Between two [mail servers](https://observatoire.mesa.black/comprendre#g-mx), encryption is an offer. The sending server asks "do you speak TLS?"; if the answer is yes, the rest is encrypted. That is [STARTTLS](https://observatoire.mesa.black/comprendre#g-starttls). But the question and its answer travel in clear. Someone on the path can erase the "yes", and both servers carry on in clear without noticing. That is the postcard of the relevé.

Two mechanisms let a domain say "deliver to me encrypted only".

- **[DANE](https://observatoire.mesa.black/comprendre#g-dane)** pins the mail server's certificate in the DNS, signed with [DNSSEC](https://observatoire.mesa.black/comprendre#g-dns). Our zone is signed, but DANE is published on the mail servers' own domain, and ours belong to our provider, not to us. That fingerprint is written as 64 characters no one compares by eye: for a website, [Stellar](https://stellar.mesa.black/?lang=en) reads the same record and draws it as a constellation.
- **[MTA-STS](https://observatoire.mesa.black/comprendre#g-mta-sts)** is the one left to us. The domain publishes a policy, on an https site at a fixed address, that lists its mail servers and says whether encryption is required. A DNS record announces that the policy exists.

We had neither, nor **[TLS-RPT](https://observatoire.mesa.black/comprendre#g-tls-rpt)**, the record that says where to send a report when a server failed to deliver to us encrypted.

**What we did:** the MTA-STS policy is served on [`mta-sts.mesa.black`](https://mta-sts.mesa.black/.well-known/mta-sts.txt), by the same server as this blog, and that subdomain answers nothing else. It is in `testing` mode: a sender that honours it reports a failure instead of refusing the message. TLS-RPT sends those reports to an address we read.

One detail of the setup, because it surprised us. We had queried the name `mta-sts.mesa.black` before creating it, to check it did not exist. Quad9's [public resolver](https://observatoire.mesa.black/comprendre#g-resolveur) kept the answer "this name does not exist", as the standard allows, for as long as our zone tells it to: three hours. Cloudflare and Google saw the new name minutes after it was created; Quad9 did not. A sender using it would have found the announcement of the policy, but not the policy.

## The rest, the same day

Two smaller fixes, on this site:

- a [`security.txt`](/.well-known/security.txt) file, in the format of [RFC 9116](https://www.rfc-editor.org/rfc/rfc9116), that says where to report a vulnerability. [The Observatory](https://observatoire.mesa.black/) had [one](https://observatoire.mesa.black/.well-known/security.txt), this blog did not;
- two headers, `Cross-Origin-Opener-Policy` and `Cross-Origin-Resource-Policy`. The first stops a page opened from this site from acting on its window, the second stops another site from embedding what this one serves. [The Observatory](https://observatoire.mesa.black/) had them too.

## What is still wrong

- **MTA-STS does not enforce anything yet.** In `testing` mode, a server writing to us can still do so in clear; we will only learn it from its reports. We will move to `enforce` once a few weeks of reports show no failure. We could not check our provider's mail server certificates ourselves: the port they use is blocked from our workstations.
- **DMARC sends to spam, it does not refuse.** Same reasoning: `p=reject` once the reports show that no legitimate message fails.
- **Our mail is hosted by an American company.** It is therefore subject to the [CLOUD Act](https://observatoire.mesa.black/comprendre#g-cloud-act), under which American courts can demand it, and to section 702 of [FISA](https://observatoire.mesa.black/comprendre#g-fisa), under which American intelligence can collect it, like that of most of the organisations the relevé measures. The relevé holds it against them; it holds it against us too, in the same paragraph.

## What it says about the others

None of this was visible from the inside. Messages arrived, ours went out, no warning showed anywhere. A duplicate DMARC breaks nothing: it switches a protection off in silence. That is exactly the kind of flaw one only finds by looking from the outside, with the same tools as a third party.

That is what relevé no. 3 does for 115 organisations, and the question holds for yours. Three commands are enough to start:

    dig +short TXT _dmarc.your-domain.com
    dig +short TXT _mta-sts.your-domain.com
    dig +short TXT _smtp._tls.your-domain.com

More than one line for the first: you have no DMARC. No line for the next two: nothing requires anyone to write to you encrypted.

## Sources

- **Standards**: [RFC 7489](https://www.rfc-editor.org/rfc/rfc7489) (DMARC, in particular [section 6.6.3](https://www.rfc-editor.org/rfc/rfc7489#section-6.6.3) on multiple records and [section 7.1](https://www.rfc-editor.org/rfc/rfc7489#section-7.1) on reports sent to another domain), [RFC 8461](https://www.rfc-editor.org/rfc/rfc8461) (MTA-STS), [RFC 8460](https://www.rfc-editor.org/rfc/rfc8460) (TLS-RPT), [RFC 9116](https://www.rfc-editor.org/rfc/rfc9116) (`security.txt`).
- **Ours**: [the Observatory's glossary](https://observatoire.mesa.black/comprendre#glossaire) (in French, like the links on terms above), [relevé no. 3](https://observatoire.mesa.black/releve/3) (in French), our [MTA-STS policy](https://mta-sts.mesa.black/.well-known/mta-sts.txt), and [this site's cryptographic inventory](/en/audit/report.html).
