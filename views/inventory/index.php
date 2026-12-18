<?php
$pageTitle = 'Dental Supplies & Mother Inventory';
require_once __DIR__ . '/../layouts/header.php';
$userRole = Session::role();
$isAdmin = ($userRole === 'admin');
$activeType = $_GET['type'] ?? '';

$countAll = 0;
$countCons = 0;
$countIns = 0;
$countEqp = 0;
$totalInventoryValue = 0.0;
foreach ($supplies as $rowCount) {
    $countAll++;
    $t = $rowCount['item_type'] ?? 'Consumable';
    if ($t === 'Consumable') $countCons++;
    elseif ($t === 'Instrument') $countIns++;
    elseif ($t === 'Equipment') $countEqp++;
    if ($isAdmin && isset($rowCount['unit_cost'])) {
        $totalInventoryValue += ((int)$rowCount['current_stock'] * (float)$rowCount['unit_cost']);
    }
}
?>

<!-- Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Clinic Mother Inventory, Supplies &amp; Equipment</h2>
        <p class="text-xs text-slate-500 mt-1">
            <?= $isAdmin
                ? 'Manage clinic consumables, reusable instruments, fixed equipment, stock levels, and admin unit costs.'
                : 'Manage clinic consumables, reusable instruments, fixed equipment, stock counts, and supply requests from reception & dentists.' ?>
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <?php if ($isAdmin): ?>
            <div class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs shadow-2xs">
                <span class="text-slate-400 uppercase font-bold text-[10px] block">Inventory Value (Admin Only)</span>
                <span class="font-mono font-extrabold text-slate-900 text-sm"><?= APP_CURRENCY ?><?= number_format($totalInventoryValue, 2) ?></span>
            </div>
        <?php endif; ?>
        <button onclick="document.getElementById('addItemModal').classList.remove('hidden')" 
                class="inline-flex items-center space-x-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Add Inventory Item</span>
        </button>
    </div>
</div>

<!-- Pending Supply Requests Queue (From Front Desk & Dentists) -->
<?php if (!empty($pendingRequests)): ?>
    <div class="mb-6 bg-white rounded-xl border border-slate-200 border-l-4 border-l-teal-600 shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center space-x-2.5">
                <i data-lucide="inbox" class="w-4 h-4 text-teal-600"></i>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">
                    Pending Supply &amp; Equipment Requests
                </h3>
                <span class="px-2 py-0.5 rounded bg-teal-600 text-white font-mono text-[10px] font-bold">
                    <?= count($pendingRequests) ?>
                </span>
            </div>
            <span class="text-[11px] text-slate-500">Requested by Front Desk or Dentist — review &amp; issue to release from inventory</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                        <th class="py-2.5 px-5 whitespace-nowrap">Appointment</th>
                        <th class="py-2.5 px-5 whitespace-nowrap">Patient</th>
                        <th class="py-2.5 px-5 whitespace-nowrap">Requested By</th>
                        <th class="py-2.5 px-5">Items Requested</th>
                        <th class="py-2.5 px-5 text-right whitespace-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php foreach ($pendingRequests as $pr): ?>
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-5 whitespace-nowrap">
                                <span class="font-mono font-semibold text-slate-900"><?= htmlspecialchars($pr['appointment_code']) ?></span>
                                <span class="block text-[10px] text-slate-400"><?= date('M d, Y', strtotime($pr['appointment_date'])) ?></span>
                            </td>
                            <td class="py-3 px-5 font-semibold text-slate-900 whitespace-nowrap">
                                <?= htmlspecialchars($pr['patient_name']) ?>
                            </td>
                            <td class="py-3 px-5 text-slate-600 whitespace-nowrap">
                                <?= htmlspecialchars($pr['requested_by_name'] ?? 'Staff') ?>
                                <span class="block text-[10px] text-amber-600 font-semibold"><?= (int)$pr['pending_items_count'] ?> item(s) pending</span>
                            </td>
                            <td class="py-3 px-5 text-slate-600 max-w-md truncate" title="<?= htmlspecialchars($pr['items_summary']) ?>">
                                <?= htmlspecialchars($pr['items_summary']) ?>
                            </td>
                            <td class="py-3 px-5 text-right whitespace-nowrap">
                                <a href="<?= BASE_URL ?>/index.php?page=appointment_view&id=<?= (int)$pr['id'] ?>#supply-requests-section"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-[11px] font-semibold rounded-lg transition">
                                    <span>Review &amp; Issue</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Procedures Awaiting Material / Tool Log -->
<?php if (!empty($pendingMaterialLogs)): ?>
    <div class="mb-6 bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center space-x-2.5">
                <i data-lucide="clipboard-check" class="w-4 h-4 text-slate-700"></i>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">
                    Procedures Awaiting Material / Tool Log
                </h3>
                <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-[10px] font-bold">
                    <?= count($pendingMaterialLogs) ?>
                </span>
            </div>
            <span class="text-[11px] text-slate-500">Performed by dentist — prepare or log items used</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                        <th class="py-2.5 px-5 whitespace-nowrap">Appointment</th>
                        <th class="py-2.5 px-5 whitespace-nowrap">Patient</th>
                        <th class="py-2.5 px-5">Procedure(s) Performed</th>
                        <th class="py-2.5 px-5 text-right whitespace-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php foreach ($pendingMaterialLogs as $pml): ?>
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-5 whitespace-nowrap">
                                <span class="font-mono font-semibold text-slate-900"><?= htmlspecialchars($pml['appointment_code']) ?></span>
                                <span class="block text-[10px] text-slate-400"><?= date('M d, Y', strtotime($pml['appointment_date'])) ?></span>
                            </td>
                            <td class="py-3 px-5 font-semibold text-slate-900 whitespace-nowrap">
                                <?= htmlspecialchars($pml['patient_name']) ?>
                            </td>
                            <td class="py-3 px-5 text-slate-600">
                                <?= htmlspecialchars($pml['procedures_list']) ?>
                            </td>
                            <td class="py-3 px-5 text-right whitespace-nowrap">
                                <a href="<?= BASE_URL ?>/index.php?page=appointment_view&id=<?= (int)$pml['id'] ?>#supply-requests-section"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-semibold rounded-lg transition">
                                    <span>Log Materials</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Low Stock Warning Alerts (Consumables Only) -->
<?php if (!empty($lowStock)): ?>
    <div class="mb-6 bg-white rounded-xl border border-slate-200 border-l-4 border-l-amber-500 shadow-xs overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between gap-2">
            <div class="flex items-center space-x-2">
                <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">
                    Low Stock Consumable Alerts
                </h3>
                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-mono text-[10px] font-bold">
                    <?= count($lowStock) ?>
                </span>
            </div>
            <span class="text-[11px] text-slate-500">Consumables at or below reorder threshold</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 divide-y sm:divide-y-0 sm:gap-px bg-slate-100 max-h-60 overflow-y-auto">
            <?php foreach ($lowStock as $ls): ?>
                <div class="p-3.5 bg-white text-xs flex justify-between items-center gap-3">
                    <div class="min-w-0">
                        <span class="font-semibold text-slate-900 block truncate"><?= htmlspecialchars($ls['item_name']) ?></span>
                        <span class="text-[11px] text-slate-400">Reorder at <?= $ls['reorder_level'] ?> <?= htmlspecialchars($ls['unit_of_measure']) ?></span>
                    </div>
                    <span class="px-2 py-1 rounded font-mono text-[11px] font-bold text-rose-700 bg-rose-50 border border-rose-200 shrink-0">
                        <?= $ls['current_stock'] ?> <?= htmlspecialchars($ls['unit_of_measure']) ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Filter Tabs & Search Bar -->
<div class="mb-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
    <div class="flex flex-wrap items-center gap-1.5 text-xs">
        <a href="<?= BASE_URL ?>/index.php?page=inventory"
           class="px-3.5 py-2 rounded-xl font-semibold transition <?= $activeType === '' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
            All Items
        </a>
        <a href="<?= BASE_URL ?>/index.php?page=inventory&type=Consumable"
           class="px-3.5 py-2 rounded-xl font-semibold transition <?= $activeType === 'Consumable' ? 'bg-teal-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
            Consumables / Perishables
        </a>
        <a href="<?= BASE_URL ?>/index.php?page=inventory&type=Instrument"
           class="px-3.5 py-2 rounded-xl font-semibold transition <?= $activeType === 'Instrument' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
            Reusable Instruments
        </a>
        <a href="<?= BASE_URL ?>/index.php?page=inventory&type=Equipment"
           class="px-3.5 py-2 rounded-xl font-semibold transition <?= $activeType === 'Equipment' ? 'bg-amber-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
            Fixed Equipment
        </a>
    </div>

    <div class="relative w-full md:w-72">
        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
        <input type="text" id="invSearchInput" oninput="filterInventoryRows(this.value)" placeholder="Search item code, name, or category..."
               class="w-full pl-9 pr-3 py-2 bg-white border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-teal-500">
    </div>
</div>

<!-- Inventory Table -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                    <th class="py-3 px-4 whitespace-nowrap">Code</th>
                    <th class="py-3 px-4 whitespace-nowrap">Item Description &amp; Classification</th>
                    <th class="py-3 px-4 whitespace-nowrap">Category</th>
                    <th class="py-3 px-4 whitespace-nowrap">Unit</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Count / Stock</th>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Reorder</th>
                    <?php if ($isAdmin): ?>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Unit Cost</th>
                    <?php endif; ?>
                    <th class="py-3 px-4 text-center whitespace-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700" id="inventoryTableBody" data-paginate="10">
                <?php foreach ($supplies as $s): 
                    $itemType = $s['item_type'] ?? 'Consumable';
                    $isCons = ($itemType === 'Consumable');
                    $isLow = $isCons && ((int)$s['current_stock'] <= (int)$s['reorder_level']);
                    $typeBadge = match ($itemType) {
                        'Instrument' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                        'Equipment'  => 'bg-amber-50 text-amber-800 border-amber-200',
                        default      => 'bg-teal-50 text-teal-700 border-teal-200',
                    };
                    $searchText = strtolower($s['item_code'] . ' ' . $s['item_name'] . ' ' . $s['category'] . ' ' . $itemType);
                ?>
                    <tr class="inv-row hover:bg-slate-50 transition" data-search="<?= htmlspecialchars($searchText) ?>">
                        <td class="py-3 px-4 font-mono font-bold text-teal-700 whitespace-nowrap"><?= htmlspecialchars($s['item_code']) ?></td>
                        <td class="py-3 px-4 min-w-[200px]">
                            <span class="font-bold text-slate-900 block"><?= htmlspecialchars($s['item_name']) ?></span>
                            <div class="flex flex-wrap items-center gap-1 mt-1">
                                <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-bold uppercase border <?= $typeBadge ?>">
                                    <?= htmlspecialchars($itemType) ?>
                                </span>
                                <?php if ($isCons && !empty($s['is_perishable'])): ?>
                                    <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-bold uppercase bg-rose-50 text-rose-700 border border-rose-200">
                                        Perishable
                                    </span>
                                <?php elseif (!$isCons): ?>
                                    <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-medium bg-slate-100 text-slate-500">
                                        Non-Deducting
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium whitespace-nowrap"><?= htmlspecialchars($s['category']) ?></span>
                        </td>
                        <td class="py-3 px-4 text-slate-600 whitespace-nowrap"><?= htmlspecialchars($s['unit_of_measure']) ?></td>
                        <td class="py-3 px-4 text-center font-mono whitespace-nowrap">
                            <span class="inline-block px-2.5 py-1 rounded-full font-bold text-xs whitespace-nowrap <?= $isLow ? 'bg-rose-100 text-rose-800' : ((int)$s['current_stock'] === 0 ? 'bg-slate-100 text-slate-500' : 'bg-emerald-100 text-emerald-800') ?>">
                                <?= (int)$s['current_stock'] ?>
                            </span>
                            <?php if ($s['old_qty'] !== null || $s['new_qty'] !== null): ?>
                                <span class="block text-[10px] text-slate-400 mt-0.5">
                                    Old: <?= (int)($s['old_qty'] ?? 0) ?> • New: <?= (int)($s['new_qty'] ?? 0) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-4 text-center font-mono text-slate-400 whitespace-nowrap"><?= (int)$s['reorder_level'] ?></td>
                        <?php if ($isAdmin): ?>
                            <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                <button type="button" onclick="promptUnitCost(<?= (int)$s['id'] ?>, '<?= addslashes(htmlspecialchars($s['item_name'])) ?>', <?= (float)($s['unit_cost'] ?? 0) ?>)"
                                        class="hover:text-teal-700 underline decoration-dotted cursor-pointer" title="Click to set/edit Admin unit cost">
                                    <?= APP_CURRENCY ?><?= number_format((float)($s['unit_cost'] ?? 0), 2) ?>
                                </button>
                            </td>
                        <?php endif; ?>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            <button onclick="promptStockAdjustment(<?= (int)$s['id'] ?>, '<?= addslashes(htmlspecialchars($s['item_name'])) ?>')" 
                                    class="inline-flex items-center justify-center space-x-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-900 hover:text-white font-semibold rounded-xl border border-slate-200 shadow-2xs whitespace-nowrap transition cursor-pointer">
                                <i data-lucide="package-plus" class="w-3.5 h-3.5"></i>
                                <span>Adjust / Restock</span>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Supply / Equipment Modal -->
<div id="addItemModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-lg w-full overflow-hidden animate-fade">
        <div class="bg-gradient-to-r from-teal-700 to-cyan-700 text-white p-5 flex items-center justify-between">
            <h3 class="font-bold text-base">Add Item to Mother Inventory</h3>
            <button onclick="document.getElementById('addItemModal').classList.add('hidden')" class="text-white/80 hover:text-white p-1 rounded-lg">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/index.php?page=inventory_store" method="POST" class="p-6 space-y-4">
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Item Code <span class="text-rose-500">*</span></label>
                    <input type="text" name="item_code" required placeholder="e.g. SUP-150" 
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Classification</label>
                    <select name="item_type" onchange="togglePerishableBox(this.value)" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                        <option value="Consumable">Consumable (Deducts Stock)</option>
                        <option value="Instrument">Reusable Instrument (No Deduction)</option>
                        <option value="Equipment">Fixed Equipment (No Deduction)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Category</label>
                    <input type="text" name="category" placeholder="e.g. Restorative, Surgery" 
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Item Description <span class="text-rose-500">*</span></label>
                <input type="text" name="item_name" required placeholder="e.g. Articaine 4% Anesthesia Carpules" 
                       class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Unit</label>
                    <input type="text" name="unit_of_measure" required placeholder="e.g. carpule, piece" 
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Initial Count</label>
                    <input type="number" min="0" name="current_stock" value="20" required 
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Reorder Point</label>
                    <input type="number" min="0" name="reorder_level" value="5" required 
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
            </div>

            <div id="perishableCheckWrap" class="flex items-center space-x-2">
                <input type="checkbox" name="is_perishable" id="chkPerishable" value="1" checked class="rounded text-teal-600">
                <label for="chkPerishable" class="text-xs text-slate-700">Mark as Perishable (tracks expiration/consumable alerts)</label>
            </div>

            <?php if ($isAdmin): ?>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Unit Cost (<?= APP_CURRENCY ?> — Admin Only)</label>
                    <input type="number" step="0.01" min="0" name="unit_cost" value="0.00" 
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
                </div>
            <?php endif; ?>

            <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('addItemModal').classList.add('hidden')" class="px-4 py-2 bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg shadow-sm">
                    Save Item
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Stock Adjustment Form Modal -->
<div id="adjustStockModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-sm w-full overflow-hidden animate-fade">
        <div class="bg-slate-800 text-white p-4 flex items-center justify-between">
            <h3 class="font-bold text-sm">Adjust Stock Level</h3>
            <button onclick="document.getElementById('adjustStockModal').classList.add('hidden')" class="text-white/80 hover:text-white p-1">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/index.php?page=inventory_adjust" method="POST" class="p-5 space-y-3">
            <input type="hidden" name="supply_id" id="adjSupplyId">
            <div>
                <span class="text-xs text-slate-500 uppercase font-bold block mb-1">Inventory Item</span>
                <p id="adjSupplyName" class="text-xs font-bold text-slate-800"></p>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Quantity to Add (or Subtract with -)</label>
                <input type="number" name="adjustment_qty" required placeholder="e.g. +20 or -5" 
                       class="w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono font-bold">
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('adjustStockModal').classList.add('hidden')" class="px-3 py-1.5 bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg">
                    Update Stock
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- Admin-Only Unit Cost Modal -->
<div id="editCostModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-sm w-full overflow-hidden animate-fade">
        <div class="bg-slate-900 text-white p-4 flex items-center justify-between">
            <h3 class="font-bold text-sm">Set Unit Cost (Admin Only)</h3>
            <button onclick="document.getElementById('editCostModal').classList.add('hidden')" class="text-white/80 hover:text-white p-1">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/index.php?page=inventory_update_cost" method="POST" class="p-5 space-y-3">
            <input type="hidden" name="supply_id" id="costSupplyId">
            <div>
                <span class="text-xs text-slate-500 uppercase font-bold block mb-1">Inventory Item</span>
                <p id="costSupplyName" class="text-xs font-bold text-slate-800"></p>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Unit Cost (<?= APP_CURRENCY ?>)</label>
                <input type="number" step="0.01" min="0" name="unit_cost" id="costInputVal" required 
                       class="w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono font-bold">
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('editCostModal').classList.add('hidden')" class="px-3 py-1.5 bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg">
                    Save Cost
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function promptStockAdjustment(id, name) {
    document.getElementById('adjSupplyId').value = id;
    document.getElementById('adjSupplyName').innerText = name;
    document.getElementById('adjustStockModal').classList.remove('hidden');
}

function promptUnitCost(id, name, currentCost) {
    const modal = document.getElementById('editCostModal');
    if (!modal) return;
    document.getElementById('costSupplyId').value = id;
    document.getElementById('costSupplyName').innerText = name;
    document.getElementById('costInputVal').value = parseFloat(currentCost || 0).toFixed(2);
    modal.classList.remove('hidden');
}

function togglePerishableBox(itemType) {
    const wrap = document.getElementById('perishableCheckWrap');
    const chk = document.getElementById('chkPerishable');
    if (!wrap || !chk) return;
    if (itemType === 'Consumable') {
        wrap.classList.remove('hidden');
        chk.checked = true;
    } else {
        wrap.classList.add('hidden');
        chk.checked = false;
    }
}

function filterInventoryRows(query) {
    const q = (query || '').trim().toLowerCase();
    const tbody = document.getElementById('inventoryTableBody');
    if (!tbody) return;
    tbody.querySelectorAll('.inv-row').forEach(row => {
        const hay = row.dataset.search || '';
        row.dataset.filteredOut = (!q || hay.includes(q)) ? '0' : '1';
    });
    if (typeof window.refreshTablePagination === 'function') {
        window.refreshTablePagination(tbody, true);
    }
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
