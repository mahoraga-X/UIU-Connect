# UIU Connect

**UIU Connect** is a full-stack university community, networking, developer portfolio, and career platform built for United International University students, alumni, faculty, campus clubs, and administrators. Built with **PHP 8.2+**, **PostgreSQL (NeonDB)**, and vanilla **HTML/CSS/JavaScript** without external frameworks or runtime package managers.

---

## Key Features

- **Role-Based Community & Verification**
  - Supports `student`, `alumni`, `faculty`, `club`, and `admin` accounts with institutional verification workflows, pending-account read-only guards, role-scoped permissions, and admin moderation/audit logs.
- **Developer Portfolio & Harvard CV Studio**
  - Portfolio workspace with **Activity**, **About** (bio, timeline-ordered education, work experience, skills, achievements), **Projects & Research**, and **CV** controls.
  - One-click **Harvard-style PDF CV generator** (`includes/harvard-cv.php`, `includes/cv-download.php`) integrated directly with job, research, and project applications.
- **Networking & Privacy Controls**
  - Real-time connection requests and acceptances (`api/connections.php`), dedicated privacy-gated **Connections** directory (`Connections of connection`, `Connected people`, `Only me`), profile **Connected** action menu (`Disconnect`, `Block`, `Report` with preset moderation reasons), and custom confirmation dialogs.
- **LinkedIn-Style Community Feed & Collaboration Hub**
  - Community posts with image uploads, reactions, comments, replies, `@mentions`, and reporting.
  - Unified **Collaboration Hub** for research opportunities and student/alumni/faculty project proposals with a multi-select filter menubar (`Research`, `Project`, `Alumni`, `Faculty`, `Student`).
  - Campus **Jobs**, **Clubs** (with representative handover and inquiry inbox), **Events** (with capacity/waitlists), and **Notices**.
- **Real-Time Messaging & Notifications**
  - WhatsApp-style responsive messaging workspace (`api/messages.php`) with live message polling, read indicators, club inquiry threads, and instant search across accepted connections even before a first message.
  - Facebook-style floating notification panel (`api/notifications.php`) with **All / Unread** tabs, grouped timestamps (`New`, `Today`, `Earlier`), granular preference toggles, mark-all-as-read, and direct destination navigation.
- **Account Menu & Adaptive Theming**
  - Top-right account dropdown with **View profile**, **Settings and privacy**, **Help and Support**, **Report a problem**, **Display and accessibility** (`System`, `Light mode`, `Dark mode`, plus **Reduce motion**), and **Log out**.
  - Charcoal dark theme (`#C4F522` lime accent) and bright campus light theme (`#F7931E` orange accent with `#141628` deep navy sidebars).

---

## Technology Stack

- **Backend:** PHP 8.2+ (`PDO` with `pdo_pgsql` / `pgsql`)
- **Database:** PostgreSQL hosted on **NeonDB** (`sslmode=require`)
- **Frontend:** Semantic HTML5, modular CSS (`assets/css/app.css`), vanilla ES6+ JavaScript (`assets/js/app.js`)

---

## Project Structure

```text
University Network/
|-- api/
|   |-- index.php                 # Vercel serverless front controller adapter
|   |-- connections.php           # Live connection polling & state mutations
|   |-- messages.php              # Real-time chat polling & AJAX message delivery
|   `-- notifications.php         # Notification feed, unread counts & preferences API
|-- assets/
|   |-- css/app.css               # Responsive dark/light/system UI styles
|   |-- img/uiu-connect-logo.svg  # Application brand vector icon
|   `-- js/app.js                 # Navigation skeleton, live sync, modals & UI interactions
|-- config/
|   |-- config.example.php        # Template database and app configuration
|   `-- config.php                # Local environment config (excluded via .gitignore)
|-- database/
|   |-- schema.postgresql.sql     # Primary PostgreSQL / NeonDB schema
|   |-- schema.sql                # Base relational schema reference
|   |-- migrations/               # Incremental schema upgrades
|   |-- create_default_admin.php  # CLI script to bootstrap an initial admin account
|   `-- push_postgres_schema.py   # Helper script to push schema to NeonDB
|-- includes/
|   |-- actions.php               # CSRF-protected POST form handlers
|   |-- admin-view.php            # Admin moderation and oversight console
|   |-- bootstrap.php             # Session, PDO connection, CSRF, flash & notification helpers
|   |-- connection-service.php    # Shared connection, block, privacy & report queries
|   |-- cv-download.php           # Permission-checked PDF CV streaming
|   |-- feature-views.php         # Feed, network, connections, profiles, settings, help & CV views
|   |-- feature-views-more.php    # Jobs, collaboration, research, projects, clubs, events & messages
|   |-- generic-view.php          # Shared view helpers
|   |-- harvard-cv.php            # Portfolio loader & Harvard CV PDF builder
|   `-- views.php                 # Top-level page router and auth screens
|-- tests/
|   `-- TEST_CHECKLIST.md         # Manual and functional verification checklist
|-- uploads/                      # Protected file upload directory
|-- index.php                     # Application front controller and layout shell
|-- vercel.json                   # Vercel runtime (vercel-php@0.7.4) and routing rules
`-- .vercelignore                 # Excludes local private config from Vercel uploads
```

---

## Branching Model

- `main`: Integrated, runnable full-stack codebase.
- `frontend`: UI/UX views, responsive dark/light stylesheets, client scripts, and layout shell.
- `backend`: API endpoints, authentication, connection/privacy services, and Harvard CV generation.
- `db`: PostgreSQL/NeonDB schemas, migrations, and database provisioning scripts.
- `docs`: Documentation and repository guides.

---

## Local Setup & Running

### 1. Configure PostgreSQL (NeonDB)
1. Copy `config/config.example.php` to `config/config.php`.
2. Enter your NeonDB PostgreSQL credentials (`driver => 'pgsql'`, `port => 5432`, `sslmode => 'require'`, `channel_binding => 'require'`).
3. Apply `database/schema.postgresql.sql` via the **Neon SQL Editor**, `psql`, or:
   ```powershell
   python database\push_postgres_schema.py
   ```
4. Optionally bootstrap a default administrator from CLI:
   ```powershell
   D:\xampp\php\php.exe -d extension=pdo_pgsql -d extension=pgsql database\create_default_admin.php
   ```

### 2. Run with PHP Built-In Server (PowerShell)
```powershell
cd "d:\xampp\htdocs\University Network"
D:\xampp\php\php.exe -d extension=pdo_pgsql -d extension=pgsql -S 127.0.0.1:8080 -t .
```
Open `http://127.0.0.1:8080/` in your browser.

### 3. Run with XAMPP Apache
1. In `D:\xampp\php\php.ini`, uncomment:
   ```ini
   extension=pdo_pgsql
   extension=pgsql
   ```
2. Start **Apache** in the XAMPP Control Panel and visit `http://localhost/University%20Network/`.

### 4. Deploy to Vercel
This repository includes `vercel.json`, `api/index.php`, `.vercelignore`, environment-variable configuration in `config/config.example.php`, and NeonDB-backed PHP sessions (`php_sessions`) for stateless serverless execution.

1. Import the repository into **Vercel** (select the `main` branch) or run `vercel --prod`.
2. Under **Project Settings -> Environment Variables**, add your NeonDB PostgreSQL connection string as:
   - `NEON_DATABASE_URL` or `DATABASE_URL` (e.g., `postgresql://...?sslmode=require&channel_binding=require`)
   - Alternatively, set individual variables: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_SSLMODE=require`.
3. Deploy. Static assets under `/assets/*` are served by Vercel CDN, `/api/*.php` endpoints map to their respective handlers, and all web routes resolve through `api/index.php` on PHP 8.3 (`vercel-php@0.7.4`).

---

## Security & Privacy Architecture

- **Credential Isolation:** `/config/config.php` is excluded from Git tracking via `.gitignore`.
- **SQL Injection Protection:** All database queries use parameterized `PDO` prepared statements.
- **Session & CSRF Hardening:** State-changing forms and JSON endpoints validate `$_SESSION['csrf_token']` using `hash_equals`, with `HttpOnly`, `SameSite=Lax` session cookies.
- **Privacy Enforcement:** Connection lists, student portfolios, and generated CVs enforce per-user visibility and block checks server-side.
- **XSS Mitigation & Timestamps:** User-supplied output is escaped with `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`, and timestamps are standardized in UTC.
