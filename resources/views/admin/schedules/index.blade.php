@extends('layouts.app')

@section('title', 'Schedules')
@section('page-title', 'Daily & Weekly Schedule Board')

@section('content')
@php
    $search              = $search ?? trim((string) request()->get('search', ''));
    $daysOfWeek          = $daysOfWeek ?? ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $allEmployees        = $allEmployees ?? $employees;
    $todayName           = $todayName ?? now()->format('l');
    $tomorrowName        = now()->addDay()->format('l');
    $todayScheduledCount = $todayScheduledCount ?? 0;
    $allIds              = $allEmployees->pluck('id')->map(fn ($id) => (string) $id)->values()->all();

    $weekStart = now()->startOfWeek(\Carbon\Carbon::MONDAY);
    $weekDaysMeta = $weekDaysMeta ?? collect($daysOfWeek)->map(function ($day, $idx) use ($weekStart) {
        $date = $weekStart->copy()->addDays($idx);
        return [
            'name'        => $day,
            'short'       => substr($day, 0, 3),
            'date_label'  => $date->format('M d'),
            'is_today'    => $date->isToday(),
            'is_tomorrow' => $date->isTomorrow(),
            'is_sunday'   => $day === 'Sunday',
        ];
    })->values()->all();

    $schedulesIndexUrl = \Illuminate\Support\Facades\Route::has('admin.schedules.index')
        ? route('admin.schedules.index')
        : (\Illuminate\Support\Facades\Route::has('admin.schedules') ? route('admin.schedules') : url('/admin/schedules'));

    $schedulesStoreUrl = \Illuminate\Support\Facades\Route::has('admin.schedules.store')
        ? route('admin.schedules.store')
        : url('/admin/schedules');

    $schedulesCopyUrl = \Illuminate\Support\Facades\Route::has('admin.schedules.copy')
        ? route('admin.schedules.copy')
        : url('/admin/schedules/copy');
@endphp

<div x-data="dailyScheduleBoard({
    allIds: {{ \Illuminate\Support\Js::from($allIds) }},
    todayName: '{{ $todayName }}',
    tomorrowName: '{{ $tomorrowName }}'
})" class="space-y-5">

    <!-- Flash Banners -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-success text-white shadow-sm flex items-center gap-3">
            <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span class="font-semibold text-sm sm:text-base">{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-alertred text-white shadow-sm flex items-center gap-3">
            <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A2 2 0 004.62 19.5h14.76a2 2 0 001.73-2.82l-7.4-12.82a2 2 0 00-3.42 0z"/>
            </svg>
            <span class="font-semibold text-sm sm:text-base">{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-alertred text-white shadow-sm">
            <ul class="list-disc list-inside text-xs sm:text-sm space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- =================================================================== -->
    <!-- CONTEXT BANNER: OPERATING HOURS & TODAY'S DISPATCH SUMMARY          -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <div class="px-3.5 py-2 rounded-xl bg-forest/10 border border-forest/20">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-forest">On Duty Today ({{ $todayName }})</span>
                <span class="text-sm sm:text-base font-extrabold text-charcoal">
                    {{ $todayScheduledCount }} <span class="text-xs font-semibold text-gray-500">/ {{ $allEmployees->count() }} Active Staff</span>
                </span>
            </div>

            <div class="px-3.5 py-2 rounded-xl bg-softbg border border-gray-200">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Standard Operations</span>
                <span class="text-xs sm:text-sm font-bold text-charcoal">Mon–Sat &bull; 7:00 AM – 4:30 PM</span>
            </div>
        </div>

        <p class="text-xs text-gray-500">
            <strong class="text-charcoal">Tip:</strong> Click any day cell in the grid below to quickly assign, edit, or set a Rest Day.
        </p>
    </div>

    <!-- =================================================================== -->
    <!-- SEARCH & FLEXIBLE DAILY DISPATCH TOOLBAR                            -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">

        <!-- Search Form -->
        <form method="GET" action="{{ $schedulesIndexUrl }}" class="flex items-center gap-2 w-full xl:w-auto">
            <div class="relative flex-1 sm:w-72">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Filter employee or role..."
                    class="w-full px-3.5 py-2 pr-8 bg-softbg border border-gray-300 rounded-xl text-xs sm:text-sm text-charcoal focus:outline-none focus:border-problue"
                >
                @if($search !== '')
                    <a
                        href="{{ $schedulesIndexUrl }}"
                        title="Clear search"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-charcoal text-xs font-bold"
                    >
                        ✕
                    </a>
                @endif
            </div>
            <button
                type="submit"
                class="px-3.5 py-2 bg-softbg hover:bg-gray-200 border border-gray-300 text-charcoal text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer shrink-0"
            >
                Search
            </button>
        </form>

        <!-- Dispatch & Roster Actions -->
        <div class="flex flex-wrap items-center gap-2.5">
            <!-- Primary: Set Daily Roster -->
            <button
                type="button"
                @click="openDispatchModal([todayName])"
                class="flex-1 sm:flex-initial justify-center px-4 py-2.5 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition cursor-pointer inline-flex items-center gap-1.5"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Set Daily Roster</span>
            </button>

            <!-- Copy Day Roster -->
            <button
                type="button"
                @click="openCopyDayModal()"
                class="flex-1 sm:flex-initial justify-center px-3.5 py-2.5 bg-softbg hover:bg-gray-200 border border-gray-300 text-charcoal text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer inline-flex items-center gap-1.5"
            >
                <svg class="w-4 h-4 text-problue" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                </svg>
                <span>Copy Day</span>
            </button>

            <!-- Clear Week -->
            <button
                type="button"
                @click="openClearModal(null, 'All Employees')"
                class="px-3.5 py-2.5 bg-softbg hover:bg-alertred/10 border border-gray-300 hover:border-alertred/30 text-gray-600 hover:text-alertred text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer inline-flex items-center gap-1.5"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                <span>Clear Week</span>
            </button>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- INTERACTIVE WEEKLY DISPATCH GRID (CLICK ANY CELL TO EDIT)           -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-visible">

        <!-- MOBILE VIEW: STACKED EMPLOYEE CARDS WITH TAPPABLE DAY TILES -->
        <div class="lg:hidden divide-y divide-gray-200">
            @forelse($employees as $emp)
                @php
                    $empSchedules = $emp->schedules->keyBy(fn ($s) => strtolower($s->day_of_week));
                    $weekPayload = [];
                    foreach ($daysOfWeek as $d) {
                        $s = $empSchedules->get(strtolower($d));
                        $weekPayload[$d] = [
                            'active'     => (bool) $s,
                            'start_time' => $s ? \Carbon\Carbon::parse($s->start_time)->format('H:i') : '07:00',
                            'end_time'   => $s ? \Carbon\Carbon::parse($s->end_time)->format('H:i') : '16:30',
                        ];
                    }
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-sm text-charcoal truncate">{{ $emp->full_name }}</p>
                            <p class="text-xs text-gray-500">{{ $emp->position }}</p>
                        </div>

                        <!-- Horizontal 3-Dots Dropdown -->
                        <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative shrink-0">
                            <button
                                type="button"
                                @click="open = !open"
                                aria-label="Employee schedule actions"
                                class="p-2 rounded-lg text-gray-500 hover:text-charcoal hover:bg-gray-100 transition cursor-pointer"
                            >
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                </svg>
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                @click.outside="open = false"
                                class="absolute right-0 z-40 w-52 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                       {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5' : 'top-full mt-1.5' }}"
                            >
                                <button
                                    type="button"
                                    @click="open = false; openEmployeeWeekModal({
                                        employee_id: '{{ $emp->id }}',
                                        employee_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                        grace_period_minutes: {{ (int) ($emp->schedules->first()?->grace_period_minutes ?? 15) }},
                                        week: {{ \Illuminate\Support\Js::from($weekPayload) }}
                                    })"
                                    class="w-full px-3.5 py-2 text-xs font-semibold text-charcoal hover:bg-softbg flex items-center gap-2 cursor-pointer"
                                >
                                    <span>Edit Full Week (Mon–Sun)</span>
                                </button>
                                <button
                                    type="button"
                                    @click="open = false; openCopyEmployeeModal('{{ $emp->id }}')"
                                    class="w-full px-3.5 py-2 text-xs font-semibold text-problue hover:bg-softbg flex items-center gap-2 cursor-pointer"
                                >
                                    <span>Copy Week to Coworkers</span>
                                </button>
                                <div class="my-1 border-t border-gray-100"></div>
                                <button
                                    type="button"
                                    @click="open = false; openClearModal('{{ $emp->id }}', {{ \Illuminate\Support\Js::from($emp->full_name) }})"
                                    class="w-full px-3.5 py-2 text-xs font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2 cursor-pointer"
                                >
                                    <span>Clear Employee Shifts</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Tappable Day Tiles -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach($weekDaysMeta as $meta)
                            @php
                                $day  = $meta['name'];
                                $slot = $empSchedules->get(strtolower($day));
                            @endphp
                            <button
                                type="button"
                                @click="openCellModal({
                                    employee_id: '{{ $emp->id }}',
                                    employee_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                    day_of_week: '{{ $day }}',
                                    date_label: '{{ $meta['date_label'] }}',
                                    has_shift: {{ $slot ? 'true' : 'false' }},
                                    start_time: '{{ $slot ? \Carbon\Carbon::parse($slot->start_time)->format('H:i') : '07:00' }}',
                                    end_time: '{{ $slot ? \Carbon\Carbon::parse($slot->end_time)->format('H:i') : '16:30' }}',
                                    grace_period_minutes: {{ (int) ($slot?->grace_period_minutes ?? 15) }}
                                })"
                                class="p-2.5 rounded-xl border text-left transition cursor-pointer
                                    {{ $slot
                                        ? ($meta['is_today'] ? 'bg-forest text-white border-forest shadow-xs' : 'bg-success/10 border-forest/25 hover:border-forest')
                                        : ($meta['is_today'] ? 'bg-forest/5 border-forest/40 border-dashed' : 'bg-softbg border-gray-200/80 hover:border-gray-400') }}"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-extrabold uppercase {{ ($slot && $meta['is_today']) ? 'text-white/90' : ($meta['is_today'] ? 'text-forest' : 'text-gray-500') }}">
                                        {{ $meta['short'] }} &bull; {{ $meta['date_label'] }}
                                    </span>
                                    @if($meta['is_today'])
                                        <span class="text-[9px] font-bold uppercase px-1.5 py-0.2 rounded {{ $slot ? 'bg-white/20 text-white' : 'bg-forest text-white' }}">
                                            Today
                                        </span>
                                    @endif
                                </div>

                                @if($slot)
                                    <p class="font-mono text-[11px] font-bold mt-1 {{ $meta['is_today'] ? 'text-white' : 'text-forest' }}">
                                        {{ \Carbon\Carbon::parse($slot->start_time)->format('g:iA') }}–{{ \Carbon\Carbon::parse($slot->end_time)->format('g:iA') }}
                                    </p>
                                @else
                                    <p class="text-[11px] font-medium mt-1 {{ $meta['is_today'] ? 'text-forest' : 'text-gray-400' }}">
                                        {{ $meta['is_sunday'] ? 'Closed / Rest' : '+ Set Shift' }}
                                    </p>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-gray-500">
                    No active employees found.
                </div>
            @endforelse
        </div>

        <!-- DESKTOP VIEW: INTERACTIVE ROSTER MATRIX -->
        <div class="hidden lg:block overflow-visible">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs text-charcoal">
                        <th class="px-4 py-3 font-extrabold uppercase tracking-wider">Employee</th>
                        @foreach($weekDaysMeta as $meta)
                            <th class="px-2 py-3 text-center {{ $meta['is_today'] ? 'bg-forest/10 border-x border-forest/20' : ($meta['is_sunday'] ? 'bg-gray-100/70' : '') }}">
                                <div class="flex flex-col items-center">
                                    <span class="font-extrabold uppercase tracking-wider {{ $meta['is_today'] ? 'text-forest' : 'text-charcoal' }}">
                                        {{ $meta['short'] }}
                                        @if($meta['is_today'])
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-forest text-white text-[9px]">TODAY</span>
                                        @endif
                                    </span>
                                    <span class="text-[11px] font-medium {{ $meta['is_today'] ? 'text-forest' : 'text-gray-400' }}">
                                        {{ $meta['date_label'] }}
                                    </span>
                                </div>
                            </th>
                        @endforeach
                        <th class="px-4 py-3 text-right font-extrabold uppercase tracking-wider w-14">More</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($employees as $emp)
                        @php
                            $empSchedules = $emp->schedules->keyBy(fn ($s) => strtolower($s->day_of_week));
                            $weekPayload = [];
                            foreach ($daysOfWeek as $d) {
                                $s = $empSchedules->get(strtolower($d));
                                $weekPayload[$d] = [
                                    'active'     => (bool) $s,
                                    'start_time' => $s ? \Carbon\Carbon::parse($s->start_time)->format('H:i') : '07:00',
                                    'end_time'   => $s ? \Carbon\Carbon::parse($s->end_time)->format('H:i') : '16:30',
                                ];
                            }
                        @endphp
                        <tr class="hover:bg-softbg/40 transition">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <p class="font-bold text-charcoal">{{ $emp->full_name }}</p>
                                <p class="text-xs text-gray-500">{{ $emp->position }}</p>
                            </td>

                            @foreach($weekDaysMeta as $meta)
                                @php
                                    $day  = $meta['name'];
                                    $slot = $empSchedules->get(strtolower($day));
                                @endphp
                                <td class="px-1.5 py-2.5 text-center align-middle {{ $meta['is_today'] ? 'bg-forest/5 border-x border-forest/15' : ($meta['is_sunday'] ? 'bg-gray-50/70' : '') }}">
                                    <button
                                        type="button"
                                        @click="openCellModal({
                                            employee_id: '{{ $emp->id }}',
                                            employee_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                            day_of_week: '{{ $day }}',
                                            date_label: '{{ $meta['date_label'] }}',
                                            has_shift: {{ $slot ? 'true' : 'false' }},
                                            start_time: '{{ $slot ? \Carbon\Carbon::parse($slot->start_time)->format('H:i') : '07:00' }}',
                                            end_time: '{{ $slot ? \Carbon\Carbon::parse($slot->end_time)->format('H:i') : '16:30' }}',
                                            grace_period_minutes: {{ (int) ($slot?->grace_period_minutes ?? 15) }}
                                        })"
                                        title="Click to edit {{ $emp->full_name }}'s {{ $day }} shift"
                                        class="group w-full py-1.5 px-2 rounded-xl border transition cursor-pointer inline-flex items-center justify-center
                                            {{ $slot
                                                ? ($meta['is_today']
                                                    ? 'bg-forest hover:bg-forest-dark text-white border-forest font-mono text-[11px] font-bold shadow-xs'
                                                    : 'bg-success/10 hover:bg-success/20 text-forest border-forest/25 font-mono text-[11px] font-bold')
                                                : 'bg-transparent hover:bg-white border-transparent hover:border-gray-300 text-gray-300 hover:text-charcoal text-xs' }}"
                                    >
                                        @if($slot)
                                            <span>
                                                {{ \Carbon\Carbon::parse($slot->start_time)->format('g:iA') }}–{{ \Carbon\Carbon::parse($slot->end_time)->format('g:iA') }}
                                            </span>
                                        @else
                                            <span class="group-hover:hidden">&mdash;</span>
                                            <span class="hidden group-hover:inline text-[11px] font-semibold text-problue">+ Shift</span>
                                        @endif
                                    </button>
                                </td>
                            @endforeach

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative inline-block text-left">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        aria-label="Employee schedule actions"
                                        class="p-2 rounded-lg text-gray-500 hover:text-charcoal hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-forest/30 transition cursor-pointer"
                                    >
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                        </svg>
                                    </button>

                                    <div
                                        x-show="open"
                                        x-cloak
                                        @click.outside="open = false"
                                        class="absolute right-0 z-40 w-52 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                               {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }}"
                                    >
                                        <button
                                            type="button"
                                            @click="open = false; openEmployeeWeekModal({
                                                employee_id: '{{ $emp->id }}',
                                                employee_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                                grace_period_minutes: {{ (int) ($emp->schedules->first()?->grace_period_minutes ?? 15) }},
                                                week: {{ \Illuminate\Support\Js::from($weekPayload) }}
                                            })"
                                            class="w-full px-3.5 py-2 text-xs font-semibold text-charcoal hover:bg-softbg flex items-center gap-2.5 cursor-pointer"
                                        >
                                            <svg class="w-4 h-4 text-forest" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span>Edit Full Week (Mon–Sun)</span>
                                        </button>

                                        <button
                                            type="button"
                                            @click="open = false; openCopyEmployeeModal('{{ $emp->id }}')"
                                            class="w-full px-3.5 py-2 text-xs font-semibold text-problue hover:bg-softbg flex items-center gap-2.5 cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                            </svg>
                                            <span>Copy Week to Coworkers</span>
                                        </button>

                                        <div class="my-1 border-t border-gray-100"></div>

                                        <button
                                            type="button"
                                            @click="open = false; openClearModal('{{ $emp->id }}', {{ \Illuminate\Support\Js::from($emp->full_name) }})"
                                            class="w-full px-3.5 py-2 text-xs font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                            <span>Clear Employee Shifts</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-10 text-center text-gray-500">
                                No active employees found. Add employees first before scheduling shifts.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 1: QUICK CELL EDITOR (CLICK ANY DAY CELL IN THE GRID)         -->
    <!-- =================================================================== -->
    <div
        x-show="cellModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
        @keydown.escape.window="cellModal.open = false"
    >
        <div
            @click.outside="cellModal.open = false"
            class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-md p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-start justify-between border-b border-gray-100 pb-3">
                <div>
                    <span class="inline-block px-2 py-0.5 rounded bg-forest/10 text-forest text-[10px] font-bold uppercase tracking-wider"
                          x-text="cellModal.day_of_week + ' • ' + cellModal.date_label"></span>
                    <h3 class="text-base font-extrabold text-charcoal mt-1" x-text="cellModal.employee_name"></h3>
                </div>
                <button type="button" @click="cellModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <!-- 1-Click Wangjee Agribiotech Shift Presets -->
            <div>
                <span class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Quick Shift Presets</span>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <button
                        type="button"
                        @click="cellModal.start_time = '07:00'; cellModal.end_time = '16:30'"
                        :class="cellModal.start_time === '07:00' && cellModal.end_time === '16:30' ? 'border-forest bg-forest/10 text-forest' : 'border-gray-200 bg-softbg text-charcoal hover:border-gray-300'"
                        class="p-2 rounded-xl border text-left transition cursor-pointer"
                    >
                        <span class="block text-[11px] font-extrabold">Full Shift</span>
                        <span class="block font-mono text-[10px] mt-0.5">7:00 AM–4:30 PM</span>
                    </button>

                    <button
                        type="button"
                        @click="cellModal.start_time = '07:00'; cellModal.end_time = '12:00'"
                        :class="cellModal.start_time === '07:00' && cellModal.end_time === '12:00' ? 'border-forest bg-forest/10 text-forest' : 'border-gray-200 bg-softbg text-charcoal hover:border-gray-300'"
                        class="p-2 rounded-xl border text-left transition cursor-pointer"
                    >
                        <span class="block text-[11px] font-extrabold">Morning Half</span>
                        <span class="block font-mono text-[10px] mt-0.5">7:00 AM–12:00 PM</span>
                    </button>

                    <button
                        type="button"
                        @click="cellModal.start_time = '13:00'; cellModal.end_time = '16:30'"
                        :class="cellModal.start_time === '13:00' && cellModal.end_time === '16:30' ? 'border-forest bg-forest/10 text-forest' : 'border-gray-200 bg-softbg text-charcoal hover:border-gray-300'"
                        class="p-2 rounded-xl border text-left transition cursor-pointer"
                    >
                        <span class="block text-[11px] font-extrabold">Afternoon Half</span>
                        <span class="block font-mono text-[10px] mt-0.5">1:00 PM–4:30 PM</span>
                    </button>
                </div>
            </div>

            <form method="POST" action="{{ $schedulesStoreUrl }}" class="space-y-4">
                @csrf
                <input type="hidden" name="mode" value="single_cell">
                <input type="hidden" name="employee_id" :value="cellModal.employee_id">
                <input type="hidden" name="day_of_week" :value="cellModal.day_of_week">

                <div class="grid grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-xs font-bold text-charcoal mb-1">Start *</label>
                        <input
                            type="time"
                            name="start_time"
                            x-model="cellModal.start_time"
                            required
                            class="w-full px-2.5 py-2 bg-softbg border border-gray-300 rounded-xl text-xs sm:text-sm text-charcoal"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-charcoal mb-1">End *</label>
                        <input
                            type="time"
                            name="end_time"
                            x-model="cellModal.end_time"
                            required
                            class="w-full px-2.5 py-2 bg-softbg border border-gray-300 rounded-xl text-xs sm:text-sm text-charcoal"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-charcoal mb-1">Grace (m)</label>
                        <input
                            type="number"
                            name="grace_period_minutes"
                            x-model="cellModal.grace_period_minutes"
                            min="0"
                            max="120"
                            class="w-full px-2.5 py-2 bg-softbg border border-gray-300 rounded-xl text-xs sm:text-sm text-charcoal"
                        >
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-gray-100">
                    <!-- Set as Rest Day Button -->
                    <button
                        x-show="cellModal.has_shift"
                        type="submit"
                        name="is_rest"
                        value="1"
                        class="px-3.5 py-2 bg-alertred/10 hover:bg-alertred/20 text-alertred text-xs font-bold rounded-xl transition cursor-pointer"
                    >
                        Set as Rest Day
                    </button>
                    <span x-show="!cellModal.has_shift"></span>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="cellModal.open = false"
                            class="px-3.5 py-2 bg-softbg hover:bg-gray-200 text-charcoal text-xs font-semibold rounded-xl transition cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 bg-forest hover:bg-forest-dark text-white text-xs font-bold rounded-xl shadow-sm transition cursor-pointer"
                        >
                            Save Shift
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 2: SET DAILY ROSTER (FLEXIBLE DAILY DISPATCH)                 -->
    <!-- =================================================================== -->
    <div
        x-show="dispatchModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="dispatchModal.open = false"
    >
        <div
            @click.outside="dispatchModal.open = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-xl max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-charcoal">Set Daily Roster</h3>
                    <p class="text-xs text-gray-500">Dispatch staff for Today, Tomorrow, or selected operating days.</p>
                </div>
                <button type="button" @click="dispatchModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <form method="POST" action="{{ $schedulesStoreUrl }}" class="space-y-4">
                @csrf
                <input type="hidden" name="mode" value="daily_dispatch">

                <!-- Step 1: Select Day(s) with Today / Tomorrow Quick Chips -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label class="text-xs font-bold text-charcoal">1. Select Dispatch Day(s) *</label>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                            <button
                                type="button"
                                @click="dispatchModal.selectedDays = [todayName]"
                                class="px-2 py-0.5 rounded bg-forest/10 hover:bg-forest/20 text-forest font-bold cursor-pointer"
                            >
                                Today ({{ substr($todayName, 0, 3) }})
                            </button>
                            <button
                                type="button"
                                @click="dispatchModal.selectedDays = [tomorrowName]"
                                class="px-2 py-0.5 rounded bg-problue/10 hover:bg-problue/20 text-problue font-bold cursor-pointer"
                            >
                                Tomorrow ({{ substr($tomorrowName, 0, 3) }})
                            </button>
                            <button
                                type="button"
                                @click="dispatchModal.selectedDays = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday']"
                                class="px-2 py-0.5 rounded bg-softbg hover:bg-gray-200 text-charcoal cursor-pointer"
                            >
                                Mon–Sat
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-4 sm:grid-cols-7 gap-2">
                        @foreach($daysOfWeek as $day)
                            <label class="cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    name="days[]"
                                    value="{{ $day }}"
                                    x-model="dispatchModal.selectedDays"
                                    class="sr-only peer"
                                >
                                <div class="py-2 px-1 text-center rounded-xl border border-gray-200 bg-softbg text-xs font-bold text-charcoal peer-checked:bg-forest peer-checked:text-white peer-checked:border-forest transition">
                                    {{ substr($day, 0, 3) }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Step 2: Shift Preset & Hours -->
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-bold text-charcoal">2. Shift Hours *</label>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                            <button
                                type="button"
                                @click="dispatchModal.start_time = '07:00'; dispatchModal.end_time = '16:30'"
                                class="px-2.5 py-1 rounded-lg bg-forest/10 hover:bg-forest/20 text-forest font-bold cursor-pointer"
                            >
                                7:00 AM – 4:30 PM
                            </button>
                            <button
                                type="button"
                                @click="dispatchModal.start_time = '07:00'; dispatchModal.end_time = '12:00'"
                                class="px-2.5 py-1 rounded-lg bg-softbg hover:bg-gray-200 text-charcoal cursor-pointer"
                            >
                                7:00 AM – 12:00 PM
                            </button>
                            <button
                                type="button"
                                @click="dispatchModal.start_time = '13:00'; dispatchModal.end_time = '16:30'"
                                class="px-2.5 py-1 rounded-lg bg-softbg hover:bg-gray-200 text-charcoal cursor-pointer"
                            >
                                1:00 PM – 4:30 PM
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-500 mb-1">Start Time</label>
                            <input
                                type="time"
                                name="start_time"
                                x-model="dispatchModal.start_time"
                                required
                                class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                            >
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-gray-500 mb-1">End Time</label>
                            <input
                                type="time"
                                name="end_time"
                                x-model="dispatchModal.end_time"
                                required
                                class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                            >
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-gray-500 mb-1">Grace Period (mins)</label>
                            <input
                                type="number"
                                name="grace_period_minutes"
                                x-model="dispatchModal.grace_period_minutes"
                                min="0"
                                max="120"
                                class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                            >
                        </div>
                    </div>
                </div>

                <!-- Step 3: Check Employees Reporting for Duty -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label class="text-xs font-bold text-charcoal">
                            3. Select Staff Reporting for Duty *
                            <span class="ml-1.5 px-2 py-0.5 rounded-full bg-forest/10 text-forest text-[11px]" x-text="dispatchModal.selectedEmployees.length + ' selected'"></span>
                        </label>
                        <div class="flex items-center gap-2 text-[11px] font-semibold">
                            <button type="button" @click="dispatchModal.selectedEmployees = [...allIds]" class="text-problue hover:underline cursor-pointer">
                                Select All
                            </button>
                            <span class="text-gray-300">|</span>
                            <button type="button" @click="dispatchModal.selectedEmployees = []" class="text-gray-500 hover:text-charcoal cursor-pointer">
                                Clear
                            </button>
                        </div>
                    </div>

                    <input
                        type="text"
                        x-model="dispatchModal.empFilter"
                        placeholder="Search employee name or role..."
                        class="w-full px-3 py-1.5 mb-2 bg-softbg border border-gray-200 rounded-lg text-xs text-charcoal focus:outline-none focus:border-problue"
                    >

                    <div class="max-h-40 overflow-y-auto border border-gray-200 rounded-xl divide-y divide-gray-100 bg-softbg/40">
                        @foreach($allEmployees as $emp)
                            <label
                                x-show="matchesFilter({{ \Illuminate\Support\Js::from($emp->full_name . ' ' . $emp->position) }}, dispatchModal.empFilter)"
                                class="flex items-center justify-between px-3.5 py-2 hover:bg-softbg cursor-pointer select-none"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <input
                                        type="checkbox"
                                        name="employee_ids[]"
                                        value="{{ $emp->id }}"
                                        x-model="dispatchModal.selectedEmployees"
                                        class="w-4 h-4 rounded border-gray-300 text-forest focus:ring-forest"
                                    >
                                    <span class="text-xs font-semibold text-charcoal truncate">{{ $emp->full_name }}</span>
                                </div>
                                <span class="text-[11px] text-gray-400 shrink-0 ml-2">{{ $emp->position }}</span>
                            </label>
                        @endforeach
                    </div>

                    <label class="flex items-center gap-2 mt-2.5 text-xs text-gray-600 cursor-pointer select-none">
                        <input type="checkbox" name="replace_unselected" value="1" class="rounded border-gray-300 text-forest focus:ring-forest">
                        <span>Set unchecked employees to <strong>Rest Day</strong> on the selected day(s)</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button
                        type="button"
                        @click="dispatchModal.open = false"
                        class="px-4 py-2 bg-softbg hover:bg-gray-200 text-charcoal text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Apply Daily Roster
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 3: COPY DAY ROSTER (REPEAT YESTERDAY / TODAY'S CREW)          -->
    <!-- =================================================================== -->
    <div
        x-show="copyDayModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="copyDayModal.open = false"
    >
        <div
            @click.outside="copyDayModal.open = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-charcoal">Copy Day Roster</h3>
                    <p class="text-xs text-gray-500">Duplicate one day's active staff lineup onto other day(s).</p>
                </div>
                <button type="button" @click="copyDayModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <form method="POST" action="{{ $schedulesCopyUrl }}" class="space-y-4">
                @csrf
                <input type="hidden" name="copy_mode" value="day">

                <div>
                    <label class="block text-xs font-bold text-charcoal mb-1.5">1. Copy Roster From (Source Day) *</label>
                    <select
                        name="source_day"
                        x-model="copyDayModal.sourceDay"
                        @change="copyDayModal.targetDays = copyDayModal.targetDays.filter(d => d !== copyDayModal.sourceDay)"
                        required
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                    >
                        @foreach($daysOfWeek as $day)
                            <option value="{{ $day }}">{{ $day }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-charcoal mb-1.5">2. Paste Roster Onto (Target Day/s) *</label>
                    <div class="grid grid-cols-4 sm:grid-cols-7 gap-2">
                        @foreach($daysOfWeek as $day)
                            <label class="cursor-pointer select-none" :class="copyDayModal.sourceDay === '{{ $day }}' ? 'opacity-40 pointer-events-none' : ''">
                                <input
                                    type="checkbox"
                                    name="target_days[]"
                                    value="{{ $day }}"
                                    x-model="copyDayModal.targetDays"
                                    :disabled="copyDayModal.sourceDay === '{{ $day }}'"
                                    class="sr-only peer"
                                >
                                <div class="py-2 px-1 text-center rounded-xl border border-gray-200 bg-softbg text-xs font-bold text-charcoal peer-checked:bg-problue peer-checked:text-white peer-checked:border-problue transition">
                                    {{ substr($day, 0, 3) }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button
                        type="button"
                        @click="copyDayModal.open = false"
                        class="px-4 py-2 bg-softbg hover:bg-gray-200 text-charcoal text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Copy Day Roster
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 4: PER-EMPLOYEE FULL WEEK EDITOR (PRE-LOADED MON–SUN)         -->
    <!-- =================================================================== -->
    <div
        x-show="empWeekModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="empWeekModal.open = false"
    >
        <div
            @click.outside="empWeekModal.open = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-xl max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-forest">Individual Weekly Roster</span>
                    <h3 class="text-base font-extrabold text-charcoal" x-text="empWeekModal.employee_name"></h3>
                </div>
                <button type="button" @click="empWeekModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 bg-softbg p-2.5 rounded-xl border border-gray-200 text-xs">
                <span class="font-semibold text-gray-600">Quick Fill:</span>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        type="button"
                        @click="applyPresetToEmpWeek(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'], '07:00', '16:30')"
                        class="px-2.5 py-1 rounded-lg bg-forest text-white font-bold cursor-pointer"
                    >
                        Mon–Sat (7:00 AM–4:30 PM)
                    </button>
                    <button
                        type="button"
                        @click="applyPresetToEmpWeek([], '07:00', '16:30')"
                        class="px-2.5 py-1 rounded-lg bg-white border border-gray-300 text-gray-600 font-semibold cursor-pointer"
                    >
                        Set All Rest
                    </button>
                </div>
            </div>

            <form method="POST" action="{{ $schedulesStoreUrl }}" class="space-y-3">
                @csrf
                <input type="hidden" name="mode" value="employee_week">
                <input type="hidden" name="employee_id" :value="empWeekModal.employee_id">

                <div class="divide-y divide-gray-100 border border-gray-200 rounded-xl overflow-hidden">
                    @foreach($daysOfWeek as $day)
                        <div class="p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-white">
                            <label class="flex items-center gap-2.5 cursor-pointer select-none min-w-[120px]">
                                <input
                                    type="checkbox"
                                    name="week[{{ $day }}][active]"
                                    value="1"
                                    x-model="empWeekModal.week['{{ $day }}'].active"
                                    class="w-4 h-4 rounded border-gray-300 text-forest focus:ring-forest"
                                >
                                <span class="text-xs font-extrabold text-charcoal">{{ $day }}</span>
                            </label>

                            <div x-show="empWeekModal.week['{{ $day }}'].active" class="flex items-center gap-2">
                                <input
                                    type="time"
                                    name="week[{{ $day }}][start_time]"
                                    x-model="empWeekModal.week['{{ $day }}'].start_time"
                                    class="px-2.5 py-1.5 bg-softbg border border-gray-300 rounded-lg text-xs text-charcoal"
                                >
                                <span class="text-xs text-gray-400">to</span>
                                <input
                                    type="time"
                                    name="week[{{ $day }}][end_time]"
                                    x-model="empWeekModal.week['{{ $day }}'].end_time"
                                    class="px-2.5 py-1.5 bg-softbg border border-gray-300 rounded-lg text-xs text-charcoal"
                                >
                            </div>

                            <div x-show="!empWeekModal.week['{{ $day }}'].active" class="text-xs text-gray-400 italic">
                                Rest Day / Off Duty
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-between pt-2">
                    <div class="flex items-center gap-2">
                        <label class="text-xs font-semibold text-charcoal">Grace Period (mins):</label>
                        <input
                            type="number"
                            name="grace_period_minutes"
                            x-model="empWeekModal.grace_period_minutes"
                            min="0"
                            max="120"
                            class="w-20 px-2.5 py-1.5 bg-softbg border border-gray-300 rounded-lg text-xs text-charcoal"
                        >
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="empWeekModal.open = false"
                            class="px-4 py-2 bg-softbg hover:bg-gray-200 text-charcoal text-xs font-semibold rounded-xl transition cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2 bg-forest hover:bg-forest-dark text-white text-xs font-bold rounded-xl shadow-sm transition cursor-pointer"
                        >
                            Save Employee Week
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 5: COPY EMPLOYEE SCHEDULE TO COWORKERS                        -->
    <!-- =================================================================== -->
    <div
        x-show="copyEmpModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="copyEmpModal.open = false"
    >
        <div
            @click.outside="copyEmpModal.open = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-charcoal">Copy Employee Schedule</h3>
                    <p class="text-xs text-gray-500">Duplicate this employee's week onto selected coworkers.</p>
                </div>
                <button type="button" @click="copyEmpModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <form method="POST" action="{{ $schedulesCopyUrl }}" class="space-y-4">
                @csrf
                <input type="hidden" name="copy_mode" value="employee">
                <input type="hidden" name="source_employee_id" :value="copyEmpModal.sourceId">

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-bold text-charcoal">Select Target Coworkers *</label>
                        <button
                            type="button"
                            @click="copyEmpModal.targetIds = allIds.filter(id => id !== copyEmpModal.sourceId)"
                            class="text-[11px] font-semibold text-problue hover:underline cursor-pointer"
                        >
                            Select All
                        </button>
                    </div>

                    <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-xl divide-y divide-gray-100 bg-softbg/40">
                        @foreach($allEmployees as $emp)
                            <label
                                x-show="copyEmpModal.sourceId !== '{{ $emp->id }}'"
                                class="flex items-center justify-between px-3.5 py-2 hover:bg-softbg cursor-pointer select-none"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <input
                                        type="checkbox"
                                        name="target_employee_ids[]"
                                        value="{{ $emp->id }}"
                                        x-model="copyEmpModal.targetIds"
                                        class="w-4 h-4 rounded border-gray-300 text-problue focus:ring-problue"
                                    >
                                    <span class="text-xs font-semibold text-charcoal truncate">{{ $emp->full_name }}</span>
                                </div>
                                <span class="text-[11px] text-gray-400 shrink-0 ml-2">{{ $emp->position }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button
                        type="button"
                        @click="copyEmpModal.open = false"
                        class="px-4 py-2 bg-softbg hover:bg-gray-200 text-charcoal text-xs font-semibold rounded-xl transition cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2 bg-problue hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Copy Schedule
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 6: CUSTOM CLEAR SCHEDULE CONFIRMATION DIALOG                  -->
    <!-- =================================================================== -->
    <div
        x-show="clearModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
        @keydown.escape.window="clearModal.open = false"
    >
        <div
            @click.outside="clearModal.open = false"
            class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-md p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-2xl bg-alertred/10 text-alertred flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A2 2 0 004.62 19.5h14.76a2 2 0 001.73-2.82l-7.4-12.82a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-extrabold text-charcoal">Clear Scheduled Shifts?</h3>
                    <p class="text-xs text-gray-500 mt-1">
                        This will remove all assigned shifts for <strong class="text-charcoal" x-text="clearModal.label"></strong> and reset their days to Rest Day.
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ $schedulesCopyUrl }}" class="flex items-center justify-end gap-2.5 pt-2">
                @csrf
                <input type="hidden" name="copy_mode" value="clear">
                <input type="hidden" name="employee_id" :value="clearModal.employeeId || ''">

                <button
                    type="button"
                    @click="clearModal.open = false"
                    class="px-4 py-2 bg-softbg hover:bg-gray-200 text-charcoal text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="px-5 py-2 bg-alertred hover:bg-red-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition cursor-pointer"
                >
                    Yes, Clear Shifts
                </button>
            </form>
        </div>
    </div>

</div>

<style>
    [x-cloak] { display: none !important; }
</style>

<script>
    function dailyScheduleBoard(config) {
        const defaultWeek = () => ({
            Monday:    { active: false, start_time: '07:00', end_time: '16:30' },
            Tuesday:   { active: false, start_time: '07:00', end_time: '16:30' },
            Wednesday: { active: false, start_time: '07:00', end_time: '16:30' },
            Thursday:  { active: false, start_time: '07:00', end_time: '16:30' },
            Friday:    { active: false, start_time: '07:00', end_time: '16:30' },
            Saturday:  { active: false, start_time: '07:00', end_time: '16:30' },
            Sunday:    { active: false, start_time: '07:00', end_time: '16:30' },
        });

        return {
            allIds: config.allIds || [],
            todayName: config.todayName || 'Monday',
            tomorrowName: config.tomorrowName || 'Tuesday',

            cellModal: {
                open: false,
                employee_id: '',
                employee_name: '',
                day_of_week: '',
                date_label: '',
                has_shift: false,
                start_time: '07:00',
                end_time: '16:30',
                grace_period_minutes: 15,
            },

            dispatchModal: {
                open: false,
                empFilter: '',
                selectedDays: [config.todayName || 'Monday'],
                selectedEmployees: [],
                start_time: '07:00',
                end_time: '16:30',
                grace_period_minutes: 15,
            },

            copyDayModal: {
                open: false,
                sourceDay: config.todayName || 'Monday',
                targetDays: [config.tomorrowName || 'Tuesday'],
            },

            empWeekModal: {
                open: false,
                employee_id: '',
                employee_name: '',
                grace_period_minutes: 15,
                week: defaultWeek(),
            },

            copyEmpModal: {
                open: false,
                sourceId: '',
                targetIds: [],
            },

            clearModal: {
                open: false,
                employeeId: null,
                label: 'All Employees',
            },

            openCellModal(data) {
                this.cellModal = {
                    open: true,
                    ...data,
                };
            },

            openDispatchModal(days) {
                this.dispatchModal = {
                    open: true,
                    empFilter: '',
                    selectedDays: days || [this.todayName],
                    selectedEmployees: [],
                    start_time: '07:00',
                    end_time: '16:30',
                    grace_period_minutes: 15,
                };
            },

            openCopyDayModal() {
                this.copyDayModal = {
                    open: true,
                    sourceDay: this.todayName,
                    targetDays: [this.tomorrowName],
                };
            },

            openEmployeeWeekModal(data) {
                this.empWeekModal = {
                    open: true,
                    employee_id: data.employee_id,
                    employee_name: data.employee_name,
                    grace_period_minutes: data.grace_period_minutes || 15,
                    week: Object.assign(defaultWeek(), data.week || {}),
                };
            },

            applyPresetToEmpWeek(activeDays, startTime, endTime) {
                Object.keys(this.empWeekModal.week).forEach((day) => {
                    this.empWeekModal.week[day].active = activeDays.includes(day);
                    if (activeDays.includes(day)) {
                        this.empWeekModal.week[day].start_time = startTime;
                        this.empWeekModal.week[day].end_time = endTime;
                    }
                });
            },

            openCopyEmployeeModal(sourceId) {
                this.copyEmpModal = {
                    open: true,
                    sourceId: String(sourceId),
                    targetIds: [],
                };
            },

            openClearModal(employeeId, label) {
                this.clearModal = {
                    open: true,
                    employeeId: employeeId,
                    label: label,
                };
            },

            matchesFilter(text, query) {
                if (!query || query.trim() === '') return true;
                return text.toLowerCase().includes(query.trim().toLowerCase());
            },
        };
    }
</script>
@endsection