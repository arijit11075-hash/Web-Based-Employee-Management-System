# Employee Management System — Technical & Usage Documentation

**Course:** CSC 3215 Web Technologies (Fall 2026-27)  
**Architecture:** Multi-tier Plain-Function MVC (PHP, MySQLi Procedural, HTML5, CSS3, Vanilla JavaScript, JSON API)

---

## 1. Access URLs

### Current Local Preview
| Service | URL | Purpose |
|---|---|---|
| Web Application | `http://127.0.0.1:8080/` | Login entry point and role-based dashboards |
| Database & Log Viewer | `http://127.0.0.1:8081/` | Read-only local preview of `ems_db` tables and server logs (not part of deployment) |
| Employees API | `http://127.0.0.1:8080/api/employees.php` | Role-scoped JSON REST endpoint for employee records |
| Leaves API | `http://127.0.0.1:8080/api/leaves.php` | Role-scoped JSON REST endpoint for leave requests |

### XAMPP Deployment (`htdocs/ems/`)
| Service | URL |
|---|---|
| Web Application | `http://localhost/ems/` |
| phpMyAdmin | `http://localhost/phpmyadmin` |
| Employees API | `http://localhost/ems/api/employees.php` |
| Leaves API | `http://localhost/ems/api/leaves.php` |

---

## 2. Seeded Test Accounts

All account passwords in `database.sql` are hashed using `password_hash(..., PASSWORD_DEFAULT)` (bcrypt). Plaintext passwords are never stored in the database or client code.

| Role | Name | Email | Password | Landing View |
|---|---|---|---|---|
| Manager | Admin Manager | `manager@company.com` | `manager123` | `view/manager.php` |
| Supervisor | Md Zarif Azfar | `zaryifs@gmail.com` | `zaryif123` | `view/supervisor.php` |
| Employee | Rahim Ahmed (`#EMP-101`) | `rahim@company.com` | `emp12345` | `view/employee.php` |
| Employee | Sadia Islam (`#EMP-102`) | `sadia@company.com` | `emp12345` | `view/employee.php` |
| Employee | Tanvir Hossain (`#EMP-103`) | `tanvir@company.com` | `emp12345` | `view/employee.php` |

*Note: Newly created employee accounts (for example `#EMP-104 Mashrifha Ryna` / `mashrifharyna@gmail.com`) use the initial password assigned at creation.*

> Keep test credentials out of public production deployments and exclude the `Webtech/` reference directory from the final submission archive.

---

## 3. Database Reference

- **Database Name:** `ems_db` (`utf8mb4` / `utf8mb4_unicode_ci`)
- **Schema & Seed File:** `database.sql`
- **Connection Module:** `model/db.php` (`connectDB()`, MySQLi procedural)
- **Default Credentials:** Host `localhost`, User `root`, Password `""`, Database `ems_db`

### Tables
| Table | Columns & Constraints |
|---|---|
| `users` | `id` (PK), `name`, `email` (`UNIQUE`), `password` (bcrypt hash), `role` (`ENUM('manager','supervisor','employee')`), `created_at` |
| `employees` | `id` (PK), `user_id` (`FK -> users.id`, `ON DELETE CASCADE`, `UNIQUE`), `emp_code` (`UNIQUE`), `name`, `email` (`UNIQUE`), `department`, `supervisor_id` (`FK -> users.id`, `ON DELETE SET NULL`) |
| `leave_requests` | `id` (PK), `employee_id` (`FK -> employees.id`, `ON DELETE CASCADE`), `days`, `reason`, `document_name` (nullable), `status` (`ENUM('Pending','Approved','Rejected')`), `created_at` |
| `attendance` | `id` (PK), `employee_id` (`FK -> employees.id`, `ON DELETE CASCADE`), `att_date`, `check_in`, `check_out` (nullable), `status`, `UNIQUE(employee_id, att_date)` |

### Database & Log Inspection (Local Linux Preview)
```bash
# Connect to the active preview MariaDB instance
mariadb --socket=/home/zaryif/.gemini/antigravity/brain/9840546d-e46b-4ef0-a1ba-046450381374/scratch/ems_mysql.sock -u root -D ems_db

# Monitor the PHP server access log
tail -f /home/zaryif/.gemini/antigravity/brain/9840546d-e46b-4ef0-a1ba-046450381374/.system_generated/tasks/task-152.log

# Optional: install phpMyAdmin system-wide (Debian/Kali)
sudo apt update && sudo apt install phpmyadmin
```

Sample inspection queries:
```sql
SHOW TABLES;
SELECT id, name, email, role FROM users;
SELECT id, emp_code, name, email, department, supervisor_id FROM employees;
SELECT id, employee_id, days, reason, document_name, status FROM leave_requests;
SELECT id, employee_id, att_date, check_in, check_out, status FROM attendance;
```

---

## 4. Installation & Deployment (XAMPP)

1. Copy the repository into XAMPP's `htdocs/` directory (e.g. `C:\xampp\htdocs\ems\`), excluding `Webtech/`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, select **Import**, upload `database.sql`, and execute.
4. Browse to `http://localhost/ems/` (always serve over `http://localhost/`, not `file:///`).

---

## 5. API Endpoint Reference

All endpoints respond with `Content-Type: application/json`, return explicit column projections (never `SELECT *` or password hashes), require an authenticated PHP session (`401`), and enforce `X-CSRF-Token` validation (`403`) on `POST`, `PUT`, and `DELETE` requests.

| Method | Endpoint | Allowed Roles | Description | Status Codes |
|---|---|---|---|---|
| `GET` | `/api/employees.php` | All (role-scoped) | List employees (`?q=` prepared `LIKE` search) | `200`, `401`, `500` |
| `GET` | `/api/employees.php?id={id}` | Manager, owning Supervisor, self Employee | Fetch single employee record | `200`, `400`, `401`, `403`, `404` |
| `POST` | `/api/employees.php` | Manager, Supervisor | Create employee + user account (JSON body) | `201`, `400`, `401`, `403`, `500` |
| `PUT` | `/api/employees.php?id={id}` | Manager, owning Supervisor | Update employee record (JSON body) | `200`, `400`, `401`, `403`, `404` |
| `DELETE` | `/api/employees.php?id={id}` | Manager, owning Supervisor | Delete employee and linked user account | `204`, `400`, `401`, `403`, `404` |
| `GET` | `/api/leaves.php` | All (role-scoped) | List leave requests | `200`, `401`, `500` |
| `GET` | `/api/leaves.php?id={id}` | Manager, owning Supervisor, self Employee | Fetch single leave request | `200`, `400`, `401`, `403`, `404` |
| `POST` | `/api/leaves.php` | Employee | Submit a leave request (JSON body) | `201`, `400`, `401`, `403`, `500` |
| `PUT` | `/api/leaves.php?id={id}` | Manager, owning Supervisor | Update leave status (`Approved` / `Rejected`) | `200`, `400`, `401`, `403`, `404` |

Unsupported HTTP methods return `405 Method Not Allowed`.

---

## 6. Functional Verification Walkthrough

1. **Authentication & Lockout**
   - Confirm the login page remembers the previous email via the `last_email` cookie (no password or role stored).
   - Submit 3 consecutive invalid passwords → verifies server-side 60-second lockout persists across refreshes.
   - Submit valid credentials with a mismatched role → rejected with a generic error message.
2. **Manager Workflow (`manager@company.com`)**
   - Verify dashboard metrics reflect live database counts.
   - Add a new employee and confirm server-side validation, unique `#EMP-` code assignment, and bcrypt hashing in `users`.
   - Click **Edit** on a row → form enters highlighted edit mode, auto-scrolls, focuses **Name**, and blocks unchanged submissions.
   - Update a field and verify persistence in `ems_db`.
   - Test live search (`#empSearch`) using `fetch()` without page reload.
   - Delete a test employee via the CSRF-protected `POST` delete form.
3. **Supervisor Workflow (`zaryifs@gmail.com`)**
   - Verify visibility is restricted strictly to assigned team members and their leave requests.
   - Approve or reject a leave request and confirm live status badge and pending counter updates via `PUT /api/leaves.php`.
4. **Employee Workflow (`rahim@company.com`)**
   - Verify profile details, assigned supervisor, daily Check In / Check Out (one per day), and attendance history.
   - Submit a leave request with an optional supporting document (`PDF`/`JPG`/`PNG`, max 2 MB); verify disallowed file types (e.g., `.php`) are rejected; cancel a `Pending` leave request.
5. **Security Verification**
   - Access `api/employees.php` after logout → returns `401 Unauthorized`.
   - Access `view/manager.php` while signed in as Employee → returns `403 Forbidden`.
   - Search `' OR '1'='1` in `#empSearch` → returns `[]` (prepared statement mitigates SQL injection).
   - Submit `<script>alert(1)</script>` in a text field → escaped safely as literal text via `htmlspecialchars()` / `textContent`.
   - Confirm `users.password` contains `$2y$` bcrypt hashes and API responses omit password fields.

---

## 7. Team Roles & Module Ownership

| Member | Responsibility | Owned Files | Key Deliverables |
|---|---|---|---|
| **Md Zarif Azfar** | Database, Authentication, Security & Supervisor Module | `index.php`, `database.sql`, `model/db.php`, `model/session.php`, `model/userModel.php`, `controller/authController.php`, `view/login.php`, `view/supervisor.php` | Relational schema and foreign keys, procedural MySQLi connection (`utf8mb4`), bcrypt authentication, `session_regenerate_id(true)`, `HttpOnly`/`SameSite=Lax` cookies, CSRF helpers (`random_bytes` + `hash_equals`), 3-attempt server-side lockout, `last_email` cookie, `POST` logout, and Supervisor dashboard. |
| **Arijit Chakraborty** | Manager Dashboard & Employee CRUD | `model/employeeModel.php`, `controller/employeeController.php`, `view/manager.php` | Prepared-statement employee CRUD, server-side validation (`trim`, regex, `FILTER_VALIDATE_EMAIL`, `in_array`, duplicate check), highlighted `?edit=ID` update mode with unchanged-submit detection, `POST` delete confirmation, unique `#EMP-` code generation, and database-driven stats cards. |
| **Arijit Sarker Gital** | Employee Dashboard, Attendance & Leave Module | `model/leaveModel.php`, `model/attendanceModel.php`, `controller/leaveController.php`, `controller/attendanceController.php`, `view/employee.php`, `uploads/` | Employee profile summary, daily Check In / Check Out tracking and history, leave application validation (`FILTER_VALIDATE_INT` 1–30 days, reason 5–200 chars), optional `$_FILES` document upload (PDF/JPG/PNG, max 2 MB), pending leave cancellation, and ownership-checked approval/rejection logic. |
| **Farzana Tahorin Limu Sarkar** | AJAX/JSON API, Live Search & UI Styling | `api/employees.php`, `api/leaves.php`, `script.js`, `style.css` | JSON REST endpoints with explicit column lists, CSRF header validation, role/ownership authorization, and standard HTTP status codes; `fetch()` live search with safe DOM rendering (`createElement` + `textContent`); asynchronous leave status updates; client-side login validation; hash-aware tabs; and responsive CSS theme. |

---

## 8. Architecture & Security Summary

- **MVC Separation:** Models contain data access only (no HTML); views handle presentation only (no SQL); controllers coordinate validation, authorization, and Post/Redirect/Get redirects.
- **Database Consistency:** Single MySQLi procedural style across the entire codebase, with prepared statements for all parameterized queries (including `LIKE` searches).
- **Zero External Dependencies:** Built strictly with native PHP, MySQL, HTML, CSS, and vanilla JavaScript (no frameworks, Composer packages, or third-party CDNs).
- **Defense in Depth:** Prepared statements (SQLi), `htmlspecialchars()` & `textContent` (XSS), `password_hash()` / `password_verify()` (credential storage), `session_regenerate_id(true)` + `HttpOnly`/`SameSite=Lax` (session protection; `Secure` enabled automatically over HTTPS), CSRF tokens (form & API write protection), and server-side RBAC/ownership checks (`401` / `403`).

---

## 9. Troubleshooting

| Issue | Cause / Resolution |
|---|---|
| Updated CSS/JS not reflected | Perform a hard refresh (`Ctrl+Shift+R`) in Chrome. |
| Login temporarily locked | Triggered after 3 failed attempts; wait 60 seconds for expiry. |
| API returns `401 Please log in` | No active session cookie in the browser; sign in at the main app first. |
| Dashboard returns `403 Forbidden` | Current account role lacks permission; sign out and use an authorized account. |
| Chrome DevTools MCP fails to connect | Ensure `nodejs`/`npm` are installed and remote debugging is enabled at `chrome://inspect/#remote-debugging`. |
