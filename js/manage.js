/* =====================================================================
   manage.js  -  small helpers for the staff page (manage.php)
   ---------------------------------------------------------------------
   1. asks "are you sure?" before a DELETE
   2. fills the UPDATE form with the current price of the chosen plan
   ---------------------------------------------------------------------
   Every delete form has data-confirm="Delete ...?". When it is sent,
   confirm() shows the question. If the user presses Cancel, we stop
   the form, so nothing is deleted.
   ===================================================================== */
var deleteForms = document.querySelectorAll("form[data-confirm]");

for (var i = 0; i < deleteForms.length; i++) {
    deleteForms[i].addEventListener("submit", function (event) {
        var question = this.getAttribute("data-confirm");
        if (confirm(question) == false) {
            event.preventDefault();          // Cancel = do not send the form
        }
    });
}


/* ---------- 2. UPDATE form: show the current values of the chosen plan ----------
   Each <option> has data-price and data-pt (written by PHP from the database).
   When the staff member chooses a plan, we copy them into the two boxes,
   so they only change what they need. */
var planMenu = document.getElementById("uPlan");

planMenu.addEventListener("change", function () {
    var chosen = planMenu.options[planMenu.selectedIndex];
    if (chosen.value != "") {
        document.getElementById("uPrice").value = Number(chosen.getAttribute("data-price"));
        document.getElementById("uPt").value = chosen.getAttribute("data-pt");
    }
});
