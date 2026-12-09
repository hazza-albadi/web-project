<?php
/* =====================================================================
   register.php  -  receives the REGISTRATION form (plans.html)
   ---------------------------------------------------------------------
   1. Read every field with $_POST (the form uses method="post").
   2. Check every field again on the server. JavaScript already checked
      them, but a visitor can switch JavaScript off, so PHP must check too.
   3. If something is wrong -> show the list of problems.
   4. If everything is right -> INSERT the new member into the "members"
      table, then SELECT it again (with its plan) and show it in a table.
   ===================================================================== */
require "php/db.php";
require "php/layout.php";

// the values of the <select name="plan"> menu and the plan names in the database
$planNames = [
    "monthly"   => "Monthly",
    "quarter"   => "Quarter",
    "half_year" => "Half Year",
    "yearly"    => "Yearly",
    "student"   => "Student Monthly",
];

page_top("Registration", "Welcome to Nashaat", "Your registration is checked and saved in our database.", "plans.html", "person-plus");

// someone opened register.php directly, without sending the form
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    alert_box("info", 'Please fill in the <a class="alert-link" href="plans.html#join">registration form</a> first.');
    page_bottom();
    exit;
}

// ---------- 1. read the form ----------
$fullName  = post("full_name");
$email     = post("email");
$phone     = str_replace(" ", "", post("phone"));
$dob       = post("date_of_birth");
$gender    = post("gender");
$password  = password("password");            // not cleaned: spaces can be part of a password
$password2 = password("confirm_password");
$planCode  = post("plan");
$startDate = post("start_date");
$interests = array_values(array_intersect(post_list("interests"), ["hiit", "yoga", "strength", "zumba", "boxing"]));   // keep only the real choices
$notes     = post("notes");
$consent   = post("consent");

// ---------- 2. check every field (server-side validation) ----------
$errors = [];

if ($fullName == "" || strlen($fullName) < 3 || strlen($fullName) > 80) {
    $errors[] = "The full name must have 3 to 80 characters.";
} elseif (!preg_match("/^[A-Za-z\x{0621}-\x{064A}]{2,}( [A-Za-z\x{0621}-\x{064A}]{2,}){1,4}$/u", $fullName)) {
    // the same pattern as validateRegistration() in js/plans.js: 2 to 5 words, letters only
    $errors[] = "Write your first and last name, letters only (e.g. Salim Al Habsi).";
}

// the same email pattern as the JavaScript (js/plans.js)
if (!preg_match("/^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/", $email) || strlen($email) > 100) {
    $errors[] = "The email address is not correct.";
}

if (!preg_match("/^[79][0-9]{7}$/", $phone)) {
    $errors[] = "The phone must be an Omani number: 8 digits starting with 7 or 9.";
}

// date of birth: a real date and the person is 14 or older
// to_date() (php/db.php) gives the date at midnight, or false for a wrong date like 2026-02-31
$birth = to_date($dob);
if ($birth === false) {
    $errors[] = "Please choose your date of birth.";
} else {
    $age = $birth->diff(new DateTime("today"))->y;
    if ($age < 14 || $age > 90) {
        $errors[] = "You must be between 14 and 90 years old to register (you are $age).";
    }
}

if ($gender != "male" && $gender != "female") {
    $errors[] = "Please choose your gender.";
}

// password: 8+ characters with at least one letter and one digit, and the same twice
if (strlen($password) < 8 || !preg_match("/[A-Za-z]/", $password) || !preg_match("/[0-9]/", $password)) {
    $errors[] = "The password needs at least 8 characters with letters and numbers.";
} elseif ($password !== $password2) {
    $errors[] = "The two passwords are not the same.";
}

if (!array_key_exists($planCode, $planNames)) {
    $errors[] = "Please choose a plan.";
} elseif ($planCode == "student" && isset($age) && ($age < 16 || $age > 30)) {
    // logical check (the same as in JavaScript): the Student plan is for ages 16 to 30
    $errors[] = "The Student plan is for students aged 16 to 30. Please choose another plan.";
}

$start = to_date($startDate);
if ($start === false) {
    $errors[] = "Please choose a start date.";
} elseif ($start < new DateTime("today")) {
    $errors[] = "The start date cannot be in the past.";
} elseif ($start > new DateTime("today +3 months")) {
    $errors[] = "Please choose a start date in the next 3 months.";
}

if (strlen($notes) > 300) {
    $errors[] = "The notes can have 300 characters at most.";
}

if ($consent != "agreed") {
    $errors[] = "You must agree that we keep your information for your membership.";
}

// the email must not be used by another member already (SELECT query)
if (count($errors) == 0) {
    $check = $db->prepare("SELECT member_code FROM members WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $errors[] = "This email is already registered. Please log in from My Account.";
    }
}

// ---------- 3. problems -> show them and stop ----------
if (count($errors) > 0) {
    error_box($errors);
    page_bottom();
    exit;
}

// ---------- 4. save the new member (INSERT) ----------

// find the id of the chosen plan
$find = $db->prepare("SELECT plan_id FROM plans WHERE name = ?");
$find->bind_param("s", $planNames[$planCode]);
$find->execute();
$planRow = $find->get_result()->fetch_assoc();
if ($planRow == null) {                                  // staff deleted this plan on the Manage page
    error_box(["The " . $planNames[$planCode] . " plan is not sold at the moment. Please choose another plan."]);
    page_bottom();
    exit;
}
$planId = $planRow["plan_id"];

// the next membership number: NSH-1001, NSH-1002 ...
$last = $db->query("SELECT MAX(member_id) AS last_id FROM members")->fetch_assoc()["last_id"];
$memberCode = "NSH-" . (1001 + (int)$last);

$hash = password_hash($password, PASSWORD_DEFAULT);     // never save the real password
$interestText = implode(", ", $interests);              // ["hiit","yoga"] -> "hiit, yoga"

// a prepared statement: the ? are filled with bind_param, so SQL injection is not possible
$insert = $db->prepare(
    "INSERT INTO members (member_code, full_name, email, phone, date_of_birth, gender,
                          password_hash, plan_id, start_date, interests, notes)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$insert->bind_param("sssssssisss", $memberCode, $fullName, $email, $phone, $dob, $gender,
                    $hash, $planId, $startDate, $interestText, $notes);
$insert->execute();

// ---------- 5. read the new member back from the database (SELECT + JOIN) ----------
$read = $db->prepare(
    "SELECT m.member_code, m.full_name, m.email, m.phone, m.date_of_birth, m.gender,
            m.start_date, m.interests, m.notes, p.name AS plan_name, p.price, p.months, p.pt_sessions
     FROM members m JOIN plans p ON p.plan_id = m.plan_id
     WHERE m.member_code = ?");
$read->bind_param("s", $memberCode);
$read->execute();
$member = $read->get_result()->fetch_assoc();
?>
        <div class="alert alert-success border-0 shadow-sm rounded-4 d-flex gap-3 align-items-center">
            <i class="bi bi-check-circle-fill fs-2"></i>
            <div>
                <strong class="fs-5">Thank you, <?php echo e(explode(" ", $member["full_name"])[0]); ?>! You are registered.</strong><br />
                Your membership number is <span class="badge text-bg-success fs-6"><?php echo e($member["member_code"]); ?></span>
                &ndash; please keep it, you need it to book classes. Pay at reception on your first visit.
            </div>
        </div>

        <h2 class="h3 fw-bold border-start border-warning border-4 ps-3 mb-3">Your details (saved in the database)</h2>
        <div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-4">
            <table class="table table-striped align-middle mb-0">
                <tbody>
                    <tr><th class="w-25">Membership number</th><td><?php echo e($member["member_code"]); ?></td></tr>
                    <tr><th>Full name</th><td><?php echo e($member["full_name"]); ?></td></tr>
                    <tr><th>Email</th><td><?php echo e($member["email"]); ?></td></tr>
                    <tr><th>Phone</th><td><?php echo e($member["phone"]); ?></td></tr>
                    <tr><th>Date of birth</th><td><?php echo e(date("j F Y", strtotime($member["date_of_birth"]))); ?></td></tr>
                    <tr><th>Gender</th><td><?php echo e(ucfirst($member["gender"])); ?></td></tr>
                    <tr><th>Interests</th><td><?php echo $member["interests"] == "" ? "&ndash;" : e($member["interests"]); ?></td></tr>
                    <tr><th>Notes</th><td><?php echo $member["notes"] == "" ? "&ndash;" : e($member["notes"]); ?></td></tr>
                </tbody>
            </table>
        </div>

        <h2 class="h3 fw-bold border-start border-warning border-4 ps-3 mb-3">Your plan</h2>
        <div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-4">
            <table class="table align-middle text-center mb-0">
                <thead class="table-success">
                    <tr><th>Plan</th><th>Price</th><th>Length</th><th>Free personal training</th><th>Starts on</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold"><?php echo e($member["plan_name"]); ?></td>
                        <td><?php echo money($member["price"]); ?></td>
                        <td><?php echo $member["months"] == 1 ? "1 month" : e($member["months"]) . " months"; ?></td>
                        <td><?php echo $member["pt_sessions"] == 0 ? "&ndash;" : e($member["pt_sessions"]) . " session(s)"; ?></td>
                        <td><?php echo e(date("j F Y", strtotime($member["start_date"]))); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <a class="btn btn-success rounded-pill" href="classes.html#booking"><i class="bi bi-calendar-plus me-1"></i>Book your first class</a>
        <a class="btn btn-outline-success rounded-pill" href="dashboard.html"><i class="bi bi-person-circle me-1"></i>Go to My Account</a>
<?php
page_bottom();
