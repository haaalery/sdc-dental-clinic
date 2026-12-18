<?php
$currentPage = $_GET['page'] ?? 'dashboard';
$userRole = Session::role();
?>
<!-- Mobile Sidebar Backdrop -->
<div id="mobileSidebarBackdrop" onclick="toggleMobileSidebar(false)" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 hidden md:hidden"></div>

<aside id="appSidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-white text-slate-600 flex flex-col flex-shrink-0 border-r border-slate-200 select-none transform -translate-x-full transition-transform duration-200 ease-out md:static md:translate-x-0 md:z-auto font-sans">
    <!-- Brand / Logo Area -->
    <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-white">
        <div class="flex items-center space-x-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center p-1.5 shadow-xs flex-shrink-0">
                <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="SDC Dental Care" class="w-full h-full object-contain">
            </div>
            <div class="min-w-0">
                <h1 class="font-extrabold text-slate-900 tracking-tight text-sm leading-tight">SDC DENTAL</h1>
                <p class="text-[10px] text-slate-400 font-semibold tracking-wider uppercase">Care Management</p>
            </div>
        </div>
        <button type="button" onclick="toggleMobileSidebar(false)" class="md:hidden p-1.5 text-slate-400 hover:text-slate-700 rounded-lg" aria-label="Close Menu">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>

    <!-- Navigation Links -->
    <nav class="flex-1 px-3 py-5 space-y-1 overflow-y-auto text-xs">
        <div class="px-3 pb-1.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Main Menu</div>

        <!-- Dashboard -->
        <?php if ($userRole === 'admin' || $userRole === 'front_desk'): ?>
            <a href="<?= BASE_URL ?>/index.php?page=dashboard" 
               class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= $currentPage === 'dashboard' ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                <i data-lucide="layout-dashboard" class="w-4 h-4 <?= $currentPage === 'dashboard' ? 'text-white' : 'text-slate-400' ?>"></i>
                <span>Executive Dashboard</span>
            </a>
        <?php endif; ?>

        <?php if ($userRole === 'dentist'): ?>
            <a href="<?= BASE_URL ?>/index.php?page=dentist_dashboard" 
               class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= $currentPage === 'dentist_dashboard' ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                <i data-lucide="stethoscope" class="w-4 h-4 <?= $currentPage === 'dentist_dashboard' ? 'text-white' : 'text-slate-400' ?>"></i>
                <span>Dentist Portal</span>
            </a>
        <?php endif; ?>

        <!-- Appointments & Scheduling -->
        <a href="<?= BASE_URL ?>/index.php?page=appointments" 
           class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= in_array($currentPage, ['appointments', 'appointment_create', 'appointment_view']) ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
            <i data-lucide="calendar" class="w-4 h-4 <?= in_array($currentPage, ['appointments', 'appointment_create', 'appointment_view']) ? 'text-white' : 'text-slate-400' ?>"></i>
            <span>Appointments</span>
        </a>

        <?php if ($userRole !== 'assistant'): ?>
            <!-- Patients EMR (Includes Occupation & X-rays) -->
            <a href="<?= BASE_URL ?>/index.php?page=patients" 
               class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= in_array($currentPage, ['patients', 'patient_create', 'patient_view']) ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                <i data-lucide="users" class="w-4 h-4 <?= in_array($currentPage, ['patients', 'patient_create', 'patient_view']) ? 'text-white' : 'text-slate-400' ?>"></i>
                <span>Patients & EMR</span>
            </a>

            <!-- Clinical Treatments & Commission Rates -->
            <a href="<?= BASE_URL ?>/index.php?page=treatments" 
               class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= $currentPage === 'treatments' ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                <i data-lucide="clipboard-list" class="w-4 h-4 <?= $currentPage === 'treatments' ? 'text-white' : 'text-slate-400' ?>"></i>
                <span>Treatments Catalog</span>
            </a>
        <?php endif; ?>

        <!-- Billing, Balances & Receipts -->
        <?php if (in_array($userRole, ['admin', 'front_desk'])): ?>
            <div class="pt-4 px-3 pb-1.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Financials</div>

            <a href="<?= BASE_URL ?>/index.php?page=billing" 
               class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= in_array($currentPage, ['billing', 'invoice_view', 'receipt']) ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                <i data-lucide="receipt" class="w-4 h-4 <?= in_array($currentPage, ['billing', 'invoice_view', 'receipt']) ? 'text-white' : 'text-slate-400' ?>"></i>
                <span>Billing & Receipts</span>
            </a>

            <!-- Daily Expenses -->
            <a href="<?= BASE_URL ?>/index.php?page=expenses" 
               class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= $currentPage === 'expenses' ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                <i data-lucide="wallet" class="w-4 h-4 <?= $currentPage === 'expenses' ? 'text-white' : 'text-slate-400' ?>"></i>
                <span>Daily Expenses</span>
            </a>
        <?php endif; ?>

        <!-- Dental Supplies, Tools & Materials (Assistant & Admin Only — Excluded from Dentists) -->
        <?php if (in_array($userRole, ['assistant', 'admin'])): ?>
            <div class="pt-4 px-3 pb-1.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Inventory</div>

            <a href="<?= BASE_URL ?>/index.php?page=inventory" 
               class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= $currentPage === 'inventory' ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                <i data-lucide="package" class="w-4 h-4 <?= $currentPage === 'inventory' ? 'text-white' : 'text-slate-400' ?>"></i>
                <span>Inventory, Tools &amp; Materials</span>
            </a>
        <?php endif; ?>

        <!-- Commission Reports (Admin & Dentists) -->
        <?php if (in_array($userRole, ['admin', 'dentist'])): ?>
            <div class="pt-4 px-3 pb-1.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Reports</div>

            <a href="<?= BASE_URL ?>/index.php?page=commissions" 
               class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= $currentPage === 'commissions' ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                <i data-lucide="percent" class="w-4 h-4 <?= $currentPage === 'commissions' ? 'text-white' : 'text-slate-400' ?>"></i>
                <span>Commission Splits</span>
            </a>

            <?php if ($userRole === 'admin'): ?>
                <a href="<?= BASE_URL ?>/index.php?page=dentist_rates" 
                   class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= $currentPage === 'dentist_rates' ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                    <i data-lucide="sliders-horizontal" class="w-4 h-4 <?= $currentPage === 'dentist_rates' ? 'text-white' : 'text-slate-400' ?>"></i>
                    <span>Dentists &amp; Rates</span>
                </a>

                <div class="pt-4 px-3 pb-1.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Administration</div>

                <a href="<?= BASE_URL ?>/index.php?page=admin_doctors" 
                   class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= $currentPage === 'admin_doctors' ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                    <i data-lucide="user-plus" class="w-4 h-4 <?= $currentPage === 'admin_doctors' ? 'text-white' : 'text-slate-400' ?>"></i>
                    <span>Register / Add Doctor</span>
                </a>

                <a href="<?= BASE_URL ?>/index.php?page=admin_staff" 
                   class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= $currentPage === 'admin_staff' ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                    <i data-lucide="users" class="w-4 h-4 <?= $currentPage === 'admin_staff' ? 'text-white' : 'text-slate-400' ?>"></i>
                    <span>Register / Add Staff</span>
                </a>

                <a href="<?= BASE_URL ?>/index.php?page=admin_branches" 
                   class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium transition <?= $currentPage === 'admin_branches' ? 'bg-slate-900 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                    <i data-lucide="building-2" class="w-4 h-4 <?= $currentPage === 'admin_branches' ? 'text-white' : 'text-slate-400' ?>"></i>
                    <span>Clinic Branches</span>
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <!-- External Public Landing Link -->
        <div class="pt-4 px-3 pb-1.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Public Site</div>
        <a href="<?= BASE_URL ?>/index.php" target="_blank" 
           class="flex items-center space-x-3 px-3 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition">
            <i data-lucide="globe" class="w-4 h-4 text-slate-400"></i>
            <span>Public Clinic Website</span>
        </a>
    </nav>

    <!-- User Profile & Branch Card at Bottom -->
    <div class="p-3.5 border-t border-slate-200 bg-slate-50/70">
        <div class="flex items-center space-x-3">
            <a href="<?= BASE_URL ?>/index.php?page=profile" title="My Profile & Avatar" class="flex items-center space-x-3 flex-1 min-w-0 group">
                <?php if (!empty($currentUser['avatar_path'])): ?>
                    <img src="<?= BASE_URL ?>/<?= htmlspecialchars($currentUser['avatar_path']) ?>" alt="Avatar"
                         class="w-8 h-8 rounded-full object-cover border border-slate-300 flex-shrink-0 group-hover:ring-2 group-hover:ring-slate-400 transition">
                <?php else: ?>
                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-xs border border-slate-300 flex-shrink-0 group-hover:bg-slate-900 group-hover:text-white transition">
                        <?= strtoupper(substr($currentUser['full_name'] ?? 'U', 0, 1)) ?>
                    </div>
                <?php endif; ?>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-semibold text-slate-900 truncate group-hover:underline"><?= htmlspecialchars($currentUser['full_name'] ?? 'User') ?></p>
                    <p class="text-[10px] text-slate-500 capitalize truncate"><?= htmlspecialchars(str_replace('_', ' ', $currentUser['role'] ?? 'Staff')) ?></p>
                </div>
            </a>
            <a href="<?= BASE_URL ?>/index.php?page=logout" title="Sign Out" class="text-slate-400 hover:text-rose-600 transition p-1">
                <i data-lucide="log-out" class="w-4 h-4"></i>
            </a>
        </div>
    </div>
</aside>
