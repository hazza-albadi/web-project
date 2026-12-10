<?php
/* =====================================================================
   booking.php  -  receives the BOOKING form (classes.html)
   ---------------------------------------------------------------------
   1. Read the class booking form of Part III.
   2. Check it again in PHP: the member must exist, the class must be in
      the timetable, the date must be a real date in the next 30 days and
      the class must really run on that day of the week.
   3. INSERT the booking, then lower places_left in gym_classes by one.
   4. Show the booking and every booking of that member in a table.
   ===================================================================== */
require "php/db.php";
require "php/layout.php";

page_top("Booking", "Booking Confirmed", "Your place in the class is saved in our database.", "classes.html", "calendar-check");

// someone opened booking.php directly, without sending the form
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    alert_box("info", 'Please use the <a class="alert-link" href="classes.html#booking">booking form</a> first.');
    page_bottom();
    exit;
}

// ---------- 1. read the form ----------
$memberCode = strtoupper(str_replace(" ", "", post("member_id")));
$fullName   = post("full_name");
$className  = post("class_name");
$classDate  = post("class_date");
$reminders  = post_list("reminder");
$notes      = post("notes");

// ---------- 2. check everything ----------
$errors = [];

// the membership number must belong to a real member (SELECT)
$member = false;
if (!preg_match("/^NSH-[0-9]{4}$/", $memberCode)) {
    $errors[] = "The membership number looks like NSH-1001.";
} else {
    $q = $db->prepare("SELECT member_code, full_name FROM members WHERE member_code = ?");
    $q->bind_param("s", $memberCode);
    $q->execute();
    $member = $q->get_result()->fetch_assoc();
    if (!$member) {
        $errors[] = "We cannot find a member with the number " . $memberCode . ".";
    }
}

// the class must be in the timetable (SELECT)
$class = false;
if ($className == "") {
    $errors[] = "Please choose a class.";
} else {
    $q = $db->prepare("SELECT class_id, name, trainer, day, start_time, places_left
                       FROM gym_classes WHERE name = ? ORDER BY class_id LIMIT 1");
    $q->bind_param("s", $className);
    $q->execute();
    $class = $q->get_result()->fetch_assoc();
    if (!$class) {
        $errors[] = "The class " . $className . " is not in our timetable.";
    } elseif ($class["places_left"] == 0) {
        $errors[] = "Sorry, " . $class["name"] . " is full. Please choose another class or another day.";
    }
}

// the date: a real date, not in the past, and not more than 30 days ahead
$date = to_date($classDate);
if ($date === false) {
    $errors[] = "Please choose the date of the class.";
} else {
    $today = new DateTime("today");
    if ($date < $today) {
        $errors[] = "The class date cannot be in the past.";
    } elseif ($date > (new DateTime("today"))->modify("+30 days")) {
        $errors[] = "You can book a class up to 30 days ahead.";
    }
}

// logical check: a class only runs on one day of the week
if ($class && $date) {
    if ($date->format("l") != $class["day"]) {
        $next = clone $date;
        while ($next->format("l") != $class["day"]) {
            $next->modify("+1 day");
        }
        $errors[] = $class["name"] . " is on " . $class["day"] . ", so " . $date->format("j F Y")
                  . " (" . $date->format("l") . ") is not a class day. The next " . $class["day"]
                  . " is " . $next->format("j F Y") . ".";
    }
}

if (count($reminders) == 0) {
    $errors[] = "Please choose how we should remind you.";
}
if (strlen($notes) > 200) {
    $errors[] = "The note can have 200 characters at most.";
}

// the same member cannot book the same class twice on the same day
if (count($errors) == 0) {
    $q = $db->prepare("SELECT booking_id FROM bookings WHERE member_code = ? AND class_id = ? AND class_date = ?");
    $q->bind_param("sis", $memberCode, $class["class_id"], $classDate);
    $q->execute();
    if ($q->get_result()->num_rows > 0) {
        $errors[] = "You already have a place in this class on " . $date->format("j F Y") . ".";
    }
}

if (count($errors) > 0) {
    error_box($errors);
    page_bottom();
    exit;
}

// ---------- 3. INSERT the booking and lower the free places ----------
$reminderText = implode(", ", $reminders);
$classId = (int) $class["class_id"];

$db->begin_transaction();
$insert = $db->prepare("INSERT INTO bookings (member_code, class_id, class_date, reminder, notes) VALUES (?, ?, ?, ?, ?)");
$insert->bind_param("sisss", $memberCode, $classId, $classDate, $reminderText, $notes);
$insert->execute();
$bookingId = $db->insert_id;

$update = $db->prepare("UPDATE gym_classes SET places_left = places_left - 1 WHERE class_id = ? AND places_left > 0");
$update->bind_param("i", $classId);
$update->execute();
$db->commit();

// the free places after this booking (SELECT)
$q = $db->prepare("SELECT places_left FROM gym_classes WHERE class_id = ?");
$q->bind_param("i", $classId);
$q->execute();
$placesLeft = $q->get_result()->fetch_assoc()["places_left"];
?>
        <div class="alert alert-success border-0 shadow-sm rounded-4 d-flex gap-3 align-items-center">
            <i class="bi bi-calendar-check-fill fs-2"></i>
            <div>
                <strong class="fs-5">Booking #<?php echo e($bookingId); ?> is saved, <?php echo e(explode(" ", $member["full_name"])[0]); ?>.</strong><br />
                <strong><?php echo e($class["name"]); ?></strong> with <?php echo e($class["trainer"]); ?> on
                <strong><?php echo e($date->format("l j F Y")); ?></strong> at
                <?php echo e(substr($class["start_time"], 0, 5)); ?>. We will remind you by <?php echo e($reminderText); ?>.
                <?php echo e($placesLeft); ?> place(s) are left in this class.
            </div>
        </div>

        <div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-4">
            <table class="table table-striped align-middle mb-0 caption-top">
                <caption class="px-2">The booking we saved</caption>
                <thead class="table-success"><tr><th>Membership</th><th>Name</th><th>Class</th><th>Day</th><th>Time</th><th>Date</th><th>Reminder</th></tr></thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold"><?php echo e($member["member_code"]); ?></td>
                        <td><?php echo e($member["full_name"]); ?></td>
                        <td><?php echo e($class["name"]); ?></td>
                        <td><?php echo e($class["day"]); ?></td>
                        <td><?php echo e(substr($class["start_time"], 0, 5)); ?></td>
                        <td><?php echo e($date->format("j M Y")); ?></td>
                        <td><?php echo e($reminderText); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
<?php
// ---------- 4. the other bookings of this member ----------
$q = $db->prepare("SELECT b.class_date, c.name, c.day, c.start_time, c.trainer
                   FROM bookings b JOIN gym_classes c ON c.class_id = b.class_id
                   WHERE b.member_code = ? ORDER BY b.class_date");
$q->bind_param("s", $memberCode);
$q->execute();
$result = $q->get_result();
?>
        <h2 class="h4 fw-bold border-start border-warning border-4 ps-3 mb-3">All your bookings</h2>
        <div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-4">
            <table class="table table-striped align-middle mb-0">
                <thead class="table-success"><tr><th>Date</th><th>Class</th><th>Day</th><th>Time</th><th>Trainer</th></tr></thead>
                <tbody>
<?php
while ($row = $result->fetch_assoc()) {
    echo "                    <tr><td>" . e(date("j M Y", strtotime($row["class_date"]))) . "</td><td>" . e($row["name"])
       . "</td><td>" . e($row["day"]) . "</td><td>" . e(substr($row["start_time"], 0, 5)) . "</td><td>"
       . e($row["trainer"]) . "</td></tr>\n";
}
?>
                </tbody>
            </table>
        </div>
        <a class="btn btn-success rounded-pill" href="dashboard.html"><i class="bi bi-person-circle me-1"></i>My Account</a>
        <a class="btn btn-outline-secondary rounded-pill" href="classes.html"><i class="bi bi-calendar-week me-1"></i>Back to Classes</a>
<?php
page_bottom();
