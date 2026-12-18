<?php
/**
 * SDC Dental Care Management System
 * Invoice & Payment Model (Balances, Cash/Online/Card, Printable Receipts)
 */

require_once __DIR__ . '/../config/database.php';

class Invoice {
    public static function generateInvoiceNumber(): string {
        $year = date('Y');
        $count = (int) Database::fetchValue("SELECT COUNT(*) FROM billing_invoices WHERE invoice_number LIKE ?", ["INV-$year-%"]);
        return sprintf("INV-%s-%04d", $year, $count + 1);
    }

    public static function generateReceiptNumber(): string {
        $year = date('Y');
        $count = (int) Database::fetchValue("SELECT COUNT(*) FROM payments WHERE receipt_number LIKE ?", ["RCT-$year-%"]);
        return sprintf("RCT-%s-%04d", $year, $count + 1);
    }

    public static function findById(int $id): ?array {
        $sql = "SELECT i.*, 
                       p.patient_code, p.first_name, p.middle_initial, p.last_name, p.phone as patient_phone, p.address as patient_address, p.occupation,
                       a.guest_name, a.guest_phone,
                       COALESCE(TRIM(CONCAT(p.first_name, ' ', COALESCE(p.middle_initial, ''), ' ', p.last_name)), a.guest_name, 'Guest Patient') as display_patient_name,
                       b.branch_name, b.branch_code, b.address as branch_address, b.contact_number as branch_phone,
                       a.appointment_code, a.appointment_date, a.dental_concern,
                       u_dentist.full_name as attending_dentist_name
                FROM billing_invoices i
                LEFT JOIN patients p ON i.patient_id = p.id
                JOIN branches b ON i.branch_id = b.id
                JOIN appointments a ON i.appointment_id = a.id
                LEFT JOIN dentists d ON a.assigned_dentist_id = d.id
                LEFT JOIN users u_dentist ON d.user_id = u_dentist.id
                WHERE i.id = ?";
        return Database::fetch($sql, [$id]);
    }

    public static function findByAppointment(int $appointmentId): ?array {
        return Database::fetch("SELECT * FROM billing_invoices WHERE appointment_id = ?", [$appointmentId]);
    }

    /**
     * Create or Sync Invoice for an Appointment from Performed Treatments
     */
    public static function syncFromAppointment(int $appointmentId, float $discount = 0.00): int {
        $appointment = Database::fetch("SELECT * FROM appointments WHERE id = ?", [$appointmentId]);
        if (!$appointment) {
            throw new Exception("Appointment not found.");
        }

        // Sum of treatments performed separated by Original/Plan vs Additional Fee
        $originalFeeTotal = (float) Database::fetchValue(
            "SELECT COALESCE(SUM(actual_price), 0) FROM appointment_treatments WHERE appointment_id = ? AND COALESCE(fee_category, 'original') = 'original'",
            [$appointmentId]
        );
        $additionalFeeTotal = (float) Database::fetchValue(
            "SELECT COALESCE(SUM(actual_price), 0) FROM appointment_treatments WHERE appointment_id = ? AND fee_category = 'additional'",
            [$appointmentId]
        );
        $subtotal = round($originalFeeTotal + $additionalFeeTotal, 2);

        $existing = self::findByAppointment($appointmentId);

        if ($existing) {
            // Preserve approved discount; unapproved (pending/rejected/none) discounts do not reduce balance
            $effectiveDiscount = $discount;
            if ($discount <= 0 && ($existing['discount_status'] ?? 'none') === 'approved') {
                $dType = $existing['discount_type'] ?? 'fixed';
                $dVal = (float)($existing['discount_value'] ?? 0);
                $effectiveDiscount = ($dType === 'percent')
                    ? round($subtotal * ($dVal / 100), 2)
                    : round($dVal, 2);
                $effectiveDiscount = min($subtotal, max(0, $effectiveDiscount));
            }
            $totalAmount = max(0, round($subtotal - $effectiveDiscount, 2));
            $paidAmount = (float)$existing['paid_amount'];
            $balance = max(0, round($totalAmount - $paidAmount, 2));
            $status = ($balance <= 0 && $totalAmount > 0) ? 'paid' : (($paidAmount > 0) ? 'partially_paid' : 'unpaid');

            $sql = "UPDATE billing_invoices 
                    SET patient_id = COALESCE(?, patient_id),
                        original_fee_total = ?,
                        additional_fee_total = ?,
                        subtotal = ?,
                        discount_amount = ?,
                        total_amount = ?,
                        balance_amount = ?,
                        payment_status = ? 
                    WHERE id = ?";
            Database::query($sql, [
                !empty($appointment['patient_id']) ? (int)$appointment['patient_id'] : null,
                $originalFeeTotal,
                $additionalFeeTotal,
                $subtotal,
                $effectiveDiscount,
                $totalAmount,
                $balance,
                $status,
                $existing['id']
            ]);
            return (int) $existing['id'];
        } else {
            $totalAmount = max(0, round($subtotal - $discount, 2));
            $invNum = self::generateInvoiceNumber();
            $sql = "INSERT INTO billing_invoices (invoice_number, appointment_id, patient_id, branch_id, original_fee_total, additional_fee_total, subtotal, discount_amount, total_amount, paid_amount, balance_amount, payment_status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0.00, ?, 'unpaid')";
            Database::query($sql, [
                $invNum,
                $appointmentId,
                !empty($appointment['patient_id']) ? (int)$appointment['patient_id'] : null,
                $appointment['branch_id'],
                $originalFeeTotal,
                $additionalFeeTotal,
                $subtotal,
                $discount,
                $totalAmount,
                $totalAmount
            ]);
            return (int) Database::lastInsertId();
        }
    }

    /**
     * Record a payment transaction (Cash, Online, Card) with Original vs Additional Fee allocation
     */
    public static function recordPayment(int $invoiceId, float $amount, string $paymentMethod, ?string $refNumber, int $receivedBy, ?string $notes = null, string $paymentCategory = 'combined'): int {
        $invoice = self::findById($invoiceId);
        if (!$invoice) {
            throw new Exception("Invoice not found.");
        }

        if ($amount <= 0) {
            throw new Exception("Payment amount must be greater than zero.");
        }

        $paymentCategory = in_array($paymentCategory, ['original', 'additional', 'combined'], true) ? $paymentCategory : 'combined';
        $planId = !empty($invoice['payment_plan_id']) ? (int)$invoice['payment_plan_id'] : null;

        $receiptNumber = self::generateReceiptNumber();
        $sql = "INSERT INTO payments (receipt_number, invoice_id, patient_id, branch_id, payment_plan_id, payment_category, amount_paid, payment_method, reference_number, received_by, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        Database::query($sql, [
            $receiptNumber,
            $invoiceId,
            !empty($invoice['patient_id']) ? (int)$invoice['patient_id'] : null,
            $invoice['branch_id'],
            $planId,
            $paymentCategory,
            $amount,
            $paymentMethod,
            $refNumber,
            $receivedBy,
            $notes
        ]);
        $paymentId = (int) Database::lastInsertId();

        // Update Invoice Paid Amount and Balance
        $newPaid = (float)$invoice['paid_amount'] + $amount;
        $newBalance = max(0, (float)$invoice['total_amount'] - $newPaid);
        $newStatus = ($newBalance <= 0) ? 'paid' : 'partially_paid';

        Database::query("UPDATE billing_invoices SET paid_amount = ?, balance_amount = ?, payment_status = ? WHERE id = ?", [
            $newPaid,
            $newBalance,
            $newStatus,
            $invoiceId
        ]);

        // If invoice is linked to a monthly plan and payment applies to original/plan fee, update plan progress
        if ($planId && $paymentCategory !== 'additional') {
            self::applyAmountToPlan($planId, $amount);
        }

        // #15 & #16: Trigger & auto-release procedure-based commission splits once invoice is fully paid
        if ($newStatus === 'paid' && !empty($invoice['appointment_id'])) {
            require_once __DIR__ . '/Treatment.php';
            Treatment::releasePaidAppointmentCommissions((int)$invoice['appointment_id'], $receivedBy);
        }

        return $paymentId;
    }

    /**
     * Separate Original/Plan Fee vs Additional Fee balances for an invoice
     */
    public static function getFeeBreakdown(int $invoiceId): array {
        $invoice = self::findById($invoiceId);
        if (!$invoice) {
            return [
                'original_billed' => 0.0, 'additional_billed' => 0.0,
                'original_paid' => 0.0, 'additional_paid' => 0.0,
                'original_balance' => 0.0, 'additional_balance' => 0.0,
            ];
        }

        $origBilled = (float)($invoice['original_fee_total'] ?? 0);
        $addBilled  = (float)($invoice['additional_fee_total'] ?? 0);
        if ($origBilled == 0.0 && $addBilled == 0.0 && (float)$invoice['subtotal'] > 0) {
            $origBilled = (float)$invoice['subtotal'];
        }

        // Apply approved discount proportionally or to original fee first
        $discount = (float)($invoice['discount_amount'] ?? 0);
        $origNet  = max(0.0, $origBilled - $discount);
        $remDisc  = max(0.0, $discount - $origBilled);
        $addNet   = max(0.0, $addBilled - $remDisc);

        $origPaid = 0.0;
        $addPaid  = 0.0;
        $combinedPaid = 0.0;

        $payments = self::getPaymentsByInvoice($invoiceId);
        foreach ($payments as $p) {
            $amt = (float)$p['amount_paid'];
            $cat = $p['payment_category'] ?? 'combined';
            if ($cat === 'original') {
                $origPaid += $amt;
            } elseif ($cat === 'additional') {
                $addPaid += $amt;
            } else {
                $combinedPaid += $amt;
            }
        }

        // Allocate combined payments across remaining original first, then additional
        if ($combinedPaid > 0) {
            $origNeed = max(0.0, $origNet - $origPaid);
            $allocOrig = min($combinedPaid, $origNeed);
            $origPaid += $allocOrig;
            $addPaid  += max(0.0, $combinedPaid - $allocOrig);
        }

        return [
            'original_billed'    => round($origBilled, 2),
            'additional_billed'  => round($addBilled, 2),
            'original_paid'      => round($origPaid, 2),
            'additional_paid'    => round($addPaid, 2),
            'original_balance'   => round(max(0.0, $origNet - $origPaid), 2),
            'additional_balance' => round(max(0.0, $addNet - $addPaid), 2),
        ];
    }

    /**
     * Get carried-over unpaid balances from all other appointments of the patient
     */
    public static function getPatientPreviousBalances(int $patientId, ?int $excludeAppointmentId = null): array {
        if ($patientId <= 0) {
            return ['invoices' => [], 'total_previous_balance' => 0.0];
        }
        $sql = "SELECT i.*, a.appointment_code, a.appointment_date
                FROM billing_invoices i
                JOIN appointments a ON i.appointment_id = a.id
                WHERE i.patient_id = ? AND i.balance_amount > 0";
        $params = [$patientId];
        if ($excludeAppointmentId) {
            $sql .= " AND i.appointment_id <> ?";
            $params[] = $excludeAppointmentId;
        }
        $sql .= " ORDER BY a.appointment_date ASC, i.id ASC";
        $rows = Database::fetchAll($sql, $params);
        $total = 0.0;
        foreach ($rows as $r) {
            $total += (float)$r['balance_amount'];
        }
        return [
            'invoices'               => $rows,
            'total_previous_balance' => round($total, 2),
        ];
    }

    /**
     * Request (or immediately apply if Admin) an optional invoice discount
     */
    public static function requestDiscount(int $invoiceId, string $type, float $value, string $reason, int $requestedBy, bool $autoApprove = false): bool {
        $invoice = self::findById($invoiceId);
        if (!$invoice) {
            throw new Exception("Invoice not found.");
        }
        $type = ($type === 'percent') ? 'percent' : 'fixed';
        $value = max(0.0, round($value, 2));
        if ($type === 'percent' && $value > 100) {
            $value = 100.0;
        }

        if ($autoApprove) {
            $subtotal = (float)$invoice['subtotal'];
            $discAmt = ($type === 'percent') ? round($subtotal * ($value / 100), 2) : round($value, 2);
            $discAmt = min($subtotal, max(0.0, $discAmt));
            $total = max(0.0, round($subtotal - $discAmt, 2));
            $paid = (float)$invoice['paid_amount'];
            $bal = max(0.0, round($total - $paid, 2));
            $status = ($bal <= 0 && $total > 0) ? 'paid' : (($paid > 0) ? 'partially_paid' : 'unpaid');

            Database::query(
                "UPDATE billing_invoices
                 SET discount_type = ?, discount_value = ?, discount_amount = ?, discount_status = 'approved', discount_reason = ?, discount_approved_by = ?,
                     total_amount = ?, balance_amount = ?, payment_status = ?
                 WHERE id = ?",
                [$type, $value, $discAmt, $reason, $requestedBy, $total, $bal, $status, $invoiceId]
            );
        } else {
            Database::query(
                "UPDATE billing_invoices
                 SET discount_type = ?, discount_value = ?, discount_status = 'pending', discount_reason = ?, discount_approved_by = NULL
                 WHERE id = ?",
                [$type, $value, $reason, $invoiceId]
            );
        }
        return true;
    }

    /**
     * Admin approves or rejects a pending invoice discount
     */
    public static function decideDiscount(int $invoiceId, string $decision, int $adminId): bool {
        $invoice = self::findById($invoiceId);
        if (!$invoice) {
            throw new Exception("Invoice not found.");
        }
        $subtotal = (float)$invoice['subtotal'];
        $paid = (float)$invoice['paid_amount'];

        if ($decision === 'approved') {
            $type = $invoice['discount_type'] ?? 'fixed';
            $value = (float)($invoice['discount_value'] ?? 0);
            $discAmt = ($type === 'percent') ? round($subtotal * ($value / 100), 2) : round($value, 2);
            $discAmt = min($subtotal, max(0.0, $discAmt));
            $statusLabel = 'approved';
        } else {
            $discAmt = 0.00;
            $statusLabel = 'rejected';
        }

        $total = max(0.0, round($subtotal - $discAmt, 2));
        $bal = max(0.0, round($total - $paid, 2));
        $payStatus = ($bal <= 0 && $total > 0) ? 'paid' : (($paid > 0) ? 'partially_paid' : 'unpaid');

        Database::query(
            "UPDATE billing_invoices
             SET discount_amount = ?, discount_status = ?, discount_approved_by = ?,
                 total_amount = ?, balance_amount = ?, payment_status = ?
             WHERE id = ?",
            [$discAmt, $statusLabel, $adminId, $total, $bal, $payStatus, $invoiceId]
        );

        if ($payStatus === 'paid' && !empty($invoice['appointment_id'])) {
            require_once __DIR__ . '/Treatment.php';
            Treatment::releasePaidAppointmentCommissions((int)$invoice['appointment_id'], $adminId);
        }
        return true;
    }

    /**
     * Monthly Installment / Orthodontic Payment Plans
     */
    public static function createPaymentPlan(array $data): int {
        $totalContract = max(0.0, round((float)($data['total_contract_amount'] ?? 0), 2));
        $downPayment   = max(0.0, round((float)($data['down_payment'] ?? 0), 2));
        $totalMonths   = max(1, (int)($data['total_months'] ?? 1));
        $monthly       = !empty($data['monthly_installment'])
            ? max(0.0, round((float)$data['monthly_installment'], 2))
            : round(max(0.0, $totalContract - $downPayment) / $totalMonths, 2);
        $remaining = max(0.0, round($totalContract - $downPayment, 2));
        $status    = ($remaining <= 0 && $totalContract > 0) ? 'completed' : 'active';

        Database::query(
            "INSERT INTO patient_payment_plans
             (patient_id, branch_id, plan_title, total_contract_amount, down_payment, monthly_installment, total_months, months_paid, paid_amount, remaining_balance, status, start_date, notes, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?)",
            [
                (int)$data['patient_id'],
                (int)$data['branch_id'],
                trim($data['plan_title'] ?? 'Orthodontic Braces Installment Plan'),
                $totalContract,
                $downPayment,
                $monthly,
                $totalMonths,
                $downPayment,
                $remaining,
                $status,
                !empty($data['start_date']) ? $data['start_date'] : date('Y-m-d'),
                trim($data['notes'] ?? '') ?: null,
                (int)$data['created_by'],
            ]
        );
        return (int) Database::lastInsertId();
    }

    public static function getPatientPaymentPlans(int $patientId): array {
        return Database::fetchAll(
            "SELECT pp.*, b.branch_name
             FROM patient_payment_plans pp
             LEFT JOIN branches b ON pp.branch_id = b.id
             WHERE pp.patient_id = ?
             ORDER BY pp.id DESC",
            [$patientId]
        );
    }

    public static function findPaymentPlanById(int $planId): ?array {
        return Database::fetch(
            "SELECT pp.*, b.branch_name, b.branch_code, b.address as branch_address, b.contact_number as branch_phone,
                    p.patient_code, p.first_name, p.middle_initial, p.last_name, p.phone as patient_phone, p.occupation
             FROM patient_payment_plans pp
             JOIN patients p ON pp.patient_id = p.id
             JOIN branches b ON pp.branch_id = b.id
             WHERE pp.id = ?",
            [$planId]
        );
    }

    private static function applyAmountToPlan(int $planId, float $amount): void {
        $plan = Database::fetch("SELECT * FROM patient_payment_plans WHERE id = ?", [$planId]);
        if (!$plan) return;
        $newPaid = round((float)$plan['paid_amount'] + $amount, 2);
        $newRemaining = max(0.0, round((float)$plan['total_contract_amount'] - $newPaid, 2));
        $newMonthsPaid = min((int)$plan['total_months'], (int)$plan['months_paid'] + 1);
        $newStatus = ($newRemaining <= 0) ? 'completed' : 'active';

        Database::query(
            "UPDATE patient_payment_plans SET months_paid = ?, paid_amount = ?, remaining_balance = ?, status = ? WHERE id = ?",
            [$newMonthsPaid, $newPaid, $newRemaining, $newStatus, $planId]
        );
    }

    public static function recordPlanInstallment(int $planId, float $amount, string $paymentMethod, ?string $refNumber, int $receivedBy, ?string $notes = null): int {
        $plan = self::findPaymentPlanById($planId);
        if (!$plan) {
            throw new Exception("Payment plan not found.");
        }
        if ($amount <= 0) {
            throw new Exception("Installment amount must be greater than zero.");
        }
        $receiptNumber = self::generateReceiptNumber();
        Database::query(
            "INSERT INTO payments (receipt_number, invoice_id, patient_id, branch_id, payment_plan_id, payment_category, amount_paid, payment_method, reference_number, received_by, notes)
             VALUES (?, NULL, ?, ?, ?, 'original', ?, ?, ?, ?, ?)",
            [
                $receiptNumber,
                (int)$plan['patient_id'],
                (int)$plan['branch_id'],
                $planId,
                $amount,
                $paymentMethod,
                $refNumber,
                $receivedBy,
                $notes ?: ($plan['plan_title'] . ' — Monthly Installment')
            ]
        );
        $paymentId = (int) Database::lastInsertId();
        self::applyAmountToPlan($planId, $amount);
        return $paymentId;
    }

    /**
     * Get all payments made against an invoice
     */
    public static function getPaymentsByInvoice(int $invoiceId): array {
        $sql = "SELECT p.*, u.full_name as received_by_name 
                FROM payments p 
                JOIN users u ON p.received_by = u.id 
                WHERE p.invoice_id = ? 
                ORDER BY p.payment_date ASC";
        return Database::fetchAll($sql, [$invoiceId]);
    }

    /**
     * Retrieve complete receipt data for printing
     */
    public static function getReceiptDetails(int $paymentId): ?array {
        $sql = "SELECT p.*, 
                       i.appointment_id, i.invoice_number, i.original_fee_total, i.additional_fee_total,
                       i.subtotal, i.discount_type, i.discount_value, i.discount_amount, i.discount_status,
                       i.total_amount, i.paid_amount as total_invoice_paid, i.balance_amount as remaining_balance,
                       pp.plan_title, pp.total_contract_amount as plan_total_amount, pp.monthly_installment as plan_monthly_amount,
                       pp.months_paid as plan_months_paid, pp.total_months as plan_total_months, pp.remaining_balance as plan_remaining_balance,
                       pt.patient_code, pt.first_name, pt.middle_initial, pt.last_name, pt.phone as patient_phone, pt.occupation,
                       a.guest_name, a.guest_phone,
                       COALESCE(TRIM(CONCAT(pt.first_name, ' ', COALESCE(pt.middle_initial, ''), ' ', pt.last_name)), a.guest_name, 'Guest Patient') as display_patient_name,
                       b.branch_name, b.branch_code, b.address as branch_address, b.contact_number as branch_phone,
                       a.appointment_code, a.appointment_date, a.dental_concern,
                       u_staff.full_name as cashier_name,
                       u_dentist.full_name as attending_dentist_name, d.license_no as dentist_license
                FROM payments p
                LEFT JOIN billing_invoices i ON p.invoice_id = i.id
                LEFT JOIN patient_payment_plans pp ON p.payment_plan_id = pp.id
                LEFT JOIN patients pt ON p.patient_id = pt.id
                JOIN branches b ON p.branch_id = b.id
                LEFT JOIN appointments a ON i.appointment_id = a.id
                JOIN users u_staff ON p.received_by = u_staff.id
                LEFT JOIN dentists d ON a.assigned_dentist_id = d.id
                LEFT JOIN users u_dentist ON d.user_id = u_dentist.id
                WHERE p.id = ?";
        $receipt = Database::fetch($sql, [$paymentId]);
        if ($receipt) {
            $receipt['treatments'] = !empty($receipt['appointment_id'])
                ? Treatment::getByAppointment((int)$receipt['appointment_id'])
                : [];
            $receipt['previous_balance'] = 0.0;
            if (!empty($receipt['patient_id'])) {
                $prev = self::getPatientPreviousBalances((int)$receipt['patient_id'], !empty($receipt['appointment_id']) ? (int)$receipt['appointment_id'] : null);
                $receipt['previous_balance'] = $prev['total_previous_balance'];
            }
        }
        return $receipt;
    }

    /**
     * Get All Invoices with remaining balance tracking
     */
    public static function getAllInvoices(array $filters = []): array {
        $sql = "SELECT i.*, 
                       p.patient_code, p.first_name, p.middle_initial, p.last_name, p.phone as patient_phone,
                       a.guest_name, a.guest_phone,
                       COALESCE(TRIM(CONCAT(p.first_name, ' ', COALESCE(p.middle_initial, ''), ' ', p.last_name)), a.guest_name, 'Guest Patient') as display_patient_name,
                       COALESCE(p.phone, a.guest_phone) as display_patient_phone,
                       b.branch_name,
                       a.appointment_code, a.appointment_date
                FROM billing_invoices i
                LEFT JOIN patients p ON i.patient_id = p.id
                JOIN branches b ON i.branch_id = b.id
                JOIN appointments a ON i.appointment_id = a.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['branch_id'])) {
            $sql .= " AND i.branch_id = ?";
            $params[] = $filters['branch_id'];
        }
        if (!empty($filters['payment_status'])) {
            $sql .= " AND i.payment_status = ?";
            $params[] = $filters['payment_status'];
        }
        if (!empty($filters['patient_id'])) {
            $sql .= " AND i.patient_id = ?";
            $params[] = $filters['patient_id'];
        }

        $sql .= " ORDER BY i.id DESC";
        return Database::fetchAll($sql, $params);
    }
}

