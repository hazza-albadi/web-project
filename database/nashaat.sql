-- =====================================================================
--  nashaat.sql  -  Database for the Nashaat Gym website (COMP3700 Part IV)
-- ---------------------------------------------------------------------
--  HOW TO USE
--   XAMPP / localhost : open http://localhost/phpmyadmin -> "Import" ->
--                       choose this file -> "Go". It makes the database
--                       "nashaat_gym" with all the tables and records.
--   InfinityFree      : make a database in the control panel first, open
--                       it in phpMyAdmin, DELETE the two lines that start
--                       with CREATE DATABASE and USE below, then import.
--
--  TABLES (8)
--   The first three tables are the three JavaScript objects of Part III:
--     plans        <- the Plan objects        (js/plans.js)
--     gym_classes  <- the GymClass objects    (js/classes.js)
--     exercises    <- the exercise objects    (js/funpage.js)
--   The other five tables keep what visitors send with our forms:
--     members (registration), bookings (class booking), feedback
--     (questionnaire), messages (contact form), workout_logs (My Account)
--
--  Demo login for every member below:  password = Nashaat2026
-- =====================================================================

CREATE DATABASE IF NOT EXISTS nashaat_gym CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nashaat_gym;

-- remove old tables first (the tables with foreign keys go first)
DROP TABLE IF EXISTS workout_logs, bookings, messages, feedback, members, exercises, gym_classes, plans;


-- ---------------------------------------------------------------------
-- 1. PLANS  (same properties as the JavaScript Plan object)
-- ---------------------------------------------------------------------
CREATE TABLE plans (
    plan_id      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    category     VARCHAR(20)   NOT NULL,                  -- Standard, Student, Visitor, Family
    name         VARCHAR(40)   NOT NULL,
    months       TINYINT UNSIGNED NOT NULL,               -- 0 = one day only
    price        DECIMAL(7,3)  NOT NULL,                  -- Omani Rial has 3 decimals (baisa)
    has_classes  BOOLEAN       NOT NULL DEFAULT TRUE,     -- group classes included?
    pt_sessions  TINYINT UNSIGNED NOT NULL DEFAULT 0,     -- free personal training sessions
    PRIMARY KEY (plan_id),
    UNIQUE KEY uq_plan_name (name),
    CONSTRAINT chk_plan_months CHECK (months <= 24),
    CONSTRAINT chk_plan_price  CHECK (price > 0 AND price <= 1000),
    CONSTRAINT chk_plan_pt     CHECK (pt_sessions <= 20)
) ENGINE=InnoDB;

INSERT INTO plans (category, name, months, price, has_classes, pt_sessions) VALUES
('Standard', 'Monthly',          1,  20.000, TRUE,  0),
('Standard', 'Quarter',          3,  55.000, TRUE,  1),
('Standard', 'Half Year',        6, 100.000, TRUE,  2),
('Standard', 'Yearly',          12, 180.000, TRUE,  4),
('Student',  'Student Monthly',  1,  15.000, TRUE,  0),
('Visitor',  'Day Pass',         0,   3.000, FALSE, 0);


-- ---------------------------------------------------------------------
-- 2. GYM_CLASSES  (same properties as the JavaScript GymClass object)
-- ---------------------------------------------------------------------
CREATE TABLE gym_classes (
    class_id     INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    day          ENUM('Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
    start_time   TIME          NOT NULL,
    name         VARCHAR(40)   NOT NULL,
    trainer      VARCHAR(30)   NOT NULL,
    level        ENUM('Beginner','Intermediate','All levels') NOT NULL DEFAULT 'All levels',
    who          ENUM('Men','Women','Mixed') NOT NULL DEFAULT 'Mixed',
    places_left  TINYINT UNSIGNED NOT NULL,
    max_places   TINYINT UNSIGNED NOT NULL DEFAULT 18,
    PRIMARY KEY (class_id),
    UNIQUE KEY uq_class_slot (day, start_time, name),     -- the same class cannot be twice at the same time
    CONSTRAINT chk_class_places CHECK (places_left <= max_places),
    CONSTRAINT chk_class_time   CHECK (start_time BETWEEN '06:00:00' AND '22:00:00')
) ENGINE=InnoDB;

INSERT INTO gym_classes (day, start_time, name, trainer, level, who, places_left) VALUES
('Saturday',  '06:00', 'Morning Cardio',     'Fatma',  'Beginner',     'Mixed', 10),
('Saturday',  '18:00', 'HIIT Burn',          'Ahmed',  'Intermediate', 'Men',    8),
('Saturday',  '20:00', 'Yoga Flow',          'Maryam', 'All levels',   'Women',  5),
('Sunday',    '07:00', 'Strength Basics',    'Khalid', 'Beginner',     'Men',   12),
('Sunday',    '19:00', 'Zumba',              'Fatma',  'All levels',   'Women',  0),
('Monday',    '18:00', 'Boxing Fitness',     'Ahmed',  'Intermediate', 'Men',    6),
('Monday',    '20:00', 'Pilates',            'Maryam', 'Beginner',     'Women',  9),
('Tuesday',   '06:30', 'Core & Stretch',     'Khalid', 'All levels',   'Mixed', 14),
('Tuesday',   '19:00', 'HIIT Burn',          'Ahmed',  'Intermediate', 'Men',    0),
('Wednesday', '18:00', 'Yoga Flow',          'Maryam', 'All levels',   'Women',  7),
('Wednesday', '20:00', 'Strength Basics',    'Khalid', 'Beginner',     'Men',   11),
('Thursday',  '17:00', 'Family Fun Workout', 'Fatma',  'All levels',   'Mixed', 15);


-- ---------------------------------------------------------------------
-- 3. EXERCISES  (same properties as the exercise objects of the fun page)
-- ---------------------------------------------------------------------
CREATE TABLE exercises (
    exercise_id  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name         VARCHAR(40)   NOT NULL,
    muscle       ENUM('Legs','Chest','Back','Core','Shoulders','Arms') NOT NULL,
    level        ENUM('Beginner','Intermediate') NOT NULL DEFAULT 'Beginner',
    picture      VARCHAR(80)   NOT NULL,
    tip          VARCHAR(200)  NOT NULL,
    PRIMARY KEY (exercise_id),
    UNIQUE KEY uq_exercise_name (name)
) ENGINE=InnoDB;

INSERT INTO exercises (name, muscle, level, picture, tip) VALUES
('Bodyweight Squat',        'Legs',      'Beginner',     'images/exercises/ex-squat.svg',  'Squats train the biggest muscles in your body: the legs and the glutes.'),
('Push-up',                 'Chest',     'Beginner',     'images/exercises/ex-pushup.svg', 'Push-ups need no equipment. Start on your knees if they are too hard.'),
('One-arm Dumbbell Row',    'Back',      'Beginner',     'images/exercises/ex-row.svg',    'Rows make your back stronger and help you sit and stand straight.'),
('Plank',                   'Core',      'Beginner',     'images/exercises/ex-plank.svg',  'A strong core protects your lower back. Start with 20 seconds.'),
('Dumbbell Shoulder Press', 'Shoulders', 'Intermediate', 'images/exercises/ex-press.svg',  'Keep your back against the bench when you press weights above your head.'),
('Biceps Curl',             'Arms',      'Beginner',     'images/exercises/ex-curl.svg',   'Lift slowly and do not swing your body: slow lifting trains the muscle better.');


-- ---------------------------------------------------------------------
-- 4. MEMBERS  (the registration form on plans.html)
-- ---------------------------------------------------------------------
CREATE TABLE members (
    member_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    member_code   CHAR(8)      NOT NULL,                  -- e.g. NSH-1001 (used to book classes)
    full_name     VARCHAR(80)  NOT NULL,
    email         VARCHAR(100) NOT NULL,
    phone         CHAR(8)      NOT NULL,
    date_of_birth DATE         NOT NULL,
    gender        ENUM('male','female') NOT NULL,
    password_hash VARCHAR(255) NOT NULL,                  -- never the real password (password_hash in PHP)
    plan_id       INT UNSIGNED NOT NULL,
    start_date    DATE         NOT NULL,
    interests     VARCHAR(100) NULL,                      -- e.g. "hiit, yoga"
    notes         VARCHAR(300) NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (member_id),
    UNIQUE KEY uq_member_code (member_code),
    UNIQUE KEY uq_member_email (email),
    CONSTRAINT fk_member_plan FOREIGN KEY (plan_id) REFERENCES plans (plan_id),
    CONSTRAINT chk_member_phone CHECK (phone REGEXP '^[79][0-9]{7}$')
) ENGINE=InnoDB;

INSERT INTO members (member_code, full_name, email, phone, date_of_birth, gender, password_hash, plan_id, start_date, interests, notes) VALUES
('NSH-1001', 'Salim Al Habsi',     'salim.habsi@gmail.com',   '91234567', '1998-04-12', 'male',   '$2y$10$OwoVYTX7zEP7G6GdEjUcw.fq.C/C8mCi7/aeKfn14b//aPsaNPkAa', 1, '2026-11-14', 'hiit, strength', 'I want to lose 5 kg.'),
('NSH-1002', 'Aisha Al Balushi',   'aisha.balushi@gmail.com', '92345678', '2003-09-30', 'female', '$2y$10$OwoVYTX7zEP7G6GdEjUcw.fq.C/C8mCi7/aeKfn14b//aPsaNPkAa', 5, '2026-09-01', 'yoga, zumba',    NULL),
('NSH-1003', 'Khalfan Al Rashdi',  'khalfan.r@outlook.com',   '71234567', '1985-01-22', 'male',   '$2y$10$OwoVYTX7zEP7G6GdEjUcw.fq.C/C8mCi7/aeKfn14b//aPsaNPkAa', 4, '2026-01-05', 'strength',       'Knee injury last year.'),
('NSH-1004', 'Muna Al Siyabi',     'muna.siyabi@gmail.com',   '93456789', '1994-06-08', 'female', '$2y$10$OwoVYTX7zEP7G6GdEjUcw.fq.C/C8mCi7/aeKfn14b//aPsaNPkAa', 3, '2026-07-20', 'yoga',           NULL),
('NSH-1005', 'Hamed Al Mamari',    'hamed.mamari@yahoo.com',  '94567890', '2001-12-15', 'male',   '$2y$10$OwoVYTX7zEP7G6GdEjUcw.fq.C/C8mCi7/aeKfn14b//aPsaNPkAa', 2, '2026-10-10', 'boxing, hiit',   'Training for a 10 km run.');


-- ---------------------------------------------------------------------
-- 5. BOOKINGS  (the class booking form on classes.html)
-- ---------------------------------------------------------------------
CREATE TABLE bookings (
    booking_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    member_code  CHAR(8)      NOT NULL,
    class_id     INT UNSIGNED NOT NULL,
    class_date   DATE         NOT NULL,
    reminder     VARCHAR(20)  NULL,                       -- "sms", "email" or both
    notes        VARCHAR(200) NULL,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (booking_id),
    UNIQUE KEY uq_booking (member_code, class_id, class_date),   -- no double booking
    CONSTRAINT fk_booking_member FOREIGN KEY (member_code) REFERENCES members (member_code) ON DELETE CASCADE,
    CONSTRAINT fk_booking_class  FOREIGN KEY (class_id)    REFERENCES gym_classes (class_id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO bookings (member_code, class_id, class_date, reminder, notes) VALUES
('NSH-1001',  2, '2026-12-12', 'sms',        NULL),
('NSH-1001',  4, '2026-12-13', 'sms, email', 'First strength class for me.'),
('NSH-1002',  3, '2026-12-12', 'email',      NULL),
('NSH-1004', 10, '2026-12-09', 'sms',        'Please bring a spare mat.'),
('NSH-1005',  6, '2026-12-14', 'sms',        NULL);


-- ---------------------------------------------------------------------
-- 6. FEEDBACK  (the questionnaire page)
-- ---------------------------------------------------------------------
CREATE TABLE feedback (
    feedback_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name    VARCHAR(80)  NOT NULL,
    email        VARCHAR(100) NOT NULL,
    phone        VARCHAR(13)  NOT NULL,
    member_code  CHAR(8)      NULL,                       -- optional
    visit_date   DATE         NOT NULL,
    visits       VARCHAR(30)  NOT NULL,
    rating       TINYINT UNSIGNED NOT NULL,
    liked        VARCHAR(120) NOT NULL,
    recommend    TINYINT UNSIGNED NOT NULL,
    comment      VARCHAR(500) NOT NULL,
    may_contact  BOOLEAN      NOT NULL DEFAULT FALSE,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (feedback_id),
    CONSTRAINT chk_fb_rating    CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT chk_fb_recommend CHECK (recommend BETWEEN 0 AND 10)
) ENGINE=InnoDB;

INSERT INTO feedback (full_name, email, phone, member_code, visit_date, visits, rating, liked, recommend, comment, may_contact) VALUES
('Salim Al Habsi',    'salim.habsi@gmail.com',   '91234567', 'NSH-1001', '2026-12-05', '2 - 3 times a week',      5, 'Trainers, Classes',     9, 'Coach Ahmed explains every move. More evening classes please.', TRUE),
('Aisha Al Balushi',  'aisha.balushi@gmail.com', '92345678', 'NSH-1002', '2026-12-04', '4 or more times a week',  4, 'Classes, Cleanliness',  8, 'Yoga Flow is great but fills up fast. Please add one more day.', TRUE),
('Yousuf Al Kindi',   'yousuf.kindi@gmail.com',  '95678901', NULL,       '2026-12-01', 'First visit',             3, 'Prices',                6, 'Good prices. The changing room was busy at 7 PM.',              FALSE),
('Muna Al Siyabi',    'muna.siyabi@gmail.com',   '93456789', 'NSH-1004', '2026-11-29', 'Once a week',             5, 'Trainers, Website',     10,'The online timetable saves me a lot of time. Thank you!',        TRUE),
('Hamed Al Mamari',   'hamed.mamari@yahoo.com',  '94567890', 'NSH-1005', '2026-12-06', '2 - 3 times a week',      4, 'Equipment, Trainers',   8, 'Please add one more squat rack in the free weights area.',       FALSE);


-- ---------------------------------------------------------------------
-- 7. MESSAGES  (the contact form on contact.html)
-- ---------------------------------------------------------------------
CREATE TABLE messages (
    message_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name    VARCHAR(60)  NOT NULL,
    email        VARCHAR(100) NOT NULL,
    phone        VARCHAR(13)  NULL,
    subject      ENUM('general','membership','classes','trainers','suggestion','complaint') NOT NULL,
    reply_by     ENUM('email','phone','whatsapp') NOT NULL DEFAULT 'email',
    message      VARCHAR(1000) NOT NULL,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (message_id)
) ENGINE=InnoDB;

INSERT INTO messages (full_name, email, phone, subject, reply_by, message) VALUES
('Yousuf Al Kindi',  'yousuf.kindi@gmail.com',  '95678901', 'membership', 'phone',    'Can I pay the yearly plan in two parts?'),
('Laila Al Hinai',   'laila.hinai@gmail.com',   NULL,       'classes',    'email',    'Is there a beginner yoga class on Thursday?'),
('Hamed Al Mamari',  'hamed.mamari@yahoo.com',  '94567890', 'trainers',   'whatsapp', 'I would like 4 personal sessions with Coach Khalid.'),
('Aisha Al Balushi', 'aisha.balushi@gmail.com', '92345678', 'suggestion', 'email',    'Please open the women-only floor at 5 PM as well.'),
('Nasser Al Abri',   'nasser.abri@gmail.com',   '96789012', 'general',    'phone',    'Do you have parking for bikes?');


-- ---------------------------------------------------------------------
-- 8. WORKOUT_LOGS  (the "Log a Workout" form on dashboard.html)
-- ---------------------------------------------------------------------
CREATE TABLE workout_logs (
    log_id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    member_code      CHAR(8)      NOT NULL,
    workout_date     DATE         NOT NULL,
    workout_type     ENUM('strength','cardio','class','stretch') NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL,
    intensity        ENUM('easy','medium','hard') NOT NULL DEFAULT 'medium',
    muscles          VARCHAR(60)  NULL,
    energy           TINYINT UNSIGNED NOT NULL,
    body_weight      DECIMAL(5,1) NULL,                   -- optional
    notes            VARCHAR(200) NULL,
    PRIMARY KEY (log_id),
    CONSTRAINT fk_log_member FOREIGN KEY (member_code) REFERENCES members (member_code) ON DELETE CASCADE,
    CONSTRAINT chk_log_minutes CHECK (duration_minutes BETWEEN 5 AND 300),
    CONSTRAINT chk_log_energy  CHECK (energy BETWEEN 1 AND 10),
    CONSTRAINT chk_log_weight  CHECK (body_weight IS NULL OR body_weight BETWEEN 30 AND 250)
) ENGINE=InnoDB;

INSERT INTO workout_logs (member_code, workout_date, workout_type, duration_minutes, intensity, muscles, energy, body_weight, notes) VALUES
('NSH-1001', '2026-12-06', 'strength', 50, 'medium', 'legs, back',  7, 82.0, NULL),
('NSH-1001', '2026-12-04', 'class',    45, 'hard',   'core',        8, NULL, 'HIIT Burn with Ahmed'),
('NSH-1001', '2026-12-02', 'cardio',   30, 'easy',   NULL,          6, 82.4, NULL),
('NSH-1003', '2026-12-05', 'strength', 60, 'hard',   'chest, arms', 7, 91.5, 'New best on the bench press'),
('NSH-1004', '2026-12-03', 'stretch',  40, 'easy',   'core',        9, NULL, 'Yoga at home');
