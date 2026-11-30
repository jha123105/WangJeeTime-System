@extends('layouts.employee')

@section('title', 'My Schedule')
@section('page-title', 'My Schedule')

@section('content')
<div class="space-y-5">

    <!-- Header & Summary -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-charcoal">Assigned Work Schedule</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Current week ({{ now()->startOfWeek()->format('M d') }} – {{ now()->endOfWeek()->format('M d, Y') }}) •
                <strong class="text-charcoal">{{ $assignedDaysCount }} Shift Day(s)</strong>
            </p>
        </div>

        @if($nextShift)
            <div class="px-3.5 py-2 rounded-xl bg-success/10 border border-forest/25 text-xs">
                <span class="font-bold text-forest">Next Shift ({{ $nextShift['badge'] }}):</span>
                <span class="font-mono font-semibold text-charcoal ml-1">
                    {{ $nextShift['day_name'] }} • {{ $nextShift['start_formatted'] }} – {{ $nextShift['end_formatted'] }}
                </span>
            </div>
        @endif
    </div>

    <!-- SCHEDULE LIST CONTAINER -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        <!-- MOBILE VIEW: STACKED DAY CARDS (No Horizontal Scroll) -->
        <div class="md:hidden divide-y divide-gray-200">
            @foreach($weeklyRoster as $slot)
                <div class="p-4 flex items-center justify-between gap-3 {{ $slot['is_today'] ? 'bg-forest/5' : '' }}">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <p class="font-bold text-sm text-charcoal">{{ $slot['day_name'] }}</p>
                            @if($slot['is_today'])
                                <span class="px-2 py-0.5 rounded-full bg-forest text-white text-[10px] font-bold uppercase">
                                    Today
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $slot['date_formatted'] }}</p>
                    </div>

                    <div class="text-right shrink-0">
                        @if($slot['has_shift'])
                            <p class="font-mono text-xs font-bold text-forest">
                                {{ $slot['start_formatted'] }} – {{ $slot['end_formatted'] }}
                            </p>
                            <p class="text-[11px] text-gray-500 mt-0.5">
                                Grace: {{ $slot['grace_minutes'] }} mins
                            </p>
                        @else
                            <span class="px-2.5 py-1 rounded-full bg-softbg text-gray-500 text-xs font-semibold">
                                Rest Day
                            </span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <!-- DESKTOP VIEW: WEEKLY SCHEDULE TABLE -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-5 py-3.5">Day</th>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Shift Hours</th>
                        <th class="px-5 py-3.5">Grace Period</th>
                        <th class="px-5 py-3.5 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @foreach($weeklyRoster as $slot)
                        <tr class="{{ $slot['is_today'] ? 'bg-forest/5' : 'hover:bg-softbg/60' }} transition">
                            <td class="px-5 py-3.5 font-bold">
                                {{ $slot['day_name'] }}
                                @if($slot['is_today'])
                                    <span class="ml-2 px-2 py-0.5 rounded-full bg-forest text-white text-[10px] font-bold uppercase">
                                        Today
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ $slot['date_formatted'] }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold">
                                @if($slot['has_shift'])
                                    {{ $slot['start_formatted'] }} – {{ $slot['end_formatted'] }}
                                @else
                                    <span class="text-gray-400 font-sans font-normal">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">
                                {{ $slot['has_shift'] ? $slot['grace_minutes'] . ' mins' : '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if($slot['has_shift'])
                                    <span class="px-2.5 py-1 rounded-full bg-success/15 text-forest text-xs font-bold uppercase">
                                        Scheduled
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-softbg text-gray-500 text-xs font-semibold">
                                        Rest Day
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    </div>

</div>
@endsection