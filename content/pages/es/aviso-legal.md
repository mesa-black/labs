---
title: "Aviso legal y privacidad"
standfirst: "Quién publica este blog, dónde está alojado, qué guarda el servidor de su visita y quién más recibe qué."
key: legal
slug: aviso-legal
updated: 2026-12-09
---

## Editor

BLACKMESA, sociedad por acciones simplificada de derecho francés (*société par actions simplifiée*) con un capital de 1 €, inscrita en el registro nacional de empresas francés (Registre national des entreprises) con el número SIREN 982 207 466, con domicilio social en 9 rue des Colonnes, 75002 París (Francia). NIF-IVA intracomunitario: FR60 982 207 466.

Director de la publicación: Jérôme Nadaud, presidente. Contacto: [hello@mesa.black](mailto:hello@mesa.black), o por correo postal a BlackMesa, 9 rue des Colonnes, 75002 París (Francia).

## Alojamiento

OVH SAS (OVHcloud), 2 rue Kellermann, 59100 Roubaix, Francia. SIREN 424 761 419. El servidor está en Francia.

## Código fuente

El código de este blog es público, con licencia MIT: [github.com/mesa-black/labs](https://github.com/mesa-black/labs). Los demás proyectos de BlackMesa también, en [github.com/mesa-black](https://github.com/mesa-black).

## Qué guarda el servidor

Ninguna cookie, ninguna medición de audiencia, ningún script ni fuente venidos de fuera: todo lo que carga una página viene de este sitio. El punto de entrada del servidor (Traefik) escribe una línea por petición: la hora, la dirección de la página pedida, la respuesta y lo que tardó. **Nunca su dirección IP**, ni nada que le identifique. Esas líneas sirven para diagnosticar una avería. No se archivan ni se envían a ningún sitio: el servidor guarda como mucho 50 MB y borra las más antiguas por encima de eso, unas semanas al ritmo actual.

## Quién recibe qué

| Tercero | Para qué | Qué recibe | Cuándo |
|---|---|---|---|
| OVH SAS (Francia) | Alojamiento | Las conexiones al sitio | Siempre |
| Gandi (Francia) | Nombre de dominio, DNS | Las consultas DNS sobre mesa.black, hechas por su resolutor | Siempre |
| Apple iCloud (Estados Unidos, CLOUD Act y FISA) | Recepción de nuestro correo | Los mensajes que nos escribe | Si escribe a una dirección @mesa.black |
| GitHub (Estados Unidos) | Código fuente, aviso de vulnerabilidades | Lo que usted publique allí | Si va allí |
| Certum (Polonia), GlobalSign (Bélgica), DigiCert (Estados Unidos) | Sellado de tiempo del inventario criptográfico | Una huella SHA-256 de nuestros archivos, nada suyo | En cada sellado |
| Calendarios OpenTimestamps | Anclaje en Bitcoin | Una huella de nuestros archivos, nada suyo | En cada sellado |

Ninguno de estos terceros recibe una cookie, un identificador o un perfil suyo: no los hay.

## Sus derechos

Este sitio no guarda nada sobre usted: ni cuenta, ni registro, ni dirección IP. No hay, por tanto, nada suyo que consultar, rectificar o borrar. Si nos ha escrito, puede pedir el acceso a su mensaje, su rectificación o su supresión escribiendo a [hello@mesa.black](mailto:hello@mesa.black) o a BlackMesa, 9 rue des Colonnes, 75002 París (Francia). También puede acudir a la [CNIL](https://www.cnil.fr/), la autoridad francesa de protección de datos.

## Seguridad

Para avisar de una vulnerabilidad: el archivo [`/.well-known/security.txt`](/.well-known/security.txt), en el formato de la RFC 9116, que remite al aviso privado en GitHub. El sitio publica también su [inventario criptográfico](/audit/es/report.html), firmado y sellado en el tiempo por Sablier.
