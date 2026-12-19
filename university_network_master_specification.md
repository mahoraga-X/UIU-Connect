# MASTER BUILD SPECIFICATION
## University Network: Alumni, Students, Faculty, Clubs & Opportunity Platform

> **Execution directive:** Build the actual application in the current workspace. This specification is the source of truth. Do not respond with a plan only. Inspect existing files, preserve useful work, implement, run and fix tests, and keep a concise progress checklist. Optimize implementation and context usage: make small, coherent changes, reuse shared components, avoid redundant explanations, and do not repeatedly print large files or restate this specification.

---

## 0. Product story and purpose

Build a university-centered digital ecosystem that brings five stakeholder groups together: **students, alumni, faculty, university clubs, and platform administrators**. It is a verified community and opportunity network—not simply a social feed.

The platform should help:
- Students present themselves as people and emerging professionals, find teammates, discover jobs and research, contact faculty and alumni, participate in campus activities, and transition smoothly into alumni accounts upon graduation.
- Alumni maintain a connection with their university, share experience, mentor and network, post vacancies and propose projects or research opportunities.
- Faculty present academic portfolios, share research, recruit research students, communicate with students, mentor student projects, and publish hiring or opportunity notices.
- Clubs showcase their identity, activities and achievements, publish events, recruit members and handle registrations—managed securely by authorized student/faculty representatives.
- Admins maintain trust and quality, verify accounts, manage reported content, oversee role transitions, and publish official university information.

**Product principle:** Make relevant people and opportunities discoverable, make trust and safety visible, and make each action clear. Prioritize usable, coherent functionality over decorative complexity.

**Phased Delivery Strategy (MVP-First Guardrail):** Because this platform spans five roles and four distinct opportunity hubs in vanilla PHP/MySQL, build and verify **Phase 1 Core** (Database, Auth/Verification, Profiles/CV Privacy, Connections/Blocks, Feed, and Jobs) completely before building **Phase 2 Expansion** (Research Hub, Project Collaboration + Mentors, Direct/Club Messaging, Clubs/Events, Notifications, and Admin Moderation). Never leave half-wired modules.

## 1. Strict stack and development environment

Use only:
- HTML5
- CSS3
- Vanilla JavaScript
- PHP (backend)
- MySQL
- XAMPP (local environment)

Use PDO with prepared statements. Use PHP sessions. Fetch/AJAX may be implemented with native `fetch()`. Do not use React, Vue, Angular, Node.js, Express, Laravel, Bootstrap, Tailwind, ORM, or other frameworks. Avoid dependencies unless genuinely necessary and compatible with the restriction.

The project must run locally under XAMPP (Apache/PHP/MySQL). Provide configuration and installation documentation. Use a consistent PHP version-compatible coding style; check the actual XAMPP PHP version when possible.

**Time & Timezone Standard:** Force `date_default_timezone_set('UTC')` in PHP bootstrap and `SET time_zone = '+00:00'` on the PDO connection. Store all database timestamps in UTC (`DATETIME` / `TIMESTAMP`) and render localized/consistent formats in the UI so XAMPP's default `php.ini` timezone never causes premature deadline expirations.

## 2. Personas, roles and access boundaries

### 2.1 Student
Student portfolio and social identity:
- Profile photo and cover image
- Name, university identifier (not publicly exposed by default), department, program, academic year/semester, expected graduation year
- About/bio, interests, career goals
- Technical and soft skills
- Projects, portfolio links, GitHub, LinkedIn, personal site
- Achievements, certificates, experience, education
- Research interests, research availability and experience
- Resume/CV, visibility and download permission controls

Actions:
- Discover and view permitted student, alumni, faculty and club profiles
- Send, accept, reject and withdraw connection requests; disconnect
- Create general posts and collaboration requests (including optional faculty/alumni advisor attachment)
- Comment, like/unlike, report content
- Search/filter jobs and research opportunities; save items; apply when supported; track own applications
- Apply to student collaboration projects
- Message users and club inboxes according to policy
- Discover/register for events
- Receive and manage notifications
- Control profile and resume privacy
- Submit a **Student-to-Alumni Graduation Transition** request upon completing their degree

### 2.2 Alumni
Professional portfolio:
- Photo, cover, name, graduation batch/year, department
- Current role, company/organization, industry and location
- Biography, experience, education, skills, achievements and portfolio links
- LinkedIn, personal website and optional GitHub
- Verification badge/status

Actions:
- Discover and connect with students, alumni and faculty
- Message authorized users
- General posts
- Job and hiring posts
- Research/project opportunity posts
- Accept mentorship/advisor invitations on student collaboration projects
- View student profiles and download student CVs **only when that student's settings and access rules permit**
- Manage own posts and opportunities
- Receive notifications

### 2.3 Faculty
Academic portfolio:
- Photo, cover, name, designation, department
- Biography, qualifications, education, academic/professional experience
- Research interests, publications, projects and achievements
- Consultation hours/office schedule, timezone if relevant, and contact preferences
- Research availability status: accepting, limited, not accepting
- Links and portfolio

Actions:
- Publish general, job/hiring and research posts
- Manage own research offers and applications
- Discover students using relevant interests/skills
- Accept/reject/mark applications reviewed and communicate with applicants
- Accept mentorship/advisor invitations on student collaboration projects
- Message authorized users
- Manage consultation schedule and availability
- Receive notifications

### 2.4 Club (organization entity, not a standalone login)
Each club is a distinct organization profile managed by authenticated personal accounts (students or faculty) assigned via `club_representatives`—never via shared club passwords. Include:
- Name, logo, cover, category, description, mission
- University affiliation, verification status
- Contact/social links
- Activities, achievements, history
- Authorized club officers/representatives with role levels (`primary_admin`, `officer`) and ownership handover capability

Actions (executed by authorized representatives with `acted_by_user_id` audit logging):
- Publish club news and announcements
- Create and manage events, seminars and workshops
- Publish membership/recruitment and joining-form information
- Handle event registrations
- Respond to messages sent to the club's shared inbox
- Manage club profile and own content

### 2.5 Admin
Administrative console:
- Dashboard metrics
- User and organization management
- Verification review (initial registration + Student-to-Alumni transition requests)
- Reports/moderation queue
- Post, job, research, collaboration, club and event management
- University notices, news, alerts and official event management
- Categories/settings where useful
- Account activation/suspension (with cascading pause on active opportunities) and audit trail of important admin actions

Admin access is never granted based on client-side UI alone. Seed or document the initial admin setup safely; do not hardcode a public production password.

## 3. Product structure and navigation

Responsive, role-aware navigation:
- Home/feed
- Network (people and clubs)
- Jobs
- Research
- Projects/collaboration
- Events
- Clubs
- Messages (supporting personal threads and Club Representative inbox switch when applicable)
- Notifications
- Profile (and Club Management switcher for authorized officers)
- Admin dashboard (admins only)

Use a responsive desktop sidebar/top navigation and mobile navigation appropriate to screen size. Avoid excessive navigation duplication. Provide clear active states, breadcrumbs when helpful and search access.

## 4. Detailed modules and rules

### 4.1 Authentication, onboarding, verification and role transitions
- Registration, login, logout, password change and recovery flow if feasible without external mail (provide a clearly documented local/demo-safe method rather than pretending email works).
- **Email & Identifier Separation:** Allow any valid primary `email` for login (essential so alumni without active `.edu` addresses can register), while storing `university_id` and/or institutional email as verification fields in `user_verifications`.
- Role selection during registration only for permitted roles (`student`, `alumni`, `faculty`). Club accounts are created via a Club Registration/Proposal form submitted by a verified user and approved by an Admin. Admin accounts are created via controlled setup.
- Passwords via `password_hash` / `password_verify`.
- PHP sessions, secure session ID regeneration on login, logout session destruction, session timeout policy and secure cookie flags when available.
- **User States & "Read-Only While Pending" Tier:** States: `pending_verification`, `active`, `rejected`, `suspended`.
  - `pending_verification` users may edit their own profile, submit verification proof, read official university notices, and browse public events, **but cannot** post content, send connection requests, send messages, or apply to opportunities until activated.
  - `suspended` users are blocked from logging in; their active jobs, research offers, and open collaboration posts are automatically marked `paused` while suspended.
- **Student-to-Alumni Role Transition:** Active students can submit an alumni transition request (providing graduation year and proof). Upon Admin approval, `users.role` updates to `alumni`, an `alumni_profiles` record is created/populated, and all existing connections, posts, messages, and history remain intact.
- Prevent users from changing their role or verification status via request tampering.
- Duplicate identifier/email handling and clear validation errors.
- Avoid exposing university IDs or verification documents publicly.

### 4.2 Profiles and portfolio
- Separate role-specific profile tables (`student_profiles`, `alumni_profiles`, `faculty_profiles`) plus `club_profiles`, linked to shared `users` identity.
- Profile completion indicators.
- Edit, view, privacy controls and validation.
- Skills, interests, projects, education, experience and achievements managed without duplicating core identity.
- Optional fields should be optional and empty sections should not look broken.
- Profile links must be validated (`http://` or `https://` only) and rendered safely.
- No sensitive information publicly exposed by default.
- Profile visibility options: `signed_in_users`, `connections_only`, or `limited`; explain restrictions clearly in UI.

### 4.3 Feed and posts
Dedicated general feed for ordinary content. Post types/categories include general posts, achievements, experiences, club news (authored on behalf of a club with `acted_by_user_id`), university announcements (official/admin-controlled), and other suitable content. **Jobs, research offers and collaboration requests should have their own dedicated discovery pages**, with feed previews only if clearly labelled.

Post fields: author (`user_id` and optional `club_id`), content, category/type, optional media, timestamps, edit/delete status, visibility, moderation state.
Actions: create, edit/delete own posts, like/unlike, comment, report, paginate/load more, filter feed.
- Prevent duplicate likes.
- Comment validation and pagination; author/admin moderation.
- Report reasons and status.
- Moderation can hide content without losing audit history.
- Empty, loading, error and success states.
- Enforce authorization and ownership server-side.
- Escape all user output; never render raw HTML.

### 4.4 Connections and network discovery
Connection states: `pending`, `accepted`, `rejected`, `cancelled` (withdrawn), plus `blocks` table. Maintain a single canonical connection relationship (e.g., enforcing `user_low_id < user_high_id` or tracking `requester_id` + `addressee_id` with a unique constraint on the unordered pair) to prevent reverse-direction duplicate requests.
- Send, accept, reject, withdraw, disconnect.
- Block/unblock and bidirectional restrictions.
- Search and filters for role, department, alumni batch, skills, industry and research interests with proper SQL indexes (`FULLTEXT` or composite indexes) so multi-table joins stay fast.
- Pagination and sensible empty states.
- Do not reveal restricted profile fields.

### 4.5 Jobs
Dedicated job board. Job post fields:
- Title, poster, organization/company, optional logo
- Category/type (internship, full-time, part-time, research assistant, graduate/other)
- Location and remote/hybrid/onsite status
- Description, required skills, eligibility/qualification
- Salary/range optional, never required
- Application instructions, optional external URL or internal application
- Deadline, status (`open`, `closed`, `expired`, `paused`) and timestamps

Actions: browse/search/filter/sort, view details, save/unsave, apply where internal applications are enabled, track own applications, manage own posts. Validate deadlines in UTC and closed/expired posts. External URLs must be validated. Avoid falsely claiming an application was submitted to an external site.

### 4.6 Research hub
Research offers from faculty and alumni (and admin when appropriate). Fields:
- Title, research area, description, objectives
- Poster, research owner, institution/organization
- Required skills, eligibility, opening count
- Duration, deadline, application instructions
- Application requirements/attachments (optional and securely validated)
- Availability/status (`open`, `closed`, `filled`, `paused`)

Student application fields: applicant, offer, message/statement, optional allowed CV/attachments, status (`pending`, `reviewed`, `accepted`, `rejected`, `withdrawn`), timestamps.
- Search/filter by field, owner role, skills, deadline and availability.
- Prevent duplicate applications, self-applications, and applications to closed/expired opportunities.
- Offer owners can manage offers, review applications and communicate with applicants.
- Protect application content from unrelated users.

### 4.7 Project collaboration hub
Student-created team recruitment/project collaboration posts:
- Title, description, category
- Skills needed
- Team size, filled positions and open positions
- Optional `mentor_user_id` (nullable FK to `users`, restricted to verified `faculty` or `alumni` who accepted an advisor invite)
- Deadline optional
- Owner and status (`open`, `filled`, `closed`, `paused`)
- Contact/application method
- Team and membership information

Actions: create/edit/close, browse/search/filter, apply/request to join, owner accept/reject, invite/remove advisor, track request, manage team. Prevent duplicate applications, exceeding capacity, joining closed projects, self-application and race-condition overfilling (use `SELECT ... FOR UPDATE` inside a DB transaction when accepting members).

### 4.8 Messaging
Implement direct private conversations and **Club Inquiries**:
- Conversation list, unread counts, last-message preview
- Message history with pagination
- Send text messages (`sender_user_id` recorded even when replying on behalf of a club)
- Timestamps, read state
- AJAX polling or reasonable fetch-based refresh (no WebSocket/Node)
- Empty/loading/error states

Use a `conversations` / `conversation_participants` / `messages` model supporting both `direct` user-to-user threads and `club_inquiry` user-to-club threads (where any active `club_representative` of that club is authorized to read/reply in the club inbox). Enforce participant authorization for every read/send operation. Prevent arbitrary conversation ID access, message injection, spam, and excessive request sizes. Handle blocked users and suspended accounts. Admins do not read private user conversations unless explicitly reported in moderation.

### 4.9 Clubs and events
Club discovery, profile, news, recruitment and events.
- **Representative Lifecycle & Handover:** Support multiple representatives per club (`primary_admin` vs `officer`). Allow `primary_admin` (or platform Admin) to transfer primary ownership to another active member/officer and revoke departed officers immediately. Every club mutation records `acted_by_user_id`.

Events fields:
- Title, description, category, organizer (`club_id` or official university event), created_by (`user_id`), poster/banner
- Date/time (UTC), venue/online link
- Registration deadline, capacity, registration method
- Status (`upcoming`, `ongoing`, `completed`, `cancelled`), visibility, contact details

Registration:
- Prevent duplicates
- Capacity-aware registration using DB transactions (`FOR UPDATE`) to prevent overbooking under simultaneous clicks
- Registration cancellation policy
- Closed/expired/cancelled event behavior
- Event owner/club officers can view registrations; protect attendee data
- Validate event dates and registration deadline

### 4.10 University news, notices and alerts
Admin-authored official content separate from ordinary posts:
- Notice, news, alert, official job announcement, official event
- Title, content, category, optional attachment/image
- Publication time, expiration/archival, audience if applicable
- Pinned/urgent status where appropriate

Provide a prominent but not disruptive alerts/notices area. Expired notices should be archived or clearly marked. Admin-only publishing.

### 4.11 Notifications
Notification triggers:
- Connection requests/decisions
- Messages (routing club inquiry notifications to active club representatives)
- Research application updates
- Collaboration request and mentor invite updates
- Job application updates (if internal)
- Event registration updates or event cancellation/reschedule alerts
- Relevant post interactions
- Club and university announcements where audience rules apply

Features: list, unread state, mark read, mark all read, link to related object (gracefully handling deleted/archived targets), pagination. Avoid leaking notification contents to other users. Deduplicate where appropriate.

### 4.12 Resume/CV and attachments
- Student can upload, replace and delete CV.
- **Safe Post-Commit Disk Cleanup:** Only delete/unlink the previous file on disk *after* the database update/delete transaction commits, preventing broken file pointers on DB rollback and preventing orphaned disk bloat.
- Download permission is controlled by student settings, role/access policy and consent.
- Alumni/faculty downloads must be logged (`cv_download_logs` or `audit_logs`).
- Restrict allowed file extensions and MIME types (e.g., PDF/DOCX for CVs; JPG/PNG/WEBP for images), size and filenames.
- Store uploads outside executable web paths where practical; if inside webroot, deny script execution via `.htaccess` and serve sensitive files (CVs, verification docs, application attachments) through an authorized PHP download handler.
- Never trust client MIME/filename (`finfo_file` verification). Generate random storage names. Do not accept PHP/executable/script files.

### 4.13 Admin and moderation
- Verification queue with evidence review and decisions (covering both new accounts and Student-to-Alumni transitions).
- Reports queue with reasons, object links, action, status, timestamps.
- Suspend/restore accounts with reasons and audit (automatically pausing/restoring the user's open opportunities).
- Moderation decisions: dismiss, hide, remove, warn.
- Admin dashboard counts from real database queries.
- Admin actions must be protected and logged.
- Prefer archival/soft deletion over destructive deletion; require explicit confirmation for irreversible actions.

## 5. Discovery and relevance

Implement useful search and filters without claiming AI recommendations. Use transparent rule-based matching:
- Student research interests ↔ research offers/faculty interests
- Student skills ↔ project requirements/jobs
- Event tags ↔ student interests
- Department/industry/batch filters

Recommendations must be explainable by matching tags/skills/interests and must not expose private profile information.

## 6. UI/UX requirements

Create a polished, consistent and professional interface—not a generic unstyled school project. Use a coherent design system with:
- CSS variables for color, spacing, typography, borders, radii and shadows
- Responsive layouts and mobile-first adjustments
- Professional typography and hierarchy
- Clear navigation and active states
- Cards and profile layouts
- Forms with labels, inline validation and helpful error messages
- Loading, empty, error, success and confirmation states
- Accessible focus states, keyboard navigation and semantic markup
- Consistent icon strategy using CSS/simple SVG only
- Reasonable motion, reduced-motion support and no excessive animation
- Editable university branding placeholder/name in config

## 7. Database architecture

Create a normalized, documented MySQL schema (`InnoDB`, `utf8mb4`) with primary/foreign keys, composite/FULLTEXT indexes for search, unique constraints, UTC timestamps, status fields and appropriate referential integrity.

Core tables:
- `users`
- `student_profiles`
- `alumni_profiles`
- `faculty_profiles`
- `club_profiles`
- `club_representatives` (with `role` and `is_primary`)
- `user_verifications` (supports initial verification + `alumni_upgrade` requests)
- `connections` (enforcing canonical ordering to prevent reverse duplicates)
- `blocks`
- `posts` (includes nullable `club_id` and `acted_by_user_id`)
- `post_comments`
- `post_likes`
- `post_reports`
- `jobs`
- `job_applications`
- `saved_jobs`
- `research_opportunities`
- `research_applications`
- `saved_research`
- `projects` (includes nullable `mentor_user_id`)
- `project_applications`
- `project_members`
- `conversations` (supports `direct` and `club_inquiry` types)
- `conversation_participants`
- `messages` (records `sender_user_id`)
- `notifications`
- `events` (includes nullable `club_id` and `created_by_user_id`)
- `event_registrations`
- `club_members`
- `university_notices`
- `user_skills`
- `user_interests`
- `profile_projects`
- `profile_achievements`
- `profile_experience`
- `profile_education`
- `cv_download_logs`
- `audit_logs`

Provide `database/schema.sql` for phpMyAdmin import and a safe setup path/seed for initial admin. Never include real credentials in source.

## 8. Project structure

```
project/
  index.php
  README.md
  config/
    config.example.php
  includes/
    db.php
    auth.php
    csrf.php
    helpers.php
    validation.php
    upload.php
    header.php
    footer.php
  assets/
    css/
    js/
    images/
  pages/
    ...
  api/
    ...
  admin/
    ...
  uploads/
    .htaccess
  database/
    schema.sql
  tests/
```

## 9. Security and correctness

Mandatory:
- PDO prepared statements (`ATTR_EMULATE_PREPARES => false`).
- **Per-session CSRF tokens** (`$_SESSION['csrf_token']`) validated on all state-changing requests (regenerated on login/logout so multi-tab browsing works cleanly without breaking parallel forms).
- Escape output (`htmlspecialchars` with `ENT_QUOTES, 'UTF-8'`).
- Validate all input on server.
- Authorization and ownership checks on every protected action (including live checks on `club_representatives` so revoked officers lose access immediately even mid-session).
- Secure password hashing (`PASSWORD_DEFAULT`).
- Session ID regeneration at login and safe logout.
- Session cookie flags (`httponly`, `samesite=Lax`, `secure` when HTTPS).
- Role/state checks (`pending_verification`, `suspended`, `active`).
- File upload validation (`finfo_file`), post-commit disk cleanup, and controlled PHP download handler.
- Rate limiting or throttling for login, messages and repetitive actions.
- Request method validation and consistent JSON API envelopes (`{ success, message, data, errors }`).
- Do not leak stack traces, SQL details or secrets to users.
- Prevent mass assignment: explicitly whitelist allowed fields per role/action.
- Protect against IDOR (insecure direct object references).
- Database transactions with `SELECT ... FOR UPDATE` and rollback on failure for capacity-limited actions (event registration, project member acceptance).

## 10. Corner cases to explicitly handle

Build and test these cases; do not treat them as optional:
- Duplicate registration/email/identifier; alumni registering with non-university email
- Invalid credentials, inactive or suspended account
- `pending_verification` user attempting restricted write actions vs allowed read actions
- Student-to-Alumni graduation transition preserving existing network and content
- Role tampering and unauthorized routes/API calls
- Missing or incomplete profile fields
- Profile privacy restrictions
- Resume access disabled by owner; logging authorized CV downloads
- Invalid, oversized or malicious uploads; post-commit cleanup of replaced/deleted files
- Duplicate connection request; request in reverse direction; already-connected users; rejected/withdrawn requests; disconnect
- Blocked users trying to connect/message
- Deleted, suspended or unavailable account in a conversation
- Empty feed/search/filter results
- Invalid post content, oversized content, duplicate likes, deleted post with comments/likes
- Unauthorized editing/deletion of posts or comments
- Spam/repeated message or comment attempts
- Expired job/research/event/project deadline (enforced in UTC)
- Closed/filled/paused opportunity application
- Duplicate job/research/project/event application/registration
- Application withdrawn then re-applied policy
- Owner applying to own opportunity/project
- Capacity reached during simultaneous registrations/applications (transaction locking)
- Project filled/closed after a request is submitted
- Unauthorized application review or decision
- Faculty/alumni account suspended or offer deleted while applications exist
- Club representative removed while logged in (immediate permission revocation) and club primary ownership handover
- Multiple club representatives editing or replying concurrently (`acted_by_user_id` tracking)
- Event cancellation or date changed after registration (notifying registered attendees)
- Expired university notices
- Unread notification pointing to deleted/archived content
- Admin accidentally deleting critical data
- Pagination boundary and invalid page values
- Database failure, timeout or partial transaction
- AJAX request returns HTML/error instead of JSON
- Mobile layouts with long text, large images, tables and forms
- No image/profile picture: show consistent fallback
- Invalid profile URLs
- Timezone and date display consistency across PHP and MySQL
- Session expiry during a form or message
- Multi-tab usage with per-session CSRF tokens and browser refresh/back after submission
- Double-click/double-submit
- Accessibility for keyboard users

For each corner case, provide sensible user feedback and enforce it on the server.

## 11. Application state and rules

Define consistent status constants across PHP and SQL for:
- Accounts and verification (`pending_verification`, `active`, `rejected`, `suspended`)
- Connections (`pending`, `accepted`, `rejected`, `cancelled`)
- Job posts (`open`, `closed`, `expired`, `paused`) and applications (`pending`, `reviewed`, `shortlisted`, `accepted`, `rejected`, `withdrawn`)
- Research offers (`open`, `closed`, `filled`, `paused`) and applications (`pending`, `reviewed`, `accepted`, `rejected`, `withdrawn`)
- Projects (`open`, `filled`, `closed`, `paused`), join requests (`pending`, `accepted`, `rejected`, `withdrawn`), and mentor invites (`pending`, `accepted`, `declined`)
- Events (`upcoming`, `ongoing`, `completed`, `cancelled`) and registrations (`registered`, `waitlisted`, `cancelled`, `attended`)
- Moderation reports (`open`, `under_review`, `resolved_action_taken`, `dismissed`)
- Notifications (`unread`, `read`)

Validate all state transitions on the server via explicit transition maps rather than trusting form inputs.

## 12. Testing and quality assurance

Test:
- Authentication, registration, and Student-to-Alumni transition
- Verification and role access (including `pending_verification` boundaries)
- Profile creation, editing, privacy and discovery
- Connection states and canonical reverse-duplicate prevention
- Posts, comments, likes and moderation
- Job posting, search, saving and applications
- Research offers and applications
- Collaboration posts, capacity locking, and mentor invites
- Messaging (direct + club inbox) and participant privacy
- Club profiles, ownership handover, and representative permissions
- Event registration, capacity locking, and cancellation alerts
- Notifications (including deleted-target resilience)
- Admin moderation, suspension cascading, and notices
- CV upload/download privacy and post-commit file cleanup
- Security scenarios, IDOR, multi-tab CSRF, and SQL injection
- Mobile and desktop layouts
- Empty, error and loading states

Create a compact test checklist or automated PHP CLI/HTTP test script where practical. Do not claim tests were run if they were not run. Fix discovered bugs before marking features complete.

## 13. Build workflow and context/token efficiency

Work in incremental, coherent phases:
1. Inspect workspace and environment (check XAMPP PHP & MySQL versions).
2. Record a concise task checklist (`PROGRESS.md`).
3. **Phase 1 Core:** Establish database schema (`database/schema.sql`), configuration, core helpers (`db.php`, `auth.php`, `csrf.php`, `validation.php`, `upload.php`), auth/verification tiers, shared UI shell, profiles/CV privacy, connections/blocks/search, general feed, and jobs. Verify Phase 1 completely.
4. **Phase 2 Expansion:** Implement research hub, collaboration hub (projects + mentor invites), messaging (direct + club inbox), clubs (representative management/handover) & events, notifications, official university notices, and admin moderation/role transitions/suspension cascading.
5. Test, fix and polish.
6. Document setup, configuration, limitations and test results in `README.md`.

**Efficiency rules:**
- Do not dump the entire codebase into chat.
- Do not repeatedly print large files.
- Use the workspace/files directly.
- Keep a concise progress file/checklist.
- Reuse components and helpers.
- Make coherent batches of changes.
- Run tests/checks after each major module.
- Fix errors before moving forward where practical.
- Do not ask for permission at every step. Use sound judgment.
- Do not claim success without checking.
- Do not leave fake buttons, dead links or placeholder data in features marked complete.

## 14. Definition of done

The project is complete only when:
- It runs under XAMPP with documented setup.
- Database schema imports cleanly in phpMyAdmin / MySQL CLI.
- Authentication, verification tiers, Student-to-Alumni transitions, and role permissions work.
- Stakeholder profiles are functional.
- Core feed and networking features work.
- Job, research and collaboration sections are functional.
- Messaging (direct and club inbox) respects privacy and authorization.
- Clubs (with representative audit/handover) and events work.
- Notifications