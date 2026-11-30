# Anytime Fitness CRM — PHP/MySQL Backend

## Requirements
- XAMPP with Apache, MySQL, PHP, and the PHP `mysqli` extension
- phpMyAdmin
- A modern browser

## Install
1. Extract `anytime_fitness_crm_backend` into `C:\xampp\htdocs\`.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Visit `http://localhost/phpmyadmin`.
4. Select **Import**, choose `database.sql` from this project, and run the import. It creates `gym_crm_db` and the CRM tables.
5. If your MySQL root account has a password, edit `db.php` and update `$DB_PASS`.
6. Open the CRM at `http://localhost/anytime_fitness_crm_backend/login.html` (adjust the folder name if you renamed it).

Do not open the HTML files directly with `file://`; PHP endpoints only work through Apache.

## Backend files
- `db.php` — reusable MySQLi connection using `utf8mb4`.
- `database.sql` — creates `gym_crm_db`, entity storage tables, settings, and a users table.
- `api/bootstrap.php` — reads persisted CRM data when a page loads.
- `api/save.php` — validates and upserts individual records by ID with prepared statements; it never deletes or replaces a whole collection.
- `api/records.php` — explicit prepared-statement CRUD API (`list`, `create`, `update`, `delete`) scoped to a single record.
- `js/backend-sync.js` — asynchronously loads database data, dispatches `crm:ready` when finished, and exposes `window.crmBackend.saveRecord` / `deleteRecord` for single-record CRUD through `api/records.php`. Data-dependent modules wait for initialization with `window.crmReady()`.

## Tables
- `crm_members`
- `crm_leads`
- `crm_tickets`
- `crm_coaches`
- `crm_coach_assignments`
- `crm_coach_sessions`
- `crm_staff`
- `crm_campaigns`
- `crm_activities`
- `crm_misc_records`
- `crm_settings`
- `crm_users`

Each CRM entity table stores a record ID and JSON payload so the existing CRM record shapes and optional fields remain intact. The frontend loads those records on startup and keeps its current rendering and workflows. API writes use MySQLi prepared statements and only affect the record being written.

## CRUD API example
All requests are JSON POSTs to `api/records.php`.

List:
```json
{"action":"list","key":"crmPipelineLeads"}
```
Create:
```json
{"action":"create","key":"crmPipelineLeads","record":{"name":"Sample Lead","email":"sample@example.com","status":"New"}}
```
Update:
```json
{"action":"update","key":"crmPipelineLeads","id":"RECORD_ID","record":{"name":"Updated Lead","email":"sample@example.com"}}
```
Delete:
```json
{"action":"delete","key":"crmPipelineLeads","id":"RECORD_ID"}
```

Allowed collection keys are mapped in `api/_config.php`. Email fields are validated server-side. Unknown collection names are rejected.

## Important notes
- Database records are loaded asynchronously on each page visit; the UI initializes once `crm:ready` fires. A failed or unavailable backend leaves the browser's local data intact.
- Collections are never wholesale deleted or replaced. Use `api/records.php` (or `window.crmBackend.saveRecord` / `deleteRecord`) for changes that must be persisted to MySQL.
- This is a local academic/demo backend. The current frontend's login/session behavior remains its existing client-side implementation; do not expose this installation publicly or treat it as production authentication. The `crm_users` table is prepared for a future server-authentication migration, but the existing login UI has not been switched to password-hash authentication.
- Always back up `gym_crm_db` from phpMyAdmin before making major changes.
