# Barcode ID Tracking & Monitoring Management System

PHP 8.2 + MySQL Barcode ID Tracking System configured for **Render (Docker + Apache)** and **Aiven Cloud MySQL (SSL)**.

## Deployment & Live Endpoints

Once deployed on Render via `render.yaml` (or Docker Web Service), your application exposes:

- **Root Landing Redirect:** `https://<your-render-service>.onrender.com/` → redirects directly to `tracking/tracking/login.php`
- **Admin Login Page:** `https://<your-render-service>.onrender.com/tracking/tracking/login.php`
- **1-Click DB Importer:** `https://<your-render-service>.onrender.com/db_setup.php`
- **DB Health Check (JSON):** `https://<your-render-service>.onrender.com/db_setup.php?health=1`

## Default Admin Credentials

- **Username:** `admin`
- **Password:** `admin123`

> Change the default password after your first login via **Users** in the admin panel.

## Aiven Cloud MySQL Environment Variables

Configure the following environment variables in your **Render Web Service → Environment** settings:

| Variable | Example / Value | Description |
| :--- | :--- | :--- |
| `DB_SERVER` | `<service>-<project>.aivencloud.com` | Aiven MySQL hostname |
| `DB_PORT` | `26284` | Aiven custom 5-digit MySQL port |
| `DB_USERNAME` | `avnadmin` | Aiven MySQL username |
| `DB_PASSWORD` | `<your-aiven-password>` | Aiven MySQL password |
| `DB_NAME` | `defaultdb` | Target MySQL database name |
| `DB_SSL` | `true` | Enforces SSL (`MYSQLI_CLIENT_SSL`) required by Aiven |
| `BASE_URL` | `https://<your-render-service>.onrender.com` | Public HTTPS URL of your Render service |

## Setup Guide (Render + Aiven)

1. **Create Aiven MySQL Service:**
   - Copy your Host, Port (e.g. `26284`), Username (`avnadmin`), Password, and Database Name (`defaultdb`) from Aiven Console.
2. **Deploy on Render:**
   - Connect this GitHub repository (`abadhbiharisd-98/-barcode-ID-system`) on Render using **New → Blueprint** (`render.yaml`) or **New → Web Service (Docker)**.
   - Enter the Aiven environment variables listed above.
3. **Import Database (1-Click):**
   - Open `https://<your-render-service>.onrender.com/db_setup.php`.
   - Verify that **Connection & SSL Health Check** shows **Connected** with an active SSL cipher.
   - Click **1-Click Import tracking_db.sql**.
   - Once all 4 tables (`establishments`, `persons`, `person_tracks`, `users`) and the `admin` user are verified, click **Go to Admin Login**.

## Key Upgrades Included

- **PHP 8.2 Compatibility:** Constructor-based initialization in `Database` (`tracking/tracking/db_connect.php`), null/type-safe `mysqli_result` checks across all pages, strict-mode SQL fixes for MySQL 8.0, and `PRIMARY KEY` definitions inside `CREATE TABLE` for Aiven (`sql_require_primary_key=ON`).
- **Aiven SSL Support:** Uses `mysqli_init()` with `MYSQLI_CLIENT_SSL` and dynamic 5-digit port support.
- **Render Reverse Proxy Fixes:** Dynamic `$PORT` binding in `start.sh`, `UseCanonicalName Off`, `UseCanonicalPhysicalPort Off`, `ServerName localhost`, `AllowOverride All`, and port-stripping `.htaccess` rules to avoid `:10000` redirect leaks.
- **Safe Backups:** Original source files are preserved alongside `.original` backups.
