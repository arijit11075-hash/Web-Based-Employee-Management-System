<?php
require_once "db.php";

function getUserByEmail($email)
{
    $conn = connectDB();
    $stmt = mysqli_prepare($conn, "SELECT id, name, email, password, role FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    return $user;
}

function getUserById($id)
{
    $conn = connectDB();
    $stmt = mysqli_prepare($conn, "SELECT id, name, email, role FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    return $user;
}

function checkLogin($email, $password, $role)
{
    $user = getUserByEmail($email);
    if (!$user) {
        return null;
    }
    if ($user["role"] !== $role) {
        return null;
    }
    if (!password_verify($password, $user["password"])) {
        return null;
    }

    // Do not return the password hash outside this function
    return [
        "id"    => (int)$user["id"],
        "name"  => $user["name"],
        "email" => $user["email"],
        "role"  => $user["role"]
    ];
}

function emailExists($email, $excludeUserId = 0)
{
    $conn = connectDB();
    if ($excludeUserId > 0) {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "si", $email, $excludeUserId);
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    return $row !== null;
}

function getSupervisors()
{
    $conn = connectDB();
    $result = mysqli_query($conn, "SELECT id, name, email FROM users WHERE role = 'supervisor' ORDER BY name ASC");
    $supervisors = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $supervisors[] = $row;
    }

    mysqli_close($conn);
    return $supervisors;
}
?>
