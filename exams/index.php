<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();
$canManage = in_array($user['role'], ['admin', 'teacher'], true);

$classFilter = $_GET['class_id'] ?? '';
$typeFilter = $_GET['exam_type'] ?? '';

$sql = "SELECT ex.*, s.full_name AS student_name, s.student_code, c.class_name, c.section
        FROM exam_results ex JOIN students s ON s.id = ex.student_id JOIN classes c ON c.id = ex.class_id WHERE 1=1";
$params = [];
if ($classFilter !== '') { $sql .= " AND ex.class_id = ?"; $params[] = $classFilter; }
if ($typeFilter !== '') { $sql .= " AND ex.exam_type = ?"; $params[] = $typeFilter; }
$sql .= " ORDER BY ex.exam_date DESC, s.full_name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

$classes = $pdo->query("SELECT id, class_name, section FROM classes ORDER BY class_name, section")->fetchAll();
$examTypes = $pdo->query("SELECT DISTINCT exam_type FROM exam_results ORDER BY exam_type")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Exam Results';
$activeModule = 'exams';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="section-toolbar">
    <form class="d-flex flex-wrap" style="gap:8px;">
        <select name="class_id" class="form-select" style="width:190px;">
            <option value="">All Classes</option>
            <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= (string) $classFilter === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['class_name'] . ' - ' . $c['section']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="exam_type" class="form-select" style="width:160px;">
            <option value="">All Exam Types</option>
            <?php foreach ($examTypes as $t): ?>
                <option value="<?= e($t) ?>" <?= $typeFilter === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-chalk" type="submit"><i class="bi bi-filter"></i></button>
    </form>
    <?php if ($canManage): ?>
        <a href="<?= BASE_URL ?>/exams/form.php" class="btn btn-marigold"><i class="bi bi-plus-lg"></i> Add Result</a>
    <?php endif; ?>
</div>

<div class="table-panel">
    <?php if (empty($results)): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-bar-chart-line"></i></div>No exam results recorded yet.</div>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>Student</th><th>Class</th><th>Subject</th><th>Type</th><th>Marks</th><th>Grade</th><th>Date</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($results as $r): ?>
            <tr>
                <td><a href="<?= BASE_URL ?>/students/view.php?id=<?= $r['student_id'] ?>"><?= e($r['student_name']) ?></a></td>
                <td><?= e($r['class_name'] . ' - ' . $r['section']) ?></td>
                <td><?= e($r['subject']) ?></td>
                <td class="text-soft"><?= e($r['exam_type']) ?></td>
                <td class="mono"><?= e($r['marks_obtained']) ?>/<?= e($r['max_marks']) ?></td>
                <td><span class="badge <?= gradeBadgeClass($r['grade']) ?>"><?= e($r['grade']) ?></span></td>
                <td class="text-soft"><?= e(formatDate($r['exam_date'])) ?></td>
                <?php if ($canManage): ?>
                <td>
                    <a href="<?= BASE_URL ?>/exams/form.php?id=<?= $r['id'] ?>" class="btn btn-outline-chalk btn-sm"><i class="bi bi-pencil"></i></a>
                    <form action="<?= BASE_URL ?>/exams/delete.php" method="POST" style="display:inline"
                          onsubmit="return confirmDelete(event, 'this exam result', '')">
                        <?php csrfField(); ?>
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <button type="submit" class="btn btn-ghost-red btn-sm"><i class="bi bi-trash"></i></button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
