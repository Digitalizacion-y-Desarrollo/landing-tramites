# Ventanilla de Atención a Connacionales

Landing institucional **«Vuelves a Neza, estamos contigo»**. Muestra seis trámites y servicios, permite buscarlos y filtrarlos, y presenta sus requisitos y modalidades de atención. La página pública está en la ruta **`/`**; `/connacionales` redirige a ella.

El catálogo se lee de un archivo PHP. La landing puede mostrar los trámites sin base de datos ni compilación. El registro de estadísticas y el panel administrativo sí requieren una base de datos y recursos compilados con Vite.

## Requisitos

- PHP 8.3 o superior, con las extensiones que exige Composer para este proyecto.
- Composer 2.
- Un servidor local que apunte al directorio `public/`, o el servidor de desarrollo de Artisan.
- Node.js `^20.19.0` o `>=22.12.0` y npm para compilar el dashboard.
- MySQL para habilitar las estadísticas en la configuración de referencia. Las pruebas automatizadas usan SQLite.

Use `php -v` y `composer -V` para comprobar las herramientas antes de instalar.

## Instalación rápida sin base de datos

Estos pasos funcionan en Windows PowerShell, macOS y Linux desde la raíz del proyecto. En macOS/Linux, sustituya `Copy-Item` por `cp`.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate --no-interaction
```

Edite `.env` para usar almacenamiento local en archivos:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_LOCALE=es
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Configure `APP_URL` con la dirección de su entorno local. Los valores `DB_*` del ejemplo pueden permanecer sin uso en este modo; los eventos no se guardarán y el panel administrativo no estará disponible. Después arranque la aplicación:

```powershell
php artisan serve --no-interaction
```

Abra en el navegador la dirección que muestre Artisan. La landing aparece en la ruta raíz `/`. Los CSS, JavaScript, GSAP, logotipos y fotografías se sirven directamente desde `public/assets/connacionales/`; no hace falta ejecutar `npm install` ni `npm run build` para ver esta página.

> El comando `composer run setup` del esqueleto también ejecuta migraciones. Para instalar solo esta landing, use los pasos anteriores.

## Montaje en WAMP, Laragon, XAMPP o MAMP

1. Copie el proyecto a la carpeta de proyectos de su servidor local y complete la instalación anterior.
2. Cree un sitio o virtual host cuyo **DocumentRoot sea `public/`**, no la raíz del repositorio.
3. Active las reglas de reescritura de Apache y permita `.htaccess` para ese directorio.
4. Ajuste `APP_URL` en `.env` a la dirección configurada para el sitio y reinicie Apache si cambió el virtual host.

Ejemplo de Apache para una instalación de WAMP en Windows; cambie el nombre y la ruta según su equipo:

```apache
<VirtualHost *:80>
    ServerName landing-tramites.local
    DocumentRoot "C:/wamp64/www/landing-tramites/public"

    <Directory "C:/wamp64/www/landing-tramites/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Si configura el host manualmente, agregue el nombre elegido al archivo `hosts` del sistema apuntando a `127.0.0.1`. En macOS/Linux se aplica la misma regla: el servidor web debe apuntar a `/ruta/al/proyecto/public`, y `storage/` y `bootstrap/cache/` deben ser escribibles por el usuario del servidor.

## Instalación opcional con MySQL

El archivo `.env.example` propone MySQL y usa `database` para sesiones, caché y cola. Si desea conservar esa configuración, cree una base de datos local, complete `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` en `.env`, y ejecute:

```powershell
php artisan migrate --no-interaction
```

La conexión MySQL de `config/database.php` fija el motor **InnoDB**, necesario en instalaciones cuyo motor predeterminado es MyISAM y limita la longitud de los índices. Las migraciones incluyen las tablas de analítica y el permiso administrativo en `users`; el catálogo de la landing sigue almacenado en `resources/data/connacionales.php`.

## Habilitar el dashboard de estadísticas

Use una conexión de base de datos configurada en `.env`. Desde la raíz del proyecto:

```powershell
composer install
npm ci
php artisan migrate --no-interaction
npm run build
php artisan analytics:admin
```

`analytics:admin` solicita un correo, un nombre y una contraseña de al menos 12 caracteres. Si el correo ya existe, habilita a ese usuario como administrador sin cambiar su contraseña. Abra `/admin/estadisticas` e identifíquese con el correo y la contraseña mediante la autenticación básica del navegador. Solo los usuarios con `is_admin = true` pueden consultar la vista y el endpoint de datos. El servidor debe usar **HTTPS** fuera del entorno local para proteger estas credenciales y permitir la generación segura de identificadores de sesión del navegador.

Para obtener un informe PDF, espere a que carguen los datos, ajuste el periodo y pulse **Crear informe PDF**. Se abrirá un informe independiente del panel, con resumen ejecutivo, explicación de las métricas, gráficas de visitas, horarios, dispositivos, permanencia y trámites, embudo, tablas completas por trámite y notas metodológicas. El informe conserva el periodo y la comparación seleccionados. Pulse **Guardar como PDF / imprimir** y, en el diálogo del navegador, elija **Guardar como PDF** en tamaño **A4 vertical**. El PDF se genera en el navegador; no se envían las estadísticas a un servicio externo.

El panel consulta `GET /admin/estadisticas/datos` al cambiar los filtros y al pulsar **Actualizar datos**. La landing registra eventos en `POST /analytics/events`: `page_view`, `catalog_view`, `tramite_view`, `tramite_copy`, `tramite_print` y `engagement_time`. No se crean eventos históricos ni datos simulados. Los eventos se almacenan en UTC, se agrupan para el panel en `America/Mexico_City` y se deduplican por UUID.

Las visitas son visualizaciones de la landing; las sesiones son identificadores seudónimos con una ventana de actividad de 30 minutos. La tasa de consulta es **sesiones con al menos una apertura / sesiones con visita × 100**. El promedio diario incluye días sin visitas. La permanencia es una estimación de segundos activos en pestañas visibles y excluye las sesiones sin medición. El embudo cuenta sesiones distintas y exige acceso, exploración, consulta y acción en ese orden. Las solicitudes de impresión no confirman que el navegador haya impreso físicamente.

La conservación predeterminada es de 365 días. Ajuste `ANALYTICS_RETENTION_DAYS` en `.env` si su política institucional requiere otro plazo (mínimo 30 días). Configure el programador de Laravel para ejecutar `php artisan schedule:run` cada minuto; este ejecuta `analytics:prune` diariamente. También puede ejecutarlo manualmente:

```powershell
php artisan analytics:prune --no-interaction
```

El registro no guarda nombres de visitantes, correos, CURP, domicilios, contenido copiado ni direcciones IP completas en las tablas de analítica. La clasificación de dispositivos se basa en el agente de usuario y puede ser imprecisa. Bloqueadores, falta de conectividad y cierres abruptos pueden causar pérdida de eventos. Antes de publicar, valide con el área responsable la política institucional de privacidad y el plazo de conservación.

## Estructura y cambios de contenido

| Archivo | Función |
| --- | --- |
| `routes/web.php` | Ruta raíz y redirección desde `/connacionales`. |
| `resources/views/connacionales/index.blade.php` | Página completa en una sola vista Blade. |
| `resources/data/connacionales.php` | Categorías y trámites del catálogo. |
| `config/connacionales.php` | Datos de contacto de la ventanilla. |
| `public/assets/connacionales/css/landing.css` | Diseño adaptable. |
| `public/assets/connacionales/js/landing.js` | Menú, búsqueda, filtros y fichas. |
| `public/assets/connacionales/js/analytics.js` | Registro de eventos y estimación de tiempo activo. |
| `public/assets/connacionales/js/animations.js` | Animaciones de scroll. |
| `app/Services/EstadisticasService.php` | Consultas, tasas, comparaciones y embudo. |
| `resources/views/admin/estadisticas/index.blade.php` | Panel administrativo. |
| `resources/js/admin/estadisticas.js` | Filtros, tabla, Chart.js y GSAP. |
| `resources/css/admin/estadisticas.css` | Diseño responsivo del panel. |
| `public/assets/connacionales/js/vendor/` | Copias locales de GSAP y ScrollTrigger. |
| `public/assets/connacionales/images/` | Logotipos y fotografías. |

Para incorporar un trámite, agregue un registro a `servicios` en `resources/data/connacionales.php` con una categoría existente y los campos del resto de registros. Las tarjetas, el buscador y las opciones de dependencia se generan desde ese arreglo. Para cambiar una fotografía o un logotipo, sustituya el archivo correspondiente en `public/assets/connacionales/images/` y conserve su nombre, o actualice la referencia en la vista o en el catálogo.

Antes de publicar, confirme el lugar, la dirección y el horario marcados como pendientes en `config/connacionales.php`.

## Verificación y problemas frecuentes

```powershell
php artisan route:list --path=/ --no-interaction
php artisan test --compact
```

- **Error 500 de sesión o caché:** revise `SESSION_DRIVER=file` y `CACHE_STORE=file`, y los permisos de escritura de `storage/` y `bootstrap/cache/`.
- **Cambios de `.env` sin efecto:** ejecute `php artisan optimize:clear --no-interaction`.
- **Imágenes o scripts sin cargar:** confirme que el servidor apunta a `public/` y que se copió completo `public/assets/connacionales/`.
- **Error de índice MySQL 1071:** confirme que la conexión usa InnoDB y que las migraciones se ejecutan en una base de datos limpia o correctamente preparada.

Después de modificar los recursos del panel, ejecute `npm ci` cuando cambien las dependencias y `npm run build` para generar los archivos de producción.
