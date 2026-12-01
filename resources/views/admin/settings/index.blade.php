@extends('layouts.app')

@section('title', 'Settings')
@section('page-title', 'System Settings & Data Management')

@section('content')
@php
    $admins  = $admins ?? $adminUsers ?? \App\Models\User::where('role', 'admin')->orderBy('name')->get();
    $backups = $backups ?? [];
    $companyName = $settings['company_name'] ?? (\App\Models\Setting::getValue('company_name', 'Wangjee Agribiotech') ?? 'Wangjee Agribiotech');
    $gracePeriod = $settings['grace_period_minutes'] ?? (\App\Models\Setting::getValue('grace_period_minutes', 15) ?? 15);
    $scanCooldown = $settings['scan_cooldown_seconds'] ?? (\App\Models\Setting::getValue('scan_cooldown_seconds', 60) ?? 60);
    $timezone = $settings['timezone'] ?? (\App\Models\Setting::getValue('timezone', 'Asia/Manila') ?? 'Asia/Manila');
@endphp

<div x-data="settingsManager()" class="space-y-6">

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

    @if($errors->any())
        <div class="p-4 rounded-xl bg-alertred text-white shadow-sm">
            <ul class="list-disc list-inside text-xs sm:text-sm space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 1. GENERAL ATTENDANCE RULES & CURRENT ADMIN PROFILE -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- General Rules -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 space-y-4">
            <div class="border-b border-gray-100 pb-3">
                <h2 class="text-base font-bold text-charcoal">Attendance & System Rules</h2>
                <p class="text-xs text-gray-500">Configure company display name, grace period, and duplicate-scan cooldown.</p>
            </div>

            <form method="POST" action="{{ route('admin.settings.general') }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Company Name</label>
                    <input type="text" name="company_name" value="{{ $companyName }}" required class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Default Grace Period (Mins)</label>
                        <input type="number" name="grace_period_minutes" value="{{ $gracePeriod }}" min="0" max="120" required class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Scan Cooldown (Seconds)</label>
                        <input type="number" name="scan_cooldown_seconds" value="{{ $scanCooldown }}" min="5" max="600" required class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">System Timezone</label>
                    <input type="text" name="timezone" value="{{ $timezone }}" required class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                </div>

                <div class="pt-1 flex justify-end">
                    <button type="submit" class="w-full sm:w-auto px-5 py-2 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm cursor-pointer">
                        Save Rules
                    </button>
                </div>
            </form>
        </div>

        <!-- My Admin Profile & Password -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 space-y-4">
            <div class="border-b border-gray-100 pb-3">
                <h2 class="text-base font-bold text-charcoal">My Admin Account</h2>
                <p class="text-xs text-gray-500">Update your own login details or change your password.</p>
            </div>

            <form method="POST" action="{{ route('admin.settings.profile') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Name</label>
                        <input type="text" name="name" value="{{ auth()->user()->name }}" required class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Email</label>
                        <input type="email" name="email" value="{{ auth()->user()->email }}" required class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="w-full sm:w-auto px-4 py-2 bg-problue hover:bg-blue-700 text-white text-xs font-semibold rounded-xl cursor-pointer">
                        Update Profile
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('admin.settings.password') }}" class="pt-3 border-t border-gray-100 space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <input type="password" name="current_password" placeholder="Current Password" required class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-xs text-charcoal">
                    <input type="password" name="password" placeholder="New Password" required minlength="6" class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-xs text-charcoal">
                    <input type="password" name="password_confirmation" placeholder="Confirm New" required minlength="6" class="w-full px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-xs text-charcoal">
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="w-full sm:w-auto px-4 py-2 bg-charcoal hover:bg-black text-white text-xs font-semibold rounded-xl cursor-pointer">
                        Change Password
                    </button>
                </div>
            </form>
        </div>

    </div>

    <!-- 2. MULTI-ADMIN ACCOUNTS TABLE (WITH HORIZONTAL 3-DOT DROPDOWN) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-visible">
        <div class="p-4 sm:p-5 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-charcoal">Admin (Owner / Manager) Accounts</h2>
                <p class="text-xs text-gray-500 mt-0.5">Manage all accounts with full administrative access.</p>
            </div>
            <button
                type="button"
                @click="addAdminModal.open = true"
                class="px-4 py-2 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm cursor-pointer inline-flex items-center justify-center gap-1.5"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Add Admin</span>
            </button>
        </div>

        <!-- Mobile Cards -->
        <div class="md:hidden divide-y divide-gray-200">
            @foreach($admins as $adm)
                <div class="p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-bold text-sm text-charcoal truncate">
                            {{ $adm->name }}
                            @if($adm->id === auth()->id())
                                <span class="ml-1.5 px-2 py-0.5 rounded-full bg-forest/10 text-forest text-[10px] font-bold uppercase">You</span>
                            @endif
                        </p>
                        <p class="text-xs text-gray-500 truncate">{{ $adm->email }}</p>
                    </div>

                    <!-- Horizontal 3-Dots Dropdown -->
                    <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative shrink-0">
                        <button type="button" @click="open = !open" aria-label="Admin actions" class="p-2 rounded-lg text-gray-500 hover:text-charcoal hover:bg-gray-100 cursor-pointer">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                            </svg>
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            @click.outside="open = false"
                            class="absolute right-0 z-40 w-44 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                   {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }}"
                        >
                            <button
                                type="button"
                                @click="open = false; openEditAdminModal({
                                    updateUrl: '{{ route('admin.settings.admins.update', $adm->id) }}',
                                    name: {{ \Illuminate\Support\Js::from($adm->name) }},
                                    email: {{ \Illuminate\Support\Js::from($adm->email) }}
                                })"
                                class="w-full px-3.5 py-2 text-xs font-semibold text-charcoal hover:bg-softbg flex items-center gap-2.5 cursor-pointer"
                            >
                                <span>Edit / Reset Password</span>
                            </button>

                            @if($adm->id !== auth()->id())
                                <div class="my-1 border-t border-gray-100"></div>
                                <form method="POST" action="{{ route('admin.settings.admins.destroy', $adm->id) }}" onsubmit="return confirm('Remove admin {{ addslashes($adm->name) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full px-3.5 py-2 text-xs font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer">
                                        <span>Remove Admin</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block overflow-visible">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-5 py-3.5">Admin Name</th>
                        <th class="px-5 py-3.5">Login Email</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5 text-right w-16">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @foreach($admins as $adm)
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5 font-bold">
                                {{ $adm->name }}
                                @if($adm->id === auth()->id())
                                    <span class="ml-2 px-2 py-0.5 rounded-full bg-forest/10 text-forest text-[10px] font-bold uppercase">Current</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-gray-600">{{ $adm->email }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full bg-problue/10 text-problue text-xs font-bold uppercase">Admin</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <!-- Horizontal 3-Dots Dropdown -->
                                <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative inline-block text-left">
                                    <button type="button" @click="open = !open" aria-label="Admin actions" class="p-2 rounded-lg text-gray-500 hover:text-charcoal hover:bg-gray-100 cursor-pointer">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                        </svg>
                                    </button>

                                    <div
                                        x-show="open"
                                        x-cloak
                                        @click.outside="open = false"
                                        class="absolute right-0 z-40 w-44 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                               {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }}"
                                    >
                                        <button
                                            type="button"
                                            @click="open = false; openEditAdminModal({
                                                updateUrl: '{{ route('admin.settings.admins.update', $adm->id) }}',
                                                name: {{ \Illuminate\Support\Js::from($adm->name) }},
                                                email: {{ \Illuminate\Support\Js::from($adm->email) }}
                                            })"
                                            class="w-full px-3.5 py-2 text-xs font-semibold text-charcoal hover:bg-softbg flex items-center gap-2.5 cursor-pointer"
                                        >
                                            <span>Edit / Reset Password</span>
                                        </button>

                                        @if($adm->id !== auth()->id())
                                            <div class="my-1 border-t border-gray-100"></div>
                                            <form method="POST" action="{{ route('admin.settings.admins.destroy', $adm->id) }}" onsubmit="return confirm('Remove admin {{ addslashes($adm->name) }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="w-full px-3.5 py-2 text-xs font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer">
                                                    <span>Remove Admin</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. DATA BACKUP & RESTORE TABLE (WITH HORIZONTAL 3-DOT DROPDOWN) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-visible">
        <div class="p-4 sm:p-5 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-charcoal">Database Backups & Restore</h2>
                <p class="text-xs text-gray-500 mt-0.5">Create, download, or restore JSON snapshots of employees, schedules, and attendance.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <form method="POST" action="{{ route('admin.settings.backup.create') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm cursor-pointer">
                        Create Backup Now
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.settings.backup.restore') }}" enctype="multipart/form-data" class="flex items-center gap-2">
                    @csrf
                    <input type="file" name="backup_file" accept=".json,application/json" required class="text-xs text-gray-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-softbg file:text-charcoal">
                    <button type="submit" onclick="return confirm('Restore from uploaded JSON file? Current records will be replaced.');" class="px-3.5 py-2 bg-problue hover:bg-blue-700 text-white text-xs font-semibold rounded-xl cursor-pointer">
                        Upload & Restore
                    </button>
                </form>
            </div>
        </div>

        <!-- Mobile Cards -->
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($backups as $backup)
                @php
                    $fname = is_array($backup) ? ($backup['filename'] ?? $backup['name'] ?? '') : $backup;
                    $fsize = is_array($backup) ? ($backup['size'] ?? '') : '';
                    $fdate = is_array($backup) ? ($backup['created_at'] ?? $backup['date'] ?? '') : '';
                @endphp
                <div class="p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-mono text-xs font-bold text-charcoal truncate">{{ $fname }}</p>
                        <p class="text-[11px] text-gray-400 mt-0.5">{{ $fdate }} {{ $fsize ? '• ' . $fsize : '' }}</p>
                    </div>

                    <!-- Horizontal 3-Dots Dropdown -->
                    <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative shrink-0">
                        <button type="button" @click="open = !open" aria-label="Backup actions" class="p-2 rounded-lg text-gray-500 hover:text-charcoal hover:bg-gray-100 cursor-pointer">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                            </svg>
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            @click.outside="open = false"
                            class="absolute right-0 z-40 w-44 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                   {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }}"
                        >
                            <a href="{{ route('admin.settings.backup.download', $fname) }}" class="w-full px-3.5 py-2 text-xs font-semibold text-problue hover:bg-softbg flex items-center gap-2.5">
                                <span>Download JSON</span>
                            </a>

                            <form method="POST" action="{{ route('admin.settings.backup.restore-saved', $fname) }}" onsubmit="return confirm('Restore database from {{ $fname }}?');">
                                @csrf
                                <button type="submit" class="w-full px-3.5 py-2 text-xs font-semibold text-forest hover:bg-softbg flex items-center gap-2.5 cursor-pointer">
                                    <span>Restore Snapshot</span>
                                </button>
                            </form>

                            <div class="my-1 border-t border-gray-100"></div>

                            <form method="POST" action="{{ route('admin.settings.backup.delete', $fname) }}" onsubmit="return confirm('Delete backup file {{ $fname }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full px-3.5 py-2 text-xs font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer">
                                    <span>Delete Backup</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-5 py-8 text-center text-sm text-gray-500">No saved backups yet.</div>
            @endforelse
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block overflow-visible">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-5 py-3.5">Backup Filename</th>
                        <th class="px-5 py-3.5">Size</th>
                        <th class="px-5 py-3.5">Created At</th>
                        <th class="px-5 py-3.5 text-right w-16">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($backups as $backup)
                        @php
                            $fname = is_array($backup) ? ($backup['filename'] ?? $backup['name'] ?? '') : $backup;
                            $fsize = is_array($backup) ? ($backup['size'] ?? '—') : '—';
                            $fdate = is_array($backup) ? ($backup['created_at'] ?? $backup['date'] ?? '—') : '—';
                        @endphp
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5 font-mono text-xs font-bold">{{ $fname }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ $fsize }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ $fdate }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <!-- Horizontal 3-Dots Dropdown -->
                                <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative inline-block text-left">
                                    <button type="button" @click="open = !open" aria-label="Backup actions" class="p-2 rounded-lg text-gray-500 hover:text-charcoal hover:bg-gray-100 cursor-pointer">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                        </svg>
                                    </button>

                                    <div
                                        x-show="open"
                                        x-cloak
                                        @click.outside="open = false"
                                        class="absolute right-0 z-40 w-44 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                               {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }}"
                                    >
                                        <a href="{{ route('admin.settings.backup.download', $fname) }}" class="w-full px-3.5 py-2 text-xs font-semibold text-problue hover:bg-softbg flex items-center gap-2.5">
                                            <span>Download JSON</span>
                                        </a>

                                        <form method="POST" action="{{ route('admin.settings.backup.restore-saved', $fname) }}" onsubmit="return confirm('Restore database from {{ $fname }}?');">
                                            @csrf
                                            <button type="submit" class="w-full px-3.5 py-2 text-xs font-semibold text-forest hover:bg-softbg flex items-center gap-2.5 cursor-pointer">
                                                <span>Restore Snapshot</span>
                                            </button>
                                        </form>

                                        <div class="my-1 border-t border-gray-100"></div>

                                        <form method="POST" action="{{ route('admin.settings.backup.delete', $fname) }}" onsubmit="return confirm('Delete backup file {{ $fname }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-full px-3.5 py-2 text-xs font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer">
                                                <span>Delete Backup</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-gray-500">No saved backups yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL: ADD ADMIN -->
    <div x-show="addAdminModal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="addAdminModal.open = false">
        <div @click.outside="addAdminModal.open = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h3 class="text-base font-bold text-charcoal">Add New Admin</h3>
                <button type="button" @click="addAdminModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">✕</button>
            </div>
            <form method="POST" action="{{ route('admin.settings.admins.store') }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Full Name *</label>
                    <input type="text" name="name" required class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Email *</label>
                    <input type="email" name="email" required class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Password *</label>
                    <input type="password" name="password" required minlength="6" class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addAdminModal.open = false" class="px-4 py-2 bg-softbg text-charcoal text-xs font-semibold rounded-xl cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-forest text-white text-xs font-semibold rounded-xl cursor-pointer">Create Admin</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: EDIT ADMIN -->
    <div x-show="editAdminModal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="editAdminModal.open = false">
        <div @click.outside="editAdminModal.open = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h3 class="text-base font-bold text-charcoal">Edit Admin Account</h3>
                <button type="button" @click="editAdminModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">✕</button>
            </div>
            <form method="POST" :action="editAdminModal.updateUrl" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Full Name *</label>
                    <input type="text" name="name" x-model="editAdminModal.name" required class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Email *</label>
                    <input type="email" name="email" x-model="editAdminModal.email" required class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">New Password (Leave blank to keep current)</label>
                    <input type="password" name="password" minlength="6" placeholder="Optional password reset" class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editAdminModal.open = false" class="px-4 py-2 bg-softbg text-charcoal text-xs font-semibold rounded-xl cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-problue text-white text-xs font-semibold rounded-xl cursor-pointer">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

</div>

<style>[x-cloak] { display: none !important; }</style>

<script>
    function settingsManager() {
        return {
            addAdminModal: { open: false },
            editAdminModal: {
                open: false,
                updateUrl: '',
                name: '',
                email: '',
            },
            openEditAdminModal(data) {
                this.editAdminModal = { open: true, ...data };
            },
        };
    }
</script>
@endsection