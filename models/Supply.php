<?php
/**
 * SDC Dental Care Management System
 * Dental Supplies & Per-Patient Usage Model
 */

require_once __DIR__ . '/../config/database.php';

class Supply {
    public static function getAll(): array {
        return Database::fetchAll("SELECT * FROM supplies ORDER BY category ASC, item_name ASC");
    }

    public static function getActive(): array {
        return Database::fetchAll("SELECT * FROM supplies WHERE is_active = 1 ORDER BY category ASC, item_name ASC");
    }

    public static function getLowStock(): array {
        return Database::fetchAll("SELECT * FROM supplies WHERE is_active = 1 AND current_stock <= reorder_level ORDER BY current_stock ASC");
    }

    public static function findById(int $id): ?array {
        return Database::fetch("SELECT * FROM supplies WHERE id = ?", [$id]);
    }

    public static function create(array $data): int {
        $sql = "INSERT INTO supplies (item_code, item_name, category, item_type, unit_of_measure, current_stock, reorder_level, unit_cost, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        Database::query($sql, [
            $data['item_code'],
            $data['item_name'],
            $data['category'] ?? 'General',
            $data['item_type'] ?? 'Material',
            $data['unit_of_measure'],
            $data['current_stock'] ?? 0,
            $data['reorder_level'] ?? 10,
            $data['unit_cost'] ?? 0.00,
            isset($data['is_active']) ? (int)$data['is_active'] : 1
        ]);
        return (int) Database::lastInsertId();
    }

    public static function updateStock(int $id, int $adjustmentQuantity): bool {
        Database::query("UPDATE supplies SET current_stock = current_stock + ? WHERE id = ?", [$adjustmentQuantity, $id]);
        return true;
    }

    /**
     * Record per-patient supply usage (Recorded by Assistant / Admin)
     */
    public static function recordPatientUsage(int $appointmentId, ?int $patientId, int $supplyId, int $quantityUsed, int $recordedBy, ?string $notes = null, ?int $appointmentTreatmentId = null): int {
        if ($quantityUsed <= 0) {
            throw new Exception("Quantity used must be greater than 0.");
        }

        $supply = self::findById($supplyId);
        if (!$supply) {
            throw new Exception("Supply item not found.");
        }

        if ((int)$supply['current_stock'] < $quantityUsed) {
            throw new Exception("Requested quantity ($quantityUsed) exceeds available stock (" . $supply['current_stock'] . " " . $supply['unit_of_measure'] . ").");
        }

        // Deduct inventory stock
        Database::query("UPDATE supplies SET current_stock = GREATEST(0, current_stock - ?) WHERE id = ?", [$quantityUsed, $supplyId]);

        // Log patient usage (patient_id can be null for guest bookings)
        $sql = "INSERT INTO patient_supply_usage (appointment_id, appointment_treatment_id, patient_id, supply_id, quantity_used, recorded_by, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        Database::query($sql, [
            $appointmentId,
            $appointmentTreatmentId ?: null,
            $patientId ?: null,
            $supplyId,
            $quantityUsed,
            $recordedBy,
            $notes
        ]);

        return (int) Database::lastInsertId();
    }

    /**
     * Record multiple materials/tools in a single atomic batch submission
     * @param array $items Each item: ['supply_id' => int, 'quantity_used' => int]
     * @return array List of supply IDs updated
     */
    public static function recordBatchUsage(int $appointmentId, ?int $patientId, array $items, int $recordedBy, ?int $appointmentTreatmentId = null, ?string $notes = null): array {
        $aggregated = [];
        foreach ($items as $item) {
            $sId = (int)($item['supply_id'] ?? 0);
            $qty = (int)($item['quantity_used'] ?? 0);
            if ($sId <= 0 || $qty <= 0) continue;
            $aggregated[$sId] = ($aggregated[$sId] ?? 0) + $qty;
        }

        if (empty($aggregated)) {
            throw new Exception("Please select at least one material or tool with quantity > 0.");
        }

        // Validate stock for all items before deducting any
        foreach ($aggregated as $sId => $totalQty) {
            $supply = self::findById($sId);
            if (!$supply) {
                throw new Exception("Selected supply item (ID {$sId}) was not found.");
            }
            if ((int)$supply['current_stock'] < $totalQty) {
                throw new Exception("Requested quantity ({$totalQty}) for '{$supply['item_name']}' exceeds available stock ({$supply['current_stock']} {$supply['unit_of_measure']}).");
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
     * Get appointments that have performed procedures but no materials/tools logged yet
     */
    public static function getAppointmentsNeedingMaterialLog(?int $branchId = null): array {
        $sql = "SELECT a.id, a.appointment_code, a.appointment_date, a.appointment_time,
                       COALESCE(TRIM(CONCAT(p.first_name, ' ', p.last_name)), a.guest_name, 'Patient') as patient_name,
                       GROUP_CONCAT(DISTINCT t.treatment_name ORDER BY at.id SEPARATOR ', ') as procedures_list,
                       COUNT(DISTINCT at.id) as procedure_count
                FROM appointments a
                JOIN appointment_treatments at ON at.appointment_id = a.id
                JOIN treatments t ON at.treatment_id = t.id
                LEFT JOIN patients p ON a.patient_id = p.id
                LEFT JOIN patient_supply_usage psu ON psu.appointment_id = a.id
                WHERE psu.id IS NULL";
        $params = [];
        if ($branchId) {
            $sql .= " AND a.branch_id = ?";
            $params[] = $branchId;
        }
        $sql .= " GROUP BY a.id ORDER BY a.appointment_date DESC, a.id DESC LIMIT 15";
        return Database::fetchAll($sql, $params);
    }

    /**
     * Get supplies used during a specific appointment (including linked procedure name)
     */
    public static function getUsageByAppointment(int $appointmentId): array {
        $sql = "SELECT psu.*, s.item_name, s.item_code, s.item_type, s.unit_of_measure, 
                       u.full_name as recorded_by_name,
                       t.treatment_name as procedure_name
                FROM patient_supply_usage psu
                JOIN supplies s ON psu.supply_id = s.id
                JOIN users u ON psu.recorded_by = u.id
                LEFT JOIN appointment_treatments at ON psu.appointment_treatment_id = at.id
                LEFT JOIN treatments t ON at.treatment_id = t.id
                WHERE psu.appointment_id = ?
                ORDER BY psu.id ASC";
        return Database::fetchAll($sql, [$appointmentId]);
    }

    /**
     * Get all supplies used for a patient across all visits
     */
    public static function getUsageByPatient(int $patientId): array {
        $sql = "SELECT psu.*, s.item_name, s.item_code, s.unit_of_measure, 
                       a.appointment_code, a.appointment_date, u.full_name as recorded_by_name 
                FROM patient_supply_usage psu
                JOIN supplies s ON psu.supply_id = s.id
                JOIN appointments a ON psu.appointment_id = a.id
                JOIN users u ON psu.recorded_by = u.id
                WHERE psu.patient_id = ?
                ORDER BY a.appointment_date DESC, psu.id DESC";
        return Database::fetchAll($sql, [$patientId]);
    }

    /**
     * Get default tool/material templates for a specific treatment
     */
    public static function getTemplatesByTreatment(int $treatmentId): array {
        return Database::fetchAll(
            "SELECT tst.*, s.item_name, s.item_type, s.unit_of_measure, s.current_stock
             FROM treatment_supply_templates tst
             JOIN supplies s ON tst.supply_id = s.id
             WHERE tst.treatment_id = ? AND s.is_active = 1
             ORDER BY s.item_type DESC, s.item_name ASC",
            [$treatmentId]
        );
    }

    /**
     * Get all treatment tool templates grouped cleanly for display
     */
    public static function getAllTemplatesSummary(): array {
        $rows = Database::fetchAll(
            "SELECT tst.treatment_id, s.item_name, s.item_type, s.unit_of_measure, tst.default_qty
             FROM treatment_supply_templates tst
             JOIN supplies s ON tst.supply_id = s.id
             WHERE s.is_active = 1
             ORDER BY tst.treatment_id ASC, s.item_name ASC"
        );
        $grouped = [];
        foreach ($rows as $r) {
            $tid = (int)$r['treatment_id'];
            $grouped[$tid][] = $r;
        }
        return $grouped;
    }

    /**
     * Assistant prepares default tools/materials for a procedure and auto-deducts from mother inventory
     */
    public static function prepareProcedureTools(int $appointmentId, ?int $patientId, int $treatmentId, int $assistantUserId, ?int $appointmentTreatmentId = null): array {
        $templates = self::getTemplatesByTreatment($treatmentId);
        if (empty($templates)) {
            throw new Exception("No default tools/materials template is mapped for this procedure yet. Please log items manually below.");
        }
        $items = [];
        foreach ($templates as $tpl) {
            $items[] = [
                'supply_id'     => (int)$tpl['supply_id'],
                'quantity_used' => max(1, (int)$tpl['default_qty']),
            ];
        }
        $trt = Database::fetch("SELECT treatment_name FROM treatments WHERE id = ?", [$treatmentId]);
        $note = 'Assistant-prepared tools for ' . ($trt['treatment_name'] ?? 'procedure');
        return self::recordBatchUsage($appointmentId, $patientId, $items, $assistantUserId, $appointmentTreatmentId, $note);
    }
}

