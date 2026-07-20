<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();
$canManage = $user['role'] === 'admin';

$classFilter = $_GET['class_id'] ?? '';
$teacherFilter = $_GET['teacher_id'] ?? ($user['role'] === 'teacher' ? (string) $user['teacher_id'] : '');

$sql = "SELECT tt.*, c.class_name, c.section, t.full_name AS teacher_name
        FROM timetable tt JOIN classes c ON c.id = tt.class_id JOIN teachers t ON t.id = tt.teacher_id WHERE 1=1";
$params = [];
if ($classFilter !== '') { $sql .= " AND tt.class_id = ?"; $params[] = $classFilter; }
if ($teacherFilter !== '') { $sql .= " AND tt.teacher_id = ?"; $params[] = $teacherFilter; }
$sql .= " ORDER BY FIELD(tt.day_of_week,'Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), tt.start_time";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$entries = $stmt->fetchAll();

$grouped = [];
foreach ($entries as $row) {
    $grouped[$row['day_of_week']][] = $row;
}

$classes = $pdo->query("SELECT id, class_name, section FROM classes ORDER BY class_name, section")->fetchAll();
$teachers = $pdo->query("SELECT id, full_name FROM teachers WHERE status='active' ORDER BY full_name")->fetchAll();

$pageTitle = 'Timetable';
$activeModule = 'timetable';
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
        <select name="teacher_id" class="form-select" style="width:190px;">
            <option value="">All Teachers</option>
            <?php foreach ($teachers as $t): ?>
                <option value="<?= $t['id'] ?>" <?= (string) $teacherFilter === (string) $t['id'] ? 'selected' : '' ?>><?= e($t['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-chalk" type="submit"><i class="bi bi-filter"></i> Filter</button>
    </form>
    <?php if ($canManage): ?>
        <a href="<?= BASE_URL ?>/timetable/form.php" class="btn btn-marigold"><i class="bi bi-plus-lg"></i> Add Period</a>
    <?php endif; ?>
</div>

<?php if (empty($entries)): ?>
    <div class="table-panel"><div class="empty-state"><div class="empty-icon"><i class="bi bi-calendar-week"></i></div>No timetable entries match this filter.</div></div>
<?php else: ?>
    <?php foreach (['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $day): ?>
        <?php if (empty($grouped[$day])) continue; ?>
        <div class="table-panel" style="margin-bottom:16px;">
            <div style="padding:14px 18px 2px;"><h3 class="chalk-heading" style="font-size:0.98rem;"><?= $day ?></h3></div>
            <table class="data-table">
                <thead><tr><th>Time</th><th>Subject</th><th>Class</th><th>Teacher</th><th>Room</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead>
                <tbody>
                <?php foreach ($grouped[$day] as $row): ?>
                    <tr>
                        <td class="mono text-soft"><?= e(formatTime($row['start_time'])) ?>–<?= e(formatTime($row['end_time'])) ?></td>
                        <td><?= e($row['subject']) ?></td>
                        <td><?= e($row['class_name'] . ' - ' . $row['section']) ?></td>
                        <td><?= e($row['teacher_name']) ?></td>
                        <td class="mono"><?= e($row['room_number']) ?></td>
                        <?php if ($canManage): ?>
                        <td>
                            <a href="<?= BASE_URL ?>/timetable/form.php?id=<?= $row['id'] ?>" class="btn btn-outline-chalk btn-sm"><i class="bi bi-pencil"></i></a>
                            <form action="<?= BASE_URL ?>/timetable/delete.php" method="POST" style="display:inline"
                                  onsubmit="return confirmDelete(event, 'this period', '')">
                                <?php csrfField(); ?>
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button type="submit" class="btn btn-ghost-red btn-sm"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
