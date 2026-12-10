<?php
/* =====================================================================
   log_workout.php  -  receives the "Log a Workout" form (dashboard.html)
   ---------------------------------------------------------------------
   1. Read the form of Part III (date, type, minutes, intensity, muscles,
      energy, weight, notes).
   2. Check the values in PHP, then INSERT one row in workout_logs.
   3. Show the totals of that member and the last five workouts, read back
      from the database with COUNT, SUM and AVG.
   ===================================================================== */
require "php/db.php";
require "php/layout.php";

page_top("Workout", "Workout Saved", "Your training log is kept in the workout_logs table.", "dashboard.html", "activity");

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    alert_box("info", 'Please use the <a class="alert-link" href="dashboard.html#workout">workout form</a> first.');
    page_bottom();
    exit;
}

// ---------- 1. read the form ----------
$memberCode  = strtoupper(str_replace(" ", "", post("member_id")));
$workoutDate = post("workout_date");
$type        = post("workout_type");
$minutes     = post_int("duration_minutes");   // -1 when it is not a number
$intensity   = post("intensity");
$muscles     = post_list("muscles");
$energy      = post_int("energy");
$weight      = post("body_weight");
$notes       = post("notes");

// ---------- 2. check every value ----------
$errors = [];

// the member must exist (SELECT)
$q = $db->prepare("SELECT member_code, full_name FROM members WHERE member_code = ?");
$q->bind_param("s", $memberCode);
$q->execute();
$member = $q->get_result()->fetch_assoc();
if (!$member) {
    $errors[] = "We cannot find a member with the number " . $memberCode . ". Please log in again.";
}

// a real date in the last two months, not in the future
$date = to_date($workoutDate);
if ($date === false) {
    $errors[] = "Please choose the date of the workout.";
} else {
    $today = new DateTime("today");
    if ($date > $today) {
        $errors[] = "You cannot log a workout in the future.";
    } elseif ($date < (new DateTime("today"))->modify("-60 days")) {
        $errors[] = "You can log a workout from the last two months.";
    }
}

if (!in_array($type, ["strength", "cardio", "class", "stretch"])) {
    $errors[] = "Please choose the type of workout.";
}
if ($minutes < 5 || $minutes > 300) {
    $errors[] = "The duration must be between 5 and 300 minutes.";
}
if (!in_array($intensity, ["easy", "medium", "hard"])) {
    $errors[] = "Please say how hard the workout was.";
}
foreach ($muscles as $muscle) {
    if (!in_array($muscle, ["legs", "chest", "back", "core", "arms"])) {
        $errors[] = "One of the muscle groups is not in the list.";
        break;
    }
}
if ($energy < 1 || $energy > 10) {
    $errors[] = "The energy level must be between 1 and 10.";
}
if ($weight != "" && (!is_numeric($weight) || $weight < 30 || $weight > 250)) {
    $errors[] = "The body weight must be between 30 and 250 kg.";
}
if (strlen($notes) > 200) {
    $errors[] = "The note can have 200 characters at most.";
}

if (count($errors) > 0) {
    error_box($errors);
    page_bottom();
    exit;
}

// ---------- 3. INSERT the workout ----------
$muscleText  = implode(", ", $muscles);
$weightValue = ($weight == "") ? null : (float) $weight;
$dateText    = $date->format("Y-m-d");

$insert = $db->prepare("INSERT INTO workout_logs (member_code, workout_date, workout_type, duration_minutes,
                        intensity, muscles, energy, body_weight, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$insert->bind_param("sssissids", $memberCode, $dateText, $type, $minutes, $intensity, $muscleText, $energy, $weightValue, $notes);
$insert->execute();
$logId = $db->insert_id;

// ---------- 4. the totals of this member (SELECT with COUNT, SUM and AVG) ----------
$q = $db->prepare("SELECT COUNT(*) AS n, SUM(duration_minutes) AS minutes, AVG(duration_minutes) AS average
                   FROM workout_logs WHERE member_code = ?");
$q->bind_param("s", $memberCode);
$q->execute();
$totals = $q->get_result()->fetch_assoc();
?>
        <div class="alert alert-success border-0 shadow-sm rounded-4 d-flex gap-3 align-items-center">
            <i class="bi bi-activity fs-2"></i>
            <div>
                <strong class="fs-5">Workout #<?php echo e($logId); ?> is saved, <?php echo e(explode(" ", $member["full_name"])[0]); ?>.</strong><br />
                <?php echo e(ucfirst($type)); ?> for <?php echo e($minutes); ?> minutes on
                <?php echo e($date->format("l j F Y")); ?> at <strong><?php echo e($intensity); ?></strong> intensity.
            </div>
        </div>
        <div class="row g-3 mb-4 text-center">
            <div class="col-sm-4"><div class="card border-0 shadow-sm rounded-4"><div class="card-body">
                <p class="display-6 fw-bold text-success mb-0"><?php echo e($totals["n"]); ?></p>
                <p class="text-body-secondary mb-0">workouts logged</p>
            </div></div></div>
            <div class="col-sm-4"><div class="card border-0 shadow-sm rounded-4"><div class="card-body">
                <p class="display-6 fw-bold text-success mb-0"><?php echo e((int) $totals["minutes"]); ?></p>
                <p class="text-body-secondary mb-0">minutes in total</p>
            </div></div></div>
            <div class="col-sm-4"><div class="card border-0 shadow-sm rounded-4"><div class="card-body">
                <p class="display-6 fw-bold text-success mb-0"><?php echo e(round($totals["average"])); ?></p>
                <p class="text-body-secondary mb-0">minutes on average</p>
            </div></div></div>
        </div>
<?php
// ---------- 5. the five newest workouts of this member ----------
$q = $db->prepare("SELECT workout_date, workout_type, duration_minutes, intensity, muscles, energy, body_weight
                   FROM workout_logs WHERE member_code = ? ORDER BY workout_date DESC, log_id DESC LIMIT 5");
$q->bind_param("s", $memberCode);
$q->execute();
$result = $q->get_result();
?>
        <h2 class="h4 fw-bold border-start border-warning border-4 ps-3 mb-3">Your last five workouts</h2>
        <div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-4">
            <table class="table table-striped align-middle mb-0">
                <thead class="table-success"><tr><th>Date</th><th>Type</th><th>Minutes</th><th>Intensity</th><th>Muscles</th><th>Energy</th><th>Weight</th></tr></thead>
                <tbody>
<?php
while ($row = $result->fetch_assoc()) {
    echo "                    <tr><td>" . e(date("j M Y", strtotime($row["workout_date"]))) . "</td><td>" . e(ucfirst($row["workout_type"]))
       . "</td><td>" . e($row["duration_minutes"]) . "</td><td>" . e(ucfirst($row["intensity"])) . "</td><td>"
       . e($row["muscles"] == "" ? "-" : $row["muscles"]) . "</td><td>" . e($row["energy"]) . "</td><td>"
       . e($row["body_weight"] == null ? "-" : $row["body_weight"] . " kg") . "</td></tr>\n";
}
?>
                </tbody>
            </table>
        </div>
        <a class="btn btn-success rounded-pill" href="dashboard.html"><i class="bi bi-person-circle me-1"></i>Back to My Account</a>
        <a class="btn btn-outline-secondary rounded-pill" href="index.html"><i class="bi bi-house me-1"></i>Back to Home</a>
<?php
page_bottom();
