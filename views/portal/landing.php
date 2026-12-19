<?php
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/session.php';
$isLoggedIn = Session::isLoggedIn();
$currentUser = Session::user();
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth scroll-pt-[72px]">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> - Premium Dental Care</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        slate: {
                            50: '#f8fafc',
                            100: '#f1f5f9',
                            200: '#e2e8f0',
                            300: '#cbd5e1',
                            400: '#94a3b8',
                            500: '#64748b',
                            600: '#475569',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a',
                            950: '#020617',
                        }
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- Google Fonts: Plus Jakarta Sans & Playfair Display -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .font-serif {
            font-family: 'Playfair Display', Georgia, serif;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        /* Clean Architectural Vertical Strip Accordion (Stationary, Crisp) */
        .gallery-strip {
            transition: width 0.75s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.4s ease, z-index 0.2s ease;
            flex-shrink: 0;
            will-change: width;
        }

        .gallery-strip:hover {
            z-index: 30;
            box-shadow: 0 35px 70px -15px rgba(28, 25, 23, 0.45);
        }

        /* Smooth Infinite Editorial Marquee */
        @keyframes tickerTape {
            0% {
                transform: translateX(0);
            }

            100% {
                transform: translateX(-50%);
            }
        }

        .ticker-track {
            display: flex;
            width: 200%;
            animation: tickerTape 32s linear infinite;
        }

        .ticker-track:hover {
            animation-play-state: paused;
        }

        /* Interactive Clinical Hotspot Pulse */
        @keyframes pulseGlow {

            0%,
            100% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(20, 184, 166, 0.7);
            }

            50% {
                transform: scale(1.1);
                box-shadow: 0 0 0 10px rgba(20, 184, 166, 0);
            }
        }

        .hotspot-pulse {
            animation: pulseGlow 2.8s infinite;
        }

        /* 3D Perspective Container */
        .hero-perspective {
            perspective: 1200px;
        }

        .hero-tilt-card {
            transform-style: preserve-3d;
            transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            will-change: transform;
        }
    </style>
</head>

<body class="bg-[#F7F6F2] text-stone-900 antialiased min-h-screen flex flex-col font-sans">

    <!-- Full Hero Section with Navigation Inside (Faithfully matching Image 1 Aesthetic & Image 2 Wireframe Layout, Zero Round Borders) -->
    <section id="heroSection"
        class="relative w-full h-[100svh] min-h-[680px] lg:h-screen bg-white border-b border-[#E5E1D8] flex flex-col justify-between overflow-hidden rounded-none select-none pt-[65px] sm:pt-[73px] group">

        <div
            class="absolute right-12 top-20 text-[18vw] font-black text-black/[0.015] pointer-events-none uppercase font-mono tracking-tighter z-0">
            SDC
        </div>

        <!-- 1. NAVIGATION BAR (Solid Opaque White, Sticky/Fixed Top across page, Integrated inside Hero, Image 1 Aesthetic, Zero Round Borders) -->
        <nav id="mainHeroNav"
            class="fixed top-0 left-0 w-full z-40 bg-white border-b border-stone-200 px-4 sm:px-8 lg:px-14 py-3.5 sm:py-4 flex items-center justify-between gap-3 transition-shadow duration-200 rounded-none">
            <!-- Brand with Official Logo -->
            <div class="flex items-center lg:pr-10 xl:pr-16 lg:border-r lg:border-stone-200/80 flex-shrink-0">
                <a href="<?= BASE_URL ?>/index.php" id="brandLogoLink" onclick="handleBrandClick(event)"
                    class="flex items-center space-x-2.5 sm:space-x-3 cursor-pointer select-none group" title="Return to top">
                    <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="SDC Dental Care"
                        class="w-9 h-9 sm:w-10 sm:h-10 object-contain flex-shrink-0 transition-transform duration-300 group-hover:scale-105">
                    <div>
                        <h1 class="text-sm sm:text-base font-extrabold text-black tracking-tight leading-none uppercase whitespace-nowrap">SDC DENTAL
                        </h1>
                        <p class="text-[8px] sm:text-[9px] text-stone-500 font-mono tracking-[0.18em] sm:tracking-[0.2em] uppercase font-bold mt-1 whitespace-nowrap">Clinical
                            Atelier</p>
                    </div>
                </a>
            </div>

            <!-- Navigation Links (Desktop lg+ only so tablet uses drawer without colliding) -->
            <div
                class="hidden lg:flex items-center space-x-6 xl:space-x-8 uppercase font-mono text-[11px] font-bold tracking-[0.18em] xl:tracking-[0.2em] text-stone-600 whitespace-nowrap">
                <a href="#about" class="hover:text-black transition">About Us</a>
                <a href="#services" class="hover:text-black transition">Services</a>
                <a href="#dentists" class="hover:text-black transition">Doctors</a>
                <a href="#locations" class="hover:text-black transition">Branches</a>
            </div>

            <!-- Right Actions (Staff Login, Appointment CTA & Mobile/Tablet Menu Toggle with zero rounded borders) -->
            <div class="flex items-center space-x-2 sm:space-x-4 lg:pl-8 xl:pl-14 lg:border-l lg:border-stone-200/80 flex-shrink-0">
                <div class="hidden xl:flex items-center space-x-2 text-[11px] font-mono text-stone-500 mr-2 whitespace-nowrap">
                    <i data-lucide="phone" class="w-3.5 h-3.5 text-stone-400"></i>
                    <span>+63 917 111 2233</span>
                </div>

                <?php if ($isLoggedIn): ?>
                    <a href="<?= BASE_URL ?>/index.php?page=dashboard"
                        class="hidden sm:inline-flex items-center space-x-1.5 uppercase font-mono text-[11px] font-bold tracking-wider text-black hover:text-stone-600 transition whitespace-nowrap">
                        <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i>
                        <span>Dashboard</span>
                    </a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/index.php?page=login"
                        class="hidden sm:inline-flex items-center space-x-1.5 uppercase font-mono text-[11px] font-bold tracking-wider text-stone-600 hover:text-black transition whitespace-nowrap">
                        <i data-lucide="lock" class="w-3 h-3 text-stone-400"></i>
                        <span>Staff Login</span>
                    </a>
                <?php endif; ?>

                <a href="#booking-form" onclick="openBookingModal(event)"
                    class="inline-flex items-center space-x-1.5 sm:space-x-2 px-3 sm:px-5 py-2 sm:py-2.5 bg-black hover:bg-stone-800 text-white text-[11px] sm:text-xs font-bold uppercase tracking-wider rounded-none shadow-xs transition whitespace-nowrap">
                    <i data-lucide="calendar" class="w-3.5 h-3.5 flex-shrink-0"></i>
                    <span class="sm:hidden">Book</span>
                    <span class="hidden sm:inline">Book Appointment</span>
                </a>

                <button type="button" onclick="toggleMobileLandingMenu()" aria-label="Toggle Menu"
                    class="lg:hidden inline-flex items-center justify-center p-2 border border-stone-300 text-stone-800 hover:bg-stone-100 rounded-none transition">
                    <i data-lucide="menu" class="w-4 h-4"></i>
                </button>
            </div>
        </nav>

        <!-- Mobile / Tablet Slide-Down Navigation Drawer (Landing Page) -->
        <div id="mobileLandingMenu" class="hidden lg:hidden fixed top-[65px] sm:top-[73px] left-0 w-full z-[45] bg-white border-b border-stone-300 shadow-lg px-5 sm:px-8 py-5 space-y-4">
            <div class="grid grid-cols-2 gap-3 uppercase font-mono text-[11px] font-bold tracking-[0.16em] text-stone-700">
                <a href="#about" onclick="toggleMobileLandingMenu(false)" class="py-2 border-b border-stone-200 hover:text-black">About Us</a>
                <a href="#services" onclick="toggleMobileLandingMenu(false)" class="py-2 border-b border-stone-200 hover:text-black">Services</a>
                <a href="#dentists" onclick="toggleMobileLandingMenu(false)" class="py-2 border-b border-stone-200 hover:text-black">Doctors</a>
                <a href="#locations" onclick="toggleMobileLandingMenu(false)" class="py-2 border-b border-stone-200 hover:text-black">Branches</a>
            </div>
            <div class="pt-1 flex items-center justify-between gap-3">
                <?php if ($isLoggedIn): ?>
                    <a href="<?= BASE_URL ?>/index.php?page=dashboard"
                        class="flex-1 inline-flex items-center justify-center space-x-2 py-2.5 border border-stone-950 text-stone-950 font-mono text-[11px] font-bold uppercase tracking-wider rounded-none">
                        <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i>
                        <span>Dashboard</span>
                    </a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/index.php?page=login"
                        class="flex-1 inline-flex items-center justify-center space-x-2 py-2.5 border border-stone-300 text-stone-800 font-mono text-[11px] font-bold uppercase tracking-wider rounded-none">
                        <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                        <span>Staff Login</span>
                    </a>
                <?php endif; ?>
                <a href="#booking-form" onclick="toggleMobileLandingMenu(false); openBookingModal(event)"
                    class="flex-1 inline-flex items-center justify-center space-x-2 py-2.5 bg-black text-white font-mono text-[11px] font-bold uppercase tracking-wider rounded-none">
                    <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                    <span>Book Visit</span>
                </a>
            </div>
        </div>

        <!-- 2. Main Hero Canvas: Cloned Multi-Layer 3D Porcelain Tooth & Mirror Composition -->
        <div
            class="w-full flex-1 min-h-[620px] lg:min-h-[640px] relative flex flex-col justify-between px-5 sm:px-8 lg:px-14 py-4 sm:py-6 xl:py-8 overflow-hidden">

            <!-- Architectural Corner Crosshairs -->
            <span
                class="absolute top-2 left-5 sm:left-8 lg:left-10 text-stone-300 font-mono text-xs select-none pointer-events-none z-10">+</span>
            <span
                class="absolute top-2 right-5 sm:right-8 lg:right-10 text-stone-300 font-mono text-xs select-none pointer-events-none z-10">+</span>
            <span
                class="absolute bottom-2 left-5 sm:left-8 lg:left-10 text-stone-300 font-mono text-xs select-none pointer-events-none z-10">+</span>
            <span
                class="absolute bottom-2 right-5 sm:right-8 lg:right-10 text-stone-300 font-mono text-xs select-none pointer-events-none z-10">+</span>

            <!-- Technical Leader Line connecting Tooth Target Dot to 01 / OUR APPROACH Card (Desktop) -->
            <svg class="hidden lg:block absolute inset-0 w-full h-full pointer-events-none z-[12]" viewBox="0 0 1440 760" preserveAspectRatio="none">
                <polyline points="858,205 1122,205 1152,162 1175,162" fill="none" stroke="#DFDDD8" stroke-width="1.2" />
            </svg>
            <!-- Target Node Dot on Right Crown of Molar Tooth -->
            <div class="hidden lg:flex absolute left-[59.6%] top-[27%] -translate-x-1/2 -translate-y-1/2 w-4 h-4 rounded-full bg-white border border-stone-300 shadow-xs items-center justify-center pointer-events-none z-[15]">
                <span class="w-1.5 h-1.5 rounded-full bg-stone-800"></span>
            </div>

            <!-- LAYER 1 (z-10): 3D Porcelain Molar Tooth Base & Glossy Studio Floor Reflection (Centered in middle band on Mobile/Tablet, Full-Height on Desktop) -->
            <div
                class="absolute inset-x-0 top-24 bottom-36 sm:top-16 sm:bottom-24 lg:inset-y-0 lg:inset-x-auto lg:left-[46%] lg:-translate-x-1/2 z-10 flex items-center lg:items-end justify-center pointer-events-none select-none px-2 lg:px-0">
                <img src="<?= BASE_URL ?>/assets/images/dental_tooth_mirror_base.png"
                    alt="SDC 3D Porcelain Molar Tooth and Dental Mirror"
                    class="w-full max-w-[500px] sm:max-w-[580px] max-h-full lg:max-w-none lg:w-auto lg:h-[97%] h-auto object-contain rounded-none">
            </div>

            <!-- LAYER 2 (z-20): Giant Monumental Full-Width Typography (Centered over Tooth on all viewports, clear of top copy on laptops) -->
            <div
                class="absolute inset-x-0 top-[52%] sm:top-[53%] lg:top-[58%] xl:top-[55%] -translate-y-1/2 flex items-center justify-center pointer-events-none select-none z-20 px-2 sm:px-4 overflow-hidden">
                <h2
                    class="text-[9.4vw] sm:text-[9.8vw] lg:text-[9.4vw] xl:text-[10.2vw] font-black uppercase tracking-tighter leading-none text-stone-950 whitespace-nowrap text-center">
                    SDC&nbsp;DENTAL&nbsp;CARE
                </h2>
            </div>

            <!-- LAYER 3 (z-[25]): Foreground Chrome Dental Mirror Stem & Head (Slices Diagonally In Front of SDC DENTAL CARE on all viewports) -->
            <div
                class="absolute inset-x-0 top-24 bottom-36 sm:top-16 sm:bottom-24 lg:inset-y-0 lg:inset-x-auto lg:left-[46%] lg:-translate-x-1/2 z-[25] flex items-center lg:items-end justify-center pointer-events-none select-none px-2 lg:px-0">
                <img src="<?= BASE_URL ?>/assets/images/dental_mirror_foreground.png"
                    alt=""
                    aria-hidden="true"
                    class="w-full max-w-[500px] sm:max-w-[580px] max-h-full lg:max-w-none lg:w-auto lg:h-[97%] h-auto object-contain filter drop-shadow-[0_10px_14px_rgba(0,0,0,0.28)] rounded-none">
            </div>

            <!-- LAYER 3A (z-30): TOP ROW (Top-Left Display Headline + Subcopy & Top-Right 01 / OUR APPROACH Card) -->
            <div
                class="relative z-30 flex flex-row items-start justify-between gap-4 lg:pl-10 xl:pl-16 pt-1 xl:pt-3">

                <!-- Top-Left: Large 3-Line Staggered Display Headline + Editorial Subcopy -->
                <div class="bg-transparent p-0 rounded-none">
                    <h1
                        class="text-[1.95rem] sm:text-5xl lg:text-[2.75rem] xl:text-[3.75rem] font-black tracking-tight uppercase leading-[0.92] text-black font-sans">
                        <span class="block pl-4 sm:pl-10">CRAFTING</span>
                        <span class="block">CONFIDENT</span>
                        <span class="inline-flex items-center pl-4 sm:pl-10 gap-2.5 sm:gap-4">
                            <span>SMILES</span>
                            <span
                                class="text-[8px] sm:text-[10px] font-mono font-bold tracking-[0.14em] sm:tracking-[0.2em] uppercase text-stone-500 leading-tight">
                                GENTLE CARE &amp;<br>MODERN DENTISTRY
                            </span>
                        </span>
                    </h1>

                    <!-- Short Divider Dash + Sub-Headline & Body Copy (Cloned from Reference) -->
                    <div class="max-w-[260px] sm:max-w-[295px] bg-white/80 sm:bg-transparent px-1 sm:px-0 py-0.5 sm:py-0">
                        <div class="w-6 h-[1.5px] bg-stone-400 mt-2.5 sm:mt-3 xl:mt-4 mb-1.5 sm:mb-2 xl:mb-2.5"></div>
                        <h3 class="text-[13px] sm:text-[15px] font-bold text-stone-950 tracking-tight leading-snug">
                            Dentistry, designed around you.
                        </h3>
                        <p class="text-[11px] sm:text-[12.5px] text-stone-500 leading-relaxed mt-1 font-normal">
                            Gentle care, modern techniques, and<br>personalized treatment for every smile.
                        </p>
                    </div>
                </div>

                <!-- Top-Right: 01 / OUR APPROACH Floating Callout Card (Shown on Tablet md+ and Laptop) -->
                <a href="#about"
                    class="hidden md:block w-[210px] lg:w-[235px] xl:w-[248px] bg-white border border-stone-200/80 shadow-[0_18px_40px_rgba(0,0,0,0.06)] p-4 lg:p-5 lg:mr-2 xl:mr-6 lg:mt-3 hover:border-stone-400 transition group/approach flex-shrink-0">
                    <div class="flex items-center justify-between text-[9px] font-mono tracking-[0.2em] uppercase text-stone-500 font-semibold">
                        <span>01 / OUR APPROACH</span>
                        <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-stone-700 transition-transform group-hover/approach:translate-x-0.5 group-hover/approach:-translate-y-0.5"></i>
                    </div>
                    <h4 class="text-base xl:text-[17px] font-bold text-stone-950 leading-[1.2] tracking-tight mt-2.5">
                        Precision meets<br>comfort.
                    </h4>
                    <p class="text-[11px] text-stone-400 leading-relaxed mt-2 font-normal">
                        Thoughtful dentistry.<br>Exceptional attention to detail.
                    </p>
                </a>

            </div>

            <!-- LAYER 3B (z-30): BOTTOM ROW (Bottom-Left SCROLL TO EXPLORE & Bottom-Right High-Contrast Black Booking Card) -->
            <div
                class="relative z-30 flex flex-col lg:flex-row items-stretch lg:items-end justify-between gap-6 mt-6 lg:mt-0">

                <!-- Bottom-Left: SCROLL TO EXPLORE Mouse Indicator & Stepped Arrow Line (Cloned from Reference) -->
                <a href="#services" class="hidden lg:inline-flex flex-col items-start group/scroll select-none mb-1">
                    <div class="flex items-center space-x-3">
                        <!-- Minimalist Mouse Icon -->
                        <div class="w-[18px] h-[28px] rounded-full border border-stone-400 flex justify-center pt-1.5 group-hover/scroll:border-black transition">
                            <span class="w-[1.5px] h-2 bg-stone-500 group-hover/scroll:bg-black"></span>
                        </div>
                        <span class="text-[9px] font-sans font-bold tracking-[0.18em] uppercase text-stone-700 group-hover/scroll:text-black transition">
                            SCROLL TO EXPLORE
                        </span>
                    </div>
                    <!-- Horizontal Line bending down to Arrow -->
                    <div class="flex items-start mt-2.5 pl-0.5">
                        <div class="w-28 h-px bg-stone-300"></div>
                        <div class="flex flex-col items-center -ml-px">
                            <div class="w-px h-2 bg-stone-300"></div>
                            <span class="text-[9px] leading-none text-stone-400 -mt-0.5">&darr;</span>
                        </div>
                    </div>
                </a>

                <!-- Bottom-Right: Sleek Solid Black Status & Booking Card (Inspo: Bottom-Right Dark Match Card, Zero Round Borders) -->
                <div
                    class="w-full sm:w-[340px] sm:ml-auto lg:ml-0 bg-stone-950 text-white border border-black p-4 sm:p-5 shadow-xl rounded-none flex flex-col justify-between space-y-3.5 sm:space-y-4">

                    <!-- Card Top Row: Badge + Clinic Hours -->
                    <div class="flex items-center justify-between">
                        <span
                            class="px-2.5 py-1 bg-white text-black font-mono text-[9px] font-black uppercase tracking-widest rounded-none">
                            DIRECT BOOKING
                        </span>
                        <span class="text-[10px] font-mono text-stone-400 uppercase tracking-wider">
                            Mon–Sat · 09:00–18:00
                        </span>
                    </div>

                    <!-- Card Middle Row: Downtown & Tugbungan Branches -->
                    <div class="flex items-center justify-between gap-2 py-2 border-y border-stone-800">
                        <div class="flex items-center space-x-2.5 min-w-0">
                            <div
                                class="w-8 h-8 bg-stone-800 border border-stone-700 overflow-hidden flex-shrink-0 rounded-none">
                                <img src="https://images.unsplash.com/photo-1629909613654-28e377c37b09?auto=format&fit=crop&w=200&q=80"
                                    alt="SDC Dental Care - Downtown Branch"
                                    class="w-full h-full object-cover filter grayscale contrast-125 rounded-none">
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold uppercase tracking-tight text-white truncate">Downtown Branch
                                </div>
                                <div class="text-[9px] font-mono text-stone-400 uppercase truncate">Campaner St., Zamboanga City</div>
                            </div>
                        </div>

                        <div
                            class="px-2 py-1 border border-stone-700 text-[9px] font-mono font-bold text-stone-400 uppercase rounded-none flex-shrink-0">
                            &amp;
                        </div>

                        <div class="text-right flex-shrink-0">
                            <div class="text-xs font-extrabold uppercase tracking-tight text-white">Tugbungan</div>
                            <div class="text-[9px] font-mono text-emerald-400 uppercase">Slots Open</div>
                        </div>
                    </div>

                    <!-- Card Bottom Row: Clinical Label + Direct CTA -->
                    <div class="flex items-center justify-between pt-0.5">
                        <span class="text-[10px] font-mono text-stone-400 uppercase tracking-wider">
                            Class-B Sterile Suites
                        </span>
                        <a href="#booking-form" onclick="openBookingModal(event)"
                            class="inline-flex items-center space-x-1.5 text-[11px] font-black uppercase tracking-[0.18em] text-white hover:text-emerald-400 transition group/cta rounded-none">
                            <span>Book Now</span>
                            <i data-lucide="arrow-right"
                                class="w-3.5 h-3.5 transition-transform group-hover/cta:translate-x-1"></i>
                        </a>
                    </div>

                </div>

            </div>

        </div>

        <!-- 3. Infinite Scope of Practice Editorial Marquee Ribbon (All Clinic Services, Inside Hero at Bottom, Zero Round Borders) -->
        <div
            class="w-full border-t border-[#E5E1D8] bg-[#F7F6F2] py-3 overflow-hidden select-none rounded-none flex-shrink-0">
            <div
                class="ticker-track flex items-center space-x-8 whitespace-nowrap font-mono text-[11px] font-bold tracking-[0.26em] uppercase text-stone-500">
                <?php for ($loop = 0; $loop < 2; $loop++): ?>
                    <?php foreach ($treatments as $t): ?>
                        <span>✦ <?= htmlspecialchars($t['treatment_name']) ?></span>
                        <span class="text-stone-300">/</span>
                    <?php endforeach; ?>
                <?php endfor; ?>
            </div>
        </div>

    </section>

    <!-- About Us Section (Sticky Side-by-Side Open Editorial Spread — Left Manifesto Follows Scroll) -->
    <section id="about" class="relative py-24 lg:py-28 bg-[#FAF9F5] border-b border-[#E5E1D8] overflow-x-clip select-none">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-start">

                <!-- LEFT COLUMN (Sticky — Moves with user as they scroll down through the right column) -->
                <div class="lg:col-span-5 lg:sticky lg:top-28 space-y-5">
                    <div>
                        <span class="text-[11px] font-mono uppercase tracking-[0.25em] font-semibold text-stone-500 block">
                            01 / About Us
                        </span>
                        <div class="w-6 h-[1.5px] bg-stone-400 mt-3.5"></div>
                    </div>

                    <h3 class="text-3xl sm:text-4xl lg:text-[2.65rem] font-extrabold text-stone-950 tracking-tight leading-[1.1]">
                        We believe visiting the dentist should feel calm, unhurried, and reassuring &mdash; where gentle care meets modern dentistry<span class="font-serif italic font-normal text-stone-500">.</span>
                    </h3>

                    <p class="text-[11px] font-mono uppercase tracking-[0.2em] text-stone-400 font-bold pt-2">
                        SDC DENTAL CARE &middot; ZAMBOANGA CITY
                    </p>
                </div>

                <!-- RIGHT COLUMN (Scrollable Editorial Content: Pure Photo + Narrative + Hairline Ledger) -->
                <div class="lg:col-span-7 space-y-14">

                    <!-- Pure Unboxed Photograph (Zero Card, Zero Text, Zero Overlays) -->
                    <div>
                        <img src="https://images.unsplash.com/photo-1606811841689-23dfddce3e95?auto=format&fit=crop&w=1200&q=85"
                             alt="SDC Dental Care Patient Experience"
                             class="w-full aspect-[16/11] object-cover filter grayscale contrast-110 hover:grayscale-0 transition-all duration-700 rounded-none">
                    </div>

                    <!-- Narrative Text Directly on Canvas -->
                    <div class="space-y-5 max-w-2xl pt-2">
                        <h4 class="text-2xl sm:text-3xl font-black text-stone-950 tracking-tight uppercase leading-tight">
                            Dentistry designed around your comfort, clarity, and lasting oral health.
                        </h4>
                        <p class="text-sm sm:text-base text-stone-700 leading-relaxed font-normal">
                            Serving individuals and families across Zamboanga City from our Downtown and Tugbungan branches, SDC Dental Care was built to replace dental anxiety with genuine warmth. Every visit begins with listening &mdash; walking you through clear findings and conservative options that put your natural teeth first.
                        </p>
                        <p class="text-xs sm:text-sm text-stone-500 leading-relaxed font-normal">
                            From routine preventive cleanings and tooth-colored restorations to orthodontic braces and oral surgery, our attending dentists combine modern clinical techniques with an attentive, unhurried chairside approach.
                        </p>
                    </div>

                    <!-- Open Hairline Principles List (Divided Only by Thin Lines, No Cards) -->
                    <div class="border-t border-[#DCD7CC] divide-y divide-[#DCD7CC]">
                        <div class="py-5 grid grid-cols-1 sm:grid-cols-12 gap-2 sm:gap-6 items-baseline">
                            <span class="sm:col-span-2 text-xs font-mono font-bold text-stone-400 tracking-widest">
                                01
                            </span>
                            <h5 class="sm:col-span-4 text-sm font-black text-stone-950 uppercase tracking-tight">
                                Gentle Chairside Care
                            </h5>
                            <p class="sm:col-span-6 text-xs text-stone-600 leading-relaxed">
                                Calm, unhurried appointments tailored to your comfort and pace.
                            </p>
                        </div>

                        <div class="py-5 grid grid-cols-1 sm:grid-cols-12 gap-2 sm:gap-6 items-baseline">
                            <span class="sm:col-span-2 text-xs font-mono font-bold text-stone-400 tracking-widest">
                                02
                            </span>
                            <h5 class="sm:col-span-4 text-sm font-black text-stone-950 uppercase tracking-tight">
                                Tooth Preservation
                            </h5>
                            <p class="sm:col-span-6 text-xs text-stone-600 leading-relaxed">
                                Conservative diagnostics and honest treatment plans focused on lasting oral health.
                            </p>
                        </div>

                        <div class="py-5 grid grid-cols-1 sm:grid-cols-12 gap-2 sm:gap-6 items-baseline">
                            <span class="sm:col-span-2 text-xs font-mono font-bold text-stone-400 tracking-widest">
                                03
                            </span>
                            <h5 class="sm:col-span-4 text-sm font-black text-stone-950 uppercase tracking-tight">
                                Two Zamboanga Clinics
                            </h5>
                            <p class="sm:col-span-6 text-xs text-stone-600 leading-relaxed">
                                Conveniently accessible operatories in Downtown (Centro Capital Bldg.) and Tugbungan.
                            </p>
                        </div>
                    </div>

                </div>

            </div>

        </div>
    </section>

    <!-- Services & Treatments Section (Awwwards Contiguous Diagonal Slices) -->
    <?php
    // Curated 9 signature disciplines representing our full PDF clinical catalog (without displaying pricing publicly)
    $signatureCatalog = [
        [
            'code'        => 'TRT-060',
            'category'    => 'Oral Prophylaxis',
            'name'        => 'Oral Prophylaxis & Scaling',
            'description' => 'Comprehensive ultrasonic scaling, stain removal, and gentle enamel polishing tailored for simple, moderate, severe, and orthodontic cases.',
            'duration'    => '45 mins',
            'comfort'     => 'Gentle Ultrasonic',
            'inclusions'  => 'OP Ortho, Simple, Moderate & Severe',
            'gallery'     => [
                'https://images.unsplash.com/photo-1579684385127-1ef15d508118?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1606811841689-23dfddce3e95?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1588776814546-1ffcf47267a5?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1598256989800-fe5f95da9787?auto=format&fit=crop&w=1200&q=85'
            ],
        ],
        [
            'code'        => 'TRT-057',
            'category'    => 'Restorative',
            'name'        => 'Composite Restoration & Pasta',
            'description' => 'Shade-matched light-cured composite restorations, laminate pasta, and diastema closure engineered for seamless natural tooth strength.',
            'duration'    => '40 mins',
            'comfort'     => 'Shade-Matched',
            'inclusions'  => 'Surface Fillings, Laminate & Diastema',
            'gallery'     => [
                'https://images.unsplash.com/photo-1588776814546-daab30f310ce?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1606811841689-23dfddce3e95?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1588776814546-1ffcf47267a5?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1629909615184-74f495363b67?auto=format&fit=crop&w=1200&q=85'
            ],
        ],
        [
            'code'        => 'TRT-038',
            'category'    => 'Orthodontics & Braces',
            'name'        => 'Orthodontic Braces & Aligners',
            'description' => 'Full and single-arch metal braces, clear aligners, retainers, and monthly wire & elastic adjustments crafted for balanced alignment.',
            'duration'    => 'Monthly Care',
            'comfort'     => 'Custom Alignment',
            'inclusions'  => 'Metal Braces, Clear Aligners & Retainers',
            'gallery'     => [
                'https://images.unsplash.com/photo-1588776814546-1ffcf47267a5?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1598256989800-fe5f95da9787?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1606811841689-23dfddce3e95?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1588776814546-daab30f310ce?auto=format&fit=crop&w=1200&q=85'
            ],
        ],
        [
            'code'        => 'TRT-049',
            'category'    => 'Oral Surgery',
            'name'        => 'Tooth Extraction & Odontectomy',
            'description' => 'Atraumatic anterior/molar extractions and tiered third-molar surgical odontectomy performed under profound local anesthesia.',
            'duration'    => '45-90 mins',
            'comfort'     => 'Local Comfort',
            'inclusions'  => 'Simple, Complicated & Wisdom Tooth Surgery',
            'gallery'     => [
                'https://images.unsplash.com/photo-1551076805-e1869033e561?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1629909615184-74f495363b67?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1606811841689-23dfddce3e95?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1588776814546-daab30f310ce?auto=format&fit=crop&w=1200&q=85'
            ],
        ],
        [
            'code'        => 'TRT-024',
            'category'    => 'Endodontics',
            'name'        => 'Root Canal Therapy & Endodontics',
            'description' => 'Precision canal debridement, rotary instrumentation, and internal bleaching designed to preserve natural teeth comfortably.',
            'duration'    => '75 mins',
            'comfort'     => 'Tooth-Saving',
            'inclusions'  => 'Canal Therapy & Internal Bleaching',
            'gallery'     => [
                'https://images.unsplash.com/photo-1629909613654-28e377c37b09?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1588776814546-daab30f310ce?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1606811841689-23dfddce3e95?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1588776814546-1ffcf47267a5?auto=format&fit=crop&w=1200&q=85'
            ],
        ],
        [
            'code'        => 'TRT-004',
            'category'    => 'Fixed Bridge & Crowns',
            'name'        => 'Fixed Bridge & Ceramic Crowns',
            'description' => 'Custom-fabricated Acrylic, Porcelain, EMAX, and Zirconia crowns and bridges built for lifelike translucency and durability.',
            'duration'    => '60 mins',
            'comfort'     => 'Precision Fit',
            'inclusions'  => 'Acrylic, Porcelain, EMAX & Zirconia',
            'gallery'     => [
                'https://images.unsplash.com/photo-1606811841689-23dfddce3e95?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1588776814546-daab30f310ce?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1629909615184-74f495363b67?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1629909613654-28e377c37b09?auto=format&fit=crop&w=1200&q=85'
            ],
        ],
        [
            'code'        => 'TRT-020',
            'category'    => 'Veneers',
            'name'        => 'Aesthetic Dental Veneers',
            'description' => 'Direct composite and zirconium-reinforced veneers sculpted per tooth or full arch for bright, harmonious smile design.',
            'duration'    => '60-90 mins',
            'comfort'     => 'Smile Design',
            'inclusions'  => 'Direct Composite & Zirconium Veneers',
            'gallery'     => [
                'https://images.unsplash.com/photo-1598256989800-fe5f95da9787?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1579684385127-1ef15d508118?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1629909613654-28e377c37b09?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1588776814546-1ffcf47267a5?auto=format&fit=crop&w=1200&q=85'
            ],
        ],
        [
            'code'        => 'TRT-014',
            'category'    => 'Removable Denture',
            'name'        => 'Removable & Flexible Dentures',
            'description' => 'Partial and full Acrylic, Porcelain, Flexible, and Ivocap dentures plus professional relining for comfortable daily function.',
            'duration'    => 'Custom Impressions',
            'comfort'     => 'Bite Balanced',
            'inclusions'  => 'Acrylic, Porcelain, Flexible & Ivocap',
            'gallery'     => [
                'https://images.unsplash.com/photo-1629909615184-74f495363b67?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1551076805-e1869033e561?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1629909613654-28e377c37b09?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1606811841689-23dfddce3e95?auto=format&fit=crop&w=1200&q=85'
            ],
        ],
        [
            'code'        => 'TRT-064',
            'category'    => 'Whitening & Implants',
            'name'        => 'Clinical Whitening & Implants',
            'description' => 'Multi-cycle in-office whitening systems alongside titanium and zirconia dental implant rehabilitation.',
            'duration'    => '60 mins',
            'comfort'     => 'Enamel-Safe',
            'inclusions'  => '1-3 Cycle Whitening & Dental Implants',
            'gallery'     => [
                'https://images.unsplash.com/photo-1598256989800-fe5f95da9787?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1588776814546-1ffcf47267a5?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1606811841689-23dfddce3e95?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1579684385127-1ef15d508118?auto=format&fit=crop&w=1200&q=85'
            ],
        ],
    ];

    $trtByCode = [];
    foreach ($treatments as $tRow) {
        $trtByCode[$tRow['treatment_code']] = $tRow;
    }

    $treatmentsData = [];
    foreach ($signatureCatalog as $idx => $sig) {
        $matched = $trtByCode[$sig['code']] ?? null;
        $treatmentsData[] = [
            'id'          => $matched['id'] ?? ($idx + 1),
            'index'       => str_pad($idx + 1, 2, '0', STR_PAD_LEFT),
            'code'        => $sig['code'],
            'name'        => $sig['name'],
            'category'    => $sig['category'],
            'description' => $sig['description'],
            'image'       => $sig['gallery'][0],
            'gallery'     => $sig['gallery'],
            'duration'    => $sig['duration'],
            'comfort'     => $sig['comfort'],
            'inclusions'  => $sig['inclusions'],
        ];
    }
    ?>
    <section id="services" class="py-24 bg-[#EFECE6] text-stone-900 overflow-hidden border-b border-[#E5E1D8] relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-10">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div>
                    <span class="text-[11px] uppercase tracking-[0.25em] font-semibold text-stone-500 block mb-2">
                        Clinical Catalog
                    </span>
                    <h3 class="text-3xl sm:text-5xl font-extrabold text-stone-950 tracking-tight">
                        Signature Treatments<span class="font-serif italic font-normal text-stone-500">.</span>
                    </h3>
                    <p class="text-stone-600 text-xs sm:text-sm mt-3 max-w-xl leading-relaxed">
                        Nine focused dental disciplines across our Downtown and Tugbungan clinics. Hover across each slice to
                        expand, or click any picture to open the full procedure lookbook.
                    </p>
                </div>

                <!-- Minimalist Navigation Controls -->
                <div class="flex items-center space-x-5">
                    <span class="hidden sm:inline-block text-[11px] uppercase tracking-widest text-stone-500 font-mono">
                        [ 01 &mdash; 09 ]
                    </span>
                    <div class="flex items-center space-x-2">
                        <button id="sliderPrevBtn" aria-label="Previous treatment"
                            class="w-12 h-12 rounded-full border border-[#D5CFC3] hover:border-stone-950 hover:bg-stone-950 hover:text-white text-stone-800 bg-white/70 backdrop-blur-sm flex items-center justify-center transition shadow-xs">
                            <i data-lucide="chevron-left" class="w-5 h-5"></i>
                        </button>
                        <button id="sliderNextBtn" aria-label="Next treatment"
                            class="w-12 h-12 rounded-full border border-[#D5CFC3] hover:border-stone-950 hover:bg-stone-950 hover:text-white text-stone-800 bg-white/70 backdrop-blur-sm flex items-center justify-center transition shadow-xs">
                            <i data-lucide="chevron-right" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Seamless Edge-to-Edge Straight Slideshow (Expands on Hover, Clicks to Open Modal) -->
        <div class="w-full relative overflow-hidden py-4">
            <div
                class="absolute left-0 top-0 bottom-0 w-16 bg-gradient-to-r from-[#EFECE6] to-transparent z-20 pointer-events-none">
            </div>
            <div
                class="absolute right-0 top-0 bottom-0 w-16 bg-gradient-to-l from-[#EFECE6] to-transparent z-20 pointer-events-none">
            </div>

            <div id="servicesTrack"
                class="flex items-stretch space-x-0 py-6 px-8 sm:px-16 overflow-x-auto no-scrollbar scroll-smooth cursor-grab active:cursor-grabbing select-none">
                <?php foreach ($treatmentsData as $idx => $trt): ?>
                    <!-- Pure Photographic Strip (Straight, Stationary, Zero Text) -->
                    <button type="button" onclick="openProcedureModal(<?= $idx ?>)"
                        title="Click to view full details for <?= htmlspecialchars($trt['name']) ?>"
                        class="gallery-strip group relative h-[590px] w-[170px] sm:w-[200px] md:w-[220px] hover:w-[580px] sm:hover:w-[720px] md:hover:w-[840px] -ml-[1px] first:ml-0 overflow-hidden border-r border-t border-b border-[#D5CFC3] first:border-l bg-stone-900 block cursor-pointer text-left focus:outline-none shadow-sm">

                        <div class="gallery-strip-inner absolute inset-0 w-full h-full">
                            <img src="<?= htmlspecialchars($trt['image']) ?>" alt="<?= htmlspecialchars($trt['name']) ?>"
                                class="absolute inset-0 w-full h-full object-cover">
                        </div>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Editorial Procedure Exhibition Modal (Only Details & Photos of THAT Selected Procedure) -->
    <div id="procedureModal"
        class="fixed inset-0 z-[70] flex items-center justify-center bg-black/80 backdrop-blur-md p-3 sm:p-6 md:p-8 hidden opacity-0 transition-opacity duration-300">

        <!-- Modal Container (Warm Linen Luxury Aesthetic from Reference Screenshot) -->
        <div class="bg-[#f4efe8] text-stone-900 rounded-none overflow-hidden shadow-2xl max-w-6xl w-full max-h-[92vh] flex flex-col border border-stone-300 transform scale-95 transition-transform duration-300"
            id="modalContainer">

            <!-- Top Minimalist Catalogue Bar -->
            <div
                class="flex items-center justify-between border-b border-stone-300/80 px-6 sm:px-8 py-4 text-[11px] uppercase tracking-[0.22em] font-mono text-stone-500 bg-[#f4efe8]">
                <span id="modalTopCode">PROCEDURE // SPECIFICATION</span>
                <span class="font-serif italic font-normal text-stone-800 text-sm normal-case hidden sm:inline">SDC
                    Dental Care</span>
                <div class="flex items-center space-x-4">
                    <span id="modalActiveCounter" class="font-semibold text-stone-800">VIEW 01 / 04</span>
                    <button type="button" onclick="closeProcedureModal()"
                        class="text-stone-500 hover:text-stone-950 font-bold uppercase tracking-wider text-xs flex items-center space-x-1 transition">
                        <span>Close [&times;]</span>
                    </button>
                </div>
            </div>

            <!-- Middle Stage: Left Big Picture / Right Large Editorial Headline & Details -->
            <div class="flex-1 overflow-y-auto no-scrollbar p-6 sm:p-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">

                    <!-- Left: Big Picture Display Frame (Swaps when clicking thumbnails below) -->
                    <div class="lg:col-span-5 relative">
                        <div
                            class="relative w-full aspect-[3/4] sm:h-[460px] rounded-none overflow-hidden shadow-xl bg-stone-900 border border-stone-300/80 group">
                            <img id="modalBigImage" src="" alt=""
                                class="w-full h-full object-cover transition-all duration-500 ease-out filter brightness-95">
                        </div>
                    </div>

                    <!-- Right: Big Editorial Headline & Clinical Info for THAT Procedure -->
                    <div class="lg:col-span-7 flex flex-col justify-center">
                        <div class="mb-3">
                            <span id="modalCategory"
                                class="text-xs uppercase tracking-[0.25em] font-mono text-stone-500 block mb-2">
                                01 / COSMETIC DENTISTRY
                            </span>

                            <!-- Large High-Fashion Headline (Le Oh Botanic style) -->
                            <h3 id="modalTitle"
                                class="text-3xl sm:text-5xl lg:text-6xl font-serif font-bold text-stone-950 tracking-tight leading-[1.08]">
                                Laser Teeth Whitening
                            </h3>
                        </div>

                        <!-- Clinical Overview Description -->
                        <p id="modalDescription"
                            class="text-stone-700 text-sm sm:text-base leading-relaxed max-w-xl font-light mt-4 mb-6">
                            Professional in-clinic clinical bleaching engineered to gently lift deep enamel
                            discoloration by up to 6-8 shades in a single sitting.
                        </p>

                        <!-- Editorial Specifications Bar -->
                        <div
                            class="grid grid-cols-3 gap-3 border-t border-b border-stone-300/80 py-4 mb-2 text-xs max-w-xl">
                            <div>
                                <span
                                    class="block text-[9px] uppercase tracking-widest text-stone-400 mb-0.5">Session</span>
                                <span id="modalDuration" class="font-bold text-stone-900 text-sm">60 Mins</span>
                            </div>
                            <div>
                                <span
                                    class="block text-[9px] uppercase tracking-widest text-stone-400 mb-0.5">Comfort</span>
                                <span id="modalComfort" class="font-bold text-stone-900 text-sm">Enamel-Safe</span>
                            </div>
                            <div>
                                <span
                                    class="block text-[9px] uppercase tracking-widest text-stone-400 mb-0.5">Scope</span>
                                <span id="modalInclusions" class="font-bold text-stone-900 text-sm truncate block">Blue
                                    LED Laser</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bottom: Gallery of THIS Specific Procedure (Clicking transfers to the Big Picture) -->
                <div class="mt-8 pt-6 border-t border-stone-300">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-[11px] uppercase tracking-widest font-mono text-stone-500">
                            Procedure Gallery & Clinical Angles (Click thumbnail to transfer into big picture):
                        </span>
                        <span class="text-xs text-stone-400 hidden sm:inline font-mono">
                            Multiple Angles
                        </span>
                    </div>

                    <!-- Filmstrip of Photos for THIS Procedure Only -->
                    <div id="modalGalleryFilmstrip"
                        class="flex items-center space-x-3 sm:space-x-4 overflow-x-auto no-scrollbar py-2 select-none">
                        <!-- Populated dynamically via JavaScript with photos of the selected procedure -->
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        const allTreatments = <?= json_encode($treatmentsData) ?>;
        let currentTreatment = null;

        // Open Modal and display ONLY that procedure's details and photos
        function openProcedureModal(index) {
            const t = allTreatments[index];
            if (!t) return;
            currentTreatment = t;

            // Populate text details
            const title = document.getElementById('modalTitle');
            const category = document.getElementById('modalCategory');
            const topCode = document.getElementById('modalTopCode');
            const desc = document.getElementById('modalDescription');
            const duration = document.getElementById('modalDuration');
            const comfort = document.getElementById('modalComfort');
            const inclusions = document.getElementById('modalInclusions');

            if (title) title.innerText = t.name;
            if (category) category.innerText = `${t.index} / ${t.category.toUpperCase()}`;
            if (topCode) topCode.innerText = `${t.code} // ${t.category.toUpperCase()}`;
            if (desc) desc.innerText = t.description;
            if (duration) duration.innerText = t.duration;
            if (comfort) comfort.innerText = t.comfort;
            if (inclusions) inclusions.innerText = t.inclusions;

            // Set the big image to the first photo of this procedure
            setBigImage(t.gallery[0], 0, t.gallery.length);

            // Populate the bottom filmstrip with ONLY photos of this procedure
            const filmstrip = document.getElementById('modalGalleryFilmstrip');
            filmstrip.innerHTML = '';

            t.gallery.forEach((photoUrl, pIdx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `modal-photo-thumb group relative h-28 sm:h-32 w-20 sm:w-24 rounded-none overflow-hidden border-2 ${pIdx === 0 ? 'border-stone-950 ring-2 ring-stone-950/20' : 'border-stone-300/80 hover:border-stone-800'} transition-all flex-shrink-0 cursor-pointer shadow-sm`;
                btn.innerHTML = `
                    <img src="${photoUrl}" alt="${t.name} view ${pIdx + 1}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                `;
                btn.onclick = () => {
                    setBigImage(photoUrl, pIdx, t.gallery.length);
                    highlightPhotoThumb(pIdx);
                };
                btn.onmouseenter = () => {
                    setBigImage(photoUrl, pIdx, t.gallery.length);
                    highlightPhotoThumb(pIdx);
                };
                filmstrip.appendChild(btn);
            });

            // Show modal
            const modal = document.getElementById('procedureModal');
            const container = document.getElementById('modalContainer');
            if (modal && container) {
                modal.classList.remove('hidden');
                setTimeout(() => {
                    modal.classList.remove('opacity-0');
                    container.classList.remove('scale-95');
                    container.classList.add('scale-100');
                }, 10);
                document.body.style.overflow = 'hidden';
            }

            if (window.lucide) {
                lucide.createIcons();
            }
        }

        // Transfer clicked/hovered photo into the Big Picture frame
        function setBigImage(url, index, total) {
            const bigImg = document.getElementById('modalBigImage');
            const counter = document.getElementById('modalActiveCounter');
            if (bigImg) {
                bigImg.style.opacity = '0.35';
                setTimeout(() => {
                    bigImg.src = url;
                    bigImg.style.opacity = '1';
                }, 120);
            }
            if (counter) {
                counter.innerText = `VIEW 0${index + 1} / 0${total}`;
            }
        }

        function highlightPhotoThumb(index) {
            const thumbs = document.querySelectorAll('.modal-photo-thumb');
            thumbs.forEach((th, i) => {
                if (i === index) {
                    th.classList.add('border-stone-950', 'ring-2', 'ring-stone-950/20');
                    th.classList.remove('border-stone-300/80');
                } else {
                    th.classList.remove('border-stone-950', 'ring-2', 'ring-stone-950/20');
                    th.classList.add('border-stone-300/80');
                }
            });
        }

        // Close Modal
        function closeProcedureModal() {
            const modal = document.getElementById('procedureModal');
            const container = document.getElementById('modalContainer');
            if (modal && container) {
                modal.classList.add('opacity-0');
                container.classList.remove('scale-100');
                container.classList.add('scale-95');
                setTimeout(() => {
                    modal.classList.add('hidden');
                    document.body.style.overflow = '';
                }, 300);
            }
        }

        // Close on ESC key or clicking outside container
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeProcedureModal();
        });

        document.getElementById('procedureModal')?.addEventListener('click', (e) => {
            if (e.target === document.getElementById('procedureModal')) {
                closeProcedureModal();
            }
        });

        // Slideshow Navigation (Prev/Next buttons, wheel, drag)
        document.addEventListener('DOMContentLoaded', function () {
            const track = document.getElementById('servicesTrack');
            const prevBtn = document.getElementById('sliderPrevBtn');
            const nextBtn = document.getElementById('sliderNextBtn');

            if (track) {
                const scrollStep = 380;
                if (prevBtn) {
                    prevBtn.addEventListener('click', function () {
                        track.scrollBy({ left: -scrollStep, behavior: 'smooth' });
                    });
                }
                if (nextBtn) {
                    nextBtn.addEventListener('click', function () {
                        track.scrollBy({ left: scrollStep, behavior: 'smooth' });
                    });
                }

                track.addEventListener('wheel', (e) => {
                    if (e.deltaY !== 0) {
                        e.preventDefault();
                        track.scrollBy({ left: e.deltaY * 1.5, behavior: 'auto' });
                    }
                }, { passive: false });

                let isDown = false;
                let startX;
                let scrollLeft;

                track.addEventListener('mousedown', (e) => {
                    isDown = true;
                    startX = e.pageX - track.offsetLeft;
                    scrollLeft = track.scrollLeft;
                });
                track.addEventListener('mouseleave', () => { isDown = false; });
                track.addEventListener('mouseup', () => { isDown = false; });
                track.addEventListener('mousemove', (e) => {
                    if (!isDown) return;
                    e.preventDefault();
                    const x = e.pageX - track.offsetLeft;
                    const walk = (x - startX) * 1.6;
                    track.scrollLeft = scrollLeft - walk;
                });
            }
        });
    </script>

    <!-- Our Attending Dentists (Minimalist Vertical Portrait Cards — Only Name & Dentist) -->
    <?php
    $docPortraits = [
        0 => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?auto=format&fit=crop&w=900&q=85',
        1 => 'https://images.unsplash.com/photo-1594824476967-48c8b964273f?auto=format&fit=crop&w=900&q=85',
        2 => 'https://images.unsplash.com/photo-1537368910025-700350fe46c7?auto=format&fit=crop&w=900&q=85',
        3 => 'https://images.unsplash.com/photo-1559839734-2b71ea197ec2?auto=format&fit=crop&w=900&q=85',
    ];
    ?>
    <section id="dentists" class="relative py-24 bg-white border-b border-[#E5E1D8] overflow-hidden select-none">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <!-- Section Header -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-14">
                <div>
                    <span class="text-[11px] uppercase tracking-[0.25em] font-semibold text-stone-500 block mb-2">
                        Clinical Team
                    </span>
                    <h3 class="text-3xl sm:text-5xl font-extrabold text-stone-950 tracking-tight">
                        Our Attending Dentists<span class="font-serif italic font-normal text-stone-500">.</span>
                    </h3>
                    <div class="w-6 h-[1.5px] bg-stone-400 mt-4 mb-2.5"></div>
                    <p class="text-stone-600 text-xs sm:text-sm max-w-xl leading-relaxed">
                        Experienced dentists dedicated to gentle chairside care, natural tooth preservation, and confident smiles across our Downtown and Tugbungan clinics.
                    </p>
                </div>
            </div>

            <!-- Vertical Portrait Cards Grid (Only Portrait Image, Name, and Dentist) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8 max-w-5xl">
                <?php foreach ($dentists as $dIdx => $doc):
                    $portraitUrl = $docPortraits[$dIdx % count($docPortraits)];
                ?>
                    <article class="bg-white border border-[#E5E1D8] hover:border-stone-950 transition-colors duration-300 shadow-[0_18px_40px_rgba(0,0,0,0.04)] rounded-none group flex flex-col">
                        
                        <!-- 1. Pure Vertical Portrait Picture (Zero Text or Overlays on Image) -->
                        <div class="w-full aspect-[3/4] bg-stone-900 overflow-hidden border-b border-[#E5E1D8] rounded-none">
                            <img src="<?= htmlspecialchars($portraitUrl) ?>"
                                 alt="<?= htmlspecialchars($doc['full_name']) ?>"
                                 class="w-full h-full object-cover object-top filter grayscale contrast-110 group-hover:grayscale-0 transition-all duration-700 rounded-none">
                        </div>

                        <!-- 2. Minimalist Caption Block: Only Name & Dentist -->
                        <div class="p-6 bg-white">
                            <h4 class="text-lg sm:text-xl font-black text-stone-950 tracking-tight uppercase leading-tight">
                                <?= htmlspecialchars($doc['full_name']) ?>
                            </h4>
                            <p class="text-xs font-mono uppercase tracking-[0.2em] text-stone-500 mt-1.5">
                                Dentist
                            </p>
                        </div>

                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Clinic Hours & Branch Locations (Architectural Showcase with Pure Suite Photo & Live Map Toggle — Zero Round Borders) -->
    <section id="locations" class="relative py-24 bg-[#FAF9F5] border-b border-[#E5E1D8] overflow-hidden select-none">
        <!-- Subtle Background Watermark Typography -->
        <div class="absolute inset-x-0 top-1/2 -translate-y-1/2 flex items-center justify-center pointer-events-none select-none z-0 overflow-hidden">
            <span class="text-[11.5vw] font-black uppercase tracking-tighter leading-none text-stone-950/[0.025] whitespace-nowrap">
                ZAMBOANGA&nbsp;CITY
            </span>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <!-- Section Header -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-14">
                <div>
                    <span class="text-[11px] uppercase tracking-[0.25em] font-semibold text-stone-500 block mb-2">
                        Visit Us
                    </span>
                    <h3 class="text-3xl sm:text-5xl font-extrabold text-stone-950 tracking-tight">
                        Clinic Hours &amp; Branch Locations<span class="font-serif italic font-normal text-stone-500">.</span>
                    </h3>
                    <div class="w-6 h-[1.5px] bg-stone-400 mt-4 mb-2.5"></div>
                    <p class="text-stone-600 text-xs sm:text-sm max-w-xl leading-relaxed">
                        Two conveniently accessible dental clinics in Zamboanga City equipped with modern clinical operatories and welcoming patient reception lounges.
                    </p>
                </div>
            </div>

            <!-- 2-Column Architectural Branch Showcase Cards -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">

                <!-- CLINIC 1: DOWNTOWN BRANCH -->
                <article class="bg-white border border-[#E5E1D8] hover:border-stone-950 transition-colors duration-300 shadow-[0_18px_40px_rgba(0,0,0,0.05)] rounded-none flex flex-col justify-between group">
                    <div>
                        <!-- 1. Top Bar with Photo / Live Map Switcher -->
                        <div class="border-b border-[#E5E1D8] bg-[#F7F6F2] px-6 sm:px-7 py-3.5 flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <span class="px-2.5 py-1 bg-black text-white font-mono text-[10px] font-black uppercase tracking-[0.2em] rounded-none">
                                    CLINIC 1
                                </span>
                                <span class="text-[10px] font-mono font-bold uppercase tracking-[0.2em] text-stone-500">
                                    01 // ZAMBOANGA CITY
                                </span>
                            </div>

                            <!-- View Toggle Buttons -->
                            <div class="inline-flex border border-[#D5CFC3] bg-white rounded-none">
                                <button type="button"
                                    id="btnPhotoClinic1"
                                    onclick="toggleClinicMedia(1, 'photo')"
                                    class="px-2.5 py-1 text-[9px] font-mono font-bold uppercase tracking-widest bg-stone-950 text-white transition rounded-none">
                                    Suite
                                </button>
                                <button type="button"
                                    id="btnMapClinic1"
                                    onclick="toggleClinicMedia(1, 'map')"
                                    class="px-2.5 py-1 text-[9px] font-mono font-bold uppercase tracking-widest bg-white text-stone-600 hover:text-black transition rounded-none">
                                    Live Map
                                </button>
                            </div>
                        </div>

                        <!-- 2. Pure Visual / Interactive Map Panel (Zero Text Overlaid on Photo) -->
                        <div class="relative h-[240px] sm:h-[260px] w-full bg-stone-900 overflow-hidden border-b border-[#E5E1D8] rounded-none">
                            <!-- Pure Suite Photo -->
                            <div id="panelPhotoClinic1" class="w-full h-full">
                                <img src="https://images.unsplash.com/photo-1629909613654-28e377c37b09?auto=format&fit=crop&w=1200&q=85"
                                     alt="SDC Dental Clinic 1 - Downtown Branch"
                                     class="w-full h-full object-cover filter grayscale contrast-110 group-hover:grayscale-0 transition-all duration-700 rounded-none">
                            </div>
                            <!-- Interactive Google Map Embed -->
                            <div id="panelMapClinic1" class="w-full h-full hidden">
                                <iframe
                                    title="Downtown Branch Map - Centro Capital Bldg, Campaner St., Zamboanga City"
                                    src="https://maps.google.com/maps?q=Centro+Capital+Building,+Campaner+Street,+Zamboanga+City&t=&z=16&ie=UTF8&iwloc=&output=embed"
                                    class="w-full h-full border-0 filter grayscale contrast-115 hover:grayscale-0 transition duration-500"
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"></iframe>
                            </div>
                        </div>

                        <!-- 3. Editorial Branch Details -->
                        <div class="p-7 sm:p-9 space-y-6">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <span class="text-[10px] font-mono uppercase tracking-[0.22em] text-stone-400 font-bold block mb-1">
                                        CLINIC 1 &middot; CITY PROPER
                                    </span>
                                    <h4 class="text-2xl sm:text-3xl font-black text-stone-950 tracking-tight uppercase leading-none">
                                        DOWNTOWN BRANCH
                                    </h4>
                                    <div class="w-6 h-[1.5px] bg-stone-400 mt-4"></div>
                                </div>
                                <span class="text-3xl sm:text-4xl font-black font-mono text-stone-200 leading-none select-none">
                                    01
                                </span>
                            </div>

                            <!-- 2-Column Split Address & Direct Phone -->
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-6 pt-5 border-t border-stone-200/80">
                                <!-- Address & Landmark -->
                                <div class="sm:col-span-7 space-y-1.5">
                                    <span class="text-[9px] font-mono uppercase tracking-[0.2em] text-stone-400 font-bold flex items-center space-x-1.5">
                                        <i data-lucide="map-pin" class="w-3 h-3 text-stone-700"></i>
                                        <span>LOCATION &amp; LANDMARK</span>
                                    </span>
                                    <p class="text-sm font-bold text-stone-950 leading-snug">
                                        3/f, Unit 4, Centro Capital Bldg, Campaner St., Zamboanga City
                                    </p>
                                    <p class="inline-block px-2 py-0.5 bg-[#F7F6F2] border border-[#E5E1D8] text-[11px] font-medium text-stone-600 rounded-none">
                                        (fronting Pasonanca Jeep Terminal)
                                    </p>
                                </div>

                                <!-- Contact Phone -->
                                <div class="sm:col-span-5 sm:border-l sm:border-stone-200/80 sm:pl-6 flex flex-col justify-between">
                                    <div>
                                        <span class="text-[9px] font-mono uppercase tracking-[0.2em] text-stone-400 font-bold block mb-1.5">
                                            DIRECT CONTACT
                                        </span>
                                        <a href="tel:09658355595" class="inline-flex items-center space-x-2 text-lg sm:text-xl font-mono font-black text-stone-950 tracking-wider hover:text-stone-600 transition">
                                            <i data-lucide="phone" class="w-4 h-4 text-stone-900 flex-shrink-0"></i>
                                            <span>09658355595</span>
                                        </a>
                                    </div>
                                    <span class="text-[10px] font-mono text-stone-400 uppercase tracking-wider mt-2 block">
                                        Call or SMS Inquiry
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Bottom Solid Black Action & Directions Bar -->
                    <div class="bg-stone-950 text-white px-6 sm:px-7 py-4 border-t border-black flex flex-wrap items-center justify-between gap-3 rounded-none">
                        <span class="text-[10px] font-mono uppercase tracking-[0.18em] text-stone-400">
                            Mon - Sat &middot; 9:00 AM - 6:00 PM
                        </span>
                        <div class="flex items-center space-x-5">
                            <a href="https://www.google.com/maps/search/?api=1&query=Centro+Capital+Bldg+Campaner+St+Zamboanga+City"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center space-x-1 text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-300 hover:text-white transition">
                                <span>Directions</span>
                                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="tel:09658355595"
                               class="inline-flex items-center space-x-1 text-[10px] font-mono font-black uppercase tracking-[0.18em] text-white hover:text-emerald-400 transition">
                                <span>Call Branch</span>
                                <i data-lucide="phone-call" class="w-3 h-3"></i>
                            </a>
                        </div>
                    </div>
                </article>

                <!-- CLINIC 2: TUGBUNGAN BRANCH -->
                <article class="bg-white border border-[#E5E1D8] hover:border-stone-950 transition-colors duration-300 shadow-[0_18px_40px_rgba(0,0,0,0.05)] rounded-none flex flex-col justify-between group">
                    <div>
                        <!-- 1. Top Bar with Photo / Live Map Switcher -->
                        <div class="border-b border-[#E5E1D8] bg-[#F7F6F2] px-6 sm:px-7 py-3.5 flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <span class="px-2.5 py-1 bg-black text-white font-mono text-[10px] font-black uppercase tracking-[0.2em] rounded-none">
                                    CLINIC 2
                                </span>
                                <span class="text-[10px] font-mono font-bold uppercase tracking-[0.2em] text-stone-500">
                                    02 // ZAMBOANGA CITY
                                </span>
                            </div>

                            <!-- View Toggle Buttons -->
                            <div class="inline-flex border border-[#D5CFC3] bg-white rounded-none">
                                <button type="button"
                                    id="btnPhotoClinic2"
                                    onclick="toggleClinicMedia(2, 'photo')"
                                    class="px-2.5 py-1 text-[9px] font-mono font-bold uppercase tracking-widest bg-stone-950 text-white transition rounded-none">
                                    Suite
                                </button>
                                <button type="button"
                                    id="btnMapClinic2"
                                    onclick="toggleClinicMedia(2, 'map')"
                                    class="px-2.5 py-1 text-[9px] font-mono font-bold uppercase tracking-widest bg-white text-stone-600 hover:text-black transition rounded-none">
                                    Live Map
                                </button>
                            </div>
                        </div>

                        <!-- 2. Pure Visual / Interactive Map Panel (Zero Text Overlaid on Photo) -->
                        <div class="relative h-[240px] sm:h-[260px] w-full bg-stone-900 overflow-hidden border-b border-[#E5E1D8] rounded-none">
                            <!-- Pure Suite Photo -->
                            <div id="panelPhotoClinic2" class="w-full h-full">
                                <img src="https://images.unsplash.com/photo-1629909615184-74f495363b67?auto=format&fit=crop&w=1200&q=85"
                                     alt="SDC Dental Clinic 2 - Tugbungan Branch"
                                     class="w-full h-full object-cover filter grayscale contrast-110 group-hover:grayscale-0 transition-all duration-700 rounded-none">
                            </div>
                            <!-- Interactive Google Map Embed -->
                            <div id="panelMapClinic2" class="w-full h-full hidden">
                                <iframe
                                    title="Tugbungan Branch Map - Corner Tugbungan Rd. and Morning Breeze, Zamboanga City"
                                    src="https://maps.google.com/maps?q=Tugbungan+Road+Morning+Breeze+Zamboanga+City&t=&z=16&ie=UTF8&iwloc=&output=embed"
                                    class="w-full h-full border-0 filter grayscale contrast-115 hover:grayscale-0 transition duration-500"
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"></iframe>
                            </div>
                        </div>

                        <!-- 3. Editorial Branch Details -->
                        <div class="p-7 sm:p-9 space-y-6">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <span class="text-[10px] font-mono uppercase tracking-[0.22em] text-stone-400 font-bold block mb-1">
                                        CLINIC 2 &middot; EAST COAST CORRIDOR
                                    </span>
                                    <h4 class="text-2xl sm:text-3xl font-black text-stone-950 tracking-tight uppercase leading-none">
                                        TUGBUNGAN BRANCH
                                    </h4>
                                    <div class="w-6 h-[1.5px] bg-stone-400 mt-4"></div>
                                </div>
                                <span class="text-3xl sm:text-4xl font-black font-mono text-stone-200 leading-none select-none">
                                    02
                                </span>
                            </div>

                            <!-- 2-Column Split Address & Direct Phone -->
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-6 pt-5 border-t border-stone-200/80">
                                <!-- Address & Landmark -->
                                <div class="sm:col-span-7 space-y-1.5">
                                    <span class="text-[9px] font-mono uppercase tracking-[0.2em] text-stone-400 font-bold flex items-center space-x-1.5">
                                        <i data-lucide="map-pin" class="w-3 h-3 text-stone-700"></i>
                                        <span>LOCATION &amp; LANDMARK</span>
                                    </span>
                                    <p class="text-sm font-bold text-stone-950 leading-snug">
                                        Corner Tugbungan Rd. and Morning Breeze, Zamboanga City
                                    </p>
                                    <p class="inline-block px-2 py-0.5 bg-[#F7F6F2] border border-[#E5E1D8] text-[11px] font-medium text-stone-600 rounded-none">
                                        (fronting Joan's Pharmacy)
                                    </p>
                                </div>

                                <!-- Contact Phone -->
                                <div class="sm:col-span-5 sm:border-l sm:border-stone-200/80 sm:pl-6 flex flex-col justify-between">
                                    <div>
                                        <span class="text-[9px] font-mono uppercase tracking-[0.2em] text-stone-400 font-bold block mb-1.5">
                                            DIRECT CONTACT
                                        </span>
                                        <a href="tel:09976303973" class="inline-flex items-center space-x-2 text-lg sm:text-xl font-mono font-black text-stone-950 tracking-wider hover:text-stone-600 transition">
                                            <i data-lucide="phone" class="w-4 h-4 text-stone-900 flex-shrink-0"></i>
                                            <span>09976303973</span>
                                        </a>
                                    </div>
                                    <span class="text-[10px] font-mono text-stone-400 uppercase tracking-wider mt-2 block">
                                        Call or SMS Inquiry
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Bottom Solid Black Action & Directions Bar -->
                    <div class="bg-stone-950 text-white px-6 sm:px-7 py-4 border-t border-black flex flex-wrap items-center justify-between gap-3 rounded-none">
                        <span class="text-[10px] font-mono uppercase tracking-[0.18em] text-stone-400">
                            Mon - Sat &middot; 9:00 AM - 6:00 PM
                        </span>
                        <div class="flex items-center space-x-5">
                            <a href="https://www.google.com/maps/search/?api=1&query=Corner+Tugbungan+Rd+and+Morning+Breeze+Zamboanga+City"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center space-x-1 text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-300 hover:text-white transition">
                                <span>Directions</span>
                                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="tel:09976303973"
                               class="inline-flex items-center space-x-1 text-[10px] font-mono font-black uppercase tracking-[0.18em] text-white hover:text-emerald-400 transition">
                                <span>Call Branch</span>
                                <i data-lucide="phone-call" class="w-3 h-3"></i>
                            </a>
                        </div>
                    </div>
                </article>

            </div>
        </div>
    </section>

    <!-- Online Appointment Booking Pop-Up Modal (Architectural Editorial Design — Zero Round Borders) -->
    <?php $portalError = Session::flash('portal_error'); ?>
    <div id="bookingModal"
        onclick="if(event.target === this) closeBookingModal()"
        class="fixed inset-0 z-[75] flex items-center justify-center bg-black/80 backdrop-blur-sm p-3 sm:p-6 hidden opacity-0 transition-opacity duration-300 select-none">

        <div id="bookingModalContainer"
            class="bg-white text-stone-900 rounded-none overflow-hidden shadow-2xl max-w-3xl w-full max-h-[92vh] flex flex-col border border-stone-950 transform scale-95 transition-transform duration-300">

            <!-- Top Architectural Modal Bar -->
            <div class="flex items-center justify-between border-b border-[#E5E1D8] px-6 sm:px-8 py-4 bg-[#F7F6F2] flex-shrink-0">
                <div class="flex items-center space-x-2.5">
                    <span class="px-2 py-0.5 bg-black text-white font-mono text-[9px] font-black uppercase tracking-[0.2em] rounded-none">
                        DIRECT SCHEDULING
                    </span>
                    <span class="text-[10px] font-mono uppercase tracking-[0.2em] text-stone-500 font-bold hidden sm:inline">
                        // ONLINE APPOINTMENT
                    </span>
                </div>
                <button type="button" onclick="closeBookingModal()"
                    class="text-stone-500 hover:text-stone-950 font-mono font-bold uppercase tracking-widest text-xs flex items-center space-x-1 transition cursor-pointer">
                    <span>Close [✕]</span>
                </button>
            </div>

            <!-- Scrollable Form Body -->
            <div class="p-6 sm:p-10 overflow-y-auto flex-1 bg-white">
                <div class="mb-7">
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-stone-950 tracking-tight">
                        Request an Appointment Online<span class="font-serif italic font-normal text-stone-500">.</span>
                    </h3>
                    <div class="w-6 h-[1.5px] bg-stone-400 mt-3 mb-2.5"></div>
                    <p class="text-xs text-stone-600 leading-relaxed max-w-xl">
                        Fill out the form below with your preferred schedule and dental concern. Our reception desk will review availability and confirm your booking right away.
                    </p>
                </div>

                <?php if ($portalError): ?>
                    <div class="mb-6 p-4 rounded-none bg-rose-50 border border-rose-300 text-rose-700 text-xs font-semibold flex items-center space-x-2">
                        <i data-lucide="alert-circle" class="w-4 h-4 text-rose-500 flex-shrink-0"></i>
                        <span><?= htmlspecialchars($portalError) ?></span>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/index.php?page=portal_submit" method="POST" class="space-y-5">
                    <!-- Patient Type Toggle: New vs Registered / Returning -->
                    <div class="border border-[#DCD7CC] bg-[#FAF9F5] p-3.5 space-y-3">
                        <span class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600">
                            Patient Status
                        </span>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 px-3 py-2 bg-white border border-stone-950 cursor-pointer text-xs font-semibold text-stone-900">
                                <input type="radio" name="patient_type" value="new" checked onchange="toggleReturningPatientField(false)" class="accent-stone-950">
                                <span>New Patient</span>
                            </label>
                            <label class="flex items-center gap-2 px-3 py-2 bg-white border border-[#DCD7CC] cursor-pointer text-xs font-semibold text-stone-900">
                                <input type="radio" name="patient_type" value="returning" onchange="toggleReturningPatientField(true)" class="accent-stone-950">
                                <span>Registered Patient</span>
                            </label>
                        </div>
                        <div id="returningPatientCodeWrap" class="hidden">
                            <label class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600 mb-1">
                                Patient ID (Optional - e.g. PAT-2026-001)
                            </label>
                            <input type="text" name="returning_patient_code" placeholder="PAT-2026-XXX (leave blank if forgotten)"
                                class="w-full px-3.5 py-2 bg-white border border-[#DCD7CC] rounded-none text-xs font-mono text-stone-900 placeholder-stone-400 focus:outline-none focus:border-stone-950 transition">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <!-- First Name -->
                        <div class="md:col-span-5">
                            <label class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600 mb-1.5">
                                First Name <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="first_name" id="inpBookingName" required placeholder="e.g. Maria"
                                class="w-full px-3.5 py-2.5 bg-[#FAF9F5] border border-[#DCD7CC] rounded-none text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:outline-none focus:border-stone-950 transition">
                        </div>

                        <!-- Middle Initial -->
                        <div class="md:col-span-2">
                            <label class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600 mb-1.5">
                                M.I.
                            </label>
                            <input type="text" name="middle_initial" maxlength="5" placeholder="e.g. D."
                                class="w-full px-3.5 py-2.5 bg-[#FAF9F5] border border-[#DCD7CC] rounded-none text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:outline-none focus:border-stone-950 transition">
                        </div>

                        <!-- Last Name -->
                        <div class="md:col-span-5">
                            <label class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600 mb-1.5">
                                Last Name <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="last_name" required placeholder="e.g. Santos"
                                class="w-full px-3.5 py-2.5 bg-[#FAF9F5] border border-[#DCD7CC] rounded-none text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:outline-none focus:border-stone-950 transition">
                        </div>
                    </div>

                    <div>
                        <!-- Phone Number -->
                        <label class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600 mb-1.5">
                            Contact Phone Number <span class="text-rose-500">*</span>
                        </label>
                        <input type="tel" name="phone" required placeholder="e.g. 0917 123 4567"
                            class="w-full px-3.5 py-2.5 bg-[#FAF9F5] border border-[#DCD7CC] rounded-none text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:outline-none focus:border-stone-950 transition">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Preferred Date -->
                        <div>
                            <label class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600 mb-1.5">
                                Preferred Date <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="preferred_date" required min="<?= date('Y-m-d') ?>"
                                value="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                                class="w-full px-3.5 py-2.5 bg-[#FAF9F5] border border-[#DCD7CC] rounded-none text-sm text-stone-900 focus:bg-white focus:outline-none focus:border-stone-950 transition">
                        </div>

                        <!-- Preferred Time Slot -->
                        <div>
                            <label class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600 mb-1.5">
                                Preferred Time <span class="text-rose-500">*</span>
                            </label>
                            <select name="preferred_time" required
                                class="w-full px-3.5 py-2.5 bg-[#FAF9F5] border border-[#DCD7CC] rounded-none text-sm text-stone-900 focus:bg-white focus:outline-none focus:border-stone-950 transition">
                                <option value="09:00:00">09:00 AM - Morning Slot</option>
                                <option value="10:00:00">10:00 AM - Morning Slot</option>
                                <option value="11:00:00">11:00 AM - Morning Slot</option>
                                <option value="13:30:00">01:30 PM - Afternoon Slot</option>
                                <option value="14:30:00">02:30 PM - Afternoon Slot</option>
                                <option value="15:30:00">03:30 PM - Afternoon Slot</option>
                                <option value="16:30:00">04:30 PM - Late Afternoon</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Branch Selection -->
                        <div>
                            <label class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600 mb-1.5">
                                Clinic Branch
                            </label>
                            <select name="branch_id"
                                class="w-full px-3.5 py-2.5 bg-[#FAF9F5] border border-[#DCD7CC] rounded-none text-sm text-stone-900 focus:bg-white focus:outline-none focus:border-stone-950 transition">
                                <?php foreach ($branches as $branch): ?>
                                    <option value="<?= $branch['id'] ?>">
                                        <?= htmlspecialchars($branch['branch_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Preferred Dentist Selection -->
                        <div>
                            <label class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600 mb-1.5">
                                Preferred Dentist (Optional)
                            </label>
                            <select name="preferred_dentist_id"
                                class="w-full px-3.5 py-2.5 bg-[#FAF9F5] border border-[#DCD7CC] rounded-none text-sm text-stone-900 focus:bg-white focus:outline-none focus:border-stone-950 transition">
                                <option value="">Any Available Attending Dentist</option>
                                <?php foreach ($dentists as $d): ?>
                                    <option value="<?= $d['dentist_id'] ?>">
                                        <?= htmlspecialchars($d['full_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Dental Concern -->
                    <div>
                        <label class="block text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-stone-600 mb-1.5">
                            Dental Concern / Reason for Visit <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="dental_concern" id="inpDentalConcern" rows="3" required
                            placeholder="Please describe what you are experiencing (e.g. Toothache, routine dental cleaning, filling replacement, wisdom tooth extraction, braces consultation)..."
                            class="w-full p-3.5 bg-[#FAF9F5] border border-[#DCD7CC] rounded-none text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:outline-none focus:border-stone-950 transition"></textarea>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-2">
                        <button type="submit"
                            class="w-full py-4 px-6 bg-stone-950 hover:bg-stone-800 text-white font-mono text-xs font-black uppercase tracking-[0.2em] rounded-none shadow-xs transition flex items-center justify-center space-x-2 cursor-pointer">
                            <i data-lucide="check-circle" class="w-4 h-4"></i>
                            <span>Submit Appointment Request</span>
                        </button>
                        <p class="text-center text-[11px] text-stone-500 mt-2.5">
                            No upfront payment required. Our front desk staff will verify clinic availability and contact you directly.
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Clinic Footer (Luxury Monochrome Architectural Layout) -->
    <footer class="bg-stone-950 text-stone-300 border-t border-stone-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-12">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-10 lg:gap-8">

                <!-- Brand & Hours -->
                <div class="sm:col-span-2 lg:col-span-4 space-y-5">
                    <button type="button" onclick="handleBrandClick(event)" title="Return to top"
                        class="inline-flex items-center space-x-3 text-left group cursor-pointer select-none">
                        <img src="<?= BASE_URL ?>/assets/images/logo_mark_white.png" alt="SDC Logo"
                            class="w-9 h-9 object-contain flex-shrink-0 transition-transform duration-300 group-hover:scale-105">
                        <div>
                            <p class="font-serif text-lg font-semibold text-white tracking-tight leading-none">
                                <?= APP_NAME ?>
                            </p>
                            <p class="text-[9px] font-mono uppercase tracking-[0.22em] text-stone-400 mt-1.5">
                                Clinical Dental Care
                            </p>
                        </div>
                    </button>

                    <p class="text-xs sm:text-[13px] text-stone-400 leading-relaxed max-w-sm">
                        Gentle, evidence-based dentistry and modern clinical care across two accessible branches in Zamboanga City.
                    </p>
                </div>

                <!-- Navigation -->
                <div class="lg:col-span-2 space-y-4">
                    <h4 class="text-[10px] font-mono font-bold uppercase tracking-[0.22em] text-stone-400">
                        Navigate
                    </h4>
                    <ul class="space-y-2.5 text-xs">
                        <li><a href="#about" class="text-stone-300 hover:text-white transition">About Us</a></li>
                        <li><a href="#services" class="text-stone-300 hover:text-white transition">Services</a></li>
                        <li><a href="#dentists" class="text-stone-300 hover:text-white transition">Doctors</a></li>
                        <li><a href="#locations" class="text-stone-300 hover:text-white transition">Branches</a></li>
                        <li>
                            <button type="button" onclick="openBookingModal(event)"
                                class="text-stone-300 hover:text-white transition cursor-pointer">
                                Book Appointment
                            </button>
                        </li>
                        <li>
                            <a href="<?= BASE_URL ?>/index.php?page=login"
                                class="inline-flex items-center space-x-1.5 text-stone-400 hover:text-white transition">
                                <i data-lucide="lock" class="w-3 h-3"></i>
                                <span>Staff Portal</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Clinic 1: Downtown Branch -->
                <div class="lg:col-span-3 space-y-3.5">
                    <h4 class="text-[10px] font-mono font-bold uppercase tracking-[0.22em] text-stone-400">
                        01 // Downtown Branch
                    </h4>
                    <p class="text-xs text-stone-200 font-medium leading-relaxed">
                        3/F, Unit 4, Centro Capital Bldg, Campaner St., Zamboanga City
                    </p>
                    <p class="text-[11px] text-stone-400">
                        Fronting Pasonanca Jeep Terminal
                    </p>
                    <div class="pt-1 flex flex-wrap items-center gap-4 text-xs">
                        <a href="tel:09658355595"
                            class="inline-flex items-center space-x-1.5 font-mono font-semibold text-white hover:text-stone-300 transition">
                            <i data-lucide="phone" class="w-3.5 h-3.5 text-stone-400"></i>
                            <span>09658355595</span>
                        </a>
                        <a href="https://www.google.com/maps/search/?api=1&query=Centro+Capital+Bldg+Campaner+St+Zamboanga+City"
                            target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center space-x-1 text-[10px] font-mono uppercase tracking-[0.16em] text-stone-400 hover:text-white transition">
                            <span>Directions</span>
                            <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                        </a>
                    </div>
                </div>

                <!-- Clinic 2: Tugbungan Branch -->
                <div class="lg:col-span-3 space-y-3.5">
                    <h4 class="text-[10px] font-mono font-bold uppercase tracking-[0.22em] text-stone-400">
                        02 // Tugbungan Branch
                    </h4>
                    <p class="text-xs text-stone-200 font-medium leading-relaxed">
                        Corner Tugbungan Rd. and Morning Breeze, Zamboanga City
                    </p>
                    <p class="text-[11px] text-stone-400">
                        Fronting Joan's Pharmacy
                    </p>
                    <div class="pt-1 flex flex-wrap items-center gap-4 text-xs">
                        <a href="tel:09976303973"
                            class="inline-flex items-center space-x-1.5 font-mono font-semibold text-white hover:text-stone-300 transition">
                            <i data-lucide="phone" class="w-3.5 h-3.5 text-stone-400"></i>
                            <span>09976303973</span>
                        </a>
                        <a href="https://www.google.com/maps/search/?api=1&query=Corner+Tugbungan+Rd+Morning+Breeze+Zamboanga+City"
                            target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center space-x-1 text-[10px] font-mono uppercase tracking-[0.16em] text-stone-400 hover:text-white transition">
                            <span>Directions</span>
                            <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                        </a>
                    </div>
                </div>

            </div>

            <!-- Bottom Legal & Back-to-Top Bar -->
            <div class="mt-12 pt-6 border-t border-stone-800/90 flex flex-col sm:flex-row items-center justify-between gap-4 text-[11px] text-stone-500">
                <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</p>
                <div class="flex items-center space-x-6">
                    <span class="font-mono uppercase tracking-[0.18em] text-[10px] text-stone-500">
                        Zamboanga City, PH
                    </span>
                    <button type="button" onclick="handleBrandClick(event)"
                        class="inline-flex items-center space-x-1.5 text-[10px] font-mono font-semibold uppercase tracking-[0.18em] text-stone-400 hover:text-white transition cursor-pointer">
                        <span>Back to top</span>
                        <i data-lucide="arrow-up" class="w-3 h-3"></i>
                    </button>
                </div>
            </div>
        </div>
    </footer>

    <script>
        lucide.createIcons();

        function handleBrandClick(event) {
            if (event) event.preventDefault();

            // Smoothly scroll window to top
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        function toggleMobileLandingMenu(forceOpen) {
            const menu = document.getElementById('mobileLandingMenu');
            if (!menu) return;
            const isHidden = menu.classList.contains('hidden');
            const shouldOpen = (typeof forceOpen === 'boolean') ? forceOpen : isHidden;
            if (shouldOpen) {
                menu.classList.remove('hidden');
            } else {
                menu.classList.add('hidden');
            }
        }

        function openBookingModal(event) {
            if (event) event.preventDefault();
            const modal = document.getElementById('bookingModal');
            const container = document.getElementById('bookingModalContainer');
            if (!modal || !container) return;

            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            requestAnimationFrame(() => {
                modal.classList.remove('opacity-0');
                container.classList.remove('scale-95');
                container.classList.add('scale-100');
            });
        }

        function toggleReturningPatientField(isReturning) {
            const wrap = document.getElementById('returningPatientCodeWrap');
            if (!wrap) return;
            if (isReturning) {
                wrap.classList.remove('hidden');
            } else {
                wrap.classList.add('hidden');
            }
        }

        function closeBookingModal() {
            const modal = document.getElementById('bookingModal');
            const container = document.getElementById('bookingModalContainer');
            if (!modal || !container) return;

            modal.classList.add('opacity-0');
            container.classList.remove('scale-100');
            container.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }, 250);
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const modal = document.getElementById('bookingModal');
                if (modal && !modal.classList.contains('hidden')) {
                    closeBookingModal();
                }
            }
        });

        <?php if (!empty($portalError)): ?>
        document.addEventListener('DOMContentLoaded', () => {
            openBookingModal();
        });
        <?php endif; ?>

        function prefillConcern(serviceName) {
            openBookingModal();
            const el = document.getElementById('inpDentalConcern');
            if (el) {
                el.value = 'Inquiry / Treatment request for: ' + serviceName;
                setTimeout(() => el.focus(), 260);
            }
        }

        // Rotating Hero Headline Word
        (function initRotatingHeroWord() {
            const el = document.getElementById('rotatingHeroWord');
            if (!el) return;
            const words = ['your smile.', 'confidence.', 'lifelong health.', 'gentle care.', 'natural aesthetics.'];
            let idx = 0;
            setInterval(() => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(-6px)';
                setTimeout(() => {
                    idx = (idx + 1) % words.length;
                    el.innerText = words[idx];
                    el.style.transform = 'translateY(6px)';
                    void el.offsetWidth;
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }, 250);
            }, 3200);
        })();

        // Toggle between Pure Suite Photo and Live Google Map in Visit Us Section
        function toggleClinicMedia(clinicNum, mode) {
            const photoPanel = document.getElementById('panelPhotoClinic' + clinicNum);
            const mapPanel = document.getElementById('panelMapClinic' + clinicNum);
            const btnPhoto = document.getElementById('btnPhotoClinic' + clinicNum);
            const btnMap = document.getElementById('btnMapClinic' + clinicNum);
            if (!photoPanel || !mapPanel || !btnPhoto || !btnMap) return;

            if (mode === 'map') {
                photoPanel.classList.add('hidden');
                mapPanel.classList.remove('hidden');
                btnMap.className = 'px-2.5 py-1 text-[9px] font-mono font-bold uppercase tracking-widest bg-stone-950 text-white transition rounded-none';
                btnPhoto.className = 'px-2.5 py-1 text-[9px] font-mono font-bold uppercase tracking-widest bg-white text-stone-600 hover:text-black transition rounded-none';
            } else {
                mapPanel.classList.add('hidden');
                photoPanel.classList.remove('hidden');
                btnPhoto.className = 'px-2.5 py-1 text-[9px] font-mono font-bold uppercase tracking-widest bg-stone-950 text-white transition rounded-none';
                btnMap.className = 'px-2.5 py-1 text-[9px] font-mono font-bold uppercase tracking-widest bg-white text-stone-600 hover:text-black transition rounded-none';
            }
        }

        // Sticky Navbar Scroll Elevation (Solid opaque white, clean border)
        (function initStickyNavShadow() {
            const nav = document.getElementById('mainHeroNav');
            if (!nav) return;
            window.addEventListener('scroll', () => {
                if (window.scrollY > 20) {
                    nav.classList.add('shadow-sm');
                } else {
                    nav.classList.remove('shadow-sm');
                }
            }, { passive: true });
        })();
    </script>
</body>

</html>