<?php
$pageTitle = 'Dentists & Commission Rates';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Dentists &amp; Per-Treatment Commission Rates</h2>
        <p class="text-xs text-slate-500 mt-1">Select a dentist to set their base commission percentage and assign custom rates per treatment.</p>
    </div>
    <a href="<?= BASE_URL ?>/index.php?page=commissions"
       class="inline-flex items-center space-x-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-4 py-2.5 rounded-xl border border-slate-200 transition">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span>Back to Commission Splits</span>
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    <!-- Left Column: Dentist List -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden self-start">
        <div class="px-4 py-3.5 bg-slate-50 border-b border-slate-200">
            <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Clinic Dentists</h3>
        </div>
        <div class="divide-y divide-slate-100">
            <?php foreach ($dentists as $d):
                $isActiveDoc = ((int)$d['dentist_id'] === (int)$selectedDentistId);
            ?>
                <a href="<?= BASE_URL ?>/index.php?page=dentist_rates&dentist_id=<?= (int)$d['dentist_id'] ?>"
                   class="block px-4 py-3.5 transition <?= $isActiveDoc ? 'bg-slate-900 text-white' : 'hover:bg-slate-50 text-slate-800' ?>">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold truncate"><?= htmlspecialchars($d['full_name']) ?></span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $isActiveDoc ? 'bg-white/20 text-white' : 'bg-teal-50 text-teal-700 border border-teal-200' ?>">
                            <?= (int)$d['default_commission_rate'] ?>% Base
                        </span>
                    </div>
                    <span class="text-[10px] block mt-0.5 truncate <?= $isActiveDoc ? 'text-slate-300' : 'text-slate-400' ?>">
                        <?= htmlspecialchars($d['specialization'] ?? 'General Dentistry') ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Right 3 Columns: Selected Dentist Rate Matrix -->
    <div class="lg:col-span-3">
        <?php if (!$selectedDentist): ?>
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs text-slate-400">
                No active dentists found.
            </div>
        <?php else: ?>
            <form action="<?= BASE_URL ?>/index.php?page=dentist_rates_save" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <input type="hidden" name="dentist_id" value="<?= (int)$selectedDentist['dentist_id'] ?>">

                <!-- Dentist Header & Base Rate -->
                <div class="p-5 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900"><?= htmlspecialchars($selectedDentist['full_name']) ?></h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            <?= htmlspecialchars($selectedDentist['specialization'] ?? 'General Dentistry') ?>
                            <?php if (!empty($categoryRules)): ?>
                                • Category Rules:
                                <?php
                                $ruleLabels = [];
                                foreach ($categoryRules as $cr) {
                                    $ruleLabels[] = htmlspecialchars($cr['category']) . ' (' . (int)$cr['commission_rate'] . '%)';
                                }
                                echo implode(', ', $ruleLabels);
                                ?>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="flex items-center space-x-3">
                        <label class="text-xs font-bold text-slate-700 whitespace-nowrap">Base Rate (All Procedures):</label>
                        <select name="default_commission_rate" class="px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-bold text-slate-900">
                            <?php foreach ([20, 25, 30, 35, 40, 45, 50] as $rOpt): ?>
                                <option value="<?= number_format($rOpt, 2, '.', '') ?>" <?= (int)$selectedDentist['default_commission_rate'] === $rOpt ? 'selected' : '' ?>>
                                    <?= $rOpt ?>%
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Per-Treatment Commission Table -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50/70 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                                <th class="py-3 px-4 whitespace-nowrap">Code</th>
                                <th class="py-3 px-4 whitespace-nowrap">Treatment</th>
                                <th class="py-3 px-4 whitespace-nowrap">Category</th>
                                <th class="py-3 px-4 text-right whitespace-nowrap">Standard Fee</th>
                                <th class="py-3 px-4 text-center whitespace-nowrap">Effective Rate</th>
                                <th class="py-3 px-4 text-center whitespace-nowrap">Assigned % for Dentist</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <?php foreach ($treatments as $t):
                                $tId = (int)$t['id'];
                                $assigned = $customRates[$tId] ?? null;
                                $effective = Treatment::resolveCommissionRate((int)$selectedDentist['dentist_id'], (string)$t['category'], null, $t, $selectedDentist);
                            ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-3 px-4 font-mono font-bold text-teal-700 whitespace-nowrap"><?= htmlspecialchars($t['treatment_code']) ?></td>
                                    <td class="py-3 px-4 font-semibold text-slate-900 min-w-[180px]"><?= htmlspecialchars($t['treatment_name']) ?></td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-medium"><?= htmlspecialchars($t['category']) ?></span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-semibold text-slate-800 whitespace-nowrap">
                                        <?= APP_CURRENCY ?><?= number_format($t['standard_price'], 2) ?>
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $assigned !== null ? 'bg-slate-900 text-white' : 'bg-teal-50 text-teal-700 border border-teal-200' ?>">
                                            <?= (int)$effective ?>%
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <select name="treatment_rates[<?= $tId ?>]" class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800">
                                            <option value="" <?= $assigned === null ? 'selected' : '' ?>>Inherit Base / Rule (<?= (int)$effective ?>%)</option>
                                            <?php foreach ([20, 25, 30, 35, 40, 45, 50] as $opt): ?>
                                                <option value="<?= number_format($opt, 2, '.', '') ?>" <?= ($assigned !== null && (int)$assigned === $opt) ? 'selected' : '' ?>>
                                                    <?= $opt ?>% Custom
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-4">
                    <p class="text-[11px] text-slate-500">
                        Only future procedures use updated rates; past recorded procedures keep their historical split.
                    </p>
                    <button type="submit" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl shadow-xs transition cursor-pointer whitespace-nowrap">
                        Save Dentist Rates
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
