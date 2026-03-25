<?php
require_once __DIR__ . '/config.php';
require_login();

$pdo = get_pdo();
$errors = [];
$success = '';

// ✅ FIX: Initialize variables (prevents undefined warnings)
$address = '';
$hospital_no = '';
$last_name = '';
$first_name = '';
$middle_name = '';
$sex = '';
$birth_date = '';
$contact_no = '';
$emergency_contact_name = '';
$emergency_contact_no = '';

// ✅ Barangay List
// ✅ BARANGAY LIST (CarCanMadCarLan: Cantilan, Carrascal, Madrid, Carmen, Lanuza)
$barangays = [
    // Cantilan (17)
    "Bugsukan","Buntalid","Cabangahan","Cabas-an","Calagdaan",
    "Consuelo","General Island","Lininti-an (Poblacion)","Lobo",
    "Magasang","Magosilom (Poblacion)","Pag-Antayan","Palasao",
    "Parang","San Pedro","Tapi","Tigabong",

    // Carrascal (14)
    "Adlay","Babuyan","Bacolod","Baybay (Poblacion)","Bon-ot",
    "Caglayag","Dahican","Doyos (Poblacion)","Embarcadero (Poblacion)",
    "Gamuton","Panikian","Pantukan","Saca (Poblacion)","Tag-Anito",

    // Madrid (14)
    "Bagsac","Bayogo","Linibonan (Poblacion)","Magsaysay","Manga",
    "Panayogon","Patong Patong","Quirino (Poblacion)","San Antonio",
    "San Juan","San Roque","San Vicente","Songkit","Union",

    // Carmen (8)
    "Poblacion","Santa Cruz","Puyat","Antao","Cancavan",
    "Esperanza","Hinapuyan","San Vicente",

    // Lanuza (13)
    "Agsam","Bocawe","Bunga","Gamuton","Habag",
    "Mampi","Nurcia","Pakwan","Sibahay",
    "Zone I (Poblacion)","Zone II (Poblacion)","Zone III (Poblacion)","Zone IV (Poblacion)"
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hospital_no = trim($_POST['hospital_no'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $sex = $_POST['sex'] ?? '';
    $birth_date = $_POST['birth_date'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $contact_no = trim($_POST['contact_no'] ?? '');
    $emergency_contact_name = trim($_POST['emergency_contact_name'] ?? '');
    $emergency_contact_no = trim($_POST['emergency_contact_no'] ?? '');

    if ($hospital_no === '') $errors[] = 'Hospital number is required.';
    if ($last_name === '' || $first_name === '') $errors[] = 'First and last name required.';
    if ($sex !== 'M' && $sex !== 'F') $errors[] = 'Sex is required.';
    if ($address === '') $errors[] = 'Barangay is required.';

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('
                INSERT INTO patients
                (hospital_no, last_name, first_name, middle_name, sex, birth_date, address, contact_no,
                 emergency_contact_name, emergency_contact_no)
                VALUES (?,?,?,?,?,?,?,?,?,?)
            ');
            $stmt->execute([
                $hospital_no,
                $last_name,
                $first_name,
                $middle_name ?: null,
                $sex,
                $birth_date ?: null,
                $address,
                $contact_no ?: null,
                $emergency_contact_name ?: null,
                $emergency_contact_no ?: null,
            ]);

            $success = 'Patient record created successfully.';

            // ✅ Reset form after success
            $address = $hospital_no = $last_name = $first_name = $middle_name = '';
            $sex = $birth_date = $contact_no = $emergency_contact_name = $emergency_contact_no = '';

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'Hospital number already exists.';
            } else {
                $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
            }
        }
    }
}

// Search
$search = trim($_GET['search'] ?? '');
$stmt = $search !== ''
    ? $pdo->prepare("SELECT * FROM patients WHERE hospital_no LIKE :q OR last_name LIKE :q OR first_name LIKE :q ORDER BY last_name LIMIT 50")
    : $pdo->query("SELECT * FROM patients ORDER BY id DESC LIMIT 50");

if ($search !== '') $stmt->execute([':q' => "%$search%"]);
$patients = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="row">
<div class="col-md-5">
<div class="card shadow-sm">
<div class="card-header">Register New Patient</div>
<div class="card-body">

<?php if ($errors): ?>
<div class="alert alert-danger">
<ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<form method="post">

<input type="text" name="hospital_no" class="form-control mb-2" placeholder="Hospital No." value="<?= htmlspecialchars($hospital_no) ?>" required>

<input type="text" name="last_name" class="form-control mb-2" placeholder="Last Name" value="<?= htmlspecialchars($last_name) ?>" required>

<input type="text" name="first_name" class="form-control mb-2" placeholder="First Name" value="<?= htmlspecialchars($first_name) ?>" required>

<input type="text" name="middle_name" class="form-control mb-2" placeholder="Middle Name" value="<?= htmlspecialchars($middle_name) ?>">

<select name="sex" class="form-select mb-2" required>
<option value="">Select Sex</option>
<option value="M" <?= $sex === 'M' ? 'selected' : '' ?>>Male</option>
<option value="F" <?= $sex === 'F' ? 'selected' : '' ?>>Female</option>
</select>

<input type="date" name="birth_date" class="form-control mb-2" value="<?= htmlspecialchars($birth_date) ?>">

<!-- ✅ BARANGAY DROPDOWN FIXED -->
<select name="address" class="form-select mb-2" required>
<option value="">Select Barangay</option>
<?php foreach ($barangays as $brgy): ?>
<option value="<?= $brgy ?>" <?= $address === $brgy ? 'selected' : '' ?>>
<?= $brgy ?>
</option>
<?php endforeach; ?>
</select>

<input type="text" name="contact_no" class="form-control mb-2" placeholder="Contact No." value="<?= htmlspecialchars($contact_no) ?>">

<input type="text" name="emergency_contact_name" class="form-control mb-2" placeholder="Emergency Contact Name" value="<?= htmlspecialchars($emergency_contact_name) ?>">

<input type="text" name="emergency_contact_no" class="form-control mb-2" placeholder="Emergency Contact No." value="<?= htmlspecialchars($emergency_contact_no) ?>">

<button class="btn btn-primary w-100">Save Patient</button>
</form>

</div>
</div>
</div>

<div class="col-md-7">
<div class="card shadow-sm">
<div class="card-header">Patients</div>
<div class="card-body p-0">

<table class="table table-striped">
<tr><th>No</th><th>Name</th><th>Address</th><th></th></tr>

<?php foreach ($patients as $p): ?>
<tr>
<td><?= htmlspecialchars($p['hospital_no']) ?></td>
<td><?= htmlspecialchars($p['last_name'].', '.$p['first_name']) ?></td>
<td><?= htmlspecialchars($p['address']) ?></td>
<td><a href="admissions.php?patient_id=<?= $p['id'] ?>" class="btn btn-sm btn-primary">Admit</a></td>
</tr>
<?php endforeach; ?>

</table>

</div>
</div>
</div>
</div>

<?php include __DIR__ . '/footer.php'; ?>