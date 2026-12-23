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
