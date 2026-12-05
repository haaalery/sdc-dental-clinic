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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-editorial { font-family: 'Playfair Display', Georgia, serif; }
    </style>
</head>
<body class="bg-[#FAF8F2] text-stone-950 antialiased min-h-screen flex flex-col lg:grid lg:grid-cols-12">

    <!-- LEFT PANEL: Pure Black Backdrop Matching Official Logo with Porcelain Magnolia Sculpture -->
    <aside class="relative lg:col-span-7 bg-black min-h-[220px] sm:min-h-[280px] lg:min-h-screen overflow-hidden flex flex-col justify-between">
        <!-- Porcelain Flower Studio Visual (Pure Black Background) -->
        <img src="<?= BASE_URL ?>/assets/images/login_porcelain_flower.png"
             alt="SDC Dental Care"
             class="absolute inset-0 w-full h-full object-cover object-left-bottom pointer-events-none select-none">

        <!-- Subtle top gradient so brand stays crisp on any screen -->
        <div class="absolute inset-x-0 top-0 h-32 bg-gradient-to-b from-black/85 to-transparent pointer-events-none"></div>

        <!-- Top-Left Brand (Blends seamlessly into pure black backdrop) -->
        <div class="relative z-10 p-6 sm:p-10 lg:p-12">
            <a href="<?= BASE_URL ?>/index.php" class="inline-flex items-center space-x-3 group">
                <img src="<?= BASE_URL ?>/assets/images/logo.png"
                     alt="SDC Dental Care Logo"
                     class="w-10 h-10 sm:w-11 sm:h-11 object-contain flex-shrink-0">
                <span class="font-editorial text-xl sm:text-2xl text-white tracking-tight font-normal">
                    SDC Dental Care
                </span>
            </a>
        </div>
    </aside>

    <!-- RIGHT PANEL: Minimal Warm Ivory Canvas Form -->
    <main class="flex-1 lg:col-span-5 bg-[#FAF8F2] flex flex-col justify-center items-center px-6 py-12 sm:px-12 lg:px-14">
        <div class="w-full max-w-[360px]">

            <h1 class="font-editorial text-[2.35rem] sm:text-[2.75rem] font-normal text-stone-950 tracking-tight leading-none mb-7">
                Staff sign in
            </h1>

            <!-- Flash Messages -->
            <?php if ($error = Session::flash('error')): ?>
                <div class="mb-5 p-3.5 rounded-md bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium flex items-center space-x-2">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-rose-500 flex-shrink-0"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($info = Session::flash('info')): ?>
                <div class="mb-5 p-3.5 rounded-md bg-white border border-[#D8D5CC] text-stone-950 text-xs font-medium flex items-center space-x-2">
                    <i data-lucide="info" class="w-4 h-4 text-stone-600 flex-shrink-0"></i>
                    <span><?= htmlspecialchars($info) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/index.php?page=do_login" method="POST" class="space-y-4">
                <div>
                    <label for="loginUsernameInput" class="block text-xs font-semibold text-stone-950 mb-1.5">
                        Username or email
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-500 pointer-events-none">
                            <i data-lucide="user" class="w-4 h-4" stroke-width="1.6"></i>
                        </span>
                        <input type="text" name="username" id="loginUsernameInput" required autofocus
                               class="w-full pl-10 pr-3.5 py-2.5 bg-[#FAF8F2] border border-[#C7C5BD] rounded-md text-sm text-stone-950 placeholder-stone-400 focus:bg-white focus:outline-none focus:border-black focus:ring-1 focus:ring-black transition">
                    </div>
                </div>

                <div>
                    <label for="loginPasswordInput" class="block text-xs font-semibold text-stone-950 mb-1.5">
                        Password
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-500 pointer-events-none">
                            <i data-lucide="lock" class="w-4 h-4" stroke-width="1.6"></i>
                        </span>
                        <input type="password" name="password" id="loginPasswordInput" required
                               class="w-full pl-10 pr-10 py-2.5 bg-[#FAF8F2] border border-[#C7C5BD] rounded-md text-sm text-stone-950 placeholder-stone-400 focus:bg-white focus:outline-none focus:border-black focus:ring-1 focus:ring-black transition">
                        <button type="button" onclick="toggleLoginPassword()" aria-label="Toggle password visibility" title="Show / Hide Password"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-stone-500 hover:text-black transition cursor-pointer">
                            <i id="loginPasswordEye" data-lucide="eye" class="w-4 h-4" stroke-width="1.6"></i>
                            <i id="loginPasswordEyeOff" data-lucide="eye-off" class="w-4 h-4 hidden" stroke-width="1.6"></i>
                        </button>
                    </div>
                </div>

                <div class="pt-1">
                    <button type="submit"
                            class="w-full py-3 bg-black hover:bg-stone-800 text-white text-sm font-semibold rounded-md transition flex items-center justify-center space-x-2 cursor-pointer group">
                        <span>Sign in</span>
                        <i data-lucide="arrow-right" class="w-4 h-4 transition-transform group-hover:translate-x-0.5" stroke-width="1.75"></i>
                    </button>
                </div>
            </form>

            <!-- Back to Clinic Website -->
            <div class="mt-5">
                <a href="<?= BASE_URL ?>/index.php"
                   class="inline-flex items-center space-x-2 text-xs font-medium text-stone-600 hover:text-black transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5" stroke-width="1.75"></i>
                    <span>Back to clinic website</span>
                </a>
            </div>

            <!-- Collapsible Demo Accounts Accordion -->
            <div class="mt-7 pt-4 border-t border-[#E2DFD5]">
                <button type="button" onclick="toggleDemoAccounts()"
                        class="w-full flex items-center justify-between text-xs font-semibold text-stone-950 hover:text-stone-700 transition cursor-pointer py-1">
                    <span>Demo accounts</span>
                    <i id="demoChevron" data-lucide="chevron-down" class="w-4 h-4 text-stone-500 transition-transform duration-200"></i>
                </button>

                <div id="demoAccountsPanel" class="hidden mt-3 space-y-2.5">
                    <div class="flex items-center justify-between text-[11px] text-stone-500">
                        <span>Click any role to fill credentials</span>
                        <span>PW: <code class="font-mono font-semibold text-stone-950">password123</code></span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <button type="button" onclick="fillDemoCreds('admin')"
                                class="text-left p-2.5 bg-white/80 hover:bg-white border border-[#D8D5CC] hover:border-black rounded-md transition cursor-pointer">
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-stone-500">Admin</span>
                            <code class="font-mono font-semibold text-stone-950">admin</code>
                        </button>
                        <button type="button" onclick="fillDemoCreds('dr.maria')"
                                class="text-left p-2.5 bg-white/80 hover:bg-white border border-[#D8D5CC] hover:border-black rounded-md transition cursor-pointer">
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-stone-500">Dentist</span>
                            <code class="font-mono font-semibold text-stone-950">dr.maria</code>
                        </button>
                        <button type="button" onclick="fillDemoCreds('reception')"
                                class="text-left p-2.5 bg-white/80 hover:bg-white border border-[#D8D5CC] hover:border-black rounded-md transition cursor-pointer">
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-stone-500">Front Desk</span>
                            <code class="font-mono font-semibold text-stone-950">reception</code>
                        </button>
                        <button type="button" onclick="fillDemoCreds('assistant')"
                                class="text-left p-2.5 bg-white/80 hover:bg-white border border-[#D8D5CC] hover:border-black rounded-md transition cursor-pointer">
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-stone-500">Assistant</span>
                            <code class="font-mono font-semibold text-stone-950">assistant</code>
                        </button>
                    </div>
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

        function toggleDemoAccounts() {
            var panel = document.getElementById('demoAccountsPanel');
            var chevron = document.getElementById('demoChevron');
            if (!panel) return;
            var isHidden = panel.classList.contains('hidden');
            if (isHidden) {
                panel.classList.remove('hidden');
                if (chevron) chevron.classList.add('rotate-180');
            } else {
                panel.classList.add('hidden');
                if (chevron) chevron.classList.remove('rotate-180');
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
