<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'registrar']);

$statusFilter = $_GET['status'] ?? '';
$sql = "SELECT e.*, s.full_name AS student_name, s.student_code, c.class_name, c.section
        FROM enrollments e JOIN students s ON s.id = e.student_id JOIN classes c ON c.id = e.class_id WHERE 1=1";
$params = [];
if ($statusFilter !== '') { $sql .= " AND e.status = ?"; $params[] = $statusFilter; }
$sql .= " ORDER BY e.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$enrollments = $stmt->fetchAll();

$pageTitle = 'Enrollments';
$activeModule = 'enrollments';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="section-toolbar">
    <form class="d-flex" style="gap:8px;">
        <select name="status" class="form-select" style="width:170px;">
            <option value="">All Statuses</option>
            <?php foreach (['active','withdrawn','completed'] as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-chalk" type="submit"><i class="bi bi-filter"></i></button>
    </form>
    <a href="<?= BASE_URL ?>/enrollments/form.php" class="btn btn-marigold"><i class="bi bi-plus-lg"></i> New Enrollment</a>
</div>

<div class="table-panel">
    <?php if (empty($enrollments)): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-clipboard-check"></i></div>No enrollment records yet.</div>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>Student</th><th>Class</th><th>Enrolled</th><th>Status</th><th>Withdrawal Date</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($enrollments as $en): ?>
            <tr>
                <td><a href="<?= BASE_URL ?>/students/view.php?id=<?= $en['student_id'] ?>"><?= e($en['student_name']) ?></a> <span class="code-chip mono"><?= e($en['student_code']) ?></span></td>
                <td><?= e($en['class_name'] . ' - ' . $en['section']) ?></td>
                <td class="text-soft"><?= e(formatDate($en['enrollment_date'])) ?></td>
                <td><span class="badge <?= statusBadgeClass($en['status']) ?>"><?= e($en['status']) ?></span></td>
                <td class="text-soft"><?= e(formatDate($en['withdrawal_date'])) ?></td>
                <td>
                    <?php if ($en['status'] === 'active'): ?>
                        <a href="<?= BASE_URL ?>/enrollments/withdraw.php?id=<?= $en['id'] ?>" class="btn btn-outline-chalk btn-sm"><i class="bi bi-box-arrow-right"></i> Withdraw / Graduate</a>
                    <?php endif; ?>
                    <form action="<?= BASE_URL ?>/enrollments/delete.php" method="POST" style="display:inline"
                          onsubmit="return confirmDelete(event, 'this enrollment record', '')">
                        <?php csrfField(); ?>
                        <input type="hidden" name="id" value="<?= $en['id'] ?>">
                        <button type="submit" class="btn btn-ghost-red btn-sm"><i class="bi bi-trash"></i></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
