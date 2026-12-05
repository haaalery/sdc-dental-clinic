<?php
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/session.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-[#FAF9F5] text-stone-900 antialiased min-h-screen flex flex-col lg:grid lg:grid-cols-12 select-none">

    <!-- LEFT PANEL (Desktop Architectural Brand Showcase — Matches Landing Page Aesthetic, Zero Round Borders) -->
    <aside class="hidden lg:flex lg:col-span-6 bg-white border-r border-[#E5E1D8] flex-col justify-between relative overflow-hidden p-10 xl:p-14">
        <!-- Subtle Monumental Watermark -->
        <div class="absolute -right-8 top-1/2 -translate-y-1/2 text-[20vw] font-black text-black/[0.02] pointer-events-none uppercase font-mono tracking-tighter select-none">
            SDC
        </div>

        <!-- Top Brand Bar -->
        <div class="relative z-10 flex items-center justify-between">
            <a href="<?= BASE_URL ?>/index.php" class="flex items-center space-x-3 group">
                <div class="w-10 h-10 bg-black flex items-center justify-center p-1.5 rounded-none flex-shrink-0">
                    <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="SDC Dental Care Logo" class="w-full h-full object-contain">
                </div>
                <div>
                    <span class="text-base font-extrabold text-black tracking-tight leading-none uppercase block">SDC DENTAL</span>
                    <span class="text-[9px] text-stone-500 font-mono tracking-[0.2em] uppercase font-bold mt-1 block">Clinical Atelier</span>
                </div>
            </a>

            <a href="<?= BASE_URL ?>/index.php"
               class="inline-flex items-center space-x-1.5 text-[10px] font-mono font-bold uppercase tracking-[0.2em] text-stone-500 hover:text-black transition">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Clinic Website</span>
            </a>
        </div>

        <!-- Center Editorial Statement + Layered 3D Tooth Accent -->
        <div class="relative z-10 my-auto py-10">
            <span class="text-[10px] font-mono uppercase tracking-[0.25em] font-bold text-stone-400 block mb-3">
                STAFF &amp; CLINICAL PORTAL
            </span>

            <h1 class="text-4xl xl:text-5xl font-black tracking-tight uppercase leading-[0.95] text-stone-950">
                CLINICAL<br>
                CARE<br>
                MANAGEMENT<span class="font-serif italic font-normal text-stone-400">.</span>
            </h1>

            <div class="w-6 h-[1.5px] bg-stone-400 my-5"></div>

            <p class="text-xs xl:text-sm text-stone-600 leading-relaxed max-w-md font-normal">
                Unified scheduling, patient records, treatment workflows, inventory control, and branch billing across Downtown and Tugbungan.
            </p>

            <!-- Subtle Visual Cutout Accent -->
            <div class="mt-8 flex items-center space-x-6 pt-8 border-t border-[#E5E1D8]">
                <div class="w-28 h-20 bg-[#FAF9F5] border border-[#E5E1D8] flex items-center justify-center p-2 overflow-hidden flex-shrink-0 rounded-none">
                    <img src="<?= BASE_URL ?>/assets/images/dental_tooth_mirror_base.png"
                         alt="SDC Dental Care"
                         class="h-full w-auto object-contain">
                </div>
                <div class="space-y-1">
                    <span class="text-[9px] font-mono uppercase tracking-[0.2em] text-stone-400 font-bold block">
                        AUTHORIZED ACCESS ONLY
                    </span>
                    <p class="text-xs font-bold text-stone-900 leading-snug">
                        Role-based access for Admin, Attending Dentists, Front Desk, and Dental Assistants.
                    </p>
                </div>
            </div>
        </div>

        <!-- Bottom Solid Black Strip -->
        <div class="relative z-10 bg-stone-950 text-white px-6 py-4 flex items-center justify-between rounded-none">
            <span class="text-[10px] font-mono uppercase tracking-[0.2em] text-stone-400">
                Downtown &amp; Tugbungan · Zamboanga City
            </span>
            <span class="inline-flex items-center space-x-1.5 text-[10px] font-mono font-bold uppercase tracking-widest text-emerald-400">
                <span class="w-1.5 h-1.5 bg-emerald-400"></span>
                <span>Secure Portal</span>
            </span>
        </div>
    </aside>

    <!-- RIGHT PANEL (Login Form Dossier — Zero Round Borders) -->
    <main class="flex-1 lg:col-span-6 flex flex-col justify-center items-center p-5 sm:p-10 bg-[#FAF9F5]">
        <div class="max-w-md w-full bg-white border border-stone-950 shadow-[0_24px_50px_rgba(0,0,0,0.06)] rounded-none overflow-hidden">

            <!-- Top Technical Modal-Style Header Bar -->
            <div class="flex items-center justify-between border-b border-[#E5E1D8] bg-[#F7F6F2] px-6 sm:px-8 py-3.5">
                <div class="flex items-center space-x-2">
                    <span class="px-2 py-0.5 bg-black text-white font-mono text-[9px] font-black uppercase tracking-[0.2em] rounded-none">
                        STAFF PORTAL
                    </span>
                    <span class="text-[10px] font-mono uppercase tracking-[0.2em] text-stone-500 font-bold">
                        // SIGN IN
                    </span>
                </div>
                <span class="inline-flex items-center space-x-1.5 text-[9px] font-mono uppercase tracking-widest text-emerald-700 font-bold">
                    <span class="w-1.5 h-1.5 bg-emerald-500"></span>
                    <span>ONLINE</span>
                </span>
            </div>

            <!-- Mobile / Tablet Compact Brand Header -->
            <div class="lg:hidden px-6 sm:px-8 pt-6 pb-4 border-b border-[#E5E1D8] flex items-center space-x-3">
                <div class="w-10 h-10 bg-black flex items-center justify-center p-1.5 rounded-none flex-shrink-0">
                    <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="SDC Dental Care Logo" class="w-full h-full object-contain">
                </div>
                <div>
                    <h2 class="text-base font-extrabold tracking-tight text-stone-950 uppercase leading-none"><?= APP_NAME ?></h2>
                    <p class="text-[9px] text-stone-500 font-mono tracking-[0.18em] uppercase font-bold mt-1">Clinical &amp; Staff Portal</p>
                </div>
            </div>

            <div class="p-6 sm:p-8 bg-white">
                <div class="mb-6">
                    <h2 class="text-2xl sm:text-[1.7rem] font-extrabold text-stone-950 tracking-tight leading-none">
                        Sign In to System<span class="font-serif italic font-normal text-stone-400">.</span>
                    </h2>
                    <div class="w-6 h-[1.5px] bg-stone-400 mt-3.5"></div>
                </div>

                <!-- Flash Messages -->
                <?php if ($error = Session::flash('error')): ?>
                    <div class="mb-5 p-3.5 rounded-none bg-rose-50 border border-rose-300 text-rose-700 text-xs font-semibold flex items-center space-x-2">
                        <i data-lucide="alert-circle" class="w-4 h-4 text-rose-500 flex-shrink-0"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($info = Session::flash('info')): ?>
                    <div class="mb-5 p-3.5 rounded-none bg-[#F7F6F2] border border-[#DCD7CC] text-stone-700 text-xs font-semibold flex items-center space-x-2">
                        <i data-lucide="info" class="w-4 h-4 text-stone-500 flex-shrink-0"></i>
                        <span><?= htmlspecialchars($info) ?></span>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/index.php?page=do_login" method="POST" class="space-y-4">
                    <div>
                        <label class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600 mb-1.5">
                            Username or Email
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400">
                                <i data-lucide="user" class="w-4 h-4"></i>
                            </span>
                            <input type="text" name="username" id="loginUsernameInput" required autofocus placeholder="e.g. admin or dr.maria"
                                   class="w-full pl-10 pr-3.5 py-2.5 bg-[#FAF9F5] border border-[#DCD7CC] rounded-none text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:outline-none focus:border-stone-950 transition">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600 mb-1.5">
                            Password
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400">
                                <i data-lucide="lock" class="w-4 h-4"></i>
                            </span>
                            <input type="password" name="password" id="loginPasswordInput" required placeholder="••••••••"
                                   class="w-full pl-10 pr-10 py-2.5 bg-[#FAF9F5] border border-[#DCD7CC] rounded-none text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:outline-none focus:border-stone-950 transition">
                            <button type="button" onclick="toggleLoginPassword()" aria-label="Toggle password visibility" title="Show / Hide Password"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-stone-400 hover:text-stone-900 transition cursor-pointer">
                                <i id="loginPasswordEye" data-lucide="eye" class="w-4 h-4"></i>
                                <i id="loginPasswordEyeOff" data-lucide="eye-off" class="w-4 h-4 hidden"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full py-3.5 bg-stone-950 hover:bg-stone-800 text-white font-mono text-xs font-black uppercase tracking-[0.2em] rounded-none shadow-xs transition flex items-center justify-center space-x-2 mt-2 cursor-pointer">
                        <span>Sign In to System</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </form>

                <!-- Quick Demo Credentials Helper (Click to Autofill) -->
                <div class="mt-6 pt-5 border-t border-[#E5E1D8]">
                    <div class="flex items-center justify-between mb-2.5">
                        <span class="text-[9px] font-mono font-bold text-stone-400 uppercase tracking-[0.18em]">
                            Demo Credentials (Click to fill)
                        </span>
                        <code class="text-[10px] font-mono font-bold text-stone-700 bg-[#F7F6F2] px-1.5 py-0.5 border border-[#E5E1D8] rounded-none">
                            password123
                        </code>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-[11px]">
                        <button type="button" onclick="fillDemoCreds('admin')"
                                class="text-left p-2.5 bg-[#FAF9F5] hover:bg-[#EFECE6] hover:border-stone-950 border border-[#DCD7CC] rounded-none transition cursor-pointer">
                            <strong class="text-stone-950 font-mono text-[9px] uppercase tracking-wider block">Admin</strong>
                            <code class="text-stone-700 font-mono font-semibold">admin</code>
                        </button>
                        <button type="button" onclick="fillDemoCreds('dr.maria')"
                                class="text-left p-2.5 bg-[#FAF9F5] hover:bg-[#EFECE6] hover:border-stone-950 border border-[#DCD7CC] rounded-none transition cursor-pointer">
                            <strong class="text-stone-950 font-mono text-[9px] uppercase tracking-wider block">Dentist</strong>
                            <code class="text-stone-700 font-mono font-semibold">dr.maria</code>
                        </button>
                        <button type="button" onclick="fillDemoCreds('reception')"
                                class="text-left p-2.5 bg-[#FAF9F5] hover:bg-[#EFECE6] hover:border-stone-950 border border-[#DCD7CC] rounded-none transition cursor-pointer">
                            <strong class="text-stone-950 font-mono text-[9px] uppercase tracking-wider block">Front Desk</strong>
                            <code class="text-stone-700 font-mono font-semibold">reception</code>
                        </button>
                        <button type="button" onclick="fillDemoCreds('assistant')"
                                class="text-left p-2.5 bg-[#FAF9F5] hover:bg-[#EFECE6] hover:border-stone-950 border border-[#DCD7CC] rounded-none transition cursor-pointer">
                            <strong class="text-stone-950 font-mono text-[9px] uppercase tracking-wider block">Assistant</strong>
                            <code class="text-stone-700 font-mono font-semibold">assistant</code>
                        </button>
                    </div>
                </div>

                <!-- Link back to public landing page -->
                <div class="mt-6 pt-4 border-t border-[#E5E1D8] text-center">
                    <a href="<?= BASE_URL ?>/index.php"
                       class="text-[11px] font-mono uppercase tracking-[0.16em] font-bold text-stone-500 hover:text-stone-950 inline-flex items-center space-x-1.5 transition">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        <span>Back to Clinic Website</span>
                    </a>
                </div>
            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();

        function toggleLoginPassword() {
            var input = document.getElementById('loginPasswordInput');
            var eye = document.getElementById('loginPasswordEye');
            var eyeOff = document.getElementById('loginPasswordEyeOff');
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                if (eye) eye.classList.add('hidden');
                if (eyeOff) eyeOff.classList.remove('hidden');
            } else {
                input.type = 'password';
                if (eye) eye.classList.remove('hidden');
                if (eyeOff) eyeOff.classList.add('hidden');
            }
        }

        function fillDemoCreds(username) {
            var userEl = document.getElementById('loginUsernameInput');
            var passEl = document.getElementById('loginPasswordInput');
            if (userEl) userEl.value = username;
            if (passEl) passEl.value = 'password123';
            if (userEl) userEl.focus();
        }
    </script>
</body>
</html>
