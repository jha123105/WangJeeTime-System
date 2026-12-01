<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Employee Portal') — WangjeeTime</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: '#166534',
                        'forest-dark': '#14532d',
                        problue: '#1d4ed8',
                        softbg: '#f3f4f6',
                        charcoal: '#1f2937',
                        alertred: '#dc2626',
                        success: '#16a34a',
                        warning: '#f59e0b',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-softbg text-charcoal min-h-screen flex flex-col lg:flex-row">

    <!-- =================================================================== -->
    <!-- DESKTOP SIDEBAR (Matches Admin Navigation Style)                    -->
    <!-- =================================================================== -->
    <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-white border-r border-gray-200 z-30">
        <!-- Brand Header -->
        <div class="h-16 px-5 bg-forest text-white flex items-center gap-3 shrink-0">
            <div class="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <span class="font-extrabold text-base tracking-tight block leading-none">WangjeeTime</span>
                <span class="text-[10px] text-white/80 block mt-0.5">Employee Portal</span>
            </div>
        </div>

        <!-- 4 Employee Login Options -->
        <nav class="flex-1 px-3 py-4 space-y-1.5">
            <a
                href="{{ route('employee.dashboard') }}"
                class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition
                    {{ request()->routeIs('employee.dashboard') ? 'bg-forest text-white shadow-xs' : 'text-charcoal hover:bg-softbg' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span>My Dashboard</span>
            </a>

            <a
                href="{{ route('employee.schedule') }}"
                class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition
                    {{ request()->routeIs('employee.schedule') ? 'bg-forest text-white shadow-xs' : 'text-charcoal hover:bg-softbg' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span>My Schedule</span>
            </a>

            <a
                href="{{ route('employee.attendance') }}"
                class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition
                    {{ request()->routeIs('employee.attendance') ? 'bg-forest text-white shadow-xs' : 'text-charcoal hover:bg-softbg' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                <span>My Attendance</span>
            </a>
            <a
    href="{{ route('employee.settings') }}"
    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition
        {{ request()->routeIs('employee.settings') ? 'bg-forest text-white shadow-xs' : 'text-charcoal hover:bg-softbg' }}"
>
    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
    </svg>
    <span>Settings</span>
</a>
        </nav>

        <!-- 4. Logout -->
        <div class="p-3 border-t border-gray-200">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-alertred hover:bg-alertred/10 transition cursor-pointer"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- =================================================================== -->
    <!-- MOBILE HEADER & 4-OPTION NAVIGATION BAR                             -->
    <!-- =================================================================== -->
    <header class="lg:hidden bg-forest text-white shadow-sm sticky top-0 z-30">
        <div class="px-4 py-3 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <span class="font-extrabold text-sm tracking-tight block leading-none">WangjeeTime</span>
                    <span class="text-[10px] text-white/80 block mt-0.5">Employee Portal</span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-semibold transition cursor-pointer"
                >
                    Logout
                </button>
            </form>
        </div>

        <!-- Mobile Sub-Navigation Pills -->
        <nav class="bg-white border-b border-gray-200 px-3 py-2 grid grid-cols-3 gap-1.5">
            <a
                href="{{ route('employee.dashboard') }}"
                class="py-2 px-2 rounded-lg text-center text-xs font-semibold transition
                    {{ request()->routeIs('employee.dashboard') ? 'bg-forest text-white shadow-xs' : 'bg-softbg text-charcoal' }}"
            >
                My Dashboard
            </a>
            <a
                href="{{ route('employee.schedule') }}"
                class="py-2 px-2 rounded-lg text-center text-xs font-semibold transition
                    {{ request()->routeIs('employee.schedule') ? 'bg-forest text-white shadow-xs' : 'bg-softbg text-charcoal' }}"
            >
                My Schedule
            </a>
            <a
                href="{{ route('employee.attendance') }}"
                class="py-2 px-2 rounded-lg text-center text-xs font-semibold transition
                    {{ request()->routeIs('employee.attendance') ? 'bg-forest text-white shadow-xs' : 'bg-softbg text-charcoal' }}"
            >
                My Attendance
            </a>
        </nav>
    </header>

    <!-- =================================================================== -->
    <!-- MAIN PAGE CONTENT                                                   -->
    <!-- =================================================================== -->
    <div class="flex-1 lg:pl-64 flex flex-col min-w-0">
        <!-- Desktop Top Header -->
        <header class="hidden lg:flex h-16 bg-white border-b border-gray-200 px-8 items-center justify-between">
            <h1 class="text-lg font-bold text-charcoal">@yield('page-title', 'My Dashboard')</h1>
            <span class="text-xs text-gray-500">{{ now()->format('l, F d, Y') }}</span>
        </header>

        <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-7 space-y-5">
            @yield('content')
        </main>
    </div>

</body>
</html>