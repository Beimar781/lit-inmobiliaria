# LIT Inmobiliaria — Sistema de gestión inmobiliaria

Proyecto semestral de **Sistemas de Información 1**. Plataforma web para una inmobiliaria de **Santa Cruz de la Sierra (Bolivia)**.
Tecnologías: **Laravel (PHP) + PostgreSQL + Blade (Bootstrap)**. Desarrollo por ciclos (Proceso Unificado).

**Ciclo I (terminado):** CU1 Iniciar sesión · CU2 Cerrar sesión · CU3 Recuperar contraseña · CU4 Gestionar usuarios · CU5 Registrar propiedad · CU6 Modificar propiedad · CU7 Eliminar propiedad (baja lógica).

**Ciclo II:** CU8 Cambiar estado de propiedad · CU9 Buscar propiedades · CU10 Filtrar propiedades · CU11 Ver detalle de propiedad · CU12 Registrar cliente interesado · CU13 Gestionar prospectos CRM.

**Ciclo III:** CU14 Agendar visita a inmueble · CU15 Reagendar visita · CU16 Cancelar visita · CU17 Ver calendario de visitas · CU26 Gestionar reservas de propiedad · CU27 Gestionar contratos · CU28 Registrar pago (efectivo y tarjeta) · CU29 Consultar historial de pagos · CU30 Generar comprobante de pago. Además, la cuenta de acceso del cliente y su portal «Mis contratos y pagos» (extensión de CU28 a CU30).

**Ciclo IV:** CU18 Registrar seguimiento de cliente · CU19 Cargar imágenes de propiedad · CU20 Generar reportes (filtros manuales o solicitud en lenguaje natural con IA, exportación a PDF y Excel, lectura y comandos por voz) · CU21 Gestionar geolocalización y mapa de la cartera · CU22 Gestionar propietarios · CU23 Gestionar categorías · CU24 Gestionar inquilinos · CU25 Registrar reseña de propiedad · CU31 Consultar historial de propiedad. Tablas nuevas: `seguimiento`, `inquilino` y `resena`.

**Ciclo V:** CU32 Asistente virtual de propiedades (paquete Búsqueda y consulta de inmuebles) · CU33 Panel de indicadores (paquete Reportes y administración). Tablas nuevas: `conversacion` y `mensajeasistente`.

**Sistema desplegado (Railway):** https://lit-inmobiliaria-production.up.railway.app — el catálogo es público; para el resto del sistema inicia sesión con los usuarios de la sección 4. Es un ambiente compartido: los cambios que se hagan ahí (usuarios, propiedades, fotos) se guardan en su propia base y no modifican los datos de este repositorio.

El repositorio tiene dos carpetas principales: **`backend/`** (el proyecto Laravel: lógica, base de datos, rutas) y **`frontend/`** (las pantallas: vistas Blade). Ver la sección 6.

---

## Resumen: cómo correr el proyecto

Después de tener instalados **PHP 8.3+, Composer, PostgreSQL (con pgAdmin 4) y Git** (sección 1), son solo estos pasos
(todo se hace en el terminal de VS Code; el detalle está en las secciones 2 y 3):

```
git clone https://github.com/Beimar781/lit-inmobiliaria.git
cd lit-inmobiliaria/backend
composer install
copy .env.example .env
php artisan key:generate
```
Luego crea la base `lit_inmobiliaria` en pgAdmin, escribe **tu contraseña de PostgreSQL** en `backend/.env` (sección 3.3) y ejecuta:
```
php artisan migrate:fresh --seed
php artisan serve
```
Abre http://127.0.0.1:8000. Las siguientes veces solo necesitas `php artisan serve` (dentro de `backend`) con PostgreSQL encendido.
Para comprobar que tu instalación está bien, `php artisan test` debe terminar en `passed` (sección 3.6). Si algo falla, mira la sección 8.

**No hay scripts ni programas extra:** el proyecto se corre solo con estos comandos.

---

## 1. Programas que necesitas (una sola vez)

| Programa | Versión | Para qué sirve | Dónde conseguirlo |
|---|---|---|---|
| **PHP** | **8.3 o superior** (el proyecto usa Laravel 13; lo desarrollamos con 8.3) | Ejecuta Laravel | Sección 1.1 |
| **Composer** | 2.x | Instala las librerías de PHP | Sección 1.2 |
| **PostgreSQL + pgAdmin 4** | 15 o superior | Base de datos y su administrador visual (el instalador de PostgreSQL trae pgAdmin) | https://www.postgresql.org/download/windows/ |
| **Git** | cualquiera | Descargar y subir el código | https://git-scm.com |
| **Visual Studio Code** | cualquiera | Editor de código | https://code.visualstudio.com |

Al instalar PostgreSQL anota la **contraseña** que eliges para el usuario `postgres` y deja el puerto **5432**. Cada integrante usa su propia contraseña; no hace falta que sea la misma.

### 1.1. PHP

**Primero comprueba si ya lo tienes.** Abre un terminal (PowerShell o el de VS Code) y ejecuta:
```
php -v
php -m | findstr /i "pgsql sqlite gd"
```
- Si `php -v` muestra **8.3 o superior** y el segundo comando muestra estas **cinco** líneas, **ya está listo**: pasa a la sección 1.2.
  ```
  gd
  pdo_pgsql
  pdo_sqlite
  pgsql
  sqlite3
  ```
  (el orden puede variar; lo importante es que estén las cinco: `pgsql` es para la base de datos, `sqlite` y `gd` para las pruebas automáticas y las fotos).
- Si muestra 8.3+ pero **falta alguna de las cinco**, solo falta activar esa extensión: mira el paso 3 de abajo.
- Si dice que `php` no se reconoce, o es una versión menor a 8.3, instálalo desde cero así:

**Instalar PHP desde cero (Windows):**

1. Descarga el zip de PHP desde https://www.php.net/downloads.php?os=windows : en la página elige *Windows*, *ZIP Downloads* y **versión 8.3** (o la más nueva). Baja la sección **x64 Non Thread Safe** (la recomendada para usar PHP desde el terminal; la *Thread Safe* también funciona) y descarga el **Zip**.
   Si al ejecutar PHP aparece un error de `VCRUNTIME140.dll`, instala el *Visual C++ Redistributable x64* de Microsoft.
2. Crea la carpeta `C:\php` y extrae ahí todo el contenido del zip (debe quedar `C:\php\php.exe`).
3. En `C:\php` copia el archivo `php.ini-development` y pégalo con el nombre **`php.ini`**. Ábrelo con el Bloc de notas o VS Code y quita el `;` del inicio de estas líneas (búscalas con Ctrl + F):
   ```
   extension_dir = "ext"
   extension=curl
   extension=fileinfo
   extension=gd
   extension=mbstring
   extension=openssl
   extension=pdo_pgsql
   extension=pgsql
   extension=pdo_sqlite
   extension=sqlite3
   extension=zip
   ```
   (`extension_dir` aparece como `; extension_dir = "ext"`: quita solo el `;`).
   Busca también estas dos líneas y cámbialas (las fotos de las propiedades pesan más que el límite por defecto de PHP):
   ```
   upload_max_filesize = 8M
   post_max_size = 40M
   ```
   Guarda el archivo.
4. Agrega PHP al PATH. Abre **PowerShell** y pega esto (no necesita administrador):
   ```
   $p = [Environment]::GetEnvironmentVariable("Path","User"); [Environment]::SetEnvironmentVariable("Path", "$p;C:\php", "User")
   ```
5. **Cierra y vuelve a abrir** PowerShell y VS Code, y repite `php -v` y `php -m | findstr /i "pgsql sqlite gd"` (deben salir las cinco líneas de arriba).

**Si al ejecutar PHP aparece "Unable to load dynamic library ..."**: falta la línea `extension_dir = "ext"` sin `;` o el `php.ini` no está en `C:\php`. Revisa el paso 3.

Si ya tenías PHP pero no encuentra el `php.ini`, `php --ini` te muestra cuál usa (línea *Loaded Configuration File*). Si dice `(none)`, todavía no existe: haz el paso 3.
Si tienes **varios PHP** instalados (por ejemplo uno viejo de otro programa), `where.exe php` muestra cuál se usa: el primero de la lista. Debe ser `C:\php\php.exe`; si no, quita del PATH la carpeta del otro PHP.

### 1.2. Composer

Descarga y ejecuta **Composer-Setup.exe** desde https://getcomposer.org/download/ . Cuando te pregunte por PHP, deja que use el que instalaste (lo detecta solo si está en el PATH). Termina con *Next* hasta el final, **cierra y vuelve a abrir** VS Code y comprueba:
```
composer -V
```

## 2. Descargar el proyecto

Elige una carpeta donde guardarás tus proyectos (por ejemplo `C:\proyectos`) y ejecuta en el terminal:

```
cd C:\proyectos
git clone https://github.com/Beimar781/lit-inmobiliaria.git
cd lit-inmobiliaria
code .
```

(`code .` abre la carpeta en VS Code. Si el repositorio es privado, pídele a Beimar que te agregue como colaborador en GitHub.)

## 3. Preparar el proyecto (primera vez)

**3.1. Crear la base de datos vacía en pgAdmin 4**

1. Abre pgAdmin 4 e ingresa la contraseña de tu usuario `postgres`.
2. En el panel izquierdo: **Servers → PostgreSQL → clic derecho en *Databases* → Create → Database…**
3. Nombre: `lit_inmobiliaria` → **Save**.

(Si prefieres el terminal: `psql -U postgres -c "CREATE DATABASE lit_inmobiliaria;"`.)

Los comandos siguientes se ejecutan en el terminal de VS Code, **dentro de la carpeta `backend`**.

**3.2. Instalar las librerías de PHP**
```
cd backend
composer install
```

**3.3. Crear tu archivo `.env` a partir de `.env.example`**

El `.env` guarda la configuración **de tu computadora** (por ejemplo tu contraseña de PostgreSQL). Cada integrante tiene el suyo y **no se sube a GitHub**. El archivo `.env.example` es la plantilla que sí se sube.

1. Cópialo con otro nombre (dentro de `backend`):
   ```
   copy .env.example .env
   ```
2. Genera la clave de la aplicación (llena sola la línea `APP_KEY`):
   ```
   php artisan key:generate
   ```
3. Abre `backend/.env` en VS Code. Las líneas de la base de datos ya vienen listas; **solo cambia `DB_PASSWORD`** por la contraseña que elegiste al instalar PostgreSQL (y `DB_USERNAME` si tu usuario no es `postgres`):
   ```
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=lit_inmobiliaria
   DB_USERNAME=postgres
   DB_PASSWORD=la_contraseña_que_pusiste_al_instalar
   ```
   No cambies nada más. Guarda con **Ctrl + S** (si la pestaña muestra un punto ● está sin guardar).

Si en el futuro se agregan variables nuevas a `.env.example`, cópialas a tu `.env` (el equipo avisará).

**3.4. Crear las tablas y cargar los datos del equipo**
```
php artisan migrate:fresh --seed
```
Esto crea las tablas y carga los **datos compartidos del equipo**: los usuarios (incluidos los de prueba de la sección 4), las categorías, los propietarios, las **propiedades con sus fotos**, el historial, la **bitácora** y el **CRM del Ciclo II** (clientes interesados y sus intereses). Todo se guarda solo en tu computadora, en tu PostgreSQL y en `backend/public/uploads`. Esos datos vienen en el repositorio, en `backend/database/datos` (sección 7). Podrás ver las tablas en pgAdmin: *lit_inmobiliaria → Schemas → public → Tables*.

Si la carpeta `database/datos` no existe, el comando carga en su lugar los 4 usuarios de prueba y 8 propiedades de ejemplo.

**3.5. Encender el sistema**
```
php artisan serve
```
Abre en el navegador: **http://127.0.0.1:8000** (el **catálogo público** de propiedades está en **http://127.0.0.1:8000/catalogo** y no pide iniciar sesión).

Para apagarlo: en el terminal presiona **Ctrl + C**. Para volver a encenderlo: `php artisan serve` (dentro de `backend`).

**3.6. Comprobar que todo quedó bien (opcional, recomendado)**

Con el sistema apagado (o en otro terminal), ejecuta las pruebas automáticas, dentro de `backend`:
```
php artisan test
```
Debe terminar con todas las pruebas en verde, por ejemplo **`Tests: 231 passed`** (el número crece cuando se agregan casos de uso), **sin avisos ni pruebas omitidas**. Si aparecen líneas rojas `FAIL` o avisos `!`, mira la sección 8.
Las pruebas usan una base temporal en memoria: **no tocan tus datos de PostgreSQL**.

## 4. Usuarios de prueba

Los usuarios de prueba (uno o más por rol) se crean al preparar la base: sus datos de acceso están en el seeder, `backend/database/seeders` (`UsuarioSeeder.php` y `DemoCrmSeeder.php`).

| Rol | Qué puede hacer |
|---|---|
| Administrador | Todo: usuarios, propiedades (incluido el cambio de estado y la baja), **todos** los prospectos del CRM (puede reasignarlos) y **bitácora** |
| Agente Inmobiliario | Registrar y modificar propiedades, cambiar el estado de las suyas, registrar clientes interesados y gestionar **sus** prospectos del CRM. Hay varios agentes de prueba: cada uno ve solo **sus** prospectos y no puede cambiar el estado de las propiedades de otro |
| Asistente Administrativo | Cobra y devuelve el efectivo de las **reservas**, **registra pagos** de los contratos (efectivo o tarjeta), consulta el **historial de pagos** y emite los **comprobantes** |
| Cliente | Entra al portal «Mis contratos y pagos». Esta cuenta de prueba no está asociada a ningún cliente del CRM, así que su portal sale vacío. Las cuentas reales de clientes se crean solas (ver la sección 5) |

El panel de inicio muestra una tarjeta por módulo (Usuarios, Propiedades, Prospectos CRM, Catálogo, Calendario de visitas, Reservas, Contratos, Registrar pago, Historial de pagos, Reportes, Panel de indicadores, Propietarios, Categorías, Bitácora), solo las que el rol puede usar; se configuran en `backend/config/paquetes.php`, donde cada tarjeta indica a cuál de los 6 paquetes del documento pertenece. El Cliente ve únicamente «Mis contratos y pagos». El número del caso de uso aparece, en gris suave, junto al título de cada pantalla (por ejemplo «Agendar visita (CU14)»).

El **catálogo público** (CU9, CU10 y CU11) lo puede ver cualquier persona, con o sin sesión. Los correos se guardan y se buscan siempre en **minúsculas**. Si el equipo creó más usuarios, los ves en el menú *Usuarios* con el administrador.

**Recuperar contraseña (CU3) en local:** el correo no se envía de verdad. El enlace queda guardado en el archivo
`backend/storage/logs/laravel.log`. Ábrelo en VS Code, presiona **Ctrl + F**, busca `ENLACE DE RECUPERACION` y copia el enlace en el navegador.

**Recuperar contraseña (CU3) en Railway:** el correo sí se envía de verdad, por la API de Brevo (`MAIL_MAILER=brevo`, `BREVO_API_KEY` y `MAIL_FROM_ADDRESS` en las variables del servicio). Railway bloquea el correo SMTP en los planes gratuitos, por eso se usa una API web. El correo llega al correo registrado del usuario; si no aparece, revisa la carpeta de spam.

## 5. Reglas importantes del sistema

- **Alcance geográfico:** solo se pueden registrar propiedades en **Santa Cruz de la Sierra, dentro del 4.º anillo**. El mapa de "Registrar/Modificar propiedad" muestra el límite; fuera de él el sistema rechaza la propiedad. La configuración está en `backend/config/santacruz.php`.
- **Precios en dólares (USD $).**
- **Baja lógica:** "Eliminar propiedad" no borra el registro, lo pasa a estado *Baja* y guarda el motivo. Una propiedad *Reservada* no puede darse de baja.
- **Estados de una propiedad (CU8):** Disponible, Reservado y Vendido (si es venta) o Alquilado (si es alquiler o anticrético). La baja se hace solo con el CU7. Para volver a dejar *Disponible* una propiedad vendida o alquilada hay que escribir el motivo. El Agente solo cambia el estado de las propiedades que él registró.
- **Catálogo público (CU9–CU11):** solo muestra propiedades en estado *Disponible*. Se busca por título, zona, dirección o código (por ejemplo `LIT-0007`) y se filtra por tipo, categoría, precio, zona, superficie, habitaciones y baños.
- **Clientes interesados (CU12):** el formulario "Me interesa" de la ficha no pide iniciar sesión (máximo 6 envíos por minuto). Pide el nombre y al menos el correo o el teléfono. Si la persona ya existe (mismo correo o teléfono) no se duplica: se le suma el interés. El prospecto queda asignado al agente de la propiedad; si no tiene agente activo, queda *sin asignar* para que el administrador lo reasigne.
- **Seguimiento de prospectos (CU13):** Nuevo → Contactado → En negociación → Cerrado o Descartado. Cada contacto con el prospecto se registra con el CU18 (historial de contactos); no es lo mismo que el estado de seguimiento.
- **Imagen de portada:** cada propiedad tiene una imagen principal que se muestra en el listado.
- **Historial de propiedades:** cada registro, cambio y baja de una propiedad queda guardado en la tabla `historial`.
- **Bitácora (Administrador):** registra quién hizo qué, cuándo y desde qué IP (inicios de sesión, intentos fallidos, cambios en usuarios y propiedades). Menú Panel → Bitácora.
- Si el administrador desactiva una cuenta, esa persona pierde el acceso incluso si tenía la sesión abierta.

**Reglas del Ciclo III (agenda, reservas, contratos y pagos):**

- **Visitas (CU14–CU17):** el cliente agenda sin iniciar sesión desde la ficha de una propiedad *Disponible*; el Agente o el Administrador también pueden agendar en nombre de un cliente. Horario de 08:00 a 18:00 en bloques de 1 hora, con la hora de Bolivia. El agente de la propiedad no puede tener dos visitas a la vez (las canceladas no ocupan horario). Reagendar y cancelar piden el motivo; la visita cancelada se conserva. El calendario (mes o semana) lo ve cada agente con lo suyo y el Administrador con todo; desde el detalle también se puede marcar una visita como realizada.
- **Reservas (CU26):** se pagan **en efectivo** (dólares o bolivianos), con o sin visita previa. Las registra el Agente (sus propiedades y prospectos) o, si el agente no puede, el Asistente o el Administrador. Mínimo: 1 % del precio. La propiedad pasa a *Reservado* hasta la fecha de plazo. Si el cliente **no formaliza la compra** (la reserva se cancela o vence), se le devuelve en efectivo el **80 %** y la empresa retiene el **20 %** (`RESERVA_RETENCION` en el `.env`); las reservas vencidas o canceladas se conservan como respaldo. Si la formaliza, el dinero de la reserva pasa a ser el **primer pago del contrato**. Los recibos de reserva y de devolución (`RV-AAAA-000001`, `DV-AAAA-000001`) no son el comprobante del pago formal.
- **Contratos (CU27):** el contrato es de la propiedad y del cliente, en **dólares**; el tipo (venta, alquiler o anticrético) sale de la propiedad. La propiedad pasa a *Vendido* o *Alquilado*; si se rescinde (motivo obligatorio), vuelve a *Disponible*.
- **Pagos (CU28):** los registra el Asistente o el Administrador sobre contratos vigentes; no pueden superar el saldo. Se pagan en **dólares o bolivianos**; en bolivianos el **tipo de cambio oficial del día es obligatorio** y se escribe a mano (el contrato no se recalcula nunca: cada pago guarda el tipo de cambio de su día). El saldo del contrato se calcula en dólares. También se puede pagar **con tarjeta** (Stripe, ver la sección 10): con tarjeta el pago es **siempre en dólares** y no lleva tipo de cambio manual; en la página de Stripe el cliente puede elegir pagar en bolivianos (con el tipo de cambio de **Stripe**, no el de la empresa) y el sistema guarda lo que pagó, pero el pago se registra y descuenta en dólares.
- **Comprobante (CU30):** cada pago pagado tiene un comprobante `CP-AAAA-000001`, único, que se puede imprimir o guardar como PDF; al volver a emitirlo conserva su número.
- **Cuenta del cliente:** después del primer pago de un cliente que tiene correo, se le crea una cuenta con rol Cliente y recibe un correo («Activa tu cuenta») con un enlace para establecer su contraseña. Con ella ve **solo sus** contratos, pagos y comprobantes y puede pagar con tarjeta. Si el cliente no tiene correo, el pago se registra igual y se avisa que se registre el correo.

**Reglas del Ciclo IV (CRM, propiedades, reportes y administración):**

- **Seguimiento (CU18):** el Agente (en sus prospectos) o el Administrador registra cada contacto: medio (llamada, WhatsApp, correo, reunión u otro), nota, fecha y hora (no futura), propiedad tratada y próximo contacto (opcionales, este último posterior a hoy). Los seguimientos **no se editan ni se eliminan**. El detalle del prospecto muestra el último contacto y el próximo.
- **Imágenes (CU19):** hasta **8 por propiedad**, JPG, PNG o WebP de hasta **4 MB**; si la tanda supera 8 no se guarda ninguna. Una sola portada; no se puede eliminar la última imagen. Cada cambio queda en el historial y la bitácora.
- **Geolocalización (CU21):** el punto debe estar dentro del 4.º anillo (misma regla de CU5 y CU6). Si el mapa no carga, se escriben las coordenadas a mano. «Mapa de la cartera» muestra las propiedades vigentes con ubicación y filtra por zona (la zona es el texto de `ubicacion.zona`; no existe una tabla de zonas).
- **Propietarios (CU22):** Agente y Administrador los gestionan; **eliminar es solo del Administrador** y nunca si el propietario tiene propiedades. **Categorías (CU23):** solo el Administrador; no se elimina una categoría en uso.
- **Inquilinos (CU24):** un solo inquilino por cliente; registrar de nuevo lo actualiza. Se puede pasar a *Inactivo* sin borrar nada.
- **Reseñas (CU25):** solo el Cliente con contrato *Vigente* o *Finalizado* sobre la propiedad (el rescindido no habilita), una reseña de 1 a 5 por propiedad. Se ve en la ficha pública con el promedio y solo el primer nombre del cliente.
- **Historial (CU31):** el Administrador ve el de cualquier propiedad (también las dadas de baja); el Agente, solo el de las suyas.
- **Reportes (CU20):** de solo lectura. El Administrador ve todos los tipos; el Agente propiedades, clientes y visitas **suyos**; el Asistente contratos y pagos. Se exportan a **PDF** (hasta 300 filas) y **Excel** (hasta 5000); más de 5000 filas piden afinar los filtros. Ver la sección 11.
## 6. Cómo está organizado el código (para la defensa)

El repositorio se divide en **backend** (lógica y datos) y **frontend** (pantallas). Cada **paquete** del documento es una carpeta con el mismo nombre en las dos partes, y cada **caso de uso** es una subcarpeta:

```
lit-inmobiliaria/
├── backend/                         ← proyecto Laravel (lógica, base de datos, rutas)
│   ├── app/Modules/
│   │   ├── AutentificacionSeguridad/ ← P1: Autentificación y Seguridad
│   │   │   ├── routes.php           ← rutas (URLs) del paquete
│   │   │   ├── CU1_IniciarSesion/   ← CU1: controlador + validación
│   │   │   ├── CU2_CerrarSesion/
│   │   │   ├── CU3_RecuperarContrasena/
│   │   │   └── CU4_GestionarUsuarios/
│   │   ├── GestionPropiedades/      ← P2: Gestión de propiedades
│   │   │   ├── CU5_RegistrarPropiedad/
│   │   │   ├── CU6_ModificarPropiedad/
│   │   │   ├── CU7_EliminarPropiedad/
│   │   │   ├── CU8_CambiarEstado/
│   │   │   ├── CU19_CargarImagenes/ · CU21_GestionarGeolocalizacion/
│   │   │   └── Compartido/          ← lo que usan CU5 a CU8 (formulario, listado, mapa, imágenes)
│   │   ├── BusquedaConsulta/        ← P3: Búsqueda y consulta de inmuebles (catálogo público)
│   │   │   ├── CU9_BuscarPropiedades/
│   │   │   ├── CU10_FiltrarPropiedades/
│   │   │   ├── CU11_VerDetallePropiedad/
│   │   │   ├── CU32_AsistenteVirtual/
│   │   │   └── Compartido/          ← la búsqueda que comparten el catálogo y el inventario
│   │   ├── CrmGestionClientes/      ← P4: CRM y gestión de clientes
│   │   │   ├── CU12_RegistrarClienteInteresado/
│   │   │   ├── CU13_GestionarProspectos/
│   │   │   ├── CU18_RegistrarSeguimiento/ · CU24_GestionarInquilinos/ · CU25_RegistrarResena/
│   │   │   └── Compartido/          ← regla de acceso a prospectos (CU13, CU18 y CU24)
│   │   ├── AgendaVisitasPagos/      ← P5: Agenda, Visitas y Pagos (ciclo 3)
│   │   │   ├── CU14_AgendarVisita/ · CU15_ReagendarVisita/ · CU16_CancelarVisita/ · CU17_VerCalendarioVisitas/
│   │   │   ├── CU26_GestionarReservas/ · CU27_GestionarContratos/
│   │   │   ├── CU28_RegistrarPago/ · CU29_ConsultarHistorialPagos/ · CU30_GenerarComprobante/
│   │   │   ├── PortalCliente/       ← «Mis contratos y pagos» (rol Cliente)
│   │   │   └── Compartido/          ← agenda, dinero de reservas, comprobantes, pago con tarjeta, cuenta del cliente
│   │   └── ReportesAdministracion/  ← P6: Reportes y administración
│   │       ├── CU20_GenerarReportes/ · CU22_GestionarPropietarios/ · CU23_GestionarCategorias/ · CU31_ConsultarHistorialPropiedad/
│   │       ├── CU33_PanelIndicadores/
│   │       └── Bitacora/            ← bitácora del administrador (no es un caso de uso)
│   ├── app/Models/                  ← una clase por tabla del diagrama de clases
│   ├── app/Services/                ← HistorialService, BitacoraService, InstantaneaDatos (datos compartidos) y StripeService (pagos con tarjeta)
│   ├── config/paquetes.php          ← los 6 paquetes y las tarjetas del panel de cada rol
│   ├── database/migrations/         ← creación de las tablas en PostgreSQL
│   ├── database/datos/              ← datos compartidos del equipo: datos.json + fotos (uploads)
│   ├── database/seeders/            ← cargan los datos compartidos (o los de ejemplo si no existen)
│   └── tests/                       ← pruebas automáticas
└── frontend/                        ← pantallas (Blade + Bootstrap)
    ├── AutentificacionSeguridad/ · GestionPropiedades/ · BusquedaConsulta/ · CrmGestionClientes/ · AgendaVisitasPagos/ · ReportesAdministracion/   ← pantalla de cada CU, misma ruta que en backend
    ├── layouts/                     ← diseño general (menú, estructura de la página)
    ├── components/                  ← campos reutilizables
    └── errors/                      ← pantallas de error (403, 404, 413, 419, 429)
```

Dentro de cada CU del backend hay siempre:

| Archivo | Qué hace |
|---|---|
| `...Controller.php` | La lógica del caso de uso. Sus comentarios del inicio repiten los pasos del flujo principal del documento |
| `...Request.php` | Las validaciones del formulario (campos obligatorios, formatos, reglas) |

Y la pantalla del mismo CU está en `frontend/<Paquete>/<CU>/*.blade.php`.

**Cómo explicar un caso de uso en la defensa** (ejemplo CU5 Registrar propiedad): el usuario abre la URL → la ruta está en `backend/app/Modules/GestionPropiedades/routes.php` → llama a `RegistrarPropiedadController` → que valida con `RegistrarPropiedadRequest` → guarda con los modelos (`Propiedad`, `Ubicacion`, `Imagen`) → deja registro en el historial y la bitácora → muestra la pantalla `frontend/GestionPropiedades/CU5_RegistrarPropiedad/crear.blade.php`.

## 7. Uso diario

Cuando alguien sube cambios y quieres actualizar tu copia (dentro de `backend`):
```
git pull
composer install
php artisan migrate
```
- `php artisan migrate` solo agrega las tablas/columnas nuevas, **no borra datos**. El Ciclo II agrega las tablas `cliente` e `interes` (CRM); el Ciclo III agrega `visita`, `reserva`, `contrato`, `pago`, `tipopago` y `movimientoreserva`, y dos columnas (`cliente.idusuariocuenta` y las de `reserva`), todo sin tocar lo que ya existía.
- Para volver a empezar de cero (borra TODOS tus datos locales y recarga los datos compartidos del equipo): `php artisan migrate:fresh --seed`. Si el equipo actualizó los datos compartidos (`database/datos`), ejecútalo también después del `git pull` para recibirlos.
- `php artisan db:seed` **no** carga los datos compartidos si tu base ya tiene datos (avisa y no toca nada): así no pierdes lo que hiciste.
- **Datos de prueba del CRM (Ciclo II):** `php artisan db:seed --class=DemoCrmSeeder` agrega 2 agentes más (sus datos de acceso están en el seeder), una propiedad para cada uno y varios prospectos repartidos. Sirve para probar la reasignación de prospectos y que cada agente vea solo lo suyo. **Quien cargó los datos compartidos con `migrate:fresh --seed` ya los tiene**: este comando solo hace falta si tu base se creó antes de esos datos. **No borra ni cambia nada de lo que ya tienes** y se puede ejecutar varias veces.
- **No uses** `php artisan db:seed --class=PropiedadSeeder`: reemplaza las fotos de las propiedades por las fotos de ejemplo de `database/seeders/imagenes`.
- Lo que cada uno crea desde el sistema (propiedades, fotos, usuarios, bitácora) queda **solo en su computadora**: las fotos subidas están en `backend/public/uploads`, que Git ignora. Para que el resto del equipo reciba esos datos hay que actualizar los datos compartidos (siguiente punto).

**Actualizar los datos compartidos del equipo** (hazlo solo cuando el grupo quiera que todos reciban tus datos actuales; avisa antes, porque reemplaza el archivo anterior):
```
cd backend
php artisan datos:exportar
cd ..
git status
git add backend/database/datos
git commit -m "Actualiza los datos compartidos"
git push
```
`datos:exportar` guarda todas las tablas del sistema en `backend/database/datos/datos.json` (es texto: puedes abrirlo y revisar qué se comparte) y copia las fotos de las propiedades a `backend/database/datos/uploads`. Las tablas nuevas de los próximos casos de uso entran solas (las conversaciones del asistente virtual no se comparten). Los demás hacen `git pull` y `php artisan migrate:fresh --seed`.
**No compartas datos reales de personas** (correos o teléfonos de clientes verdaderos): el repositorio es de la materia.

Para subir tus cambios:
```
git status
git add .
git commit -m "Describe lo que hiciste"
git push
```
Nunca subas el archivo `.env` (ya está ignorado por Git).

## 8. Problemas frecuentes

| Mensaje / síntoma | Solución |
|---|---|
| `Failed opening required '.../vendor/autoload.php'` | Falta instalar las librerías: en el terminal, dentro de `backend`, ejecuta `composer install` |
| `could not find driver` | Falta activar una extensión de base de datos de PHP. Si ocurre al correr el sistema, son `pdo_pgsql` y `pgsql`; si ocurre en `php artisan test`, son `pdo_sqlite` y `sqlite3`. Ejecuta `php --ini` para ver cuál es tu `php.ini`, ábrelo, quita el `;` de esas líneas `extension=...`, guarda y abre un terminal nuevo. Comprueba con `php -m \| findstr /i "pgsql sqlite gd"` (deben salir las cinco) |
| `GD extension is not installed` (en `php artisan test`) | Falta `extension=gd` en el `php.ini`. Quita el `;`, guarda, abre un terminal nuevo y comprueba con `php -m \| findstr /i gd` |
| Quité el `;` del `php.ini` pero sigue sin funcionar | Casi siempre es un **segundo PHP** (de otro programa o de una instalación anterior) que va primero en el PATH. Ejecuta `where.exe php` y `php --ini`: el PHP y el `php.ini` que aparecen deben ser los de `C:\php`. Si no, edita ese `php.ini` o quita del PATH la carpeta del otro PHP. Después **cierra y abre** el terminal y VS Code |
| Cambié el `php.ini` y al rato vuelve a estar como antes | Tenías el `php.ini` abierto en VS Code con una versión vieja y la guardó encima. Cierra esa pestaña sin guardar, vuelve a abrir el archivo, repite el cambio y guarda con **Ctrl + S** |
| `Your PHP version ... does not satisfy` / `ext-... is missing` al hacer `composer install` | Tu PHP es menor a 8.3 o falta una extensión (`mbstring`, `openssl`, `fileinfo`, `zip`, `curl`). Revisa la sección 1.1 y `php -v` |
| `cd backend` dice que no existe la carpeta | Tu copia es de la estructura vieja. Dentro de `lit-inmobiliaria` ejecuta `git pull` y revisa con `git branch` que estás en la rama que indique el equipo |
| `VCRUNTIME140.dll` o el PHP se cierra sin mensaje | Instala el *Visual C++ Redistributable x64* de Microsoft y vuelve a abrir el terminal |
| `No application encryption key has been specified` | Falta `php artisan key:generate` (dentro de `backend`, después de crear el `.env`) |
| `could not translate host name` / `SQLSTATE[HY000] [2002]` | `DB_HOST` en tu `.env` debe ser `127.0.0.1` y PostgreSQL debe estar encendido |
| Error de permisos al escribir `storage/logs/laravel.log` o `bootstrap/cache` | Mueve el proyecto a una carpeta simple como `C:\proyectos` (fuera de OneDrive y de *Archivos de programa*) y cierra programas que la tengan abierta (antivirus, OneDrive) |
| `SQLSTATE[08006] ... Connection refused` | PostgreSQL está apagado o el puerto no es 5432. Abre *Servicios* de Windows, busca `postgresql-x64-...` y pulsa **Iniciar** |
| `database "lit_inmobiliaria" does not exist` | Falta el paso 3.1 (crear la base de datos en pgAdmin) |
| `password authentication failed for user "postgres"` | La contraseña de `DB_PASSWORD` en `backend/.env` no es la de tu PostgreSQL |
| Cambié `.env` y no hace efecto | `php artisan config:clear` y reinicia `php artisan serve` |
| Las tablas se crearon en SQLite / no veo mis tablas en pgAdmin | El `.env` no se guardó con `DB_CONNECTION=pgsql`. Guárdalo (Ctrl + S) y repite `php artisan migrate:fresh --seed` |
| `Port 8000 is in use` | Usa otro puerto: `php artisan serve --port=8001` |
| "La página expiró" (419) al subir fotos | Las imágenes son muy pesadas. Máximo 4 MB cada una. Si persiste, sube `post_max_size` y `upload_max_filesize` en tu `php.ini` |
| El mapa se ve gris o sin calles | El diseño funciona sin internet, pero **los mapas necesitan internet** |
| Las propiedades salen sin foto | Las fotos vienen en `backend/database/datos/uploads` y se copian a `backend/public/uploads` al hacer `php artisan migrate:fresh --seed` (borra tus datos locales y recarga los del equipo). Comprueba que hiciste `git pull` y que existe esa carpeta |
| `El archivo trae tablas que tu base de datos no tiene` al hacer `--seed` | Falta ejecutar las migraciones nuevas: `php artisan migrate:fresh --seed` (o `php artisan migrate` si no quieres borrar datos) |
| `La base ya tiene datos: no se cargó el archivo compartido` | Es un aviso, no un error: para recibir los datos del equipo debes empezar de cero con `php artisan migrate:fresh --seed` |
| `composer` o `php` "no se reconoce" | Ver sección 1 (instalar PHP/Composer, agregar `C:\php` al PATH y **reabrir** el terminal o VS Code) |

## 9. Trabajo en equipo (cuando se repartan los casos de uso)

Una rama por caso de uso: `git checkout -b cu8-nombre-del-caso`, trabajar, `git push -u origin cu8-nombre-del-caso`
y abrir un *Pull Request* hacia `main` en GitHub. Avisar en el grupo antes de modificar archivos compartidos
(`frontend/layouts/app.blade.php`, `frontend/AutentificacionSeguridad/CU1_IniciarSesion/panel.blade.php`, `backend/app/Providers/AppServiceProvider.php`, `backend/database/seeders/DatabaseSeeder.php`).

## 10. Pagos con tarjeta (Stripe, modo de prueba) y variables del Ciclo III

El pago con tarjeta usa **Stripe Checkout en modo de prueba**: no se cobra dinero real. El efectivo y todo lo demás funcionan sin Stripe.

**Variables del `backend/.env`** (están vacías en `backend/.env.example`; las llaves reales van **solo** en tu `.env` o en las variables de Railway, nunca en el repositorio ni en el chat):

| Variable | Para qué sirve |
|---|---|
| `STRIPE_SECRET` | Llave secreta **de prueba** de tu cuenta de Stripe (empieza con `sk_test_`) |
| `STRIPE_WEBHOOK_SECRET` | Secreto de firma del webhook (empieza con `whsec_`) |
| `RESERVA_RETENCION` | Porcentaje de la reserva que retiene la empresa si el cliente no formaliza la compra (por defecto 20) |
| `RESERVA_MINIMO` | Mínimo para reservar, como porcentaje del precio (por defecto 1) |

Después de cambiar el `.env`: `php artisan config:clear`.

**Cómo probar un pago con tarjeta en tu computadora:**

1. Crea una cuenta gratuita en Stripe y, en el modo de prueba, copia tu llave secreta (`sk_test_...`) en `STRIPE_SECRET`.
2. Inicia el sistema (`php artisan serve`) con el Asistente o el Administrador, abre **Registrar pago**, elige un contrato vigente con saldo, método **Tarjeta** (se ocultan la moneda y el tipo de cambio: es en dólares), un monto en dólares (mínimo 0.50) y pulsa **Registrar pago**. Se abre la página de Stripe.
3. Escribe una **tarjeta de prueba** (cualquier fecha futura, cualquier CVC de 3 dígitos y cualquier código postal):
   - `4242 4242 4242 4242` → el pago se cobra y vuelves al sistema con el comprobante.
   - `4000 0000 0000 0002` → la tarjeta es rechazada: el pago no se cobra y queda pendiente.
4. **Webhook en local (opcional):** instala la Stripe CLI, ejecuta `stripe login` y luego `stripe listen --forward-to localhost:8000/stripe/webhook`. La consola muestra un secreto `whsec_...`: ponlo en `STRIPE_WEBHOOK_SECRET` y ejecuta `php artisan config:clear`. Con `stripe listen` encendido, los pagos de prueba se confirman también por el webhook (y el comprobante no se duplica).
5. **En Railway:** en el panel de Stripe (modo de prueba) crea un endpoint de webhook a `https://lit-inmobiliaria-production.up.railway.app/stripe/webhook` con el evento `checkout.session.completed`, y copia `STRIPE_SECRET` y `STRIPE_WEBHOOK_SECRET` en las variables del servicio.

**Pagar en bolivianos en la página de Stripe (Adaptive Pricing):** el sistema no desactiva la conversión automática de Stripe. Si está activa en tu cuenta (Dashboard de Stripe → Settings → Adaptive Pricing, en modo de prueba o en producción), el cliente verá un selector para pagar en dólares o en su moneda local. Para probarlo, al crear la sesión usa un correo con ubicación (por ejemplo `prueba+location_BO@ejemplo.com` en el campo de correo de Stripe). Si el cliente paga en bolivianos, el pago se sigue registrando por el monto en dólares y se guardan además lo que pagó en bolivianos y el tipo de cambio que aplicó Stripe, que se ven en el comprobante, el historial y el portal. Si Adaptive Pricing no está activo, la página de Stripe solo ofrece dólares y todo funciona igual.

Las pruebas automáticas (`php artisan test`) **nunca** llaman a Stripe: usan un servicio simulado, así que no necesitan llaves.

**Cuota mensual y pagos sin completar.** En «Mis contratos y pagos» el monto del pago con tarjeta viene con la cuota mensual del contrato de alquiler (monto / número de cuotas; lo que falta de ella si ya se pagó una parte), con atajos «Pagar cuota del mes» y «Pagar saldo total»; en Venta y Anticrético no hay cuotas y viene el saldo. El servidor valida el monto igual que siempre. Un pago con tarjeta que se abandona en Stripe queda PENDIENTE hasta que Stripe avisa que venció (`checkout.session.expired`) o hasta que el comando `php artisan pagos:expirar-pendientes` (programado cada hora, y también al abrir el contrato) lo pasa a EXPIRADO tras 24 h, consultando antes a Stripe. Los expirados y cancelados se ven aparte («Intentos sin completar»), no son deuda ni ingreso y no avisan al panel en tiempo real. Para un pago puntual: `php artisan pagos:expirar-pendientes --id=N --simular` (solo muestra) y luego sin `--simular`. El comando programado necesita que corra el programador de Laravel (`php artisan schedule:work` o un cron con `schedule:run` cada minuto).

## 11. Reportes con IA, voz y variables del Ciclo IV

**Reportes (CU20).** Menú Panel → Reportes. Se pueden pedir **a mano** (tipo, fechas, estado, agente, zona y agrupación) o **describiéndolo** («propiedades disponibles por categoría»). La IA (Google Gemini) **solo recibe la frase** y devuelve criterios; el sistema los valida con el rol del usuario. Si son válidos, **genera el reporte directo** (con la línea «Criterios usados» y el enlace «Ajustar criterios» para cambiarlos en el formulario manual). Si la IA no entiende o los criterios no son válidos para el rol, **no genera nada** y muestra lo que sí interpretó para que el usuario lo corrija y confirme. La IA **nunca consulta la base de datos ni recibe datos personales**: para redactar el resumen solo recibe totales y conteos (los agentes se envían como «Agente 1», «Agente 2»…). Sin llave de IA o con el servicio caído, el módulo sigue funcionando con los filtros manuales.

**Voz.** Con Google Chrome o Microsoft Edge: botón **Hablar** (dicta la solicitud), confirmación por voz cuando hay que corregir la solicitud («confirmar» / «cancelar»), **Leer resultado** y comandos tras el resultado («PDF», «Excel», «leer», «detener»). Usa el reconocimiento de voz del navegador (Chrome y Edge envían el audio a sus servidores), pide permiso del micrófono y necesita internet y HTTPS o `localhost`. Firefox no soporta el dictado.

**Variables del `backend/.env`** (vacías en `backend/.env.example`; la llave real va **solo** en tu `.env` o en las variables de Railway):

| Variable | Para qué sirve |
|---|---|
| `GEMINI_API_KEY` | Llave de Google Gemini. Sin ella no aparece el dictado ni «Interpretar con IA» |
| `IA_MODELO` | Opcional. Por defecto `gemini-flash-lite-latest` |

Las pruebas automáticas **nunca** llaman a Gemini (usan respuestas simuladas).

**Exportación y memoria.** El Excel escribe por bloques y aguanta 5000 filas con poca memoria. El PDF (dompdf) gasta unos 0,33 MB por fila y el servidor limita PHP a 256 MB, por eso el PDF admite **hasta 300 filas**; si el reporte es más grande se pide usar Excel o afinar los filtros. Librerías: `dompdf/dompdf` y `openspout/openspout`.

**Si la IA no conecta en tu computadora con Windows** (`cURL error 60`): tu PHP no tiene certificados raíz. Descarga `cacert.pem` de <https://curl.se/ca/cacert.pem>, guárdalo (por ejemplo en `C:\php\extras\`) y en `C:\php\php.ini` pon `curl.cainfo="C:\php\extras\cacert.pem"` y `openssl.cafile="C:\php\extras\cacert.pem"`; reabre el terminal. En Railway no hace falta.

**Datos ficticios para probar los reportes.** `php artisan demo:poblar-reportes` crea datos de prueba realistas de los últimos 4 meses (8 propiedades, una por sector, en los sectores con menos propiedades reales y nunca en Equipetrol ni Zona Norte; `--sectores=` permite elegirlos a mano; clientes, seguimientos, visitas, reservas, contratos, pagos, inquilinos y reseñas) para ver los reportes con resultados. Solo **inserta** filas nuevas y las marca como demo (propietarios `DEMO - …` y clientes `@demo.lit.test`): `--quitar` borra todo lo demo y solo lo demo, `--fresh` lo recrea y `--sql=ruta` escribe el mismo plan como script SQL para PostgreSQL (con `--quitar --sql=ruta`, el script que lo borra). Usa los agentes que ya existen, no crea usuarios y no corre en producción sin `--force`. `php artisan datos:exportar` se niega mientras haya datos demo para que nunca entren al archivo compartido del equipo.

**Base de datos del ciclo.** Las migraciones `2026_11_21_000028` a `000030` (`seguimiento`, `inquilino`, `resena`) son aditivas e idempotentes: no tocan los datos existentes y `php artisan migrate` puede correrse varias veces.

## 12. Asistente virtual (CU32)

En el **catálogo público** y en la ficha de cada propiedad aparece **Vale**, la asesora virtual de LIT, de pie en la esquina inferior derecha (con un globo «¡Hola! ¿Buscas propiedad?»); al tocarla, el chat se abre como un globo de diálogo grande con colita hacia ella, y se puede minimizar o ocultar a Vale (queda una pestaña «Vale» para volver a llamarla). Vale se muestra como un avatar circular con una ilustración de busto (`backend/public/img/vale-sm.png`), con un anillo azul LIT, animado solo con CSS: respira en reposo, salta al saludar, muestra tres puntos al pensar, el anillo pulsa al responder (sigue a la voz si la lectura en voz alta está activa), emite ondas al escuchar y tiembla con un anillo ámbar si hay un error. Con «movimiento reducido» en el sistema operativo no se anima. Es solo la presentación: el chat, las rutas, las tablas y los límites son los mismos. El visitante escribe o dicta lo que busca («departamento en alquiler en Equipetrol hasta 500», «¿qué hay nuevo?», «algo más barato») y recibe hasta 3 propiedades **disponibles** con enlace a la ficha y para agendar visita. No pide iniciar sesión y recuerda lo pedido durante la conversación.

La búsqueda la hace **siempre el sistema**. La IA (Google Gemini) se usa solo para **interpretar** la frase y **redactar** la respuesta: no consulta la base ni recibe datos de propietarios o clientes, y lo que devuelve se valida antes de usarse. **Modo básico:** sin llave, con la IA caída o al llegar al tope del día, el asistente sigue respondiendo con reglas propias y textos fijos.

Límites: mensajes de hasta 300 caracteres y 15 por minuto por conexión. Antes de guardar o de enviar un mensaje a la IA se quitan correos, teléfonos y el nombre que la persona diga de sí misma.

**Depurar conversaciones antiguas.** El comando no está programado: hay que ejecutarlo a mano, por ejemplo **una vez al mes**. Borra las conversaciones (y sus mensajes) sin actividad hace más de 30 días y dice cuántas borró; el plazo está en `backend/config/asistente.php` (`dias_conservacion`). En tu computadora, dentro de `backend`:
```
php artisan asistente:depurar
```
En Railway se ejecuta el mismo comando en la consola del servicio. Ten en cuenta que el panel de indicadores (CU33) deja de contar las conversaciones borradas.

**Voz:** con Google Chrome o Microsoft Edge y permiso del micrófono se puede dictar la consulta y escuchar la respuesta (mismas condiciones que la voz de la sección 11).

Variables opcionales del `backend/.env` (usa la misma `GEMINI_API_KEY` de la sección 11):

| Variable | Para qué sirve |
|---|---|
| `ASISTENTE_LIMITE_DIARIO_IA` | Respuestas con IA por día antes de pasar al modo básico (por defecto 300) |
| `ASISTENTE_DIAS_NOVEDADES` | Días que una propiedad se considera nueva (por defecto 30) |

## 13. Panel de indicadores (CU33)

Menú Panel → **Panel de indicadores** (`/indicadores`): cifras y gráficos de los últimos 30 días, 90 días, 6 meses o 12 meses, comparados con el periodo anterior. Lo que ve cada rol se decide en el servidor:

| Rol | Qué ve |
|---|---|
| Administrador | Todo, y puede filtrar por agente |
| Agente | Solo lo suyo: contratos, prospectos, visitas, propiedades y calificación (sin ingresos) |
| Asistente | Ingresos, contratos nuevos y contratos por vencer |

Las cifras se guardan 60 segundos (se descartan al instante cuando algo cambia). **Modo presentación:** pantalla completa con las cifras grandes y se sale con **Esc**. Los gráficos usan Chart.js, incluido en el proyecto (`backend/public/vendor/chartjs`).

**Tiempo real (Laravel Reverb).** Cuando alguien registra un pago, contrato, visita, etc., el panel se actualiza solo y muestra "En vivo" (o "Reconectando…"). El servidor solo avisa el tipo de cambio por canales privados según el rol (sin cifras); el navegador vuelve a pedir las cifras con sus permisos. Necesita un servicio Reverb (`php artisan reverb:start`) y las variables `REVERB_*` de `backend/.env.example`; sin ellas el panel funciona igual con el botón **Actualizar**.

**Datos ficticios del Ciclo V** (para ver el panel y el asistente con contenido), dentro de `backend`:

```
php artisan demo:poblar-reportes --ciclo5             # los agrega (si ya están, no duplica)
php artisan demo:poblar-reportes --ciclo5 --quitar    # borra solo los del Ciclo V
```
Con `--ciclo5 --sql=ruta` se escribe el mismo plan como script SQL para PostgreSQL, y con `--ciclo5 --quitar --sql=ruta` el que lo borra. Si también se van a cargar por SQL los datos de la sección 11, hay que cargarlos antes. `--quitar` sin `--ciclo5` borra todo lo demo.

**Para probar:** usa las cuentas de la sección 4 (Administrador, Agente y Asistente); el asistente virtual no necesita cuenta.

**Base de datos del ciclo.** Las migraciones `2026_12_09_000032` y `000033` (`conversacion` y `mensajeasistente`) son aditivas e idempotentes. El panel de indicadores no crea tablas.

## Créditos

- Ilustración del avatar de Vale: [AUTOR/SITIO — completar según la licencia de descarga].
