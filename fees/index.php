<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'registrar']);

$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$sql = "SELECT f.*, s.full_name AS student_name, s.student_code FROM fees f JOIN students s ON s.id = f.student_id WHERE 1=1";
$params = [];
if ($statusFilter !== '') { $sql .= " AND f.status = ?"; $params[] = $statusFilter; }
if ($search !== '') { $sql .= " AND (s.full_name LIKE ? OR f.invoice_number LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$sql .= " ORDER BY f.due_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$fees = $stmt->fetchAll();

$totalOutstanding = (float) $pdo->query("SELECT COALESCE(SUM(amount_due - amount_paid),0) FROM fees WHERE status != 'paid'")->fetchColumn();

$pageTitle = 'Fees';
$activeModule = 'fees';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px,1fr)); margin-bottom:16px;">
    <div class="stat-card accent-red">
        <div class="stat-label">Total Outstanding</div>
        <div class="stat-value" style="font-size:1.5rem;"><?= formatCurrency($totalOutstanding) ?></div>
    </div>
</div>

<div class="section-toolbar">
    <form class="d-flex flex-wrap" style="gap:8px;">
        <input type="text" name="q" class="form-control" placeholder="Search student or invoice #" value="<?= e($search) ?>" style="width:220px;">
        <select name="status" class="form-select" style="width:160px;">
            <option value="">All Statuses</option>
            <?php foreach (['pending','partial','paid'] as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-chalk" type="submit"><i class="bi bi-search"></i></button>
    </form>
    <a href="<?= BASE_URL ?>/fees/form.php" class="btn btn-marigold"><i class="bi bi-plus-lg"></i> New Invoice</a>
</div>

<div class="table-panel">
    <?php if (empty($fees)): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-cash-coin"></i></div>No fee records found.</div>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>Invoice</th><th>Student</th><th>Type</th><th>Term</th><th>Due</th><th>Paid</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($fees as $f): ?>
            <tr>
                <td><span class="code-chip mono"><?= e($f['invoice_number']) ?></span></td>
                <td><?= e($f['student_name']) ?> <span class="text-faint mono" style="font-size:0.78rem;"><?= e($f['student_code']) ?></span></td>
                <td><?= e($f['fee_type']) ?></td>
                <td class="text-soft"><?= e($f['term']) ?></td>
                <td class="mono"><?= formatCurrency($f['amount_due']) ?></td>
                <td class="mono"><?= formatCurrency($f['amount_paid']) ?></td>
                <td><span class="badge <?= statusBadgeClass($f['status']) ?>"><?= e($f['status']) ?></span></td>
                <td>
                    <?php if ($f['status'] !== 'paid'): ?>
                        <a href="<?= BASE_URL ?>/fees/pay.php?id=<?= $f['id'] ?>" class="btn btn-marigold btn-sm"><i class="bi bi-cash"></i> Pay</a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/fees/receipt.php?id=<?= $f['id'] ?>" class="btn btn-outline-chalk btn-sm"><i class="bi bi-receipt"></i></a>
                    <a href="<?= BASE_URL ?>/fees/form.php?id=<?= $f['id'] ?>" class="btn btn-outline-chalk btn-sm"><i class="bi bi-pencil"></i></a>
                    <form action="<?= BASE_URL ?>/fees/delete.php" method="POST" style="display:inline"
                          onsubmit="return confirmDelete(event, 'invoice <?= e($f['invoice_number']) ?>', '')">
                        <?php csrfField(); ?>
                        <input type="hidden" name="id" value="<?= $f['id'] ?>">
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
