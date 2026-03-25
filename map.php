<?php
require_once __DIR__ . '/config.php';
require_login();

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">Hospital Location Map</h2>

<div class="card border-0 shadow-sm">
    <div class="card-header">Madrid District Hospital Location</div>
    <div class="card-body">
        <p class="text-muted small mb-2">
            Madrid District Hospital – Madrid, Surigao del Sur, Philippines.
            Use this map to help patients and staff find the hospital.
        </p>

        <div class="ratio ratio-16x9">
            <iframe
                src="https://www.google.com/maps?q=Madrid%20District%20Hospital%20Surigao%20del%20Sur&output=embed"
                style="border:0;"
                allowfullscreen
                loading="lazy">
            </iframe>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>