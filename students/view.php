<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();
$canManage = in_array($user['role'], ['admin', 'registrar'], true);

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT s.*, c.class_name, c.section FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    setFlash('error', 'Student not found.');
    header('Location: ' . BASE_URL . '/students/index.php');
    exit;
}

$enrollments = $pdo->prepare(
    "SELECT e.*, c.class_name, c.section FROM enrollments e JOIN classes c ON c.id = e.class_id
     WHERE e.student_id = ? ORDER BY e.enrollment_date DESC"
);
$enrollments->execute([$id]);
$enrollments = $enrollments->fetchAll();

$fees = $pdo->prepare("SELECT * FROM fees WHERE student_id = ? ORDER BY due_date DESC");
$fees->execute([$id]);
$fees = $fees->fetchAll();
$totalDue = array_sum(array_column($fees, 'amount_due'));
$totalPaid = array_sum(array_column($fees, 'amount_paid'));

$exams = $pdo->prepare("SELECT * FROM exam_results WHERE student_id = ? ORDER BY exam_date DESC");
$exams->execute([$id]);
$exams = $exams->fetchAll();

$issues = $pdo->prepare(
    "SELECT bi.*, b.title FROM book_issues bi JOIN library_books b ON b.id = bi.book_id
     WHERE bi.student_id = ? ORDER BY bi.issue_date DESC"
);
$issues->execute([$id]);
$issues = $issues->fetchAll();

$pageTitle = 'Student Profile';
$activeModule = 'students';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="section-toolbar">
    <a href="<?= BASE_URL ?>/students/index.php" class="text-soft"><i class="bi bi-arrow-left"></i> Back to Students</a>
    <?php if ($canManage): ?>
        <a href="<?= BASE_URL ?>/students/form.php?id=<?= $student['id'] ?>" class="btn btn-outline-chalk"><i class="bi bi-pencil"></i> Edit Student</a>
    <?php endif; ?>
</div>

<div class="card-panel" style="padding:22px 26px; margin-bottom:20px;">
    <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap:14px;">
        <div>
            <h2 style="margin-bottom:2px;"><?= e($student['full_name']) ?></h2>
            <div class="text-soft"><span class="code-chip mono"><?= e($student['student_code']) ?></span> ·
                <?= $student['class_name'] ? e($student['class_name'] . ' - ' . $student['section']) : 'Not currently enrolled' ?></div>
        </div>
        <span class="badge <?= statusBadgeClass($student['status']) ?>" style="font-size:0.85rem;"><?= e($student['status']) ?></span>
    </div>
    <hr>
    <div class="row">
        <div class="col-md-3"><div class="text-soft" style="font-size:0.78rem;">GENDER</div><?= e($student['gender']) ?></div>
        <div class="col-md-3"><div class="text-soft" style="font-size:0.78rem;">DATE OF BIRTH</div><?= e(formatDate($student['dob'])) ?></div>
        <div class="col-md-3"><div class="text-soft" style="font-size:0.78rem;">ADMISSION DATE</div><?= e(formatDate($student['admission_date'])) ?></div>
        <div class="col-md-3"><div class="text-soft" style="font-size:0.78rem;">GUARDIAN</div><?= e($student['guardian_name']) ?> · <span class="mono"><?= e($student['guardian_phone']) ?></span></div>
    </div>
    <?php if ($student['address']): ?><div class="mt-2"><span class="text-soft" style="font-size:0.78rem;">ADDRESS</span><br><?= e($student['address']) ?></div><?php endif; ?>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="table-panel">
            <div style="padding:16px 18px 4px;"><h3 class="chalk-heading" style="font-size:1rem;">Enrollment History</h3></div>
            <?php if (empty($enrollments)): ?>
                <div class="empty-state" style="padding:24px;"><i class="bi bi-clipboard-x"></i> No enrollment records.</div>
            <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>Class</th><th>Enrolled</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($enrollments as $en): ?>
                        <tr>
                            <td><?= e($en['class_name'] . ' - ' . $en['section']) ?></td>
                            <td class="text-soft"><?= e(formatDate($en['enrollment_date'])) ?></td>
                            <td><span class="badge <?= statusBadgeClass($en['status']) ?>"><?= e($en['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="table-panel">
            <div style="padding:16px 18px 4px; display:flex; justify-content:space-between; align-items:baseline;">
                <h3 class="chalk-heading" style="font-size:1rem;">Fee History</h3>
                <span class="text-soft" style="font-size:0.82rem;">Paid <?= formatCurrency($totalPaid) ?> / <?= formatCurrency($totalDue) ?></span>
            </div>
            <?php if (empty($fees)): ?>
                <div class="empty-state" style="padding:24px;"><i class="bi bi-cash-coin"></i> No fee records.</div>
            <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>Invoice</th><th>Type</th><th>Due</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($fees as $f): ?>
                        <tr>
                            <td><a href="<?= BASE_URL ?>/fees/receipt.php?id=<?= $f['id'] ?>" class="code-chip mono"><?= e($f['invoice_number']) ?></a></td>
                            <td><?= e($f['fee_type']) ?></td>
                            <td class="mono"><?= formatCurrency($f['amount_due']) ?></td>
                            <td><span class="badge <?= statusBadgeClass($f['status']) ?>"><?= e($f['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="table-panel">
            <div style="padding:16px 18px 4px;"><h3 class="chalk-heading" style="font-size:1rem;">Exam Results</h3></div>
            <?php if (empty($exams)): ?>
                <div class="empty-state" style="padding:24px;"><i class="bi bi-bar-chart"></i> No exam results yet.</div>
            <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>Subject</th><th>Type</th><th>Marks</th><th>Grade</th></tr></thead>
                    <tbody>
                    <?php foreach ($exams as $ex): ?>
                        <tr>
                            <td><?= e($ex['subject']) ?></td>
                            <td class="text-soft"><?= e($ex['exam_type']) ?></td>
                            <td class="mono"><?= e($ex['marks_obtained']) ?>/<?= e($ex['max_marks']) ?></td>
                            <td><span class="badge <?= gradeBadgeClass($ex['grade']) ?>"><?= e($ex['grade']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="padding:10px 18px;"><a href="<?= BASE_URL ?>/exams/report_card.php?student_id=<?= $student['id'] ?>">View full report card →</a></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="table-panel">
            <div style="padding:16px 18px 4px;"><h3 class="chalk-heading" style="font-size:1rem;">Library Activity</h3></div>
            <?php if (empty($issues)): ?>
                <div class="empty-state" style="padding:24px;"><i class="bi bi-book"></i> No library issues yet.</div>
            <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>Book</th><th>Issued</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($issues as $bi): ?>
                        <tr>
                            <td><?= e($bi['title']) ?></td>
                            <td class="text-soft"><?= e(formatDate($bi['issue_date'])) ?></td>
                            <td><span class="badge <?= statusBadgeClass($bi['status']) ?>"><?= e($bi['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
