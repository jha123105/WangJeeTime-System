<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Hours Worked — WangjeeTime</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-softbg text-charcoal min-h-screen flex flex-col">

    <!-- Top Header -->
    <header class="bg-forest text-white shadow-sm">
        <div class="max-w-3xl mx-auto px-4 py-4 flex items-center justify-between">
            <div>
                <h1 class="text-lg font-extrabold tracking-tight">WangjeeTime</h1>
                <p class="text-xs text-white/80">Wangjee Agribiotech • Employee Portal</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-semibold transition cursor-pointer">
                    Logout
                </button>
            </form>
        </div>
    </header>

    <!-- Main Content: Total Hours Worked (Week & Month) -->
    <main class="flex-1 max-w-3xl w-full mx-auto px-4 py-8 space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Logged in as</p>
            <h2 class="text-xl font-extrabold text-charcoal mt-1">{{ $employee->full_name ?? $user->name }}</h2>
            <p class="text-xs text-gray-500 mt-0.5">{{ $employee->position ?? 'Wangjee Agribiotech Staff' }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Total Hours This Week -->
            <div class="bg-white rounded-2xl shadow-sm border-2 border-forest/30 p-6">
                <span class="px-2.5 py-1 rounded-md bg-success/15 text-forest text-[11px] font-bold uppercase tracking-wider">
                    This Week
                </span>
                <p class="text-4xl font-extrabold text-charcoal mt-4">
                    {{ number_format($weeklyHours, 2) }} <span class="text-base font-semibold text-gray-500">hrs</span>
                </p>
                <p class="text-xs text-gray-500 mt-2">
                    {{ now()->startOfWeek()->format('M d') }} – {{ now()->endOfWeek()->format('M d, Y') }}
                </p>
            </div>

            <!-- Total Hours This Month -->
            <div class="bg-white rounded-2xl shadow-sm border-2 border-problue/30 p-6">
                <span class="px-2.5 py-1 rounded-md bg-problue/10 text-problue text-[11px] font-bold uppercase tracking-wider">
                    This Month
                </span>
                <p class="text-4xl font-extrabold text-charcoal mt-4">
                    {{ number_format($monthlyHours, 2) }} <span class="text-base font-semibold text-gray-500">hrs</span>
                </p>
                <p class="text-xs text-gray-500 mt-2">
                    {{ now()->format('F Y') }}
                </p>
            </div>
        </div>
    </main>

</body>
</html>