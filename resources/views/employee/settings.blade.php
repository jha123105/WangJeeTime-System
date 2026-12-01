@extends('layouts.employee')

@section('title', 'Account Settings')
@section('page-title', 'Account Settings')

@section('content')
@php
    $employee = $employee ?? \App\Models\Employee::where('user_id', auth()->id())->first();
    $user     = $user ?? auth()->user();
@endphp

<div x-data="employeeSettings()" class="max-w-4xl space-y-6">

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

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- =============================================================== -->
        <!-- LEFT COLUMN: READ-ONLY EMPLOYEE PROFILE & ATTENDANCE ID         -->
        <!-- =============================================================== -->
        <div class="lg:col-span-5 bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 space-y-5">
            <div class="flex items-center gap-3.5 border-b border-gray-100 pb-4">
                @if(!empty($employee?->photo_path))
                    <img
                        src="{{ asset('storage/' . $employee->photo_path) }}"
                        alt="{{ $employee->full_name }}"
                        class="w-14 h-14 rounded-2xl object-cover border border-gray-200 shrink-0"
                    >
                @else
                    <div class="w-14 h-14 rounded-2xl bg-forest text-white flex items-center justify-center font-extrabold text-xl shrink-0">
                        {{ strtoupper(substr($employee->full_name ?? $user->name, 0, 1)) }}
                    </div>
                @endif

                <div class="min-w-0">
                    <h2 class="text-base font-bold text-charcoal truncate">
                        {{ $employee->full_name ?? $user->name }}
                    </h2>
                    <p class="text-xs text-gray-500 truncate">
                        {{ $employee->position ?? 'Employee' }}
                    </p>
                </div>
            </div>

            <div class="space-y-3 text-xs">
                <div class="p-3 rounded-xl bg-softbg border border-gray-200">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Login Email</span>
                    <span class="block font-semibold text-charcoal mt-0.5 break-all">{{ $user->email }}</span>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="p-3 rounded-xl bg-softbg border border-gray-200">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">QR Code ID</span>
                        <span class="block font-mono font-bold text-charcoal mt-0.5">{{ $employee->qr_code ?? '—' }}</span>
                    </div>

                    <div class="p-3 rounded-xl bg-softbg border border-gray-200">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Backup PIN</span>
                        <span class="block font-mono font-bold text-forest mt-0.5">{{ $employee->pin_code ?? '—' }}</span>
                    </div>
                </div>

                @if(!empty($employee?->date_hired))
                    <div class="p-3 rounded-xl bg-softbg border border-gray-200">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Date Hired</span>
                        <span class="block font-semibold text-charcoal mt-0.5">
                            {{ \Carbon\Carbon::parse($employee->date_hired)->format('F d, Y') }}
                        </span>
                    </div>
                @endif
            </div>

            <p class="text-[11px] text-gray-400 leading-relaxed pt-1">
                Need to update your name, email, or lost QR ID card? Please contact an <strong>Admin (Owner/Manager)</strong>.
            </p>
        </div>

        <!-- =============================================================== -->
        <!-- RIGHT COLUMN: CHANGE ACCOUNT PASSWORD FORM                      -->
        <!-- =============================================================== -->
        <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 space-y-5">
            <div class="border-b border-gray-100 pb-4">
                <h2 class="text-base font-bold text-charcoal">Change Account Password</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Choose a password of at least 6 characters to keep your portal account secure.
                </p>
            </div>

            @if($errors->any())
                <div class="p-3.5 rounded-xl bg-alertred/10 border border-alertred/30 text-alertred text-xs font-semibold">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('employee.password.update') }}" class="space-y-4">
                @csrf

                <!-- Current Password -->
                <div>
                    <label for="current_password" class="block text-xs font-bold text-charcoal mb-1.5">
                        Current Password *
                    </label>
                    <div class="relative">
                        <input
                            id="current_password"
                            :type="showCurrent ? 'text' : 'password'"
                            name="current_password"
                            required
                            autocomplete="current-password"
                            placeholder="Enter your current password"
                            class="w-full px-3.5 py-2.5 pr-16 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                        >
                        <button
                            type="button"
                            @click="showCurrent = !showCurrent"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-500 hover:text-charcoal cursor-pointer"
                            x-text="showCurrent ? 'Hide' : 'Show'"
                        ></button>
                    </div>
                </div>

                <!-- New Password -->
                <div>
                    <label for="password" class="block text-xs font-bold text-charcoal mb-1.5">
                        New Password *
                    </label>
                    <div class="relative">
                        <input
                            id="password"
                            :type="showNew ? 'text' : 'password'"
                            name="password"
                            required
                            minlength="6"
                            autocomplete="new-password"
                            placeholder="Minimum 6 characters"
                            class="w-full px-3.5 py-2.5 pr-16 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                        >
                        <button
                            type="button"
                            @click="showNew = !showNew"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-500 hover:text-charcoal cursor-pointer"
                            x-text="showNew ? 'Hide' : 'Show'"
                        ></button>
                    </div>
                </div>

                <!-- Confirm New Password -->
                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-charcoal mb-1.5">
                        Confirm New Password *
                    </label>
                    <div class="relative">
                        <input
                            id="password_confirmation"
                            :type="showConfirm ? 'text' : 'password'"
                            name="password_confirmation"
                            required
                            minlength="6"
                            autocomplete="new-password"
                            placeholder="Re-enter your new password"
                            class="w-full px-3.5 py-2.5 pr-16 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                        >
                        <button
                            type="button"
                            @click="showConfirm = !showConfirm"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-500 hover:text-charcoal cursor-pointer"
                            x-text="showConfirm ? 'Hide' : 'Show'"
                        ></button>
                    </div>
                </div>

                <div class="pt-2 flex justify-end">
                    <button
                        type="submit"
                        class="w-full sm:w-auto px-6 py-2.5 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Save New Password
                    </button>
                </div>
            </form>
        </div>

    </div>

</div>

<script>
    function employeeSettings() {
        return {
            showCurrent: false,
            showNew: false,
            showConfirm: false,
        };
    }
</script>
@endsection