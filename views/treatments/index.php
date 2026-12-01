<?php
$pageTitle = 'Treatments & Commission Rates Catalog';
require_once __DIR__ . '/../layouts/header.php';
$isAdmin = Session::hasRole(['admin']);
$isDentist = Session::hasRole(['dentist']);
?>

<!-- Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Clinical Treatments & Commission Split Catalog</h2>
        <p class="text-xs text-slate-500 mt-1">Configure standard treatment fees and fixed commission rates per treatment (20%, 30%, 40%, 50%).</p>
    </div>
    <?php if ($isAdmin): ?>
        <button onclick="document.getElementById('addTreatmentModal').classList.remove('hidden')" 
                class="inline-flex items-center space-x-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Add New Treatment</span>
        </button>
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
<div class="mb-6 bg-amber-50/70 rounded-2xl border border-amber-200 shadow-xs overflow-hidden">
    <div class="px-5 py-3.5 bg-amber-100/70 border-b border-amber-200 flex items-center justify-between">
        <div class="flex items-center space-x-2">
            <i data-lucide="shield-alert" class="w-4 h-4 text-amber-700"></i>
            <h3 class="text-xs font-bold text-amber-900 uppercase tracking-wider">Pending Dentist Treatment Proposals (<?= count($pendingProposals) ?>)</h3>
        </div>
        <span class="text-[11px] text-amber-800 font-medium">Verify pricing &amp; commission rate before approving</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-amber-50 text-amber-900 uppercase tracking-wider font-bold border-b border-amber-200/70">
                    <th class="py-2.5 px-4 whitespace-nowrap">Code</th>
                    <th class="py-2.5 px-4 whitespace-nowrap">Proposed Treatment</th>
                    <th class="py-2.5 px-4 whitespace-nowrap">Category</th>
                    <th class="py-2.5 px-4 text-right whitespace-nowrap">Suggested Fee</th>
                    <th class="py-2.5 px-4 whitespace-nowrap">Proposed By</th>
                    <th class="py-2.5 px-4 text-center whitespace-nowrap">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-amber-200/60 text-slate-700 bg-white">
                <?php foreach ($pendingProposals as $p): ?>
                    <tr class="hover:bg-amber-50/40 transition">
                        <td class="py-3 px-4 font-mono font-bold text-amber-700 whitespace-nowrap"><?= htmlspecialchars($p['treatment_code']) ?></td>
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
                    <th class="py-3 px-4 text-center whitespace-nowrap">Dentist Split</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Clinic Split</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Status</th>
                    <?php if ($isAdmin): ?>
                        <th class="py-3 px-4 text-center whitespace-nowrap">Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                <?php foreach ($treatments as $t): 
                    $dentistSplit = (int)$t['fixed_commission_rate'];
                    $clinicSplit = 100 - $dentistSplit;
                ?>
                    <tr class="hover:bg-slate-50 transition">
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
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            <span class="font-bold text-teal-600 bg-teal-50 px-2 py-0.5 rounded-full border border-teal-200 whitespace-nowrap">
                                <?= $dentistSplit ?>%
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            <span class="font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-full whitespace-nowrap">
                                <?= $clinicSplit ?>%
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            <span class="inline-block w-2 h-2 rounded-full <?= $t['is_active'] ? 'bg-emerald-500' : 'bg-slate-300' ?>"></span>
                        </td>
                        <?php if ($isAdmin): ?>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <button onclick="editTreatment(<?= htmlspecialchars(json_encode($t)) ?>)" 
                                        class="inline-flex items-center space-x-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-900 hover:text-white rounded-xl text-slate-700 text-xs font-semibold border border-slate-200 shadow-2xs whitespace-nowrap transition">
                                    <i data-lucide="edit" class="w-3.5 h-3.5"></i>
                                    <span>Edit</span>
                                </button>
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

            <div class="flex items-center space-x-2 pt-1">
                <input type="checkbox" name="is_active" id="trtActive" value="1" checked class="rounded text-teal-600">
                <label for="trtActive" class="text-xs text-slate-700">Active and available for treatment recording</label>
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
</script>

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

