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
                                   ORDER BY t.created_at DESC, t.id DESC");
    }

    public static function getProposedByUser(int $userId): array {
        return Database::fetchAll("SELECT * FROM treatments WHERE proposed_by = ? ORDER BY created_at DESC, id DESC", [$userId]);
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
        $sql = "INSERT INTO treatments (treatment_code, treatment_name, category, standard_price, fixed_commission_rate, description, is_active, approval_status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'approved')";
        Database::query($sql, [
            $data['treatment_code'],
            $data['treatment_name'],
            $data['category'] ?? 'General',
            $data['standard_price'],
            $data['fixed_commission_rate'] ?? 30.00,
            $data['description'] ?? null,
            isset($data['is_active']) ? (int)$data['is_active'] : 1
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
        $sql = "UPDATE treatments SET treatment_code = ?, treatment_name = ?, category = ?, standard_price = ?, fixed_commission_rate = ?, description = ?, is_active = ? 
                WHERE id = ?";
        Database::query($sql, [
            $data['treatment_code'],
            $data['treatment_name'],
            $data['category'] ?? 'General',
            $data['standard_price'],
            $data['fixed_commission_rate'],
            $data['description'] ?? null,
            isset($data['is_active']) ? (int)$data['is_active'] : 1,
            $id
        ]);
        return true;
    }

    /**
     * Record a performed treatment under an appointment and calculate commission
     * Commission status defaults to 'pending' unless confirmed by admin.
     */
    public static function recordPerformedTreatment(int $appointmentId, int $treatmentId, int $dentistId, float $actualPrice, ?float $customCommissionRate = null, ?string $notes = null, string $commissionStatus = 'pending', ?int $confirmedBy = null): int {
        $treatment = self::findById($treatmentId);
        $dentist = User::getDentistById($dentistId);

        // Determine rate: Custom Rate > Treatment Fixed Rate > Dentist Default Rate > 30%
        if ($customCommissionRate !== null && $customCommissionRate > 0) {
            $commissionRate = $customCommissionRate;
        } elseif (!empty($treatment['fixed_commission_rate'])) {
            $commissionRate = (float)$treatment['fixed_commission_rate'];
        } elseif (!empty($dentist['default_commission_rate'])) {
            $commissionRate = (float)$dentist['default_commission_rate'];
        } else {
            $commissionRate = 30.00;
        }

        $dentistCommission = round($actualPrice * ($commissionRate / 100), 2);
        $clinicShare = round($actualPrice - $dentistCommission, 2);

        $sql = "INSERT INTO appointment_treatments (appointment_id, treatment_id, dentist_id, actual_price, commission_rate, dentist_commission_amount, clinic_share_amount, commission_status, confirmed_by, confirmed_at, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        Database::query($sql, [
            $appointmentId,
            $treatmentId,
            $dentistId,
            $actualPrice,
            $commissionRate,
            $dentistCommission,
            $clinicShare,
            $commissionStatus,
            $confirmedBy,
            ($commissionStatus === 'confirmed') ? date('Y-m-d H:i:s') : null,
            $notes
        ]);

        return (int) Database::lastInsertId();
    }

    /**
     * Admin Confirms and Performs Commission Split for a treatment
     */
    public static function confirmCommissionSplit(int $id, ?float $newRate = null, ?int $confirmedBy = null): bool {
        $item = Database::fetch("SELECT * FROM appointment_treatments WHERE id = ?", [$id]);
        if (!$item) {
            throw new Exception("Performed procedure not found.");
        }

        $actualPrice = (float)$item['actual_price'];
        $rate = ($newRate !== null && $newRate > 0) ? $newRate : (float)$item['commission_rate'];
        $dentistCommission = round($actualPrice * ($rate / 100), 2);
        $clinicShare = round($actualPrice - $dentistCommission, 2);

        $sql = "UPDATE appointment_treatments 
                SET commission_rate = ?, dentist_commission_amount = ?, clinic_share_amount = ?, 
                    commission_status = 'confirmed', confirmed_by = ?, confirmed_at = NOW() 
                WHERE id = ?";
        Database::query($sql, [$rate, $dentistCommission, $clinicShare, $confirmedBy, $id]);
        return true;
    }

    /**
     * Admin Confirms all pending treatment splits for an appointment
     */
    public static function confirmAllAppointmentSplits(int $appointmentId, ?int $confirmedBy = null): bool {
        Database::query("UPDATE appointment_treatments SET commission_status = 'confirmed', confirmed_by = ?, confirmed_at = NOW() WHERE appointment_id = ? AND commission_status = 'pending'", [$confirmedBy, $appointmentId]);
        return true;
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

