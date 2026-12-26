<?php
/**
 * SDC Dental Care Management System
 * Treatment & Commission Calculation Model
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/User.php';

class Treatment {
    public static function getAll(): array {
        return Database::fetchAll("SELECT t.*, u.full_name as proposed_by_name 
                                   FROM treatments t 
                                   LEFT JOIN users u ON t.proposed_by = u.id 
                                   ORDER BY t.category ASC, t.treatment_name ASC");
    }

    public static function getApproved(): array {
        return Database::fetchAll("SELECT t.*, u.full_name as proposed_by_name 
                                   FROM treatments t 
                                   LEFT JOIN users u ON t.proposed_by = u.id 
                                   WHERE t.approval_status = 'approved' 
                                   ORDER BY t.category ASC, t.treatment_name ASC");
    }

    public static function getActive(): array {
        return Database::fetchAll("SELECT * FROM treatments WHERE is_active = 1 AND approval_status = 'approved' ORDER BY category ASC, treatment_name ASC");
    }

    public static function getPendingProposals(): array {
        return Database::fetchAll("SELECT t.*, u.full_name as proposed_by_name 
                                   FROM treatments t 
                                   LEFT JOIN users u ON t.proposed_by = u.id 
                                   WHERE t.approval_status = 'pending' 
                                   ORDER BY t.id DESC");
    }

    public static function getProposedByUser(int $userId): array {
        return Database::fetchAll("SELECT * FROM treatments WHERE proposed_by = ? ORDER BY id DESC", [$userId]);
    }

    public static function generateCode(): string {
        $last = Database::fetchValue("SELECT treatment_code FROM treatments WHERE treatment_code LIKE 'TRT-%' ORDER BY id DESC LIMIT 1");
        $nextNum = 1;
        if ($last && preg_match('/TRT-(\d+)/', $last, $m)) {
            $nextNum = (int)$m[1] + 1;
        }
        return 'TRT-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
    }

    public static function findById(int $id): ?array {
        return Database::fetch("SELECT * FROM treatments WHERE id = ?", [$id]);
    }

    public static function create(array $data): int {
        $sql = "INSERT INTO treatments (treatment_code, treatment_name, category, standard_price, fixed_commission_rate, description, is_active, allows_monthly, approval_status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'approved')";
        Database::query($sql, [
            $data['treatment_code'],
            $data['treatment_name'],
            $data['category'] ?? 'General',
            $data['standard_price'],
            $data['fixed_commission_rate'] ?? 30.00,
            $data['description'] ?? null,
            isset($data['is_active']) ? (int)$data['is_active'] : 1,
            isset($data['allows_monthly']) ? (int)$data['allows_monthly'] : 0
        ]);
        return (int) Database::lastInsertId();
    }

    public static function propose(array $data, int $proposedByUserId): int {
        $code = !empty($data['treatment_code']) ? $data['treatment_code'] : self::generateCode();
        $sql = "INSERT INTO treatments (treatment_code, treatment_name, category, standard_price, fixed_commission_rate, description, is_active, approval_status, proposed_by) 
                VALUES (?, ?, ?, ?, 30.00, ?, 0, 'pending', ?)";
        Database::query($sql, [
            $code,
            $data['treatment_name'],
            $data['category'] ?? 'General',
            $data['standard_price'],
            $data['description'] ?? null,
            $proposedByUserId
        ]);
        return (int) Database::lastInsertId();
    }

    public static function approveProposal(int $id, array $data, int $adminUserId): bool {
        $sql = "UPDATE treatments 
                SET treatment_code = ?, treatment_name = ?, category = ?, standard_price = ?, fixed_commission_rate = ?, 
                    description = ?, is_active = ?, approval_status = 'approved', approved_by = ?, rejection_reason = NULL, approved_at = NOW() 
                WHERE id = ?";
        Database::query($sql, [
            $data['treatment_code'],
            $data['treatment_name'],
            $data['category'] ?? 'General',
            $data['standard_price'],
            $data['fixed_commission_rate'] ?? 30.00,
            $data['description'] ?? null,
            isset($data['is_active']) ? (int)$data['is_active'] : 1,
            $adminUserId,
            $id
        ]);
        return true;
    }

    public static function rejectProposal(int $id, ?string $reason, int $adminUserId): bool {
        $sql = "UPDATE treatments 
                SET is_active = 0, approval_status = 'rejected', approved_by = ?, rejection_reason = ?, approved_at = NOW() 
                WHERE id = ?";
        Database::query($sql, [$adminUserId, $reason ?: 'Declined by Admin', $id]);
        return true;
    }

    public static function update(int $id, array $data): bool {
        $sql = "UPDATE treatments SET treatment_code = ?, treatment_name = ?, category = ?, standard_price = ?, fixed_commission_rate = ?, description = ?, is_active = ?, allows_monthly = ? 
                WHERE id = ?";
        Database::query($sql, [
            $data['treatment_code'],
            $data['treatment_name'],
            $data['category'] ?? 'General',
            $data['standard_price'],
            $data['fixed_commission_rate'],
            $data['description'] ?? null,
            isset($data['is_active']) ? (int)$data['is_active'] : 1,
            isset($data['allows_monthly']) ? (int)$data['allows_monthly'] : 0,
            $id
        ]);
        return true;
    }

    /**
     * Toggle whether a treatment allows monthly installment payments (ON / OFF)
     */
    public static function toggleMonthly(int $id): int {
        $row = self::findById($id);
        if (!$row) {
            throw new Exception("Treatment not found.");
        }
        $next = !empty($row['allows_monthly']) ? 0 : 1;
        Database::query("UPDATE treatments SET allows_monthly = ? WHERE id = ?", [$next, $id]);
        return $next;
    }

    /**
     * Resolve commission rate:
     * 1. Admin custom override
     * 2. Dentist-specific per-treatment rate (dentist_treatment_rates)
     * 3. Dentist-specific category/procedure rule (e.g. Dr. Zack/Sison Surgery/Extraction = 50%)
     * 4. Dentist's base rate (e.g. Dr. Zack/Sison = 30%, Dr. Marwa = 20%)
     * 5. Treatment catalog fixed rate / 30% fallback
     */
    public static function resolveCommissionRate(int $dentistId, string $category, ?float $customCommissionRate = null, ?array $treatment = null, ?array $dentist = null): float {
        if ($customCommissionRate !== null && $customCommissionRate > 0) {
            return (float)$customCommissionRate;
        }

        // Check dentist + specific treatment override first
        if (!empty($treatment['id'])) {
            $specific = Database::fetchValue(
                "SELECT commission_rate FROM dentist_treatment_rates WHERE dentist_id = ? AND treatment_id = ?",
                [$dentistId, (int)$treatment['id']]
            );
            if ($specific !== null && $specific !== false) {
                return (float)$specific;
            }
        }

        // Check dentist-specific category/keyword rules
        $rules = Database::fetchAll("SELECT category, commission_rate FROM dentist_commission_rules WHERE dentist_id = ?", [$dentistId]);
        $tName = strtolower($treatment['treatment_name'] ?? '');
        $catLower = strtolower($category);
        foreach ($rules as $rule) {
            $ruleKey = strtolower(trim($rule['category']));
            if ($ruleKey !== '' && (str_contains($catLower, $ruleKey) || str_contains($tName, $ruleKey))) {
                return (float)$rule['commission_rate'];
            }
        }

        if (!empty($dentist['default_commission_rate'])) {
            return (float)$dentist['default_commission_rate'];
        }
        if (!empty($treatment['fixed_commission_rate'])) {
            return (float)$treatment['fixed_commission_rate'];
        }
        return 30.00;
    }

    public static function getDentistTreatmentRates(int $dentistId): array {
        $rows = Database::fetchAll("SELECT treatment_id, commission_rate FROM dentist_treatment_rates WHERE dentist_id = ?", [$dentistId]);
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['treatment_id']] = (float)$r['commission_rate'];
        }
        return $map;
    }

    public static function getDentistCategoryRules(int $dentistId): array {
        return Database::fetchAll("SELECT category, commission_rate FROM dentist_commission_rules WHERE dentist_id = ?", [$dentistId]);
    }

    public static function saveDentistRates(int $dentistId, float $baseRate, array $treatmentRates): bool {
        Database::query("UPDATE dentists SET default_commission_rate = ? WHERE id = ?", [$baseRate, $dentistId]);

        foreach ($treatmentRates as $treatmentId => $rateVal) {
            $tId = (int)$treatmentId;
            if ($tId <= 0) continue;
            if ($rateVal === '' || $rateVal === null) {
                Database::query("DELETE FROM dentist_treatment_rates WHERE dentist_id = ? AND treatment_id = ?", [$dentistId, $tId]);
            } else {
                $rate = max(0.0, min(100.0, (float)$rateVal));
                Database::query(
                    "INSERT INTO dentist_treatment_rates (dentist_id, treatment_id, commission_rate) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE commission_rate = VALUES(commission_rate)",
                    [$dentistId, $tId, $rate]
                );
            }
        }
        return true;
    }

    /**
     * Record a performed treatment under an appointment and calculate Net-of-Lab commission.
     * Commission split stays 'awaiting_payment' until the appointment invoice is paid in full,
     * then unlocks to 'to_release' (requiring Admin approval to become 'approved').
     */
    public static function recordPerformedTreatment(int $appointmentId, int $treatmentId, int $dentistId, float $actualPrice, ?float $customCommissionRate = null, ?string $notes = null, string $commissionStatus = 'awaiting_payment', ?int $confirmedBy = null, float $labFee = 0.00, string $feeCategory = 'original'): int {
        $treatment = self::findById($treatmentId);
        $dentist = User::getDentistById($dentistId);

        $commissionRate = self::resolveCommissionRate($dentistId, (string)($treatment['category'] ?? ''), $customCommissionRate, $treatment, $dentist);

        $feeCategory = ($feeCategory === 'additional') ? 'additional' : 'original';
        $labFee = max(0.0, round($labFee, 2));
        $commissionable = max(0.0, round($actualPrice - $labFee, 2));
        $dentistCommission = round($commissionable * ($commissionRate / 100), 2);
        $clinicShare = round($commissionable - $dentistCommission, 2);

        // Normalize legacy status aliases and never auto-approve before full payment
        if ($commissionStatus === 'pending') {
            $commissionStatus = 'awaiting_payment';
        } elseif ($commissionStatus === 'confirmed') {
            $commissionStatus = 'approved';
        }
        $inv = Database::fetch("SELECT payment_status, balance_amount, total_amount FROM billing_invoices WHERE appointment_id = ?", [$appointmentId]);
        $isFullyPaid = $inv && (($inv['payment_status'] ?? '') === 'paid' || ((float)$inv['balance_amount'] <= 0 && (float)$inv['total_amount'] > 0));
        if (!$isFullyPaid) {
            $commissionStatus = 'awaiting_payment';
            $confirmedBy = null;
        } elseif ($commissionStatus === 'awaiting_payment') {
            $commissionStatus = 'to_release';
        }

        $sql = "INSERT INTO appointment_treatments (appointment_id, treatment_id, dentist_id, actual_price, lab_fee, fee_category, commission_rate, dentist_commission_amount, clinic_share_amount, commission_status, confirmed_by, confirmed_at, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        Database::query($sql, [
            $appointmentId,
            $treatmentId,
            $dentistId,
            $actualPrice,
            $labFee,
            $feeCategory,
            $commissionRate,
            $dentistCommission,
            $clinicShare,
            $commissionStatus,
            $confirmedBy,
            ($commissionStatus === 'approved') ? date('Y-m-d H:i:s') : null,
            $notes
        ]);

        return (int) Database::lastInsertId();
    }

    /**
     * Unlock all awaiting_payment procedure splits for an appointment once the invoice is paid in full.
     * Recalculates share based on the procedure's resolved commission rate and sets default status to 'to_release'.
     */
    public static function unlockSplitsOnFullPayment(int $appointmentId): int {
        $rows = Database::fetchAll(
            "SELECT at.*, t.category, t.fixed_commission_rate
             FROM appointment_treatments at
             JOIN treatments t ON at.treatment_id = t.id
             WHERE at.appointment_id = ? AND at.commission_status = 'awaiting_payment'",
            [$appointmentId]
        );
        $count = 0;
        foreach ($rows as $row) {
            $dentist = User::getDentistById((int)$row['dentist_id']);
            $treatment = ['id' => (int)$row['treatment_id'], 'fixed_commission_rate' => $row['fixed_commission_rate']];
            $rate = self::resolveCommissionRate((int)$row['dentist_id'], (string)($row['category'] ?? ''), null, $treatment, $dentist);
            $actualPrice = (float)$row['actual_price'];
            $labFee = (float)($row['lab_fee'] ?? 0.00);
            $commissionable = max(0.0, round($actualPrice - $labFee, 2));
            $dentistCommission = round($commissionable * ($rate / 100), 2);
            $clinicShare = round($commissionable - $dentistCommission, 2);

            Database::query(
                "UPDATE appointment_treatments
                 SET commission_rate = ?, dentist_commission_amount = ?, clinic_share_amount = ?, commission_status = 'to_release'
                 WHERE id = ?",
                [$rate, $dentistCommission, $clinicShare, (int)$row['id']]
            );
            $count++;
        }
        return $count;
    }

    /**
     * Admin Approves a To-Release Commission Split for a treatment (Net of Lab Fee).
     * Requires the appointment invoice to be paid in full first.
     */
    public static function confirmCommissionSplit(int $id, ?float $newRate = null, ?int $confirmedBy = null, ?float $newLabFee = null): bool {
        $item = Database::fetch("SELECT * FROM appointment_treatments WHERE id = ?", [$id]);
        if (!$item) {
            throw new Exception("Performed procedure not found.");
        }

        $inv = Database::fetch("SELECT payment_status, balance_amount, total_amount FROM billing_invoices WHERE appointment_id = ?", [(int)$item['appointment_id']]);
        $isFullyPaid = $inv && (($inv['payment_status'] ?? '') === 'paid' || ((float)$inv['balance_amount'] <= 0 && (float)$inv['total_amount'] > 0));
        if (!$isFullyPaid) {
            throw new Exception("Cannot approve commission split until the appointment invoice is paid in full.");
        }

        $actualPrice = (float)$item['actual_price'];
        $labFee = ($newLabFee !== null && $newLabFee >= 0) ? round($newLabFee, 2) : (float)($item['lab_fee'] ?? 0.00);
        $rate = ($newRate !== null && $newRate > 0) ? $newRate : (float)$item['commission_rate'];
        $commissionable = max(0.0, round($actualPrice - $labFee, 2));
        $dentistCommission = round($commissionable * ($rate / 100), 2);
        $clinicShare = round($commissionable - $dentistCommission, 2);

        $sql = "UPDATE appointment_treatments 
                SET lab_fee = ?, commission_rate = ?, dentist_commission_amount = ?, clinic_share_amount = ?, 
                    commission_status = 'approved', confirmed_by = ?, confirmed_at = NOW() 
                WHERE id = ?";
        Database::query($sql, [$labFee, $rate, $dentistCommission, $clinicShare, $confirmedBy, $id]);
        return true;
    }

    /**
     * Admin Approves all 'to_release' treatment splits for a fully paid appointment
     */
    public static function confirmAllAppointmentSplits(int $appointmentId, ?int $confirmedBy = null): bool {
        $inv = Database::fetch("SELECT payment_status, balance_amount, total_amount FROM billing_invoices WHERE appointment_id = ?", [$appointmentId]);
        $isFullyPaid = $inv && (($inv['payment_status'] ?? '') === 'paid' || ((float)$inv['balance_amount'] <= 0 && (float)$inv['total_amount'] > 0));
        if (!$isFullyPaid) {
            throw new Exception("Cannot approve commission splits until the appointment invoice is paid in full.");
        }
        self::unlockSplitsOnFullPayment($appointmentId);
        Database::query("UPDATE appointment_treatments SET commission_status = 'approved', confirmed_by = ?, confirmed_at = NOW() WHERE appointment_id = ? AND commission_status = 'to_release'", [$confirmedBy, $appointmentId]);
        return true;
    }

    /**
     * Auto-release pending commissions for an appointment once its invoice is fully paid
     */
    public static function releasePaidAppointmentCommissions(int $appointmentId, ?int $releasedBy = null): int {
        $pending = Database::fetchAll(
            "SELECT id FROM appointment_treatments WHERE appointment_id = ? AND commission_status = 'pending'",
            [$appointmentId]
        );
        if (empty($pending)) {
            return 0;
        }
        Database::query(
            "UPDATE appointment_treatments
             SET commission_status = 'confirmed',
                 confirmed_by = COALESCE(confirmed_by, ?),
                 confirmed_at = COALESCE(confirmed_at, NOW())
             WHERE appointment_id = ? AND commission_status = 'pending'",
            [$releasedBy, $appointmentId]
        );
        return count($pending);
    }

    /**
     * Get all treatments performed in an appointment
     */
    public static function getByAppointment(int $appointmentId): array {
        $sql = "SELECT at.*, t.treatment_name, t.treatment_code, t.category, 
                       u.full_name as dentist_name, d.specialization as dentist_specialization,
                       u_conf.full_name as confirmed_by_name
                FROM appointment_treatments at
                JOIN treatments t ON at.treatment_id = t.id
                JOIN dentists d ON at.dentist_id = d.id
                JOIN users u ON d.user_id = u.id
                LEFT JOIN users u_conf ON at.confirmed_by = u_conf.id
                WHERE at.appointment_id = ?
                ORDER BY at.id ASC";
        return Database::fetchAll($sql, [$appointmentId]);
    }

    /**
     * Delete performed treatment
     */
    public static function deletePerformedTreatment(int $id): bool {
        Database::query("DELETE FROM appointment_treatments WHERE id = ?", [$id]);
        return true;
    }
}

