---
title: "Un silencio no es una respuesta"
standfirst: "El 8 de diciembre, un resolvedor DNS público no nos devolvió nada, y creímos que guardaba en memoria un nombre que aún no existía. No respondía en absoluto: Quad9 dejó Francia el 24 de noviembre antes que obedecer una orden de bloqueo. Lo que leímos mal, lo que dice de verdad un resolvedor, y el que acabamos montando nosotros mismos."
key: un-silence-n-est-pas-une-reponse
date: 2026-12-10
slug: un-silencio-no-es-una-respuesta
---

El 8 de diciembre poníamos en marcha la política de cifrado de nuestro correo, tema de un artículo que estamos preparando. Se sirve desde un nombre nuevo, `mta-sts.mesa.black`. Para comprobar que era visible, pedimos su dirección a tres [resolvedores públicos](https://observatoire.mesa.black/comprendre#g-resolveur):

```
$ for r in 9.9.9.9 1.1.1.1 8.8.8.8; do echo "$r: $(dig +short A mta-sts.mesa.black @$r)"; done
9.9.9.9:
1.1.1.1: 164.132.255.21
8.8.8.8: 164.132.255.21
```

Cloudflare (1.1.1.1) y Google (8.8.8.8) daban la dirección; Quad9 (9.9.9.9), nada. Habíamos consultado el nombre antes de crearlo, y un resolvedor puede guardar «este nombre no existe» durante el tiempo que nuestra zona le indica: tres horas. La explicación era evidente. La habíamos escrito en ese artículo en preparación.

Era falsa. La retiramos antes de publicarlo.

## Lo que `+short` no dice

`dig +short` solo muestra los datos de la respuesta. Un nombre que no existe no tiene ninguno: línea vacía. Un servidor que se niega a responder tampoco da ninguno: línea vacía también. Sin `+short`, la diferencia está escrita en la cabecera:

```
$ dig mesa.black @9.9.9.9
;; ->>HEADER<<- opcode: QUERY, status: REFUSED, id: 64692
```

`NXDOMAIN` querría decir «este nombre no existe». `REFUSED` quiere decir «no le respondo». La noche del 9 de diciembre, uno de nosotros configuró su ordenador con Quad9: ya no se abría nada, ningún sitio, ningún nombre. La respuesta llevaba una explicación, en un campo que pocas herramientas muestran, el error DNS extendido (RFC 8914), código 18, «Prohibited»:

> Service unavailable due to French legal constraints

## Por qué Quad9 ya no responde en Francia

Quad9 es una fundación suiza sin ánimo de lucro. Su resolvedor no guarda las direcciones de quienes lo consultan y bloquea los dominios conocidos por difundir programas maliciosos. El 22 de octubre [anunció](https://quad9.net/news/blog/au-revoir-france/) que dejaría de responder a los usuarios situados en Francia el 24 de noviembre.

La causa es una resolución judicial obtenida por beIN Sports, difusor de partidos, contra los sitios que los retransmiten sin derechos. El juez ordena a Quad9 dejar de resolver esos nombres para los usuarios en Francia, bajo multa coercitiva: 1.000 € al día, según Quad9. La base legal es el artículo L. 333-10 del código del deporte francés, que permite al juez imponer medidas a cualquier persona capaz de ayudar a poner fin a la piratería de una competición. Según los tribunales, un resolvedor DNS es una de ellas.

Quad9 se niega por dos razones. La primera es de principio: no modificará una respuesta DNS por cuenta de un titular de derechos. La segunda es práctica: no sabe quién está en Francia. Solo puede adivinarlo por la dirección IP, lo que excluye a gente que no está allí y deja pasar a gente que sí. En lugar de bloquear esos nombres, dejó de responder a toda dirección que sitúa en Francia. Ha recurrido.

No es el primero. En junio de 2024, Cisco [retiró su resolvedor OpenDNS de Francia](https://torrentfreak.com/opendns-suspends-service-in-france-due-to-canal-piracy-blocking-order-240629/) por la misma razón, tras resoluciones obtenidas por Canal+. Google y Cloudflare, señalados por las mismas resoluciones, aplican los bloqueos; el tribunal de apelación de París [las confirmó](https://torrentfreak.com/google-cloudflare-cisco-lose-pirate-site-dns-blocking-appeal-in-france/) en 2026.

## El resolvedor europeo hace lo mismo, a mayor escala

[DNS4EU](https://www.joindns4.eu/) es el resolvedor público lanzado en 2025 con fondos de la Unión Europea, operado por un consorcio que dirige la empresa checa Whalebone. Tiene una versión «sin filtrar», que no bloquea ni programas maliciosos ni publicidad.

En abril de 2026, el tribunal judicial de París le ordenó, a petición de Canal+, bloquear 37 nombres que difundían MotoGP y Fórmula 1. Whalebone no se había presentado a la vista. [Aplicó la resolución](https://torrentfreak.com/eu-funded-dns-provider-must-block-pirate-sites-french-court-rules/), y no solo en Francia: «These blocks apply globally across our resolver tiers», incluida la versión sin filtrar, como dice su propia página: «[Court-ordered domain blocks apply to every variant, including this one](https://www.joindns4.eu/for-public)». Una resolución francesa se aplica así a quien lo consulte desde Berlín o Lisboa.

## Callar no es mentir

El [DNS](https://observatoire.mesa.black/comprendre#g-dns) tiene una protección contra las respuestas falsas: DNSSEC, que firma los datos de un dominio. Un resolvedor que comprueba las firmas lo indica con una marca, `ad`, en cada respuesta comprobada. También rechaza una respuesta cuya firma no se sostiene. El dominio `dnssec-failed.org` está mal firmado a propósito, para esta prueba:

```
$ dig dnssec-failed.org @86.54.11.100
;; ->>HEADER<<- opcode: QUERY, status: SERVFAIL, id: 24286
```

DNSSEC impide que un resolvedor invente una dirección para un dominio firmado sin que se note. No le impide callar, y una respuesta «este nombre no existe» para un dominio sin firmar no prueba nada. La mayoría de los sitios piratas no firman sus nombres: bloquearlos no se nota, salvo si el resolvedor lo dice.

Puede decirlo. La misma RFC 8914 prevé un código para un nombre bloqueado por orden externa, el 16, «Censored». Es lo que hizo Quad9, a su manera: su negativa es explícita, fechada, motivada. Un silencio lo habría sido mucho menos, y además lo leímos mal.

## Lo que elegimos

Primero, DNS4EU, versión sin filtrar (`86.54.11.100`). Lo probamos desde nuestra red:

- comprueba DNSSEC: marca `ad` en `mesa.black`, fallo en `dnssec-failed.org`, y devuelve las huellas [DANE](https://observatoire.mesa.black/comprendre#g-dane) comprobadas que nuestra herramienta necesita;
- no transmite nuestra dirección a los servidores que consulta: Google, consultado a través de él, solo ve la dirección del resolvedor, sin el trozo de la dirección del cliente que permite la opción ECS (EDNS Client Subnet).

Lo elegimos sabiendo que aplica las resoluciones francesas de bloqueo, y de forma más amplia de lo que exigen. Ningún gran resolvedor público que responda desde Francia escapa a ellas. El único que respondería lo que dicen los servidores de cada dominio, sin quitarle nada, sería un resolvedor nuestro. Era un servicio más que mantener; lo montamos esa misma noche.

Es [Unbound](https://nlnetlabs.nl/projects/unbound/about/), el resolvedor de NLnet Labs, una fundación neerlandesa, en nuestro propio servidor. Consulta él mismo los servidores de cada dominio, desde la raíz. Sus reglas caben en cinco líneas: no bloquea nada, comprueba DNSSEC, no guarda ningún rastro de las consultas, no transmite nada de nuestra dirección y solo nos responde a nosotros. Nuestros puestos llegan a él por un túnel cifrado WireGuard, y nada más en internet puede consultarlo: un resolvedor abierto a todos sirve para amplificar ataques contra terceros, y responder a desconocidos es una responsabilidad que no hemos asumido.

Esas reglas, su justificación y lo que realmente funciona son públicos, [en GitHub](https://github.com/mesa-black/resolver): nuestro servidor lo despliega desde ese repositorio, y cada cambio quedará fechado allí.

Mismas pruebas, mismos resultados, a través del túnel: marca `ad`, fallo en `dnssec-failed.org`, huellas DANE comprobadas, y Google solo ve la dirección de nuestro servidor. DNS4EU sigue siendo nuestra solución de respaldo: si nuestro servidor cae, basta con desactivar el túnel.

Y ahora leemos la cabecera, no solo las direcciones.
