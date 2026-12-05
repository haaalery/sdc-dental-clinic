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

class AppointmentController {
    public function index(): void {
        Session::requireLogin();
        $user = Session::user();

        $filters = [];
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
        $dentists = User::getAllDentists();
        $branches = User::getAllBranches();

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
        $suppliesUsed = Supply::getUsageByAppointment($id);
        $availableSupplies = Supply::getActive();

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

            Appointment::updateStatus($id, $status);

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
                    Notification::sendToRole('assistant', 'appointment', 'Patient in Operatory', "{$pName} is now in chair / procedure started.", $aptUrl, $bId);
                    if (!empty($apt['assigned_dentist_id'])) {
                        $dentistUser = Database::fetchOne("SELECT user_id FROM dentists WHERE id = ?", [$apt['assigned_dentist_id']]);
                        if ($dentistUser && !empty($dentistUser['user_id'])) {
                            Notification::sendToUser((int)$dentistUser['user_id'], 'appointment', 'Patient in Operatory', "{$pName} is ready in the dental operatory.", $aptUrl, $bId);
                        }
                    }
                } elseif ($status === STATUS_COMPLETED) {
                    Notification::sendToRole('front_desk', 'billing', 'Procedure Completed', "{$pName}'s appointment is complete. Ready for invoice collection.", $aptUrl, $bId);
                }
            } catch (Throwable $notifEx) {}

            Session::flash('success', "Appointment status updated to " . ucfirst(str_replace('_', ' ', $status)));
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $id);
        exit;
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
        $middleInitial = trim($_POST['middle_initial'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $date = $_POST['preferred_date'] ?? '';
        $time = $_POST['preferred_time'] ?? '';
        $concern = trim($_POST['dental_concern'] ?? '');

        // Support both separated name fields and legacy single name field
        if (empty($firstName) && empty($lastName) && !empty($_POST['name'])) {
            $fullName = trim($_POST['name']);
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

        $data = [
            'name'                 => $fullName,
            'phone'                => $phone,
            'preferred_date'       => $date,
            'preferred_time'       => $time,
            'dental_concern'       => $concern,
            'branch_id'            => !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : 1,
            'preferred_dentist_id' => !empty($_POST['preferred_dentist_id']) ? (int)$_POST['preferred_dentist_id'] : null,
            'notes'                => 'Online booking submitted by patient.'
        ];

        $appointmentId = Appointment::createOnlineBooking($data);
        $appointment = Appointment::findById($appointmentId);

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
}

