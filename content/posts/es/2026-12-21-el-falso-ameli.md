---
title: "El falso Ameli pasaba todas las comprobaciones"
standfirst: "El 16 de diciembre, un mensaje de «Ameli», el seguro de salud francés, nos anunciaba que una suma nos esperaba. Estaba firmado, venía de los servidores reales de una empresa real y pasaba DMARC. Lo que lo delataba, ningún cliente de correo lo miraba: el nombre mostrado, y la forma en que estaba escrito. Enseñamos a Facteur a leerlo."
key: le-faux-ameli
date: 2026-12-21
slug: el-falso-ameli
---

La mañana del 16 de diciembre llegó un mensaje a uno de nuestros buzones: «InfosAmeli — Une somme liée à votre dossier est en attente», una suma ligada a su expediente está pendiente. El logotipo, los colores y la maquetación de Ameli, el seguro de salud francés, y un botón para «consultar mi expediente». El tipo de mensaje que todo el mundo ha recibido. Este tenía una particularidad: nada, técnicamente, lo distinguía de uno auténtico.

## Pasaba todas las comprobaciones

En [el artículo de la semana pasada](/es/dos-politicas-o-sea-ninguna/) explicábamos los tres registros que protegen un nombre de dominio: SPF, DKIM y DMARC. Este mensaje los pasaba todos. El servidor que lo recibió lo escribió él mismo en sus cabeceras: `dmarc=pass`.

No venía del servidor de un estafador. Venía de los servidores de envío reales de una clínica estadounidense, a través de su proveedor de emailing real, firmado con su clave real. Muy probablemente una cuenta de envío pirateada: el estafador no suplantó el dominio de la clínica, lo utilizó.

DMARC hizo exactamente lo que se le pide. Garantiza que el dominio de la dirección, aquí el de la clínica, no ha sido suplantado. No dice nada del **nombre** que precede a la dirección, ese «InfosAmeli» que cualquiera puede escribir como quiera. Y ese nombre es lo que los clientes de correo muestran en grande, mientras ocultan la dirección.

## lnfosAmeIi

Quisimos detectar estos mensajes automáticamente: comparar el nombre mostrado con las marcas que suelen imitarse y comprobar que el dominio que envía es el de la marca. Ameli escribe desde `ameli.fr` y `assurance-maladie.fr`; un «Ameli» que escribe desde el dominio de una clínica estadounidense miente.

El primer intento no encontró nada. El nombre no era «InfosAmeli». Era **«lnfosAmeIi»**: una l minúscula en lugar de la I mayúscula del principio, una I mayúscula en lugar de la l minúscula del final. En pantalla, en la mayoría de las fuentes, las dos palabras son idénticas. Para un filtro que busca «Ameli», no tienen nada en común.

No es casualidad: está hecho para pasar los filtros por palabras clave, los de los clientes de correo y el nuestro.

## Lo que hace Facteur

[Facteur](https://facteur.mesa.black/es/) ya leía los informes DMARC que se reciben sobre el propio dominio. Desde su [versión 0.2.0](https://github.com/mesa-black/facteur/releases/tag/v0.2.0), lee también el correo que se recibe, con un comando, `facteur sender`. Lee las cabeceras de un mensaje, nunca su contenido, y responde (en inglés o en francés):

```
From: lnfosAmeIi <contact@m.example.com>
  receiver.example checked the domain m.example.com: DMARC pass.
  ✗ The name imitates Ameli with look-alike letters: lnfosAmeIi.
  ✗ Claims to be Ameli, but writes from m.example.com.
    Ameli writes from ameli.fr, assurance-maladie.fr.
```

Compara los nombres tal como se leen, no letra por letra: I, l, i, 1 y | valen lo mismo, también O y 0, «rn» vale «m», y las letras cirílicas o griegas que se parecen a las latinas se leen como ellas. Un nombre que solo se parece a «Ameli» una vez confundidas esas letras es un nombre disfrazado, y eso ya es una señal: nadie escribe su propio nombre con una l en lugar de la I.

Conoce una veintena de marcas que suelen imitarse en Francia, con los dominios desde los que escriben de verdad: el seguro de salud, Hacienda, la agencia de multas de tráfico, las prestaciones familiares, La Poste, los transportistas, Amazon, PayPal, Netflix, Apple, Microsoft… La lista es un simple archivo, y se pueden añadir las propias. Deja fuera, a propósito, las marcas cuyo dominio es también un buzón para el público (`orange.fr`, `laposte.net`, `icloud.com`, `gmail.com`): cualquiera puede tener una dirección allí, y la alerta no tendría sentido.

El veredicto DMARC, Facteur no lo rehace: lee el que su propio proveedor escribió al principio del mensaje e ignora los que un remitente haya podido deslizar más abajo.

En Apple Mail, una regla «Todos los mensajes» ejecuta Facteur con cada mensaje que llega y pone en rojo los que usurpan una identidad. Desde que funciona aquí, ha puesto en rojo el falso Ameli, y ningún mensaje auténtico.

## Lo que no resuelve

Una marca que la lista no conoce pasa inadvertida. Un estafador que imita a su banco regional, o a un proveedor que nadie pensó en añadir, no activa nada. Facteur reduce el engaño; no lo elimina.

La lista, en cambio, está abierta. Una marca olvidada, un dominio que falta: propóngalos en GitHub, con una pull request sobre [`brands.txt`](https://github.com/mesa-black/facteur/blob/main/brands.txt). La [guía de contribución](https://github.com/mesa-black/facteur/blob/main/CONTRIBUTING.md) explica lo que contiene una línea y qué fuente dar para cada dominio. Y Apple Mail es solo el comienzo: Thunderbird y Outlook están en camino.

El gesto que siempre funciona sigue siendo el más sencillo: antes de hacer clic, mirar el dominio de la dirección, no el nombre. Los clientes de correo lo ocultan; a menudo basta con hacer clic en el nombre para verlo.

Y dos gestos útiles cuando llega uno:

- denunciarlo (en Francia, en [signal-spam.fr](https://www.signal-spam.fr) o [phishing-initiative.fr](https://phishing-initiative.fr)), para que el enlace se bloquee antes en los navegadores;
- avisar a la empresa cuya cuenta se usó. Su dirección es pública: la que su propio registro DMARC designa para recibir los informes (`rua=`). Aquella mañana, una clínica estadounidense enviaba falsos mensajes de Ameli sin saberlo.

Facteur es software libre (licencia MIT), funciona sin red y en macOS, Linux y Windows: [facteur.mesa.black](https://facteur.mesa.black/es/).
