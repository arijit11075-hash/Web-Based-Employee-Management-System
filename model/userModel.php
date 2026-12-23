<?php
require_once "db.php";

function getUserByEmail($email)
{
    $conn = connectDB();
    $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    $stmt->close();
    $conn->close();

    return $user;
}

function getUserById($id)
{
    $conn = connectDB();
    $stmt = $conn->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    $stmt->close();
    $conn->close();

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

    // Exclude password hash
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
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $email, $excludeUserId);
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $stmt->close();
    $conn->close();

    return $row !== null;
}

function getSupervisors()
{
    $conn = connectDB();
    $result = $conn->query("SELECT id, name, email FROM users WHERE role = 'supervisor' ORDER BY name ASC");
    $supervisors = [];
    while ($row = $result->fetch_assoc()) {
        $supervisors[] = $row;
    }

    $conn->close();
    return $supervisors;
}
?>
