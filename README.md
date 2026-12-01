# CJCOMP

Aplicación web para la gestión de **Cristian y Johan Computers (CJCOMP)**. Reúne el catálogo y venta de productos informáticos con la administración de servicios técnicos, clientes, inventario y reservas.

## Funcionalidades

### Sitio público y clientes

- Catálogo público de productos y detalle de cada producto.
- Registro, inicio de sesión, recuperación de contraseña y gestión de perfil.
- Compra de productos y envío de comprobantes de pago para revisión.
- Consulta del estado de compras, comprobantes e historial disponible.
- Datos de facturación y generación de facturas en PDF.
- Solicitud de servicios técnicos, seguimiento de su estado y descarga de reportes PDF.
- Evidencias de servicio protegidas mediante rutas autenticadas.
- Reservas de productos que coordinan la solicitud por WhatsApp con el personal de CJCOMP.
- Notificaciones sobre cambios en compras y servicios.

### Administración

- Panel de indicadores para productos, clientes, servicios y stock.
- Gestión de productos, clientes, usuarios y servicios técnicos.
- Asignación y seguimiento de técnicos, evidencias e historial de servicios.
- Gestión de compras a proveedores, ventas y comprobantes.
- Revisión de comprobantes con acciones para aprobar o rechazar y registrar observaciones.
- Ventas presenciales con pagos en efectivo o QR; se puede registrar una venta sin asociar una cuenta de cliente.
- Gestión de facturación, devoluciones, anulaciones e historial de ventas, según el estado de cada operación.
- Kardex de movimientos de inventario y reportes comerciales.
- Gestión de solicitudes de reserva iniciadas desde WhatsApp.

### Técnicos

- Panel con resumen de servicios asignados.
- Consulta y actualización de los servicios permitidos, con historial y evidencias.
- Consulta de productos y registro de ventas presenciales según las reglas del sistema.
- Notificaciones relacionadas con servicios, compras y comprobantes.

### Rutas principales

| Ruta | Uso |
| --- | --- |
| `/` | Página principal. |
| `/productos` | Catálogo público. |
| `/servicios` | Información pública de servicios técnicos. |
| `/cliente` | Funciones privadas para clientes autenticados. |
| `/tecnico` | Funciones privadas para técnicos autenticados. |
| `/admin` | Administración y gestión comercial. |

Las rutas privadas requieren autenticación y comprueban el rol correspondiente; las rutas administrativas no están destinadas a clientes ni técnicos.

### Flujo de reservas por WhatsApp

El cliente inicia una solicitud desde un producto y recibe un código para continuar la coordinación por WhatsApp. La solicitud pendiente no descuenta stock. El personal confirma la solicitud después de verificar el mensaje; entonces el sistema comprueba la disponibilidad y aparta las unidades durante el plazo configurado. Las solicitudes vencidas o canceladas liberan el inventario.

## Tecnologías

- **Backend:** PHP 8.2 o superior y Laravel 12.
- **Base de datos:** SQLite para pruebas; MySQL/MariaDB recomendado para la instalación en Laragon o servidor.
- **Frontend:** Blade, Livewire, Vite, Tailwind CSS y Bootstrap.
- **Interfaz:** SweetAlert2 y Chart.js.
- **Permisos:** roles con Spatie Laravel Permission.
- **PDF:** generación de documentos mediante Spatie Laravel PDF; el entorno que los genere debe contar con un navegador compatible.
- **Pruebas:** PHPUnit.

## Requisitos para desarrollo

- PHP 8.2 o superior y Composer.
- Node.js y npm compatibles con Vite 7.
- MySQL/MariaDB o SQLite.
- Extensiones de PHP requeridas por Laravel y el controlador de base de datos seleccionado.
- Para enviar correo: una cuenta SMTP configurada.
- Para generar PDF: Chrome/Chromium o el navegador compatible que requiera el motor de PDF del entorno.

En Windows, Laragon puede proporcionar PHP, MySQL y un dominio local. Verifica las versiones instaladas con:

```powershell
php -v
composer --version
node --version
npm --version
```

## Instalación local

Desde PowerShell, en la carpeta del proyecto:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
```

Edita `.env` para configurar `APP_URL` y la base de datos. Por ejemplo, para MySQL/MariaDB local:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://cjcomp.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cjcomp
DB_USERNAME=root
DB_PASSWORD=
```

Antes de migrar, crea la base de datos `cjcomp` en Laragon, phpMyAdmin u otra herramienta. Ajusta el dominio, usuario y contraseña a tu instalación. En desarrollo también se puede configurar SQLite en vez de MySQL.

Luego ejecuta:

```powershell
php artisan migrate
php artisan storage:link
npm ci
npm run build
```

Para desarrollo con Laravel, cola, logs y Vite:

```powershell
composer run dev
```

Este comando mantiene varios procesos activos en la terminal. Como alternativa, ejecuta `php artisan serve` y `npm run dev` en terminales separadas; ejecuta además un worker de cola si necesitas procesar notificaciones en cola.

Abre el dominio configurado en `APP_URL` (por ejemplo, el dominio local que hayas creado en Laragon). Si no configuraste un virtual host, puedes usar `php artisan serve` y abrir `http://127.0.0.1:8000`.

## Configuración de correo y WhatsApp

Configura los valores reales solamente en el `.env` local o en el gestor de secretos del servidor:

- `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME` y `MAIL_PASSWORD`.
- `MAIL_FROM_ADDRESS` y `MAIL_FROM_NAME`.
- `WHATSAPP_PHONE`, con el número de contacto del negocio en el formato que usa WhatsApp.

Para desarrollo sin envío SMTP real, se puede usar `MAIL_MAILER=log` y revisar los mensajes en `storage/logs/laravel.log`. Si modificas variables de entorno después de haber almacenado la configuración, ejecuta:

```powershell
php artisan config:clear
```

No escribas contraseñas SMTP, claves ni tokens en este README, `.env.example`, el código o los commits.

## Datos de demostración

`DatabaseSeeder` ejecuta, en orden, los seeders de roles, administrador, productos, compras a proveedores, técnicos demo, clientes demo y ventas/servicios demo. El conjunto demo incluye técnicos, clientes, ventas en línea y presenciales, comprobantes, servicios e historial de inventario.

Los seeders demo comerciales crean 5 técnicos, 10 clientes, 50 compras en línea, 5 ventas presenciales y 5 servicios técnicos con estados variados. Las compras de demostración incluyen comprobantes aprobados o rechazados; las salidas de kardex se registran mediante el servicio de inventario existente. Los seeders comprueban los registros existentes para evitar duplicados al repetirse.

Para sembrar una base de desarrollo recién creada:

```powershell
php artisan db:seed
```

**No ejecutes `db:seed` en producción.** Los seeders crean cuentas y datos de demostración; el seeder de administrador también establece credenciales demo para las cuentas que administra. Las credenciales de los seeders no son apropiadas para un entorno público. Los seeders de técnicos, clientes y operaciones demo están restringidos a los entornos `local` y `testing`.

Los seeders de operaciones esperan que existan productos con stock. Si necesitas ejecutar un seeder individual, revisa sus dependencias y el orden de `database/seeders/DatabaseSeeder.php`.

## Tareas programadas y reservas

Laravel programa `inventory:release-reservations` cada 15 minutos para liberar reservas de inventario vencidas. Para probar el scheduler en desarrollo:

```powershell
php artisan schedule:work
```

En producción, configura el scheduler de Laravel para ejecutar `php artisan schedule:run` cada minuto. El proceso de cola es independiente del scheduler; configúralo según el driver indicado en `QUEUE_CONNECTION`.

## Pruebas y compilación

Las pruebas usan SQLite en memoria, correo de pruebas y colas síncronas, según `phpunit.xml`; no necesitan conectarse a la base de datos local de Laragon.

```powershell
php artisan test
npm run build
```

Para ejecutar una prueba específica:

```powershell
php artisan test tests\Feature\DemoSeedersTest.php
```

## Estructura del proyecto

| Ruta | Contenido |
| --- | --- |
| `app/Http/Controllers/` | Controladores web, autenticación, servicios, ventas y reservas. |
| `app/Http/Middleware/` | Middleware de autenticación, roles y sesiones. |
| `app/Livewire/` | Componentes interactivos para tablas y operaciones administrativas/de cliente. |
| `app/Models/` | Modelos Eloquent y relaciones de clientes, productos, servicios, ventas e inventario. |
| `app/Notifications/` | Notificaciones de autenticación, ventas, servicios y reservas. |
| `app/Services/` | Lógica de dominio compartida, incluida la gestión de inventario y ventas. |
| `app/Console/Commands/` | Comandos de consola del proyecto. |
| `bootstrap/app.php` | Registro de rutas, middleware y tareas programadas. |
| `config/` | Configuración de Laravel y datos de contacto/pago del negocio. |
| `database/migrations/` | Esquema y evolución de la base de datos. |
| `database/seeders/` | Roles, datos iniciales y datos demo. |
| `resources/views/` | Vistas Blade. |
| `resources/js/`, `resources/css/` | Recursos del frontend compilados con Vite. |
| `public/` | Recursos estáticos y archivos públicos. |
| `routes/web.php` | Rutas públicas, de cliente, técnico y administración. |
| `tests/Feature/` | Pruebas de flujos y permisos. |
| `docs/` | Informes y notas funcionales/técnicas adicionales. |

## Seguridad y despliegue

- `.env` contiene configuración privada y debe permanecer fuera de Git. Usa `.env.example` como plantilla, no como archivo de credenciales.
- Revisa los cambios de `.env.example` antes de publicar y sustituye cualquier dato real por valores de ejemplo.
- En producción usa `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, credenciales únicas y una base de datos protegida.
- No siembres datos demo ni uses contraseñas demo en producción.
- Protege y respalda periódicamente la base de datos y los archivos de `storage`.
- Las evidencias y comprobantes pueden contener información privada; no los publiques mediante enlaces o carpetas de acceso público.
- Configura correo, cola, scheduler y el navegador de PDF en el servidor antes de habilitar los flujos que dependen de ellos.

## Documentación adicional

El informe de mejoras, decisiones técnicas y comprobaciones manuales está en [`docs/INFORME_MEJORAS_CJCOMP.md`](docs/INFORME_MEJORAS_CJCOMP.md).
