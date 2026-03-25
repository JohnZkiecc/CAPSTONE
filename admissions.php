<?php
require_once __DIR__ . '/config.php';
require_login();

$pdo = get_pdo();
$errors = [];
$success = '';

// Handle new admission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id = (int)($_POST['patient_id'] ?? 0);
    $bed_id = (int)($_POST['bed_id'] ?? 0);
    $admission_datetime = $_POST['admission_datetime'] ?? date('Y-m-d\TH:i');
    $chief_complaint = trim($_POST['chief_complaint'] ?? '');
    $initial_diagnosis = trim($_POST['initial_diagnosis'] ?? '');
    $attending_physician = trim($_POST['attending_physician'] ?? '');

    if ($patient_id <= 0) {
        $errors[] = 'Patient is required.';
    }
    if ($bed_id <= 0) {
        $errors[] = 'Bed is required.';
    }

    if (!$errors) {
        // Ensure bed is available
        $stmt = $pdo->prepare("SELECT status FROM beds WHERE id = ? FOR UPDATE");
        $pdo->beginTransaction();
        try {
            $stmt->execute([$bed_id]);
            $bed = $stmt->fetch();
            if (!$bed || $bed['status'] !== 'available') {
                throw new RuntimeException('Selected bed is not available.');
            }

            $insert = $pdo->prepare('
                INSERT INTO admissions
                (patient_id, bed_id, admission_datetime, chief_complaint, initial_diagnosis, attending_physician)
                VALUES (?,?,?,?,?,?)
            ');
            $insert->execute([
                $patient_id,
                $bed_id,
                str_replace('T', ' ', $admission_datetime),
                $chief_complaint ?: null,
                $initial_diagnosis ?: null,
                $attending_physician ?: null,
            ]);

            $updBed = $pdo->prepare("UPDATE beds SET status = 'occupied' WHERE id = ?");
            $updBed->execute([$bed_id]);

            $pdo->commit();
            $success = 'Patient admitted successfully.';
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Database error while admitting patient.';
        }
    }
}

// Load dropdown data
$patientsStmt = $pdo->query('
    SELECT id,
           CONCAT(hospital_no, " - ", last_name, ", ", first_name) AS label
    FROM patients
    ORDER BY last_name, first_name
');
$patients = $patientsStmt->fetchAll();

$availableBedsStmt = $pdo->query('
    SELECT b.id,
           CONCAT(r.name, " / ", b.bed_label) AS label
    FROM beds b
    JOIN rooms r ON b.room_id = r.id
    WHERE b.status = "available"
    ORDER BY r.name, b.bed_label
');
$availableBeds = $availableBedsStmt->fetchAll();

// List admissions (recent)
$stmt = $pdo->query('
    SELECT a.*, p.hospital_no,
           CONCAT(p.last_name, ", ", p.first_name) AS patient_name,
           r.name AS room_name,
           b.bed_label
    FROM admissions a
    JOIN patients p ON a.patient_id = p.id
    JOIN beds b ON a.bed_id = b.id
    JOIN rooms r ON b.room_id = r.id
    ORDER BY a.admission_datetime DESC
    LIMIT 50
');
$admissions = $stmt->fetchAll();

$selectedPatientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">Admissions</h2>

<div class="row">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header">Admit Patient</div>
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $e): ?>
                                <li><?php echo htmlspecialchars($e); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                <form method="post">
                    <div class="mb-2">
                        <label class="form-label">Patient</label>
                        <select name="patient_id" class="form-select" required>
                            <option value="">Select patient</option>
                            <?php foreach ($patients as $p): ?>
                                <option value="<?php echo $p['id']; ?>"
                                    <?php echo $selectedPatientId === (int)$p['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($p['label']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Bed</label>
                        <select name="bed_id" class="form-select" required>
                            <option value="">Select available bed</option>
                            <?php foreach ($availableBeds as $b): ?>
                                <option value="<?php echo $b['id']; ?>">
                                    <?php echo htmlspecialchars($b['label']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Admission Date & Time</label>
                        <input type="datetime-local" name="admission_datetime" class="form-control"
                               value="<?php echo htmlspecialchars(date('Y-m-d\TH:i')); ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Chief Complaint</label>
                        <input type="text" name="chief_complaint" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Initial Diagnosis</label>
                        <input type="text" name="initial_diagnosis" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Attending Physician</label>
                        <input type="text" name="attending_physician" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary mt-2">Admit</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header">Recent Admissions</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Patient</th>
                            <th>Room / Bed</th>
                            <th>Status</th>
                            <th>Admitted At</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$admissions): ?>
                            <tr><td colspan="5" class="text-center text-muted">No admissions yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($admissions as $a): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($a['id']); ?></td>
                                    <td><?php echo htmlspecialchars($a['patient_name']); ?></td>
                                    <td><?php echo htmlspecialchars($a['room_name'] . ' / ' . $a['bed_label']); ?></td>
                                    <td><?php echo htmlspecialchars($a['status']); ?></td>
                                    <td><?php echo htmlspecialchars($a['admission_datetime']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
