# SISCOE ERP · Círculo de Oficiales del Ejército (La Paz, Bolivia)

Sistema institucional ERP desarrollado en **Laravel 12 + PHP 8.2+ + PostgreSQL 16/18** con arquitectura modular (*Screaming Architecture*) sobre un núcleo unificado de `personas` en 3FN.

---

## Módulos Principales

1. **Carnetización (`/carnetizacion`)**
   - Padrón de Socios Titulares, Beneficiarios y Documentos de Respaldo privados.
   - Reglas institucionales COE: cónyuge único activo, propagación automática de `BAJA`/`SUSPENDIDO`, límite de edad de **25 años en hijos** (bloqueo + tope de vencimiento + tarea programada diaria).
   - Emisión e impresión PDF **CR80 (`85.6 × 54 mm`, 300 DPI — Zebra)** con recorte automático GD `21:27` (`315×405 px`) y verificación pública por **QR firmado (`HMAC-SHA256`)** en `/carnetizacion/verificar/{token}`.
2. **Cajas y Disciplinas (`/cajas`)**
   - Ventanilla de cobro por lotes, tarifario oficial COE (Socios, Beneficiarios, Particulares y U.E.E.), ciclo de piscina de 4 semanas y retiros proporcionales.
   - Impresión calibrada milimétrica sobre cartón preimpreso (`8.9 × 5.6 cm`, **Epson L3210**, código de barras Code 128C).
   - Mapa horario semanal, gestión de cupos, afiche PNG HD para WhatsApp, reprogramaciones con evidencia y arqueos PDF/Excel.
3. **Control de Guardia (`/guardia`)**
   - Ingreso/salida vehicular y peatonal, vehículos dentro, turnos (`MAÑANA`, `TARDE`, `NOCHE`), novedades con fotografía, relevos e informes PDF.
4. **Seguridad y Usuarios (`/usuarios`)**
   - Control de acceso por rol (`ADMIN`, `USUARIO`, `INVITADO`, `CAJERO`, `CAJAS`, `GUARDIA`, `SUPERVISOR_GUARDIA`, `GUARDIA_SALONERO`).
   - Sin contraseñas fijas en el repositorio; alta inicial vía CLI segura.

---

## Requisitos del Servidor

- **PHP:** `>= 8.2` (recomendado `8.3` / `8.4`) con extensiones: `pdo_pgsql`, `mbstring`, `xml`, `bcmath`, `curl`, `zip`, `gd`, `intl`.
- **Base de datos:** PostgreSQL `16` o `18`.
- **Servidor web (producción):** Nginx + PHP-FPM sobre Ubuntu Server LTS (`24.04` / `26.04`).
- **Herramientas:** Composer `2.x`, Node.js `20 LTS` (opcional si se compila Vite).

---

## Instalación Rápida (Desarrollo o Servidor)

```bash
# 1. Clonar repositorio
git clone -b test/integracion https://github.com/dikomusic/Sis-Coe.git siscoe
cd siscoe

# 2. Dependencias PHP
composer install --optimize-autoloader

# 3. Configurar entorno (.env con credenciales PostgreSQL)
cp .env.example .env
php artisan key:generate

# 4. Crear estructura, índices y catálogos oficiales COE (idempotente, sin contraseñas)
php artisan migrate --seed
php artisan storage:link

# 5. Crear el primer usuario Administrador de forma segura (contraseña oculta)
php artisan siscoe:crear-admin
```

---

## Comandos Artisan Operativos

| Comando | Propósito |
| --- | --- |
| `php artisan siscoe:crear-admin` | Crea un usuario inicial (`ADMIN`, `CAJERO`, `USUARIO`, `GUARDIA`, etc.) pidiendo contraseña oculta por consola. |
| `php artisan beneficiarios:verificar-edad` | Aplica la baja automática a hijos beneficiarios que cumplieron 25 años (programado diario `00:15` en `routes/console.php`). |
| `php artisan migrar:siscoe` | Importación/migración de socios y beneficiarios desde origen institucional. |
| `php artisan test` | Ejecuta la batería completa de pruebas automatizadas (Unit + Feature). |

---

## Despliegue en Ubuntu Server y Respaldos

- **Guía paso a paso Ubuntu Server:** [docs/DESPLIEGUE_UBUNTU.md](docs/DESPLIEGUE_UBUNTU.md)
- **Plantilla Nginx (HTTPS `:443` + compatibilidad `:8000`):** [deploy/nginx/siscoe.conf](deploy/nginx/siscoe.conf)
- **Respaldo diario automático PostgreSQL (retención 30 días):** [deploy/scripts/backup_postgres.sh](deploy/scripts/backup_postgres.sh)

### Cron recomendado en Ubuntu (`crontab -e`)
```cron
* * * * * cd /var/www/siscoe && php artisan schedule:run >> /dev/null 2>&1
0 2 * * * /var/www/siscoe/deploy/scripts/backup_postgres.sh >> /var/log/siscoe-backup.log 2>&1
```
