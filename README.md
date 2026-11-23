# EduCore SMS — School Management System

A complete, production-ready School Management System built in PHP and MySQL/MariaDB.

## Tech Stack

- **Backend:** PHP 8+ with PDO (prepared statements throughout — no raw SQL interpolation)
- **Database:** MySQL / MariaDB
- **Frontend:** Bootstrap 5 + a custom design system (see "Design" below)
- **Auth:** PHP sessions, bcrypt password hashing, CSRF tokens on every form
- **No framework, no build step** — upload and run

## Requirements

- PHP 8.0+ with the `pdo_mysql` extension enabled
- MySQL 5.7+ or MariaDB 10.3+
- A standard Apache/Nginx + PHP setup (e.g. XAMPP, WAMP, MAMP, or LAMP), or PHP's built-in server for local testing

## Setup

1. **Create the database.** Import the schema, which also creates the database itself:
   ```
   mysql -u root -p < database/schema.sql
   ```
   This creates the `educore_sms` database, all 11 tables with foreign keys, and seed/demo data.

2. **Configure the connection.** Edit `config/database.php` with your MySQL credentials:
   ```php
   $DB_HOST = 'localhost';
   $DB_NAME = 'educore_sms';
   $DB_USER = 'your_user';
   $DB_PASS = 'your_password';
   ```
   By default the schema doesn't create a dedicated DB user — either create one and grant it access to `educore_sms`, or point `database.php` at an existing account (e.g. `root`).

3. **Place the project folder** anywhere under your web server's document root (e.g. `htdocs/educore-sms`). `BASE_URL` is auto-detected from the folder location, so no path configuration is needed — it works whether the app sits at the domain root or in a subfolder.

4. **Visit `login.php`** in your browser and sign in with one of the demo accounts below.

## Demo Credentials

| Role | Username | Password |
|---|---|---|
| Administrator | `admin` | `admin123` |
| Teacher | `mr.karim` | `teacher123` |
| Teacher | `ms.nadia` | `teacher123` |
| Registrar | `registrar` | `registrar123` |

**Change these before any real deployment** — edit the `users` table or add a profile/password-change page.

## Modules

| Module | Description |
|---|---|
| **Departments** | Academic departments with heads of department |
| **Teachers** | Staff directory, department assignment, specialization |
| **Students** | Student profiles with a full activity view (enrollment, fees, exams, library) |
| **Classes** | Grade/section management with room capacity and occupancy tracking |
| **Timetable** | Weekly class schedule with automatic teacher/room double-booking prevention |
| **Enrollments** | Class enrollment history; withdrawal/graduation workflow that frees the class seat and surfaces any outstanding fee balance |
| **Fees** | Invoicing, partial/full payment recording with automatic status transitions, printable receipts |
| **Library** | Book catalog, issue/return workflow with automatic overdue fine calculation |
| **Exam Results** | Marks entry with automatic grading (national curriculum scale) and printable report cards |

## Roles & Permissions

- **Admin** — full access to every module
- **Teacher** — dashboard (own schedule), students (view), timetable (view), exam results (full), library (view)
- **Registrar** — students, classes, enrollments, fees, library (full); departments/teachers/timetable (view)

Every page enforces its own role check server-side (`requireRole()`), independent of what the sidebar shows — so access control holds even if a restricted URL is visited directly.

## Design

The visual identity is built around the subject rather than a generic template:

- **Palette:** chalkboard green (`#24403A`) + report-card marigold (`#E8A33D`) on a cool paper-white background
- **Type:** Fraunces (headings) · Karla (body) · JetBrains Mono (codes, IDs, times)
- **Signature detail:** a hand-drawn "chalk" underline beneath section headings, and an animated "Academic Pulse" chart on the dashboard that draws itself in, showing the recent academic performance trend

## Notes on Data Integrity

- Deleting a record that has dependents (e.g. a student with fee/exam history) cascades in the database, and the UI shows a specific warning of what will also be removed before you confirm.
- Student class assignment is managed exclusively through **Enrollments** (not the Student form) — this keeps the enrollment history table as the single source of truth, the same way the Student form doesn't touch billing directly.
- All monetary values use Bangladeshi Taka (৳); the school week runs Sunday–Thursday.

## Testing Performed

- All 45 PHP files pass `php -l` with zero syntax errors
- Schema imports cleanly with zero errors on MySQL/MariaDB
- Full HTTP-level end-to-end testing was performed against a running instance: authentication (valid/invalid credentials, CSRF enforcement), role-based access control for all three roles across every module, and every core workflow — enrollment + withdrawal with fee-balance display, partial/full fee payment with status transitions and overpayment rejection, library issue/return with overdue fine calculation, exam entry with automatic grade calculation, timetable double-booking prevention, and cascade deletion — with zero PHP warnings, notices, or errors logged across the run.

<p align="center">
   <img src="./School-crm.png" alt="EduCore SMS">
   <img src="./School-crm2.png" alt="EduCore SMS">
   <img src="./School-crm3.png" alt="EduCore SMS">
   <img src="./School-crm4.png" alt="EduCore SMS">
</p>

#start again

