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
foreach ($supplies as $rowCount) {
    $countAll++;
    $t = $rowCount['item_type'] ?? 'Consumable';
    if ($t === 'Consumable') $countCons++;
    elseif ($t === 'Instrument') $countIns++;
    elseif ($t === 'Equipment') $countEqp++;
}
?>

<!-- Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Clinic Mother Inventory, Supplies &amp; Equipment</h2>
        <p class="text-xs text-slate-500 mt-1">
            <?php if ($isAdmin): ?>
                Manage clinic consumables, reusable instruments, fixed equipment, stock levels, edits, and item removals.
            <?php else: ?>
                Manage clinic consumables, reusable instruments, fixed equipment, stock counts, and supply requests from reception &amp; dentists.
            <?php endif; ?>
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <div class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs shadow-2xs">
            <span class="text-slate-400 uppercase font-bold text-[10px] block">Active Inventory Items</span>
            <span class="font-mono font-extrabold text-slate-900 text-sm"><?= (int)$countAll ?></span>
            <span class="text-[10px] text-slate-500 ml-1">
                (Cons: <?= (int)$countCons ?> &bull; Ins: <?= (int)$countIns ?> &bull; Eqp: <?= (int)$countEqp ?>)
            </span>
        </div>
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
        <a href="<?= BASE_URL ?>/index.php?page=inventory&type=Perishable"
           class="px-3.5 py-2 rounded-xl font-semibold transition <?= $activeType === 'Perishable' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-rose-700 hover:bg-rose-50' ?>">
            Perishables Only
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
                    $itemPayload = htmlspecialchars(json_encode([
                        'id'         => (int)$s['id'],
                        'code'       => $s['item_code'],
                        'name'       => $s['item_name'],
                        'category'   => $s['category'],
                        'type'       => $itemType,
                        'perishable' => (int)$s['is_perishable'],
                        'unit'       => $s['unit_of_measure'],
                        'stock'      => (int)$s['current_stock'],
                        'reorder'    => (int)$s['reorder_level'],
                    ], JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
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
                        </td>
                        <td class="py-3 px-4 text-center font-mono text-slate-400 whitespace-nowrap"><?= (int)$s['reorder_level'] ?></td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            <button type="button" data-item="<?= $itemPayload ?>" onclick="openManageItemModal(this)"
                                    class="inline-flex items-center justify-center space-x-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-900 hover:text-white font-semibold rounded-xl border border-slate-200 shadow-2xs whitespace-nowrap transition cursor-pointer">
                                <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                                <span>Manage / Adjust</span>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Supply / Instrument / Equipment Modal -->
<div id="addItemModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-lg w-full overflow-hidden animate-fade">
        <div class="bg-gradient-to-r from-teal-700 to-cyan-700 text-white p-5 flex items-center justify-between">
            <h3 class="font-bold text-base">Add Item to Mother Inventory</h3>
            <button onclick="document.getElementById('addItemModal').classList.add('hidden')" class="text-white/80 hover:text-white p-1 rounded-lg">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/index.php?page=inventory_store" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="return_type" value="<?= htmlspecialchars($activeType) ?>">
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Item Code <span class="text-rose-500">*</span></label>
                    <input type="text" name="item_code" required placeholder="e.g. SUP-150"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Classification</label>
                    <select name="item_type" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                        <option value="Consumable">Consumable (Non-Perishable — Deducts Stock)</option>
                        <option value="Consumable_Perishable">Consumable &amp; Perishable (Dual Class — Deducts Stock)</option>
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

<!-- Dynamic 3-Tab Manage Item Modal (Consumables, Reusable Instruments & Fixed Equipment) -->
<div id="manageItemModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 max-w-lg w-full overflow-hidden animate-fade">
        <div class="bg-slate-900 text-white px-5 py-4 flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="font-bold text-sm" id="mgModalTitle">Manage Item</h3>
                    <span id="mgTypeBadge" class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-white/15 text-white"></span>
                    <span id="mgPerishableBadge" class="hidden px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-rose-500/90 text-white">Perishable</span>
                </div>
                <p class="text-[11px] text-slate-300 mt-0.5" id="mgModalMeta"></p>
            </div>
            <button type="button" onclick="closeManageItemModal()" class="text-white/80 hover:text-white p-1">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Tabs: Stock (+/-), Edit Details, Remove Item -->
        <div class="px-5 pt-3 border-b border-slate-200 bg-slate-50 flex flex-wrap gap-1.5 text-xs">
            <button type="button" data-mg-tab="stock" onclick="switchManageTab('stock')" class="mg-tab-btn px-3.5 py-2 rounded-t-lg font-semibold border border-b-0">
                Restock / Damaged
            </button>
            <button type="button" data-mg-tab="edit" onclick="switchManageTab('edit')" class="mg-tab-btn px-3.5 py-2 rounded-t-lg font-semibold border border-b-0">
                Edit Item Details
            </button>
            <button type="button" data-mg-tab="remove" onclick="switchManageTab('remove')" class="mg-tab-btn px-3.5 py-2 rounded-t-lg font-semibold border border-b-0">
                Remove Item
            </button>
        </div>

        <div class="p-5 text-xs">
            <!-- Tab 1: Restock (+ Add) / Damaged (- Remove) -->
            <div id="mgPanelStock" class="mg-tab-panel space-y-4">
                <form action="<?= BASE_URL ?>/index.php?page=inventory_adjust" method="POST" class="space-y-3.5">
                    <input type="hidden" name="supply_id" class="mg-id-input">
                    <input type="hidden" name="return_type" value="<?= htmlspecialchars($activeType) ?>">
                    <input type="hidden" name="adjustment_direction" id="mgAdjDirection" value="add">

                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" id="mgDirAddBtn" onclick="setAdjustDirection('add')"
                                class="p-2.5 rounded-xl border font-bold text-center cursor-pointer transition">
                            + Add / Restock
                        </button>
                        <button type="button" id="mgDirRemBtn" onclick="setAdjustDirection('remove')"
                                class="p-2.5 rounded-xl border font-bold text-center cursor-pointer transition">
                            - Remove Damaged / Deduct
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div id="mgSingleQtyWrap">
                            <label class="block font-bold text-slate-700 uppercase mb-1">Quantity (<span class="mg-unit-label">unit</span>) <span class="text-rose-500">*</span></label>
                            <input type="number" name="adjustment_amount" id="mgAdjAmount" min="1" value="1" required oninput="updateAdjustPreview()"
                                   class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold text-sm">
                        </div>
                        <div id="mgReasonWrap">
                            <label class="block font-bold text-slate-700 uppercase mb-1">Reason</label>
                            <select name="adjustment_reason" id="mgAdjReason" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                            </select>
                        </div>
                    </div>

                    <!-- Optional Box / Pack Restock Helper (Only visible on Add / Restock) -->
                    <div id="mgPackToggleWrap" class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-2.5">
                        <label class="inline-flex items-center space-x-2 text-slate-700 font-semibold cursor-pointer">
                            <input type="checkbox" name="pack_mode" id="mgPackChk" value="1" onchange="togglePackRestock(this.checked)" class="rounded text-teal-600">
                            <span>Restocking by Box / Pack? (auto-convert to individual <span class="mg-unit-label">units</span>)</span>
                        </label>
                        <div id="mgPackFields" class="hidden grid grid-cols-2 gap-3 pt-1">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Boxes / Packs Received</label>
                                <input type="number" name="pack_count" id="mgPackCount" min="1" value="1" oninput="updateAdjustPreview()"
                                       class="w-full p-2 bg-white border border-slate-200 rounded-lg font-mono font-bold">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1"><span class="mg-unit-label">Pieces</span> inside 1 Box/Pack</label>
                                <input type="number" name="units_per_pack" id="mgUnitsPerPack" min="1" value="50" oninput="updateAdjustPreview()"
                                       class="w-full p-2 bg-white border border-slate-200 rounded-lg font-mono font-bold">
                            </div>
                        </div>
                    </div>

                    <div id="mgStockPreviewBox" class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between">
                        <span class="font-semibold text-slate-700" id="mgStockPreviewLabel">Resulting Stock:</span>
                        <span class="font-mono font-extrabold text-slate-900 text-sm" id="mgStockPreviewVal">-</span>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" onclick="closeManageItemModal()" class="px-4 py-2 bg-slate-200 text-slate-700 font-semibold rounded-lg">Cancel</button>
                        <button type="submit" id="mgAdjSubmitBtn" class="px-5 py-2 bg-teal-600 hover:bg-teal-700 text-white font-semibold rounded-lg">Apply Stock Update</button>
                    </div>
                </form>
            </div>

            <!-- Tab 2: Edit Item Details -->
            <div id="mgPanelEdit" class="mg-tab-panel hidden">
                <form action="<?= BASE_URL ?>/index.php?page=inventory_update" method="POST" class="space-y-3.5">
                    <input type="hidden" name="supply_id" class="mg-id-input">
                    <input type="hidden" name="return_type" value="<?= htmlspecialchars($activeType) ?>">

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 uppercase mb-1">Item Code <span class="text-rose-500">*</span></label>
                            <input type="text" name="item_code" id="mgEditCode" required class="w-full p-2 bg-slate-50 border border-slate-200 rounded-xl font-mono">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 uppercase mb-1">Classification</label>
                            <select name="item_type" id="mgEditType" class="w-full p-2 bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                                <option value="Consumable">Consumable (Non-Perishable)</option>
                                <option value="Consumable_Perishable">Consumable &amp; Perishable</option>
                                <option value="Instrument">Reusable Instrument</option>
                                <option value="Equipment">Fixed Equipment</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 uppercase mb-1">Category</label>
                            <input type="text" name="category" id="mgEditCategory" class="w-full p-2 bg-slate-50 border border-slate-200 rounded-xl">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase mb-1">Item Description <span class="text-rose-500">*</span></label>
                        <input type="text" name="item_name" id="mgEditName" required class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 uppercase mb-1">Unit</label>
                            <input type="text" name="unit_of_measure" id="mgEditUnit" required class="w-full p-2 bg-slate-50 border border-slate-200 rounded-xl">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 uppercase mb-1">Current Count</label>
                            <input type="number" min="0" name="current_stock" id="mgEditStock" required class="w-full p-2 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 uppercase mb-1">Reorder Point</label>
                            <input type="number" min="0" name="reorder_level" id="mgEditReorder" required class="w-full p-2 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" onclick="closeManageItemModal()" class="px-4 py-2 bg-slate-200 text-slate-700 font-semibold rounded-lg">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-black text-white font-semibold rounded-lg">Save Changes</button>
                    </div>
                </form>
            </div>

            <!-- Tab 3: Remove Item (Works safely for Consumables, Instruments & Equipment) -->
            <div id="mgPanelRemove" class="mg-tab-panel hidden space-y-4">
                <form action="<?= BASE_URL ?>/index.php?page=inventory_delete" method="POST"
                      onsubmit="return confirm('Remove this item from active inventory?');" class="space-y-4">
                    <input type="hidden" name="supply_id" class="mg-id-input">
                    <input type="hidden" name="return_type" value="<?= htmlspecialchars($activeType) ?>">

                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 space-y-1">
                        <p class="font-bold">Remove <span id="mgDeleteName" class="underline">this item</span> from inventory?</p>
                        <p class="text-[11px] text-rose-700">
                            Items never used in patient appointments will be permanently deleted. Items with existing patient visit records will be deactivated and hidden from active lists cleanly so visit history stays intact.
                        </p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" onclick="closeManageItemModal()" class="px-4 py-2 bg-slate-200 text-slate-700 font-semibold rounded-lg">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold rounded-lg">
                            Remove Item from Inventory
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let activeManagedItem = null;

function openManageItemModal(btn) {
    const item = JSON.parse(btn.getAttribute('data-item'));
    activeManagedItem = item;

    document.querySelectorAll('.mg-id-input').forEach(el => el.value = item.id);
    document.querySelectorAll('.mg-unit-label').forEach(el => el.textContent = item.unit || 'unit');
    document.getElementById('mgModalTitle').textContent = item.name;
    document.getElementById('mgTypeBadge').textContent = item.type;
    const isPerish = (item.type === 'Consumable' && parseInt(item.perishable, 10) === 1);
    document.getElementById('mgPerishableBadge')?.classList.toggle('hidden', !isPerish);
    document.getElementById('mgModalMeta').textContent = item.code + ' • Current Stock: ' + item.stock + ' ' + item.unit;
    document.getElementById('mgDeleteName').textContent = item.name + ' (' + item.code + ')';

    // Populate Edit tab fields
    document.getElementById('mgEditCode').value = item.code;
    document.getElementById('mgEditType').value = isPerish ? 'Consumable_Perishable' : item.type;
    document.getElementById('mgEditCategory').value = item.category;
    document.getElementById('mgEditName').value = item.name;
    document.getElementById('mgEditUnit').value = item.unit;
    document.getElementById('mgEditStock').value = item.stock;
    document.getElementById('mgEditReorder').value = item.reorder;

    document.getElementById('mgAdjAmount').value = '1';
    const pChk = document.getElementById('mgPackChk');
    if (pChk) { pChk.checked = false; togglePackRestock(false); }
    setAdjustDirection('add');
    switchManageTab('stock');
    document.getElementById('manageItemModal').classList.remove('hidden');
}

function closeManageItemModal() {
    document.getElementById('manageItemModal').classList.add('hidden');
}

function switchManageTab(tab) {
    const map = { stock: 'mgPanelStock', edit: 'mgPanelEdit', remove: 'mgPanelRemove' };
    document.querySelectorAll('.mg-tab-panel').forEach(p => p.classList.add('hidden'));
    const target = document.getElementById(map[tab] || 'mgPanelStock');
    if (target) target.classList.remove('hidden');

    document.querySelectorAll('.mg-tab-btn').forEach(btn => {
        const active = btn.dataset.mgTab === tab;
        btn.className = 'mg-tab-btn px-3.5 py-2 rounded-t-lg font-semibold border border-b-0 ' +
            (active ? 'bg-white text-slate-900 border-slate-200' : 'bg-transparent text-slate-500 border-transparent hover:text-slate-800');
    });
}

function setAdjustDirection(dir) {
    document.getElementById('mgAdjDirection').value = dir;
    const addBtn = document.getElementById('mgDirAddBtn');
    const remBtn = document.getElementById('mgDirRemBtn');
    const reasonSel = document.getElementById('mgAdjReason');
    const isAdd = (dir === 'add');
    const isTool = activeManagedItem && activeManagedItem.type !== 'Consumable';

    const packWrap = document.getElementById('mgPackToggleWrap');
    if (isAdd) {
        addBtn.className = 'p-2.5 rounded-xl border border-emerald-700 bg-emerald-600 text-white font-bold text-center cursor-pointer transition';
        remBtn.className = 'p-2.5 rounded-xl border border-slate-200 bg-white text-slate-600 font-bold text-center cursor-pointer transition';
        const addReasons = isTool
            ? ['New Units / Restock', 'Repaired & Returned to Stock', 'Physical Count Correction']
            : ['Restock Delivery', 'Returned Unused to Stock', 'Physical Count Correction'];
        reasonSel.innerHTML = addReasons.map(r => '<option value="' + r + '">' + r + '</option>').join('');
        if (packWrap) packWrap.classList.remove('hidden');
    } else {
        remBtn.className = 'p-2.5 rounded-xl border border-rose-700 bg-rose-600 text-white font-bold text-center cursor-pointer transition';
        addBtn.className = 'p-2.5 rounded-xl border border-slate-200 bg-white text-slate-600 font-bold text-center cursor-pointer transition';
        const remReasons = isTool
            ? ['Damaged / Unserviceable', 'Lost / Missing', 'Retired / Disposed']
            : ['Damaged / Spoiled', 'Expired Disposal', 'Lost / Missing', 'Physical Count Correction'];
        reasonSel.innerHTML = remReasons.map(r => '<option value="' + r + '">' + r + '</option>').join('');
        const pChk = document.getElementById('mgPackChk');
        if (pChk) { pChk.checked = false; togglePackRestock(false); }
        if (packWrap) packWrap.classList.add('hidden');
    }
    updateAdjustPreview();
}

function togglePackRestock(checked) {
    const singleWrap = document.getElementById('mgSingleQtyWrap');
    const reasonWrap = document.getElementById('mgReasonWrap');
    const packFields = document.getElementById('mgPackFields');
    const adjInp = document.getElementById('mgAdjAmount');
    const packCnt = document.getElementById('mgPackCount');
    const perPack = document.getElementById('mgUnitsPerPack');
    if (!singleWrap || !packFields) return;
    if (checked) {
        singleWrap.classList.add('hidden');
        if (reasonWrap) reasonWrap.classList.add('col-span-2');
        packFields.classList.remove('hidden');
        if (adjInp) adjInp.required = false;
        if (packCnt) packCnt.required = true;
        if (perPack) perPack.required = true;
    } else {
        singleWrap.classList.remove('hidden');
        if (reasonWrap) reasonWrap.classList.remove('col-span-2');
        packFields.classList.add('hidden');
        if (adjInp) adjInp.required = true;
        if (packCnt) packCnt.required = false;
        if (perPack) perPack.required = false;
    }
    updateAdjustPreview();
}

function updateAdjustPreview() {
    if (!activeManagedItem) return;
    const dir = document.getElementById('mgAdjDirection').value;
    const isPack = (dir === 'add' && document.getElementById('mgPackChk')?.checked);
    let amt = 0;
    let prefix = '';
    if (isPack) {
        const boxes = Math.max(0, parseInt(document.getElementById('mgPackCount')?.value || '0', 10));
        const per = Math.max(0, parseInt(document.getElementById('mgUnitsPerPack')?.value || '0', 10));
        amt = boxes * per;
        prefix = '+' + amt + ' (' + boxes + ' × ' + per + ') • ';
    } else {
        amt = Math.max(0, parseInt(document.getElementById('mgAdjAmount')?.value || '0', 10));
    }
    const cur = parseInt(activeManagedItem.stock || 0, 10);
    const next = dir === 'remove' ? (cur - amt) : (cur + amt);

    const box = document.getElementById('mgStockPreviewBox');
    const lbl = document.getElementById('mgStockPreviewLabel');
    const val = document.getElementById('mgStockPreviewVal');
    const subBtn = document.getElementById('mgAdjSubmitBtn');

    if (amt <= 0 || next < 0) {
        box.className = 'p-3 rounded-xl bg-rose-50 border border-rose-300 flex items-center justify-between';
        lbl.textContent = next < 0 ? ('Cannot deduct below 0 (only ' + cur + ' in stock)') : 'Enter quantity greater than 0';
        val.textContent = 'Invalid';
        subBtn.disabled = true;
        subBtn.classList.add('opacity-50', 'cursor-not-allowed');
    } else {
        box.className = dir === 'remove'
            ? 'p-3 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-between'
            : 'p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between';
        lbl.textContent = 'Updated Stock:';
        val.textContent = prefix + cur + ' → ' + next + ' ' + activeManagedItem.unit;
        subBtn.disabled = false;
        subBtn.classList.remove('opacity-50', 'cursor-not-allowed');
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
