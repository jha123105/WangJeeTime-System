@extends('layouts.app')

@section('title', 'Shift & Schedule Management')
@section('page-title', 'Shift & Schedule Management')

@section('content')
@php
    $employeeListJson = $allEmployees->map(fn ($e) => [
        'id'          => $e->id,
        'full_name'   => $e->full_name,
        'position'    => $e->position ?? 'Staff',
        'shift_count' => $e->schedules->count(),
    ])->values();
@endphp

<div
    x-data="scheduleManager({{ \Illuminate\Support\Js::from($employeeListJson) }}, {{ $defaultGrace }})"
    class="space-y-4 sm:space-y-6"
>

    <!-- Success / Error Flash Banners -->
    @if(session('success'))
        <div class="p-3.5 sm:p-4 rounded-xl bg-success text-white shadow-sm flex items-center gap-3">
            <svg class="w-5 h-5 sm:w-6 sm:h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span class="font-semibold text-xs sm:text-base">{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-3.5 sm:p-4 rounded-xl bg-alertred text-white shadow-sm flex items-center gap-3">
            <svg class="w-5 h-5 sm:w-6 sm:h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A2 2 0 004.62 19.5h14.76a2 2 0 001.73-2.82l-7.4-12.82a2 2 0 00-3.42 0z"/>
            </svg>
            <span class="font-semibold text-xs sm:text-base">{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 sm:p-4 rounded-xl bg-alertred text-white shadow-sm">
            <ul class="list-disc list-inside text-xs sm:text-sm space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- TOP ACTION BAR -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5 sm:gap-4">
        <div>
            <h3 class="text-base font-bold text-charcoal">Weekly Shift Roster</h3>
            <p class="text-xs text-gray-500 mt-0.5">
                Tap any day to assign or edit a shift, or use Bulk Assign for flexible daily or weekly shifts.
                <span class="block sm:inline font-semibold text-charcoal sm:ml-1 mt-0.5 sm:mt-0">
                    ({{ $allEmployees->count() }} Employees • {{ $totalAssignedSlots }} Shift Slots)
                </span>
            </p>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 sm:gap-2.5">
            <button
                type="button"
                @click="openCopyModal()"
                class="w-full sm:w-auto justify-center px-3.5 sm:px-4 py-2.5 bg-softbg hover:bg-gray-200 text-charcoal border border-gray-300 text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer inline-flex items-center gap-1.5 sm:gap-2"
            >
                <svg class="w-4 h-4 text-problue shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                </svg>
                <span>Copy Week</span>
            </button>

            <button
                type="button"
                @click="openBulkModal()"
                class="w-full sm:w-auto justify-center px-3.5 sm:px-4 py-2.5 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer inline-flex items-center gap-1.5 sm:gap-2"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Bulk Assign</span>
            </button>
        </div>
    </div>

    <!-- WEEKLY ROSTER CONTAINER -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <!-- Search, Legend & Mobile View Switcher -->
        <div class="p-3.5 sm:p-5 border-b border-gray-200 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <form method="GET" action="{{ route('admin.schedules') }}" class="flex items-center gap-2 w-full sm:w-auto">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search employee or role..."
                        class="flex-1 sm:w-72 px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-xs sm:text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                    <button
                        type="submit"
                        class="px-3.5 py-2 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer shrink-0"
                    >
                        Search
                    </button>
                    @if($search !== '')
                        <a href="{{ route('admin.schedules') }}" class="text-xs text-gray-500 hover:text-alertred underline shrink-0">
                            Reset
                        </a>
                    @endif
                </form>

                <!-- Desktop Legend -->
                <div class="hidden md:flex flex-wrap items-center gap-3 text-[11px] font-semibold text-gray-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-forest"></span> Scheduled Shift
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-gray-300"></span> Rest Day (Click to Assign)
                    </span>
                </div>
            </div>

            <!-- Mobile View Mode Toggle & Legend -->
            <div class="flex md:hidden items-center justify-between gap-2 pt-1 border-t border-gray-100">
                <div class="flex items-center gap-2.5 text-[11px] font-semibold text-gray-600">
                    <span class="inline-flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-forest"></span> Shift
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-gray-300"></span> Off
                    </span>
                </div>

                <div class="inline-flex rounded-lg bg-softbg p-0.5 border border-gray-200">
                    <button
                        type="button"
                        @click="mobileView = 'cards'"
                        :class="mobileView === 'cards' ? 'bg-white text-charcoal shadow-xs font-bold' : 'text-gray-500'"
                        class="px-2.5 py-1 rounded-md text-[11px] transition cursor-pointer"
                    >
                        Week Cards
                    </button>
                    <button
                        type="button"
                        @click="mobileView = 'table'"
                        :class="mobileView === 'table' ? 'bg-white text-charcoal shadow-xs font-bold' : 'text-gray-500'"
                        class="px-2.5 py-1 rounded-md text-[11px] transition cursor-pointer"
                    >
                        Table
                    </button>
                </div>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- MOBILE VIEW A: 7-DAY EMPLOYEE CARDS (All Days Visible at Once)  -->
        <!-- =============================================================== -->
        <div x-show="mobileView === 'cards'" class="md:hidden divide-y divide-gray-200">
            @forelse($employees as $employee)
                @php
                    $scheduleMap = $employee->schedules->keyBy(fn ($s) => strtolower($s->day_of_week));
                    $activeDaysCount = $employee->schedules->count();
                @endphp
                <div class="p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-sm text-charcoal truncate">{{ $employee->full_name }}</p>
                            <p class="text-[11px] text-gray-500 truncate">{{ $employee->position ?? 'Staff' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $activeDaysCount > 0 ? 'bg-success/15 text-forest' : 'bg-gray-100 text-gray-500' }}">
                            {{ $activeDaysCount }} {{ $activeDaysCount === 1 ? 'day' : 'days' }}
                        </span>
                    </div>

                    <!-- 7-Day Compact Tappable Grid (4 cols top, 3 cols bottom) -->
                    <div class="grid grid-cols-4 gap-1.5">
                        @foreach($daysOfWeek as $day)
                            @php
                                $shift = $scheduleMap->get(strtolower($day));
                                $startShort = $shift ? \Carbon\Carbon::parse($shift->start_time)->format('g:ia') : '';
                                $endShort   = $shift ? \Carbon\Carbon::parse($shift->end_time)->format('g:ia') : '';
                                $startRaw   = $shift ? \Carbon\Carbon::parse($shift->start_time)->format('H:i') : '08:00';
                                $endRaw     = $shift ? \Carbon\Carbon::parse($shift->end_time)->format('H:i') : '17:00';
                                $graceRaw   = $shift ? ($shift->grace_period_minutes ?? $shift->grace_period ?? $defaultGrace) : $defaultGrace;
                            @endphp

                            @if($shift)
                                <button
                                    type="button"
                                    @click="openCellModal({
                                        employeeId: {{ $employee->id }},
                                        employeeName: {{ \Illuminate\Support\Js::from($employee->full_name) }},
                                        day: '{{ $day }}',
                                        startTime: '{{ $startRaw }}',
                                        endTime: '{{ $endRaw }}',
                                        grace: {{ (int) $graceRaw }},
                                        hasShift: true
                                    })"
                                    class="py-1.5 px-1.5 rounded-lg bg-success/15 active:bg-success/25 border border-forest/30 text-forest text-center transition cursor-pointer"
                                >
                                    <span class="block text-[10px] font-extrabold uppercase tracking-wide">
                                        {{ substr($day, 0, 3) }}
                                    </span>
                                    <span class="block text-[9px] font-mono font-semibold leading-tight mt-0.5">
                                        {{ $startShort }}
                                    </span>
                                    <span class="block text-[9px] font-mono opacity-80 leading-tight">
                                        {{ $endShort }}
                                    </span>
                                </button>
                            @else
                                <button
                                    type="button"
                                    @click="openCellModal({
                                        employeeId: {{ $employee->id }},
                                        employeeName: {{ \Illuminate\Support\Js::from($employee->full_name) }},
                                        day: '{{ $day }}',
                                        startTime: '08:00',
                                        endTime: '17:00',
                                        grace: {{ (int) $defaultGrace }},
                                        hasShift: false
                                    })"
                                    class="py-2 px-1.5 rounded-lg border border-dashed border-gray-200 active:border-problue bg-softbg/50 text-gray-400 text-center transition cursor-pointer"
                                >
                                    <span class="block text-[10px] font-bold uppercase text-gray-500">
                                        {{ substr($day, 0, 3) }}
                                    </span>
                                    <span class="block text-[10px] mt-0.5">+ Off</span>
                                </button>
                            @endif
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-gray-500">
                    No employees found. Add employees first before assigning shifts.
                </div>
            @endforelse
        </div>

        <!-- =============================================================== -->
        <!-- DESKTOP MATRIX & OPTIONAL MOBILE COMPACT SCROLLABLE TABLE       -->
        <!-- =============================================================== -->
        <div :class="mobileView === 'table' ? 'block' : 'hidden md:block'">
            <div class="md:hidden px-3.5 py-1.5 bg-softbg border-b border-gray-100 text-[11px] text-gray-500 flex items-center justify-between">
                <span>Swipe table sideways to view Mon–Sun</span>
                <span class="font-mono font-bold text-problue">← →</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[740px] lg:min-w-[920px]">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                            <th class="px-3 md:px-5 py-3 md:py-3.5 sticky left-0 bg-gray-50 z-10 w-[115px] min-w-[115px] max-w-[115px] md:w-[205px] md:min-w-[205px] md:max-w-none border-r border-gray-200 shadow-[4px_0_8px_-4px_rgba(0,0,0,0.08)]">
                                Employee
                            </th>
                            @foreach($daysOfWeek as $day)
                                <th class="px-2 md:px-3 py-3 md:py-3.5 text-center min-w-[88px] md:min-w-[105px]">
                                    {{ substr($day, 0, 3) }}
                                    <span class="hidden md:block text-[10px] font-normal text-gray-400 normal-case">{{ $day }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                        @forelse($employees as $employee)
                            @php
                                $scheduleMap = $employee->schedules->keyBy(fn ($s) => strtolower($s->day_of_week));
                            @endphp
                            <tr class="hover:bg-softbg/40 transition">
                                <!-- Compact Sticky Employee Name Cell on Mobile, Full Width on Desktop -->
                                <td class="px-3 md:px-5 py-3 md:py-3.5 sticky left-0 bg-white z-10 w-[115px] min-w-[115px] max-w-[115px] md:w-[205px] md:min-w-[205px] md:max-w-none border-r border-gray-100 shadow-[4px_0_8px_-4px_rgba(0,0,0,0.08)]">
                                    <p class="font-bold text-xs md:text-sm text-charcoal truncate" title="{{ $employee->full_name }}">
                                        {{ $employee->full_name }}
                                    </p>
                                    <p class="text-[10px] md:text-xs text-gray-500 mt-0.5 truncate" title="{{ $employee->position ?? 'Staff' }}">
                                        {{ $employee->position ?? 'Staff' }}
                                    </p>
                                </td>

                                <!-- 7 Day Interactive Cells -->
                                @foreach($daysOfWeek as $day)
                                    @php
                                        $shift = $scheduleMap->get(strtolower($day));
                                        $startFormatted = $shift ? \Carbon\Carbon::parse($shift->start_time)->format('g:i A') : '';
                                        $endFormatted   = $shift ? \Carbon\Carbon::parse($shift->end_time)->format('g:i A') : '';
                                        $startRaw       = $shift ? \Carbon\Carbon::parse($shift->start_time)->format('H:i') : '08:00';
                                        $endRaw         = $shift ? \Carbon\Carbon::parse($shift->end_time)->format('H:i') : '17:00';
                                        $graceRaw       = $shift ? ($shift->grace_period_minutes ?? $shift->grace_period ?? $defaultGrace) : $defaultGrace;
                                    @endphp
                                    <td class="p-1.5 md:p-2 text-center align-middle">
                                        @if($shift)
                                            <button
                                                type="button"
                                                @click="openCellModal({
                                                    employeeId: {{ $employee->id }},
                                                    employeeName: {{ \Illuminate\Support\Js::from($employee->full_name) }},
                                                    day: '{{ $day }}',
                                                    startTime: '{{ $startRaw }}',
                                                    endTime: '{{ $endRaw }}',
                                                    grace: {{ (int) $graceRaw }},
                                                    hasShift: true
                                                })"
                                                class="w-full py-1.5 md:py-2 px-1.5 md:px-2 rounded-xl bg-success/15 hover:bg-success/25 border border-forest/25 text-forest transition cursor-pointer"
                                            >
                                                <span class="block text-[10px] md:text-[11px] font-bold font-mono leading-tight whitespace-nowrap">
                                                    {{ $startFormatted }}
                                                </span>
                                                <span class="block text-[9px] md:text-[10px] font-mono text-forest/80 leading-tight mt-0.5 whitespace-nowrap">
                                                    {{ $endFormatted }}
                                                </span>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                @click="openCellModal({
                                                    employeeId: {{ $employee->id }},
                                                    employeeName: {{ \Illuminate\Support\Js::from($employee->full_name) }},
                                                    day: '{{ $day }}',
                                                    startTime: '08:00',
                                                    endTime: '17:00',
                                                    grace: {{ (int) $defaultGrace }},
                                                    hasShift: false
                                                })"
                                                class="w-full py-2 md:py-2.5 px-1.5 md:px-2 rounded-xl border border-dashed border-gray-200 hover:border-problue hover:bg-problue/5 text-gray-400 hover:text-problue text-[11px] md:text-xs font-medium transition cursor-pointer whitespace-nowrap"
                                            >
                                                + Off
                                            </button>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center text-gray-500">
                                    No employees found. Add employees first before assigning shifts.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 1: QUICK CELL EDITOR (Single Employee + Single Day)           -->
    <!-- =================================================================== -->
    <div
        x-show="cellModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="cellModal.open = false"
    >
        <div
            @click.outside="cellModal.open = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4 sm:space-y-5"
        >
            <div class="flex items-start justify-between gap-3 border-b border-gray-100 pb-3">
                <div>
                    <span class="px-2.5 py-0.5 rounded-md bg-problue/10 text-problue text-xs font-bold uppercase" x-text="cellModal.day"></span>
                    <h3 class="text-base font-bold text-charcoal mt-1.5" x-text="cellModal.employeeName"></h3>
                </div>
                <button type="button" @click="cellModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <!-- Clickable Shift Presets -->
            <div>
                <p class="text-xs font-semibold text-charcoal mb-2">Quick Shift Presets</p>
                <div class="grid grid-cols-2 gap-2">
                    <template x-for="preset in presets" :key="preset.label">
                        <button
                            type="button"
                            @click="cellModal.startTime = preset.start; cellModal.endTime = preset.end"
                            :class="cellModal.startTime === preset.start && cellModal.endTime === preset.end
                                ? 'border-forest bg-success/10 text-forest font-bold'
                                : 'border-gray-200 bg-softbg text-charcoal hover:border-gray-300'"
                            class="p-2.5 rounded-xl border text-left transition cursor-pointer"
                        >
                            <span class="block text-xs" x-text="preset.label"></span>
                            <span class="block text-[10px] sm:text-[11px] font-mono opacity-80" x-text="preset.display"></span>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Save Form -->
            <form method="POST" action="{{ route('admin.schedules.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="employee_ids[]" :value="cellModal.employeeId">
                <input type="hidden" name="days[]" :value="cellModal.day">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Start Time</label>
                        <input
                            type="time"
                            name="start_time"
                            x-model="cellModal.startTime"
                            required
                            class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">End Time</label>
                        <input
                            type="time"
                            name="end_time"
                            x-model="cellModal.endTime"
                            required
                            class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Grace Period (Minutes)</label>
                    <input
                        type="number"
                        name="grace_period_minutes"
                        x-model="cellModal.grace"
                        min="0"
                        max="120"
                        class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                    >
                </div>

                <div class="flex items-center gap-2.5 pt-1">
                    <button
                        type="submit"
                        class="flex-1 py-2.5 bg-forest hover:bg-forest-dark text-white text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Save Shift
                    </button>
                </div>
            </form>

            <!-- Clear / Set as Rest Day Button -->
            <template x-if="cellModal.hasShift">
                <form method="POST" action="{{ route('admin.schedules.store') }}" class="pt-2 border-t border-gray-100">
                    @csrf
                    <input type="hidden" name="action" value="clear">
                    <input type="hidden" name="employee_ids[]" :value="cellModal.employeeId">
                    <input type="hidden" name="days[]" :value="cellModal.day">
                    <button
                        type="submit"
                        class="w-full py-2 bg-alertred/10 hover:bg-alertred text-alertred hover:text-white text-xs font-semibold rounded-xl transition cursor-pointer"
                    >
                        Set as Rest Day (Remove Shift)
                    </button>
                </form>
            </template>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 2: BULK PILL BUILDER (Multi-Employee + Flexible/Weekly Days)  -->
    <!-- =================================================================== -->
    <div
        x-show="bulkModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="bulkModal.open = false"
    >
        <div
            @click.outside="bulkModal.open = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-2xl max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-5"
        >
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-charcoal">Bulk Shift Assigner</h3>
                    <p class="text-xs text-gray-500">Pick employees, tap days (Today Only or Weekly), and choose shift hours.</p>
                </div>
                <button type="button" @click="bulkModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <form method="POST" action="{{ route('admin.schedules.store') }}" class="space-y-5">
                @csrf

                <!-- 1. EMPLOYEE PILL SELECTOR -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <label class="text-xs font-bold uppercase tracking-wider text-charcoal">
                            1. Select Employees (<span x-text="bulkModal.selectedEmployees.length"></span> selected)
                        </label>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="selectAllEmployees()"
                                class="text-xs font-semibold text-problue hover:underline cursor-pointer"
                            >
                                Select All
                            </button>
                            <span class="text-gray-300">|</span>
                            <button
                                type="button"
                                @click="bulkModal.selectedEmployees = []"
                                class="text-xs font-semibold text-gray-500 hover:text-alertred cursor-pointer"
                            >
                                Clear
                            </button>
                        </div>
                    </div>

                    <input
                        type="text"
                        x-model="bulkModal.search"
                        placeholder="Quick filter employees..."
                        class="w-full px-3.5 py-2 mb-2.5 bg-softbg border border-gray-300 rounded-xl text-xs text-charcoal focus:outline-none focus:border-problue"
                    >

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-44 overflow-y-auto p-1">
                        <template x-for="emp in filteredBulkEmployees" :key="emp.id">
                            <label
                                :class="bulkModal.selectedEmployees.includes(emp.id)
                                    ? 'border-forest bg-success/10 text-forest'
                                    : 'border-gray-200 bg-white text-charcoal hover:bg-softbg'"
                                class="flex items-center justify-between p-2.5 rounded-xl border cursor-pointer transition select-none"
                            >
                                <div class="pr-2 min-w-0">
                                    <span class="block text-xs font-bold leading-tight truncate" x-text="emp.full_name"></span>
                                    <span class="block text-[11px] opacity-75 truncate" x-text="emp.position"></span>
                                </div>
                                <input
                                    type="checkbox"
                                    name="employee_ids[]"
                                    :value="emp.id"
                                    x-model="bulkModal.selectedEmployees"
                                    class="rounded text-forest focus:ring-forest shrink-0"
                                >
                            </label>
                        </template>
                    </div>
                </div>

                <!-- 2. DAY TOGGLE PILLS (Includes Today-Only Flexible Daily Preset) -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <label class="text-xs font-bold uppercase tracking-wider text-charcoal">
                            2. Select Work Days
                        </label>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button
                                type="button"
                                @click="bulkModal.selectedDays = ['{{ now()->format('l') }}']"
                                class="px-2.5 py-1 rounded-lg bg-problue/10 hover:bg-problue/20 text-[11px] font-bold text-problue cursor-pointer"
                            >
                                Today ({{ now()->format('D') }})
                            </button>
                            <button
                                type="button"
                                @click="bulkModal.selectedDays = ['Monday','Tuesday','Wednesday','Thursday','Friday']"
                                class="px-2.5 py-1 rounded-lg bg-softbg hover:bg-gray-200 text-[11px] font-semibold text-charcoal cursor-pointer"
                            >
                                Mon–Fri
                            </button>
                            <button
                                type="button"
                                @click="bulkModal.selectedDays = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday']"
                                class="px-2.5 py-1 rounded-lg bg-softbg hover:bg-gray-200 text-[11px] font-semibold text-charcoal cursor-pointer"
                            >
                                Mon–Sat
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-4 sm:grid-cols-7 gap-1.5">
                        <template x-for="day in allDays" :key="day">
                            <label
                                :class="bulkModal.selectedDays.includes(day)
                                    ? 'bg-problue text-white border-problue shadow-sm'
                                    : 'bg-softbg text-charcoal border-gray-200 hover:bg-gray-200'"
                                class="py-2.5 rounded-xl border text-center text-xs font-bold cursor-pointer transition select-none"
                            >
                                <input
                                    type="checkbox"
                                    name="days[]"
                                    :value="day"
                                    x-model="bulkModal.selectedDays"
                                    class="hidden"
                                >
                                <span x-text="day.slice(0, 3)"></span>
                            </label>
                        </template>
                    </div>
                </div>

                <!-- 3. SHIFT PRESET CARDS & TIME INPUTS -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-2">
                        3. Shift Hours & Grace Period
                    </label>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-3">
                        <template x-for="preset in presets" :key="preset.label">
                            <button
                                type="button"
                                @click="bulkModal.startTime = preset.start; bulkModal.endTime = preset.end"
                                :class="bulkModal.startTime === preset.start && bulkModal.endTime === preset.end
                                    ? 'border-forest bg-success/10 text-forest font-bold'
                                    : 'border-gray-200 bg-softbg text-charcoal hover:border-gray-300'"
                                class="p-2.5 rounded-xl border text-left transition cursor-pointer"
                            >
                                <span class="block text-xs" x-text="preset.label"></span>
                                <span class="block text-[10px] font-mono opacity-80" x-text="preset.display"></span>
                            </button>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-charcoal mb-1">Start Time</label>
                            <input
                                type="time"
                                name="start_time"
                                x-model="bulkModal.startTime"
                                required
                                class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-charcoal mb-1">End Time</label>
                            <input
                                type="time"
                                name="end_time"
                                x-model="bulkModal.endTime"
                                required
                                class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-charcoal mb-1">Grace (Mins)</label>
                            <input
                                type="number"
                                name="grace_period_minutes"
                                x-model="bulkModal.grace"
                                min="0"
                                max="120"
                                class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                            >
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button
                        type="button"
                        @click="bulkModal.open = false"
                        class="px-4 py-2.5 bg-softbg hover:bg-gray-200 text-charcoal text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2.5 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Assign Selected Shifts
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 3: COPY WEEKLY SCHEDULE                                       -->
    <!-- =================================================================== -->
    <div
        x-show="copyModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="copyModal.open = false"
    >
        <div
            @click.outside="copyModal.open = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-xl max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-5"
        >
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-charcoal">Copy Weekly Schedule</h3>
                    <p class="text-xs text-gray-500">Clone one employee's Mon–Sun roster to teammates.</p>
                </div>
                <button type="button" @click="copyModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <form method="POST" action="{{ route('admin.schedules.copy') }}" class="space-y-5">
                @csrf

                <!-- Source Employee Radio Cards -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-2">
                        1. Copy From (Source Employee)
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-36 overflow-y-auto p-1">
                        <template x-for="emp in employeesWithShifts" :key="emp.id">
                            <label
                                :class="copyModal.sourceId === emp.id
                                    ? 'border-problue bg-problue/10 text-problue font-bold'
                                    : 'border-gray-200 bg-white text-charcoal hover:bg-softbg'"
                                class="flex items-center justify-between p-2.5 rounded-xl border cursor-pointer transition select-none"
                            >
                                <div class="min-w-0 pr-2">
                                    <span class="block text-xs truncate" x-text="emp.full_name"></span>
                                    <span class="block text-[10px] opacity-75" x-text="emp.shift_count + ' day(s) scheduled'"></span>
                                </div>
                                <input
                                    type="radio"
                                    name="source_employee_id"
                                    :value="emp.id"
                                    x-model.number="copyModal.sourceId"
                                    class="text-problue focus:ring-problue shrink-0"
                                >
                            </label>
                        </template>
                    </div>
                </div>

                <!-- Target Employees Checkbox Cards -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-2">
                        2. Copy To (Target Employees)
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-40 overflow-y-auto p-1">
                        <template x-for="emp in availableTargetEmployees" :key="emp.id">
                            <label
                                :class="copyModal.targetIds.includes(emp.id)
                                    ? 'border-forest bg-success/10 text-forest font-bold'
                                    : 'border-gray-200 bg-white text-charcoal hover:bg-softbg'"
                                class="flex items-center justify-between p-2.5 rounded-xl border cursor-pointer transition select-none"
                            >
                                <div class="min-w-0 pr-2">
                                    <span class="block text-xs truncate" x-text="emp.full_name"></span>
                                    <span class="block text-[10px] opacity-75 truncate" x-text="emp.position"></span>
                                </div>
                                <input
                                    type="checkbox"
                                    name="target_employee_ids[]"
                                    :value="emp.id"
                                    x-model="copyModal.targetIds"
                                    class="rounded text-forest focus:ring-forest shrink-0"
                                >
                            </label>
                        </template>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button
                        type="button"
                        @click="copyModal.open = false"
                        class="px-4 py-2.5 bg-softbg hover:bg-gray-200 text-charcoal text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2.5 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Clone Schedule
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<style>
    [x-cloak] { display: none !important; }
</style>

<script>
    function scheduleManager(employees, defaultGrace) {
        return {
            mobileView: 'cards',
            employees: employees,
            allDays: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
            presets: [
                { label: 'Regular Shift', display: '8:00 AM - 5:00 PM', start: '08:00', end: '17:00' },
                { label: 'Morning Shift', display: '6:00 AM - 3:00 PM', start: '06:00', end: '15:00' },
                { label: 'Mid Shift',     display: '10:00 AM - 7:00 PM', start: '10:00', end: '19:00' },
                { label: 'Half Day',      display: '8:00 AM - 12:00 PM', start: '08:00', end: '12:00' },
            ],

            cellModal: {
                open: false,
                employeeId: null,
                employeeName: '',
                day: 'Monday',
                startTime: '08:00',
                endTime: '17:00',
                grace: defaultGrace,
                hasShift: false,
            },

            bulkModal: {
                open: false,
                search: '',
                selectedEmployees: [],
                selectedDays: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                startTime: '08:00',
                endTime: '17:00',
                grace: defaultGrace,
            },

            copyModal: {
                open: false,
                sourceId: null,
                targetIds: [],
            },

            get filteredBulkEmployees() {
                const q = this.bulkModal.search.toLowerCase().trim();
                if (!q) return this.employees;
                return this.employees.filter(e =>
                    e.full_name.toLowerCase().includes(q) ||
                    e.position.toLowerCase().includes(q)
                );
            },

            get employeesWithShifts() {
                return this.employees.filter(e => e.shift_count > 0);
            },

            get availableTargetEmployees() {
                return this.employees.filter(e => e.id !== this.copyModal.sourceId);
            },

            openCellModal(data) {
                this.cellModal = { open: true, ...data };
            },

            openBulkModal() {
                this.bulkModal.search = '';
                this.bulkModal.open = true;
            },

            selectAllEmployees() {
                this.bulkModal.selectedEmployees = this.filteredBulkEmployees.map(e => e.id);
            },

            openCopyModal() {
                const firstScheduled = this.employeesWithShifts[0];
                this.copyModal.sourceId = firstScheduled ? firstScheduled.id : null;
                this.copyModal.targetIds = [];
                this.copyModal.open = true;
            },
        };
    }
</script>
@endsection