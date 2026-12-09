/* =====================================================================
   plans.js  -  Membership plans page (plans.html)
   ---------------------------------------------------------------------
   Part III (still used):
   1. The object type "Plan" (constructor function).
   2. The array "plans" with our 6 real plans.
   3. Two functions that show the array in the table:
         addPlanRow()  - adds ONE row for ONE plan
         showPlans()   - clears the table and calls addPlanRow() for each plan

   Part IV (new):
   4. The "Search Plans" and "Add a Plan" forms now go to PHP
      (search.php and manage.php), so they no longer need JavaScript here.
   5. validateRegistration() checks the REGISTRATION form (our biggest form)
      BEFORE it is sent to register.php. It uses 4 kinds of checks:
         a) required fields        - nothing important is empty
         b) regular expressions    - name, email, phone, password
         c) length and range       - name length, age 14-90, notes <= 300,
                                     start date within 3 months
         d) logical checks         - the two passwords are the same,
                                     the Student plan is for ages 16-30
      Each message is shown in red under its own field.
   ===================================================================== */


/* ---------- 1. OBJECT TYPE: Plan (constructor function) ----------
   "new Plan(...)" creates a new object with these properties.
   this.xxx = the property of the new object.                         */
function Plan(category, name, months, price, classes, ptSessions) {
    this.category = category;       // "Standard", "Student" or "Visitor"
    this.name = name;               // name of the plan, e.g. "Monthly"
    this.months = months;           // how long the plan is (0 = one day only)
    this.price = price;             // price in Omani Rial (OMR)
    this.classes = classes;         // true = group classes are included
    this.ptSessions = ptSessions;   // free personal training sessions

    // a METHOD (a function inside the object): the length as text
    this.durationText = function () {
        if (this.months == 0) {
            return "1 day";
        } else if (this.months == 1) {
            return "1 month";
        } else {
            return this.months + " months";
        }
    };

    // a METHOD: the price for one month (rounded to 2 decimals)
    this.pricePerMonth = function () {
        if (this.months == 0) {
            return "-";                               // a day pass has no monthly price
        }
        return (this.price / this.months).toFixed(2);
    };
}


/* ---------- 2. ARRAY of Plan objects (our real plans) ---------- */
var plans = [
    new Plan("Standard", "Monthly", 1, 20, true, 0),
    new Plan("Standard", "Quarter", 3, 55, true, 1),
    new Plan("Standard", "Half Year", 6, 100, true, 2),
    new Plan("Standard", "Yearly", 12, 180, true, 4),
    new Plan("Student", "Student Monthly", 1, 15, true, 0),
    new Plan("Visitor", "Day Pass", 0, 3, false, 0)
];


/* ---------- 3a. FUNCTION 1: add ONE row to the table ----------
   plan   = one Plan object
   number = the row number shown in the first column               */
function addPlanRow(plan, number) {
    // the <tbody> of the empty table in plans.html
    var tableBody = document.getElementById("plansBody");

    // insertRow() adds a new <tr> at the end of the table body
    var row = tableBody.insertRow();

    // insertCell() adds a new <td> to the row; we fill each one with text
    row.insertCell().textContent = number;
    row.insertCell().textContent = plan.category;

    // the plan name is bold: we make a <strong> element and put it in the cell
    var nameCell = row.insertCell();
    var bold = document.createElement("strong");
    bold.textContent = plan.name;
    nameCell.appendChild(bold);

    row.insertCell().textContent = plan.durationText();

    // price in orange-brown (Bootstrap class "text-warning-emphasis")
    var priceCell = row.insertCell();
    priceCell.textContent = plan.price.toFixed(2);
    priceCell.className = "fw-bold text-warning-emphasis";

    row.insertCell().textContent = plan.pricePerMonth();

    // group classes: a green "Yes" badge or a grey "No" badge
    var classesCell = row.insertCell();
    if (plan.classes == true) {
        classesCell.innerHTML = '<span class="badge text-bg-success">Yes</span>';
    } else {
        classesCell.innerHTML = '<span class="badge text-bg-secondary">No</span>';
    }

    // personal training: "-" when there are no free sessions
    if (plan.ptSessions == 0) {
        row.insertCell().textContent = "-";
    } else {
        row.insertCell().textContent = plan.ptSessions + " session(s)";
    }
}


/* ---------- 3b. FUNCTION 2: show a whole list of plans ----------
   list = an array of Plan objects (all plans, or only search results) */
function showPlans(list) {
    var tableBody = document.getElementById("plansBody");

    // remove the old rows first, so rows are not shown twice
    tableBody.innerHTML = "";

    // nothing found: show one row with a message across all 8 columns
    if (list.length == 0) {
        var row = tableBody.insertRow();
        var cell = row.insertCell();
        cell.colSpan = 8;
        cell.className = "text-center text-danger py-3";
        cell.textContent = "No plans match your search.";
    }

    // a for loop: call addPlanRow() for every plan in the list
    for (var i = 0; i < list.length; i++) {
        addPlanRow(list[i], i + 1);
    }

    // update the small counter under the table
    document.getElementById("planCount").textContent =
        "Showing " + list.length + " of " + plans.length + " plans";
}


/* =====================================================================
   PART IV: validateRegistration() - checks the registration form
   ===================================================================== */

// the patterns (regular expressions) used below
var regNamePattern  = /^[A-Za-z\u0621-\u064A]{2,}( [A-Za-z\u0621-\u064A]{2,}){1,4}$/;   // 2 to 5 words, English or Arabic letters only
var regEmailPattern = /^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/;
var regPhonePattern = /^[79]\d{7}$/;                     // Omani mobile: 7 or 9, then 7 digits
var hasLetter = /[A-Za-z]/;                              // the password needs a letter ...
var hasDigit  = /[0-9]/;                                 // ... and a digit

// show (or remove) the red message of ONE field
// field   = the input, select, or the box around a group of radio buttons
// message = "" when the field is correct
function setFieldError(field, message) {
    // the message box is the .invalid-feedback inside the same column
    var box = field.closest("[class*='col-'], .form-check").querySelector(".invalid-feedback");
    if (message == "") {
        field.classList.remove("is-invalid");
        field.classList.add("is-valid");
    } else {
        field.classList.remove("is-valid");
        field.classList.add("is-invalid");
        if (box != null) {
            box.textContent = message;
        }
    }
}

// the age in full years from a date of birth like "2003-09-30"
function ageFrom(dateText) {
    var birth = new Date(dateText + "T00:00:00");          // midnight in our time zone
    var today = new Date();
    var age = today.getFullYear() - birth.getFullYear();
    // not had the birthday yet this year? then one year less
    var monthDiff = today.getMonth() - birth.getMonth();
    if (monthDiff < 0 || (monthDiff == 0 && today.getDate() < birth.getDate())) {
        age--;
    }
    return age;
}

// THE VALIDATION FUNCTION: returns true when every field is correct
function validateRegistration() {
    var errors = 0;                                       // how many fields are wrong
    var first = null;                                     // the first wrong field (we move the cursor there)

    // a small helper: check one field and count the errors
    function check(field, message) {
        setFieldError(field, message);
        if (message != "") {
            errors++;
            if (first == null) {
                first = field;
            }
        }
    }

    // ---- 1. full name: required + length + pattern ----
    var name = document.getElementById("regName");
    var nameValue = name.value.trim();
    if (nameValue == "") {
        check(name, "Please write your full name.");
    } else if (nameValue.length < 3 || nameValue.length > 80) {
        check(name, "The name must have 3 to 80 characters.");
    } else if (regNamePattern.test(nameValue) == false) {
        check(name, "Write your first and last name, letters only (e.g. Salim Al Habsi).");
    } else {
        check(name, "");
    }

    // ---- 2. email: required + pattern ----
    var email = document.getElementById("regEmail");
    if (email.value.trim() == "") {
        check(email, "Please write your email.");
    } else if (regEmailPattern.test(email.value.trim()) == false) {
        check(email, "This email is not correct. Example: salim@gmail.com");
    } else {
        check(email, "");
    }

    // ---- 3. phone: required + pattern ----
    var phone = document.getElementById("regPhone");
    var phoneValue = phone.value.replace(/\s/g, "");      // allow spaces like "9123 4567"
    if (phoneValue == "") {
        check(phone, "Please write your phone number.");
    } else if (regPhonePattern.test(phoneValue) == false) {
        check(phone, "An Omani mobile number: 8 digits starting with 7 or 9.");
    } else {
        check(phone, "");
    }

    // ---- 4. date of birth: required + range (age 14 to 90) ----
    var dob = document.getElementById("regDob");
    var age = null;
    if (dob.value == "") {
        check(dob, "Please choose your date of birth.");
    } else {
        age = ageFrom(dob.value);
        if (age < 14) {
            check(dob, "You must be 14 or older to join (you are " + age + ").");
        } else if (age > 90) {
            check(dob, "Please check the year of your date of birth.");
        } else {
            check(dob, "");
        }
    }

    // ---- 5. gender: one radio button must be chosen ----
    var genderBox = document.getElementById("genderGroup");
    if (document.querySelector('input[name="gender"]:checked') == null) {
        check(genderBox, "Please choose your gender.");
    } else {
        check(genderBox, "");
    }

    // ---- 6. password: required + length + must have a letter and a digit ----
    var pass = document.getElementById("regPass");
    if (pass.value == "") {
        check(pass, "Please choose a password.");
    } else if (pass.value.length < 8) {
        check(pass, "The password needs at least 8 characters (now " + pass.value.length + ").");
    } else if (hasLetter.test(pass.value) == false || hasDigit.test(pass.value) == false) {
        check(pass, "Use letters AND numbers in the password.");
    } else {
        check(pass, "");
    }

    // ---- 7. confirm password: LOGICAL check - the same as the first one ----
    var pass2 = document.getElementById("regPass2");
    if (pass2.value == "") {
        check(pass2, "Please type the password again.");
    } else if (pass2.value != pass.value) {
        check(pass2, "The two passwords are not the same.");
    } else {
        check(pass2, "");
    }

    // ---- 8. plan: required + LOGICAL check (Student plan is for ages 16 to 30) ----
    var plan = document.getElementById("regPlan");
    if (plan.value == "") {
        check(plan, "Please choose a plan.");
    } else if (plan.value == "student" && age != null && (age < 16 || age > 30)) {
        check(plan, "The Student plan is for students aged 16 to 30. Please choose another plan.");
    } else {
        check(plan, "");
    }

    // ---- 9. start date: required + range (today up to 3 months ahead) ----
    var start = document.getElementById("regStart");
    if (start.value == "") {
        check(start, "Please choose a start date.");
    } else {
        var startDate = new Date(start.value + "T00:00:00");
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        var limit = new Date(today);
        limit.setMonth(limit.getMonth() + 3);
        if (startDate < today) {
            check(start, "The start date cannot be in the past.");
        } else if (startDate > limit) {
            check(start, "Please choose a date in the next 3 months.");
        } else {
            check(start, "");
        }
    }

    // ---- 10. notes: optional, but 300 characters at most ----
    var notes = document.getElementById("regNotes");
    check(notes, notes.value.length > 300 ? "300 characters at most (now " + notes.value.length + ")." : "");

    // ---- 11. consent: the box must be ticked ----
    var consent = document.getElementById("regConsent");
    check(consent, consent.checked ? "" : "You must agree before you register.");

    // ---- the red summary box at the top of the form ----
    var summary = document.getElementById("regSummary");
    if (errors > 0) {
        summary.textContent = "Please fix the " + errors + " field(s) marked in red.";
        summary.classList.remove("d-none");
        first.focus();                                    // the cursor goes to the first problem
        if (first.scrollIntoView) {
            first.scrollIntoView({ behavior: "smooth", block: "center" });
        }
        return false;
    }
    summary.classList.add("d-none");
    return true;
}


/* ---------- helper: show a Bootstrap alert message ---------- */
function showMessage(boxId, text, type) {
    var box = document.getElementById(boxId);
    box.className = "alert alert-" + type + " mt-3 mb-0";
    box.textContent = text;
}

/* ---------- "Check Passwords" button (Part III, kept) ---------- */
function passwordButton() {
    var p1 = document.getElementById("regPass").value;
    var p2 = document.getElementById("regPass2").value;
    if (p1 == "") {
        showMessage("passMessage", "Please type a password first.", "danger");
    } else if (p1 == p2) {
        showMessage("passMessage", "Good, the two passwords are the same.", "success");
    } else {
        showMessage("passMessage", "The two passwords are not the same, or the second one is empty.", "danger");
    }
}


/* ---------- Start: connect the form to the function ---------- */
var registerForm = document.getElementById("registerForm");
var triedOnce = false;                                    // true after the first Register click

registerForm.addEventListener("submit", function (event) {
    triedOnce = true;
    if (validateRegistration() == false) {
        event.preventDefault();                           // stop: do not send wrong data to PHP
    }
});

// after the first try, check again while the user types, so red turns green
registerForm.addEventListener("input", function () {
    if (triedOnce) {
        validateRegistration();
    }
});
registerForm.addEventListener("change", function () {
    if (triedOnce) {
        validateRegistration();
    }
});

// Clear button: remove all the colours and messages
registerForm.addEventListener("reset", function () {
    triedOnce = false;
    var marked = registerForm.querySelectorAll(".is-valid, .is-invalid");
    for (var i = 0; i < marked.length; i++) {
        marked[i].classList.remove("is-valid", "is-invalid");
    }
    document.getElementById("regSummary").classList.add("d-none");
});

document.getElementById("checkPassBtn").addEventListener("click", passwordButton);

// fill the table for the first time when the page opens (Part III)
showPlans(plans);
