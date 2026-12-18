<?php
$pageTitle = 'Register / Manage Clinic Staff';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Clinic Staff (Receptionists &amp; Assistants)</h2>
        <p class="text-xs text-slate-500 mt-1">Register Front Desk Receptionists and Dental Assistants, assign their clinic branch, and manage login access.</p>
    </div>
    <button type="button" onclick="document.getElementById('addStaffModal').classList.remove('hidden')"
            class="inline-flex items-center space-x-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition cursor-pointer">
        <i data-lucide="user-plus" class="w-4 h-4"></i>
        <span>Add Receptionist / Assistant</span>
    </button>
</div>

<!-- Registered Staff Table -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[850px] text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                    <th class="py-3 px-4 whitespace-nowrap">Staff Name</th>
                    <th class="py-3 px-4 whitespace-nowrap">Role</th>
                    <th class="py-3 px-4 whitespace-nowrap">Username</th>
                    <th class="py-3 px-4 whitespace-nowrap">Assigned Branch</th>
                    <th class="py-3 px-4 whitespace-nowrap">Phone</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Status</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                <?php if (empty($staffMembers)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-8 text-slate-400 italic">No receptionists or assistants registered yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($staffMembers as $s): ?>
                        <?php
                        $isReceptionist = (($s['role'] ?? '') === 'front_desk');
                        $isActive = (($s['status'] ?? 'active') === 'active');
                        ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4 font-bold text-slate-900 whitespace-nowrap">
                                <?= htmlspecialchars($s['full_name']) ?>
                                <?php if (!empty($s['email'])): ?>
                                    <span class="block text-[10px] font-normal text-slate-400"><?= htmlspecialchars($s['email']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <?php if ($isReceptionist): ?>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Receptionist (Front Desk)
                                    </span>
                                <?php else: ?>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-teal-50 text-teal-700 border border-teal-200">
                                        Dental Assistant
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 font-mono text-slate-600 whitespace-nowrap"><?= htmlspecialchars($s['username'] ?? '-') ?></td>
                            <td class="py-3 px-4 whitespace-nowrap"><?= htmlspecialchars($s['branch_name'] ?? 'All Branches') ?></td>
                            <td class="py-3 px-4 text-slate-600 whitespace-nowrap"><?= htmlspecialchars($s['phone'] ?: 'N/A') ?></td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <?php if ($isActive): ?>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-500 border border-slate-200">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <form action="<?= BASE_URL ?>/index.php?page=admin_staff_toggle" method="POST" class="inline">
                                    <input type="hidden" name="user_id" value="<?= (int)$s['id'] ?>">
                                    <button type="submit"
                                            class="inline-flex items-center space-x-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-900 hover:text-white text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 transition cursor-pointer">
                                        <i data-lucide="power" class="w-3.5 h-3.5"></i>
                                        <span><?= $isActive ? 'Deactivate' : 'Activate' ?></span>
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

<!-- Register New Staff Modal -->
<div id="addStaffModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-lg w-full overflow-hidden animate-fade">
        <div class="bg-slate-900 text-white p-5 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-base">Register Receptionist or Assistant</h3>
                <p class="text-[11px] text-slate-300 mt-0.5">Creates login credentials and assigns clinic branch access</p>
            </div>
            <button type="button" onclick="document.getElementById('addStaffModal').classList.add('hidden')" class="text-white/80 hover:text-white p-1 rounded-lg">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/index.php?page=admin_staff_store" method="POST" class="p-6 space-y-4 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Staff Role <span class="text-rose-500">*</span></label>
                    <select name="role" required class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                        <option value="front_desk">Receptionist (Front Desk)</option>
                        <option value="assistant">Dental Assistant</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Assigned Branch <span class="text-rose-500">*</span></label>
                    <select name="branch_id" required class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['branch_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Full Name <span class="text-rose-500">*</span></label>
                <input type="text" name="full_name" required placeholder="e.g. Maria Santos"
                       class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Username <span class="text-rose-500">*</span></label>
                    <input type="text" name="username" required placeholder="e.g. fd.maria or asst.ana"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Initial Password <span class="text-rose-500">*</span></label>
                    <input type="text" name="password" required value="password123" minlength="6"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl font-mono">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Email</label>
                    <input type="email" name="email" placeholder="staff@sdcdental.com"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Phone</label>
                    <input type="tel" name="phone" placeholder="+63 917 ..."
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('addStaffModal').classList.add('hidden')" class="px-4 py-2 bg-slate-200 text-slate-700 font-semibold rounded-lg">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg shadow-sm cursor-pointer">
                    Register Staff
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
