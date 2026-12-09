<?php
/* =====================================================================
   layout.php  -  the parts that are the same on every PHP page
   ---------------------------------------------------------------------
   page_top($title, $h1, $lead, $active, $icon)
        prints <head>, the navigation bar and the green title band
        $active = the file name of the menu item to highlight
   page_bottom($scripts)
        prints the footer and the Bootstrap JavaScript
   alert_box($type, $html)
        prints a Bootstrap alert, $type = success | danger | warning | info
   The HTML is the same as in our .html pages, so the PHP pages look
   exactly like the rest of the website (Bootstrap only, no own CSS).
   ===================================================================== */

// the menu: file => [text, Bootstrap Icons name]
$MENU = [
    "index.html"         => ["Home", "house"],
    "about.html"         => ["About", "info-circle"],
    "plans.html"         => ["Plans", "tags"],
    "classes.html"       => ["Classes", "calendar-week"],
    "trainers.html"      => ["Trainers", "people"],
    "workout.html"       => ["Workouts", "lightning-charge"],
    "questionnaire.html" => ["Feedback", "chat-heart"],
    "calculator.html"    => ["Calculator", "calculator"],
    "funpage.html"       => ["Fun Game", "controller"],
    "contact.html"       => ["Contact", "envelope"],
];

function page_top($title, $h1, $lead, $active = "", $icon = "database") {
    global $MENU;
?>
<!DOCTYPE html>
<!-- Nashaat Gym - COMP3700 Project Part IV (PHP + MySQL)
     This page is made by PHP. Styling: Bootstrap 5.3 only. -->
<html xmlns="http://www.w3.org/1999/xhtml" lang="en" xml:lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="author" content="Sulaiman Nasser, Hazza Albadi, Yazn Alhajri" />
    <title><?php echo e($title); ?> | Nashaat Gym</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg" />
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css" />
    <link rel="stylesheet" href="bootstrap/icons/bootstrap-icons.min.css" />
    <script>
        try {
            if (localStorage.getItem("nashaatTheme") == "dark") {
                document.documentElement.setAttribute("data-bs-theme", "dark");
            }
        } catch (error) { /* storage blocked: stay in light mode */ }
    </script>
</head>

<body class="d-flex flex-column min-vh-100 bg-body-tertiary">
    <a class="visually-hidden-focusable btn btn-warning position-absolute top-0 start-0 m-2 z-3" href="#content">Skip to main content</a>

    <!-- ===== NAVIGATION BAR (same as the .html pages) ===== -->
    <nav class="navbar navbar-expand-xl bg-success sticky-top border-bottom border-warning border-3 shadow" data-bs-theme="dark">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.html">
                <img src="images/logo.svg" alt="Nashaat logo" width="36" height="36" class="rounded-3" />
                <span class="fw-bold">NASHAAT</span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#mainMenu"
                    aria-controls="mainMenu" aria-label="Open the menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="offcanvas offcanvas-end text-bg-success" tabindex="-1" id="mainMenu" aria-labelledby="mainMenuLabel">
                <div class="offcanvas-header border-bottom border-light border-opacity-25">
                    <h2 class="offcanvas-title h5 d-flex align-items-center gap-2 mb-0" id="mainMenuLabel">
                        <img src="images/logo.svg" alt="" width="32" height="32" class="rounded-3" /> NASHAAT
                    </h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body align-items-xl-center">
                    <ul class="navbar-nav ms-auto small fw-medium">
<?php
    // a foreach loop prints one menu item for every page in $MENU
    foreach ($MENU as $file => $item) {
        $isActive = ($file == $active);
        $class = $isActive ? "nav-link active fw-semibold text-warning text-nowrap px-xl-2" : "nav-link text-nowrap px-xl-2";
        echo '                        <li class="nav-item"><a class="' . $class . '" href="' . $file . '">'
           . '<i class="bi bi-' . $item[1] . ' me-2 d-xl-none"></i>' . $item[0] . "</a></li>\n";
    }
?>
                    </ul>
                    <div class="d-flex align-items-center gap-2 ms-xl-3 mt-3 mt-xl-0">
                        <a class="btn btn-sm btn-outline-light rounded-circle" href="search.php" aria-label="Search the database" title="Search">
                            <i class="bi bi-search"></i></a>
                        <button type="button" id="themeToggle" class="btn btn-sm btn-outline-light rounded-circle"
                                aria-label="Switch between dark and light mode" title="Dark / light mode">
                            <i class="bi bi-moon-stars-fill"></i>
                        </button>
                        <a class="btn btn-warning btn-sm rounded-pill px-3 fw-semibold text-nowrap" href="dashboard.html">
                            <i class="bi bi-person-circle me-1"></i>My Account</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- ===== PAGE TITLE ===== -->
    <header class="position-relative overflow-hidden bg-success text-white" data-bs-theme="dark">
        <img src="images/pattern.svg" alt="" class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover" />
        <div class="container position-relative py-5">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small mb-3">
                    <li class="breadcrumb-item"><a class="link-warning" href="index.html">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo e($title); ?></li>
                </ol>
            </nav>
            <span class="d-inline-flex bg-warning text-dark rounded-3 p-2 fs-4 lh-1 mb-3 shadow"><i class="bi bi-<?php echo e($icon); ?>"></i></span>
            <h1 class="display-5 fw-bold mb-2"><?php echo e($h1); ?></h1>
            <p class="lead text-white-50 mb-0"><?php echo e($lead); ?></p>
        </div>
    </header>

    <!-- ===== MAIN CONTENT (made by PHP) ===== -->
    <main id="content" class="container py-5">
<?php
}

function page_bottom($scripts = []) {
?>
    </main>

    <!-- ===== FOOTER (same on all pages) ===== -->
    <!-- the footer.svg picture gives the footer our dark teal colour (#0B5242) -->
    <footer class="position-relative overflow-hidden bg-success text-light mt-auto pt-5 border-top border-warning border-3" data-bs-theme="dark">
        <img src="images/footer.svg" alt="" class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover" />
        <div class="container position-relative">
            <div class="row g-4">
                <div class="col-lg-4">
                    <a class="d-flex align-items-center gap-2 text-decoration-none text-white mb-3" href="index.html">
                        <img src="images/logo.svg" alt="" width="40" height="40" class="rounded-3" />
                        <span class="fs-4 fw-bold">NASHAAT</span>
                    </a>
                    <p class="text-white-50 small">A friendly neighbourhood gym in Al Ansab, Muscat.
                    We only keep the information we need for your membership and never share it.</p>
                    <div class="d-flex gap-2">
                        <a class="btn btn-outline-light btn-sm rounded-circle" href="#" aria-label="Instagram" data-bs-toggle="tooltip" data-bs-title="Instagram"><i class="bi bi-instagram"></i></a>
                        <a class="btn btn-outline-light btn-sm rounded-circle" href="#" aria-label="WhatsApp" data-bs-toggle="tooltip" data-bs-title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                        <a class="btn btn-outline-light btn-sm rounded-circle" href="mailto:info@nashaat.om" aria-label="Email" data-bs-toggle="tooltip" data-bs-title="Email"><i class="bi bi-envelope"></i></a>
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <h2 class="h6 text-warning text-uppercase fw-bold">Explore</h2>
                    <ul class="list-unstyled small d-grid gap-1">
                        <li><a class="link-light link-opacity-75 link-underline-opacity-0" href="plans.html">Plans</a></li>
                        <li><a class="link-light link-opacity-75 link-underline-opacity-0" href="classes.html">Classes</a></li>
                        <li><a class="link-light link-opacity-75 link-underline-opacity-0" href="trainers.html">Trainers</a></li>
                        <li><a class="link-light link-opacity-75 link-underline-opacity-0" href="workout.html">Workouts</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h2 class="h6 text-warning text-uppercase fw-bold">Try</h2>
                    <ul class="list-unstyled small d-grid gap-1">
                        <li><a class="link-light link-opacity-75 link-underline-opacity-0" href="questionnaire.html">Feedback</a></li>
                        <li><a class="link-light link-opacity-75 link-underline-opacity-0" href="calculator.html">Cost Calculator</a></li>
                        <li><a class="link-light link-opacity-75 link-underline-opacity-0" href="funpage.html">Memory Game</a></li>
                        <li><a class="link-light link-opacity-75 link-underline-opacity-0" href="contact.html">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h2 class="h6 text-warning text-uppercase fw-bold">Visit us</h2>
                    <ul class="list-unstyled small text-white-50 d-grid gap-2">
                        <li><i class="bi bi-geo-alt text-warning me-2"></i>Al Ansab, Muscat, Sultanate of Oman</li>
                        <li><i class="bi bi-clock text-warning me-2"></i>Sat &ndash; Thu 6:00 AM &ndash; 11:00 PM, Fri 2:00 &ndash; 10:00 PM</li>
                        <li><i class="bi bi-telephone text-warning me-2"></i>+968 2400 0000</li>
                        <li><i class="bi bi-envelope text-warning me-2"></i><a class="link-light" href="mailto:info@nashaat.om">info@nashaat.om</a></li>
                    </ul>
                </div>
            </div>
            <p class="text-center small text-white-50 border-top border-light border-opacity-25 pt-3 mt-4 mb-0 pb-3">
                &copy; 2026 Nashaat Gym &ndash; COMP3700 student project, Sultan Qaboos University.
                The information on this site is general and is not medical advice.
            </p>
        </div>
    </footer>

    <!-- back to top button (shown by js/effects.js after scrolling down) -->
    <button type="button" id="toTop" class="btn btn-warning rounded-circle shadow position-fixed bottom-0 end-0 m-4 z-3 d-none" aria-label="Back to top">
        <i class="bi bi-arrow-up fs-5"></i>
    </button>

    <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="js/effects.js"></script>
<?php
    foreach ($scripts as $file) {
        echo '    <script src="js/' . e($file) . '"></script>' . "\n";
    }
?>
</body>
</html>
<?php
}

// a Bootstrap alert box
function alert_box($type, $html) {
    echo '<div class="alert alert-' . $type . ' border-0 shadow-sm rounded-4" role="alert">' . $html . "</div>\n";
}

// a list of error messages in one red box
function error_box($errors) {
    $html = "<strong>Please go back and fix these problems:</strong><ul class=\"mb-0 mt-2\">";
    foreach ($errors as $message) {
        $html .= "<li>" . e($message) . "</li>";
    }
    $html .= "</ul>";
    alert_box("danger", $html);
    echo '<a class="btn btn-outline-secondary rounded-pill" href="javascript:history.back()"><i class="bi bi-arrow-left me-1"></i>Back to the form</a>' . "\n";
}
