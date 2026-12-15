---
title: "Mors certa, hora incerta"
standfirst: "«La muerte es cierta, su hora no». Vale para un servidor, una clave, un algoritmo. Esto es lo que nuestros tres sitios declaran sobre su seguridad, lo que prueban, lo que medimos cada día y la caída de una hora que nada de eso evitó. Y después una propuesta: que cada sitio publique, en una dirección conocida, una declaración firmada y fechada de lo que hace."
key: mors-certa-hora-incerta
date: 2027-01-06
slug: mors-certa-hora-incerta
---

Los relojes de sol antiguos solían llevar un lema. Uno de los más frecuentes es *Mors certa, hora incerta*: la muerte es cierta, su hora no.

Se aplica palabra por palabra a lo que hacemos. Nuestro servidor caerá: está solo, tiene un procesador y dos gigabytes de memoria. Nuestras claves serán sustituidas, perdidas o robadas. Los algoritmos que hoy protegen nuestras comunicaciones serán rotos, por un ordenador cuántico o por un descubrimiento que nadie espera. Nada de esto es una hipótesis. Solo falta la fecha.

Caben dos actitudes. Esperar a conocer la hora para actuar, y será demasiado tarde. O actuar como si fuera mañana, y registrar cada día lo que es cierto, para poder probarlo el día en que deje de serlo. Este artículo describe la segunda, tal como la aplicamos a `mesa.black`, `stellar.mesa.black` y `observatoire.mesa.black`: lo que funciona, lo que todavía no y lo que se rompió.

## Lo que declaran nuestros sitios

Un sitio ya declara muchas cosas sin que nadie se lo pida, en lugares que poca gente mira: sus registros DNS, las cabeceras de sus respuestas, el saludo TLS. Todo se lee desde fuera, sin cuenta y sin tener que creernos.

**El nombre.** La zona `mesa.black` está firmada (DNSSEC). Cada sitio publica la huella de su clave en nuestra zona DNS firmada (un registro `TLSA`, lo que se llama [DANE](https://observatoire.mesa.black/comprendre#g-dane)): un resolutor que la pide puede comprobar que viene de nosotros. Se actualiza en los cinco minutos siguientes a una renovación. Un registro `CAA` dice quién puede emitirnos un certificado: una sola cuenta de Let's Encrypt, la nuestra.

```
$ dig +short TLSA _443._tcp.mesa.black
3 1 1 930FBC5F41FA6154ABB0404F95AFE5E57CF52EF691436A67B0AB4702 BE2EBEA7
```

**La conexión.** Solo TLS 1.3. El intercambio de claves que su navegador negocia con nosotros, si lo conoce, es `X25519MLKEM768`: una mitad clásica, una mitad poscuántica. [Lo que ve su máquina](/es/lo-que-ve-su-maquina/) explica cómo comprobarlo desde su propio navegador. HSTS, y `mesa.black` figura con sus subdominios en la lista precargada de los navegadores: nunca se intenta una conexión en claro.

**La página.** Una política de seguridad de contenido (CSP) estricta en los tres sitios: nada se ejecuta ni se carga que no venga de nosotros, y en el Observatoire cada script lleva un token de un solo uso. Los permisos del navegador que no necesitamos (cámara, micrófono, ubicación, pago) se rechazan de antemano.

**El contacto.** Un archivo `security.txt` (RFC 9116) en cada uno de los tres sitios, que dice a quién comunicar una vulnerabilidad.

**El correo.** Una sola política contra la suplantación (DMARC) desde el 8 de diciembre, en modo `reject`: un mensaje que dice venir de nosotros sin que nuestros servidores lo hayan enviado debe rechazarse, no solo ir a la carpeta de no deseados. Una política de cifrado del transporte (MTA-STS) en modo `enforce`: un servidor que la respeta se niega a entregarnos un mensaje si no puede hacerlo cifrado, a uno de nuestros servidores declarados. E informes de fallo (TLS-RPT), que nos avisan cuando ocurre. [Nuestro correo tenía dos políticas](/es/dos-politicas-o-sea-ninguna/) cuenta cómo llegamos aquí.

**El acceso al servidor.** SSH ya solo acepta dos intercambios de claves, ambos poscuánticos híbridos: `mlkem768x25519-sha256` y `sntrup761x25519-sha512`. Un cliente que no conoce ninguno ya no se conecta. Lo descubrimos leyendo la oferta de nuestro propio servidor: los proponía en primer lugar, pero elige el cliente, y el del Mac elegía una curva clásica.

**Lo que guardamos.** Cada sitio dice lo que guarda su servidor y durante cuánto tiempo: el [aviso legal](/es/aviso-legal/) de este blog, el de [Stellar](https://stellar.mesa.black/legal), la página de [privacidad](https://observatoire.mesa.black/confidentialite) del Observatoire. Stellar dice además lo que guarda su navegador, y ofrece un botón para borrarlo.

**El DNS que usamos.** Nuestro propio resolutor, cuyas reglas, cinco líneas, son públicas y están fechadas [en GitHub](https://github.com/mesa-black/resolver). [Un silencio no es una respuesta](/es/un-silencio-no-es-una-respuesta/) explica por qué.

Nada de esto es raro. Lo raro es poder probarlo, y saber el día en que deja de ser cierto.

## Lo que probamos

Una declaración sin firmar es una frase. Una frase firmada dice quién la escribió. Una frase firmada y fechada por alguien distinto de nosotros dice también cuándo.

**Los informes y las declaraciones.** Cada sitio publica el inventario de su propia criptografía, producido por [Sablier](https://github.com/mesa-black/sablier): firmado dos veces (Ed25519 y ML-DSA-65, poscuántico), fechado por tres autoridades de sellado de tiempo y anclado en Bitcoin mediante OpenTimestamps. No volvemos a explicar aquí cómo: [Una firma prueba quién y qué. Nunca cuándo.](/es/cuando/) y [Una fecha que nadie tiene que creer](/es/una-fecha-que-nadie-tiene-que-creer/) lo hacen.

**Las imágenes.** Desde el 11 de diciembre, nuestros tres sitios publican la suya. Desde el 15, en un formato que hemos sometido al IETF: un Internet-Draft, [draft-nadaud-crypto-declaration](https://datatracker.ietf.org/doc/draft-nadaud-crypto-declaration/), que propone la dirección `/.well-known/crypto-declaration.json`:

```
https://mesa.black/.well-known/crypto-declaration.json
https://stellar.mesa.black/.well-known/crypto-declaration.json
https://observatoire.mesa.black/.well-known/crypto-declaration.json
```

Dice quién declaró qué, y cuándo; los años a partir de los cuales el sitio considera la criptografía clásica obsoleta y luego prohibida; las categorías de datos que protege y cuánto tiempo debe seguir siendo confidencial cada una; y las claves que firman nuestros informes. Se firma el documento entero, en una forma canónica (JCS, RFC 8785): reformatear el archivo no rompe la firma, cambiar una duración sí. Se firma dos veces, con Ed25519 y con ML-DSA-65, y se exigen las dos firmas. Y las claves están vinculadas al dominio por un registro DNS firmado con DNSSEC, `_crypto-declaration`: quien solo controla el servidor web no puede sustituir a la vez la declaración y sus claves.

```
$ sablier check-declaration mesa.black
  válida: las dos firmas se sostienen, y un registro validado con
  DNSSEC vincula las claves al dominio
```

Escribir este formato para otros nos enseñó algo sobre el anterior, `sablier.json`, que nuestros sitios publican desde el 11 de diciembre: cualquiera podía modificarlo, firmarlo con su propia clave y leer «válida». Sablier lo rechaza desde su versión 0.20. Es lo que este artículo dice de las promesas, aplicado a la nuestra: solo vale si alguien la comprueba.

No contiene todo lo que enumera la primera parte de este artículo. Lo que un sitio negocia (TLS, DNSSEC, cabeceras) se mide desde fuera y no necesita declararse; lo que no se ve, sí. Cuánto tiempo debe seguir siendo secreto un dato, qué guarda el servidor, quién responde de ello: eso es lo que ninguna sonda puede adivinar, y eso es lo que una declaración firmada y fechada hace comprobable más tarde, el día en que alguien pregunte «¿qué habían prometido, y desde cuándo?».

Presentamos esta dirección como una propuesta, nada más. Un Internet-Draft no es una norma: es un documento que cualquiera puede presentar y que el IETF archiva. Lo hemos sometido a debate; el registro de la dirección ante la IANA (RFC 8615) vendrá después. El formato nació en una herramienta, la nuestra. Si ha de volverse común, tendrá que dejar de ser nuestro, y por eso ahora está escrito en otro sitio que en su código.

La única idea que defendemos es más sencilla que el formato: **un sitio debería decir lo que hace, en una dirección conocida, en una forma que una máquina pueda leer, firmada por alguien que responda de ello, fechada por otro.** **No porque la declaración vaya a evitar la caída. No la evitará. Pero el día en que llegue, y llegará, se sabrá lo que se había prometido, y desde cuándo.**
