<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : null);
$isEdit = !empty($id);
$class = [
    'class_name' => '', 'section' => '', 'academic_year' => '2025-2026',
    'class_teacher_id' => '', 'room_number' => '', 'capacity' => 40,
];
$errors = [];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM classes WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        setFlash('error', 'Class not found.');
        header('Location: ' . BASE_URL . '/classes/index.php');
        exit;
    }
    $class = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $class['class_name']       = trim($_POST['class_name'] ?? '');
    $class['section']          = trim($_POST['section'] ?? '');
    $class['academic_year']    = trim($_POST['academic_year'] ?? '');
    $class['class_teacher_id'] = $_POST['class_teacher_id'] !== '' ? (int) $_POST['class_teacher_id'] : null;
    $class['room_number']      = trim($_POST['room_number'] ?? '');
    $class['capacity']         = (int) ($_POST['capacity'] ?? 40);

    if ($class['class_name'] === '') $errors[] = 'Class name is required.';
    if ($class['section'] === '') $errors[] = 'Section is required.';
    if ($class['academic_year'] === '') $errors[] = 'Academic year is required.';
    if ($class['capacity'] < 1) $errors[] = 'Capacity must be at least 1.';

    if (empty($errors)) {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare(
                    'UPDATE classes SET class_name=?, section=?, academic_year=?, class_teacher_id=?, room_number=?, capacity=? WHERE id=?'
                );
                $stmt->execute([
                    $class['class_name'], $class['section'], $class['academic_year'],
                    $class['class_teacher_id'], $class['room_number'], $class['capacity'], $id,
                ]);
                setFlash('success', 'Class updated successfully.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO classes (class_name, section, academic_year, class_teacher_id, room_number, capacity) VALUES (?,?,?,?,?,?)'
                );
                $stmt->execute([
                    $class['class_name'], $class['section'], $class['academic_year'],
                    $class['class_teacher_id'], $class['room_number'], $class['capacity'],
                ]);
                setFlash('success', 'Class created successfully.');
            }
            header('Location: ' . BASE_URL . '/classes/index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = $e->getCode() === '23000' ? 'A class with this name, section and year already exists.' : 'Could not save class.';
        }
    }
}

$teachers = $pdo->query("SELECT id, full_name FROM teachers WHERE status = 'active' ORDER BY full_name")->fetchAll();

$pageTitle = $isEdit ? 'Edit Class' : 'Add Class';
$activeModule = 'classes';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card-panel" style="max-width:640px; padding:24px 28px;">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <form method="POST">
        <?php csrfField(); ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

        <div class="row g-3">
            <div class="col-md-7">
                <label class="form-label">Class Name</label>
                <input type="text" name="class_name" class="form-control" required value="<?= e($class['class_name']) ?>" placeholder="e.g. Grade 10">
            </div>
            <div class="col-md-5">
                <label class="form-label">Section</label>
                <input type="text" name="section" class="form-control" required value="<?= e($class['section']) ?>" placeholder="e.g. A">
            </div>
            <div class="col-md-6">
                <label class="form-label">Academic Year</label>
                <input type="text" name="academic_year" class="form-control" required value="<?= e($class['academic_year']) ?>" placeholder="e.g. 2025-2026">
            </div>
            <div class="col-md-6">
                <label class="form-label">Class Teacher</label>
                <select name="class_teacher_id" class="form-select">
                    <option value="">Not assigned</option>
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= (string) $class['class_teacher_id'] === (string) $t['id'] ? 'selected' : '' ?>><?= e($t['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Room Number</label>
                <input type="text" name="room_number" class="form-control" value="<?= e($class['room_number']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Capacity</label>
                <input type="number" name="capacity" class="form-control" min="1" required value="<?= e((string) $class['capacity']) ?>">
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-marigold"><?= $isEdit ? 'Save Changes' : 'Create Class' ?></button>
            <a href="<?= BASE_URL ?>/classes/index.php" class="btn btn-outline-chalk">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
