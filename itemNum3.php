<?php

class Student {
    private $name;
    private $studentId;
    private $courses;
    private $coursePrice = 1450; // Each course costs 1450 PHP
    
    public function __construct($name, $studentId) {
        $this->name = $name;
        $this->studentId = $studentId;
        $this->courses = []; // empty array for courses
    }
    
    // enroll a student 
    public function enroll() {
        echo "Student {$this->name} (ID: {$this->studentId}) has been enrolled successfully!<br>";
        return $this;
    }
    
    // add a course/subject
    public function addCourse($courseName) {
        // Check if course already exists
        if (!in_array($courseName, $this->courses)) {
            $this->courses[] = $courseName;
            echo "Course '{$courseName}' has been added for {$this->name}.<br>";
        } else {
            echo "Course '{$courseName}' is already enrolled for {$this->name}.<br>";
        }
        return $this;
    }
    
    // delete/remove a course
    public function deleteCourse($courseName) {
        $courseIndex = array_search($courseName, $this->courses);
        
        if ($courseIndex !== false) {
            unset($this->courses[$courseIndex]);
            $this->courses = array_values($this->courses); // Re-index array
            echo "Course '{$courseName}' has been removed for {$this->name}.<br>";
        } else {
            echo "Course '{$courseName}' was not found for {$this->name}.<br>";
        }
        return $this;
    }
    
    // get all enrolled courses
    public function getCourses() {
        return $this->courses;
    }
    
    // calculate total enrollment fee
    public function getTotalEnrollmentFee() {
        $totalCourses = count($this->courses);
        $totalFee = $totalCourses * $this->coursePrice;
        return $totalFee;
    }
    
    // display enrollment summary
    public function displayEnrollmentSummary() {
        echo "<br>=== ENROLLMENT SUMMARY ===<br>";
        echo "Student Name: {$this->name}<br>";
        echo "Student ID: {$this->studentId}<br>";
        echo "Enrolled Courses (" . count($this->courses) . "):<br>";
        
        if (empty($this->courses)) {
            echo "  - No courses enrolled yet<br>";
        } else {
            foreach ($this->courses as $index => $course) {
                echo "  " . ($index + 1) . ". {$course}<br>";
            }
        }
        
        echo "Course Price: ₱{$this->coursePrice} each<br>";
        echo "Total Enrollment Fee: ₱" . number_format($this->getTotalEnrollmentFee()) . "<br>";
        echo "========================<br><br>";
    }
    
    public function getName() {
        return $this->name;
    }
    
    public function getStudentId() {
        return $this->studentId;
    }
}

// === DEMONSTRATION ===
echo "=== STUDENT ENROLLMENT SYSTEM ===<br><br>";

// Create a new student
$student1 = new Student("Khryssha Andres", "21-1-0000");

// Enroll the student
$student1->enroll();

echo "<br>--- Adding Courses ---<br>";

// Add multiple courses using method chaining
$student1->addCourse("Mathematics")
         ->addCourse("Physics") 
         ->addCourse("Chemistry")
         ->addCourse("Biology");

// Display current enrollment
$student1->displayEnrollmentSummary();

echo "--- Removing a Course ---<br>";

// Remove one course
$student1->deleteCourse("Physics");

// Display updated enrollment
$student1->displayEnrollmentSummary();

echo "--- Adding More Courses ---<br>";

// Add more courses
$student1->addCourse("English")
         ->addCourse("Filipino");

// Try to add duplicate course
$student1->addCourse("Mathematics"); // This should show it's already enrolled

// Final enrollment summary
$student1->displayEnrollmentSummary();

// === Another Student Example ===
echo "=== SECOND STUDENT EXAMPLE ===<br><br>";

$student2 = new Student("Maria Santos", "22-1-00000");

$student2->enroll()
         ->addCourse("Computer Science")
         ->addCourse("Database Management")
         ->addCourse("Web Development");

$student2->displayEnrollmentSummary();

echo "Total students processed: 2<br>";
echo "System demonstration completed successfully!<br>";

?>
