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
</head>
<body class="bg-softbg text-charcoal font-sans antialiased" x-data="{ sidebarOpen: false }">

<div class="min-h-screen flex">

    <!-- Mobile Backdrop -->
    <div
        x-show="sidebarOpen"
        x-transition.opacity
        @click="sidebarOpen = false"
        class="fixed inset-0 bg-black/40 z-30 lg:hidden"
        style="display: none;"
    ></div>

    <!-- Sidebar -->
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-gray-200 flex flex-col transform transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-0"
    >
        <!-- Brand Header -->
        <div class="h-16 bg-forest text-white flex items-center justify-between px-5 shrink-0">
            <div class="flex items-center gap-2.5">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                </svg>
                <span class="text-lg font-bold tracking-tight">WangjeeTime</span>
            </div>
            <button @click="sidebarOpen = false" class="lg:hidden text-white/80 hover:text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
            @if(auth()->user()->isAdmin())
                @php
                    $navItems = [
                        ['label' => 'Dashboard', 'route' => 'admin.dashboard'],
                        ['label' => 'Attendance', 'route' => 'admin.attendance'],
                        ['label' => 'Schedules', 'route' => 'admin.schedules'],
                        ['label' => 'Employees', 'route' => 'admin.employees.index'],
                        ['label' => 'Reports', 'route' => 'admin.reports'],
                        ['label' => 'Archives', 'route' => 'admin.archives'],
                        ['label' => 'Settings', 'route' => 'admin.settings'],
                    ];
                @endphp
            @else
                @php
                    $navItems = [
                        ['label' => 'My Dashboard', 'route' => 'employee.dashboard'],
                        ['label' => 'My Schedule', 'route' => 'employee.schedule'],
                        ['label' => 'My Attendance', 'route' => 'employee.attendance'],
                    ];
                @endphp
            @endif

            @foreach($navItems as $item)
                @php $isActive = request()->routeIs($item['route'] . '*'); @endphp
                <a
                    href="{{ route($item['route']) }}"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition
                    {{ $isActive ? 'bg-forest text-white shadow-sm' : 'text-charcoal hover:bg-softbg hover:text-forest' }}"
                >
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <!-- User Profile & Logout Footer -->
        <div class="p-4 border-t border-gray-200">
            <div class="mb-3 px-1">
                <p class="text-sm font-semibold text-charcoal truncate">{{ auth()->user()->name }}</p>
                <p class="text-xs text-gray-500 capitalize">{{ auth()->user()->role }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full flex items-center justify-center gap-2 px-3.5 py-2 rounded-lg text-sm font-medium text-alertred bg-red-50 hover:bg-alertred hover:text-white transition"
                >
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
                <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg text-charcoal hover:bg-softbg">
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