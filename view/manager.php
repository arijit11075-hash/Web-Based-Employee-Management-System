<?php
require_once "../model/session.php";
require_once "../model/userModel.php";
require_once "../model/employeeModel.php";
require_once "../model/leaveModel.php";

requireRole(["manager"], "login.php");

$csrf = getCsrfToken();
$stats = getDashboardStats(null);
$employees = getEmployees();
$supervisors = getSupervisors();
$leaves = getAllLeaves();
$departments = getAllowedDepartments();

$editEmp = null;
if (isset($_GET["edit"])) {
    $editId = (int)$_GET["edit"];
    if ($editId > 0) {
        $editEmp = getEmployeeById($editId);
    }
}

$errors = $_SESSION["errors"] ?? [];
$success = $_SESSION["success"] ?? "";
unset($_SESSION["errors"], $_SESSION["success"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrf); ?>">
    <title>Manager Dashboard - Employee Management System</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="../style.css">
</head>
<body class="dashboard-body" data-role="manager">

    <aside class="sidebar">
        <h2>Manager Panel</h2>
        <div class="supervisor-badge">
            <p class="sup-name"><?php echo htmlspecialchars($_SESSION["name"]); ?></p>
            <p class="sup-email"><?php echo htmlspecialchars($_SESSION["email"]); ?></p>
        </div>
        <ul>
            <li><a href="#dashboard" class="active" data-tab="dashboard">Dashboard</a></li>
            <li><a href="#employees" data-tab="employees">Employees</a></li>
            <li><a href="#leaves" data-tab="leaves">Leave Requests</a></li>
            <li class="logout-item">
                <form action="../controller/authController.php" method="POST">
                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="logout-btn">Logout</button>
                </form>
            </li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION["name"]); ?></h1>
            <p>Manage company employees, supervisors, and leave requests.</p>
        </header>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div id="ajaxMessage" class="alert hidden"></div>

        <!-- Stats Cards Section -->
        <section id="statsBox" class="stats-container">
            <div class="stat-card">
                <h3>Total Employees</h3>
                <p class="stat-number" id="statTotalEmp"><?php echo $stats["total_employees"]; ?></p>
            </div>
            <div class="stat-card">
                <h3>Pending Leave Requests</h3>
                <p class="stat-number" id="statPendingLeaves"><?php echo $stats["pending_leaves"]; ?></p>
            </div>
            <div class="stat-card">
                <h3>Present Today</h3>
                <p class="stat-number" id="statPresentToday"><?php echo $stats["present_today"]; ?></p>
            </div>
        </section>

        <!-- Employee Add/Edit Form + Table -->
        <section id="empBox" class="table-container">
            <div id="empFormPanel" class="form-panel<?php echo $editEmp ? " editing-mode" : ""; ?>">
                <h2><?php echo $editEmp ? "Update Employee (" . htmlspecialchars($editEmp["emp_code"]) . ")" : "Add Employee"; ?></h2>
                <?php if ($editEmp): ?>
                    <p class="edit-hint">Editing <?php echo htmlspecialchars($editEmp["name"]); ?> — change the fields below and click Update Employee.</p>
                <?php endif; ?>
                <form action="../controller/employeeController.php" method="POST" class="form-grid" id="employeeForm">
                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                    <input type="hidden" name="action" value="<?php echo $editEmp ? "update" : "add"; ?>">
                    <?php if ($editEmp): ?>
                        <input type="hidden" name="id" value="<?php echo (int)$editEmp["id"]; ?>">
                    <?php endif; ?>

                    <div class="form-field">
                        <label for="empName">Name</label>
                        <input type="text" id="empName" name="name" placeholder="Full Name"
                               value="<?php echo htmlspecialchars($editEmp["name"] ?? ""); ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="empEmail">Email</label>
                        <input type="email" id="empEmail" name="email" placeholder="name@company.com"
                               value="<?php echo htmlspecialchars($editEmp["email"] ?? ""); ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="empDept">Department</label>
                        <select id="empDept" name="department" required>
                            <option value="">-- Select --</option>
                            <?php foreach ($departments as $dept): ?>
                                <?php $selected = (($editEmp["department"] ?? "") === $dept) ? "selected" : ""; ?>
                                <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo $selected; ?>>
                                    <?php echo htmlspecialchars($dept); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="empSup">Supervisor</label>
                        <select id="empSup" name="supervisor_id">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($supervisors as $sup): ?>
                                <?php $supSel = ((int)($editEmp["supervisor_id"] ?? 0) === (int)$sup["id"]) ? "selected" : ""; ?>
                                <option value="<?php echo (int)$sup["id"]; ?>" <?php echo $supSel; ?>>
                                    <?php echo htmlspecialchars($sup["name"]); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if (!$editEmp): ?>
                        <div class="form-field">
                            <label for="empPass">Initial Password</label>
                            <input type="password" id="empPass" name="password" placeholder="Min 6 characters" required>
                        </div>
                    <?php endif; ?>

                    <div class="form-actions">
                        <button type="submit" class="add-btn"><?php echo $editEmp ? "Update Employee" : "+ Add Employee"; ?></button>
                        <?php if ($editEmp): ?>
                            <a href="manager.php" class="action-btn cancel">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="table-header">
                <h2>Employee List</h2>
                <div class="search-bar">
                    <input type="text" id="empSearch" placeholder="Live search by ID, name, email, or dept...">
                </div>
            </div>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Supervisor</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="empTableBody">
                        <?php if (empty($employees)): ?>
                            <tr><td colspan="6">No employees found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($employees as $emp): ?>
                                <?php $isEditingRow = ($editEmp && (int)$editEmp["id"] === (int)$emp["id"]); ?>
                                <tr class="<?php echo $isEditingRow ? "editing-row" : ""; ?>">
                                    <td><?php echo htmlspecialchars($emp["emp_code"]); ?></td>
                                    <td><?php echo htmlspecialchars($emp["name"]); ?></td>
                                    <td><?php echo htmlspecialchars($emp["email"]); ?></td>
                                    <td><?php echo htmlspecialchars($emp["department"]); ?></td>
                                    <td><?php echo htmlspecialchars($emp["supervisor_name"] ?? "Unassigned"); ?></td>
                                    <td>
                                        <a href="manager.php?edit=<?php echo (int)$emp["id"]; ?>#empFormPanel" class="action-btn edit">Edit</a>
                                        <form action="../controller/employeeController.php" method="POST" class="inline-form"
                                              onsubmit="return confirm('Delete this employee?');">
                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$emp["id"]; ?>">
                                            <button type="submit" class="action-btn delete">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Leave Requests Section -->
        <section id="leaveBox" class="table-container hidden">
            <div class="table-header">
                <h2>Leave Requests</h2>
            </div>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Days</th>
                            <th>Reason</th>
                            <th>Document</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="leaveTableBody">
                        <?php if (empty($leaves)): ?>
                            <tr><td colspan="7">No leave requests found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($leaves as $lv): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($lv["employee_name"]); ?></td>
                                    <td><?php echo htmlspecialchars($lv["department"]); ?></td>
                                    <td><?php echo (int)$lv["days"]; ?> Day(s)</td>
                                    <td><?php echo htmlspecialchars($lv["reason"]); ?></td>
                                    <td><?php echo $lv["document_name"] ? htmlspecialchars($lv["document_name"]) : "None"; ?></td>
                                    <td class="leave-status">
                                        <span class="badge badge-<?php echo strtolower($lv["status"]); ?>">
                                            <?php echo htmlspecialchars($lv["status"]); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form action="../controller/leaveController.php" method="POST"
                                              class="inline-form leave-action-form"
                                              data-leave-id="<?php echo (int)$lv["id"]; ?>"
                                              data-status="Approved">
                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="id" value="<?php echo (int)$lv["id"]; ?>">
                                            <button type="submit" class="action-btn edit">Approve</button>
                                        </form>
                                        <form action="../controller/leaveController.php" method="POST"
                                              class="inline-form leave-action-form"
                                              data-leave-id="<?php echo (int)$lv["id"]; ?>"
                                              data-status="Rejected">
                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="id" value="<?php echo (int)$lv["id"]; ?>">
                                            <button type="submit" class="action-btn delete">Reject</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script src="../script.js"></script>
</body>
</html>
