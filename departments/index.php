<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();
$canManage = $user['role'] === 'admin';

$departments = $pdo->query(
    "SELECT d.*, t.full_name AS hod_name,
            (SELECT COUNT(*) FROM teachers WHERE department_id = d.id) AS teacher_count
     FROM departments d
     LEFT JOIN teachers t ON t.id = d.hod_teacher_id
     ORDER BY d.name"
)->fetchAll();

$pageTitle = 'Departments';
$activeModule = 'departments';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="section-toolbar">
    <div class="text-soft">Academic departments and heads of department</div>
    <?php if ($canManage): ?>
        <a href="<?= BASE_URL ?>/departments/form.php" class="btn btn-marigold"><i class="bi bi-plus-lg"></i> Add Department</a>
    <?php endif; ?>
</div>

<div class="table-panel">
    <?php if (empty($departments)): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-diagram-3"></i></div>No departments yet.</div>
    <?php else: ?>
    <table class="data-table">
        <thead>
        <tr><th>Name</th><th>Code</th><th>Head of Department</th><th>Teachers</th><th>Description</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr>
        </thead>
        <tbody>
        <?php foreach ($departments as $d): ?>
            <tr>
                <td><strong><?= e($d['name']) ?></strong></td>
                <td><span class="code-chip mono"><?= e($d['code']) ?></span></td>
                <td><?= $d['hod_name'] ? e($d['hod_name']) : '<span class="text-faint">Not assigned</span>' ?></td>
                <td><?= (int) $d['teacher_count'] ?></td>
                <td class="text-soft"><?= e($d['description']) ?></td>
                <?php if ($canManage): ?>
                <td>
                    <a href="<?= BASE_URL ?>/departments/form.php?id=<?= $d['id'] ?>" class="btn btn-outline-chalk btn-sm"><i class="bi bi-pencil"></i></a>
                    <form action="<?= BASE_URL ?>/departments/delete.php" method="POST" style="display:inline"
                          onsubmit="return confirmDelete(event, '<?= e($d['name']) ?>', '<?= (int) $d['teacher_count'] ?> teacher(s) will be unassigned from this department.')">
                        <?php csrfField(); ?>
                        <input type="hidden" name="id" value="<?= $d['id'] ?>">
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
