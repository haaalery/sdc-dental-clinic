<?php
/**
 * SDC Dental Care Management System
 * Notification Model
 * Manages in-app notifications, delivery to roles/users, and read tracking
 */

require_once __DIR__ . '/../config/database.php';

class Notification {
    /**
     * Create / Send a notification
     */
    public static function create(array $data): int {
        $sql = "INSERT INTO notifications (user_id, role, branch_id, type, title, message, link_url, is_read) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 0)";
        Database::query($sql, [
            !empty($data['user_id']) ? (int)$data['user_id'] : null,
            $data['role'] ?? 'all',
            !empty($data['branch_id']) ? (int)$data['branch_id'] : null,
            $data['type'] ?? 'general',
            trim($data['title'] ?? 'Notification'),
            trim($data['message'] ?? ''),
            !empty($data['link_url']) ? trim($data['link_url']) : null
        ]);
        return (int) Database::lastInsertId();
    }

    /**
     * Broadcast notification to a specific role (and optional branch)
     */
    public static function sendToRole(string $role, string $type, string $title, string $message, ?string $linkUrl = null, ?int $branchId = null): int {
        return self::create([
            'user_id'   => null,
            'role'      => $role,
            'branch_id' => $branchId,
            'type'      => $type,
            'title'     => $title,
            'message'   => $message,
            'link_url'  => $linkUrl
        ]);
    }

    /**
     * Send notification to a specific user
     */
    public static function sendToUser(int $userId, string $type, string $title, string $message, ?string $linkUrl = null, ?int $branchId = null): int {
        return self::create([
            'user_id'   => $userId,
            'role'      => 'all',
            'branch_id' => $branchId,
            'type'      => $type,
            'title'     => $title,
            'message'   => $message,
            'link_url'  => $linkUrl
        ]);
    }

    /**
     * Get recent notifications for a user based on their ID, role, and branch
     */
    public static function getForUser(int $userId, string $role, ?int $branchId = null, int $limit = 15): array {
        $sql = "SELECT * FROM notifications 
                WHERE (user_id = ? OR (user_id IS NULL AND (role = ? OR role = 'all')))";
        $params = [$userId, $role];

        if ($branchId) {
            $sql .= " AND (branch_id = ? OR branch_id IS NULL)";
            $params[] = $branchId;
        }

        $sql .= " ORDER BY id DESC LIMIT " . (int)$limit;
        return Database::fetchAll($sql, $params);
    }

    /**
     * Count unread notifications for a user
     */
    public static function getUnreadCount(int $userId, string $role, ?int $branchId = null): int {
        $sql = "SELECT COUNT(*) FROM notifications 
                WHERE is_read = 0 
                  AND (user_id = ? OR (user_id IS NULL AND (role = ? OR role = 'all')))";
        $params = [$userId, $role];

        if ($branchId) {
            $sql .= " AND (branch_id = ? OR branch_id IS NULL)";
            $params[] = $branchId;
        }

        return (int) Database::fetchValue($sql, $params);
    }

    /**
     * Mark a specific notification as read
     */
    public static function markAsRead(int $id): bool {
        Database::query("UPDATE notifications SET is_read = 1 WHERE id = ?", [$id]);
        return true;
    }

    /**
     * Mark all notifications as read for a user
     */
    public static function markAllAsRead(int $userId, string $role, ?int $branchId = null): bool {
        $sql = "UPDATE notifications SET is_read = 1 
                WHERE is_read = 0 
                  AND (user_id = ? OR (user_id IS NULL AND (role = ? OR role = 'all')))";
        $params = [$userId, $role];

        if ($branchId) {
            $sql .= " AND (branch_id = ? OR branch_id IS NULL)";
            $params[] = $branchId;
        }

        Database::query($sql, $params);
        return true;
    }

    /**
     * Helper to render time ago (e.g. 5m ago, 2h ago)
     */
    public static function timeAgo(string $datetime): string {
        $timestamp = strtotime($datetime);
        $diff = time() - $timestamp;

        if ($diff < 60) {
            return 'Just now';
        } elseif ($diff < 3600) {
            $m = (int)($diff / 60);
            return $m . 'm ago';
        } elseif ($diff < 86400) {
            $h = (int)($diff / 3600);
            return $h . 'h ago';
        } elseif ($diff < 604800) {
            $d = (int)($diff / 86400);
            return $d . 'd ago';
        } else {
            return date('M j', $timestamp);
        }
    }
}
