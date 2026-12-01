@extends('layouts.employee')

@section('title', 'My Dashboard')
@section('page-title', 'My Dashboard')

@section('content')
@php
    $employee          = $employee ?? \App\Models\Employee::where('user_id', auth()->id())->first();
    $todaySchedule     = $todaySchedule ?? null;
    $todayAttendance   = $todayAttendance ?? null;
    $weeklyHours       = $weeklyHours ?? 0;
    $monthlyHours      = $monthlyHours ?? 0;
    $lateCount         = $lateCount ?? 0;
    $absentCount       = $absentCount ?? 0;
    $recentAttendances = $recentAttendances ?? collect();
    $schedules         = $schedules ?? collect();
    $daysOfWeek        = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $scheduleMap       = $schedules->keyBy(fn ($s) => strtolower($s->day_of_week));
@endphp

<div class="space-y-6">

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

    <!-- =================================================================== -->
    <!-- EMPLOYEE PROFILE & TODAY'S STATUS HEADER                            -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">

        <!-- Left: Employee Identity -->
        <div class="flex items-center gap-4">
            @if(!empty($employee?->photo_path))
                <img
                    src="{{ asset('storage/' . $employee->photo_path) }}"
                    alt="{{ $employee->full_name }}"
                    class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl object-cover border border-gray-200 shrink-0"
                >
            @else
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-forest text-white flex items-center justify-center font-extrabold text-xl shrink-0">
                    {{ strtoupper(substr($employee->full_name ?? auth()->user()->name, 0, 1)) }}
                </div>
            @endif

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg sm:text-xl font-extrabold text-charcoal truncate">
                        {{ $employee->full_name ?? auth()->user()->name }}
                    </h2>
                    @if(!empty($employee?->qr_code))
                        <span class="font-mono text-[11px] font-bold px-2.5 py-0.5 rounded-md bg-softbg border border-gray-200 text-charcoal">
                            {{ $employee->qr_code }}
                        </span>
                    @endif
                </div>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                    {{ $employee->position ?? 'Staff Member' }}
                    @if(!empty($employee?->pin_code))
                        <span class="mx-1.5 text-gray-300">&bull;</span>
                        <span class="font-mono font-semibold text-forest">PIN: {{ $employee->pin_code }}</span>
                    @endif
                </p>
                <p class="text-[11px] text-gray-400 mt-0.5">
                    {{ now()->format('l, F j, Y') }}
                </p>
            </div>
        </div>

        <!-- Right: Today's Shift & Today's Log -->
        <div class="flex flex-wrap items-stretch sm:items-center gap-2.5">
            <!-- Today's Shift -->
            <div class="bg-softbg border border-gray-200 rounded-xl px-3.5 py-2 flex-1 sm:flex-initial">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Today's Shift</span>
                @if($todaySchedule)
                    <span class="block text-xs font-bold text-charcoal mt-0.5 font-mono">
                        {{ \Carbon\Carbon::parse($todaySchedule->start_time)->format('h:i A') }} – {{ \Carbon\Carbon::parse($todaySchedule->end_time)->format('h:i A') }}
                    </span>
                @else
                    <span class="block text-xs font-bold text-gray-500 mt-0.5">Rest Day / No Shift</span>
                @endif
            </div>

            <!-- Today's Attendance Log -->
            <div class="bg-softbg border border-gray-200 rounded-xl px-3.5 py-2 flex-1 sm:flex-initial">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Today's Log</span>
                @if(!$todayAttendance || !$todayAttendance->time_in)
                    <span class="block text-xs font-bold text-gray-500 mt-0.5">Not Timed In</span>
                @elseif(is_null($todayAttendance->time_out))
                    <span class="block text-xs font-bold text-forest mt-0.5">
                        In at {{ \Carbon\Carbon::parse($todayAttendance->time_in)->format('h:i A') }}
                    </span>
                @else
                    <span class="block text-xs font-bold text-problue mt-0.5">
                        {{ \Carbon\Carbon::parse($todayAttendance->time_in)->format('h:i A') }} – {{ \Carbon\Carbon::parse($todayAttendance->time_out)->format('h:i A') }}
                    </span>
                @endif
            </div>
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- 4 KPI SUMMARY CARDS (HOURS, LATE & ABSENT COUNTERS)                 -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">

        <!-- Weekly Hours -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">This Week</span>
            <p class="text-2xl sm:text-3xl font-extrabold text-forest mt-1">
                {{ number_format((float) $weeklyHours, 1) }} <span class="text-xs font-bold text-gray-400">hrs</span>
            </p>
            <p class="text-[11px] text-gray-500 mt-1">Total logged hours</p>
        </div>

        <!-- Monthly Hours -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">This Month</span>
            <p class="text-2xl sm:text-3xl font-extrabold text-problue mt-1">
                {{ number_format((float) $monthlyHours, 1) }} <span class="text-xs font-bold text-gray-400">hrs</span>
            </p>
            <p class="text-[11px] text-gray-500 mt-1">{{ now()->format('F Y') }}</p>
        </div>

        <!-- Late Counter -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Late Arrivals</span>
            <p class="text-2xl sm:text-3xl font-extrabold {{ $lateCount > 0 ? 'text-amber-600' : 'text-charcoal' }} mt-1">
                {{ $lateCount }}
            </p>
            <p class="text-[11px] text-gray-500 mt-1">Recorded this month</p>
        </div>

        <!-- Absent Counter -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Absences</span>
            <p class="text-2xl sm:text-3xl font-extrabold {{ $absentCount > 0 ? 'text-alertred' : 'text-charcoal' }} mt-1">
                {{ $absentCount }}
            </p>
            <p class="text-[11px] text-gray-500 mt-1">Recorded this month</p>
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- WEEKLY SCHEDULE STRIP (READ-ONLY)                                   -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-charcoal">My Assigned Weekly Schedule</h3>
                <p class="text-xs text-gray-500">Current shift assignments managed by your supervisor.</p>
            </div>
            @if(Route::has('employee.schedule'))
                <a href="{{ route('employee.schedule') }}" class="text-xs font-semibold text-problue hover:underline">
                    Full Schedule &rarr;
                </a>
            @endif
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2.5">
            @foreach($daysOfWeek as $day)
                @php
                    $slot    = $scheduleMap->get(strtolower($day));
                    $isToday = strtolower(now()->format('l')) === strtolower($day);
                @endphp
                <div class="p-3 rounded-xl border {{ $isToday ? 'border-forest bg-forest/5 ring-1 ring-forest/20' : ($slot ? 'border-gray-200 bg-softbg' : 'border-gray-100 bg-gray-50/60') }}">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-extrabold uppercase {{ $isToday ? 'text-forest' : 'text-gray-500' }}">
                            {{ substr($day, 0, 3) }}
                        </span>
                        @if($isToday)
                            <span class="px-1.5 py-0.5 rounded bg-forest text-white text-[9px] font-bold uppercase">Today</span>
                        @endif
                    </div>

                    @if($slot)
                        <p class="font-mono text-xs font-bold text-charcoal mt-1.5">
                            {{ \Carbon\Carbon::parse($slot->start_time)->format('g:i A') }}
                        </p>
                        <p class="font-mono text-[11px] text-gray-500">
                            to {{ \Carbon\Carbon::parse($slot->end_time)->format('g:i A') }}
                        </p>
                    @else
                        <p class="text-xs font-medium text-gray-400 mt-2">Rest Day</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- RECENT ATTENDANCE HISTORY (READ-ONLY)                               -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-5 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-charcoal">Recent Attendance Logs</h3>
                <p class="text-xs text-gray-500">Your latest time-in and time-out records.</p>
            </div>
            @if(Route::has('employee.attendance'))
                <a href="{{ route('employee.attendance') }}" class="text-xs font-semibold text-problue hover:underline">
                    View All History &rarr;
                </a>
            @endif
        </div>

        <!-- Mobile Cards -->
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($recentAttendances as $log)
                @php
                    $logDate = $log->date ?? $log->time_in;
                    $status  = strtolower((string) ($log->status ?? 'on_time'));
                    $hours   = $log->total_hours ?? ($log->time_in && $log->time_out
                        ? round(\Carbon\Carbon::parse($log->time_in)->diffInMinutes(\Carbon\Carbon::parse($log->time_out)) / 60, 2)
                        : null);
                @endphp
                <div class="p-4 flex items-center justify-between gap-3">
                    <div class="space-y-1">
                        <p class="font-bold text-sm text-charcoal">
                            {{ $logDate ? \Carbon\Carbon::parse($logDate)->format('M d, Y (D)') : '—' }}
                        </p>
                        <p class="font-mono text-xs text-gray-600">
                            In: <span class="font-bold text-charcoal">{{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i A') : '—' }}</span>
                            <span class="mx-1.5 text-gray-300">|</span>
                            Out: <span class="font-bold text-charcoal">{{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('h:i A') : 'Active' }}</span>
                        </p>
                    </div>

                    <div class="text-right shrink-0 space-y-1">
                        @if($status === 'late')
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-500/15 text-amber-800 text-[11px] font-bold">Late</span>
                        @elseif($status === 'absent')
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-alertred/15 text-alertred text-[11px] font-bold">Absent</span>
                        @elseif($status === 'undertime')
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-problue/15 text-problue text-[11px] font-bold">Undertime</span>
                        @else
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-success/15 text-forest text-[11px] font-bold">On Time</span>
                        @endif

                        <p class="font-mono text-[11px] text-gray-500">
                            {{ !is_null($hours) ? number_format((float) $hours, 2) . ' hrs' : '—' }}
                        </p>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-gray-500">
                    No attendance logs recorded yet.
                </div>
            @endforelse
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Time In</th>
                        <th class="px-5 py-3.5">Time Out</th>
                        <th class="px-5 py-3.5">Hours Worked</th>
                        <th class="px-5 py-3.5 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($recentAttendances as $log)
                        @php
                            $logDate = $log->date ?? $log->time_in;
                            $status  = strtolower((string) ($log->status ?? 'on_time'));
                            $hours   = $log->total_hours ?? ($log->time_in && $log->time_out
                                ? round(\Carbon\Carbon::parse($log->time_in)->diffInMinutes(\Carbon\Carbon::parse($log->time_out)) / 60, 2)
                                : null);
                        @endphp
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5 font-bold whitespace-nowrap">
                                {{ $logDate ? \Carbon\Carbon::parse($logDate)->format('M d, Y (D)') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs">
                                {{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs">
                                {{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('h:i A') : 'Still Timed In' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold">
                                {{ !is_null($hours) ? number_format((float) $hours, 2) . ' hrs' : '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if($status === 'late')
                                    <span class="px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-800 text-xs font-bold">Late</span>
                                @elseif($status === 'absent')
                                    <span class="px-2.5 py-1 rounded-full bg-alertred/15 text-alertred text-xs font-bold">Absent</span>
                                @elseif($status === 'undertime')
                                    <span class="px-2.5 py-1 rounded-full bg-problue/15 text-problue text-xs font-bold">Undertime</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-success/15 text-forest text-xs font-bold">On Time</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-gray-500">
                                No attendance logs recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection