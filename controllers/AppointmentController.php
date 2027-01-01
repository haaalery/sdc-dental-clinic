<?php
/**
 * SDC Dental Care Management System
 * Appointment Controller
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Treatment.php';
require_once __DIR__ . '/../models/Invoice.php';
require_once __DIR__ . '/../models/Supply.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/Mailer.php';

class AppointmentController {
    public function index(): void {
        Session::requireLogin();
        $user = Session::user();

        $filters = [];
        if (!empty($_GET['search'])) {
            $filters['search'] = trim($_GET['search']);
        }
        if (!empty($_GET['date'])) {
            $filters['date'] = $_GET['date'];
        }
        if (!empty($_GET['status'])) {
            $filters['status'] = $_GET['status'];
        }
        if (!empty($_GET['branch_id'])) {
            $filters['branch_id'] = (int)$_GET['branch_id'];
        } elseif ($user['role'] !== 'admin' && !empty($user['branch_id'])) {
            $filters['branch_id'] = (int)$user['branch_id'];
        }

        // If logged in as dentist, filter by assigned dentist by default unless specified
        if ($user['role'] === 'dentist' && !empty($user['dentist_id'])) {
            $filters['dentist_id'] = (int)$user['dentist_id'];
        } elseif (!empty($_GET['dentist_id'])) {
            $filters['dentist_id'] = (int)$_GET['dentist_id'];
        }

        $appointments = Appointment::getAll($filters);
        foreach ($appointments as &$aptRow) {
            if (($aptRow['status'] ?? '') === 'pending_confirmation') {
                $prevNotes = Appointment::getPreviousDoctorNotes(
                    !empty($aptRow['patient_id']) ? (int)$aptRow['patient_id'] : null,
                    (int)$aptRow['id'],
                    $aptRow['patient_phone'] ?? $aptRow['guest_phone'] ?? null,
                    $aptRow['display_patient_name'] ?? $aptRow['guest_name'] ?? null,
                    1
                );
                $aptRow['previous_doctor_note'] = $prevNotes[0] ?? null;
            }
        }
        unset($aptRow);
        $dentists = User::getAllDentists();
        $branches = User::getAllBranches();
        $patientStats = null;
        if (in_array($user['role'], ['admin', 'front_desk'], true)) {
            require_once __DIR__ . '/../models/Report.php';
            $statBranchId = !empty($filters['branch_id']) ? (int)$filters['branch_id'] : null;
            $patientStats = Report::getSuccessfulPatientsSummary($statBranchId);
        }

        require_once __DIR__ . '/../views/appointments/index.php';
    }

    public function create(): void {
        Session::requireLogin();
        $dentists = User::getAllDentists();
        $branches = User::getAllBranches();
        $patients = Patient::getAll();
        $selectedPatientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : null;

        require_once __DIR__ . '/../views/appointments/create.php';
    }

    public function store(): void {
        Session::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        try {
            $patientId = !empty($_POST['patient_id']) ? (int)$_POST['patient_id'] : null;
            $preferredDentistId = !empty($_POST['preferred_dentist_id']) ? (int)$_POST['preferred_dentist_id'] : null;
            $assignedDentistId = !empty($_POST['assigned_dentist_id']) ? (int)$_POST['assigned_dentist_id'] : $preferredDentistId;

            $data = [
                'branch_id'            => (int)($_POST['branch_id'] ?? 1),
                'patient_id'           => $patientId,
                'guest_name'           => $_POST['guest_name'] ?? null,
                'guest_phone'          => $_POST['guest_phone'] ?? null,
                'preferred_dentist_id' => $preferredDentistId,
                'assigned_dentist_id'  => $assignedDentistId,
                'appointment_date'     => $_POST['appointment_date'],
                'appointment_time'     => $_POST['appointment_time'],
                'dental_concern'       => trim($_POST['dental_concern'] ?? ''),
                'source'               => $_POST['source'] ?? 'walk_in',
                'status'               => $_POST['status'] ?? 'confirmed',
                'notes'                => $_POST['notes'] ?? null
            ];

            $appointmentId = Appointment::create($data);

            // Send notification to assigned dentist if set
            try {
                if (!empty($assignedDentistId)) {
                    $dentistUser = Database::fetchOne("SELECT user_id FROM dentists WHERE id = ?", [$assignedDentistId]);
                    if ($dentistUser && !empty($dentistUser['user_id'])) {
                        $pDate = date('M d, Y', strtotime($data['appointment_date']));
                        Notification::sendToUser(
                            (int)$dentistUser['user_id'],
                            'appointment',
                            'New Appointment Scheduled',
                            "You have a new scheduled appointment on {$pDate} at {$data['appointment_time']}.",
                            BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId,
                            $data['branch_id']
                        );
                    }
                }
            } catch (Throwable $notifEx) {}

            Session::flash('success', 'Appointment scheduled successfully!');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        } catch (Throwable $e) {
            Session::flash('error', 'Error scheduling appointment: ' . $e->getMessage());
            header('Location: ' . BASE_URL . '/index.php?page=appointment_create');
            exit;
        }
    }

    public function view(): void {
        Session::requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        $appointment = Appointment::findById($id);

        if (!$appointment) {
            Session::flash('error', 'Appointment not found.');
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $performedTreatments = Treatment::getByAppointment($id);
        $activeTreatments = Treatment::getActive();
        $dentists = User::getAllDentists();
        $invoice = Invoice::findByAppointment($id);
        $payments = $invoice ? Invoice::getPaymentsByInvoice($invoice['id']) : [];
        $feeBreakdown = $invoice ? Invoice::getFeeBreakdown((int)$invoice['id']) : null;
        $prevBalances = !empty($appointment['patient_id'])
            ? Invoice::getPatientPreviousBalances((int)$appointment['patient_id'], $id)
            : ['invoices' => [], 'total_previous_balance' => 0.0];
        $runningBalance = !empty($appointment['patient_id'])
            ? Invoice::getPatientRunningBalance((int)$appointment['patient_id'], $id)
            : ['prior_invoices' => [], 'total_previous_balance' => 0.0, 'active_plans' => [], 'total_plan_balance' => 0.0, 'total_running_balance' => 0.0];
        $possibleMatches = [];
        $allPatientsForLink = [];
        if (empty($appointment['patient_id'])) {
            $codeHint = null;
            if (!empty($appointment['notes']) && preg_match('/PAT-\d{4}-\d+/i', $appointment['notes'], $m)) {
                $codeHint = $m[0];
            }
            $possibleMatches = Patient::findPossibleMatches(
                (string)($appointment['guest_name'] ?? ''),
                (string)($appointment['guest_phone'] ?? ''),
                $codeHint
            );
            $allPatientsForLink = Patient::getAll();
        }
        $lookupPatientId = !empty($appointment['patient_id'])
            ? (int)$appointment['patient_id']
            : (!empty($possibleMatches[0]['id']) ? (int)$possibleMatches[0]['id'] : null);
        $previousDoctorNotes = Appointment::getPreviousDoctorNotes(
            $lookupPatientId,
            $id,
            $appointment['patient_phone'] ?? $appointment['guest_phone'] ?? null,
            $appointment['guest_name'] ?? null,
            3
        );
        $suppliesUsed = Supply::getUsageByAppointment($id);
        $availableSupplies = Supply::getActive();
        $assistants = User::getAllAssistants();
        $procedureTemplates = Supply::getAllTemplatesSummary();
        $templatesMap = Supply::getAllTemplatesGrouped();
        $orthoColors = ORTHO_ELASTIC_COLORS;

        require_once __DIR__ . '/../views/appointments/view.php';
    }

    public function reassign(): void {
        Session::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $newDentistId = (int)($_POST['new_dentist_id'] ?? 0);
        $reason = trim($_POST['reassignment_reason'] ?? '');

        $existingAppt = $appointmentId ? Appointment::findById($appointmentId) : null;
        if ($existingAppt && ($existingAppt['status'] ?? '') === STATUS_COMPLETED) {
            Session::flash('error', 'This visit is already marked Completed. Dentist assignment is locked.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }
        if ($existingAppt && empty($existingAppt['patient_id'])) {
            Session::flash('error', 'Register or link this guest as a Permanent Patient first before assigning a dentist.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }
        $isFirstAssignment = empty($existingAppt['assigned_dentist_id']);

        if (!$appointmentId || !$newDentistId || (!$isFirstAssignment && empty($reason))) {
            Session::flash('error', $isFirstAssignment
                ? 'Please select an attending dentist to assign.'
                : 'Please provide the new dentist and reason for reassignment.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }

        Appointment::reassignDentist($appointmentId, $newDentistId, $reason);

        try {
            $dentistUser = Database::fetchOne("SELECT user_id FROM dentists WHERE id = ?", [$newDentistId]);
            if ($dentistUser && !empty($dentistUser['user_id'])) {
                $notifTitle = $isFirstAssignment ? 'New Patient Assigned to You' : 'Patient Reassigned to You';
                $notifBody  = $isFirstAssignment
                    ? 'A patient appointment has been assigned to you.' . ($reason !== '' ? " Note: {$reason}" : '')
                    : "A patient appointment has been reassigned to you. Reason: {$reason}";

                Notification::sendToUser(
                    (int)$dentistUser['user_id'],
                    'appointment',
                    $notifTitle,
                    $notifBody,
                    BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId
                );
            }
        } catch (Throwable $notifEx) {}

        Session::flash('success', $isFirstAssignment
            ? 'Dentist assigned successfully.'
            : 'Dentist reassigned successfully. Reason logged for clinic audit.');
        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }

    public function updateStatus(): void {
        Session::requireLogin();
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $status = $_GET['status'] ?? $_POST['status'] ?? '';
        $role = Session::role();

        if ($id && in_array($status, [STATUS_CONFIRMED, STATUS_IN_PROGRESS, STATUS_COMPLETED, STATUS_CANCELLED, STATUS_NO_SHOW])) {
            if (in_array($status, [STATUS_IN_PROGRESS, STATUS_COMPLETED]) && !in_array($role, ['dentist', 'admin'])) {
                Session::flash('error', 'Only the attending Dentist or Admin can mark an appointment In-Progress or Completed.');
                header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $id);
                exit;
            }
            if (in_array($status, [STATUS_CONFIRMED, STATUS_CANCELLED, STATUS_NO_SHOW]) && !in_array($role, ['admin', 'front_desk'])) {
                Session::flash('error', 'Only Reception (Front Desk) or Admin can update booking confirmation status.');
                header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $id);
                exit;
            }

            $currentApt = Appointment::findById($id);
            if ($currentApt && ($currentApt['status'] ?? '') === STATUS_COMPLETED && in_array($status, [STATUS_CANCELLED, STATUS_NO_SHOW], true)) {
                Session::flash('error', 'Completed appointments cannot be cancelled.');
                header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $id);
                exit;
            }

            if ($status === STATUS_IN_PROGRESS) {
                $readiness = Supply::checkDeliveryReadiness($id);
                if (!$readiness['ready']) {
                    $errMsg = $readiness['pending_count'] > 0
                        ? "Cannot mark In-Progress yet: {$readiness['pending_count']} supply/tool request(s) are still pending delivery by the Assistant."
                        : "Cannot mark In-Progress yet: needed materials/tools must be delivered to the dentist's table by the Assistant first.";
                    Session::flash('error', $errMsg);
                    header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $id);
                    exit;
                }
            }

            Appointment::updateStatus($id, $status);

            // Auto-cancel pending supply requests if appointment is cancelled
            if ($status === STATUS_CANCELLED) {
                try {
                    Database::query(
                        "UPDATE patient_supply_usage SET status = 'cancelled' WHERE appointment_id = ? AND status = 'pending'",
                        [$id]
                    );
                } catch (Throwable $e) {}
            }

            // Automatically generate or sync invoice if session is completed or in progress
            if (in_array($status, [STATUS_COMPLETED, STATUS_IN_PROGRESS])) {
                try {
                    Invoice::syncFromAppointment($id);
                } catch (Throwable $e) {
                    // Gracefully continue if no procedures are logged yet
                }
            }

            // Notification Triggers based on status change
            try {
                $apt = Appointment::findById($id);
                $pName = !empty($apt['first_name']) ? ($apt['first_name'] . ' ' . $apt['last_name']) : ($apt['guest_name'] ?? 'Patient');
                $bId = (int)($apt['branch_id'] ?? 1);
                $aptUrl = BASE_URL . '/index.php?page=appointment_view&id=' . $id;

                if ($status === STATUS_IN_PROGRESS) {
                    if (!empty($apt['assigned_assistant_id'])) {
                        Notification::sendToUser((int)$apt['assigned_assistant_id'], 'appointment', 'Patient in Operatory', "{$pName} is now in chair / procedure started.", $aptUrl, $bId);
                    } else {
                        Notification::sendToRole('assistant', 'appointment', 'Patient in Operatory', "{$pName} is now in chair / procedure started.", $aptUrl, $bId);
                    }
                    if (!empty($apt['assigned_dentist_id'])) {
                        $dentistUser = Database::fetchOne("SELECT user_id FROM dentists WHERE id = ?", [$apt['assigned_dentist_id']]);
                        if ($dentistUser && !empty($dentistUser['user_id'])) {
                            Notification::sendToUser((int)$dentistUser['user_id'], 'appointment', 'Patient in Operatory', "{$pName} is ready in the dental operatory.", $aptUrl, $bId);
                        }
                    }
                } elseif ($status === STATUS_COMPLETED) {
                    Notification::sendToRole('front_desk', 'billing', 'Procedure Completed', "{$pName}'s appointment is complete. Ready for invoice collection.", $aptUrl, $bId);
                } elseif ($status === STATUS_CANCELLED) {
                    if (!empty($apt['assigned_dentist_id'])) {
                        $dentistUser = Database::fetchOne("SELECT user_id FROM dentists WHERE id = ?", [$apt['assigned_dentist_id']]);
                        if ($dentistUser && !empty($dentistUser['user_id'])) {
                            Notification::sendToUser((int)$dentistUser['user_id'], 'appointment', 'Appointment Cancelled', "{$pName} ({$apt['appointment_code']}) cancelled their appointment.", $aptUrl, $bId);
                        }
                    }
                    if (!empty($apt['assigned_assistant_id'])) {
                        Notification::sendToUser((int)$apt['assigned_assistant_id'], 'appointment', 'Appointment Cancelled', "{$pName} ({$apt['appointment_code']}) cancelled their appointment — no tool prep needed.", $aptUrl, $bId);
                    }
                } elseif ($status === STATUS_CONFIRMED && $apt) {
                    Mailer::sendAppointmentConfirmed($apt);
                }
            } catch (Throwable $notifEx) {}

            Session::flash('success', "Appointment status updated to " . ucfirst(str_replace('_', ' ', $status)));
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $id);
        exit;
    }

    /**
     * Front Desk, Dentist, or Admin submits a Supply / Equipment Request to the Assistant.
     * Supports both auto-filled checklist checkboxes (tpl_supply_ids[] + tpl_quantities[id]) and manual rows (supply_ids[] + quantities[]).
     * Does NOT deduct Mother Inventory until the Assistant confirms & issues the request.
     */
    public function requestSupplies(): void {
        Session::requireRole(['front_desk', 'dentist', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $appointmentTreatmentId = !empty($_POST['appointment_treatment_id']) ? (int)$_POST['appointment_treatment_id'] : null;
        $orthoColor = trim($_POST['ortho_color'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        $items = [];
        // 1. Checked items from Auto-Fill / Procedure Checklist
        $tplSupplyIds = $_POST['tpl_supply_ids'] ?? [];
        $tplQtys = $_POST['tpl_quantities'] ?? [];
        if (is_array($tplSupplyIds)) {
            foreach ($tplSupplyIds as $sIdRaw) {
                $sId = (int)$sIdRaw;
                $qty = (int)($tplQtys[$sId] ?? 1);
                if ($sId > 0 && $qty > 0) {
                    $items[] = ['supply_id' => $sId, 'quantity_used' => $qty];
                }
            }
        }

        // 2. Manual extra rows
        $rawSupplyIds = $_POST['supply_ids'] ?? [];
        $rawQuantities = $_POST['quantities'] ?? [];
        if (is_array($rawSupplyIds) && is_array($rawQuantities)) {
            foreach ($rawSupplyIds as $idx => $sIdRaw) {
                $sId = (int)$sIdRaw;
                $qty = (int)($rawQuantities[$idx] ?? 0);
                if ($sId > 0 && $qty > 0) {
                    $items[] = ['supply_id' => $sId, 'quantity_used' => $qty];
                }
            }
        }

        if (!$appointmentId || empty($items)) {
            Session::flash('error', 'Please select or check at least one supply, instrument, or equipment item to request.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }

        try {
            $apt = Appointment::findById($appointmentId);
            if (!$apt) {
                throw new Exception('Appointment not found.');
            }

            $fullNotes = $notes;
            if ($orthoColor !== '') {
                $colorTag = "Elastic/Ligature Color: {$orthoColor}";
                $fullNotes = $fullNotes !== '' ? "{$colorTag} — {$fullNotes}" : $colorTag;
            }

            $patientId = !empty($apt['patient_id']) ? (int)$apt['patient_id'] : null;
            $bId = !empty($apt['branch_id']) ? (int)$apt['branch_id'] : 1;
            $currentUser = Session::user();

            $res = Supply::createSupplyRequest(
                $appointmentId,
                $patientId,
                $items,
                (int)$currentUser['id'],
                $appointmentTreatmentId,
                $fullNotes !== '' ? $fullNotes : null
            );

            $aptUrl = BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId;
            $pName = !empty($apt['first_name']) ? ($apt['first_name'] . ' ' . $apt['last_name']) : ($apt['guest_name'] ?? 'Patient');
            $requesterName = $currentUser['full_name'] ?? ucfirst(str_replace('_', ' ', $currentUser['role'] ?? 'Staff'));
            $summary = implode(', ', array_slice($res['labels'], 0, 8)) . (count($res['labels']) > 8 ? ' (+' . (count($res['labels']) - 8) . ' more)' : '');

            try {
                if (!empty($apt['assigned_assistant_id'])) {
                    Notification::sendToUser(
                        (int)$apt['assigned_assistant_id'],
                        'inventory',
                        'New Supply Request',
                        "{$requesterName} requested supplies for {$pName} ({$apt['appointment_code']}): {$summary}.",
                        $aptUrl,
                        $bId
                    );
                } else {
                    Notification::sendToRole(
                        'assistant',
                        'inventory',
                        'New Supply Request',
                        "{$requesterName} requested supplies for {$pName} ({$apt['appointment_code']}): {$summary}.",
                        $aptUrl,
                        $bId
                    );
                }
            } catch (Throwable $notifEx) {}

            Session::flash('success', 'Supply request sent to the Assistant for preparation & inventory release.');
        } catch (Throwable $e) {
            Session::flash('error', 'Unable to submit supply request: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }

    /**
     * Legacy route alias: redirects Dentist/Admin material submission through the Assistant request queue
     */
    public function logDentistMaterials(): void {
        $this->requestSupplies();
    }

    /**
     * Patient Online Landing Page & Booking Portal
     */
    public function showPortal(): void {
        $dentists = User::getAllDentists();
        $branches = User::getAllBranches();
        $treatments = Treatment::getActive();
        require_once __DIR__ . '/../views/portal/landing.php';
    }

    public function submitPortalBooking(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php#booking-form');
            exit;
        }

        $firstName = trim($_POST['first_name'] ?? '');
        $firstName = trim($_POST['first_name'] ?? '');
        $middleInitial = trim($_POST['middle_initial'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        if ($firstName !== '') $firstName = mb_convert_case($firstName, MB_CASE_TITLE, 'UTF-8');
        if ($middleInitial !== '') $middleInitial = mb_strtoupper($middleInitial, 'UTF-8');
        if ($lastName !== '') $lastName = mb_convert_case($lastName, MB_CASE_TITLE, 'UTF-8');
        $phone = trim($_POST['phone'] ?? '');
        $date = $_POST['preferred_date'] ?? '';
        $time = $_POST['preferred_time'] ?? '';
        $concern = trim($_POST['dental_concern'] ?? '');

        // Support both separated name fields and legacy single name field
        if (empty($firstName) && empty($lastName) && !empty($_POST['name'])) {
            $fullName = mb_convert_case(trim($_POST['name']), MB_CASE_TITLE, 'UTF-8');
        } else {
            $nameParts = array_filter([$firstName, $middleInitial, $lastName], fn($part) => $part !== '');
            $fullName = implode(' ', $nameParts);
        }

        if (empty($fullName) || empty($phone) || empty($date) || empty($time)) {
            Session::flash('portal_error', 'Please fill in all required fields (First Name, Last Name, Contact Phone, Preferred Date, and Time).');
            header('Location: ' . BASE_URL . '/index.php#booking-form');
            exit;
        }

        // If dental concern was omitted or removed from the form, provide a professional default
        if (empty($concern)) {
            $concern = 'General Dental Consultation / Checkup';
        }

        $patientType = ($_POST['patient_type'] ?? 'new') === 'returning' ? 'returning' : 'new';
        $returningCode = strtoupper(trim($_POST['returning_patient_code'] ?? ''));
        $bookingNote = $patientType === 'returning'
            ? ('Returning Patient Online Booking.' . ($returningCode !== '' ? " [Patient Ref: {$returningCode}]" : ''))
            : 'New Patient Online Booking.';

        $bookingEmail = trim($_POST['email'] ?? '');
        $data = [
            'name'                 => $fullName,
            'first_name'           => $firstName,
            'middle_initial'       => $middleInitial,
            'last_name'            => $lastName,
            'phone'                => $phone,
            'email'                => $bookingEmail,
            'preferred_date'       => $date,
            'preferred_time'       => $time,
            'dental_concern'       => $concern,
            'branch_id'            => !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : 1,
            'preferred_dentist_id' => !empty($_POST['preferred_dentist_id']) ? (int)$_POST['preferred_dentist_id'] : null,
            'notes'                => $bookingNote
        ];

        $appointmentId = Appointment::createOnlineBooking($data);
        $appointment = Appointment::findById($appointmentId);
        if ($appointment && filter_var($bookingEmail, FILTER_VALIDATE_EMAIL)) {
            try {
                Mailer::sendBookingReceived($appointment, $bookingEmail);
            } catch (Throwable $mailEx) {}
        }

        // Notification triggers for new online booking
        try {
            $branchId = (int)$data['branch_id'];
            $formattedDate = date('M d, Y', strtotime($date));
            $notifMsg = "New online booking by {$fullName} for {$formattedDate} at {$time}.";
            $notifUrl = BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId;

            // Notify Front Desk & Admin
            Notification::sendToRole('front_desk', 'appointment', 'New Online Booking', $notifMsg, $notifUrl, $branchId);
            Notification::sendToRole('admin', 'appointment', 'New Online Booking', $notifMsg, $notifUrl, $branchId);

            // Notify dentist if a specific doctor was preferred
            if (!empty($data['preferred_dentist_id'])) {
                $dentistUser = Database::fetchOne("SELECT user_id FROM dentists WHERE id = ?", [$data['preferred_dentist_id']]);
                if ($dentistUser && !empty($dentistUser['user_id'])) {
                    Notification::sendToUser((int)$dentistUser['user_id'], 'appointment', 'New Patient Assigned', $notifMsg, $notifUrl, $branchId);
                }
            }
        } catch (Throwable $notifEx) {}

        require_once __DIR__ . '/../views/portal/success.php';
    }

    /**
     * Link an Online Guest appointment to an existing permanent patient record
     */
    public function linkExistingPatient(): void {
        Session::requireRole(['admin', 'front_desk']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $patientId = (int)($_POST['patient_id'] ?? 0);

        if (!$appointmentId || !$patientId) {
            Session::flash('error', 'Please select an existing patient record to link.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }

        Appointment::linkPatient($appointmentId, $patientId);
        $pt = Patient::findById($patientId);
        $code = $pt['patient_code'] ?? 'Patient';
        Session::flash('success', "Online booking linked cleanly to existing permanent patient ({$code}) without creating a duplicate.");
        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }

    /**
     * Assign a Dental Assistant to prepare tools/materials for an appointment
     */
    public function assignAssistant(): void {
        Session::requireRole(['admin', 'front_desk']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $assistantId   = (int)($_POST['assigned_assistant_id'] ?? 0);

        if (!$appointmentId || !$assistantId) {
            Session::flash('error', 'Please select a dental assistant to assign.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }

        $existingApt = Appointment::findById($appointmentId);
        if ($existingApt && ($existingApt['status'] ?? '') === STATUS_COMPLETED) {
            Session::flash('error', 'This visit is already marked Completed. Assistant assignment is locked.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }
        if ($existingApt && empty($existingApt['patient_id'])) {
            Session::flash('error', 'Register or link this guest as a Permanent Patient first before assigning an assistant.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }

        Appointment::assignAssistant($appointmentId, $assistantId);

        try {
            $apt = Appointment::findById($appointmentId);
            $pName = !empty($apt['first_name']) ? ($apt['first_name'] . ' ' . $apt['last_name']) : ($apt['guest_name'] ?? 'Patient');
            $bId = !empty($apt['branch_id']) ? (int)$apt['branch_id'] : null;
            Notification::sendToUser(
                $assistantId,
                'inventory',
                'Assigned to Prepare Procedure Tools',
                "You are assigned to prepare tools & materials for {$pName} ({$apt['appointment_code']}).",
                BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId,
                $bId
            );
        } catch (Throwable $notifEx) {}

        Session::flash('success', 'Dental Assistant assigned to appointment.');
        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }

    /**
     * Save Doctor's Consultation Notes per Appointment
     */
    public function saveDoctorNotes(): void {
        Session::requireRole(['dentist', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $doctorNotes   = trim($_POST['doctor_notes'] ?? '');

        if (!$appointmentId) {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        Appointment::saveDoctorNotes($appointmentId, $doctorNotes);
        Session::flash('success', "Doctor's consultation notes saved.");
        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }
}

