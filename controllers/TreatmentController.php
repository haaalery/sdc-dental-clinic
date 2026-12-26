<?php
/**
 * SDC Dental Care Management System
 * Treatment Catalog & Performed Treatment Recording Controller
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/Treatment.php';
require_once __DIR__ . '/../models/Invoice.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/Supply.php';

class TreatmentController
{
    public function index(): void
    {
        Session::requireLogin();
        $user = Session::user();
        $treatments = Treatment::getApproved();
        $pendingProposals = ($user['role'] === 'admin') ? Treatment::getPendingProposals() : [];
        $myProposals = ($user['role'] === 'dentist') ? Treatment::getProposedByUser((int)$user['id']) : [];
        $allSupplies = ($user['role'] === 'admin') ? Supply::getActive() : [];
        $templatesGrouped = ($user['role'] === 'admin') ? Supply::getAllTemplatesGrouped() : [];
        require_once __DIR__ . '/../views/treatments/index.php';
    }

    /**
     * Admin: Configure Auto-Fill & Procedure Checklist supplies for a Treatment
     */
    public function saveTemplates(): void
    {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=treatments');
            exit;
        }

        $treatmentId = (int)($_POST['treatment_id'] ?? 0);
        $autoSupplyIds = $_POST['auto_supply_ids'] ?? [];
        $checklistSupplyIds = $_POST['checklist_supply_ids'] ?? [];
        $defaultQtys = $_POST['default_qtys'] ?? [];

        try {
            if (!$treatmentId) {
                throw new Exception('Invalid treatment selected.');
            }
            Supply::saveTreatmentTemplates(
                $treatmentId,
                is_array($autoSupplyIds) ? $autoSupplyIds : [],
                is_array($checklistSupplyIds) ? $checklistSupplyIds : [],
                is_array($defaultQtys) ? $defaultQtys : []
            );
            Session::flash('success', 'Auto-fill & procedure checklist supplies updated.');
        } catch (Throwable $e) {
            Session::flash('error', 'Failed to update supply template: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=treatments');
        exit;
    }

    public function store(): void
    {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=treatments');
            exit;
        }

        try {
            $data = [
                'treatment_code' => trim($_POST['treatment_code'] ?? ''),
                'treatment_name' => trim($_POST['treatment_name'] ?? ''),
                'category' => trim($_POST['category'] ?? 'General'),
                'standard_price' => (float) ($_POST['standard_price'] ?? 0),
                'fixed_commission_rate' => (float) ($_POST['fixed_commission_rate'] ?? 30.00),
                'description' => trim($_POST['description'] ?? ''),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'allows_monthly' => isset($_POST['allows_monthly']) ? 1 : 0
            ];

            if (empty($data['treatment_code']) || empty($data['treatment_name']) || $data['standard_price'] <= 0) {
                throw new Exception("Please enter a valid treatment code, name, and standard price.");
            }

            Treatment::create($data);
            Session::flash('success', 'New treatment added with fixed commission rate.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=treatments');
        exit;
    }

    public function update(): void
    {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=treatments');
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        try {
            $data = [
                'treatment_code' => trim($_POST['treatment_code'] ?? ''),
                'treatment_name' => trim($_POST['treatment_name'] ?? ''),
                'category' => trim($_POST['category'] ?? 'General'),
                'standard_price' => (float) ($_POST['standard_price'] ?? 0),
                'fixed_commission_rate' => (float) ($_POST['fixed_commission_rate'] ?? 30.00),
                'description' => trim($_POST['description'] ?? ''),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'allows_monthly' => isset($_POST['allows_monthly']) ? 1 : 0
            ];

            Treatment::update($id, $data);
            Session::flash('success', 'Treatment catalog entry updated.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=treatments');
        exit;
    }

    public function toggleMonthly(): void
    {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=treatments');
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $next = Treatment::toggleMonthly($id);
            Session::flash('success', 'Monthly payment option ' . ($next ? 'enabled' : 'disabled') . ' for treatment.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        header('Location: ' . BASE_URL . '/index.php?page=treatments');
        exit;
    }

    /**
     * Dentist proposes a new treatment for Admin verification & approval
     */
    public function propose(): void
    {
        Session::requireRole(['dentist', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=treatments');
            exit;
        }

        $user = Session::user();
        try {
            $data = [
                'treatment_code' => trim($_POST['treatment_code'] ?? ''),
                'treatment_name' => trim($_POST['treatment_name'] ?? ''),
                'category'       => trim($_POST['category'] ?? 'General'),
                'standard_price' => (float) ($_POST['standard_price'] ?? 0),
                'description'    => trim($_POST['description'] ?? ''),
            ];

            if (empty($data['treatment_name']) || $data['standard_price'] <= 0) {
                throw new Exception("Please enter a valid treatment name and suggested price.");
            }

            $newId = Treatment::propose($data, (int)$user['id']);

            try {
                Notification::sendToRole(
                    'admin',
                    'treatment',
                    'New Treatment Proposal',
                    "{$user['full_name']} proposed \"{$data['treatment_name']}\" (" . APP_CURRENCY . number_format($data['standard_price'], 2) . ") for review.",
                    BASE_URL . '/index.php?page=treatments',
                    !empty($user['branch_id']) ? (int)$user['branch_id'] : null
                );
            } catch (Throwable $notifEx) {}

            Session::flash('success', 'Treatment proposal submitted! It will appear in the catalog once verified and approved by an Admin.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=treatments');
        exit;
    }

    /**
     * Admin verifies, adjusts (price/commission/code), and approves a dentist's treatment proposal
     */
    public function approveProposal(): void
    {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=treatments');
            exit;
        }

        $admin = Session::user();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $existing = Treatment::findById($id);
            if (!$existing) {
                throw new Exception("Proposed treatment not found.");
            }

            $data = [
                'treatment_code'        => trim($_POST['treatment_code'] ?? $existing['treatment_code']),
                'treatment_name'        => trim($_POST['treatment_name'] ?? $existing['treatment_name']),
                'category'              => trim($_POST['category'] ?? $existing['category']),
                'standard_price'        => (float) ($_POST['standard_price'] ?? $existing['standard_price']),
                'fixed_commission_rate' => (float) ($_POST['fixed_commission_rate'] ?? 30.00),
                'description'           => trim($_POST['description'] ?? ''),
                'is_active'             => isset($_POST['is_active']) ? 1 : 0,
            ];

            if (empty($data['treatment_code']) || empty($data['treatment_name']) || $data['standard_price'] <= 0) {
                throw new Exception("Please verify treatment code, name, and standard price before approving.");
            }

            Treatment::approveProposal($id, $data, (int)$admin['id']);

            if (!empty($existing['proposed_by'])) {
                try {
                    Notification::sendToUser(
                        (int)$existing['proposed_by'],
                        'treatment',
                        'Treatment Proposal Approved',
                        "Admin approved \"{$data['treatment_name']}\" ({$data['treatment_code']}) at " . APP_CURRENCY . number_format($data['standard_price'], 2) . ".",
                        BASE_URL . '/index.php?page=treatments'
                    );
                } catch (Throwable $notifEx) {}
            }

            Session::flash('success', "Treatment \"{$data['treatment_name']}\" verified and approved into the catalog.");
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=treatments');
        exit;
    }

    /**
     * Admin declines a dentist's treatment proposal with optional reason
     */
    public function rejectProposal(): void
    {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=treatments');
            exit;
        }

        $admin = Session::user();
        $id = (int) ($_POST['id'] ?? 0);
        $reason = trim($_POST['rejection_reason'] ?? '');
        try {
            $existing = Treatment::findById($id);
            if (!$existing) {
                throw new Exception("Proposed treatment not found.");
            }

            Treatment::rejectProposal($id, $reason, (int)$admin['id']);

            if (!empty($existing['proposed_by'])) {
                try {
                    $msg = "Admin declined your proposal \"{$existing['treatment_name']}\"" . ($reason ? ": {$reason}" : '.');
                    Notification::sendToUser(
                        (int)$existing['proposed_by'],
                        'treatment',
                        'Treatment Proposal Declined',
                        $msg,
                        BASE_URL . '/index.php?page=treatments'
                    );
                } catch (Throwable $notifEx) {}
            }

            Session::flash('success', "Proposal \"{$existing['treatment_name']}\" was declined.");
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=treatments');
        exit;
    }

    /**
     * Dentist / Assistant records treatment performed under an appointment
     * This automatically calculates the dentist commission and clinic share!
     */
    public function recordPerformed(): void
    {
        Session::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
        $treatmentId = (int) ($_POST['treatment_id'] ?? 0);
        $dentistId = (int) ($_POST['dentist_id'] ?? 0);
        $actualPrice = (float) ($_POST['actual_price'] ?? 0);
        $labFee = max(0.0, (float) ($_POST['lab_fee'] ?? 0));
        $userRole = Session::role();
        $currentUser = Session::user();
        $isAdmin = ($userRole === 'admin');

        $aptRecord = $appointmentId ? Appointment::findById($appointmentId) : null;
        if ($aptRecord && ($aptRecord['status'] ?? '') === STATUS_COMPLETED) {
            Session::flash('error', 'This visit is marked Completed. Clinical treatments are locked and uneditable.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }
        if ($aptRecord && empty($aptRecord['patient_id'])) {
            Session::flash('error', 'Register or link this guest as a Permanent Patient first before adding treatments.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }

        // Only Admin can set custom commission split or change attending dentist; splits always wait for full payment & Admin approval
        if (!$isAdmin) {
            $customRate = null;
            if ($userRole === 'dentist' && !empty($currentUser['dentist_id'])) {
                $dentistId = (int) $currentUser['dentist_id'];
            }
        } else {
            $customRate = (isset($_POST['custom_commission_rate']) && $_POST['custom_commission_rate'] !== '') ? (float) $_POST['custom_commission_rate'] : null;
        }
        $commissionStatus = 'awaiting_payment';
        $confirmedBy = null;

        $notes = trim($_POST['notes'] ?? '');
        $feeCategory = (($_POST['fee_category'] ?? 'original') === 'additional') ? 'additional' : 'original';
        $orthoColor = trim($_POST['ortho_color'] ?? '');

        // Parse Auto-Fill / Checklist + Manual supplies requested alongside the treatment (Front Desk, Dentist, Admin)
        $requestedItems = [];
        if (in_array($userRole, ['front_desk', 'dentist', 'admin'], true)) {
            $tplSupplyIds = $_POST['tpl_supply_ids'] ?? [];
            $tplQtys = $_POST['tpl_quantities'] ?? [];
            if (is_array($tplSupplyIds)) {
                foreach ($tplSupplyIds as $sIdRaw) {
                    $sId = (int)$sIdRaw;
                    $qty = (int)($tplQtys[$sId] ?? 1);
                    if ($sId > 0 && $qty > 0) {
                        $requestedItems[] = ['supply_id' => $sId, 'quantity_used' => $qty];
                    }
                }
            }
            $rawSupplyIds = $_POST['supply_ids'] ?? [];
            $rawQuantities = $_POST['quantities'] ?? [];
            if (is_array($rawSupplyIds) && is_array($rawQuantities)) {
                foreach ($rawSupplyIds as $idx => $sIdRaw) {
                    $sId = (int)$sIdRaw;
                    $qty = (int)($rawQuantities[$idx] ?? 0);
                    if ($sId > 0 && $qty > 0) {
                        $requestedItems[] = ['supply_id' => $sId, 'quantity_used' => $qty];
                    }
                }
            }
        }

        if (!$appointmentId || !$treatmentId || !$dentistId || $actualPrice <= 0) {
            Session::flash('error', 'Please fill in all treatment details.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }

        try {
            $aptTreatmentId = Treatment::recordPerformedTreatment($appointmentId, $treatmentId, $dentistId, $actualPrice, $customRate, $notes, $commissionStatus, $confirmedBy, $labFee, $feeCategory);

            // Automatically update or generate invoice draft for this appointment
            Invoice::syncFromAppointment($appointmentId);

            // Fetch appointment once for patient_id, branch_id, and notifications
            $aptRow = Appointment::findById($appointmentId);
            $patientId = !empty($aptRow['patient_id']) ? (int)$aptRow['patient_id'] : null;
            $bId = !empty($aptRow['branch_id']) ? (int)$aptRow['branch_id'] : null;

            // Create Pending Supply Request to Assistant (inventory is only deducted when Assistant issues!)
            $materialsSummary = '';
            if (!empty($requestedItems)) {
                $reqNotes = $notes;
                if ($orthoColor !== '') {
                    $cTag = "Elastic/Ligature Color: {$orthoColor}";
                    $reqNotes = $reqNotes !== '' ? "{$cTag} — {$reqNotes}" : $cTag;
                }
                $reqRes = Supply::createSupplyRequest(
                    $appointmentId,
                    $patientId,
                    $requestedItems,
                    (int)$currentUser['id'],
                    $aptTreatmentId,
                    $reqNotes !== '' ? $reqNotes : null
                );
                $materialsSummary = implode(', ', array_slice($reqRes['labels'], 0, 8)) . (count($reqRes['labels']) > 8 ? ' (+' . (count($reqRes['labels']) - 8) . ' more)' : '');
            }

            // In-App Notification triggers
            try {
                $aptUrl = BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId;
                $trtInfo = Treatment::findById($treatmentId);
                $trtTitle = $trtInfo['treatment_name'] ?? 'Procedure';
                $actorLabel = $currentUser['full_name'] ?? ucfirst(str_replace('_', ' ', $userRole));

                if (!$isAdmin) {
                    Notification::sendToRole('admin', 'commission', 'Procedure Recorded (Awaiting Payment)', "A procedure (₱" . number_format($actualPrice, 2) . ") was recorded. Split will unlock to 'To Release' after full payment.", $aptUrl, $bId);
                }
                Notification::sendToRole('front_desk', 'billing', 'Invoice Updated', "New procedure recorded for appointment. Ready for invoice verification.", $aptUrl, $bId);

                $aptInfo = $apt ?? Appointment::findById($appointmentId);
                $assignedAssistantId = !empty($aptInfo['assigned_assistant_id']) ? (int)$aptInfo['assigned_assistant_id'] : 0;
                if ($materialsSummary !== '') {
                    if ($assignedAssistantId > 0) {
                        Notification::sendToUser($assignedAssistantId, 'inventory', 'New Supply Request for Procedure', "{$actorLabel} requested supplies for \"{$trtTitle}\": {$materialsSummary}. Please prepare and confirm release.", $aptUrl, $bId);
                    } else {
                        Notification::sendToRole('assistant', 'inventory', 'New Supply Request for Procedure', "{$actorLabel} requested supplies for \"{$trtTitle}\": {$materialsSummary}. Please prepare and confirm release.", $aptUrl, $bId);
                    }
                } else {
                    if ($assignedAssistantId > 0) {
                        Notification::sendToUser($assignedAssistantId, 'inventory', 'Prepare Supplies for Procedure', "{$actorLabel} added \"{$trtTitle}\" — please prepare or log materials/equipment used.", $aptUrl, $bId);
                    } else {
                        Notification::sendToRole('assistant', 'inventory', 'Prepare Supplies for Procedure', "{$actorLabel} added \"{$trtTitle}\" — please prepare or log materials/equipment used.", $aptUrl, $bId);
                    }
                }
            } catch (Throwable $notifEx) {}

            $msg = 'Procedure recorded! Commission split will unlock to "To Release" once the invoice is paid in full.';
            if ($materialsSummary !== '') {
                $msg .= ' Supply request sent to Assistant for preparation.';
            }
            Session::flash('success', $msg);
        } catch (Throwable $e) {
            Session::flash('error', 'Error recording treatment: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }

    /**
     * Admin Confirms and Performs the Commission Split
     */
    public function confirmSplit(): void
    {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $appointmentId = (int) ($_POST['appointment_id'] ?? 0);

        if ($appointmentId) {
            $aptRecord = Appointment::findById($appointmentId);
            if ($aptRecord && ($aptRecord['status'] ?? '') === STATUS_COMPLETED) {
                Session::flash('error', 'This visit is marked Completed. Clinical treatments are locked and uneditable.');
                header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
                exit;
            }
        }
        $confirmAll = !empty($_POST['confirm_all']);
        $customRate = !empty($_POST['commission_rate']) ? (float) $_POST['commission_rate'] : null;
        $labFee = (isset($_POST['lab_fee']) && $_POST['lab_fee'] !== '') ? max(0.0, (float) $_POST['lab_fee']) : null;
        $confirmedBy = Session::user()['id'];

        try {
            if ($confirmAll && $appointmentId) {
                Treatment::confirmAllAppointmentSplits($appointmentId, $confirmedBy);
                Session::flash('success', 'All To-Release commission splits approved!');

                // Notify doctor(s)
                try {
                    $dentistRows = Database::fetchAll("SELECT DISTINCT d.user_id FROM appointment_treatments at JOIN dentists d ON at.dentist_id = d.id WHERE at.appointment_id = ?", [$appointmentId]);
                    foreach ($dentistRows as $dRow) {
                        if (!empty($dRow['user_id'])) {
                            Notification::sendToUser((int)$dRow['user_id'], 'commission', 'Commission Splits Approved', "Admin approved your commission splits for appointment procedures.", BASE_URL . '/index.php?page=commissions');
                        }
                    }
                } catch (Throwable $notifEx) {}
            } elseif ($id) {
                Treatment::confirmCommissionSplit($id, $customRate, $confirmedBy, $labFee);
                Session::flash('success', 'Commission split approved!');

                // Notify doctor
                try {
                    $dentistRow = Database::fetchOne("SELECT d.user_id, t.treatment_name FROM appointment_treatments at JOIN dentists d ON at.dentist_id = d.id JOIN treatments t ON at.treatment_id = t.id WHERE at.id = ?", [$id]);
                    if ($dentistRow && !empty($dentistRow['user_id'])) {
                        Notification::sendToUser((int)$dentistRow['user_id'], 'commission', 'Commission Split Confirmed', "Admin confirmed your commission for procedure: " . $dentistRow['treatment_name'], BASE_URL . '/index.php?page=commissions');
                    }
                } catch (Throwable $notifEx) {}
            }
        } catch (Throwable $e) {
            Session::flash('error', 'Error confirming commission split: ' . $e->getMessage());
        }

        $redirect = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        header('Location: ' . $redirect);
        exit;
    }

    public function deletePerformed(): void
    {
        Session::requireLogin();
        $id = (int) ($_POST['id'] ?? 0);
        $appointmentId = (int) ($_POST['appointment_id'] ?? 0);

        if ($appointmentId) {
            $aptRecord = Appointment::findById($appointmentId);
            if ($aptRecord && ($aptRecord['status'] ?? '') === STATUS_COMPLETED) {
                Session::flash('error', 'This visit is marked Completed. Clinical treatments are locked and uneditable.');
                header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
                exit;
            }
        }

        if ($id) {
            Treatment::deletePerformedTreatment($id);
            if ($appointmentId) {
                Invoice::syncFromAppointment($appointmentId);
            }
            Session::flash('success', 'Treatment item removed.');
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }

    /**
     * Admin: Dentists & Per-Treatment Commission Rates Matrix
     */
    public function dentistRates(): void
    {
        Session::requireRole(['admin']);
        $dentists = User::getAllDentists();
        $selectedDentistId = !empty($_GET['dentist_id'])
            ? (int)$_GET['dentist_id']
            : (!empty($dentists[0]['dentist_id']) ? (int)$dentists[0]['dentist_id'] : 0);

        $selectedDentist = $selectedDentistId ? User::getDentistById($selectedDentistId) : null;
        $treatments = Treatment::getApproved();
        $customRates = $selectedDentistId ? Treatment::getDentistTreatmentRates($selectedDentistId) : [];
        $categoryRules = $selectedDentistId ? Treatment::getDentistCategoryRules($selectedDentistId) : [];

        require_once __DIR__ . '/../views/treatments/dentist_rates.php';
    }

    /**
     * Admin: Save Base Rate & Per-Treatment Commission Rates for a Dentist
     */
    public function saveDentistRates(): void
    {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=dentist_rates');
            exit;
        }

        $dentistId = (int)($_POST['dentist_id'] ?? 0);
        $baseRate = (float)($_POST['default_commission_rate'] ?? 30.00);
        $treatmentRates = $_POST['treatment_rates'] ?? [];

        try {
            if (!$dentistId) {
                throw new Exception("Please select a dentist.");
            }
            Treatment::saveDentistRates($dentistId, $baseRate, is_array($treatmentRates) ? $treatmentRates : []);
            Session::flash('success', 'Dentist commission rates updated successfully!');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=dentist_rates&dentist_id=' . $dentistId);
        exit;
    }
}

