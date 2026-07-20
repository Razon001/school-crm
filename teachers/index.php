<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();
$canManage = $user['role'] === 'admin';

$search = trim($_GET['q'] ?? '');
$sql = "SELECT t.*, d.name AS department_name,
        (SELECT COUNT(*) FROM timetable WHERE teacher_id = t.id) AS timetable_count
        FROM teachers t LEFT JOIN departments d ON d.id = t.department_id";
$params = [];
if ($search !== '') {
    $sql .= " WHERE t.full_name LIKE ? OR t.teacher_code LIKE ?";
    $params = ["%$search%", "%$search%"];
}
$sql .= " ORDER BY t.full_name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$teachers = $stmt->fetchAll();

$pageTitle = 'Teachers';
$activeModule = 'teachers';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="section-toolbar">
    <form class="d-flex" style="gap:8px;">
        <input type="text" name="q" class="form-control" placeholder="Search by name or code" value="<?= e($search) ?>" style="width:260px;">
        <button class="btn btn-outline-chalk" type="submit"><i class="bi bi-search"></i></button>
    </form>
    <?php if ($canManage): ?>
        <a href="<?= BASE_URL ?>/teachers/form.php" class="btn btn-marigold"><i class="bi bi-plus-lg"></i> Add Teacher</a>
    <?php endif; ?>
</div>

<div class="table-panel">
    <?php if (empty($teachers)): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-person-workspace"></i></div>No teachers found.</div>
    <?php else: ?>
    <table class="data-table">
        <thead>
        <tr><th>Code</th><th>Name</th><th>Department</th><th>Specialization</th><th>Phone</th><th>Status</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr>
        </thead>
        <tbody>
        <?php foreach ($teachers as $t): ?>
            <tr>
                <td><span class="code-chip mono"><?= e($t['teacher_code']) ?></span></td>
                <td><strong><?= e($t['full_name']) ?></strong></td>
                <td><?= $t['department_name'] ? e($t['department_name']) : '<span class="text-faint">—</span>' ?></td>
                <td class="text-soft"><?= e($t['specialization']) ?></td>
                <td class="mono text-soft"><?= e($t['phone']) ?></td>
                <td><span class="badge <?= statusBadgeClass($t['status']) ?>"><?= e($t['status']) ?></span></td>
                <?php if ($canManage): ?>
                <td>
                    <a href="<?= BASE_URL ?>/teachers/form.php?id=<?= $t['id'] ?>" class="btn btn-outline-chalk btn-sm"><i class="bi bi-pencil"></i></a>
                    <form action="<?= BASE_URL ?>/teachers/delete.php" method="POST" style="display:inline"
                          onsubmit="return confirmDelete(event, '<?= e($t['full_name']) ?>', '<?= (int) $t['timetable_count'] ?> timetable entr(ies) will also be deleted, and any class/department assignments will be cleared.')">
                        <?php csrfField(); ?>
                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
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
