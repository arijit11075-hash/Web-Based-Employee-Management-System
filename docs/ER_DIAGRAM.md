# Entity-Relationship (ER) Diagram — `ems_db`

Generated directly from [database.sql](../database.sql). Use [er_diagram.png](er_diagram.png) or [er_diagram.svg](er_diagram.svg) for the **Snap of the ER Diagram** section on Page 2 of the CO4 Project Evaluation Sheet.

```mermaid
erDiagram
    users ||--o| employees : "account (user_id, CASCADE)"
    users |o--o{ employees : "supervises (supervisor_id, SET NULL)"
    employees ||--o{ leave_requests : "submits (employee_id, CASCADE)"
    employees ||--o{ attendance : "logs (employee_id, CASCADE)"

    users {
        int id PK "AUTO_INCREMENT"
        varchar_100 name "NOT NULL"
        varchar_100 email UK "NOT NULL"
        varchar_255 password "NOT NULL"
        enum role "NOT NULL DEFAULT 'employee'"
        timestamp created_at "DEFAULT CURRENT_TIMESTAMP"
    }
    employees {
        int id PK "AUTO_INCREMENT"
        int user_id FK,UK "NOT NULL -> users.id"
        varchar_20 emp_code UK "NOT NULL"
        varchar_100 name "NOT NULL"
        varchar_100 email UK "NOT NULL"
        varchar_50 department "NOT NULL"
        int supervisor_id FK "NULL -> users.id"
    }
    leave_requests {
        int id PK "AUTO_INCREMENT"
        int employee_id FK "NOT NULL -> employees.id"
        int days "NOT NULL"
        varchar_200 reason "NOT NULL"
        varchar_255 document_name "NULL"
        enum status "NOT NULL DEFAULT 'Pending'"
        timestamp created_at "DEFAULT CURRENT_TIMESTAMP"
    }
    attendance {
        int id PK "AUTO_INCREMENT"
        int employee_id FK,UK "NOT NULL -> employees.id"
        date att_date UK "NOT NULL"
        time check_in "NOT NULL"
        time check_out "NULL"
        varchar_20 status "NOT NULL DEFAULT 'Present'"
    }
```

## Relationships
1. **`users.id` → `employees.user_id` (`1 : 0..1`, `ON DELETE CASCADE`)**: Every employee has exactly one login account; managers and supervisors exist in `users` without an `employees` row.
2. **`users.id` → `employees.supervisor_id` (`0..1 : 0..N`, `ON DELETE SET NULL`)**: Because `supervisor_id` is nullable, each employee has 0 or 1 supervisor, while each supervisor can manage 0 or more employees; deleting a supervisor sets `supervisor_id` to `NULL`.
3. **`employees.id` → `leave_requests.employee_id` (`1 : 0..N`, `ON DELETE CASCADE`)**: An employee can submit 0 or more leave requests.
4. **`employees.id` → `attendance.employee_id` (`1 : 0..N`, `ON DELETE CASCADE`)**: An employee logs 0 or more attendance records (at most one per day, enforced by `UNIQUE KEY uniq_emp_date (employee_id, att_date)`).

## Enum & Default Constraints
- `users.role`: `ENUM('manager', 'supervisor', 'employee') NOT NULL DEFAULT 'employee'`
- `users.created_at`: `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`
- `leave_requests.status`: `ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending'`
- `leave_requests.created_at`: `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`
- `attendance.status`: `VARCHAR(20) NOT NULL DEFAULT 'Present'`
- `attendance`: `UNIQUE KEY uniq_emp_date (employee_id, att_date)`
