<?php
$patientFullName = trim($patient['first_name'] . (!empty($patient['middle_initial']) ? ' ' . $patient['middle_initial'] : '') . ' ' . $patient['last_name']);
$pageTitle = 'Patient Record: ' . htmlspecialchars($patientFullName);
require_once __DIR__ . '/../layouts/header.php';

$pda = !empty($patient['pda_medical_history']) ? (json_decode($patient['pda_medical_history'], true) ?: []) : [];
$hasContractFile = false;
$hasPdaFile = false;
foreach ($files as $fItem) {
    if (($fItem['document_type'] ?? '') === 'Contract') $hasContractFile = true;
    if (($fItem['document_type'] ?? '') === 'PDA Medical History') $hasPdaFile = true;
}
$contractOk = !empty($patient['contract_signed']) || $hasContractFile;
$pdaOk = !empty($pda) || $hasPdaFile;

$allowedTabs = ['documents', 'profile', 'contracts', 'treatment', 'invoices'];
$activeTab = in_array($_GET['tab'] ?? '', $allowedTabs, true) ? $_GET['tab'] : 'profile';
?>

<!-- Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div class="flex items-center space-x-4">
        <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-teal-600 to-cyan-500 text-white font-bold text-xl flex items-center justify-center shadow-md shadow-teal-500/20 flex-shrink-0">
            <?= strtoupper(substr($patient['first_name'], 0, 1) . substr($patient['last_name'], 0, 1)) ?>
        </div>
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-2xl font-bold text-slate-900 tracking-tight"><?= htmlspecialchars($patientFullName) ?></h2>
                <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-200 text-slate-700"><?= htmlspecialchars($patient['patient_code']) ?></span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                <?= ucfirst($patient['gender']) ?> • <?= $patient['date_of_birth'] ? (date('Y') - date('Y', strtotime($patient['date_of_birth']))) . ' years old (' . date('M d, Y', strtotime($patient['date_of_birth'])) . ')' : 'DOB not provided' ?>
                • <strong class="text-teal-700 font-semibold">Occupation: <?= htmlspecialchars($patient['occupation'] ?: 'Not Specified') ?></strong>
            </p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
        <a href="<?= BASE_URL ?>/index.php?page=appointment_create&patient_id=<?= $patient['id'] ?>" 
           class="px-4 py-2.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-xl shadow-xs transition flex items-center space-x-1.5">
            <i data-lucide="calendar-plus" class="w-4 h-4"></i>
            <span>Schedule Appointment</span>
        </a>
        <a href="<?= BASE_URL ?>/index.php?page=patients" class="px-4 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold rounded-xl transition">
            Back
        </a>
    </div>
</div>

<!-- Organized Patient Record Tabs -->
<div class="mb-6 bg-white rounded-2xl border border-slate-200 shadow-xs p-1.5 overflow-x-auto">
    <div class="flex items-center space-x-1 min-w-max" role="tablist">
        <button type="button" onclick="switchPatientTab('documents')" data-tab-btn="documents"
                class="patient-tab-btn px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center space-x-2 transition cursor-pointer <?= $activeTab === 'documents' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
            <i data-lucide="folder-open" class="w-4 h-4"></i>
            <span>Documents</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold <?= $activeTab === 'documents' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' ?>"><?= count($files) ?></span>
        </button>

        <button type="button" onclick="switchPatientTab('profile')" data-tab-btn="profile"
                class="patient-tab-btn px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center space-x-2 transition cursor-pointer <?= $activeTab === 'profile' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
            <i data-lucide="user" class="w-4 h-4"></i>
            <span>Patient Profile</span>
        </button>

        <button type="button" onclick="switchPatientTab('contracts')" data-tab-btn="contracts"
                class="patient-tab-btn px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center space-x-2 transition cursor-pointer <?= $activeTab === 'contracts' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
            <i data-lucide="file-signature" class="w-4 h-4"></i>
            <span>Contracts &amp; PDA</span>
            <span class="w-2 h-2 rounded-full <?= ($contractOk && $pdaOk) ? 'bg-emerald-500' : 'bg-amber-400' ?>"></span>
        </button>

        <button type="button" onclick="switchPatientTab('treatment')" data-tab-btn="treatment"
                class="patient-tab-btn px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center space-x-2 transition cursor-pointer <?= $activeTab === 'treatment' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
            <i data-lucide="stethoscope" class="w-4 h-4"></i>
            <span>Treatment History</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold <?= $activeTab === 'treatment' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' ?>"><?= count($treatmentHistory) ?></span>
        </button>

        <button type="button" onclick="switchPatientTab('invoices')" data-tab-btn="invoices"
                class="patient-tab-btn px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center space-x-2 transition cursor-pointer <?= $activeTab === 'invoices' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
            <i data-lucide="receipt" class="w-4 h-4"></i>
            <span>Invoices</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold <?= $activeTab === 'invoices' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' ?>"><?= count($invoices) ?></span>
        </button>
    </div>
</div>

<!-- TAB 1: DOCUMENTS -->
<div id="tab-panel-documents" class="patient-tab-panel <?= $activeTab === 'documents' ? '' : 'hidden' ?>">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Upload Form -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 self-start">
            <h3 class="text-sm font-bold text-slate-900 mb-1 flex items-center space-x-2">
                <i data-lucide="upload" class="w-4 h-4 text-teal-600"></i>
                <span>Upload X-Ray or Document</span>
            </h3>
            <p class="text-xs text-slate-500 mb-4">Attach signed contracts, PDA forms, radiographs, or clinical records.</p>

            <form action="<?= BASE_URL ?>/index.php?page=patient_upload_file" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">

                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Document Type</label>
                    <select name="document_type" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                        <option value="Contract">Patient Contract / Consent</option>
                        <option value="PDA Medical History">PDA Medical History Record</option>
                        <option value="X-Ray">Dental X-Ray / Radiograph</option>
                        <option value="Other">Other Clinical Document</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Document Title / View</label>
                    <input type="text" name="file_title" required placeholder="e.g. Signed Consent Contract, Panoramic X-Ray" 
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Choose File (JPG, PNG, PDF)</label>
                    <input type="file" name="patient_file" required accept=".jpg,.jpeg,.png,.pdf,.webp,.dcm" 
                           class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-600 file:text-white hover:file:bg-teal-700">
                </div>

                <button type="submit" class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl text-xs transition cursor-pointer">
                    Upload Attachment
                </button>
            </form>
        </div>

        <!-- Uploaded Files List -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Attached X-Rays &amp; Clinical Documents</h3>
                    <p class="text-xs text-slate-500">All uploaded files associated with this patient's EMR.</p>
                </div>
            </div>

            <?php if (empty($files)): ?>
                <div class="py-12 text-center text-slate-400 text-xs italic">
                    No X-rays, contracts, or documents attached yet.
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <?php foreach ($files as $f): ?>
                        <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between hover:bg-white transition">
                            <div class="min-w-0 pr-3">
                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-teal-50 text-teal-700 border border-teal-200 mb-1">
                                    <?= htmlspecialchars($f['document_type'] ?? 'Other') ?>
                                </span>
                                <a href="<?= BASE_URL ?>/<?= htmlspecialchars($f['file_path']) ?>" target="_blank" class="font-bold text-slate-900 hover:text-teal-600 truncate block">
                                    <?= htmlspecialchars($f['file_title']) ?>
                                </a>
                                <span class="text-[10px] text-slate-400 block mt-0.5">
                                    <?= date('M d, Y', strtotime($f['uploaded_at'])) ?> • <?= round($f['file_size_bytes'] / 1024, 1) ?> KB
                                </span>
                            </div>
                            <div class="flex items-center space-x-1.5 flex-shrink-0">
                                <a href="<?= BASE_URL ?>/<?= htmlspecialchars($f['file_path']) ?>" target="_blank" title="Preview / Open" class="p-1.5 bg-white border border-slate-200 rounded-lg text-slate-600 hover:text-teal-600">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>
                                <form action="<?= BASE_URL ?>/index.php?page=patient_delete_file" method="POST" onsubmit="return confirm('Delete this file?');" class="inline">
                                    <input type="hidden" name="file_id" value="<?= $f['id'] ?>">
                                    <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">
                                    <button type="submit" title="Remove" class="p-1.5 bg-white border border-slate-200 rounded-lg text-rose-500 hover:text-rose-700">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- TAB 2: PATIENT PROFILE -->
<div id="tab-panel-profile" class="patient-tab-panel <?= $activeTab === 'profile' ? '' : 'hidden' ?>">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Demographics & Contact Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4 flex items-center space-x-2">
                <i data-lucide="contact" class="w-4 h-4 text-teal-600"></i>
                <span>Contact &amp; Demographics</span>
            </h3>

            <div class="space-y-3.5 text-xs">
                <div class="flex justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Full Name:</span>
                    <span class="font-bold text-slate-900"><?= htmlspecialchars($patientFullName) ?></span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Occupation:</span>
                    <span class="font-bold text-slate-900"><?= htmlspecialchars($patient['occupation'] ?: 'None Specified') ?></span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Phone:</span>
                    <span class="font-mono font-semibold text-slate-800"><?= htmlspecialchars($patient['phone']) ?></span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Email:</span>
                    <span class="font-medium text-slate-800"><?= htmlspecialchars($patient['email'] ?: 'No email') ?></span>
                </div>
                <div class="pt-1">
                    <span class="text-slate-500 block mb-1.5">Residential Address:</span>
                    <p class="text-slate-700 bg-slate-50 p-3 rounded-xl border border-slate-200/60"><?= htmlspecialchars($patient['address'] ?: 'Not recorded') ?></p>
                </div>
            </div>
        </div>

        <!-- Medical Alerts & Allergies -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
            <h3 class="text-xs font-bold uppercase tracking-wider text-rose-500 mb-4 flex items-center space-x-2">
                <i data-lucide="shield-alert" class="w-4 h-4 text-rose-600"></i>
                <span>Clinical &amp; Medical Alerts</span>
            </h3>

            <div class="space-y-4 text-xs">
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200">
                    <span class="font-bold text-rose-900 uppercase text-[10px] block mb-1">Known Drug / Latex Allergies:</span>
                    <p class="text-rose-800 font-medium"><?= htmlspecialchars($patient['allergies'] ?: 'No known drug allergies reported.') ?></p>
                </div>

                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200">
                    <span class="font-bold text-amber-900 uppercase text-[10px] block mb-1">Systemic Medical History:</span>
                    <p class="text-amber-800"><?= htmlspecialchars($patient['medical_history'] ?: 'No systemic illnesses reported.') ?></p>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                    <div>
                        <span class="font-bold text-slate-700 block">Contract &amp; PDA Medical Record</span>
                        <span class="text-[11px] text-slate-500">
                            Contract: <strong><?= $contractOk ? 'On File' : 'Missing' ?></strong> •
                            PDA History: <strong><?= $pdaOk ? 'Recorded' : 'Pending' ?></strong>
                        </span>
                    </div>
                    <button type="button" onclick="switchPatientTab('contracts')" class="px-3 py-1.5 bg-slate-900 text-white rounded-lg font-semibold text-[11px] cursor-pointer">
                        Open Contracts &rarr;
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- TAB 3: CONTRACTS & PDA MEDICAL HISTORY -->
<div id="tab-panel-contracts" class="patient-tab-panel <?= $activeTab === 'contracts' ? '' : 'hidden' ?>">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5 pb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-bold text-slate-900">Patient Contract &amp; PDA Medical History Record</h3>
                <p class="text-xs text-slate-500">All patients require a signed clinic contract and Philippine Dental Association (PDA) medical history. Medical records auto-delete after 3 years of inactivity.</p>
            </div>
            <div class="flex flex-wrap gap-2 flex-shrink-0">
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase border <?= $contractOk ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' ?>">
                    Contract: <?= $contractOk ? 'On File' : 'Missing' ?>
                </span>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase border <?= $pdaOk ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' ?>">
                    PDA History: <?= $pdaOk ? 'Recorded' : 'Pending' ?>
                </span>
            </div>
        </div>

        <?php if (!empty($patient['medical_history_purged_at'])): ?>
            <div class="mb-4 p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                <strong>Retention Notice:</strong> Previous medical history and clinical attachments were automatically purged on <?= date('M d, Y', strtotime($patient['medical_history_purged_at'])) ?> due to 3+ years of inactivity. Re-enter below if the patient has returned.
            </div>
        <?php endif; ?>

        <form id="contractPdaForm" action="<?= BASE_URL ?>/index.php?page=patient_save_clinical" method="POST" class="space-y-5 text-xs">
            <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">
            <input type="hidden" name="contract_signature_data" id="contractSignatureData" value="">
            <input type="hidden" name="clear_signature" id="clearSignatureFlag" value="0">

            <?php $savedSigPath = $pda['contract_signature_path'] ?? ''; ?>

            <!-- Mock Contract Paper & Pre-Surgery Informed Consent -->
            <div class="border border-slate-300 rounded-xl bg-[#FAF9F5] p-5 sm:p-7 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 pb-3 border-b border-slate-300">
                    <div>
                        <span class="font-mono text-[10px] uppercase tracking-[0.18em] text-slate-500 block">Sison Dental Clinic · Pre-Operative Agreement</span>
                        <h4 class="text-base font-bold text-slate-900 mt-0.5">Informed Consent &amp; Dental / Surgical Treatment Contract</h4>
                    </div>
                    <div class="sm:text-right font-mono text-[11px] text-slate-600">
                        <div>Patient: <strong class="text-slate-900"><?= htmlspecialchars($patientFullName) ?></strong></div>
                        <div>ID: <strong class="text-slate-900"><?= htmlspecialchars($patient['patient_code']) ?></strong></div>
                    </div>
                </div>

                <div class="space-y-2.5 text-[12px] leading-relaxed text-slate-700 bg-white border border-slate-200 rounded-lg p-4 max-h-56 overflow-y-auto">
                    <p><strong>1. Consent to Examination, Dental &amp; Surgical Procedures:</strong> I hereby authorize the attending dentist(s) and clinical staff of <strong>Sison Dental Clinic</strong> to perform diagnostic examinations, radiographs, local anesthesia, oral surgery, tooth extractions, restorative, and/or orthodontic procedures as clinically indicated and explained to me prior to treatment.</p>
                    <p><strong>2. Disclosure of Risks &amp; Alternatives:</strong> I acknowledge that dental and surgical procedures carry potential risks (including swelling, bleeding, temporary numbness, infection, or discomfort) and that no specific outcome is guaranteed. I have had the opportunity to ask questions and understand alternative treatment options.</p>
                    <p><strong>3. Accurate Medical &amp; PDA History:</strong> I certify that the Philippine Dental Association (PDA) medical history, allergies, medications, and systemic conditions recorded below are true and complete to the best of my knowledge.</p>
                    <p><strong>4. Financial &amp; Post-Operative Care Responsibility:</strong> I agree to the applicable procedure and laboratory fees discussed with me and commit to following all post-operative care and follow-up instructions. I understand medical records are retained securely and auto-purged after 3 years of inactivity.</p>
                </div>

                <!-- Touch / Finger Signature Pad -->
                <div class="pt-2">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div>
                            <span class="block text-xs font-bold text-slate-900">Patient / Guardian Digital Signature (Sign on Tablet Screen)</span>
                            <span class="block text-[11px] text-slate-500">Use your finger, stylus, or mouse inside the box below before saving.</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <?php if (!empty($savedSigPath)): ?>
                                <button type="button" id="btnResignContract" onclick="enableContractResign()"
                                        class="px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-[11px] font-semibold rounded-lg transition cursor-pointer">
                                    Re-sign on Screen
                                </button>
                            <?php endif; ?>
                            <button type="button" id="btnClearSignature" onclick="clearContractSignature()"
                                    class="px-3 py-1.5 bg-white border border-slate-300 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 text-slate-700 text-[11px] font-semibold rounded-lg transition cursor-pointer <?= !empty($savedSigPath) ? 'hidden' : '' ?>">
                                Clear Signature
                            </button>
                        </div>
                    </div>

                    <?php if (!empty($savedSigPath)): ?>
                        <div id="savedSignaturePreview" class="bg-white border border-slate-300 rounded-xl p-4 flex flex-col items-center justify-center">
                            <img src="<?= BASE_URL ?>/<?= htmlspecialchars($savedSigPath) ?>" alt="Patient Digital Signature" class="max-h-28 object-contain">
                            <span class="mt-2 font-mono text-[10px] uppercase tracking-wider text-emerald-700 font-semibold">
                                Signed Electronically<?= !empty($patient['contract_signed_at']) ? ' on ' . date('M d, Y', strtotime($patient['contract_signed_at'])) : '' ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <div id="signatureCanvasWrapper" class="<?= !empty($savedSigPath) ? 'hidden' : '' ?>">
                        <div class="relative bg-white border-2 border-dashed border-slate-300 rounded-xl overflow-hidden">
                            <canvas id="contractSignaturePad" class="w-full h-40 block cursor-crosshair" style="touch-action: none;"></canvas>
                            <div class="pointer-events-none absolute bottom-3 left-6 right-6 border-b border-slate-300 flex justify-between text-[10px] font-mono uppercase tracking-wider text-slate-400">
                                <span>Sign above this line</span>
                                <span><?= htmlspecialchars($patientFullName) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contract Metadata Block -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <div class="flex items-center space-x-2 py-2">
                    <input type="checkbox" name="contract_signed" id="chkContractSigned" value="1" <?= !empty($patient['contract_signed']) ? 'checked' : '' ?> class="rounded text-teal-600">
                    <label for="chkContractSigned" class="font-bold text-slate-800 cursor-pointer">Patient Contract Signed</label>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Contract Date</label>
                    <input type="date" name="contract_signed_at" value="<?= htmlspecialchars($patient['contract_signed_at'] ?? date('Y-m-d')) ?>" class="w-full p-2.5 bg-white border border-slate-200 rounded-xl text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Contract Reference / Notes</label>
                    <input type="text" name="contract_notes" value="<?= htmlspecialchars($patient['contract_notes'] ?? '') ?>" placeholder="e.g. Ortho / Treatment Consent #..." class="w-full p-2.5 bg-white border border-slate-200 rounded-xl text-xs">
                </div>
            </div>

            <!-- PDA Medical History Fields -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Blood Pressure</label>
                    <input type="text" name="pda_bp" value="<?= htmlspecialchars($pda['blood_pressure'] ?? '') ?>" placeholder="e.g. 120/80 mmHg" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Attending Physician</label>
                    <input type="text" name="pda_physician" value="<?= htmlspecialchars($pda['physician'] ?? '') ?>" placeholder="Physician name (if any)" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Last Dental Visit</label>
                    <input type="text" name="pda_last_visit" value="<?= htmlspecialchars($pda['last_dental_visit'] ?? '') ?>" placeholder="e.g. 6 months ago" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Bleeding Tendency?</label>
                    <select name="pda_bleeding" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                        <option value="No" <?= ($pda['bleeding_history'] ?? 'No') === 'No' ? 'selected' : '' ?>>No</option>
                        <option value="Yes" <?= ($pda['bleeding_history'] ?? '') === 'Yes' ? 'selected' : '' ?>>Yes (Caution)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Pregnant / Nursing?</label>
                    <select name="pda_pregnant" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                        <option value="N/A" <?= ($pda['pregnant'] ?? 'N/A') === 'N/A' ? 'selected' : '' ?>>N/A</option>
                        <option value="No" <?= ($pda['pregnant'] ?? '') === 'No' ? 'selected' : '' ?>>No</option>
                        <option value="Yes" <?= ($pda['pregnant'] ?? '') === 'Yes' ? 'selected' : '' ?>>Yes</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Current Medications</label>
                    <input type="text" name="pda_medications" value="<?= htmlspecialchars($pda['medications'] ?? '') ?>" placeholder="Maintenance drugs / none" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-rose-700 mb-1">Allergies (Drugs / Anesthesia / Latex)</label>
                    <input type="text" name="allergies" value="<?= htmlspecialchars($patient['allergies'] ?? '') ?>" placeholder="None reported" class="w-full p-2.5 bg-rose-50/40 border border-rose-200 rounded-xl text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-amber-800 mb-1">Systemic Conditions (HPN, Diabetes, Heart, Asthma)</label>
                    <input type="text" name="medical_history" value="<?= htmlspecialchars($patient['medical_history'] ?? '') ?>" placeholder="None reported" class="w-full p-2.5 bg-amber-50/40 border border-amber-200 rounded-xl text-xs">
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl shadow-xs transition cursor-pointer">
                    Save Contract &amp; PDA Medical Record
                </button>
            </div>
        </form>
    </div>
</div>

<!-- TAB 4: TREATMENT -->
<div id="tab-panel-treatment" class="patient-tab-panel <?= $activeTab === 'treatment' ? '' : 'hidden' ?>">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Clinical Treatment History</h3>
                <p class="text-xs text-slate-500">Comprehensive ledger of all procedures, attending dentists, and dental concerns.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 uppercase font-bold border-b border-slate-200">
                        <th class="py-3 px-3 whitespace-nowrap">Date</th>
                        <th class="py-3 px-3 whitespace-nowrap">Dental Concern / Chief Complaint</th>
                        <th class="py-3 px-3 whitespace-nowrap">Treatment Performed</th>
                        <th class="py-3 px-3 whitespace-nowrap">Attending Dentist</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Fee</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($treatmentHistory)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-8 text-slate-400 italic">No treatment history recorded for this patient.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($treatmentHistory as $th): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 px-3 font-mono font-medium text-slate-600 whitespace-nowrap">
                                    <?= date('M d, Y', strtotime($th['appointment_date'])) ?>
                                </td>
                                <td class="py-3 px-3 max-w-xs text-slate-700 font-medium">
                                    <?= htmlspecialchars($th['dental_concern']) ?>
                                    <?php if (!empty($th['consultation_notes'])): ?>
                                        <span class="block text-[11px] text-slate-500 font-normal mt-1">
                                            <strong>Doctor's Note:</strong> <?= htmlspecialchars($th['consultation_notes']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="font-bold text-slate-900 block"><?= htmlspecialchars($th['treatment_name']) ?></span>
                                    <?php if (!empty($th['notes'])): ?>
                                        <span class="text-[11px] text-slate-500 block"><?= htmlspecialchars($th['notes']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-3 text-teal-800 font-semibold whitespace-nowrap">
                                    <?= htmlspecialchars((stripos(trim($th['dentist_name']), 'Dr.') === 0 ? '' : 'Dr. ') . $th['dentist_name']) ?>
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                    <?= APP_CURRENCY ?><?= number_format($th['actual_price'], 2) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- TAB 5: INVOICES & MONTHLY PAYMENT PLANS -->
<div id="tab-panel-invoices" class="patient-tab-panel <?= $activeTab === 'invoices' ? '' : 'hidden' ?> space-y-6">
    <?php if (!empty($prevBalances['total_previous_balance']) && $prevBalances['total_previous_balance'] > 0): ?>
        <div class="bg-white rounded-xl border border-slate-200 border-l-4 border-l-rose-500 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs shadow-xs">
            <div>
                <span class="font-bold text-slate-900 uppercase tracking-wider text-[11px]">Total Unpaid Balance Carried Across Appointments</span>
                <p class="text-slate-500 mt-0.5">This remaining balance automatically carries forward to subsequent visits until fully settled.</p>
            </div>
            <span class="font-mono text-base font-extrabold text-rose-600"><?= APP_CURRENCY ?><?= number_format($prevBalances['total_previous_balance'], 2) ?></span>
        </div>
    <?php endif; ?>

    <!-- Monthly Payment Plans (Braces / Orthodontics) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Monthly Payment Plans (Braces &amp; Ongoing Contracts)</h3>
                <p class="text-xs text-slate-500">Track monthly orthodontic installments separately from ad-hoc additional fees (extraction, bracket loss).</p>
            </div>
            <?php if (Session::hasRole(['admin', 'front_desk'])): ?>
                <button type="button" onclick="document.getElementById('newPaymentPlanForm').classList.toggle('hidden')"
                        class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl transition cursor-pointer">
                    + New Monthly Plan
                </button>
            <?php endif; ?>
        </div>

        <?php if (Session::hasRole(['admin', 'front_desk'])): ?>
            <div id="newPaymentPlanForm" class="hidden mb-5 p-4 bg-slate-50 border border-slate-200 rounded-xl">
                <form action="<?= BASE_URL ?>/index.php?page=billing_create_plan" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Plan Title</label>
                        <input type="text" name="plan_title" value="Orthodontic Braces Installment Plan" required class="w-full p-2 bg-white border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Total Contract (<?= APP_CURRENCY ?>)</label>
                        <input type="number" step="0.01" min="1" name="total_contract_amount" required placeholder="e.g. 45000.00" class="w-full p-2 bg-white border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Initial Down Payment (<?= APP_CURRENCY ?>)</label>
                        <input type="number" step="0.01" min="0" name="down_payment" value="0.00" class="w-full p-2 bg-white border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Total Months</label>
                        <input type="number" min="1" name="total_months" value="18" required class="w-full p-2 bg-white border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Monthly Installment (<?= APP_CURRENCY ?>)</label>
                        <input type="number" step="0.01" min="0" name="monthly_installment" placeholder="Auto-computed if blank" class="w-full p-2 bg-white border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Start Date</label>
                        <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" class="w-full p-2 bg-white border border-slate-200 rounded-lg">
                    </div>
                    <div class="sm:col-span-3 flex justify-end gap-2 pt-1">
                        <button type="button" onclick="document.getElementById('newPaymentPlanForm').classList.add('hidden')" class="px-3 py-1.5 bg-slate-200 text-slate-700 rounded-lg font-semibold">Cancel</button>
                        <button type="submit" class="px-4 py-1.5 bg-teal-600 hover:bg-teal-700 text-white rounded-lg font-semibold">Create Monthly Plan</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <?php if (empty($paymentPlans)): ?>
            <p class="text-xs text-slate-400 italic py-3">No active monthly payment plans recorded for this patient.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($paymentPlans as $pp):
                    $ppSched = Invoice::getPlanScheduleSummary($pp);
                    $suggestedPay = $ppSched['next_due_amount'] > 0 ? $ppSched['next_due_amount'] : min((float)$pp['monthly_installment'], (float)$pp['remaining_balance']);
                ?>
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 text-xs space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <span class="font-bold text-slate-900 text-sm"><?= htmlspecialchars($pp['plan_title']) ?></span>
                                <span class="ml-2 px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-semibold uppercase"><?= htmlspecialchars($pp['status']) ?></span>
                                <?php if ($ppSched['advance_credit'] > 0): ?>
                                    <span class="ml-1.5 px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">
                                        Advance Credit: <?= APP_CURRENCY ?><?= number_format($ppSched['advance_credit'], 2) ?>
                                    </span>
                                <?php endif; ?>
                                <span class="block text-[11px] text-slate-500 mt-0.5">
                                    Started <?= date('M d, Y', strtotime($pp['start_date'])) ?> •
                                    Monthly: <strong><?= APP_CURRENCY ?><?= number_format($pp['monthly_installment'], 2) ?></strong> •
                                    Progress: <strong><?= (int)$pp['months_paid'] ?> / <?= (int)$pp['total_months'] ?> months</strong>
                                    <?php if (!empty($ppSched['next_due_date'])): ?>
                                        • Next Due (<?= date('M d, Y', strtotime($ppSched['next_due_date'])) ?>): <strong><?= APP_CURRENCY ?><?= number_format($ppSched['next_due_amount'], 2) ?></strong>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="sm:text-right font-mono">
                                <span class="text-slate-500">Contract: <?= APP_CURRENCY ?><?= number_format($pp['total_contract_amount'], 2) ?></span>
                                <span class="block font-bold <?= (float)$pp['remaining_balance'] > 0 ? 'text-rose-600' : 'text-emerald-600' ?>">
                                    Balance: <?= APP_CURRENCY ?><?= number_format($pp['remaining_balance'], 2) ?>
                                </span>
                            </div>
                        </div>

                        <?php if ((float)$pp['remaining_balance'] > 0 && Session::hasRole(['admin', 'front_desk'])): ?>
                            <form action="<?= BASE_URL ?>/index.php?page=billing_pay_plan" method="POST" class="grid grid-cols-1 sm:grid-cols-5 gap-2 pt-2 border-t border-slate-200">
                                <input type="hidden" name="plan_id" value="<?= (int)$pp['id'] ?>">
                                <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">
                                <input type="number" step="0.01" min="1" max="<?= (float)$pp['remaining_balance'] ?>" name="amount_paid"
                                       value="<?= $suggestedPay ?>" required
                                       class="p-2 bg-white border border-slate-200 rounded-lg font-mono font-bold" placeholder="Amount">
                                <select name="payment_method" class="p-2 bg-white border border-slate-200 rounded-lg">
                                    <option value="Cash">Cash</option>
                                    <option value="Online">Online</option>
                                    <option value="Card">Card</option>
                                </select>
                                <input type="text" name="reference_number" placeholder="Ref # (optional)" class="p-2 bg-white border border-slate-200 rounded-lg font-mono">
                                <input type="text" name="notes" placeholder="Month # / Note" class="p-2 bg-white border border-slate-200 rounded-lg">
                                <button type="submit" class="px-3 py-2 bg-teal-600 hover:bg-teal-700 text-white font-semibold rounded-lg transition cursor-pointer">
                                    Pay Installment
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Invoices &amp; Treatment Balances</h3>
                <p class="text-xs text-slate-500">Installments and outstanding balances for ongoing dental treatments.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 uppercase font-bold border-b border-slate-200">
                        <th class="py-2.5 px-3 whitespace-nowrap">Invoice #</th>
                        <th class="py-2.5 px-3 whitespace-nowrap">Date</th>
                        <th class="py-2.5 px-3 text-right whitespace-nowrap">Total Bill</th>
                        <th class="py-2.5 px-3 text-right whitespace-nowrap">Paid</th>
                        <th class="py-2.5 px-3 text-right whitespace-nowrap">Remaining Balance</th>
                        <th class="py-2.5 px-3 text-center whitespace-nowrap">Status</th>
                        <th class="py-2.5 px-3 text-center whitespace-nowrap">Receipt</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-6 text-slate-400 italic">No invoices issued.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-2.5 px-3 font-mono font-bold text-teal-700 whitespace-nowrap"><?= htmlspecialchars($inv['invoice_number']) ?></td>
                                <td class="py-2.5 px-3 whitespace-nowrap"><?= date('M d, Y', strtotime($inv['created_at'])) ?></td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap"><?= APP_CURRENCY ?><?= number_format($inv['total_amount'], 2) ?></td>
                                <td class="py-2.5 px-3 text-right font-mono text-emerald-600 font-bold whitespace-nowrap"><?= APP_CURRENCY ?><?= number_format($inv['paid_amount'], 2) ?></td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap <?= (float)$inv['balance_amount'] > 0 ? 'text-rose-600' : 'text-slate-400' ?>">
                                    <?= APP_CURRENCY ?><?= number_format($inv['balance_amount'], 2) ?>
                                </td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase <?= $inv['payment_status'] === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                        <?= str_replace('_', ' ', $inv['payment_status']) ?>
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    <a href="<?= BASE_URL ?>/index.php?page=invoice_view&id=<?= $inv['id'] ?>" class="text-teal-600 hover:text-teal-800 font-semibold underline">
                                        View / Pay
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function switchPatientTab(tabKey) {
    document.querySelectorAll('.patient-tab-panel').forEach(function(panel) {
        panel.classList.add('hidden');
    });
    var activePanel = document.getElementById('tab-panel-' + tabKey);
    if (activePanel) activePanel.classList.remove('hidden');

    document.querySelectorAll('.patient-tab-btn').forEach(function(btn) {
        var isMatch = (btn.getAttribute('data-tab-btn') === tabKey);
        if (isMatch) {
            btn.className = 'patient-tab-btn px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center space-x-2 transition cursor-pointer bg-slate-900 text-white shadow-xs';
        } else {
            btn.className = 'patient-tab-btn px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center space-x-2 transition cursor-pointer text-slate-600 hover:bg-slate-100 hover:text-slate-900';
        }
    });

    if (window.history && window.history.replaceState) {
        var url = new URL(window.location.href);
        url.searchParams.set('tab', tabKey);
        window.history.replaceState({}, '', url.toString());
    }
    if (tabKey === 'contracts') {
        setTimeout(resizeContractCanvas, 40);
    }
}

// Tablet / Finger & Mouse Signature Pad
(function() {
    var canvas = document.getElementById('contractSignaturePad');
    var form = document.getElementById('contractPdaForm');
    if (!canvas || !form) return;

    var ctx = canvas.getContext('2d');
    var drawing = false;
    var hasDrawn = false;

    window.resizeContractCanvas = function() {
        var wrapper = document.getElementById('signatureCanvasWrapper');
        if (!wrapper || wrapper.classList.contains('hidden')) return;
        var rect = canvas.getBoundingClientRect();
        if (rect.width <= 0) return;
        var dpr = window.devicePixelRatio || 1;
        canvas.width = Math.floor(rect.width * dpr);
        canvas.height = Math.floor(rect.height * dpr);
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.scale(dpr, dpr);
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.lineWidth = 2.4;
        ctx.strokeStyle = '#0f172a';
    };

    function getPos(e) {
        var rect = canvas.getBoundingClientRect();
        return {
            x: e.clientX - rect.left,
            y: e.clientY - rect.top
        };
    }

    canvas.addEventListener('pointerdown', function(e) {
        if (canvas.width === 0) resizeContractCanvas();
        drawing = true;
        hasDrawn = true;
        canvas.setPointerCapture(e.pointerId);
        var pos = getPos(e);
        ctx.beginPath();
        ctx.moveTo(pos.x, pos.y);
        var chk = document.getElementById('chkContractSigned');
        if (chk) chk.checked = true;
        var clrFlag = document.getElementById('clearSignatureFlag');
        if (clrFlag) clrFlag.value = '0';
    });

    canvas.addEventListener('pointermove', function(e) {
        if (!drawing) return;
        var pos = getPos(e);
        ctx.lineTo(pos.x, pos.y);
        ctx.stroke();
    });

    function endStroke() {
        if (!drawing) return;
        drawing = false;
        ctx.closePath();
    }

    canvas.addEventListener('pointerup', endStroke);
    canvas.addEventListener('pointercancel', endStroke);

    window.clearContractSignature = function() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasDrawn = false;
        var sigInput = document.getElementById('contractSignatureData');
        if (sigInput) sigInput.value = '';
        var clrFlag = document.getElementById('clearSignatureFlag');
        if (clrFlag) clrFlag.value = '1';
    };

    window.enableContractResign = function() {
        var preview = document.getElementById('savedSignaturePreview');
        var wrapper = document.getElementById('signatureCanvasWrapper');
        var btnClear = document.getElementById('btnClearSignature');
        var btnResign = document.getElementById('btnResignContract');
        if (preview) preview.classList.add('hidden');
        if (wrapper) wrapper.classList.remove('hidden');
        if (btnClear) btnClear.classList.remove('hidden');
        if (btnResign) btnResign.classList.add('hidden');
        resizeContractCanvas();
    };

    form.addEventListener('submit', function() {
        var sigInput = document.getElementById('contractSignatureData');
        if (sigInput && hasDrawn) {
            sigInput.value = canvas.toDataURL('image/png');
        }
    });

    window.addEventListener('resize', resizeContractCanvas);
    if (!document.getElementById('tab-panel-contracts').classList.contains('hidden')) {
        setTimeout(resizeContractCanvas, 40);
    }
})();
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
