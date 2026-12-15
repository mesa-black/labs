---
title: "Mors certa, hora incerta"
standfirst: "\"Death is certain, its hour is not.\" That holds for a server, a key, an algorithm. Here is what our three sites declare about their security, what they prove, what we measure every day, and the one-hour outage none of it prevented. Then a proposal: that every site publish, at a known address, a signed and dated declaration of what it does."
key: mors-certa-hora-incerta
date: 2027-01-06
slug: mors-certa-hora-incerta
---

Old sundials often carried a motto. One of the most common is *Mors certa, hora incerta*: death is certain, its hour is not.

It applies word for word to what we do. Our server will fail: it is alone, with one processor and two gigabytes of memory. Our keys will be replaced, lost or stolen. The algorithms that protect our traffic today will be broken, by a quantum computer or by a discovery nobody expects. None of this is a hypothesis. Only the date is missing.

There are two ways to take it. Wait to know the hour before acting, and it will be too late. Or act as if it were tomorrow, and record every day what is true, so as to be able to prove it the day it no longer is. This piece describes the second, as we apply it to `mesa.black`, `stellar.mesa.black` and `observatoire.mesa.black`: what works, what does not work yet, and what broke.

## What our sites declare

A site already declares a great deal without being asked, in places few people look: its DNS records, the headers of its responses, the TLS handshake. All of it can be read from outside, without an account and without taking our word for it.

**The name.** The `mesa.black` zone is signed (DNSSEC). Each site publishes the fingerprint of its key in our signed DNS zone (a `TLSA` record, what is called [DANE](https://observatoire.mesa.black/comprendre#g-dane)): a resolver that asks for it can check that it really comes from us. It is updated within five minutes of a renewal. A `CAA` record says who may issue us a certificate: one Let's Encrypt account, ours.

```
$ dig +short TLSA _443._tcp.mesa.black
3 1 1 930FBC5F41FA6154ABB0404F95AFE5E57CF52EF691436A67B0AB4702 BE2EBEA7
```

**The connection.** TLS 1.3 only. The key exchange your browser negotiates with us, if it knows it, is `X25519MLKEM768`: one half classical, one half post-quantum. [What your machine sees](/en/what-your-machine-sees/) explains how to check it from your own browser. HSTS, and `mesa.black` is in the browsers' preload list with its subdomains: a cleartext connection is never attempted.

**The page.** A strict Content Security Policy on all three sites: nothing runs or loads that does not come from us, and on the Observatoire every script carries a single-use token. The browser permissions we do not need (camera, microphone, location, payment) are refused in advance.

**The contact.** A `security.txt` file (RFC 9116) on each of the three sites, saying whom to report a vulnerability to.

**The mail.** A single anti-spoofing policy (DMARC) since 8 December, set to `reject`: a message claiming to come from us that our servers did not send must be refused, not merely filed as spam. A transport encryption policy (MTA-STS) set to `enforce`: a server that honours it refuses to deliver a message to us unless it can do so encrypted, to one of our declared servers. And failure reports (TLS-RPT), which tell us when that happens. [Our mail had two policies](/en/two-policies-so-none/) tells how we got there.

**Access to the server.** SSH now accepts only two key exchanges, both hybrid post-quantum: `mlkem768x25519-sha256` and `sntrup761x25519-sha512`. A client that knows neither no longer connects. We found out by reading our own server's offer: it proposed them first, but the client chooses, and the Mac's chose a classical curve.

**What we keep.** Each site says what its server keeps, and for how long: this blog's [legal notice](/en/legal/), [Stellar's](https://stellar.mesa.black/legal), the Observatoire's [privacy page](https://observatoire.mesa.black/confidentialite). Stellar also says what your browser keeps, and gives a button to erase it.

**The DNS we use.** Our own resolver, whose rules, five lines, are public and dated [on GitHub](https://github.com/mesa-black/resolver). [Silence is not an answer](/en/silence-is-not-an-answer/) says why.

None of this is rare. What is rare is being able to prove it, and knowing the day it stops being true.

## What we prove

An unsigned declaration is a sentence. A signed sentence says who wrote it. A sentence signed, and dated by someone other than us, also says when.

**Reports and declarations.** Each site publishes the inventory of its own cryptography, produced by [Sablier](https://github.com/mesa-black/sablier): signed twice (Ed25519 and ML-DSA-65, post-quantum), dated by three timestamping authorities and anchored in Bitcoin through OpenTimestamps. We do not explain how again here: [A signature proves who and what. Never when.](/en/when/) and [A date nobody has to believe](/en/a-date-nobody-has-to-believe/) do.

**Images.** Since 11 December, every image our public repositories build carries a provenance attestation (SLSA): this digest was built by this workflow, from this commit, in this run. It is signed through Sigstore with the run's own identity, with no key to keep, and written to a public log. Anybody can check it:

```
$ gh attestation verify oci://ghcr.io/mesa-black/stellar@sha256:… --owner mesa-black
```

Our deployment checks it before putting an image online. An image without one is never deployed, even when Sigstore is at fault: its log answered with errors several times on 11 December. We added retries, two and then five minutes apart, but no bypass. Only one image is not attested, the one that backs up our vaults: built in a private repository, it cannot be on our GitHub plan. It is scanned every day, like the others.

**History.** What we deploy is described in Git repositories, and a deployment is a commit. What we changed, and when, is in the history; what is public can be checked.

## What we measure every day

A proof says what was true on a date. It says nothing about the next day. So every day, automated jobs look at our sites from outside, as anybody could, and fail loudly if something has changed:

- **certificate logs.** Every certificate issued for `mesa.black` must be written to public logs (Certificate Transparency), or browsers refuse it. We read them: a certificate not from Let's Encrypt, or whose key is not the one our servers present, is an alert. That is how a certificate obtained in our name would show up;
- **attestations.** Every image in production is checked again against the one workflow allowed to build it;
- **SSH.** The server's key exchange offer is read again, without logging in. One algorithm beyond the two expected fails the job;
- **known vulnerabilities.** All our images are scanned (Trivy). A high or critical vulnerability with a published fix stops the build: the image is neither attested nor deployed. Those running are scanned again every day, because a flaw published tomorrow concerns an image built yesterday. The first scan of the three sites, on 12 December, found some in three images out of four: 39 in all, two of them critical. We fixed them the same day, before putting up the barrier, or it would have blocked our own release. Caddy, this blog's server, is now compiled by us: even its latest release shipped two vulnerable dependencies;
- **the server's memory.** See below for why.

And the [Observatoire](https://observatoire.mesa.black/), which measures the cryptography of French sites, measures us first, with the same probes.

## What none of it prevented

On 11 December we wanted to go further: have the cluster itself refuse to run an unattested image. The tool meant for that, Kyverno, was checked before being installed, the policy tested, and set to "observe only" so as to block nothing.

Our sites were down for about an hour.

It was not the policy, it was the installation. Its components filled the server's memory, its internal database stopped answering in time, the cluster restarted, and the traffic entry point stopped answering. We had said there would be no outage. We removed everything by hand, and the lesson is written in the infrastructure repository: nothing that touches the whole cluster reaches production without being installed elsewhere first, its memory measured against what the server has free. "Observe only" protects the applications from a policy. It does not protect the server from the tool that applies it.

The restart revealed a second failure, one that had been waiting since day one: our DNS resolver could no longer start. On this server, the WireGuard tool may read its keys from one directory only, and we were putting them elsewhere. It had always worked because it had never restarted. Any restart would have stopped it.

All our signatures were valid during that hour. All our declarations too. That is the limit that has to be stated: **a signature proves who said what, and when. It does not prove that it is true, nor that it will stay true.** A declaration is only useful if someone checks it against reality, and that is the job of the daily measurements. None of them looked at the server's memory. Since 12 December, one does, every day, from outside: a dedicated user whose only key can do nothing but read the state of the memory, and an alert below 256 MB free. It has its limits, and we state them: one measurement a day does not see a spike between two runs, and its hour is not fixed: GitHub, which starts it, sometimes delays it by several hours. It says whether the server had room to spare at that moment, not that it will never run short.

## Mors certa

Post-quantum encryption is the most direct application of the motto.

A quantum computer able to break elliptic curves and RSA does not exist today. Nobody knows when it will. But an encrypted conversation recorded today can be read on that day, and all it takes is to have kept it. The hour is uncertain; what is recorded is certain. That is why the key exchange of our sites and of SSH is hybrid now, and not on the day the threat is confirmed.

For signatures, it is the other way round. A signature does not need to stay secret, it needs to stay credible. One broken tomorrow will be worth nothing tomorrow, but it will have been worth something yesterday, provided one can prove it existed before. That is the role of the Bitcoin anchoring: a proof made only of SHA-256 hashes, which hold up far better against a quantum computer than the signatures they date. And that is why our reports are signed twice, once classically and once post-quantum: the day one falls, the other still holds.

The machine is uncertain. The record is not, provided it was made before.

## A proposal: that every site declare it

A site that wants to say whom to report a vulnerability to has an address for it, `/.well-known/security.txt`, standardised in 2022. It has none to say what it protects, for how long, and with what.

Since 11 December, our three sites publish theirs. Since the 15th, in a format we have submitted to the IETF: an Internet-Draft, [draft-nadaud-crypto-declaration](https://datatracker.ietf.org/doc/draft-nadaud-crypto-declaration/), which proposes the address `/.well-known/crypto-declaration.json`:

```
https://mesa.black/.well-known/crypto-declaration.json
https://stellar.mesa.black/.well-known/crypto-declaration.json
https://observatoire.mesa.black/.well-known/crypto-declaration.json
```

It says who declared what, and when; the years after which the site holds classical cryptography deprecated, then disallowed; the categories of data it protects and how long each must stay confidential; and the keys that sign our reports. The whole document is signed, in a canonical form (JCS, RFC 8785): reformatting the file does not break the signature, changing a duration does. It is signed twice, with Ed25519 and with ML-DSA-65, and both signatures are required. And the keys are bound to the domain by a DNSSEC-signed record, `_crypto-declaration`: whoever controls only the web server cannot replace the declaration and its keys together.

```
$ sablier check-declaration mesa.black
  valid: both signatures hold, and a DNSSEC-validated record binds
  the keys to the domain
```

Writing this format down for others taught us something about the previous one, `sablier.json`, which our sites have published since 11 December: anybody could change it, sign it with a key of their own and read "valid". Sablier refuses that since version 0.20. It is what this piece says about promises, applied to ours: it is only worth something if somebody checks it.

It does not contain everything the first part of this piece lists. What a site negotiates (TLS, DNSSEC, headers) is measured from outside and does not need declaring; what cannot be seen does. How long a piece of data must stay secret, what the server keeps, who answers for it: that is what no probe can guess, and that is what a signed and dated declaration makes checkable later, the day someone asks "what had you promised, and when?".

We present this address as a proposal, nothing more. An Internet-Draft is not a standard: it is a document anybody can submit, and that the IETF archives. We have put it up for discussion; registering the address with IANA (RFC 8615) comes after. The format was born in one tool, ours. If it is to become common, it will have to stop being ours, which is why it is now written down somewhere other than in its code.

The only idea we defend is simpler than the format: **a site should say what it does, at a known address, in a form a machine can read, signed by someone who answers for it, dated by someone else.** **Not because the declaration will prevent the outage. It will not. But the day it comes, and it will come, we will know what had been promised, and since when.**
