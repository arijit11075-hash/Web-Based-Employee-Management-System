# Employee Management System: Technical & Usage Documentation

**Course:** CSC 3215 Web Technologies (Fall 2026-27)  
**Architecture:** Plain-function MVC (PHP, MySQLi procedural, HTML5, CSS3, JavaScript)  
**Backend:** PHP sessions, cookies, and a MySQL database

---

## 1. Access URLs (XAMPP)

| Page | URL |
|---|---|
| Web Application | `http://localhost/Web%20based%20employee%20management%20system/` |
| phpMyAdmin | `http://localhost/phpmyadmin` |

---

## 2. Test Accounts

Passwords are stored as `password_hash(..., PASSWORD_DEFAULT)` hashes, never as plain text.

| Role | Name | Email | Password | Opens |
|---|---|---|---|---|
| Manager | Admin Manager | `manager@company.com` | `manager123` | `view/manager.php` |
| Supervisor | Md Zarif Azfar | `zaryifs@gmail.com` | `zaryif123` | `view/supervisor.php` |
| Employee | Rahim Ahmed (`#EMP-101`) | `rahim@company.com` | `emp12345` | `view/employee.php` |
| Employee | Sadia Islam (`#EMP-102`) | `sadia@company.com` | `emp12345` | `view/employee.php` |
| Employee | Tanvir Hossain (`#EMP-103`) | `tanvir@company.com` | `emp12345` | `view/employee.php` |

A new employee logs in with the initial password given when the account was added.

---

## 3. Installation

1. Put the project folder in `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open phpMyAdmin, choose **Import**, select `database.sql`, and run it once.
4. Open the Web Application URL above. Always use `http://localhost/...`, not `file:///` or Live Server.

---

## 4. Database

- **Name:** `ems_db` (`utf8mb4`)
- **File:** `database.sql`
- **Connection:** `connectDB()` in `model/db.php` (host `localhost`, user `root`, empty password)

### Tables
| Table | Columns & Constraints |
|---|---|
| `users` | `id` (PK), `name`, `email` (`UNIQUE`), `password` (bcrypt hash), `role` (`ENUM('manager','supervisor','employee')`), `created_at` |
| `employees` | `id` (PK), `user_id` (`FK -> users.id`, `ON DELETE CASCADE`, `UNIQUE`), `emp_code` (`UNIQUE`), `name`, `email` (`UNIQUE`), `department`, `supervisor_id` (`FK -> users.id`, `ON DELETE SET NULL`) |
| `leave_requests` | `id` (PK), `employee_id` (`FK -> employees.id`, `ON DELETE CASCADE`), `days`, `reason`, `document_name` (nullable), `status` (`ENUM('Pending','Approved','Rejected')`), `created_at` |
| `attendance` | `id` (PK), `employee_id` (`FK -> employees.id`, `ON DELETE CASCADE`), `att_date`, `check_in`, `check_out` (nullable), `status`, `UNIQUE(employee_id, att_date)` |

---

## 5. How One Request Works (Add Employee)

1. `view/manager.php` sends the form with POST.
2. `controller/employeeController.php` checks the role (session) and the CSRF token.
3. The controller cleans and validates the input.
4. `addEmployee()` in `model/employeeModel.php` inserts into `users` and `employees`.
5. The controller stores a message in the session and redirects to the dashboard.

---

## 6. Sessions and Cookies

| Name | Kind | Purpose |
|---|---|---|
| `user_id`, `name`, `email`, `role` | Session | Who is logged in and what they may open |
| `errors`, `success` | Session | A message shown once after a redirect |
| `csrf` | Session | Secret form token |
| `login_attempts`, `lock_until` | Session | 60-second lock after 3 wrong logins |
| `PHPSESSID` | Cookie | Carries the session ID |
| `last_email` | Cookie | Fills the email field for 7 days (no password or role) |

---

## 7. Testing Walkthrough

1. **Login:** wrong password 3 times locks the login for 60 seconds. A wrong role is refused with the same general message.
2. **Manager:** check the cards, then add, edit, search by name, and delete an employee. Approve or reject a leave request.
3. **Supervisor:** sees, edits, and searches only the own team, and reviews only the team's leave requests.
4. **Employee:** sees the profile, checks in and out once a day, applies for leave (optional PDF, JPG, or PNG, max 2 MB), and cancels a pending request.
5. **Security:**
   - Open `view/manager.php` after logout: the login page appears.
   - Open `view/manager.php` as an employee: `403 Forbidden`.
   - Search for `' OR '1'='1`: no employees found (prepared statement).
   - Look at `users.password` in phpMyAdmin: only `$2y$` hashes.

---

## 8. Team Roles

| Member | Responsibility | Owned Files | Key Deliverables |
|---|---|---|---|
| **Md Zarif Azfar** | Database, Authentication, Security & Supervisor Module | `index.php`, `database.sql`, `model/db.php`, `model/session.php`, `model/userModel.php`, `controller/authController.php`, `view/login.php`, `view/supervisor.php` | Relational schema and foreign keys, procedural MySQLi connection (`utf8mb4`), bcrypt authentication, `session_regenerate_id(true)`, `HttpOnly`/`SameSite=Lax` cookies, CSRF helpers (`random_bytes` + `hash_equals`), 3-attempt server-side lockout, `last_email` cookie, `POST` logout, and Supervisor dashboard. |
| **Arijit Chakraborty** | Manager Dashboard & Employee CRUD | `model/employeeModel.php`, `controller/employeeController.php`, `view/manager.php` | Employee add, view, edit, delete, and search with prepared statements, server-side validation (`trim`, `preg_match`, `FILTER_VALIDATE_EMAIL`, `in_array`, duplicate email check), `?edit=ID` update form, delete confirmation, `#EMP-` codes, and dashboard cards. |
| **Arijit Sarker Gital** | Employee Dashboard, Attendance & Leave Module | `model/leaveModel.php`, `model/attendanceModel.php`, `controller/leaveController.php`, `controller/attendanceController.php`, `view/employee.php`, `uploads/` | Employee profile summary, daily Check In / Check Out tracking and history, leave application validation (`FILTER_VALIDATE_INT` 1–30 days, reason 5–200 chars), optional `$_FILES` document upload (PDF/JPG/PNG, max 2 MB), pending leave cancellation, and ownership-checked approval/rejection logic. |
| **Farzana Tahorin Limu Sarkar** | UI Styling & Client-side JavaScript | `script.js`, `style.css` | Login form check in the browser, sidebar tab switching, and the shared responsive dark theme. |

---

## 9. Security Summary

- **SQL injection:** prepared statements for every query with user input.
- **XSS:** `htmlspecialchars()` on output.
- **Passwords:** `password_hash()` and `password_verify()`.
- **Sessions:** `session_regenerate_id(true)` at login, `HttpOnly` and `SameSite=Lax` cookies.
- **CSRF:** a token in every POST form, checked with `hash_equals()`.
- **Access control:** `requireLogin()` and `requireRole()` on protected pages.

---

## 10. Troubleshooting

| Problem | Solution |
|---|---|
| CSS or JS change does not show | Press `Ctrl + F5`. |
| Login is locked | Wait 60 seconds. |
| Database error on login | Start MySQL and import `database.sql`. |
| `403 Forbidden` on a dashboard | Log out and use an account with the right role. |
| `404 Not Found` | Check the folder name and the URL. |
