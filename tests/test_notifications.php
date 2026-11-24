<?php
/**
 * Test Suite: Notification System & Workflow Verifications
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/User.php';

echo "--- RUNNING NOTIFICATION SYSTEM TESTS ---\n\n";

$passCount = 0;
$failCount = 0;

function assertTest(bool $condition, string $title) {
    global $passCount, $failCount;
    if ($condition) {
        echo " [PASS] $title\n";
        $passCount++;
    } else {
        echo " [FAIL] $title\n";
        $failCount++;
    }
}

try {
    // 1. Database Table Existence
    $tables = Database::fetchAll("SHOW TABLES LIKE 'notifications'");
    assertTest(!empty($tables), "Notifications table exists in database");

    // 2. Test sendToRole for Front Desk
    $notifId1 = Notification::sendToRole('front_desk', 'appointment', 'Test Online Booking', 'Patient John Doe booked for tomorrow.', '/index.php?page=appointment_view&id=1', 1);
    assertTest($notifId1 > 0, "Created notification for front_desk (ID: $notifId1)");

    // 3. Test sendToRole for Admin
    $notifId2 = Notification::sendToRole('admin', 'commission', 'Commission Split Pending', 'A new procedure was logged awaiting split approval.', '/index.php?page=appointment_view&id=1', 1);
    assertTest($notifId2 > 0, "Created notification for admin (ID: $notifId2)");

    // 4. Test sendToRole for Assistant
    $notifId3 = Notification::sendToRole('assistant', 'inventory', 'Low Stock Alert', 'Dental Bibs stock is low.', '/index.php?page=inventory', 1);
    assertTest($notifId3 > 0, "Created notification for assistant (ID: $notifId3)");

    // 5. Test sendToUser for a specific dentist user
    $dentist = Database::fetchOne("SELECT user_id FROM dentists LIMIT 1");
    $dentistUserId = $dentist ? (int)$dentist['user_id'] : 1;
    $notifId4 = Notification::sendToUser($dentistUserId, 'commission', 'Commission Approved', 'Your 30% commission was confirmed.', '/index.php?page=commissions', 1);
    assertTest($notifId4 > 0, "Created user-specific notification for dentist user $dentistUserId (ID: $notifId4)");

    // 6. Test getForUser and getUnreadCount
    $frontDeskItems = Notification::getForUser(999, 'front_desk', 1, 10);
    $frontDeskUnread = Notification::getUnreadCount(999, 'front_desk', 1);
    assertTest(count($frontDeskItems) > 0, "Front Desk retrieved notifications (Count: " . count($frontDeskItems) . ")");
    assertTest($frontDeskUnread > 0, "Front Desk has unread notifications (Unread: $frontDeskUnread)");

    // 7. Test timeAgo helper
    $justNow = Notification::timeAgo(date('Y-m-d H:i:s'));
    $tenMinsAgo = Notification::timeAgo(date('Y-m-d H:i:s', time() - 600));
    $twoHoursAgo = Notification::timeAgo(date('Y-m-d H:i:s', time() - 7200));
    assertTest($justNow === 'Just now', "timeAgo helper works for immediate events: $justNow");
    assertTest($tenMinsAgo === '10m ago', "timeAgo helper works for minutes: $tenMinsAgo");
    assertTest($twoHoursAgo === '2h ago', "timeAgo helper works for hours: $twoHoursAgo");

    // 8. Test markAsRead
    Notification::markAsRead($notifId1);
    $checkRow = Database::fetchOne("SELECT is_read FROM notifications WHERE id = ?", [$notifId1]);
    assertTest((int)$checkRow['is_read'] === 1, "Individual notification successfully marked as read");

    // 9. Test markAllAsRead
    Notification::markAllAsRead(999, 'assistant', 1);
    $assistantUnread = Notification::getUnreadCount(999, 'assistant', 1);
    assertTest($assistantUnread === 0, "markAllAsRead clears unread count for role (Unread: $assistantUnread)");

} catch (Throwable $e) {
    echo " [FATAL ERROR]: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    $failCount++;
}

echo "\n--- TEST SUMMARY ---\n";
echo "Total Passed: $passCount\n";
echo "Total Failed: $failCount\n";

if ($failCount > 0) {
    exit(1);
}
exit(0);
