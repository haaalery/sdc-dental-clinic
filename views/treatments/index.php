<?php
$pageTitle = 'Clinical Treatments Catalog';
require_once __DIR__ . '/../layouts/header.php';
$isAdmin = Session::hasRole(['admin']);
$isDentist = Session::hasRole(['dentist']);
?>

<!-- Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Clinical Treatments Catalog</h2>
        <p class="text-xs text-slate-500 mt-1">Manage clinic procedures and standard fees. Per-dentist commission rates are configured in <strong>Dentists &amp; Rates</strong>.</p>
    </div>
    <?php if ($isAdmin): ?>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= BASE_URL ?>/index.php?page=dentist_rates"
               class="inline-flex items-center space-x-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold px-3.5 py-2.5 rounded-xl border border-slate-200 transition">
                <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                <span>Dentists &amp; Rates</span>
            </a>
            <button onclick="document.getElementById('addTreatmentModal').classList.remove('hidden')" 
                    class="inline-flex items-center space-x-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition cursor-pointer">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Add New Treatment</span>
            </button>
        </div>
    <?php elseif ($isDentist): ?>
        <button onclick="document.getElementById('proposeTreatmentModal').classList.remove('hidden')" 
                class="inline-flex items-center space-x-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition cursor-pointer">
            <i data-lucide="lightbulb" class="w-4 h-4"></i>
            <span>Propose New Treatment</span>
        </button>
    <?php endif; ?>
</div>

<!-- Admin: Pending Dentist Treatment Proposals -->
<?php if ($isAdmin && !empty($pendingProposals)): ?>
<div class="mb-6 bg-white rounded-xl border border-slate-200 border-l-4 border-l-amber-500 shadow-xs overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
        <div class="flex items-center space-x-2.5">
            <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600"></i>
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Pending Dentist Treatment Proposals</h3>
            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-mono text-[10px] font-bold"><?= count($pendingProposals) ?></span>
        </div>
        <span class="text-[11px] text-slate-500 font-medium">Verify pricing &amp; commission rate before approving</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                    <th class="py-2.5 px-4 whitespace-nowrap">Code</th>
                    <th class="py-2.5 px-4 whitespace-nowrap">Proposed Treatment</th>
                    <th class="py-2.5 px-4 whitespace-nowrap">Category</th>
                    <th class="py-2.5 px-4 text-right whitespace-nowrap">Suggested Fee</th>
                    <th class="py-2.5 px-4 whitespace-nowrap">Proposed By</th>
                    <th class="py-2.5 px-4 text-center whitespace-nowrap">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700 bg-white">
                <?php foreach ($pendingProposals as $p): ?>
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 font-mono font-bold text-slate-700 whitespace-nowrap"><?= htmlspecialchars($p['treatment_code']) ?></td>
                        <td class="py-3 px-4 min-w-[180px]">
                            <span class="font-bold text-slate-900 block"><?= htmlspecialchars($p['treatment_name']) ?></span>
                            <?php if (!empty($p['description'])): ?>
                                <span class="text-[11px] text-slate-500 block"><?= htmlspecialchars($p['description']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium"><?= htmlspecialchars($p['category']) ?></span>
                        </td>
                        <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                            <?= APP_CURRENCY ?><?= number_format($p['standard_price'], 2) ?>
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap text-slate-600 font-medium">
                            <?= htmlspecialchars($p['proposed_by_name'] ?? 'Attending Dentist') ?>
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            <button onclick="reviewProposal(<?= htmlspecialchars(json_encode($p)) ?>)"
                                    class="inline-flex items-center space-x-1 px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl shadow-2xs whitespace-nowrap transition cursor-pointer">
                                <i data-lucide="check-square" class="w-3.5 h-3.5"></i>
                                <span>Verify &amp; Review</span>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Dentist: My Submitted Proposals Status -->
<?php if ($isDentist && !empty($myProposals)): ?>
<div class="mb-6 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
        <div class="flex items-center space-x-2">
            <i data-lucide="file-clock" class="w-4 h-4 text-slate-700"></i>
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">My Treatment Proposals</h3>
        </div>
        <span class="text-[11px] text-slate-500">Admin approval required before catalog activation</span>
    </div>
    <div class="divide-y divide-slate-100 text-xs">
        <?php foreach ($myProposals as $mp):
            $st = $mp['approval_status'] ?? 'pending';
            $stBadge = $st === 'approved'
                ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
                : ($st === 'rejected' ? 'bg-rose-100 text-rose-800 border-rose-200' : 'bg-amber-100 text-amber-800 border-amber-200');
            $stLabel = $st === 'approved' ? 'Approved' : ($st === 'rejected' ? 'Declined' : 'Pending Admin Review');
        ?>
            <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <span class="font-mono font-bold text-slate-500 mr-2"><?= htmlspecialchars($mp['treatment_code']) ?></span>
                    <span class="font-bold text-slate-900"><?= htmlspecialchars($mp['treatment_name']) ?></span>
                    <span class="text-slate-400 mx-1.5">•</span>
                    <span class="font-mono font-semibold text-slate-700"><?= APP_CURRENCY ?><?= number_format($mp['standard_price'], 2) ?></span>
                    <?php if ($st === 'rejected' && !empty($mp['rejection_reason'])): ?>
                        <p class="text-[11px] text-rose-600 mt-0.5">Reason: <?= htmlspecialchars($mp['rejection_reason']) ?></p>
                    <?php endif; ?>
                </div>
                <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border whitespace-nowrap <?= $stBadge ?>">
                    <?= $stLabel ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Search & Filter Bar -->
<div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="relative w-full sm:w-80">
        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
        <input type="text" id="trtSearchInput" oninput="filterTreatments()" placeholder="Search treatment code, name, or category..."
               class="w-full pl-9 pr-3 py-2 bg-white border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-teal-500">
    </div>
    <select id="trtCategoryFilter" onchange="filterTreatments()" class="w-full sm:w-64 p-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700">
        <option value="">All Treatment Categories (<?= count($treatments) ?>)</option>
        <?php
        $trtCategories = array_values(array_unique(array_map(fn($x) => $x['category'], $treatments)));
        sort($trtCategories);
        foreach ($trtCategories as $catOpt):
        ?>
            <option value="<?= htmlspecialchars(strtolower($catOpt)) ?>"><?= htmlspecialchars($catOpt) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<!-- Treatments Table -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                    <th class="py-3 px-4 whitespace-nowrap">Code</th>
                    <th class="py-3 px-4 whitespace-nowrap">Treatment Name</th>
                    <th class="py-3 px-4 whitespace-nowrap">Category</th>
                    <th class="py-3 px-4 text-right whitespace-nowrap">Standard Fee</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Monthly</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Status</th>
                    <?php if ($isAdmin): ?>
                        <th class="py-3 px-4 text-center whitespace-nowrap">Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700" id="treatmentsTableBody" data-paginate="10">
                <?php foreach ($treatments as $t):
                    $tTpl = ($templatesGrouped ?? [])[(int)$t['id']] ?? ['auto_checked' => [], 'checklist_option' => []];
                    $autoCnt = count($tTpl['auto_checked'] ?? []);
                    $chkCnt = count($tTpl['checklist_option'] ?? []);
                ?>
                    <tr class="trt-row hover:bg-slate-50 transition" data-cat="<?= htmlspecialchars(strtolower($t['category'])) ?>" data-search="<?= htmlspecialchars(strtolower($t['treatment_code'] . ' ' . $t['treatment_name'] . ' ' . $t['category'])) ?>">
                        <td class="py-3 px-4 font-mono font-bold text-teal-700 whitespace-nowrap"><?= htmlspecialchars($t['treatment_code']) ?></td>
                        <td class="py-3 px-4 min-w-[160px]">
                            <span class="font-bold text-slate-900 block"><?= htmlspecialchars($t['treatment_name']) ?></span>
                            <?php if (!empty($t['description'])): ?>
                                <span class="text-[11px] text-slate-400 block"><?= htmlspecialchars($t['description']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium whitespace-nowrap"><?= htmlspecialchars($t['category']) ?></span>
                        </td>
                        <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                            <?= APP_CURRENCY ?><?= number_format($t['standard_price'], 2) ?>
                            <?php if (!empty($t['unit_basis'])): ?>
                                <span class="block text-[10px] font-normal text-slate-400"><?= htmlspecialchars($t['unit_basis']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            <?php $monthlyOn = !isset($t['allows_monthly']) || (int)$t['allows_monthly'] === 1; ?>
                            <?php if ($isAdmin): ?>
                                <form action="<?= BASE_URL ?>/index.php?page=treatment_toggle_monthly" method="POST" class="inline">
                                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                    <button type="submit" title="Toggle Monthly Payment Eligibility"
                                            class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider border transition cursor-pointer <?= $monthlyOn ? 'bg-teal-50 text-teal-700 border-teal-200 hover:bg-teal-100' : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200' ?>">
                                        <?= $monthlyOn ? 'ON' : 'OFF' ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $monthlyOn ? 'bg-teal-50 text-teal-700' : 'bg-slate-100 text-slate-400' ?>">
                                    <?= $monthlyOn ? 'Monthly' : 'One-Time' ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            <span class="inline-block w-2 h-2 rounded-full <?= $t['is_active'] ? 'bg-emerald-500' : 'bg-slate-300' ?>"></span>
                        </td>
                        <?php if ($isAdmin): ?>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button onclick="openTemplateModal(<?= (int)$t['id'] ?>, '<?= addslashes(htmlspecialchars($t['treatment_name'])) ?>')"
                                            class="inline-flex items-center space-x-1 px-2.5 py-1.5 bg-teal-50 hover:bg-teal-600 hover:text-white rounded-xl text-teal-800 text-[11px] font-semibold border border-teal-200 whitespace-nowrap transition cursor-pointer"
                                            title="Configure Auto-Fill & Checklist Supplies">
                                        <i data-lucide="list-checks" class="w-3.5 h-3.5"></i>
                                        <span>Supplies (<?= $autoCnt ?>+<?= $chkCnt ?>)</span>
                                    </button>
                                    <button onclick="editTreatment(<?= htmlspecialchars(json_encode($t)) ?>)" 
                                            class="inline-flex items-center space-x-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-900 hover:text-white rounded-xl text-slate-700 text-xs font-semibold border border-slate-200 shadow-2xs whitespace-nowrap transition cursor-pointer">
                                        <i data-lucide="edit" class="w-3.5 h-3.5"></i>
                                        <span>Edit</span>
                                    </button>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add / Edit Treatment Modal -->
<?php if ($isAdmin): ?>
<div id="addTreatmentModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-lg w-full overflow-hidden animate-fade">
        <div class="bg-gradient-to-r from-teal-700 to-cyan-700 text-white p-5 flex items-center justify-between">
            <h3 id="trtModalTitle" class="font-bold text-base">Add New Treatment</h3>
            <button onclick="document.getElementById('addTreatmentModal').classList.add('hidden')" class="text-white/80 hover:text-white p-1 rounded-lg">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="trtForm" action="<?= BASE_URL ?>/index.php?page=treatment_store" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="id" id="trtId">

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Code <span class="text-rose-500">*</span></label>
                    <input type="text" name="treatment_code" id="trtCode" required placeholder="e.g. TRT-010" 
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Category</label>
                    <input type="text" name="category" id="trtCategory" placeholder="e.g. Orthodontics, Restorative" 
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Treatment Name <span class="text-rose-500">*</span></label>
                <input type="text" name="treatment_name" id="trtName" required placeholder="e.g. Ceramic Crown Placement" 
                       class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Standard Fee (<?= APP_CURRENCY ?>) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" name="standard_price" id="trtPrice" required placeholder="0.00" 
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-teal-800 uppercase mb-1">Dentist Commission Rate</label>
                    <select name="fixed_commission_rate" id="trtRate" class="w-full p-2.5 bg-teal-50 border border-teal-200 rounded-xl text-xs font-bold text-teal-900">
                        <option value="20.00">20% Dentist (80% Clinic)</option>
                        <option value="30.00" selected>30% Dentist (70% Clinic)</option>
                        <option value="40.00">40% Dentist (60% Clinic)</option>
                        <option value="50.00">50% Dentist (50% Clinic)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Description</label>
                <textarea name="description" id="trtDesc" rows="2" placeholder="Clinical notes or procedure explanation..."
                          class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs"></textarea>
            </div>

            <div class="flex flex-col space-y-2 pt-1">
                <div class="flex items-center space-x-2">
                    <input type="checkbox" name="allows_monthly" id="trtMonthly" value="1" checked class="rounded text-teal-600">
                    <label for="trtMonthly" class="text-xs text-slate-700 font-medium">Allow Monthly Installment Plan (Toggle ON/OFF)</label>
                </div>
                <div class="flex items-center space-x-2">
                    <input type="checkbox" name="is_active" id="trtActive" value="1" checked class="rounded text-teal-600">
                    <label for="trtActive" class="text-xs text-slate-700">Active and available for treatment recording</label>
                </div>
            </div>

            <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('addTreatmentModal').classList.add('hidden')" class="px-4 py-2 bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg shadow-sm">
                    Save Treatment
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editTreatment(t) {
    document.getElementById('trtModalTitle').innerText = 'Edit Treatment';
    document.getElementById('trtForm').action = '<?= BASE_URL ?>/index.php?page=treatment_update';
    document.getElementById('trtId').value = t.id;
    document.getElementById('trtCode').value = t.treatment_code;
    document.getElementById('trtName').value = t.treatment_name;
    document.getElementById('trtCategory').value = t.category;
    document.getElementById('trtPrice').value = t.standard_price;
    document.getElementById('trtRate').value = parseFloat(t.fixed_commission_rate).toFixed(2);
    document.getElementById('trtDesc').value = t.description || '';
    document.getElementById('trtMonthly').checked = (t.allows_monthly === undefined || t.allows_monthly == 1);
    document.getElementById('trtActive').checked = t.is_active == 1;

    document.getElementById('addTreatmentModal').classList.remove('hidden');
}

function reviewProposal(p) {
    document.getElementById('revId').value = p.id;
    document.getElementById('rejId').value = p.id;
    document.getElementById('revProposer').innerText = p.proposed_by_name || 'Attending Dentist';
    document.getElementById('revCode').value = p.treatment_code;
    document.getElementById('revName').value = p.treatment_name;
    document.getElementById('revCategory').value = p.category || 'General';
    document.getElementById('revPrice').value = p.standard_price;
    document.getElementById('revRate').value = parseFloat(p.fixed_commission_rate || 30).toFixed(2);
    document.getElementById('revDesc').value = p.description || '';
    document.getElementById('revActive').checked = true;
    document.getElementById('rejectReasonBox').classList.add('hidden');
    document.getElementById('reviewProposalModal').classList.remove('hidden');
}

function toggleRejectReason() {
    document.getElementById('rejectReasonBox').classList.toggle('hidden');
}

function filterTreatments() {
    const q = (document.getElementById('trtSearchInput')?.value || '').trim().toLowerCase();
    const cat = (document.getElementById('trtCategoryFilter')?.value || '').trim().toLowerCase();
    const tbody = document.getElementById('treatmentsTableBody');
    if (!tbody) return;
    tbody.querySelectorAll('.trt-row').forEach(row => {
        const hay = row.dataset.search || '';
        const rCat = row.dataset.cat || '';
        const matchQ = !q || hay.includes(q);
        const matchC = !cat || rCat === cat;
        row.dataset.filteredOut = (matchQ && matchC) ? '0' : '1';
    });
    if (typeof window.refreshTablePagination === 'function') {
        window.refreshTablePagination(tbody, true);
    }
}

const TRT_TEMPLATES_MAP = <?= json_encode($templatesGrouped ?? [], JSON_HEX_TAG | JSON_HEX_AMP) ?>;

function openTemplateModal(trtId, trtName) {
    const modal = document.getElementById('editTemplateModal');
    if (!modal) return;
    document.getElementById('tplTreatmentId').value = trtId;
    document.getElementById('tplTreatmentTitle').innerText = trtName;
    const tpl = TRT_TEMPLATES_MAP[trtId] || { auto_checked: [], checklist_option: [] };
    const autoMap = {};
    const chkMap = {};
    (tpl.auto_checked || []).forEach(x => { autoMap[x.supply_id] = x.default_qty || 1; });
    (tpl.checklist_option || []).forEach(x => { chkMap[x.supply_id] = x.default_qty || 1; });

    document.querySelectorAll('.tpl-item-row').forEach(row => {
        const sid = parseInt(row.dataset.supplyId, 10);
        const autoCb = row.querySelector('.tpl-auto-cb');
        const chkCb = row.querySelector('.tpl-chk-cb');
        const qtyInp = row.querySelector('.tpl-qty-inp');
        autoCb.checked = !!autoMap[sid];
        chkCb.checked = !!chkMap[sid];
        qtyInp.value = autoMap[sid] || chkMap[sid] || 1;
    });
    const search = document.getElementById('tplSupplySearch');
    if (search) { search.value = ''; filterTemplateSupplies(''); }
    modal.classList.remove('hidden');
}

function filterTemplateSupplies(q) {
    const term = (q || '').trim().toLowerCase();
    const tbody = document.getElementById('tplSuppliesBody');
    if (!tbody) return;
    tbody.querySelectorAll('.tpl-item-row').forEach(row => {
        const hay = row.dataset.search || '';
        row.dataset.filteredOut = (!term || hay.includes(term)) ? '0' : '1';
    });
    if (typeof window.refreshTablePagination === 'function') {
        window.refreshTablePagination(tbody, true);
    }
}
</script>

<!-- Admin: Configure Auto-Fill & Procedure Checklist Modal -->
<div id="editTemplateModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-3xl w-full max-h-[88vh] flex flex-col overflow-hidden animate-fade">
        <div class="bg-slate-900 text-white p-5 flex items-center justify-between flex-shrink-0">
            <div>
                <h3 class="font-bold text-base">Configure Auto-Fill &amp; Checklist Supplies</h3>
                <p id="tplTreatmentTitle" class="text-xs text-teal-300 mt-0.5"></p>
            </div>
            <button onclick="document.getElementById('editTemplateModal').classList.add('hidden')" class="text-white/80 hover:text-white p-1 rounded-lg">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/index.php?page=treatment_save_templates" method="POST" class="flex-1 flex flex-col min-h-0">
            <input type="hidden" name="treatment_id" id="tplTreatmentId">

            <div class="p-4 border-b border-slate-100 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2 flex-shrink-0">
                <p class="text-[11px] text-slate-600"><strong>Auto-Fill:</strong> pre-checked automatically. <strong>Checklist:</strong> shown under optional form items.</p>
                <input type="text" id="tplSupplySearch" oninput="filterTemplateSupplies(this.value)" placeholder="Filter supplies/equipment..."
                       class="w-full sm:w-56 px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs">
            </div>

            <div class="flex-1 overflow-y-auto p-4">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 uppercase font-bold border-b border-slate-200">
                            <th class="py-2 px-3">Supply / Equipment Item</th>
                            <th class="py-2 px-3 text-center">Auto-Fill</th>
                            <th class="py-2 px-3 text-center">Checklist</th>
                            <th class="py-2 px-3 text-center">Default Qty</th>
                        </tr>
                    </thead>
                    <tbody id="tplSuppliesBody" data-paginate="10" class="divide-y divide-slate-100">
                        <?php foreach (($allSupplies ?? []) as $sup): ?>
                            <tr class="tpl-item-row hover:bg-slate-50" data-supply-id="<?= (int)$sup['id'] ?>" data-search="<?= htmlspecialchars(strtolower($sup['item_code'] . ' ' . $sup['item_name'] . ' ' . ($sup['item_type'] ?? '') . ' ' . $sup['category'])) ?>">
                                <td class="py-2 px-3">
                                    <span class="font-semibold text-slate-900"><?= htmlspecialchars($sup['item_name']) ?></span>
                                    <span class="ml-1 text-[10px] text-slate-400 font-mono">(<?= htmlspecialchars($sup['item_type'] ?? 'Consumable') ?> • <?= htmlspecialchars($sup['category']) ?>)</span>
                                </td>
                                <td class="py-2 px-3 text-center">
                                    <input type="checkbox" name="auto_supply_ids[]" value="<?= (int)$sup['id'] ?>" class="tpl-auto-cb rounded text-teal-600"
                                           onchange="if(this.checked) this.closest('tr').querySelector('.tpl-chk-cb').checked = false;">
                                </td>
                                <td class="py-2 px-3 text-center">
                                    <input type="checkbox" name="checklist_supply_ids[]" value="<?= (int)$sup['id'] ?>" class="tpl-chk-cb rounded text-indigo-600"
                                           onchange="if(this.checked) this.closest('tr').querySelector('.tpl-auto-cb').checked = false;">
                                </td>
                                <td class="py-2 px-3 text-center">
                                    <input type="number" min="1" name="default_qtys[<?= (int)$sup['id'] ?>]" value="1" class="tpl-qty-inp w-14 p-1 bg-slate-50 border border-slate-200 rounded text-center font-mono text-xs">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50 flex justify-end space-x-2 flex-shrink-0">
                <button type="button" onclick="document.getElementById('editTemplateModal').classList.add('hidden')" class="px-4 py-2 bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg cursor-pointer">
                    Save Template
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Admin: Verify & Approve Proposal Modal -->
<div id="reviewProposalModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-lg w-full overflow-hidden animate-fade">
        <div class="bg-slate-900 text-white p-5 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-base">Verify &amp; Approve Treatment Proposal</h3>
                <p class="text-[11px] text-slate-300 mt-0.5">Proposed by: <span id="revProposer" class="font-semibold text-white"></span></p>
            </div>
            <button onclick="document.getElementById('reviewProposalModal').classList.add('hidden')" class="text-white/80 hover:text-white p-1 rounded-lg">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/index.php?page=treatment_approve" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="id" id="revId">

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Code <span class="text-rose-500">*</span></label>
                    <input type="text" name="treatment_code" id="revCode" required class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Category</label>
                    <input type="text" name="category" id="revCategory" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Treatment Name <span class="text-rose-500">*</span></label>
                <input type="text" name="treatment_name" id="revName" required class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Verified Fee (<?= APP_CURRENCY ?>) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" name="standard_price" id="revPrice" required class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-teal-800 uppercase mb-1">Dentist Commission Rate</label>
                    <select name="fixed_commission_rate" id="revRate" class="w-full p-2.5 bg-teal-50 border border-teal-200 rounded-xl text-xs font-bold text-teal-900">
                        <option value="20.00">20% Dentist (80% Clinic)</option>
                        <option value="30.00">30% Dentist (70% Clinic)</option>
                        <option value="40.00">40% Dentist (60% Clinic)</option>
                        <option value="50.00">50% Dentist (50% Clinic)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Description</label>
                <textarea name="description" id="revDesc" rows="2" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs"></textarea>
            </div>

            <div class="flex items-center space-x-2 pt-1">
                <input type="checkbox" name="is_active" id="revActive" value="1" checked class="rounded text-teal-600">
                <label for="revActive" class="text-xs text-slate-700">Activate immediately upon approval</label>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                <button type="button" onclick="toggleRejectReason()" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold rounded-lg border border-rose-200 transition">
                    Decline...
                </button>
                <div class="flex space-x-2">
                    <button type="button" onclick="document.getElementById('reviewProposalModal').classList.add('hidden')" class="px-4 py-2 bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm">
                        Approve &amp; Activate
                    </button>
                </div>
            </div>
        </form>

        <!-- Decline Sub-Form -->
        <form id="rejectReasonBox" action="<?= BASE_URL ?>/index.php?page=treatment_reject" method="POST" class="hidden px-6 pb-6 pt-3 bg-rose-50/70 border-t border-rose-200 space-y-3">
            <input type="hidden" name="id" id="rejId">
            <div>
                <label class="block text-xs font-bold text-rose-800 uppercase mb-1">Reason for Declining (Optional)</label>
                <input type="text" name="rejection_reason" placeholder="e.g. Duplicate of existing catalog item or needs revised pricing"
                       class="w-full p-2.5 bg-white border border-rose-200 rounded-xl text-xs">
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg shadow-xs">
                    Confirm Decline
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Dentist: Propose New Treatment Modal -->
<?php if ($isDentist): ?>
<div id="proposeTreatmentModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-lg w-full overflow-hidden animate-fade">
        <div class="bg-slate-900 text-white p-5 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-base">Propose New Treatment</h3>
                <p class="text-[11px] text-slate-300 mt-0.5">Submitted for Admin verification &amp; approval before activation</p>
            </div>
            <button onclick="document.getElementById('proposeTreatmentModal').classList.add('hidden')" class="text-white/80 hover:text-white p-1 rounded-lg">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/index.php?page=treatment_propose" method="POST" class="p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Suggested Code (Optional)</label>
                    <input type="text" name="treatment_code" placeholder="Auto-generated if blank"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Category</label>
                    <input type="text" name="category" placeholder="e.g. Orthodontics, Restorative"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Treatment Name <span class="text-rose-500">*</span></label>
                <input type="text" name="treatment_name" required placeholder="e.g. Zirconia Crown Placement"
                       class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Suggested Standard Fee (<?= APP_CURRENCY ?>) <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" min="1" name="standard_price" required placeholder="0.00"
                       class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Clinical Description / Justification</label>
                <textarea name="description" rows="2" placeholder="Procedure details or clinical justification for Admin review..."
                          class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs"></textarea>
            </div>

            <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-[11px] text-amber-800">
                Admin will verify the final fee and set the commission split rate before this treatment becomes active.
            </div>

            <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('proposeTreatmentModal').classList.add('hidden')" class="px-4 py-2 bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm">
                    Submit Proposal
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

