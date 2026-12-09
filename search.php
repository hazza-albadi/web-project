<?php
/* =====================================================================
   search.php  -  search the database (Part IV requirement 4a)
   ---------------------------------------------------------------------
   Three searches on one page (Bootstrap tabs):
     ?type=classes    -> table gym_classes  (day, name or trainer, level, who, free places)
     ?type=plans      -> table plans        (name, category, price range, group classes)
     ?type=exercises  -> table exercises    (name, muscle group, level)
   The form uses method="get", so the search is in the address bar and
   the results are shown on the SAME page, under the form.
   The SQL is built from the boxes the user filled in. Every value goes
   through a prepared statement (?), so typed text cannot change the SQL.
   ===================================================================== */
require "php/db.php";
require "php/layout.php";

$type = get_value("type");
if (!in_array($type, ["classes", "plans", "exercises"])) {
    $type = "classes";                       // the first tab is open by default
}
$searched = isset($_GET["go"]) || count($_GET) > 1;   // true after Search was pressed, or when a link sends search values

// the text of the boxes, so they keep what the user typed
$text      = get_value("text");
$day       = get_value("day");
$level     = get_value("level");
$who       = get_value("who");
$onlyFree  = get_value("only_free") == "1";
$category  = get_value("category");
$minPrice  = get_value("min_price");
$maxPrice  = get_value("max_price");
$onlyClass = get_value("only_classes") == "1";
$muscle    = get_value("muscle");

// ---------- check the values ----------
$errors = [];
if ($text != "" && !preg_match("/^[A-Za-z &-]{1,30}$/", $text)) {
    $errors[] = "Name: use letters and spaces only (30 at most).";
}
if ($minPrice != "" && (!is_numeric($minPrice) || $minPrice < 0 || $minPrice > 1000)) {
    $errors[] = "Lowest price: a number from 0 to 1000.";
}
if ($maxPrice != "" && (!is_numeric($maxPrice) || $maxPrice < 0 || $maxPrice > 1000)) {
    $errors[] = "Highest price: a number from 0 to 1000.";
}
if (count($errors) == 0 && $minPrice != "" && $maxPrice != "" && $minPrice > $maxPrice) {
    $errors[] = "The lowest price cannot be more than the highest price.";
}

// ---------- build and run the SELECT ----------
$rows = [];
if ($searched && count($errors) == 0) {
    $where  = [];          // parts like "day = ?"
    $params = [];          // the values for the ?
    $types  = "";          // "s" = text, "d" = number with decimals

    if ($type == "classes") {
        $sql = "SELECT * FROM gym_classes";
        if ($day != "")   { $where[] = "day = ?";   $params[] = $day;   $types .= "s"; }
        if ($level != "") { $where[] = "level = ?"; $params[] = $level; $types .= "s"; }
        if ($who != "")   { $where[] = "who = ?";   $params[] = $who;   $types .= "s"; }
        if ($text != "") {
            $where[] = "(name LIKE ? OR trainer LIKE ?)";      // the text can be in the class OR the trainer name
            $params[] = "%$text%"; $params[] = "%$text%"; $types .= "ss";
        }
        if ($onlyFree) { $where[] = "places_left > 0"; }
        $order = " ORDER BY FIELD(day,'Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'), start_time";
    } elseif ($type == "plans") {
        $sql = "SELECT * FROM plans";
        if ($text != "")     { $where[] = "(name LIKE ? OR category LIKE ?)"; $params[] = "%$text%"; $params[] = "%$text%"; $types .= "ss"; }
        if ($category != "") { $where[] = "category = ?"; $params[] = $category;        $types .= "s"; }
        if ($minPrice != "") { $where[] = "price >= ?";   $params[] = (float)$minPrice; $types .= "d"; }
        if ($maxPrice != "") { $where[] = "price <= ?";   $params[] = (float)$maxPrice; $types .= "d"; }
        if ($onlyClass)      { $where[] = "has_classes = TRUE"; }
        $order = " ORDER BY price";
    } else {
        $sql = "SELECT * FROM exercises";
        if ($text != "")   { $where[] = "name LIKE ?"; $params[] = "%$text%"; $types .= "s"; }
        if ($muscle != "") { $where[] = "muscle = ?";  $params[] = $muscle;   $types .= "s"; }
        if ($level != "")  { $where[] = "level = ?";   $params[] = $level;    $types .= "s"; }
        $order = " ORDER BY muscle, name";
    }

    if (count($where) > 0) {
        $sql .= " WHERE " . implode(" AND ", $where);        // join the parts with AND
    }
    $q = $db->prepare($sql . $order);
    if (count($params) > 0) {
        $q->bind_param($types, ...$params);                  // ... = give the array items one by one
    }
    $q->execute();
    $rows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ---------- small helpers for the form ----------
function selected($a, $b) { return $a == $b ? ' selected="selected"' : ""; }
function options($list, $current) {
    $html = '<option value="">Any</option>';
    foreach ($list as $item) {
        $html .= '<option' . selected($item, $current) . '>' . e($item) . '</option>';
    }
    return $html;
}
$DAYS = ["Saturday", "Sunday", "Monday", "Tuesday", "Wednesday", "Thursday"];

page_top("Search", "Search Nashaat", "Find classes, plans and exercises in our database.", "", "search");
?>
        <!-- ===== TABS: one search form for each table ===== -->
        <ul class="nav nav-pills gap-2 mb-3">
            <li class="nav-item"><a class="nav-link<?php echo $type == "classes" ? " active bg-success" : " link-success"; ?>" href="search.php?type=classes"><i class="bi bi-calendar-week me-1"></i>Classes</a></li>
            <li class="nav-item"><a class="nav-link<?php echo $type == "plans" ? " active bg-success" : " link-success"; ?>" href="search.php?type=plans"><i class="bi bi-tags me-1"></i>Plans</a></li>
            <li class="nav-item"><a class="nav-link<?php echo $type == "exercises" ? " active bg-success" : " link-success"; ?>" href="search.php?type=exercises"><i class="bi bi-lightning-charge me-1"></i>Exercises</a></li>
        </ul>

        <form class="card border-0 shadow-sm rounded-4 mb-4" action="search.php" method="get">
            <div class="card-body">
                <input type="hidden" name="type" value="<?php echo e($type); ?>" />
                <div class="row g-3 align-items-end">
<?php if ($type == "classes") { ?>
                    <div class="col-md-3"><label class="form-label" for="day">Day</label>
                        <select class="form-select rounded-3" id="day" name="day"><?php echo options($DAYS, $day); ?></select></div>
                    <div class="col-md-3"><label class="form-label" for="text">Class or trainer</label>
                        <input class="form-control rounded-3" type="text" id="text" name="text" maxlength="30" value="<?php echo e($text); ?>" placeholder="e.g. yoga, Ahmed" /></div>
                    <div class="col-md-2"><label class="form-label" for="level">Level</label>
                        <select class="form-select rounded-3" id="level" name="level"><?php echo options(["Beginner", "Intermediate", "All levels"], $level); ?></select></div>
                    <div class="col-md-2"><label class="form-label" for="who">Who</label>
                        <select class="form-select rounded-3" id="who" name="who"><?php echo options(["Men", "Women", "Mixed"], $who); ?></select></div>
                    <div class="col-md-2"><div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="only_free" name="only_free" value="1"<?php echo $onlyFree ? ' checked="checked"' : ""; ?> />
                        <label class="form-check-label" for="only_free">Free places</label></div></div>
<?php } elseif ($type == "plans") { ?>
                    <div class="col-md-3"><label class="form-label" for="text">Plan name</label>
                        <input class="form-control rounded-3" type="text" id="text" name="text" maxlength="30" value="<?php echo e($text); ?>" placeholder="e.g. year" /></div>
                    <div class="col-md-3"><label class="form-label" for="category">Category</label>
                        <select class="form-select rounded-3" id="category" name="category"><?php echo options(["Standard", "Student", "Visitor", "Family"], $category); ?></select></div>
                    <div class="col-md-2"><label class="form-label" for="min_price">From (OMR)</label>
                        <input class="form-control rounded-3" type="number" id="min_price" name="min_price" min="0" max="1000" step="0.5" value="<?php echo e($minPrice); ?>" /></div>
                    <div class="col-md-2"><label class="form-label" for="max_price">To (OMR)</label>
                        <input class="form-control rounded-3" type="number" id="max_price" name="max_price" min="0" max="1000" step="0.5" value="<?php echo e($maxPrice); ?>" /></div>
                    <div class="col-md-2"><div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="only_classes" name="only_classes" value="1"<?php echo $onlyClass ? ' checked="checked"' : ""; ?> />
                        <label class="form-check-label" for="only_classes">With classes</label></div></div>
<?php } else { ?>
                    <div class="col-md-4"><label class="form-label" for="text">Exercise name</label>
                        <input class="form-control rounded-3" type="text" id="text" name="text" maxlength="30" value="<?php echo e($text); ?>" placeholder="e.g. press" /></div>
                    <div class="col-md-4"><label class="form-label" for="muscle">Muscle group</label>
                        <select class="form-select rounded-3" id="muscle" name="muscle"><?php echo options(["Legs", "Chest", "Back", "Core", "Shoulders", "Arms"], $muscle); ?></select></div>
                    <div class="col-md-4"><label class="form-label" for="level">Level</label>
                        <select class="form-select rounded-3" id="level" name="level"><?php echo options(["Beginner", "Intermediate"], $level); ?></select></div>
<?php } ?>
                </div>
                <div class="mt-3">
                    <button class="btn btn-success rounded-pill px-4" type="submit" name="go" value="1"><i class="bi bi-search me-1"></i>Search</button>
                    <a class="btn btn-outline-secondary rounded-pill" href="search.php?type=<?php echo e($type); ?>">Clear</a>
                </div>
            </div>
        </form>

<?php
// ---------- the results ----------
if (count($errors) > 0) {
    $html = "<ul class=\"mb-0\">";
    foreach ($errors as $m) { $html .= "<li>" . e($m) . "</li>"; }
    alert_box("danger", $html . "</ul>");
} elseif (!$searched) {
    alert_box("light", '<i class="bi bi-info-circle me-2"></i>Choose what you are looking for and press <strong>Search</strong>. Leave a box empty to match everything.');
} elseif (count($rows) == 0) {
    alert_box("warning", "<i class=\"bi bi-emoji-frown me-2\"></i>Nothing matches your search. Try fewer filters.");
} else {
    echo '<p class="fw-semibold"><span class="badge rounded-pill text-bg-success">' . count($rows) . "</span> result(s)</p>\n";
    echo '<div class="table-responsive bg-body rounded-4 shadow-sm p-2">' . "\n";
    echo '<table class="table table-striped table-hover align-middle text-center mb-0">' . "\n";

    if ($type == "classes") {
        echo '<thead class="table-success"><tr><th>Day</th><th>Time</th><th>Class</th><th>Trainer</th><th>Level</th><th>Who</th><th>Places left</th></tr></thead><tbody>' . "\n";
        foreach ($rows as $r) {
            if ($r["places_left"] == 0) {
                $places = '<span class="badge text-bg-dark">FULL</span>';
            } elseif ($r["places_left"] <= 5) {
                $places = '<span class="badge text-bg-warning">' . $r["places_left"] . " / " . $r["max_places"] . "</span>";
            } else {
                $places = '<span class="badge text-bg-success">' . $r["places_left"] . " / " . $r["max_places"] . "</span>";
            }
            echo "<tr><td>" . e($r["day"]) . "</td><td>" . e(date("g:i A", strtotime($r["start_time"]))) . '</td><td class="fw-semibold">'
               . e($r["name"]) . "</td><td>" . e($r["trainer"]) . "</td><td>" . e($r["level"]) . "</td><td>" . e($r["who"]) . "</td><td>$places</td></tr>\n";
        }
    } elseif ($type == "plans") {
        echo '<thead class="table-success"><tr><th>Category</th><th>Plan</th><th>Length</th><th>Price</th><th>Group classes</th><th>Free training</th></tr></thead><tbody>' . "\n";
        foreach ($rows as $r) {
            $length = $r["months"] == 0 ? "1 day" : ($r["months"] == 1 ? "1 month" : $r["months"] . " months");
            echo "<tr><td>" . e($r["category"]) . '</td><td class="fw-semibold">' . e($r["name"]) . "</td><td>$length</td>"
               . '<td class="fw-bold text-warning-emphasis">' . money($r["price"]) . "</td><td>" . ($r["has_classes"] ? '<span class="badge text-bg-success">Yes</span>' : '<span class="badge text-bg-secondary">No</span>') . "</td>"
               . "<td>" . ($r["pt_sessions"] == 0 ? "&ndash;" : e($r["pt_sessions"]) . " session(s)") . "</td></tr>\n";
        }
    } else {
        echo '<thead class="table-success"><tr><th>Picture</th><th>Exercise</th><th>Muscle</th><th>Level</th><th class="text-start">Tip</th></tr></thead><tbody>' . "\n";
        foreach ($rows as $r) {
            echo '<tr><td><img src="' . e($r["picture"]) . '" alt="" width="90" class="rounded-3" /></td><td class="fw-semibold">' . e($r["name"]) . "</td>"
               . '<td><span class="badge text-bg-success">' . e($r["muscle"]) . "</span></td><td>" . e($r["level"]) . '</td><td class="text-start small">' . e($r["tip"]) . "</td></tr>\n";
        }
    }
    echo "</tbody></table>\n</div>\n";
}
page_bottom();
