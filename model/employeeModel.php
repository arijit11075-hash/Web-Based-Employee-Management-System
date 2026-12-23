<?php
require_once "db.php";

// CREATE: login goes to users, office data goes to employees
function addEmployee($name, $email, $department, $password, $supervisorId)
{
    $conn = connectDB();
    $hash = password_hash($password, PASSWORD_DEFAULT);

    // 1. insert into users
    $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'employee')");
    mysqli_stmt_bind_param($stmt, "sss", $name, $email, $hash);
    if (!mysqli_stmt_execute($stmt)) {
        return false;
    }
    $userId = mysqli_insert_id($conn);

    // 2. insert into employees with a temporary code
    $code = "TMP-" . $userId;
    $stmt = mysqli_prepare($conn, "INSERT INTO employees (user_id, emp_code, name, email, department, supervisor_id) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "issssi", $userId, $code, $name, $email, $department, $supervisorId);
    if (!mysqli_stmt_execute($stmt)) {
        return false;
    }
    $empId = mysqli_insert_id($conn);

    // 3. the id is known now, so make the real code: #EMP-104
    $code = "#EMP-" . (100 + $empId);
    $stmt = mysqli_prepare($conn, "UPDATE employees SET emp_code = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $code, $empId);
    $ok = mysqli_stmt_execute($stmt);

    mysqli_close($conn);
    return $ok;
}

// READ: all employees (Manager). An empty $q gives everyone
function getEmployees($q = "")
{
    $conn = connectDB();
    $like = "%" . $q . "%";
    $stmt = mysqli_prepare($conn, "SELECT e.*, u.name AS supervisor_name
                                   FROM employees e
                                   LEFT JOIN users u ON e.supervisor_id = u.id
                                   WHERE e.name LIKE ?
                                   ORDER BY e.id");
    mysqli_stmt_bind_param($stmt, "s", $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $employees = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $employees[] = $row;
    }

    mysqli_close($conn);
    return $employees;
}

// READ: only one supervisor's team
function getEmployeesBySupervisor($supervisorId, $q = "")
{
    $conn = connectDB();
    $like = "%" . $q . "%";
    $stmt = mysqli_prepare($conn, "SELECT * FROM employees
                                   WHERE supervisor_id = ? AND name LIKE ?
                                   ORDER BY id");
    mysqli_stmt_bind_param($stmt, "is", $supervisorId, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $employees = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $employees[] = $row;
    }

    mysqli_close($conn);
    return $employees;
}

// READ: one employee by id (for the Edit form)
function getEmployeeById($id)
{
    $conn = connectDB();
    $stmt = mysqli_prepare($conn, "SELECT * FROM employees WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_close($conn);
    return $row;
}

// READ: the employee who is logged in (Employee dashboard)
function getEmployeeByUserId($userId)
{
    $conn = connectDB();
    $stmt = mysqli_prepare($conn, "SELECT e.*, u.name AS supervisor_name
                                   FROM employees e
                                   LEFT JOIN users u ON e.supervisor_id = u.id
                                   WHERE e.user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_close($conn);
    return $row;
}

// UPDATE: name and email are in both tables, so update both
function updateEmployee($id, $userId, $name, $email, $department, $supervisorId)
{
    $conn = connectDB();

    $stmt = mysqli_prepare($conn, "UPDATE employees SET name = ?, email = ?, department = ?, supervisor_id = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "sssii", $name, $email, $department, $supervisorId, $id);
    $okEmployee = mysqli_stmt_execute($stmt);

    $stmt = mysqli_prepare($conn, "UPDATE users SET name = ?, email = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ssi", $name, $email, $userId);
    $okUser = mysqli_stmt_execute($stmt);

    mysqli_close($conn);
    return $okEmployee && $okUser;
}

// DELETE: ON DELETE CASCADE removes the employees row too
function deleteEmployee($userId)
{
    $conn = connectDB();
    $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND role = 'employee'");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $deleted = mysqli_stmt_affected_rows($stmt);

    mysqli_close($conn);
    return $deleted > 0;
}

// Runs one COUNT(*) query and returns the number
function countRows($sql, $supervisorId)
{
    $conn = connectDB();
    $stmt = mysqli_prepare($conn, $sql);
    if ($supervisorId !== null) {
        mysqli_stmt_bind_param($stmt, "i", $supervisorId);
    }
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_close($conn);
    return $row["total"];
}

// The numbers on the dashboard cards. null = whole company (Manager)
function getDashboardStats($supervisorId = null)
{
    $employees  = "SELECT COUNT(*) AS total FROM employees e WHERE 1";
    $pending    = "SELECT COUNT(*) AS total FROM leave_requests l JOIN employees e ON l.employee_id = e.id WHERE l.status = 'Pending'";
    $attendance = "SELECT COUNT(*) AS total FROM attendance a JOIN employees e ON a.employee_id = e.id WHERE a.att_date = CURDATE()";

    $team = ($supervisorId === null) ? "" : " AND e.supervisor_id = ?";

    return [
        "total_employees" => countRows($employees . $team, $supervisorId),
        "pending_leaves"  => countRows($pending . $team, $supervisorId),
        "present_today"   => countRows($attendance . $team, $supervisorId)
    ];
}
?>
