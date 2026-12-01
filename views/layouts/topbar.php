<?php
require_once __DIR__ . '/../../models/Notification.php';
$currentUser = Session::user();
$allBranches = User::getAllBranches();
$activeBranchId = $_GET['branch_id'] ?? $currentUser['branch_id'] ?? null;

$unreadNotifCount = 0;
$initialNotifs = [];
if ($currentUser) {
    $unreadNotifCount = Notification::getUnreadCount((int)$currentUser['id'], $currentUser['role'], !empty($currentUser['branch_id']) ? (int)$currentUser['branch_id'] : null);
    $initialNotifs = Notification::getForUser((int)$currentUser['id'], $currentUser['role'], !empty($currentUser['branch_id']) ? (int)$currentUser['branch_id'] : null, 10);
}
?>
<header class="bg-white border-b border-slate-200 px-3 sm:px-6 py-3 sm:py-3.5 flex items-center justify-between gap-2 sticky top-0 z-20 shadow-xs">
    <!-- Left Section: Mobile Toggle & Branch Indicator -->
    <div class="flex items-center space-x-2 sm:space-x-4 min-w-0">
        <!-- Mobile Hamburger Menu Button -->
        <button type="button" onclick="toggleMobileSidebar()" 
                class="md:hidden p-2 -ml-1 text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-xl transition cursor-pointer flex-shrink-0"
                aria-label="Open Navigation Menu" title="Menu">
            <i data-lucide="menu" class="w-5 h-5"></i>
        </button>

        <!-- Branch Selector (Admin can switch between branches; others see their branch) -->
        <?php if ($currentUser['role'] === 'admin'): ?>
            <form method="GET" action="<?= BASE_URL ?>/index.php" class="flex items-center min-w-0">
                <input type="hidden" name="page" value="<?= htmlspecialchars($_GET['page'] ?? 'dashboard') ?>">
                <div class="flex items-center space-x-1.5 bg-slate-50 border border-slate-200 rounded-lg px-2 sm:px-2.5 py-1.5 text-xs text-slate-700 max-w-[145px] sm:max-w-none">
                    <i data-lucide="building-2" class="w-3.5 h-3.5 text-teal-600 flex-shrink-0"></i>
                    <select name="branch_id" onchange="this.form.submit()" class="bg-transparent font-medium focus:outline-hidden cursor-pointer truncate max-w-full">
                        <option value="">All SDC Branches (Consolidated)</option>
                        <?php foreach ($allBranches as $b): ?>
                            <option value="<?= $b['id'] ?>" <?= ($activeBranchId == $b['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($b['branch_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        <?php else: ?>
            <div class="flex items-center space-x-1.5 text-xs font-semibold text-slate-700 bg-slate-100 px-2.5 sm:px-3 py-1.5 rounded-lg border border-slate-200 max-w-[145px] sm:max-w-none">
                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-teal-600 flex-shrink-0"></i>
                <span class="truncate"><?= htmlspecialchars($currentUser['branch_name'] ?? 'Main Clinic') ?></span>
            </div>
        <?php endif; ?>

        <div class="hidden lg:flex items-center space-x-1 text-xs text-slate-400">
            <span>•</span>
            <i data-lucide="clock" class="w-3.5 h-3.5 ml-1 text-slate-400"></i>
            <span><?= date('l, F j, Y') ?></span>
        </div>
    </div>

    <!-- Right Section: Quick Action Buttons & Profile -->
    <div class="flex items-center space-x-1.5 sm:space-x-3 flex-shrink-0">
        <!-- Quick Appointment Button — hidden for dentist/assistant (they don't schedule) -->
        <?php if (in_array($currentUser['role'], ['admin', 'front_desk'])): ?>
        <a href="<?= BASE_URL ?>/index.php?page=appointment_create" title="New Appointment" aria-label="New Appointment"
           class="inline-flex items-center space-x-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-2.5 sm:px-3 py-2 rounded-lg shadow-xs transition whitespace-nowrap">
            <i data-lucide="plus" class="w-3.5 h-3.5 flex-shrink-0"></i>
            <span class="hidden sm:inline">New Appointment</span>
        </a>

        <!-- Quick Patient Button -->
        <a href="<?= BASE_URL ?>/index.php?page=patient_create" title="Register Patient" aria-label="Register Patient"
           class="inline-flex items-center space-x-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-2.5 sm:px-3 py-2 rounded-lg border border-slate-200 transition whitespace-nowrap">
            <i data-lucide="user-plus" class="w-3.5 h-3.5 text-slate-500 flex-shrink-0"></i>
            <span class="hidden sm:inline">Register Patient</span>
        </a>
        <?php endif; ?>

        <!-- Notification Bell & Drawer -->
        <div class="relative" id="notifContainer">
            <button id="notifBellBtn" type="button" onclick="toggleNotificationDropdown(event)" 
                    class="relative p-2 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-xl transition cursor-pointer"
                    title="Notifications" aria-label="Notifications">
                <i data-lucide="bell" class="w-4 h-4 sm:w-4.5 sm:h-4.5"></i>
                <span id="notifBadge" 
                      class="<?= ($unreadNotifCount > 0) ? 'flex' : 'hidden' ?> absolute -top-1 -right-1 h-4 min-w-[16px] px-1 items-center justify-center rounded-full bg-rose-500 text-[9px] font-bold text-white ring-2 ring-white"
                      style="<?= ($unreadNotifCount > 0) ? 'display: flex;' : 'display: none;' ?>">
                    <?= $unreadNotifCount > 99 ? '99+' : $unreadNotifCount ?>
                </span>
            </button>

            <!-- Notifications Dropdown Menu -->
            <div id="notifDropdown" class="hidden absolute right-0 top-full mt-2 w-[calc(100vw-1.5rem)] max-w-sm sm:w-96 bg-white rounded-2xl shadow-xl border border-slate-200 z-50 overflow-hidden animate-fade">
                <!-- Header -->
                <div class="px-4 py-3 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="text-xs font-bold text-slate-800 uppercase tracking-wider">Notifications</span>
                        <span id="notifHeaderCount" class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-slate-200 text-slate-700"><?= $unreadNotifCount ?></span>
                    </div>
                    <button type="button" onclick="markAllNotificationsRead(event)" class="text-[11px] font-semibold text-teal-600 hover:text-teal-700 hover:underline">
                        Mark all as read
                    </button>
                </div>

                <!-- Notifications List -->
                <div id="notifList" class="divide-y divide-slate-100 max-h-[360px] overflow-y-auto">
                    <?php if (empty($initialNotifs)): ?>
                        <div id="notifEmpty" class="py-10 px-4 text-center text-slate-400 text-xs flex flex-col items-center justify-center space-y-2">
                            <i data-lucide="bell-off" class="w-8 h-8 text-slate-300 stroke-[1.5]"></i>
                            <span class="font-medium">You're all caught up!</span>
                            <span class="text-[11px] text-slate-400">No recent notifications to display.</span>
                        </div>
                    <?php else: ?>
                        <?php foreach ($initialNotifs as $notifItem): 
                            $isItemUnread = ((int)$notifItem['is_read'] === 0);
                            $notifIcon = 'bell';
                            $notifColor = 'text-blue-600 bg-blue-50';
                            if ($notifItem['type'] === 'appointment') {
                                $notifIcon = 'calendar';
                                $notifColor = 'text-teal-600 bg-teal-50';
                            } elseif ($notifItem['type'] === 'billing') {
                                $notifIcon = 'receipt';
                                $notifColor = 'text-emerald-600 bg-emerald-50';
                            } elseif ($notifItem['type'] === 'commission') {
                                $notifIcon = 'badge-percent';
                                $notifColor = 'text-purple-600 bg-purple-50';
                            } elseif ($notifItem['type'] === 'inventory') {
                                $notifIcon = 'alert-triangle';
                                $notifColor = 'text-amber-600 bg-amber-50';
                            }
                            $itemLink = !empty($notifItem['link_url']) ? htmlspecialchars($notifItem['link_url']) : '';
                        ?>
                            <div onclick="handleNotificationClick(<?= (int)$notifItem['id'] ?>, '<?= addslashes($itemLink) ?>', event)" 
                                 class="p-3.5 hover:bg-slate-50 transition cursor-pointer flex items-start space-x-3 <?= $isItemUnread ? 'bg-sky-50/40' : '' ?>">
                                <div class="p-2 rounded-xl <?= $notifColor ?> shrink-0 mt-0.5">
                                    <i data-lucide="<?= $notifIcon ?>" class="w-4 h-4"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between">
                                        <h4 class="text-xs font-bold text-slate-800 truncate <?= $isItemUnread ? 'text-slate-900' : 'text-slate-700' ?>"><?= htmlspecialchars($notifItem['title']) ?></h4>
                                        <span class="text-[10px] text-slate-400 ml-2 whitespace-nowrap"><?= Notification::timeAgo($notifItem['created_at']) ?></span>
                                    </div>
                                    <p class="text-xs text-slate-600 mt-0.5 line-clamp-2 leading-relaxed"><?= htmlspecialchars($notifItem['message']) ?></p>
                                </div>
                                <?php if ($isItemUnread): ?>
                                    <span class="w-2 h-2 rounded-full bg-teal-500 shrink-0 mt-2"></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Footer -->
                <div class="px-4 py-2 bg-slate-50 border-t border-slate-100 text-center">
                    <span class="text-[10px] text-slate-400">Updates automatically in real time</span>
                </div>
            </div>
        </div>

        <script>
            function toggleMobileSidebar(forceOpen) {
                var sidebar = document.getElementById('appSidebar');
                var backdrop = document.getElementById('mobileSidebarBackdrop');
                if (!sidebar) return;
                var isClosed = sidebar.classList.contains('-translate-x-full');
                var shouldOpen = (typeof forceOpen === 'boolean') ? forceOpen : isClosed;
                if (shouldOpen) {
                    sidebar.classList.remove('-translate-x-full');
                    if (backdrop) backdrop.classList.remove('hidden');
                    document.body.style.overflow = 'hidden';
                } else {
                    sidebar.classList.add('-translate-x-full');
                    if (backdrop) backdrop.classList.add('hidden');
                    document.body.style.overflow = '';
                }
            }

            function toggleNotificationDropdown(e) {
                if (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                var dropdown = document.getElementById('notifDropdown');
                if (!dropdown) return;
                var isHidden = dropdown.classList.contains('hidden');
                if (isHidden) {
                    dropdown.classList.remove('hidden');
                    if (typeof loadNotifications === 'function') {
                        loadNotifications();
                    }
                } else {
                    dropdown.classList.add('hidden');
                }
            }
        </script>

        <!-- User Avatar & Role Link to Profile -->
        <a href="<?= BASE_URL ?>/index.php?page=profile" title="My Profile & Avatar"
           class="flex items-center space-x-2 pl-2 border-l border-slate-200 text-xs group">
            <?php if (!empty($currentUser['avatar_path'])): ?>
                <img src="<?= BASE_URL ?>/<?= htmlspecialchars($currentUser['avatar_path']) ?>" alt="Avatar"
                     class="w-7 h-7 rounded-full object-cover border border-slate-300 group-hover:ring-2 group-hover:ring-slate-400 transition">
            <?php else: ?>
                <span class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-[11px] border border-slate-300 group-hover:bg-slate-900 group-hover:text-white transition">
                    <?= strtoupper(substr($currentUser['full_name'] ?? 'U', 0, 1)) ?>
                </span>
            <?php endif; ?>
            <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full font-medium bg-slate-100 text-slate-700 border border-slate-200 capitalize text-[11px] group-hover:bg-slate-200 transition">
                <?= htmlspecialchars(str_replace('_', ' ', $currentUser['role'])) ?>
            </span>
        </a>
    </div>
</header>

