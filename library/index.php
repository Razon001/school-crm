<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = currentUser();
$canManage = in_array($user['role'], ['admin', 'registrar'], true);

$search = trim($_GET['q'] ?? '');
$sql = "SELECT b.*, (SELECT COUNT(*) FROM book_issues WHERE book_id = b.id AND status IN ('issued','overdue')) AS active_issues FROM library_books b WHERE 1=1";
$params = [];
if ($search !== '') { $sql .= " AND (b.title LIKE ? OR b.author LIKE ? OR b.book_code LIKE ?)"; $params = ["%$search%","%$search%","%$search%"]; }
$sql .= " ORDER BY b.title";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$pageTitle = 'Library';
$activeModule = 'library';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="section-toolbar">
    <form class="d-flex" style="gap:8px;">
        <input type="text" name="q" class="form-control" placeholder="Search title, author or code" value="<?= e($search) ?>" style="width:260px;">
        <button class="btn btn-outline-chalk" type="submit"><i class="bi bi-search"></i></button>
    </form>
    <div style="display:flex; gap:8px;">
        <?php if ($canManage): ?>
            <a href="<?= BASE_URL ?>/library/issue.php" class="btn btn-outline-chalk"><i class="bi bi-box-arrow-up-right"></i> Issue Book</a>
            <a href="<?= BASE_URL ?>/library/return.php" class="btn btn-outline-chalk"><i class="bi bi-box-arrow-in-down-left"></i> Return Book</a>
            <a href="<?= BASE_URL ?>/library/form.php" class="btn btn-marigold"><i class="bi bi-plus-lg"></i> Add Book</a>
        <?php endif; ?>
    </div>
</div>

<div class="table-panel">
    <?php if (empty($books)): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-book"></i></div>No books in the catalog yet.</div>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>Code</th><th>Title</th><th>Author</th><th>Category</th><th>Available</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($books as $b): ?>
            <tr>
                <td><span class="code-chip mono"><?= e($b['book_code']) ?></span></td>
                <td><strong><?= e($b['title']) ?></strong></td>
                <td class="text-soft"><?= e($b['author']) ?></td>
                <td><?= e($b['category']) ?></td>
                <td><?= (int) $b['available_copies'] ?> / <?= (int) $b['total_copies'] ?></td>
                <?php if ($canManage): ?>
                <td>
                    <a href="<?= BASE_URL ?>/library/form.php?id=<?= $b['id'] ?>" class="btn btn-outline-chalk btn-sm"><i class="bi bi-pencil"></i></a>
                    <form action="<?= BASE_URL ?>/library/delete.php" method="POST" style="display:inline"
                          onsubmit="return confirmDelete(event, '<?= e($b['title']) ?>', '<?= (int)$b['active_issues'] ?> copy/copies currently issued will also be removed from records.')">
                        <?php csrfField(); ?>
                        <input type="hidden" name="id" value="<?= $b['id'] ?>">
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
