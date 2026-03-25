<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Madrid District Hospital - Admission System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .chatbot-toggle {
            position: fixed;
            left: 1.5rem;
            bottom: 1.5rem;
            z-index: 1050;
            border-radius: 999px;
            box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.25);
        }
        .chatbot-window {
            position: fixed;
            left: 1.5rem;
            bottom: 5.5rem;
            width: 320px;
            max-width: 100%;
            z-index: 1050;
            display: none;
        }
        .chatbot-window.show {
            display: block;
        }
        .chatbot-messages {
            max-height: 260px;
            overflow-y: auto;
            padding-right: 0.25rem;
        }
        .chatbot-message-user {
            background-color: #0d6efd;
            color: #fff;
            border-radius: 1rem 1rem 0.25rem 1rem;
            padding: 0.4rem 0.75rem;
            margin-bottom: 0.35rem;
            align-self: flex-end;
            max-width: 85%;
        }
        .chatbot-message-bot {
            background-color: #f1f3f5;
            border-radius: 1rem 1rem 1rem 0.25rem;
            padding: 0.4rem 0.75rem;
            margin-bottom: 0.35rem;
            align-self: flex-start;
            max-width: 85%;
        }
        .chatbot-quick-btn {
            margin: 0.1rem 0.1rem;
        }
    </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">Madrid District Hospital</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <?php if (is_logged_in()): ?>
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="patients.php">Patients</a></li>
                    <li class="nav-item"><a class="nav-link" href="admissions.php">Admissions</a></li>
                    <li class="nav-item"><a class="nav-link" href="discharge.php">Discharge</a></li>
                    <li class="nav-item"><a class="nav-link" href="beds.php">Rooms & Beds</a></li>
                    <li class="nav-item"><a class="nav-link" href="billing.php">Billing</a></li>
                    <li class="nav-item"><a class="nav-link" href="payments.php">Payments</a></li>
                    <li class="nav-item"><a class="nav-link" href="map.php">Location Map</a></li>
                </ul>
                <span class="navbar-text me-3">
                    Signed in as <?php echo htmlspecialchars(current_user()['full_name'] ?? ''); ?>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<div class="container mb-5">
