<?php
require_once __DIR__ . '/config.php';

$pdo = get_pdo();

// Admissions last 7 days
$stmt = $pdo->query("
    SELECT DATE(admission_datetime) AS d, COUNT(*) AS c
    FROM admissions
    GROUP BY DATE(admission_datetime)
    ORDER BY d DESC
    LIMIT 7
");

$rows = array_reverse($stmt->fetchAll());

$labels = [];
$data = [];

foreach ($rows as $row) {
    $labels[] = $row['d'];
    $data[] = (int)$row['c'];
}

// Bed data
$available = (int)$pdo->query("SELECT COUNT(*) FROM beds WHERE status='available'")->fetchColumn();
$occupied = (int)$pdo->query("SELECT COUNT(*) FROM beds WHERE status='occupied'")->fetchColumn();

echo json_encode([
    "labels" => $labels,
    "admissions" => $data,
    "beds" => [
        "occupied" => $occupied,
        "available" => $available
    ]
]);