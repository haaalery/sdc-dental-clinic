<?php
$pageTitle = 'Appointment: ' . htmlspecialchars($appointment['appointment_code']);
require_once __DIR__ . '/../layouts/header.php';
$userRole = Session::role();
$currentUser = Session::user();
$isAdmin = ($userRole === 'admin');
$isDoctor = ($userRole === 'dentist');
$isGuestOnly = empty($appointment['patient_id']);
$isVisitCompleted = (($appointment['status'] ?? '') === STATUS_COMPLETED);
$isVisitCancelled = (($appointment['status'] ?? '') === STATUS_CANCELLED);
$isVisitLocked = ($isVisitCompleted || $isVisitCancelled);
$lockLabel = $isVisitCancelled ? 'Visit Cancelled (Locked)' : 'Visit Completed (Locked)';
$deliveryReadiness = Supply::checkDeliveryReadiness((int)$appointment['id']);

$defaultDentistId = ($isDoctor && !empty($currentUser['dentist_id'])) 
    ? (int)$currentUser['dentist_id'] 
    : (int)($appointment['assigned_dentist_id'] ?? 1);
$defaultDentistName = $isDoctor 
    ? ($currentUser['full_name'] ?? 'Attending Clinician')
    : ($appointment['assigned_dentist_name'] ?? 'Attending Dentist');

// Check if any performed treatments are 'to_release' (paid in full, awaiting Admin approval)
$hasPendingSplits = false;
foreach ($performedTreatments as $ptItem) {
    if (($ptItem['commission_status'] ?? 'awaiting_payment') === 'to_release') {
        $hasPendingSplits = true;
        break;
    }
}

$middleInitStr = !empty($appointment['middle_initial']) ? ' ' . $appointment['middle_initial'] : '';
$patientName = $appointment['patient_id'] 
    ? trim($appointment['first_name'] . $middleInitStr . ' ' . $appointment['last_name']) 
    : ($appointment['guest_name'] . ' (Online Guest)');

// Prepare parsed guest name for quick registration (prefer exact stored booking fields)
if (!empty($appointment['guest_first_name']) || !empty($appointment['guest_last_name'])) {
    $guestFirst = trim((string)($appointment['guest_first_name'] ?? ''));
    $guestMi    = trim((string)($appointment['guest_middle_initial'] ?? ''));
    $guestLast  = trim((string)($appointment['guest_last_name'] ?? ''));
} else {
    $guestParts = preg_split('/\s+/', trim($appointment['guest_name'] ?? ''));
    $guestFirst = $guestParts[0] ?? '';
    $guestMi = '';
    $guestLast = '';
    if (count($guestParts) === 2) {
        $guestLast = $guestParts[1];
    } elseif (count($guestParts) >= 3) {
        // Scan middle tokens for a 1-2 char / dotted Middle Initial (handles 2-word first names like "Kitt Harley B Sy")
        $miIdx = null;
        for ($idx = 1; $idx < count($guestParts) - 1; $idx++) {
            $tok = $guestParts[$idx];
            if (strlen(rtrim($tok, '.')) === 1 || str_ends_with($tok, '.')) {
                $miIdx = $idx;
                break;
            }
        }
        if ($miIdx !== null) {
            $guestFirst = implode(' ', array_slice($guestParts, 0, $miIdx));
            $guestMi    = $guestParts[$miIdx];
            $guestLast  = implode(' ', array_slice($guestParts, $miIdx + 1));
        } else {
            $guestLast = implode(' ', array_slice($guestParts, 1));
        }
    }
}
$guestEmail = trim((string)($appointment['guest_email'] ?? ''));
?>

<!-- Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <div class="flex items-center space-x-3">
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight"><?= htmlspecialchars($appointment['appointment_code']) ?></h2>
            <?php
            $aptDotMap = [
                'pending_confirmation' => 'bg-amber-500',
                'confirmed'            => 'bg-blue-500',
                'in_progress'          => 'bg-violet-500',
                'completed'            => 'bg-emerald-500',
                'cancelled'            => 'bg-rose-500',
                'no_show'              => 'bg-slate-400',
            ];
            $aptDot = $aptDotMap[$appointment['status']] ?? 'bg-slate-400';
            ?>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white border border-slate-200 text-xs font-semibold text-slate-700 capitalize shadow-2xs">
                <span class="w-1.5 h-1.5 rounded-full <?= $aptDot ?>"></span>
                <span><?= str_replace('_', ' ', $appointment['status']) ?></span>
            </span>
        </div>
        <p class="text-xs text-slate-500 mt-1">
            <?= htmlspecialchars($appointment['branch_name'] ?? 'Main Clinic') ?> • <?= date('l, F j, Y', strtotime($appointment['appointment_date'])) ?> at <?= date('h:i A', strtotime($appointment['appointment_time'])) ?>
        </p>
    </div>

    <!-- Quick Status Action Buttons -->
    <div class="flex items-center space-x-2">
        <?php if ($appointment['status'] === STATUS_PENDING && in_array($userRole, ['admin', 'front_desk'])): ?>
            <a href="<?= BASE_URL ?>/index.php?page=appointment_status&id=<?= $appointment['id'] ?>&status=<?= STATUS_CONFIRMED ?>" 
               class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                Confirm Appointment
            </a>
        <?php endif; ?>

        <?php if ($appointment['status'] === STATUS_CONFIRMED && in_array($userRole, ['dentist', 'admin'])): ?>
            <?php if (!empty($deliveryReadiness['ready'])): ?>
                <a href="<?= BASE_URL ?>/index.php?page=appointment_status&id=<?= $appointment['id'] ?>&status=<?= STATUS_IN_PROGRESS ?>" 
                   class="px-3.5 py-2 bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                    Mark In-Progress
                </a>
            <?php else: ?>
                <button type="button" disabled
                        title="<?= !empty($deliveryReadiness['pending_count']) ? 'Pending supply/tool requests must be fulfilled & delivered by the Assistant first.' : 'Needed materials/tools must be delivered to the dentist\'s table by the Assistant first.' ?>"
                        class="px-3.5 py-2 bg-slate-200 text-slate-500 text-xs font-semibold rounded-xl cursor-not-allowed inline-flex items-center gap-1.5">
                    <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                    <span><?= !empty($deliveryReadiness['pending_count']) ? 'Mark In-Progress (Awaiting Assistant Delivery)' : 'Mark In-Progress (Tools Not Yet Delivered)' ?></span>
                </button>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($appointment['status'] === STATUS_IN_PROGRESS && in_array($userRole, ['dentist', 'admin'])): ?>
            <a href="<?= BASE_URL ?>/index.php?page=appointment_status&id=<?= $appointment['id'] ?>&status=<?= STATUS_COMPLETED ?>" 
               class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                Complete Visit
            </a>
        <?php endif; ?>

        <?php if (in_array($appointment['status'], [STATUS_PENDING, STATUS_CONFIRMED], true) && in_array($userRole, ['admin', 'front_desk'])): ?>
            <a href="<?= BASE_URL ?>/index.php?page=appointment_status&id=<?= $appointment['id'] ?>&status=<?= STATUS_CANCELLED ?>" 
               onclick="return confirm('Cancel this appointment? Pending supply requests for this visit will also be cancelled.');"
               class="px-3.5 py-2 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-semibold rounded-xl shadow-xs transition">
                Cancel Appointment
            </a>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/index.php?page=appointments" class="px-3.5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold rounded-xl transition">
            Back
        </a>
    </div>
</div>

<!-- Guided Workflow Stepper & Next-Step Cue -->
<?php
$step1Done = !empty($appointment['patient_id']);
$step2Done = !empty($appointment['assigned_dentist_id']) && in_array($appointment['status'], [STATUS_CONFIRMED, STATUS_IN_PROGRESS, STATUS_COMPLETED], true);
$step3Done = ($appointment['status'] === STATUS_COMPLETED) && !empty($performedTreatments);
$step4Done = ($invoice && ($invoice['payment_status'] ?? '') === 'paid');

$nextCue = 'Appointment completed and settled.';
$nextActionHtml = '';
if (!$step1Done) {
    $nextCue = 'Register this Online Guest as a Permanent Patient before confirming.';
} elseif (empty($appointment['assigned_dentist_id'])) {
    $nextCue = 'Assign an Attending Dentist, then click Confirm Appointment.';
} elseif ($appointment['status'] === STATUS_PENDING) {
    $nextCue = 'Front Desk: Click Confirm Appointment once patient schedule & contract are ready.';
} elseif ($appointment['status'] === STATUS_CONFIRMED) {
    $nextCue = 'Dentist: Review pre-op materials if needed, then click Mark In-Progress when patient is seated.';
} elseif ($appointment['status'] === STATUS_IN_PROGRESS) {
    $nextCue = 'Dentist: Record Clinical Treatments Performed, then click Complete Visit.';
} elseif ($appointment['status'] === STATUS_COMPLETED && (!$invoice || ($invoice['payment_status'] ?? '') !== 'paid')) {
    $nextCue = 'Front Desk: Proceed to Invoice to collect payment, apply discounts, or issue Official Receipt.';
    if ($invoice) {
        $nextActionHtml = '<a href="' . BASE_URL . '/index.php?page=invoice_view&id=' . (int)$invoice['id'] . '" class="px-3 py-1 bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-semibold rounded-lg whitespace-nowrap transition">Go to Invoice &rarr;</a>';
    }
}
?>
<div class="mb-6 bg-white rounded-xl border border-slate-200 shadow-xs px-4 py-3 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 text-xs">
    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
        <span class="inline-flex items-center gap-1.5 font-semibold <?= $step1Done ? 'text-emerald-700' : 'text-slate-900' ?>">
            <span class="w-4 h-4 rounded-full text-[10px] font-bold flex items-center justify-center <?= $step1Done ? 'bg-emerald-600 text-white' : 'bg-slate-900 text-white' ?>"><?= $step1Done ? '✓' : '1' ?></span>
            Patient Intake
        </span>
        <span class="text-slate-300">&rarr;</span>
        <span class="inline-flex items-center gap-1.5 font-semibold <?= $step2Done ? 'text-emerald-700' : ($step1Done ? 'text-slate-900' : 'text-slate-400') ?>">
            <span class="w-4 h-4 rounded-full text-[10px] font-bold flex items-center justify-center <?= $step2Done ? 'bg-emerald-600 text-white' : ($step1Done ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-500') ?>"><?= $step2Done ? '✓' : '2' ?></span>
            Assign &amp; Confirm
        </span>
        <span class="text-slate-300">&rarr;</span>
        <span class="inline-flex items-center gap-1.5 font-semibold <?= $step3Done ? 'text-emerald-700' : ($step2Done ? 'text-slate-900' : 'text-slate-400') ?>">
            <span class="w-4 h-4 rounded-full text-[10px] font-bold flex items-center justify-center <?= $step3Done ? 'bg-emerald-600 text-white' : ($step2Done ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-500') ?>"><?= $step3Done ? '✓' : '3' ?></span>
            Procedure &amp; Complete
        </span>
        <span class="text-slate-300">&rarr;</span>
        <span class="inline-flex items-center gap-1.5 font-semibold <?= $step4Done ? 'text-emerald-700' : ($step3Done ? 'text-slate-900' : 'text-slate-400') ?>">
            <span class="w-4 h-4 rounded-full text-[10px] font-bold flex items-center justify-center <?= $step4Done ? 'bg-emerald-600 text-white' : ($step3Done ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-500') ?>"><?= $step4Done ? '✓' : '4' ?></span>
            Billing &amp; Receipt
        </span>
    </div>
    <div class="flex items-center justify-between lg:justify-end gap-3 pt-2 lg:pt-0 border-t lg:border-t-0 border-slate-100">
        <span class="text-[11px] text-slate-600"><strong class="text-slate-900">Next:</strong> <?= htmlspecialchars($nextCue) ?></span>
        <?= $nextActionHtml ?>
    </div>
</div>

<?php if (!empty($previousDoctorNotes)): ?>
    <div class="mb-6 bg-white border border-slate-200 rounded-2xl p-4 shadow-xs">
        <div class="flex items-center justify-between gap-2 mb-2.5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-amber-900 flex items-center space-x-2">
                <i data-lucide="file-text" class="w-4 h-4 text-amber-600"></i>
                <span>Previous Doctor&rsquo;s Notes (Returning Patient Follow-Up)</span>
            </h3>
            <span class="text-[10px] font-mono font-semibold text-amber-700 bg-white border border-amber-200 px-2 py-0.5 rounded">
                <?= count($previousDoctorNotes) ?> prior note<?= count($previousDoctorNotes) > 1 ? 's' : '' ?>
            </span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-<?= min(3, count($previousDoctorNotes)) ?> gap-3">
            <?php foreach ($previousDoctorNotes as $pNote): ?>
                <div class="p-3 bg-white border border-amber-200/80 rounded-xl text-xs space-y-1">
                    <div class="flex items-center justify-between text-[10px] font-mono text-slate-500">
                        <span><?= htmlspecialchars($pNote['appointment_code']) ?> &middot; <?= date('M d, Y', strtotime($pNote['appointment_date'])) ?></span>
                        <?php if (!empty($pNote['dentist_name'])): ?>
                            <span class="font-semibold text-teal-700"><?= htmlspecialchars((stripos(trim($pNote['dentist_name']), 'Dr.') === 0 ? '' : 'Dr. ') . $pNote['dentist_name']) ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="text-slate-800 leading-relaxed whitespace-pre-line"><?= htmlspecialchars($pNote['doctor_notes']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Left Column: Patient & Dentist Info -->
    <div class="space-y-6">
        <!-- Patient Profile Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3 flex items-center space-x-2">
                <i data-lucide="user" class="w-4 h-4 text-teal-600"></i>
                <span>Patient Profile</span>
            </h3>

            <div>
                <h4 class="text-base font-bold text-slate-900"><?= htmlspecialchars($patientName) ?></h4>
                <p class="text-xs text-slate-500 mt-0.5">Contact: <?= htmlspecialchars($appointment['patient_phone'] ?: $appointment['guest_phone']) ?></p>
                <?php if (!empty($appointment['occupation'])): ?>
                    <p class="text-xs text-slate-600 mt-1"><strong class="text-slate-700">Occupation:</strong> <?= htmlspecialchars($appointment['occupation']) ?></p>
                <?php endif; ?>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100">
                <span class="text-xs font-bold text-slate-600 block mb-1">Chief Dental Concern:</span>
                <p class="text-xs text-slate-700 bg-slate-50 p-2.5 rounded-xl border border-slate-200/60">
                    <?= nl2br(htmlspecialchars($appointment['dental_concern'])) ?>
                </p>
            </div>

            <?php if ($appointment['patient_id']): ?>
                <div class="mt-4">
                    <a href="<?= BASE_URL ?>/index.php?page=patient_view&id=<?= $appointment['patient_id'] ?>" 
                       class="text-xs text-teal-600 hover:text-teal-700 font-semibold inline-flex items-center space-x-1">
                        <span>View Full Clinical Record & X-Rays</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            <?php else: ?>
                <div class="mt-4 space-y-3">
                    <?php if (!empty($possibleMatches)): ?>
                        <div class="p-3 bg-white border border-slate-200 rounded-xl text-xs space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">Possible Existing Patient Match Found</span>
                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Avoid Duplicate</span>
                            </div>
                            <p class="text-[11px] text-slate-500">This booking matches an existing permanent record (by ID, phone, or similar/misspelled name):</p>
                            <div class="space-y-1.5">
                                <?php foreach ($possibleMatches as $pm): ?>
                                    <div class="p-2 bg-slate-50 border border-slate-200 rounded-lg flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <span class="font-bold text-slate-900 block truncate"><?= htmlspecialchars($pm['full_name']) ?></span>
                                            <span class="text-[10px] font-mono text-slate-500 block">
                                                <?= htmlspecialchars($pm['patient_code']) ?> • <?= htmlspecialchars($pm['phone']) ?>
                                            </span>
                                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-semibold">
                                                <?= htmlspecialchars($pm['match_reason']) ?>
                                            </span>
                                            <?php if (!empty($pm['match_details'])): ?>
                                                <div class="mt-1 space-y-0.5 text-[10px] text-slate-600">
                                                    <?php foreach ($pm['match_details'] as $md): ?>
                                                        <span class="block">&bull; Basis: <?= htmlspecialchars($md) ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <form action="<?= BASE_URL ?>/index.php?page=appointment_link_existing" method="POST" class="shrink-0">
                                            <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                            <input type="hidden" name="patient_id" value="<?= (int)$pm['id'] ?>">
                                            <button type="submit" class="px-2.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-semibold rounded-lg transition cursor-pointer">
                                                Link Patient
                                            </button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 space-y-2">
                        <div>
                            <strong>Online Guest Booking.</strong>
                            <?php if (!empty($appointment['notes']) && stripos($appointment['notes'], 'Returning Patient') !== false): ?>
                                <span class="block text-[11px] text-amber-900 mt-0.5"><?= htmlspecialchars($appointment['notes']) ?></span>
                            <?php endif; ?>
                            <a href="<?= BASE_URL ?>/index.php?page=patient_create&first_name=<?= urlencode($guestFirst) ?>&middle_initial=<?= urlencode($guestMi) ?>&last_name=<?= urlencode($guestLast) ?>&phone=<?= urlencode($appointment['guest_phone']) ?>&email=<?= urlencode($guestEmail) ?>&link_appointment_id=<?= $appointment['id'] ?>" 
                               class="font-bold underline block mt-1">Register as New Permanent Patient &rarr;</a>
                        </div>

                        <?php if (!empty($allPatientsForLink)): ?>
                            <form action="<?= BASE_URL ?>/index.php?page=appointment_link_existing" method="POST" class="pt-2 border-t border-amber-200/80 flex items-center gap-1.5">
                                <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                <select name="patient_id" required class="flex-1 p-1.5 bg-white border border-amber-200 rounded-lg text-[11px] text-slate-800">
                                    <option value="">-- Or link to existing patient --</option>
                                    <?php foreach ($allPatientsForLink as $ap): ?>
                                        <option value="<?= (int)$ap['id'] ?>">
                                            <?= htmlspecialchars($ap['patient_code'] . ' — ' . $ap['first_name'] . ' ' . $ap['last_name'] . ' (' . $ap['phone'] . ')') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="px-2.5 py-1.5 bg-amber-900 hover:bg-slate-900 text-white text-[11px] font-semibold rounded-lg shrink-0 cursor-pointer">
                                    Link
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Dentist & Assistant Assignment Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3 flex items-center space-x-2">
                <i data-lucide="stethoscope" class="w-4 h-4 text-teal-600"></i>
                <span>Dentist &amp; Assistant Assignment</span>
            </h3>

            <div class="space-y-3 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-[11px] text-slate-500 font-bold uppercase block">Preferred Dentist</span>
                    <span class="font-semibold text-slate-800 text-sm">
                        <?= !empty($appointment['preferred_dentist_name']) ? htmlspecialchars((stripos(trim($appointment['preferred_dentist_name']), 'Dr.') === 0 ? '' : 'Dr. ') . $appointment['preferred_dentist_name']) : 'No specific preference' ?>
                    </span>
                </div>

                <div class="p-3 rounded-xl bg-teal-50 border border-teal-200">
                    <span class="text-[11px] text-teal-700 font-bold uppercase block">Attending Dentist</span>
                    <span class="font-bold text-teal-900 text-sm">
                        <?php $asgnDoc = $appointment['assigned_dentist_name'] ?? 'Not Yet Assigned'; ?>
                        <?= htmlspecialchars((stripos(trim($asgnDoc), 'Dr.') === 0 || $asgnDoc === 'Not Yet Assigned' ? '' : 'Dr. ') . $asgnDoc) ?>
                    </span>
                    <?php if (!empty($appointment['assigned_license_no'])): ?>
                        <span class="text-[10px] text-teal-600 block mt-0.5">License: <?= htmlspecialchars($appointment['assigned_license_no']) ?></span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($appointment['reassignment_reason'])): ?>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs">
                        <strong class="font-semibold block mb-0.5 flex items-center space-x-1 text-slate-900">
                            <i data-lucide="info" class="w-3.5 h-3.5 text-slate-500"></i>
                            <span>Reassignment Note:</span>
                        </strong>
                        <p><?= htmlspecialchars($appointment['reassignment_reason']) ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Assign / Reassign Form Toggle -->
            <?php if (in_array($userRole, ['admin', 'front_desk'])): ?>
                <?php if ($isVisitLocked): ?>
                    <div class="mt-4 pt-3 border-t border-slate-100">
                        <div class="p-3 rounded-xl bg-slate-100 border border-slate-200 text-slate-500 text-[11px] font-semibold flex items-center gap-2">
                            <i data-lucide="lock" class="w-3.5 h-3.5 shrink-0"></i>
                            <span><?= $lockLabel ?> — Dentist &amp; Assistant assignment locked.</span>
                        </div>
                    </div>
                <?php elseif ($isGuestOnly): ?>
                    <div class="mt-4 pt-3 border-t border-slate-100">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-[11px] font-medium flex items-start gap-2">
                            <i data-lucide="user-x" class="w-3.5 h-3.5 text-slate-500 shrink-0 mt-0.5"></i>
                            <span>Guest booking: Register or link as a Permanent Patient first before assigning a dentist.</span>
                        </div>
                    </div>
                <?php else: ?>
                    <?php $isFirstAssignment = empty($appointment['assigned_dentist_id']); ?>
                    <div class="mt-4 pt-3 border-t border-slate-100">
                        <button onclick="document.getElementById('reassignSection').classList.toggle('hidden')" 
                                class="w-full py-2 <?= $isFirstAssignment ? 'bg-teal-600 hover:bg-teal-700 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' ?> text-xs font-semibold rounded-xl transition flex items-center justify-center space-x-1.5">
                            <i data-lucide="<?= $isFirstAssignment ? 'user-plus' : 'user-check' ?>" class="w-3.5 h-3.5"></i>
                            <span><?= $isFirstAssignment ? 'Assign a Dentist' : 'Reassign Dentist' ?></span>
                        </button>

                        <div id="reassignSection" class="hidden mt-3 p-4 bg-slate-50 border border-slate-200 rounded-xl">
                            <form action="<?= BASE_URL ?>/index.php?page=appointment_reassign" method="POST" class="space-y-3">
                                <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">
                                        <?= $isFirstAssignment ? 'Select Attending Dentist' : 'New Attending Dentist' ?>
                                    </label>
                                    <select name="new_dentist_id" required class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                                        <?php if ($isFirstAssignment): ?>
                                            <option value="">-- Select Dentist --</option>
                                        <?php endif; ?>
                                        <?php foreach ($dentists as $d): ?>
                                            <option value="<?= $d['dentist_id'] ?>" <?= ($appointment['assigned_dentist_id'] == $d['dentist_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($d['full_name']) ?> (<?= htmlspecialchars($d['specialization']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">
                                        <?= $isFirstAssignment ? 'Assignment Note (Optional)' : 'Reason for Reassignment' ?>
                                    </label>
                                    <textarea name="reassignment_reason" rows="2" <?= $isFirstAssignment ? '' : 'required' ?>
                                              placeholder="<?= $isFirstAssignment ? 'e.g. Initial assignment based on schedule availability or patient concern.' : 'e.g. Preferred dentist on emergency leave or schedule conflict; confirmed with patient.' ?>"
                                              class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs"></textarea>
                                </div>

                                <button type="submit" class="w-full py-2 bg-teal-600 hover:bg-teal-700 text-white font-semibold rounded-lg text-xs transition">
                                    <?= $isFirstAssignment ? 'Assign Dentist' : 'Confirm Reassignment' ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Assigned Dental Assistant (#9) -->
            <div class="mt-4 pt-3 border-t border-slate-100 space-y-2.5 text-xs <?= ($isVisitLocked || $isGuestOnly) ? 'opacity-60' : '' ?>">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-[11px] text-slate-500 font-bold uppercase block">Assigned Assistant (Tool Prep)</span>
                    <span class="font-bold text-slate-900 text-sm">
                        <?= !empty($appointment['assigned_assistant_name']) ? htmlspecialchars($appointment['assigned_assistant_name']) : 'Not Yet Assigned' ?>
                    </span>
                </div>
                <?php if (in_array($userRole, ['admin', 'front_desk']) && !empty($assistants) && !$isVisitLocked && !$isGuestOnly): ?>
                    <form action="<?= BASE_URL ?>/index.php?page=appointment_assign_assistant" method="POST" class="flex items-center gap-2">
                        <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                        <select name="assigned_assistant_id" required class="flex-1 p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                            <option value="">-- Assign Assistant --</option>
                            <?php foreach ($assistants as $ast): ?>
                                <option value="<?= (int)$ast['user_id'] ?>" <?= ((int)($appointment['assigned_assistant_id'] ?? 0) === (int)$ast['user_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ast['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="px-3 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shrink-0 transition">
                            Assign
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Billing & Balance Summary Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center space-x-2">
                    <i data-lucide="credit-card" class="w-4 h-4 text-teal-600"></i>
                    <span>Billing & Balance Due</span>
                </h3>
                <?php if ($invoice): ?>
                    <?php $invDot = $invoice['payment_status'] === 'paid' ? 'bg-emerald-500' : ((float)$invoice['paid_amount'] > 0 ? 'bg-amber-500' : 'bg-rose-500'); ?>
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-white border border-slate-200 text-[11px] font-semibold text-slate-700 capitalize">
                        <span class="w-1.5 h-1.5 rounded-full <?= $invDot ?>"></span>
                        <span><?= str_replace('_', ' ', $invoice['payment_status']) ?></span>
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($invoice): ?>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between text-slate-500">
                        <span>Invoice Number:</span>
                        <span class="font-mono font-bold text-slate-800"><?= htmlspecialchars($invoice['invoice_number']) ?></span>
                    </div>
                    <?php if (!empty($feeBreakdown)): ?>
                        <div class="flex justify-between text-slate-500">
                            <span>Original / Plan Fee:</span>
                            <span class="font-mono font-semibold text-slate-700"><?= APP_CURRENCY ?><?= number_format($feeBreakdown['original_billed'], 2) ?></span>
                        </div>
                        <?php if ($feeBreakdown['additional_billed'] > 0): ?>
                            <div class="flex justify-between text-slate-500">
                                <span>Additional Fees:</span>
                                <span class="font-mono font-semibold text-amber-700"><?= APP_CURRENCY ?><?= number_format($feeBreakdown['additional_billed'], 2) ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <div class="flex justify-between text-slate-500">
                        <span>Total Procedure Bill:</span>
                        <span class="font-bold text-slate-800"><?= APP_CURRENCY ?><?= number_format($invoice['total_amount'], 2) ?></span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>Paid to Date:</span>
                        <span class="font-bold text-emerald-600"><?= APP_CURRENCY ?><?= number_format($invoice['paid_amount'], 2) ?></span>
                    </div>
                    <div class="flex justify-between pt-2 border-t border-slate-100 text-sm">
                        <span class="font-bold text-slate-700">Remaining Balance:</span>
                        <span class="font-extrabold <?= (float)$invoice['balance_amount'] > 0 ? 'text-rose-600' : 'text-emerald-600' ?>">
                            <?= APP_CURRENCY ?><?= number_format($invoice['balance_amount'], 2) ?>
                        </span>
                    </div>
                    <?php if (!empty($prevBalances['total_previous_balance']) && $prevBalances['total_previous_balance'] > 0): ?>
                        <div class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600 space-y-1">
                            <div class="flex justify-between font-semibold">
                                <span>Previous Balance Carry-Over:</span>
                                <span class="font-mono text-rose-600"><?= APP_CURRENCY ?><?= number_format($prevBalances['total_previous_balance'], 2) ?></span>
                            </div>
                            <div class="flex justify-between font-bold text-slate-900 border-t border-slate-200 pt-1">
                                <span>Combined Balance Due:</span>
                                <span class="font-mono"><?= APP_CURRENCY ?><?= number_format((float)$invoice['balance_amount'] + (float)$prevBalances['total_previous_balance'], 2) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 space-y-2">
                    <a href="<?= BASE_URL ?>/index.php?page=invoice_view&id=<?= $invoice['id'] ?>" 
                       class="block w-full py-2.5 text-center bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center justify-center space-x-1.5">
                        <i data-lucide="receipt" class="w-3.5 h-3.5"></i>
                        <span>View Invoice & Collect Payment</span>
                    </a>
                </div>
            <?php else: ?>
                <div class="text-center py-4 text-xs text-slate-400">
                    No treatments billed yet. Invoice generates automatically once clinical procedures are performed.
                </div>
                <?php if (!empty($prevBalances['total_previous_balance']) && $prevBalances['total_previous_balance'] > 0): ?>
                    <div class="mt-2 p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-700 space-y-1.5">
                        <div class="flex justify-between font-semibold">
                            <span>Previous Balance Carry-Over:</span>
                            <span class="font-mono text-rose-600"><?= APP_CURRENCY ?><?= number_format($prevBalances['total_previous_balance'], 2) ?></span>
                        </div>
                        <div class="flex flex-wrap gap-1.5 pt-1 border-t border-slate-200">
                            <?php foreach ($prevBalances['invoices'] as $prevInv): ?>
                                <a href="<?= BASE_URL ?>/index.php?page=invoice_view&id=<?= (int)$prevInv['id'] ?>"
                                   class="inline-flex items-center gap-1 px-2 py-0.5 bg-white border border-slate-200 rounded font-mono text-[10px] text-slate-700 hover:text-teal-700">
                                    <span><?= htmlspecialchars($prevInv['invoice_number']) ?></span>
                                    <strong class="text-rose-600"><?= APP_CURRENCY ?><?= number_format($prevInv['balance_amount'], 2) ?></strong>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (!empty($runningBalance['active_plans'])): ?>
                    <div class="mt-2 p-3 rounded-xl bg-teal-50 border border-teal-200 text-[11px] text-teal-900 space-y-1">
                        <div class="font-bold uppercase tracking-wider text-[10px] text-teal-700">Active Monthly Plan Balance</div>
                        <?php foreach ($runningBalance['active_plans'] as $apPlan): $apSched = $apPlan['schedule'] ?? []; ?>
                            <div class="flex justify-between items-center">
                                <span class="truncate pr-2"><?= htmlspecialchars($apPlan['plan_title']) ?></span>
                                <strong class="font-mono"><?= APP_CURRENCY ?><?= number_format((float)$apPlan['remaining_balance'], 2) ?></strong>
                            </div>
                            <div class="text-[10px] text-teal-700 flex justify-between">
                                <span>Next Due: <?= !empty($apSched['next_due_date']) ? date('M d, Y', strtotime($apSched['next_due_date'])) : '—' ?></span>
                                <span><?= APP_CURRENCY ?><?= number_format((float)($apSched['next_due_amount'] ?? 0), 2) ?><?= (float)($apSched['advance_credit'] ?? 0) > 0 ? ' (after adv. credit)' : '' ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right 2 Columns: Clinical Treatments Performed & Dental Supplies Consumed -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Treatments Performed & Commission Calculation Section -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 <?= $isVisitLocked ? 'bg-slate-50/70' : '' ?>">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-slate-900">Clinical Treatments Performed</h3>
                        <?php if ($isVisitLocked): ?>
                            <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-600 text-[10px] font-bold uppercase flex items-center gap-1">
                                <i data-lucide="lock" class="w-3 h-3"></i> <?= $lockLabel ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <p class="text-xs text-slate-500"><?= $isAdmin ? 'Procedures recorded with admin commission controls.' : ($isDoctor ? 'Procedures recorded by attending clinician. Commission split is finalized upon Admin review.' : 'Itemized procedures and charged fees for this patient appointment.') ?></p>
                </div>
                <div class="flex items-center space-x-2">
                    <?php if ($isAdmin && $hasPendingSplits): ?>
                        <form action="<?= BASE_URL ?>/index.php?page=treatment_confirm_split" method="POST" class="inline-block" onsubmit="return confirm('Approve all To-Release commission splits for this appointment?');">
                            <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                            <input type="hidden" name="confirm_all" value="1">
                            <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg flex items-center space-x-1 transition shadow-xs">
                                <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
                                <span>Approve All To-Release</span>
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if (!$isVisitLocked && !$isGuestOnly): ?>
                        <button onclick="document.getElementById('addTreatmentForm').classList.toggle('hidden')" 
                                class="px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg flex items-center space-x-1 transition">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Add Performed Treatment</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($isGuestOnly && !$isVisitLocked): ?>
                <div class="mb-4 p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-slate-500 shrink-0"></i>
                    <span>This patient is still an Online Guest. Register or link them as a Permanent Patient first before adding treatments.</span>
                </div>
            <?php endif; ?>

            <!-- Form to Record Performed Treatment -->
            <div id="addTreatmentForm" class="hidden mb-6 p-4 bg-slate-50 border border-slate-200 rounded-xl">
                <form action="<?= BASE_URL ?>/index.php?page=treatment_record_performed" method="POST" class="space-y-4">
                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Select Treatment / Procedure</label>
                            <select name="treatment_id" id="selTreatment" onchange="updatePriceFromTreatment(this)" required class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                                <option value="">-- Choose Procedure --</option>
                                <?php foreach ($activeTreatments as $trt): ?>
                                    <option value="<?= $trt['id'] ?>" data-price="<?= $trt['standard_price'] ?>" data-category="<?= htmlspecialchars($trt['category'] ?? '') ?>">
                                        <?= htmlspecialchars($trt['treatment_name']) ?> (<?= APP_CURRENCY ?><?= number_format($trt['standard_price'], 2) ?><?= !empty($trt['unit_basis']) ? ' / ' . htmlspecialchars($trt['unit_basis']) : '' ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if ($isAdmin): ?>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Attending Dentist (Receives Commission)</label>
                                <select name="dentist_id" required class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                                    <?php foreach ($dentists as $d): ?>
                                        <option value="<?= $d['dentist_id'] ?>" <?= ($appointment['assigned_dentist_id'] == $d['dentist_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($d['full_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php elseif ($isDoctor): ?>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Attending Clinician</label>
                                <div class="p-2 bg-white border border-slate-200 rounded-lg text-xs flex items-center justify-between">
                                    <span class="font-bold text-slate-800"><?= htmlspecialchars((stripos(trim($defaultDentistName), 'Dr.') === 0 ? '' : 'Dr. ') . $defaultDentistName) ?></span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200">Attending Doctor</span>
                                </div>
                                <input type="hidden" name="dentist_id" value="<?= $defaultDentistId ?>">
                            </div>
                        <?php else: ?>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Attending Dentist</label>
                                <select name="dentist_id" required class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                                    <?php foreach ($dentists as $d): ?>
                                        <option value="<?= $d['dentist_id'] ?>" <?= ($appointment['assigned_dentist_id'] == $d['dentist_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($d['full_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="grid grid-cols-1 <?= $isAdmin ? 'sm:grid-cols-3' : 'sm:grid-cols-2' ?> gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Actual Charged Fee (<?= APP_CURRENCY ?>)</label>
                            <input type="number" step="0.01" name="actual_price" id="inpActualPrice" required 
                                   class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs font-semibold">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Laboratory Fee (<?= APP_CURRENCY ?>)</label>
                            <input type="number" step="0.01" min="0" name="lab_fee" value="0.00" placeholder="0.00"
                                   class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs font-semibold">
                        </div>

                        <?php if ($isAdmin): ?>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Commission Split % (Manual)</label>
                                <input type="number" step="0.01" min="0" max="100" name="custom_commission_rate" id="selCommRate"
                                       placeholder="Auto (Procedure / Dentist Rule)"
                                       class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs font-semibold">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Fee Classification</label>
                            <select name="fee_category" class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                                <option value="original">Original / Plan Procedure</option>
                                <option value="additional">Additional Fee (e.g., Extraction, Bracket Loss)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Clinical Notes (Tooth #, surfaces, observations)</label>
                            <input type="text" name="notes" placeholder="e.g. Tooth #36 occlusal surface composite filling" 
                                   class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                        </div>
                    </div>

                    <!-- Hybrid Auto-Fill + Procedure Checklist + Manual Supply Request -->
                    <div id="trtAutoFillWrapper" class="p-3.5 bg-white border border-slate-200 rounded-xl space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-2">
                            <div>
                                <span class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i data-lucide="sparkles" class="w-3.5 h-3.5 text-teal-600"></i>
                                    <span>Supplies &amp; Equipment Request (Auto-Fill + Manual)</span>
                                </span>
                                <span class="text-[11px] text-slate-500">Sent to Assistant for prep &amp; release. Consumables deduct upon Assistant confirmation; equipment logs without deducting stock.</span>
                            </div>
                        </div>

                        <div id="trtAutoFillTarget" class="space-y-3 text-xs">
                            <p class="text-[11px] text-slate-400 italic">Select a treatment above to auto-fill its default supplies &amp; procedure checklist, or add items manually below.</p>
                        </div>

                        <!-- Optional Orthodontic Elastic / Ligature Color -->
                        <div id="trtOrthoColorWrap" class="hidden pt-2 border-t border-slate-100">
                            <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Elastic / Ligature Color (Optional)</label>
                            <select name="ortho_color" class="w-full sm:w-64 p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                                <option value="">-- Select Brace Color (Optional) --</option>
                                <?php foreach (($orthoColors ?? []) as $clr): ?>
                                    <option value="<?= htmlspecialchars($clr) ?>"><?= htmlspecialchars($clr) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Manual Extra Supplies / Equipment Rows -->
                        <div class="pt-2 border-t border-slate-100 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold text-slate-700 uppercase">Manual Extra Supplies / Equipment</span>
                                <button type="button" onclick="addTreatmentSupplyRow()"
                                        class="inline-flex items-center space-x-1 text-[11px] font-semibold text-teal-700 hover:text-teal-900 bg-teal-50 hover:bg-teal-100 px-2.5 py-1 rounded-lg border border-teal-200 transition cursor-pointer">
                                    <i data-lucide="plus" class="w-3 h-3"></i>
                                    <span>Add Manual Item</span>
                                </button>
                            </div>
                            <div id="treatmentSupplyRowsContainer" class="space-y-2">
                                <div class="trt-supply-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                    <div class="sm:col-span-8">
                                        <select name="supply_ids[]" onchange="onTreatmentSupplySelected(this)" class="w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                                            <option value="">-- Optional: Pick Additional Supply or Equipment --</option>
                                            <?php foreach ($availableSupplies as $sup):
                                                $sStock = (int)$sup['current_stock'];
                                                $sType = $sup['item_type'] ?? 'Consumable';
                                                $sPrefix = ($sType === 'Consumable') ? '' : "[{$sType}] ";
                                                $sTag = ($sStock <= 0) ? ' [OUT OF STOCK]' : " — {$sStock} {$sup['unit_of_measure']} avail.";
                                            ?>
                                                <option value="<?= (int)$sup['id'] ?>" data-stock="<?= $sStock ?>" <?= $sStock <= 0 ? 'disabled' : '' ?>>
                                                    <?= $sPrefix . htmlspecialchars($sup['item_name']) . htmlspecialchars($sTag) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="trt-supply-qty-wrap sm:col-span-3 hidden">
                                        <input type="number" min="1" name="quantities[]" value="1" class="trt-supply-qty w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs" placeholder="Qty">
                                    </div>
                                    <div class="sm:col-span-1 flex justify-end">
                                        <button type="button" onclick="removeTreatmentSupplyRow(this)" class="hidden remove-trt-supply-row p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-2">
                        <button type="button" onclick="document.getElementById('addTreatmentForm').classList.add('hidden')" class="px-3 py-1.5 bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg cursor-pointer">
                            <?= $isAdmin ? 'Save Procedure &amp; Request Supplies' : 'Save Procedure &amp; Request Supplies' ?>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Treatments Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 uppercase font-bold border-b border-slate-200">
                            <th class="py-2.5 px-3 whitespace-nowrap">Procedure</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">Attending Dentist</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Fee</th>
                            <?php if ($isAdmin): ?>
                                <th class="py-2.5 px-3 text-center whitespace-nowrap">Split %</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">Dentist Share</th>
                                <th class="py-2.5 px-3 text-center whitespace-nowrap">Split Review</th>
                                <th class="py-2.5 px-3 text-center whitespace-nowrap">Formula</th>
                            <?php elseif ($isDoctor): ?>
                                <th class="py-2.5 px-3 text-center whitespace-nowrap">Commission Split</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">My Share</th>
                                <th class="py-2.5 px-3 text-center whitespace-nowrap">Math</th>
                            <?php endif; ?>
                            <th class="py-2.5 px-3 text-center whitespace-nowrap">Remove</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($performedTreatments)): ?>
                            <tr>
                                <td colspan="<?= $isAdmin ? 8 : ($isDoctor ? 6 : 4) ?>" class="text-center py-6 text-slate-400 italic">No treatments recorded yet for this appointment.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($performedTreatments as $pt): 
                                $cStatus = $pt['commission_status'] ?? 'awaiting_payment';
                                $isApproved = ($cStatus === 'approved' || $cStatus === 'confirmed');
                                $isToRelease = ($cStatus === 'to_release');
                            ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-2.5 px-3 font-semibold text-slate-800 min-w-[150px]">
                                        <?= htmlspecialchars($pt['treatment_name']) ?>
                                        <?php if (!empty($pt['notes'])): ?>
                                            <span class="block text-[10px] text-slate-400 font-normal"><?= htmlspecialchars($pt['notes']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-600 whitespace-nowrap"><?= htmlspecialchars((stripos(trim($pt['dentist_name']), 'Dr.') === 0 ? '' : 'Dr. ') . $pt['dentist_name']) ?></td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                        <?= APP_CURRENCY ?><?= number_format($pt['actual_price'], 2) ?>
                                        <?php if ((float)($pt['lab_fee'] ?? 0) > 0): ?>
                                            <span class="block text-[10px] text-amber-700 font-normal">Lab: -<?= APP_CURRENCY ?><?= number_format($pt['lab_fee'], 2) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <?php if ($isAdmin): ?>
                                        <td class="py-2.5 px-3 text-center font-bold text-teal-600 whitespace-nowrap"><?= (int)$pt['commission_rate'] ?>%</td>
                                        <td class="py-2.5 px-3 text-right font-mono font-bold text-teal-700 whitespace-nowrap"><?= APP_CURRENCY ?><?= number_format($pt['dentist_commission_amount'], 2) ?></td>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                            <?php if ($isApproved): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                                    <i data-lucide="check-circle" class="w-3 h-3 mr-1"></i> Approved
                                                </span>
                                            <?php elseif ($isToRelease): ?>
                                                <form action="<?= BASE_URL ?>/index.php?page=treatment_confirm_split" method="POST" class="inline-flex items-center gap-1 whitespace-nowrap">
                                                    <input type="hidden" name="id" value="<?= $pt['id'] ?>">
                                                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                    <input type="number" step="0.01" min="0" max="100" name="commission_rate"
                                                           value="<?= (float)$pt['commission_rate'] ?>"
                                                           class="w-16 p-1 text-[10px] bg-white border border-slate-200 rounded font-bold text-teal-700 text-center">
                                                    <button type="submit" title="Approve To-Release share" class="px-2 py-1 bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold rounded shadow-2xs whitespace-nowrap transition">
                                                        Approve
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-500 border border-slate-200 whitespace-nowrap" title="Unlocks to 'To Release' after full payment">
                                                    <i data-lucide="lock" class="w-3 h-3 mr-1"></i> Awaiting Payment
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                            <button onclick="openTreatmentFormulaModal('<?= addslashes(htmlspecialchars($pt['treatment_name'])) ?>', '<?= addslashes(htmlspecialchars($pt['dentist_name'])) ?>', <?= (float)$pt['actual_price'] ?>, <?= (float)$pt['commission_rate'] ?>, <?= (float)$pt['dentist_commission_amount'] ?>, <?= (float)$pt['clinic_share_amount'] ?>, <?= (float)($pt['lab_fee'] ?? 0) ?>)" 
                                                    class="inline-flex items-center space-x-1 px-2 py-1 bg-slate-100 hover:bg-teal-50 hover:text-teal-700 text-slate-600 text-[10px] font-semibold rounded border border-slate-200 whitespace-nowrap transition">
                                                <i data-lucide="calculator" class="w-3 h-3"></i>
                                                <span>View Math</span>
                                            </button>
                                        </td>
                                    <?php elseif ($isDoctor): ?>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                            <?php if ($isApproved): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                                    <i data-lucide="check-circle" class="w-3 h-3 mr-1"></i> Approved (<?= (int)$pt['commission_rate'] ?>%)
                                                </span>
                                            <?php elseif ($isToRelease): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">
                                                    <i data-lucide="clock" class="w-3 h-3 mr-1"></i> To Release (Awaiting Approval)
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-500 border border-slate-200 whitespace-nowrap">
                                                    <i data-lucide="lock" class="w-3 h-3 mr-1"></i> Awaiting Full Payment
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                            <?php if ($isApproved): ?>
                                                <span class="font-mono font-bold text-teal-700"><?= APP_CURRENCY ?><?= number_format($pt['dentist_commission_amount'], 2) ?></span>
                                            <?php elseif ($isToRelease): ?>
                                                <span class="font-mono font-semibold text-amber-700"><?= APP_CURRENCY ?><?= number_format($pt['dentist_commission_amount'], 2) ?></span>
                                            <?php else: ?>
                                                <span class="text-slate-400 italic text-[11px]">Locked until paid</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                            <?php if ($isApproved || $isToRelease): ?>
                                                <button onclick="openTreatmentFormulaModal('<?= addslashes(htmlspecialchars($pt['treatment_name'])) ?>', '<?= addslashes(htmlspecialchars($pt['dentist_name'])) ?>', <?= (float)$pt['actual_price'] ?>, <?= (float)$pt['commission_rate'] ?>, <?= (float)$pt['dentist_commission_amount'] ?>, <?= (float)$pt['clinic_share_amount'] ?>, <?= (float)($pt['lab_fee'] ?? 0) ?>)" 
                                                        class="inline-flex items-center space-x-1 px-2 py-1 bg-slate-100 hover:bg-teal-50 hover:text-teal-700 text-slate-600 text-[10px] font-semibold rounded border border-slate-200 whitespace-nowrap transition">
                                                    <i data-lucide="calculator" class="w-3 h-3"></i>
                                                    <span>Breakdown</span>
                                                </button>
                                            <?php else: ?>
                                                <span class="text-slate-400 text-[10px] italic">Unpaid</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>

                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        <?php if ($isVisitLocked): ?>
                                            <span class="text-slate-400 text-[10px] italic inline-flex items-center gap-1" title="<?= $lockLabel ?>">
                                                <i data-lucide="lock" class="w-3 h-3"></i> Locked
                                            </span>
                                        <?php else: ?>
                                            <form action="<?= BASE_URL ?>/index.php?page=treatment_delete_performed" method="POST" onsubmit="return confirm('Remove this performed treatment?');">
                                                <input type="hidden" name="id" value="<?= $pt['id'] ?>">
                                                <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                <button type="submit" class="p-1 text-rose-500 hover:text-rose-700 inline-block">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Doctor's Consultation Notes (#8) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Doctor's Consultation Notes</h3>
                    <p class="text-xs text-slate-500">Clinical findings, diagnosis, or post-visit instructions recorded for this consultation.</p>
                </div>
                <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold uppercase tracking-wider">
                    Per Consultation
                </span>
            </div>

            <?php if (($isDoctor || $isAdmin) && !$isVisitLocked): ?>
                <form action="<?= BASE_URL ?>/index.php?page=appointment_save_doctor_notes" method="POST" class="space-y-3">
                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                    <textarea name="doctor_notes" rows="4"
                              placeholder="Enter doctor's consultation notes, diagnosis, tooth observations, or follow-up plan..."
                              class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-1 focus:ring-teal-500"><?= htmlspecialchars($appointment['doctor_notes'] ?? '') ?></textarea>
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl transition cursor-pointer">
                            Save Doctor's Notes
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 leading-relaxed">
                    <?= !empty($appointment['doctor_notes']) ? nl2br(htmlspecialchars($appointment['doctor_notes'])) : '<span class="text-slate-400 italic">No doctor consultation notes recorded for this visit yet.</span>' ?>
                </div>
            <?php endif; ?>
        </div>

        <?php
        $pendingSupplyRows = [];
        $checkedOutCount = 0;
        foreach (($suppliesUsed ?? []) as $suRow) {
            $st = $suRow['status'] ?? 'issued';
            $tp = $suRow['item_type'] ?? 'Consumable';
            if ($st === 'pending') {
                $pendingSupplyRows[] = $suRow;
            } elseif ($st === 'issued' && $tp !== 'Consumable') {
                $checkedOutCount++;
            }
        }
        $canRequestSupplies = in_array($userRole, ['front_desk', 'dentist', 'admin'], true);
        $canFulfillSupplies = in_array($userRole, ['assistant', 'admin'], true);
        ?>

        <!-- Supplies, Instruments & Equipment (Role-Aware Request & Assistant Fulfillment) -->
        <div id="supply-requests-section" class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Supplies, Instruments &amp; Equipment</h3>
                    <p class="text-xs text-slate-500">
                        <?= $canFulfillSupplies
                            ? 'Confirm requests from Reception/Dentist to deduct consumables and check out reusable equipment without deducting stock.'
                            : 'Request supplies or equipment for this client through the Assistant (exact available counts shown; prices restricted to Admin).' ?>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <?php if ($canFulfillSupplies && $checkedOutCount > 0): ?>
                        <form action="<?= BASE_URL ?>/index.php?page=inventory_return_all" method="POST" class="inline-block"
                              onsubmit="return confirm('Mark all <?= $checkedOutCount ?> checked-out instrument/equipment item(s) as Returned & Sterilized?');">
                            <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                            <button type="submit"
                                    class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg flex items-center space-x-1.5 shadow-xs transition cursor-pointer">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                <span>Mark All Returned (<?= $checkedOutCount ?>)</span>
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if ($canRequestSupplies && !$isVisitLocked && !$isGuestOnly): ?>
                        <button type="button" onclick="document.getElementById('requestSupplyForm').classList.toggle('hidden')" 
                                class="px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg flex items-center space-x-1 transition cursor-pointer">
                            <i data-lucide="send" class="w-3.5 h-3.5"></i>
                            <span>Request Supplies / Equipment</span>
                        </button>
                    <?php endif; ?>
                    <?php if ($canFulfillSupplies && !$isVisitLocked && !$isGuestOnly): ?>
                        <button type="button" onclick="document.getElementById('addSupplyUsageForm').classList.toggle('hidden')" 
                                class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg flex items-center space-x-1 transition cursor-pointer">
                            <i data-lucide="package-plus" class="w-3.5 h-3.5"></i>
                            <span>Log / Checkout Directly</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Front Desk / Dentist / Admin: Hybrid Auto-Fill + Manual Request Form -->
            <?php if ($canRequestSupplies && !$isVisitLocked && !$isGuestOnly): ?>
            <div id="requestSupplyForm" class="hidden mb-6 p-4 bg-slate-50 border border-slate-200 rounded-xl">
                <form action="<?= BASE_URL ?>/index.php?page=appointment_request_supplies" method="POST" class="space-y-3">
                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Auto-Fill Checklist by Treatment (Optional)</label>
                            <select onchange="loadRequestFormChecklist(this)" class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                                <option value="">-- Select Procedure to Auto-Fill Supplies --</option>
                                <?php foreach ($activeTreatments as $trtOpt): ?>
                                    <option value="<?= (int)$trtOpt['id'] ?>" data-category="<?= htmlspecialchars($trtOpt['category'] ?? '') ?>">
                                        <?= htmlspecialchars($trtOpt['treatment_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (!empty($performedTreatments)): ?>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Link to Recorded Procedure (Optional)</label>
                                <select name="appointment_treatment_id" class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                                    <option value="">-- General Session Request --</option>
                                    <?php foreach ($performedTreatments as $ptOpt): ?>
                                        <option value="<?= (int)$ptOpt['id'] ?>">
                                            <?= htmlspecialchars($ptOpt['treatment_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div id="reqAutoFillTarget" class="space-y-2 text-xs"></div>

                    <div id="reqOrthoColorWrap" class="hidden">
                        <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Elastic / Ligature Color (Optional)</label>
                        <select name="ortho_color" class="w-full sm:w-64 p-2 bg-white border border-slate-200 rounded-lg text-xs">
                            <option value="">-- Select Brace Color (Optional) --</option>
                            <?php foreach (($orthoColors ?? []) as $clr): ?>
                                <option value="<?= htmlspecialchars($clr) ?>"><?= htmlspecialchars($clr) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="reqSupplyRowsContainer" class="space-y-2.5 pt-1">
                        <div class="supply-row grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-start">
                            <div class="sm:col-span-8">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Manual Supply / Equipment Selection</label>
                                <select name="supply_ids[]" onchange="onSupplySelected(this)" class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                                    <option value="">-- Choose Item From Clinic Catalog --</option>
                                    <?php foreach ($availableSupplies as $sup): 
                                        $stock = (int)$sup['current_stock'];
                                        $reorder = (int)$sup['reorder_level'];
                                        $sType = $sup['item_type'] ?? 'Consumable';
                                        $typeTag = ($sType === 'Consumable') ? '' : "[{$sType}] ";
                                        $stockTag = ($stock <= 0) ? ' [OUT OF STOCK]' : (($sType === 'Consumable' && $stock <= $reorder) ? ' [LOW STOCK]' : '');
                                    ?>
                                        <option value="<?= $sup['id'] ?>" data-stock="<?= $stock ?>" data-unit="<?= htmlspecialchars($sup['unit_of_measure']) ?>" <?= $stock <= 0 ? 'disabled' : '' ?>>
                                            <?= $typeTag . htmlspecialchars($sup['item_name']) ?> — <?= $stock ?> <?= htmlspecialchars($sup['unit_of_measure']) ?> available<?= $stockTag ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="supply-stock-notice text-[11px] font-semibold mt-1 hidden"></div>
                            </div>

                            <div class="supply-qty-wrap sm:col-span-3 hidden">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Qty Requested</label>
                                <input type="number" min="1" name="quantities[]" value="1" 
                                       class="supply-qty-input w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                            </div>

                            <div class="sm:col-span-1 sm:pt-6 flex justify-end">
                                <button type="button" onclick="removeManualReqRow(this)" title="Remove row"
                                        class="hidden remove-supply-row p-2 text-rose-500 hover:bg-rose-50 rounded-lg transition">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <button type="button" onclick="addManualReqRow()"
                                class="inline-flex items-center space-x-1 text-xs font-semibold text-teal-700 hover:text-teal-900 bg-white hover:bg-teal-100 px-3 py-1.5 rounded-lg border border-teal-200 transition cursor-pointer">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Add Another Item Manually</span>
                        </button>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Request Notes (Optional)</label>
                        <input type="text" name="notes" placeholder="e.g. Initial prep for tooth #36 or mid-op request" 
                               class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                    </div>

                    <div class="flex justify-end space-x-2">
                        <button type="button" onclick="document.getElementById('requestSupplyForm').classList.add('hidden')" class="px-3 py-1.5 bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg cursor-pointer">
                            Send Request to Assistant
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- Assistant / Admin: Pending Supply Requests Fulfillment Panel -->
            <?php if ($canFulfillSupplies && !empty($pendingSupplyRows)): ?>
            <div class="mb-6 p-4 rounded-xl bg-slate-50 border border-slate-200">
                <form action="<?= BASE_URL ?>/index.php?page=inventory_fulfill" method="POST" class="space-y-3">
                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-amber-900 flex items-center gap-1.5">
                                <i data-lucide="bell-ring" class="w-4 h-4 text-amber-600"></i>
                                <span>Pending Supply Requests (<?= count($pendingSupplyRows) ?>)</span>
                            </h4>
                            <p class="text-[11px] text-amber-800">Adjust final quantities if needed and confirm release. Consumables deduct from Mother Inventory; Instruments/Equipment log as Used / Checked Out.</p>
                        </div>
                        <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-black text-white text-xs font-semibold rounded-lg whitespace-nowrap cursor-pointer">
                            Confirm &amp; Issue Selected
                        </button>
                    </div>

                    <div class="bg-white rounded-lg border border-amber-200/80 divide-y divide-slate-100 text-xs">
                        <?php foreach ($pendingSupplyRows as $pr):
                            $pType = $pr['item_type'] ?? 'Consumable';
                            $isPCons = ($pType === 'Consumable');
                        ?>
                            <div class="p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <label class="flex items-start gap-2.5 cursor-pointer flex-1 min-w-0">
                                    <input type="checkbox" name="usage_ids[]" value="<?= (int)$pr['id'] ?>" checked class="mt-0.5 rounded text-teal-600">
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-900"><?= htmlspecialchars($pr['item_name']) ?></span>
                                        <span class="ml-1.5 inline-block px-1.5 py-0.5 rounded text-[9px] font-bold uppercase <?= $isPCons ? 'bg-teal-50 text-teal-700' : 'bg-indigo-50 text-indigo-700' ?>">
                                            <?= htmlspecialchars($pType) ?> <?= $isPCons ? '(Deducts)' : '(No Deduction)' ?>
                                        </span>
                                        <span class="block text-[11px] text-slate-500">
                                            Avail: <strong><?= (int)$pr['current_stock'] ?> <?= htmlspecialchars($pr['unit_of_measure']) ?></strong>
                                            • Requested by <?= htmlspecialchars($pr['requested_by_name'] ?? 'Staff') ?>
                                            <?= !empty($pr['procedure_name']) ? ' • For: ' . htmlspecialchars($pr['procedure_name']) : '' ?>
                                            <?= !empty($pr['notes']) ? ' • Note: ' . htmlspecialchars($pr['notes']) : '' ?>
                                        </span>
                                    </div>
                                </label>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="text-[11px] text-slate-500">Final Qty:</span>
                                    <input type="number" min="0" name="quantities[<?= (int)$pr['id'] ?>]" value="<?= (int)$pr['quantity_used'] ?>"
                                           class="w-16 p-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono font-bold text-center">
                                    <span class="text-[11px] text-slate-500"><?= htmlspecialchars($pr['unit_of_measure']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- Assistant / Admin: 1-Click Procedure Tool Preparation & Direct Logging -->
            <?php if ($canFulfillSupplies): ?>
            <div class="mb-5 p-4 rounded-xl bg-slate-50 border border-slate-200">
                <form action="<?= BASE_URL ?>/index.php?page=inventory_prepare_procedure" method="POST" class="flex flex-col sm:flex-row sm:items-end gap-3 text-xs">
                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                    <div class="flex-1">
                        <label class="block font-bold text-slate-700 mb-1">Assistant Quick-Prep Default Supplies &amp; Instruments by Procedure</label>
                        <select name="treatment_id" required class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                            <option value="">-- Select Procedure to Auto-Prepare &amp; Issue --</option>
                            <?php foreach ($activeTreatments as $trtOpt):
                                $hasTpl = !empty($procedureTemplates[(int)$trtOpt['id']]);
                            ?>
                                <option value="<?= (int)$trtOpt['id'] ?>">
                                    <?= htmlspecialchars($trtOpt['treatment_name']) ?><?= $hasTpl ? ' (Template Ready)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white font-semibold rounded-lg whitespace-nowrap transition cursor-pointer">
                        Prepare &amp; Issue Defaults
                    </button>
                </form>
            </div>

            <!-- Supply Usage Entry Form (Multi-Item Batch + Procedure Link) -->
            <div id="addSupplyUsageForm" class="hidden mb-6 p-4 bg-slate-50 border border-slate-200 rounded-xl">
                <form action="<?= BASE_URL ?>/index.php?page=inventory_record_usage" method="POST" class="space-y-3">
                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                    <input type="hidden" name="patient_id" value="<?= $appointment['patient_id'] ?? '' ?>">

                    <?php if (!empty($performedTreatments)): ?>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">For Dentist Procedure (Optional)</label>
                            <select name="appointment_treatment_id" class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                                <option value="">-- General Session Materials / Equipment --</option>
                                <?php foreach ($performedTreatments as $ptOpt): ?>
                                    <option value="<?= (int)$ptOpt['id'] ?>">
                                        <?= htmlspecialchars($ptOpt['treatment_name']) ?> (<?= htmlspecialchars((stripos(trim($ptOpt['dentist_name']), 'Dr.') === 0 ? '' : 'Dr. ') . $ptOpt['dentist_name']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div id="supplyRowsContainer" class="space-y-2.5">
                        <div class="supply-row grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-start">
                            <div class="sm:col-span-8">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Consumable / Instrument / Equipment</label>
                                <select name="supply_ids[]" onchange="onSupplySelected(this)" required class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                                    <option value="">-- Choose Item From Mother Inventory --</option>
                                    <?php foreach ($availableSupplies as $sup): 
                                        $stock = (int)$sup['current_stock'];
                                        $reorder = (int)$sup['reorder_level'];
                                        $sType = $sup['item_type'] ?? 'Consumable';
                                        $typeTag = ($sType === 'Consumable') ? '' : "[{$sType}] ";
                                        $stockTag = ($stock <= 0) ? ' [OUT OF STOCK]' : (($sType === 'Consumable' && $stock <= $reorder) ? ' [LOW STOCK]' : '');
                                    ?>
                                        <option value="<?= $sup['id'] ?>" data-stock="<?= $stock ?>" data-unit="<?= htmlspecialchars($sup['unit_of_measure']) ?>" <?= $stock <= 0 ? 'disabled' : '' ?>>
                                            <?= $typeTag . htmlspecialchars($sup['item_name']) ?> — <?= $stock ?> <?= htmlspecialchars($sup['unit_of_measure']) ?> available<?= $stockTag ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div id="supplyStockNotice" class="supply-stock-notice text-[11px] font-semibold mt-1 hidden"></div>
                            </div>

                            <div class="sm:col-span-3">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Quantity Used</label>
                                <input type="number" min="1" name="quantities[]" value="1" required 
                                       class="supply-qty-input w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                            </div>

                            <div class="sm:col-span-1 sm:pt-6 flex justify-end">
                                <button type="button" onclick="removeSupplyBatchRow(this)" title="Remove row"
                                        class="hidden remove-supply-row p-2 text-rose-500 hover:bg-rose-50 rounded-lg transition">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div>
                        <button type="button" onclick="addSupplyBatchRow()"
                                class="inline-flex items-center space-x-1 text-xs font-semibold text-teal-700 hover:text-teal-900 bg-teal-50 hover:bg-teal-100 px-3 py-1.5 rounded-lg border border-teal-200 transition cursor-pointer">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Add Another Item</span>
                        </button>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Usage Notes / Details</label>
                        <input type="text" name="notes" placeholder="e.g. 2 carpules Lidocaine, 1 pair Gloves Medium" 
                               class="w-full p-2 bg-white border border-slate-200 rounded-lg text-xs">
                    </div>

                    <div class="flex justify-end space-x-2">
                        <button type="button" onclick="document.getElementById('addSupplyUsageForm').classList.add('hidden')" class="px-3 py-1.5 bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg cursor-pointer">
                            Log &amp; Issue Item(s)
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- Quick Filter Pills for Appointment Supplies Table -->
            <?php if (!empty($suppliesUsed)): ?>
                <div class="mb-3 flex flex-wrap items-center gap-1.5 text-[11px]">
                    <button type="button" onclick="filterAppointmentSupplies('all', this)" class="apt-sup-filter-btn px-2.5 py-1 rounded-lg font-semibold bg-slate-900 text-white cursor-pointer">All (<?= count($suppliesUsed) ?>)</button>
                    <?php if ($checkedOutCount > 0): ?>
                        <button type="button" onclick="filterAppointmentSupplies('needs_return', this)" class="apt-sup-filter-btn px-2.5 py-1 rounded-lg font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 cursor-pointer">Needs Return (<?= $checkedOutCount ?>)</button>
                    <?php endif; ?>
                    <?php if (!empty($pendingSupplyRows)): ?>
                        <button type="button" onclick="filterAppointmentSupplies('pending', this)" class="apt-sup-filter-btn px-2.5 py-1 rounded-lg font-semibold bg-amber-50 text-amber-800 border border-amber-200 cursor-pointer">Pending (<?= count($pendingSupplyRows) ?>)</button>
                    <?php endif; ?>
                    <button type="button" onclick="filterAppointmentSupplies('consumable', this)" class="apt-sup-filter-btn px-2.5 py-1 rounded-lg font-semibold bg-slate-100 text-slate-700 cursor-pointer">Consumables</button>
                    <button type="button" onclick="filterAppointmentSupplies('equipment', this)" class="apt-sup-filter-btn px-2.5 py-1 rounded-lg font-semibold bg-slate-100 text-slate-700 cursor-pointer">Instruments &amp; Equipment</button>
                </div>
            <?php endif; ?>

            <!-- Client's Requested & Used Supplies / Equipment List (Visible to All Clinic Staff; Prices Hidden) -->
            <div class="rounded-xl border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 uppercase font-bold border-b border-slate-200">
                                <th class="py-2.5 px-3 whitespace-nowrap">Item &amp; Type</th>
                                <th class="py-2.5 px-3 text-center whitespace-nowrap">Qty (Clinic Avail.)</th>
                                <th class="py-2.5 px-3 text-center whitespace-nowrap">Status</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">Staff Trail</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">Notes / Action</th>
                            </tr>
                        </thead>
                        <tbody id="appointmentSuppliesBody" data-paginate="10" class="divide-y divide-slate-100">
                            <?php if (empty($suppliesUsed)): ?>
                                <tr data-empty-row="1">
                                    <td colspan="5" class="text-center py-6 text-slate-400 italic">No supply requests or equipment usage recorded for this session yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($suppliesUsed as $su):
                                    $suType = $su['item_type'] ?? 'Consumable';
                                    $suStatus = $su['status'] ?? 'issued';
                                    $isSuCons = ($suType === 'Consumable');
                                    if ($suStatus === 'pending') {
                                        $stClass = 'bg-amber-50 text-amber-800 border-amber-200';
                                        $stLabel = 'Pending Assistant';
                                    } elseif ($suStatus === 'returned') {
                                        $stClass = 'bg-slate-100 text-slate-700 border-slate-300';
                                        $stLabel = 'Returned / Sterilized';
                                    } elseif ($isSuCons) {
                                        $stClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                        $stLabel = 'Issued (Deducted)';
                                    } else {
                                        $stClass = 'bg-indigo-50 text-indigo-700 border-indigo-200';
                                        $stLabel = 'Used / Checked Out';
                                    }
                                    $filterTag = $isSuCons ? 'consumable' : 'equipment';
                                    $needsReturnFlag = ($suStatus === 'issued' && !$isSuCons) ? '1' : '0';
                                ?>
                                    <tr class="hover:bg-slate-50 transition" data-sup-cat="<?= $filterTag ?>" data-sup-status="<?= htmlspecialchars($suStatus) ?>" data-needs-return="<?= $needsReturnFlag ?>">
                                        <td class="py-2.5 px-3 font-semibold text-slate-800 min-w-[160px]">
                                            <?= htmlspecialchars($su['item_name']) ?>
                                            <span class="ml-1 inline-block px-1.5 py-0.5 rounded text-[9px] font-bold uppercase <?= $isSuCons ? 'bg-teal-50 text-teal-700' : 'bg-indigo-50 text-indigo-700' ?>">
                                                <?= htmlspecialchars($suType) ?>
                                            </span>
                                            <?php if (!empty($su['procedure_name'])): ?>
                                                <span class="block text-[10px] text-teal-700 font-normal">For: <?= htmlspecialchars($su['procedure_name']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                            <span class="font-bold text-slate-900"><?= (int)$su['quantity_used'] ?> <?= htmlspecialchars($su['unit_of_measure']) ?></span>
                                            <span class="block text-[10px] text-slate-400">(<?= (int)($su['current_stock'] ?? 0) ?> avail. now)</span>
                                        </td>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                            <span class="inline-block px-2 py-0.5 rounded border text-[10px] font-bold <?= $stClass ?>">
                                                <?= $stLabel ?>
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-600 whitespace-nowrap text-[11px]">
                                            Req: <?= htmlspecialchars($su['requested_by_name'] ?? $su['recorded_by_name']) ?>
                                            <?php if (!empty($su['issued_by_name'])): ?>
                                                <span class="block text-[10px] text-slate-400">Issued: <?= htmlspecialchars($su['issued_by_name']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-500">
                                            <span><?= htmlspecialchars($su['notes'] ?: '-') ?></span>
                                            <?php if ($suStatus === 'pending'): ?>
                                                <form action="<?= BASE_URL ?>/index.php?page=inventory_cancel_request" method="POST" class="inline ml-2">
                                                    <input type="hidden" name="usage_id" value="<?= (int)$su['id'] ?>">
                                                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                    <button type="submit" class="text-[10px] font-semibold text-rose-600 hover:underline cursor-pointer">Cancel</button>
                                                </form>
                                            <?php elseif ($suStatus === 'issued' && !$isSuCons && $canFulfillSupplies): ?>
                                                <form action="<?= BASE_URL ?>/index.php?page=inventory_return" method="POST" class="inline ml-2">
                                                    <input type="hidden" name="usage_id" value="<?= (int)$su['id'] ?>">
                                                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                    <button type="submit" class="px-2 py-0.5 bg-slate-800 hover:bg-black text-white rounded text-[10px] font-semibold cursor-pointer">
                                                        Mark Returned
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const TEMPLATES_MAP = <?= json_encode($templatesMap ?? [], JSON_HEX_TAG | JSON_HEX_AMP) ?>;

function renderChecklistHTML(trtId, prefix) {
    const tpl = TEMPLATES_MAP[trtId];
    if (!tpl || ((!tpl.auto_checked || !tpl.auto_checked.length) && (!tpl.checklist_option || !tpl.checklist_option.length))) {
        return '<p class="text-[11px] text-slate-400 italic">No preset PDF checklist mapped for this procedure — use the Manual Extra Supplies picker below.</p>';
    }

    const renderRow = (item, isChecked) => {
        const stock = parseInt(item.current_stock || 0, 10);
        const disabled = stock <= 0 ? 'disabled' : '';
        const checkedAttr = (isChecked && stock > 0) ? 'checked' : '';
        const typeTag = item.item_type === 'Consumable'
            ? (item.is_perishable ? '<span class="px-1 py-0.5 rounded bg-rose-50 text-rose-700 text-[9px] font-bold">Perishable</span>' : '<span class="px-1 py-0.5 rounded bg-teal-50 text-teal-700 text-[9px] font-bold">Consumable</span>')
            : `<span class="px-1 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[9px] font-bold">${item.item_type} (No Deduct)</span>`;
        const stockText = stock <= 0
            ? '<span class="text-rose-600 font-bold">0 avail. [OUT OF STOCK]</span>'
            : `<span class="${stock <= item.reorder_level && item.item_type === 'Consumable' ? 'text-amber-600' : 'text-emerald-700'} font-semibold">${stock} ${item.unit_of_measure} avail.</span>`;

        return `
            <div class="flex items-center justify-between gap-2 p-2 rounded-lg border ${isChecked ? 'bg-teal-50/50 border-teal-200' : 'bg-slate-50 border-slate-200'}">
                <label class="flex items-start gap-2 cursor-pointer flex-1 min-w-0">
                    <input type="checkbox" name="tpl_supply_ids[]" value="${item.supply_id}" ${checkedAttr} ${disabled} class="mt-0.5 rounded text-teal-600">
                    <div class="min-w-0">
                        <span class="font-semibold text-slate-900 text-[11px] block truncate">${item.item_name}</span>
                        <span class="flex flex-wrap items-center gap-1.5 text-[10px]">${typeTag} ${stockText}</span>
                    </div>
                </label>
                <input type="number" min="1" ${stock > 0 ? 'max="' + stock + '"' : ''} name="tpl_quantities[${item.supply_id}]" value="${item.default_qty || 1}" ${disabled}
                       class="w-14 p-1 bg-white border border-slate-200 rounded text-[11px] font-mono text-center">
            </div>`;
    };

    let html = '';
    if (tpl.auto_checked && tpl.auto_checked.length) {
        html += '<div><span class="text-[11px] font-bold text-teal-800 uppercase block mb-1.5">Auto-Filled Core Supplies &amp; Instruments (Editable)</span><div class="grid grid-cols-1 md:grid-cols-2 gap-1.5">';
        html += tpl.auto_checked.map(it => renderRow(it, true)).join('');
        html += '</div></div>';
    }
    if (tpl.checklist_option && tpl.checklist_option.length) {
        const listId = `${prefix}ChecklistDrawer`;
        html += `<div>
            <button type="button" onclick="document.getElementById('${listId}').classList.toggle('hidden')"
                    class="inline-flex items-center gap-1.5 text-[11px] font-bold text-slate-700 hover:text-teal-700 bg-slate-100 hover:bg-slate-200 px-3 py-1.5 rounded-lg cursor-pointer">
                <span>Procedure Form Checklist (${tpl.checklist_option.length} optional shades, wires, burs, forceps &amp; supplies)</span>
                <span>&#9662;</span>
            </button>
            <div id="${listId}" class="hidden mt-2 grid grid-cols-1 md:grid-cols-2 gap-1.5 max-h-64 overflow-y-auto p-2 bg-slate-50/70 rounded-xl border border-slate-200">
                ${tpl.checklist_option.map(it => renderRow(it, false)).join('')}
            </div>
        </div>`;
    }
    return html;
}

function updatePriceFromTreatment(select) {
    const opt = select.options[select.selectedIndex];
    if (opt && opt.dataset.price) {
        const inpPrice = document.getElementById('inpActualPrice');
        if (inpPrice) inpPrice.value = opt.dataset.price;
    }
    const target = document.getElementById('trtAutoFillTarget');
    const orthoWrap = document.getElementById('trtOrthoColorWrap');
    if (target) {
        target.innerHTML = opt && opt.value ? renderChecklistHTML(opt.value, 'trt') : '<p class="text-[11px] text-slate-400 italic">Select a treatment above to auto-fill its default supplies &amp; procedure checklist.</p>';
    }
    if (orthoWrap) {
        const cat = (opt && opt.dataset.category ? opt.dataset.category : '').toLowerCase();
        if (cat.includes('ortho') || cat.includes('braces')) {
            orthoWrap.classList.remove('hidden');
        } else {
            orthoWrap.classList.add('hidden');
        }
    }
}

function loadRequestFormChecklist(select) {
    const opt = select.options[select.selectedIndex];
    const target = document.getElementById('reqAutoFillTarget');
    const orthoWrap = document.getElementById('reqOrthoColorWrap');
    if (target) {
        target.innerHTML = opt && opt.value ? renderChecklistHTML(opt.value, 'req') : '';
    }
    if (orthoWrap) {
        const cat = (opt && opt.dataset.category ? opt.dataset.category : '').toLowerCase();
        if (cat.includes('ortho') || cat.includes('braces')) {
            orthoWrap.classList.remove('hidden');
        } else {
            orthoWrap.classList.add('hidden');
        }
    }
}

function addManualReqRow() {
    const container = document.getElementById('reqSupplyRowsContainer');
    if (!container) return;
    const firstRow = container.querySelector('.supply-row');
    if (!firstRow) return;
    const clone = firstRow.cloneNode(true);
    const sel = clone.querySelector('select');
    if (sel) sel.selectedIndex = 0;
    const qtyWrap = clone.querySelector('.supply-qty-wrap');
    if (qtyWrap) qtyWrap.classList.add('hidden');
    const qty = clone.querySelector('.supply-qty-input');
    if (qty) { qty.value = 1; qty.removeAttribute('max'); }
    const notice = clone.querySelector('.supply-stock-notice');
    if (notice) { notice.classList.add('hidden'); notice.textContent = ''; }
    const rmBtn = clone.querySelector('.remove-supply-row');
    if (rmBtn) rmBtn.classList.remove('hidden');
    container.appendChild(clone);
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function filterAppointmentSupplies(mode, btn) {
    document.querySelectorAll('.apt-sup-filter-btn').forEach(b => {
        b.classList.remove('bg-slate-900', 'text-white');
        b.classList.add('bg-slate-100', 'text-slate-700');
    });
    if (btn) {
        btn.classList.remove('bg-slate-100', 'text-slate-700', 'bg-indigo-50', 'text-indigo-700', 'bg-amber-50', 'text-amber-800');
        btn.classList.add('bg-slate-900', 'text-white');
    }
    const tbody = document.getElementById('appointmentSuppliesBody');
    if (!tbody) return;
    tbody.querySelectorAll('tr').forEach(row => {
        if (row.dataset.emptyRow === '1' || row.dataset.filterEmpty === '1') return;
        let show = true;
        if (mode === 'needs_return') show = (row.dataset.needsReturn === '1');
        else if (mode === 'pending') show = (row.dataset.supStatus === 'pending');
        else if (mode === 'consumable') show = (row.dataset.supCat === 'consumable');
        else if (mode === 'equipment') show = (row.dataset.supCat === 'equipment');
        row.dataset.filteredOut = show ? '0' : '1';
    });
    if (typeof window.refreshTablePagination === 'function') {
        window.refreshTablePagination(tbody, true);
    }
}

function removeManualReqRow(btn) {
    const container = document.getElementById('reqSupplyRowsContainer');
    const row = btn.closest('.supply-row');
    if (container && row && container.querySelectorAll('.supply-row').length > 1) {
        row.remove();
    }
}

function onSupplySelected(select) {
    const opt = select.options[select.selectedIndex];
    const row = select.closest('.supply-row');
    if (!row) return;
    const notice = row.querySelector('.supply-stock-notice');
    const qtyInput = row.querySelector('.supply-qty-input');
    const qtyWrap = row.querySelector('.supply-qty-wrap');
    if (!notice || !qtyInput) return;

    if (opt && opt.value && opt.dataset.stock !== undefined) {
        if (qtyWrap) qtyWrap.classList.remove('hidden');
        const stock = parseInt(opt.dataset.stock, 10);
        const unit = opt.dataset.unit || 'units';
        qtyInput.max = stock;
        notice.classList.remove('hidden');
        if (stock <= 0) {
            notice.className = 'supply-stock-notice text-[11px] font-semibold mt-1 text-rose-600';
            notice.textContent = '❌ Out of stock in clinic inventory.';
        } else if (stock <= 10) {
            notice.className = 'supply-stock-notice text-[11px] font-semibold mt-1 text-amber-600';
            notice.textContent = `⚠️ Available in clinic inventory: ${stock} ${unit} (Low Stock)`;
        } else {
            notice.className = 'supply-stock-notice text-[11px] font-semibold mt-1 text-emerald-600';
            notice.textContent = `✓ Available in clinic inventory: ${stock} ${unit}`;
        }
    } else {
        if (qtyWrap) qtyWrap.classList.add('hidden');
        qtyInput.value = 1;
        qtyInput.removeAttribute('max');
        notice.classList.add('hidden');
    }
}

function addSupplyBatchRow() {
    const container = document.getElementById('supplyRowsContainer');
    if (!container) return;
    const firstRow = container.querySelector('.supply-row');
    if (!firstRow) return;
    const clone = firstRow.cloneNode(true);
    const sel = clone.querySelector('select');
    if (sel) sel.selectedIndex = 0;
    const qty = clone.querySelector('.supply-qty-input');
    if (qty) {
        qty.value = 1;
        qty.removeAttribute('max');
    }
    const notice = clone.querySelector('.supply-stock-notice');
    if (notice) {
        notice.classList.add('hidden');
        notice.textContent = '';
    }
    const rmBtn = clone.querySelector('.remove-supply-row');
    if (rmBtn) rmBtn.classList.remove('hidden');
    container.appendChild(clone);
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function removeSupplyBatchRow(btn) {
    const container = document.getElementById('supplyRowsContainer');
    const row = btn.closest('.supply-row');
    if (container && row && container.querySelectorAll('.supply-row').length > 1) {
        row.remove();
    }
}

function onTreatmentSupplySelected(select) {
    const row = select.closest('.trt-supply-row');
    if (!row) return;
    const qtyWrap = row.querySelector('.trt-supply-qty-wrap');
    const qtyInput = row.querySelector('.trt-supply-qty');
    if (select.value) {
        if (qtyWrap) qtyWrap.classList.remove('hidden');
    } else {
        if (qtyWrap) qtyWrap.classList.add('hidden');
        if (qtyInput) qtyInput.value = 1;
    }
}

function addTreatmentSupplyRow() {
    const container = document.getElementById('treatmentSupplyRowsContainer');
    if (!container) return;
    const firstRow = container.querySelector('.trt-supply-row');
    if (!firstRow) return;
    const clone = firstRow.cloneNode(true);
    const sel = clone.querySelector('select');
    if (sel) sel.selectedIndex = 0;
    const qtyWrap = clone.querySelector('.trt-supply-qty-wrap');
    if (qtyWrap) qtyWrap.classList.add('hidden');
    const qty = clone.querySelector('.trt-supply-qty');
    if (qty) qty.value = 1;
    const rmBtn = clone.querySelector('.remove-trt-supply-row');
    if (rmBtn) rmBtn.classList.remove('hidden');
    container.appendChild(clone);
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function removeTreatmentSupplyRow(btn) {
    const container = document.getElementById('treatmentSupplyRowsContainer');
    const row = btn.closest('.trt-supply-row');
    if (container && row && container.querySelectorAll('.trt-supply-row').length > 1) {
        row.remove();
    }
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

