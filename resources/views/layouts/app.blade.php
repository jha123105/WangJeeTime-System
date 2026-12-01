<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — WangjeeTime</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: '#2E7D32',
                        'forest-dark': '#1B5E20',
                        problue: '#1565C0',
                        softbg: '#F5F7FA',
                        charcoal: '#333333',
                        success: '#4CAF50',
                        warning: '#FFC107',
                        alertred: '#F44336',
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
        /* Prevent Tailwind space-y-* utilities from pushing fixed full-screen modals down */
        .fixed.inset-0 { margin-top: 0 !important; }
    </style>
</head>
<body class="bg-softbg text-charcoal font-sans antialiased" x-data="{ sidebarOpen: false }">

@php
    $homeRoute = auth()->user()->isAdmin() ? route('admin.dashboard') : route('employee.dashboard');
@endphp

<div class="min-h-screen flex">

    <!-- Mobile Backdrop -->
    <div
        x-show="sidebarOpen"
        x-cloak
        x-transition.opacity
        @click="sidebarOpen = false"
        class="fixed inset-0 bg-black/40 backdrop-blur-xs z-30 lg:hidden"
    ></div>

    <!-- Sidebar -->
    <aside
        :class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen }"
        class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-gray-200 flex flex-col transform -translate-x-full transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-0"
    >
        <!-- Brand Header with WJA Sprout + Clock SVG -->
        <div class="h-16 bg-forest text-white flex items-center justify-between px-4 shrink-0 shadow-xs">
            <a href="{{ $homeRoute }}" class="flex items-center gap-3 min-w-0 group">
                <div class="w-10 h-10 rounded-xl bg-white flex items-center justify-center shadow-sm shrink-0 group-hover:scale-105 transition-transform">
                    <svg class="w-8 h-8" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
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

                <div class="min-w-0 leading-tight">
                    <span class="block text-base font-extrabold tracking-tight text-white truncate">
                        WangjeeTime
                    </span>
                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-emerald-100/90 truncate">
                        Wangjee Agribiotech
                    </span>
                </div>
            </a>

            <button
                type="button"
                @click="sidebarOpen = false"
                aria-label="Close navigation"
                class="lg:hidden p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-forest-dark transition cursor-pointer"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
            @if(auth()->user()->isAdmin())
                @php
                    $navItems = [
                        ['label' => 'Dashboard',  'route' => 'admin.dashboard',       'icon' => 'dashboard'],
                        ['label' => 'Attendance', 'route' => 'admin.attendance',      'icon' => 'attendance'],
                        ['label' => 'Schedules',  'route' => 'admin.schedules',       'icon' => 'schedules'],
                        ['label' => 'Employees',  'route' => 'admin.employees.index', 'icon' => 'employees'],
                        ['label' => 'Reports',    'route' => 'admin.reports',         'icon' => 'reports'],
                        ['label' => 'Archives',   'route' => 'admin.archives',        'icon' => 'archives'],
                        ['label' => 'Settings',   'route' => 'admin.settings',        'icon' => 'settings'],
                    ];
                @endphp
            @else
                @php
                    $navItems = [
                        ['label' => 'My Dashboard',  'route' => 'employee.dashboard',  'icon' => 'dashboard'],
                        ['label' => 'My Schedule',   'route' => 'employee.schedule',   'icon' => 'schedules'],
                        ['label' => 'My Attendance', 'route' => 'employee.attendance', 'icon' => 'attendance'],
                    ];
                    if (\Illuminate\Support\Facades\Route::has('employee.settings')) {
                        $navItems[] = ['label' => 'Settings', 'route' => 'employee.settings', 'icon' => 'settings'];
                    }
                @endphp
            @endif

            @foreach($navItems as $item)
                @php $isActive = request()->routeIs($item['route'] . '*'); @endphp
                <a
                    href="{{ route($item['route']) }}"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition
                    {{ $isActive ? 'bg-forest text-white shadow-sm' : 'text-charcoal hover:bg-softbg hover:text-forest' }}"
                >
                    @switch($item['icon'])
                        @case('dashboard')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-gray-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                            </svg>
                            @break
                        @case('attendance')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-gray-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            @break
                        @case('schedules')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-gray-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            @break
                        @case('employees')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-gray-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            @break
                        @case('reports')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-gray-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            @break
                        @case('archives')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-gray-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                            </svg>
                            @break
                        @case('settings')
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-gray-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            @break
                    @endswitch

                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <!-- User Profile & Logout Footer -->
        <div class="p-4 border-t border-gray-200 bg-softbg/40">
            <div class="flex items-center gap-3 mb-3 px-1">
                <div class="w-9 h-9 rounded-full bg-forest/15 text-forest font-extrabold text-sm flex items-center justify-center shrink-0">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-charcoal truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-gray-500 capitalize">{{ auth()->user()->role }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl text-sm font-semibold text-alertred bg-red-50 hover:bg-alertred hover:text-white transition cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Header Bar -->
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-4 sm:px-6 sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    @click="sidebarOpen = true"
                    aria-label="Open navigation"
                    class="lg:hidden p-2 rounded-lg text-charcoal hover:bg-softbg cursor-pointer"
                >
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h2 class="text-lg font-bold text-charcoal">@yield('page-title', 'Dashboard')</h2>
            </div>

            <div class="text-xs sm:text-sm text-gray-500 font-medium">
                {{ now()->format('l, F j, Y') }}
            </div>
        </header>

        <!-- Page Body -->
        <main class="flex-1 p-4 sm:p-6">
            @yield('content')
        </main>
    </div>

</div>

</body>
</html>