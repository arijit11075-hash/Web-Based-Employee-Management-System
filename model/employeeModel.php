<?php
require_once "db.php";

// ADD employee + login account in users table
function addEmployee($emp)
{
    $conn = connectDB();

    $hash = password_hash($emp["password"], PASSWORD_DEFAULT);
    $role = "employee";

    $stmtUser = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmtUser, "ssss", $emp["name"], $emp["email"], $hash, $role);
    $okUser = mysqli_stmt_execute($stmtUser);
    $userId = mysqli_insert_id($conn);
    mysqli_stmt_close($stmtUser);

    if (!$okUser || $userId <= 0) {
        mysqli_close($conn);
        return false;
    }

    $tempCode = "TMP-" . $userId;
    $supId = !empty($emp["supervisor_id"]) ? (int)$emp["supervisor_id"] : null;

    $stmtEmp = mysqli_prepare(
        $conn,
        "INSERT INTO employees (user_id, emp_code, name, email, department, supervisor_id) VALUES (?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmtEmp, "issssi", $userId, $tempCode, $emp["name"], $emp["email"], $emp["department"], $supId);
    $okEmp = mysqli_stmt_execute($stmtEmp);
    $empId = mysqli_insert_id($conn);
    mysqli_stmt_close($stmtEmp);

    if (!$okEmp || $empId <= 0) {
        // Clean up the created user row if employee insert failed
        $stmtDel = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
        mysqli_stmt_bind_param($stmtDel, "i", $userId);
        mysqli_stmt_execute($stmtDel);
        mysqli_stmt_close($stmtDel);
        mysqli_close($conn);
        return false;
    }

    // Generate unique employee code from auto-increment id (never duplicates after delete)
    $empCode = "#EMP-" . (100 + $empId);
    $stmtCode = mysqli_prepare($conn, "UPDATE employees SET emp_code = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmtCode, "si", $empCode, $empId);
    mysqli_stmt_execute($stmtCode);
    mysqli_stmt_close($stmtCode);

    mysqli_close($conn);
    return $empId;
}

// VIEW ALL employees (for Manager)
function getEmployees()
{
    $conn = connectDB();
    $sql = "SELECT e.id, e.user_id, e.emp_code, e.name, e.email, e.department, e.supervisor_id, "
         . "u.name AS supervisor_name "
         . "FROM employees e "
         . "LEFT JOIN users u ON e.supervisor_id = u.id "
         . "ORDER BY e.id ASC";
    $result = mysqli_query($conn, $sql);

    $employees = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $employees[] = $row;
    }

    mysqli_close($conn);
    return $employees;
}

// VIEW employees assigned to a specific Supervisor
function getEmployeesBySupervisor($supervisorId)
{
    $conn = connectDB();
    $sql = "SELECT e.id, e.user_id, e.emp_code, e.name, e.email, e.department, e.supervisor_id, "
         . "u.name AS supervisor_name "
         . "FROM employees e "
         . "LEFT JOIN users u ON e.supervisor_id = u.id "
         . "WHERE e.supervisor_id = ? "
         . "ORDER BY e.id ASC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $supervisorId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $employees = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $employees[] = $row;
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $employees;
}

// VIEW ONE employee by employee id
function getEmployeeById($id)
{
    $conn = connectDB();
    $sql = "SELECT e.id, e.user_id, e.emp_code, e.name, e.email, e.department, e.supervisor_id, "
         . "u.name AS supervisor_name "
         . "FROM employees e "
         . "LEFT JOIN users u ON e.supervisor_id = u.id "
         . "WHERE e.id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $emp = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $emp;
}

// VIEW ONE employee by linked user_id
function getEmployeeByUserId($userId)
{
    $conn = connectDB();
    $sql = "SELECT e.id, e.user_id, e.emp_code, e.name, e.email, e.department, e.supervisor_id, "
         . "u.name AS supervisor_name, u.email AS supervisor_email "
         . "FROM employees e "
         . "LEFT JOIN users u ON e.supervisor_id = u.id "
         . "WHERE e.user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $emp = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $emp;
}

// SEARCH employees safely with prepared LIKE (optionally scoped to one supervisor)
function searchEmployees($term, $supervisorId = null)
{
    $conn = connectDB();
    $like = "%" . $term . "%";

    if ($supervisorId !== null) {
        $sql = "SELECT e.id, e.emp_code, e.name, e.email, e.department, e.supervisor_id, "
             . "u.name AS supervisor_name "
             . "FROM employees e "
             . "LEFT JOIN users u ON e.supervisor_id = u.id "
             . "WHERE e.supervisor_id = ? "
             . "AND (e.emp_code LIKE ? OR e.name LIKE ? OR e.email LIKE ? OR e.department LIKE ?) "
             . "ORDER BY e.id ASC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "issss", $supervisorId, $like, $like, $like, $like);
    } else {
        $sql = "SELECT e.id, e.emp_code, e.name, e.email, e.department, e.supervisor_id, "
             . "u.name AS supervisor_name "
             . "FROM employees e "
             . "LEFT JOIN users u ON e.supervisor_id = u.id "
             . "WHERE e.emp_code LIKE ? OR e.name LIKE ? OR e.email LIKE ? OR e.department LIKE ? "
             . "ORDER BY e.id ASC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $like, $like);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $employees = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $employees[] = $row;
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $employees;
}

// UPDATE employee (and keep linked users row in sync)
function updateEmployee($emp)
{
    $existing = getEmployeeById((int)$emp["id"]);
    if (!$existing) {
        return false;
    }

    $conn = connectDB();
    $supId = !empty($emp["supervisor_id"]) ? (int)$emp["supervisor_id"] : null;
    $empId = (int)$emp["id"];
    $userId = (int)$existing["user_id"];

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE employees SET name = ?, email = ?, department = ?, supervisor_id = ? WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt, "sssii", $emp["name"], $emp["email"], $emp["department"], $supId, $empId);
    $okEmp = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmtUser = mysqli_prepare($conn, "UPDATE users SET name = ?, email = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmtUser, "ssi", $emp["name"], $emp["email"], $userId);
    $okUser = mysqli_stmt_execute($stmtUser);
    mysqli_stmt_close($stmtUser);

    mysqli_close($conn);
    return $okEmp && $okUser;
}

// DELETE employee (deleting linked user cascades to employee, leaves, attendance)
function deleteEmployee($id)
{
    $existing = getEmployeeById((int)$id);
    if (!$existing) {
        return false;
    }

    $conn = connectDB();
    $userId = (int)$existing["user_id"];
    $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND role = 'employee'");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    $ok = mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $ok && $affected > 0;
}

// Dashboard counts from DB
function getDashboardStats($supervisorId = null)
{
    $conn = connectDB();
    $stats = [
        "total_employees" => 0,
        "pending_leaves"  => 0,
        "present_today"   => 0
    ];

    if ($supervisorId !== null) {
        $stmt1 = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM employees WHERE supervisor_id = ?");
        mysqli_stmt_bind_param($stmt1, "i", $supervisorId);
        mysqli_stmt_execute($stmt1);
        $row1 = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt1));
        $stats["total_employees"] = (int)$row1["cnt"];
        mysqli_stmt_close($stmt1);

        $stmt2 = mysqli_prepare(
            $conn,
            "SELECT COUNT(*) AS cnt FROM leave_requests l "
            . "JOIN employees e ON l.employee_id = e.id "
            . "WHERE l.status = 'Pending' AND e.supervisor_id = ?"
        );
        mysqli_stmt_bind_param($stmt2, "i", $supervisorId);
        mysqli_stmt_execute($stmt2);
        $row2 = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
        $stats["pending_leaves"] = (int)$row2["cnt"];
        mysqli_stmt_close($stmt2);

        $stmt3 = mysqli_prepare(
            $conn,
            "SELECT COUNT(*) AS cnt FROM attendance a "
            . "JOIN employees e ON a.employee_id = e.id "
            . "WHERE a.att_date = CURDATE() AND e.supervisor_id = ?"
        );
        mysqli_stmt_bind_param($stmt3, "i", $supervisorId);
        mysqli_stmt_execute($stmt3);
        $row3 = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt3));
        $stats["present_today"] = (int)$row3["cnt"];
        mysqli_stmt_close($stmt3);
    } else {
        $row1 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM employees"));
        $stats["total_employees"] = (int)$row1["cnt"];

        $row2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM leave_requests WHERE status = 'Pending'"));
        $stats["pending_leaves"] = (int)$row2["cnt"];

        $row3 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM attendance WHERE att_date = CURDATE()"));
        $stats["present_today"] = (int)$row3["cnt"];
    }

    mysqli_close($conn);
    return $stats;
}
?>
