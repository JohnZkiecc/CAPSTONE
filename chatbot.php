<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $msg = strtolower(trim($_POST['message']));

    // Simple responses (you can upgrade to AI later)
    if (strpos($msg, "patient") !== false) {
        echo "You can manage patients in the Patients section.";
    } elseif (strpos($msg, "admission") !== false) {
        echo "Go to Admissions to view or add patient admissions.";
    } elseif (strpos($msg, "bed") !== false) {
        echo "Beds are managed under the Beds module.";
    } elseif (strpos($msg, "help") !== false) {
        echo "Try asking about patients, admissions, beds, or users.";
    } else {
        echo "Sorry, I didn’t understand. Try asking about hospital system features.";
    }
}