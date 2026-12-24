<?php
require_once "db.php";

// Today's attendance
function getTodayAttendance($employeeId)
{
    $conn = connectDB();
    $stmt = $conn->prepare(
        "SELECT id, employee_id, att_date, check_in, check_out, status "
        . "FROM attendance WHERE employee_id = ? AND att_date = CURDATE()"
    );
    $stmt->bind_param("i", $employeeId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $stmt->close();
    $conn->close();
    return $row;
}

// Check in
function checkInEmployee($employeeId)
{
    $conn = connectDB();
    $stmt = $conn->prepare(
        "INSERT INTO attendance (employee_id, att_date, check_in, status) VALUES (?, CURDATE(), CURTIME(), 'Present')"
    );
    $stmt->bind_param("i", $employeeId);
    $ok = $stmt->execute();

    $stmt->close();
    $conn->close();
    return $ok;
}

// Check out
function checkOutEmployee($employeeId)
{
    $conn = connectDB();
    $stmt = $conn->prepare(
        "UPDATE attendance SET check_out = CURTIME() "
        . "WHERE employee_id = ? AND att_date = CURDATE() AND check_out IS NULL"
    );
    $stmt->bind_param("i", $employeeId);
    $ok = $stmt->execute();
    $affected = $stmt->affected_rows;

    $stmt->close();
    $conn->close();
    return $ok && $affected > 0;
}

// Recent attendance history
function getAttendanceByEmployee($employeeId)
{
    $conn = connectDB();
    $stmt = $conn->prepare(
        "SELECT id, att_date, check_in, check_out, status "
        . "FROM attendance WHERE employee_id = ? ORDER BY att_date DESC LIMIT 30"
    );
    $stmt->bind_param("i", $employeeId);
    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    $stmt->close();
    $conn->close();
    return $rows;
}
?>
