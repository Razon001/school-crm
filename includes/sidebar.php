<?php
/**
 * Sidebar + topbar. Expects $activeModule (string key) set by the caller for
 * nav highlighting, and $pageTitle for the topbar heading.
 */
$__user = currentUser();
$__active = $activeModule ?? '';

$__navItems = [
    ['key' => 'dashboard',    'label' => 'Dashboard',      'icon' => 'bi-speedometer2',      'url' => '/index.php',              'roles' => ['admin', 'teacher', 'registrar']],
    ['key' => 'departments',  'label' => 'Departments',    'icon' => 'bi-diagram-3',          'url' => '/departments/index.php',  'roles' => ['admin', 'teacher', 'registrar']],
    ['key' => 'teachers',     'label' => 'Teachers',       'icon' => 'bi-person-workspace',   'url' => '/teachers/index.php',     'roles' => ['admin', 'teacher', 'registrar']],
    ['key' => 'students',     'label' => 'Students',       'icon' => 'bi-mortarboard',        'url' => '/students/index.php',     'roles' => ['admin', 'teacher', 'registrar']],
    ['key' => 'classes',      'label' => 'Classes',        'icon' => 'bi-building',           'url' => '/classes/index.php',      'roles' => ['admin', 'teacher', 'registrar']],
    ['key' => 'timetable',    'label' => 'Timetable',      'icon' => 'bi-calendar-week',      'url' => '/timetable/index.php',    'roles' => ['admin', 'teacher', 'registrar']],
    ['key' => 'enrollments',  'label' => 'Enrollments',    'icon' => 'bi-clipboard-check',    'url' => '/enrollments/index.php',  'roles' => ['admin', 'registrar']],
    ['key' => 'fees',         'label' => 'Fees',           'icon' => 'bi-cash-coin',          'url' => '/fees/index.php',         'roles' => ['admin', 'registrar']],
    ['key' => 'library',      'label' => 'Library',        'icon' => 'bi-book',               'url' => '/library/index.php',      'roles' => ['admin', 'teacher', 'registrar']],
    ['key' => 'exams',        'label' => 'Exam Results',   'icon' => 'bi-bar-chart-line',     'url' => '/exams/index.php',        'roles' => ['admin', 'teacher', 'registrar']],
];
?>
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <span class="brand-name">EduCore <span style="color:var(--marigold)">SMS</span></span>
        <span class="brand-tag">School Management System</span>
    </div>
    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Main</div>
        <?php foreach ($__navItems as $item): ?>
            <?php if (in_array($__user['role'], $item['roles'], true)): ?>
                <a class="sidebar-link <?= $__active === $item['key'] ? 'active' : '' ?>" href="<?= BASE_URL . $item['url'] ?>">
                    <i class="bi <?= $item['icon'] ?>"></i> <?= e($item['label']) ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
        Signed in as<br><strong style="color: var(--chalk)"><?= e($__user['full_name']) ?></strong> · <?= e(roleLabel($__user['role'])) ?>
    </div>
</aside>

<div class="main-area">
    <div class="topbar">
        <div style="display:flex; align-items:center; gap:14px;">
            <button id="sidebarToggle" class="btn btn-outline-chalk d-md-none" style="padding:4px 10px;"><i class="bi bi-list"></i></button>
            <h1 class="page-title"><?= e($pageTitle ?? 'Dashboard') ?></h1>
        </div>
        <div class="user-chip">
            <div class="user-avatar"><?= e(strtoupper(substr($__user['full_name'], 0, 1))) ?></div>
            <div>
                <div style="font-weight:600;"><?= e($__user['full_name']) ?></div>
                <div class="text-soft" style="font-size:0.78rem;"><?= e(roleLabel($__user['role'])) ?></div>
            </div>
            <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline-chalk btn-sm ms-2"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </div>
    <div class="content">
        <?php renderFlash(); ?>
