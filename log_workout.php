<?php
/* =====================================================================
   log_workout.php  -  receives the LOG A WORKOUT form (dashboard.html)
   ---------------------------------------------------------------------
   INSERT the workout into "workout_logs", then SELECT the member's
   workouts with totals grouped by type (GROUP BY) and show them.
   ===================================================================== */
require "php/db.php";
require "php/layout.php";

page_top("Log a Workout", "Workout Saved", "Showing up is what matters most.", "", "journal-check");

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    alert_box("info", 'Please use the <a class="alert-link" href="dashboard.html#log">Log a Workout</a> form.');
    page_bottom();
    exit;
}

$memberCode = strtoupper(post("member_code"));
$date       = post("workout_date");
$type       = post("workout_type");
$minutes    = post_int("duration_minutes");
$intensity  = post("intensity");
$muscles    = array_values(array_intersect(post_list("muscles"), ["legs", "chest", "back", "core", "arms"]));
$energy     = post_int("energy");
$weightText = post("body_weight");
$notes      = post("notes");

$errors = [];
// the member must exist (SELECT)
$q = $db->prepare("SELECT full_name FROM members WHERE member_code = ?");
$q->bind_param("s", $memberCode);
$q->execute();
$member = $q->get_result()->fetch_assoc();
if ($member == null) {
    $errors[] = "We cannot find the membership number '$memberCode'.";
}
$d = to_date($date);
if ($d === false || $d > new DateTime("today") || $d < new DateTime("-1 year")) {
    $errors[] = "The workout date must be in the last 12 months (today or earlier).";
}
if (!in_array($type, ["strength", "cardio", "class", "stretch"])) {
    $errors[] = "Please choose the type of workout.";
}
if ($minutes < 5 || $minutes > 300) {
    $errors[] = "The duration must be 5 to 300 minutes.";
}
if (!in_array($intensity, ["easy", "medium", "hard"])) {
    $errors[] = "Please choose how hard it was.";
}
if ($energy < 1 || $energy > 10) {
    $errors[] = "Energy must be from 1 to 10.";
}
if (strlen($notes) > 200) {
    $errors[] = "The notes can have 200 characters at most.";
}
// body weight is optional: empty = NULL in the database
$weight = null;
if ($weightText != "") {
    if (!is_numeric($weightText) || $weightText < 30 || $weightText > 250) {
        $errors[] = "Body weight must be 30 to 250 kg, or empty.";
    } else {
        $weight = (float)$weightText;
    }
}

if (count($errors) > 0) {
    error_box($errors);
    page_bottom();
    exit;
}

$muscleText = implode(", ", $muscles);
$insert = $db->prepare(
    "INSERT INTO workout_logs (member_code, workout_date, workout_type, duration_minutes, intensity, muscles, energy, body_weight, notes)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$insert->bind_param("sssissids", $memberCode, $date, $type, $minutes, $intensity, $muscleText, $energy, $weight, $notes);
$insert->execute();

// totals for each type of workout (GROUP BY)
$q = $db->prepare(
    "SELECT workout_type, COUNT(*) AS sessions, SUM(duration_minutes) AS minutes, ROUND(AVG(energy), 1) AS energy
     FROM workout_logs WHERE member_code = ? GROUP BY workout_type ORDER BY minutes DESC");
$q->bind_param("s", $memberCode);
$q->execute();
$groups = $q->get_result();
$grandTotal = 0;
?>
        <div class="alert alert-success border-0 shadow-sm rounded-4 d-flex gap-3 align-items-center">
            <i class="bi bi-trophy-fill fs-2 text-warning"></i>
            <div><strong class="fs-5">Well done, <?php echo e(explode(" ", $member["full_name"])[0]); ?>!</strong>
            Your <?php echo e($minutes); ?>-minute <?php echo e($type); ?> workout on <?php echo e($d->format("j F")); ?> is saved.</div>
        </div>

        <h2 class="h3 fw-bold border-start border-warning border-4 ps-3 mb-3">Your training by type</h2>
        <div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-4">
            <table class="table table-striped align-middle text-center mb-0">
                <thead class="table-success"><tr><th>Type</th><th>Sessions</th><th>Minutes</th><th>Average energy</th></tr></thead>
                <tbody>
<?php while ($row = $groups->fetch_assoc()) { $grandTotal += $row["minutes"]; ?>
                    <tr><td class="fw-semibold"><?php echo e(ucfirst($row["workout_type"])); ?></td><td><?php echo e($row["sessions"]); ?></td>
                        <td><?php echo e($row["minutes"]); ?></td><td><?php echo e($row["energy"]); ?> / 10</td></tr>
<?php } ?>
                </tbody>
                <tfoot class="table-warning fw-bold"><tr><td>Total</td><td></td><td><?php echo e($grandTotal); ?> min</td><td></td></tr></tfoot>
            </table>
        </div>
        <a class="btn btn-success rounded-pill" href="dashboard.html#log"><i class="bi bi-plus-circle me-1"></i>Log another workout</a>
<?php
page_bottom();
