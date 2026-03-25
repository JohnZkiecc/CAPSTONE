<?php
// chatbot_api.php
require_once __DIR__ . '/config.php';
require_login();

header('Content-Type: application/json');

$pdo = get_pdo();
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

// ----------------------------
// Greeting based on current time
// ----------------------------
date_default_timezone_set('Asia/Manila'); // set your timezone
$hour = (int)date('H');
$greeting = "Hello";
if ($hour >= 5 && $hour < 12) $greeting = "Good morning";
elseif ($hour >= 12 && $hour < 13) $greeting = "Good noon";
elseif ($hour >= 13 && $hour < 18) $greeting = "Good afternoon";
elseif ($hour >= 18 || $hour < 5) $greeting = "Good evening";

$introMessage = "$greeting! How can I help you today?";

if (!$q) {
    echo json_encode(['reply' => $introMessage]);
    exit;
}

$reply = "I'm sorry, I didn't understand that. You can ask about Dashboard, Patients, Admissions, Discharge, Rooms & Beds, Billing, Payments, or Location Map.";

// Convert to lowercase for keyword detection
$lowerQ = strtolower($q);

// ----------------------------
// Dashboard Questions
// ----------------------------
if (preg_match('/dashboard|overview|home/', $lowerQ)) {
    $totalPatients = (int)$pdo->query('SELECT COUNT(*) AS c FROM patients')->fetch()['c'];
    $activeAdmissions = (int)$pdo->query("SELECT COUNT(*) AS c FROM admissions WHERE status='admitted'")->fetch()['c'];
    $availableBeds = (int)$pdo->query("SELECT COUNT(*) AS c FROM beds WHERE status='available'")->fetch()['c'];
    $occupiedBeds = (int)$pdo->query("SELECT COUNT(*) AS c FROM beds WHERE status='occupied'")->fetch()['c'];
    $totalUsers = (int)$pdo->query('SELECT COUNT(*) AS c FROM users')->fetch()['c'];

    $reply = "$introMessage\nDashboard Overview:\n";
    $reply .= "- Total Patients: $totalPatients\n";
    $reply .= "- Active Admissions: $activeAdmissions\n";
    $reply .= "- Beds: $availableBeds available / $occupiedBeds occupied\n";
    $reply .= "- Total Users: $totalUsers";
}

// ----------------------------
// Patients Questions
// ----------------------------
elseif (preg_match('/patients|patient/', $lowerQ)) {
    $stmt = $pdo->query("SELECT id, hospital_no, CONCAT(last_name, ', ', first_name) AS patient_name FROM patients ORDER BY id DESC LIMIT 5");
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($patients) {
        $reply = "$introMessage\nHere are the latest 5 patients:\n";
        foreach ($patients as $p) {
            $reply .= "- {$p['patient_name']} (Hospital No: {$p['hospital_no']})\n";
        }
        $reply .= "You can manage patient records under the Patients section.";
    } else {
        $reply = "$introMessage\nNo patients are registered in the system yet.";
    }
}

// ----------------------------
// Admissions Questions
// ----------------------------
elseif (preg_match('/admissions|admit|admitting/', $lowerQ)) {
    $stmt = $pdo->query("SELECT a.id, p.hospital_no, CONCAT(p.last_name, ', ', p.first_name) AS patient_name, r.name AS room_name, b.bed_label, a.admission_datetime
                         FROM admissions a
                         JOIN patients p ON a.patient_id = p.id
                         JOIN beds b ON a.bed_id = b.id
                         JOIN rooms r ON b.room_id = r.id
                         WHERE a.status='admitted'
                         ORDER BY a.admission_datetime DESC
                         LIMIT 5");
    $admissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($admissions) {
        $reply = "$introMessage\nCurrently Admitted Patients (latest 5):\n";
        foreach ($admissions as $a) {
            $reply .= "- {$a['patient_name']} (Hospital No: {$a['hospital_no']}), Room: {$a['room_name']}, Bed: {$a['bed_label']}, Admitted: {$a['admission_datetime']}\n";
        }
        $reply .= "You can manage admissions in the Admissions section.";
    } else {
        $reply = "$introMessage\nNo active admissions at the moment.";
    }
}

// ----------------------------
// Discharge Questions
// ----------------------------
elseif (preg_match('/discharge|release/', $lowerQ)) {
    $stmt = $pdo->query("SELECT COUNT(*) AS c FROM admissions WHERE status='discharged'");
    $count = (int)$stmt->fetch()['c'];
    $reply = "$introMessage\nTotal discharged patients: $count.\nYou can process discharges in the Discharge section.";
}

// ----------------------------
// Rooms & Beds Questions
// ----------------------------
elseif (preg_match('/rooms|beds|bed availability/', $lowerQ)) {
    $stmtAvailable = $pdo->query("SELECT COUNT(*) AS c FROM beds WHERE status='available'");
    $available = (int)$stmtAvailable->fetch()['c'];
    $stmtOccupied = $pdo->query("SELECT COUNT(*) AS c FROM beds WHERE status='occupied'");
    $occupied = (int)$stmtOccupied->fetch()['c'];
    $reply = "$introMessage\nBed Status:\n- Available: $available\n- Occupied: $occupied\nYou can manage rooms and beds in the Rooms & Beds section.";
}

// ----------------------------
// Billing Questions
// ----------------------------
elseif (preg_match('/billing|invoice|charges/', $lowerQ)) {
    $reply = "$introMessage\nThe Billing section allows you to access patient invoices, billing history, and charges.\nYou can view and manage billing details there.";
}

// ----------------------------
// Payments Questions
// ----------------------------
elseif (preg_match('/payments|pay/', $lowerQ)) {
    $reply = "$introMessage\nIn the Payments section, you can process payments and view payment history for all patients.";
}

// ----------------------------
// Location Questions
// ----------------------------
elseif (preg_match('/location|map|address/', $lowerQ)) {
    $reply = "$introMessage\nThe Location Map shows our hospital's location, contact details, and visiting hours.";
}

// Return JSON response
echo json_encode([
    'reply' => $reply
]);
exit;