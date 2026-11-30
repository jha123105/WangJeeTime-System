@extends('layouts.app')

@section('title', 'System Settings')
@section('page-title', 'System Settings')

@section('content')
<div class="space-y-6">

    <!-- Success Flash Banner -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-success text-white shadow-sm flex items-center gap-3">
            <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span class="font-semibold text-sm sm:text-base">{{ session('success') }}</span>
        </div>
    @endif

    <!-- Validation Error Banner -->
    @if($errors->any())
        <div class="p-4 rounded-xl bg-alertred text-white shadow-sm">
            <p class="font-semibold text-sm mb-1">Please fix the following errors:</p>
            <ul class="list-disc list-inside text-xs sm:text-sm space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- LEFT: Attendance & System Configuration -->
        <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6">
            <div class="border-b border-gray-100 pb-4 mb-5">
                <h3 class="text-base font-bold text-charcoal">Attendance & Organization Rules</h3>
                <p class="text-xs text-gray-500 mt-0.5">Configure company details, grace period, and scan thresholds.</p>
            </div>

            <form method="POST" action="{{ route('admin.settings.system') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1.5">Company / Organization Name</label>
                    <input
                        type="text"
                        name="company_name"
                        value="{{ old('company_name', $settings['company_name']) }}"
                        required
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:ring-2 focus:ring-problue/30 focus:border-problue"
                    >
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">Late Grace Period (Minutes)</label>
                        <input
                            type="number"
                            name="grace_period_minutes"
                            min="0"
                            max="120"
                            value="{{ old('grace_period_minutes', $settings['grace_period_minutes']) }}"
                            required
                            class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:ring-2 focus:ring-problue/30 focus:border-problue"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">Allowed minutes past shift start before marking Late.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">Scan Cooldown (Minutes)</label>
                        <input
                            type="number"
                            name="scan_cooldown_minutes"
                            min="0"
                            max="60"
                            value="{{ old('scan_cooldown_minutes', $settings['scan_cooldown_minutes']) }}"
                            required
                            class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:ring-2 focus:ring-problue/30 focus:border-problue"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">Minimum gap between Time In and Time Out scans.</p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1.5">System Timezone</label>
                    <select
                        name="timezone"
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:ring-2 focus:ring-problue/30 focus:border-problue"
                    >
                        @php
                            $timezones = [
                                'Asia/Manila'      => 'Asia/Manila (PST, UTC+8)',
                                'Asia/Singapore'   => 'Asia/Singapore (SGT, UTC+8)',
                                'Asia/Tokyo'       => 'Asia/Tokyo (JST, UTC+9)',
                                'UTC'              => 'UTC (Coordinated Universal Time)',
                            ];
                        @endphp
                        @foreach($timezones as $tz => $label)
                            <option value="{{ $tz }}" {{ old('timezone', $settings['timezone']) === $tz ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        class="px-5 py-2.5 bg-forest hover:bg-forest-dark text-white text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Save System Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- RIGHT: Admin Account & Password -->
        <div class="lg:col-span-5 space-y-6">

            <!-- Profile Details -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6">
                <div class="border-b border-gray-100 pb-4 mb-5">
                    <h3 class="text-base font-bold text-charcoal">Admin Account</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Update your display name and login email.</p>
                </div>

                <form method="POST" action="{{ route('admin.settings.profile') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">Full Name</label>
                        <input
                            type="text"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            required
                            class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:ring-2 focus:ring-problue/30 focus:border-problue"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">Email Address</label>
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            required
                            class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:ring-2 focus:ring-problue/30 focus:border-problue"
                        >
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2.5 bg-problue hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Update Profile
                    </button>
                </form>
            </div>

            <!-- Change Password -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6">
                <div class="border-b border-gray-100 pb-4 mb-5">
                    <h3 class="text-base font-bold text-charcoal">Change Password</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Use at least 8 characters for account security.</p>
                </div>

                <form method="POST" action="{{ route('admin.settings.password') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">Current Password</label>
                        <input
                            type="password"
                            name="current_password"
                            required
                            class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:ring-2 focus:ring-problue/30 focus:border-problue"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">New Password</label>
                        <input
                            type="password"
                            name="password"
                            required
                            class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:ring-2 focus:ring-problue/30 focus:border-problue"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">Confirm New Password</label>
                        <input
                            type="password"
                            name="password_confirmation"
                            required
                            class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:ring-2 focus:ring-problue/30 focus:border-problue"
                        >
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2.5 bg-charcoal hover:bg-gray-800 text-white text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Update Password
                    </button>
                </form>
            </div>

        </div>

    </div>

</div>
@endsection