---
title: "Nuestro correo tenía dos políticas. O sea, ninguna."
standfirst: "Antes de medir cómo viaja el correo de 115 organizaciones francesas, miramos el nuestro. Nuestro dominio publicaba dos políticas contra la suplantación en lugar de una, lo que equivale a no publicar ninguna, y nada obligaba a un servidor a escribirnos cifrado. Esto es lo que encontramos, lo que corregimos el 8 de diciembre y lo que sigue mal."
key: deux-politiques-donc-aucune
date: 2026-12-16
slug: dos-politicas-o-sea-ninguna
---

El [relevé n.º 3 del Observatorio poscuántico](https://observatoire.mesa.black/releve/3), publicado hoy, plantea una pregunta sencilla a 115 organizaciones francesas: ¿su correo viaja como carta sellada o como postal? Cada relevé empieza por nosotros, medidos con las mismas herramientas que los demás. Para este, por tanto, empezamos mirando nuestro propio correo. No era bonito.

## Tres registros que protegen un nombre de dominio

Un mensaje que llega «de» `labs@mesa.black` no prueba nada por sí solo: la dirección del remitente se escribe como uno quiera, como en una carta. Tres registros, publicados en el [DNS](https://observatoire.mesa.black/comprendre#g-dns) del dominio, permiten comprobarlo al servidor que lo recibe.

- **[SPF](https://observatoire.mesa.black/comprendre#g-spf)** enumera los servidores autorizados a enviar en nombre del dominio.
- **[DKIM](https://observatoire.mesa.black/comprendre#g-dkim)** hace que el servidor que envía firme cada mensaje; la clave pública está en el DNS.
- **[DMARC](https://observatoire.mesa.black/comprendre#g-dmarc)** dice qué hacer con un mensaje que dice venir del dominio sin superar esas comprobaciones: dejarlo pasar (`p=none`), mandarlo a correo no deseado (`p=quarantine`) o rechazarlo (`p=reject`). También dice adónde enviar los informes que describen lo recibido en su nombre.

Nuestro SPF y nuestro DKIM estaban en orden. Nuestro DMARC, no.

## Dos políticas, o sea, ninguna

En `_dmarc.mesa.black` había dos registros DMARC. Uno enviaba los informes a una dirección; el otro, a una segunda. El segundo se había añadido pensando que servía para que el correo llegara a nuestro proveedor de mensajería. No servía para eso: DMARC no interviene en la entrega de un mensaje, solo en la suerte de un mensaje suplantado y en el envío de informes.

El problema está en la norma. La [RFC 7489](https://www.rfc-editor.org/rfc/rfc7489#section-6.6.3), que define DMARC, establece que un servidor que encuentra varios registros para un dominio deja de buscar y no aplica DMARC en absoluto. No elige el primero ni el más estricto: se detiene. Dos políticas valen cero. Cualquiera podía enviar un mensaje en nombre de `mesa.black`, y el servidor de enfrente no tenía ninguna instrucción para rechazarlo.

Había un segundo defecto, más discreto. Cuando los informes de un dominio van a una dirección de *otro* dominio, ese otro dominio debe publicar que los acepta; si no, los servidores que respetan la norma no los envían. No era el caso. La segunda dirección nunca habría recibido nada.

**Lo que hicimos:** un solo registro, con las dos direcciones de informe, y la autorización publicada del lado del destinatario. La política pasó de nada a `p=quarantine`. Antes, comprobamos que los dos servicios que escriben en nuestro nombre, nuestro proveedor de correo y el que envía el boletín del [Observatorio](https://observatoire.mesa.black/), firman con DKIM para `mesa.black`. Sin esa comprobación, el boletín habría acabado en correo no deseado.

## Nada obligaba a escribirnos cifrado

Entre dos [servidores de correo](https://observatoire.mesa.black/comprendre#g-mx), el cifrado es una propuesta. El servidor que envía pregunta «¿hablas TLS?»; si la respuesta es sí, lo que sigue va cifrado. Es [STARTTLS](https://observatoire.mesa.black/comprendre#g-starttls). Pero esa pregunta y su respuesta circulan en claro. Alguien situado en el trayecto puede borrar el «sí», y los dos servidores siguen en claro sin darse cuenta. Es la postal del relevé.

Dos mecanismos permiten a un dominio decir «entrégueme solo cifrado».

- **[DANE](https://observatoire.mesa.black/comprendre#g-dane)** fija el certificado del servidor de correo en el DNS, firmado con [DNSSEC](https://observatoire.mesa.black/comprendre#g-dns). Nuestra zona está firmada, pero DANE se publica en el dominio de los servidores de correo, y los nuestros pertenecen a nuestro proveedor, no a nosotros. Esa huella se escribe en 64 caracteres que nadie compara a simple vista: para un sitio web, [Stellar](https://stellar.mesa.black/?lang=es) lee el mismo registro y lo dibuja como una constelación.
- **[MTA-STS](https://observatoire.mesa.black/comprendre#g-mta-sts)** es el que nos quedaba. El dominio publica una política, en un sitio https con una dirección fija, que enumera sus servidores de correo y dice si se exige el cifrado. Un registro DNS anuncia que esa política existe.

No teníamos ni lo uno ni lo otro, ni **[TLS-RPT](https://observatoire.mesa.black/comprendre#g-tls-rpt)**, el registro que indica adónde enviar un informe cuando un servidor no ha logrado entregarnos cifrado.

**Lo que hicimos:** la política MTA-STS se sirve en [`mta-sts.mesa.black`](https://mta-sts.mesa.black/.well-known/mta-sts.txt), desde el mismo servidor que este blog, y ese subdominio no responde nada más. Está en modo `testing`: un remitente que la respeta nos informa de un fallo en lugar de rechazar el mensaje. TLS-RPT envía esos informes a una dirección que leemos.

Un detalle de la puesta en marcha, porque nos sorprendió. Habíamos consultado el nombre `mta-sts.mesa.black` antes de crearlo, para comprobar que no existía. El [resolvedor público](https://observatoire.mesa.black/comprendre#g-resolveur) de Quad9 guardó la respuesta «este nombre no existe», como la norma le permite, durante el tiempo que nuestra zona le indica: tres horas. Cloudflare y Google veían el nuevo nombre minutos después de crearlo; Quad9, no. Un remitente que pasara por él habría encontrado el anuncio de la política, pero no la política.

## El resto, el mismo día

Dos correcciones más pequeñas, en este sitio:

- un archivo [`security.txt`](/.well-known/security.txt), con el formato de la [RFC 9116](https://www.rfc-editor.org/rfc/rfc9116), que indica dónde señalar una vulnerabilidad. El [Observatorio](https://observatoire.mesa.black/) tenía [uno](https://observatoire.mesa.black/.well-known/security.txt); este blog, no;
- dos cabeceras, `Cross-Origin-Opener-Policy` y `Cross-Origin-Resource-Policy`. La primera impide que una página abierta desde este sitio actúe sobre su ventana; la segunda impide que otro sitio integre lo que este sirve. El [Observatorio](https://observatoire.mesa.black/) también las tenía.

## Lo que sigue mal

- **MTA-STS todavía no impone nada.** En modo `testing`, un servidor que nos escribe aún puede hacerlo en claro; solo lo sabremos por sus informes. Pasaremos al modo `enforce` cuando unas semanas de informes no hayan señalado ningún fallo. No hemos podido comprobar nosotros mismos los certificados de los servidores de correo de nuestro proveedor: el puerto que usan está bloqueado desde nuestros equipos.
- **DMARC manda a correo no deseado, no rechaza.** El mismo razonamiento: `p=reject` cuando los informes muestren que ningún mensaje legítimo falla.
- **Nuestro correo lo aloja una empresa estadounidense.** Está, por tanto, sujeto a la [CLOUD Act](https://observatoire.mesa.black/comprendre#g-cloud-act), que permite a la justicia estadounidense exigirlo, y a la sección 702 de la [FISA](https://observatoire.mesa.black/comprendre#g-fisa), que permite a la inteligencia estadounidense recopilarlo, como el de la mayoría de las organizaciones que mide el relevé. El relevé se lo reprocha a ellas; nos lo reprocha también a nosotros, en el mismo párrafo.

## Lo que dice de los demás

Nada de esto se veía desde dentro. Los mensajes llegaban, los nuestros salían, no aparecía ninguna alerta. Un DMARC duplicado no rompe nada: desactiva una protección en silencio. Es justo el tipo de defecto que solo se encuentra mirando desde fuera, con las mismas herramientas que un tercero.

Es lo que hace el relevé n.º 3 con 115 organizaciones, y la pregunta vale para la suya. Bastan tres comandos para empezar:

    dig +short TXT _dmarc.su-dominio.es
    dig +short TXT _mta-sts.su-dominio.es
    dig +short TXT _smtp._tls.su-dominio.es

Más de una línea en el primero: no tiene DMARC. Ninguna línea en los dos siguientes: nada obliga a escribirle cifrado.

## Fuentes

- **Normas**: [RFC 7489](https://www.rfc-editor.org/rfc/rfc7489) (DMARC, en particular la [sección 6.6.3](https://www.rfc-editor.org/rfc/rfc7489#section-6.6.3) sobre los registros múltiples y la [sección 7.1](https://www.rfc-editor.org/rfc/rfc7489#section-7.1) sobre los informes enviados a otro dominio), [RFC 8461](https://www.rfc-editor.org/rfc/rfc8461) (MTA-STS), [RFC 8460](https://www.rfc-editor.org/rfc/rfc8460) (TLS-RPT), [RFC 9116](https://www.rfc-editor.org/rfc/rfc9116) (`security.txt`).
- **Lo nuestro**: [el glosario del Observatorio](https://observatoire.mesa.black/comprendre#glossaire) (en francés, como los enlaces de los términos de arriba), [el relevé n.º 3](https://observatoire.mesa.black/releve/3) (en francés), nuestra [política MTA-STS](https://mta-sts.mesa.black/.well-known/mta-sts.txt) y [el inventario criptográfico de este sitio](/es/audit/report.html).
