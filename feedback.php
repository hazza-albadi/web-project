<?php
// feedback.php - receives the questionnaire (questionnaire.html). The same rules
// as js/questionnaire.js are checked again in PHP, then the answers go into the
// feedback table and the page shows a summary and the latest comments.
require "php/db.php";
require "php/layout.php";

page_top("Feedback", "Thank You for Your Feedback", "Your answers are saved and read by the gym manager.", "questionnaire.html", "chat-heart");

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    alert_box("info", 'Please answer the <a class="alert-link" href="questionnaire.html">questionnaire</a> first.');
    page_bottom();
    exit;
}

// ---------- 1. read the form ----------
$fullName   = post("full_name");
$email      = post("email");
$phone      = str_replace(" ", "", post("phone"));
$memberCode = strtoupper(post("member_code"));
$visitDate  = post("visit_date");
$visits     = post("visits");
$rating     = post_int("rating");
$liked      = array_values(array_intersect(post_list("liked"), ["Trainers", "Classes", "Equipment", "Cleanliness", "Prices", "Website"]));
$recommend  = post_int("recommend");
$comment    = post("comment");
$mayContact = post("may_contact") == "yes" ? 1 : 0;

// ---------- 2. check every answer ----------
$errors = [];
if (!preg_match("/^[A-Za-z\x{0621}-\x{064A}]{2,}( [A-Za-z\x{0621}-\x{064A}]{2,}){1,3}$/u", $fullName)) {
    $errors[] = "Name: write 2 to 4 words using letters only.";
} elseif (mb_strlen($fullName) > 80) {
    $errors[] = "Name: 80 characters at most.";
}
if (!preg_match("/^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/", $email) || strlen($email) > 100) {
    $errors[] = "Email: this email address is not correct.";
}
if (!preg_match("/^(\+968|00968)?[79][0-9]{7}$/", $phone)) {
    $errors[] = "Phone: use an Omani mobile number (8 digits starting with 7 or 9).";
}
if ($memberCode != "" && !preg_match("/^NSH-[0-9]{4}$/", $memberCode)) {
    $errors[] = "Membership number: it looks like NSH-1001.";
} elseif ($memberCode != "") {
    // the number must belong to a real member
    $q = $db->prepare("SELECT member_id FROM members WHERE member_code = ?");
    $q->bind_param("s", $memberCode);
    $q->execute();
    if ($q->get_result()->num_rows == 0) {
        $errors[] = "Membership number: we cannot find $memberCode. Leave it empty if you are not a member.";
    }
}
$date = to_date($visitDate);
if ($date === false || $date > new DateTime("today") || $date < new DateTime("2024-01-01")) {
    $errors[] = "Last visit: choose a date between 2024 and today.";
}
$allowedVisits = ["First visit", "Once a week", "2 - 3 times a week", "4 or more times a week"];
if (!in_array($visits, $allowedVisits)) {
    $errors[] = "How often: please choose from the list.";
}
if ($rating < 1 || $rating > 5) {
    $errors[] = "Rating: please choose 1 to 5 stars.";
}
if (count($liked) == 0) {
    $errors[] = "What you liked: tick at least one box.";
}
if ($recommend < 0 || $recommend > 10) {
    $errors[] = "Recommend: choose a number from 0 to 10.";
}
if (strlen($comment) < 15 || strlen($comment) > 500) {
    $errors[] = "Comment: write 15 to 500 characters.";
} elseif (preg_match("/(https?:\/\/|www\.)/i", $comment)) {
    $errors[] = "Comment: please do not add web links.";
}

if (count($errors) > 0) {
    error_box($errors);
    page_bottom();
    exit;
}

// ---------- 3. INSERT ----------
$likedText = implode(", ", $liked);
$code = ($memberCode == "") ? null : $memberCode;          // NULL in the database when empty
$insert = $db->prepare(
    "INSERT INTO feedback (full_name, email, phone, member_code, visit_date, visits, rating, liked, recommend, comment, may_contact)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$insert->bind_param("ssssssisisi", $fullName, $email, $phone, $code, $visitDate, $visits, $rating, $likedText, $recommend, $comment, $mayContact);
$insert->execute();

// ---------- 4. a summary and the latest comments ----------
$summary = $db->query("SELECT COUNT(*) AS total, AVG(rating) AS avg_rating, AVG(recommend) AS avg_recommend FROM feedback")->fetch_assoc();
$latest  = $db->query("SELECT full_name, rating, comment, created_at FROM feedback ORDER BY feedback_id DESC LIMIT 4");

// a different message for each rating
if ($rating >= 4) {
    $reply = "We are very happy you enjoy Nashaat!";
} elseif ($rating == 3) {
    $reply = "Thank you. We will work to make your visits even better.";
} else {
    $reply = "We are sorry. The manager will read your comment and contact you.";
}

// stars: str_repeat() repeats a text, so 4 stars = 4 copies
function stars($n) {
    return str_repeat("&#9733;", $n) . str_repeat("&#9734;", 5 - $n);
}
?>
        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="card h-100 border-0 shadow-sm rounded-4">
                    <div class="card-header bg-success text-white py-3 border-0"><i class="bi bi-person-check me-2"></i>Your answers</div>
                    <div class="card-body">
                        <p class="fs-3 text-warning mb-0"><?php echo stars($rating); ?></p>
                        <p class="fw-semibold"><?php echo e($reply); ?></p>
                        <table class="table table-sm mb-0">
                            <tbody>
                                <tr><th class="w-50">Name</th><td><?php echo e($fullName); ?></td></tr>
                                <tr><th>Email</th><td><?php echo e($email); ?></td></tr>
                                <tr><th>Membership number</th><td><?php echo $code == null ? "&ndash;" : e($code); ?></td></tr>
                                <tr><th>Last visit</th><td><?php echo e($date->format("j F Y")); ?></td></tr>
                                <tr><th>How often you train</th><td><?php echo e($visits); ?></td></tr>
                                <tr><th>You liked</th><td><?php echo e($likedText); ?></td></tr>
                                <tr><th>Recommend us</th><td><?php echo e($recommend); ?> / 10</td></tr>
                                <tr><th>We may contact you</th><td><?php echo $mayContact ? "Yes" : "No"; ?></td></tr>
                                <tr><th>Your comment</th><td><?php echo e($comment); ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card h-100 border-0 shadow-sm rounded-4 text-center">
                    <div class="card-header text-bg-warning py-3 border-0"><i class="bi bi-bar-chart me-2"></i>All feedback so far</div>
                    <div class="card-body">
                        <p class="display-4 fw-bold text-success mb-0"><?php echo number_format($summary["avg_rating"], 1); ?></p>
                        <p class="text-body-secondary">average rating out of 5</p>
                        <p class="fs-3 fw-bold mb-0"><?php echo number_format($summary["avg_recommend"], 1); ?> / 10</p>
                        <p class="text-body-secondary">would recommend us</p>
                        <span class="badge rounded-pill text-bg-success fs-6"><?php echo e($summary["total"]); ?> answers</span>
                    </div>
                </div>
            </div>
        </div>

        <h2 class="h3 fw-bold border-start border-warning border-4 ps-3 mb-3">Latest comments</h2>
        <div class="row g-3 mb-4">
<?php while ($row = $latest->fetch_assoc()) { ?>
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm rounded-4">
                    <div class="card-body">
                        <p class="text-warning mb-1"><?php echo stars($row["rating"]); ?></p>
                        <p class="mb-2">&ldquo;<?php echo e($row["comment"]); ?>&rdquo;</p>
                        <p class="small text-body-secondary mb-0">&ndash; <?php echo e(explode(" ", $row["full_name"])[0]); ?></p>
                    </div>
                </div>
            </div>
<?php } ?>
        </div>
        <a class="btn btn-success rounded-pill" href="index.html"><i class="bi bi-house me-1"></i>Back to Home</a>
<?php
page_bottom();
