<?php
/* =====================================================================
   manage.php  -  staff page: INSERT, UPDATE and DELETE (requirement 4b)
   ---------------------------------------------------------------------
   Every form on this page sends method="post" with a hidden field
   "action" that says what to do:
     add_plan       INSERT INTO plans ...
     update_plan    UPDATE plans SET price = ?, pt_sessions = ? WHERE plan_id = ?
     delete_plan    DELETE FROM plans WHERE plan_id = ?
     add_class      INSERT INTO gym_classes ...
     update_places  UPDATE gym_classes SET places_left = ? WHERE class_id = ?
     delete_class   DELETE FROM gym_classes WHERE class_id = ?
   After a change the page sends the browser back to manage.php with a
   message (Post / Redirect / Get), so pressing F5 does not repeat it.
   Note: a real gym would protect this page with a staff login.
   ===================================================================== */
require "php/db.php";
require "php/layout.php";

$DAYS = ["Saturday", "Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday"];

// go back to this page with a message (kind = success or danger)
function done($kind, $text) {
    $back = (isset($_POST["back"]) && $_POST["back"] == "classes") ? "classes" : "plans";   // the part of the page to go back to
    header("Location: manage.php?" . http_build_query(["kind" => $kind, "msg" => $text]) . "#" . $back);
    exit;
}

// =====================================================================
// 1. A FORM WAS SENT: check it and run the SQL
// =====================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = post("action");

    try {
        switch ($action) {

            // ---------- INSERT a plan ----------
            case "add_plan":
                $name = post("name");
                $category = post("category");
                $months = post_int("months");
                $price = post("price");
                $pt = post_int("pt_sessions");
                $hasClasses = post("has_classes") == "yes" ? 1 : 0;

                if (!preg_match("/^[A-Za-z0-9 ]{3,30}$/", $name)) { done("danger", "Plan name: 3 to 30 letters or numbers."); }
                if (!in_array($category, ["Standard", "Student", "Visitor", "Family"])) { done("danger", "Please choose a category."); }
                if (!is_numeric($months) || $months < 0 || $months > 24) { done("danger", "Months must be from 0 to 24."); }
                if (!is_numeric($price) || $price <= 0 || $price > 1000) { done("danger", "Price must be more than 0 and at most 1000 OMR."); }
                if (!is_numeric($pt) || $pt < 0 || $pt > 20) { done("danger", "Free training sessions: 0 to 20."); }

                $q = $db->prepare("INSERT INTO plans (category, name, months, price, has_classes, pt_sessions) VALUES (?, ?, ?, ?, ?, ?)");
                $m = (int)$months; $p = (float)$price; $s = (int)$pt;
                $q->bind_param("ssidii", $category, $name, $m, $p, $hasClasses, $s);
                $q->execute();
                done("success", "The plan \"$name\" was added.");

            // ---------- UPDATE a plan ----------
            case "update_plan":
                $id = (int)post("plan_id");
                $price = post("price");
                $pt = post_int("pt_sessions");
                if (!is_numeric($price) || $price <= 0 || $price > 1000) { done("danger", "Price must be more than 0 and at most 1000 OMR."); }
                if (!is_numeric($pt) || $pt < 0 || $pt > 20) { done("danger", "Free training sessions: 0 to 20."); }
                $q = $db->prepare("UPDATE plans SET price = ?, pt_sessions = ? WHERE plan_id = ?");
                $p = (float)$price; $s = (int)$pt;
                $q->bind_param("dii", $p, $s, $id);
                $q->execute();
                // affected_rows = how many rows really changed
                if ($q->affected_rows == 0) { done("danger", "Nothing changed (same values, or the plan does not exist)."); }
                done("success", "The plan was updated to " . money($p) . ".");

            // ---------- DELETE a plan ----------
            case "delete_plan":
                $id = (int)post("plan_id");
                // a plan that members are using cannot be deleted (the FOREIGN KEY stops it)
                $q = $db->prepare("SELECT COUNT(*) AS n FROM members WHERE plan_id = ?");
                $q->bind_param("i", $id);
                $q->execute();
                $used = $q->get_result()->fetch_assoc()["n"];
                if ($used > 0) { done("danger", "This plan cannot be deleted: $used member(s) are using it."); }
                $q = $db->prepare("DELETE FROM plans WHERE plan_id = ?");
                $q->bind_param("i", $id);
                $q->execute();
                done($q->affected_rows == 1 ? "success" : "danger", $q->affected_rows == 1 ? "The plan was deleted." : "That plan does not exist.");

            // ---------- INSERT a class ----------
            case "add_class":
                $_POST["back"] = "classes";
                $name = post("name");
                $day = post("day");
                $time = post("start_time");
                $trainer = post("trainer");
                $level = post("level");
                $who = post("who");
                $places = post_int("places_left");
                if (!preg_match("/^[A-Za-z &]{3,30}$/", $name)) { done("danger", "Class name: 3 to 30 letters."); }
                if (!in_array($day, $DAYS)) { done("danger", "Please choose a day."); }
                if (!preg_match("/^([01][0-9]|2[0-3]):[0-5][0-9]$/", $time) || $time < "06:00" || $time > "22:00") { done("danger", "The time must be between 06:00 and 22:00."); }
                if (!in_array($trainer, ["Ahmed", "Maryam", "Fatma", "Khalid"])) { done("danger", "Please choose a trainer."); }
                if (!in_array($level, ["Beginner", "Intermediate", "All levels"])) { done("danger", "Please choose a level."); }
                if (!in_array($who, ["Men", "Women", "Mixed"])) { done("danger", "Please choose who can join."); }
                if (!is_numeric($places) || $places < 0 || $places > 18) { done("danger", "Places: 0 to 18."); }
                // logical check: Maryam teaches women-only classes
                if ($trainer == "Maryam" && $who != "Women") { done("danger", "Coach Maryam teaches women-only classes."); }

                $q = $db->prepare("INSERT INTO gym_classes (day, start_time, name, trainer, level, who, places_left) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $pl = (int)$places;
                $q->bind_param("ssssssi", $day, $time, $name, $trainer, $level, $who, $pl);
                $q->execute();
                done("success", "\"$name\" on $day was added to the timetable.");

            // ---------- UPDATE the places of a class ----------
            case "update_places":
                $_POST["back"] = "classes";
                $id = (int)post("class_id");
                $places = post_int("places_left");
                if (!is_numeric($places) || $places < 0 || $places > 18) { done("danger", "Places: 0 to 18."); }
                // logical check: not more places than the room has (max_places)
                $q = $db->prepare("SELECT name, max_places FROM gym_classes WHERE class_id = ?");
                $q->bind_param("i", $id);
                $q->execute();
                $room = $q->get_result()->fetch_assoc();
                if ($room == null) { done("danger", "That class does not exist."); }
                if ($places > $room["max_places"]) { done("danger", $room["name"] . " has only " . $room["max_places"] . " places."); }
                $q = $db->prepare("UPDATE gym_classes SET places_left = ? WHERE class_id = ?");
                $pl = (int)$places;
                $q->bind_param("ii", $pl, $id);
                $q->execute();
                done("success", "Places left updated to $pl.");

            // ---------- DELETE a class ----------
            case "delete_class":
                $_POST["back"] = "classes";
                $id = (int)post("class_id");
                $q = $db->prepare("DELETE FROM gym_classes WHERE class_id = ?");
                $q->bind_param("i", $id);
                $q->execute();
                done($q->affected_rows == 1 ? "success" : "danger", $q->affected_rows == 1 ? "The class and its bookings were deleted." : "That class does not exist.");

            default:
                done("danger", "Unknown action.");
        }
    } catch (mysqli_sql_exception $error) {
        // e.g. a plan name that already exists (UNIQUE) or a class at the same time
        if ($error->getCode() == 1062) {
            done("danger", "This already exists in the database (same name, or same class at the same time).");
        }
        done("danger", "The database refused the change. Please check the values.");
    }
}

// =====================================================================
// 2. SHOW THE PAGE (forms + the two tables from the database)
// =====================================================================
$plans   = $db->query("SELECT p.*, (SELECT COUNT(*) FROM members m WHERE m.plan_id = p.plan_id) AS members FROM plans p ORDER BY plan_id");
$classes = $db->query("SELECT c.*, (SELECT COUNT(*) FROM bookings b WHERE b.class_id = c.class_id) AS bookings FROM gym_classes c
                       ORDER BY FIELD(day,'Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'), start_time");

page_top("Manage", "Staff: Manage Plans and Classes", "Add, change and delete records in the database.", "", "sliders");

if (isset($_GET["msg"])) {
    $kind = get_value("kind") == "success" ? "success" : "danger";
    alert_box($kind, ($kind == "success" ? '<i class="bi bi-check-circle-fill me-2"></i>' : '<i class="bi bi-exclamation-triangle-fill me-2"></i>') . e(get_value("msg")));
}
?>
        <div class="alert alert-warning border-0 shadow-sm rounded-4 small"><i class="bi bi-shield-lock me-2"></i>Staff only. In a real gym this page would be behind a staff login.</div>

        <!-- ================= PLANS ================= -->
        <h2 class="h3 fw-bold border-start border-warning border-4 ps-3 mb-3" id="plans">Membership plans</h2>
        <div class="row g-4 mb-3">
            <!-- INSERT form -->
            <div class="col-lg-7">
                <form class="card h-100 border-0 shadow-sm rounded-4 needs-validation" novalidate="novalidate" action="manage.php" method="post">
                    <div class="card-header text-bg-warning py-3 border-0"><i class="bi bi-plus-circle me-2"></i>Add a plan (INSERT)</div>
                    <div class="card-body">
                        <input type="hidden" name="action" value="add_plan" />
                        <div class="row g-2">
                            <div class="col-sm-6"><label class="form-label" for="pName">Plan name</label>
                                <input class="form-control rounded-3" id="pName" name="name" required="required" pattern="[A-Za-z0-9 ]{3,30}" />
                                <div class="invalid-feedback">3 to 30 letters or numbers.</div></div>
                            <div class="col-sm-6"><label class="form-label" for="pCat">Category</label>
                                <select class="form-select rounded-3" id="pCat" name="category" required="required">
                                    <option value="">Choose...</option><option>Standard</option><option>Student</option><option>Visitor</option><option>Family</option>
                                </select><div class="invalid-feedback">Choose a category.</div></div>
                            <div class="col-4"><label class="form-label" for="pMonths">Months</label>
                                <input class="form-control rounded-3" type="number" id="pMonths" name="months" min="0" max="24" required="required" />
                                <div class="invalid-feedback">0 to 24.</div></div>
                            <div class="col-4"><label class="form-label" for="pPrice">Price (OMR)</label>
                                <input class="form-control rounded-3" type="number" id="pPrice" name="price" min="0.5" max="1000" step="0.5" required="required" />
                                <div class="invalid-feedback">0.5 to 1000.</div></div>
                            <div class="col-4"><label class="form-label" for="pPt">Free PT</label>
                                <input class="form-control rounded-3" type="number" id="pPt" name="pt_sessions" min="0" max="20" value="0" required="required" />
                                <div class="invalid-feedback">0 to 20.</div></div>
                            <div class="col-12"><div class="form-check">
                                <input class="form-check-input" type="checkbox" id="pClasses" name="has_classes" value="yes" checked="checked" />
                                <label class="form-check-label" for="pClasses">Group classes included</label></div></div>
                        </div>
                        <button class="btn btn-warning rounded-pill mt-3" type="submit"><i class="bi bi-plus-lg me-1"></i>Add plan</button>
                    </div>
                </form>
            </div>
            <!-- UPDATE form -->
            <div class="col-lg-5">
                <form class="card h-100 border-0 shadow-sm rounded-4 needs-validation" novalidate="novalidate" action="manage.php" method="post">
                    <div class="card-header bg-success text-white py-3 border-0"><i class="bi bi-pencil-square me-2"></i>Change a price (UPDATE)</div>
                    <div class="card-body">
                        <input type="hidden" name="action" value="update_plan" />
                        <label class="form-label" for="uPlan">Plan</label>
                        <select class="form-select rounded-3 mb-2" id="uPlan" name="plan_id" required="required">
                            <option value="">Choose...</option>
<?php foreach ($plans as $p) { echo '                            <option value="' . $p["plan_id"] . '" data-price="' . $p["price"] . '" data-pt="' . $p["pt_sessions"] . '">' . e($p["name"]) . " (" . money($p["price"]) . ")</option>\n"; } ?>
                        </select>
                        <div class="row g-2">
                            <div class="col-6"><label class="form-label" for="uPrice">New price (OMR)</label>
                                <input class="form-control rounded-3" type="number" id="uPrice" name="price" min="0.5" max="1000" step="0.5" required="required" />
                                <div class="invalid-feedback">0.5 to 1000.</div></div>
                            <div class="col-6"><label class="form-label" for="uPt">Free PT</label>
                                <input class="form-control rounded-3" type="number" id="uPt" name="pt_sessions" min="0" max="20" value="0" required="required" /></div>
                        </div>
                        <button class="btn btn-success rounded-pill mt-3" type="submit"><i class="bi bi-save me-1"></i>Save change</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-5">
            <table class="table table-striped table-hover align-middle text-center mb-0">
                <thead class="table-success"><tr><th>ID</th><th>Category</th><th>Plan</th><th>Months</th><th>Price</th><th>Free PT</th><th>Members</th><th>Delete</th></tr></thead>
                <tbody>
<?php
$plans->data_seek(0);                      // go back to the first row (the loop above already read them)
while ($p = $plans->fetch_assoc()) {
    echo "<tr><td>" . $p["plan_id"] . "</td><td>" . e($p["category"]) . '</td><td class="fw-semibold">' . e($p["name"]) . "</td><td>"
       . $p["months"] . "</td><td>" . money($p["price"]) . "</td><td>" . $p["pt_sessions"] . "</td><td>" . $p["members"] . "</td><td>";
    // DELETE: a small form with a hidden id. data-confirm asks "are you sure?" first (js/manage.js)
    echo '<form action="manage.php" method="post" data-confirm="Delete the plan ' . e($p["name"]) . '?">'
       . '<input type="hidden" name="action" value="delete_plan" /><input type="hidden" name="plan_id" value="' . $p["plan_id"] . '" />'
       . '<button class="btn btn-sm btn-outline-danger rounded-pill" type="submit" aria-label="Delete ' . e($p["name"]) . '"><i class="bi bi-trash"></i></button></form>';
    echo "</td></tr>\n";
}
?>
                </tbody>
            </table>
        </div>

        <!-- ================= CLASSES ================= -->
        <h2 class="h3 fw-bold border-start border-warning border-4 ps-3 mb-3" id="classes">Class timetable</h2>
        <form class="card border-0 shadow-sm rounded-4 needs-validation mb-3" novalidate="novalidate" action="manage.php" method="post">
            <div class="card-header text-bg-warning py-3 border-0"><i class="bi bi-plus-circle me-2"></i>Add a class (INSERT)</div>
            <div class="card-body">
                <input type="hidden" name="action" value="add_class" />
                <div class="row g-2">
                    <div class="col-md-3"><label class="form-label" for="cName">Class name</label>
                        <input class="form-control rounded-3" id="cName" name="name" required="required" pattern="[A-Za-z &amp;]{3,30}" />
                        <div class="invalid-feedback">3 to 30 letters.</div></div>
                    <div class="col-md-2 col-6"><label class="form-label" for="cDay">Day</label>
                        <select class="form-select rounded-3" id="cDay" name="day" required="required"><option value="">Choose...</option>
<?php foreach (array_slice($DAYS, 0, 6) as $d) { echo "<option>$d</option>"; } ?>
                        </select><div class="invalid-feedback">Choose a day.</div></div>
                    <div class="col-md-2 col-6"><label class="form-label" for="cTime">Time</label>
                        <input class="form-control rounded-3" type="time" id="cTime" name="start_time" min="06:00" max="22:00" required="required" />
                        <div class="invalid-feedback">06:00 to 22:00.</div></div>
                    <div class="col-md-2 col-6"><label class="form-label" for="cTrainer">Trainer</label>
                        <select class="form-select rounded-3" id="cTrainer" name="trainer" required="required"><option value="">Choose...</option>
                            <option>Ahmed</option><option>Maryam</option><option>Fatma</option><option>Khalid</option></select>
                        <div class="invalid-feedback">Choose a trainer.</div></div>
                    <div class="col-md-1 col-6"><label class="form-label" for="cPlaces">Places</label>
                        <input class="form-control rounded-3" type="number" id="cPlaces" name="places_left" min="0" max="18" value="18" required="required" /></div>
                    <div class="col-md-1 col-6"><label class="form-label" for="cLevel">Level</label>
                        <select class="form-select rounded-3" id="cLevel" name="level"><option>Beginner</option><option>Intermediate</option><option selected="selected">All levels</option></select></div>
                    <div class="col-md-1 col-6"><label class="form-label" for="cWho">Who</label>
                        <select class="form-select rounded-3" id="cWho" name="who"><option>Men</option><option>Women</option><option selected="selected">Mixed</option></select></div>
                </div>
                <button class="btn btn-warning rounded-pill mt-3" type="submit"><i class="bi bi-plus-lg me-1"></i>Add class</button>
            </div>
        </form>

        <div class="table-responsive bg-body rounded-4 shadow-sm p-2">
            <table class="table table-striped table-hover align-middle text-center mb-0">
                <thead class="table-success"><tr><th>Day</th><th>Time</th><th>Class</th><th>Trainer</th><th>Who</th><th>Bookings</th><th>Places left (UPDATE)</th><th>Delete</th></tr></thead>
                <tbody>
<?php
while ($c = $classes->fetch_assoc()) {
    echo "<tr><td>" . e($c["day"]) . "</td><td>" . e(date("g:i A", strtotime($c["start_time"]))) . '</td><td class="fw-semibold">' . e($c["name"])
       . "</td><td>" . e($c["trainer"]) . "</td><td>" . e($c["who"]) . "</td><td>" . $c["bookings"] . "</td><td>";
    // UPDATE: change the number of places
    echo '<form class="d-flex gap-1 justify-content-center" action="manage.php" method="post">'
       . '<input type="hidden" name="action" value="update_places" /><input type="hidden" name="class_id" value="' . $c["class_id"] . '" />'
       . '<input class="form-control form-control-sm rounded-3 w-auto" type="number" name="places_left" min="0" max="18" value="' . $c["places_left"] . '" aria-label="Places left" />'
       . '<button class="btn btn-sm btn-success rounded-pill" type="submit" aria-label="Save places"><i class="bi bi-check-lg"></i></button></form>';
    echo "</td><td>";
    echo '<form action="manage.php" method="post" data-confirm="Delete ' . e($c["name"]) . " on " . e($c["day"]) . ' and its ' . $c["bookings"] . ' booking(s)?">'
       . '<input type="hidden" name="action" value="delete_class" /><input type="hidden" name="class_id" value="' . $c["class_id"] . '" />'
       . '<button class="btn btn-sm btn-outline-danger rounded-pill" type="submit" aria-label="Delete class"><i class="bi bi-trash"></i></button></form>';
    echo "</td></tr>\n";
}
?>
                </tbody>
            </table>
        </div>
<?php
page_bottom(["validation.js", "manage.js"]);
