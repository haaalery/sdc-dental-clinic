<?php
/**
 * SDC Dental Care Management System
 * Billing, Payments, Balances & Receipts Controller
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/Invoice.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Treatment.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/Mailer.php';

class BillingController {
    public function index(): void {
        Session::requireLogin();
        $filters = [];
        if (!empty($_GET['status'])) {
            $filters['payment_status'] = $_GET['status'];
        }
        if (!empty($_GET['branch_id'])) {
            $filters['branch_id'] = (int)$_GET['branch_id'];
        }

        $invoices = Invoice::getAllInvoices($filters);
        $branches = User::getAllBranches();

        require_once __DIR__ . '/../views/billing/index.php';
    }

    public function viewInvoice(): void {
        Session::requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        $invoice = Invoice::findById($id);

        if (!$invoice) {
            Session::flash('error', 'Invoice record not found.');
            header('Location: ' . BASE_URL . '/index.php?page=billing');
            exit;
        }

        $treatments = Treatment::getByAppointment($invoice['appointment_id']);
        $payments = Invoice::getPaymentsByInvoice($id);
        $feeBreakdown = Invoice::getFeeBreakdown($id);
        $prevBalances = !empty($invoice['patient_id'])
            ? Invoice::getPatientPreviousBalances((int)$invoice['patient_id'], (int)$invoice['appointment_id'])
            : ['invoices' => [], 'total_previous_balance' => 0.0];
        $runningBalance = !empty($invoice['patient_id'])
            ? Invoice::getPatientRunningBalance((int)$invoice['patient_id'], (int)$invoice['appointment_id'])
            : ['prior_invoices' => [], 'total_previous_balance' => 0.0, 'active_plans' => [], 'total_plan_balance' => 0.0, 'total_running_balance' => 0.0];
        $paymentPlans = !empty($invoice['patient_id'])
            ? Invoice::getPatientPaymentPlans((int)$invoice['patient_id'])
            : [];
        $linkedPlan = !empty($invoice['payment_plan_id']) ? Invoice::findPaymentPlanById((int)$invoice['payment_plan_id']) : null;
        $linkedPlanSchedule = $linkedPlan ? Invoice::getPlanScheduleSummary($linkedPlan) : null;

        require_once __DIR__ . '/../views/billing/view.php';
    }

    public function recordPayment(): void {
        Session::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=billing');
            exit;
        }

        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $amount = max(0.0, (float)($_POST['amount_paid'] ?? 0));
        $additionalPaid = max(0.0, (float)($_POST['additional_fee_paid'] ?? 0));
        $method = $_POST['payment_method'] ?? 'Cash';
        $paymentCategory = $_POST['payment_category'] ?? 'original';
        $refNumber = trim($_POST['reference_number'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $receivedBy = Session::user()['id'];

        $totalCollected = round($amount + $additionalPaid, 2);
        if (!$invoiceId || $totalCollected <= 0) {
            Session::flash('error', 'Please enter a valid Amount to Pay or Additional Fees amount.');
            header('Location: ' . BASE_URL . '/index.php?page=invoice_view&id=' . $invoiceId);
            exit;
        }

        try {
            $paymentId = 0;
            if ($amount > 0 && $additionalPaid > 0) {
                Invoice::recordPayment($invoiceId, $amount, $method, $refNumber, $receivedBy, $notes, 'original');
                $paymentId = Invoice::recordPayment($invoiceId, $additionalPaid, $method, $refNumber, $receivedBy, $notes, 'additional');
            } elseif ($additionalPaid > 0) {
                $paymentId = Invoice::recordPayment($invoiceId, $additionalPaid, $method, $refNumber, $receivedBy, $notes, 'additional');
            } else {
                $cat = in_array($paymentCategory, ['original', 'additional', 'combined'], true) ? $paymentCategory : 'original';
                $paymentId = Invoice::recordPayment($invoiceId, $amount, $method, $refNumber, $receivedBy, $notes, $cat);
            }

            // In-App Notification triggers
            try {
                $inv = Invoice::findById($invoiceId);
                $invNum = $inv ? $inv['invoice_number'] : 'Invoice';
                $bId = $inv && !empty($inv['branch_id']) ? (int)$inv['branch_id'] : null;
                $notifUrl = BASE_URL . '/index.php?page=invoice_view&id=' . $invoiceId;

                Notification::sendToRole('admin', 'billing', 'Payment Received', "Payment of " . APP_CURRENCY . number_format($totalCollected, 2) . " ($method) received for {$invNum}.", $notifUrl, $bId);
                Notification::sendToRole('front_desk', 'billing', 'Payment Recorded', "Payment of " . APP_CURRENCY . number_format($totalCollected, 2) . " recorded for {$invNum}.", $notifUrl, $bId);
                if ($inv && ($inv['payment_status'] ?? '') === 'paid' && !empty($inv['appointment_id'])) {
                    Notification::sendToRole('admin', 'commission', 'Commission Splits To Release', "{$invNum} is now paid in full. Procedure commission splits are 'To Release' and awaiting your approval.", BASE_URL . '/index.php?page=appointment_view&id=' . (int)$inv['appointment_id'], $bId);
                }
                if ($rct = Invoice::getReceiptDetails($paymentId)) {
                    Mailer::sendPaymentReceipt($rct);
                }
            } catch (Throwable $notifEx) {}

            Session::flash('success', "Payment of " . APP_CURRENCY . number_format($totalCollected, 2) . " ($method) recorded successfully! Receipt generated.");
            
            // Redirect directly to the printable receipt
            header('Location: ' . BASE_URL . '/index.php?page=receipt&id=' . $paymentId);
            exit;
        } catch (Throwable $e) {
            Session::flash('error', 'Payment recording error: ' . $e->getMessage());
            header('Location: ' . BASE_URL . '/index.php?page=invoice_view&id=' . $invoiceId);
            exit;
        }
    }

    /**
     * Printable Receipt View (Clean layout optimized for 80mm POS Thermal and Standard A4/A5)
     */
    public function receipt(): void {
        Session::requireLogin();
        $paymentId = (int)($_GET['id'] ?? 0);
        $receipt = Invoice::getReceiptDetails($paymentId);

        if (!$receipt) {
            Session::flash('error', 'Payment receipt not found.');
            header('Location: ' . BASE_URL . '/index.php?page=billing');
            exit;
        }

        require_once __DIR__ . '/../views/billing/receipt.php';
    }

    /**
     * Request (or auto-apply if Admin) an optional invoice discount
     */
    public function requestDiscount(): void {
        Session::requireRole(['admin', 'front_desk']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=billing');
            exit;
        }

        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $type      = ($_POST['discount_type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed';
        $value     = (float)($_POST['discount_value'] ?? 0);
        $reason    = trim($_POST['discount_reason'] ?? '');
        $user      = Session::user();
        $isAdmin   = ($user['role'] === 'admin');

        if (!$invoiceId || $value <= 0) {
            Session::flash('error', 'Please enter a valid discount amount or percentage.');
            header('Location: ' . BASE_URL . '/index.php?page=invoice_view&id=' . $invoiceId);
            exit;
        }

        try {
            Invoice::requestDiscount($invoiceId, $type, $value, $reason, (int)$user['id'], $isAdmin);
            $inv = Invoice::findById($invoiceId);
            $invNum = $inv['invoice_number'] ?? 'Invoice';
            $bId = !empty($inv['branch_id']) ? (int)$inv['branch_id'] : null;
            $notifUrl = BASE_URL . '/index.php?page=invoice_view&id=' . $invoiceId;

            if ($isAdmin) {
                Session::flash('success', 'Discount approved and applied to invoice.');
            } else {
                try {
                    $label = $type === 'percent' ? "{$value}%" : (APP_CURRENCY . number_format($value, 2));
                    Notification::sendToRole('admin', 'billing', 'Discount Approval Needed', "Front Desk requested a {$label} discount on {$invNum}." . ($reason !== '' ? " Reason: {$reason}" : ''), $notifUrl, $bId);
                } catch (Throwable $notifEx) {}
                Session::flash('success', 'Discount request submitted and awaiting Admin approval.');
            }
        } catch (Throwable $e) {
            Session::flash('error', 'Unable to process discount: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=invoice_view&id=' . $invoiceId);
        exit;
    }

    /**
     * Admin Approves or Rejects a Pending Discount
     */
    public function decideDiscount(): void {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=billing');
            exit;
        }

        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $decision  = ($_POST['decision'] ?? '') === 'approved' ? 'approved' : 'rejected';
        $adminId   = (int)Session::user()['id'];

        try {
            Invoice::decideDiscount($invoiceId, $decision, $adminId);
            $inv = Invoice::findById($invoiceId);
            $invNum = $inv['invoice_number'] ?? 'Invoice';
            $bId = !empty($inv['branch_id']) ? (int)$inv['branch_id'] : null;
            $notifUrl = BASE_URL . '/index.php?page=invoice_view&id=' . $invoiceId;

            try {
                Notification::sendToRole('front_desk', 'billing', 'Discount ' . ucfirst($decision), "Admin {$decision} the discount request for {$invNum}.", $notifUrl, $bId);
            } catch (Throwable $notifEx) {}

            Session::flash('success', 'Invoice discount ' . $decision . '.');
        } catch (Throwable $e) {
            Session::flash('error', 'Error updating discount: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=invoice_view&id=' . $invoiceId);
        exit;
    }

    /**
     * Create a Monthly Installment / Braces Payment Plan for a Patient
     */
    public function createPaymentPlan(): void {
        Session::requireRole(['admin', 'front_desk']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=patients');
            exit;
        }

        $patientId = (int)($_POST['patient_id'] ?? 0);
        $user = Session::user();
        $branchId = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : (!empty($user['branch_id']) ? (int)$user['branch_id'] : 1);

        try {
            if (!$patientId || (float)($_POST['total_contract_amount'] ?? 0) <= 0) {
                throw new Exception('Patient and total contract amount are required.');
            }
            Invoice::createPaymentPlan([
                'patient_id'            => $patientId,
                'branch_id'             => $branchId,
                'plan_title'            => trim($_POST['plan_title'] ?? 'Orthodontic Braces Installment Plan'),
                'total_contract_amount' => (float)$_POST['total_contract_amount'],
                'down_payment'          => (float)($_POST['down_payment'] ?? 0),
                'monthly_installment'   => (float)($_POST['monthly_installment'] ?? 0),
                'total_months'          => (int)($_POST['total_months'] ?? 12),
                'start_date'            => $_POST['start_date'] ?? date('Y-m-d'),
                'notes'                 => $_POST['notes'] ?? '',
                'created_by'            => (int)$user['id'],
            ]);
            Session::flash('success', 'Monthly payment plan created successfully.');
        } catch (Throwable $e) {
            Session::flash('error', 'Unable to create payment plan: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=patient_view&id=' . $patientId . '&tab=invoices');
        exit;
    }

    /**
     * Record a Monthly Installment Payment on a Patient Payment Plan
     */
    public function recordPlanInstallment(): void {
        Session::requireRole(['admin', 'front_desk']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=patients');
            exit;
        }

        $planId    = (int)($_POST['plan_id'] ?? 0);
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $amount    = (float)($_POST['amount_paid'] ?? 0);
        $method    = $_POST['payment_method'] ?? 'Cash';
        $ref       = trim($_POST['reference_number'] ?? '');
        $notes     = trim($_POST['notes'] ?? '');
        $userId    = (int)Session::user()['id'];

        try {
            $paymentId = Invoice::recordPlanInstallment($planId, $amount, $method, $ref, $userId, $notes);
            try {
                if ($rct = Invoice::getReceiptDetails($paymentId)) {
                    Mailer::sendPaymentReceipt($rct);
                }
            } catch (Throwable $mailEx) {}
            Session::flash('success', 'Monthly installment of ' . APP_CURRENCY . number_format($amount, 2) . ' recorded! Receipt generated.');
            header('Location: ' . BASE_URL . '/index.php?page=receipt&id=' . $paymentId);
            exit;
        } catch (Throwable $e) {
            Session::flash('error', 'Unable to record installment: ' . $e->getMessage());
            header('Location: ' . BASE_URL . '/index.php?page=patient_view&id=' . $patientId . '&tab=invoices');
            exit;
        }
    }
}

