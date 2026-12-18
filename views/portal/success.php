<?php
require_once __DIR__ . '/../../config/constants.php';

$refCode      = $appointment['appointment_code'] ?? 'PENDING';
$patientName  = $appointment['guest_name'] ?? ($fullName ?? 'Guest Patient');
$patientPhone = $appointment['guest_phone'] ?? ($data['guest_phone'] ?? '');
$apptDate     = !empty($appointment['appointment_date']) ? date('F j, Y', strtotime($appointment['appointment_date'])) : '—';
$apptDay      = !empty($appointment['appointment_date']) ? date('l', strtotime($appointment['appointment_date'])) : '';
$apptTime     = !empty($appointment['appointment_time']) ? date('h:i A', strtotime($appointment['appointment_time'])) : '—';
$concern      = $appointment['dental_concern'] ?? ($concern ?? 'General Consultation');
$branchName   = !empty($appointment['branch_name']) ? $appointment['branch_name'] : 'Main Clinic';
$dentistName  = !empty($appointment['preferred_dentist_name']) ? $appointment['preferred_dentist_name'] : 'Any Available Dentist';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed — <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Playfair+Display:ital,wght@0,500;0,600;1,400;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        serif: ['"Playfair Display"', 'Georgia', 'serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            background-color: #FAF9F5;
            color: #141414;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        }
        @media print {
            .no-print { display: none !important; }
            body { background-color: #FFFFFF !important; }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col antialiased selection:bg-stone-950 selection:text-[#FAF9F5]">

    <!-- Top Architectural Bar -->
    <header class="no-print border-b border-black/15 bg-[#FAF9F5]/95 backdrop-blur-sm sticky top-0 z-20">
        <div class="max-w-5xl mx-auto px-5 sm:px-8 h-16 flex items-center justify-between">
            <a href="<?= BASE_URL ?>/index.php" class="flex items-center gap-3 group">
                <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="<?= APP_NAME ?>" class="h-9 w-9 object-contain">
                <div class="leading-tight">
                    <span class="block text-xs font-bold tracking-[0.2em] uppercase text-stone-950">Sison Dental Clinic</span>
                    <span class="block font-mono text-[10px] tracking-[0.16em] uppercase text-stone-500">Patient Booking Portal</span>
                </div>
            </a>
            <a href="<?= BASE_URL ?>/index.php" class="inline-flex items-center gap-2 font-mono text-[11px] uppercase tracking-[0.16em] text-stone-700 hover:text-stone-950 transition">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span class="hidden sm:inline">Clinic Home</span>
            </a>
        </div>
    </header>

    <!-- Main Confirmation Dossier -->
    <main class="flex-1 flex items-center justify-center px-4 sm:px-8 py-10 sm:py-14">
        <div class="w-full max-w-3xl">

            <!-- Status Eyebrow -->
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <span class="font-mono text-[11px] uppercase tracking-[0.2em] text-stone-500">
                    Appointment Dossier · Online Portal
                </span>
                <span class="inline-flex items-center gap-2 px-3 py-1 border border-stone-950 bg-[#EFECE6] font-mono text-[10px] font-semibold uppercase tracking-[0.16em] text-stone-950">
                    <span class="w-1.5 h-1.5 bg-emerald-700"></span>
                    Request Received
                </span>
            </div>

            <!-- Primary Framed Card -->
            <section class="bg-white border border-stone-950 shadow-[8px_8px_0px_0px_rgba(20,20,20,0.08)]">

                <!-- Hero Confirmation Header -->
                <div class="p-6 sm:p-10 border-b border-black/15 bg-[#EFECE6]/55">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-6">
                        <div class="space-y-3 max-w-xl">
                            <div class="inline-flex items-center justify-center w-10 h-10 bg-stone-950 text-[#FAF9F5]">
                                <i data-lucide="check" class="w-5 h-5"></i>
                            </div>
                            <h1 class="text-3xl sm:text-4xl font-semibold tracking-tight text-stone-950 leading-[1.15]">
                                Booking <span class="font-serif italic font-medium">Confirmed</span> in Queue.
                            </h1>
                            <p class="text-sm text-stone-600 leading-relaxed">
                                Your appointment request has been forwarded to our front desk team. Keep your reference code below for quick check-in or schedule updates.
                            </p>
                        </div>

                        <!-- Reference Code Box -->
                        <div class="sm:text-right shrink-0 border border-stone-950 bg-white px-5 py-4">
                            <span class="block font-mono text-[10px] uppercase tracking-[0.18em] text-stone-500 mb-1">
                                Booking Reference
                            </span>
                            <div class="flex sm:justify-end items-center gap-2.5">
                                <span id="ref-code-text" class="font-mono text-lg sm:text-xl font-semibold tracking-wider text-stone-950">
                                    <?= htmlspecialchars($refCode) ?>
                                </span>
                                <button type="button" onclick="copyReferenceCode()" title="Copy booking reference" class="no-print p-1.5 border border-black/15 hover:border-stone-950 hover:bg-[#EFECE6] text-stone-700 transition">
                                    <i id="copy-icon" data-lucide="copy" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                            <span id="copy-feedback" class="hidden font-mono text-[10px] uppercase tracking-[0.14em] text-emerald-700 mt-1 block">
                                Copied to clipboard
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Structured Details Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 border-b border-black/15">
                    <div class="p-5 sm:p-6 sm:border-b sm:border-r border-black/15">
                        <span class="block font-mono text-[10px] uppercase tracking-[0.18em] text-stone-500 mb-1.5">
                            Patient Name
                        </span>
                        <p class="text-sm font-semibold text-stone-950">
                            <?= htmlspecialchars($patientName) ?>
                        </p>
                        <?php if (!empty($patientPhone)): ?>
                            <p class="font-mono text-xs text-stone-500 mt-1">
                                <?= htmlspecialchars($patientPhone) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="p-5 sm:p-6 sm:border-b border-black/15">
                        <span class="block font-mono text-[10px] uppercase tracking-[0.18em] text-stone-500 mb-1.5">
                            Requested Schedule
                        </span>
                        <p class="text-sm font-semibold text-stone-950">
                            <?= htmlspecialchars($apptDate) ?>
                            <span class="text-stone-400 font-normal mx-1">·</span>
                            <?= htmlspecialchars($apptTime) ?>
                        </p>
                        <?php if (!empty($apptDay)): ?>
                            <p class="font-mono text-xs text-stone-500 mt-1">
                                <?= htmlspecialchars($apptDay) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="p-5 sm:p-6 sm:border-r border-black/15">
                        <span class="block font-mono text-[10px] uppercase tracking-[0.18em] text-stone-500 mb-1.5">
                            Clinic Branch &amp; Dentist
                        </span>
                        <p class="text-sm font-semibold text-stone-950">
                            <?= htmlspecialchars($branchName) ?>
                        </p>
                        <p class="text-xs text-stone-600 mt-1">
                            <?= htmlspecialchars($dentistName) ?>
                        </p>
                    </div>

                    <div class="p-5 sm:p-6">
                        <span class="block font-mono text-[10px] uppercase tracking-[0.18em] text-stone-500 mb-1.5">
                            Dental Concern
                        </span>
                        <p class="text-sm font-semibold text-stone-950 break-words">
                            <?= htmlspecialchars($concern) ?>
                        </p>
                    </div>
                </div>

                <!-- What Happens Next Strip -->
                <div class="p-6 sm:p-8 bg-[#FAF9F5] border-b border-black/15">
                    <span class="block font-mono text-[10px] uppercase tracking-[0.18em] text-stone-500 mb-4">
                        What Happens Next
                    </span>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 text-xs">
                        <div class="flex items-start gap-3">
                            <span class="font-mono text-[11px] font-semibold px-2 py-0.5 border border-stone-950 bg-white text-stone-950 shrink-0">01</span>
                            <div>
                                <p class="font-semibold text-stone-950">Front Desk Review</p>
                                <p class="text-stone-600 mt-0.5 leading-relaxed">Our receptionist verifies chair and dentist availability.</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="font-mono text-[11px] font-semibold px-2 py-0.5 border border-stone-950 bg-white text-stone-950 shrink-0">02</span>
                            <div>
                                <p class="font-semibold text-stone-950">Slot Confirmation</p>
                                <p class="text-stone-600 mt-0.5 leading-relaxed">We will reach out via SMS or call to finalize your visit.</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="font-mono text-[11px] font-semibold px-2 py-0.5 border border-stone-950 bg-white text-stone-950 shrink-0">03</span>
                            <div>
                                <p class="font-semibold text-stone-950">Clinic Check-In</p>
                                <p class="text-stone-600 mt-0.5 leading-relaxed">Arrive 10 minutes early and present your reference code.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Footer -->
                <div class="no-print p-6 sm:px-8 sm:py-6 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 bg-white">
                    <button type="button" onclick="window.print()" class="inline-flex items-center justify-center gap-2 px-4 py-3 border border-black/20 hover:border-stone-950 text-stone-700 hover:text-stone-950 font-mono text-[11px] uppercase tracking-[0.16em] transition">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                        Print / Save Slip
                    </button>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <a href="<?= BASE_URL ?>/index.php" class="inline-flex items-center justify-center gap-2 px-5 py-3 border border-stone-950 text-stone-950 hover:bg-[#EFECE6] font-mono text-[11px] font-semibold uppercase tracking-[0.16em] transition text-center">
                            Back to Clinic Home
                        </a>
                        <a href="<?= BASE_URL ?>/index.php#booking-form" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-stone-950 hover:bg-stone-800 text-[#FAF9F5] font-mono text-[11px] font-semibold uppercase tracking-[0.16em] transition text-center">
                            <span>Book Another Appointment</span>
                            <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Minimal Footer -->
    <footer class="no-print border-t border-black/10 py-5 px-5 sm:px-8">
        <div class="max-w-5xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 font-mono text-[10px] uppercase tracking-[0.16em] text-stone-500">
            <span><?= APP_NAME ?></span>
            <span>Architectural Dental Care · Online Scheduling</span>
        </div>
    </footer>

    <script>
        lucide.createIcons();

        function copyReferenceCode() {
            var codeEl = document.getElementById('ref-code-text');
            var feedbackEl = document.getElementById('copy-feedback');
            if (!codeEl || !navigator.clipboard) return;
            navigator.clipboard.writeText(codeEl.textContent.trim()).then(function () {
                if (feedbackEl) {
                    feedbackEl.classList.remove('hidden');
                    setTimeout(function () {
                        feedbackEl.classList.add('hidden');
                    }, 2200);
                }
            });
        }
    </script>
</body>
</html>
