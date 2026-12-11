<?php
/* =====================================================================
   login.php  -  receives the MEMBER LOGIN form (dashboard.html)
   ---------------------------------------------------------------------
   1. SELECT the member with this email.
   2. password_verify() compares the typed password with the saved hash.
   3. If correct, three more SELECT queries show the member's data:
        - the member and the plan           (JOIN members + plans)
        - the class bookings                (JOIN bookings + gym_classes)
        - the workouts and their totals     (workout_logs, SUM and COUNT)
   ===================================================================== */
require "php/db.php";
require "php/layout.php";

page_top("My Account", "My Account", "Your membership, bookings and workouts from our database.", "", "person-circle");

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    alert_box("info", 'Please log in from <a class="alert-link" href="dashboard.html">My Account</a>.');
    page_bottom();
    exit;
}

$email    = post("email");
$password = password("password");

// ---------- 1. find the member ----------
$member = null;
if (filter_var($email, FILTER_VALIDATE_EMAIL) && $password != "") {
    $q = $db->prepare(
        "SELECT m.*, p.name AS plan_name, p.months, p.price
         FROM members m JOIN plans p ON p.plan_id = m.plan_id
         WHERE m.email = ?");
    $q->bind_param("s", $email);
    $q->execute();
    $member = $q->get_result()->fetch_assoc();
}

// ---------- 2. check the password ----------
// we give the same message for a wrong email and a wrong password (safer)
if ($member == null || !password_verify($password, $member["password_hash"])) {
    error_box(["The email or the password is not correct."]);
    echo '<p class="small text-body-secondary mt-3">Demo account: salim.habsi@gmail.com / Nashaat2026</p>';
    page_bottom();
    exit;
}

$code = $member["member_code"];

// days left in the membership (start date + months - today)
$end = new DateTime($member["start_date"]);
$end->modify("+" . max(1, (int)$member["months"]) . " month");
$today = new DateTime("today");
$daysLeft = ($end > $today) ? $today->diff($end)->days : 0;

// ---------- 3a. bookings ----------
$q = $db->prepare(
    "SELECT b.class_date, c.start_time, c.name, c.trainer
     FROM bookings b JOIN gym_classes c ON c.class_id = b.class_id
     WHERE b.member_code = ? ORDER BY b.class_date");
$q->bind_param("s", $code);
$q->execute();
$bookings = $q->get_result();

// ---------- 3b. workouts + totals ----------
$q = $db->prepare("SELECT * FROM workout_logs WHERE member_code = ? ORDER BY workout_date DESC");
$q->bind_param("s", $code);
$q->execute();
$workouts = $q->get_result();

$q = $db->prepare("SELECT COUNT(*) AS sessions, COALESCE(SUM(duration_minutes), 0) AS minutes FROM workout_logs WHERE member_code = ?");
$q->bind_param("s", $code);
$q->execute();
$totals = $q->get_result()->fetch_assoc();
?>
        <h2 class="h3 fw-bold mb-4">Welcome back, <?php echo e(explode(" ", $member["full_name"])[0]); ?>
            <span class="badge rounded-pill text-bg-success fs-6 align-middle"><?php echo e($code); ?></span></h2>

        <div class="row g-3 text-center mb-4">
            <div class="col-sm-4"><div class="card h-100 border-0 shadow-sm rounded-4"><div class="card-body">
                <p class="text-body-secondary small mb-1">Plan</p>
                <p class="fs-4 fw-bold text-success mb-0"><?php echo e($member["plan_name"]); ?></p>
                <p class="small mb-0"><?php echo e($daysLeft); ?> days left (ends <?php echo e($end->format("j M Y")); ?>)</p>
            </div></div></div>
            <div class="col-sm-4"><div class="card h-100 border-0 shadow-sm rounded-4"><div class="card-body">
                <p class="text-body-secondary small mb-1">Workouts logged</p>
                <p class="display-6 fw-bold text-success mb-0"><?php echo e($totals["sessions"]); ?></p>
            </div></div></div>
            <div class="col-sm-4"><div class="card h-100 border-0 shadow-sm rounded-4"><div class="card-body">
                <p class="text-body-secondary small mb-1">Total training time</p>
                <p class="display-6 fw-bold text-success mb-0"><?php echo e($totals["minutes"]); ?> <span class="fs-6">min</span></p>
            </div></div></div>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <h3 class="h5 fw-bold border-start border-warning border-4 ps-3">My class bookings</h3>
                <div class="table-responsive bg-body rounded-4 shadow-sm p-2">
                    <table class="table table-striped align-middle mb-0">
                        <thead class="table-success"><tr><th>Date</th><th>Class</th><th>Trainer</th></tr></thead>
                        <tbody>
<?php
if ($bookings->num_rows == 0) {
    echo '<tr><td colspan="3" class="text-center text-body-secondary">No bookings yet.</td></tr>';
}
while ($row = $bookings->fetch_assoc()) {
    echo "<tr><td>" . e(date("D j M", strtotime($row["class_date"]))) . " " . e(date("g:i A", strtotime($row["start_time"]))) . "</td>"
       . "<td class=\"fw-semibold\">" . e($row["name"]) . "</td><td>" . e($row["trainer"]) . "</td></tr>\n";
}
?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-7">
                <h3 class="h5 fw-bold border-start border-warning border-4 ps-3">My workouts</h3>
                <div class="table-responsive bg-body rounded-4 shadow-sm p-2">
                    <table class="table table-striped align-middle text-center mb-0">
                        <thead class="table-success"><tr><th>Date</th><th>Type</th><th>Minutes</th><th>Intensity</th><th>Weight (kg)</th></tr></thead>
                        <tbody>
<?php
if ($workouts->num_rows == 0) {
    echo '<tr><td colspan="5" class="text-body-secondary">No workouts yet.</td></tr>';
}
while ($row = $workouts->fetch_assoc()) {
    echo "<tr><td>" . e(date("j M Y", strtotime($row["workout_date"]))) . "</td><td>" . e(ucfirst($row["workout_type"])) . "</td>"
       . "<td>" . e($row["duration_minutes"]) . "</td><td>" . e(ucfirst($row["intensity"])) . "</td>"
       . "<td>" . ($row["body_weight"] === null ? "&ndash;" : e($row["body_weight"])) . "</td></tr>\n";
}
?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="mt-4">
            <a class="btn btn-success rounded-pill" href="dashboard.html#log"><i class="bi bi-journal-plus me-1"></i>Log a workout</a>
            <a class="btn btn-outline-success rounded-pill" href="classes.html"><i class="bi bi-calendar-plus me-1"></i>Book a class</a>
        </div>
<?php
page_bottom();
