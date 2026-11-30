@extends('layouts.app')

@section('title', 'System Settings')
@section('page-title', 'System Settings')

@section('content')
<div
    x-data="settingsManager('{{ $activeTab }}')"
    class="space-y-6"
>

    <!-- Success / Error Flash Banners -->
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

    @if($errors->any())
        <div class="p-4 rounded-xl bg-alertred text-white shadow-sm">
            <ul class="list-disc list-inside text-xs sm:text-sm space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- NAVIGATION TABS -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-2 grid grid-cols-2 sm:flex sm:flex-wrap gap-1.5">
        <button
            type="button"
            @click="tab = 'general'"
            :class="tab === 'general' ? 'bg-forest text-white shadow-xs' : 'text-charcoal hover:bg-softbg'"
            class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer text-center"
        >
            General Rules
        </button>

        <button
            type="button"
            @click="tab = 'admins'"
            :class="tab === 'admins' ? 'bg-forest text-white shadow-xs' : 'text-charcoal hover:bg-softbg'"
            class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer text-center inline-flex items-center justify-center gap-1.5"
        >
            <span>Admin Accounts</span>
            <span
                :class="tab === 'admins' ? 'bg-white/20 text-white' : 'bg-softbg text-gray-600'"
                class="px-2 py-0.5 rounded-full text-[11px] font-bold"
            >
                {{ $admins->count() }}
            </span>
        </button>

        <button
            type="button"
            @click="tab = 'profile'"
            :class="tab === 'profile' ? 'bg-forest text-white shadow-xs' : 'text-charcoal hover:bg-softbg'"
            class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer text-center"
        >
            My Profile
        </button>

        <button
            type="button"
            @click="tab = 'backup'"
            :class="tab === 'backup' ? 'bg-forest text-white shadow-xs' : 'text-charcoal hover:bg-softbg'"
            class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer text-center"
        >
            Backup & Restore
        </button>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 1: GENERAL SYSTEM RULES                                         -->
    <!-- =================================================================== -->
    <div x-show="tab === 'general'" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 max-w-3xl">
        <div class="border-b border-gray-100 pb-4 mb-5">
            <h3 class="text-base font-bold text-charcoal">Company & Attendance Rules</h3>
            <p class="text-xs text-gray-500 mt-0.5">Configure default grace periods, scan cooldowns, and timezone.</p>
        </div>

        <form method="POST" action="{{ route('admin.settings.general') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-charcoal mb-1">Company / Organization Name</label>
                <input
                    type="text"
                    name="company_name"
                    value="{{ old('company_name', $settings['company_name']) }}"
                    required
                    class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Default Grace Period (Minutes)</label>
                    <input
                        type="number"
                        name="grace_period_minutes"
                        value="{{ old('grace_period_minutes', $settings['grace_period_minutes']) }}"
                        min="0"
                        max="120"
                        required
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                    <p class="text-[11px] text-gray-400 mt-1">Allowed minutes after shift start before flagging Late.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Scan Cooldown (Minutes)</label>
                    <input
                        type="number"
                        name="scan_cooldown_minutes"
                        value="{{ old('scan_cooldown_minutes', $settings['scan_cooldown_minutes']) }}"
                        min="0"
                        max="60"
                        required
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                    <p class="text-[11px] text-gray-400 mt-1">Prevents accidental double-scans right after Time In.</p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-charcoal mb-1">System Timezone</label>
                <select
                    name="timezone"
                    class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                >
                    @php
                        $timezones = [
                            'Asia/Manila'    => 'Asia/Manila (Philippine Standard Time, UTC+8)',
                            'Asia/Singapore' => 'Asia/Singapore (UTC+8)',
                            'Asia/Tokyo'     => 'Asia/Tokyo (UTC+9)',
                            'UTC'            => 'UTC',
                        ];
                    @endphp
                    @foreach($timezones as $tzValue => $tzLabel)
                        <option value="{{ $tzValue }}" {{ $settings['timezone'] === $tzValue ? 'selected' : '' }}>
                            {{ $tzLabel }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="pt-3 border-t border-gray-100 flex justify-end">
                <button
                    type="submit"
                    class="w-full sm:w-auto px-5 py-2.5 bg-forest hover:bg-forest-dark text-white text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                >
                    Save System Settings
                </button>
            </div>
        </form>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 2: ADMIN (OWNER/MANAGER) ACCOUNTS                               -->
    <!-- =================================================================== -->
    <div x-show="tab === 'admins'" x-cloak class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-base font-bold text-charcoal">Admin (Owner/Manager) Accounts</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-success/15 text-forest">
                        Role 1 of 2 • Full Access
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-0.5">
                    System RBAC Roles: <strong>1. Admin (Owner/Manager)</strong> and <strong>2. Employee</strong>. All Admin accounts have full system access.
                </p>
            </div>

            <button
                type="button"
                @click="addAdminOpen = true"
                class="w-full sm:w-auto justify-center px-4 py-2.5 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer inline-flex items-center gap-1.5 shrink-0"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Add Admin (Owner/Manager)</span>
            </button>
        </div>

        <!-- MOBILE VIEW: ADMIN ACCOUNT CARDS -->
        <div class="md:hidden divide-y divide-gray-200">
            @foreach($admins as $admin)
                @php
                    $isCurrentSelf = $admin->id === $currentUser->id;
                    $isLastAdmin   = $adminCount <= 1;
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <p class="font-bold text-sm text-charcoal truncate">{{ $admin->name }}</p>
                                @if($isCurrentSelf)
                                    <span class="px-2 py-0.5 rounded-md bg-gray-100 text-gray-600 text-[10px] font-bold">You</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 truncate mt-0.5">{{ $admin->email }}</p>
                        </div>

                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase shrink-0 bg-success/15 text-forest border border-forest/25">
                            Admin (Owner/Manager)
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <button
                            type="button"
                            @click="openEditAdmin({
                                updateUrl: '{{ route('admin.settings.admins.update', $admin->id) }}',
                                name: {{ \Illuminate\Support\Js::from($admin->name) }},
                                email: {{ \Illuminate\Support\Js::from($admin->email) }}
                            })"
                            class="py-2 bg-softbg hover:bg-gray-200 text-charcoal border border-gray-200 text-xs font-semibold rounded-lg transition cursor-pointer"
                        >
                            Edit Account
                        </button>

                        @if(!$isCurrentSelf && !$isLastAdmin)
                            <form
                                method="POST"
                                action="{{ route('admin.settings.admins.destroy', $admin->id) }}"
                                onsubmit="return confirm('Remove Admin (Owner/Manager) account for {{ addslashes($admin->name) }}?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="w-full py-2 bg-alertred/10 hover:bg-alertred text-alertred hover:text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                                >
                                    Remove
                                </button>
                            </form>
                        @else
                            <span class="py-2 text-center text-[11px] text-gray-400 bg-gray-50 rounded-lg border border-gray-100">
                                Protected
                            </span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <!-- DESKTOP VIEW: ADMIN ACCOUNTS TABLE -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-6 py-3.5">Administrator</th>
                        <th class="px-6 py-3.5">Email Login</th>
                        <th class="px-6 py-3.5">System Role</th>
                        <th class="px-6 py-3.5">Added</th>
                        <th class="px-6 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @foreach($admins as $admin)
                        @php
                            $isCurrentSelf = $admin->id === $currentUser->id;
                            $isLastAdmin   = $adminCount <= 1;
                        @endphp
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-6 py-3.5 font-semibold">
                                {{ $admin->name }}
                                @if($isCurrentSelf)
                                    <span class="ml-1.5 px-2 py-0.5 rounded-md bg-gray-100 text-gray-600 text-[10px] font-bold uppercase">You</span>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 text-gray-600">{{ $admin->email }}</td>
                            <td class="px-6 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase bg-success/15 text-forest border border-forest/25">
                                    Admin (Owner/Manager)
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-xs text-gray-500 whitespace-nowrap">
                                {{ $admin->created_at ? $admin->created_at->format('M d, Y') : '—' }}
                            </td>
                            <td class="px-6 py-3.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="openEditAdmin({
                                            updateUrl: '{{ route('admin.settings.admins.update', $admin->id) }}',
                                            name: {{ \Illuminate\Support\Js::from($admin->name) }},
                                            email: {{ \Illuminate\Support\Js::from($admin->email) }}
                                        })"
                                        class="px-3 py-1.5 bg-softbg hover:bg-gray-200 text-charcoal border border-gray-200 text-xs font-semibold rounded-lg transition cursor-pointer"
                                    >
                                        Edit
                                    </button>

                                    @if(!$isCurrentSelf && !$isLastAdmin)
                                        <form
                                            method="POST"
                                            action="{{ route('admin.settings.admins.destroy', $admin->id) }}"
                                            onsubmit="return confirm('Remove Admin (Owner/Manager) account for {{ addslashes($admin->name) }}?');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="px-3 py-1.5 bg-alertred/10 hover:bg-alertred text-alertred hover:text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                                            >
                                                Remove
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 3: MY PROFILE & PASSWORD                                        -->
    <!-- =================================================================== -->
    <div x-show="tab === 'profile'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <!-- Update Account Info -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6">
            <div class="border-b border-gray-100 pb-4 mb-5">
                <h3 class="text-base font-bold text-charcoal">My Account Details</h3>
                <p class="text-xs text-gray-500 mt-0.5">Update your display name and login email.</p>
            </div>

            <form method="POST" action="{{ route('admin.settings.profile') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Full Name</label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $currentUser->name) }}"
                        required
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Email Address</label>
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email', $currentUser->email) }}"
                        required
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        class="w-full sm:w-auto px-5 py-2.5 bg-forest hover:bg-forest-dark text-white text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Save Profile
                    </button>
                </div>
            </form>
        </div>

        <!-- Change Password -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6">
            <div class="border-b border-gray-100 pb-4 mb-5">
                <h3 class="text-base font-bold text-charcoal">Change Password</h3>
                <p class="text-xs text-gray-500 mt-0.5">Use at least 6 characters for your login password.</p>
            </div>

            <form method="POST" action="{{ route('admin.settings.password') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Current Password</label>
                    <input
                        type="password"
                        name="current_password"
                        required
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">New Password</label>
                    <input
                        type="password"
                        name="password"
                        required
                        minlength="6"
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Confirm New Password</label>
                    <input
                        type="password"
                        name="password_confirmation"
                        required
                        minlength="6"
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        class="w-full sm:w-auto px-5 py-2.5 bg-problue hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 4: DATA MANAGEMENT (BACKUP & RESTORE)                           -->
    <!-- =================================================================== -->
    <div x-show="tab === 'backup'" x-cloak class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">

            <!-- CREATE BACKUP CARD -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex items-center gap-2.5 mb-2">
                        <span class="p-2 rounded-lg bg-forest/10 text-forest">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                        </span>
                        <h3 class="text-base font-bold text-charcoal">Create System Backup</h3>
                    </div>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        Exports a complete snapshot of all <strong>Employees</strong>, <strong>Schedules</strong>, <strong>Attendance Logs</strong>, <strong>Admin Accounts</strong>, and <strong>Settings</strong>.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2">
                    <form method="POST" action="{{ route('admin.settings.backup.create') }}">
                        @csrf
                        <button
                            type="submit"
                            class="w-full py-2.5 px-4 bg-softbg hover:bg-gray-200 text-charcoal border border-gray-300 text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer"
                        >
                            Save Server Snapshot
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.settings.backup.create') }}">
                        @csrf
                        <input type="hidden" name="download_now" value="1">
                        <button
                            type="submit"
                            class="w-full py-2.5 px-4 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                        >
                            Backup & Download (.json)
                        </button>
                    </form>
                </div>
            </div>

            <!-- RESTORE FROM FILE CARD -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex items-center gap-2.5 mb-2">
                        <span class="p-2 rounded-lg bg-amber-500/15 text-amber-800">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                            </svg>
                        </span>
                        <h3 class="text-base font-bold text-charcoal">Restore From Backup File</h3>
                    </div>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        Upload a previously downloaded <code class="font-mono text-charcoal">.json</code> backup file. This will replace current records with the snapshot data.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.settings.backup.restore') }}"
                    enctype="multipart/form-data"
                    onsubmit="return confirm('WARNING: Restoring will overwrite current employees, schedules, and attendance logs with the backup file. Continue?');"
                    class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 pt-2"
                >
                    @csrf
                    <input
                        type="file"
                        name="backup_file"
                        accept=".json,application/json"
                        required
                        class="flex-1 text-xs text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-problue/10 file:text-problue hover:file:bg-problue/20"
                    >
                    <button
                        type="submit"
                        class="px-4 py-2.5 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer shrink-0"
                    >
                        Restore File
                    </button>
                </form>
            </div>

        </div>

        <!-- SAVED SERVER BACKUP SNAPSHOTS -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-charcoal">Saved Backup Snapshots</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Stored locally in <code class="font-mono">storage/app/backups</code></p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-softbg text-charcoal text-xs font-bold">
                    {{ count($backups) }} File(s)
                </span>
            </div>

            <!-- MOBILE VIEW: BACKUP CARDS -->
            <div class="md:hidden divide-y divide-gray-200">
                @forelse($backups as $backup)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-mono text-xs font-bold text-charcoal break-all">{{ $backup['filename'] }}</p>
                            <span class="px-2 py-0.5 rounded-md bg-softbg text-gray-600 text-[11px] font-semibold shrink-0">
                                {{ $backup['size_kb'] }} KB
                            </span>
                        </div>

                        <p class="text-[11px] text-gray-500">
                            Created {{ $backup['created_at'] }} by <strong class="text-charcoal">{{ $backup['created_by'] }}</strong>
                        </p>

                        @if(!empty($backup['counts']))
                            <p class="text-[11px] text-gray-500">
                                {{ $backup['counts']['employees'] ?? 0 }} Employees •
                                {{ $backup['counts']['schedules'] ?? 0 }} Shifts •
                                {{ $backup['counts']['attendances'] ?? 0 }} Logs
                            </p>
                        @endif

                        <div class="grid grid-cols-3 gap-2 pt-1">
                            <a
                                href="{{ route('admin.settings.backup.download', $backup['filename']) }}"
                                class="py-2 bg-problue/10 hover:bg-problue text-problue hover:text-white text-xs font-semibold rounded-lg text-center transition"
                            >
                                Download
                            </a>

                            <form
                                method="POST"
                                action="{{ route('admin.settings.backup.restore-saved', $backup['filename']) }}"
                                onsubmit="return confirm('Restore database from {{ $backup['filename'] }}? Current data will be replaced.');"
                            >
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full py-2 bg-forest/15 hover:bg-forest text-forest hover:text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                                >
                                    Restore
                                </button>
                            </form>

                            <form
                                method="POST"
                                action="{{ route('admin.settings.backup.delete', $backup['filename']) }}"
                                onsubmit="return confirm('Delete backup file {{ $backup['filename'] }}?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="w-full py-2 bg-alertred/10 hover:bg-alertred text-alertred hover:text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                                >
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-10 text-center text-sm text-gray-500">
                        No backup snapshots saved yet. Click "Save Server Snapshot" above to create one.
                    </div>
                @endforelse
            </div>

            <!-- DESKTOP VIEW: BACKUPS TABLE -->
            <div class="hidden md:block overflow-auto max-h-80">
                <table class="w-full text-left border-collapse">
                    <thead class="sticky top-0 z-10">
                        <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                            <th class="px-5 py-3.5">Backup Filename</th>
                            <th class="px-5 py-3.5">Created At</th>
                            <th class="px-5 py-3.5">Contents</th>
                            <th class="px-5 py-3.5">Size</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                        @forelse($backups as $backup)
                            <tr class="hover:bg-softbg/60 transition">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold">{{ $backup['filename'] }}</td>
                                <td class="px-5 py-3.5 text-xs text-gray-500 whitespace-nowrap">
                                    {{ $backup['created_at'] }}
                                    <span class="block text-[11px] text-gray-400">by {{ $backup['created_by'] }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-gray-600">
                                    {{ $backup['counts']['employees'] ?? 0 }} Employees •
                                    {{ $backup['counts']['schedules'] ?? 0 }} Shifts •
                                    {{ $backup['counts']['attendances'] ?? 0 }} Logs
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs text-gray-500 whitespace-nowrap">
                                    {{ $backup['size_kb'] }} KB
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            href="{{ route('admin.settings.backup.download', $backup['filename']) }}"
                                            class="px-3 py-1.5 bg-problue/10 hover:bg-problue text-problue hover:text-white text-xs font-semibold rounded-lg transition"
                                        >
                                            Download
                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.settings.backup.restore-saved', $backup['filename']) }}"
                                            onsubmit="return confirm('Restore database from {{ $backup['filename'] }}? Current data will be replaced.');"
                                        >
                                            @csrf
                                            <button
                                                type="submit"
                                                class="px-3 py-1.5 bg-forest/15 hover:bg-forest text-forest hover:text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                                            >
                                                Restore
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.settings.backup.delete', $backup['filename']) }}"
                                            onsubmit="return confirm('Delete backup file {{ $backup['filename'] }}?');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="px-3 py-1.5 bg-alertred/10 hover:bg-alertred text-alertred hover:text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                                            >
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-gray-500">
                                    No backup snapshots saved yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 1: ADD ADMIN (OWNER/MANAGER) ACCOUNT                          -->
    <!-- =================================================================== -->
    <div
        x-show="addAdminOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="addAdminOpen = false"
    >
        <div
            @click.outside="addAdminOpen = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-charcoal">Add Admin (Owner/Manager)</h3>
                    <p class="text-xs text-gray-500">Create a new Owner/Manager login account.</p>
                </div>
                <button type="button" @click="addAdminOpen = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <form method="POST" action="{{ route('admin.settings.admins.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Full Name</label>
                    <input
                        type="text"
                        name="name"
                        required
                        placeholder="e.g., Ma'am Mae Jee"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Email Address</label>
                    <input
                        type="email"
                        name="email"
                        required
                        placeholder="owner@wangjee.com"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Assigned Role</label>
                    <div class="px-3.5 py-2 bg-success/10 border border-forest/25 rounded-xl text-xs font-bold text-forest">
                        1. Admin (Owner/Manager) — Full System Access
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Password</label>
                    <input
                        type="password"
                        name="password"
                        required
                        minlength="6"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Confirm Password</label>
                    <input
                        type="password"
                        name="password_confirmation"
                        required
                        minlength="6"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                    >
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button
                        type="button"
                        @click="addAdminOpen = false"
                        class="px-4 py-2 bg-softbg hover:bg-gray-200 text-charcoal text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Create Account
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 2: EDIT ADMIN (OWNER/MANAGER) ACCOUNT                         -->
    <!-- =================================================================== -->
    <div
        x-show="editAdmin.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="editAdmin.open = false"
    >
        <div
            @click.outside="editAdmin.open = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-charcoal">Edit Admin (Owner/Manager)</h3>
                    <p class="text-xs text-gray-500">Update account details or reset password.</p>
                </div>
                <button type="button" @click="editAdmin.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <form method="POST" :action="editAdmin.updateUrl" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Full Name</label>
                    <input
                        type="text"
                        name="name"
                        x-model="editAdmin.name"
                        required
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Email Address</label>
                    <input
                        type="email"
                        name="email"
                        x-model="editAdmin.email"
                        required
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Assigned Role</label>
                    <div class="px-3.5 py-2 bg-success/10 border border-forest/25 rounded-xl text-xs font-bold text-forest">
                        1. Admin (Owner/Manager) — Full System Access
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">New Password (Leave blank to keep current)</label>
                    <input
                        type="password"
                        name="password"
                        minlength="6"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Confirm New Password</label>
                    <input
                        type="password"
                        name="password_confirmation"
                        minlength="6"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                    >
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button
                        type="button"
                        @click="editAdmin.open = false"
                        class="px-4 py-2 bg-softbg hover:bg-gray-200 text-charcoal text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<style>
    [x-cloak] { display: none !important; }
</style>

<script>
    function settingsManager(initialTab) {
        return {
            tab: initialTab || 'general',
            addAdminOpen: false,
            editAdmin: {
                open: false,
                updateUrl: '',
                name: '',
                email: '',
            },
            openEditAdmin(data) {
                this.editAdmin = { open: true, ...data };
            },
        };
    }
</script>
@endsection