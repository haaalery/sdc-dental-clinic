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
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-editorial { font-family: 'Newsreader', Georgia, serif; }
    </style>
</head>
<body class="bg-[#F6F3EC] text-[#062B29] antialiased min-h-screen flex flex-col lg:grid lg:grid-cols-[56fr_44fr]">

    <!-- LEFT PANEL: Deep Teal with Glossy Porcelain Flower Sculpture -->
    <aside class="relative bg-[#052729] min-h-[240px] sm:min-h-[320px] lg:min-h-screen overflow-hidden">
        <img src="<?= BASE_URL ?>/assets/images/login_porcelain_flower.png"
             alt="Glossy white porcelain flower sculpture"
             class="absolute inset-0 w-full h-full object-cover object-left-bottom pointer-events-none select-none">

        <!-- Top-Left Brand: logo mark + serif wordmark -->
        <a href="<?= BASE_URL ?>/index.php"
           class="absolute z-10 top-6 left-6 sm:top-8 sm:left-9 lg:top-9 lg:left-10 inline-flex items-center space-x-3">
            <span class="relative block w-9 h-9 overflow-hidden flex-shrink-0">
                <img src="<?= BASE_URL ?>/assets/images/logo.png"
                     alt="SDC Dental Care logo"
                     class="absolute max-w-none select-none"
                     style="width:60px; left:-11px; top:-4px; mix-blend-mode:lighten;">
            </span>
            <span class="font-editorial text-[1.4rem] sm:text-[1.55rem] text-white tracking-tight leading-none">
                SDC Dental Care
            </span>
        </a>
    </aside>

    <!-- RIGHT PANEL: Warm Ivory Sign-In Canvas -->
    <main class="flex-1 bg-[#F6F3EC] flex flex-col justify-center items-center px-7 py-12 sm:px-12 lg:px-16">
        <div class="w-full max-w-[400px]">

            <h1 class="font-editorial text-[3.1rem] sm:text-[3.6rem] xl:text-[4.1rem] font-normal text-[#062B29] tracking-[-0.025em] leading-[1.02] mb-9">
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
                <div class="mb-5 p-3.5 rounded-md bg-white border border-[#CFCBC0] text-[#062B29] text-xs font-medium flex items-center space-x-2">
                    <i data-lucide="info" class="w-4 h-4 text-[#2E4743] flex-shrink-0"></i>
                    <span><?= htmlspecialchars($info) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/index.php?page=do_login" method="POST" class="space-y-5">
                <div>
                    <label for="loginUsernameInput" class="block text-[15px] font-semibold text-[#062B29] mb-2">
                        Username or email
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-[#46605C] pointer-events-none">
                            <i data-lucide="user" class="w-4 h-4" stroke-width="1.6"></i>
                        </span>
                        <input type="text" name="username" id="loginUsernameInput" required autofocus
                               class="w-full h-11 pl-10 pr-3.5 bg-[#F1EEE7] border border-[#8D9C98] rounded-md text-sm text-[#062B29] focus:bg-white focus:outline-none focus:border-[#062B29] focus:ring-1 focus:ring-[#062B29] transition">
                    </div>
                </div>

                <div>
                    <label for="loginPasswordInput" class="block text-[15px] font-semibold text-[#062B29] mb-2">
                        Password
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-[#46605C] pointer-events-none">
                            <i data-lucide="lock" class="w-4 h-4" stroke-width="1.6"></i>
                        </span>
                        <input type="password" name="password" id="loginPasswordInput" required
                               class="w-full h-11 pl-10 pr-11 bg-[#F1EEE7] border border-[#8D9C98] rounded-md text-sm text-[#062B29] focus:bg-white focus:outline-none focus:border-[#062B29] focus:ring-1 focus:ring-[#062B29] transition">
                        <button type="button" onclick="toggleLoginPassword()" aria-label="Toggle password visibility" title="Show / Hide Password"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[#46605C] hover:text-[#062B29] transition cursor-pointer">
                            <i id="loginPasswordEye" data-lucide="eye" class="w-4 h-4" stroke-width="1.6"></i>
                            <i id="loginPasswordEyeOff" data-lucide="eye-off" class="w-4 h-4 hidden" stroke-width="1.6"></i>
                        </button>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="w-full h-12 bg-[#062B29] hover:bg-[#0B3F3B] text-white text-[15px] font-medium rounded-md transition flex items-center justify-center space-x-2 cursor-pointer group">
                        <span>Sign in</span>
                        <i data-lucide="arrow-right" class="w-4 h-4 transition-transform group-hover:translate-x-0.5" stroke-width="1.75"></i>
                    </button>
                </div>
            </form>

            <!-- Back to Clinic Website -->
            <div class="mt-6">
                <a href="<?= BASE_URL ?>/index.php"
                   class="inline-flex items-center space-x-2.5 text-[15px] font-normal text-[#062B29] hover:text-[#0B3F3B] transition">
                    <i data-lucide="arrow-left" class="w-4 h-4" stroke-width="1.6"></i>
                    <span>Back to clinic website</span>
                </a>
            </div>

            <!-- Collapsible Demo Accounts -->
            <div class="mt-8 pt-5 border-t border-[#DDD9CF]">
                <button type="button" onclick="toggleDemoAccounts()"
                        class="w-full flex items-center justify-between text-[15px] font-semibold text-[#062B29] hover:text-[#0B3F3B] transition cursor-pointer">
                    <span>Demo accounts</span>
                    <i id="demoChevron" data-lucide="chevron-down" class="w-4 h-4 text-[#46605C] transition-transform duration-200" stroke-width="1.75"></i>
                </button>

                <div id="demoAccountsPanel" class="hidden mt-4 space-y-3">
                    <div class="flex items-center justify-between text-xs text-[#46605C]">
                        <span>Click a role to fill credentials</span>
                        <span>Password: <code class="font-mono font-semibold text-[#062B29]">password123</code></span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <button type="button" onclick="fillDemoCreds('admin')"
                                class="text-left p-2.5 bg-[#F1EEE7] hover:bg-white border border-[#CFCBC0] hover:border-[#062B29] rounded-md transition cursor-pointer">
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-[#46605C]">Admin</span>
                            <code class="font-mono font-semibold text-[#062B29]">admin</code>
                        </button>
                        <button type="button" onclick="fillDemoCreds('dr.maria')"
                                class="text-left p-2.5 bg-[#F1EEE7] hover:bg-white border border-[#CFCBC0] hover:border-[#062B29] rounded-md transition cursor-pointer">
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-[#46605C]">Dentist</span>
                            <code class="font-mono font-semibold text-[#062B29]">dr.maria</code>
                        </button>
                        <button type="button" onclick="fillDemoCreds('reception')"
                                class="text-left p-2.5 bg-[#F1EEE7] hover:bg-white border border-[#CFCBC0] hover:border-[#062B29] rounded-md transition cursor-pointer">
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-[#46605C]">Front Desk</span>
                            <code class="font-mono font-semibold text-[#062B29]">reception</code>
                        </button>
                        <button type="button" onclick="fillDemoCreds('assistant')"
                                class="text-left p-2.5 bg-[#F1EEE7] hover:bg-white border border-[#CFCBC0] hover:border-[#062B29] rounded-md transition cursor-pointer">
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-[#46605C]">Assistant</span>
                            <code class="font-mono font-semibold text-[#062B29]">assistant</code>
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
            panel.classList.toggle('hidden', !isHidden);
            if (chevron) chevron.classList.toggle('rotate-180', isHidden);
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
