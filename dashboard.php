<?php
require_once __DIR__ . '/config.php';
require_login();
$pdo = get_pdo();

// Dashboard metrics
$totalPatients = (int)$pdo->query('SELECT COUNT(*) AS c FROM patients')->fetch()['c'];
$activeAdmissions = (int)$pdo->query("SELECT COUNT(*) AS c FROM admissions WHERE status = 'admitted'")->fetch()['c'];
$availableBeds = (int)$pdo->query("SELECT COUNT(*) AS c FROM beds WHERE status = 'available'")->fetch()['c'];
$occupiedBeds = (int)$pdo->query("SELECT COUNT(*) AS c FROM beds WHERE status = 'occupied'")->fetch()['c'];
$totalUsers = (int)$pdo->query('SELECT COUNT(*) AS c FROM users')->fetch()['c'];

// Analytics data: admissions per day (last 7 days)
$analyticsStmt = $pdo->query("
    SELECT DATE(admission_datetime) AS d, COUNT(*) AS c
    FROM admissions
    GROUP BY DATE(admission_datetime)
    ORDER BY d DESC
    LIMIT 7
");
$analyticsRows = array_reverse($analyticsStmt->fetchAll()); // chronological

$chartLabels = [];
$chartAdmissionsCounts = [];
foreach ($analyticsRows as $row) {
    $chartLabels[] = $row['d'];
    $chartAdmissionsCounts[] = (int)$row['c'];
}

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">Dashboard</h2>

<!-- Dashboard Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-white" style="background:#0d6efd;">
            <div class="card-body">
                <h6>Patients</h6>
                <h3><?php echo $totalPatients; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-white" style="background:#198754;">
            <div class="card-body">
                <h6>Active Admissions</h6>
                <h3><?php echo $activeAdmissions; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-white" style="background:#ffc107;">
            <div class="card-body">
                <h6>Available Beds</h6>
                <h3><?php echo $availableBeds; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-white" style="background:#dc3545;">
            <div class="card-body">
                <h6>Occupied Beds</h6>
                <h3><?php echo $occupiedBeds; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-white" style="background:#6f42c1;">
            <div class="card-body">
                <h6>System Users</h6>
                <h3><?php echo $totalUsers; ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Analytics Charts -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header">Analytics</div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-8 mb-3 mb-md-0">
                <h6 class="text-muted d-flex justify-content-between align-items-center">
                    <span>Admissions (last 7 days)</span>
                    <small class="text-muted">Animated</small>
                </h6>
                <div class="position-relative" style="min-height: 160px;">
                    <canvas id="admissionsChart"></canvas>
                </div>
            </div>
            <div class="col-md-4">
                <h6 class="text-muted d-flex justify-content-between align-items-center">
                    <span>Bed Occupancy</span>
                    <small class="text-muted">Animated</small>
                </h6>
                <div class="position-relative" style="min-height: 180px;">
                    <canvas id="bedsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Currently admitted patients
$admissionsStmt = $pdo->query("
    SELECT a.id, a.admission_datetime, p.hospital_no,
           CONCAT(p.last_name, ', ', p.first_name) AS patient_name,
           r.name AS room_name, b.bed_label
    FROM admissions a
    JOIN patients p ON a.patient_id = p.id
    JOIN beds b ON a.bed_id = b.id
    JOIN rooms r ON b.room_id = r.id
    WHERE a.status = 'admitted'
    ORDER BY a.admission_datetime DESC
    LIMIT 10
");
$admissions = $admissionsStmt->fetchAll();

// Recent users
$usersStmt = $pdo->query("
    SELECT username, full_name, role, created_at
    FROM users
    ORDER BY created_at DESC
    LIMIT 5
");
$recentUsers = $usersStmt->fetchAll();
?>

<div class="row mt-3">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Currently Admitted Patients</span>
                <a href="admissions.php" class="btn btn-sm btn-light">Manage Admissions</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Admission #</th>
                                <th>Hospital No.</th>
                                <th>Patient</th>
                                <th>Room</th>
                                <th>Bed</th>
                                <th>Admitted At</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$admissions): ?>
                            <tr><td colspan="6" class="text-center text-muted">No current admissions.</td></tr>
                        <?php else: ?>
                            <?php foreach ($admissions as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['id']); ?></td>
                                    <td><?php echo htmlspecialchars($row['hospital_no']); ?></td>
                                    <td><?php echo htmlspecialchars($row['patient_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['room_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['bed_label']); ?></td>
                                    <td><?php echo htmlspecialchars($row['admission_datetime']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header">Recent Users</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Role</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$recentUsers): ?>
                        <tr><td colspan="3" class="text-center text-muted">No users yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentUsers as $u): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($u['username']); ?></td>
                                <td><?php echo htmlspecialchars($u['role']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Charts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const admissionsCtx = document.getElementById('admissionsChart');
    const bedsCtx = document.getElementById('bedsChart');

    new Chart(admissionsCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chartLabels); ?>,
            datasets: [{
                label: 'Admissions',
                data: <?php echo json_encode($chartAdmissionsCounts); ?>,
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13,110,253,0.2)',
                tension: 0.4,
                fill: true,
                pointRadius: 4
            }]
        },
        options: {
            responsive:true,
            maintainAspectRatio:false,
            scales:{y:{beginAtZero:true}},
            plugins:{legend:{display:false}}
        }
    });

    new Chart(bedsCtx, {
        type: 'doughnut',
        data: {
            labels: ['Occupied','Available'],
            datasets:[{
                data: [<?php echo $occupiedBeds; ?>, <?php echo $availableBeds; ?>],
                backgroundColor: ['#dc3545','#198754']
            }]
        },
        options: { responsive:true, maintainAspectRatio:false, cutout:'65%' }
    });
});
</script>

<!-- Real-Time Chatbot Widget -->
<div id="chatbot-widget" style="position:fixed; bottom:20px; right:20px; z-index:1000;">
    <button id="chatbot-toggle" style="background:#0d6efd; color:white; border:none; border-radius:50%; width:60px; height:60px; font-size:24px; cursor:pointer;">💬</button>
    <div id="chatbot-box" style="display:none; width:360px; height:500px; background:white; border-radius:10px; box-shadow:0 4px 12px rgba(0,0,0,0.25); flex-direction:column; overflow:hidden;">
        <div style="background:#0d6efd; color:white; padding:12px; font-weight:bold; text-align:center;">Hospital Client Assistant</div>
        <div id="chatbot-messages" style="flex:1; overflow-y:auto; padding:10px; font-family:Arial,sans-serif; font-size:14px;"></div>
        <div style="padding:10px; border-top:1px solid #ddd; display:flex; gap:5px;">
            <input type="text" id="chatbot-input" placeholder="Ask me about your hospital dashboard..." style="flex:1; padding:6px; border-radius:5px; border:1px solid #ccc;">
            <button id="chatbot-send" style="width:60px; background:#0d6efd; color:white; border:none; border-radius:5px;">Send</button>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function(){
    const toggleBtn = document.getElementById('chatbot-toggle');
    const chatbotBox = document.getElementById('chatbot-box');
    const sendBtn = document.getElementById('chatbot-send');
    const inputField = document.getElementById('chatbot-input');
    const messagesDiv = document.getElementById('chatbot-messages');

    toggleBtn.addEventListener('click', ()=>{
        chatbotBox.style.display = chatbotBox.style.display==='none'?'flex':'none';
    });

    function sendMessage(){
        const msg = inputField.value.trim();
        if(!msg) return;

        // User message
        const userMsg = document.createElement('div');
        userMsg.style.textAlign='right';
        userMsg.style.marginBottom='8px';
        userMsg.innerHTML = `<span style="background:#0d6efd;color:white;padding:6px 10px;border-radius:10px;">${msg}</span>`;
        messagesDiv.appendChild(userMsg);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
        inputField.value='';

        // Backend chatbot API
        fetch('chatbot_api.php?q='+encodeURIComponent(msg))
            .then(res => res.json())
            .then(data=>{
                const botMsg = document.createElement('div');
                botMsg.style.textAlign='left';
                botMsg.style.marginBottom='8px';
                botMsg.innerHTML = `<span style="background:#f1f1f1;color:black;padding:6px 10px;border-radius:10px;">${data.reply.replace(/\n/g,'<br>')}</span>`;
                messagesDiv.appendChild(botMsg);
                messagesDiv.scrollTop = messagesDiv.scrollHeight;
            }).catch(err=>console.error('Chatbot error:',err));
    }

    sendBtn.addEventListener('click', sendMessage);
    inputField.addEventListener('keypress', e => { if(e.key==='Enter') sendMessage(); });

    // Initial greeting
    setTimeout(()=>{
        const botMsg = document.createElement('div');
        botMsg.style.textAlign='left';
        botMsg.style.marginBottom='8px';
        botMsg.innerHTML = `<span style="background:#f1f1f1;color:black;padding:6px 10px;border-radius:10px;">Hello! I am your Hospital Client Assistant. You can ask about Dashboard, Patients, Admissions, Discharge, Rooms & Beds, Billing, Payments, or Location Map.</span>`;
        messagesDiv.appendChild(botMsg);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }, 300);
});
</script>