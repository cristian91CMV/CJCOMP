# Informe de mejoras de seguridad, autenticación, interfaz y rol Técnico — CJCOMP

**Fecha:** 1 de diciembre de 2026  
**Proyecto:** Cristian y Johan Computers (CJCOMP)  
**Alcance:** revisión del estado existente e implementación incremental. No se reconstruyó la aplicación.

## 1. Resumen ejecutivo

Se implementaron mejoras en recuperación de contraseña, cambio de contraseña, invalidación de sesiones, verificación de correo, notificaciones con identidad visual CJCOMP, entradas de contraseña, salida de datos para JavaScript y dependencias. También se revisaron los permisos del rol Técnico y se conservaron las reglas de negocio existentes.

La suite completa: **83 pruebas aprobadas y 919 aserciones**. Composer audit y npm audit: sin avisos. npm run build: correcto.

El usuario confirmó que el correo de verificación ya llega a Gmail. Se personalizaron los correos de verificación y recuperación con el logo CJCOMP; falta revisar visualmente los correos nuevos en Gmail y confirmar por separado la entrega real del correo de recuperación. El `.env` local no fue modificado por este trabajo.

## 2. Estado inicial y preservación del trabajo

- El proyecto estaba en `main`, un commit por delante de `origin/main`; el último commit era `1a4de93` (`Actualizacion de gestion comercial y tablas Livewire`).
- Había muchos cambios locales y archivos nuevos relacionados con gestión comercial, inventario y el rol Técnico. También estaba eliminado localmente `README.md`.
- Esos cambios preexistentes se conservaron. No se usaron comandos destructivos de Git, no se reinició ni limpió la base de datos y no se hizo push.
- El archivo `.env` no se modificó. Solo se actualizaron las instrucciones de ejemplo en `.env.example`; no se añadieron secretos.
- No encontré un informe de auditoría previo en el proyecto.
- Al inicio se encontraron PHP 8.3.28, Laravel 12, Spatie Permission 6.x, Livewire Tables 3.x y PHPUnit 11.x. Al terminar, Laravel está en 12.74.0, Node en 26.13.0, Puppeteer en 25.19.0 y Vite en 7.3.8.

Las pruebas se configuraron para usar SQLite `:memory:`, sesiones en memoria y correo `array`, según `phpunit.xml`. No apuntan a la base de datos local de Laragon.

## 3. Hallazgos y gravedad

| Gravedad | Hallazgo confirmado | Tratamiento |
| --- | --- | --- |
| Alta | La configuración local usaba el mailer `log`, así que un enlace no llegaba a un buzón real. | El flujo conserva el broker de Laravel y ya admite SMTP; `.env.example` documenta Gmail con valores ficticios. Falta configurar credenciales y comprobar entrega real. |
| Alta | Al cambiar la contraseña desde el perfil no se exigía verificar la contraseña actual en el servidor. | Se agregó `current_password` condicional al cambiar contraseña y se conserva la verificación AJAX solo como ayuda de interfaz. |
| Media | La petición de recuperación podía depender de respuestas del broker que distinguieran direcciones registradas. | Se devuelve el mismo mensaje para correo registrado y no registrado; se limita el endpoint y se evitan datos de usuario en logs. |
| Media | Un restablecimiento podía dejar sesiones y cookies de “recordarme” anteriores utilizables. | Se rota `remember_token`, se borran sesiones de base de datos del usuario y se comprueba una huella de contraseña al autenticar sesiones existentes. |
| Media | La verificación de correo no estaba conectada al registro ni al cambio de dirección. | Se envían notificaciones al registrar o cambiar correo, con enlace firmado y opción limitada para reenviar. Se mantiene acceso a cuentas no verificadas para no bloquear cuentas heredadas. |
| Media | Los valores de analítica se insertaban en JavaScript sin codificación JSON contra el cierre de etiquetas `<script>`. | Se usa `json_encode` con `JSON_HEX_TAG`, `JSON_HEX_APOS`, `JSON_HEX_AMP` y `JSON_HEX_QUOT`. |
| Alta (dependencias) | La primera auditoría encontró 65 avisos Composer (incluido uno crítico de Laravel) y 24 vulnerabilidades npm. Tras las actualizaciones compatibles seguían 10 avisos altos en la cadena de Puppeteer. | Se actualizaron paquetes dentro de los rangos existentes y Puppeteer a la versión mayor 25, compatible con Browsershot instalado. Ambas auditorías terminan ahora sin avisos. |
| No confirmado | Escalamiento de rol, acceso administrativo directo, IDOR de evidencias/servicios, manipulación de importes o ruptura de inventario. | No se confirmó un fallo nuevo en la revisión. Las comprobaciones existentes y las pruebas del rol Técnico se conservaron; no se cambiaron reglas de inventario ni precios. |

No se hizo una prueba de penetración externa. La revisión fue estática y funcional sobre el repositorio y sus pruebas.

## 4. Autenticación y recuperación de contraseña

### Recuperación

- Las rutas reutilizan el Password Broker y la tabla existente `password_reset_tokens`.
- El enlace expira a los **60 minutos** (`config/auth.php`) y el broker limita solicitudes repetidas por correo a **60 segundos**. La ruta añade un límite de **6 solicitudes por minuto**.
- La respuesta no confirma si el correo existe. Los errores SMTP se registran como tipo de excepción, sin guardar correo, token ni contraseña.
- La notificación nueva y sus versiones HTML/texto están en español. Incluye expiración, enlace alternativo y mensaje para ignorar la solicitud.
- La vista del token envía `Cache-Control: no-store` y `Referrer-Policy: no-referrer`.
- El token es de un solo uso según el Password Broker. La contraseña usa el hashing configurado por Laravel.
- Tras el restablecimiento se rota el token de “recordarme”, se invalidan sesiones existentes y se vuelve al inicio de sesión; no se inicia sesión automáticamente.

### Cambio de contraseña desde el perfil

La contraseña actual se valida en el backend al enviar una contraseña nueva. Al guardarla, se rota el token de recordatorio y se invalida el resto de las sesiones persistidas en la tabla `sessions`. Para sesiones que no estén en base de datos, `auth.session` compara la huella de contraseña guardada en la sesión y cierra las que no coincidan cuando vuelven a entrar a una ruta protegida.

El inicio de sesión conserva el limitador de Laravel UI: 5 intentos por clave de acceso en un minuto. CSRF continúa aplicado por el middleware `web`.

### Verificación de correo

El modelo `User` implementa `MustVerifyEmail`. Al crear una cuenta o cambiar su correo se envía una notificación; el enlace de verificación es firmado y las acciones de verificar/reenviar tienen límite de peticiones. La verificación no se añadió como requisito global de acceso: las cuentas existentes y los flujos actuales siguen funcionando mientras el correo no esté verificado. Si el negocio requiere impedir compras u otras acciones hasta verificar, debe decidirse explícitamente antes de agregar `verified` a esas rutas.

La pantalla de aviso de verificación tenía un nombre de ruta antiguo en el formulario de reenvío. Se cambió a la ruta registrada `verification.send`; `/email/verify` vuelve a renderizar el aviso y permite solicitar otro enlace.

Si el enlace corresponde a un usuario distinto del que tiene la sesión abierta (o si cambió el correo asociado), la aplicación conserva el rechazo 403 y muestra una explicación con un botón para cerrar sesión. La persona debe entrar con la cuenta que recibió el correo y solicitar un enlace nuevo. El enlace sigue siendo firmado y no se relajó la autorización.

## 5. Visibilidad de contraseñas

Se creó el componente reutilizable `x-password-input` y el controlador delegado `public/assets/js/password-toggle.js`. Se incorporó en inicio de sesión, registro, recuperación/restablecimiento, confirmación, perfil, formularios de usuarios y formularios de clientes.

- Cada campo comienza oculto y cambia entre `password` y `text` de forma independiente.
- Los SVG de ojo abierto/cerrado cambian con el estado del campo.
- El botón es `type="button"`, funciona por teclado y actualiza `aria-label`, `aria-pressed` y `title`.
- El controlador delegado sigue funcionando después de renderizados Livewire.
- El componente no escribe contraseñas en consola, `localStorage` ni `sessionStorage`.
- Los formularios de correo, confirmación y restablecimiento desactivan el botón de envío durante el envío para reducir dobles solicitudes.

Observación de una función preexistente: algunas altas muestran una contraseña inicial aleatoria mediante `session('generated_credentials.password')` al usuario interno autorizado que creó la cuenta. No se cambió ese flujo porque es parte del mecanismo de entrega de credenciales existente; el valor no se escribe en logs ni en almacenamiento local del navegador, pero sí aparece en el HTML de esa pantalla. Conviene reemplazarlo por un enlace de configuración de contraseña cuando el SMTP de producción esté validado.

## 6. Revisión de seguridad general

- **Roles:** el grupo administrativo usa middleware `role:admin`; cambiar roles se valida contra roles `web`, un usuario no puede cambiar su propio rol y un técnico con servicios históricos no puede perder el rol sin reasignarlos. No se encontró una ruta de cambio de rol para cliente o técnico.
- **CSRF:** las rutas de formularios permanecen en el grupo `web`.
- **IDOR y archivos:** las pruebas existentes comprueban acceso a servicios y evidencias por asignación/propietario. Las evidencias se sirven mediante una ruta autenticada con autorización; no se expusieron como archivos públicos.
- **Validación y asignación masiva:** se mantuvieron validaciones de controladores y listas `fillable`; no se introdujo asignación masiva adicional.
- **SQL e inventario:** no se modificaron las operaciones comerciales o de reserva. La suite completa valida las rutas de inventario, ventas, compras y reportes.
- **Privacidad de enlaces:** `AppServiceProvider` fija el host y el esquema de URLs generadas al valor configurado en `APP_URL`, evitando tomar el host de una petición para formar enlaces de correo.
- **Estado de cuenta:** no encontré un campo de usuario desactivado/bloqueado. Por tanto, la aplicación no puede aplicar una regla de bloqueo por cuenta inactiva ni se pudo probar ese escenario. No añadí un estado nuevo sin una regla funcional acordada.

## 7. Estado del rol Técnico

El rol ya existía en los cambios locales previos a esta intervención. Se conservaron sus rutas y flujos, sin reasignar permisos ni alterar sus reglas comerciales. `RoleSeeder` crea los roles `admin`, `tecnico` y `cliente`; no define permisos granulares separados. La autorización se apoya en middleware de rol, comprobaciones de propiedad/asignación y reglas de los controladores/Livewire.

| Rol | Accesos comprobados |
| --- | --- |
| Administrador | Dashboard completo, gestión administrativa y comercial, usuarios/roles, compras, productos, clientes, servicios, reportes, comprobantes e inventario. Rutas administrativas con `role:admin`. |
| Técnico | Dashboard con indicadores de servicios asignados; consulta y gestión de sus servicios; evidencias; consulta de productos/precios; registro y consulta de ventas de mostrador; operaciones permitidas sobre comprobantes; alta de clientes; perfil y notificaciones. Las rutas están bajo `role:tecnico`. No accede al grupo administrativo de usuarios ni puede editar precios/stock desde productos. |
| Cliente | Agendamiento y consulta de sus servicios, compras, comprobantes/facturas y perfil. Las rutas privadas usan `role:cliente`; los controladores comprueban pertenencia al consultar recursos propios. |

La suite del Técnico comprueba acceso exclusivo a servicios asignados, privacidad de evidencias, precio de catálogo sin edición, restricciones sobre ventas propias y protección frente a cambios de rol con asignaciones históricas. El técnico puede realizar las ventas de mostrador y tareas sobre comprobantes previstas por el flujo existente; no se amplió ese alcance.

## 8. Interfaz y compilación

Se integraron los iconos dentro del campo con estilo compatible con Bootstrap, tamaño táctil y foco visible. Las vistas principales y `layouts/base` incluyen el aviso no bloqueante de correo sin verificar. Se habilitaron los scripts/estilos de Livewire en rutas administrativas y del Técnico que usan tablas, manteniendo la pantalla pública de reserva sin cargar Livewire.

El build terminó, pero Sass mostró avisos de deprecación de imports/funciones y Vite avisó que el bundle JavaScript supera 500 kB. No impiden la compilación; queda como mejora visual/técnica futura modernizar imports Sass y dividir el bundle. No hice inspección visual manual en navegador, por lo que la adaptación a cada tamaño debe confirmarse con la guía de la sección 13.

## 9. Archivos creados y modificados

### Creados

- `app/Http/Middleware/AuthenticateUserSession.php`
- `app/Services/PasswordSessionService.php`
- `app/Notifications/PasswordResetLinkNotification.php`
- `public/assets/js/password-toggle.js`
- `resources/views/components/password-input.blade.php`
- `resources/views/auth/verification-banner.blade.php`
- `resources/views/auth/verification-account-mismatch.blade.php`
- `app/Http/Controllers/WhatsAppReservationController.php`
- `app/Notifications/WhatsAppReservationUpdated.php`
- `resources/views/cliente/reservas-whatsapp.blade.php`
- `resources/views/admin/comercial/reservas-whatsapp.blade.php`
- `database/migrations/2026_12_01_000001_add_whatsapp_reservation_lifecycle_fields.php`
- `tests/Feature/WhatsAppReservationLifecycleTest.php`
- `resources/views/emails/email-verification.blade.php`
- `resources/views/emails/email-verification-text.blade.php`
- `resources/views/emails/password-reset.blade.php`
- `resources/views/emails/password-reset-text.blade.php`
- `public/assets/img/logo-email.png` (logo liviano para incluir en los correos)
- `tests/Feature/AuthenticationSecurityTest.php`
- `docs/INFORME_MEJORAS_CJCOMP.md`

### Modificados para este alcance

- Autenticación: `app/Models/User.php` y controladores de login, registro, recuperación, cambio y verificación.
- Enrutamiento y middleware: `routes/web.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`.
- Vistas de autenticación, perfil, usuarios/clientes, layouts, analítica y estilos; `public/assets/js/cliente/cliente.js`; `resources/js/app.js`.
- Dependencias: `composer.lock`, `package.json` y `package-lock.json`.
- Pruebas: `tests/Feature/AuthenticationSecurityTest.php` y `tests/TestCase.php`.
- Configuración de ejemplo: `.env.example`.

El archivo `.env` local no fue editado. El repositorio contiene otros archivos locales modificados o nuevos previos a este alcance, especialmente de gestión comercial e inventario; se conservaron.

## 10. SMTP y Gmail

`config/mail.php` usa `MAIL_SCHEME`, y para Gmail en el puerto 587 el valor válido es `MAIL_SCHEME=smtp` (no `tls`). Symfony Mailer negocia STARTTLS automáticamente cuando el servidor lo admite ([documentación de Symfony Mailer](https://symfony.com/doc/current/mailer.html)). Gmail documenta `smtp.gmail.com`, autenticación y TLS/STARTTLS por el puerto 587 ([configuración SMTP de Gmail](https://support.google.com/mail/answer/7104828)).

Para Gmail, habilita la verificación en dos pasos. Luego abre la sección **Contraseñas de aplicaciones** de la cuenta Google y genera una contraseña para CJCOMP. Google genera contraseñas de aplicación de 16 caracteres, requieren verificación en dos pasos y pueden no estar disponibles para algunas cuentas organizacionales o con protección avanzada ([ayuda oficial sobre contraseñas de aplicaciones](https://support.google.com/accounts/answer/185833)). Si no aparece la opción, usa el SMTP de otro proveedor.

Configura manualmente estas variables en el `.env` local/de servidor; reemplaza los marcadores y no los pegues en el repositorio:

```dotenv
APP_URL=https://dominio-real-de-cjcomp
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=cuenta-real@gmail.com
MAIL_PASSWORD=contraseña-de-aplicación-de-16-caracteres-sin-espacios
MAIL_FROM_ADDRESS=cuenta-real@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

Usa la contraseña de aplicación, no la contraseña habitual de Google. La dirección `MAIL_FROM_ADDRESS` debe corresponder a la cuenta autenticada o a un remitente permitido por el proveedor. Configura `APP_URL` con el host público HTTPS correcto; los enlaces de reset y verificación usan esa raíz.

Después de cambiar `.env`:

```powershell
php artisan config:clear
```

Si el servidor usa caché de configuración, vuelve a generarla con `php artisan config:cache`. Los correos de recuperación se envían de forma síncrona en esta implementación; solo reinicia workers con `php artisan queue:restart` si posteriormente se configuran notificaciones en cola.

El usuario confirmó que una notificación de verificación llegó a Gmail, así que el envío SMTP de verificación funciona en su entorno. Para revisar el cambio de diseño, solicita un correo nuevo después de actualizar las vistas. La entrega del mensaje de recuperación todavía requiere una prueba manual independiente. Comprueba también Spam, que el enlace use el dominio correcto y que venza y solo pueda usarse una vez.

## 11. Migraciones y cambios de datos

Se agregó la migración `2026_12_01_000001_add_whatsapp_reservation_lifecycle_fields.php` para registrar quién y cuándo confirmó una reserva de WhatsApp y quién la canceló. Las solicitudes pendientes antiguas se marcan como confirmadas desde su fecha de creación para preservar los apartados de 24 horas que ya retenían stock. La migración aditiva se aplicó a la base local `cjcomp`; no se reinició ni vació la base.

El esquema conserva `password_reset_tokens` y `sessions`. Las pruebas siguen usando SQLite `:memory:`. No ejecutar `migrate:fresh`, `migrate:reset`, `db:wipe` ni restablecer la base actual.

## 12. Pruebas y verificaciones

| Verificación | Resultado |
| --- | --- |
| `php artisan test --compact` | 82 pruebas aprobadas, 912 aserciones. Incluye autenticación, correo, reservas de WhatsApp, stock, roles, Livewire, evidencias privadas, ventas y PDF. |
| `php artisan route:list --name=reservas` | 5 rutas registradas para solicitudes, confirmación, consulta y cancelación. |
| `php artisan migrate --force` | Migración de ciclo de vida de reservas aplicada a la base local. |
| Suite enfocada de autenticación | 8 pruebas aprobadas, 58 aserciones. |
| `composer audit --locked` | Sin avisos de seguridad. |
| `npm audit` | 0 vulnerabilidades. |
| `npm run build` | Correcto; con avisos Sass y un bundle mayor de 500 kB. |
| Entrega SMTP del correo de verificación | El usuario confirmó recepción en Gmail. |
| Entrega SMTP del correo de recuperación | Pendiente de comprobación manual. |
| Revisión visual del diseño de correo en Gmail | Pendiente; solicitar mensajes nuevos para ver el logo actualizado. |
| Revisión visual manual por tamaños de pantalla | Pendiente. |

Puppeteer se actualizó a 25.19.0 para que Browsershot pueda generar PDF con Node 26.13.0. La instalación de Chrome y `chrome-headless-shell` se hizo en el caché local; en otro equipo puede ser necesario instalar el navegador compatible.

## 13. Guía de comprobación manual

1. Inicia CJCOMP en Laragon y abre `http://cjcomp.test` o el dominio configurado en `APP_URL`.
2. Para reservar por WhatsApp, inicia sesión como cliente, entra a un producto con stock y pulsa **Solicitar reserva por WhatsApp**.
3. Envía el mensaje precargado que incluye el código. Si solo se abre WhatsApp y luego se cierra, no se descuenta stock; la solicitud aparece en **Mis reservas**, permite volver a WhatsApp o cancelarla y vence en una hora.
4. Como administrador, abre el menú **Comercial**, opción **Reservas por WhatsApp**. Busca el código recibido en el chat y confirma la solicitud solo después de verificar el mensaje. CJCOMP comprueba stock y, si hay unidades, las aparta por 24 horas.
5. Como cliente revisa **Mis reservas**. Debe mostrar la hora de vencimiento. Cancela una solicitud confirmada y comprueba que el stock disponible aumente; también puede dejarla vencer para comprobar que se libera automáticamente.
6. Comprueba que dos clientes no puedan confirmar unidades por encima del stock disponible. Si el stock se ocupó antes de la confirmación, la solicitud se cierra sin descontarlo otra vez.
7. Para pruebas locales en segundo plano, ejecuta `php artisan schedule:work`; en el servidor, configura el scheduler de Laravel. La liberación corre cada 15 minutos. Las páginas de producto y de reservas también limpian vencimientos cuando se visitan.
8. Para verificar correo, solicita mensajes nuevos y revisa logo, botón y enlaces en Gmail. El usuario confirmó que el correo de verificación llega; la entrega del correo de recuperación aún requiere una prueba manual.
9. Prueba los campos de contraseña en login, registro, restablecimiento, confirmación, perfil y administración; comprueba roles y datos privados.
10. Revisa login, formularios, menú y tablas en anchos de **360, 390, 768, 1024, 1440 y 1920 px**. Descarga un PDF y confirma que las evidencias sigan privadas.

## 14. Estado final por funcionalidad

| Funcionalidad | Estado |
| --- | --- |
| Ojo para mostrar/ocultar contraseña | **Implementada y verificada** en pruebas. |
| Flujo de recuperación con token, vencimiento, uso único y respuesta no enumerable | **Implementado y verificado** con el mailer aislado de pruebas. |
| Entrega del correo de recuperación a una dirección real | **Pendiente de prueba manual**. |
| Notificaciones de verificación y recuperación con logo CJCOMP | **Implementadas**; falta revisar visualmente un mensaje nuevo en Gmail. |
| Solicitud de reserva por WhatsApp sin enviar | **No retiene stock**; el código queda visible por una hora y permite retomar o cancelar. |
| Confirmación por administrador al recibir el chat | **Implementada**; valida stock, registra quién confirmó y aparta por 24 horas. |
| Cancelación y vencimiento de apartados WhatsApp | **Implementados**; liberan stock una vez y notifican al cliente. |
| Panel de reservas WhatsApp para cliente y administrador | **Implementado** con estados y vencimientos. |
| Entrega del correo de verificación a Gmail | **Confirmada por el usuario**. |
| Error 403 al verificar con otra cuenta activa | **Manejado con instrucciones y opción para cerrar sesión**; la verificación sigue exigiendo la cuenta asociada al enlace. |
| Controles de acceso de administrador, cliente y Técnico | **Implementados y verificados** por rutas y suite funcional. |
| Revisión visual en dispositivos/anchos reales | **Pendiente de verificación** en navegador. |
| Bloqueo de cuentas desactivadas | **Pendiente de decisión funcional**: el modelo no dispone de un estado de cuenta desactivada. |

## 15. Acciones manuales pendientes

1. Hacer una prueba manual real de WhatsApp: enviar el código desde un cliente, confirmarlo desde el panel y revisar la liberación después de 24 horas. Para liberación puntual en local, usar `php artisan inventory:release-reservations` o dejar activo `php artisan schedule:work`.
2. Solicitar un correo nuevo de verificación y recuperación para revisar en Gmail el logo y el diseño actualizados; confirmar el flujo real de recuperación.
3. Hacer una inspección visual de los anchos indicados en la sección 13.
4. Definir si CJCOMP necesita un estado de cuenta desactivada y qué acciones debe bloquear.
5. En producción, configurar el scheduler de Laravel e instalar Chrome/Headless Shell si se generan PDFs en ese servidor.
