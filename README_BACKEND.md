# Anytime Fitness CRM — Complete Application Overview

A complete guide to the **Anytime Fitness CRM** ("Branch CRM Portal"), a gym/fitness
**Customer Relationship Management** system. This document covers the **entire
application**: every **frontend** page and feature, every **backend** API, all
**system workflows**, and the full **database** design — not just the backend.

> It was previously a backend-only readme (`README_BACKEND.md`); it has been
> rewritten in place to document the whole product. The filename is kept so
> existing links do not break.

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Technology Stack](#2-technology-stack)
3. [Requirements](#3-requirements)
4. [Installation & Setup](#4-installation--setup)
5. [Project Structure / File Map](#5-project-structure--file-map)
6. [Roles, Users & Authentication](#6-roles-users--authentication)
7. [Frontend Pages (every page)](#7-frontend-pages-every-page)
8. [Feature Catalog](#8-feature-catalog)
9. [Membership Model](#9-membership-model)
10. [System Workflows (end to end)](#10-system-workflows-end-to-end)
11. [Backend Architecture](#11-backend-architecture)
12. [API Reference](#12-api-reference)
13. [Frontend Architecture & Data Sync](#13-frontend-architecture--data-sync)
14. [Database Reference](#14-database-reference)
15. [Validation Rules](#15-validation-rules)
16. [Security & Privacy Notes](#16-security--privacy-notes)
17. [Reports, Exports & Analytics](#17-reports-exports--analytics)
18. [Configuration Reference](#18-configuration-reference)
19. [Running & Using the App](#19-running--using-the-app)
20. [Known Limitations & Notes](#20-known-limitations--notes)
21. [Troubleshooting](#21-troubleshooting)
22. [Glossary](#22-glossary)

---

## 1. Project Overview

**Anytime Fitness CRM** manages the day-to-day operations of a single gym/fitness
branch. It serves two kinds of users from one codebase:

- **Front-desk staff / admins** run the **Branch CRM Portal**: member management,
  sales pipeline, coaching operations, support tickets, marketing, archive, and
  analytics.
- **Members (customers)** use the **Member Portal**: see membership status, coach,
  training, track personal progress, and message the front desk.

Key facts:

- **No build step.** Static `*.html` + vanilla JavaScript + one `style.css`, served
  by **Apache**. There is no JavaScript framework, no bundler, no `package.json`,
  no `composer.json`, no ORM.
- **PHP + MySQLi backend.** Small JSON APIs under `api/` persist data to **MySQL**
  (or **MariaDB**) with **prepared statements**.
- **Hybrid data layer.** The browser keeps a `localStorage` mirror of CRM data and
  synchronizes individual records to MySQL; login session state is in
  `sessionStorage`. See [§13](#13-frontend-architecture--data-sync).
- **Runs on XAMPP.** Designed for `http://localhost/<project>/...`; it must **not**
  be opened with `file://`, because PHP APIs and `localStorage` sync need Apache.
- **Philippine context.** Currency **₱ (PHP peso)**, phone numbers stored as
  **+63** Philippine mobiles (10-digit national number after `+63`, saved 11-digit
  local `0XXXXXXXXXX`), names allow the Filipino **ñ/Ñ**, 24/7 key-fob access.
- **Local academic / demo scope.** Not production-hardened (see
  [§16](#16-security--privacy-notes) and [§20](#20-known-limitations--notes)).
  The app **does not process payments**; it tracks renewals and asks members to
  pay at the front desk.

---

## 2. Technology Stack

### Frontend
- **HTML5** (semantic markup, accessible modals/`<details>`, ARIA attributes).
- **Vanilla JavaScript (ES6)**, no framework; modules are plain `.js` files loaded
  with `defer`, each wrapped to avoid globals, sharing `window.*` helpers.
- **CSS3** single `style.css` (~150 KB); **light & dark theme**; responsive
  collapsible sidebar; **inline SVG** icons & charts (no chart library).
- **`localStorage`** for offline mirror + persistence; **`sessionStorage`** for
  session; `window.crmSetItem` for synced writes.
- **Google Fonts — Inter** (400/500/600/700) via CDN.
- **jsPDF 2.5.1** via CDN (`cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/...`) for
  PDF export; CSV generated in-browser.
- **Instagram `embed.js`** and **Facebook SDK** (`connect.facebook.net`, XFBML
  v19.0) for campaign social embeds (with timeout + graceful fallback).
- **Canvas** for image resize (avatars, progress photos); **FileReader** for
  base64 image capture; **Clipboard API** for copy key-fob.

### Backend
- **PHP 8.1+** (uses `declare(strict_types=1)`, `never` return type,
  `array_is_list`, `str_contains`, `mysqli_sql_exception`).
- **MySQLi** extension, **`mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT)`**,
  **prepared statements**, **transactions** (`begin_transaction`/`commit`/
  `rollback`, `FOR UPDATE` row locking).
- **PHP native sessions** (`session_start`, hardened cookie params) for member
  login & password-recovery state.
- **`password_hash()` / `password_verify()`** with `PASSWORD_DEFAULT` (bcrypt).
- **`hash('sha256', ...)`** for single-use reset token hashing.
- **Apache** serving `http://localhost/...`.
- **JSON** request/response APIs (`Content-Type: application/json; charset=utf-8`,
  `Cache-Control: no-store`, `X-Content-Type-Options: nosniff`).

### Database
- **MySQL / MariaDB**, database **`gym_crm_db`**, `CHARACTER SET utf8mb4`,
  `COLLATE utf8mb4_unicode_ci`, **InnoDB** engine. Full schema in
  [§14](#14-database-reference).
- **JSON document storage:** most CRM entities are stored as a JSON `data_json`
  `LONGTEXT` plus a `record_id`; no ORM, no separate normalized columns for entity
  fields. Foreign keys are **logical** (IDs inside JSON), not DB-enforced.

---

## 3. Requirements

- **XAMPP** (or equivalent) with **Apache**, **MySQL/MariaDB**, **PHP**, and the
  PHP **`mysqli`** extension enabled.
- **PHP 8.1 or newer** (8.2+ recommended).
- **PHP CLI** for the optional `migrate-passwords.php` migration.
- **phpMyAdmin** (or any MySQL client) to import SQL.
- A **modern browser** (Chromium/Firefox/Safari/Edge); Clipboard API and Canvas
  used; JavaScript enabled.
- Internet access for CDN assets (Google Fonts, jsPDF, social embeds); the app
  still renders offline minus those extras.
- Do **not** open HTML files directly with `file://`; serve through Apache.

---

## 4. Installation & Setup

1. **Place the project in XAMPP.** Copy this folder into `C:\xampp\htdocs\`
   (example target `C:\xampp\htdocs\DOLLENTAS_BOBADILLA_FINAL`; any folder name
   works — the URL path just changes).
2. **Start services.** Open the **XAMPP Control Panel**, start **Apache** and
   **MySQL**.
3. **Create the database.** Visit `http://localhost/phpmyadmin`, choose
   **Import**, select **`database.sql`**, and run it. It creates `gym_crm_db`
   (`utf8mb4`/`utf8mb4_unicode_ci`) and all **CRM tables**.
4. **Apply the recovery migration.** Import **`migration_recovery_pin.sql`** once
   (Database → Import). It only **creates** `crm_recovery_pins` and
   `crm_password_resets`; it does **not** modify or delete existing member rows
   and generates no PINs. (If you import `database.sql` fresh, these tables are
   already created; re-importing is harmless because of `CREATE TABLE IF NOT
   EXISTS`.)
5. **Configure DB connection.** Edit **`db.php`**: `$DB_HOST` (default
   `localhost`), `$DB_USER` (default `root`), `$DB_PASS` (default empty — set it
   if your MySQL root has a password), `$DB_NAME` (default `gym_crm_db`).
   Charset is forced to `utf8mb4`.
6. **(Optional) Migrate legacy plain-text passwords.** If older member rows
   contain a `password` field in `crm_member_accounts.data_json`, run **once**
   from the command line:
   `php migrate-passwords.php`. It hashes passwords into `crm_users`, strips
   `password` from member JSON, is transactional per row, and is **CLI-only**
   (returns 403 over HTTP). Output: `migrated=N stripped_existing_hash=N
   skipped=N`.
7. **Open the app.** Go to `http://localhost/<project-folder>/login.html`
   (e.g. `http://localhost/DOLLENTAS_BOBADILLA_FINAL/login.html`).
   - **Staff:** use the **Staff / Admin** tab. Default credentials are
     **`admin` / `admin123`** (hardcoded client-side; see [§6](#6-roles-users--authentication)).
   - **Members:** register at `register.html`, then log in with the assigned
     **8-digit Key Fob Number** + password.
8. **Back up `gym_crm_db`** from phpMyAdmin before major changes.

**No seed data is shipped in SQL.** Tables start empty. On first run the frontend
seeds two **sales-staff** entries and two **demo coaches** if `crmStaffDirectory`
/ `crmCoaches` are empty (see [§9](#9-membership-model) and [§8](#8-feature-catalog)),
and removes a known set of old demo records. No staff `crm_users` account is
created by SQL; staff access uses the hardcoded admin login.

---

## 5. Project Structure / File Map

```
DOLLENTAS_BOBADILLA_FINAL/
├── index.html            # Dashboard (staff CRM home)
├── members.html          # Customer Directory & Membership
├── pipeline.html         # Sales Pipeline + Sales Staff Directory
├── coach.html            # Coach Tracker (coaching operations)
├── tickets.html          # Support & Inquiries (walk-in + portal tickets)
├── archive.html          # Archive (staff-only) — restore/permanently delete
├── login.html            # Login (Staff/Admin + Customer tabs; forgot password)
├── register.html         # Member registration + Recovery PIN + Terms
├── customer.html         # Member Portal (Profile/Coach/Training/Progress/Support)
├── style.css             # Single stylesheet; light/dark theme
├── database.sql          # Full schema for gym_crm_db
├── migration_recovery_pin.sql  # Adds crm_recovery_pins + crm_password_resets
├── migrate-passwords.php # CLI: hash legacy plaintext passwords, strip them
├── db.php                # Reusable MySQLi connection (utf8mb4)
├── README_BACKEND.md     # This document
├── assets/
│   ├── auth-image.jpg    # Auth-page hero image
│   └── auth-background.png # Auth-page background artwork
├── api/                  # PHP JSON backend
│   ├── _config.php       # Shared config, COLLECTION_TABLES, validation, respond()
│   ├── bootstrap.php     # Load all collections + settings
│   ├── records.php       # Single-record CRUD (list/create/update/delete)
│   ├── save.php          # Whole-collection upsert / settings write (not used by current JS)
│   ├── register.php      # Member registration (transactional)
│   ├── auth.php          # Member login (server-side password verify)
│   └── recovery.php      # Recovery PIN + password reset
└── js/                   # Frontend modules (all plain JS, loaded with defer)
    ├── backend-sync.js   # MySQL sync layer (crmSetItem, crmReady, crm:ready, crmBackend)
    ├── data.js           # Storage keys, constants, seeds, selectors, activity model
    ├── utils.js          # Helpers: escape, dates, names, phones, tiers, password, keyfob, social URLs
    ├── ui.js             # Status/priority classes, avatars, comments, SVG charts, badges
    ├── theme.js          # Light/dark toggle (crmTheme)
    ├── auth.js           # Logout + Customer forgot-password / Recovery-PIN modal
    ├── auth-background.js# Auth-page pointer-parallax background
    ├── main.js           # Page wiring: login/register, dashboard, portal, tickets, renewal…
    ├── members.js        # Customer Directory: filters, bulk, freeze, renew, archive, CSV
    ├── members-report.js # Membership PDF report (jsPDF)
    ├── leads.js          # Sales Pipeline kanban + Sales Staff Directory + bulk
    ├── coaches.js        # Coach Tracker: roster, schedule, sessions, assignments, ratings, analytics
    ├── tickets.js        # Support tickets/inquiries: queues, comments, archive, bulk
    ├── progress.js       # Member progress: goal, weight, measurements, workout, photos
    ├── dashboard.js      # Charts, campaigns, recent activity, announcements, logActivity
    ├── report.js         # Dashboard CSV + PDF export
    ├── archive.js        # Archive page bulk restore/delete
    ├── portal.js         # Member Portal hash routing (single-page sections)
    ├── progress.js       # (see above)
    └── …
```

---

## 6. Roles, Users & Authentication

### User types
| Role | How signed in | Where | Capabilities |
|------|---------------|-------|--------------|
| **Staff / Admin** | **`admin` / `admin123`** hardcoded client-side → `sessionStorage.crmRole="admin"`, `crmCurrentUser="admin"` | `login.html` → **Staff / Admin** tab | Full CRM; **archive/restore**; **permanently delete**; ticket archive; announcement; all modules |
| **Customer / Member** | **Key Fob Number** + password verified server-side → `api/auth.php` | `login.html` → **Customer** tab | Member Portal (`customer.html`); submit inquiries; reply; renewal request; rate coach; manage own progress; edit own profile photo |
| **Guest** | not signed in | — | Cannot enter CRM/portal; **`archive.html`** redirects non-admins to login |

### Staff / Admin login (current implementation)
- On `login.html`, **Staff / Admin** tab: if `username === "admin" && password ===
  "admin123"`, set `sessionStorage.crmRole="admin"` + `crmCurrentUser`, go to
  `index.html`. Otherwise `"Invalid username or password"`.
- The **`crm_users`** table has `role ENUM('admin','staff','member')` and
  `api/auth.php` rejects non-`member` roles, but **staff admins are not currently
  authenticated against the database**. The original note that "login is purely
  client-side" applies to **staff**; it is **not** accurate for members (below).
- **Admin-only actions** in JS check `sessionStorage.getItem("crmRole") ===
  "admin"` (e.g. **permanently delete member/ticket/lead/coach/session**, **ticket
  archive**, **`archive.html`** access).
- **`logoutCustomer()`** clears `crmCurrentUser` + `crmRole` and returns to
  `login.html`.

### Member login (server-side)
`POST api/auth.php`, `{ "action":"login", "username", "password" }`:
- Look up `crm_users` by **`LOWER(username) = LOWER(?)`** (username = **Key Fob
  Number**; `keyFob`/`username` in member JSON match).
- **`password_verify(password, password_hash)`**; empty hash rejected.
- Require **`role === 'member'`**; `401` `"Invalid username or password"`.
- Find matching **non-archived** `crm_member_accounts` row (by `username` or
  `keyFob`); `403` for **archived past member** ("contact the front desk to
  restore your membership").
- On success start **PHP session**, set `$_SESSION['crmUser']` +
  `$_SESSION['crmRole']='member'`, return `{success,username,role:"member"}`.
- Frontend stores `sessionStorage.crmRole="customer"`, `crmCurrentUser`, goes to
  `customer.html`.
- The **portal** also re-checks `sessionStorage`, requires `customer` in
  `crmCustomers`, drops sessions for **archived** members, and redirects to login.
- **Session cookie** hardened: `httponly`, `samesite=Lax`, `secure` on HTTPS,
  session lifetime 0.

### Member registration
`register.html` → `POST api/register.php` (see [§10](#10-system-workflows-end-to-end)
and [§12](#12-api-reference)). Creates **`crm_member_accounts`** row, **`crm_users`**
`role='member'` with `password_hash`, and **`crm_recovery_pins`** row, in **one
transaction**. **Duplicate** Key Fob/email/username rejected (`409`); duplicate
email in `crm_users` rejected.

### Forgot password — Recovery PIN (`api/recovery.php`)
A **6-digit numeric Recovery PIN** set at registration (or later via `set_pin`)
replaces email reset; **no email is sent**. Actions (all `POST`, JSON):
- **`identify`** `{identifier}` → find active member by Key Fob/username/email;
  returns `{keyFob, emailMasked}` (`first char + ***@domain`); `404` if none.
- **`set_pin`** `{identifier, pin, birthday?, phone?}` → validate 6-digit PIN;
  **verify ownership** by matching **birthday** OR **phone** (digits normalized);
  `403` if no match; **`password_hash`** PIN; upsert `crm_recovery_pins`; clear
  `failed_attempts`/`locked_until`; set `expires_at` to **`2099-12-31 23:59:59`**
  (`RECOVERY_PIN_EXPIRES_AT`, effectively permanent); remove stale
  `crm_password_resets`.
- **`verify_pin`** `{identifier, pin}` → transactional `FOR UPDATE`; reject `401`
  invalid; **`429` after 5 failed attempts → 15-minute `locked_until`**; on
  success reset `failed_attempts=0`, clear lock, set permanent expiry; **delete
  stale reset rows**; create a **single-use 15-minute** `crm_password_resets`
  token (`token_hash = sha256(random 32-byte hex)`); set
  `$_SESSION['recovery_auth']` (`id`, `member_ref`, `expires_at = time()+900`);
  return `{keyFob,name,expiresInSeconds:900}`.
- **`reset_password`** `{newPassword, confirmPassword}` → enforce **password
  policy** + match; require valid `recovery_auth` session + matching unused,
  unexpired token (`FOR UPDATE`); re-read member `FOR UPDATE`; **strip
  `password`**; **`password_hash`** new password; update `crm_member_accounts`;
  **upsert `crm_users`** (by `LOWER(username)`, `role='member'`); mark token
  `used_at`; clear `recovery_auth`; `session_regenerate_id(true)`.
- **`cancel_recovery`** → clear `recovery_auth`.
- `set_pin` is also how existing members add a PIN; registration itself creates
  one. **No PINs are auto-generated** by `migration_recovery_pin.sql`.
- **Secrets never persisted** in JSON: `strip_recovery_fields` removes
  `pin`, `pinHash`, `recoveryPin`, `token`, `tokenHash`, `resetToken`,
  `recoveryToken`; `strip_secret_fields` also removes `password` (keys normalized
  by stripping non-alphanumerics). `api/bootstrap.php`, `records.php`,
  `save.php`, and `register.php` output stripped records.

### Frontend session keys
- **`sessionStorage`:** `crmCurrentUser`, `crmRole` (`admin`|`customer`).
- **`localStorage`:** CRM data + UI keys (see [§13](#13-frontend-architecture--data-sync)).

---

## 7. Frontend Pages (every page)

All pages share `style.css`, the `Anytime Fitness` brand mark, responsive
collapsible sidebar (`#navToggle`), a topbar (date, **Recent Activity** bell,
**theme toggle**, user chip), and an **editable branch announcement banner**
(`#adminAnnouncementBanner`). All `js/*.js` load with `defer`; data-dependent
rendering waits for `window.crmReady(...)` / `crm:ready`. Pages must be served
over HTTP.

### `login.html` — Login
- Brand + **Staff / Admin** vs **Customer** tabs.
- **Staff:** username + password → hardcoded `admin`/`admin123`.
- **Customer:** username = **Key Fob Number** (or key fob) + password →
  `api/auth.php`; hint to register; **"Forgot password?"** (Customer tab only) →
  **3-step modal**: (1) identifier + **6-digit Recovery PIN** → `verify_pin`;
  (2) verified badge + **new password + confirm** (live **password criteria**,
  8–128, upper/lower/number/special) → `reset_password`; (3) success + key fob +
  "Proceed to Sign In" (pre-fills username). **Cancel/back/ESC/backdrop** calls
  `cancel_recovery`. **Show/hide password** toggles. New member link →
  `register.html`. Hero image + **pointer-parallax background**
  (`auth-background.js`, respects `prefers-reduced-motion`).

### `register.html` — Member Registration
- Brand + heading; **Terms & Conditions / Membership Agreement modal** (must
  agree; checkbox required; "I Agree & Accept"); 5-point summary (key fob
  non-transferable, 24/7 access, safety, plan/expiration, privacy).
- **Fields:** First / Middle / Last name (letters + **ñ/Ñ** + spaces, ≤50, required
  first+last); **Suffix** (None/Jr/Sr/I/II/III/IV); **Gender** (Male/Female/Other/
  Prefer not to say; optional **Gender Identity** when Other, letters/spaces/
  hyphens ≤50); **Birthday** (**≥18**, not future, ≤100 years; bounded date
  picker); **Email**; **Phone** (**+63**, **10-digit** mobile, optional-but-
  validated); **Address** (required); **Membership Tier** (3 tiers w/ ₱ pricing);
  **Expiration Date** (read-only, auto = today + tier months); **Key Fob Number**
  (read-only, **auto-generated unique 8-digit**); **Password** + **Confirm**
  (8–128 + upper/lower/number/special + live criteria + show/hide); **Recovery
  PIN** + **Confirm** (**6 numeric digits** + show/hide); **Agree to Terms**.
- Submits `POST api/register.php`; on success **Key Fob confirmation dialog**
  (copy key fob, go to sign in); also syncs member into `crmCustomers` +
  `crmActivities`.

### `index.html` — Dashboard (staff)
- Welcome; **editable admin announcement banner**; **Export** dropdown → **CSV
  Spreadsheet** + **PDF Report**.
- **5 KPI stat cards (live counts recomputed):** **Total Members**, **Active
  Members**, **Frozen Members**, **Expiring Memberships** (renewals due within
  30 days), **Open Inquiries / Tickets** (walk-in + portal; `Open`/`In Progress`).
- **Performance Analytics (inline SVG, no external lib):**
  - *Membership Overview:* **Members by Status**, **Members by Membership Tier**
    (6/12/18-month).
  - *Support & Ticket Load:* **Tickets Logged per Month** (6 months, walk-in +
    portal), **Tickets by Priority**.
  - *Sales Pipeline:* **Pipeline Leads by Stage** (count + monthly value; Won and
    Closed are outcomes).
  - *Front Desk Activity:* **Active Social Media Marketing Campaigns** +
    **Coach Tracker** summary (Total/Active/Available Now/Sessions Today).
- **Marketing Campaigns:** list, search, status summary (Scheduled/Running/
  Completed), **+ Add Campaign**; add/edit modal (title, post link, platform
  Instagram/Facebook/Twitter/TikTok/Other+custom, status, optional thumbnail,
  **auto platform detection** + **live preview** + link normalization);
  **embedded Instagram/Facebook**; toggle preview; edit; delete.
- **Recent Activity** notification bell (counts, Clear All, View All, dismissed,
  deep links `?q=`); **light/dark** toggle; cross-tab `storage` sync.

### `members.html` — Customer Directory & Membership
- **Stat cards (clickable filters):** Total / Active / Frozen / Expiring Soon /
  Expired.
- **Search & filters:** free text (name/email/phone/key fob/address), status,
  tier, **sort** (joined, last/first name, expiration), reset; **tier info
  banner**; result count.
- **Combined directory:** **registered accounts** (`crmCustomers`, synthetic id
  `reg-<username>`) **+ front-desk records** (`crmDirectory`).
- **16-column table:** checkbox, First/Middle/Last name, Suffix, Gender, Birthday,
  Email, Phone, Address, **Key Fob Number**, Tier, Date Joined, Expiration, Status,
  Action. (Archived hidden.)
- **Edit Membership modal:** read-only personal info + Key Fob + joined; **change
  to other tier**; **auto-computed New Expiration** (today + new term); **Renew
  Membership** (if due); **Update Membership**; rejects same-tier.
- **Renew** (row + dialog): if Expiring Soon/Expired; **+1 term**; not if
  archived; confirm payment note.
- **Freeze** (modal + bulk): **1–6 months**; blocked if already frozen / expired /
  archived; sets `status=Frozen`, `freezeStartDate`, `freezeEndDate`,
  `freezeMonths`, `originalExpirationDate`, extends `exp`/`updatedExpirationDate`;
  **Unfreeze** (auto on lapse; manual early-end with confirm).
- **Archive** member (confirm); stays on file; `archived`/`archivedAt`.
- **Bulk actions** (multi-select + select-all-matching): **Renew**, **Freeze**,
  **Unfreeze**, **Change Tier**, **Archive**, **Export CSV**, **Export PDF**.
- **Export CSV / PDF membership report**; **profile photo** on member.

### `pipeline.html` — Sales Pipeline / Deals Tracker
- **+ Add Prospecting Client**; search; **staff filter**; **tier filter**.
- **Kanban board, 6 stages** (with goals + per-stage counts/value):
  **New Lead** ("Respond within 5 minutes"), **Contacted** ("Book a gym tour"),
  **Visit Scheduled** ("automated text reminder"), **Trial / Tour Completed**
  ("tailored membership offer"), **Membership (Won)** ("onboarding & welcome"),
  **Closed / Lost** ("re-engagement list").
- **Lead fields:** First/Middle/Last name, Phone (+63), Email (at least one of
  phone/email), **Target Tier**, **Assigned Staff** (active only), **Lead Heat**
  (Hot/Warm/Cold), **Stage**, **Next Follow-up** (today…+10 years), **Monthly
  Value ₱/mo** (auto from tier; read-only), **Notes**, **Lost Reason** (when
  Closed/Lost). **Duplicate** phone/email blocked. **Stage move**, edit, **archive
  lead**.
- **Sales Staff & Agents Directory:** add/edit staff; **Role** (Sales Consultant/
  Membership Advisor/Front Desk Agent/Sales Manager/Fitness Coach); **Status**
  (Active/On Leave/Inactive); contact; **Assigned Leads**, **Won Deals**,
  **Pipeline Value**; search/filters; **default seeds** (Coach Joeff Bobadilla,
  Agent Mariel Dollentas); **legacy aliases** (Coach Mike→Coach Joeff, Agent
  Sarah→Agent Mariel); **inactive/on-leave** can't take new leads.
- **Staff bulk actions:** **Change Status**, **Change Role**, **Reassign Leads**
  (to active staff or Unassigned), **Delete Selected**.
- **Archive lead** (kept on file; restorable in Archive).

### `coach.html` — Coach Tracker
- **4 KPIs:** Total Coaches, Active, Available Now, Sessions Today.
- **Coach Directory & Roster:** add/edit; **name**, **email**, **phone (+63)**,
  **Specializations** (Strength Training, Weight Loss, HIIT, Cardio, Muscle
  Building, General Fitness); **Status** (Active/On Leave; no new sessions when
  On Leave); **Clients**; search/filters; **coach details** (contact, days, hours,
  clients, upcoming, completed, attendance, rating + member feedback, session
  history); **bulk** (status, specializations replace/append, reassign clients,
  archive); **seeded demo coaches** (when `crmCoaches` empty).
- **Coach Availability & Weekly Schedule:** per-coach **weekly timetable**
  (Sun–Sat; **hourly slots 6:00 AM–8:00 PM**; **Available / Booked /
  Unavailable**); **working days**; **shift start/end**; calendar date picker;
  summary.
- **Upcoming Training Appointments:** from today onward.
- **Coach-to-Client Assignments:** assign client (from Customer Directory) to
  coach; reassign; unassign; **assignment date**; **bulk reassign/unassign**.
- **Session Tracking:** **+ Create Session**; **1-hour** sessions; **only current
  month**, not past; **not booked** slot; **within working hours/days**; **only
  coach's specializations**; **not On Leave**; **no coach double-booking
  overlap**; **client**; **training type**; **status** Scheduled/Completed/Missed/
  Cancelled; **notes**; edit; **cancel**; **archive finished**; **bulk**
  (status, reassign coach, archive); filters.
- **Performance & Attendance Analytics:** **Coach Performance** + **Member
  Performance**; period **week / month / last30 / last90 / custom**; attendance,
  completion, workload.
- **Member ratings** (member-submitted; staff read-only here) + **Renew Membership**
  shortcut on client details.

### `tickets.html` — Customer Inquiries & Support
- **+ Add Walk-in Ticket**; **two queues:** **Staff Logged Walk-in Tickets**
  (`crmStaffTickets`, source **Staff**) + **Customer Portal Inquiries**
  (`crmInquiries`, source **Portal**).
- **3 stat cards (clickable):** Open / In Progress / Resolved.
- **Filters:** search (name/contact/issue), **priority** (Not Defined/Low/Medium/
  High), **status** (Open/In Progress/Resolved), **source**, hide-resolved, reset.
- **Walk-in form:** first/middle/last name, email, **phone (+63)**, priority, status,
  issue; requires name + issue + (email **or** phone); **duplicate contacts** not
  checked here; creates initial **customer comment**.
- **Ticket Details / Comment-Reply dialog:** contact info, date, **priority**
  (staff-only triage; portal inquiries start **Not Defined**), **status**, issue,
  **comment thread** (customer + staff, avatars, names, times; **staff name
  required**; remembers `crmStaffName`; admin avatar), **Save Update**, **Archive
  Ticket** (+confirm; **admin only**).
- **Bulk actions** (per queue): **Change Status**, **Change Priority**, **Archive
  Selected**; **not-archived** counts.
- **Renewal** inquiries (`kind="renewal"`, **High**) shown with **Renewal** badge.

### `archive.html` — Archive (**staff-only**; non-admin → login)
Six sections, each searchable + **bulk Restore Selected / Delete Permanently**
(admin): **Archived Members**, **Archived Coaches**, **Archived Walk-in Tickets**,
**Archived Portal Inquiries**, **Archived Pipeline Leads**, **Archived Sessions**.
Nothing is auto-deleted; restoring removes `archived`/`archivedAt`. **Permanent
delete** is irreversible and admin-only.

### `customer.html` — Member Portal
Requires `crmRole="customer"` + matching non-archived `crmCustomers` record
(else login; archived → logout). **Hash-routed** single page; **5 sections**
(`js/portal.js`; `#profile/#coach/#training/#progress/#support`; default
`profile`; **hidden** non-active; updates title):
1. **My Profile & Membership** — **Membership Status** badge (Active/Frozen/Frozen
   until X/Expiring Soon/Expired); **renewal panel** when Expiring Soon/Expired
   (+countdown, next term, **Renew Membership** → `requestPortalRenewal`;
   "Renewal Requested" if open); **profile photo** (JPG/PNG/WebP ≤5 MB, client-
   resized 512px JPEG, add/remove); **Personal Information**; **My Membership
   Details** (tier, joined, expiration, frozen-until, original expiration);
   **Membership guide** (benefits, facilities/equipment, plans+pricing, coaching,
   reminders).
2. **My Coach** — assigned coach (name, specializations, phone, email, shift,
   days, status, rating); empty state; **Ratings & Reviews** (**1–5 stars +
   required comment**, **one rating per member**, **edit own**); **What members
   said**.
3. **My Training** — **My Training Sessions** table (date, time, coach, type,
   status, notes); **Show archived sessions**.
4. **Member Goals & Progress Tracking** (`js/progress.js`; per-member record):
   panel switcher **My Fitness Goal / Weight Tracking / Body Measurements / My
   Workout Plan / Progress Photos**:
   - **Goal:** type (Weight Loss/Gain/Muscle Building/General Fitness/Other +
     custom), target weight kg, target date, notes; save/clear + summary.
   - **Weight:** log kg; **trend chart** daily/monthly/yearly; **list / calendar**;
     current weight.
   - **Measurements:** optional **cm** (chest, waist, hips, shoulders, neck;
     left/right arm; left/right thigh; left/right calf); **list / calendar**.
   - **Workout plan:** add exercise per **day** (Mon–Sun): exercise, **sets**,
     **min/max reps** (validated min≤max); list by day.
   - **Progress photos:** upload JPG/PNG/WebP ≤5 MB (resized); **gallery /
     calendar**; **lightbox**.
5. **Support** — **Send an Inquiry** (message; contact **from membership**;
   **priority set by staff**); **My Support Tickets** (search, status filter,
   hide-resolved, **View/Hide Details**, **comment thread**, **Reply as
   member**); renewal badge.

**Shared chrome:** theme toggle, topbar date, avatar, logout; light/dark.

---

## 8. Feature Catalog

**Membership / Customer Directory**
- Registered accounts + front-desk records merged; **search/filter/sort**; **bulk**;
  **CSV/PDF export**; **edit tier**; **auto-expiration**; **freeze/unfreeze**
  (1–6 mo); **renew** (+1 term); **tier change**; **archive/restore/permanent
  delete**; **renewal countdown**; **renewal requests**; **profile photo**;
  **status** Active/Frozen/Expiring Soon/Expired/Archived; **activity logging**.

**Sales Pipeline**
- 6-stage kanban; lead heat; follow-up; lost reason; monthly value; notes;
  **staff assignment**; **Sales Staff Directory** + roles/status + **bulk** +
  **reassign leads**; **archive**; activity.

**Coaching**
- Coach roster + specializations + status; **weekly availability**; **sessions**
  (1-hour, current-month, conflict & specialization & active checks); **statuses**;
  notes; **assignments**; **reassign/unassign**; **bulk**; **archive**;
  **ratings & reviews** (member-owned); **performance/attendance analytics**;
  **renewal shortcut**; seeded coaches.

**Support / Tickets**
- Walk-in + portal queues; priority; status; **comment threads**; **renewal**
  inquiries; filters; **bulk**; **archive**; member reply; staff triage; counts.

**Marketing**
- Campaigns (Scheduled/Running/Completed); platforms; post-link **auto-detect** +
  **social embeds** (Instagram/Facebook); thumbnail; add/edit/delete; summary.

**Analytics & Reporting**
- Inline-SVG dashboards; KPIs; 6-month trends; stage mix; coaching & member
  performance; **CSV + PDF** exports (dashboard, membership, members, bulk);
  **recent activity** feed.

**Archive**
- Unified restore/permanent-delete; nothing auto-deleted; admin-only.

**Activity & Notifications**
- `crmActivities` log (types, 80 kept); notification bell; dismiss/clear; deep
  links; DB-synced.

**Announcements**
- Editable branch banner (notice/urgent/warning/info; visible toggle; updated
  by/at); persisted `crmAdminAnnouncement`.

**Member Progress** (see §7 customer portal Progress).

**UX**
- Light/dark theme; responsive; accessible modals; **show/hide password**;
  **live password criteria**; **safe URL** + **HTML escaping**; **confirmations**;
  **toast** on backend save failure; **cross-tab sync**; **offline fallback**.

**Validation & data integrity** (see §15).

**Security** (see §16).

---

## 9. Membership Model

### Membership tiers (`PIPELINE_TIERS`)
| Tier | Monthly price | Term | Notes |
|------|---------------|------|-------|
| **6-Month Membership** | **₱2,500 / mo** | 6 months | base tier; **fallback for unknown/legacy tiers** |
| **12-Month Membership** | **₱2,200 / mo** | 12 months | |
| **18-Month Membership** | **₱1,950 / mo** | 18 months | |

- **Expiration** = base date + term in months, **day-clamped** to month end
  (`computeExpirationDate`/`addMonthsSafe`). Base = **joined** (registration) or
  **today** (tier change/renewal). Registration expiration = today + term.
- **Membership statuses** (computed): **Active**, **Frozen**, **Expiring Soon**
  (within **`RENEWAL_WINDOW_DAYS = 30`**), **Expired**, **Archived**. `getMemberStatus`
  gives **Archived** precedence; auto-**unfreeze** when `freezeEndDate` passes.
- **Renewal:** only when **Expiring Soon/Expired**; adds **one full term** of the
  same tier from **max(today, current expiration)** (renewing early keeps paid
  days; expired restarts today); **not** for archived; **not** automatic; no
  payment taken. `renewalExpirationFor`, `membershipNeedsRenewal`,
  `renewalCountdownLabel`.
- **Tier change:** sets new tier; **resets term from today**; read-only expiration.
- **Freeze:** **1–6 months**; `status="Frozen"`; `freezeStartDate`,
  `freezeEndDate`, `freezeMonths`, `originalExpirationDate`; **extends**
  `exp`/`updatedExpirationDate` by N months; preserves original; not expired/
  archived; unfreeze clears flags; auto-unfreeze on lapse.
- **Member renewal request:** member clicks **Renew Membership** → **High-priority
  portal inquiry `kind="renewal"`** for front desk; **one open request per
  member**; payment at counter; staff then **renew**. `RENEWAL_REQUEST_KIND`.
- **Archive (not delete):** `archived=true`, `archivedAt`; removes from active
  directory; keeps history (sessions, ratings, tickets, activity); restorable;
  **permanent delete** separate + admin-only; **archived members cannot log in /
  renew**.
- **Identity:** **Key Fob Number** = **unique 8-digit** random, used as **username**;
  `keyFob`/`username`; `reg-<username>` synthetic id for registered accounts in
  the merged directory. Front-desk `crmDirectory` records have their own `id`.
- **Names:** first/middle/last + suffix; letters + **ñ/Ñ** + spaces (≤50); gender +
  optional identity; birthday **18+**, not future, ≤100y.
- **Contact:** email; **+63 Philippine mobile** (10-digit national, stored 11-digit
  local `0XXXXXXXXXX`); address.
- **No payment processing**; renewal/freeze only update dates/flags and ask staff
  to confirm payment at the front desk.

### Sales-staff roles/status
Roles: **Sales Consultant, Membership Advisor, Front Desk Agent, Sales Manager,
Fitness Coach**. Status: **Active / On Leave / Inactive** (only **Active** can be
assigned leads). Seeds + aliases noted in §7.

### Coach model
**Specializations** (Strength Training, Weight Loss, HIIT, Cardio, Muscle
Building, General Fitness); **Status** Active/On Leave; **days** (Sun–Sat);
**shift** hours **6–20**; **1-hour** sessions; session types = coach's
specializations; **ratings**; **archived**.

---

## 10. System Workflows (end to end)

### 1) Member registration
1. `register.html` validates (names, birthday 18+/≤100/not-future, gender, email,
   +63 phone, address, tier, password policy, PIN+confirm 6-digit, **agree terms**).
2. Auto **8-digit key fob** generated; expiration previewed.
3. `POST api/register.php`. Server re-validates; checks **duplicates** (keyFob/
   username/email in `crm_member_accounts` + `crm_users`); `422`/`409`.
4. **Transaction:** insert `crm_member_accounts` (record `id="reg-<hex>"`, no
   password in JSON); insert `crm_users(username=keyFob,email,password_hash,
   role='member')`; insert `crm_recovery_pins(member_ref=keyFob,record_id,
   pin_hash,expires_at=2099…)`. **Rollback** on any failure.
5. Frontend syncs `crmCustomers`, logs **member** activity; shows **key-fob
   confirmation**; member then logs in.

### 2) Staff login → CRM
`admin`/`admin123` → `sessionStorage` → `index.html`. (Not DB-authenticated.)

### 3) Member login → Portal
`api/auth.php` → server `password_verify` → non-archived check → PHP session →
`customer.html`; portal loads member + progress + coach + sessions + inquiries.

### 4) Password recovery (Recovery PIN)
identify → (set_pin w/ birthday-or-phone verify) → **verify_pin** (6-digit; 5-try/
15-min lock; 15-min single-use token + session) → **reset_password** (policy;
update `crm_member_accounts`; upsert `crm_users.password_hash`; mark token used;
`session_regenerate_id`) → sign in. **No email**; secrets stripped; `cancel_recovery`.

### 5) CRM data load & save round-trip (`js/backend-sync.js`)
1. On page load, `initialize()` fetches `GET api/bootstrap.php` (`cache:no-store`).
2. Writes every **collection** + **setting** into `localStorage`, snapshots each
   collection for diffing, sets `ready`, dispatches **`crm:ready`**; modules use
   `window.crmReady(...)`. On `file://` or backend error it **keeps local data**
   and still fires `crm:ready`.
3. All writes go through **`window.crmSetItem(key, value)`**: write `localStorage`
   first; if `key` is a **synced collection** and `ready`, **diff** old vs new by
   record id → `POST api/records.php` **`create`/`update`** changed records,
   **`delete`** removed ids; failures show a **red toast** (`#crmBackendWarning`)
   and log; **non-collection** keys stay local.
4. `window.crmBackend.saveRecord(key,record,id)` / `.deleteRecord(key,id)` /
   `.request(...)` expose explicit CRUD. **No wholesale collection replace/delete**;
   backend **never wipes** tables. `api/save.php` exists but is **not** called by
   current JS.

### 6) Membership tier change
Edit Membership → pick other tier → **auto expiration** (today + N mo) → save →
write `tier`/`exp`/`updatedExpirationDate` → recompute status → **activity**.

### 7) Renewal
Member request (`kind=renewal`, High) **or** staff **Renew** → +1 term from
max(today, current exp) → `exp`/`updatedExpirationDate` → **activity**; rules in §9.

### 8) Freeze / Unfreeze
§9. Freeze modal/bulk; unfreeze manual or **auto on `freezeEndDate`**; **activity**.

### 9) Member archive / restore / permanent delete
archive (`archived`,`archivedAt`) → excluded from active; restore; **admin**
permanent delete; history retained; **activity**. Archived member **cannot
log in** or renew; archived sessions/ratings remain readable.

### 10) Support ticket lifecycle
Create (walk-in **Staff** or portal **Customer**; initial customer comment;
status **Open**; priority staff-set/default) → view → **staff comment** →
**member reply** → **priority triage** → **status** Open→In Progress→Resolved →
**archive** (resolved; admin) → **restore** / **permanent delete** (admin) →
**activity**. `comments[]`; `reply` legacy synced; **renewal** kind.

### 11) Coach assignment
Select coach + active client → create assignment (`assignedAt`) → reassign /
unassign → bulk. Only **Active** coaches.

### 12) Training session scheduling
Choose coach + client + **specialization type** + **date (current month, not
past)** + **time** + status + notes → validate (**60-min**, **working day/hours
6–20**, **not booked**, **no coach overlap**, **not On Leave**, type allowed) →
create/edit → status updates → **archive finished** → **bulk** → analytics →
**activity**. `sessionConflictMessage`, `overlapsClock`, `coachSlotAvailable`.

### 13) Coach rating
Member picks **1–5 + comment** → **one per member**; update in place keeps count;
adjust `ratingSum`/`ratingCount`; cap `COACH_FEEDBACK_LIMIT=20`; **activity**;
staff read-only.

### 14) Member progress (portal)
Per-member `crmMemberProgress` record (id=username): set **goal**; log **weight**;
save **measurements**; add **workout** exercises; upload **progress photos**;
list/calendar views; charts; lightbox; **synced** to `crm_member_progress`.

### 15) Marketing campaign
Add/edit → title + post link (**auto platform**) + platform + status + thumbnail
→ embed preview → **activity** on create. No scheduling automation.

### 16) Activity log
`logActivity(...)` appends `crmActivities` (newest; cap **80**); types; deep link;
dismiss/clear; **membership expiry** entries; DB-synced. **Activity logging is
best-effort and never blocks** the CRM action.

### 17) Announcement
Admin edits text/type/visibility → `crmAdminAnnouncement` → banner re-render +
cross-tab; **activity**.

### 18) Theme
Toggle light/dark → `crmTheme` (`light`/`dark`); applied pre-paint.

---

## 11. Backend Architecture

- **`db.php`** — `mysqli_report(...STRICT)`; `new mysqli(host,user,pass,db)`;
  `set_charset('utf8mb4')`; on failure `http_response_code(500)`, JSON for
  `/api/*`, else `die()`.
- **`api/_config.php`** — `require db.php`; JSON headers; **`COLLECTION_TABLES`**
  map (12 keys → tables); `RECOVERY_PIN_EXPIRES_AT`; `respond()`; `request_data()`
  (raw `php://input` JSON); `valid_email_fields()` (recursive; skips
  `''`/`null`/`—`/`-`/`N/A`; `FILTER_VALIDATE_EMAIL`); `valid_password_fields()`
  (password policy); `strip_recovery_fields()`; `strip_secret_fields()`;
  `collection_table()`.
- **`api/bootstrap.php`** — reads every collection; `strip_secret_fields`;
  ensures `id`; merges `crm_settings`; `{success,data}`.
- **`api/records.php`** — single-record CRUD; `list` (newest first);
  `create`/`update`; **required fields** per collection; **`crmPipelineLeads`
  needs phone OR email**; email + password validation; `crmCustomers`
  **`password_hash` upsert into `crm_users`** + **email-uniqueness** `409`;
  `strip_secret_fields`; `record.id=id`; `delete`; `404`/`422`; **unknown
  collection `404`**; id `bin2hex(random_bytes(12))` if absent on create.
- **`api/save.php`** — `{key,value}`; if collection: **list**, `<10000`, **upsert
  all** in transaction (`INSERT … ON DUPLICATE KEY UPDATE data_json=VALUES(...)`),
  **never deletes**; else **`crm_settings`** upsert; (not used by current JS).
- **`api/register.php`** — member registration (§10.1); POST only.
- **`api/auth.php`** — member login (§6); POST only.
- **`api/recovery.php`** — Recovery PIN + reset (§6); POST only; hardened session.
- **`migrate-passwords.php`** — CLI-only password migration + stripping.
- **`migration_recovery_pin.sql`** / **`database.sql`** — schema/migration.

**Prepared statements everywhere**; **transactions** for multi-row writes and
recovery; **JSON** in/out `JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES`;
**UTF-8**; **no raw SQL from user input**; **rate-limit** only via PIN lock;
**no CSRF** (see §16).

---

## 12. API Reference

All APIs are **`POST` JSON** unless noted; responses `{success:bool,...}`; errors
`{success:false,message}`. Content-Type `application/json; charset=utf-8`;
`Cache-Control:no-store`; `X-Content-Type-Options:nosniff`. Relative to app root:
`api/...`. `db.php` is `require`d, not an endpoint.

### `GET api/bootstrap.php`
Returns `{success:true,data:{ <12 collections as arrays>, <crm_settings k/v> }}`.
Secrets stripped; `id` backfilled.

### `POST api/records.php`
Body `{action,key,id?,record?}`. `key` must be a known collection (`404`).
- **`list`** → `{success,data:[...]}` newest first.
- **`create`** → `{success,id,record}`; id from `id`/`record.id`/random.
- **`update`** → `{success,id,record}`; `id` required; unchanged = success.
- **`delete`** → `{success,message}`; `id` required; `404` if missing.
- **Required (non-empty) fields:**
  `crmCustomers`→`name`,`email`; `crmDirectory`→`name`; `crmPipelineLeads`→`name`;
  `crmCoaches`→`name`,`email`; `crmStaffDirectory`→`name`. `422`.
- **`crmPipelineLeads`:** `phone` OR `email`. `422`.
- **Email** validated everywhere (recursive). **Password** policy for
  `crmCustomers`. `crmCustomers` + `password` → **`password_hash` → `crm_users`**
  (username=`username`|`keyFob`|id; upsert; **email unique** `409`).
- **Secrets stripped** (`password`, `pin`, `token`, …). `400` unsupported action.
- *CURL-style example:*
  `POST api/records.php {"action":"create","key":"crmPipelineLeads","record":{"name":"Sample Lead","email":"sample@example.com","status":"New"}}`

### `POST api/save.php`
Body `{key,value}`. Collection key + **list** (`<10000`) → **transactional upsert**
(never deletes); **never** replaces wholesale; or setting key + scalar →
`crm_settings`. `422`/`413`. Returns `{success,message}`.

### `POST api/register.php`
Fields: `firstName`,`middleName`,`lastName`,`suffix`,`gender`,`genderIdentity`,
`birthday`,`email`,`phone`,`address`,`tier`,`exp`,`keyFob`,`password`,`pin`,
`pinConfirm`,`agreeTerms`. Validation §15. **`422`** invalid; **`409`** duplicate
keyFob/email/username; **`500`** (e.g. migration missing); **`405`** non-POST.
**Transaction.** Returns `{success,keyFob,recordId}` (`recordId="reg-<hex>"`).
`keyFob` **8 digits**; phone normalized (+63/0 stripped, ≤10); stored `0…`;
`phone` optional if empty; `name` composed; `joined`=today; `exp` if valid.

### `POST api/auth.php`
`{action:"login",username,password}`. `405` non-POST; `400` bad action; `401`
invalid/role≠member; `403` archived. Success `{success,username,role:"member"}` +
PHP session.

### `POST api/recovery.php`
`{action,...}`; `405` non-POST; `400` unknown action. Actions & fields & codes in
§6 (`identify`,`set_pin`,`verify_pin`,`reset_password`,`cancel_recovery`).
`429` locked; `422` policy/PIN; `403` verification; `404` member/PIN/token;
`401` recovery-auth; `500`. PHP session used.

---

## 13. Frontend Architecture & Data Sync

### Hybrid persistence
- **`localStorage`** holds a full mirror + UI keys; rendering reads `localStorage`.
- **`sessionStorage`** holds login only.
- **`window.crmSetItem(key,value)`** = `localStorage.setItem` + **synced** backend
  for **12 collection keys** (create/update/delete diff; `records.php`).
- **`window.crmBackend`** `{api,ready,request,saveRecord,deleteRecord}`.
- **`window.crmReady(cb)`** + **`crm:ready`** event; modules defer until loaded.
- **Backend down** → `crm:ready` still fires; **local data preserved**; **save
  failure toast**. **`file://`** → local only (warns).
- **Cross-tab** `storage` event re-renders dashboard/charts/announcement.

### Synced collection keys (12)
`crmCustomers`, `crmDirectory`, `crmMemberProgress`, `crmPipelineLeads`,
`crmStaffTickets`, `crmInquiries`, `crmCoaches`, `crmCoachAssignments`,
`crmCoachSessions`, `crmStaffDirectory`, `crmCampaigns`, `crmActivities`.

### `localStorage` keys (non-DB mirror + UI)
Synced keys above **plus** e.g.: `crmTheme`, `crmAdminAnnouncement`,
`crmActivitiesClearedAt`, `crmDismissedActivities`, `crmStaffName`, `crmPurgedDemoSeed1`,
`crmExpiringCount`, `crmOpenTicketsCount`, `crmActiveMembersCount`, `crmStaffName`,
`crmCustomers`… . **`sessionStorage`:** `crmCurrentUser`, `crmRole`.
**DB `crm_settings`:** any key (read on bootstrap; writable via `api/save.php`);
**current JS writes most settings to `localStorage` only.**

### Member (registered) record — `crmCustomers` / `crm_member_accounts`
`id`, `username`, `keyFob`, `name`, `firstName`, `middleName`, `lastName`,
`suffix`, `gender`, `genderIdentity`, `birthday`, `email`, `phone`, `address`,
`tier`, `joined`, `exp`, `status` (`Active`|`Frozen`|…), `freezeStartDate`,
`freezeEndDate`, `freezeMonths`, `originalExpirationDate`, `updatedExpirationDate`,
`archived`, `archivedAt`, `avatar` (data URL). **No `password`** persisted (hashed
in `crm_users`; stripped). Projected id `reg-<username>`.

### Other record shapes (summary)
- **Front-desk member `crmDirectory`/`crm_members`:** `id`,`name`,name parts,
  `suffix`,`gender`,`genderIdentity`,`birthday`,`email`,`phone`,`contact`,
  `address`,`keyFob?`,`tier`,`joined`,`exp`,`status`,freeze fields,`archived`.
- **Progress `crmMemberProgress`/`crm_member_progress`:** `id=username`,
  `goal{type,customType,targetWeight,targetDate,notes,updatedAt}`,
  `weights[]{id,date,weight,at}`,
  `measurements[]{id,date,at,chest,waist,hips,shoulders,armLeft,armRight,
  thighLeft,thighRight,calfLeft,calfRight,neck}` (cm; optional),
  `workouts[]{id,day,exercise,sets,repsMin,repsMax,at}`,
  `photos[]{id,date,dataUrl,at}`.
- **Lead `crmPipelineLeads`/`crm_leads`:** `id`,`name`,name parts,`phone`,`email`,
  `tier`,`staff`,`heat`,`stage`,`followUp`,`monthlyValue`,`notes`,`reason`,
  `archived`,`archivedAt`.
- **Ticket `crmStaffTickets`/`crm_staff_tickets` & `crmInquiries`/`crm_inquiries`:**
  `id`,`date`,`name`,name parts,`email`,`phone`,`contact`,`address`,`issue|message`,
  `priority`,`status`,`reply`,`avatar`,`comments[]{author,role,text,date,avatar}`,
  `source`,`kind`,`username`,`archived`,`archivedAt`.
- **Coach `crmCoaches`/`crm_coaches`:** `id`,`name`,name parts,`email`,`phone`,
  `specializations[]`,`status`,`days[]`,`shiftStart`,`shiftEnd`,`ratings[]`,
  `ratingSum`,`ratingCount`,`archived`,`archivedAt`.
- **Assignment `crmCoachAssignments`/`crm_coach_assignments`:** `id`,`coachId`,
  `clientId`,`clientName`,`assignedAt`,… .
- **Session `crmCoachSessions`/`crm_coach_sessions`:** `id`,`coachId`,`clientId`,
  `clientName`,`type`,`status`,`date`,`time`,`durationMinutes=60`,`notes`,
  `archived`,`archivedAt`.
- **Staff `crmStaffDirectory`/`crm_staff`:** `id`,`name`,name parts,`role`,
  `email`,`phone`,`status`,`createdAt`.
- **Campaign `crmCampaigns`/`crm_campaigns`:** `id`,`title`,`platform`,`status`,
  `postUrl`,`imageUrl`.
- **Activity `crmActivities`/`crm_activities`:** `id`,`type`,`title`,`meta`,
  `href`,`at`,… .

### JS modules
- **`backend-sync.js`** sync layer (above).
- **`data.js`** keys/constants (`PIPELINE_TIERS`, `PIPELINE_STAGES`, `PIPELINE_*`,
  `CAMPAIGN_*`, `COACH_*`, `ACTIVITY_*`, `RENEWAL_WINDOW_DAYS`,
  `RENEWAL_REQUEST_KIND`, `PRIORITY_NOT_DEFINED`, `DEFAULT_STAFF_DIRECTORY`),
  selectors, **seeds**, `logActivity` data; **`crmCustomers`+`crmDirectory`
  merge**; ticket migration (`reply`→`comments`); **demo-seed purge**.
- **`utils.js`** `escapeHtml`, `safeUrl`, date/name/phone helpers, `customerStatus`,
  `getMemberStatus`, `daysUntilExpiration`, `addMonthsSafe`, `computeExpirationDate`,
  `tierDurationMonths`, `normalizePipelineTier`, `pipelineTierPrice`, `serviceTierLabel`,
  **`generateKeyFob`**, `localISODate`, `formatClock`, `relativeTime`, name sanitize,
  **`findContactDuplicate`**, **password policy `validatePasswordComplexity`**,
  `initPasswordToggles`, `bindPasswordCriteria`, social URL parse/normalize
  (Instagram/Facebook/X/Twitter/TikTok/LinkedIn/Other).
- **`ui.js`** `statusClass`, `priorityClass`, `membershipBadge`, `sessionStatusBadge`,
  `coachStatusBadge`, `ratingStarsHtml`, `leadHeatBadge`, `campaign*`, avatars
  (`getCustomerAvatar`,`getAdminAvatar`, defaults), `commentsHTML`, **inline-SVG
  charts** (`renderDonutChart`,`renderRankedBars`,`renderTrendChart`,
  `renderMixBar`,`renderStageBars`), `shortenLabel`, etc.
- **`theme.js`** light/dark `crmTheme`.
- **`auth.js`** `logoutCustomer`, forgot-password/Recovery-PIN modal wiring.
- **`auth-background.js`** auth parallax.
- **`main.js`** page bootstrap (`window.crmReady`), **staff/customer login**,
  **registration**, dashboard counters, **Edit/Renew/Freeze/Archive members**,
  **pipeline lead** create/edit, **campaigns**, **walk-in ticket** + details +
  archive, **member portal** rendering, **renewal request**, **coach rating**,
  **inquiry** + **reply**, **avatar**, ticket filters, **user chip**, **archive
  page** (admin), activity deep-link.
- **`members.js`** directory render/filter/sort, mutate member, freeze/unfreeze,
  renew, tier change, archive/restore/delete, bulk, **CSV**, status.
- **`members-report.js`** membership **PDF**.
- **`leads.js`** kanban, lead edit/archive, **staff directory** + bulk + reassign,
  activity.
- **`coaches.js`** roster, seed, normalize, availability/schedule, sessions +
  conflict, assignments, ratings, portal renewal + coach, **performance**, archive,
  bulk, form.
- **`tickets.js`** queues render/filter, comments, update, archive/restore/delete,
  bulk, counts, portal toggle.
- **`progress.js`** member progress (§7.4).
- **`dashboard.js`** charts, **campaigns** + **social embeds**, **recent activity**
  + notification, **`logActivity`**, **announcement**.
- **`report.js`** dashboard **CSV/PDF**.
- **`archive.js`** archive bulk.
- **`portal.js`** portal hash routing.

---

## 14. Database Reference

Database **`gym_crm_db`**; `utf8mb4`/`utf8mb4_unicode_ci`; **InnoDB**; created by
**`database.sql`**; **`migration_recovery_pin.sql`** adds recovery tables. No
foreign keys (logical links in JSON). **`created_at`/`updated_at`** auto
timestamps where present.

### Entity tables (JSON document store)
Identical pattern; `record_id` `VARCHAR(191) UNIQUE NOT NULL`, `data_json`
`LONGTEXT NOT NULL`, `id` `BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`,
`created_at`, `updated_at ... ON UPDATE CURRENT_TIMESTAMP`.

| Table | Collection key | Holds |
|-------|----------------|-------|
| `crm_member_accounts` | `crmCustomers` | Registered **member accounts** (JSON; password **not** stored; `keyFob`/`username`) |
| `crm_members` | `crmDirectory` | **Front-desk** directory records |
| `crm_member_progress` | `crmMemberProgress` | Member **progress** (id=username) |
| `crm_leads` | `crmPipelineLeads` | **Sales pipeline** leads |
| `crm_staff_tickets` | `crmStaffTickets` | **Walk-in** support tickets (source Staff) |
| `crm_inquiries` | `crmInquiries` | **Portal** inquiries + **renewal** + member replies (source Portal) |
| `crm_coaches` | `crmCoaches` | **Coaches** |
| `crm_coach_assignments` | `crmCoachAssignments` | **Coach↔client** assignments |
| `crm_coach_sessions` | `crmCoachSessions` | **Training sessions** |
| `crm_staff` | `crmStaffDirectory` | **Sales-staff** directory |
| `crm_campaigns` | `crmCampaigns` | **Marketing** campaigns |
| `crm_activities` | `crmActivities` | **Activity / notification** log |

### `crm_settings`
`setting_key VARCHAR(191) PRIMARY KEY`, `setting_value LONGTEXT NOT NULL`,
`updated_at`. Arbitrary key/value; loaded by `bootstrap.php`; written by
`api/save.php`. **No seeds.**

### `crm_users`
`id BIGINT UNSIGNED AUTO_INCREMENT PK`, `username VARCHAR(100) UNIQUE NOT NULL`
(=Key Fob for members), `email VARCHAR(190) UNIQUE NOT NULL`,
`password_hash VARCHAR(255) NOT NULL`, `role ENUM('admin','staff','member') DEFAULT
'member'`, `created_at`. **Passwords only here, hashed.** (Currently only
`member` rows are created/used; staff admin is not DB-backed.)

### `crm_recovery_pins`
`id PK`, `member_ref VARCHAR(191) UNIQUE NOT NULL` (Key Fob/username),
`record_id VARCHAR(191) NOT NULL DEFAULT ''`, `pin_hash VARCHAR(255) NOT NULL`,
`failed_attempts SMALLINT UNSIGNED DEFAULT 0`, `locked_until DATETIME NULL`,
`expires_at DATETIME NOT NULL`, `created_at`, `updated_at`, index
`idx_recovery_pins_record(record_id)`. **PIN hashed.**

### `crm_password_resets`
`id PK`, `member_ref VARCHAR(191) NOT NULL`, `token_hash VARCHAR(64) UNIQUE
NOT NULL`, `expires_at DATETIME NOT NULL`, `used_at DATETIME NULL`, `created_at`,
index `idx_password_resets_member(member_ref)`. **15-min single-use; sha256 token.**

### Collection map (`COLLECTION_TABLES`, `api/_config.php`)
```
crmCustomers→crm_member_accounts   crmDirectory→crm_members
crmMemberProgress→crm_member_progress crmPipelineLeads→crm_leads
crmStaffTickets→crm_staff_tickets  crmInquiries→crm_inquiries
crmCoaches→crm_coaches             crmCoachAssignments→crm_coach_assignments
crmCoachSessions→crm_coach_sessions crmStaffDirectory→crm_staff
crmCampaigns→crm_campaigns         crmActivities→crm_activities
```
Only these keys are accepted; unknown keys rejected. **No `crm_misc_records`**
(the older readme mentioned it; it is not created) and no wholesale replace.

### `data_json` content
**Unversioned, optional-field JSON**; backward-compatible normalization in JS
(`normalizeCoach`, `normalizeRecord`, `namePartsFromRecord`, `splitFullName`,
legacy `reply`→`comments`, `password` stripped, `specialization`→`specializations`,
`"Inactive"` coach→`On Leave`, staff **aliases**). `record_id` = `record.id`;
`id` backfilled. Record shapes in [§13](#13-frontend-architecture--data-sync).
Archiving = `archived`+`archivedAt` inside JSON (no separate tables). Engine
InnoDB; `LONGTEXT`; utf8mb4. **Back up before changes.**

---

## 15. Validation Rules

**Server (PHP, `api/_config.php` + endpoints) and client (JS) parity.**

- **Email:** `FILTER_VALIDATE_EMAIL`; recursive `email` field check; skips
  `''`/`null`/`—`/`-`/`N/A`; `crm_users.email` **unique**; duplicate **email/key
  fob** `409`.
- **Password:** **8–128**; **≥1 uppercase**; **≥1 lowercase**; **≥1 digit**;
  **≥1 special** (`[^A-Za-z0-9]`); applies `crmCustomers`, `register`, `reset`.
  `password_hash(PASSWORD_DEFAULT)`.
- **Recovery PIN:** exactly **6 numeric digits**; confirm match; hashed; **5 tries
  → 15-min lock**; 15-min single-use reset token; permanent PIN `2099-12-31`.
- **Key Fob:** exactly **8 digits**; **unique**; = username.
- **Phone:** Philippine **+63**; **10-digit national**; strip non-digits; strip
  leading `63`/`0`; store 11-digit local `0XXXXXXXXXX`; `COACH_PHONE_DIGITS=11`;
  optional where allowed; **lead** needs phone OR email; **walk-in** needs email
  OR phone.
- **Name:** letters + spaces + **ñ/Ñ**; ≤50; first+last required; suffix list;
  gender identity letters/spaces/hyphens; `isValidPersonName`.
- **Birthday:** valid `Y-m-d`; **not future**; **≥18**; **≤100 years**.
- **Dates/terms:** `Y-m-d`; expiration auto; **freeze 1–6**; **follow-up** today…
  +10y; sessions **current month, not past**; `days` 0–6; shift **6–20**.
- **Membership:** valid **tier**; renew only **Expiring Soon/Expired**; not
  **archived**; tier change other tier; no payment.
- **Tickets:** required name + issue/message; status/priority enums; **staff name**
  for comments; renewal de-dup.
- **Pipeline:** stage enum; heat enum; active-staff-only; **duplicate contact
  blocked**; monthlyValue from tier.
- **Coach/session:** active coach; **specialization** match; **60-min**; **no
  overlap**; working **day/hours**; slot free; **email**; session types.
- **Campaigns:** title + valid post link (**http/https** only; `safeUrl`);
  platform; status; `javascript:` blocked; thumbnail optional.
- **Avatars/progress photos:** JPG/PNG/WebP (≤5 MB); data-URL image check; canvas
  resize; progress numeric ranges (weight 1–500, measurements cm, sets/reps, …).
- **URLs:** `safeUrl`, `escapeHtml`, only http/https embeds.
- **Records API:** required fields; list `<10000`; unknown collection `422/404`;
  **secret stripping**.
- **Images** `accept="image/jpeg,image/png,image/webp"`.

---

## 16. Security & Privacy Notes

**What the app does**
- **Passwords never stored in plaintext**; `password_hash`; `password_verify`;
  `migrate-passwords.php` strips legacy `password`; member JSON **secrets
  stripped** on read/write; recovery **PIN hashed**; reset **token hashed
  (sha256)** + single-use + 15-min; **5-attempt 15-min PIN lock**;
  `session_regenerate_id`; **`httponly`+`samesite=Lax`+secure** session cookie.
- **MySQLi prepared statements**; **no raw user SQL**; **transactions** + `FOR
  UPDATE`; **`mysqli_report(STRICT)`**; **UTF-8**; JSON output escaped;
  `X-Content-Type-Options:nosniff`; `Cache-Control:no-store`.
- **XSS:** `escapeHtml`, `safeUrl` (http/https only, blocks `javascript:`),
  `isAvatarImage`, `isPhotoData`; `Content-Type` JSON; rendered values escaped.
- **Minimal data exposure:** staff-only admin pages; admin checks; no secrets in
  bootstrap; `emailMasked` for recovery.
- **Membership integrity:** duplicate prevention; key-fob uniqueness; archived
  users blocked; tier/expiration rules; renewal confirmation; no payment stored.

**Caveats — NOT production-hardened (explicit in original readme)**
- **Hardcoded staff admin `admin`/`admin123`, client-side.** Anyone can read it;
  **no server session for staff**; no role checks server-side. `crm_users.role`
  supports `admin`/`staff` but the current UI doesn't authenticate staff against
  DB. **Do not expose publicly.**
- **`localStorage` mirror is not encrypted**; anyone with browser access can read
  CRM data. **Session is per-tab** (`sessionStorage`).
- **No CSRF protection** on JSON APIs; **no rate limiting** except PIN lock;
  **no HTTPS enforcement**; **no CORS policy**; **no server-side authorization**
  beyond member session for recovery; **no audit** beyond activity log; **no
  payment**; **no email/SMS** sending. `crm_settings` and collections are not
  access-restricted per user.
- **No production auth**; recommended hardening noted. **Always back up** DB.
- **`admin123` / seed data** must be changed for any non-demo use.

---

## 17. Reports, Exports & Analytics

**Analytics (inline SVG, no external lib):**
- **Dashboard:** Members by Status; by Tier; Tickets/month (6mo); by Priority;
  Pipeline by Stage; KPIs; campaign summary; coach summary.
- **Coach Tracker:** **Coach Performance** (workload, attendance, completion) +
  **Member Performance**; periods **week/month/last30/last90/custom**;
  attendance = Completed/(Completed+Missed); per coach & member.
- **Member Progress:** **weight trend** daily/monthly/yearly; measurement history;
  progress-photo gallery/calendar.

**Exports:**
- **Dashboard CSV** (`exportDashboardReportCsv`) + **Dashboard PDF**
  (`exportDashboardReportPdf`, **jsPDF**, captured SVG charts, logo/header/footer).
- **Membership PDF** (`exportMembershipReportPdf`, `js/members-report.js`).
- **Members CSV** (`exportMembersCsv`); **Members PDF**; **bulk export selected**
  CSV/PDF; **all `?q=`** search.
- CSV generated in-browser (proper quoting); PDF via **jsPDF 2.5.1 CDN**.
- No server-side report generation; nothing persisted server-side.

---

## 18. Configuration Reference

**`db.php`:** `$DB_HOST`,`$DB_USER`,`$DB_PASS`,`$DB_NAME`,`utf8mb4`.
**`api/_config.php`:** `COLLECTION_TABLES`, `RECOVERY_PIN_EXPIRES_AT`
(`2099-12-31 23:59:59`).
**`js/data.js` constants:** `PIPELINE_TIERS` (tiers/prices/months);
`PIPELINE_STAGES`; `PIPELINE_STAFF_*`,`PIPELINE_STAFF_ALIASES`,`DEFAULT_STAFF_
DIRECTORY`; `CAMPAIGN_*`; `COACH_SPECIALIZATIONS`,`COACH_STATUSES`,`COACH_*`,
`COACH_SLOT_START=6`,`COACH_SLOT_END=20`,`COACH_SESSION_MINUTES=60`,
`COACH_FEEDBACK_LIMIT=20`; `ACTIVITY_LOG_LIMIT=80`,`ACTIVITY_*`,`ACTIVITY_TYPES`;
`RENEWAL_WINDOW_DAYS=30`,`RENEWAL_REQUEST_KIND="renewal"`,`PRIORITY_NOT_DEFINED`;
`DIRECTORY_KEY`,`COACH_KEY`,`COACH_*_KEY`,`CAMPAIGN_KEY`,`PIPELINE_KEY`,`ACTIVITY_KEY`.
**`js/utils.js`:** `PERSON_NAME_MAX_LENGTH=50`,`PH_PHONE_DIGITS=10`, password rules.
**`js/theme.js`:** `crmTheme`. **`js/dashboard.js`:** `ANNOUNCEMENT_STORAGE_KEY`,
`DISMISSED_ACTIVITIES_KEY`, announcement `DEFAULT_ADMIN_ANNOUNCEMENT`. **PIN/lock
timings** in `api/recovery.php` (900s, 15 min, 5 attempts). **Avatar** `5MB`,
`512px`. **Campaign embed timeout** `8000ms`. **Tier prices** in PHP peso `₱`.
No environment variables; config is in `db.php` + JS constants.

---

## 19. Running & Using the App

1. Start XAMPP **Apache + MySQL**; import `database.sql`; import
   `migration_recovery_pin.sql`; set `db.php`; open
   `http://localhost/<project>/login.html`.
2. **Staff:** `admin` / `admin123` → **Staff / Admin** tab → `index.html`.
   Use **Dashboard**, **Customer Directory**, **Sales Pipeline**, **Coach
   Tracker**, **Support & Inquiries**, **Archive**; **Export**; **theme**;
   **announcement**; **notifications**.
3. **Member:** `register.html` → set **password** + **Recovery PIN** + **agree
   Terms** → note **8-digit key fob** → **Customer** tab login → `customer.html`
   sections; manage progress; submit inquiries; rate coach; request renewal;
   recover password via PIN.
4. Serve over HTTP; keep DB backed up; don't expose publicly (§16).

---

## 20. Known Limitations & Notes

- **Not production-ready** (hardcoded staff admin; no server staff auth; no CSRF;
  `localStorage` mirror; no encryption-at-rest; no HTTPS enforcement; no
  rate-limit except PIN lock). See §16.
- **Staff admin credentials `admin`/`admin123`** hardcoded; **no staff rows
  seeded**; `crm_users.role` supports more but only `member` used.
- **No payments**, **no automated email/SMS**, **no scheduling automation**; some
  pipeline **stage goals** are informational text; renewal/freeze **not** linked
  to billing. `api/save.php` available but **not** used by current JS.
- **No server-side route guards** for staff pages; admin checks are client-side.
- **No `composer`/`npm`/build**; **CDN** dependencies (fonts, jsPDF, social SDKs)
  need internet for full fidelity; app renders offline minus extras.
- **Fallback:** backend failure keeps `localStorage`; saves then can't persist;
  toast shown.
- **No seed SQL data**; only **demo purge**, **staff** + **coach** frontend seeds.
- **No `crm_misc_records`**; table set fixed; unknown keys rejected.
- **`README_BACKEND.md`** retained filename though it now documents full app.
- **Older notes** ("purely client-side login", `crm_misc_records`, older table
  names, `anytime_fitness_crm_backend` folder, `README_BACKEND` table list) are
  superseded by this document. `README_BACKEND.md.bak` (if present) is a backup.

---

## 21. Troubleshooting

- **"Database connection failed…"** → start **MySQL**; import `database.sql`;
  check `db.php` (`$DB_PASS`, `$DB_NAME`); `mysqli` enabled.
- **Registration "make sure the Recovery PIN migration has been imported"** →
  import `migration_recovery_pin.sql`.
- **Blank / not synced / `crm:ready`** → serve via **Apache**, not `file://`;
  check `api/bootstrap.php` returns JSON; check console; data falls back to
  `localStorage`.
- **Save not persisted / red toast** → DB error; **`crmBackendWarning`**; retry;
  check `api/records.php` response; `X-Content-Type-Options`.
- **`Password must be at least 8…`** → password policy §15. **Duplicate email/
  key fob** `409`. **Recovery PIN invalid/locked `429`** → 15-min wait. **Reset
  expired** → re-verify PIN.
- **Staff login fails** → exactly `admin`/`admin123`, **Staff / Admin** tab.
- **Member login fails** → correct **key fob**; not **archived**; correct
  password; member `crm_users` row exists (`role='member'`, hashed password);
  run `php migrate-passwords.php` if legacy.
- **PHP version** → require **8.1+** (`array_is_list`,`never`,`str_contains`).
- **Theme** → `crmTheme`. **Mobile** → toggle sidebar. **Campaigns embed** →
  public http(s) post links; 8s timeout; non-embed links out.
- **Coach session can't save** → current month, not past, working day/hours,
  slot free, no overlap, coach Active, type=specialization, client set.
- **`migrate-passwords.php`** → run from **CLI** (`php migrate-passwords.php`),
  not web; `403` over HTTP.

---

## 22. Glossary

- **CRM** — Customer Relationship Management. **Branch CRM Portal** — staff UI.
- **Key Fob Number** — unique 8-digit member id = **username**; 24/7 access.
- **Member / Customer** — registered gym member. **Front-desk record** — staff-
  created directory entry (`crmDirectory`). **Registered account** — member who
  registered (`crmCustomers`).
- **Staff / Admin** — front-desk user (`admin`). **Role** — admin/staff/member.
- **Membership tier** — 6/12/18-Month + ₱ pricing. **Expiration** — term end.
  **Renewal** — +1 term. **Renewal window** — 30 days. **Freeze** — pause 1–6 mo.
  **Archive** — retire, keep history. **Permanent delete** — irreversible.
- **Sales pipeline** — prospecting kanban. **Lead** — prospect. **Stage**.
  **Lead heat**. **Monthly value**. **Sales staff**. **Won/Lost**.
- **Coach** — trainer. **Specialization**. **Assignment**. **Training session**.
  **Availability**. **Rating**. **On Leave**.
- **Support ticket / inquiry** — member request. **Walk-in** (staff). **Portal**
  (customer). **Priority**. **Status**. **Comment thread**. **Renewal inquiry**.
- **Campaign** — marketing. **Recent Activity**. **Announcement**.
- **Member progress** — goal/weight/measurements/workout/photos.
- **Recovery PIN** — 6-digit password-reset PIN. **Reset token**.
- **Collection** — synced JSON list. **`record_id`**. **`data_json`**.
- **`crm_settings`**. **`crm_users`**. **`crm_recovery_pins`**. **`crm_password_resets`**.
- **`localStorage`**. **`sessionStorage`**. **`crmSetItem`**. **`crm:ready`**.
- **XAMPP / Apache / MySQLi / PHP**. **Prepared statement**. **Transaction**.
- **jsPDF**. **SVG chart**. **Dark/light theme**. **ñ/Ñ**. **+63 phone**. **₱ peso**.

---

## Appendix: Backend Quick Reference (original readme, corrected)

- **Requirements:** XAMPP Apache + MySQL + PHP + `mysqli`; **PHP 8.1+**;
  phpMyAdmin; modern browser.
- **Install:** extract to `C:\xampp\htdocs\`; start Apache + MySQL; phpMyAdmin →
  Import `database.sql` (+ `migration_recovery_pin.sql`); set `db.php`; optional
  `php migrate-passwords.php`; open `login.html` over `http://localhost/...`.
- **`db.php`** — MySQLi `utf8mb4`.
- **`api/_config.php`** — shared; `COLLECTION_TABLES`; validation; `respond`.
- **`api/bootstrap.php`** — load collections + settings.
- **`api/save.php`** — upsert (never deletes; not used by current JS).
- **`api/records.php`** — `list/create/update/delete`.
- **`api/register.php`** / **`api/auth.php`** / **`api/recovery.php`**.
- **`js/backend-sync.js`** — `crmSetItem`, `crmReady`, `crm:ready`, `crmBackend`.
- **Tables:** 12 entity + `crm_settings` + `crm_users` + `crm_recovery_pins` +
  `crm_password_resets`. **JSON `record_id`+`data_json`.**
- **Prepared statements**; **transactions**; **hashed** passwords/PINs/tokens.
- **Local academic/demo**; **not production auth**; **do not expose publicly**;
  **back up DB**. Frontend rendering & workflows preserved; backend failure
  leaves browser local data intact.
