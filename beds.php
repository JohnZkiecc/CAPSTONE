<?php
require_once __DIR__ . '/config.php';
require_login();

$pdo = get_pdo();
$errors = [];
$success = '';

// Add room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'room') {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'ward';
    $daily_rate = (float)($_POST['daily_rate'] ?? 0);
    $capacity = (int)($_POST['capacity'] ?? 1);

    if ($name === '') {
        $errors[] = 'Room name is required.';
    }
    if ($capacity <= 0) {
        $errors[] = 'Capacity must be at least 1.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO rooms (name, type, daily_rate, capacity) VALUES (?,?,?,?)');
        $stmt->execute([$name, $type, $daily_rate, $capacity]);
        $success = 'Room added. You can now add beds.';
    }
}

// Add bed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'bed') {
    $room_id = (int)($_POST['room_id'] ?? 0);
    $bed_label = trim($_POST['bed_label'] ?? '');

    if ($room_id <= 0 || $bed_label === '') {
        $errors[] = 'Room and bed label are required.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO beds (room_id, bed_label, status) VALUES (?,?, "available")');
        $stmt->execute([$room_id, $bed_label]);
        $success = 'Bed added.';
    }
}

// Change bed status
if (isset($_GET['set_status'], $_GET['bed_id'])) {
    $bedId = (int)$_GET['bed_id'];
    $status = $_GET['set_status'];
    if (in_array($status, ['available', 'occupied', 'maintenance'], true)) {
        $stmt = $pdo->prepare('UPDATE beds SET status = ? WHERE id = ?');
        $stmt->execute([$status, $bedId]);
        header('Location: beds.php');
        exit;
    }
}

$rooms = $pdo->query('SELECT * FROM rooms ORDER BY name')->fetchAll();

$bedsStmt = $pdo->query('
    SELECT b.*, r.name AS room_name
    FROM beds b
    JOIN rooms r ON b.room_id = r.id
    ORDER BY r.name, b.bed_label
');
$beds = $bedsStmt->fetchAll();

include __DIR__ . '/header.php';
?>

<h2 class="mb-4">Rooms & Beds</h2>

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

<div class="row">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header">Add Room</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="form_type" value="room">
                    <div class="mb-2">
                        <label class="form-label">Room Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-select">
                            <option value="ward">Ward</option>
                            <option value="private">Private</option>
                            <option value="semi-private">Semi-Private</option>
                            <option value="icu">ICU</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Daily Rate (₱)</label>
                        <input type="number" step="0.01" name="daily_rate" class="form-control" value="0">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Capacity</label>
                        <input type="number" name="capacity" class="form-control" value="1" min="1">
                    </div>
                    <button class="btn btn-primary mt-2" type="submit">Save Room</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header">Add Bed</div>
            <div class="card-body">
                <form method="post" class="row g-2 align-items-end">
                    <input type="hidden" name="form_type" value="bed">
                    <div class="col-md-6">
                        <label class="form-label">Room</label>
                        <select name="room_id" class="form-select" required>
                            <option value="">Select room</option>
                            <?php foreach ($rooms as $r): ?>
                                <option value="<?php echo $r['id']; ?>">
                                    <?php echo htmlspecialchars($r['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Bed Label</label>
                        <input type="text" name="bed_label" class="form-control" required>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100" type="submit">Add</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header">All Beds</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                <tr>
                    <th>Room</th>
                    <th>Bed</th>
                    <th>Status</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$beds): ?>
                    <tr><td colspan="4" class="text-center text-muted">No beds defined.</td></tr>
                <?php else: ?>
                    <?php foreach ($beds as $b): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($b['room_name']); ?></td>
                            <td><?php echo htmlspecialchars($b['bed_label']); ?></td>
                            <td><?php echo htmlspecialchars($b['status']); ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="beds.php?bed_id=<?php echo $b['id']; ?>&set_status=available"
                                       class="btn btn-outline-success">Available</a>
                                    <a href="beds.php?bed_id=<?php echo $b['id']; ?>&set_status=maintenance"
                                       class="btn btn-outline-secondary">Maintenance</a>
                                </div>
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
