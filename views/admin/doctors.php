<?php
$pageTitle = 'Register / Manage Doctors';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Clinic Doctors &amp; Dentist Accounts</h2>
        <p class="text-xs text-slate-500 mt-1">Register new attending dentists, assign their clinic branch, and set initial commission rates.</p>
    </div>
    <button type="button" onclick="document.getElementById('addDoctorModal').classList.remove('hidden')"
            class="inline-flex items-center space-x-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition cursor-pointer">
        <i data-lucide="user-plus" class="w-4 h-4"></i>
        <span>Register / Add Doctor</span>
    </button>
</div>

<!-- Registered Dentists Table -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[850px] text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                    <th class="py-3 px-4 whitespace-nowrap">Doctor Name</th>
                    <th class="py-3 px-4 whitespace-nowrap">Username</th>
                    <th class="py-3 px-4 whitespace-nowrap">Branch</th>
                    <th class="py-3 px-4 whitespace-nowrap">PRC License</th>
                    <th class="py-3 px-4 whitespace-nowrap">Specialization</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Base Rate</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Commission Matrix</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                <?php if (empty($dentists)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-8 text-slate-400 italic">No doctors registered yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($dentists as $d): ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4 font-bold text-slate-900 whitespace-nowrap">
                                <?= htmlspecialchars($d['full_name']) ?>
                                <?php if (!empty($d['email'])): ?>
                                    <span class="block text-[10px] font-normal text-slate-400"><?= htmlspecialchars($d['email']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 font-mono text-slate-600 whitespace-nowrap"><?= htmlspecialchars($d['username'] ?? '-') ?></td>
                            <td class="py-3 px-4 whitespace-nowrap"><?= htmlspecialchars($d['branch_name'] ?? 'All Branches') ?></td>
                            <td class="py-3 px-4 font-mono text-slate-600 whitespace-nowrap"><?= htmlspecialchars($d['license_no'] ?: 'N/A') ?></td>
                            <td class="py-3 px-4 text-slate-600"><?= htmlspecialchars($d['specialization'] ?: 'General Dentistry') ?></td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-teal-50 text-teal-700 border border-teal-200">
                                    <?= (int)$d['default_commission_rate'] ?>%
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <a href="<?= BASE_URL ?>/index.php?page=dentist_rates&dentist_id=<?= (int)$d['dentist_id'] ?>"
                                   class="inline-flex items-center space-x-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-900 hover:text-white text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 transition">
                                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                                    <span>Edit Rates</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Register New Doctor Modal -->
<div id="addDoctorModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-lg w-full overflow-hidden animate-fade">
        <div class="bg-slate-900 text-white p-5 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-base">Register New Doctor</h3>
                <p class="text-[11px] text-slate-300 mt-0.5">Creates login credentials and clinical dentist profile</p>
            </div>
            <button type="button" onclick="document.getElementById('addDoctorModal').classList.add('hidden')" class="text-white/80 hover:text-white p-1 rounded-lg">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/index.php?page=admin_doctor_store" method="POST" class="p-6 space-y-4 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Full Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="full_name" required placeholder="e.g. Dr. Juan Dela Cruz, DMD"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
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

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Username <span class="text-rose-500">*</span></label>
                    <input type="text" name="username" required placeholder="e.g. dr.juan"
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
                    <input type="email" name="email" placeholder="doctor@sdcdental.com"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Phone</label>
                    <input type="tel" name="phone" placeholder="+63 917 ..."
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">PRC License No.</label>
                    <input type="text" name="license_no" placeholder="PRC-00..."
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Specialization</label>
                    <input type="text" name="specialization" value="General Dentistry"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-teal-800 uppercase mb-1">Base Commission</label>
                    <select name="default_commission_rate" class="w-full p-2.5 bg-teal-50 border border-teal-200 rounded-xl font-bold text-teal-900">
                        <?php foreach ([20, 25, 30, 35, 40, 45, 50] as $rOpt): ?>
                            <option value="<?= number_format($rOpt, 2, '.', '') ?>" <?= $rOpt === 30 ? 'selected' : '' ?>><?= $rOpt ?>%</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="flex items-center space-x-2 pt-1">
                <input type="checkbox" name="surgery_50" id="chkSurgery50" value="1" class="rounded text-teal-600">
                <label for="chkSurgery50" class="text-xs text-slate-700">Apply <strong>50%</strong> commission rule for Surgery &amp; Extraction procedures</label>
            </div>

            <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('addDoctorModal').classList.add('hidden')" class="px-4 py-2 bg-slate-200 text-slate-700 font-semibold rounded-lg">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg shadow-sm cursor-pointer">
                    Register Doctor
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
