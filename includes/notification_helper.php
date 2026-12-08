<?php
// ============================================================
// MClass - Notification Helper Functions
// ============================================================

/**
 * สร้าง notification ใหม่
 */
function notify(
    string $userType,
    int $userId,
    string $title,
    string $message = '',
    string $icon = 'bi-bell',
    ?string $linkUrl = null,
    ?string $moduleKey = null
): bool {
    if (!in_array($userType, ['admin','personnel','student'], true)) {
        error_log("[MClass][notify] invalid user_type: $userType");
        return false;
    }
    try {
        db()->prepare("
            INSERT INTO notifications (user_type, user_id, title, message, icon, link_url, module_key)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ")->execute([$userType, $userId, $title, $message, $icon, $linkUrl, $moduleKey]);
        return true;
    } catch (Throwable $e) {
        error_log('[MClass][notify] ' . $e->getMessage());
        return false;
    }
}

/**
 * ดึง notifications ของ user (latest first)
 */
function get_notifications(string $userType, int $userId, int $limit = 10, bool $unreadOnly = false): array {
    try {
        $sql = "SELECT * FROM notifications WHERE user_type = ? AND user_id = ?";
        $params = [$userType, $userId];
        if ($unreadOnly) {
            $sql .= " AND is_read = 0";
        }
        $sql .= " ORDER BY created_at DESC LIMIT " . max(1, min(100, $limit));

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[MClass][get_notifications] ' . $e->getMessage());
        return [];
    }
}

/**
 * นับ unread
 */
function get_unread_count(string $userType, int $userId): int {
    try {
        $stmt = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_type = ? AND user_id = ? AND is_read = 0");
        $stmt->execute([$userType, $userId]);
        return (int)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * mark 1 notification as read
 */
function mark_notification_read(int $notifId, string $userType, int $userId): bool {
    try {
        $stmt = db()->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_type = ? AND user_id = ?");
        return $stmt->execute([$notifId, $userType, $userId]);
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * mark all as read
 */
function mark_all_notifications_read(string $userType, int $userId): bool {
    try {
        $stmt = db()->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_type = ? AND user_id = ? AND is_read = 0");
        return $stmt->execute([$userType, $userId]);
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * ลบ notifications ที่อ่านแล้วเกิน 30 วัน (cleanup)
 */
function cleanup_old_notifications(int $days = 30): int {
    try {
        $stmt = db()->prepare("DELETE FROM notifications WHERE is_read = 1 AND read_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
        $stmt->execute([$days]);
        return $stmt->rowCount();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Helper: notify admin(s) ทุกคน
 */
function notify_all_admins(string $title, string $message = '', string $icon = 'bi-bell', ?string $linkUrl = null, ?string $moduleKey = null): int {
    try {
        $admins = db()->query("SELECT id FROM admins")->fetchAll(PDO::FETCH_COLUMN);
        $count = 0;
        foreach ($admins as $adminId) {
            if (notify('admin', (int)$adminId, $title, $message, $icon, $linkUrl, $moduleKey)) $count++;
        }
        return $count;
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Render bell dropdown (ใช้ใน topbar)
 */
function render_notification_bell(string $userType, int $userId, string $viewAllUrl): void {
    $unreadCount = get_unread_count($userType, $userId);
    $recent = get_notifications($userType, $userId, 10, false);
    ?>
    <div class="dropdown me-2">
        <button class="btn btn-light position-relative rounded-circle p-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="การแจ้งเตือน">
            <i class="bi bi-bell fs-5 text-secondary"></i>
            <?php if ($unreadCount > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                    <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
                </span>
            <?php endif; ?>
        </button>
        <div class="dropdown-menu dropdown-menu-end shadow" style="width: 380px; max-height: 480px; overflow-y: auto;">
            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                <h6 class="mb-0 fw-bold">การแจ้งเตือน</h6>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge bg-danger"><?= $unreadCount ?> ใหม่</span>
                <?php endif; ?>
            </div>
            <?php if (empty($recent)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-bell-slash fs-3 d-block mb-2"></i>
                    ยังไม่มีการแจ้งเตือน
                </div>
            <?php else: ?>
                <?php foreach ($recent as $n): ?>
                    <a href="<?= e($n['link_url'] ?: $viewAllUrl) ?>" class="dropdown-item py-2 px-3 <?= $n['is_read'] ? '' : 'bg-light' ?>">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi <?= e($n['icon']) ?> fs-5 text-primary mt-1"></i>
                            <div class="flex-grow-1">
                                <div class="fw-semibold small"><?= e($n['title']) ?></div>
                                <?php if (!empty($n['message'])): ?>
                                    <div class="text-muted small"><?= e(mb_substr($n['message'], 0, 80)) ?><?= mb_strlen($n['message']) > 80 ? '...' : '' ?></div>
                                <?php endif; ?>
                                <div class="text-muted" style="font-size: 0.7rem;">
                                    <i class="bi bi-clock"></i> <?= e(date('d/m/Y H:i', strtotime($n['created_at']))) ?>
                                </div>
                            </div>
                            <?php if (!$n['is_read']): ?>
                                <span class="badge bg-danger rounded-circle p-1"> </span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
            <div class="border-top p-2 text-center">
                <a href="<?= e($viewAllUrl) ?>" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-list"></i> ดูทั้งหมด
                </a>
            </div>
        </div>
    </div>
    <?php
}