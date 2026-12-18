<?php
require_once __DIR__ . "/model/session.php";
startAppSession();

if (isset($_SESSION["user_id"], $_SESSION["role"])) {
    $role = $_SESSION["role"];
    if ($role === "manager") {
        header("Location: view/manager.php");
        exit();
    } elseif ($role === "supervisor") {
        header("Location: view/supervisor.php");
        exit();
    } elseif ($role === "employee") {
        header("Location: view/employee.php");
        exit();
    }
}

header("Location: view/login.php");
exit();
?>
