/* ==========================================================
   login.js
   Part A: shared helpers   Part B: AuthService (backend later)
   Part C: page behaviour
   ========================================================== */

const STORAGE_KEY = "cm_university";

// ---------- A. Read the selected university ----------
function getSelectedUniversity() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY));
    } catch (e) {
        return null;
    }
}

// Users must choose a university first
const university = getSelectedUniversity();
if (!university || !university.id) {
    window.location.href = "universities.html";
}

// ---------- B. AuthService: the ONLY place that talks to a backend ----------
// When your backend exists, set BACKEND_CONNECTED = true and fill in fetch().
const BACKEND_CONNECTED = false;

const AuthService = {
    login: async function (credentials) {
        // credentials = { email, password, universityId }
        if (!BACKEND_CONNECTED) {
            return { ok: false, notConnected: true };
        }
        /* Example for later:
        const res = await fetch("/api/auth/login", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(credentials)
        });
        return await res.json();   // should include accountType: "student" | "vendor"
        */
    }
};

// Where users will go after logging in (pages not built yet)
const DASHBOARDS = { student: "customer-dashboard.html", vendor: "vendor-dashboard.html" };

// ---------- C. Page behaviour ----------
const form = document.getElementById("loginForm");
const messageBox = document.getElementById("formMessage");

if (university) {
    document.getElementById("universityName").textContent = university.name;
}

function showMessage(type, text) {
    messageBox.className = "alert alert-" + type;
    messageBox.textContent = text;
}

function setError(input, message) {
    input.classList.toggle("is-invalid", Boolean(message));
    input.nextElementSibling.textContent = message || "";
}

form.addEventListener("submit", async function (e) {
    e.preventDefault();
    messageBox.classList.add("d-none");

    const email = document.getElementById("email");
    const password = document.getElementById("password");
    let valid = true;

    if (email.value.trim() === "") {
        setError(email, "Email is required."); valid = false;
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
        setError(email, "Please enter a valid email address."); valid = false;
    } else { setError(email, ""); }

    if (password.value === "") {
        setError(password, "Password is required."); valid = false;
    } else { setError(password, ""); }

    if (!valid) return;

    const result = await AuthService.login({
        email: email.value.trim(),
        password: password.value,
        universityId: university.id      // backend must check the user belongs to this university
    });

    if (result && result.notConnected) {
        showMessage("info", "Your details look valid, but no backend is connected yet, so no one was logged in.");
    } else if (result && result.ok) {
        window.location.href = DASHBOARDS[result.accountType] || DASHBOARDS.student;
    } else {
        showMessage("danger", "Login failed. Please check your details and try again.");
    }
});

document.getElementById("forgotLink").addEventListener("click", function (e) {
    e.preventDefault();
    showMessage("info", "Password reset needs a backend (to email a reset link) and is not available yet.");
});
