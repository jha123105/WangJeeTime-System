@extends('layouts.employee')

@section('title', 'My Attendance')
@section('page-title', 'My Attendance History')

@section('content')
<div class="space-y-5">

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('employee.attendance', ['period' => 'week', 'status' => $status]) }}"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $period === 'week' ? 'bg-forest text-white shadow-xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
            >
                This Week
            </a>
            <a
                href="{{ route('employee.attendance', ['period' => 'month', 'status' => $status]) }}"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $period === 'month' ? 'bg-forest text-white shadow-xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
            >
                This Month
            </a>
            <a
                href="{{ route('employee.attendance', ['period' => 'all', 'status' => $status]) }}"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $period === 'all' ? 'bg-forest text-white shadow-xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
            >
                All History
            </a>
        </div>

        <form method="GET" action="{{ route('employee.attendance') }}" class="flex items-center gap-2">
            <input type="hidden" name="period" value="{{ $period }}">
            <select
                name="status"
                onchange="this.form.submit()"
                class="w-full sm:w-auto px-3 py-1.5 bg-softbg border border-gray-300 rounded-lg text-xs font-semibold text-charcoal"
            >
                <option value="">All Statuses</option>
                <option value="present" {{ $status === 'present' ? 'selected' : '' }}>On Time</option>
                <option value="late" {{ $status === 'late' ? 'selected' : '' }}>Late</option>
            </select>
        </form>
    </div>

    <!-- Summary Counters -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-[11px] font-bold uppercase text-gray-400">Days Logged</p>
            <p class="text-2xl font-extrabold text-charcoal mt-1">{{ $summary['total_days'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-[11px] font-bold uppercase text-gray-400">On Time</p>
            <p class="text-2xl font-extrabold text-forest mt-1">{{ $summary['on_time'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-[11px] font-bold uppercase text-gray-400">Late</p>
            <p class="text-2xl font-extrabold text-alertred mt-1">{{ $summary['late'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-[11px] font-bold uppercase text-gray-400">Total Hours</p>
            <p class="text-2xl font-extrabold text-problue mt-1">{{ number_format($summary['total_hours'], 2) }}h</p>
        </div>
    </div>

    <!-- ATTENDANCE HISTORY CONTAINER -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        <!-- MOBILE VIEW: STACKED LOG CARDS (No Horizontal Scroll) -->
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($logs as $log)
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-bold text-sm text-charcoal">{{ $log->date->format('D, M d, Y') }}</p>
                            <p class="text-[11px] text-gray-400 uppercase font-semibold mt-0.5">
                                Verified via {{ $log->method }}
                            </p>
                        </div>

                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase
                                {{ $log->status === 'late' ? 'bg-alertred text-white' : 'bg-success/15 text-forest' }}">
                                {{ $log->status === 'present' ? 'On Time' : $log->status }}
                            </span>
                            @if(($log->undertime_minutes ?? 0) > 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-warning/20 text-amber-800">
                                    -{{ $log->undertime_minutes }}m UT
                                </span>
                            @endif
                        </div>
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
                                {{ $log->time_out ? $log->time_out->format('h:i A') : 'Active' }}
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
                    No attendance records found for this filter.
                </div>
            @endforelse
        </div>

        <!-- DESKTOP VIEW: ATTENDANCE HISTORY TABLE -->
        <div class="hidden md:block overflow-auto max-h-[420px]">
            <table class="w-full text-left border-collapse">
                <thead class="sticky top-0 z-10">
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Time In</th>
                        <th class="px-5 py-3.5">Time Out</th>
                        <th class="px-5 py-3.5">Total Hours</th>
                        <th class="px-5 py-3.5">Method</th>
                        <th class="px-5 py-3.5 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($logs as $log)
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5 font-semibold whitespace-nowrap">
                                {{ $log->date->format('D, M d, Y') }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                {{ $log->time_in ? $log->time_in->format('h:i:s A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                {{ $log->time_out ? $log->time_out->format('h:i:s A') : 'Active' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-problue whitespace-nowrap">
                                {{ $log->total_hours > 0 ? number_format($log->total_hours, 2) . ' hrs' : '—' }}
                            </td>
                            <td class="px-5 py-3.5 uppercase text-xs font-semibold text-gray-500">
                                {{ $log->method }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase
                                        {{ $log->status === 'late' ? 'bg-alertred text-white' : 'bg-success/15 text-forest' }}">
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
                            <td colspan="6" class="px-5 py-10 text-center text-gray-500">
                                No attendance records found for this filter.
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