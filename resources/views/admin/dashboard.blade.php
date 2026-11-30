@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('page-title', 'Admin Dashboard')

@section('content')
<div class="space-y-6">

    <!-- KPI SUMMARY CARDS (Separate Weekly Hours, Late Today, Absent Today, and On Time) -->
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl shadow-sm border-2 border-problue/30 p-4 sm:p-5">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-problue">Hours This Week</p>
            <p class="text-2xl sm:text-3xl font-extrabold text-charcoal mt-1.5 sm:mt-2">
                {{ number_format($weeklyHours, 2) }} <span class="text-xs sm:text-base font-semibold text-gray-500">hrs</span>
            </p>
            <p class="text-[11px] sm:text-xs text-gray-400 mt-1">
                {{ now()->startOfWeek()->format('M d') }} – {{ now()->endOfWeek()->format('M d') }}
            </p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border-2 border-alertred/30 p-4 sm:p-5">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-alertred">Late Today</p>
            <p class="text-2xl sm:text-3xl font-extrabold text-alertred mt-1.5 sm:mt-2">{{ $lateToday }}</p>
            <p class="text-[11px] sm:text-xs text-gray-500 mt-1">Arrived past grace period</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border-2 border-amber-400/50 p-4 sm:p-5">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-amber-700">Absent Today</p>
            <p class="text-2xl sm:text-3xl font-extrabold text-charcoal mt-1.5 sm:mt-2">{{ $absentToday }}</p>
            <p class="text-[11px] sm:text-xs text-gray-500 mt-1">Shift started • No Time In</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-forest">On Time Today</p>
            <p class="text-2xl sm:text-3xl font-extrabold text-forest mt-1.5 sm:mt-2">{{ $presentToday }}</p>
            <p class="text-[11px] sm:text-xs text-gray-400 mt-1">Out of {{ $totalEmployees }} active staff</p>
        </div>
    </div>

    <!-- SEPARATED DAILY ALERT LISTS: LATE TODAY vs. ABSENT TODAY -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

        <!-- CARD 1: LATE TODAY (Red "Late" Badge) -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100">
                <div class="flex items-center gap-2.5">
                    <h3 class="text-base font-bold text-charcoal">Late Today</h3>
                    <span class="px-2.5 py-0.5 rounded-full bg-alertred/15 text-alertred text-xs font-bold">
                        {{ $lateToday }}
                    </span>
                </div>
                <a href="{{ route('admin.attendance', ['range' => 'today', 'status' => 'late']) }}" class="text-xs font-semibold text-problue hover:underline">
                    View Logs →
                </a>
            </div>

            @if($lateEmployees->isEmpty())
                <div class="mt-4 py-7 text-center rounded-xl bg-success/10 border border-forest/20 px-4">
                    <p class="text-sm font-bold text-forest">No late arrivals today</p>
                    <p class="text-xs text-gray-500 mt-1">Everyone who clocked in arrived within their grace period.</p>
                </div>
            @else
                <div class="divide-y divide-gray-100 mt-2">
                    @foreach($lateEmployees as $log)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-charcoal truncate">
                                    {{ $log->employee->full_name ?? 'Employee' }}
                                </p>
                                <p class="text-xs text-gray-500 font-mono mt-0.5">
                                    In: {{ $log->time_in ? $log->time_in->format('h:i A') : '—' }}
                                    @if(!is_null($log->minutes_late))
                                        <span class="text-alertred font-sans font-semibold">({{ $log->minutes_late }}m late)</span>
                                    @endif
                                </p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-alertred text-white text-xs font-bold uppercase tracking-wide shrink-0 shadow-xs">
                                Late
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- CARD 2: ABSENT TODAY (Scheduled Shift Started, No Clock-In) -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100">
                <div class="flex items-center gap-2.5">
                    <h3 class="text-base font-bold text-charcoal">Absent Today</h3>
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-500/15 text-amber-800 text-xs font-bold">
                        {{ $absentToday }}
                    </span>
                </div>
                <a href="{{ route('admin.schedules') }}" class="text-xs font-semibold text-forest hover:underline">
                    Check Roster →
                </a>
            </div>

            @if($absentEmployees->isEmpty())
                <div class="mt-4 py-7 text-center rounded-xl bg-softbg border border-gray-200 px-4">
                    <p class="text-sm font-bold text-charcoal">No unexcused absences right now</p>
                    <p class="text-xs text-gray-500 mt-1">All staff whose shifts have started are accounted for.</p>
                </div>
            @else
                <div class="divide-y divide-gray-100 mt-2">
                    @foreach($absentEmployees as $emp)
                        @php
                            $sched = $emp->today_schedule ?? null;
                            $shiftWindow = $sched
                                ? \Carbon\Carbon::parse($sched->start_time)->format('g:i A') . ' – ' . \Carbon\Carbon::parse($sched->end_time)->format('g:i A')
                                : 'Scheduled Today';
                        @endphp
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-charcoal truncate">{{ $emp->full_name }}</p>
                                <p class="text-xs text-gray-500 font-mono mt-0.5">
                                    Shift: {{ $shiftWindow }}
                                </p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-alertred/15 text-alertred border border-alertred/30 text-xs font-bold uppercase tracking-wide shrink-0">
                                Absent
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

    <!-- 7-DAY ATTENDANCE TREND CHART -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="text-base font-bold text-charcoal">7-Day Attendance Overview</h3>
                <p class="text-xs text-gray-500">Daily On-Time vs. Late arrivals across the past week</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.attendance') }}" class="text-xs font-semibold text-forest hover:underline">
                    Open Scanner →
                </a>
                <a href="{{ route('admin.reports', ['period' => 'weekly']) }}" class="text-xs font-semibold text-problue hover:underline">
                    Weekly Report →
                </a>
            </div>
        </div>
        <div class="relative h-64 w-full">
            <canvas id="attendanceTrendChart"></canvas>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('attendanceTrendChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'On Time',
                        data: @json($presentTrend),
                        backgroundColor: '#166534',
                        borderRadius: 6,
                    },
                    {
                        label: 'Late',
                        data: @json($lateTrend),
                        backgroundColor: '#dc2626',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    });
</script>
@endsection