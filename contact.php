<?php
// contact.php - receives the contact form (contact.html), saves the message in
// the messages table and shows it back with the reply time.
require "php/db.php";
require "php/layout.php";

page_top("Contact Us", "Message Received", "Thank you for writing to us.", "contact.html", "envelope-check");

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    alert_box("info", 'Please use the <a class="alert-link" href="contact.html">contact form</a> first.');
    page_bottom();
    exit;
}

$fullName = post("full_name");
$email    = post("email");
$phone    = str_replace(" ", "", post("phone"));
$subject  = post("subject");
$replyBy  = post("reply_by");
$message  = post("message");
$consent  = post("consent");

// the subjects of the menu, with the text we show on the page
$subjects = ["general" => "General question", "membership" => "Membership and prices", "classes" => "Class booking",
             "trainers" => "Personal training", "suggestion" => "Suggestion", "complaint" => "Complaint"];
$replies  = ["email" => "Email", "phone" => "Phone call", "whatsapp" => "WhatsApp"];

$errors = [];
if (!preg_match("/^[A-Za-z\x{0621}-\x{064A} ]{3,60}$/u", $fullName)) {
    $errors[] = "Please write your full name (3 to 60 letters and spaces).";
}
if (!preg_match("/^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/", $email) || strlen($email) > 100) {
    $errors[] = "Please write a correct email address.";
}
if ($phone != "" && !preg_match("/^(\+968)?[279][0-9]{7}$/", $phone)) {
    $errors[] = "The phone number must have 8 digits, for example 91234567.";
}
if (!array_key_exists($subject, $subjects)) {
    $errors[] = "Please choose a subject.";
}
if (!array_key_exists($replyBy, $replies)) {
    $errors[] = "Please choose how we should reply.";
} elseif ($replyBy != "email" && $phone == "") {
    // we cannot call or WhatsApp without a number
    $errors[] = "You chose " . $replies[$replyBy] . ", so please write your phone number.";
}
if (strlen($message) < 10 || strlen($message) > 1000) {
    $errors[] = "Your message must have 10 to 1000 characters.";
}
if ($consent != "yes") {
    $errors[] = "Please tick the box that lets us keep your message.";
}

if (count($errors) > 0) {
    error_box($errors);
    page_bottom();
    exit;
}

$phoneValue = ($phone == "") ? null : $phone;
$insert = $db->prepare("INSERT INTO messages (full_name, email, phone, subject, reply_by, message) VALUES (?, ?, ?, ?, ?, ?)");
$insert->bind_param("ssssss", $fullName, $email, $phoneValue, $subject, $replyBy, $message);
$insert->execute();
$number = $db->insert_id;              // the id that MySQL gave to the message

// how many messages are waiting before this one?
$waiting = $db->query("SELECT COUNT(*) AS n FROM messages WHERE message_id < $number AND created_at >= CURDATE()")->fetch_assoc()["n"];
?>
        <div class="alert alert-success border-0 shadow-sm rounded-4 d-flex gap-3 align-items-center">
            <i class="bi bi-send-check-fill fs-2"></i>
            <div>
                <strong class="fs-5">Thank you, <?php echo e(explode(" ", $fullName)[0]); ?>. Your message number is #<?php echo e($number); ?>.</strong><br />
                We will reply by <strong><?php echo e($replies[$replyBy]); ?></strong> within one working day.
                <?php echo $waiting == 0 ? "You are the first message today." : "There are " . e($waiting) . " message(s) before yours today."; ?>
            </div>
        </div>

        <div class="table-responsive bg-body rounded-4 shadow-sm p-2 mb-4">
            <table class="table table-striped align-middle mb-0 caption-top">
                <caption class="px-2">The message we saved</caption>
                <tbody>
                    <tr><th class="w-25">Name</th><td><?php echo e($fullName); ?></td></tr>
                    <tr><th>Email</th><td><?php echo e($email); ?></td></tr>
                    <tr><th>Phone</th><td><?php echo $phoneValue == null ? "&ndash;" : e($phoneValue); ?></td></tr>
                    <tr><th>Subject</th><td><?php echo e($subjects[$subject]); ?></td></tr>
                    <tr><th>Reply by</th><td><?php echo e($replies[$replyBy]); ?></td></tr>
                    <tr><th>Message</th><td><?php echo nl2br(e($message)); ?></td></tr>
                </tbody>
            </table>
        </div>
        <a class="btn btn-success rounded-pill" href="index.html"><i class="bi bi-house me-1"></i>Back to Home</a>
<?php
page_bottom();
