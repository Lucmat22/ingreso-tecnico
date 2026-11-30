# Portal de Ingreso Técnico — Lucmatek

Sistema web en **PHP** para registrar el **ingreso de equipos a servicio técnico**:
cuando un cliente deja un computador en el taller, el técnico crea una orden de
ingreso con los datos del cliente, el equipo, su estado físico, un checklist de
recepción y fotos; el sistema genera un **comprobante PDF firmado
electrónicamente**, lo envía por correo al cliente y permite que el propio
cliente suba fotos del equipo desde su celular escaneando un **código QR**, sin
necesitar cuenta.

> **Autor:** Lucas Matías Guanin Chusin — Lucmatek (Quito, Ecuador)
> Proyecto real, nacido de la operación diaria de un taller de servicio técnico.

## El problema

En un taller, el papel se pierde y las discusiones sobran: *«mi laptop no venía
rayada»*, *«yo sí dejé el cargador»*. Sin un registro formal, cada ingreso es un
riesgo. Este portal digitaliza ese momento:

- Orden de ingreso numerada, con checklist de estado y accesorios recibidos.
- Fotos del equipo al momento de la recepción (tomadas por el taller o subidas
  por el cliente vía QR).
- Comprobante PDF con firma electrónica (certificado `.p12`) y firma visual
  del técnico responsable.
- Copia automática por correo al cliente: queda constancia para ambas partes.

## Funcionalidades

- **Autenticación** de técnicos/administradores (hash de contraseñas, sesiones)
  y recuperación de clave por correo.
- **Clientes**: registro y edición; autocompletado por cédula/RUC.
- **Ingresos**: formulario completo (equipo, serie, hardware — procesador, RAM,
  almacenamiento, gráfica, pantalla —, piezas de reemplazo, checklist de
  recepción y de accesorios), edición posterior y listado con búsqueda.
- **Fotos por QR**: se genera una sesión temporal con QR; el cliente abre el
  enlace en su celular y sube fotos, que quedan vinculadas a la orden al
  procesar el ingreso.
- **PDF firmado**: comprobante generado con TCPDF, con firma visual y firma
  digital PKCS#12 (`openssl_pkcs12_read` + `setSignature`).
- **Correo transaccional** con PHPMailer (SMTP/STARTTLS): comprobante al
  cliente y recuperación de contraseñas.
- **Gestión de usuarios y firma global**: el administrador sube su imagen de
  firma y su certificado `.p12`; esos archivos viven **fuera** del repositorio
  (ver Seguridad).

## Stack

| Capa | Tecnología |
|---|---|
| Lenguaje | PHP (sin framework, PDO) |
| Base de datos | MySQL / MariaDB (`schema.sql` de referencia incluido) |
| PDF | TCPDF (firma digital PKCS#12 vía OpenSSL) |
| Correo | PHPMailer (SMTP + STARTTLS) |
| Frontend | HTML/CSS/JS en las mismas vistas PHP |

## Arquitectura

Aplicación PHP monolítica por páginas, con dos piezas compartidas:

- `config.php` — sesión, zona horaria y conexión PDO (lee todo de variables
  de entorno; ver `config.example.php`).
- `auth.php` — control de sesión y `require_login()` para las páginas
  protegidas.

Flujo principal:

```
login.php ──► index.php (listado de ingresos)
                 │
nuevo_ingreso.php ── crea sesión QR (sesiones_qr) ──► qr_upload.php
                 │        (el cliente sube fotos sin cuenta:
                 │         fotos_temporales)
                 ▼
procesar_ingreso.php ── crea la orden (ingresos), mueve las fotos
                 │        (fotos_ingreso) y cierra la sesión QR
                 ▼
generar_pdf.php ── TCPDF + firma .p12 ──► enviar_correo.php (PHPMailer)
```

Archivos:

| Archivo | Rol |
|---|---|
| `index.php` | Panel principal: listado y búsqueda de ingresos |
| `login.php` / `auth.php` | Acceso y control de sesión |
| `nuevo_ingreso.php` | Formulario de ingreso + generación de sesión QR |
| `procesar_ingreso.php` | Guarda la orden, vincula fotos y genera el número |
| `editar_ingreso.php` / `editar_cliente.php` | Edición de órdenes y clientes |
| `clientes.php` | Gestión de clientes |
| `qr_upload.php` / `api_fotos.php` | Subida de fotos del cliente vía QR y su API |
| `generar_pdf.php` | Comprobante PDF con firma digital y visual |
| `enviar_correo.php` | Envío del comprobante por correo (PHPMailer) |
| `recuperar_clave.php` | Recuperación de contraseña por correo |
| `usuarios.php` | Usuarios, firma visual y certificado `.p12` del administrador |
| `proxy_cedula.php` | Consulta/autocompletado de datos por cédula |
| `ofuscar.php` | Utilidad interna de ofuscación |
| `schema.sql` | Esquema de referencia (sin datos) para levantar un entorno |

## Instalación

Requisitos: PHP ≥ 7.4 con extensiones `pdo_mysql` y `openssl`, MySQL/MariaDB
y Composer.

```bash
# 1. Base de datos (esquema de referencia, sin datos)
mysql -u root -p < schema.sql

# 2. Dependencias (TCPDF y PHPMailer) con Composer
composer install

# El codigo espera las librerias en rutas locales:
#   tcpdf/tcpdf.php            -> paquete tecnickcom/tcpdf
#   PHPMailer/src/PHPMailer.php -> paquete phpmailer/phpmailer
# Copia (o enlaza) cada paquete de vendor/ a esas rutas:
cp -r vendor/tecnickcom/tcpdf   ./tcpdf
cp -r vendor/phpmailer/phpmailer ./PHPMailer

# 3. Configuracion: define las variables de entorno del servidor
#    (ver config.example.php) y usa config.php, que ya las lee con getenv().

# 4. Carpetas de subida (fuera de control de versiones)
mkdir -p uploads/firmas uploads/temp
```

Variables de entorno requeridas: `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`,
`SMTP_HOST`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM` y `FIRMA_CONTACTO`.
El detalle y un ejemplo completo están en `config.example.php`.

El primer usuario administrador se crea insertando una fila en `usuarios`
con `password_hash` generado con `password_hash()` de PHP.

## Seguridad — versión saneada para publicación

Esta es una **versión saneada** del sistema que corre en producción. Para
poder publicarla como portafolio se aplicó, de forma deliberada:

- **Cero credenciales en el código.** Todas las contraseñas y usuarios
  (base de datos y SMTP) que en la versión histórica eran literales en
  `config.php`, `enviar_correo.php` y `recuperar_clave.php` se reemplazaron
  por lecturas `getenv()`; la configuración vive fuera del repositorio
  (variables de entorno), documentada en `config.example.php`.
- **Sin `uploads/`**: no se publica ninguna foto, documento ni firma de
  clientes reales; la carpeta queda vacía (solo `.gitkeep`).
- **Sin certificados**: ningún archivo `.p12`/`.pfx`, clave ni certificado
  forma parte del repo (bloqueados además por `.gitignore`). En producción,
  el certificado del administrador se sube desde el panel y vive solo en el
  servidor.
- **Sin volcados de base de datos**: el `database.sql` histórico no se
  incluye; en su lugar hay un `schema.sql` genérico, deducido de las
  consultas del código, sin un solo dato.
- **Fuera del alcance publicado**: scripts de mantenimiento/migración de la
  base (`actualizar_bd*.php`), de reseteo (`reset_admin.php`), de prueba
  (`test_*.php`, `check_db.php`) e instaladores sueltos de librerías
  (`instalar_*.php`) no forman parte de esta versión; las librerías se
  instalan con Composer.
- El `.gitignore` bloquea por defecto `*.p12`, `*.key`, `*.pem`, `.env*`,
  `uploads/` y `*.sql` (con única excepción de `schema.sql`).

> ⚠️ **Nota de rotación:** como en la versión histórica la contraseña SMTP
> llegó a existir como literal dentro del código fuente (aunque ese código
> nunca fue público), la práctica correcta — y la recomendación que deja
> este proyecto — es **rotar la contraseña SMTP** (y cualquier credencial
> que haya vivido en código) al migrar a variables de entorno. Lo mismo
> aplica a la contraseña del certificado `.p12` si alguna vez se compartió
> el archivo fuera del servidor.

Otras prácticas que ya trae el código: contraseñas de usuario con
`password_hash`, consultas preparadas PDO en los flujos principales y
sesiones PHP para el control de acceso.

## Licencia

MIT — ver [LICENSE](LICENSE).

© 2026 Lucas Matías Guanin Chusin (Lucmatek)
