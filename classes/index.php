<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();
$canManage = $user['role'] === 'admin';

$classes = $pdo->query(
    "SELECT c.*, t.full_name AS teacher_name,
        (SELECT COUNT(*) FROM students WHERE class_id = c.id AND status = 'active') AS enrolled_count,
        (SELECT COUNT(*) FROM enrollments WHERE class_id = c.id) AS enrollment_count,
        (SELECT COUNT(*) FROM timetable WHERE class_id = c.id) AS timetable_count
     FROM classes c LEFT JOIN teachers t ON t.id = c.class_teacher_id
     ORDER BY c.class_name, c.section"
)->fetchAll();

$pageTitle = 'Classes';
$activeModule = 'classes';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="section-toolbar">
    <div class="text-soft">Grade sections, class teachers, and room capacity</div>
    <?php if ($canManage): ?>
        <a href="<?= BASE_URL ?>/classes/form.php" class="btn btn-marigold"><i class="bi bi-plus-lg"></i> Add Class</a>
    <?php endif; ?>
</div>

<div class="table-panel">
    <?php if (empty($classes)): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-building"></i></div>No classes yet.</div>
    <?php else: ?>
    <table class="data-table">
        <thead>
        <tr><th>Class</th><th>Academic Year</th><th>Class Teacher</th><th>Room</th><th>Occupancy</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr>
        </thead>
        <tbody>
        <?php foreach ($classes as $c): ?>
            <?php $pct = $c['capacity'] > 0 ? round($c['enrolled_count'] / $c['capacity'] * 100) : 0; ?>
            <tr>
                <td><strong><?= e($c['class_name'] . ' - ' . $c['section']) ?></strong></td>
                <td class="text-soft"><?= e($c['academic_year']) ?></td>
                <td><?= $c['teacher_name'] ? e($c['teacher_name']) : '<span class="text-faint">Not assigned</span>' ?></td>
                <td class="mono"><?= e($c['room_number']) ?></td>
                <td><?= (int) $c['enrolled_count'] ?> / <?= (int) $c['capacity'] ?> <span class="text-faint">(<?= $pct ?>%)</span></td>
                <?php if ($canManage): ?>
                <td>
                    <a href="<?= BASE_URL ?>/classes/form.php?id=<?= $c['id'] ?>" class="btn btn-outline-chalk btn-sm"><i class="bi bi-pencil"></i></a>
                    <form action="<?= BASE_URL ?>/classes/delete.php" method="POST" style="display:inline"
                          onsubmit="return confirmDelete(event, '<?= e($c['class_name'] . ' - ' . $c['section']) ?>', '<?= (int)$c['enrollment_count'] ?> enrollment record(s) and <?= (int)$c['timetable_count'] ?> timetable entr(ies) will also be deleted. <?= (int)$c['enrolled_count'] ?> student(s) will be unassigned.')">
                        <?php csrfField(); ?>
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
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
