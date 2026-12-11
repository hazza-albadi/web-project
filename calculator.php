<?php
/* =====================================================================
   calculator.php  -  receives the COST CALCULATOR form (calculator.html)
   ---------------------------------------------------------------------
   The same formula as Part III, but now calculated by PHP on the server
   and the plan price comes from the "plans" table (SELECT):
     membership = price x people
     discount   = one of: 60+ = 20%, student 25 or younger = 15%, 3+ people = 10%
                  + 5% more for a yearly plan with 2+ people
     training   = paid sessions x 8 OMR (after the free sessions)
     towel      = 1 OMR x months x people (if ticked)
     fee        = 3% when paying monthly (only plans of 6 months or more)
     VAT        = 5%
   ===================================================================== */
require "php/db.php";
require "php/layout.php";

define("PT_PRICE", 8);
define("TOWEL_PRICE", 1);
define("VAT_RATE", 0.05);
define("FEE_RATE", 0.03);

page_top("Cost Calculator", "Your Membership Price", "Calculated on our server with today's prices from the database.", "calculator.html", "calculator");

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    alert_box("info", 'Please fill in the <a class="alert-link" href="calculator.html">calculator</a> first.');
    page_bottom();
    exit;
}

// the values of <select name="plan"> and the plan names in the database (switch statement)
$planCode = post("plan");
switch ($planCode) {
    case "monthly": $planName = "Monthly";   break;
    case "quarter": $planName = "Quarter";   break;
    case "half":    $planName = "Half Year"; break;
    case "yearly":  $planName = "Yearly";    break;
    default:        $planName = "";
}
$people    = post_int("people");
$age       = post_int("age");
$isStudent = post("student") == "yes";
$ptWanted  = post_int("pt_sessions");
$towel     = post("towel") == "yes";
$payMonthly = post("pay") == "monthly";

$errors = [];
$plan = null;
if ($planName == "") {
    $errors[] = "Please choose a plan.";
} else {
    $q = $db->prepare("SELECT name, months, price, pt_sessions FROM plans WHERE name = ?");
    $q->bind_param("s", $planName);
    $q->execute();
    $plan = $q->get_result()->fetch_assoc();
    if ($plan == null) {
        $errors[] = "The $planName plan is not sold at the moment.";   // staff deleted it on the Manage page
    }
}
if ($people < 1 || $people > 6)   { $errors[] = "People must be from 1 to 6."; }
if ($age < 14 || $age > 90)       { $errors[] = "Age must be from 14 to 90."; }
if ($ptWanted < 0 || $ptWanted > 30) { $errors[] = "Training sessions must be from 0 to 30."; }
if ($isStudent && $age > 25)      { $errors[] = "The student discount is for people aged 25 or younger."; }

if (count($errors) > 0) {
    error_box($errors);
    page_bottom();
    exit;
}

$months = (int)$plan["months"];
$price  = (float)$plan["price"];

// 1. membership
$membership = $price * $people;

// 2. discount (if / elseif / else, only ONE main discount)
if ($age >= 60) {
    $rate = 0.20; $reason = "Senior discount (60+)";
} elseif ($isStudent && $age <= 25) {
    $rate = 0.15; $reason = "Student discount";
} elseif ($people >= 3) {
    $rate = 0.10; $reason = "Group discount (3+ people)";
} else {
    $rate = 0;    $reason = "No discount";
}
if ($months == 12 && $people >= 2) {              // && = both must be true
    $rate += 0.05;
    $reason .= " + 5% yearly group bonus";
}
$discount = $membership * $rate;

// 3. personal training after the free sessions
$free = $plan["pt_sessions"] * $people;
$paidSessions = max(0, $ptWanted - $free);
$ptCost = $paidSessions * PT_PRICE;

// 4. towel service
$towelCost = $towel ? TOWEL_PRICE * $months * $people : 0;

// 5. subtotal, fee, VAT, total
$subtotal = $membership - $discount + $ptCost + $towelCost;
$note = "";
$fee = 0;
if ($payMonthly && $months >= 6) {
    $fee = $subtotal * FEE_RATE;
} elseif ($payMonthly) {
    $note = "Monthly payment is only for plans of 6 months or more, so this is calculated as one payment.";
    $payMonthly = false;
}
$vat = ($subtotal + $fee) * VAT_RATE;
$total = $subtotal + $fee + $vat;
$perMonth = $total / $months;

// the rows of the result table: [text, amount]
$lines = [
    [$plan["name"] . " ($months month" . ($months > 1 ? "s" : "") . ") x $people person(s)", money($membership)],
    [$reason . " (" . round($rate * 100) . "%)", "- " . money($discount)],
    ["Personal training: $ptWanted wanted, " . min($ptWanted, $free) . " free, $paidSessions paid", money($ptCost)],
    ["Towel service", money($towelCost)],
    ["Subtotal", money($subtotal)],
    ["Monthly payment fee (3%)", money($fee)],
    ["VAT (5%)", money($vat)],
];
?>
        <div class="card border-0 shadow rounded-4 mb-4">
            <div class="card-body p-4">
                <div class="row g-4 align-items-center">
                    <div class="col-md-5 text-center">
                        <p class="text-body-secondary mb-1">You will pay</p>
                        <p class="display-5 fw-bold text-success mb-0"><?php echo money($payMonthly ? $perMonth : $total); ?></p>
                        <p><?php echo $payMonthly ? "every month for $months months" : "once at reception"; ?></p>
                        <span class="badge text-bg-warning fs-6">Per person per month: <?php echo money($perMonth / $people); ?></span>
                    </div>
                    <div class="col-md-7">
                        <table class="table table-sm mb-0">
                            <tbody>
<?php
// a foreach loop prints one table row for each line of the bill
foreach ($lines as $line) {
    $bold = ($line[0] == "Subtotal") ? ' class="fw-semibold"' : "";
    echo "                                <tr$bold><td>" . e($line[0]) . '</td><td class="text-end">' . e($line[1]) . "</td></tr>\n";
}
?>
                                <tr class="table-success fw-bold fs-5"><td>Total</td><td class="text-end"><?php echo money($total); ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
<?php if ($note != "") { alert_box("warning mt-3 mb-0", e($note)); } ?>
            </div>
        </div>
        <a class="btn btn-success rounded-pill" href="calculator.html"><i class="bi bi-arrow-repeat me-1"></i>Calculate again</a>
        <a class="btn btn-warning rounded-pill" href="plans.html#join"><i class="bi bi-person-plus me-1"></i>Register now</a>
<?php
page_bottom();
