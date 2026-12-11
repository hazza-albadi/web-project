/* =====================================================================
   classes.js  -  Weekly class timetable (classes.html)
   ---------------------------------------------------------------------
   What this file does:
   1. Defines the object type "GymClass" with a constructor function.
   2. Keeps all the classes of the week in an array called "classes"
      (the real timetable from the Part II table).
   3. Shows the array in the empty table using TWO functions:
         addClassRow()  - adds ONE row for ONE class
         showClasses()  - clears the table and calls addClassRow() for
                          every class in a list
   4. (Part IV) ADD and SEARCH are now done by PHP: manage.php and search.php.
   5. Fills the drop-down menu of the booking form from the array
      (the value of each option is the class_id used by booking.php).
   ===================================================================== */


/* ---------- 1. OBJECT TYPE: GymClass (constructor function) ---------- */
function GymClass(day, time, name, trainer, level, who, placesLeft) {
    this.day = day;                 // "Saturday" ... "Thursday"
    this.time = time;               // start time as text, e.g. "6:00 PM"
    this.name = name;               // name of the class, e.g. "HIIT Burn"
    this.trainer = trainer;         // first name of the trainer
    this.level = level;             // "Beginner", "Intermediate" or "All levels"
    this.who = who;                 // "Men", "Women" or "Mixed"
    this.placesLeft = placesLeft;   // free places (every class has 18 places)
    this.maxPlaces = 18;            // the same for all classes

    // a METHOD: true when there are no places left
    this.isFull = function () {
        return this.placesLeft == 0;
    };
}


/* ---------- 2. ARRAY of GymClass objects (our real timetable) ---------- */
var classes = [
    new GymClass("Saturday", "6:00 AM", "Morning Cardio", "Fatma", "Beginner", "Mixed", 10),
    new GymClass("Saturday", "6:00 PM", "HIIT Burn", "Ahmed", "Intermediate", "Men", 8),
    new GymClass("Saturday", "8:00 PM", "Yoga Flow", "Maryam", "All levels", "Women", 5),
    new GymClass("Sunday", "7:00 AM", "Strength Basics", "Khalid", "Beginner", "Men", 12),
    new GymClass("Sunday", "7:00 PM", "Zumba", "Fatma", "All levels", "Women", 0),
    new GymClass("Monday", "6:00 PM", "Boxing Fitness", "Ahmed", "Intermediate", "Men", 6),
    new GymClass("Monday", "8:00 PM", "Pilates", "Maryam", "Beginner", "Women", 9),
    new GymClass("Tuesday", "6:30 AM", "Core & Stretch", "Khalid", "All levels", "Mixed", 14),
    new GymClass("Tuesday", "7:00 PM", "HIIT Burn", "Ahmed", "Intermediate", "Men", 0),
    new GymClass("Wednesday", "6:00 PM", "Yoga Flow", "Maryam", "All levels", "Women", 7),
    new GymClass("Wednesday", "8:00 PM", "Strength Basics", "Khalid", "Beginner", "Men", 11),
    new GymClass("Thursday", "5:00 PM", "Family Fun Workout", "Fatma", "All levels", "Mixed", 15)
];


/* ---------- 3a. FUNCTION 1: add ONE row to the table ---------- */
function addClassRow(gymClass) {
    var tableBody = document.getElementById("classesBody");
    var row = tableBody.insertRow();          // new <tr>

    // simple text cells
    row.insertCell().textContent = gymClass.day;
    row.insertCell().textContent = gymClass.time;

    var nameCell = row.insertCell();
    nameCell.textContent = gymClass.name;
    nameCell.className = "fw-semibold";

    row.insertCell().textContent = gymClass.trainer;
    row.insertCell().textContent = gymClass.level;

    // "who can join" as a coloured badge, chosen with a switch statement
    var badgeColour;
    switch (gymClass.who) {
        case "Women":
            badgeColour = "text-bg-danger";
            break;
        case "Men":
            badgeColour = "text-bg-primary";
            break;
        default:                                  // "Mixed"
            badgeColour = "text-bg-success";
    }
    row.insertCell().innerHTML = '<span class="badge ' + badgeColour + '">' + gymClass.who + '</span>';

    // places left: red "FULL", orange when 5 or less, green otherwise
    var placesCell = row.insertCell();
    if (gymClass.isFull()) {
        placesCell.innerHTML = '<span class="badge text-bg-dark">FULL</span>';
        row.className = "table-secondary";        // the whole row is grey
    } else if (gymClass.placesLeft <= 5) {
        placesCell.innerHTML = '<span class="badge text-bg-warning">' +
            gymClass.placesLeft + ' / ' + gymClass.maxPlaces + '</span>';
    } else {
        placesCell.innerHTML = '<span class="badge text-bg-success">' +
            gymClass.placesLeft + ' / ' + gymClass.maxPlaces + '</span>';
    }
}


/* ---------- 3b. FUNCTION 2: show a whole list of classes ---------- */
function showClasses(list) {
    var tableBody = document.getElementById("classesBody");
    tableBody.innerHTML = "";                     // remove the old rows

    if (list.length == 0) {
        var row = tableBody.insertRow();
        var cell = row.insertCell();
        cell.colSpan = 7;
        cell.className = "text-center text-danger py-3";
        cell.textContent = "No classes match your search.";
    }

    // count the full classes while we add the rows
    var fullCount = 0;
    for (var i = 0; i < list.length; i++) {
        addClassRow(list[i]);
        if (list[i].isFull()) {
            fullCount++;
        }
    }

    // update the footer of the table
    document.getElementById("classCount").textContent = "Classes shown: " + list.length;
    document.getElementById("fullCount").textContent = "Full classes: " + fullCount;
}


/* ---------- 4 + 5. ADD and SEARCH (Part IV) ----------
   The "Add a Class" form now goes to manage.php and the "Search the
   Timetable" form goes to search.php, so the server reads and changes the
   gym_classes table in MySQL. The old JavaScript versions were removed. */


/* ---------- 6. fill the drop-down menu of the booking form ----------
   Only classes that are NOT full can be booked.                     */
function fillBookingMenu() {
    var menu = document.getElementById("bookClass");
    menu.innerHTML = '<option value="">Choose a class...</option>';

    for (var i = 0; i < classes.length; i++) {
        if (classes[i].isFull() == false) {
            var option = document.createElement("option");
            // Part IV: the value is the class_id in the database. Our array has the
            // classes in the same order as the gym_classes table, so the id is i + 1.
            option.value = i + 1;
            option.textContent = classes[i].day + " " + classes[i].time + " - " +
                                 classes[i].name + " (" + classes[i].who + ")";
            menu.appendChild(option);
        }
    }
}


/* ---------- 7. Start ---------- */
showClasses(classes);
fillBookingMenu();
