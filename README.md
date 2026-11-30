# Complaint Box

A hostel complaint-management system built as a DBMS course project: students file and track
complaints about their room or their hostel, upvote each other's issues, and watch wardens/caretakers
move them through Pending → In Progress → Done — all backed by a normalized MySQL/MariaDB schema with
views, triggers and stored procedures doing real work, not just storage.

## About the project

Complaint Box models one real workflow end to end: a student in a hostel room reports a problem, the
right staff member (warden or caretaker of *that specific hostel*) sees it and resolves it, and the
student gets notified. The interesting parts of the project are intentionally pushed into the
database layer (validation triggers, an auto-logged history table, updatable per-hostel views) rather
than hidden in application code, since that's the actual subject of the course.

The whole app is server-rendered PHP — no JavaScript framework, no build step, no `npm install`.
Pages are plain `.html` templates with `{{placeholders}}`, filled in by a `.php` controller of the
same name using `strtr()`. That's the entire templating layer.

## Features

- **Community feed, split two ways** — "My Room's Issues" (visible only to roommates: same hostel +
  room number) and "Hostel-Wide Issues" (visible to the whole hostel), each independently searchable.
- **Upvoting ("Me Too")** — anyone can upvote a hostel-wide issue; a room-specific issue can only be
  upvoted by an actual roommate, enforced server-side, not just hidden in the UI.
- **Priority** — auto-computed from how long a complaint has sat open (`<2 days` low, `2–4` mid, `5+`
  high), but a warden/caretaker can pin an override that beats the calculation.
- **Role-gated staff view** — a warden/caretaker's dashboard bypasses the room restriction entirely:
  they see every *active* complaint across every hostel they manage, with one-click Pending / In
  Progress / Finished buttons. Every click is authorization-checked against `user_roles` server-side.
- **Status timeline** — every status change is logged to `complaint_updates` (never overwritten), and
  "My Issues" renders that log as a visible history per complaint.
- **Scoped notifications** — a hostel-wide complaint's status change is broadcast to the whole hostel;
  a room complaint's status change is private to the student who filed it.
- **Soft-deletable complaints** — a student can retract their own non-finished complaint; it
  disappears from every feed, but the row (and any photo) stays in the database as a record.
- **Photo proof uploads** — optional, validated by real file content (not just the extension), stored
  under a random filename outside any web-executable path.
- **Native, zero-JS search** — an HTML `<datalist>` suggests categories/hostels as you type.
- **Emergency contacts, settings/change-password, profile with live stats** — all DB-backed, no
  hardcoded content.

## Tech stack

| Layer | What |
|---|---|
| Server | Apache (via XAMPP) |
| Language | PHP 8.2 — PDO (prepared statements only), `password_hash`/`password_verify`, native sessions |
| Database | MariaDB 10.4 (`hostel_complaints`) |
| Markup/Styling | Plain HTML5 + hand-written CSS (`src/ui/*.css`) + Bootstrap 5.3.3 (CSS only, via CDN — no Bootstrap JS) |
| Client-side JS | **None.** Modals, dropdowns and the notification toggle are pure CSS (`:target` selector, hidden checkboxes). The one exception is a single inline `onclick` for the login form's show/hide-password eye icon. |
| Libraries | Nothing installed — no Composer, no npm, no build step. The Bootstrap CDN link is the only external dependency. |

## Architecture

```mermaid
flowchart TD
    Browser["Browser"] -->|"HTTP request"| Apache["Apache + PHP 8.2 (XAMPP)"]

    subgraph App["src/"]
        Screens["screens/*.php\n(controllers)"]
        Templates["screens/*.html\nui/*.html\n(plain {{placeholder}} templates)"]
        Core["core/\nsession · auth · backend"]
        Uploads["uploads/complaints/\n(proof photos, script execution blocked)"]
    end

    Apache --> Screens
    Screens -->|"file_get_contents + strtr()"| Templates
    Screens --> Core
    Core -->|"PDO, prepared statements"| DB[("MariaDB\nhostel_complaints")]
    Core --> Uploads

    DB --- Triggers["Triggers\ncheck_complaint_validity\ncreate_log\nset_finish_time"]
    DB --- Views["Views\nv_user_access, v_complaint_details,\nv_complaint_timeline, v_hostel_status_summary,\nv_students_<hostel code> ×7"]
    DB --- Procs["Stored procedures\nremove_student_from_hostel\nwipe_departed_student_complaints"]
```

**Request flow for a typical page** (e.g. `dashboard.php`):
`UserSession::user()` reads the session → re-queries the DB fresh every request (so any DB change
shows up on next load, no stale cached profile) → the controller runs its own queries, builds small
HTML fragments in PHP, and `strtr()`s them into the `.html` template's `{{placeholders}}` → the
finished page is echoed straight to the browser.

**A status change, end to end:**

```mermaid
sequenceDiagram
    participant Warden
    participant complaint_status.php
    participant DB as MariaDB

    Warden->>complaint_status.php: POST complaint_id, new_status
    complaint_status.php->>DB: does my user_roles row cover this complaint's hostel?
    DB-->>complaint_status.php: yes / no
    alt authorized
        complaint_status.php->>DB: BEGIN
        complaint_status.php->>DB: UPDATE complaints SET status = ?
        DB-->>DB: trigger set_finish_time sets/clears finished_at
        complaint_status.php->>DB: INSERT INTO complaint_updates (log entry)
        complaint_status.php->>DB: COMMIT
    else not authorized
        complaint_status.php-->>Warden: flash "Only a warden/caretaker of that hostel..."
    end
    complaint_status.php-->>Warden: redirect back to dashboard
```

## Project structure

```
src/
├── core/
│   ├── auth/            login.php, logout.php
│   ├── session/          UserSession.php   — single source of truth for "who's logged in"
│   └── backend/          db.php, helpers.php,
│                         complaint_create.php, complaint_delete.php,
│                         complaint_status.php, complaint_priority.php,
│                         upvote.php, change_password.php
├── screens/              dashboard, myIssues, profile, emergency, settings
│                         — each a .html template + a same-named .php controller
├── ui/                   colors.css, typography.css, buttons.css, dock.css, login/
├── uploads/complaints/   uploaded proof photos (.htaccess blocks script execution)
└── database/             schema dump + every migration/seed script run against the live DB
```

## Database

11 base tables (`users`, `hostels`, `student_profiles`, `user_roles`, `categories`,
`hostel_categories`, `complaints`, `complaint_updates`, `complaint_supporters`, `complaint_proofs`,
`emergency_contacts`), 11 views, 3 triggers, 2 stored procedures. `complaints` additionally carries
`deleted_at` (soft delete) and `priority_override` (warden-pinned priority), added as the project grew
past the original schema dump — see `src/database/*.sql` for every incremental change, in order.

## Roles

| Role | Sees | Can |
|---|---|---|
| Student | Own room's issues + their hostel's hostel-wide issues | File/retract own complaints, upvote (own room needs roommate match), change own password |
| Caretaker / Warden | Every active complaint (room + hostel-wide) in every hostel they're assigned to in `user_roles` | Set status, set/override priority — all checked against `user_roles`, not trusted from the client |

## Getting started

1. Install XAMPP, put this repo under `htdocs/`.
2. Create the database and import the one schema file — this single file now contains everything
   (tables, triggers, and all 11 views with their real logic, not placeholders), so there's nothing
   else required for the app itself to work:
   ```
   mysql -u root -e "CREATE DATABASE IF NOT EXISTS hostel_complaints"
   mysql -u root hostel_complaints < src/database/hostel_complaints_backup.sql
   ```
   If the last two lines of that import ever print a `Column count of mysql.proc is wrong` error,
   that's a MariaDB/XAMPP quirk on installs that have never had `mysql_upgrade` run — it only affects
   the two stored procedures (used for the manual yearly cleanup, never by the website itself), so the
   app still works. Run `mysql_upgrade -u root` once to fix it if you want those too.
3. Optionally run the seed scripts for test/demo data (test user, student roster, staff, emergency
   contacts) — each is a plain `.sql` file or a CLI-only `.php` script in `src/database/`.
4. Open `http://localhost/<path-to-repo>/src/screens/dashboard.php`.

> **If you previously imported an older copy of `hostel_complaints_backup.sql`** (before this file was
> consolidated) and the app errors on every page, that's almost certainly why: this project grew a few
> columns (`complaints.deleted_at`, `complaints.priority_override`) and fixed its views
> (`add_complaint_soft_delete.sql`, `add_priority.sql`, `fix_views.sql`) *after* the original schema
> dump was written, as separate migration files. If your database predates those, either re-import the
> current `hostel_complaints_backup.sql` from scratch, or run those three migration files in that order
> against your existing database.

## Default credentials

| Role | Login | Password |
|---|---|---|
| Student | any seeded `<roll_no>@college.edu` | `student123` |
| Warden | e.g. `sachin.kumar@example.com` | `warden123` |
| Caretaker | e.g. `ashwini.garg@example.com` | `caretaker123` |

Everyone can change their own password from **Settings** after logging in.
