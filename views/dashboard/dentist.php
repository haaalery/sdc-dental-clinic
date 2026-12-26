<?php
$pageTitle = 'Dentist Portal & Commission Summary';
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Dentist Practice &amp; Commission Overview</h2>
        <p class="text-xs text-slate-500 mt-1">Quick snapshot of your assigned appointments, patients, treatment catalog, and commission splits.</p>
    </div>
</div>

<?php
$assignedCount = count($assignedAppointments ?? []);
$inProgressCount = count(array_filter($assignedAppointments ?? [], fn($a) => ($a['status'] ?? '') === 'in_progress'));
$activeCatalogCount = (int)($catalogStats['active_count'] ?? 0);
$pendingCatalogCount = (int)($catalogStats['pending_count'] ?? 0);
?>

<!-- Quick Tab Snapshot Cards (4 Dentist Tabs) -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <!-- 1. Appointments -->
    <a href="<?= BASE_URL ?>/index.php?page=appointments" class="group bg-white rounded-2xl p-4 border border-slate-200 hover:border-teal-400 shadow-xs transition block">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 group-hover:text-teal-700">Appointments</span>
            <div class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                <i data-lucide="calendar-clock" class="w-4 h-4"></i>
            </div>
        </div>
        <div class="mt-2.5 flex items-baseline justify-between">
            <h3 class="text-2xl font-extrabold text-slate-900"><?= $assignedCount ?></h3>
            <span class="text-[11px] font-semibold text-teal-700 group-hover:underline">View All &rarr;</span>
        </div>
        <p class="text-[11px] text-slate-500 mt-1">
            <?= $inProgressCount > 0 ? "<span class='text-purple-700 font-semibold'>{$inProgressCount} in progress</span> &bull; " : '' ?><?= count($myAppointments ?? []) ?> scheduled today
        </p>
    </a>

    <!-- 2. Patients & EMR -->
    <a href="<?= BASE_URL ?>/index.php?page=patients" class="group bg-white rounded-2xl p-4 border border-slate-200 hover:border-indigo-400 shadow-xs transition block">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 group-hover:text-indigo-700">Patients &amp; EMR</span>
            <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <i data-lucide="users" class="w-4 h-4"></i>
            </div>
        </div>
        <div class="mt-2.5 flex items-baseline justify-between">
            <h3 class="text-2xl font-extrabold text-slate-900"><?= (int)($myPatientCount ?? 0) ?></h3>
            <span class="text-[11px] font-semibold text-indigo-700 group-hover:underline">Directory &rarr;</span>
        </div>
        <p class="text-[11px] text-slate-500 mt-1">Assigned &amp; catered patient records</p>
    </a>

    <!-- 3. Treatments Catalog -->
    <a href="<?= BASE_URL ?>/index.php?page=treatments" class="group bg-white rounded-2xl p-4 border border-slate-200 hover:border-cyan-400 shadow-xs transition block">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 group-hover:text-cyan-700">Treatments Catalog</span>
            <div class="w-8 h-8 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                <i data-lucide="stethoscope" class="w-4 h-4"></i>
            </div>
        </div>
        <div class="mt-2.5 flex items-baseline justify-between">
            <h3 class="text-2xl font-extrabold text-slate-900"><?= $activeCatalogCount ?></h3>
            <span class="text-[11px] font-semibold text-cyan-700 group-hover:underline">Browse &rarr;</span>
        </div>
        <p class="text-[11px] text-slate-500 mt-1">
            Active procedures<?= $pendingCatalogCount > 0 ? " &bull; <span class='text-amber-600 font-semibold'>{$pendingCatalogCount} pending</span>" : '' ?>
        </p>
    </a>

    <!-- 4. Commission Splits -->
    <a href="<?= BASE_URL ?>/index.php?page=commissions" class="group bg-white rounded-2xl p-4 border border-slate-200 hover:border-emerald-400 shadow-xs transition block">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 group-hover:text-emerald-700">Commission Splits</span>
            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i data-lucide="percent" class="w-4 h-4"></i>
            </div>
        </div>
        <div class="mt-2.5 flex items-baseline justify-between">
            <h3 class="text-xl font-extrabold text-emerald-700"><?= APP_CURRENCY ?><?= number_format($commissions['total_commission'], 2) ?></h3>
            <span class="text-[11px] font-semibold text-emerald-700 group-hover:underline">Ledger &rarr;</span>
        </div>
        <p class="text-[11px] text-slate-500 mt-1">
            <?= !empty($commissions['pending_commission']) ? APP_CURRENCY . number_format($commissions['pending_commission'], 2) . ' pending review' : 'Confirmed doctor payouts' ?>
        </p>
    </a>
</div>

<!-- ASAP Assigned Appointments Queue & Recent Patients -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Left 2/3: Assigned & Upcoming Appointments -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900 flex items-center space-x-2">
                    <i data-lucide="bell-ring" class="w-4 h-4 text-teal-600"></i>
                    <span>My Assigned &amp; Upcoming Appointments</span>
                </h3>
                <p class="text-xs text-slate-500">Patients currently assigned to you — open a case directly to chart or start treatment.</p>
            </div>
            <a href="<?= BASE_URL ?>/index.php?page=appointments" class="text-xs font-semibold text-teal-700 hover:underline whitespace-nowrap">
                All Appointments &rarr;
            </a>
        </div>

        <div class="divide-y divide-slate-100">
            <?php if (empty($assignedAppointments)): ?>
                <div class="p-8 text-center text-xs text-slate-400 italic">
                    No active or upcoming appointments assigned to you right now.
                </div>
            <?php else: ?>
                <?php foreach ($assignedAppointments as $apt):
                    $st = $apt['status'] ?? 'confirmed';
                    $badgeCls = 'bg-sky-50 text-sky-700 border-sky-200';
                    if ($st === 'in_progress') $badgeCls = 'bg-purple-50 text-purple-700 border-purple-200';
                    elseif ($st === 'pending_confirmation') $badgeCls = 'bg-amber-50 text-amber-700 border-amber-200';
                ?>
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/80 transition">
                        <div class="min-w-0">
                            <div class="flex items-center flex-wrap gap-2">
                                <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars($apt['patient_name']) ?></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border <?= $badgeCls ?>">
                                    <?= htmlspecialchars(str_replace('_', ' ', $st)) ?>
                                </span>
                                <span class="font-mono text-[10px] text-slate-400"><?= htmlspecialchars($apt['appointment_code']) ?></span>
                            </div>
                            <p class="text-xs text-slate-600 mt-0.5 truncate">
                                <?= htmlspecialchars($apt['dental_concern'] ?: 'General dental consultation') ?>
                            </p>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                <?= date('M d, Y', strtotime($apt['appointment_date'])) ?> at <?= date('g:i A', strtotime($apt['appointment_time'])) ?>
                                <?php if (!empty($apt['branch_name'])): ?>
                                    &bull; <?= htmlspecialchars($apt['branch_name']) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <a href="<?= BASE_URL ?>/index.php?page=appointment_view&id=<?= (int)$apt['id'] ?>"
                           class="inline-flex items-center justify-center space-x-1.5 px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl shadow-xs transition shrink-0">
                            <span>Open Case</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right 1/3: My Recent Patients -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900">My Recent Patients</h3>
                <p class="text-xs text-slate-500">Quick EMR lookup</p>
            </div>
            <a href="<?= BASE_URL ?>/index.php?page=patients" class="text-xs font-semibold text-indigo-700 hover:underline whitespace-nowrap">
                All &rarr;
            </a>
        </div>
        <div class="divide-y divide-slate-100">
            <?php if (empty($myRecentPatients)): ?>
                <div class="p-8 text-center text-xs text-slate-400 italic">
                    No patient records assigned yet.
                </div>
            <?php else: ?>
                <?php foreach ($myRecentPatients as $pat): ?>
                    <a href="<?= BASE_URL ?>/index.php?page=patient_view&id=<?= (int)$pat['id'] ?>"
                       class="p-3.5 flex items-center justify-between gap-2 hover:bg-slate-50 transition block">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 truncate"><?= htmlspecialchars($pat['first_name'] . ' ' . $pat['last_name']) ?></p>
                            <p class="text-[11px] text-slate-400 font-mono">
                                <?= htmlspecialchars($pat['patient_code']) ?> &bull; <?= date('M d', strtotime($pat['last_visit'])) ?>
                            </p>
                        </div>
                        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Dentist Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-8">
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Confirmed Doctor Payouts</span>
            <div class="w-9 h-9 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                <i data-lucide="award" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="mt-3">
            <h3 class="text-2xl font-extrabold text-teal-700">
                <?= APP_CURRENCY ?><?= number_format($commissions['total_commission'], 2) ?>
            </h3>
            <p class="text-xs text-slate-400 mt-1">
                Confirmed by Admin
                <?php if (!empty($commissions['pending_commission'])): ?>
                    • <span class="text-amber-600 font-semibold"><?= APP_CURRENCY ?><?= number_format($commissions['pending_commission'], 2) ?> pending review</span>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Treatment Billings</span>
            <div class="w-9 h-9 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                <i data-lucide="clipboard-check" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="mt-3">
            <h3 class="text-2xl font-extrabold text-slate-900">
                <?= APP_CURRENCY ?><?= number_format($commissions['total_revenue'], 2) ?>
            </h3>
            <p class="text-xs text-slate-400 mt-1">Across all performed cases</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Clinic Retention Share</span>
            <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                <i data-lucide="building" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="mt-3">
            <h3 class="text-2xl font-extrabold text-slate-700">
                <?= APP_CURRENCY ?><?= number_format($commissions['total_clinic_share'], 2) ?>
            </h3>
            <p class="text-xs text-slate-400 mt-1">Retained by clinic</p>
        </div>
    </div>
</div>

<!-- Successful Patients Catered (Day / Week / Month / Year) -->
<div class="mb-8 bg-white rounded-2xl border border-slate-200 shadow-xs p-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
        <div class="flex items-center space-x-2">
            <i data-lucide="user-check" class="w-4 h-4 text-emerald-600"></i>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">My Successful Patients Catered (Completed Visits)</h3>
        </div>
        <span class="text-[11px] text-slate-500">Day · Week · Month · Year</span>
    </div>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-600">Today</span>
            <span class="font-mono text-xl font-extrabold text-slate-900"><?= (int)($patientStats['day'] ?? 0) ?></span>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-600">This Week</span>
            <span class="font-mono text-xl font-extrabold text-slate-900"><?= (int)($patientStats['week'] ?? 0) ?></span>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-600">This Month</span>
            <span class="font-mono text-xl font-extrabold text-slate-900"><?= (int)($patientStats['month'] ?? 0) ?></span>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-600">This Year</span>
            <span class="font-mono text-xl font-extrabold text-slate-900"><?= (int)($patientStats['year'] ?? 0) ?></span>
        </div>
    </div>
</div>

<!-- Performed Treatments & Commission Log -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden mb-8">
    <div class="p-6 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h3 class="text-base font-bold text-slate-900">My Performed Treatments & Split Computations</h3>
            <p class="text-xs text-slate-500">Itemized ledger of procedures, split percentages, and transparent math breakdown.</p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                    <th class="py-3 px-4 whitespace-nowrap">Date</th>
                    <th class="py-3 px-4 whitespace-nowrap">Patient</th>
                    <th class="py-3 px-4 whitespace-nowrap">Treatment / Procedure</th>
                    <th class="py-3 px-4 text-right whitespace-nowrap">Fee</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Split %</th>
                    <th class="py-3 px-4 text-right whitespace-nowrap">My Share</th>
                    <th class="py-3 px-4 text-right whitespace-nowrap">Clinic Share</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                <?php if (empty($commissions['records'])): ?>
                    <tr>
                        <td colspan="8" class="text-center py-8 text-slate-400 italic">No treatments recorded yet this month.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($commissions['records'] as $rec): 
                        $cStatus = $rec['commission_status'] ?? 'awaiting_payment';
                        $isApproved = ($cStatus === 'approved' || $cStatus === 'confirmed');
                        $isToRelease = ($cStatus === 'to_release');
                    ?>
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-4 font-mono whitespace-nowrap"><?= date('M d, Y', strtotime($rec['appointment_date'])) ?></td>
                            <td class="py-3 px-4 font-medium text-slate-900 min-w-[130px]"><?= htmlspecialchars($rec['first_name'] . ' ' . $rec['last_name']) ?></td>
                            <td class="py-3 px-4 min-w-[160px]">
                                <span class="font-semibold text-slate-800 block"><?= htmlspecialchars($rec['treatment_name']) ?></span>
                                <span class="text-[10px] text-slate-400 block"><?= htmlspecialchars($rec['category']) ?></span>
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-semibold whitespace-nowrap"><?= APP_CURRENCY ?><?= number_format($rec['actual_price'], 2) ?></td>
                            
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <?php if ($isApproved): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                        <i data-lucide="check-circle" class="w-3 h-3 mr-1"></i> Approved (<?= (int)$rec['commission_rate'] ?>%)
                                    </span>
                                <?php elseif ($isToRelease): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">
                                        <i data-lucide="clock" class="w-3 h-3 mr-1"></i> To Release (Awaiting Approval)
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-500 border border-slate-200 whitespace-nowrap">
                                        <i data-lucide="lock" class="w-3 h-3 mr-1"></i> Awaiting Payment
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td class="py-3 px-4 text-right font-mono font-bold whitespace-nowrap">
                                <?php if ($isApproved): ?>
                                    <span class="text-teal-700"><?= APP_CURRENCY ?><?= number_format($rec['dentist_commission_amount'], 2) ?></span>
                                <?php elseif ($isToRelease): ?>
                                    <span class="text-amber-700"><?= APP_CURRENCY ?><?= number_format($rec['dentist_commission_amount'], 2) ?></span>
                                <?php else: ?>
                                    <span class="text-slate-400 italic text-[11px] font-normal">Locked until paid</span>
                                <?php endif; ?>
                            </td>

                            <td class="py-3 px-4 text-right font-mono text-slate-500 whitespace-nowrap">
                                <?php if ($isApproved): ?>
                                    <?= APP_CURRENCY ?><?= number_format($rec['clinic_share_amount'], 2) ?>
                                <?php else: ?>
                                    <span class="text-slate-400 italic text-[11px] font-normal">Pending Approval</span>
                                <?php endif; ?>
                            </td>

                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <?php if ($isApproved || $isToRelease): ?>
                                    <button onclick="openTreatmentFormulaModal('<?= addslashes(htmlspecialchars($rec['treatment_name'])) ?>', '<?= addslashes(htmlspecialchars($rec['dentist_name'])) ?>', <?= (float)$rec['actual_price'] ?>, <?= (float)$rec['commission_rate'] ?>, <?= (float)$rec['dentist_commission_amount'] ?>, <?= (float)$rec['clinic_share_amount'] ?>)" 
                                            class="inline-flex items-center space-x-1 px-2.5 py-1 bg-slate-100 hover:bg-teal-50 hover:text-teal-700 text-slate-600 text-[10px] font-semibold rounded-lg border border-slate-200 whitespace-nowrap transition">
                                        <i data-lucide="calculator" class="w-3 h-3"></i>
                                        <span>Formula</span>
                                    </button>
                                <?php else: ?>
                                    <span class="text-slate-400 text-[10px] italic">Unpaid</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

