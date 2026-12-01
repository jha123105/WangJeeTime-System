<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — WangjeeTime | Wangjee Agribiotech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: '#166534',
                        'forest-dark': '#14532d',
                        leaf: '#16a34a',
                        soil: '#78350f',
                        problue: '#1d4ed8',
                        softbg: '#f3f4f6',
                        charcoal: '#1f2937',
                        alertred: '#dc2626',
                        success: '#16a34a',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-softbg text-charcoal min-h-screen flex items-center justify-center p-4 sm:p-6">

    <!-- MAIN SPLIT CONTAINER -->
    <div class="w-full max-w-4xl bg-white rounded-3xl shadow-xl border border-gray-200 overflow-hidden grid grid-cols-1 lg:grid-cols-12">

        <!-- =============================================================== -->
        <!-- LEFT BRANDING PANEL (Desktop & Tablet)                          -->
        <!-- =============================================================== -->
        <div class="hidden lg:flex lg:col-span-5 bg-gradient-to-br from-forest-dark via-forest to-emerald-800 text-white p-8 flex-col justify-between relative overflow-hidden">
            <!-- Subtle Background Circles -->
            <div class="absolute -top-16 -right-16 w-56 h-56 rounded-full bg-white/5 pointer-events-none"></div>
            <div class="absolute -bottom-20 -left-16 w-64 h-64 rounded-full bg-amber-400/10 pointer-events-none"></div>

            <!-- Top Logo & System Title -->
            <div class="relative z-10 space-y-6">
                <div class="inline-flex items-center gap-3.5 bg-white/10 backdrop-blur-xs border border-white/15 rounded-2xl p-3 pr-5">
                    <div class="w-14 h-14 rounded-xl bg-white flex items-center justify-center shadow-sm shrink-0">
                        <!-- WJA-Inspired Sprout + Clock SVG -->
                        <svg class="w-11 h-11" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="32" cy="34" r="26" stroke="#166534" stroke-width="2" stroke-dasharray="3 3" opacity="0.35"/>
                            <path d="M32 22C32 14 25 9 18 11C19 17 25 21 32 22Z" fill="#16A34A"/>
                            <path d="M32 22C32 14 39 9 46 11C45 17 39 21 32 22Z" fill="#22C55E"/>
                            <path d="M32 22C29 14 29 7 32 4C35 7 35 14 32 22Z" fill="#15803D"/>
                            <path d="M17 24C22 22 42 22 47 24L45 27C40 25.5 24 25.5 19 27L17 24Z" fill="#92400E"/>
                            <path d="M15 28.5C21 26.8 43 26.8 49 28.5L48 31C42 29.5 22 29.5 16 31L15 28.5Z" fill="#78350F"/>
                            <text x="32" y="42.5" text-anchor="middle" font-family="system-ui, -apple-system, sans-serif" font-weight="900" font-size="13.5" letter-spacing="0.5" fill="#166534">WJA</text>
                            <path d="M16 45.5H48L45.5 52C44.5 54 42.5 55 40 55H24C21.5 55 19.5 54 18.5 52L16 45.5Z" fill="#78350F"/>
                            <path d="M25 46L22 51M32 46V52.5M39 46L42 51M28.5 48.5L26 52.5M35.5 48.5L38 52.5" stroke="#FDE68A" stroke-width="1.3" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div>
                        <span class="font-extrabold text-xl tracking-tight block leading-none">WangjeeTime</span>
                        <span class="text-[11px] text-emerald-200 font-semibold tracking-wider uppercase block mt-1">
                            Wangjee Agribiotech
                        </span>
                    </div>
                </div>

                <h1 class="text-2xl font-extrabold leading-snug">
                    Attendance &amp; Shift Management Portal
                </h1>
            </div>

            <!-- Clean Tagline & Location Footer -->
            <div class="relative z-10 space-y-4">
                <p class="text-sm text-emerald-100/90 leading-relaxed">
                    Simple, accurate attendance and schedule tracking for Wangjee Agribiotech.
                </p>

                <div class="pt-4 border-t border-white/15 text-[11px] text-emerald-200/80">
                    <p class="font-semibold text-white">Wangjee Agribiotech</p>
                    <p>Baguio District, Davao City</p>
                </div>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- RIGHT LOGIN FORM PANEL                                          -->
        <!-- =============================================================== -->
        <div class="lg:col-span-7 p-6 sm:p-10 flex flex-col justify-center">

            <!-- Mobile Logo Header (Visible below lg) -->
            <div class="lg:hidden flex items-center gap-3 mb-6 pb-5 border-b border-gray-100">
                <div class="w-12 h-12 rounded-xl bg-forest/10 border border-forest/20 flex items-center justify-center shrink-0">
                    <svg class="w-9 h-9" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M32 22C32 14 25 9 18 11C19 17 25 21 32 22Z" fill="#16A34A"/>
                        <path d="M32 22C32 14 39 9 46 11C45 17 39 21 32 22Z" fill="#22C55E"/>
                        <path d="M32 22C29 14 29 7 32 4C35 7 35 14 32 22Z" fill="#15803D"/>
                        <path d="M17 24C22 22 42 22 47 24L45 27C40 25.5 24 25.5 19 27L17 24Z" fill="#92400E"/>
                        <path d="M15 28.5C21 26.8 43 26.8 49 28.5L48 31C42 29.5 22 29.5 16 31L15 28.5Z" fill="#78350F"/>
                        <text x="32" y="42.5" text-anchor="middle" font-family="system-ui, -apple-system, sans-serif" font-weight="900" font-size="13.5" letter-spacing="0.5" fill="#166534">WJA</text>
                        <path d="M16 45.5H48L45.5 52C44.5 54 42.5 55 40 55H24C21.5 55 19.5 54 18.5 52L16 45.5Z" fill="#78350F"/>
                        <path d="M25 46L22 51M32 46V52.5M39 46L42 51" stroke="#FDE68A" stroke-width="1.3" stroke-linecap="round"/>
                    </svg>
                </div>
                <div>
                    <span class="font-extrabold text-lg text-forest tracking-tight block leading-none">WangjeeTime</span>
                    <span class="text-[11px] text-gray-500 font-semibold uppercase tracking-wider block mt-1">
                        Wangjee Agribiotech
                    </span>
                </div>
            </div>

            <div class="mb-6">
                <h2 class="text-xl sm:text-2xl font-extrabold text-charcoal">Welcome Back</h2>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    Sign in with your Admin or Employee account to continue.
                </p>
            </div>

            <!-- Status / Validation Alerts -->
            @if(session('status'))
                <div class="mb-4 p-3.5 rounded-xl bg-success/15 border border-success/30 text-forest text-xs sm:text-sm font-semibold">
                    {{ session('status') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-3.5 rounded-xl bg-alertred text-white text-xs sm:text-sm font-semibold">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-3.5 rounded-xl bg-alertred/10 border border-alertred/30 text-alertred text-xs sm:text-sm font-semibold">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- Login Form -->
            <form method="POST" action="{{ Route::has('login.post') ? route('login.post') : route('login') }}" class="space-y-4">
                @csrf

                <!-- Email -->
                <div>
                    <label for="email" class="block text-xs font-bold text-charcoal mb-1.5">
                        Email Address
                    </label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="you@wangjee.com"
                        class="w-full px-4 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                    >
                </div>

                <!-- Password with Show/Hide Toggle -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-bold text-charcoal">
                            Password
                        </label>
                        <button
                            type="button"
                            onclick="document.getElementById('forgot-password-modal').classList.remove('hidden')"
                            class="text-xs font-semibold text-problue hover:underline cursor-pointer"
                        >
                            Forgot Password?
                        </button>
                    </div>

                    <div class="relative">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Enter your password"
                            class="w-full px-4 py-2.5 pr-16 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                        >
                        <button
                            type="button"
                            id="toggle-password-btn"
                            onclick="toggleLoginPassword()"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-500 hover:text-charcoal cursor-pointer"
                        >
                            Show
                        </button>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between pt-0.5">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="remember"
                            class="w-4 h-4 rounded border-gray-300 text-forest focus:ring-forest"
                        >
                        <span class="text-xs text-gray-600 font-medium">Keep me signed in on this device</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button
                        type="submit"
                        class="w-full py-3 px-4 bg-forest hover:bg-forest-dark text-white text-sm font-bold rounded-xl shadow-sm transition cursor-pointer flex items-center justify-center gap-2"
                    >
                        <span>Sign In to WangjeeTime</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </div>
            </form>

            <p class="mt-6 text-center text-[11px] text-gray-400">
                &copy; {{ date('Y') }} Wangjee Agribiotech &bull; WangjeeTime Attendance System
            </p>
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- FORGOT PASSWORD MODAL (ADMIN-ASSISTED LOCAL RESET)                  -->
    <!-- =================================================================== -->
    <div
        id="forgot-password-modal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        onclick="if (event.target === this) this.classList.add('hidden')"
    >
        <div class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-forest/10 text-forest flex items-center justify-center font-bold text-sm">
                        ?
                    </div>
                    <h3 class="text-base font-bold text-charcoal">Forgot Your Password?</h3>
                </div>
                <button
                    type="button"
                    onclick="document.getElementById('forgot-password-modal').classList.add('hidden')"
                    class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer"
                >
                    ✕
                </button>
            </div>

            <div class="space-y-3 text-xs sm:text-sm text-gray-600 leading-relaxed">
                <div class="p-3.5 rounded-xl bg-softbg border border-gray-200">
                    <p class="font-bold text-charcoal mb-1">Employees:</p>
                    <p>
                        Please contact an <strong>Administrator (Owner / Manager)</strong> in person so they can set a temporary password for your account under <strong>Employees &rarr; Edit Details</strong>.
                    </p>
                </div>

                <div class="p-3.5 rounded-xl bg-softbg border border-gray-200">
                    <p class="font-bold text-charcoal mb-1">Admin (Owner / Manager):</p>
                    <p>
                        Ask your co-admin to update your password under <strong>Settings &rarr; Admin Accounts</strong>.
                    </p>
                </div>
            </div>

            <div class="pt-1">
                <button
                    type="button"
                    onclick="document.getElementById('forgot-password-modal').classList.add('hidden')"
                    class="w-full py-2.5 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer"
                >
                    Understood
                </button>
            </div>
        </div>
    </div>

    <script>
        function toggleLoginPassword() {
            const input = document.getElementById('password');
            const btn   = document.getElementById('toggle-password-btn');
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = 'Hide';
            } else {
                input.type = 'password';
                btn.textContent = 'Show';
            }
        }
    </script>

</body>
</html>