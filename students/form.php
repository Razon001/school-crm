<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'registrar']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : null);
$isEdit = !empty($id);
$student = [
    'student_code' => '', 'full_name' => '', 'gender' => 'Male', 'dob' => '', 'guardian_name' => '',
    'guardian_phone' => '', 'address' => '', 'admission_date' => date('Y-m-d'), 'status' => 'active', 'class_id' => null,
];
$errors = [];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        setFlash('error', 'Student not found.');
        header('Location: ' . BASE_URL . '/students/index.php');
        exit;
    }
    $student = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $student['full_name']      = trim($_POST['full_name'] ?? '');
    $student['gender']         = $_POST['gender'] ?? 'Other';
    $student['dob']            = $_POST['dob'] ?: null;
    $student['guardian_name']  = trim($_POST['guardian_name'] ?? '');
    $student['guardian_phone'] = trim($_POST['guardian_phone'] ?? '');
    $student['address']        = trim($_POST['address'] ?? '');
    $student['admission_date'] = $_POST['admission_date'] ?? date('Y-m-d');
    $student['status']         = $_POST['status'] ?? 'active';

    if ($student['full_name'] === '') $errors[] = 'Full name is required.';
    if ($student['guardian_name'] === '') $errors[] = 'Guardian name is required.';
    if ($student['admission_date'] === '') $errors[] = 'Admission date is required.';

    if (empty($errors)) {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare(
                    'UPDATE students SET full_name=?, gender=?, dob=?, guardian_name=?, guardian_phone=?, address=?, admission_date=?, status=? WHERE id=?'
                );
                $stmt->execute([
                    $student['full_name'], $student['gender'], $student['dob'], $student['guardian_name'],
                    $student['guardian_phone'], $student['address'], $student['admission_date'], $student['status'], $id,
                ]);
                setFlash('success', 'Student updated successfully.');
            } else {
                $student['student_code'] = generateStudentCode($pdo);
                $stmt = $pdo->prepare(
                    'INSERT INTO students (student_code, full_name, gender, dob, guardian_name, guardian_phone, address, admission_date, status)
                     VALUES (?,?,?,?,?,?,?,?,"active")'
                );
                $stmt->execute([
                    $student['student_code'], $student['full_name'], $student['gender'], $student['dob'],
                    $student['guardian_name'], $student['guardian_phone'], $student['address'], $student['admission_date'],
                ]);
                $newId = $pdo->lastInsertId();
                setFlash('success', "Student registered with code {$student['student_code']}. Use Enrollments to assign a class.");
                header('Location: ' . BASE_URL . '/students/view.php?id=' . $newId);
                exit;
            }
            header('Location: ' . BASE_URL . '/students/index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Could not save student record.';
        }
    }
}

$pageTitle = $isEdit ? 'Edit Student' : 'Add Student';
$activeModule = 'students';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card-panel" style="max-width:720px; padding:24px 28px;">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <?php if ($isEdit): ?>
        <p class="text-soft">Student code <span class="code-chip mono"><?= e($student['student_code']) ?></span> ·
            <a href="<?= BASE_URL ?>/enrollments/index.php">Manage class enrollment</a></p>
    <?php else: ?>
        <div class="alert alert-info">A student code will be generated automatically. After saving, use <strong>Enrollments</strong> to assign this student to a class.</div>
    <?php endif; ?>

    <form method="POST">
        <?php csrfField(); ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" required value="<?= e($student['full_name']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Gender</label>
                <select name="gender" class="form-select">
                    <?php foreach (['Male','Female','Other'] as $g): ?>
                        <option value="<?= $g ?>" <?= $student['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Date of Birth</label>
                <input type="date" name="dob" class="form-control" value="<?= e($student['dob']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Guardian Name</label>
                <input type="text" name="guardian_name" class="form-control" required value="<?= e($student['guardian_name']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Guardian Phone</label>
                <input type="text" name="guardian_phone" class="form-control" value="<?= e($student['guardian_phone']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Address</label>
                <input type="text" name="address" class="form-control" value="<?= e($student['address']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Admission Date</label>
                <input type="date" name="admission_date" class="form-control" required value="<?= e($student['admission_date']) ?>">
            </div>
            <?php if ($isEdit): ?>
            <div class="col-md-6">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <?php foreach (['active','withdrawn','graduated'] as $s): ?>
                        <option value="<?= $s ?>" <?= $student['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-marigold"><?= $isEdit ? 'Save Changes' : 'Register Student' ?></button>
            <a href="<?= BASE_URL ?>/students/index.php" class="btn btn-outline-chalk">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
