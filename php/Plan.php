<?php
/* =====================================================================
   Plan.php  -  the PHP class for ONE membership plan
   ---------------------------------------------------------------------
   It has the same properties as the JavaScript Plan object of Part III
   (js/plans.js) and the same columns as the "plans" table.
   One Plan object = one row of the table.
   ===================================================================== */
class Plan {
    // ----- properties (private: only the methods of the class can change them) -----
    private $id;
    private $category;
    private $name;
    private $months;
    private $price;
    private $hasClasses;
    private $ptSessions;

    // ----- constructor: runs when we write  new Plan(...) -----
    public function __construct($id, $category, $name, $months, $price, $hasClasses, $ptSessions) {
        $this->id = (int)$id;
        $this->setCategory($category);          // the set methods check the values
        $this->setName($name);
        $this->setMonths($months);
        $this->setPrice($price);
        $this->setHasClasses($hasClasses);
        $this->setPtSessions($ptSessions);
    }

    // ----- get methods: read a property -----
    public function getId()         { return $this->id; }
    public function getCategory()   { return $this->category; }
    public function getName()       { return $this->name; }
    public function getMonths()     { return $this->months; }
    public function getPrice()      { return $this->price; }
    public function hasClasses()    { return $this->hasClasses; }
    public function getPtSessions() { return $this->ptSessions; }

    // ----- set methods: change a property, but only to a correct value -----
    public function setPrice($price) {
        if ($price <= 0) {
            throw new InvalidArgumentException("The price must be more than 0.");
        }
        $this->price = (float)$price;
    }

    public function setName($name) {
        if (strlen(trim($name)) < 3) {
            throw new InvalidArgumentException("The plan name needs at least 3 characters.");
        }
        $this->name = trim($name);
    }

    public function setCategory($category) {
        if (!in_array($category, ["Standard", "Student", "Visitor", "Family"])) {
            throw new InvalidArgumentException("Unknown category: " . $category);
        }
        $this->category = $category;
    }

    public function setHasClasses($hasClasses) {
        $this->hasClasses = (bool)$hasClasses;
    }

    public function setPtSessions($ptSessions) {
        if ($ptSessions < 0 || $ptSessions > 20) {
            throw new InvalidArgumentException("Free training sessions must be from 0 to 20.");
        }
        $this->ptSessions = (int)$ptSessions;
    }

    public function setMonths($months) {
        if ($months < 0 || $months > 24) {
            throw new InvalidArgumentException("Months must be from 0 to 24.");
        }
        $this->months = (int)$months;
    }

    // ----- other methods -----

    // the length as text: "1 day", "1 month", "3 months"
    public function durationText() {
        if ($this->months == 0) {
            return "1 day";
        } elseif ($this->months == 1) {
            return "1 month";
        }
        return $this->months . " months";
    }

    // the price of one month, or null for a day pass
    public function pricePerMonth() {
        if ($this->months == 0) {
            return null;
        }
        return $this->price / $this->months;
    }

    // true for the plan with the lowest monthly price (used to show a "Best value" badge)
    public function isBestValue($allPlans) {
        foreach ($allPlans as $other) {
            if ($other->pricePerMonth() !== null && $this->pricePerMonth() !== null
                && $other->pricePerMonth() < $this->pricePerMonth()) {
                return false;
            }
        }
        return $this->pricePerMonth() !== null;
    }
}
