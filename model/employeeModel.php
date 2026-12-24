<?php
require_once "db.php";

// Add employee and user
function addEmployee($emp)
{
    $conn = connectDB();

    $hash = password_hash($emp["password"], PASSWORD_DEFAULT);
    $role = "employee";

    $stmtUser = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmtUser->bind_param("ssss", $emp["name"], $emp["email"], $hash, $role);
    $okUser = $stmtUser->execute();
    $userId = $conn->insert_id;
    $stmtUser->close();

    if (!$okUser || $userId <= 0) {
        $conn->close();
        return false;
    }

    $tempCode = "TMP-" . $userId;
    $supId = !empty($emp["supervisor_id"]) ? (int)$emp["supervisor_id"] : null;

    $stmtEmp = $conn->prepare(
        "INSERT INTO employees (user_id, emp_code, name, email, department, supervisor_id) VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmtEmp->bind_param("issssi", $userId, $tempCode, $emp["name"], $emp["email"], $emp["department"], $supId);
    $okEmp = $stmtEmp->execute();
    $empId = $conn->insert_id;
    $stmtEmp->close();

    if (!$okEmp || $empId <= 0) {
        // Remove orphan user row
        $stmtDel = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmtDel->bind_param("i", $userId);
        $stmtDel->execute();
        $stmtDel->close();
        $conn->close();
        return false;
    }

    // Unique code from id
    $empCode = "#EMP-" . (100 + $empId);
    $stmtCode = $conn->prepare("UPDATE employees SET emp_code = ? WHERE id = ?");
    $stmtCode->bind_param("si", $empCode, $empId);
    $stmtCode->execute();
    $stmtCode->close();

    $conn->close();
    return $empId;
}

// View all
function getEmployees()
{
    $conn = connectDB();
    $sql = "SELECT e.id, e.user_id, e.emp_code, e.name, e.email, e.department, e.supervisor_id, "
         . "u.name AS supervisor_name "
         . "FROM employees e "
         . "LEFT JOIN users u ON e.supervisor_id = u.id "
         . "ORDER BY e.id ASC";
    $result = $conn->query($sql);

    $employees = [];
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }

    $conn->close();
    return $employees;
}

// View by supervisor
function getEmployeesBySupervisor($supervisorId)
{
    $conn = connectDB();
    $sql = "SELECT e.id, e.user_id, e.emp_code, e.name, e.email, e.department, e.supervisor_id, "
         . "u.name AS supervisor_name "
         . "FROM employees e "
         . "LEFT JOIN users u ON e.supervisor_id = u.id "
         . "WHERE e.supervisor_id = ? "
         . "ORDER BY e.id ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $supervisorId);
    $stmt->execute();
    $result = $stmt->get_result();

    $employees = [];
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }

    $stmt->close();
    $conn->close();
    return $employees;
}

// View one
function getEmployeeById($id)
{
    $conn = connectDB();
    $sql = "SELECT e.id, e.user_id, e.emp_code, e.name, e.email, e.department, e.supervisor_id, "
         . "u.name AS supervisor_name "
         . "FROM employees e "
         . "LEFT JOIN users u ON e.supervisor_id = u.id "
         . "WHERE e.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $emp = $result->fetch_assoc();

    $stmt->close();
    $conn->close();
    return $emp;
}

// View by user id
function getEmployeeByUserId($userId)
{
    $conn = connectDB();
    $sql = "SELECT e.id, e.user_id, e.emp_code, e.name, e.email, e.department, e.supervisor_id, "
         . "u.name AS supervisor_name, u.email AS supervisor_email "
         . "FROM employees e "
         . "LEFT JOIN users u ON e.supervisor_id = u.id "
         . "WHERE e.user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $emp = $result->fetch_assoc();

    $stmt->close();
    $conn->close();
    return $emp;
}

// Search employees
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
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issss", $supervisorId, $like, $like, $like, $like);
    } else {
        $sql = "SELECT e.id, e.emp_code, e.name, e.email, e.department, e.supervisor_id, "
             . "u.name AS supervisor_name "
             . "FROM employees e "
             . "LEFT JOIN users u ON e.supervisor_id = u.id "
             . "WHERE e.emp_code LIKE ? OR e.name LIKE ? OR e.email LIKE ? OR e.department LIKE ? "
             . "ORDER BY e.id ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $like, $like, $like, $like);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $employees = [];
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }

    $stmt->close();
    $conn->close();
    return $employees;
}

// Update employee and user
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

    $stmt = $conn->prepare(
        "UPDATE employees SET name = ?, email = ?, department = ?, supervisor_id = ? WHERE id = ?"
    );
    $stmt->bind_param("sssii", $emp["name"], $emp["email"], $emp["department"], $supId, $empId);
    $okEmp = $stmt->execute();
    $stmt->close();

    $stmtUser = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
    $stmtUser->bind_param("ssi", $emp["name"], $emp["email"], $userId);
    $okUser = $stmtUser->execute();
    $stmtUser->close();

    $conn->close();
    return $okEmp && $okUser;
}

// Delete via user cascade
function deleteEmployee($id)
{
    $existing = getEmployeeById((int)$id);
    if (!$existing) {
        return false;
    }

    $conn = connectDB();
    $userId = (int)$existing["user_id"];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'employee'");
    $stmt->bind_param("i", $userId);
    $ok = $stmt->execute();
    $affected = $stmt->affected_rows;

    $stmt->close();
    $conn->close();
    return $ok && $affected > 0;
}

// Dashboard counts
function getDashboardStats($supervisorId = null)
{
    $conn = connectDB();
    $stats = [
        "total_employees" => 0,
        "pending_leaves"  => 0,
        "present_today"   => 0
    ];

    if ($supervisorId !== null) {
        $stmt1 = $conn->prepare("SELECT COUNT(*) AS cnt FROM employees WHERE supervisor_id = ?");
        $stmt1->bind_param("i", $supervisorId);
        $stmt1->execute();
        $row1 = $stmt1->get_result()->fetch_assoc();
        $stats["total_employees"] = (int)$row1["cnt"];
        $stmt1->close();

        $stmt2 = $conn->prepare(
            "SELECT COUNT(*) AS cnt FROM leave_requests l "
            . "JOIN employees e ON l.employee_id = e.id "
            . "WHERE l.status = 'Pending' AND e.supervisor_id = ?"
        );
        $stmt2->bind_param("i", $supervisorId);
        $stmt2->execute();
        $row2 = $stmt2->get_result()->fetch_assoc();
        $stats["pending_leaves"] = (int)$row2["cnt"];
        $stmt2->close();

        $stmt3 = $conn->prepare(
            "SELECT COUNT(*) AS cnt FROM attendance a "
            . "JOIN employees e ON a.employee_id = e.id "
            . "WHERE a.att_date = CURDATE() AND e.supervisor_id = ?"
        );
        $stmt3->bind_param("i", $supervisorId);
        $stmt3->execute();
        $row3 = $stmt3->get_result()->fetch_assoc();
        $stats["present_today"] = (int)$row3["cnt"];
        $stmt3->close();
    } else {
        $row1 = $conn->query("SELECT COUNT(*) AS cnt FROM employees")->fetch_assoc();
        $stats["total_employees"] = (int)$row1["cnt"];

        $row2 = $conn->query("SELECT COUNT(*) AS cnt FROM leave_requests WHERE status = 'Pending'")->fetch_assoc();
        $stats["pending_leaves"] = (int)$row2["cnt"];

        $row3 = $conn->query("SELECT COUNT(*) AS cnt FROM attendance WHERE att_date = CURDATE()")->fetch_assoc();
        $stats["present_today"] = (int)$row3["cnt"];
    }

    $conn->close();
    return $stats;
}
?>
