<?php
require_once __DIR__ . '/config.php';
require_login();

$pdo = get_pdo();
$errors = [];
$success = '';

// Process discharge
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admission_id = (int)($_POST['admission_id'] ?? 0);
    $discharge_datetime = $_POST['discharge_datetime'] ?? date('Y-m-d\TH:i');
    $discharge_diagnosis = trim($_POST['discharge_diagnosis'] ?? '');
    $discharge_summary = trim($_POST['discharge_summary'] ?? '');
    $room_rate = (float)($_POST['room_rate'] ?? 0);
    $other_charges = (float)($_POST['other_charges'] ?? 0);

    if ($admission_id <= 0) {
        $errors[] = 'Select an admission to discharge.';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            // Get admission and room daily rate from bed/room
            $stmt = $pdo->prepare('
                SELECT a.*, r.daily_rate, b.id AS bed_id
                FROM admissions a
                JOIN beds b ON a.bed_id = b.id
                JOIN rooms r ON b.room_id = r.id
                WHERE a.id = ? AND a.status = "admitted"
                FOR UPDATE
            ');
            $stmt->execute([$admission_id]);
            $admission = $stmt->fetch();
            if (!$admission) {
                throw new RuntimeException('Admission not found or already discharged.');
            }

            $admitTime = new DateTime($admission['admission_datetime']);
            $dischargeTime = new DateTime(str_replace('T', ' ', $discharge_datetime));
            if ($dischargeTime < $admitTime) {
                throw new RuntimeException('Discharge time cannot be before admission time.');
            }

            $interval = $admitTime->diff($dischargeTime);
            $days = max(1, (int)$interval->days);

            $dailyRate = $room_rate > 0 ? $room_rate : (float)$admission['daily_rate'];
            $roomTotal = $days * $dailyRate;

            // If there are "other charges" entered here, store them as an itemized charge
            if ($other_charges > 0) {
                $insCharge = $pdo->prepare('
                    INSERT INTO charges (admission_id, description, amount)
                    VALUES (?, ?, ?)
                ');
                $insCharge->execute([
                    $admission_id,
                    'Other charges at discharge',
                    $other_charges,
                ]);
            }

            // Sum all itemized charges for this admission
            $sumStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) AS total FROM charges WHERE admission_id = ?');
            $sumStmt->execute([$admission_id]);
            $chargesRow = $sumStmt->fetch();
            $chargesTotal = (float)($chargesRow['total'] ?? 0);

            $total = $roomTotal + $chargesTotal;

            $upd = $pdo->prepare('
                UPDATE admissions
                SET status = "discharged",
                    discharge_datetime = ?,
                    discharge_diagnosis = ?,
                    discharge_summary = ?,
                    total_bill = ?
                WHERE id = ?
            ');
            $upd->execute([
                $dischargeTime->format('Y-m-d H:i:s'),
                $discharge_diagnosis ?: null,
                $discharge_summary ?: null,
                $total,
                $admission_id,
            ]);

            // Free up bed
            $updBed = $pdo->prepare("UPDATE beds SET status = 'available' WHERE id = ?");
            $updBed->execute([$admission['bed_id']]);

            $pdo->commit();
            $success = 'Patient discharged. Total bill: ₱' . number_format($total, 2);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Database error while discharging patient.';
        }
    }
}

// Active admissions for selection
$activeStmt = $pdo->query('
    SELECT a.id,
           CONCAT(p.last_name, ", ", p.first_name, " (", p.hospital_no, ")") AS patient_name,
           a.admission_datetime,
           r.name AS room_name,
           r.daily_rate,
           b.bed_label
    FROM admissions a
    JOIN patients p ON a.patient_id = p.id
    JOIN beds b ON a.bed_id = b.id
    JOIN rooms r ON b.room_id = r.id
    WHERE a.status = "admitted"
    ORDER BY a.admission_datetime ASC
');
$activeAdmissions = $activeStmt->fetchAll();

// Recent discharges
$recentStmt = $pdo->query('
    SELECT a.id,
           CONCAT(p.last_name, ", ", p.first_name) AS patient_name,
           a.admission_datetime,
           a.discharge_datetime,
           a.total_bill
    FROM admissions a
    JOIN patients p ON a.patient_id = p.id
    WHERE a.status = "discharged"
    ORDER BY a.discharge_datetime DESC
    LIMIT 50
');
$recentDischarges = $recentStmt->fetchAll();

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">Discharge</h2>

<div class="row">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header">Discharge Patient</div>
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
                        <label class="form-label">Admission</label>
                        <select name="admission_id" class="form-select" required>
                            <option value="">Select admitted patient</option>
                            <?php foreach ($activeAdmissions as $a): ?>
                                <option value="<?php echo $a['id']; ?>">
                                    <?php echo htmlspecialchars(
                                        $a['patient_name'] . ' - ' . $a['room_name'] . ' / ' . $a['bed_label']
                                    ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Discharge Date & Time</label>
                        <input type="datetime-local" name="discharge_datetime" class="form-control"
                               value="<?php echo htmlspecialchars(date('Y-m-d\TH:i')); ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Final Diagnosis</label>
                        <input type="text" name="discharge_diagnosis" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Discharge Summary</label>
                        <textarea name="discharge_summary" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Room Daily Rate (override)</label>
                            <input type="number" step="0.01" name="room_rate" class="form-control" value="0">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Other Charges</label>
                            <input type="number" step="0.01" name="other_charges" class="form-control" value="0">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-2">Discharge</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header">Recent Discharges</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Patient</th>
                            <th>Admitted</th>
                            <th>Discharged</th>
                            <th>Total Bill</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$recentDischarges): ?>
                            <tr><td colspan="5" class="text-center text-muted">No discharges yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentDischarges as $d): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($d['id']); ?></td>
                                    <td><?php echo htmlspecialchars($d['patient_name']); ?></td>
                                    <td><?php echo htmlspecialchars($d['admission_datetime']); ?></td>
                                    <td><?php echo htmlspecialchars($d['discharge_datetime']); ?></td>
                                    <td>₱<?php echo number_format($d['total_bill'], 2); ?></td>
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
