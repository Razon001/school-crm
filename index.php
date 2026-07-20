<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$user = currentUser();

// ---------------------------------------------------------------
// Stats
// ---------------------------------------------------------------
$activeStudents = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'active'")->fetchColumn();
$activeTeachers  = (int) $pdo->query("SELECT COUNT(*) FROM teachers WHERE status = 'active'")->fetchColumn();
$totalClasses    = (int) $pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();
$issuedBooks     = (int) $pdo->query("SELECT COUNT(*) FROM book_issues WHERE status IN ('issued','overdue')")->fetchColumn();
$pendingFeeTotal = (float) $pdo->query("SELECT COALESCE(SUM(amount_due - amount_paid), 0) FROM fees WHERE status != 'paid'")->fetchColumn();

$todayName = date('l'); // e.g. "Saturday"
if ($user['role'] === 'teacher' && $user['teacher_id']) {
    $stmt = $pdo->prepare(
        "SELECT t.*, c.class_name, c.section FROM timetable t
         JOIN classes c ON c.id = t.class_id
         WHERE t.day_of_week = ? AND t.teacher_id = ?
         ORDER BY t.start_time"
    );
    $stmt->execute([$todayName, $user['teacher_id']]);
} else {
    $stmt = $pdo->prepare(
        "SELECT t.*, c.class_name, c.section, tc.full_name AS teacher_name FROM timetable t
         JOIN classes c ON c.id = t.class_id
         JOIN teachers tc ON tc.id = t.teacher_id
         WHERE t.day_of_week = ?
         ORDER BY t.start_time"
    );
    $stmt->execute([$todayName]);
}
$todaySchedule = $stmt->fetchAll();

$recentEnrollments = $pdo->query(
    "SELECT e.*, s.full_name AS student_name, s.student_code, c.class_name, c.section
     FROM enrollments e
     JOIN students s ON s.id = e.student_id
     JOIN classes c ON c.id = e.class_id
     ORDER BY e.created_at DESC LIMIT 5"
)->fetchAll();

// Academic Pulse trend data: average performance per exam date
$trend = $pdo->query(
    "SELECT exam_date, AVG(marks_obtained / max_marks * 100) AS avg_pct
     FROM exam_results GROUP BY exam_date ORDER BY exam_date"
)->fetchAll();

// Build a smooth SVG path from the trend data
$viewW = 600; $viewH = 140; $padX = 20; $padY = 20;
$points = [];
if (count($trend) >= 2) {
    $n = count($trend);
    $minY = 40; $maxY = 100; // clamp band for visual stability
    foreach ($trend as $i => $row) {
        $x = $padX + ($i / ($n - 1)) * ($viewW - 2 * $padX);
        $pct = max($minY, min($maxY, (float) $row['avg_pct']));
        $y = $viewH - $padY - (($pct - $minY) / ($maxY - $minY)) * ($viewH - 2 * $padY);
        $points[] = [round($x, 1), round($y, 1)];
    }
} else {
    // Fallback illustrative trend when not enough exam data exists yet
    $points = [[20, 100], [155, 88], [290, 92], [425, 62], [580, 45]];
}

function pulsePathD(array $pts): string
{
    $d = "M {$pts[0][0]},{$pts[0][1]} ";
    for ($i = 0; $i < count($pts) - 1; $i++) {
        $xMid = round(($pts[$i][0] + $pts[$i + 1][0]) / 2, 1);
        $yMid = round(($pts[$i][1] + $pts[$i + 1][1]) / 2, 1);
        $d .= $i === 0 ? "L {$xMid},{$yMid} " : "Q {$pts[$i][0]},{$pts[$i][1]} {$xMid},{$yMid} ";
    }
    $last = end($pts);
    $d .= "L {$last[0]},{$last[1]}";
    return $d;
}
$pathD = pulsePathD($points);
$lastPoint = end($points);

$pageTitle = 'Dashboard';
$activeModule = 'dashboard';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="stat-grid">
    <div class="stat-card accent-chalkboard">
        <div class="stat-label">Active Students</div>
        <div class="stat-value"><?= number_format($activeStudents) ?></div>
        <div class="stat-sub">across <?= $totalClasses ?> classes</div>
    </div>
    <div class="stat-card accent-marigold">
        <div class="stat-label">Teaching Staff</div>
        <div class="stat-value"><?= number_format($activeTeachers) ?></div>
        <div class="stat-sub">active teachers</div>
    </div>
    <div class="stat-card accent-red">
        <div class="stat-label">Outstanding Fees</div>
        <div class="stat-value" style="font-size:1.5rem;"><?= formatCurrency($pendingFeeTotal) ?></div>
        <div class="stat-sub">pending + partial invoices</div>
    </div>
    <div class="stat-card accent-success">
        <div class="stat-label">Books Checked Out</div>
        <div class="stat-value"><?= number_format($issuedBooks) ?></div>
        <div class="stat-sub">currently with students</div>
    </div>
</div>

<div class="pulse-panel">
    <div class="pulse-title chalk-heading">Academic Pulse</div>
    <div class="pulse-sub">Average exam performance across recent assessments</div>
    <svg viewBox="0 0 <?= $viewW ?> <?= $viewH ?>" width="100%" height="120" preserveAspectRatio="none" role="img" aria-label="Line chart showing average academic performance trend">
        <g class="pulse-grid">
            <line x1="0" y1="35" x2="<?= $viewW ?>" y2="35"></line>
            <line x1="0" y1="70" x2="<?= $viewW ?>" y2="70"></line>
            <line x1="0" y1="105" x2="<?= $viewW ?>" y2="105"></line>
        </g>
        <path class="pulse-line" d="<?= $pathD ?>"></path>
        <circle class="pulse-dot" cx="<?= $lastPoint[0] ?>" cy="<?= $lastPoint[1] ?>" r="5"></circle>
    </svg>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="table-panel h-100">
            <div style="padding:16px 18px 4px;">
                <h3 class="chalk-heading" style="font-size:1rem;">Today's Schedule <span class="text-soft" style="font-family:'Karla',sans-serif;font-weight:400;font-size:0.8rem;">(<?= e($todayName) ?>)</span></h3>
            </div>
            <?php if (empty($todaySchedule)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="bi bi-calendar-x"></i></div>
                    No classes scheduled today.
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>Time</th><th>Subject</th><th>Class</th><?= $user['role'] !== 'teacher' ? '<th>Teacher</th>' : '' ?><th>Room</th></tr></thead>
                    <tbody>
                    <?php foreach ($todaySchedule as $row): ?>
                        <tr>
                            <td class="mono text-soft"><?= e(formatTime($row['start_time'])) ?>–<?= e(formatTime($row['end_time'])) ?></td>
                            <td><?= e($row['subject']) ?></td>
                            <td><?= e($row['class_name'] . ' - ' . $row['section']) ?></td>
                            <?php if ($user['role'] !== 'teacher'): ?><td><?= e($row['teacher_name']) ?></td><?php endif; ?>
                            <td><?= e($row['room_number']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="table-panel h-100">
            <div style="padding:16px 18px 4px;">
                <h3 class="chalk-heading" style="font-size:1rem;">Recent Enrollments</h3>
            </div>
            <?php if (empty($recentEnrollments)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="bi bi-clipboard-x"></i></div>
                    No enrollments recorded yet.
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>Student</th><th>Class</th><th>Date</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentEnrollments as $row): ?>
                        <tr>
                            <td><?= e($row['student_name']) ?> <span class="code-chip mono"><?= e($row['student_code']) ?></span></td>
                            <td><?= e($row['class_name'] . ' - ' . $row['section']) ?></td>
                            <td class="text-soft"><?= e(formatDate($row['enrollment_date'])) ?></td>
                            <td><span class="badge <?= statusBadgeClass($row['status']) ?>"><?= e($row['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
