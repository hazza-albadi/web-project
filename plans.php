<?php
/* =====================================================================
   plans.php  -  all membership plans, read from the database
   ---------------------------------------------------------------------
   Part IV requirement 3c:
     1. a CLASS for one record          -> class Plan   (php/Plan.php)
     2. an ARRAY OF OBJECTS              -> $plans = [ new Plan(...), new Plan(...), ... ]
     3. a FUNCTION that goes through the array with a loop and if-statements
        and prints an XHTML table        -> showPlansTable($plans)
   The page can also filter the plans by category (GET ?category=Standard).
   ===================================================================== */
require "php/db.php";
require "php/layout.php";
require "php/Plan.php";

// ---------- 1. read all rows from the "plans" table ----------
$category = get_value("category");
if ($category != "") {
    $q = $db->prepare("SELECT * FROM plans WHERE category = ? ORDER BY price");
    $q->bind_param("s", $category);
    $q->execute();
    $result = $q->get_result();
} else {
    $result = $db->query("SELECT * FROM plans ORDER BY category, price");
}

// ---------- 2. make an ARRAY OF Plan OBJECTS (one object for each row) ----------
$plans = [];
while ($row = $result->fetch_assoc()) {
    $plans[] = new Plan($row["plan_id"], $row["category"], $row["name"], $row["months"],
                        $row["price"], $row["has_classes"], $row["pt_sessions"]);
}

// ---------- 3. the FUNCTION that prints the array as a table ----------
function showPlansTable($plans) {
    if (count($plans) == 0) {                                 // selection: nothing to show
        echo '<p class="text-center text-danger py-3">No plans in this category.</p>';
        return;
    }
    echo '<div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-3">' . "\n";
    echo '<table class="table table-striped table-hover align-middle text-center mb-0 caption-top">' . "\n";
    echo '<caption class="px-2">Membership plans from the database (' . count($plans) . " plans)</caption>\n";
    echo '<thead class="table-success"><tr><th>#</th><th>Category</th><th>Plan</th><th>Length</th>'
       . '<th>Price</th><th>Per month</th><th>Group classes</th><th>Free training</th></tr></thead>' . "\n<tbody>\n";

    $number = 1;
    foreach ($plans as $plan) {                               // iteration: one row per object
        echo "<tr>";
        echo "<td>" . $number . "</td>";
        echo "<td>" . e($plan->getCategory()) . "</td>";

        // the plan name, with a badge for the best monthly price
        echo '<td class="fw-semibold">' . e($plan->getName());
        if ($plan->isBestValue($plans)) {
            echo ' <span class="badge text-bg-warning">Best value</span>';
        }
        echo "</td>";

        echo "<td>" . e($plan->durationText()) . "</td>";
        echo '<td class="fw-bold text-warning-emphasis">' . money($plan->getPrice()) . "</td>";

        // a day pass has no monthly price
        if ($plan->pricePerMonth() === null) {
            echo "<td>&ndash;</td>";
        } else {
            echo "<td>" . money($plan->pricePerMonth()) . "</td>";
        }

        if ($plan->hasClasses()) {
            echo '<td><span class="badge text-bg-success">Yes</span></td>';
        } else {
            echo '<td><span class="badge text-bg-secondary">No</span></td>';
        }

        if ($plan->getPtSessions() == 0) {
            echo "<td>&ndash;</td>";
        } else {
            echo "<td>" . $plan->getPtSessions() . " session(s)</td>";
        }
        echo "</tr>\n";
        $number++;
    }
    echo "</tbody>\n</table>\n</div>\n";
}

// ---------- 4. the page ----------
page_top("Plans from the Database", "Membership Plans", "These prices come straight from our MySQL database.", "plans.html", "tags");

// the category buttons (a GET link for each category in the table)
$cats = $db->query("SELECT category, COUNT(*) AS n FROM plans GROUP BY category ORDER BY category");
echo '<div class="d-flex flex-wrap gap-2 mb-4 align-items-center"><span class="fw-semibold me-1"><i class="bi bi-funnel me-1"></i>Category:</span>';
echo '<a class="btn btn-sm rounded-pill ' . ($category == "" ? "btn-success" : "btn-outline-success") . '" href="plans.php">All</a>';
while ($c = $cats->fetch_assoc()) {
    $active = ($c["category"] == $category) ? "btn-success" : "btn-outline-success";
    echo ' <a class="btn btn-sm rounded-pill ' . $active . '" href="plans.php?category=' . urlencode($c["category"]) . '">'
       . e($c["category"]) . ' <span class="badge text-bg-light">' . $c["n"] . "</span></a>";
}
echo "</div>\n";

showPlansTable($plans);       // call the function with the array of objects
?>
        <p class="small text-body-secondary">Staff can add, change or delete plans on the
        <a class="link-success" href="manage.php">Manage page</a>. Customers can
        <a class="link-success" href="search.php?type=plans">search the plans</a> by price.</p>
        <a class="btn btn-warning rounded-pill" href="plans.html#join"><i class="bi bi-person-plus me-1"></i>Register now</a>
<?php
page_bottom();
