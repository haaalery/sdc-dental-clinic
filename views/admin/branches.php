<?php
$pageTitle = 'Clinic Branches Management';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Clinic Branches</h2>
        <p class="text-xs text-slate-500 mt-1">Add new clinic branches and manage active branch locations for booking, appointments, and reporting.</p>
    </div>
    <button type="button" onclick="document.getElementById('addBranchModal').classList.remove('hidden')"
            class="inline-flex items-center space-x-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition cursor-pointer">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Add New Branch</span>
    </button>
</div>

<!-- Branches Table -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[750px] text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                    <th class="py-3 px-4 whitespace-nowrap">Code</th>
                    <th class="py-3 px-4 whitespace-nowrap">Branch Name</th>
                    <th class="py-3 px-4">Address</th>
                    <th class="py-3 px-4 whitespace-nowrap">Contact Number</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Status</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                <?php if (empty($branches)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-8 text-slate-400 italic">No branches found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($branches as $b):
                        $isActive = !empty($b['is_active']);
                    ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4 font-mono font-bold text-teal-700 whitespace-nowrap"><?= htmlspecialchars($b['branch_code']) ?></td>
                            <td class="py-3 px-4 font-bold text-slate-900 whitespace-nowrap"><?= htmlspecialchars($b['branch_name']) ?></td>
                            <td class="py-3 px-4 text-slate-600 min-w-[220px]"><?= htmlspecialchars($b['address'] ?: 'No address recorded') ?></td>
                            <td class="py-3 px-4 font-mono text-slate-600 whitespace-nowrap"><?= htmlspecialchars($b['contact_number'] ?: '-') ?></td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase border <?= $isActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' ?>">
                                    <?= $isActive ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <form action="<?= BASE_URL ?>/index.php?page=admin_branch_toggle" method="POST" class="inline">
                                    <input type="hidden" name="branch_id" value="<?= (int)$b['id'] ?>">
                                    <button type="submit"
                                            class="px-3 py-1.5 bg-slate-100 hover:bg-slate-900 hover:text-white text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 transition cursor-pointer">
                                        <?= $isActive ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add New Branch Modal -->
<div id="addBranchModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-lg w-full overflow-hidden animate-fade">
        <div class="bg-slate-900 text-white p-5 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-base">Add New Clinic Branch</h3>
                <p class="text-[11px] text-slate-300 mt-0.5">Immediately available in topbar branch filter and booking forms</p>
            </div>
            <button type="button" onclick="document.getElementById('addBranchModal').classList.add('hidden')" class="text-white/80 hover:text-white p-1 rounded-lg">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/index.php?page=admin_branch_store" method="POST" class="p-6 space-y-4 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 uppercase mb-1">Branch Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="branch_name" required placeholder="e.g. SDC Dental Care - Tetuan Branch"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Branch Code <span class="text-rose-500">*</span></label>
                    <input type="text" name="branch_code" required placeholder="e.g. SDC-TETUAN"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Address</label>
                <textarea name="address" rows="2" placeholder="Street, Building, Barangay, City..."
                          class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Contact Number</label>
                <input type="text" name="contact_number" placeholder="e.g. 0917 123 4567"
                       class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl font-mono">
            </div>

            <div class="flex items-center space-x-2 pt-1">
                <input type="checkbox" name="is_active" id="chkBranchActive" value="1" checked class="rounded text-teal-600">
                <label for="chkBranchActive" class="text-xs text-slate-700">Active and available for bookings</label>
            </div>

            <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('addBranchModal').classList.add('hidden')" class="px-4 py-2 bg-slate-200 text-slate-700 font-semibold rounded-lg">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg shadow-sm cursor-pointer">
                    Save Branch
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
