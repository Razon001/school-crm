<?php
/**
 * EduCore SMS — shared helper functions
 */

// ---------------------------------------------------------------
// Auto-generated codes (padded ID scheme)
// ---------------------------------------------------------------

function generateStudentCode(PDO $pdo): string
{
    $next = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM students')->fetchColumn();
    return 'STU-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
}

function generateTeacherCode(PDO $pdo): string
{
    $next = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM teachers')->fetchColumn();
    return 'TCH-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

function generateInvoiceNumber(PDO $pdo): string
{
    $next = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM fees')->fetchColumn();
    return 'INV-' . date('Y') . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
}

function generateBookCode(PDO $pdo): string
{
    $next = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM library_books')->fetchColumn();
    return 'BK-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

// ---------------------------------------------------------------
// Formatters
// ---------------------------------------------------------------

function formatCurrency(float $amount): string
{
    return APP_CURRENCY_SYMBOL . ' ' . number_format($amount, 2);
}

function formatDate(?string $date): string
{
    if (empty($date)) {
        return '—';
    }
    return date('d M Y', strtotime($date));
}

function formatTime(?string $time): string
{
    if (empty($time)) {
        return '—';
    }
    return date('h:i A', strtotime($time));
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------------
// Academic grading (Bangladesh National Curriculum scale)
// ---------------------------------------------------------------

function calculateGrade(float $percentage): string
{
    if ($percentage >= 80) return 'A+';
    if ($percentage >= 70) return 'A';
    if ($percentage >= 60) return 'A-';
    if ($percentage >= 50) return 'B';
    if ($percentage >= 40) return 'C';
    if ($percentage >= 33) return 'D';
    return 'F';
}

function gradeBadgeClass(string $grade): string
{
    return match ($grade) {
        'A+', 'A' => 'badge-grade-high',
        'A-', 'B' => 'badge-grade-mid',
        'C', 'D'  => 'badge-grade-low',
        default   => 'badge-grade-fail',
    };
}

// ---------------------------------------------------------------
// Flash messages (persist one redirect, then self-clear)
// ---------------------------------------------------------------

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function renderFlash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $type = $flash['type'] === 'error' ? 'danger' : e($flash['type']);
    echo '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
        . e($flash['message'])
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}

// ---------------------------------------------------------------
// Status badge helpers
// ---------------------------------------------------------------

function statusBadgeClass(string $status): string
{
    return match ($status) {
        'active', 'paid', 'returned', 'completed' => 'badge-status-good',
        'partial', 'issued'                       => 'badge-status-warn',
        'pending'                                 => 'badge-status-neutral',
        'withdrawn', 'overdue', 'inactive'         => 'badge-status-bad',
        'graduated'                                => 'badge-status-grad',
        default                                    => 'badge-status-neutral',
    };
}
