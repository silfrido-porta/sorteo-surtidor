# Sorteo Estaciones · Plataforma de participación

Sitio para que los clientes carguen sus facturas y participen del sorteo, con panel de administración para revisar las facturas y realizar el sorteo ante escribano.

Hecho en **Laravel 12** (PHP 8.2 o superior) con **MySQL**. No usa Node ni Vite: los estilos y scripts están en `public/css` y `public/js`, así que no hace falta compilar nada.

---

## Qué incluye

**Sitio público**
- Inicio con premios, mecánica, estaciones adheridas y preguntas frecuentes.
- Formulario de participación: datos personales, estación, número de factura, fecha, monto y foto del comprobante.
- Pantalla de confirmación con código de participación y email automático.
- Bases y condiciones, política de privacidad y página de ganadores.

**Panel** (`/admin`)
- Resumen: totales, cargas por día y por estación.
- Participaciones: búsqueda, filtros por estación, estado y fecha, y exportación a Excel (CSV).
- Revisión de cada factura con su foto: aprobar o rechazar con motivo, y pasar a la siguiente.
- Alertas de fraude: foto repetida, mismo número de factura en otra estación, cédula con muchas cargas.
- Sorteo verificable: acta imprimible, padrón descargable, publicación de ganadores y anulación con motivo.
- Estaciones: agregar, editar y desactivar.
- Registro de actividad de cada usuario.

## Seguridad

| Riesgo | Cómo se resuelve |
| --- | --- |
| Factura cargada dos veces | Validación en el formulario y además un **índice único en la base de datos** (estación + número). Aunque dos personas envíen la misma factura en el mismo segundo, la base de datos rechaza la segunda. |
| Misma foto para otra factura | Se guarda la huella SHA-256 de cada foto y el panel avisa si se repite. |
| Robots y cargas masivas | Campo trampa invisible y límite de 6 envíos por minuto y 60 por día por conexión. |
| Archivos maliciosos | Solo se aceptan imágenes reales; cada foto se vuelve a generar como JPEG nuevo, lo que elimina metadatos (GPS del celular) y cualquier contenido escondido. |
| Fotos expuestas | Se guardan en `storage/app/private`, fuera de la carpeta pública. Solo se ven desde el panel con sesión iniciada. |
| Acceso al panel | Contraseñas cifradas (bcrypt), 5 intentos por minuto, sesión cifrada y cookie solo por https. |
| Sorteo por error | Pide la contraseña otra vez y escribir SORTEAR. Solo puede haber un sorteo vigente. |
| Manipulación del sorteo | Semilla del generador seguro del sistema, padrón congelado con hash SHA-256 y método reproducible (ver acta). |
| Inyección de código | Consultas con parámetros (Eloquent), escape automático en vistas, protección CSRF y política de contenido (CSP). |
| Fórmulas en Excel | Los campos que empiezan con `=`, `+`, `-` o `@` se escapan al exportar. |

---

## Paso 1 · Probarlo en tu computadora

Necesitás PHP 8.2+, Composer y MySQL (o usá SQLite para probar).

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Para probar rápido con SQLite, en `.env` cambiá:

```
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
DB_CONNECTION=sqlite
SESSION_SECURE_COOKIE=false
MAIL_MAILER=log
QUEUE_CONNECTION=sync
SORTEO_INICIO="2026-10-01 00:00:00"
```

Borrá las líneas `DB_HOST` a `DB_PASSWORD` y después:

```bash
touch database/database.sqlite
php artisan migrate --seed
php artisan sorteo:admin tu@correo.com "Tu Nombre"
php artisan serve
```

- Sitio: http://localhost:8000
- Panel: http://localhost:8000/admin
- Los emails se escriben en `storage/logs/laravel.log`.

Para correr las pruebas automáticas: `php artisan test`.

---

## Paso 2 · Preparar el servidor (Hostinger VPS)

Al crear el VPS elegí **Ubuntu 24.04** y el datacenter de **São Paulo**. Conectate por SSH y ejecutá:

```bash
# Paquetes
apt update && apt upgrade -y
apt install -y nginx mysql-server unzip git supervisor ufw fail2ban \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-gd php8.3-zip php8.3-bcmath php8.3-intl php8.3-exif
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Firewall: solo SSH y web
ufw allow OpenSSH && ufw allow 'Nginx Full' && ufw enable
```

Si preferís no hacerlo a mano, **Laravel Forge** o la plantilla **CloudPanel** de Hostinger hacen todo esto por vos.

**Límites para subir fotos** en `/etc/php/8.3/fpm/php.ini`:

```
upload_max_filesize = 12M
post_max_size = 14M
expose_php = Off
```

**Base de datos:**

```bash
mysql -e "CREATE DATABASE sorteo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sorteo'@'localhost' IDENTIFIED BY 'UNA_CLAVE_LARGA_Y_SEGURA';
GRANT ALL PRIVILEGES ON sorteo.* TO 'sorteo'@'localhost'; FLUSH PRIVILEGES;"
```

---

## Paso 3 · Subir el proyecto

```bash
cd /var/www
git clone TU_REPOSITORIO sorteo     # o subí la carpeta por SFTP
cd sorteo
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
nano .env      # completá los datos (ver abajo)
php artisan migrate --force --seed
php artisan sorteo:admin admin@empresa.com.py "Nombre Apellido"
php artisan config:cache && php artisan route:cache && php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

**Datos del `.env` que tenés que completar:**

| Variable | Qué poner |
| --- | --- |
| `APP_URL` | La dirección final, con https |
| `DB_PASSWORD` | La clave del usuario de MySQL |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | El SMTP del correo que envía las confirmaciones (Google Workspace, Brevo, Amazon SES, etc.) |
| `SORTEO_INICIO`, `SORTEO_FIN`, `SORTEO_FECHA` | Vigencia y fecha del sorteo |
| `SORTEO_PREMIOS`, `SORTEO_SUPLENTES`, `SORTEO_MONTO_MINIMO` | 5, la cantidad de suplentes acordada, 100000 |
| `SORTEO_CONTACTO_*`, `SORTEO_INSTAGRAM` | Datos que se muestran en el pie |

Cada vez que cambies el `.env`: `php artisan config:cache`.

---

## Paso 4 · Nginx y SSL

`/etc/nginx/sites-available/sorteo`:

```nginx
server {
    listen 80;
    server_name sorteo.tudominio.com.py;
    root /var/www/sorteo/public;
    index index.php;
    client_max_body_size 14M;
    server_tokens off;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ /\.(?!well-known) { deny all; }
}
```

```bash
ln -s /etc/nginx/sites-available/sorteo /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
apt install -y certbot python3-certbot-nginx
certbot --nginx -d sorteo.tudominio.com.py
```

En el DNS del dominio, creá un registro **A** que apunte a la IP del VPS.

---

## Paso 5 · Emails en segundo plano y tareas

Los emails de confirmación salen por una cola, así el formulario responde rápido aunque el correo tarde.

`/etc/supervisor/conf.d/sorteo.conf`:

```ini
[program:sorteo-worker]
command=php /var/www/sorteo/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
stdout_logfile=/var/www/sorteo/storage/logs/worker.log
```

```bash
supervisorctl reread && supervisorctl update
```

---

## Paso 6 · Backups

Copia diaria de la base de datos y las fotos, guardada **fuera del servidor**:

```bash
# /etc/cron.daily/sorteo-backup
#!/bin/bash
D=$(date +%F)
mysqldump sorteo | gzip > /root/backups/db-$D.sql.gz
tar czf /root/backups/fotos-$D.tar.gz -C /var/www/sorteo/storage/app private
find /root/backups -mtime +14 -delete
```

Copiá `/root/backups` a Google Drive o S3 (con `rclone`) y activá también los snapshots del VPS en Hostinger.

---

## Antes de publicar (checklist)

- [ ] `APP_ENV=production` y `APP_DEBUG=false` en `.env`.
- [ ] Bases y condiciones y política de privacidad revisadas por el asesor legal (completar los textos entre corchetes en `resources/views/public/terms.blade.php` y `privacy.blade.php`).
- [ ] Autorización de la Conajzar y número de resolución en las bases.
- [ ] Estaciones reales cargadas desde el panel y las de ejemplo desactivadas.
- [ ] Prueba completa: cargar una factura desde el celular, recibir el email, aprobarla en el panel.
- [ ] Un sorteo de prueba con datos falsos, y después vaciar la base: `php artisan migrate:fresh --force --seed` (**borra todo**, solo antes de lanzar).
- [ ] Usuarios del panel creados con contraseñas de 12 caracteres o más.
- [ ] Backups funcionando.

## El día del sorteo

1. Revisá todas las participaciones pendientes: las que no estén aprobadas no entran.
2. Con el escribano presente, entrá a **Sorteo**, escribí tu contraseña y SORTEAR.
3. Imprimí el **acta** (o guardala como PDF) y descargá el **padrón**. Los dos van firmados al escribano.
4. Contactá a los ganadores y, cuando esté confirmado, tocá **Publicar ganadores en el sitio**.

## Adaptar el diseño

- Colores y tipografía: variables al inicio de `public/css/app.css`.
- Textos de la página de inicio: `resources/views/public/home.blade.php`.
- Para agregar el logo, ponelo en `public/img/` y reemplazá el texto de `.brand` en `resources/views/layouts/public.blade.php`.
- Si agregás fuentes de Google Fonts, sumá su dominio en `app/Http/Middleware/SecurityHeaders.php` (`style-src` y `font-src`).
