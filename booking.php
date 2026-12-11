<?php
/* =====================================================================
   booking.php  -  receives the CLASS BOOKING form (classes.html)
   ---------------------------------------------------------------------
   Checks: the member exists, the class exists and is not full, and the
   chosen date is in the future AND on the same weekday as the class.
   Then two SQL statements run together (a "transaction"):
     INSERT INTO bookings ...                       (save the booking)
     UPDATE gym_classes SET places_left = places_left - 1   (one place less)
   Finally all the bookings of this member are shown in a table (SELECT + JOIN).
   ===================================================================== */
require "php/db.php";
require "php/layout.php";

page_top("Class Booking", "Your Class Booking", "We checked the class and saved your place.", "classes.html", "calendar-check");

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    alert_box("info", 'Please use the <a class="alert-link" href="classes.html">booking form</a> first.');
    page_bottom();
    exit;
}

// ---------- 1. read the form ----------
$memberCode = strtoupper(post("member_id"));
$fullName   = post("full_name");
$classId    = post_int("class_id");
$classDate  = post("class_date");
$reminders  = array_values(array_intersect(post_list("reminder"), ["sms", "email"]));
$notes      = post("notes");

// ---------- 2. check ----------
$errors = [];
$member = null;
$class  = null;

if (!preg_match("/^NSH-[0-9]{4}$/", $memberCode)) {
    $errors[] = "The membership number looks like NSH-1001.";
} else {
    // SELECT: is this a real member?
    $q = $db->prepare("SELECT member_code, full_name, gender FROM members WHERE member_code = ?");
    $q->bind_param("s", $memberCode);
    $q->execute();
    $member = $q->get_result()->fetch_assoc();
    if ($member == null) {
        $errors[] = "We cannot find the membership number $memberCode. Please register first.";
    }
}

if (!preg_match("/^[A-Za-z\x{0621}-\x{064A} ]{3,60}$/u", $fullName)) {
    $errors[] = "Please write your full name (3 to 60 letters and spaces).";
}
if (strlen($notes) > 200) {
    $errors[] = "The notes for the trainer can have 200 characters at most.";
}

// SELECT: the chosen class
$q = $db->prepare("SELECT * FROM gym_classes WHERE class_id = ?");
$q->bind_param("i", $classId);
$q->execute();
$class = $q->get_result()->fetch_assoc();
if ($class == null) {
    $errors[] = "Please choose a class from the list.";
} elseif ($class["places_left"] == 0) {
    $errors[] = "Sorry, " . $class["name"] . " on " . $class["day"] . " is full.";
} elseif ($member != null && (($class["who"] == "Women" && $member["gender"] == "male")
                           || ($class["who"] == "Men" && $member["gender"] == "female"))) {
    // logical check: men-only and women-only classes
    $errors[] = $class["name"] . " on " . $class["day"] . " is for " . strtolower($class["who"]) . " only. Please choose another class.";
}

// the date: today or later, and the same weekday as the class
$date = to_date($classDate);
if ($date === false) {
    $errors[] = "Please choose a date.";
} elseif ($date < new DateTime("today")) {
    $errors[] = "The date cannot be in the past.";
} elseif ($class != null && $date->format("l") != $class["day"]) {
    // format("l") gives the day name, e.g. "Saturday"
    $errors[] = $class["name"] . " is on " . $class["day"] . "s, but " . $date->format("j F Y") . " is a " . $date->format("l") . ".";
}

// the same member cannot book the same class on the same day twice
if (count($errors) == 0) {
    $q = $db->prepare("SELECT booking_id FROM bookings WHERE member_code = ? AND class_id = ? AND class_date = ?");
    $q->bind_param("sis", $memberCode, $classId, $classDate);
    $q->execute();
    if ($q->get_result()->num_rows > 0) {
        $errors[] = "You already booked this class on this day.";
    }
}

if (count($errors) > 0) {
    error_box($errors);
    page_bottom();
    exit;
}

// ---------- 3. save: INSERT the booking and UPDATE the places (together) ----------
$reminderText = implode(", ", $reminders);
$db->begin_transaction();
try {
    $insert = $db->prepare("INSERT INTO bookings (member_code, class_id, class_date, reminder, notes) VALUES (?, ?, ?, ?, ?)");
    $insert->bind_param("sisss", $memberCode, $classId, $classDate, $reminderText, $notes);
    $insert->execute();

    $update = $db->prepare("UPDATE gym_classes SET places_left = places_left - 1 WHERE class_id = ? AND places_left > 0");
    $update->bind_param("i", $classId);
    $update->execute();
    if ($update->affected_rows == 0) {
        // someone took the last place a moment ago: undo the booking
        throw new mysqli_sql_exception("The class became full.");
    }

    $db->commit();                       // both statements are saved
} catch (mysqli_sql_exception $error) {
    $db->rollback();                     // something failed: save nothing
    error_box(["The booking could not be saved. Please try again."]);
    page_bottom();
    exit;
}

// ---------- 4. show all bookings of this member (SELECT + JOIN) ----------
$q = $db->prepare(
    "SELECT b.class_date, c.day, c.start_time, c.name, c.trainer, c.who, c.places_left, b.reminder
     FROM bookings b JOIN gym_classes c ON c.class_id = b.class_id
     WHERE b.member_code = ?
     ORDER BY b.class_date");
$q->bind_param("s", $memberCode);
$q->execute();
$rows = $q->get_result();
?>
        <div class="alert alert-success border-0 shadow-sm rounded-4 d-flex gap-3 align-items-center">
            <i class="bi bi-check-circle-fill fs-2"></i>
            <div>
                <strong class="fs-5">Booked! See you on <?php echo e($date->format("l j F")); ?>
                at <?php echo e(date("g:i A", strtotime($class["start_time"]))); ?>.</strong><br />
                <?php echo e($class["name"]); ?> with Coach <?php echo e($class["trainer"]); ?>.
                Places left in this class now: <strong><?php echo e($class["places_left"] - 1); ?> / <?php echo e($class["max_places"]); ?></strong>
            </div>
        </div>

        <h2 class="h3 fw-bold border-start border-warning border-4 ps-3 mb-3">All bookings of <?php echo e($member["full_name"]); ?></h2>
        <div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-4">
            <table class="table table-striped table-hover align-middle text-center mb-0">
                <thead class="table-success">
                    <tr><th>Date</th><th>Day</th><th>Time</th><th>Class</th><th>Trainer</th><th>Who</th><th>Reminder</th></tr>
                </thead>
                <tbody>
<?php while ($row = $rows->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo e(date("j M Y", strtotime($row["class_date"]))); ?></td>
                        <td><?php echo e($row["day"]); ?></td>
                        <td><?php echo e(date("g:i A", strtotime($row["start_time"]))); ?></td>
                        <td class="fw-semibold"><?php echo e($row["name"]); ?></td>
                        <td><?php echo e($row["trainer"]); ?></td>
                        <td><?php echo e($row["who"]); ?></td>
                        <td><?php echo $row["reminder"] == "" ? "&ndash;" : e($row["reminder"]); ?></td>
                    </tr>
<?php } ?>
                </tbody>
            </table>
        </div>
        <p class="small text-body-secondary">Cannot come? Please cancel at reception so another member can take your place.</p>
        <a class="btn btn-success rounded-pill" href="classes.html"><i class="bi bi-arrow-left me-1"></i>Back to the timetable</a>
        <a class="btn btn-outline-success rounded-pill" href="search.php?type=classes&amp;only_free=1"><i class="bi bi-search me-1"></i>Find another class</a>
<?php
page_bottom();
