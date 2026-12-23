# Web-Based Employee Management System

A multi-tier PHP and MySQL Employee Management System built with plain-function **MVC** architecture, **MySQLi object-oriented** prepared statements, server-side PHP validation, sessions and cookies, AJAX/JSON endpoints, and basic web security protections.

## Features

- **Role-Based Dashboards**: Separate views and access guards for **Manager**, **Supervisor**, and **Employee**.
- **Authentication, Sessions & Cookies**: `password_hash()` / `password_verify()` login, `session_regenerate_id(true)`, `HttpOnly` + `SameSite=Lax` cookies (`Secure` over HTTPS), CSRF tokens (`random_bytes` + `hash_equals`), 3-attempt / 60-second server-side login lockout, `last_email` cookie (7 days), and `POST` logout.
- **Employee CRUD & Live Search**: Full Add, View, Edit (`?edit=ID` pre-filled form), and `POST` Delete with confirmation, dynamic `#EMP-` codes generated from auto-increment IDs, duplicate email and unchanged-submit checks, and `fetch()` live search.
- **Attendance Tracking**: Daily Check In / Check Out (one record per employee per day via composite unique key) and attendance history.
- **Leave Management & File Upload**: Employees apply for leave with optional PDF/JPG/PNG supporting document (max 2 MB), cancel pending requests, and Managers/owning Supervisors approve or reject live via AJAX (`PUT /api/leaves.php`).
- **Supervisor Team Scoping**: Supervisors only view, search, edit, delete, and review leave requests for employees assigned to their own team (`403 Forbidden` on other teams' records).

## Folder Structure

```text
Web-Based-Employee-Management-System/
├── index.php                        # Entry point (redirects to login or dashboard)
├── database.sql                     # Creates ems_db schema and seeded demo accounts
├── style.css                        # Shared dark theme and responsive layout
├── script.js                        # Client validation, tabs, fetch() AJAX & safe DOM
├── uploads/                         # Optional supporting documents for leave requests
├── model/
│   ├── db.php                       # connectDB() using new mysqli + utf8mb4
│   ├── session.php                  # Session cookie flags, CSRF helpers, role guards
│   ├── userModel.php                # User lookup, password_verify login, supervisors
│   ├── employeeModel.php            # Employee CRUD, prepared LIKE search, stats
│   ├── leaveModel.php               # Leave CRUD and supervisor/employee filtering
│   └── attendanceModel.php          # Daily check-in/check-out and history
├── controller/
│   ├── authController.php           # Login (lockout, session, cookie) and logout
│   ├── employeeController.php       # Add, update, delete employee with validation
│   ├── leaveController.php          # Apply (+ upload), approve/reject, cancel
│   └── attendanceController.php     # Employee check-in and check-out actions
├── api/
│   ├── employees.php                # JSON API: GET (?q=/?id=), POST, PUT, DELETE
│   └── leaves.php                   # JSON API: GET (?id=), POST, PUT (status)
├── view/
│   ├── login.php                    # Login form (cookie-filled email, CSRF token)
│   ├── manager.php                  # Manager dashboard (stats, CRUD, search, leaves)
│   ├── supervisor.php               # Supervisor dashboard (team stats, CRUD, leaves)
│   └── employee.php                 # Employee dashboard (profile, attendance, leave)
├── docs/
│   ├── er_diagram.png               # ER diagram image generated from database.sql
│   ├── er_diagram.svg               # Vector ER diagram
│   ├── ER_DIAGRAM.md                # Mermaid ER diagram and constraints
│   └── CO4_Project_Evaluation_Sheet_Zarif.docx  # Filled CO4 evaluation sheet
└── recordings/                      # Verification recordings
```

## Setup (XAMPP)

1. Copy this folder into `htdocs/` (for example `C:\xampp\htdocs\ems\`). Do not include `Webtech/`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, go to **Import**, choose `database.sql`, and click **Go**.
4. Open `http://localhost/ems/` in your browser (use `http://localhost/...`, not `file:///`).

> Database defaults in `model/db.php`: host `localhost`, user `root`, password `""`, database `ems_db`.

## Demo Accounts

All passwords in `database.sql` are hashed using `password_hash(..., PASSWORD_DEFAULT)`.

| Role | Email | Password |
|---|---|---|
| Manager | `manager@company.com` | `manager123` |
| Supervisor | `zaryifs@gmail.com` | `zaryif123` |
| Employee | `rahim@company.com` | `emp12345` |
| Employee | `sadia@company.com` | `emp12345` |
| Employee | `tanvir@company.com` | `emp12345` |

## API Endpoints

All endpoints return `application/json`, omit password hashes, require a logged-in session (`401`), and check `X-CSRF-Token` (`403`) on `POST`, `PUT`, and `DELETE`.

| Method | Endpoint | Allowed Roles | Status Codes |
|---|---|---|---|
| `GET` | `/api/employees.php` (`?q=`, `?id=`) | All (role-scoped) | `200`, `400`, `401`, `403`, `404` |
| `POST` | `/api/employees.php` | Manager, Supervisor | `201`, `400`, `401`, `403`, `500` |
| `PUT` | `/api/employees.php?id={id}` | Manager, owning Supervisor | `200`, `400`, `401`, `403`, `404` |
| `DELETE` | `/api/employees.php?id={id}` | Manager, owning Supervisor | `204`, `400`, `401`, `403`, `404` |
| `GET` | `/api/leaves.php` (`?id=`) | All (role-scoped) | `200`, `400`, `401`, `403`, `404` |
| `POST` | `/api/leaves.php` | Employee | `201`, `400`, `401`, `403`, `500` |
| `PUT` | `/api/leaves.php?id={id}` | Manager, owning Supervisor | `200`, `400`, `401`, `403`, `404` |

Unsupported methods return `405 Method Not Allowed`.

## Security Summary

- **SQL Injection Prevention**: Prepared statements (`$conn->prepare`, `$stmt->bind_param`, `$stmt->execute`) on every query with user input, including `LIKE` searches.
- **XSS Prevention**: `htmlspecialchars()` in PHP views and `createElement()` / `textContent` in JavaScript.
- **Password Storage**: `password_hash()` with `PASSWORD_DEFAULT` and `password_verify()`.
- **Session & Cookie Security**: `session_regenerate_id(true)`, `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, and server-side 3-attempt / 60s lockout.
- **CSRF Protection**: `bin2hex(random_bytes(32))` and `hash_equals()` on forms and API writes.
- **Access Control**: Role and ownership checks on every view, controller, and API endpoint (`401` unauthenticated, `403` unauthorized).

## Database Diagram

See [docs/er_diagram.png](docs/er_diagram.png) and [docs/ER_DIAGRAM.md](docs/ER_DIAGRAM.md) for the exact 4-table `ems_db` schema (`users`, `employees`, `leave_requests`, `attendance`) with primary keys, foreign keys, `UNIQUE` constraints, `DEFAULT` values, and `ON DELETE` rules.

## Team Members & Module Split

| Member | Assigned Module | Owned Files | Work Done |
|---|---|---|---|
| **MD Zarif Azfar** | Login, Session, Cookie, Database & Supervisor Page | `database.sql`, `index.php`, `model/db.php`, `model/session.php`, `model/userModel.php`, `controller/authController.php`, `view/login.php`, `view/supervisor.php` | Designed the 4-table `ems_db` schema with bcrypt-hashed demo accounts, built MySQLi OO `connectDB()`, session cookie flags, CSRF helpers, role guards, 3-attempt login lockout, `last_email` cookie, `POST` logout, and the team-scoped Supervisor Dashboard (stats, team CRUD, live search, leave review). |
| **Arijit Chakraborty** | Manager Dashboard, Add/Edit/Delete & Search | `view/manager.php`, `controller/employeeController.php`, `model/employeeModel.php`, `api/employees.php` | Built the Manager Dashboard, employee Add/Edit/Delete with validation (`?edit=ID`, duplicate email & unchanged-submit checks, `POST` delete with `confirm()`), dynamic `#EMP-` codes, prepared `LIKE` search, DB stat cards, and employee JSON API. |
| **Farzana Tahorin Limu Sarkar** | Employee Profile, Attendance & Design | `view/employee.php` (lines 82–164), `controller/attendanceController.php`, `model/attendanceModel.php`, `style.css`, `script.js` | Built the Employee profile and stats cards, daily Check In / Check Out attendance tracking and history, responsive dark-theme CSS, client-side login validation, sidebar tab switching, and `fetch()` AJAX UI handlers. |
| **Arijit Sarker Gital** | Employee Leave & File Upload | `view/employee.php` (line 166 onward), `controller/leaveController.php`, `model/leaveModel.php`, `api/leaves.php`, `uploads/` | Built the leave application form, validation (1–30 days, 5–200 char reason), optional PDF/JPG/PNG file upload (max 2 MB), pending leave cancellation, Manager/Supervisor approval/rejection logic, and leave JSON API. |
