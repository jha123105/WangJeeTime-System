@extends('layouts.app')

@section('title', 'Attendance Reports')
@section('page-title', 'Attendance Reports & Exports')

@section('content')
<div class="space-y-6">

    <!-- Filter & One-Click Export Bar -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 space-y-4">
        <!-- One-Click Period Presets (Daily / Weekly / Monthly) -->
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-100">
            <span class="text-xs font-bold uppercase tracking-wider text-charcoal">One-Click Reports:</span>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.reports', ['period' => 'daily', 'status' => $status]) }}"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ ($period ?? '') === 'daily' ? 'bg-forest text-white shadow-xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
                >
                    Daily Report (Today)
                </a>
                <a
                    href="{{ route('admin.reports', ['period' => 'weekly', 'status' => $status]) }}"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ ($period ?? '') === 'weekly' ? 'bg-forest text-white shadow-xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
                >
                    Weekly Report
                </a>
                <a
                    href="{{ route('admin.reports', ['period' => 'monthly', 'status' => $status]) }}"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ ($period ?? '') === 'monthly' ? 'bg-forest text-white shadow-xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
                >
                    Monthly Report
                </a>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
            <form method="GET" action="{{ route('admin.reports') }}" class="grid grid-cols-1 sm:flex sm:flex-wrap items-end gap-3">
                <div class="grid grid-cols-2 gap-2.5 sm:flex sm:gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Start Date</label>
                        <input
                            type="date"
                            name="start_date"
                            value="{{ $startDate }}"
                            class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-lg text-xs sm:text-sm text-charcoal"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">End Date</label>
                        <input
                            type="date"
                            name="end_date"
                            value="{{ $endDate }}"
                            class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-lg text-xs sm:text-sm text-charcoal"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Status</label>
                    <select
                        name="status"
                        class="w-full sm:w-auto px-3.5 py-2 bg-softbg border border-gray-300 rounded-lg text-xs sm:text-sm text-charcoal"
                    >
                        <option value="">All Statuses</option>
                        <option value="present" {{ $status === 'present' ? 'selected' : '' }}>On Time</option>
                        <option value="late" {{ $status === 'late' ? 'selected' : '' }}>Late</option>
                    </select>
                </div>

                <button type="submit" class="w-full sm:w-auto px-4 py-2 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-lg transition cursor-pointer">
                    Generate Report
                </button>
            </form>

            <!-- One-Click Exports (Both Excel & PDF) -->
            <div class="grid grid-cols-2 sm:flex items-center gap-2.5">
                <a
                    href="{{ route('admin.reports.export.csv', ['start_date' => $startDate, 'end_date' => $endDate, 'status' => $status]) }}"
                    class="text-center px-4 py-2 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-lg shadow-sm transition"
                >
                    Export Excel
                </a>

                <a
                    href="{{ route('admin.reports.export.pdf', ['start_date' => $startDate, 'end_date' => $endDate, 'status' => $status]) }}"
                    class="text-center px-4 py-2 bg-charcoal hover:bg-gray-800 text-white text-xs sm:text-sm font-semibold rounded-lg shadow-sm transition"
                >
                    Export PDF
                </a>
            </div>
        </div>
    </div>

    <!-- Summary Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase">Total Logs</p>
            <p class="text-2xl font-extrabold text-charcoal mt-1">{{ $summary['total_logs'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase">On Time</p>
            <p class="text-2xl font-extrabold text-forest mt-1">{{ $summary['present'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase">Late</p>
            <p class="text-2xl font-extrabold text-alertred mt-1">{{ $summary['late'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase">Total Hours</p>
            <p class="text-2xl font-extrabold text-problue mt-1">{{ number_format($summary['total_hours'], 2) }} hrs</p>
        </div>
    </div>

    <!-- Report Container -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        <!-- MOBILE VIEW: REPORT CARDS (No Horizontal Scroll) -->
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($logs as $log)
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-sm text-charcoal truncate">{{ $log->employee->full_name ?? 'N/A' }}</p>
                            <p class="text-xs text-gray-500 truncate">{{ $log->employee->position ?? '' }}</p>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold uppercase
                                {{ $log->status === 'late' ? 'bg-alertred/15 text-alertred' : 'bg-success/15 text-forest' }}">
                                {{ $log->status === 'present' ? 'On Time' : $log->status }}
                            </span>
                            @if(($log->undertime_minutes ?? 0) > 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-warning/20 text-amber-800">
                                    Undertime: {{ $log->undertime_minutes }}m
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-gray-500">
                        <span>{{ $log->date->format('M d, Y') }}</span>
                        <span class="uppercase font-semibold text-gray-600">Via {{ $log->method }}</span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-gray-100 text-center">
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-[10px] uppercase text-gray-500 font-semibold">Time In</span>
                            <span class="block font-mono text-[11px] font-bold text-charcoal mt-0.5">
                                {{ $log->time_in ? $log->time_in->format('h:i A') : '—' }}
                            </span>
                        </div>
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-[10px] uppercase text-gray-500 font-semibold">Time Out</span>
                            <span class="block font-mono text-[11px] font-bold text-charcoal mt-0.5">
                                {{ $log->time_out ? $log->time_out->format('h:i A') : '—' }}
                            </span>
                        </div>
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-[10px] uppercase text-gray-500 font-semibold">Hours</span>
                            <span class="block font-mono text-[11px] font-bold text-problue mt-0.5">
                                {{ $log->total_hours > 0 ? number_format($log->total_hours, 2) . 'h' : '—' }}
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-gray-500">
                    No records found for this date range.
                </div>
            @endforelse
        </div>

        <!-- DESKTOP VIEW: REPORT TABLE -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-5 py-3.5">Employee</th>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Time In</th>
                        <th class="px-5 py-3.5">Time Out</th>
                        <th class="px-5 py-3.5">Total Hours</th>
                        <th class="px-5 py-3.5">Method</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($logs as $log)
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5 font-semibold">
                                {{ $log->employee->full_name ?? 'N/A' }}
                                <span class="block text-xs font-normal text-gray-500">{{ $log->employee->position ?? '' }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $log->date->format('M d, Y') }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                {{ $log->time_in ? $log->time_in->format('h:i:s A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                {{ $log->time_out ? $log->time_out->format('h:i:s A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                {{ $log->total_hours > 0 ? number_format($log->total_hours, 2) . ' hrs' : '—' }}
                            </td>
                            <td class="px-5 py-3.5 uppercase text-xs font-semibold text-gray-500">
                                {{ $log->method }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold uppercase
                                        {{ $log->status === 'late' ? 'bg-alertred/15 text-alertred' : 'bg-success/15 text-forest' }}">
                                        {{ $log->status === 'present' ? 'On Time' : $log->status }}
                                    </span>
                                    @if(($log->undertime_minutes ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-warning/20 text-amber-800">
                                            -{{ $log->undertime_minutes }}m UT
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                No records found for this date range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-4 sm:px-5 py-3 border-t border-gray-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

</div>
@endsection