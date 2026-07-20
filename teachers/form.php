<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : null);
$isEdit = !empty($id);
$teacher = [
    'teacher_code' => '', 'full_name' => '', 'gender' => 'Male', 'dob' => '', 'department_id' => '',
    'specialization' => '', 'phone' => '', 'email' => '', 'address' => '', 'hire_date' => date('Y-m-d'), 'status' => 'active',
];
$errors = [];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM teachers WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        setFlash('error', 'Teacher not found.');
        header('Location: ' . BASE_URL . '/teachers/index.php');
        exit;
    }
    $teacher = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $teacher['full_name']     = trim($_POST['full_name'] ?? '');
    $teacher['gender']        = $_POST['gender'] ?? 'Other';
    $teacher['dob']           = $_POST['dob'] ?: null;
    $teacher['department_id'] = $_POST['department_id'] !== '' ? (int) $_POST['department_id'] : null;
    $teacher['specialization']= trim($_POST['specialization'] ?? '');
    $teacher['phone']         = trim($_POST['phone'] ?? '');
    $teacher['email']        = trim($_POST['email'] ?? '');
    $teacher['address']      = trim($_POST['address'] ?? '');
    $teacher['hire_date']    = $_POST['hire_date'] ?? date('Y-m-d');
    $teacher['status']       = $_POST['status'] ?? 'active';

    if ($teacher['full_name'] === '') $errors[] = 'Full name is required.';
    if ($teacher['hire_date'] === '') $errors[] = 'Hire date is required.';

    if (empty($errors)) {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare(
                    'UPDATE teachers SET full_name=?, gender=?, dob=?, department_id=?, specialization=?, phone=?, email=?, address=?, hire_date=?, status=? WHERE id=?'
                );
                $stmt->execute([
                    $teacher['full_name'], $teacher['gender'], $teacher['dob'], $teacher['department_id'],
                    $teacher['specialization'], $teacher['phone'], $teacher['email'], $teacher['address'],
                    $teacher['hire_date'], $teacher['status'], $id,
                ]);
                setFlash('success', 'Teacher updated successfully.');
            } else {
                $teacher['teacher_code'] = generateTeacherCode($pdo);
                $stmt = $pdo->prepare(
                    'INSERT INTO teachers (teacher_code, full_name, gender, dob, department_id, specialization, phone, email, address, hire_date, status)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?)'
                );
                $stmt->execute([
                    $teacher['teacher_code'], $teacher['full_name'], $teacher['gender'], $teacher['dob'], $teacher['department_id'],
                    $teacher['specialization'], $teacher['phone'], $teacher['email'], $teacher['address'],
                    $teacher['hire_date'], $teacher['status'],
                ]);
                setFlash('success', "Teacher created successfully with code {$teacher['teacher_code']}.");
            }
            header('Location: ' . BASE_URL . '/teachers/index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Could not save teacher record.';
        }
    }
}

$departments = $pdo->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();

$pageTitle = $isEdit ? 'Edit Teacher' : 'Add Teacher';
$activeModule = 'teachers';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card-panel" style="max-width:720px; padding:24px 28px;">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <?php if ($isEdit): ?>
        <p class="text-soft">Teacher code <span class="code-chip mono"><?= e($teacher['teacher_code']) ?></span></p>
    <?php endif; ?>

    <form method="POST">
        <?php csrfField(); ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" required value="<?= e($teacher['full_name']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Gender</label>
                <select name="gender" class="form-select">
                    <?php foreach (['Male','Female','Other'] as $g): ?>
                        <option value="<?= $g ?>" <?= $teacher['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Date of Birth</label>
                <input type="date" name="dob" class="form-control" value="<?= e($teacher['dob']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Department</label>
                <select name="department_id" class="form-select">
                    <option value="">Not assigned</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= (string) $teacher['department_id'] === (string) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Specialization / Subject</label>
                <input type="text" name="specialization" class="form-control" value="<?= e($teacher['specialization']) ?>" placeholder="e.g. Mathematics">
            </div>
            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" value="<?= e($teacher['phone']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($teacher['email']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Address</label>
                <input type="text" name="address" class="form-control" value="<?= e($teacher['address']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Hire Date</label>
                <input type="date" name="hire_date" class="form-control" required value="<?= e($teacher['hire_date']) ?>">
            </div>
            <?php if ($isEdit): ?>
            <div class="col-md-6">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="active" <?= $teacher['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $teacher['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <?php endif; ?>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-marigold"><?= $isEdit ? 'Save Changes' : 'Create Teacher' ?></button>
            <a href="<?= BASE_URL ?>/teachers/index.php" class="btn btn-outline-chalk">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
