<?php
/* =====================================================================
   config.sample.php  -  database settings (COPY THIS FILE)
   ---------------------------------------------------------------------
   1. Copy this file and name the copy  config.php  (same folder).
   2. Write your own database settings in config.php.
   config.php is in .gitignore, so the password is never uploaded to
   GitHub. This sample file has no real password, so it is safe to upload.

   XAMPP on your laptop : host "localhost", user "root", password ""
   InfinityFree         : use the MySQL host, user, password and database
                          name from the control panel (MySQL Databases)
   ===================================================================== */

define("DB_HOST", "localhost");     // the computer that runs MySQL
define("DB_USER", "root");          // MySQL user name
define("DB_PASS", "");              // MySQL password ("" in XAMPP)
define("DB_NAME", "nashaat_gym");   // the database made by database/nashaat.sql

// The port is optional: write it only when MySQL does not use 3306.
// The COMP3700 lab MariaDB runs on 3307, so on the lab PCs add:
// define("DB_PORT", 3307);
