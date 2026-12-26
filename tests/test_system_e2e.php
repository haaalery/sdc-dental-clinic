<?php
/**
 * SDC Dental Care Management System
 * Comprehensive End-to-End Button, Route, JS Handler & Workflow Execution Test
 *
 * Usage: php tests/test_system_e2e.php
 * Cleans up all temporary test records after execution.
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Treatment.php';
require_once __DIR__ . '/../models/Invoice.php';
require_once __DIR__ . '/../models/Expense.php';
require_once __DIR__ . '/../models/Supply.php';
require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/../models/Notification.php';

$passed = 0;
$failed = 0;
$auditDetails = [];

function check(bool $condition, string $label, string $category = 'E2E'): void {
    global $passed, $failed, $auditDetails;
    if ($condition) {
        $passed++;
        echo " [PASS] [$category] $label\n";
    } else {
        $failed++;
        echo " [FAIL] [$category] $label\n";
    }
    $auditDetails[] = [
        'category' => $category,
        'label'    => $label,
        'status'   => $condition ? 'PASS' : 'FAIL',
    ];
}

echo "=================================================================\n";
echo "SDC DENTAL CARE - FINAL SYSTEM E2E, BUTTON & WORKFLOW AUDIT\n";
echo "=================================================================\n\n";

// -----------------------------------------------------------------
// PART 1: STATIC ROUTE, BUTTON & JS HANDLER AUDIT
// -----------------------------------------------------------------
echo "--- PART 1: Routes, Buttons & JS Handler Integrity ---\n";

$indexContent = file_get_contents(__DIR__ . '/../index.php');
preg_match_all("/case\s+'([a-z0-9_]+)'\s*:/i", $indexContent, $routeMatches);
$registeredRoutes = array_unique($routeMatches[1] ?? []);
check(count($registeredRoutes) >= 30, 'index.php registers all application routes (' . count($registeredRoutes) . ' routes found)', 'Routes');

// Collect all view files and JS files
$viewFiles = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../views'));
foreach ($it as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $viewFiles[] = $file->getPathname();
    }
}
$jsContent = file_get_contents(__DIR__ . '/../assets/js/app.js') . "\n";
$allViewContent = '';
foreach ($viewFiles as $vf) {
    $allViewContent .= file_get_contents($vf) . "\n";
}

// 1a. Check every ?page=... reference in views & app.js
$brokenLinks = [];
foreach ($viewFiles as $vf) {
    $content = file_get_contents($vf);
    if (preg_match_all('/\?page=([a-z0-9_]+)/i', $content, $m)) {
        foreach ($m[1] as $targetPage) {
            if (!in_array($targetPage, $registeredRoutes, true)) {
                $brokenLinks[] = basename(dirname($vf)) . '/' . basename($vf) . " -> ?page=$targetPage";
            }
        }
    }
    // Also check hidden <input type="hidden" name="page" value="...">
    if (preg_match_all('/name=["\']page["\']\s+value=["\']([a-z0-9_]+)["\']/i', $content, $m2)) {
        foreach ($m2[1] as $targetPage) {
            if (!in_array($targetPage, $registeredRoutes, true)) {
                $brokenLinks[] = basename(dirname($vf)) . '/' . basename($vf) . " -> hidden page=$targetPage";
            }
        }
    }
}
if (preg_match_all('/\?page=([a-z0-9_]+)/i', $jsContent, $jm)) {
    foreach ($jm[1] as $targetPage) {
        if (!in_array($targetPage, $registeredRoutes, true)) {
            $brokenLinks[] = "assets/js/app.js -> ?page=$targetPage";
        }
    }
}
check(empty($brokenLinks), 'All view & JS ?page= links/forms resolve to registered index.php routes' . (empty($brokenLinks) ? '' : ' (' . implode(', ', $brokenLinks) . ')'), 'Buttons');

// 1b. Check every onclick="fnName(...)" in views maps to a defined JS function
$combinedJsAndViews = $jsContent . "\n" . $allViewContent;
$missingJsFuncs = [];
$ignoredBuiltins = ['return', 'this', 'if', 'window', 'document', 'event', 'confirm', 'alert', 'history'];
foreach ($viewFiles as $vf) {
    $content = file_get_contents($vf);
    if (preg_match_all('/onclick=["\']([^"\']+)["\']/i', $content, $om)) {
        foreach ($om[1] as $expr) {
            // Skip PHP expressions inside onclick before evaluating simple function calls
            if (preg_match('/^\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\(/', $expr, $fm)) {
                $fn = $fm[1];
                if (in_array($fn, $ignoredBuiltins, true)) continue;
                $hasDef = preg_match('/function\s+' . preg_quote($fn, '/') . '\s*\(/', $combinedJsAndViews)
                       || preg_match('/window\.' . preg_quote($fn, '/') . '\s*=/', $combinedJsAndViews);
                if (!$hasDef) {
                    $missingJsFuncs[] = basename(dirname($vf)) . '/' . basename($vf) . " -> $fn()";
                }
            }
        }
    }
}
$missingJsFuncs = array_unique($missingJsFuncs);
check(empty($missingJsFuncs), 'All button onclick handlers map to defined JS functions' . (empty($missingJsFuncs) ? '' : ' (Missing: ' . implode(', ', $missingJsFuncs) . ')'), 'Buttons');

// -----------------------------------------------------------------
// PART 2: LIVE E2E WORKFLOW EXECUTION (DATABASE + MODELS)
// -----------------------------------------------------------------
echo "\n--- PART 2: Live End-to-End Clinical & Financial Workflow Execution ---\n";

$createdIds = [
    'patient_id'      => null,
    'online_apt_id'   => null,
    'clinic_apt_id'   => null,
    'performed_id'    => null,
    'invoice_id'      => null,
    'payment_ids'     => [],
    'expense_id'      => null,
    'usage_id'        => null,
    'supply_id'       => null,
    'supply_orig'     => null,
    'notif_ids'       => [],
    'proposed_trt_id' => null,
    'stale_pat_id'    => null,
    'tool_supply_id'  => null,
    'lab_perf_id'     => null,
    'new_dentist_id'  => null,
    'new_doc_user_id' => null,
    'new_branch_id'   => null,
];

try {
    // Seed preconditions
    $branch = Database::fetchOne("SELECT id FROM branches ORDER BY id ASC LIMIT 1");
    $branchId = (int)($branch['id'] ?? 1);
    $dentist = Database::fetchOne("SELECT id, user_id FROM dentists ORDER BY id ASC LIMIT 1");
    $dentistId = (int)($dentist['id'] ?? 1);
    $dentist2 = Database::fetchOne("SELECT id FROM dentists WHERE id != ? ORDER BY id ASC LIMIT 1", [$dentistId]);
    $dentist2Id = (int)($dentist2['id'] ?? $dentistId);
    $adminUser = Database::fetchOne("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
    $adminId = (int)($adminUser['id'] ?? 1);
    $treatment = Database::fetchOne("SELECT id, standard_price FROM treatments WHERE is_active = 1 ORDER BY id ASC LIMIT 1");
    $treatmentId = (int)$treatment['id'];
    $supply = Database::fetchOne("SELECT id, current_stock FROM supplies WHERE current_stock >= 2 ORDER BY id ASC LIMIT 1");
    $createdIds['supply_id'] = (int)$supply['id'];
    $createdIds['supply_orig'] = (int)$supply['current_stock'];

    // 1. Public Online Portal Booking
    $onlineAptId = Appointment::createOnlineBooking([
        'name'                 => 'E2E Test M. Patient',
        'phone'                => '09170001111',
        'preferred_date'       => date('Y-m-d'),
        'preferred_time'       => '10:00:00',
        'dental_concern'       => 'E2E automated checkup',
        'branch_id'            => $branchId,
        'preferred_dentist_id' => $dentistId,
        'notes'                => 'E2E test online booking',
    ]);
    $createdIds['online_apt_id'] = $onlineAptId;
    $onlineApt = Appointment::findById($onlineAptId);
    check($onlineApt && $onlineApt['source'] === 'online_portal' && $onlineApt['status'] === 'pending_confirmation', 'Online portal creates pending_confirmation guest appointment (' . ($onlineApt['appointment_code'] ?? '') . ')', 'Portal');

    // 2. Patient Registration & Update (EMR)
    $patientId = Patient::create([
        'first_name'     => 'E2EJuan',
        'middle_initial' => 'T.',
        'last_name'      => 'DelaCruzTest',
        'occupation'     => 'Engineer',
        'phone'          => '09179998888',
        'email'          => 'e2e@example.test',
        'date_of_birth'  => '1995-05-10',
        'gender'         => 'Male',
        'address'        => 'Zamboanga City',
        'medical_alerts' => 'None',
    ]);
    $createdIds['patient_id'] = $patientId;
    $patient = Patient::findById($patientId);
    check($patient && strpos($patient['patient_code'], 'PAT-') === 0 && $patient['middle_initial'] === 'T.', 'Patient EMR registration generates PAT code & stores First/M.I./Last (' . ($patient['patient_code'] ?? '') . ')', 'EMR');

    $updated = Patient::update($patientId, [
        'first_name'     => 'E2EJuan',
        'middle_initial' => 'T.',
        'last_name'      => 'DelaCruzTest',
        'occupation'     => 'Senior Engineer',
        'phone'          => '09179998888',
        'email'          => 'e2e@example.test',
        'date_of_birth'  => '1995-05-10',
        'gender'         => 'Male',
        'address'        => 'Zamboanga City',
        'medical_alerts' => 'None',
    ]);
    $patientAfter = Patient::findById($patientId);
    check($updated && $patientAfter['occupation'] === 'Senior Engineer', 'Patient EMR profile update persists changes', 'EMR');

    // 3. Appointment Creation, Reassignment & Status Transitions
    $clinicAptId = Appointment::create([
        'branch_id'            => $branchId,
        'patient_id'           => $patientId,
        'preferred_dentist_id' => $dentistId,
        'assigned_dentist_id'  => $dentistId,
        'appointment_date'     => date('Y-m-d'),
        'appointment_time'     => '14:00:00',
        'dental_concern'       => 'E2E Routine Prophylaxis',
        'source'               => 'walk_in',
        'status'               => 'confirmed',
        'created_by'           => $adminId,
    ]);
    $createdIds['clinic_apt_id'] = $clinicAptId;
    check($clinicAptId > 0, 'Clinic appointment created in confirmed status', 'Appointments');

    Appointment::reassignDentist($clinicAptId, $dentist2Id, 'E2E schedule balancing');
    $aptReassigned = Appointment::findById($clinicAptId);
    check((int)$aptReassigned['assigned_dentist_id'] === $dentist2Id && $aptReassigned['reassignment_reason'] === 'E2E schedule balancing', 'Dentist reassignment logs new dentist and reason', 'Appointments');

    Appointment::updateStatus($clinicAptId, 'in_progress');
    $aptInProg = Appointment::findById($clinicAptId);
    check($aptInProg['status'] === 'in_progress', 'Appointment transitions to in_progress', 'Appointments');

    // 4. Clinical Treatment Recording & Full-Payment Commission Gating
    $performedId = Treatment::recordPerformedTreatment(
        $clinicAptId,
        $treatmentId,
        $dentist2Id,
        2000.00,
        null,
        'E2E performed procedure',
        'awaiting_payment',
        null
    );
    $createdIds['performed_id'] = $performedId;
    $performedList = Treatment::getByAppointment($clinicAptId);
    check(count($performedList) === 1 && $performedList[0]['commission_status'] === 'awaiting_payment', 'Performed treatment defaults to awaiting_payment before full payment', 'Treatments');

    $prematureBlocked = false;
    try {
        Treatment::confirmCommissionSplit($performedId, 40.00, $adminId);
    } catch (Throwable $exPremature) {
        $prematureBlocked = true;
    }
    check($prematureBlocked, 'Commission split approval is blocked until invoice is paid in full', 'Commissions');

    // 5. Billing Invoice Sync, Partial Payment, Full Payment & Receipt
    Appointment::updateStatus($clinicAptId, 'completed');
    $invoiceId = Invoice::syncFromAppointment($clinicAptId);
    $createdIds['invoice_id'] = $invoiceId;
    $invoice = Invoice::findById($invoiceId);
    check($invoice && (float)$invoice['total_amount'] === 2000.00 && $invoice['payment_status'] === 'unpaid', 'Billing invoice auto-synced with total ₱2,000.00 (unpaid)', 'Billing');

    $pay1Id = Invoice::recordPayment($invoiceId, 500.00, 'Cash', null, $adminId, 'E2E partial');
    $createdIds['payment_ids'][] = $pay1Id;
    $invAfterPartial = Invoice::findById($invoiceId);
    $performedPartial = Treatment::getByAppointment($clinicAptId)[0];
    check($invAfterPartial['payment_status'] === 'partially_paid'
        && (float)$invAfterPartial['balance_amount'] === 1500.00
        && $performedPartial['commission_status'] === 'awaiting_payment',
        'Partial Cash payment updates status to partially_paid (balance ₱1,500.00) and keeps split locked', 'Billing');

    $pay2Id = Invoice::recordPayment($invoiceId, 1500.00, 'Online', 'GCASH-E2E-123', $adminId, 'E2E balance');
    $createdIds['payment_ids'][] = $pay2Id;
    $invAfterFull = Invoice::findById($invoiceId);
    $receipt = Invoice::getReceiptDetails($pay2Id);
    $performedAfterFull = Treatment::getByAppointment($clinicAptId)[0];
    check($invAfterFull['payment_status'] === 'paid'
        && (float)$invAfterFull['balance_amount'] === 0.00
        && $receipt && $receipt['reference_number'] === 'GCASH-E2E-123'
        && $performedAfterFull['commission_status'] === 'to_release',
        'Full Online payment marks invoice paid, unlocks split to to_release (default), & generates receipt', 'Billing');

    Treatment::confirmCommissionSplit($performedId, 40.00, $adminId);
    $performedApproved = Treatment::getByAppointment($clinicAptId)[0];
    check($performedApproved['commission_status'] === 'approved'
        && (float)$performedApproved['commission_rate'] === 40.00
        && (float)$performedApproved['dentist_commission_amount'] === 800.00
        && (float)$performedApproved['clinic_share_amount'] === 1200.00,
        'Admin approval moves to_release -> approved and calculates 40% split (₱800 dentist / ₱1,200 clinic)', 'Commissions');

    // 6. Daily Expense & Financial Reports
    $expenseId = Expense::create([
        'branch_id'      => $branchId,
        'title'          => 'E2E Test Gloves Restock',
        'category'       => 'Dental Supplies',
        'amount'         => 250.00,
        'payment_method' => 'Cash',
        'notes'          => 'E2E test expense',
        'expense_date'   => date('Y-m-d'),
        'recorded_by'    => $adminId,
    ]);
    $createdIds['expense_id'] = $expenseId;
    $summary = Report::getIncomeSummary($branchId);
    $methodBreakdown = Report::getPaymentMethodBreakdown(date('Y-m-d'), $branchId);
    $monthlyTrend = Report::getMonthlyTrend((int)date('Y'), $branchId);
    $audit = Report::getTransparentCalculationAudit('daily_net', date('Y-m-d'), $branchId);
    check($summary['today_income'] >= 2000.00 && $summary['today_expenses'] >= 250.00
        && isset($methodBreakdown['methods']['Cash'], $methodBreakdown['methods']['Online'], $methodBreakdown['methods']['Card'])
        && count($monthlyTrend['labels']) === 12
        && isset($audit['net_income']),
        'Reports compute daily income, expenses, method breakdown, 12-month trend & audit math', 'Reports');

    // 7. Inventory & Supply Usage Logging
    $usageId = Supply::recordPatientUsage($clinicAptId, $patientId, $createdIds['supply_id'], 1, $adminId, 'E2E usage');
    $createdIds['usage_id'] = $usageId;
    $supplyAfter = Supply::findById($createdIds['supply_id']);
    check((int)$supplyAfter['current_stock'] === ($createdIds['supply_orig'] - 1), 'Supply usage logging decrements stock atomically (' . $createdIds['supply_orig'] . ' -> ' . $supplyAfter['current_stock'] . ')', 'Inventory');

    // 8. In-App Notification Lifecycle
    $notifId = Notification::sendToRole('front_desk', 'appointment', 'E2E Notification Check', 'Automated E2E test notification', BASE_URL . '/index.php?page=appointments', $branchId);
    $createdIds['notif_ids'][] = $notifId;
    $fdUser = Database::fetchOne("SELECT id, role, branch_id FROM users WHERE role = 'front_desk' LIMIT 1");
    $unreadBefore = Notification::getUnreadCount((int)$fdUser['id'], 'front_desk', (int)$fdUser['branch_id']);
    Notification::markAsRead($notifId);
    $unreadAfter = Notification::getUnreadCount((int)$fdUser['id'], 'front_desk', (int)$fdUser['branch_id']);
    check($notifId > 0 && $unreadAfter < $unreadBefore, 'Notification delivery and markAsRead update unread counter accurately', 'Notifications');

    // 9. Dentist Treatment Proposal & Admin Verification/Approval Workflow
    $dentistUserId = (int)($dentist['user_id'] ?? 2);
    $proposedTrtId = Treatment::propose([
        'treatment_name' => 'E2E Zirconia Crown Proposal',
        'category'       => 'Prosthodontics',
        'standard_price' => 15000.00,
        'description'    => 'E2E proposal test',
    ], $dentistUserId);
    $createdIds['proposed_trt_id'] = $proposedTrtId;
    $activeIdsBefore = array_column(Treatment::getActive(), 'id');
    $pendingIds = array_column(Treatment::getPendingProposals(), 'id');
    $myProposalIds = array_column(Treatment::getProposedByUser($dentistUserId), 'id');
    $proposedRow = Treatment::findById($proposedTrtId);
    check($proposedRow && $proposedRow['approval_status'] === 'pending' && (int)$proposedRow['is_active'] === 0 && !in_array($proposedTrtId, $activeIdsBefore) && in_array($proposedTrtId, $pendingIds) && in_array($proposedTrtId, $myProposalIds),
        'Dentist treatment proposal stays pending & hidden from active catalog until Admin approves', 'Treatments');

    Treatment::approveProposal($proposedTrtId, [
        'treatment_code'        => $proposedRow['treatment_code'],
        'treatment_name'        => 'E2E Zirconia Crown Approved',
        'category'              => 'Prosthodontics',
        'standard_price'        => 16000.00,
        'fixed_commission_rate' => 40.00,
        'description'           => 'Verified by Admin',
        'is_active'             => 1,
    ], $adminId);
    $approvedRow = Treatment::findById($proposedTrtId);
    $activeIdsAfter = array_column(Treatment::getActive(), 'id');
    check($approvedRow && $approvedRow['approval_status'] === 'approved' && (float)$approvedRow['standard_price'] === 16000.00 && (float)$approvedRow['fixed_commission_rate'] === 40.00 && in_array($proposedTrtId, $activeIdsAfter),
        'Admin verifies & approves treatment proposal into active catalog', 'Treatments');

    // 10. Dentist-Specific Commission Rules (Dr. Zack/Sison 30%/50% Surgery/Extraction, Dr. Marwa 20%) + Lab Fee
    $zackRow = Database::fetchOne("SELECT d.id, d.default_commission_rate FROM dentists d JOIN users u ON d.user_id = u.id WHERE u.username = 'dr.zack'");
    $marwaRow = Database::fetchOne("SELECT d.id, d.default_commission_rate FROM dentists d JOIN users u ON d.user_id = u.id WHERE u.username = 'dr.marwa'");
    $zackGenRate = Treatment::resolveCommissionRate((int)$zackRow['id'], 'Restorative', null, ['treatment_name' => 'Composite Filling'], $zackRow);
    $zackSurgRate = Treatment::resolveCommissionRate((int)$zackRow['id'], 'Oral Surgery', null, ['treatment_name' => 'Simple Tooth Extraction'], $zackRow);
    $marwaSurgRate = Treatment::resolveCommissionRate((int)$marwaRow['id'], 'Oral Surgery', null, ['treatment_name' => 'Simple Tooth Extraction'], $marwaRow);
    check($zackGenRate === (float)$zackRow['default_commission_rate'] && $zackSurgRate === 50.00 && $marwaSurgRate === (float)$marwaRow['default_commission_rate'],
        'Dentist commission rules resolve correctly (Base Rate + 50% Surgery-Extraction exception)', 'Commissions');

    // Test per-dentist x per-treatment override matrix
    Treatment::saveDentistRates((int)$marwaRow['id'], 20.00, [$treatmentId => '45.00']);
    $marwaCustomRate = Treatment::resolveCommissionRate((int)$marwaRow['id'], 'Preventive', null, ['id' => $treatmentId, 'treatment_name' => 'Consultation'], $marwaRow);
    Treatment::saveDentistRates((int)$marwaRow['id'], 20.00, [$treatmentId => '']);
    check($marwaCustomRate === 45.00,
        'Admin Dentists & Rates matrix assigns and resolves per-dentist per-treatment custom % (45%)', 'Commissions');

    $labPerfId = Treatment::recordPerformedTreatment($clinicAptId, $treatmentId, (int)$zackRow['id'], 10000.00, 30.00, 'E2E Lab Fee Test', 'confirmed', $adminId, 3000.00);
    $createdIds['lab_perf_id'] = $labPerfId;
    $labRow = Database::fetchOne("SELECT * FROM appointment_treatments WHERE id = ?", [$labPerfId]);
    check($labRow && (float)$labRow['lab_fee'] === 3000.00 && (float)$labRow['dentist_commission_amount'] === 2100.00 && (float)$labRow['clinic_share_amount'] === 4900.00,
        'Laboratory fee (₱3,000) deducts cleanly before 30% split on ₱10,000 (₱2,100 dentist / ₱4,900 clinic)', 'Commissions');

    // 11. PDA Medical History, Contract & 3-Year Inactive Auto-Deletion
    $stalePatId = Patient::create([
        'first_name'      => 'E2EStale',
        'last_name'       => 'InactivePatient',
        'phone'           => '09170002222',
        'medical_history' => 'Hypertension',
        'allergies'       => 'Penicillin',
    ]);
    $createdIds['stale_pat_id'] = $stalePatId;
    Patient::saveClinicalAndContract($stalePatId, [
        'allergies'           => 'Penicillin',
        'medical_history'     => 'Hypertension',
        'pda_medical_history' => json_encode(['blood_pressure' => '130/80']),
        'contract_signed'     => 1,
        'contract_signed_at'  => '2020-01-10',
        'contract_notes'      => 'E2E Contract',
    ]);
    Database::query("UPDATE patients SET created_at = DATE_SUB(CURDATE(), INTERVAL 4 YEAR) WHERE id = ?", [$stalePatId]);
    $purgedCount = Patient::purgeInactiveMedicalHistory(3);
    $staleAfter = Patient::findById($stalePatId);
    check($purgedCount >= 1 && $staleAfter && $staleAfter['medical_history'] === null && $staleAfter['allergies'] === null && $staleAfter['pda_medical_history'] === null && !empty($staleAfter['medical_history_purged_at']) && (int)$staleAfter['contract_signed'] === 1,
        '3-year inactive purge clears medical history while preserving patient & contract/accounting record', 'EMR');

    // 12. 3-Tier Inventory (Consumable / Instrument / Equipment), Mother Inventory RBAC & Admin-Only Price Privacy
    $toolId = Supply::create([
        'item_code'       => 'E2E-TOOL-1',
        'item_name'       => 'E2E Dental Explorer',
        'category'        => 'Diagnostic Instruments',
        'item_type'       => 'Instrument',
        'is_perishable'   => 0,
        'unit_of_measure' => 'piece',
        'current_stock'   => 10,
        'reorder_level'   => 2,
        'unit_cost'       => 450.00,
    ]);
    $createdIds['tool_supply_id'] = $toolId;
    $toolRow = Supply::findById($toolId);
    $invCtrlCode = file_get_contents(__DIR__ . '/../controllers/InventoryController.php');
    $invViewCode = file_get_contents(__DIR__ . '/../views/inventory/index.php');
    $sidebarCode = file_get_contents(__DIR__ . '/../views/layouts/sidebar.php');
    check($toolRow && $toolRow['item_type'] === 'Instrument'
        && str_contains($invCtrlCode, "Session::requireRole(['assistant', 'admin'])")
        && str_contains($invCtrlCode, "unset(\$s['unit_cost'])")
        && str_contains($invViewCode, "if (\$isAdmin):")
        && str_contains($sidebarCode, "in_array(\$userRole, ['assistant', 'admin'])"),
        'Inventory supports Consumable/Instrument/Equipment, restricts Mother Inventory to Assistant/Admin, and hides prices from Assistant', 'Inventory');

    // 13. Assistant Batch Supply Usage: Consumables Deduct vs Instruments Check Out Without Deducting
    $toolOrigStock = (int)$toolRow['current_stock'];
    $consBefore = (int)(Supply::findById($createdIds['supply_id'])['current_stock']);
    $batchLogged = Supply::recordBatchUsage(
        $clinicAptId,
        $patientId,
        [
            ['supply_id' => $createdIds['supply_id'], 'quantity_used' => 1],
            ['supply_id' => $toolId, 'quantity_used' => 2],
        ],
        $adminId,
        $labPerfId,
        'E2E batch usage'
    );
    $consAfterBatch = Supply::findById($createdIds['supply_id']);
    $toolAfterBatch = Supply::findById($toolId);
    $usageRows = Supply::getUsageByAppointment($clinicAptId);
    $hasLinkedProc = false;
    $toolUsageId = 0;
    foreach ($usageRows as $ur) {
        if (!empty($ur['procedure_name'])) $hasLinkedProc = true;
        if ((int)$ur['supply_id'] === $toolId) $toolUsageId = (int)$ur['id'];
    }
    if ($toolUsageId > 0) {
        Supply::markReturned($toolUsageId, $astId ?? $adminId);
    }
    $toolReturnedRow = $toolUsageId > 0 ? Database::fetchOne("SELECT status FROM patient_supply_usage WHERE id = ?", [$toolUsageId]) : null;
    Database::query("DELETE FROM patient_supply_usage WHERE appointment_id = ? AND notes = 'E2E batch usage'", [$clinicAptId]);
    Database::query("UPDATE supplies SET current_stock = ? WHERE id = ?", [$consBefore, $createdIds['supply_id']]);
    check(count($batchLogged) === 2
        && (int)$consAfterBatch['current_stock'] === ($consBefore - 1)
        && (int)$toolAfterBatch['current_stock'] === $toolOrigStock
        && ($toolReturnedRow['status'] ?? '') === 'returned'
        && $hasLinkedProc,
        'Consumables deduct stock atomically while reusable Instruments log Used/Checked Out without subtracting count and support Return', 'Inventory');

    // 14. Admin Doctor Registration & Branch Management
    $newBranchId = User::createBranch([
        'branch_name'    => 'E2E Test Branch',
        'branch_code'    => 'SDC-E2E-BR',
        'address'        => 'Zamboanga Test St.',
        'contact_number' => '09170009999',
        'is_active'      => 1,
    ]);
    $createdIds['new_branch_id'] = $newBranchId;
    User::toggleBranchStatus($newBranchId);
    $brAfterToggle = Database::fetchOne("SELECT is_active FROM branches WHERE id = ?", [$newBranchId]);
    check($newBranchId > 0 && $brAfterToggle && (int)$brAfterToggle['is_active'] === 0,
        'Admin can add a clinic branch and toggle its active status', 'Admin');

    $newDocId = User::createDoctor([
        'full_name'               => 'Dr. E2E Tester, DMD',
        'username'                => 'dr.e2etest',
        'password'                => 'password123',
        'email'                   => 'e2edoc@sdcdental.com',
        'phone'                   => '09170007777',
        'branch_id'               => $branchId,
        'license_no'              => 'PRC-E2E-99',
        'specialization'          => 'Prosthodontics',
        'default_commission_rate' => 30.00,
        'surgery_50'              => true,
    ]);
    $createdIds['new_dentist_id'] = $newDocId;
    $newDocRow = User::getDentistById($newDocId);
    $createdIds['new_doc_user_id'] = (int)($newDocRow['user_id'] ?? 0);
    $newDocSurgRate = Treatment::resolveCommissionRate($newDocId, 'Oral Surgery', null, ['treatment_name' => 'Extraction'], $newDocRow);
    check($newDocId > 0 && $newDocRow && $newDocSurgRate === 50.00,
        'Admin can register a new doctor with base rate and 50% Surgery/Extraction rule', 'Admin');

    // 15. Billing: Monthly Payment Plan, Separate Additional Fees, Carry-Over Balance & Discount Approval
    $planId = Invoice::createPaymentPlan([
        'patient_id'            => $patientId,
        'branch_id'             => $branchId,
        'plan_title'            => 'E2E Braces Plan',
        'total_contract_amount' => 30000.00,
        'down_payment'          => 5000.00,
        'total_months'          => 10,
        'created_by'            => $adminId,
    ]);
    $createdIds['plan_id'] = $planId;
    $planPayId = Invoice::recordPlanInstallment($planId, 2500.00, 'Cash', null, $adminId, 'Month 1');
    $createdIds['payment_ids'][] = $planPayId;
    $planAfter = Invoice::findPaymentPlanById($planId);

    $e2eTrtId = (int)Database::fetchValue("SELECT id FROM treatments WHERE is_active = 1 LIMIT 1");
    $addPerfId = Treatment::recordPerformedTreatment($clinicAptId, $e2eTrtId, $dentistId, 500.00, 40.0, 'Bracket loss fee', 'confirmed', $adminId, 0.00, 'additional');
    $createdIds['add_perf_id'] = $addPerfId;
    Invoice::syncFromAppointment($clinicAptId);
    $bd = Invoice::getFeeBreakdown($invoiceId);

    // Test Discount Request (pending -> approved)
    Invoice::requestDiscount($invoiceId, 'fixed', 200.00, 'Senior/Promo', $adminId, false);
    $invPend = Invoice::findById($invoiceId);
    Invoice::decideDiscount($invoiceId, 'approved', $adminId);
    $invAppr = Invoice::findById($invoiceId);

    check($planAfter && (float)$planAfter['remaining_balance'] === 22500.00 && (int)$planAfter['months_paid'] === 1
        && $bd['additional_billed'] === 500.00 && $bd['original_billed'] >= 2000.00
        && ($invPend['discount_status'] ?? '') === 'pending' && (float)$invPend['discount_amount'] === 0.00
        && ($invAppr['discount_status'] ?? '') === 'approved' && (float)$invAppr['discount_amount'] === 200.00,
        'Monthly payment plan, separate original/additional fees, and pending->approved discount math work cleanly', 'Billing');

    // 16. Portal: Misspelled Returning Client Duplicate Matching
    $ptRowForTypo = Patient::findById($patientId);
    $misspelledName = substr($ptRowForTypo['first_name'], 0, -1) . 'a ' . $ptRowForTypo['last_name'] . 's';
    $typoMatches = Patient::findPossibleMatches($misspelledName, '0917-000-9999', null);
    $foundSelf = false;
    foreach ($typoMatches as $tm) {
        if ((int)$tm['id'] === $patientId && str_contains($tm['match_reason'], 'Similar Name')) {
            $foundSelf = true;
            break;
        }
    }
    check($foundSelf, 'Fuzzy duplicate matcher detects misspelled returning guest name before creating duplicate patient', 'Portal');

    // 17. Reports: Successful Patients Count (Day / Week / Month / Year)
    $beforeStats = Report::getSuccessfulPatientsSummary($branchId);
    $beforeDocStats = Report::getSuccessfulPatientsSummary($branchId, $dentistId);
    $statAptId = Appointment::create([
        'branch_id'            => $branchId,
        'patient_id'           => $patientId,
        'preferred_dentist_id' => $dentistId,
        'assigned_dentist_id'  => $dentistId,
        'appointment_date'     => date('Y-m-d'),
        'appointment_time'     => '16:00:00',
        'dental_concern'       => 'E2E Successful Count Test',
        'source'               => 'walk_in',
        'status'               => 'confirmed',
        'created_by'           => $adminId,
    ]);
    Appointment::updateStatus($statAptId, STATUS_COMPLETED);
    $afterStats = Report::getSuccessfulPatientsSummary($branchId);
    $afterDocStats = Report::getSuccessfulPatientsSummary($branchId, $dentistId);
    Database::query("DELETE FROM appointments WHERE id = ?", [$statAptId]);
    check($afterStats['day'] === ($beforeStats['day'] + 1)
        && $afterStats['week'] === ($beforeStats['week'] + 1)
        && $afterStats['month'] === ($beforeStats['month'] + 1)
        && $afterStats['year'] === ($beforeStats['year'] + 1)
        && $afterDocStats['day'] === ($beforeDocStats['day'] + 1),
        'Successful Patients summary accurately counts completed visits across Day, Week, Month, and Year', 'Reports');

    // 18. Clinical Section 3: Doctor Notes, Assigned Assistant & Procedure Tool Prep Auto-Deduction
    $astUser = Database::fetchOne("SELECT id FROM users WHERE role = 'assistant' AND status = 'active' LIMIT 1");
    $astId = (int)($astUser['id'] ?? $adminId);
    Appointment::assignAssistant($clinicAptId, $astId);
    Appointment::saveDoctorNotes($clinicAptId, 'E2E Consultation Note: monitor tooth #36');
    $aptSec3 = Appointment::findById($clinicAptId);
    $tplTrtId = (int)Database::fetchValue("SELECT treatment_id FROM treatment_supply_templates LIMIT 1");
    $prepStockOk = true;
    if ($tplTrtId > 0) {
        $tplItems = Supply::getTemplatesByTreatment($tplTrtId);
        $autoItems = array_values(array_filter($tplItems, fn($x) => ($x['selection_mode'] ?? '') === 'auto_checked'));
        $expectedItems = !empty($autoItems) ? $autoItems : $tplItems;
        $beforeStocks = [];
        foreach ($expectedItems as $ti) {
            $beforeStocks[(int)$ti['supply_id']] = (int)$ti['current_stock'];
        }
        $prepLoggedIds = Supply::prepareProcedureTools($clinicAptId, $patientId, $tplTrtId, $astId);
        foreach ($expectedItems as $ti) {
            $sId = (int)$ti['supply_id'];
            if ((int)$ti['current_stock'] <= 0) continue;
            $afterSup = Supply::findById($sId);
            $expectedAfter = Supply::isConsumable($ti['item_type'] ?? 'Consumable')
                ? ($beforeStocks[$sId] - (int)$ti['default_qty'])
                : $beforeStocks[$sId];
            if ((int)$afterSup['current_stock'] !== $expectedAfter) {
                $prepStockOk = false;
            }
            Database::query("UPDATE supplies SET current_stock = ? WHERE id = ?", [$beforeStocks[$sId], $sId]);
        }
        Database::query("DELETE FROM patient_supply_usage WHERE appointment_id = ? AND notes LIKE 'Assistant-prepared tools%'", [$clinicAptId]);
    }
    check((int)($aptSec3['assigned_assistant_id'] ?? 0) === $astId
        && ($aptSec3['doctor_notes'] ?? '') === 'E2E Consultation Note: monitor tooth #36'
        && $prepStockOk,
        'Assigned Assistant, Doctor Consultation Notes, and procedure auto-prep deduct Consumables while keeping Instrument/Equipment counts intact', 'Clinical');

    // 19. Real PDF Catalog & Hybrid Auto-Fill Templates Verification
    $trtCount = (int)Database::fetchValue("SELECT COUNT(*) FROM treatments WHERE is_active = 1");
    $supCount = (int)Database::fetchValue("SELECT COUNT(*) FROM supplies WHERE is_active = 1");
    $tplGrouped = Supply::getAllTemplatesGrouped();
    $hasAutoAndChecklist = false;
    foreach ($tplGrouped as $g) {
        if (!empty($g['auto_checked']) && !empty($g['checklist_option'])) {
            $hasAutoAndChecklist = true;
            break;
        }
    }
    check($trtCount >= 65 && $supCount >= 230 && $hasAutoAndChecklist,
        "Real PDF treatments ({$trtCount}), Mother Inventory ({$supCount} items), and Auto-Fill + Checklist templates are loaded", 'Catalog');

    // 20. 2-Stage Supply Request Workflow (Front Desk/Dentist Request -> Assistant Fulfillment)
    $fdReqUserId = (int)($fdUser['id'] ?? $adminId);
    $consBeforeReq = (int)Supply::findById($createdIds['supply_id'])['current_stock'];
    $reqOut = Supply::createSupplyRequest(
        $clinicAptId,
        $patientId,
        [
            ['supply_id' => $createdIds['supply_id'], 'quantity_used' => 2],
            ['supply_id' => $toolId, 'quantity_used' => 1],
        ],
        $fdReqUserId,
        $performedId,
        'E2E 2-stage request test'
    );
    $consWhilePending = (int)Supply::findById($createdIds['supply_id'])['current_stock'];
    $pendingQueue = Supply::getPendingSupplyRequests($branchId);
    $foundInQueue = false;
    foreach ($pendingQueue as $pq) {
        if ((int)$pq['id'] === $clinicAptId) {
            $foundInQueue = true;
            break;
        }
    }
    $fulfillRes = Supply::fulfillSupplyRequests($clinicAptId, $reqOut['usage_ids'], [], $astId);
    $consAfterFulfill = (int)Supply::findById($createdIds['supply_id'])['current_stock'];
    $toolAfterFulfill = (int)Supply::findById($toolId)['current_stock'];
    $returnedAllCount = Supply::markAllReturnedByAppointment($clinicAptId, $astId);
    $consStatusAfterRetAll = Database::fetchValue("SELECT status FROM patient_supply_usage WHERE appointment_id = ? AND supply_id = ? AND notes = 'E2E 2-stage request test'", [$clinicAptId, $createdIds['supply_id']]);
    $toolStatusAfterRetAll = Database::fetchValue("SELECT status FROM patient_supply_usage WHERE appointment_id = ? AND supply_id = ? AND notes = 'E2E 2-stage request test'", [$clinicAptId, $toolId]);
    Database::query("DELETE FROM patient_supply_usage WHERE appointment_id = ? AND notes = 'E2E 2-stage request test'", [$clinicAptId]);
    Database::query("UPDATE supplies SET current_stock = ? WHERE id = ?", [$consBeforeReq, $createdIds['supply_id']]);
    check($consWhilePending === $consBeforeReq
        && $foundInQueue
        && $fulfillRes['consumables_deducted'] === 1
        && $fulfillRes['equipment_checked_out'] === 1
        && $consAfterFulfill === ($consBeforeReq - 2)
        && $toolAfterFulfill === $toolOrigStock
        && $returnedAllCount === 1
        && $consStatusAfterRetAll === 'issued'
        && $toolStatusAfterRetAll === 'returned',
        '2-stage Supply Request holds stock while pending, fulfills Consumables vs Equipment, and Mark All Returned updates Equipment only', 'Inventory');

    // 19. Expenses Section 4: Daily/Weekly/Monthly/Annual Summary & Monthly Rent Tracking
    $beforeExpSum = Expense::getPeriodSummary($branchId);
    $rentExpId = Expense::create([
        'branch_id'      => $branchId,
        'category'       => 'rent',
        'title'          => 'E2E Monthly Clinic Rent',
        'amount'         => 15000.00,
        'payment_method' => 'Online',
        'expense_date'   => date('Y-m-d'),
        'recorded_by'    => $adminId,
    ]);
    $afterExpSum = Expense::getPeriodSummary($branchId);
    Expense::delete($rentExpId);
    check(round($afterExpSum['day'] - $beforeExpSum['day'], 2) === 15000.00
        && round($afterExpSum['week'] - $beforeExpSum['week'], 2) === 15000.00
        && round($afterExpSum['month'] - $beforeExpSum['month'], 2) === 15000.00
        && round($afterExpSum['year'] - $beforeExpSum['year'], 2) === 15000.00
        && round($afterExpSum['month_rent'] - $beforeExpSum['month_rent'], 2) === 15000.00,
        'Expenses track Daily, Weekly, Monthly, Annual totals and Monthly Rent accurately', 'Expenses');

    // 20. Commissions Section 5: Awaiting Payment -> To Release on Full Payment -> Admin Approved
    $relAptId = Appointment::create([
        'branch_id' => $branchId, 'patient_id' => $patientId, 'preferred_dentist_id' => $dentistId,
        'assigned_dentist_id' => $dentistId, 'appointment_date' => date('Y-m-d'), 'appointment_time' => '17:00:00',
        'dental_concern' => 'E2E Auto Release Test', 'source' => 'walk_in', 'status' => 'completed', 'created_by' => $adminId
    ]);
    $relPerfId = Treatment::recordPerformedTreatment($relAptId, $treatmentId, $dentistId, 1000.00, 35.50, 'Manual 35.5%', 'awaiting_payment', null, 0.00, 'original');
    $relInvId = Invoice::syncFromAppointment($relAptId);
    $relBefore = Database::fetchOne("SELECT commission_status, commission_rate, dentist_commission_amount FROM appointment_treatments WHERE id = ?", [$relPerfId]);
    $relPayId = Invoice::recordPayment($relInvId, 1000.00, 'Cash', null, $adminId, 'Full settle');
    $relAfter = Database::fetchOne("SELECT commission_status FROM appointment_treatments WHERE id = ?", [$relPerfId]);
    Treatment::confirmCommissionSplit($relPerfId, null, $adminId);
    $relApproved = Database::fetchOne("SELECT commission_status FROM appointment_treatments WHERE id = ?", [$relPerfId]);
    Database::query("DELETE FROM payments WHERE id = ?", [$relPayId]);
    Database::query("DELETE FROM billing_invoices WHERE id = ?", [$relInvId]);
    Database::query("DELETE FROM appointment_treatments WHERE id = ?", [$relPerfId]);
    Database::query("DELETE FROM appointments WHERE id = ?", [$relAptId]);
    check(($relBefore['commission_status'] ?? '') === 'awaiting_payment'
        && (float)($relBefore['commission_rate'] ?? 0) === 35.50
        && (float)($relBefore['dentist_commission_amount'] ?? 0) === 355.00
        && ($relAfter['commission_status'] ?? '') === 'to_release'
        && ($relApproved['commission_status'] ?? '') === 'approved',
        'Manual decimal commission % stays awaiting_payment until full payment, unlocks to to_release, and becomes approved on Admin approval', 'Commissions');

    // 21. Dynamic Inventory Manage Modal CRUD (Restock, Remove Damaged, Negative Stock Guard, Edit Item & Safe Delete)
    $crudTempId = Supply::create([
        'item_code'       => 'E2E-CRUD-1',
        'item_name'       => 'E2E Disposable Syringe',
        'category'        => 'General',
        'item_type'       => 'Consumable',
        'is_perishable'   => 1,
        'unit_of_measure' => 'piece',
        'current_stock'   => 10,
        'reorder_level'   => 3,
    ]);
    $restockRes = Supply::adjustStock($crudTempId, 15);
    $damageRes = Supply::adjustStock($crudTempId, -4);
    $negBlocked = false;
    try {
        Supply::adjustStock($crudTempId, -999);
    } catch (Throwable $negEx) {
        $negBlocked = true;
    }
    Supply::updateItem($crudTempId, [
        'item_code'       => 'E2E-CRUD-1B',
        'item_name'       => 'E2E Stainless Forcep Revised',
        'category'        => 'Extraction Forceps',
        'item_type'       => 'Instrument',
        'is_perishable'   => 1,
        'unit_of_measure' => 'piece',
        'current_stock'   => 5,
        'reorder_level'   => 1,
    ]);
    $editedCrud = Supply::findById($crudTempId);
    $hardDelOutcome = Supply::removeItem($crudTempId);
    $afterHardDel = Supply::findById($crudTempId);

    // Safe archive when item already has patient usage history
    $linkedSupId = Supply::create([
        'item_code'       => 'E2E-CRUD-2',
        'item_name'       => 'E2E Used Equipment Item',
        'category'        => 'Clinic Equipment',
        'item_type'       => 'Equipment',
        'is_perishable'   => 0,
        'unit_of_measure' => 'unit',
        'current_stock'   => 2,
        'reorder_level'   => 1,
    ]);
    $createdIds['crud_linked_id'] = $linkedSupId;
    $linkedUsageId = Supply::recordPatientUsage($clinicAptId, $patientId, $linkedSupId, 1, $adminId, 'E2E CRUD FK check');
    $createdIds['crud_usage_id'] = $linkedUsageId;
    $softOutcome = Supply::removeItem($linkedSupId);
    $activeIds = array_column(Supply::getAll(), 'id');

    $invViewClean = file_get_contents(__DIR__ . '/../views/inventory/index.php');
    check($restockRes['stock_after'] === 25
        && $damageRes['stock_after'] === 21
        && $negBlocked
        && $editedCrud['item_code'] === 'E2E-CRUD-1B'
        && $editedCrud['item_type'] === 'Instrument'
        && (int)$editedCrud['is_perishable'] === 0
        && $hardDelOutcome === 'deleted'
        && $afterHardDel === null
        && $softOutcome === 'archived'
        && !in_array($linkedSupId, $activeIds, false)
        && !str_contains($invViewClean, 'Unit Cost')
        && !str_contains($invViewClean, 'editCostModal')
        && !str_contains($invViewClean, 'Old:')
        && str_contains($invViewClean, 'manageItemModal'),
        'Inventory modal supports restock, damaged deduction, negative stock guard, item editing, safe delete/archive, and omits unit cost & old/new indicators', 'Inventory');

    // 20. Individual Unit Verification & Dual Classification Option ('Consumable_Perishable' vs Non-Perishable)
    $remainingPackCons = (int)Database::fetchValue("SELECT COUNT(*) FROM supplies WHERE item_type = 'Consumable' AND unit_of_measure = 'pack'");
    $kFileUnit = Database::fetchValue("SELECT unit_of_measure FROM supplies WHERE item_code = 'SUP-146'");
    $dualId = Supply::create([
        'item_code'       => 'E2E-DUAL-1',
        'item_name'       => 'E2E Perishable Gel',
        'category'        => 'Restorative',
        'item_type'       => 'Consumable_Perishable',
        'unit_of_measure' => 'dose',
        'current_stock'   => 10,
        'reorder_level'   => 3,
    ]);
    $dualCreated = Supply::findById($dualId);
    $perishableIds = array_column(Supply::getAll('Perishable'), 'id');
    Supply::updateItem($dualId, [
        'item_code'       => 'E2E-DUAL-1',
        'item_name'       => 'E2E Non-Perishable Polish Wheel',
        'category'        => 'Burs & Polishers',
        'item_type'       => 'Consumable',
        'unit_of_measure' => 'piece',
        'current_stock'   => 10,
        'reorder_level'   => 3,
    ]);
    $dualSwitched = Supply::findById($dualId);
    Supply::removeItem($dualId);
    check($remainingPackCons === 0
        && $kFileUnit === 'piece'
        && str_contains($invViewClean, 'mgPackChk')
        && $dualCreated['item_type'] === 'Consumable'
        && (int)$dualCreated['is_perishable'] === 1
        && in_array($dualId, $perishableIds, false)
        && $dualSwitched['item_type'] === 'Consumable'
        && (int)$dualSwitched['is_perishable'] === 0
        && str_contains($invViewClean, 'Consumable_Perishable')
        && str_contains($invViewClean, 'mgPerishableBadge'),
        'Pack units converted to piece, dual Consumable & Perishable option sets/filters properly, and modal header shows Perishable badge', 'Inventory');

    // 18. Dynamic Monthly Toggle, Advance Payment Deduction & Next-Month Receipt Details
    $toggledOn = Treatment::toggleMonthly($treatmentId);
    $toggledOff = Treatment::toggleMonthly($treatmentId);
    $advPlanId = Invoice::createPaymentPlan([
        'patient_id'            => $patientId,
        'branch_id'             => $branchId,
        'plan_title'            => 'E2E Dynamic Monthly Braces Plan',
        'total_contract_amount' => 30000.00,
        'down_payment'          => 6000.00,
        'monthly_installment'   => 2000.00,
        'total_months'          => 12,
        'start_date'            => date('Y-m-d'),
        'created_by'            => $adminId,
    ]);
    $advPayId = Invoice::recordPlanInstallment($advPlanId, 3000.00, 'Cash', null, $adminId, 'E2E advance payment');
    $advPlanAfter = Invoice::findPaymentPlanById($advPlanId);
    $advSched = Invoice::getPlanScheduleSummary($advPlanAfter);
    $advReceipt = Invoice::getReceiptDetails($advPayId);
    $runningBal = Invoice::getPatientRunningBalance($patientId);
    Database::query("DELETE FROM payments WHERE id = ?", [$advPayId]);
    Database::query("DELETE FROM patient_payment_plans WHERE id = ?", [$advPlanId]);
    check($toggledOff === 0 && $toggledOn === 1
        && (int)$advPlanAfter['months_paid'] === 1
        && (float)$advPlanAfter['advance_credit'] === 1000.00
        && (float)$advSched['next_due_amount'] === 1000.00
        && (float)($advReceipt['plan_next_due_amount'] ?? 0) === 1000.00
        && !empty($advReceipt['plan_next_due_date'])
        && (float)$advPlanAfter['remaining_balance'] === 21000.00
        && (float)$runningBal['total_plan_balance'] >= 21000.00,
        'Dynamic allows_monthly toggle, advance credit auto-deduction (₱1,000 next due), receipt next-due schedule, and continuous running balance work cleanly', 'Billing');

    // 19. Returning Patient Previous Doctor's Notes Surfaced on Approval
    Appointment::saveDoctorNotes($clinicAptId, 'Follow-up next visit: check healing & bracket alignment');
    $followUpAptId = Appointment::create([
        'branch_id'            => $branchId,
        'patient_id'           => $patientId,
        'preferred_dentist_id' => $dentistId,
        'assigned_dentist_id'  => $dentistId,
        'appointment_date'     => date('Y-m-d', strtotime('+7 days')),
        'appointment_time'     => '10:00:00',
        'dental_concern'       => 'Follow-up check',
        'source'               => 'online_portal',
        'status'               => 'pending_confirmation',
        'created_by'           => $adminId,
    ]);
    $prevNotesList = Appointment::getPreviousDoctorNotes($patientId, $followUpAptId);
    Database::query("DELETE FROM appointments WHERE id = ?", [$followUpAptId]);
    check(count($prevNotesList) >= 1 && str_contains($prevNotesList[0]['doctor_notes'], 'check healing & bracket alignment'),
        'Returning patient previous doctor consultation notes surface on new pending_confirmation appointment', 'Appointments');

} catch (Throwable $e) {
    check(false, 'Unexpected exception during E2E execution: ' . $e->getMessage(), 'Exception');
} finally {
    // Cleanup temporary E2E records
    if (!empty($createdIds['crud_usage_id'])) {
        Database::query("DELETE FROM patient_supply_usage WHERE id = ?", [$createdIds['crud_usage_id']]);
    }
    if (!empty($createdIds['crud_linked_id'])) {
        Database::query("DELETE FROM supplies WHERE id = ?", [$createdIds['crud_linked_id']]);
    }
    if (!empty($createdIds['notif_ids'])) {
        foreach ($createdIds['notif_ids'] as $nid) {
            Database::query("DELETE FROM notifications WHERE id = ?", [$nid]);
        }
    }
    if (!empty($createdIds['usage_id'])) {
        Database::query("DELETE FROM patient_supply_usage WHERE id = ?", [$createdIds['usage_id']]);
    }
    if (!empty($createdIds['supply_id']) && $createdIds['supply_orig'] !== null) {
        Database::query("UPDATE supplies SET current_stock = ? WHERE id = ?", [$createdIds['supply_orig'], $createdIds['supply_id']]);
    }
    if (!empty($createdIds['expense_id'])) {
        Expense::delete($createdIds['expense_id']);
    }
    foreach ($createdIds['payment_ids'] as $pid) {
        Database::query("DELETE FROM payments WHERE id = ?", [$pid]);
    }
    if (!empty($createdIds['invoice_id'])) {
        Database::query("DELETE FROM billing_invoices WHERE id = ?", [$createdIds['invoice_id']]);
    }
    if (!empty($createdIds['performed_id'])) {
        Database::query("DELETE FROM appointment_treatments WHERE id = ?", [$createdIds['performed_id']]);
    }
    if (!empty($createdIds['clinic_apt_id'])) {
        Database::query("DELETE FROM appointments WHERE id = ?", [$createdIds['clinic_apt_id']]);
    }
    if (!empty($createdIds['online_apt_id'])) {
        Database::query("DELETE FROM appointments WHERE id = ?", [$createdIds['online_apt_id']]);
    }
    if (!empty($createdIds['patient_id'])) {
        Database::query("DELETE FROM patients WHERE id = ?", [$createdIds['patient_id']]);
    }
    if (!empty($createdIds['proposed_trt_id'])) {
        Database::query("DELETE FROM treatments WHERE id = ?", [$createdIds['proposed_trt_id']]);
    }
    if (!empty($createdIds['lab_perf_id'])) {
        Database::query("DELETE FROM appointment_treatments WHERE id = ?", [$createdIds['lab_perf_id']]);
    }
    if (!empty($createdIds['add_perf_id'])) {
        Database::query("DELETE FROM appointment_treatments WHERE id = ?", [$createdIds['add_perf_id']]);
    }
    if (!empty($createdIds['plan_id'])) {
        Database::query("DELETE FROM patient_payment_plans WHERE id = ?", [$createdIds['plan_id']]);
    }
    if (!empty($createdIds['stale_pat_id'])) {
        Database::query("DELETE FROM patients WHERE id = ?", [$createdIds['stale_pat_id']]);
    }
    if (!empty($createdIds['tool_supply_id'])) {
        Database::query("DELETE FROM supplies WHERE id = ?", [$createdIds['tool_supply_id']]);
    }
    if (!empty($createdIds['new_dentist_id'])) {
        Database::query("DELETE FROM dentist_commission_rules WHERE dentist_id = ?", [$createdIds['new_dentist_id']]);
        Database::query("DELETE FROM dentists WHERE id = ?", [$createdIds['new_dentist_id']]);
    }
    if (!empty($createdIds['new_doc_user_id'])) {
        Database::query("DELETE FROM users WHERE id = ?", [$createdIds['new_doc_user_id']]);
    }
    if (!empty($createdIds['new_branch_id'])) {
        Database::query("DELETE FROM branches WHERE id = ?", [$createdIds['new_branch_id']]);
    }
}

echo "\n=================================================================\n";
echo "FINAL E2E SUMMARY: $passed Passed, $failed Failed\n";
echo "=================================================================\n";

exit($failed > 0 ? 1 : 0);
