<?php
require_once "db.php";

// Add
function addLeaveRequest($leave)
{
    $conn = connectDB();
    $empId = (int)$leave["employee_id"];
    $days  = (int)$leave["days"];
    $doc   = $leave["document_name"] !== "" ? $leave["document_name"] : null;

    $stmt = $conn->prepare(
        "INSERT INTO leave_requests (employee_id, days, reason, document_name, status) VALUES (?, ?, ?, ?, 'Pending')"
    );
    $stmt->bind_param("iiss", $empId, $days, $leave["reason"], $doc);
    $ok = $stmt->execute();
    $newId = $conn->insert_id;

    $stmt->close();
    $conn->close();
    return $ok ? $newId : false;
}

// View all
function getAllLeaves()
{
    $conn = connectDB();
    $sql = "SELECT l.id, l.employee_id, e.emp_code, e.name AS employee_name, e.department, "
         . "l.days, l.reason, l.document_name, l.status, l.created_at "
         . "FROM leave_requests l "
         . "JOIN employees e ON l.employee_id = e.id "
         . "ORDER BY l.id DESC";
    $result = $conn->query($sql);

    $leaves = [];
    while ($row = $result->fetch_assoc()) {
        $leaves[] = $row;
    }

    $conn->close();
    return $leaves;
}

// View by supervisor
function getLeavesBySupervisor($supervisorId)
{
    $conn = connectDB();
    $sql = "SELECT l.id, l.employee_id, e.emp_code, e.name AS employee_name, e.department, "
         . "l.days, l.reason, l.document_name, l.status, l.created_at "
         . "FROM leave_requests l "
         . "JOIN employees e ON l.employee_id = e.id "
         . "WHERE e.supervisor_id = ? "
         . "ORDER BY l.id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $supervisorId);
    $stmt->execute();
    $result = $stmt->get_result();

    $leaves = [];
    while ($row = $result->fetch_assoc()) {
        $leaves[] = $row;
    }

    $stmt->close();
    $conn->close();
    return $leaves;
}

// View by employee
function getLeavesByEmployee($employeeId)
{
    $conn = connectDB();
    $sql = "SELECT l.id, l.employee_id, l.days, l.reason, l.document_name, l.status, l.created_at "
         . "FROM leave_requests l "
         . "WHERE l.employee_id = ? "
         . "ORDER BY l.id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $employeeId);
    $stmt->execute();
    $result = $stmt->get_result();

    $leaves = [];
    while ($row = $result->fetch_assoc()) {
        $leaves[] = $row;
    }

    $stmt->close();
    $conn->close();
    return $leaves;
}

// View one
function getLeaveById($id)
{
    $conn = connectDB();
    $sql = "SELECT l.id, l.employee_id, e.emp_code, e.name AS employee_name, e.user_id, e.supervisor_id, "
         . "l.days, l.reason, l.document_name, l.status, l.created_at "
         . "FROM leave_requests l "
         . "JOIN employees e ON l.employee_id = e.id "
         . "WHERE l.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $leave = $result->fetch_assoc();

    $stmt->close();
    $conn->close();
    return $leave;
}

// Update status
function updateLeaveStatus($id, $status)
{
    $conn = connectDB();
    $stmt = $conn->prepare("UPDATE leave_requests SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $ok = $stmt->execute();

    $stmt->close();
    $conn->close();
    return $ok;
}

// Delete pending
function deleteLeaveRequest($id)
{
    $conn = connectDB();
    $stmt = $conn->prepare("DELETE FROM leave_requests WHERE id = ? AND status = 'Pending'");
    $stmt->bind_param("i", $id);
    $ok = $stmt->execute();
    $affected = $stmt->affected_rows;

    $stmt->close();
    $conn->close();
    return $ok && $affected > 0;
}
?>
