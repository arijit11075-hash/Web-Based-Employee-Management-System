// Read CSRF token and role rendered by PHP view
var csrfMeta = document.querySelector("meta[name='csrf-token']");
var csrfToken = csrfMeta ? csrfMeta.getAttribute("content") : "";
var currentRole = document.body ? document.body.getAttribute("data-role") : "";

// ---------- Helper functions ----------
function showError(input, errorId, message) {
    if (input) {
        input.classList.add("errorBorder");
        input.classList.remove("successBorder");
    }
    var errBox = document.getElementById(errorId);
    if (errBox) {
        errBox.textContent = message;
    }
}

function showSuccess(input, errorId) {
    if (input) {
        input.classList.remove("errorBorder");
        input.classList.add("successBorder");
    }
    var errBox = document.getElementById(errorId);
    if (errBox) {
        errBox.textContent = "";
    }
}

function showAjaxBanner(message, isError) {
    var box = document.getElementById("ajaxMessage");
    if (!box) return;
    box.textContent = message;
    box.classList.remove("hidden", "alert-error", "alert-success");
    box.classList.add(isError ? "alert-error" : "alert-success");
}

// ---------- Client-side login validation (server always validates again) ----------
var loginForm = document.getElementById("loginForm");
if (loginForm) {
    loginForm.addEventListener("submit", function (e) {
        var emailInput = document.getElementById("email");
        var passInput = document.getElementById("password");
        var email = emailInput ? emailInput.value.trim() : "";
        var password = passInput ? passInput.value : "";
        var valid = true;

        if (email === "") {
            showError(emailInput, "emailError", "Email is required.");
            valid = false;
        } else if (email.indexOf("@") === -1 || email.indexOf(".") === -1) {
            showError(emailInput, "emailError", "Please enter a valid email address.");
            valid = false;
        } else {
            showSuccess(emailInput, "emailError");
        }

        if (password === "") {
            showError(passInput, "passwordError", "Password is required.");
            valid = false;
        } else if (password.length < 6) {
            showError(passInput, "passwordError", "Password must be at least 6 characters.");
            valid = false;
        } else {
            showSuccess(passInput, "passwordError");
        }

        if (!valid) {
            e.preventDefault();
        }
    });
}

// ---------- Sidebar tab switching ----------
function activateTab(tabName) {
    var links = document.querySelectorAll(".sidebar ul li a[data-tab]");
    for (var i = 0; i < links.length; i++) {
        if (links[i].getAttribute("data-tab") === tabName) {
            links[i].classList.add("active");
        } else {
            links[i].classList.remove("active");
        }
    }

    var stats = document.getElementById("statsBox");
    var emp = document.getElementById("empBox");
    var attendance = document.getElementById("attendanceBox");
    var leave = document.getElementById("leaveBox");

    if (tabName === "dashboard") {
        if (stats) stats.classList.remove("hidden");
        if (emp) emp.classList.remove("hidden");
        if (attendance) attendance.classList.remove("hidden");
        if (leave) leave.classList.add("hidden");
    } else if (tabName === "employees") {
        if (stats) stats.classList.add("hidden");
        if (emp) emp.classList.remove("hidden");
        if (leave) leave.classList.add("hidden");
    } else if (tabName === "attendance") {
        if (stats) stats.classList.add("hidden");
        if (attendance) attendance.classList.remove("hidden");
        if (leave) leave.classList.add("hidden");
    } else if (tabName === "leaves") {
        if (stats) stats.classList.add("hidden");
        if (emp) emp.classList.add("hidden");
        if (attendance) attendance.classList.add("hidden");
        if (leave) leave.classList.remove("hidden");
    }
}

var tabLinks = document.querySelectorAll(".sidebar ul li a[data-tab]");
for (var t = 0; t < tabLinks.length; t++) {
    tabLinks[t].addEventListener("click", function (e) {
        e.preventDefault();
        var name = this.getAttribute("data-tab");
        activateTab(name);
    });
}

// Open the tab matching URL hash (for example after redirect to #leaves)
if (tabLinks.length > 0 && window.location.hash) {
    var hashTab = window.location.hash.substring(1);
    if (hashTab === "dashboard" || hashTab === "employees" || hashTab === "leaves" || hashTab === "attendance") {
        activateTab(hashTab);
    }
}

// Highlight and focus the employee form when in edit mode (?edit=ID)
var empFormPanel = document.getElementById("empFormPanel");
if (empFormPanel && empFormPanel.classList.contains("editing-mode")) {
    empFormPanel.scrollIntoView({ behavior: "smooth", block: "center" });
    var empNameInput = document.getElementById("empName");
    if (empNameInput) {
        empNameInput.focus();
    }
}

// ---------- AJAX live employee search (safe DOM with createElement + textContent) ----------
function renderEmployees(employees) {
    var tbody = document.getElementById("empTableBody");
    if (!tbody) return;

    tbody.innerHTML = "";
    var isManager = currentRole === "manager";
    var colCount = isManager ? 6 : 5;

    if (employees.length === 0) {
        var emptyTr = document.createElement("tr");
        var emptyTd = document.createElement("td");
        emptyTd.setAttribute("colspan", String(colCount));
        emptyTd.textContent = "No employees found.";
        emptyTr.appendChild(emptyTd);
        tbody.appendChild(emptyTr);
        return;
    }

    employees.forEach(function (emp) {
        var tr = document.createElement("tr");
        var fields = [emp.emp_code, emp.name, emp.email, emp.department];
        if (isManager) {
            fields.push(emp.supervisor_name ? emp.supervisor_name : "Unassigned");
        }

        fields.forEach(function (value) {
            var td = document.createElement("td");
            td.textContent = value;
            tr.appendChild(td);
        });

        var actionTd = document.createElement("td");

        var editLink = document.createElement("a");
        editLink.className = "action-btn edit";
        editLink.href = (isManager ? "manager.php" : "supervisor.php") + "?edit=" + Number(emp.id) + "#empFormPanel";
        editLink.textContent = "Edit";
        actionTd.appendChild(editLink);

        var delForm = document.createElement("form");
        delForm.action = "../controller/employeeController.php";
        delForm.method = "POST";
        delForm.className = "inline-form";
        delForm.addEventListener("submit", function (e) {
            if (!confirm("Delete this employee?")) {
                e.preventDefault();
            }
        });

        var csrfInput = document.createElement("input");
        csrfInput.type = "hidden";
        csrfInput.name = "csrf";
        csrfInput.value = csrfToken;
        delForm.appendChild(csrfInput);

        var actionInput = document.createElement("input");
        actionInput.type = "hidden";
        actionInput.name = "action";
        actionInput.value = "delete";
        delForm.appendChild(actionInput);

        var idInput = document.createElement("input");
        idInput.type = "hidden";
        idInput.name = "id";
        idInput.value = String(emp.id);
        delForm.appendChild(idInput);

        var delBtn = document.createElement("button");
        delBtn.type = "submit";
        delBtn.className = "action-btn delete";
        delBtn.textContent = "Delete";
        delForm.appendChild(delBtn);

        actionTd.appendChild(delForm);
        tr.appendChild(actionTd);
        tbody.appendChild(tr);
    });
}

var empSearch = document.getElementById("empSearch");
if (empSearch) {
    empSearch.addEventListener("keyup", async function () {
        var q = empSearch.value.trim();
        try {
            var res = await fetch("../api/employees.php?q=" + encodeURIComponent(q));
            if (!res.ok) {
                showAjaxBanner("Search failed (HTTP " + res.status + ").", true);
                return;
            }
            var data = await res.json();
            renderEmployees(data);
        } catch (err) {
            showAjaxBanner("Network error while searching employees.", true);
        }
    });
}

// ---------- AJAX leave Approve / Reject (JSON PUT to api/leaves.php) ----------
var leaveForms = document.querySelectorAll(".leave-action-form");
for (var l = 0; l < leaveForms.length; l++) {
    leaveForms[l].addEventListener("submit", async function (e) {
        e.preventDefault();

        var leaveId = this.getAttribute("data-leave-id");
        var newStatus = this.getAttribute("data-status");
        var row = this.closest("tr");

        try {
            var res = await fetch("../api/leaves.php?id=" + encodeURIComponent(leaveId), {
                method: "PUT",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": csrfToken
                },
                body: JSON.stringify({ status: newStatus })
            });

            var data = await res.json();
            if (!res.ok) {
                showAjaxBanner(data.error ? data.error : "Could not update leave status.", true);
                return;
            }

            if (row) {
                var statusCell = row.querySelector(".leave-status");
                if (statusCell) {
                    statusCell.innerHTML = "";
                    var badge = document.createElement("span");
                    badge.className = "badge badge-" + data.status.toLowerCase();
                    badge.textContent = data.status;
                    statusCell.appendChild(badge);
                }
            }

            var pendingCard = document.getElementById("statPendingLeaves");
            if (pendingCard && typeof data.pending_leaves === "number") {
                pendingCard.textContent = String(data.pending_leaves);
            }

            showAjaxBanner("Leave request marked as " + data.status + ".", false);
        } catch (err) {
            showAjaxBanner("Network error while updating leave request.", true);
        }
    });
}
