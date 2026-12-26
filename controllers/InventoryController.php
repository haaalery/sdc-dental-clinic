<?php
/**
 * SDC Dental Care Management System
 * Inventory & Per-Patient Supply Usage / Request Fulfillment Controller
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/Supply.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/Notification.php';

class InventoryController {
    public function index(): void {
        Session::requireRole(['assistant', 'admin']);
        $user = Session::user();
        $isAdmin = ($user['role'] === 'admin');
        $branchId = $isAdmin
            ? (!empty($_GET['branch_id']) ? (int)$_GET['branch_id'] : null)
            : (!empty($user['branch_id']) ? (int)$user['branch_id'] : null);

        $filterType = trim($_GET['type'] ?? '');
        if (!in_array($filterType, ['Consumable', 'Perishable', 'Instrument', 'Equipment'], true)) {
            $filterType = null;
        }

        $supplies = Supply::getAll($filterType);
        $lowStock = Supply::getLowStock();
        $assistantFilterId = (!$isAdmin && ($user['role'] ?? '') === 'assistant') ? (int)$user['id'] : null;
        $pendingRequests = Supply::getPendingSupplyRequests($branchId, $assistantFilterId);
        $pendingMaterialLogs = Supply::getAppointmentsNeedingMaterialLog($branchId, $assistantFilterId);

        // Enforce price privacy: strip unit_cost from non-Admin views
        if (!$isAdmin) {
            foreach ($supplies as &$s) {
                unset($s['unit_cost']);
            }
            unset($s);
            foreach ($lowStock as &$ls) {
                unset($ls['unit_cost']);
            }
            unset($ls);
        }

        require_once __DIR__ . '/../views/inventory/index.php';
    }

    public function storeItem(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=inventory');
            exit;
        }

        $returnType = trim($_POST['return_type'] ?? '');
        $redirectUrl = BASE_URL . '/index.php?page=inventory' . (in_array($returnType, ['Consumable', 'Perishable', 'Instrument', 'Equipment'], true) ? '&type=' . urlencode($returnType) : '');

        try {
            $explicitPerishable = array_key_exists('is_perishable', $_POST) ? $_POST['is_perishable'] : null;
            [$itemType, $isPerishable] = Supply::resolveClassification((string)($_POST['item_type'] ?? 'Consumable'), $explicitPerishable);

            $data = [
                'item_code'       => trim($_POST['item_code'] ?? ''),
                'item_name'       => trim($_POST['item_name'] ?? ''),
                'category'        => trim($_POST['category'] ?? 'General Dental'),
                'item_type'       => $itemType,
                'is_perishable'   => $isPerishable,
                'unit_of_measure' => trim($_POST['unit_of_measure'] ?? 'piece'),
                'current_stock'   => max(0, (int)($_POST['current_stock'] ?? 0)),
                'reorder_level'   => max(0, (int)($_POST['reorder_level'] ?? 5)),
                'unit_cost'       => 0.00,
                'is_active'       => 1
            ];

            if (empty($data['item_code']) || empty($data['item_name'])) {
                throw new Exception("Item code and name are required.");
            }

            Supply::create($data);
            Session::flash('success', 'Inventory item added to Mother Inventory.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * Edit an existing item's catalog details (Consumable, Instrument, or Equipment)
     */
    public function updateItem(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=inventory');
            exit;
        }

        $returnType = trim($_POST['return_type'] ?? '');
        $redirectUrl = BASE_URL . '/index.php?page=inventory' . (in_array($returnType, ['Consumable', 'Perishable', 'Instrument', 'Equipment'], true) ? '&type=' . urlencode($returnType) : '');
        $id = (int)($_POST['supply_id'] ?? 0);

        try {
            if ($id <= 0) {
                throw new Exception("Invalid inventory item selected.");
            }
            Supply::updateItem($id, $_POST);
            $item = Supply::findById($id);
            Session::flash('success', "Updated '" . ($item['item_name'] ?? 'Item') . "' details successfully.");

            try {
                if ($item && Supply::isConsumable($item) && (int)$item['current_stock'] <= (int)$item['reorder_level']) {
                    $bId = !empty(Session::user()['branch_id']) ? (int)Session::user()['branch_id'] : null;
                    Notification::sendToRole('assistant', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                    Notification::sendToRole('admin', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                }
            } catch (Throwable $notifEx) {}
        } catch (Throwable $e) {
            Session::flash('error', 'Unable to update item: ' . $e->getMessage());
        }

        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * Remove / Delete an item (hard deletes if unused, soft-deactivates if linked to patient visit history)
     */
    public function deleteItem(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=inventory');
            exit;
        }

        $returnType = trim($_POST['return_type'] ?? '');
        $redirectUrl = BASE_URL . '/index.php?page=inventory' . (in_array($returnType, ['Consumable', 'Perishable', 'Instrument', 'Equipment'], true) ? '&type=' . urlencode($returnType) : '');
        $id = (int)($_POST['supply_id'] ?? 0);

        try {
            if ($id <= 0) {
                throw new Exception("Invalid inventory item selected.");
            }
            $item = Supply::findById($id);
            $name = $item['item_name'] ?? 'Item';
            $outcome = Supply::removeItem($id);
            if ($outcome === 'deleted') {
                Session::flash('success', "Removed '{$name}' from inventory.");
            } else {
                Session::flash('success', "Removed '{$name}' from active inventory (past patient usage records safely preserved).");
            }
        } catch (Throwable $e) {
            Session::flash('error', 'Unable to remove item: ' . $e->getMessage());
        }

        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * Admin-only: Update inventory unit cost (hidden from Assistant & all other roles)
     */
    public function updateCost(): void {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=inventory');
            exit;
        }

        $id = (int)($_POST['supply_id'] ?? 0);
        $unitCost = max(0.0, (float)($_POST['unit_cost'] ?? 0.00));

        if ($id > 0) {
            Supply::updateUnitCost($id, $unitCost);
            Session::flash('success', 'Unit cost updated (Admin pricing only).');
        }

        header('Location: ' . BASE_URL . '/index.php?page=inventory');
        exit;
    }

    public function adjustStock(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=inventory');
            exit;
        }

        $returnType = trim($_POST['return_type'] ?? '');
        $redirectUrl = BASE_URL . '/index.php?page=inventory' . (in_array($returnType, ['Consumable', 'Perishable', 'Instrument', 'Equipment'], true) ? '&type=' . urlencode($returnType) : '');
        $id = (int)($_POST['supply_id'] ?? 0);

        $adjustment = 0;
        $packNote = '';
        if (($_POST['adjustment_direction'] ?? 'add') === 'add' && !empty($_POST['pack_mode'])) {
            $packCount = max(0, (int)($_POST['pack_count'] ?? 0));
            $unitsPerPack = max(0, (int)($_POST['units_per_pack'] ?? 0));
            $adjustment = $packCount * $unitsPerPack;
            if ($adjustment > 0) {
                $packNote = " [{$packCount} box/pack x {$unitsPerPack} pcs]";
            }
        } elseif (isset($_POST['adjustment_amount']) && $_POST['adjustment_amount'] !== '') {
            $amt = abs((int)$_POST['adjustment_amount']);
            $dir = ($_POST['adjustment_direction'] ?? 'add') === 'remove' ? -1 : 1;
            $adjustment = $amt * $dir;
        } else {
            $adjustment = (int)($_POST['adjustment_qty'] ?? 0);
        }
        $reason = trim($_POST['adjustment_reason'] ?? '');

        try {
            if (!$id || $adjustment === 0) {
                throw new Exception("Please select an item and enter a valid quantity greater than 0.");
            }
            $res = Supply::adjustStock($id, $adjustment);
            $sign = $adjustment > 0 ? '+' : '';
            $reasonSuffix = $reason !== '' ? " ({$reason})" : '';
            Session::flash('success', "Stock updated ({$sign}{$adjustment}{$packNote}){$reasonSuffix}: {$res['stock_before']} -> {$res['stock_after']}.");

            try {
                $item = Supply::findById($id);
                if ($item && Supply::isConsumable($item) && (int)$item['current_stock'] <= (int)$item['reorder_level']) {
                    $bId = !empty(Session::user()['branch_id']) ? (int)Session::user()['branch_id'] : null;
                    Notification::sendToRole('assistant', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                    Notification::sendToRole('admin', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                }
            } catch (Throwable $notifEx) {}
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * Assistant fulfills pending supply requests from Front Desk / Dentist.
     * Consumables deduct from Mother Inventory; Instruments & Equipment log as Used/Checked Out without deducting.
     */
    public function fulfillRequests(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=inventory');
            exit;
        }

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $usageIds = $_POST['usage_ids'] ?? [];
        $adjustedQuantities = $_POST['quantities'] ?? [];
        $assistantUserId = (int)Session::user()['id'];

        if (!$appointmentId) {
            Session::flash('error', 'Missing appointment reference.');
            header('Location: ' . BASE_URL . '/index.php?page=inventory');
            exit;
        }

        try {
            // If fulfill_all is set and usage_ids wasn't passed explicitly, grab all pending rows for this appointment
            if (!empty($_POST['fulfill_all']) && empty($usageIds)) {
                $pendingRows = Database::fetchAll(
                    "SELECT id FROM patient_supply_usage WHERE appointment_id = ? AND status = 'pending'",
                    [$appointmentId]
                );
                $usageIds = array_column($pendingRows, 'id');
            }

            $result = Supply::fulfillSupplyRequests(
                $appointmentId,
                is_array($usageIds) ? $usageIds : [],
                is_array($adjustedQuantities) ? $adjustedQuantities : [],
                $assistantUserId
            );

            $msgParts = [];
            if ($result['consumables_deducted'] > 0) {
                $msgParts[] = "{$result['consumables_deducted']} consumable(s) deducted from Mother Inventory";
            }
            if ($result['equipment_checked_out'] > 0) {
                $msgParts[] = "{$result['equipment_checked_out']} instrument/equipment item(s) marked Used / Checked Out (stock retained)";
            }
            Session::flash('success', !empty($msgParts)
                ? 'Request fulfilled: ' . implode(' & ', $msgParts) . '.'
                : 'Selected supply requests updated.');

            // Low-stock alerts strictly for Consumables
            try {
                $apt = Appointment::findById($appointmentId);
                $bId = !empty($apt['branch_id']) ? (int)$apt['branch_id'] : null;
                foreach ($result['issued_supply_ids'] as $sId) {
                    $item = Supply::findById($sId);
                    if ($item && Supply::isConsumable($item) && (int)$item['current_stock'] <= (int)$item['reorder_level']) {
                        Notification::sendToRole('assistant', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                        Notification::sendToRole('admin', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                    }
                }
            } catch (Throwable $notifEx) {}
        } catch (Throwable $e) {
            Session::flash('error', 'Unable to fulfill supply request: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }

    /**
     * Assistant marks a checked-out Instrument or Equipment as Returned / Sterilized
     */
    public function returnEquipment(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $usageId = (int)($_POST['usage_id'] ?? 0);
        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        if ($usageId > 0) {
            Supply::markReturned($usageId, (int)Session::user()['id']);
            Session::flash('success', 'Instrument/equipment marked as Returned & Sterilized.');
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId . '#supply-requests-section');
        exit;
    }

    /**
     * Assistant marks ALL checked-out Instruments & Equipment on an appointment as Returned / Sterilized at once
     */
    public function returnAllEquipment(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        if ($appointmentId > 0) {
            $count = Supply::markAllReturnedByAppointment($appointmentId, (int)Session::user()['id']);
            if ($count > 0) {
                Session::flash('success', "Marked {$count} checked-out instrument/equipment item(s) as Returned & Sterilized.");
            } else {
                Session::flash('success', 'All reusable instruments and equipment for this visit are already returned.');
            }
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId . '#supply-requests-section');
        exit;
    }

    /**
     * Cancel a pending supply request before Assistant fulfillment
     */
    public function cancelRequest(): void {
        Session::requireRole(['assistant', 'admin', 'front_desk', 'dentist']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $usageId = (int)($_POST['usage_id'] ?? 0);
        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        if ($usageId > 0) {
            Supply::cancelRequest($usageId);
            Session::flash('success', 'Pending supply request cancelled.');
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }

    /**
     * Direct per-patient supply usage / equipment checkout (Recorded by Assistant / Admin)
     */
    public function recordUsage(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $patientId = !empty($_POST['patient_id']) ? (int)$_POST['patient_id'] : null;
        $appointmentTreatmentId = !empty($_POST['appointment_treatment_id']) ? (int)$_POST['appointment_treatment_id'] : null;
        $notes = trim($_POST['notes'] ?? '');
        $recordedBy = Session::user()['id'];

        $items = [];
        if (!empty($_POST['supply_ids']) && is_array($_POST['supply_ids'])) {
            $qtys = $_POST['quantities'] ?? [];
            foreach ($_POST['supply_ids'] as $idx => $sId) {
                $idInt = (int)$sId;
                $qInt = (int)($qtys[$idx] ?? 0);
                if ($idInt > 0 && $qInt > 0) {
                    $items[] = ['supply_id' => $idInt, 'quantity_used' => $qInt];
                }
            }
        } elseif (!empty($_POST['supply_id'])) {
            $items[] = [
                'supply_id'     => (int)$_POST['supply_id'],
                'quantity_used' => (int)($_POST['quantity_used'] ?? 1),
            ];
        }

        if (!$appointmentId || empty($items)) {
            Session::flash('error', 'Please select at least one supply, instrument, or equipment item and enter a valid quantity.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }

        try {
            $loggedIds = Supply::recordBatchUsage($appointmentId, $patientId, $items, $recordedBy, $appointmentTreatmentId, $notes);
            $count = count($loggedIds);
            Session::flash('success', "Logged {$count} item(s) (consumables deducted from stock; reusable equipment checked out).");

            try {
                foreach ($loggedIds as $sId) {
                    $item = Supply::findById($sId);
                    if ($item && Supply::isConsumable($item) && (int)$item['current_stock'] <= (int)$item['reorder_level']) {
                        $bId = !empty($item['branch_id']) ? (int)$item['branch_id'] : null;
                        Notification::sendToRole('assistant', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                        Notification::sendToRole('admin', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                    }
                }
            } catch (Throwable $notifEx) {}
        } catch (Throwable $e) {
            Session::flash('error', 'Error recording supply usage: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }

    /**
     * Assistant prepares default tools/materials for a selected procedure & auto-deducts consumables
     */
    public function prepareProcedureTools(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=inventory');
            exit;
        }

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $treatmentId   = (int)($_POST['treatment_id'] ?? 0);
        $aptTrtId      = !empty($_POST['appointment_treatment_id']) ? (int)$_POST['appointment_treatment_id'] : null;

        if (!$appointmentId || !$treatmentId) {
            Session::flash('error', 'Please select a procedure to prepare tools for.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }

        try {
            $apt = Appointment::findById($appointmentId);
            $patientId = !empty($apt['patient_id']) ? (int)$apt['patient_id'] : null;
            $loggedIds = Supply::prepareProcedureTools(
                $appointmentId,
                $patientId,
                $treatmentId,
                (int)Session::user()['id'],
                $aptTrtId
            );
            $count = count($loggedIds);
            Session::flash('success', "Prepared {$count} procedure item(s): consumables deducted from Mother Inventory and equipment marked Used / Checked Out.");

            try {
                $bId = !empty($apt['branch_id']) ? (int)$apt['branch_id'] : null;
                foreach ($loggedIds as $sId) {
                    $item = Supply::findById($sId);
                    if ($item && Supply::isConsumable($item) && (int)$item['current_stock'] <= (int)$item['reorder_level']) {
                        Notification::sendToRole('assistant', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                        Notification::sendToRole('admin', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                    }
                }
            } catch (Throwable $notifEx) {}
        } catch (Throwable $e) {
            Session::flash('error', 'Unable to prepare procedure tools: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }
}
