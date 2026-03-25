<?php
require_once __DIR__ . '/config.php';
require_login();

$pdo = get_pdo();
header('Content-Type: application/json');

$query = strtolower($_GET['q'] ?? '');
$response = "I'm sorry, I couldn't understand your request.";

// Patients
if (strpos($query, 'patient') !== false) {
    $total = (int)$pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
    $response = "Currently, there are {$total} patients registered in the system.";
}
// Admissions
elseif (strpos($query, 'admission') !== false) {
    $admitCount = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE status='admitted'")->fetchColumn();
    $response = "There are currently {$admitCount} active admissions.";
}
// Discharge today
elseif (strpos($query, 'discharge') !== false) {
    $dischargeCount = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE status='discharged' AND DATE(discharge_datetime) = CURDATE()")->fetchColumn();
    $response = "Today, {$dischargeCount} patient(s) have been discharged.";
}
// Available beds
elseif (strpos($query, 'available bed') !== false || strpos($query, 'bed available') !== false) {
    $availableBeds = (int)$pdo->query("SELECT COUNT(*) FROM beds WHERE status='available'")->fetchColumn();
    $response = "Currently, there are {$availableBeds} available beds.";
}
// Payment info
elseif (strpos($query, 'payment') !== false || strpos($query, 'bill') !== false) {
    $totalDue = (float)$pdo->query("SELECT SUM(amount) FROM payments WHERE status='unpaid'")->fetchColumn();
    $totalPaid = (float)$pdo->query("SELECT SUM(amount) FROM payments WHERE status='paid'")->fetchColumn();
    $response = "Total unpaid amount is PHP {$totalDue}. Total paid amount is PHP {$totalPaid}.";
}

echo json_encode(['reply' => $response]);