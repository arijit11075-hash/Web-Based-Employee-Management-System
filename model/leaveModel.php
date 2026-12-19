<?php
require_once "db.php";

// ADD leave request
function addLeaveRequest($leave)
{
    $conn = connectDB();
    $empId = (int)$leave["employee_id"];
    $days  = (int)$leave["days"];
    $doc   = $leave["document_name"] !== "" ? $leave["document_name"] : null;

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO leave_requests (employee_id, days, reason, document_name, status) VALUES (?, ?, ?, ?, 'Pending')"
    );
    mysqli_stmt_bind_param($stmt, "iiss", $empId, $days, $leave["reason"], $doc);
    $ok = mysqli_stmt_execute($stmt);
    $newId = mysqli_insert_id($conn);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $ok ? $newId : false;
}

// VIEW ALL leaves (for Manager)
function getAllLeaves()
{
    $conn = connectDB();
    $sql = "SELECT l.id, l.employee_id, e.emp_code, e.name AS employee_name, e.department, "
         . "l.days, l.reason, l.document_name, l.status, l.created_at "
         . "FROM leave_requests l "
         . "JOIN employees e ON l.employee_id = e.id "
         . "ORDER BY l.id DESC";
    $result = mysqli_query($conn, $sql);

    $leaves = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $leaves[] = $row;
    }

    mysqli_close($conn);
    return $leaves;
}

// VIEW leaves for a Supervisor's assigned team
function getLeavesBySupervisor($supervisorId)
{
    $conn = connectDB();
    $sql = "SELECT l.id, l.employee_id, e.emp_code, e.name AS employee_name, e.department, "
         . "l.days, l.reason, l.document_name, l.status, l.created_at "
         . "FROM leave_requests l "
         . "JOIN employees e ON l.employee_id = e.id "
         . "WHERE e.supervisor_id = ? "
         . "ORDER BY l.id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $supervisorId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $leaves = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $leaves[] = $row;
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $leaves;
}

// VIEW leaves for one Employee
function getLeavesByEmployee($employeeId)
{
    $conn = connectDB();
    $sql = "SELECT l.id, l.employee_id, l.days, l.reason, l.document_name, l.status, l.created_at "
         . "FROM leave_requests l "
         . "WHERE l.employee_id = ? "
         . "ORDER BY l.id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $employeeId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $leaves = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $leaves[] = $row;
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $leaves;
}

// VIEW ONE leave with employee ownership info
function getLeaveById($id)
{
    $conn = connectDB();
    $sql = "SELECT l.id, l.employee_id, e.emp_code, e.name AS employee_name, e.user_id, e.supervisor_id, "
         . "l.days, l.reason, l.document_name, l.status, l.created_at "
         . "FROM leave_requests l "
         . "JOIN employees e ON l.employee_id = e.id "
         . "WHERE l.id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $leave = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $leave;
}

// UPDATE leave status (Approved or Rejected)
function updateLeaveStatus($id, $status)
{
    $conn = connectDB();
    $stmt = mysqli_prepare($conn, "UPDATE leave_requests SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $status, $id);
    $ok = mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $ok;
}

// DELETE pending leave request
function deleteLeaveRequest($id)
{
    $conn = connectDB();
    $stmt = mysqli_prepare($conn, "DELETE FROM leave_requests WHERE id = ? AND status = 'Pending'");
    mysqli_stmt_bind_param($stmt, "i", $id);
    $ok = mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $ok && $affected > 0;
}
?>
