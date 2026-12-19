# App-side verification checklist (database setup required)

- [ ] Lint all PHP files with XAMPP PHP 8.2+.
- [ ] Render home, login, and registration pages and check mobile layout.
- [ ] Register student/alumni/faculty accounts; verify pending restrictions and the admin verification flow.
- [ ] Test profile edits, privacy choices, CV upload/replacement/delete, permission denial, authorized download and audit log.
- [ ] Test posts/comments/likes/reports, connection reverse duplicates, block behavior, and owner controls.
- [ ] Test job save/apply/review, research apply/review, project capacity decisions, and event capacity/waitlist/cancellation under parallel requests.
- [ ] Test club representative revocation/handover and club inbox access after role changes.
- [ ] Test direct-message participant checks, block/suspension behavior, and notification privacy.
- [ ] Test alumni transition approval preserves existing user-linked records.
- [ ] Test suspended account access, opportunity pausing/restoration, CSRF failures, session expiry, and SQL injection payloads.

Database setup and integration testing were not run in this continuation.
