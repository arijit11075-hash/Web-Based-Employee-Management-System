# Web-Based Employee Management System

A multi-tier PHP and MySQL Employee Management System organized in plain-function **MVC** architecture using **MySQLi procedural style**, server-side PHP validation, sessions and cookies, AJAX/JSON endpoints, and basic web security protections following **CSC 3215 Web Technologies (Fall 2026-27)** lecture examples.

## Folder Structure

```text
Web-Based-Employee-Management-System/
├── index.php                  # Entry point (redirects to login or dashboard)
├── database.sql               # Creates ems_db tables and seeded demo data
├── style.css                  # Shared corporate dark theme and responsive layout
├── script.js                  # Client validation, tabs, fetch() AJAX & safe DOM rendering
├── uploads/                   # Optional supporting documents for leave requests
├── model/
│   ├── db.php                 # connectDB() using mysqli_connect (procedural) + utf8mb4
│   ├── session.php            # Session cookie flags, CSRF helpers, role guards, allow-lists
│   ├── userModel.php          # User lookup, password_verify login, emailExists, supervisors
│   ├── employeeModel.php      # Employee CRUD, prepared LIKE search, dashboard counts
│   ├── leaveModel.php         # Leave request CRUD and supervisor/employee filtering
│   └── attendanceModel.php    # Daily check-in/check-out and attendance history
├── controller/
│   ├── authController.php     # Login (lockout, session_regenerate_id, cookie) and logout
│   ├── employeeController.php # Add, update, delete employee with PHP validation
│   ├── leaveController.php    # Apply (with optional upload), approve/reject, cancel
│   └── attendanceController.php # Employee check-in and check-out actions
├── api/
│   ├── employees.php          # JSON API: GET (list/?q=/?id=), POST, PUT, DELETE
│   └── leaves.php             # JSON API: GET (list/?id=), POST, PUT (status update)
└── view/
    ├── login.php              # Login form (cookie-filled email, CSRF token)
    ├── manager.php            # Manager dashboard (stats, CRUD, live search, leaves)
    ├── supervisor.php         # Supervisor dashboard (team stats, CRUD, live search, leaves)
    └── employee.php           # Employee dashboard (profile, attendance, leave form)
```

## Setup Instructions (XAMPP)

1. Copy this project folder into `htdocs/` (for example: `C:\xampp\htdocs\ems\`). Do not copy the `Webtech/` folder into the submission zip.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, go to **Import**, choose `database.sql`, and click **Go** (creates `ems_db` with `users`, `employees`, `leave_requests`, and `attendance`).
4. Open `http://localhost/ems/` in your browser (always use `http://localhost/...`, never `file:///`).

> Database defaults in `model/db.php`: host `localhost`, user `root`, empty password `""`, database `ems_db`.

## Demo Accounts

All passwords are stored in MySQL as `password_hash(..., PASSWORD_DEFAULT)` hashes.

| Role | Email | Password |
|---|---|---|
| Manager | `manager@company.com` | `manager123` |
| Supervisor | `zaryifs@gmail.com` | `zaryif123` |
| Employee | `rahim@company.com` | `emp12345` |
| Employee | `sadia@company.com` | `emp12345` |
| Employee | `tanvir@company.com` | `emp12345` |

## Course Features Covered

- **MVC & Multi-tier Architecture**: Separate `model/`, `controller/`, `view/`, and `api/` layers with no SQL in views and no HTML in models.
- **Database & Full CRUD**: MySQLi procedural style everywhere with prepared statements (`mysqli_prepare`, `mysqli_stmt_bind_param`, `mysqli_stmt_execute`). Unique `#EMP-` codes generated from auto-increment IDs.
- **PHP Validation**: `trim()`, required checks, `preg_match()`, `filter_var()` (`FILTER_VALIDATE_EMAIL`, `FILTER_VALIDATE_INT`), `in_array()`, `strlen()`, and Post/Redirect/Get (`header("Location: ..."); exit();`).
- **Sessions & Cookies**: `$_SESSION` login guards, role-based access control, flash messages (print then `unset`), real logout (`session_unset()` + `session_destroy()`), and `last_email` cookie (7 days, `HttpOnly`, `SameSite=Lax`).
- **File Upload**: Optional leave document upload (`enctype="multipart/form-data"`, PDF/JPG/PNG only, max 2 MB, renamed with `time() . "_" . basename(...)`).
- **AJAX/JSON & API**: `fetch()` with `async`/`await`, `Content-Type: application/json`, `php://input`, status codes `200`, `201`, `204`, `400`, `401`, `403`, `404`, `405`, `500`, and explicit column selection (no `SELECT *`).
- **Basic Web Security**:
  - SQL Injection prevention via prepared statements on every query with user input.
  - XSS prevention via `htmlspecialchars()` in PHP and `createElement()` / `textContent` in JS.
  - Password security via `password_hash()` and `password_verify()`.
  - Session security via `session_regenerate_id(true)`, `HttpOnly`, `SameSite=Lax` (`Secure` enabled automatically on HTTPS), and server-side 3-attempt / 60-second lockout.
  - CSRF protection via `bin2hex(random_bytes(32))` and `hash_equals()` on forms and API write requests (`X-CSRF-Token`).
  - Access control checks on every page and API endpoint (`401` if not logged in, `403` if wrong role or accessing another team's/employee's record).

## Group Members & Contributions

| Member | Role / Module | Owned Files | Example Work Done |
|---|---|---|---|
| **Md Zarif Azfar** | Database, Auth, Security & Supervisor Module | `index.php`, `database.sql`, `model/db.php`, `model/session.php`, `model/userModel.php`, `controller/authController.php`, `view/login.php`, `view/supervisor.php` | Designed `ems_db` schema with bcrypt-hashed accounts, implemented `connectDB()`, session cookie flags, CSRF helpers, role guards, 3-attempt server-side login lockout, `last_email` cookie, real logout, and the Supervisor Dashboard. |
| **Arijit Chakraborty** | Manager Dashboard & Employee CRUD | `model/employeeModel.php`, `controller/employeeController.php`, `view/manager.php` | Built Add/View/Edit/Delete employee flows using procedural MySQLi prepared statements, `?edit=ID` pre-filled update form, POST delete with `confirm()`, duplicate email & supervisor checks, dynamic `#EMP-` code generation, and live DB dashboard stat cards. |
| **Arijit Sarker Gital** | Employee Dashboard, Attendance & Leave Module | `model/leaveModel.php`, `model/attendanceModel.php`, `controller/leaveController.php`, `controller/attendanceController.php`, `view/employee.php`, `uploads/` | Built the Employee profile panel, daily Check In / Check Out attendance tracking with history, leave application form with validation and optional PDF/JPG/PNG upload (`$_FILES`, max 2 MB), own leave cancellation, and approval/rejection controller logic. |
| **Farzana Tahorin Limu Sarkar** | AJAX/JSON API, Live Search & UI Styling | `api/employees.php`, `api/leaves.php`, `script.js`, `style.css` | Built the JSON REST endpoints (`200/201/204/400/401/403/404/405`) with explicit columns and ownership checks, wired `fetch()` live employee search (`createElement()` + `textContent`) and async leave Approve/Reject updates, added client-side login validation, and updated responsive CSS styling. |
