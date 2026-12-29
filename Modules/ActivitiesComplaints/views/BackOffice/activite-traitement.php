<?php
require_once __DIR__ . '/../../includes/auth.php';
$utilisateur = rsExigerRole(['responsable_service', 'administrateur'], '../FrontOffice/login.php');
require_once __DIR__ . '/../../models/Activity.php';

$errors = [];


$id = isset($_POST['id']) && !empty($_POST['id']) ? intval($_POST['id']) : 0;

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
if (empty($name)) {
    $errors[] = "Activity Name is required and cannot be empty.";
}

$category = isset($_POST['category']) ? trim($_POST['category']) : '';
if (empty($category)) {
    $errors[] = "Category must be selected.";
}
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
if (empty($description)) {
    $errors[] = "description is required.";
}
$day = isset($_POST['day']) ? trim($_POST['day']) : '';
if (empty($day)) {
    $errors[] = "Day must be selected.";
}

$time = isset($_POST['time']) ? trim($_POST['time']) : '';
if (empty($time)) {
    $errors[] = "Time is required.";
}

$price = isset($_POST['price']) && $_POST['price'] !== '' ? floatval($_POST['price']) : null;
if ($price === null || $price < 0) {
    $errors[] = "Price is required and must be a valid positive number.";
}

$places = isset($_POST['places']) && $_POST['places'] !== '' ? intval($_POST['places']) : null;
if ($places === null || $places <= 0) {
    $errors[] = "Number of spots is required and must be greater than 0.";
}

$status = isset($_POST['status']) ? trim($_POST['status']) : '';
if (empty($status)) {
    $errors[] = "Publication Status is required.";
}

$spots = isset($_POST['spots']) ? trim($_POST['spots']) : '';
if (empty($spots)) {
    $errors[] = "Spots Availability must be selected.";
}

$badge = isset($_POST['badge']) ? trim($_POST['badge']) : '';
if (empty($badge)) {
    $errors[] = "Badge must be selected.";
}

$promotion = isset($_POST['promotion']) ? true : false;


if (empty($errors)) {
   
    $activity = new Activity($id, $name, $category,$description, $day, $time, $price, $spots, $badge, $status, $promotion, $places);

 
    if ($activity instanceof Activity) {
        echo "<h2 style='color: green;'>Success: The activity has been successfully created!</h2>";
        
       
        $activity->displayDetails();

        echo "<hr>";

      
        echo "<h3>Detailed Summary (using Getters):</h3>";
        echo "Activity Name: " . htmlspecialchars($activity->getName()) . "<br>";
        echo "Category: " . htmlspecialchars($activity->getCategory()) . "<br>";
        echo "Day: " . htmlspecialchars($activity->getDay()) . " at " . htmlspecialchars($activity->getTime()) . "<br>";
        echo "Price: " . $activity->getPrice() . " €<br>";
        echo "Available spots: " . $activity->getPlaces() . "<br>";
        echo "Status: " . htmlspecialchars($activity->getStatus()) . "<br>";
        echo "Spots Availability: " . htmlspecialchars($activity->getSpots()) . "<br>";
        echo "Badge: " . htmlspecialchars($activity->getBadge()) . "<br>";
        echo "Promotion: " . ($activity->getPromotion() ? 'Yes (Special Offer)' : 'No') . "<br>";
    } else {
        echo "<h2 style='color: red;'>Error: The created object is not an instance of the Activity class.</h2>";
    }
} else {
    
    echo "<h2 style='color: red;'>Error: Please fix the following issues:</h2>";
    echo "<ul>";
    foreach ($errors as $error) {
        echo "<li style='color: red;'>$error</li>";
    }
    echo "</ul>";
    echo "<br><a href='activite-form.html'>&larr; Back to Form</a>";
}
?>
