/* =====================================================================
   calculator.js  -  Membership Cost Calculator (calculator.html)
   ---------------------------------------------------------------------
   Part III did the whole calculation here in JavaScript.
   Part IV: the form is sent to calculator.php, which reads today's prices
   from the MySQL "plans" table and does the calculation on the server.
   This file now only:
     1. checks the form before it is sent (Bootstrap validation)
     2. adds two logical checks:
          - the student discount is only for people aged 25 or younger
          - paying every month is only for plans of 6 months or more
     3. turns the student switch off for people older than 25
   The formula itself is explained at the top of calculator.php.
   ===================================================================== */

var calcForm = document.getElementById("calcForm");

/* ---------- 1. the logical checks ----------
   setCustomValidity("message") marks a field as wrong for Bootstrap,
   setCustomValidity("") marks it as correct again.                    */
function logicalChecks() {
    var age = Number(document.getElementById("cAge").value);
    var student = document.getElementById("cStudent");
    var plan = document.getElementById("cPlan").value;
    var monthly = document.getElementById("payMonthly");

    // the student discount needs age 25 or less (&& = both must be true)
    if (student.checked && age > 25) {
        student.setCustomValidity("The student discount is for ages 25 or younger.");
    } else {
        student.setCustomValidity("");
    }

    // monthly payment needs a plan of 6 months or more (|| = one is enough)
    if (monthly.checked && (plan == "monthly" || plan == "quarter")) {
        monthly.setCustomValidity("Monthly payment is only for Half Year and Yearly plans.");
    } else {
        monthly.setCustomValidity("");
    }
}

/* ---------- 2. before sending: run all the checks ---------- */
function checkCalculator(event) {
    logicalChecks();
    calcForm.classList.add("was-validated");          // Bootstrap shows red / green
    if (calcForm.checkValidity() == false) {
        event.preventDefault();                       // wrong values: do not send to PHP
        var firstWrong = calcForm.querySelector(":invalid");
        if (firstWrong != null) {
            firstWrong.focus();
        }
    }
}

/* ---------- 3. the student switch only works for people aged 25 or less ---------- */
function updateStudentBox() {
    var age = Number(document.getElementById("cAge").value);
    var studentBox = document.getElementById("cStudent");
    if (age > 25) {
        studentBox.checked = false;
        studentBox.disabled = true;
    } else {
        studentBox.disabled = false;
    }
}

/* ---------- 4. Start ---------- */
calcForm.addEventListener("submit", checkCalculator);
calcForm.addEventListener("change", logicalChecks);
document.getElementById("cAge").addEventListener("input", updateStudentBox);
calcForm.addEventListener("reset", function () {
    calcForm.classList.remove("was-validated");
    document.getElementById("cStudent").disabled = false;
});
