@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('page-title', 'Admin Dashboard')

@section('content')
<div class="space-y-6">

    <!-- KPI Summary Cards (Prioritizes Weekly Hours & Today's Status) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl shadow-sm border-2 border-problue/30 p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-problue">Total Hours This Week</p>
            <p class="text-3xl font-extrabold text-charcoal mt-2">{{ number_format($weeklyHours, 2) }} <span class="text-base font-semibold text-gray-500">hrs</span></p>
            <p class="text-xs text-gray-400 mt-1">{{ now()->startOfWeek()->format('M d') }} – {{ now()->endOfWeek()->format('M d, Y') }}</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border-2 border-alertred/30 p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-alertred">Late & Absent Today</p>
            <p class="text-3xl font-extrabold text-alertred mt-2">{{ $lateEmployees->count() + $absentEmployees->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ $lateEmployees->count() }} Late • {{ $absentEmployees->count() }} Absent</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">On Time Today</p>
            <p class="text-3xl font-extrabold text-forest mt-2">{{ $presentToday }}</p>
            <p class="text-xs text-gray-400 mt-1">{{ now()->format('l, M d, Y') }}</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Active Employees</p>
            <p class="text-3xl font-extrabold text-charcoal mt-2">{{ $totalEmployees }}</p>
            <p class="text-xs text-gray-400 mt-1">Registered in roster</p>
        </div>
    </div>

    <!-- Priority Row: Late & Absent Today List + 7-Day Trend -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- LEFT: LATE & ABSENT TODAY ALERT LIST (Q6 & Q7) -->
        <div class="lg:col-span-5 bg-white rounded-2xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-charcoal">Late & Absent Today</h3>
                    <p class="text-xs text-gray-500">{{ now()->format('l, M d, Y') }}</p>
                </div>
                <a href="{{ route('admin.attendance') }}" class="text-xs font-semibold text-forest hover:underline">
                    Open Scanner →
                </a>
            </div>

            @if($lateEmployees->isEmpty() && $absentEmployees->isEmpty())
                <div class="py-8 text-center rounded-xl bg-success/10 border border-forest/20 px-4">
                    <p class="text-sm font-bold text-forest">All scheduled employees are on time today!</p>
                    <p class="text-xs text-gray-500 mt-1">No late arrivals or absences recorded.</p>
                </div>
            @else
                <div class="divide-y divide-gray-100">
                    <!-- Late Employees (Red "Late" Badge) -->
                    @foreach($lateEmployees as $log)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-charcoal truncate">{{ $log->employee->full_name ?? 'Employee' }}</p>
                                <p class="text-xs text-gray-500 font-mono">
                                    Time In: {{ $log->time_in ? $log->time_in->format('h:i A') : '—' }}
                                </p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-alertred text-white text-xs font-bold uppercase tracking-wide shrink-0 shadow-xs">
                                Late
                            </span>
                        </div>
                    @endforeach

                    <!-- Absent Employees (Scheduled Today, No Time-In) -->
                    @foreach($absentEmployees as $emp)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-charcoal truncate">{{ $emp->full_name }}</p>
                                <p class="text-xs text-gray-500 truncate">{{ $emp->position ?? 'Scheduled today • No log' }}</p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-alertred/15 text-alertred border border-alertred/30 text-xs font-bold uppercase tracking-wide shrink-0">
                                Absent
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- RIGHT: 7-DAY ATTENDANCE CHART -->
        <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-200 p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-charcoal">7-Day Attendance Overview</h3>
                    <p class="text-xs text-gray-500">Daily On-Time vs. Late count</p>
                </div>
                <a href="{{ route('admin.reports', ['period' => 'weekly']) }}" class="text-xs font-semibold text-problue hover:underline">
                    Weekly Report →
                </a>
            </div>
            <div class="relative h-64 w-full">
                <canvas id="attendanceTrendChart"></canvas>
            </div>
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