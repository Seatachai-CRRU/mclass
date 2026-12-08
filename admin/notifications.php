<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notification_helper.php';
$currentAdmin = require_admin();
$pageTitle = 'การแจ้งเตือน';

// Handle mark as read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error', 'Invalid CSRF'); redirect('/admin/notifications.php'); }
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_read') {
        $id = (int)($_POST['id'] ?? 0);
        mark_notification_read($id, 'admin', (int)$currentAdmin['id']);
    } elseif ($action === 'mark_all_read') {
        mark_all_notifications_read('admin', (int)$currentAdmin['id']);
        flash('success', 'อ่านทั้งหมดแล้ว');
    }
    redirect('/admin/notifications.php');
}

$unreadCount = get_unread_count('admin', (int)$currentAdmin['id']);
$notifications = get_notifications('admin', (int)$currentAdmin['id'], 100);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="mb-0"><i class="bi bi-bell"></i> การแจ้งเตือน</h5>
        <small class="text-muted">
            <?php if ($unreadCount > 0): ?>
                <span class="badge bg-danger"><?= $unreadCount ?> ใหม่</span>
            <?php else: ?>
                ทั้งหมด <?= count($notifications) ?> รายการ
            <?php endif; ?>
        </small>
    </div>
    <div class="d-flex gap-2">
        <?php if ($unreadCount > 0): ?>
            <form method="post" onsubmit="return confirm('ทำเครื่องหมายว่าอ่านทั้งหมด?')">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="mark_all_read">
                <button type="submit" class="btn btn-sm btn-outline-success"><i class="bi bi-check-all"></i> อ่านทั้งหมด</button>
            </form>
        <?php endif; ?>
        <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> กลับ Dashboard
        </a>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <?php if (empty($notifications)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-bell-slash fs-1 d-block mb-2"></i>
                ยังไม่มีการแจ้งเตือน
            </div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($notifications as $n): ?>
                    <div class="list-group-item d-flex align-items-start gap-3 <?= $n['is_read'] ? '' : 'bg-light' ?>">
                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-2">
                            <i class="bi <?= e($n['icon']) ?> fs-5"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-semibold"><?= e($n['title']) ?></div>
                                    <?php if (!empty($n['message'])): ?>
                                        <div class="text-muted small"><?= nl2br(e($n['message'])) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="text-end">
                                    <div class="text-muted small"><?= e(date('d/m/Y H:i', strtotime($n['created_at']))) ?></div>
                                    <?php if (!$n['is_read']): ?>
                                        <span class="badge bg-danger mt-1">ใหม่</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if (!empty($n['link_url'])): ?>
                                <a href="<?= e($n['link_url']) ?>" class="btn btn-sm btn-outline-primary mt-2">
                                    <i class="bi bi-arrow-right"></i> ดูรายละเอียด
                                </a>
                            <?php endif; ?>
                        </div>
                        <?php if (!$n['is_read']): ?>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success" title="ทำเครื่องหมายว่าอ่าน">
                                    <i class="bi bi-check"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>