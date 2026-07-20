<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();
$canManage = in_array($user['role'], ['admin', 'registrar'], true);

$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$classFilter = $_GET['class_id'] ?? '';

$sql = "SELECT s.*, c.class_name, c.section,
        (SELECT COUNT(*) FROM enrollments WHERE student_id = s.id) AS enrollment_count,
        (SELECT COUNT(*) FROM fees WHERE student_id = s.id) AS fee_count,
        (SELECT COUNT(*) FROM exam_results WHERE student_id = s.id) AS exam_count,
        (SELECT COUNT(*) FROM book_issues WHERE student_id = s.id) AS issue_count
        FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE 1=1";
$params = [];
if ($search !== '') {
    $sql .= " AND (s.full_name LIKE ? OR s.student_code LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}
if ($statusFilter !== '') {
    $sql .= " AND s.status = ?";
    $params[] = $statusFilter;
}
if ($classFilter !== '') {
    $sql .= " AND s.class_id = ?";
    $params[] = $classFilter;
}
$sql .= " ORDER BY s.full_name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$classes = $pdo->query("SELECT id, class_name, section FROM classes ORDER BY class_name, section")->fetchAll();

$pageTitle = 'Students';
$activeModule = 'students';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="section-toolbar">
    <form class="d-flex flex-wrap" style="gap:8px;">
        <input type="text" name="q" class="form-control" placeholder="Search by name or code" value="<?= e($search) ?>" style="width:220px;">
        <select name="class_id" class="form-select" style="width:170px;">
            <option value="">All Classes</option>
            <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= (string) $classFilter === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['class_name'] . ' - ' . $c['section']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="form-select" style="width:150px;">
            <option value="">All Statuses</option>
            <?php foreach (['active','withdrawn','graduated'] as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-chalk" type="submit"><i class="bi bi-search"></i></button>
    </form>
    <?php if ($canManage): ?>
        <a href="<?= BASE_URL ?>/students/form.php" class="btn btn-marigold"><i class="bi bi-plus-lg"></i> Add Student</a>
    <?php endif; ?>
</div>

<div class="table-panel">
    <?php if (empty($students)): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-mortarboard"></i></div>No students found.</div>
    <?php else: ?>
    <table class="data-table">
        <thead>
        <tr><th>Code</th><th>Name</th><th>Class</th><th>Guardian</th><th>Guardian Phone</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($students as $s): ?>
            <tr>
                <td><span class="code-chip mono"><?= e($s['student_code']) ?></span></td>
                <td><strong><?= e($s['full_name']) ?></strong></td>
                <td><?= $s['class_name'] ? e($s['class_name'] . ' - ' . $s['section']) : '<span class="text-faint">Not enrolled</span>' ?></td>
                <td><?= e($s['guardian_name']) ?></td>
                <td class="mono text-soft"><?= e($s['guardian_phone']) ?></td>
                <td><span class="badge <?= statusBadgeClass($s['status']) ?>"><?= e($s['status']) ?></span></td>
                <td>
                    <a href="<?= BASE_URL ?>/students/view.php?id=<?= $s['id'] ?>" class="btn btn-outline-chalk btn-sm"><i class="bi bi-eye"></i></a>
                    <?php if ($canManage): ?>
                        <a href="<?= BASE_URL ?>/students/form.php?id=<?= $s['id'] ?>" class="btn btn-outline-chalk btn-sm"><i class="bi bi-pencil"></i></a>
                        <form action="<?= BASE_URL ?>/students/delete.php" method="POST" style="display:inline"
                              onsubmit="return confirmDelete(event, '<?= e($s['full_name']) ?>', '<?= (int)$s['enrollment_count'] ?> enrollment(s), <?= (int)$s['fee_count'] ?> fee record(s), <?= (int)$s['exam_count'] ?> exam result(s) and <?= (int)$s['issue_count'] ?> library issue(s) will also be deleted.')">
                            <?php csrfField(); ?>
                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                            <button type="submit" class="btn btn-ghost-red btn-sm"><i class="bi bi-trash"></i></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
