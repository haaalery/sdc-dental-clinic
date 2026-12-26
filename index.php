<?php
/**
 * SDC Dental Care Management System
 * Front Controller & Main Application Router
 */

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

// Controllers
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/AppointmentController.php';
require_once __DIR__ . '/controllers/PatientController.php';
require_once __DIR__ . '/controllers/TreatmentController.php';
require_once __DIR__ . '/controllers/BillingController.php';
require_once __DIR__ . '/controllers/ExpenseController.php';
require_once __DIR__ . '/controllers/InventoryController.php';
require_once __DIR__ . '/controllers/ReportController.php';
require_once __DIR__ . '/controllers/NotificationController.php';
require_once __DIR__ . '/controllers/AdminController.php';

// Auto-check Database Connection
try {
    Database::getConnection();
} catch (Throwable $e) {
    // If DB is missing, direct user to install page
    if (basename($_SERVER['PHP_SELF']) !== 'install.php') {
        header('Location: ' . BASE_URL . '/install.php');
        exit;
    }
}

$page = $_GET['page'] ?? (Session::isLoggedIn() ? 'dashboard' : 'landing');

switch ($page) {
    // Authentication
    case 'login':
        (new AuthController())->showLogin();
        break;
    case 'do_login':
        (new AuthController())->login();
        break;
    case 'logout':
        (new AuthController())->logout();
        break;
    case 'profile':
        (new AuthController())->profile();
        break;
    case 'profile_avatar':
        (new AuthController())->uploadAvatar();
        break;
    case 'profile_update':
        (new AuthController())->updateProfile();
        break;

    // Dashboards
    case 'dashboard':
        (new ReportController())->dashboard();
        break;
    case 'dentist_dashboard':
        (new ReportController())->dentistDashboard();
        break;

    // Appointments & Scheduling
    case 'appointments':
        (new AppointmentController())->index();
        break;
    case 'appointment_create':
        (new AppointmentController())->create();
        break;
    case 'appointment_store':
        (new AppointmentController())->store();
        break;
    case 'appointment_view':
        (new AppointmentController())->view();
        break;
    case 'appointment_reassign':
        (new AppointmentController())->reassign();
        break;
    case 'appointment_status':
        (new AppointmentController())->updateStatus();
        break;
    case 'appointment_log_materials':
        (new AppointmentController())->logDentistMaterials();
        break;
    case 'appointment_request_supplies':
        (new AppointmentController())->requestSupplies();
        break;
    case 'appointment_link_existing':
        (new AppointmentController())->linkExistingPatient();
        break;
    case 'appointment_assign_assistant':
        (new AppointmentController())->assignAssistant();
        break;
    case 'appointment_save_doctor_notes':
        (new AppointmentController())->saveDoctorNotes();
        break;

    // Patients EMR
    case 'patients':
        (new PatientController())->index();
        break;
    case 'patient_create':
        (new PatientController())->create();
        break;
    case 'patient_store':
        (new PatientController())->store();
        break;
    case 'patient_view':
        (new PatientController())->view();
        break;
    case 'patient_upload_file':
        (new PatientController())->uploadFile();
        break;
    case 'patient_delete_file':
        (new PatientController())->deleteFile();
        break;
    case 'patient_save_clinical':
        (new PatientController())->saveClinical();
        break;
    case 'patient_retention_purge':
        (new PatientController())->retentionPurge();
        break;

    // Treatments & Performed Procedures
    case 'treatments':
        (new TreatmentController())->index();
        break;
    case 'treatment_store':
        (new TreatmentController())->store();
        break;
    case 'treatment_update':
        (new TreatmentController())->update();
        break;
    case 'treatment_toggle_monthly':
        (new TreatmentController())->toggleMonthly();
        break;
    case 'treatment_propose':
        (new TreatmentController())->propose();
        break;
    case 'treatment_approve':
        (new TreatmentController())->approveProposal();
        break;
    case 'treatment_reject':
        (new TreatmentController())->rejectProposal();
        break;
    case 'treatment_save_templates':
        (new TreatmentController())->saveTemplates();
        break;
    case 'dentist_rates':
        (new TreatmentController())->dentistRates();
        break;
    case 'dentist_rates_save':
        (new TreatmentController())->saveDentistRates();
        break;

    // Admin: Doctors & Branches Management
    case 'admin_doctors':
        (new AdminController())->doctors();
        break;
    case 'admin_doctor_store':
        (new AdminController())->storeDoctor();
        break;
    case 'admin_branches':
        (new AdminController())->branches();
        break;
    case 'admin_branch_store':
        (new AdminController())->storeBranch();
        break;
    case 'admin_branch_toggle':
        (new AdminController())->toggleBranch();
        break;
    case 'admin_staff':
        (new AdminController())->staff();
        break;
    case 'admin_staff_store':
        (new AdminController())->storeStaff();
        break;
    case 'admin_staff_toggle':
        (new AdminController())->toggleStaffStatus();
        break;
    case 'treatment_record_performed':
        (new TreatmentController())->recordPerformed();
        break;
    case 'treatment_delete_performed':
        (new TreatmentController())->deletePerformed();
        break;
    case 'treatment_confirm_split':
        (new TreatmentController())->confirmSplit();
        break;

    // Billing, Invoices, Payments, Receipts
    case 'billing':
        (new BillingController())->index();
        break;
    case 'invoice_view':
        (new BillingController())->viewInvoice();
        break;
    case 'record_payment':
        (new BillingController())->recordPayment();
        break;
    case 'billing_request_discount':
        (new BillingController())->requestDiscount();
        break;
    case 'billing_decide_discount':
        (new BillingController())->decideDiscount();
        break;
    case 'billing_create_plan':
        (new BillingController())->createPaymentPlan();
        break;
    case 'billing_pay_plan':
        (new BillingController())->recordPlanInstallment();
        break;
    case 'receipt':
        (new BillingController())->receipt();
        break;

    // Daily Expenses
    case 'expenses':
        (new ExpenseController())->index();
        break;
    case 'expense_store':
        (new ExpenseController())->store();
        break;
    case 'expense_delete':
        (new ExpenseController())->delete();
        break;

    // Inventory & Assistant Patient Usage
    case 'inventory':
        (new InventoryController())->index();
        break;
    case 'inventory_store':
        (new InventoryController())->storeItem();
        break;
    case 'inventory_update':
        (new InventoryController())->updateItem();
        break;
    case 'inventory_delete':
        (new InventoryController())->deleteItem();
        break;
    case 'inventory_update_cost':
        (new InventoryController())->updateCost();
        break;
    case 'inventory_adjust':
        (new InventoryController())->adjustStock();
        break;
    case 'inventory_fulfill':
        (new InventoryController())->fulfillRequests();
        break;
    case 'inventory_return':
        (new InventoryController())->returnEquipment();
        break;
    case 'inventory_return_all':
        (new InventoryController())->returnAllEquipment();
        break;
    case 'inventory_cancel_request':
        (new InventoryController())->cancelRequest();
        break;
    case 'inventory_record_usage':
        (new InventoryController())->recordUsage();
        break;
    case 'inventory_prepare_procedure':
        (new InventoryController())->prepareProcedureTools();
        break;

    // Reports & Commissions
    case 'commissions':
        (new ReportController())->commissions();
        break;
    case 'api_calc_audit':
        (new ReportController())->getCalculationAudit();
        break;

    // Notifications API
    case 'api_notifications_fetch':
        (new NotificationController())->fetch();
        break;
    case 'api_notifications_read':
        (new NotificationController())->markRead();
        break;
    case 'api_notifications_read_all':
        (new NotificationController())->markAllRead();
        break;

    // Public Patient Online Portal & Landing Page
    case 'landing':
    case 'portal':
        (new AppointmentController())->showPortal();
        break;
    case 'portal_submit':
        (new AppointmentController())->submitPortalBooking();
        break;

    default:
        header('Location: ' . BASE_URL . (Session::isLoggedIn() ? '/index.php?page=dashboard' : '/index.php'));
        exit;
}

