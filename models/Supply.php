<?php
/**
 * SDC Dental Care Management System
 * Dental Supplies, Equipment & Per-Patient Request/Usage Model
 */

require_once __DIR__ . '/../config/database.php';

class Supply {
    public static function normalizeItemType(?string $type): string {
        $t = trim((string)$type);
        if ($t === 'Material' || $t === 'Consumable' || $t === 'Consumable_Perishable' || $t === 'Perishable') return 'Consumable';
        if ($t === 'Tool' || $t === 'Instrument') return 'Instrument';
        if ($t === 'Equipment') return 'Equipment';
        return 'Consumable';
    }

    /**
     * Resolve UI classification dropdown value into [item_type, is_perishable]
     * @return array{0: string, 1: int}
     */
    public static function resolveClassification(?string $rawType, mixed $explicitPerishable = null): array {
        $t = trim((string)$rawType);
        if ($t === 'Consumable_Perishable' || $t === 'Perishable') {
            return ['Consumable', 1];
        }
        $itemType = self::normalizeItemType($t);
        if ($itemType !== 'Consumable') {
            return [$itemType, 0];
        }
        $isPerishable = $explicitPerishable !== null ? ((int)(bool)$explicitPerishable) : 0;
        return ['Consumable', $isPerishable];
    }

    public static function isConsumable(array|string $supplyOrType): bool {
        $type = is_array($supplyOrType) ? ($supplyOrType['item_type'] ?? 'Consumable') : $supplyOrType;
        return self::normalizeItemType($type) === 'Consumable';
    }

    public static function getAll(?string $itemType = null): array {
        if ($itemType === 'Perishable') {
            return Database::fetchAll(
                "SELECT * FROM supplies WHERE is_active = 1 AND item_type = 'Consumable' AND is_perishable = 1 ORDER BY category ASC, item_name ASC"
            );
        }
        if ($itemType !== null && in_array($itemType, ['Consumable', 'Instrument', 'Equipment'], true)) {
            return Database::fetchAll(
                "SELECT * FROM supplies WHERE is_active = 1 AND item_type = ? ORDER BY category ASC, item_name ASC",
                [$itemType]
            );
        }
        return Database::fetchAll("SELECT * FROM supplies WHERE is_active = 1 ORDER BY FIELD(item_type, 'Consumable', 'Instrument', 'Equipment'), category ASC, item_name ASC");
    }

    public static function getActive(): array {
        return Database::fetchAll("SELECT * FROM supplies WHERE is_active = 1 ORDER BY FIELD(item_type, 'Consumable', 'Instrument', 'Equipment'), category ASC, item_name ASC");
    }

    public static function getLowStock(): array {
        return Database::fetchAll(
            "SELECT * FROM supplies WHERE is_active = 1 AND item_type = 'Consumable' AND current_stock <= reorder_level ORDER BY current_stock ASC"
        );
    }

    public static function findById(int $id): ?array {
        return Database::fetch("SELECT * FROM supplies WHERE id = ?", [$id]);
    }

    public static function create(array $data): int {
        $rawType = (string)($data['item_type'] ?? 'Consumable');
        $fallbackPerishable = array_key_exists('is_perishable', $data) ? $data['is_perishable'] : ($rawType === 'Consumable' ? 1 : 0);
        [$itemType, $isPerishable] = self::resolveClassification($rawType, $fallbackPerishable);

        $sql = "INSERT INTO supplies (item_code, item_name, category, item_type, is_perishable, unit_of_measure, current_stock, old_qty, new_qty, reorder_level, unit_cost, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        Database::query($sql, [
            $data['item_code'],
            $data['item_name'],
            $data['category'] ?? 'General Dental',
            $itemType,
            $isPerishable,
            $data['unit_of_measure'] ?? 'piece',
            (int)($data['current_stock'] ?? 0),
            isset($data['old_qty']) && $data['old_qty'] !== '' ? (int)$data['old_qty'] : null,
            isset($data['new_qty']) && $data['new_qty'] !== '' ? (int)$data['new_qty'] : null,
            (int)($data['reorder_level'] ?? 5),
            (float)($data['unit_cost'] ?? 0.00),
            isset($data['is_active']) ? (int)$data['is_active'] : 1
        ]);
        return (int) Database::lastInsertId();
    }

    public static function updateUnitCost(int $id, float $unitCost): bool {
        Database::query("UPDATE supplies SET unit_cost = ? WHERE id = ?", [max(0.0, round($unitCost, 2)), $id]);
        return true;
    }

    public static function updateStock(int $id, int $adjustmentQuantity): bool {
        Database::query("UPDATE supplies SET current_stock = GREATEST(0, current_stock + ?) WHERE id = ?", [$adjustmentQuantity, $id]);
        return true;
    }

    /**
     * Adjust stock safely with non-negative validation for Restock (+) or Damaged/Deduction (-)
     */
    public static function adjustStock(int $id, int $adjustmentQuantity): array {
        if ($adjustmentQuantity === 0) {
            throw new Exception("Adjustment quantity cannot be zero.");
        }
        $pdo = Database::getConnection();
        $startedTx = !$pdo->inTransaction();
        if ($startedTx) {
            $pdo->beginTransaction();
        }
        try {
            $stmt = $pdo->prepare("SELECT id, item_name, unit_of_measure, current_stock FROM supplies WHERE id = ? FOR UPDATE");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new Exception("Inventory item not found.");
            }
            $before = (int)$row['current_stock'];
            $after = $before + $adjustmentQuantity;
            if ($after < 0) {
                throw new Exception("Cannot deduct " . abs($adjustmentQuantity) . " {$row['unit_of_measure']} from '{$row['item_name']}' (only {$before} currently in stock).");
            }
            $pdo->prepare("UPDATE supplies SET current_stock = ? WHERE id = ?")->execute([$after, $id]);
            if ($startedTx) {
                $pdo->commit();
            }
            return ['stock_before' => $before, 'stock_after' => $after];
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Edit an inventory item's catalog details (code, name, classification, category, unit, count, reorder point)
     */
    public static function updateItem(int $id, array $data): bool {
        $itemCode = trim((string)($data['item_code'] ?? ''));
        $itemName = trim((string)($data['item_name'] ?? ''));
        if ($itemCode === '' || $itemName === '') {
            throw new Exception("Item code and description are required.");
        }

        $dup = Database::fetch("SELECT id FROM supplies WHERE item_code = ? AND id != ?", [$itemCode, $id]);
        if ($dup) {
            throw new Exception("Item code '{$itemCode}' is already assigned to another inventory item.");
        }

        $explicitPerishable = array_key_exists('is_perishable', $data) ? $data['is_perishable'] : null;
        [$itemType, $isPerishable] = self::resolveClassification((string)($data['item_type'] ?? 'Consumable'), $explicitPerishable);
        $stock = max(0, (int)($data['current_stock'] ?? 0));
        $reorder = max(0, (int)($data['reorder_level'] ?? 5));

        Database::query(
            "UPDATE supplies
             SET item_code = ?, item_name = ?, category = ?, item_type = ?, is_perishable = ?,
                 unit_of_measure = ?, current_stock = ?, reorder_level = ?
             WHERE id = ?",
            [
                $itemCode,
                $itemName,
                trim((string)($data['category'] ?? 'General Dental')) ?: 'General Dental',
                $itemType,
                $isPerishable,
                trim((string)($data['unit_of_measure'] ?? 'piece')) ?: 'piece',
                $stock,
                $reorder,
                $id
            ]
        );
        return true;
    }

    /**
     * Safely remove an inventory item:
     * - Permanently deletes if never linked to patient usage records
     * - Soft-archives (is_active = 0) if linked to past patient usage to preserve clinical history & FK integrity
     * @return string 'deleted'|'archived'
     */
    public static function removeItem(int $id): string {
        $row = self::findById($id);
        if (!$row) {
            throw new Exception("Inventory item not found.");
        }
        $usageCount = (int)(Database::fetchValue("SELECT COUNT(*) FROM patient_supply_usage WHERE supply_id = ?", [$id]) ?? 0);
        if ($usageCount === 0) {
            Database::query("DELETE FROM supplies WHERE id = ?", [$id]);
            return 'deleted';
        }
        Database::query("UPDATE supplies SET is_active = 0 WHERE id = ?", [$id]);
        return 'archived';
    }

    /**
     * Record direct per-patient usage / checkout (Assistant / Admin).
     * Consumables permanently deduct from current_stock.
     * Reusable Instruments and Fixed Equipment log as 'issued' (Used / Checked Out) WITHOUT subtracting Mother Inventory count.
     */
    public static function recordPatientUsage(
        int $appointmentId,
        ?int $patientId,
        int $supplyId,
        int $quantityUsed,
        int $recordedBy,
        ?string $notes = null,
        ?int $appointmentTreatmentId = null
    ): int {
        if ($quantityUsed <= 0) {
            throw new Exception("Quantity used must be greater than 0.");
        }

        $supply = self::findById($supplyId);
        if (!$supply) {
            throw new Exception("Supply item not found.");
        }

        $isConsumable = self::isConsumable($supply);
        if ($isConsumable) {
            if ((int)$supply['current_stock'] < $quantityUsed) {
                throw new Exception("Requested quantity ($quantityUsed) exceeds available stock (" . $supply['current_stock'] . " " . $supply['unit_of_measure'] . ").");
            }
            Database::query("UPDATE supplies SET current_stock = GREATEST(0, current_stock - ?) WHERE id = ?", [$quantityUsed, $supplyId]);
        } else {
            if ((int)$supply['current_stock'] <= 0) {
                throw new Exception("'{$supply['item_name']}' currently has 0 units available in the clinic.");
            }
            if ($quantityUsed > (int)$supply['current_stock']) {
                throw new Exception("Requested quantity ($quantityUsed) exceeds total clinic count (" . $supply['current_stock'] . " " . $supply['unit_of_measure'] . ") for '{$supply['item_name']}'.");
            }
        }

        $sql = "INSERT INTO patient_supply_usage (appointment_id, appointment_treatment_id, patient_id, supply_id, quantity_used, status, requested_by, issued_by, issued_at, recorded_by, notes) 
                VALUES (?, ?, ?, ?, ?, 'issued', ?, ?, NOW(), ?, ?)";
        Database::query($sql, [
            $appointmentId,
            $appointmentTreatmentId ?: null,
            $patientId ?: null,
            $supplyId,
            $quantityUsed,
            $recordedBy,
            $recordedBy,
            $recordedBy,
            $notes
        ]);

        return (int) Database::lastInsertId();
    }

    /**
     * Record multiple materials/tools in a single atomic batch submission (Assistant / Admin direct issue)
     * @param array $items Each item: ['supply_id' => int, 'quantity_used' => int]
     * @return array List of supply IDs updated
     */
    public static function recordBatchUsage(
        int $appointmentId,
        ?int $patientId,
        array $items,
        int $recordedBy,
        ?int $appointmentTreatmentId = null,
        ?string $notes = null
    ): array {
        $aggregated = [];
        foreach ($items as $item) {
            $sId = (int)($item['supply_id'] ?? 0);
            $qty = (int)($item['quantity_used'] ?? 0);
            if ($sId <= 0 || $qty <= 0) continue;
            $aggregated[$sId] = ($aggregated[$sId] ?? 0) + $qty;
        }

        if (empty($aggregated)) {
            throw new Exception("Please select at least one supply, instrument, or equipment item with quantity > 0.");
        }

        // Validate stock for all items before issuing any
        foreach ($aggregated as $sId => $totalQty) {
            $supply = self::findById($sId);
            if (!$supply) {
                throw new Exception("Selected item (ID {$sId}) was not found.");
            }
            if ((int)$supply['current_stock'] < $totalQty) {
                throw new Exception("Requested quantity ({$totalQty}) for '{$supply['item_name']}' exceeds available count ({$supply['current_stock']} {$supply['unit_of_measure']}).");
            }
        }

        $loggedSupplyIds = [];
        foreach ($aggregated as $sId => $totalQty) {
            self::recordPatientUsage($appointmentId, $patientId, $sId, $totalQty, $recordedBy, $notes, $appointmentTreatmentId);
            $loggedSupplyIds[] = $sId;
        }

        return $loggedSupplyIds;
    }

    /**
     * Create a Pending Supply / Equipment Request from Front Desk or Dentist (does NOT deduct Mother Inventory yet)
     * @param array $items Each item: ['supply_id' => int, 'quantity_used' => int]
     * @return array ['usage_ids' => int[], 'labels' => string[]]
     */
    public static function createSupplyRequest(
        int $appointmentId,
        ?int $patientId,
        array $items,
        int $requestedBy,
        ?int $appointmentTreatmentId = null,
        ?string $notes = null
    ): array {
        $aggregated = [];
        foreach ($items as $item) {
            $sId = (int)($item['supply_id'] ?? 0);
            $qty = (int)($item['quantity_used'] ?? 0);
            if ($sId <= 0 || $qty <= 0) continue;
            $aggregated[$sId] = ($aggregated[$sId] ?? 0) + $qty;
        }

        if (empty($aggregated)) {
            throw new Exception("Please select at least one item to request.");
        }

        $labels = [];
        foreach ($aggregated as $sId => $qty) {
            $supply = self::findById($sId);
            if (!$supply) {
                throw new Exception("Selected item (ID {$sId}) was not found in inventory.");
            }
            if ((int)$supply['current_stock'] < $qty) {
                throw new Exception("Requested quantity ({$qty}) for '{$supply['item_name']}' exceeds available count ({$supply['current_stock']} {$supply['unit_of_measure']}).");
            }
            $labels[] = "{$qty}x {$supply['item_name']}";
        }

        $usageIds = [];
        $sql = "INSERT INTO patient_supply_usage (appointment_id, appointment_treatment_id, patient_id, supply_id, quantity_used, status, requested_by, recorded_by, notes)
                VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?)";
        foreach ($aggregated as $sId => $qty) {
            Database::query($sql, [
                $appointmentId,
                $appointmentTreatmentId ?: null,
                $patientId ?: null,
                $sId,
                $qty,
                $requestedBy,
                $requestedBy,
                $notes
            ]);
            $usageIds[] = (int) Database::lastInsertId();
        }

        return [
            'usage_ids' => $usageIds,
            'labels'    => $labels,
        ];
    }

    /**
     * Assistant fulfills pending supply requests for an appointment.
     * - Consumables deduct from current_stock.
     * - Instruments & Equipment transition to 'issued' (Used / Checked Out) WITHOUT reducing current_stock.
     * @param array $adjustedQuantities Map of usage_id => final qty (optional override by Assistant)
     */
    public static function fulfillSupplyRequests(
        int $appointmentId,
        array $usageIds,
        array $adjustedQuantities,
        int $assistantUserId
    ): array {
        if (empty($usageIds)) {
            throw new Exception("No pending supply request items selected.");
        }

        $pdo = Database::getConnection();
        $startedTx = !$pdo->inTransaction();
        if ($startedTx) {
            $pdo->beginTransaction();
        }

        try {
            $issuedSupplyIds = [];
            $consumablesDeducted = 0;
            $equipmentCheckedOut = 0;

            foreach ($usageIds as $rawId) {
                $uId = (int)$rawId;
                if ($uId <= 0) continue;

                $row = Database::fetch(
                    "SELECT psu.*, s.item_name, s.item_type, s.unit_of_measure, s.current_stock
                     FROM patient_supply_usage psu
                     JOIN supplies s ON psu.supply_id = s.id
                     WHERE psu.id = ? AND psu.appointment_id = ? AND psu.status = 'pending'",
                    [$uId, $appointmentId]
                );
                if (!$row) continue;

                $finalQty = isset($adjustedQuantities[$uId]) ? (int)$adjustedQuantities[$uId] : (int)$row['quantity_used'];
                if ($finalQty <= 0) {
                    Database::query("UPDATE patient_supply_usage SET status = 'cancelled', issued_by = ?, issued_at = NOW() WHERE id = ?", [$assistantUserId, $uId]);
                    continue;
                }

                $sId = (int)$row['supply_id'];
                if (self::isConsumable($row['item_type'])) {
                    $fresh = self::findById($sId);
                    if ((int)$fresh['current_stock'] < $finalQty) {
                        throw new Exception("Insufficient stock for '{$row['item_name']}' ({$fresh['current_stock']} {$row['unit_of_measure']} available, need {$finalQty}).");
                    }
                    Database::query("UPDATE supplies SET current_stock = GREATEST(0, current_stock - ?) WHERE id = ?", [$finalQty, $sId]);
                    $consumablesDeducted++;
                } else {
                    $fresh = self::findById($sId);
                    if ((int)$fresh['current_stock'] < $finalQty) {
                        throw new Exception("Requested quantity ({$finalQty}) exceeds available clinic units ({$fresh['current_stock']}) for '{$row['item_name']}'.");
                    }
                    $equipmentCheckedOut++;
                }

                Database::query(
                    "UPDATE patient_supply_usage SET quantity_used = ?, status = 'issued', issued_by = ?, issued_at = NOW() WHERE id = ?",
                    [$finalQty, $assistantUserId, $uId]
                );
                $issuedSupplyIds[] = $sId;
            }

            if ($startedTx) {
                $pdo->commit();
            }

            return [
                'issued_supply_ids'     => array_values(array_unique($issuedSupplyIds)),
                'consumables_deducted'  => $consumablesDeducted,
                'equipment_checked_out' => $equipmentCheckedOut,
            ];
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Assistant marks a checked-out Instrument or Equipment as Returned / Sterilized
     */
    public static function markReturned(int $usageId, int $assistantUserId): bool {
        Database::query(
            "UPDATE patient_supply_usage SET status = 'returned', returned_at = NOW(), issued_by = COALESCE(issued_by, ?) WHERE id = ? AND status = 'issued'",
            [$assistantUserId, $usageId]
        );
        return true;
    }

    /**
     * Assistant marks ALL checked-out Instruments & Equipment on an appointment as Returned / Sterilized in one action
     */
    public static function markAllReturnedByAppointment(int $appointmentId, int $assistantUserId): int {
        $stmt = Database::query(
            "UPDATE patient_supply_usage psu
             JOIN supplies s ON psu.supply_id = s.id
             SET psu.status = 'returned',
                 psu.returned_at = NOW(),
                 psu.issued_by = COALESCE(psu.issued_by, ?)
             WHERE psu.appointment_id = ?
               AND psu.status = 'issued'
               AND s.item_type IN ('Instrument', 'Equipment')",
            [$assistantUserId, $appointmentId]
        );
        return $stmt->rowCount();
    }

    /**
     * Cancel a pending supply request before Assistant fulfillment
     */
    public static function cancelRequest(int $usageId): bool {
        Database::query("UPDATE patient_supply_usage SET status = 'cancelled' WHERE id = ? AND status = 'pending'", [$usageId]);
        return true;
    }

    /**
     * Get appointments that have Pending Supply Requests awaiting Assistant prep/issue.
     * When $assistantId is provided, shows requests assigned to that assistant OR unassigned appointments.
     */
    public static function getPendingSupplyRequests(?int $branchId = null, ?int $assistantId = null): array {
        $sql = "SELECT a.id, a.appointment_code, a.appointment_date, a.appointment_time, a.assigned_assistant_id,
                       COALESCE(TRIM(CONCAT(p.first_name, ' ', p.last_name)), a.guest_name, 'Patient') as patient_name,
                       COUNT(psu.id) as pending_items_count,
                       GROUP_CONCAT(DISTINCT CONCAT(psu.quantity_used, 'x ', s.item_name) ORDER BY psu.id SEPARATOR ', ') as items_summary,
                       MAX(u_req.full_name) as requested_by_name
                FROM patient_supply_usage psu
                JOIN appointments a ON psu.appointment_id = a.id
                JOIN supplies s ON psu.supply_id = s.id
                LEFT JOIN patients p ON a.patient_id = p.id
                LEFT JOIN users u_req ON COALESCE(psu.requested_by, psu.recorded_by) = u_req.id
                WHERE psu.status = 'pending'";
        $params = [];
        if ($branchId) {
            $sql .= " AND a.branch_id = ?";
            $params[] = $branchId;
        }
        if ($assistantId) {
            $sql .= " AND (a.assigned_assistant_id = ? OR a.assigned_assistant_id IS NULL)";
            $params[] = $assistantId;
        }
        $sql .= " GROUP BY a.id ORDER BY a.appointment_date ASC, a.appointment_time ASC, a.id DESC";
        return Database::fetchAll($sql, $params);
    }

    /**
     * Get appointments that have performed procedures but no materials/tools logged yet.
     * When $assistantId is provided, shows appointments assigned to that assistant OR unassigned appointments.
     */
    public static function getAppointmentsNeedingMaterialLog(?int $branchId = null, ?int $assistantId = null): array {
        $sql = "SELECT a.id, a.appointment_code, a.appointment_date, a.appointment_time, a.assigned_assistant_id,
                       COALESCE(TRIM(CONCAT(p.first_name, ' ', p.last_name)), a.guest_name, 'Patient') as patient_name,
                       GROUP_CONCAT(DISTINCT t.treatment_name ORDER BY at.id SEPARATOR ', ') as procedures_list,
                       COUNT(DISTINCT at.id) as procedure_count
                FROM appointments a
                JOIN appointment_treatments at ON at.appointment_id = a.id
                JOIN treatments t ON at.treatment_id = t.id
                LEFT JOIN patients p ON a.patient_id = p.id
                LEFT JOIN patient_supply_usage psu ON psu.appointment_id = a.id AND psu.status != 'cancelled'
                WHERE psu.id IS NULL";
        $params = [];
        if ($branchId) {
            $sql .= " AND a.branch_id = ?";
            $params[] = $branchId;
        }
        if ($assistantId) {
            $sql .= " AND (a.assigned_assistant_id = ? OR a.assigned_assistant_id IS NULL)";
            $params[] = $assistantId;
        }
        $sql .= " GROUP BY a.id ORDER BY a.appointment_date DESC, a.id DESC LIMIT 15";
        return Database::fetchAll($sql, $params);
    }

    /**
     * Get supplies/equipment requested or used during a specific appointment (never exposes unit_cost)
     */
    public static function getUsageByAppointment(int $appointmentId): array {
        $sql = "SELECT psu.id, psu.appointment_id, psu.appointment_treatment_id, psu.patient_id, psu.supply_id,
                       psu.quantity_used, psu.status, psu.requested_by, psu.issued_by, psu.issued_at, psu.returned_at,
                       psu.recorded_by, psu.recorded_at, psu.notes,
                       s.item_name, s.item_code, s.item_type, s.is_perishable, s.unit_of_measure, s.current_stock,
                       u.full_name as recorded_by_name,
                       u_req.full_name as requested_by_name,
                       u_req.role as requested_by_role,
                       u_iss.full_name as issued_by_name,
                       t.treatment_name as procedure_name
                FROM patient_supply_usage psu
                JOIN supplies s ON psu.supply_id = s.id
                JOIN users u ON psu.recorded_by = u.id
                LEFT JOIN users u_req ON COALESCE(psu.requested_by, psu.recorded_by) = u_req.id
                LEFT JOIN users u_iss ON psu.issued_by = u_iss.id
                LEFT JOIN appointment_treatments at ON psu.appointment_treatment_id = at.id
                LEFT JOIN treatments t ON at.treatment_id = t.id
                WHERE psu.appointment_id = ? AND psu.status != 'cancelled'
                ORDER BY FIELD(psu.status, 'pending', 'issued', 'returned'),
                         CASE WHEN psu.status = 'issued' AND s.item_type IN ('Instrument', 'Equipment') THEN 0 ELSE 1 END,
                         psu.id ASC";
        return Database::fetchAll($sql, [$appointmentId]);
    }

    /**
     * Check if needed materials/tools have been delivered by the Assistant to the dentist's table
     * (at least 1 issued/returned item and 0 pending requests remaining).
     */
    public static function checkDeliveryReadiness(int $appointmentId): array {
        $row = Database::fetchOne(
            "SELECT
                SUM(CASE WHEN status IN ('issued', 'returned') THEN 1 ELSE 0 END) as issued_count,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count
             FROM patient_supply_usage
             WHERE appointment_id = ?",
            [$appointmentId]
        );
        $issuedCount = (int)($row['issued_count'] ?? 0);
        $pendingCount = (int)($row['pending_count'] ?? 0);
        return [
            'ready'         => ($issuedCount > 0 && $pendingCount === 0),
            'issued_count'  => $issuedCount,
            'pending_count' => $pendingCount,
        ];
    }

    /**
     * Get all supplies used for a patient across all visits
     */
    public static function getUsageByPatient(int $patientId): array {
        $sql = "SELECT psu.*, s.item_name, s.item_code, s.item_type, s.unit_of_measure, 
                       a.appointment_code, a.appointment_date, u.full_name as recorded_by_name 
                FROM patient_supply_usage psu
                JOIN supplies s ON psu.supply_id = s.id
                JOIN appointments a ON psu.appointment_id = a.id
                JOIN users u ON psu.recorded_by = u.id
                WHERE psu.patient_id = ? AND psu.status IN ('issued', 'returned')
                ORDER BY a.appointment_date DESC, psu.id DESC";
        return Database::fetchAll($sql, [$patientId]);
    }

    /**
     * Get default tool/material templates for a specific treatment
     */
    public static function getTemplatesByTreatment(int $treatmentId): array {
        return Database::fetchAll(
            "SELECT tst.*, s.item_name, s.item_code, s.item_type, s.is_perishable, s.unit_of_measure, s.current_stock, s.reorder_level
             FROM treatment_supply_templates tst
             JOIN supplies s ON tst.supply_id = s.id
             WHERE tst.treatment_id = ? AND s.is_active = 1
             ORDER BY FIELD(tst.selection_mode, 'auto_checked', 'checklist_option'), FIELD(s.item_type, 'Consumable', 'Instrument', 'Equipment'), s.item_name ASC",
            [$treatmentId]
        );
    }

    /**
     * Get all treatment templates grouped cleanly for summary display (auto_checked first)
     */
    public static function getAllTemplatesSummary(): array {
        $rows = Database::fetchAll(
            "SELECT tst.treatment_id, tst.selection_mode, tst.default_qty, s.id as supply_id, s.item_code, s.item_name, s.item_type, s.is_perishable, s.unit_of_measure, s.current_stock, s.reorder_level
             FROM treatment_supply_templates tst
             JOIN supplies s ON tst.supply_id = s.id
             WHERE s.is_active = 1
             ORDER BY tst.treatment_id ASC, FIELD(tst.selection_mode, 'auto_checked', 'checklist_option'), FIELD(s.item_type, 'Consumable', 'Instrument', 'Equipment'), s.item_name ASC"
        );
        $grouped = [];
        foreach ($rows as $r) {
            $tid = (int)$r['treatment_id'];
            $grouped[$tid][] = $r;
        }
        return $grouped;
    }

    /**
     * Get templates grouped by treatment_id => ['auto_checked' => [...], 'checklist_option' => [...]] for UI Auto-Fill
     */
    public static function getAllTemplatesGrouped(): array {
        $rows = Database::fetchAll(
            "SELECT tst.treatment_id, tst.supply_id, tst.default_qty, tst.selection_mode,
                    s.item_code, s.item_name, s.item_type, s.is_perishable, s.unit_of_measure, s.current_stock, s.reorder_level
             FROM treatment_supply_templates tst
             JOIN supplies s ON tst.supply_id = s.id
             WHERE s.is_active = 1
             ORDER BY tst.treatment_id ASC, FIELD(tst.selection_mode, 'auto_checked', 'checklist_option'), FIELD(s.item_type, 'Consumable', 'Instrument', 'Equipment'), s.item_name ASC"
        );
        $map = [];
        foreach ($rows as $r) {
            $tid = (int)$r['treatment_id'];
            if (!isset($map[$tid])) {
                $map[$tid] = ['auto_checked' => [], 'checklist_option' => []];
            }
            $mode = ($r['selection_mode'] === 'auto_checked') ? 'auto_checked' : 'checklist_option';
            $map[$tid][$mode][] = [
                'supply_id'       => (int)$r['supply_id'],
                'item_code'       => $r['item_code'],
                'item_name'       => $r['item_name'],
                'item_type'       => $r['item_type'],
                'is_perishable'   => (int)$r['is_perishable'],
                'unit_of_measure' => $r['unit_of_measure'],
                'current_stock'   => (int)$r['current_stock'],
                'reorder_level'   => (int)$r['reorder_level'],
                'default_qty'     => max(1, (int)$r['default_qty']),
            ];
        }
        return $map;
    }

    /**
     * Save Admin-configured auto_checked & checklist_option templates for a treatment
     */
    public static function saveTreatmentTemplates(int $treatmentId, array $autoSupplyIds, array $checklistSupplyIds, array $defaultQtys = []): bool {
        Database::query("DELETE FROM treatment_supply_templates WHERE treatment_id = ?", [$treatmentId]);

        $autoSet = [];
        foreach ($autoSupplyIds as $sid) {
            $id = (int)$sid;
            if ($id > 0) $autoSet[$id] = true;
        }
        $checkSet = [];
        foreach ($checklistSupplyIds as $sid) {
            $id = (int)$sid;
            if ($id > 0 && !isset($autoSet[$id])) {
                $checkSet[$id] = true;
            }
        }

        $sql = "INSERT INTO treatment_supply_templates (treatment_id, supply_id, default_qty, selection_mode) VALUES (?, ?, ?, ?)";
        foreach (array_keys($autoSet) as $id) {
            $qty = max(1, (int)($defaultQtys[$id] ?? 1));
            Database::query($sql, [$treatmentId, $id, $qty, 'auto_checked']);
        }
        foreach (array_keys($checkSet) as $id) {
            $qty = max(1, (int)($defaultQtys[$id] ?? 1));
            Database::query($sql, [$treatmentId, $id, $qty, 'checklist_option']);
        }
        return true;
    }

    /**
     * Assistant prepares default tools/materials for a procedure (auto_checked items, or all template items if none marked auto)
     */
    public static function prepareProcedureTools(int $appointmentId, ?int $patientId, int $treatmentId, int $assistantUserId, ?int $appointmentTreatmentId = null): array {
        $templates = self::getTemplatesByTreatment($treatmentId);
        if (empty($templates)) {
            throw new Exception("No default tools/materials template is mapped for this procedure yet. Please log items manually below.");
        }

        $autoItems = array_values(array_filter($templates, fn($t) => ($t['selection_mode'] ?? '') === 'auto_checked'));
        $chosen = !empty($autoItems) ? $autoItems : $templates;

        $items = [];
        foreach ($chosen as $tpl) {
            if ((int)$tpl['current_stock'] <= 0) continue;
            $items[] = [
                'supply_id'     => (int)$tpl['supply_id'],
                'quantity_used' => max(1, (int)$tpl['default_qty']),
            ];
        }
        if (empty($items)) {
            throw new Exception("All default template items for this procedure are currently out of stock.");
        }
        $trt = Database::fetch("SELECT treatment_name FROM treatments WHERE id = ?", [$treatmentId]);
        $note = 'Assistant-prepared tools for ' . ($trt['treatment_name'] ?? 'procedure');
        return self::recordBatchUsage($appointmentId, $patientId, $items, $assistantUserId, $appointmentTreatmentId, $note);
    }
}
