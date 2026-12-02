/* ==========================================================
   register.js
   Flow: choose account type -> show matching form -> validate
   -> AuthService.register() (backend later)
   ========================================================== */

const STORAGE_KEY = "cm_university";

// ---------- Selected university (must exist) ----------
let university = null;
try { university = JSON.parse(localStorage.getItem(STORAGE_KEY)); } catch (e) {}
if (!university || !university.id) {
    window.location.href = "universities.html";
}
document.getElementById("universityName").textContent = university ? university.name : "";

// ---------- AuthService: the ONLY place that talks to a backend ----------
const BACKEND_CONNECTED = false;

const AuthService = {
    register: async function (payload) {
        // payload includes universityId so the backend can attach the
        // account to ONE university. The backend must enforce that
        // separation itself; localStorage is not security.
        if (!BACKEND_CONNECTED) {
            return { ok: false, notConnected: true };
        }
        /* Example for later:
        const res = await fetch("/api/auth/register", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(payload)
        });
        return await res.json();
        */
    }
};

// Where each account type will go after signing up (pages not built yet)
const DASHBOARDS = { student: "customer-dashboard.html", vendor: "vendor-dashboard.html" };

// ---------- Form definitions ----------
// To change a form, edit these lists. type: text | email | tel | password | select
const PASSWORD_FIELDS = [
    { id: "password",        label: "Password",         type: "password", required: true, minLength: 8, hint: "At least 8 characters." },
    { id: "confirmPassword", label: "Confirm password", type: "password", required: true, matches: "password" }
];

const FORMS = {
    student: {
        title: "Student registration",
        fields: [
            { id: "fullName",  label: "Full name",        type: "text",  required: true },
            { id: "email",     label: "University email", type: "email", required: true, placeholder: "you@university.edu.gh" },
            { id: "studentId", label: "Student ID number",type: "text",  required: true },
            { id: "phone",     label: "Phone number",     type: "tel",   required: true, placeholder: "e.g. 0241234567" }
        ].concat(PASSWORD_FIELDS)
    },
    vendor: {
        title: "Vendor registration",
        fields: [
            { id: "fullName",     label: "Full name",     type: "text", required: true },
            { id: "businessName", label: "Business name", type: "text", required: true },
            { id: "email",        label: "University email or contact email", type: "email", required: true },
            { id: "studentId",    label: "Student ID number (if applicable)", type: "text", required: false },
            { id: "phone",        label: "Phone number",  type: "tel",  required: true, placeholder: "e.g. 0241234567" },
            { id: "businessCategory", label: "Business category", type: "select", required: true,
              options: ["Electronics", "Fashion", "Food", "Scholastics", "Services", "Events", "Other"] }
        ].concat(PASSWORD_FIELDS)
    }
};

// ---------- Elements ----------
const typeStep = document.getElementById("typeStep");
const formStep = document.getElementById("formStep");
const container = document.getElementById("fieldsContainer");
const form = document.getElementById("registerForm");
const messageBox = document.getElementById("formMessage");
let accountType = null;

// ---------- Build the form ----------
function buildForm(type) {
    accountType = type;
    document.getElementById("formTitle").textContent = FORMS[type].title;
    container.innerHTML = "";
    messageBox.classList.add("d-none");

    FORMS[type].fields.forEach(function (f) {
        const wrap = document.createElement("div");
        wrap.className = "mb-3";

        const label = document.createElement("label");
        label.className = "form-label";
        label.htmlFor = f.id;
        label.textContent = f.label;

        let input;
        if (f.type === "select") {
            input = document.createElement("select");
            input.className = "form-select";
            input.innerHTML = '<option value="">Choose a category</option>';
            f.options.forEach(function (o) {
                const opt = document.createElement("option");
                opt.value = o; opt.textContent = o;
                input.appendChild(opt);
            });
        } else {
            input = document.createElement("input");
            input.type = f.type;
            input.className = "form-control";
            if (f.placeholder) input.placeholder = f.placeholder;
        }
        input.id = f.id;

        const feedback = document.createElement("div");
        feedback.className = "invalid-feedback";

        wrap.append(label, input, feedback);
        if (f.hint) {
            const hint = document.createElement("div");
            hint.className = "form-text";
            hint.textContent = f.hint;
            wrap.appendChild(hint);
        }
        container.appendChild(wrap);
    });

    typeStep.classList.add("d-none");
    formStep.classList.remove("d-none");
}

// ---------- Validation ----------
// Returns an error message, or "" if the field is fine
function validateField(f) {
    const value = document.getElementById(f.id).value.trim();
    const raw = document.getElementById(f.id).value;   // passwords are not trimmed

    if (f.required && (f.type === "password" ? raw === "" : value === "")) {
        return f.label.replace(/ \(.*\)/, "") + " is required.";
    }
    if (value === "" && f.type !== "password") return "";   // optional and empty

    if (f.type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
        return "Please enter a valid email address.";
    }
    if (f.type === "tel" && !/^\+?[0-9\s-]{9,15}$/.test(value)) {
        return "Please enter a valid phone number (9 to 15 digits).";
    }
    if (f.minLength && raw.length < f.minLength) {
        return "Password must be at least " + f.minLength + " characters.";
    }
    if (f.matches && raw !== document.getElementById(f.matches).value) {
        return "Passwords do not match.";
    }
    return "";
}

function showFieldError(id, message) {
    const input = document.getElementById(id);
    input.classList.toggle("is-invalid", message !== "");
    input.parentElement.querySelector(".invalid-feedback").textContent = message;
}

// ---------- Events ----------
document.querySelectorAll(".type-card").forEach(function (card) {
    card.addEventListener("click", function () { buildForm(card.dataset.type); });
});

document.getElementById("backBtn").addEventListener("click", function () {
    formStep.classList.add("d-none");
    typeStep.classList.remove("d-none");
});

// Clear an error as soon as the user starts fixing the field
container.addEventListener("input", function (e) { showFieldError(e.target.id, ""); });

form.addEventListener("submit", async function (e) {
    e.preventDefault();
    messageBox.classList.add("d-none");

    let allValid = true;
    let firstBad = null;
    FORMS[accountType].fields.forEach(function (f) {
        const error = validateField(f);
        showFieldError(f.id, error);
        if (error && !firstBad) firstBad = f.id;
        if (error) allValid = false;
    });
    if (!allValid) { document.getElementById(firstBad).focus(); return; }

    // Build the data a backend will need (passwords are sent, never stored here)
    const payload = { accountType: accountType, universityId: university.id, universityName: university.name };
    FORMS[accountType].fields.forEach(function (f) {
        if (f.id !== "confirmPassword") {
            const el = document.getElementById(f.id);
            payload[f.id] = f.type === "password" ? el.value : el.value.trim();
        }
    });

    const result = await AuthService.register(payload);

    if (result && result.notConnected) {
        messageBox.className = "alert alert-info";
        messageBox.textContent = "Your form is valid and the data is ready for " + university.name +
            ", but no backend is connected yet, so no account was created.";
    } else if (result && result.ok) {
        window.location.href = DASHBOARDS[accountType];
    } else {
        messageBox.className = "alert alert-danger";
        messageBox.textContent = "We couldn't create your account. Please try again.";
    }
    messageBox.scrollIntoView({ behavior: "smooth", block: "center" });
});
