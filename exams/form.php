<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'teacher']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : null);
$isEdit = !empty($id);
$result = [
    'student_id' => '', 'class_id' => '', 'subject' => '', 'exam_type' => 'Midterm',
    'marks_obtained' => '', 'max_marks' => 100, 'exam_date' => date('Y-m-d'), 'remarks' => '',
];
$errors = [];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM exam_results WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        setFlash('error', 'Exam result not found.');
        header('Location: ' . BASE_URL . '/exams/index.php');
        exit;
    }
    $result = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $result['student_id']     = (int) ($_POST['student_id'] ?? 0);
    $result['class_id']       = (int) ($_POST['class_id'] ?? 0);
    $result['subject']        = trim($_POST['subject'] ?? '');
    $result['exam_type']      = trim($_POST['exam_type'] ?? '');
    $result['marks_obtained'] = (float) ($_POST['marks_obtained'] ?? 0);
    $result['max_marks']      = (float) ($_POST['max_marks'] ?? 100);
    $result['exam_date']      = $_POST['exam_date'] ?? date('Y-m-d');
    $result['remarks']        = trim($_POST['remarks'] ?? '');

    if (!$result['student_id']) $errors[] = 'Please select a student.';
    if (!$result['class_id']) $errors[] = 'Please select a class.';
    if ($result['subject'] === '') $errors[] = 'Subject is required.';
    if ($result['max_marks'] <= 0) $errors[] = 'Max marks must be greater than zero.';
    if ($result['marks_obtained'] < 0 || $result['marks_obtained'] > $result['max_marks']) {
        $errors[] = 'Marks obtained must be between 0 and max marks.';
    }

    if (empty($errors)) {
        $percentage = ($result['marks_obtained'] / $result['max_marks']) * 100;
        $grade = calculateGrade($percentage);
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare(
                    'UPDATE exam_results SET student_id=?, class_id=?, subject=?, exam_type=?, marks_obtained=?, max_marks=?, grade=?, exam_date=?, remarks=? WHERE id=?'
                );
                $stmt->execute([
                    $result['student_id'], $result['class_id'], $result['subject'], $result['exam_type'],
                    $result['marks_obtained'], $result['max_marks'], $grade, $result['exam_date'], $result['remarks'], $id,
                ]);
                setFlash('success', 'Exam result updated successfully.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO exam_results (student_id, class_id, subject, exam_type, marks_obtained, max_marks, grade, exam_date, remarks)
                     VALUES (?,?,?,?,?,?,?,?,?)'
                );
                $stmt->execute([
                    $result['student_id'], $result['class_id'], $result['subject'], $result['exam_type'],
                    $result['marks_obtained'], $result['max_marks'], $grade, $result['exam_date'], $result['remarks'],
                ]);
                setFlash('success', "Exam result recorded — grade {$grade}.");
            }
            header('Location: ' . BASE_URL . '/exams/index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Could not save exam result.';
        }
    }
}

$students = $pdo->query("SELECT id, full_name, student_code FROM students WHERE status = 'active' ORDER BY full_name")->fetchAll();
$classes = $pdo->query('SELECT id, class_name, section FROM classes ORDER BY class_name, section')->fetchAll();

$pageTitle = $isEdit ? 'Edit Exam Result' : 'Add Exam Result';
$activeModule = 'exams';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card-panel" style="max-width:640px; padding:24px 28px;">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <form method="POST">
        <?php csrfField(); ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select student</option>
                    <?php foreach ($students as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= (string) $result['student_id'] === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['full_name']) ?> (<?= e($s['student_code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Class</label>
                <select name="class_id" class="form-select" required>
                    <option value="">Select class</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (string) $result['class_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['class_name'] . ' - ' . $c['section']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Subject</label>
                <input type="text" name="subject" class="form-control" required value="<?= e($result['subject']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Exam Type</label>
                <select name="exam_type" class="form-select">
                    <?php foreach (['Quiz','Midterm','Final','Class Test'] as $t): ?>
                        <option value="<?= $t ?>" <?= $result['exam_type'] === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Marks Obtained</label>
                <input type="number" step="0.5" min="0" name="marks_obtained" class="form-control" required value="<?= e((string) $result['marks_obtained']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Max Marks</label>
                <input type="number" step="0.5" min="1" name="max_marks" class="form-control" required value="<?= e((string) $result['max_marks']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Exam Date</label>
                <input type="date" name="exam_date" class="form-control" required value="<?= e($result['exam_date']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Remarks</label>
                <input type="text" name="remarks" class="form-control" value="<?= e($result['remarks']) ?>">
            </div>
        </div>
        <div class="text-faint mt-2" style="font-size:0.8rem;">Grade is calculated automatically from marks using the national grading scale (A+ 80%+, A 70%+, A- 60%+, B 50%+, C 40%+, D 33%+, F below).</div>

        <div class="mt-4">
            <button type="submit" class="btn btn-marigold"><?= $isEdit ? 'Save Changes' : 'Save Result' ?></button>
            <a href="<?= BASE_URL ?>/exams/index.php" class="btn btn-outline-chalk">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
