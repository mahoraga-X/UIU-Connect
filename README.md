# UIU Connect

A responsive, database-backed university community app built with PHP 8.2+, PostgreSQL (NeonDB), HTML, CSS and vanilla JavaScript. No framework or package manager is used.

## Run with XAMPP & PostgreSQL (NeonDB)

1. Place this project under the Apache document root (for example `D:\xampp\htdocs\University Network`).
2. Enable `extension=pdo_pgsql` and `extension=pgsql` in your XAMPP `php.ini`.
3. Copy `config/config.example.php` to `config/config.php` and set the PostgreSQL/NeonDB credentials (`driver => 'pgsql'`, `port => 5432`, `sslmode => 'require'`). The default private CV storage path is outside the web root; adjust it only to another protected directory.
4. Push `database/schema.postgresql.sql` to PostgreSQL/NeonDB (for example via `python database\push_postgres_schema.py` with `NEON_DATABASE_URL` set).
5. Start Apache, then open `http://localhost/University%20Network/`.
6. Create an initial administrator using the one-time CLI script below. Do not leave that script in the web root.

## Initial administrator

Run the CLI bootstrap after importing the schema:

```powershell
C:\xampp\php\php.exe database\create_default_admin.php
```

It creates `admin@gmail.com` with password `admin1234` only if that email does not already exist. Existing accounts are left unchanged. The bootstrap is CLI-only. Change the default password after first sign-in. Admin password changes allow 8 or more characters; student, alumni and faculty changes keep the 10-character minimum.
## Implemented application flows

- Personal account registration, login/logout, password hashing, session rotation/timeout, CSRF tokens, pending read-only accounts, verification requests, admin verification/suspension/restore and audit records.
- Profile basics, student profile visibility, private CV upload/replacement/deletion and permission-checked download logging, plus graduation transition requests and admin approval.
- Feed posts, comments, likes, reports and owner archiving; people discovery, canonical connection requests/decisions/disconnects, blocks and unblocks.
- Job listing/search/posting, save/apply, owner review and closure; research offers/applications and owner review; project creation/join requests and capacity-checked acceptance.
- Club proposals, membership, officer assignment/revocation and primary handover; club inquiry inbox access for active representatives.
- Event creation, UTC date validation, capacity-locked registration/waitlist, cancellations and attendee notices.
- Direct conversations, participant checks, club inbox replies, message throttling, notifications, official notices and admin report moderation.
- Responsive navigation and layouts, accessible focus states, escaped output, prepared statements and UTC timestamps.

## Local checks and limits

Run `C:\xampp\php\php.exe -l` on the PHP files, then follow `tests/TEST_CHECKLIST.md` after configuring MySQL. In this build session all PHP files passed lint and the home and registration views rendered from CLI. The MySQL service was not reachable, so no schema import or authenticated database integration checks were done.

The schema now includes the application tables and additional fields for portfolio profiles, notices, application attachments, moderation reviews, and project mentor invitations. For a fresh database, import `database/schema.sql`. For a database created from the previous schema in this project, back it up and run `database/migrations/001_upgrade_legacy_schema.sql` once instead; do not run that migration after importing the new schema. Neither file was imported or executed in this session. Some advanced workflows remain outside this code pass: event rescheduling and organizer attendee roster, email recovery, image/attachment upload handling, complete application withdrawal/reapply rules, full notification trigger coverage, and comprehensive automated authorization/concurrency testing. The source specification ends mid-sentence, so its unseen remainder could not be implemented.

External email is not configured. Job applications in this build are internal records; external applications are not falsely reported as submitted.



