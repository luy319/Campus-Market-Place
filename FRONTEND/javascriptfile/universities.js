/* ==========================================================
   universities.js
   - Renders university cards
   - Search filtering
   - Saves the chosen university to localStorage
   ----------------------------------------------------------
   TO ADD A UNIVERSITY: add one object to the UNIVERSITIES
   array below. Set featured: true to show it on first load.
   Every university needs a UNIQUE id (lowercase-with-dashes).

   NOTE: localStorage is for front-end demonstration only.
   Real university restrictions must be enforced by the backend.
   ========================================================== */

const STORAGE_KEY = "cm_university";   // same key is read by login.js and register.js

const UNIVERSITIES = [
    // ----- Featured (the initial ten) -----
    { id: "ashesi",  name: "Ashesi University",                                  initials: "AU",    featured: true },
    { id: "ug",      name: "University of Ghana",                                initials: "UG",    featured: true },
    { id: "knust",   name: "Kwame Nkrumah University of Science and Technology", initials: "KNUST", featured: true },
    { id: "ucc",     name: "University of Cape Coast",                           initials: "UCC",   featured: true },
    { id: "upsa",    name: "University of Professional Studies, Accra",          initials: "UPSA",  featured: true },
    { id: "acity",   name: "Academic City University",                           initials: "ACU",   featured: true },
    { id: "central", name: "Central University",                                 initials: "CU",    featured: true },
    { id: "uew",     name: "University of Education, Winneba",                   initials: "UEW",   featured: true },
    { id: "gctu",    name: "Ghana Communication Technology University",          initials: "GCTU",  featured: true },
    { id: "uds",     name: "University for Development Studies",                 initials: "UDS",   featured: true },

    // ----- Extra examples: only shown under "View All" or in search -----
    { id: "gimpa",   name: "Ghana Institute of Management and Public Administration", initials: "GIMPA", featured: false },
    { id: "uhas",    name: "University of Health and Allied Sciences",           initials: "UHAS",  featured: false },
    { id: "umat",    name: "University of Mines and Technology",                 initials: "UMaT",  featured: false },
    { id: "vvu",     name: "Valley View University",                             initials: "VVU",   featured: false },
    { id: "mug",     name: "Methodist University Ghana",                         initials: "MUG",   featured: false }
];

// Card colours (teal family plus accents), picked by position in the list.
const COLORS = ["#087F80", "#14545B", "#176B75", "#C2571A", "#6A4C93", "#2E7D32", "#B23A48", "#1D6FA5"];

// ---------- Page elements ----------
const grid = document.getElementById("universityGrid");
const searchInput = document.getElementById("universitySearch");
const noResults = document.getElementById("noResults");
const viewAllBtn = document.getElementById("viewAllBtn");
const listHeading = document.getElementById("listHeading");

let showAll = false;   // false = featured only, true = full directory

// ---------- Rendering ----------
function renderCards(list) {
    grid.innerHTML = "";
    list.forEach(function (uni) {
        const colour = COLORS[UNIVERSITIES.indexOf(uni) % COLORS.length];

        const col = document.createElement("div");
        col.className = "col-12 col-sm-6 col-lg-4 col-xl-3";
        col.innerHTML =
            '<div class="uni-card">' +
                '<div class="uni-initials" style="background-color:' + colour + '"></div>' +
                '<h3></h3>' +
                '<button type="button" class="btn btn-teal">Select University</button>' +
            '</div>';
        // textContent keeps names from being treated as HTML
        col.querySelector(".uni-initials").textContent = uni.initials;
        col.querySelector("h3").textContent = uni.name;
        col.querySelector("button").addEventListener("click", function () {
            selectUniversity(uni);
        });
        grid.appendChild(col);
    });
}

// Decide which universities to show based on search text and "View All"
function updateList() {
    const query = searchInput.value.trim().toLowerCase();
    let list;

    if (query) {
        // Searching always looks through the whole directory
        list = UNIVERSITIES.filter(function (u) {
            return u.name.toLowerCase().includes(query) || u.initials.toLowerCase().includes(query);
        });
        listHeading.textContent = "Search Results";
    } else if (showAll) {
        list = UNIVERSITIES;
        listHeading.textContent = "All Universities";
    } else {
        list = UNIVERSITIES.filter(function (u) { return u.featured; });
        listHeading.textContent = "Featured Universities";
    }

    renderCards(list);
    noResults.classList.toggle("d-none", list.length > 0);
}

// ---------- Selecting a university ----------
function selectUniversity(uni) {
    // Save ID and name so every other page can read them
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ id: uni.id, name: uni.name }));
    window.location.href = "login.html";
}

// ---------- Events ----------
searchInput.addEventListener("input", updateList);

viewAllBtn.addEventListener("click", function () {
    showAll = !showAll;
    viewAllBtn.textContent = showAll ? "Show Featured Only" : "View All Universities";
    searchInput.value = "";
    updateList();
});

// ---------- Request-a-university form ----------
// BACKEND NEEDED: nothing is sent anywhere yet. Later, POST this to your API.
const requestForm = document.getElementById("requestForm");
requestForm.addEventListener("submit", function (e) {
    e.preventDefault();
    const nameField = document.getElementById("reqName");
    const emailField = document.getElementById("reqEmail");
    const msg = document.getElementById("requestMessage");

    const nameOk = nameField.value.trim() !== "";
    const emailOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailField.value.trim());
    nameField.classList.toggle("is-invalid", !nameOk);
    emailField.classList.toggle("is-invalid", !emailOk);
    if (!nameOk || !emailOk) return;

    msg.textContent = "Your request is valid, but sending requests needs a backend, " +
                      "so it has NOT been delivered yet.";
    msg.classList.remove("d-none");
    requestForm.reset();
});

// Prefill the request form with whatever the user searched for
document.getElementById("requestModal").addEventListener("show.bs.modal", function () {
    document.getElementById("reqName").value = searchInput.value.trim();
    document.getElementById("requestMessage").classList.add("d-none");
});

updateList();   // first render
