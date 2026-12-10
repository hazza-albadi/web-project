<?php
/* =====================================================================
   db.php  -  connection to MySQL + small helper functions
   ---------------------------------------------------------------------
   Every PHP page starts with:   require "php/db.php";
   Then it can use:
     $db                -> the open MySQL connection (mysqli object)
     clean($text)       -> removes spaces and makes text safe to show
     post($name)        -> reads one field of a POST form (cleaned)
     post_list($name)   -> reads a group of checkboxes as an array
     post_int($name)    -> reads a whole number (-1 if it is not one)
     e($text)           -> makes any text safe to print inside HTML
     password($name)    -> reads a password field exactly as typed
     to_date($text)     -> checks a date like 2026-12-08 (false if not real)
   ===================================================================== */

// 1. read the database settings (host, user, password, database name)
require __DIR__ . "/config.php";

// 2. use Oman's time, so "today" in our date checks is the date in Muscat
date_default_timezone_set("Asia/Muscat");

// 3. show MySQL errors as PHP exceptions, so we can catch them with try / catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// 4. open the connection
//    DB_PORT is optional: the lab MariaDB runs on 3307 and a normal XAMPP on 3306
try {
    $port = defined("DB_PORT") ? DB_PORT : 3306;
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, $port);
    $db->set_charset("utf8mb4");            // Arabic names are saved correctly
} catch (mysqli_sql_exception $error) {
    // we do not show the real error to visitors (it can contain the password)
    http_response_code(500);
    exit("<h1>Sorry, the database is not available right now.</h1>"
       . "<p>Check php/config.php and that MySQL is running.</p>");
}

// 5. a safety net: if a database error is not caught on a page, show a
//    friendly message instead of the PHP error (which can show our SQL)
set_exception_handler(function ($error) {
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo "<p>Sorry, something went wrong while saving or reading the data. "
       . "Please go back and try again.</p>";
});

// clean(): the same idea as test_input() in the PHP lecture
function clean($data) {
    if (!is_string($data)) {                // a changed form can send a list instead of text
        return "";
    }
    $data = trim($data);                    // remove spaces at the start and end
    $data = stripslashes($data);            // remove back slashes
    return $data;                           // htmlspecialchars is done when we PRINT (see e())
}

// e(): print text safely (stops HTML / JavaScript inside user text)
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}

// post(): one field from the submitted form, or "" when it is missing
function post($name) {
    return isset($_POST[$name]) ? clean($_POST[$name]) : "";
}

// post_list(): checkboxes with name="interests[]" arrive as an array
function post_list($name) {
    $list = [];
    if (isset($_POST[$name]) && is_array($_POST[$name])) {
        foreach ($_POST[$name] as $value) {
            if (is_string($value)) {
                $list[] = clean($value);
            }
        }
    }
    return $list;
}

// post_int(): a whole number from the form (like "12"), or -1 when it is
// empty or not a whole number ("abc", "1.5"), so the range checks refuse it
function post_int($name) {
    $text = post($name);
    return preg_match("/^[0-9]{1,6}$/", $text) ? (int)$text : -1;
}

// get_value(): one field from a GET form (the search form uses GET)
function get_value($name) {
    return isset($_GET[$name]) ? clean($_GET[$name]) : "";
}

// password(): a password field exactly as typed (spaces can be part of a password)
function password($name) {
    return (isset($_POST[$name]) && is_string($_POST[$name])) ? $_POST[$name] : "";
}

// to_date(): "2026-12-08" -> a DateTime at midnight, or false when it is not a real date
// ("!" = midnight; the second test refuses dates like 2026-02-31, which PHP would turn into 3 March)
function to_date($text) {
    $date = DateTime::createFromFormat("!Y-m-d", $text);
    if ($date === false || $date->format("Y-m-d") !== $text) {
        return false;
    }
    return $date;
}

// money(): 20 -> "20.000 OMR"
function money($amount) {
    return number_format((float)$amount, 3) . " OMR";
}
