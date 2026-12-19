<?php
$pageTitle = 'Dentist Portal & Commission Summary';
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header -->
<div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Dentist Practice & Commission Overview</h2>
        <p class="text-xs text-slate-500 mt-1">Review your completed clinical procedures, total patient billings, and earned commission share.</p>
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

