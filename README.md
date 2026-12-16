# Leasein — Parte 2: Bloque Personalizado Estilo Elementor (HTML + CSS + JS + PHP + MySQL)

Sección de contacto autocontenida diseñada como bloque personalizado insertable en Elementor/WordPress, con validación en JavaScript puro, ayuda flotante al escribir el mensaje, diseño responsive y persistencia en MySQL mediante PHP PDO.

## Enlace del proyecto

- **Aplicación desplegada (Render):** https://leasein-elementor-contacto.onrender.com

---

## Stack tecnológico

- **Frontend:** HTML5 semántico, CSS3 (clases encapsuladas `.lsn-*` sin conflictos con temas de WordPress), JavaScript puro (`fetch()` sin frameworks)
- **Backend:** PHP 8.3 (PDO con prepared statements, validación server-side y respuestas JSON)
- **Base de datos:** MySQL 8.0 (`tabla contactos`: `id`, `nombre`, `email`, `mensaje`, `fecha_envio`)
- **Contenedores:** Docker & Docker Compose

---

## Integración estilo Elementor

El bloque `<section class="lsn-contact-block" id="leasein-contact-block">` en `public/index.html` utiliza:
- Clases y variables CSS encapsuladas bajo `.lsn-*` para evitar colisiones con Elementor o temas de WordPress.
- Envío asíncrono mediante `data-endpoint="./api/contacto.php"`, fácilmente configurable hacia una URL externa o endpoint propio en WordPress.
- Interacción dinámica en el campo **Mensaje** que muestra la ayuda flotante **"No compartas datos sensibles"** al escribir.

---

## Esquema de base de datos y contrato API

### Tabla `contactos` (`database/schema.sql`)
```sql
CREATE TABLE IF NOT EXISTS contactos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL,
    mensaje TEXT NOT NULL,
    fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `POST /api/contacto.php`
- **201 Created:**
  ```json
  {
    "success": true,
    "message": "Gracias por contactarnos",
    "data": { "id": 1, "fecha_envio": "2026-12-15 18:40:00" }
  }
  ```
- **422 Unprocessable Entity:**
  ```json
  {
    "success": false,
    "message": "Por favor corrige los errores en el formulario.",
    "errors": { "email": "Ingresa un correo electrónico válido." }
  }
  ```

### `GET /api/health.php`
Verifica conectividad real con MySQL (`{ "status": "ok", "database": "connected" }`).

---

## Levantar con Docker (Recomendado)

1. Clona el repositorio y entra al directorio:
   ```bash
   git clone https://github.com/Lowz26/parte2-elementor-contacto.git
   cd parte2-elementor-contacto
   ```
2. Levanta MySQL 8 y PHP Apache:
   ```bash
   docker compose up --build
   ```
3. Abre en el navegador:
   - **Formulario:** http://localhost:8080
   - **Healthcheck MySQL:** http://localhost:8080/api/health.php

---

## Levantar manualmente (sin Docker)

Requisitos: PHP 8.2+ con extensión `pdo_mysql`, MySQL 8.0+.

1. Crea la base de datos e importa `database/schema.sql`:
   ```bash
   mysql -u root -p -e "CREATE DATABASE leasein_contactos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p leasein_contactos < database/schema.sql
   ```
2. Define las variables de entorno (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) y ejecuta el servidor embebido de PHP apuntando a `public/`:
   ```bash
   php -S localhost:8080 -t public
   ```

---

## Guía de despliegue en la nube (Aiven / TiDB Cloud + Render)

### 1. Base de datos MySQL en Aiven o TiDB Cloud
1. Crea un servicio gratuito de MySQL en [Aiven](https://aiven.io) o [TiDB Cloud](https://tidbcloud.com).
2. Obtén `host`, `port`, `database`, `username` y `password` (y certificado CA si aplica).

### 2. Aplicación PHP + Frontend en Render (Web Service Docker)
1. Crea un **Web Service** en [Render](https://render.com) conectado a este repositorio con runtime **Docker** (usará el `Dockerfile` raíz).
2. Configura las variables de entorno:

| Variable | Valor recomendado |
|---|---|
| `DB_HOST` | Host de tu MySQL cloud |
| `DB_PORT` | Puerto MySQL (`3306` o el asignado por Aiven/TiDB) |
| `DB_DATABASE` | Nombre de la base de datos |
| `DB_USERNAME` | Usuario MySQL |
| `DB_PASSWORD` | Contraseña MySQL |
| `DB_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` (si el proveedor requiere TLS) |
| `DB_SSL_VERIFY` | `false` o `true` según el certificado CA |
| `DB_AUTO_MIGRATE` | `true` (crea automáticamente la tabla `contactos` si no existe) |
| `CORS_ALLOWED_ORIGINS` | `*` o dominio específico |
