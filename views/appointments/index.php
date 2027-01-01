<?php
$pageTitle = 'Appointments Management';
require_once __DIR__ . '/../layouts/header.php';

$filterSearch = $_GET['search'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$filterDate = $_GET['date'] ?? '';
?>

<!-- Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Appointments & Scheduling</h2>
        <p class="text-xs text-slate-500 mt-1">Manage patient bookings, dentist assignments, and online portal triage.</p>
    </div>
    <div class="flex items-center space-x-3">
        <a href="<?= BASE_URL ?>/index.php?page=appointment_create" 
           class="inline-flex items-center space-x-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Schedule Appointment</span>
        </a>
    </div>
</div>

<!-- Successful Patients Summary (Visible to Receptionist & Admin) -->
<?php if (!empty($patientStats) && is_array($patientStats)): ?>
<div class="mb-6 bg-white rounded-2xl border border-slate-200 shadow-xs p-4">
    <div class="flex items-center justify-between mb-3">
        <div class="flex items-center space-x-2">
            <i data-lucide="user-check" class="w-4 h-4 text-emerald-600"></i>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Successful Patients (Completed Appointments)</h3>
        </div>
        <span class="text-[11px] text-slate-400">Day · Week · Month · Year</span>
    </div>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
            <span class="font-semibold text-slate-600">Today</span>
            <span class="font-mono text-base font-extrabold text-slate-900"><?= (int)$patientStats['day'] ?></span>
        </div>
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
            <span class="font-semibold text-slate-600">This Week</span>
            <span class="font-mono text-base font-extrabold text-slate-900"><?= (int)$patientStats['week'] ?></span>
        </div>
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
            <span class="font-semibold text-slate-600">This Month</span>
            <span class="font-mono text-base font-extrabold text-slate-900"><?= (int)$patientStats['month'] ?></span>
        </div>
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
            <span class="font-semibold text-slate-600">This Year</span>
            <span class="font-mono text-base font-extrabold text-slate-900"><?= (int)$patientStats['year'] ?></span>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Filters & Search Bar -->
<div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs mb-6">
    <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 text-xs">
        <input type="hidden" name="page" value="appointments">

        <div>
            <label class="block font-semibold text-slate-600 mb-1">Search Client</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                    <i data-lucide="search" class="w-3.5 h-3.5"></i>
                </span>
                <input type="text" name="search" value="<?= htmlspecialchars($filterSearch) ?>" 
                       placeholder="Name, APT code, phone, concern..." 
                       class="w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-500">
            </div>
        </div>

        <div>
            <label class="block font-semibold text-slate-600 mb-1">Date</label>
            <input type="date" name="date" value="<?= htmlspecialchars($filterDate) ?>" 
                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-500">
        </div>

        <div>
            <label class="block font-semibold text-slate-600 mb-1">Status</label>
            <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-500">
                <option value="">All Statuses</option>
                <option value="pending_confirmation" <?= $filterStatus === 'pending_confirmation' ? 'selected' : '' ?>>Pending Confirmation (Online)</option>
                <option value="confirmed" <?= $filterStatus === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                <option value="in_progress" <?= $filterStatus === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="completed" <?= $filterStatus === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="cancelled" <?= $filterStatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                <option value="no_show" <?= $filterStatus === 'no_show' ? 'selected' : '' ?>>No Show</option>
            </select>
        </div>

        <div>
            <label class="block font-semibold text-slate-600 mb-1">Dentist</label>
            <select name="dentist_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-500">
                <option value="">All Dentists</option>
                <?php foreach ($dentists as $d): ?>
                    <option value="<?= $d['dentist_id'] ?>" <?= (isset($_GET['dentist_id']) && $_GET['dentist_id'] == $d['dentist_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($d['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="flex items-end space-x-2">
            <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-slate-900 text-white font-semibold rounded-lg transition">
                Filter
            </button>
            <a href="<?= BASE_URL ?>/index.php?page=appointments" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg transition">
                Reset
            </a>
        </div>
    </form>
</div>

<!-- Appointments Table -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[1000px] text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                    <th class="py-3 px-4 whitespace-nowrap">Code / Time</th>
                    <th class="py-3 px-4 whitespace-nowrap">Patient Name</th>
                    <th class="py-3 px-4 whitespace-nowrap">Dental Concern</th>
                    <th class="py-3 px-4 whitespace-nowrap">Dentist</th>
                    <th class="py-3 px-4 whitespace-nowrap">Source</th>
                    <th class="py-3 px-4 whitespace-nowrap">Status</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Action</th>
                </tr>
            </thead>
            <tbody id="appointmentsTableBody" data-paginate="10" class="divide-y divide-slate-100 text-slate-700">
                <?php if (empty($appointments)): ?>
                    <tr data-empty-row="1">
                        <td colspan="7" class="text-center py-8 text-slate-400 italic">No appointments match the selected filters.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($appointments as $apt): 
                        $statusDots = [
                            'pending_confirmation' => 'bg-amber-500',
                            'confirmed'            => 'bg-blue-500',
                            'in_progress'          => 'bg-violet-500',
                            'completed'            => 'bg-emerald-500',
                            'cancelled'            => 'bg-rose-500',
                            'no_show'              => 'bg-slate-400',
                        ];
                        $dotColor = $statusDots[$apt['status']] ?? 'bg-slate-400';
                        $patientName = $apt['patient_id'] ? ($apt['first_name'] . ' ' . $apt['last_name']) : $apt['guest_name'];
                        $aptViewUrl = BASE_URL . '/index.php?page=appointment_view&id=' . (int)$apt['id'];
                    ?>
                        <tr onclick="if (!event.target.closest('a,button')) window.location.href='<?= htmlspecialchars($aptViewUrl, ENT_QUOTES) ?>';"
                            class="hover:bg-slate-100/80 transition cursor-pointer group">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="font-mono font-bold text-teal-700 block"><?= htmlspecialchars($apt['appointment_code']) ?></span>
                                <span class="text-slate-500"><?= date('M d, Y', strtotime($apt['appointment_date'])) ?> • <?= date('h:i A', strtotime($apt['appointment_time'])) ?></span>
                            </td>
                            <td class="py-3 px-4 min-w-[140px]">
                                <span class="font-bold text-slate-900 block"><?= htmlspecialchars($patientName) ?></span>
                                <span class="text-[11px] text-slate-400 whitespace-nowrap"><?= htmlspecialchars($apt['patient_phone'] ?: $apt['guest_phone']) ?></span>
                            </td>
                            <td class="py-3 px-4 max-w-xs">
                                <p class="truncate" title="<?= htmlspecialchars($apt['dental_concern']) ?>">
                                    <?= htmlspecialchars($apt['dental_concern']) ?>
                                </p>
                                <?php if (!empty($apt['previous_doctor_note']['doctor_notes'])): ?>
                                    <p class="text-[10px] text-amber-700 bg-amber-50 border border-amber-200 rounded px-1.5 py-0.5 mt-1 truncate"
                                       title="<?= htmlspecialchars($apt['previous_doctor_note']['doctor_notes']) ?>">
                                        <strong>Prior Dr. Note:</strong> <?= htmlspecialchars($apt['previous_doctor_note']['doctor_notes']) ?>
                                    </p>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <?php $asgnName = $apt['assigned_dentist_name'] ?? 'Not Assigned'; ?>
                                <span class="font-medium text-slate-800 block"><?= htmlspecialchars((stripos(trim($asgnName), 'Dr.') === 0 || $asgnName === 'Not Assigned' ? '' : 'Dr. ') . $asgnName) ?></span>
                                <?php if (!empty($apt['preferred_dentist_name']) && $apt['preferred_dentist_name'] !== $apt['assigned_dentist_name']): ?>
                                    <span class="text-[10px] text-amber-600 block" title="Reassigned from preferred dentist">
                                        (Pref: <?= htmlspecialchars((stripos(trim($apt['preferred_dentist_name']), 'Dr.') === 0 ? '' : 'Dr. ') . $apt['preferred_dentist_name']) ?>)
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="capitalize text-slate-500"><?= str_replace('_', ' ', $apt['source']) ?></span>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white border border-slate-200 text-[11px] font-semibold text-slate-700 capitalize whitespace-nowrap shadow-2xs">
                                    <span class="w-1.5 h-1.5 rounded-full <?= $dotColor ?>"></span>
                                    <span><?= str_replace('_', ' ', $apt['status']) ?></span>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <a href="<?= htmlspecialchars($aptViewUrl) ?>" 
                                   class="inline-flex items-center justify-center space-x-1 px-3 py-1.5 bg-slate-100 group-hover:bg-slate-900 group-hover:text-white hover:bg-slate-900 hover:text-white text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-2xs whitespace-nowrap transition">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    <span>Manage</span>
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

