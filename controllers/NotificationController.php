<?php
/**
 * SDC Dental Care Management System
 * Notification Controller
 * Handles AJAX requests for fetching notifications and updating read statuses
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/Notification.php';

class NotificationController {
    /**
     * JSON Endpoint: Fetch recent notifications and unread count
     */
    public function fetch(): void {
        Session::requireLogin();
        header('Content-Type: application/json');

        $user = Session::user();
        $userId = (int)$user['id'];
        $role = $user['role'];
        $branchId = !empty($user['branch_id']) ? (int)$user['branch_id'] : null;

        $items = Notification::getForUser($userId, $role, $branchId, 15);
        $unreadCount = Notification::getUnreadCount($userId, $role, $branchId);

        // Decorate with formatted timeAgo
        foreach ($items as &$item) {
            $item['time_ago'] = Notification::timeAgo($item['created_at']);
        }

        echo json_encode([
            'success'      => true,
            'unread_count' => $unreadCount,
            'items'        => $items
        ]);
        exit;
    }

    /**
     * Mark single notification as read
     */
    public function markRead(): void {
        Session::requireLogin();
        header('Content-Type: application/json');

        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            Notification::markAsRead($id);
        }

        echo json_encode(['success' => true]);
        exit;
    }

    /**
     * Mark all notifications as read
     */
    public function markAllRead(): void {
        Session::requireLogin();
        header('Content-Type: application/json');

        $user = Session::user();
        Notification::markAllAsRead((int)$user['id'], $user['role'], !empty($user['branch_id']) ? (int)$user['branch_id'] : null);

        echo json_encode(['success' => true]);
        exit;
    }
}
