<?php
$pageTitle = 'Patient Directory';
require_once __DIR__ . '/../layouts/header.php';

$search = $_GET['search'] ?? '';
$filterGender = $_GET['gender'] ?? '';
$filterContract = $_GET['contract_status'] ?? '';
$filterLastVisit = $_GET['last_visit'] ?? '';
?>

<!-- Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Patient Directory & EMR</h2>
        <p class="text-xs text-slate-500 mt-1">Manage electronic medical records, occupations, and patient files.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <?php if (Session::hasRole(['admin'])): ?>
            <a href="<?= BASE_URL ?>/index.php?page=patient_retention_purge"
               onclick="return confirm('Purge medical history & clinical files for patients inactive for 3+ years? Financial invoices will remain preserved.');"
               class="inline-flex items-center space-x-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold px-3.5 py-2.5 rounded-xl border border-amber-200 transition">
                <i data-lucide="shield-check" class="w-4 h-4"></i>
                <span>3-Yr Retention Check</span>
            </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/index.php?page=patient_create" 
           class="inline-flex items-center space-x-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>Register New Patient</span>
        </a>
    </div>
</div>

<!-- Search & Filters Bar -->
<div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs mb-6">
    <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 text-xs">
        <input type="hidden" name="page" value="patients">

        <div>
            <label class="block font-semibold text-slate-600 mb-1">Search Patient</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                    <i data-lucide="search" class="w-3.5 h-3.5"></i>
                </span>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                       placeholder="Name, PAT code, phone, occupation..." 
                       class="w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-500">
            </div>
        </div>

        <div>
            <label class="block font-semibold text-slate-600 mb-1">Visit Date</label>
            <input type="date" name="last_visit" value="<?= htmlspecialchars($filterLastVisit) ?>" 
                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-500">
        </div>

        <div>
            <label class="block font-semibold text-slate-600 mb-1">Gender</label>
            <select name="gender" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-500">
                <option value="">All Genders</option>
                <option value="male" <?= $filterGender === 'male' ? 'selected' : '' ?>>Male</option>
                <option value="female" <?= $filterGender === 'female' ? 'selected' : '' ?>>Female</option>
                <option value="other" <?= $filterGender === 'other' ? 'selected' : '' ?>>Other</option>
            </select>
        </div>

        <div>
            <label class="block font-semibold text-slate-600 mb-1">Contract Status</label>
            <select name="contract_status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-500">
                <option value="">All Contracts</option>
                <option value="signed" <?= $filterContract === 'signed' ? 'selected' : '' ?>>Signed</option>
                <option value="missing" <?= $filterContract === 'missing' ? 'selected' : '' ?>>Missing</option>
            </select>
        </div>

        <div class="flex items-end space-x-2">
            <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-slate-900 text-white font-semibold rounded-lg transition">
                Filter
            </button>
            <a href="<?= BASE_URL ?>/index.php?page=patients" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg transition">
                Reset
            </a>
        </div>
    </form>
</div>

<!-- Patients Table -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                    <th class="py-3 px-4 whitespace-nowrap">Patient Code</th>
                    <th class="py-3 px-4 whitespace-nowrap">Full Name</th>
                    <th class="py-3 px-4 whitespace-nowrap">Contact Phone</th>
                    <th class="py-3 px-4 whitespace-nowrap">Occupation</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Total Visits</th>
                    <th class="py-3 px-4 whitespace-nowrap">Last Visit</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Action</th>
                </tr>
            </thead>
            <tbody id="patientsTableBody" data-paginate="10" class="divide-y divide-slate-100 text-slate-700">
                <?php if (empty($patients)): ?>
                    <tr data-empty-row="1">
                        <td colspan="7" class="text-center py-8 text-slate-400 italic">No patients found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($patients as $p): ?>
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-4 font-mono font-bold text-teal-700 whitespace-nowrap">
                                <?= htmlspecialchars($p['patient_code']) ?>
                            </td>
                            <td class="py-3 px-4 min-w-[140px]">
                                <span class="font-bold text-slate-900 block"><?= htmlspecialchars(trim($p['first_name'] . (!empty($p['middle_initial']) ? ' ' . $p['middle_initial'] : '') . ' ' . $p['last_name'])) ?></span>
                                <span class="text-[11px] text-slate-400 whitespace-nowrap"><?= ucfirst($p['gender']) ?><?= $p['date_of_birth'] ? ', ' . (date('Y') - date('Y', strtotime($p['date_of_birth']))) . ' yrs' : '' ?></span>
                            </td>
                            <td class="py-3 px-4 font-mono whitespace-nowrap"><?= htmlspecialchars($p['phone']) ?></td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md font-medium bg-slate-100 text-slate-700 whitespace-nowrap">
                                    <?= htmlspecialchars($p['occupation'] ?: 'Not Specified') ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center font-bold text-slate-800 whitespace-nowrap"><?= $p['total_visits'] ?></td>
                            <td class="py-3 px-4 text-slate-500 whitespace-nowrap">
                                <?= $p['last_visit'] ? date('M d, Y', strtotime($p['last_visit'])) : 'No visits yet' ?>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <a href="<?= BASE_URL ?>/index.php?page=patient_view&id=<?= $p['id'] ?>" 
                                   class="inline-flex items-center justify-center space-x-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-900 hover:text-white text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-2xs whitespace-nowrap transition">
                                    <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                                    <span>View Record</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

