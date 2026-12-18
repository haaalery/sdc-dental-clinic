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
<body class="bg-[#F7F6F2] text-stone-950 antialiased min-h-screen min-h-[100dvh] flex flex-col lg:grid lg:grid-cols-[52fr_48fr] xl:grid-cols-[56fr_44fr]">

    <!-- LEFT PANEL: Deep Obsidian with Glossy Porcelain Flower Sculpture -->
    <aside class="relative bg-[#0C0B0A] h-[35vh] min-h-[260px] max-h-[340px] sm:h-[320px] sm:max-h-none lg:h-auto lg:min-h-[100dvh] overflow-hidden flex-shrink-0">
        <img src="<?= BASE_URL ?>/assets/images/login_porcelain_flower_dark.jpg"
             alt="Glossy white porcelain flower sculpture"
             class="absolute inset-0 w-full h-full object-cover object-[20%_70%] -scale-x-100 lg:scale-x-100 lg:object-left-bottom pointer-events-none select-none">
        <div class="hidden lg:block absolute inset-x-0 top-0 h-28 bg-gradient-to-b from-black/30 to-transparent pointer-events-none"></div>

        <!-- Top-Left Brand: logo mark + serif wordmark -->
        <a href="<?= BASE_URL ?>/index.php"
           class="absolute z-10 top-5 left-5 sm:top-7 sm:left-8 lg:top-9 lg:left-10 inline-flex items-center space-x-2.5 sm:space-x-3">
            <img src="<?= BASE_URL ?>/assets/images/logo_mark_white.png"
                 alt="SDC Dental Care logo"
                 class="w-7 h-7 sm:w-9 sm:h-9 object-contain flex-shrink-0 select-none">
            <span class="font-editorial text-[1.2rem] sm:text-[1.45rem] lg:text-[1.55rem] text-white tracking-tight leading-none">
                SDC Dental Care
            </span>
        </a>
    </aside>

    <!-- RIGHT PANEL: Warm Ivory Sign-In Canvas -->
    <main class="flex-1 bg-[#F7F6F2] flex flex-col justify-start lg:justify-center items-center px-5 pt-8 pb-10 sm:px-10 sm:pt-10 sm:pb-12 lg:px-12 lg:py-12 xl:px-16">
        <div class="w-full max-w-[400px]">

            <h1 class="font-editorial text-[clamp(2.35rem,7vw,3.4rem)] lg:text-[clamp(2.85rem,4vw,4.1rem)] font-normal text-stone-950 tracking-[-0.025em] leading-[1.04] mb-6 sm:mb-8 lg:mb-9">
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
                <div class="mb-5 p-3.5 rounded-md bg-white border border-[#DCD7CC] text-stone-900 text-xs font-medium flex items-center space-x-2">
                    <i data-lucide="info" class="w-4 h-4 text-stone-600 flex-shrink-0"></i>
                    <span><?= htmlspecialchars($info) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/index.php?page=do_login" method="POST" class="space-y-5">
                <div>
                    <label for="loginUsernameInput" class="block text-[15px] font-semibold text-stone-950 mb-2">
                        Username or email
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-500 pointer-events-none">
                            <i data-lucide="user" class="w-4 h-4" stroke-width="1.6"></i>
                        </span>
                        <input type="text" name="username" id="loginUsernameInput" required autofocus
                               autocomplete="username" autocapitalize="none" spellcheck="false"
                               class="w-full h-11 pl-10 pr-3.5 bg-[#FAF9F5] border border-[#DCD7CC] rounded-md text-base sm:text-sm text-stone-950 focus:bg-white focus:outline-none focus:border-stone-950 focus:ring-1 focus:ring-stone-950 transition">
                    </div>
                </div>

                <div>
                    <label for="loginPasswordInput" class="block text-[15px] font-semibold text-stone-950 mb-2">
                        Password
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-500 pointer-events-none">
                            <i data-lucide="lock" class="w-4 h-4" stroke-width="1.6"></i>
                        </span>
                        <input type="password" name="password" id="loginPasswordInput" required
                               autocomplete="current-password"
                               class="w-full h-11 pl-10 pr-11 bg-[#FAF9F5] border border-[#DCD7CC] rounded-md text-base sm:text-sm text-stone-950 focus:bg-white focus:outline-none focus:border-stone-950 focus:ring-1 focus:ring-stone-950 transition">
                        <button type="button" onclick="toggleLoginPassword()" aria-label="Toggle password visibility" title="Show / Hide Password"
                                class="absolute inset-y-0 right-0 w-11 flex items-center justify-center text-stone-500 hover:text-stone-950 transition cursor-pointer">
                            <i id="loginPasswordEye" data-lucide="eye" class="w-4 h-4" stroke-width="1.6"></i>
                            <i id="loginPasswordEyeOff" data-lucide="eye-off" class="w-4 h-4 hidden" stroke-width="1.6"></i>
                        </button>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="w-full h-12 bg-black hover:bg-stone-800 text-white text-[15px] font-medium rounded-md transition flex items-center justify-center space-x-2 cursor-pointer group">
                        <span>Sign in</span>
                        <i data-lucide="arrow-right" class="w-4 h-4 transition-transform group-hover:translate-x-0.5" stroke-width="1.75"></i>
                    </button>
                </div>
            </form>

            <!-- Back to Clinic Website -->
            <div class="mt-6">
                <a href="<?= BASE_URL ?>/index.php"
                   class="inline-flex items-center space-x-2.5 text-[15px] font-normal text-stone-900 hover:text-stone-600 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4" stroke-width="1.6"></i>
                    <span>Back to clinic website</span>
                </a>
            </div>

            <!-- 1-Click Quick Sign-In (All Roles) -->
            <div class="mt-7 pt-5 border-t border-[#E5E1D8]">
                <div class="flex items-center justify-between mb-2.5">
                    <span class="text-[11px] font-mono uppercase tracking-[0.16em] text-stone-500">Quick Sign-In</span>
                    <span class="text-[11px] text-stone-400">1-Click Role Access</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="quickSignIn('admin', 'password123')"
                            class="px-3 py-2 bg-[#FAF9F5] hover:bg-stone-950 hover:text-white border border-[#DCD7CC] hover:border-stone-950 rounded-md text-left transition cursor-pointer group">
                        <span class="block text-xs font-semibold text-stone-950 group-hover:text-white">Admin</span>
                        <span class="block text-[10px] font-mono text-stone-500 group-hover:text-stone-300">admin</span>
                    </button>
                    <button type="button" onclick="quickSignIn('reception', 'password123')"
                            class="px-3 py-2 bg-[#FAF9F5] hover:bg-stone-950 hover:text-white border border-[#DCD7CC] hover:border-stone-950 rounded-md text-left transition cursor-pointer group">
                        <span class="block text-xs font-semibold text-stone-950 group-hover:text-white">Front Desk</span>
                        <span class="block text-[10px] font-mono text-stone-500 group-hover:text-stone-300">reception</span>
                    </button>
                    <button type="button" onclick="quickSignIn('dr.maria', 'password123')"
                            class="px-3 py-2 bg-[#FAF9F5] hover:bg-stone-950 hover:text-white border border-[#DCD7CC] hover:border-stone-950 rounded-md text-left transition cursor-pointer group">
                        <span class="block text-xs font-semibold text-stone-950 group-hover:text-white">Dentist</span>
                        <span class="block text-[10px] font-mono text-stone-500 group-hover:text-stone-300">dr.maria</span>
                    </button>
                    <button type="button" onclick="quickSignIn('assistant', 'password123')"
                            class="px-3 py-2 bg-[#FAF9F5] hover:bg-stone-950 hover:text-white border border-[#DCD7CC] hover:border-stone-950 rounded-md text-left transition cursor-pointer group">
                        <span class="block text-xs font-semibold text-stone-950 group-hover:text-white">Assistant</span>
                        <span class="block text-[10px] font-mono text-stone-500 group-hover:text-stone-300">assistant</span>
                    </button>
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

        function quickSignIn(username, password) {
            var u = document.getElementById('loginUsernameInput');
            var p = document.getElementById('loginPasswordInput');
            if (!u || !p) return;
            u.value = username;
            p.value = password;
            if (u.form) u.form.submit();
        }
    </script>
</body>
</html>
