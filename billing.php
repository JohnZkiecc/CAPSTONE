<?php
require_once __DIR__ . '/config.php';
require_login();

$pdo = get_pdo();
$errors = [];
$success = '';

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'charge';

    if ($action === 'charge') {
        // Add a manual charge
        $admissionId = (int)($_POST['admission_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);

        if ($admissionId <= 0) {
            $errors[] = 'Select an admission before adding a charge.';
        }
        if ($description === '') {
            $errors[] = 'Description is required.';
        }
        if ($amount <= 0) {
            $errors[] = 'Amount must be greater than zero.';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare('INSERT INTO charges (admission_id, description, amount) VALUES (?,?,?)');
                $stmt->execute([$admissionId, $description, $amount]);
                $success = 'Charge added.';
            } catch (PDOException $e) {
                $errors[] = 'Database error while adding charge.';
            }
        }
    } elseif ($action === 'medicine') {
        // Add medicine-based charge
        $admissionId = (int)($_POST['admission_id'] ?? 0);
        $medicineId = (int)($_POST['medicine_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 1);

        if ($admissionId <= 0) {
            $errors[] = 'Select an admission before adding a medicine charge.';
        }
        if ($medicineId <= 0) {
            $errors[] = 'Select a medicine.';
        }
        if ($quantity <= 0) {
            $errors[] = 'Quantity must be at least 1.';
        }

        if (!$errors) {
            try {
                $mStmt = $pdo->prepare('SELECT name, category, unit_price FROM medicines WHERE id = ?');
                $mStmt->execute([$medicineId]);
                $med = $mStmt->fetch();
                if (!$med) {
                    $errors[] = 'Selected medicine not found.';
                } else {
                    $desc = $med['name'] . ' x' . $quantity;
                    $amount = $quantity * (float)$med['unit_price'];
                    if ($amount <= 0) {
                        $errors[] = 'Medicine has no unit price configured.';
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO charges (admission_id, description, amount) VALUES (?,?,?)');
                        $stmt->execute([$admissionId, $desc, $amount]);
                        $success = 'Medicine charge added.';
                    }
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error while adding medicine charge.';
            }
        }
    } elseif ($action === 'payment') {
        // Update payment information
        $admissionId = (int)($_POST['admission_id'] ?? 0);
        $method = $_POST['payment_method'] ?? '';
        $reference = trim($_POST['payment_reference'] ?? '');

        if ($admissionId <= 0) {
            $errors[] = 'Select an admission before updating payment.';
        }
        $validMethods = ['cash', 'gcash', 'paymaya'];
        if (!in_array($method, $validMethods, true)) {
            $errors[] = 'Select a valid payment method (Cash, GCash, PayMaya).';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare('
                    UPDATE admissions
                    SET payment_method = ?, payment_reference = ?, payment_status = "paid"
                    WHERE id = ?
                ');
                $stmt->execute([$method, $reference ?: null, $admissionId]);
                $success = 'Payment information updated.';
            } catch (PDOException $e) {
                $errors[] = 'Database error while updating payment.';
            }
        }
    }
}

// Admissions for selection (admitted first, then discharged)
$admissionsStmt = $pdo->query('
    SELECT a.id,
           a.status,
           a.admission_datetime,
           a.discharge_datetime,
           p.hospital_no,
           CONCAT(p.last_name, ", ", p.first_name) AS patient_name
    FROM admissions a
    JOIN patients p ON a.patient_id = p.id
    ORDER BY (a.status = "admitted") DESC, a.admission_datetime DESC
    LIMIT 100
');
$admissionsList = $admissionsStmt->fetchAll();

$selectedAdmissionId = isset($_GET['admission_id']) ? (int)$_GET['admission_id'] : 0;
if ($selectedAdmissionId <= 0 && $admissionsList) {
    $selectedAdmissionId = (int)$admissionsList[0]['id'];
}

$admission = null;
$roomCharge = 0.0;
$charges = [];
$chargesTotal = 0.0;
$grandTotal = 0.0;
$stayDays = 0;

if ($selectedAdmissionId > 0) {
    $detailsStmt = $pdo->prepare('
        SELECT a.*,
               p.hospital_no,
               CONCAT(p.last_name, ", ", p.first_name) AS patient_name,
               r.name AS room_name,
               r.daily_rate,
               b.bed_label
        FROM admissions a
        JOIN patients p ON a.patient_id = p.id
        JOIN beds b ON a.bed_id = b.id
        JOIN rooms r ON b.room_id = r.id
        WHERE a.id = ?
    ');
    $detailsStmt->execute([$selectedAdmissionId]);
    $admission = $detailsStmt->fetch();

    if ($admission) {
        $admitTime = new DateTime($admission['admission_datetime']);
        if ($admission['status'] === 'discharged' && $admission['discharge_datetime']) {
            $endTime = new DateTime($admission['discharge_datetime']);
        } else {
            $endTime = new DateTime(); // up to now
        }
        $interval = $admitTime->diff($endTime);
        $stayDays = max(1, (int)$interval->days);
        $roomRate = (float)$admission['daily_rate'];
        $roomCharge = $stayDays * $roomRate;

        $chargesStmt = $pdo->prepare('
            SELECT description, amount, created_at
            FROM charges
            WHERE admission_id = ?
            ORDER BY created_at ASC, id ASC
        ');
        $chargesStmt->execute([$selectedAdmissionId]);
        $charges = $chargesStmt->fetchAll();
        foreach ($charges as $c) {
            $chargesTotal += (float)$c['amount'];
        }

        $grandTotal = $roomCharge + $chargesTotal;

        // Persist the computed total for reference
        $updTotal = $pdo->prepare('UPDATE admissions SET total_bill = ? WHERE id = ?');
        $updTotal->execute([$grandTotal, $selectedAdmissionId]);
    }
}

// Load medicines list
$medicinesStmt = $pdo->query('
    SELECT id, name, category, unit_price
    FROM medicines
    ORDER BY category, name
');
$medicines = $medicinesStmt->fetchAll();

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">Billing</h2>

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

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Select Admission</label>
                <select name="admission_id" class="form-select">
                    <?php foreach ($admissionsList as $a): ?>
                        <option value="<?php echo $a['id']; ?>"
                            <?php echo $selectedAdmissionId === (int)$a['id'] ? 'selected' : ''; ?>>
                            <?php
                            $label = sprintf(
                                '#%d - %s (%s) [%s]',
                                $a['id'],
                                $a['patient_name'],
                                $a['hospital_no'],
                                strtoupper($a['status'])
                            );
                            echo htmlspecialchars($label);
                            ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">View</button>
            </div>
        </form>
    </div>
</div>

<?php if ($admission): ?>
    <div class="row">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header">Admission Info</div>
                <div class="card-body">
                    <p class="mb-1"><strong>Patient:</strong>
                        <?php echo htmlspecialchars($admission['patient_name']); ?></p>
                    <p class="mb-1"><strong>Hospital No.:</strong>
                        <?php echo htmlspecialchars($admission['hospital_no']); ?></p>
                    <p class="mb-1"><strong>Status:</strong>
                        <span class="badge bg-<?php echo $admission['status'] === 'admitted' ? 'success' : 'secondary'; ?>">
                            <?php echo htmlspecialchars(ucfirst($admission['status'])); ?>
                        </span>
                    </p>
                    <p class="mb-1"><strong>Room / Bed:</strong>
                        <?php echo htmlspecialchars($admission['room_name'] . ' / ' . $admission['bed_label']); ?></p>
                    <p class="mb-1"><strong>Admitted:</strong>
                        <?php echo htmlspecialchars($admission['admission_datetime']); ?></p>
                    <?php if ($admission['discharge_datetime']): ?>
                        <p class="mb-1"><strong>Discharged:</strong>
                            <?php echo htmlspecialchars($admission['discharge_datetime']); ?></p>
                    <?php endif; ?>
                    <hr>
                    <p class="mb-1"><strong>Daily Room Rate:</strong>
                        ₱<?php echo number_format($admission['daily_rate'], 2); ?></p>
                    <p class="mb-1"><strong>Length of Stay (days):</strong>
                        <?php echo $stayDays; ?></p>
                    <p class="mb-0"><strong>Room Charge:</strong>
                        ₱<?php echo number_format($roomCharge, 2); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Itemized Charges</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                            <tr>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (!$charges): ?>
                                <tr><td colspan="3" class="text-center text-muted">No charges recorded.</td></tr>
                            <?php else: ?>
                                <?php foreach ($charges as $c): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($c['description']); ?></td>
                                        <td>₱<?php echo number_format($c['amount'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($c['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                            <tfoot>
                            <tr>
                                <th>Other Charges Total</th>
                                <th colspan="2">₱<?php echo number_format($chargesTotal, 2); ?></th>
                            </tr>
                            <tr>
                                <th>Grand Total (Room + Charges)</th>
                                <th colspan="2">₱<?php echo number_format($grandTotal, 2); ?></th>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header">Add Medicine Charge</div>
                        <div class="card-body">
                            <form method="post" class="row g-2 align-items-end">
                                <input type="hidden" name="action" value="medicine">
                                <input type="hidden" name="admission_id"
                                       value="<?php echo htmlspecialchars($selectedAdmissionId); ?>">
                                <div class="col-12">
                                    <label class="form-label">Medicine</label>
                                    <select name="medicine_id" class="form-select" required>
                                        <option value="">Select medicine</option>
                                        <?php foreach ($medicines as $m): ?>
                                            <option value="<?php echo $m['id']; ?>">
                                                <?php echo htmlspecialchars($m['category'] . ' - ' . $m['name']); ?>
                                                (₱<?php echo number_format($m['unit_price'], 2); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6 col-md-6">
                                    <label class="form-label">Quantity</label>
                                    <input type="number" min="1" name="quantity" class="form-control" value="1" required>
                                </div>
                                <div class="col-6 col-md-6 d-grid">
                                    <label class="form-label d-none d-md-block">&nbsp;</label>
                                    <button type="submit" class="btn btn-primary w-100">Add</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header">Add Other Charge</div>
                        <div class="card-body">
                            <form method="post" class="row g-2 align-items-end">
                                <input type="hidden" name="action" value="charge">
                                <input type="hidden" name="admission_id"
                                       value="<?php echo htmlspecialchars($selectedAdmissionId); ?>">
                                <div class="col-12">
                                    <label class="form-label">Description</label>
                                    <input type="text" name="description" class="form-control" required>
                                </div>
                                <div class="col-6 col-md-6">
                                    <label class="form-label">Amount</label>
                                    <input type="number" step="0.01" name="amount" class="form-control" required>
                                </div>
                                <div class="col-6 col-md-6 d-grid">
                                    <label class="form-label d-none d-md-block">&nbsp;</label>
                                    <button type="submit" class="btn btn-outline-primary w-100">Add</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row mt-3">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header">Payment</div>
                <div class="card-body">
                    <p class="mb-1"><strong>Payment Status:</strong>
                        <?php echo htmlspecialchars($admission['payment_status'] ?? 'unpaid'); ?></p>
                    <p class="mb-1"><strong>Method:</strong>
                        <?php echo htmlspecialchars($admission['payment_method'] ?? '—'); ?></p>
                    <p class="mb-2"><strong>Reference:</strong>
                        <?php echo htmlspecialchars($admission['payment_reference'] ?? '—'); ?></p>
                    <p class="mb-3"><strong>Amount to Pay:</strong>
                        ₱<?php echo number_format($grandTotal, 2); ?></p>
                    <form method="post" class="row g-2 align-items-end mb-3" id="paymentForm">
                        <input type="hidden" name="action" value="payment">
                        <input type="hidden" name="admission_id"
                               value="<?php echo htmlspecialchars($selectedAdmissionId); ?>">
                        <div class="col-md-5">
                            <label class="form-label">Method</label>
                            <select name="payment_method" id="paymentMethodSelect" class="form-select" required>
                                <option value="">Select</option>
                                <option value="cash" <?php echo ($admission['payment_method'] ?? '') === 'cash' ? 'selected' : ''; ?>>Cash</option>
                                <option value="gcash" <?php echo ($admission['payment_method'] ?? '') === 'gcash' ? 'selected' : ''; ?>>GCash (QR)</option>
                                <option value="paymaya" <?php echo ($admission['payment_method'] ?? '') === 'paymaya' ? 'selected' : ''; ?>>PayMaya (QR)</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Reference / GCash or PayMaya No.</label>
                            <input type="text" name="payment_reference" class="form-control"
                                   value="<?php echo htmlspecialchars($admission['payment_reference'] ?? ''); ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-success w-100">Save</button>
                        </div>
                    </form>
                    <small class="text-muted d-block mb-2">
                        For <strong>GCash</strong> or <strong>PayMaya</strong>, scan the corresponding QR code,
                        complete the payment, then record the reference number above.
                    </small>
                    <div class="row">
                        <div class="col-6 text-center mb-2" id="gcashQrWrapper">
                            <div class="border rounded p-2 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="small fw-semibold mb-1">GCash QR</div>
                                    <img src="gcash-qr.jpg" alt="GCash QR Code" class="img-fluid">
                                </div>
                                <small class="text-muted d-block mt-1">Account: GCash billing account</small>
                            </div>
                        </div>
                        <div class="col-6 text-center mb-2" id="paymayaQrWrapper">
                            <div class="border rounded p-2 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="small fw-semibold mb-1">PayMaya QR</div>
                                    <img src="gcash-qr.jpg" alt="PayMaya QR Code" class="img-fluid">
                                </div>
                                <small class="text-muted d-block mt-1">Account: PayMaya billing account</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <p class="text-muted">No admissions found yet. Admit a patient first.</p>
<?php endif; ?>

<script>
    (function () {
        const methodSelect = document.getElementById('paymentMethodSelect');
        const gcashWrapper = document.getElementById('gcashQrWrapper');
        const paymayaWrapper = document.getElementById('paymayaQrWrapper');

        function updateQrVisibility() {
            if (!methodSelect || !gcashWrapper || !paymayaWrapper) return;
            const value = methodSelect.value;
            if (value === 'gcash') {
                gcashWrapper.classList.remove('d-none');
                paymayaWrapper.classList.add('d-none');
            } else if (value === 'paymaya') {
                paymayaWrapper.classList.remove('d-none');
                gcashWrapper.classList.add('d-none');
            } else {
                gcashWrapper.classList.add('d-none');
                paymayaWrapper.classList.add('d-none');
            }
        }

        if (methodSelect) {
            methodSelect.addEventListener('change', updateQrVisibility);
            updateQrVisibility();
        }
    })();
</script>

<?php include __DIR__ . '/footer.php'; ?>

