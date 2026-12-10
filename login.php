<?php
/* =====================================================================
   login.php  -  the LOGIN form of dashboard.html ("My Account")
   ---------------------------------------------------------------------
   1. Read the email and the password of the form.
   2. SELECT the member and the plan with that email.
   3. Compare the password with password_hash (the table never keeps the
      real password), then show the member with the bookings, the workout
      log and the feedback, all read from MySQL.
   ===================================================================== */
require "php/db.php";
require "php/layout.php";

page_top("My Account", "My Account", "Log in with the email and the password you used to register.", "dashboard.html", "person-circle");

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    alert_box("info", 'Please use the <a class="alert-link" href="dashboard.html">login form</a> first.
        New here? <a class="alert-link" href="plans.html#join">Register first</a>.');
    page_bottom();
    exit;
}

// ---------- 1. read the form ----------
$email    = strtolower(post("email"));
$password = password("password");

if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || $password == "") {
    error_box(["Please write your email and your password."]);
    page_bottom();
    exit;
}

// ---------- 2. SELECT the member and the plan ----------
$q = $db->prepare("SELECT m.*, p.name AS plan_name, p.months, p.price, p.category
                   FROM members m JOIN plans p ON p.plan_id = m.plan_id
                   WHERE m.email = ?");
$q->bind_param("s", $email);
$q->execute();
$member = $q->get_result()->fetch_assoc();

if (!$member || password_verify($password, $member["password_hash"]) == false) {
    alert_box("danger", '<i class="bi bi-x-circle me-2"></i><strong>Wrong email or password.</strong>
        Please try again, or register if you are not a member yet.');
    page_bottom();
    exit;
}

// the membership ends start_date + the months of the plan
$code  = $member["member_code"];
$start = new DateTime($member["start_date"]);
$end   = (clone $start)->modify("+" . (int) $member["months"] . " months");
$daysLeft = max(0, (int) (new DateTime("today"))->diff($end)->format("%r%a"));

// how many bookings and how many minutes this member has (SELECT COUNT, SUM)
$q = $db->prepare("SELECT COUNT(*) AS n FROM bookings WHERE member_code = ?");
$q->bind_param("s", $code);
$q->execute();
$bookingCount = $q->get_result()->fetch_assoc()["n"];

$q = $db->prepare("SELECT COUNT(*) AS n, SUM(duration_minutes) AS minutes FROM workout_logs WHERE member_code = ?");
$q->bind_param("s", $code);
$q->execute();
$workout = $q->get_result()->fetch_assoc();
?>
        <div class="alert alert-success border-0 shadow-sm rounded-4 d-flex gap-3 align-items-center mb-4">
            <i class="bi bi-person-check-fill fs-2"></i>
            <div>
                <strong class="fs-5">Welcome back, <?php echo e(explode(" ", $member["full_name"])[0]); ?>.</strong><br />
                Membership <?php echo e($code); ?>, <?php echo e($member["plan_name"]); ?> plan, <?php echo e($daysLeft); ?> days left.
            </div>
        </div>

        <div class="row g-3 mb-4 text-center">
            <div class="col-sm-4"><div class="card h-100 border-0 shadow-sm rounded-4"><div class="card-body">
                <p class="text-body-secondary small mb-1">Days left</p>
                <p class="display-5 fw-bold text-success mb-0"><?php echo e($daysLeft); ?></p>
                <p class="small mb-0">ends <?php echo e($end->format("j M Y")); ?></p>
            </div></div></div>
            <div class="col-sm-4"><div class="card h-100 border-0 shadow-sm rounded-4"><div class="card-body">
                <p class="text-body-secondary small mb-1">Class bookings</p>
                <p class="display-5 fw-bold text-success mb-0"><?php echo e($bookingCount); ?></p>
                <p class="small mb-0">saved in bookings</p>
            </div></div></div>
            <div class="col-sm-4"><div class="card h-100 border-0 shadow-sm rounded-4"><div class="card-body">
                <p class="text-body-secondary small mb-1">Minutes trained</p>
                <p class="display-5 fw-bold text-success mb-0"><?php echo e((int) $workout["minutes"]); ?></p>
                <p class="small mb-0"><?php echo e($workout["n"]); ?> workouts logged</p>
            </div></div></div>
        </div>

        <div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-4">
            <table class="table table-striped align-middle mb-0 caption-top">
                <caption class="px-2">Your membership in the members table</caption>
                <thead class="table-success"><tr><th>Code</th><th>Name</th><th>Email</th><th>Phone</th><th>Plan</th><th>Price</th><th>Started</th><th>Interests</th></tr></thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold"><?php echo e($code); ?></td>
                        <td><?php echo e($member["full_name"]); ?></td>
                        <td><?php echo e($member["email"]); ?></td>
                        <td><?php echo e($member["phone"]); ?></td>
                        <td><?php echo e($member["plan_name"]); ?></td>
                        <td><?php echo e(money($member["price"])); ?></td>
                        <td><?php echo e(date("j M Y", strtotime($member["start_date"]))); ?></td>
                        <td><?php echo e($member["interests"] == "" ? "-" : $member["interests"]); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
<?php
// ---------- 3. the class bookings of this member ----------
$q = $db->prepare("SELECT b.class_date, c.name, c.day, c.start_time, c.trainer
                   FROM bookings b JOIN gym_classes c ON c.class_id = b.class_id
                   WHERE b.member_code = ? ORDER BY b.class_date DESC");
$q->bind_param("s", $code);
$q->execute();
$bookings = $q->get_result();
?>
        <h2 class="h4 fw-bold border-start border-warning border-4 ps-3 mb-3">My class bookings</h2>
        <div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-4">
            <table class="table table-striped align-middle mb-0">
                <thead class="table-success"><tr><th>Date</th><th>Class</th><th>Day</th><th>Time</th><th>Trainer</th></tr></thead>
                <tbody>
<?php
if ($bookings->num_rows == 0) {
    echo '                    <tr><td colspan="5" class="text-body-secondary">No bookings yet.</td></tr>' . "\n";
}
while ($row = $bookings->fetch_assoc()) {
    echo "                    <tr><td>" . e(date("j M Y", strtotime($row["class_date"]))) . "</td><td>" . e($row["name"])
       . "</td><td>" . e($row["day"]) . "</td><td>" . e(substr($row["start_time"], 0, 5)) . "</td><td>"
       . e($row["trainer"]) . "</td></tr>\n";
}
?>
                </tbody>
            </table>
        </div>
<?php
// ---------- 4. the workout log of this member ----------
$q = $db->prepare("SELECT workout_date, workout_type, duration_minutes, intensity, muscles, energy, body_weight
                   FROM workout_logs WHERE member_code = ? ORDER BY workout_date DESC, log_id DESC LIMIT 5");
$q->bind_param("s", $code);
$q->execute();
$logs = $q->get_result();
?>
        <h2 class="h4 fw-bold border-start border-warning border-4 ps-3 mb-3">My last five workouts</h2>
        <div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-4">
            <table class="table table-striped align-middle mb-0">
                <thead class="table-success"><tr><th>Date</th><th>Type</th><th>Minutes</th><th>Intensity</th><th>Muscles</th><th>Energy</th><th>Weight</th></tr></thead>
                <tbody>
<?php
if ($logs->num_rows == 0) {
    echo '                    <tr><td colspan="7" class="text-body-secondary">No workouts logged yet.</td></tr>' . "\n";
}
while ($row = $logs->fetch_assoc()) {
    echo "                    <tr><td>" . e(date("j M Y", strtotime($row["workout_date"]))) . "</td><td>" . e(ucfirst($row["workout_type"]))
       . "</td><td>" . e($row["duration_minutes"]) . "</td><td>" . e(ucfirst($row["intensity"])) . "</td><td>"
       . e($row["muscles"] == "" ? "-" : $row["muscles"]) . "</td><td>" . e($row["energy"]) . "</td><td>"
       . e($row["body_weight"] == null ? "-" : $row["body_weight"] . " kg") . "</td></tr>\n";
}
?>
                </tbody>
            </table>
        </div>
<?php
// ---------- 5. the feedback of this member ----------
$q = $db->prepare("SELECT rating, comment, created_at FROM feedback WHERE member_code = ? ORDER BY feedback_id DESC LIMIT 3");
$q->bind_param("s", $code);
$q->execute();
$comments = $q->get_result();
?>
        <h2 class="h4 fw-bold border-start border-warning border-4 ps-3 mb-3">My feedback</h2>
        <div class="row g-3 mb-4">
<?php
if ($comments->num_rows == 0) {
    echo '            <div class="col-12"><p class="text-body-secondary">You have not answered the questionnaire yet.</p></div>' . "\n";
}
while ($row = $comments->fetch_assoc()) {
    echo '            <div class="col-md-4"><div class="card h-100 border-0 shadow-sm rounded-4"><div class="card-body">' . "\n";
    echo '                <p class="text-warning mb-1">' . str_repeat("&#9733;", (int) $row["rating"]) . str_repeat("&#9734;", 5 - (int) $row["rating"]) . "</p>\n";
    echo '                <p class="small mb-0">&ldquo;' . e($row["comment"]) . "&rdquo;</p>\n";
    echo "            </div></div></div>\n";
}
?>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-success rounded-pill" href="classes.html#booking"><i class="bi bi-calendar-plus me-1"></i>Book a class</a>
            <a class="btn btn-outline-success rounded-pill" href="dashboard.html#workout"><i class="bi bi-activity me-1"></i>Log a workout</a>
            <a class="btn btn-outline-secondary rounded-pill" href="questionnaire.html"><i class="bi bi-chat-heart me-1"></i>Give feedback</a>
        </div>
<?php
page_bottom();
