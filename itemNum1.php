<?php

class Rectangle {
    private $width;
    private $height;
    
    //rectangle with default (1) width and height
    public function __construct($width = 1, $height = 1) {
        $this->width = $width;
        $this->height = $height;
    }
    
    // How to get the area of rectangle (width * height)
    public function getArea() {
        return $this->width * $this->height;
    }
    
    // How to get the perimeter of rectangle (2 * (width + height))
    public function getPerimeter() {
        return 2 * ($this->width + $this->height);
    }
    
   
}

// Example usage:
echo "=== Rectangle Class Demo ===\n <br>";

// rectangle with default values (1x1)
$rect1 = new Rectangle();
echo "Default Rectangle:\n <br>";
echo "Area: " . $rect1->getArea() . "\n <br>";
echo "Perimeter: " . $rect1->getPerimeter() . "\n\n <br><br>";

// rectangle with custom dimensions (5x3)
$rect2 = new Rectangle(5, 3);
echo "Custom Rectangle (5x3):\n <br>";
echo "Area: " . $rect2->getArea() . "\n<br>";
echo "Perimeter: " . $rect2->getPerimeter() . "\n\n<br><br>";

?>