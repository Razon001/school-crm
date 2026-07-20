<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : null);
$isEdit = !empty($id);
$department = ['name' => '', 'code' => '', 'hod_teacher_id' => '', 'description' => ''];
$errors = [];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM departments WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        setFlash('error', 'Department not found.');
        header('Location: ' . BASE_URL . '/departments/index.php');
        exit;
    }
    $department = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $department['name']           = trim($_POST['name'] ?? '');
    $department['code']           = strtoupper(trim($_POST['code'] ?? ''));
    $department['hod_teacher_id'] = $_POST['hod_teacher_id'] !== '' ? (int) $_POST['hod_teacher_id'] : null;
    $department['description']    = trim($_POST['description'] ?? '');

    if ($department['name'] === '') $errors[] = 'Department name is required.';
    if ($department['code'] === '') $errors[] = 'Department code is required.';

    if (empty($errors)) {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare('UPDATE departments SET name=?, code=?, hod_teacher_id=?, description=? WHERE id=?');
                $stmt->execute([$department['name'], $department['code'], $department['hod_teacher_id'], $department['description'], $id]);
                setFlash('success', 'Department updated successfully.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO departments (name, code, hod_teacher_id, description) VALUES (?,?,?,?)');
                $stmt->execute([$department['name'], $department['code'], $department['hod_teacher_id'], $department['description']]);
                setFlash('success', 'Department created successfully.');
            }
            header('Location: ' . BASE_URL . '/departments/index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = $e->getCode() === '23000' ? 'That department code is already in use.' : 'Could not save department.';
        }
    }
}

$teachers = $pdo->query("SELECT id, full_name, teacher_code FROM teachers WHERE status = 'active' ORDER BY full_name")->fetchAll();

$pageTitle = $isEdit ? 'Edit Department' : 'Add Department';
$activeModule = 'departments';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card-panel" style="max-width:640px; padding:24px 28px;">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <form method="POST">
        <?php csrfField(); ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

        <div class="mb-3">
            <label class="form-label">Department Name</label>
            <input type="text" name="name" class="form-control" required value="<?= e($department['name']) ?>" placeholder="e.g. Science">
        </div>
        <div class="mb-3">
            <label class="form-label">Department Code</label>
            <input type="text" name="code" class="form-control" required maxlength="20" value="<?= e($department['code']) ?>" placeholder="e.g. SCI">
        </div>
        <div class="mb-3">
            <label class="form-label">Head of Department</label>
            <select name="hod_teacher_id" class="form-select">
                <option value="">Not assigned</option>
                <?php foreach ($teachers as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= (string) $department['hod_teacher_id'] === (string) $t['id'] ? 'selected' : '' ?>>
                        <?= e($t['full_name']) ?> (<?= e($t['teacher_code']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3"><?= e($department['description']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-marigold"><?= $isEdit ? 'Save Changes' : 'Create Department' ?></button>
        <a href="<?= BASE_URL ?>/departments/index.php" class="btn btn-outline-chalk">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
