# Guía de Despliegue en Ubuntu Server LTS (`24.04` / `26.04`)

Esta guía sirve tanto para la **simulación en VirtualBox** como para el **servidor físico/VPS del COE**.

---

## 1. Instalación de dependencias base

```bash
sudo apt update && sudo apt upgrade -y

# Instalar Nginx, PostgreSQL, PHP-FPM (versión nativa de la LTS) y extensiones de SISCOE
sudo apt install -y \
  nginx postgresql postgresql-contrib git unzip curl openssl ufw \
  php-fpm php-cli php-pgsql php-mbstring php-xml php-bcmath php-curl php-zip php-gd php-intl

# Instalar Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

Verificar versión de PHP-FPM instalada (para ajustar el socket en Nginx, ej. `php8.3-fpm.sock` o `php8.4-fpm.sock`):
```bash
php -v
ls /run/php/
```

---

## 2. Base de datos PostgreSQL

```bash
sudo -u postgres psql -c "CREATE USER siscoe_user WITH PASSWORD 'CAMBIAR_CLAVE_FUERTE';"
sudo -u postgres psql -c "CREATE DATABASE siscoe OWNER siscoe_user;"
sudo -u postgres psql -c "GRANT ALL PRIVILEGES ON DATABASE siscoe TO siscoe_user;"
```

*(Asegúrese de que PostgreSQL solo escuche en `127.0.0.1` y que el puerto `5432` **nunca** esté abierto en el firewall).*

---

## 3. Código, entorno y permisos Linux

```bash
sudo mkdir -p /var/www/siscoe
sudo chown -R $USER:www-data /var/www/siscoe

git clone -b test/integracion https://github.com/dikomusic/Sis-Coe.git /var/www/siscoe
cd /var/www/siscoe

composer install --no-dev --optimize-autoloader
cp .env.example .env
nano .env
```

Variables clave en `.env` de producción:
```dotenv
APP_NAME="SISCOE"
APP_ENV=production
APP_DEBUG=false
# Usar https://coe.org.bo (con SSL) o http://200.105.173.124:8000 (transición sin SSL)
APP_URL=https://coe.org.bo

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=siscoe
DB_USERNAME=siscoe_user
DB_PASSWORD=CAMBIAR_CLAVE_FUERTE

SESSION_DRIVER=database
# true con HTTPS, false únicamente si se accede temporalmente por HTTP sin SSL
SESSION_SECURE_COOKIE=true
```

Inicialización y permisos:
```bash
php artisan key:generate --force
php artisan migrate --seed --force
php artisan siscoe:crear-admin
php artisan storage:link

sudo chown -R www-data:www-data /var/www/siscoe/storage /var/www/siscoe/bootstrap/cache
sudo chmod -R 775 /var/www/siscoe/storage /var/www/siscoe/bootstrap/cache

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 4. Nginx, SSL y Firewall (`ufw`)

### Opción A · Con HTTPS (recomendado — dominio `coe.org.bo` o SSL autofirmado para pruebas)
```bash
# Certificado autofirmado para simulación local (en producción con dominio real usar Certbot / Let's Encrypt)
sudo mkdir -p /etc/nginx/ssl
sudo openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout /etc/nginx/ssl/coe.org.bo.key \
  -out /etc/nginx/ssl/coe.org.bo.crt \
  -subj "/C=BO/ST=LaPaz/L=LaPaz/O=COE/CN=coe.org.bo" \
  -addext "subjectAltName=DNS:coe.org.bo,DNS:www.coe.org.bo"

# Copiar plantilla Nginx y ajustar la versión del socket php8.X-fpm.sock si corresponde
sudo cp /var/www/siscoe/deploy/nginx/siscoe.conf /etc/nginx/sites-available/siscoe
sudo ln -sf /etc/nginx/sites-available/siscoe /etc/nginx/sites-enabled/siscoe
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

### Firewall mínimo obligatorio
```bash
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
# Abrir 8000/tcp solo si se mantiene temporalmente el puerto 8000 del sistema anterior
# sudo ufw allow 8000/tcp
sudo ufw --force enable
```

---

## 5. Automatización diaria (Scheduler + Backup PostgreSQL)

```bash
chmod +x /var/www/siscoe/deploy/scripts/backup_postgres.sh
sudo mkdir -p /var/backups/siscoe
sudo chown $USER:$USER /var/backups/siscoe

crontab -e
```

Agregar al final:
```cron
# Tareas programadas de Laravel (baja automática hijos 25 años a las 00:15)
* * * * * cd /var/www/siscoe && php artisan schedule:run >> /dev/null 2>&1

# Respaldo diario automático de PostgreSQL a las 02:00 (retención 30 días)
0 2 * * * /var/www/siscoe/deploy/scripts/backup_postgres.sh >> /var/log/siscoe-backup.log 2>&1
```
