<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'registrar']);

$errors = [];
$formData = [
    'student_id' => $_GET['student_id'] ?? '',
    'class_id' => '',
    'enrollment_date' => date('Y-m-d'),
    'remarks' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $formData['student_id']      = (int) ($_POST['student_id'] ?? 0);
    $formData['class_id']        = (int) ($_POST['class_id'] ?? 0);
    $formData['enrollment_date'] = $_POST['enrollment_date'] ?? date('Y-m-d');
    $formData['remarks']         = trim($_POST['remarks'] ?? '');

    if (!$formData['student_id']) $errors[] = 'Please select a student.';
    if (!$formData['class_id']) $errors[] = 'Please select a class.';

    if (empty($errors)) {
        // Block if student already has an active enrollment
        $stmt = $pdo->prepare("SELECT e.*, c.class_name, c.section FROM enrollments e JOIN classes c ON c.id = e.class_id WHERE e.student_id = ? AND e.status = 'active'");
        $stmt->execute([$formData['student_id']]);
        $activeExisting = $stmt->fetch();
        if ($activeExisting) {
            $errors[] = "This student already has an active enrollment in {$activeExisting['class_name']} - {$activeExisting['section']}. Withdraw that enrollment first.";
        }

        // Block if class is at capacity
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT capacity, (SELECT COUNT(*) FROM students WHERE class_id = classes.id AND status = 'active') AS occupied FROM classes WHERE id = ?");
            $stmt->execute([$formData['class_id']]);
            $classInfo = $stmt->fetch();
            if (!$classInfo) {
                $errors[] = 'Selected class not found.';
            } elseif ($classInfo['occupied'] >= $classInfo['capacity']) {
                $errors[] = 'This class is already at full capacity (' . $classInfo['occupied'] . '/' . $classInfo['capacity'] . ').';
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO enrollments (student_id, class_id, enrollment_date, status, remarks) VALUES (?,?,?,"active",?)');
            $stmt->execute([$formData['student_id'], $formData['class_id'], $formData['enrollment_date'], $formData['remarks']]);
            $stmt = $pdo->prepare("UPDATE students SET class_id = ?, status = 'active' WHERE id = ?");
            $stmt->execute([$formData['class_id'], $formData['student_id']]);
            $pdo->commit();
            setFlash('success', 'Student enrolled successfully.');
            header('Location: ' . BASE_URL . '/enrollments/index.php');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Could not save enrollment.';
        }
    }
}

$students = $pdo->query("SELECT id, full_name, student_code, status FROM students ORDER BY full_name")->fetchAll();
$classes = $pdo->query(
    "SELECT c.id, c.class_name, c.section, c.capacity,
     (SELECT COUNT(*) FROM students WHERE class_id = c.id AND status = 'active') AS occupied
     FROM classes c ORDER BY c.class_name, c.section"
)->fetchAll();

$pageTitle = 'New Enrollment';
$activeModule = 'enrollments';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card-panel" style="max-width:640px; padding:24px 28px;">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <form method="POST">
        <?php csrfField(); ?>
        <div class="mb-3">
            <label class="form-label">Student</label>
            <select name="student_id" class="form-select" required>
                <option value="">Select student</option>
                <?php foreach ($students as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= (string) $formData['student_id'] === (string) $s['id'] ? 'selected' : '' ?>>
                        <?= e($s['full_name']) ?> (<?= e($s['student_code']) ?>) — <?= e(ucfirst($s['status'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Class</label>
            <select name="class_id" class="form-select" required>
                <option value="">Select class</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (string) $formData['class_id'] === (string) $c['id'] ? 'selected' : '' ?> <?= $c['occupied'] >= $c['capacity'] ? 'disabled' : '' ?>>
                        <?= e($c['class_name'] . ' - ' . $c['section']) ?> (<?= (int)$c['occupied'] ?>/<?= (int)$c['capacity'] ?><?= $c['occupied'] >= $c['capacity'] ? ' — FULL' : '' ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Enrollment Date</label>
            <input type="date" name="enrollment_date" class="form-control" required value="<?= e($formData['enrollment_date']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Remarks</label>
            <textarea name="remarks" class="form-control" rows="2"><?= e($formData['remarks']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-marigold">Enroll Student</button>
        <a href="<?= BASE_URL ?>/enrollments/index.php" class="btn btn-outline-chalk">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
