@extends('layouts.employee')

@section('title', 'My Dashboard')
@section('page-title', 'My Dashboard')

@section('content')
<div class="space-y-5">

    <!-- Flash Banners -->
    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-success text-white text-xs sm:text-sm font-semibold shadow-xs">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="p-3.5 rounded-xl bg-alertred text-white text-xs sm:text-sm font-semibold shadow-xs">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 rounded-xl bg-alertred text-white text-xs sm:text-sm shadow-xs">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Employee Welcome Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="px-2.5 py-0.5 rounded-full bg-forest/10 text-forest text-[11px] font-bold uppercase tracking-wider">
                Welcome Back
            </span>
            <h2 class="text-xl font-extrabold text-charcoal mt-1.5">
                {{ $employee->full_name ?? $user->name }}
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                {{ $employee->position ?? 'Wangjee Agribiotech Staff' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if($employee && !empty($employee->qr_code))
                <div class="bg-softbg border border-gray-200 rounded-xl px-3.5 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">QR ID</span>
                    <span class="block font-mono text-xs font-bold text-charcoal mt-0.5">{{ $employee->qr_code }}</span>
                </div>
            @endif

            <div class="bg-softbg border border-gray-200 rounded-xl px-3.5 py-2">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Today's Log</span>
                @if(!$todayAttendance)
                    <span class="block text-xs font-bold text-gray-500 mt-0.5">Not Timed In</span>
                @elseif(is_null($todayAttendance->time_out))
                    <span class="block text-xs font-bold text-forest mt-0.5">
                        In at {{ $todayAttendance->time_in->format('h:i A') }}
                    </span>
                @else
                    <span class="block text-xs font-bold text-problue mt-0.5">
                        Completed ({{ number_format($todayAttendance->total_hours, 2) }} hrs)
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- OVERVIEW CARDS: NEXT SHIFT + HOURS WORKED THIS WEEK + THIS MONTH -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        <!-- CARD 1: NEXT ASSIGNED SHIFT -->
        <div class="bg-white rounded-2xl shadow-sm border-2 border-forest/30 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-forest">Next Shift</span>
                    @if($nextShift)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase
                            {{ $nextShift['badge'] === 'Today' ? 'bg-forest text-white' : 'bg-success/15 text-forest' }}">
                            {{ $nextShift['badge'] }}
                        </span>
                    @endif
                </div>

                @if($nextShift)
                    <p class="text-xl font-extrabold text-charcoal mt-3">
                        {{ $nextShift['day_name'] }}
                    </p>
                    <p class="text-xs text-gray-500">{{ $nextShift['date_formatted'] }}</p>

                    <div class="mt-3 p-3 rounded-xl bg-softbg border border-gray-200">
                        <p class="font-mono text-sm font-bold text-charcoal">
                            {{ $nextShift['start_formatted'] }} – {{ $nextShift['end_formatted'] }}
                        </p>
                        <p class="text-[11px] text-gray-500 mt-0.5">
                            Grace Period: {{ $nextShift['grace_minutes'] }} mins
                        </p>
                    </div>
                @else
                    <p class="text-base font-bold text-charcoal mt-4">No Upcoming Shift</p>
                    <p class="text-xs text-gray-500 mt-1">
                        You currently have no assigned shifts on the roster.
                    </p>
                @endif
            </div>

            <div class="pt-3 mt-3 border-t border-gray-100">
                <a href="{{ route('employee.schedule') }}" class="text-xs font-semibold text-forest hover:underline">
                    View Full Weekly Schedule →
                </a>
            </div>
        </div>

        <!-- CARD 2: HOURS WORKED THIS WEEK -->
        <div class="bg-white rounded-2xl shadow-sm border-2 border-problue/30 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-problue">Hours This Week</span>
                    <span class="text-[11px] text-gray-400 font-medium">
                        {{ now()->startOfWeek()->format('M d') }} – {{ now()->endOfWeek()->format('M d') }}
                    </span>
                </div>

                <p class="text-4xl font-extrabold text-charcoal mt-4">
                    {{ number_format($weeklyHours, 2) }}
                    <span class="text-base font-semibold text-gray-500">hrs</span>
                </p>

                <p class="text-xs text-gray-500 mt-2">
                    Total completed work hours for the current week.
                </p>
            </div>

            <div class="pt-3 mt-3 border-t border-gray-100">
                <a href="{{ route('employee.attendance', ['period' => 'week']) }}" class="text-xs font-semibold text-problue hover:underline">
                    View This Week's Logs →
                </a>
            </div>
        </div>

        <!-- CARD 3: HOURS WORKED THIS MONTH -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Hours This Month</span>
                    <span class="text-[11px] text-gray-400 font-medium">
                        {{ now()->format('F Y') }}
                    </span>
                </div>

                <p class="text-4xl font-extrabold text-charcoal mt-4">
                    {{ number_format($monthlyHours, 2) }}
                    <span class="text-base font-semibold text-gray-500">hrs</span>
                </p>

                <p class="text-xs text-gray-500 mt-2">
                    Cumulative hours logged in {{ now()->format('F') }}.
                </p>
            </div>

            <div class="pt-3 mt-3 border-t border-gray-100">
                <a href="{{ route('employee.attendance', ['period' => 'month']) }}" class="text-xs font-semibold text-charcoal hover:underline">
                    View Monthly History →
                </a>
            </div>
        </div>

    </div>

    <!-- RECENT ATTENDANCE PREVIEW -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-charcoal">Recent Attendance Logs</h3>
                <p class="text-xs text-gray-500 mt-0.5">Your latest recorded Time In and Time Out entries.</p>
            </div>
            <a href="{{ route('employee.attendance') }}" class="text-xs font-semibold text-problue hover:underline">
                View All →
            </a>
        </div>

        <div class="divide-y divide-gray-100">
            @forelse($recentLogs as $log)
                <div class="p-4 sm:px-5 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-charcoal">{{ $log->date->format('D, M d, Y') }}</p>
                        <p class="text-xs text-gray-500 font-mono mt-0.5">
                            In: {{ $log->time_in ? $log->time_in->format('h:i A') : '—' }} •
                            Out: {{ $log->time_out ? $log->time_out->format('h:i A') : 'Active' }}
                            @if($log->total_hours > 0)
                                ({{ number_format($log->total_hours, 2) }} hrs)
                            @endif
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase shrink-0
                        {{ $log->status === 'late' ? 'bg-alertred text-white' : 'bg-success/15 text-forest' }}">
                        {{ $log->status === 'present' ? 'On Time' : $log->status }}
                    </span>
                </div>
            @empty
                <div class="px-5 py-8 text-center text-sm text-gray-500">
                    No attendance logs recorded yet.
                </div>
            @endforelse
        </div>
    </div>

    <!-- ACCOUNT SECURITY (CHANGE PASSWORD) -->
    <details class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden group">
        <summary class="px-5 py-4 cursor-pointer list-none flex items-center justify-between text-xs sm:text-sm font-bold text-charcoal hover:bg-softbg/60 transition">
            <span>Change Account Password</span>
            <span class="text-xs font-semibold text-problue group-open:hidden">Expand</span>
            <span class="text-xs font-semibold text-gray-400 hidden group-open:inline">Hide</span>
        </summary>

        <form method="POST" action="{{ route('employee.password.update') }}" class="p-5 pt-2 border-t border-gray-100 space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-charcoal mb-1">Current Password</label>
                <input
                    type="password"
                    name="current_password"
                    required
                    class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">New Password</label>
                    <input
                        type="password"
                        name="password"
                        required
                        minlength="6"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Confirm New Password</label>
                    <input
                        type="password"
                        name="password_confirmation"
                        required
                        minlength="6"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>
            </div>

            <div class="pt-1 flex justify-end">
                <button
                    type="submit"
                    class="w-full sm:w-auto px-4 py-2 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer"
                >
                    Update Password
                </button>
            </div>
        </form>
    </details>

</div>
@endsection