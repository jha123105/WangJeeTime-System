@extends('layouts.app')

@section('title', 'Attendance & Time-Tracking')
@section('page-title', 'Attendance & Time-Tracking')

@section('content')
<div class="space-y-6">

    <!-- Success / Error Flash Banners -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-success text-white shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span class="font-semibold text-sm sm:text-base">{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-alertred text-white shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A2 2 0 004.62 19.5h14.76a2 2 0 001.73-2.82l-7.4-12.82a2 2 0 00-3.42 0z"/>
                </svg>
                <span class="font-semibold text-sm sm:text-base">{{ session('error') }}</span>
            </div>
        </div>
    @endif

    <!-- UNIFIED PANEL: QR SCANNER + MANUAL PIN ENTRY (Single Row on Desktop) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-6 max-w-6xl mx-auto w-full">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-center">

            <!-- LEFT: CAMERA QR SCANNER -->
            <div class="lg:col-span-7">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="p-2 rounded-lg bg-problue/10 text-problue">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-charcoal">Scan Employee QR ID</h3>
                            <p class="text-xs text-gray-500">Align the QR code within the frame.</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span id="live-clock" class="px-3 py-1.5 rounded-lg bg-softbg text-charcoal font-mono text-xs font-bold">
                            --:--:--
                        </span>
                        <button
                            type="button"
                            id="restart-camera-btn"
                            onclick="startQrScanner()"
                            class="px-3 py-1.5 bg-forest hover:bg-forest-dark text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                        >
                            Restart Camera
                        </button>
                    </div>
                </div>

                <!-- Camera Viewport -->
                <div class="w-full">
                    <div id="qr-reader" class="w-full rounded-xl overflow-hidden border-2 border-forest/30 bg-black min-h-[250px] sm:min-h-[280px]"></div>
                    <p id="camera-status" class="text-center text-xs text-gray-500 mt-2">
                        Initializing camera...
                    </p>
                </div>

                <!-- Hidden Form Auto-Submitted on Successful QR Scan -->
                <form id="qr-submit-form" method="POST" action="{{ route('admin.attendance.log') }}" class="hidden">
                    @csrf
                    <input type="hidden" name="method" value="qr">
                    <input type="hidden" name="code" id="qr-code-input">
                </form>
            </div>

            <!-- RIGHT: MANUAL PIN ENTRY (BACKUP) -->
            <div class="lg:col-span-5 pt-6 lg:pt-0 border-t lg:border-t-0 lg:border-l border-gray-200 lg:pl-8">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-charcoal">Manual PIN Entry</h3>
                        <p class="text-xs text-gray-500">Use if QR ID is forgotten or unreadable.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-md bg-warning/20 text-amber-800 text-[11px] font-bold uppercase tracking-wider shrink-0">
                        Backup
                    </span>
                </div>

                <form method="POST" action="{{ route('admin.attendance.log') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="method" value="pin">

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">
                            Employee 4-Digit PIN
                        </label>
                        <input
                            type="text"
                            name="code"
                            maxlength="4"
                            required
                            autocomplete="off"
                            placeholder="Enter PIN"
                            class="w-full px-4 py-3 text-center tracking-[0.4em] font-mono text-2xl border border-gray-300 rounded-xl text-charcoal focus:outline-none focus:ring-2 focus:ring-problue/40 focus:border-problue"
                        >
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2.5 bg-problue hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Submit PIN
                    </button>
                </form>

                <div class="mt-5 pt-4 border-t border-gray-100 text-xs text-gray-500 space-y-1.5">
                    <p><strong class="text-charcoal">1st scan / PIN:</strong> Records Time In (enforces grace period if scheduled).</p>
                    <p><strong class="text-charcoal">2nd scan / PIN:</strong> Records Time Out &amp; computes total hours.</p>
                </div>
            </div>

        </div>
    </div>

    <!-- LIVE ATTENDANCE LOG & FILTERS -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-gray-200 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <h3 class="text-base font-bold text-charcoal">Live Attendance Log</h3>

                <!-- Quick Range Filter Tabs -->
                <div class="flex flex-wrap gap-1.5">
                    @php
                        $ranges = [
                            'today' => "Today's Log",
                            'week'  => 'This Week',
                            'month' => 'This Month',
                            'all'   => 'All Logs',
                        ];
                    @endphp
                    @foreach($ranges as $key => $label)
                        <a
                            href="{{ route('admin.attendance', ['range' => $key, 'status' => $status, 'search' => $search]) }}"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition
                            {{ $range === $key ? 'bg-forest text-white shadow-sm' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Detailed Filter Controls -->
            <form method="GET" action="{{ route('admin.attendance') }}" class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2.5">
                <input type="hidden" name="range" value="{{ $range === 'custom' ? 'custom' : $range }}">

                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search employee name..."
                    class="w-full sm:w-auto px-3.5 py-2 bg-softbg border border-gray-300 rounded-lg text-xs sm:text-sm text-charcoal focus:outline-none focus:border-problue"
                >

                <div class="grid grid-cols-2 sm:flex items-center gap-2.5">
                    <input
                        type="date"
                        name="date"
                        value="{{ $date }}"
                        onchange="this.form.range.value='custom'; this.form.submit()"
                        class="w-full sm:w-auto px-3 py-2 bg-softbg border border-gray-300 rounded-lg text-xs sm:text-sm text-charcoal"
                    >

                    <select
                        name="status"
                        onchange="this.form.submit()"
                        class="w-full sm:w-auto px-3 py-2 bg-softbg border border-gray-300 rounded-lg text-xs sm:text-sm text-charcoal"
                    >
                        <option value="">All Statuses</option>
                        <option value="present" {{ $status === 'present' ? 'selected' : '' }}>Present (On Time)</option>
                        <option value="unscheduled" {{ $status === 'unscheduled' ? 'selected' : '' }}>Unscheduled (Verbal)</option>
                        <option value="late" {{ $status === 'late' ? 'selected' : '' }}>Late</option>
                        <option value="undertime" {{ $status === 'undertime' ? 'selected' : '' }}>Undertime</option>
                        <option value="absent" {{ $status === 'absent' ? 'selected' : '' }}>Absent</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 sm:flex-initial px-3.5 py-2 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-lg transition cursor-pointer">
                        Filter
                    </button>

                    @if($range !== 'today' || $status || $search || $date)
                        <a href="{{ route('admin.attendance') }}" class="text-xs text-gray-500 hover:text-alertred underline ml-1">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- MOBILE VIEW: ATTENDANCE LOG CARDS (No Horizontal Scroll) -->
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($attendances as $log)
                @php
                    $st = strtolower((string) $log->status);
                    $badgeClass = match($st) {
                        'late', 'absent' => 'bg-alertred/15 text-alertred',
                        'undertime'      => 'bg-warning/25 text-amber-800',
                        'unscheduled'    => 'bg-problue/15 text-problue',
                        default          => 'bg-success/15 text-forest',
                    };
                    $badgeLabel = match($st) {
                        'present'     => 'Present',
                        'unscheduled' => 'Unscheduled',
                        default       => ucfirst($st),
                    };
                @endphp
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-sm text-charcoal truncate">{{ $log->employee?->full_name ?? 'Archived Staff' }}</p>
                            <p class="text-xs text-gray-500 truncate">{{ $log->employee?->position ?? '' }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold uppercase shrink-0 {{ $badgeClass }}">
                            {{ $badgeLabel }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-gray-500">
                        <span>{{ $log->date ? \Carbon\Carbon::parse($log->date)->format('M d, Y') : '—' }}</span>
                        <span class="uppercase font-semibold text-gray-600">Via {{ $log->method ?? 'qr' }}</span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-gray-100 text-center">
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-[10px] uppercase text-gray-500 font-semibold">Time In</span>
                            <span class="block font-mono text-[11px] font-bold text-charcoal mt-0.5">
                                {{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i A') : '—' }}
                            </span>
                        </div>
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-[10px] uppercase text-gray-500 font-semibold">Time Out</span>
                            <span class="block font-mono text-[11px] font-bold text-charcoal mt-0.5">
                                {{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('h:i A') : '—' }}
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
                    No attendance logs found for the selected filter.
                </div>
            @endforelse
        </div>

        <!-- DESKTOP VIEW: ATTENDANCE LOG TABLE -->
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
                    @forelse($attendances as $log)
                        @php
                            $st = strtolower((string) $log->status);
                            $badgeClass = match($st) {
                                'late', 'absent' => 'bg-alertred/15 text-alertred',
                                'undertime'      => 'bg-warning/25 text-amber-800',
                                'unscheduled'    => 'bg-problue/15 text-problue',
                                default          => 'bg-success/15 text-forest',
                            };
                            $badgeLabel = match($st) {
                                'present'     => 'Present',
                                'unscheduled' => 'Unscheduled',
                                default       => ucfirst($st),
                            };
                        @endphp
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5 font-semibold">
                                {{ $log->employee?->full_name ?? 'Archived Staff' }}
                                <span class="block text-xs font-normal text-gray-500">{{ $log->employee?->position ?? '' }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                {{ $log->date ? \Carbon\Carbon::parse($log->date)->format('M d, Y') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                {{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i:s A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                {{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('h:i:s A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                {{ $log->total_hours > 0 ? number_format($log->total_hours, 2) . ' hrs' : '—' }}
                            </td>
                            <td class="px-5 py-3.5 uppercase text-xs font-semibold text-gray-500">
                                {{ $log->method ?? 'qr' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold uppercase {{ $badgeClass }}">
                                    {{ $badgeLabel }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                No attendance logs found for the selected filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attendances->hasPages())
            <div class="px-4 sm:px-5 py-3 border-t border-gray-100">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>

</div>

<style>
    #qr-reader video {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        border-radius: 0.75rem;
    }
</style>

<!-- HTML5 QR Code Scanner Library -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<script>
    function updateClock() {
        document.getElementById('live-clock').textContent = new Date().toLocaleTimeString([], {
            hour: '2-digit', minute: '2-digit', second: '2-digit'
        });
    }
    updateClock();
    setInterval(updateClock, 1000);

    let html5QrCode = null;
    let isSubmitting = false;

    async function startQrScanner() {
        const statusEl = document.getElementById('camera-status');
        statusEl.textContent = 'Starting camera...';
        statusEl.classList.remove('text-alertred');

        try {
            if (html5QrCode && html5QrCode.isScanning) {
                await html5QrCode.stop();
            }

            html5QrCode = new Html5Qrcode("qr-reader");

            const config = {
                fps: 10,
                qrbox: { width: 220, height: 220 },
                aspectRatio: 1.333
            };

            await html5QrCode.start(
                { facingMode: "environment" },
                config,
                async (decodedText) => {
                    if (isSubmitting) return;
                    isSubmitting = true;
                    statusEl.textContent = 'QR Detected! Recording attendance...';

                    try {
                        await html5QrCode.stop();
                    } catch (e) {}

                    document.getElementById('qr-code-input').value = decodedText;
                    document.getElementById('qr-submit-form').submit();
                },
                () => {}
            );

            statusEl.textContent = 'Camera active — hold employee QR ID in front of the lens.';
        } catch (err) {
            statusEl.textContent = 'Unable to access camera. Allow browser camera permission or use Manual PIN Entry.';
            statusEl.classList.add('text-alertred');
        }
    }

    document.addEventListener('DOMContentLoaded', startQrScanner);
</script>
@endsection