<?php

class QuadraticEquation {
    private $a;
    private $b; 
    private $c;
    
    // arguments a, b, and c
    public function __construct($a, $b, $c) {
        $this->a = $a;
        $this->b = $b;
        $this->c = $c;
    }
    
    public function getA() {
        return $this->a;
    }
    
    public function getB() {
        return $this->b;
    }
    
    public function getC() {
        return $this->c;
    }
    
    // calculate and return the discriminant (b² - 4ac)
    public function getDiscriminant() {
        return ($this->b * $this->b) - (4 * $this->a * $this->c);
    }
    
    // get the first root using the quadratic formula
    public function getRoot1() {
        $discriminant = $this->getDiscriminant();
        
        if ($discriminant < 0) {
            return "No real root (discriminant is negative)";
        }
        if ($this->a == 0) {
            return "Error: 'a' cannot be zero in a quadratic equation";
        }
        return (-$this->b + sqrt($discriminant)) / (2 * $this->a);
    }
    
    // get the second root using the quadratic formula
    public function getRoot2() {
        $discriminant = $this->getDiscriminant();
        
        if ($discriminant < 0) {
            return "No real root (discriminant is negative)";
        }
        if ($this->a == 0) {
            return "Error: 'a' cannot be zero in a quadratic equation";
        }
        return (-$this->b - sqrt($discriminant)) / (2 * $this->a);
    }
    
    //  get both roots at once
    public function getRoots() {
        $discriminant = $this->getDiscriminant();
        
        if ($this->a == 0) {
            return "Error: 'a' cannot be zero in a quadratic equation";
        }
        if ($discriminant < 0) {
            return "No real roots (discriminant is negative)";
        } elseif ($discriminant == 0) {
            $root = -$this->b / (2 * $this->a);
            return "One repeated root: " . $root;
        } else {
            $root1 = $this->getRoot1();
            $root2 = $this->getRoot2();
            return "Two distinct roots: Root1 = " . $root1 . ", Root2 = " . $root2;
        }
    }
    
    // display the quadratic equation
    public function displayEquation() {
        $equation = "";
        
        if ($this->a == 1) {
            $equation .= "x²";
        } elseif ($this->a == -1) {
            $equation .= "-x²";
        } else {
            $equation .= $this->a . "x²";
        }
        
        if ($this->b > 0) {
            $equation .= ($this->b == 1) ? " + x" : " + " . $this->b . "x";
        } elseif ($this->b < 0) {
            $equation .= ($this->b == -1) ? " - x" : " - " . abs($this->b) . "x";
        }
        
        if ($this->c > 0) {
            $equation .= " + " . $this->c;
        } elseif ($this->c < 0) {
            $equation .= " - " . abs($this->c);
        }
        
        $equation .= " = 0";
        return $equation;
    }
    
    public function analyzeRoots() {
        $discriminant = $this->getDiscriminant();
        
        if ($discriminant > 0) {
            return "Two distinct real roots";
        } elseif ($discriminant == 0) {
            return "One repeated real root";
        } else {
            return "Two complex roots (no real roots)";
        }
    }
}

// === DEMONSTRATION AND TESTING ===
echo "=== QUADRATIC EQUATION SOLVER ===<br><br>";

// Example 1
echo "--- Example 1: x² - 5x + 6 = 0 ---<br>";
$eq1 = new QuadraticEquation(1, -5, 6);
echo "Equation: " . $eq1->displayEquation() . "<br>";
echo "Coefficients: a = " . $eq1->getA() . ", b = " . $eq1->getB() . ", c = " . $eq1->getC() . "<br>";
echo "Discriminant: " . $eq1->getDiscriminant() . "<br>";
echo "Nature of roots: " . $eq1->analyzeRoots() . "<br>";
echo "Root 1: " . $eq1->getRoot1() . "<br>";
echo "Root 2: " . $eq1->getRoot2() . "<br>";
echo "Both roots: " . $eq1->getRoots() . "<br><br>";

// Example 2
echo "--- Example 2: x² - 4x + 4 = 0 ---<br>";
$eq2 = new QuadraticEquation(1, -4, 4);
echo "Equation: " . $eq2->displayEquation() . "<br>";
echo "Discriminant: " . $eq2->getDiscriminant() . "<br>";
echo "Nature of roots: " . $eq2->analyzeRoots() . "<br>";
echo "Both roots: " . $eq2->getRoots() . "<br><br>";



echo "=== QUADRATIC EQUATION SOLVER COMPLETE ===<br>";

// Verification function
function verifyRoots($a, $b, $c, $root) {
    if (is_numeric($root)) {
        $result = $a * $root * $root + $b * $root + $c;
        return "Verification: " . $a . "(" . $root . ")² + " . $b . "(" . $root . ") + " . $c . " = " . number_format($result, 6);
    }
    return "Cannot verify non-numeric root";
}

// Verify Example 1
echo "<br>=== VERIFICATION ===<br>";
echo "Verifying Example 1 roots:<br>";
if (is_numeric($eq1->getRoot1())) {
    echo verifyRoots(1, -5, 6, $eq1->getRoot1()) . "<br>";
}
if (is_numeric($eq1->getRoot2())) {
    echo verifyRoots(1, -5, 6, $eq1->getRoot2()) . "<br>";
}

?>
