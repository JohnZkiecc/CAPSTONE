<?php
require_once __DIR__ . '/config.php';
require_login();

$pdo = get_pdo();

$statusFilter = $_GET['status'] ?? 'paid';
$methodFilter = $_GET['method'] ?? '';

$validStatuses = ['paid', 'unpaid', 'all'];
if (!in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = 'paid';
}

$validMethods = ['', 'cash', 'gcash', 'paymaya'];
if (!in_array($methodFilter, $validMethods, true)) {
    $methodFilter = '';
}

$where = [];
$params = [];

if ($statusFilter !== 'all') {
    $where[] = 'a.payment_status = ?';
    $params[] = $statusFilter;
}

if ($methodFilter !== '') {
    $where[] = 'a.payment_method = ?';
    $params[] = $methodFilter;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("
    SELECT a.id,
           a.admission_datetime,
           a.discharge_datetime,
           a.payment_method,
           a.payment_reference,
           a.payment_status,
           a.total_bill,
           p.hospital_no,
           CONCAT(p.last_name, ', ', p.first_name) AS patient_name
    FROM admissions a
    JOIN patients p ON a.patient_id = p.id
    $whereSql
    ORDER BY a.admission_datetime DESC
    LIMIT 200
");
$stmt->execute($params);
$payments = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">Payment Records</h2>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Payment Status</label>
                <select name="status" class="form-select">
                    <option value="paid" <?php echo $statusFilter === 'paid' ? 'selected' : ''; ?>>Paid only</option>
                    <option value="unpaid" <?php echo $statusFilter === 'unpaid' ? 'selected' : ''; ?>>Unpaid only</option>
                    <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Payment Method</label>
                <select name="method" class="form-select">
                    <option value="" <?php echo $methodFilter === '' ? 'selected' : ''; ?>>Any</option>
                    <option value="cash" <?php echo $methodFilter === 'cash' ? 'selected' : ''; ?>>Cash</option>
                    <option value="gcash" <?php echo $methodFilter === 'gcash' ? 'selected' : ''; ?>>GCash</option>
                    <option value="paymaya" <?php echo $methodFilter === 'paymaya' ? 'selected' : ''; ?>>PayMaya</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label d-none d-md-block">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Recent Payments</span>
        <small class="text-muted">Showing up to 200 records</small>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                <tr>
                    <th>Admission #</th>
                    <th>Patient</th>
                    <th>Hospital No.</th>
                    <th>Admitted</th>
                    <th>Total Bill (₱)</th>
                    <th>Method</th>
                    <th>Reference</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$payments): ?>
                    <tr><td colspan="8" class="text-center text-muted">No payment records found for the selected filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($payments as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['id']); ?></td>
                            <td><?php echo htmlspecialchars($row['patient_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['hospital_no']); ?></td>
                            <td><?php echo htmlspecialchars($row['admission_datetime']); ?></td>
                            <td><?php echo number_format((float)$row['total_bill'], 2); ?></td>
                            <td><?php echo htmlspecialchars($row['payment_method'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($row['payment_reference'] ?? '—'); ?></td>
                            <td>
                                <span class="badge bg-<?php echo ($row['payment_status'] ?? 'unpaid') === 'paid' ? 'success' : 'secondary'; ?>">
                                    <?php echo htmlspecialchars(ucfirst($row['payment_status'] ?? 'unpaid')); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>

