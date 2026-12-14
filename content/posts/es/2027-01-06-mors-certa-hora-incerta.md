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

**Las imágenes.** Desde el 11 de diciembre, cada imagen que construyen nuestros repositorios públicos lleva una atestación de procedencia (SLSA): este resumen fue construido por este workflow, a partir de este commit, en esta ejecución. Está firmada a través de Sigstore con la identidad de la propia ejecución, sin clave que guardar, e inscrita en un registro público. Cualquiera puede comprobarla:

```
$ gh attestation verify oci://ghcr.io/mesa-black/stellar@sha256:… --owner mesa-black
```

Nuestro despliegue la comprueba antes de poner una imagen en línea. Una imagen que no la lleva nunca se despliega, ni siquiera cuando la culpa es de Sigstore: su registro respondió con errores varias veces el 11 de diciembre. Añadimos reintentos, separados por dos y luego cinco minutos, pero ningún atajo. Solo una imagen no está atestada, la que hace las copias de seguridad de nuestras bóvedas: construida en un repositorio privado, no puede estarlo con nuestro plan de GitHub. Se analiza cada día, como las demás.

**El historial.** Lo que desplegamos está descrito en repositorios Git, y un despliegue es un commit. Lo que cambiamos, y cuándo, está en el historial; lo que es público se puede comprobar.

## Lo que medimos cada día

Una prueba dice lo que era cierto en una fecha. No dice nada del día siguiente. Así que cada día unas tareas automáticas miran nuestros sitios desde fuera, como lo haría cualquiera, y fallan ruidosamente si algo ha cambiado:

- **los registros de certificados.** Todo certificado emitido para `mesa.black` debe inscribirse en registros públicos (Certificate Transparency), o los navegadores lo rechazan. Los leemos: un certificado que no es de Let's Encrypt, o cuya clave no es la que presentan nuestros servidores, es una alerta. Así se vería un certificado obtenido en nuestro nombre;
- **las atestaciones.** Cada imagen en producción se vuelve a comprobar contra el único workflow autorizado a construirla;
- **SSH.** Se vuelve a leer la oferta de intercambio de claves del servidor, sin iniciar sesión. Un algoritmo más de los dos esperados hace fallar la tarea;
- **las vulnerabilidades conocidas.** Todas nuestras imágenes se analizan (Trivy). Una vulnerabilidad de gravedad alta o crítica con corrección publicada detiene la construcción: la imagen no se atesta ni se despliega. Las que están en marcha se vuelven a analizar cada día, porque un fallo publicado mañana afecta a una imagen construida ayer. El primer análisis de los tres sitios, el 12 de diciembre, encontró fallos en tres imágenes de cuatro: 39 en total, dos de ellos críticos. Los corregimos el mismo día, antes de poner la barrera, o habría bloqueado nuestra propia publicación. Caddy, el servidor de este blog, lo compilamos ahora nosotros: incluso su última versión traía dos dependencias vulnerables;
- **la memoria del servidor.** Más abajo, por qué.

Y el [Observatoire](https://observatoire.mesa.black/), que mide la criptografía de sitios franceses, nos mide primero a nosotros, con las mismas sondas.

## Lo que nada de esto evitó

El 11 de diciembre quisimos ir más lejos: que el propio clúster se negara a lanzar una imagen sin atestar. La herramienta prevista para ello, Kyverno, se comprobó antes de instalarla, la política se probó y se puso en modo «solo observar» para no bloquear nada.

Nuestros sitios estuvieron caídos cerca de una hora.

No fue la política, fue la instalación. Sus componentes llenaron la memoria del servidor, su base de datos interna dejó de responder a tiempo, el clúster se reinició y el punto de entrada del tráfico dejó de responder. Habíamos dicho que no habría corte. Lo quitamos todo a mano, y la lección está escrita en el repositorio de la infraestructura: nada que afecte a todo el clúster llega a producción sin haberse instalado antes en otro sitio, con su memoria medida frente a la que el servidor tiene libre. El modo «solo observar» protege a las aplicaciones de una política. No protege al servidor de la herramienta que la aplica.

El reinicio reveló un segundo fallo, que esperaba desde el primer día: nuestro resolutor DNS ya no podía arrancar. En este servidor, la herramienta de WireGuard solo puede leer sus claves en una carpeta, y nosotros las poníamos en otra. Siempre había funcionado porque nunca se había reiniciado. Cualquier reinicio lo habría parado.

Todas nuestras firmas eran válidas durante esa hora. Todas nuestras declaraciones también. Ese es el límite que hay que decir: **una firma prueba quién dijo qué, y cuándo. No prueba que sea cierto, ni que vaya a seguir siéndolo.** Una declaración solo sirve si alguien la contrasta con la realidad, y esa es la tarea de las mediciones diarias. Ninguna miraba la memoria del servidor. Desde el 12 de diciembre, una lo hace cada día, desde fuera: un usuario dedicado, cuya única clave no puede hacer otra cosa que leer el estado de la memoria, y una alerta por debajo de 256 MB libres. Tiene sus límites, y los decimos: una medición al día no ve un pico entre dos pasadas, y su hora no es fija: GitHub, que la lanza, a veces la retrasa varias horas. Dice si el servidor tenía margen en ese momento, no que nunca le vaya a faltar.

## Mors certa

El cifrado poscuántico es la aplicación más directa del lema.

Un ordenador cuántico capaz de romper las curvas elípticas y RSA no existe hoy. Nadie sabe cuándo existirá. Pero una conversación cifrada grabada hoy podrá leerse ese día, y para ello basta con haberla guardado. La hora es incierta; lo grabado es cierto. Por eso el intercambio de claves de nuestros sitios y de SSH es híbrido desde ahora, y no el día en que se confirme la amenaza.

Con las firmas ocurre lo contrario. Una firma no necesita seguir siendo secreta, necesita seguir siendo creíble. La que se rompa mañana no valdrá nada mañana, pero habrá valido algo ayer, siempre que se pueda probar que existía antes. Ese es el papel del anclaje en Bitcoin: una prueba hecha solo de huellas SHA-256, que resisten mucho mejor a un ordenador cuántico que las firmas que fechan. Y por eso nuestros informes se firman dos veces, una clásica y una poscuántica: el día en que una caiga, la otra seguirá en pie.

La máquina es incierta. El registro no lo es, siempre que se haya hecho antes.

## Una propuesta: que cada sitio lo declare

Un sitio que quiere decir a quién comunicar una vulnerabilidad tiene una dirección para ello, `/.well-known/security.txt`, normalizada en 2022. No tiene ninguna para decir qué protege, durante cuánto tiempo y con qué.

Desde el 11 de diciembre, nuestros tres sitios publican la suya, cada uno la propia, con su firma al lado (el mismo nombre seguido de `.sig`):

```
https://mesa.black/.well-known/sablier.json
https://stellar.mesa.black/.well-known/sablier.json
https://observatoire.mesa.black/.well-known/sablier.json
```

Es la declaración que Sablier usa para nuestros informes: el régimen de confidencialidad aplicable, durante cuánto tiempo cada parte del código debe seguir siendo confidencial, la clave que firma nuestros informes, y quién lo declaró y cuándo. Está firmada, y la firma cubre las decisiones, no el formato: reformatear el archivo no la rompe, cambiar una duración sí.

```
$ curl -sO https://mesa.black/.well-known/sablier.json
$ curl -sO https://mesa.black/.well-known/sablier.json.sig
$ sablier verify sablier.json.sig --declare=sablier.json
```

Todavía no contiene todo lo que enumera la primera parte de este artículo. Lo que un sitio negocia (TLS, DNSSEC, cabeceras) se mide desde fuera y no necesita declararse; lo que no se ve, sí. Cuánto tiempo debe seguir siendo secreto un dato, qué guarda el servidor, quién responde de ello: eso es lo que ninguna sonda puede adivinar, y eso es lo que una declaración firmada y fechada hace comprobable más adelante, el día en que alguien pregunte «¿qué habían prometido, y cuándo?».

Presentamos esta dirección como una propuesta, nada más. Los nombres bajo `/.well-known/` deben registrarse ante la IANA (RFC 8615), y `sablier.json` no lo está. El formato es el de una herramienta, la nuestra, y es libre. Si ha de volverse común, tendrá que dejar de ser nuestro.

La única idea que defendemos es más sencilla que el formato: **un sitio debería decir lo que hace, en una dirección conocida, en una forma que una máquina pueda leer, firmada por alguien que responda de ello, fechada por otro.** **No porque la declaración vaya a evitar la caída. No la evitará. Pero el día en que llegue, y llegará, se sabrá lo que se había prometido, y desde cuándo.**
