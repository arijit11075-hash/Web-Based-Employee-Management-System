<?php
require_once "db.php";

function getTodayAttendance($employeeId)
{
    $conn = connectDB();
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, employee_id, att_date, check_in, check_out, status "
        . "FROM attendance WHERE employee_id = ? AND att_date = CURDATE()"
    );
    mysqli_stmt_bind_param($stmt, "i", $employeeId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $row;
}

function checkInEmployee($employeeId)
{
    $conn = connectDB();
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO attendance (employee_id, att_date, check_in, status) VALUES (?, CURDATE(), CURTIME(), 'Present')"
    );
    mysqli_stmt_bind_param($stmt, "i", $employeeId);
    $ok = mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $ok;
}

function checkOutEmployee($employeeId)
{
    $conn = connectDB();
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE attendance SET check_out = CURTIME() "
        . "WHERE employee_id = ? AND att_date = CURDATE() AND check_out IS NULL"
    );
    mysqli_stmt_bind_param($stmt, "i", $employeeId);
    $ok = mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $ok && $affected > 0;
}

function getAttendanceByEmployee($employeeId)
{
    $conn = connectDB();
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, att_date, check_in, check_out, status "
        . "FROM attendance WHERE employee_id = ? ORDER BY att_date DESC LIMIT 30"
    );
    mysqli_stmt_bind_param($stmt, "i", $employeeId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    return $rows;
}
?>
