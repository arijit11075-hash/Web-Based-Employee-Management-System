<?php
require_once "../model/session.php";
require_once "../model/employeeModel.php";
require_once "../model/leaveModel.php";
require_once "../model/attendanceModel.php";

requireRole(["employee"], "login.php");

$csrf = getCsrfToken();
$userId = (int)$_SESSION["user_id"];
$emp = getEmployeeByUserId($userId);

$todayAtt = $emp ? getTodayAttendance((int)$emp["id"]) : null;
$attendanceList = $emp ? getAttendanceByEmployee((int)$emp["id"]) : [];
$myLeaves = $emp ? getLeavesByEmployee((int)$emp["id"]) : [];

$pendingCount = 0;
foreach ($myLeaves as $lv) {
    if ($lv["status"] === "Pending") {
        $pendingCount++;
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
    <title>Employee Dashboard - Employee Management System</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="../style.css">
</head>
<body class="dashboard-body" data-role="employee">

    <aside class="sidebar">
        <h2>Employee Panel</h2>
        <div class="supervisor-badge">
            <p class="sup-name"><?php echo htmlspecialchars($emp["name"] ?? $_SESSION["name"]); ?></p>
            <p class="sup-email"><?php echo htmlspecialchars($emp["emp_code"] ?? ""); ?></p>
        </div>
        <ul>
            <li><a href="#dashboard" class="active" data-tab="dashboard">Profile</a></li>
            <li><a href="#attendance" data-tab="attendance">Attendance</a></li>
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
            <h1>Welcome, <?php echo htmlspecialchars($emp["name"] ?? $_SESSION["name"]); ?></h1>
            <p>View your profile, record attendance, and apply for leave.</p>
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

        <?php if (!$emp): ?>
            <div class="alert alert-error">Employee profile record not found. Please contact your manager.</div>
        <?php else: ?>
            <!-- Profile & Quick Stats -->
            <section id="statsBox" class="stats-container">
                <div class="stat-card">
                    <h3>Employee ID</h3>
                    <p class="stat-text"><?php echo htmlspecialchars($emp["emp_code"]); ?></p>
                    <span class="stat-subtext"><?php echo htmlspecialchars($emp["email"]); ?></span>
                </div>
                <div class="stat-card">
                    <h3>Department</h3>
                    <p class="stat-text"><?php echo htmlspecialchars($emp["department"]); ?></p>
                    <span class="stat-subtext">
                        Supervisor: <?php echo htmlspecialchars($emp["supervisor_name"] ?? "Unassigned"); ?>
                    </span>
                </div>
                <div class="stat-card">
                    <h3>Today's Attendance</h3>
                    <p class="stat-text">
                        <?php
                        if (!$todayAtt) {
                            echo "Not Checked In";
                        } elseif ($todayAtt["check_out"] === null) {
                            echo "Checked In (" . htmlspecialchars($todayAtt["check_in"]) . ")";
                        } else {
                            echo "Completed";
                        }
                        ?>
                    </p>
                </div>
                <div class="stat-card">
                    <h3>My Pending Leaves</h3>
                    <p class="stat-number"><?php echo $pendingCount; ?></p>
                </div>
            </section>

            <!-- Attendance Section -->
            <section id="attendanceBox" class="table-container">
                <div class="table-header">
                    <h2>Attendance Tracking</h2>
                    <div>
                        <?php if (!$todayAtt): ?>
                            <form action="../controller/attendanceController.php" method="POST" class="inline-form">
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                                <input type="hidden" name="action" value="checkin">
                                <button type="submit" class="add-btn">Check In Today</button>
                            </form>
                        <?php elseif ($todayAtt["check_out"] === null): ?>
                            <form action="../controller/attendanceController.php" method="POST" class="inline-form">
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                                <input type="hidden" name="action" value="checkout">
                                <button type="submit" class="action-btn delete">Check Out Now</button>
                            </form>
                        <?php else: ?>
                            <span class="badge badge-approved">Completed Today</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($attendanceList)): ?>
                                <tr><td colspan="4">No attendance records yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($attendanceList as $att): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($att["att_date"]); ?></td>
                                        <td><?php echo htmlspecialchars($att["check_in"]); ?></td>
                                        <td><?php echo $att["check_out"] ? htmlspecialchars($att["check_out"]) : "—"; ?></td>
                                        <td><span class="badge badge-approved"><?php echo htmlspecialchars($att["status"]); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Leave Application + History -->
            <section id="leaveBox" class="table-container hidden">
                <div class="form-panel">
                    <h2>Apply for Leave</h2>
                    <form action="../controller/leaveController.php" method="POST" enctype="multipart/form-data" class="form-grid">
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                        <input type="hidden" name="action" value="apply">

                        <div class="form-field">
                            <label for="leaveDays">Days (1 to 30)</label>
                            <input type="number" id="leaveDays" name="days" min="1" max="30" required>
                        </div>

                        <div class="form-field">
                            <label for="leaveReason">Reason</label>
                            <input type="text" id="leaveReason" name="reason" placeholder="Short reason (5-200 chars)" required>
                        </div>

                        <div class="form-field">
                            <label for="leaveDoc">Supporting Document (optional: PDF, JPG, PNG, max 2 MB)</label>
                            <input type="file" id="leaveDoc" name="document" accept=".pdf,.jpg,.jpeg,.png">
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="add-btn">Submit Leave Request</button>
                        </div>
                    </form>
                </div>

                <div class="table-header">
                    <h2>My Leave Requests</h2>
                </div>
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Days</th>
                                <th>Reason</th>
                                <th>Document</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($myLeaves)): ?>
                                <tr><td colspan="5">You have not submitted any leave requests.</td></tr>
                            <?php else: ?>
                                <?php foreach ($myLeaves as $lv): ?>
                                    <tr>
                                        <td><?php echo (int)$lv["days"]; ?> Day(s)</td>
                                        <td><?php echo htmlspecialchars($lv["reason"]); ?></td>
                                        <td><?php echo $lv["document_name"] ? htmlspecialchars($lv["document_name"]) : "None"; ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo strtolower($lv["status"]); ?>">
                                                <?php echo htmlspecialchars($lv["status"]); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($lv["status"] === "Pending"): ?>
                                                <form action="../controller/leaveController.php" method="POST" class="inline-form"
                                                      onsubmit="return confirm('Cancel this leave request?');">
                                                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo (int)$lv["id"]; ?>">
                                                    <button type="submit" class="action-btn delete">Cancel</button>
                                                </form>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <script src="../script.js"></script>
</body>
</html>
