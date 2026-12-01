@extends('layouts.app')

@section('title', 'Employees')
@section('page-title', 'Employee Management')

@section('content')
@php
    $view          = $view ?? request()->get('view', 'active');
    $search        = $search ?? trim((string) request()->get('search', ''));
    $activeCount   = $activeCount ?? \App\Models\Employee::count();
    $archivedCount = $archivedCount ?? \App\Models\Employee::onlyTrashed()->count();
@endphp

<div x-data="employeeManager()" class="space-y-6">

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

    <!-- TOP ACTION & SEARCH BAR -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

        <!-- Active vs. Archived Tabs -->
        <div class="flex items-center gap-2">
            <a
                href="{{ route('admin.employees.index', ['view' => 'active', 'search' => $search]) }}"
                class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition inline-flex items-center gap-1.5
                    {{ $view === 'active' ? 'bg-forest text-white shadow-xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
            >
                <span>Active Staff</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $view === 'active' ? 'bg-white/20 text-white' : 'bg-white text-gray-600' }}">
                    {{ $activeCount }}
                </span>
            </a>

            <a
                href="{{ route('admin.employees.index', ['view' => 'archived', 'search' => $search]) }}"
                class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition inline-flex items-center gap-1.5
                    {{ $view === 'archived' ? 'bg-charcoal text-white shadow-xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
            >
                <span>Archived</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $view === 'archived' ? 'bg-white/20 text-white' : 'bg-white text-gray-600' }}">
                    {{ $archivedCount }}
                </span>
            </a>
        </div>

        <!-- Search + Add Employee Button -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <form method="GET" action="{{ route('admin.employees.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="view" value="{{ $view }}">
                <div class="relative flex-1 sm:w-64">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search name, email, QR, PIN..."
                        class="w-full px-3.5 py-2 pr-8 bg-softbg border border-gray-300 rounded-xl text-xs sm:text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                    @if($search !== '')
                        <a
                            href="{{ route('admin.employees.index', ['view' => $view]) }}"
                            title="Clear search"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-charcoal text-xs font-bold"
                        >
                            ✕
                        </a>
                    @endif
                </div>
                <button
                    type="submit"
                    class="px-3.5 py-2 bg-softbg hover:bg-gray-200 border border-gray-300 text-charcoal text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer shrink-0"
                >
                    Search
                </button>
            </form>

            @if($view === 'active')
                <button
                    type="button"
                    @click="openAddModal()"
                    class="justify-center px-4 py-2 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer inline-flex items-center gap-1.5 shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Add Employee</span>
                </button>
            @endif
        </div>
    </div>

    <!-- EMPLOYEE LIST CONTAINER -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-visible">

        <!-- MOBILE VIEW: STACKED EMPLOYEE CARDS WITH 3-DOT MENU -->
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($employees as $emp)
                <div class="p-4 flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <div>
                            <p class="font-bold text-sm text-charcoal truncate">{{ $emp->full_name }}</p>
                            <p class="text-xs text-gray-500 truncate">{{ $emp->position }}</p>
                            <p class="text-[11px] text-problue font-medium truncate">
                                {{ $emp->user?->email ?? ($emp->email ?? 'No login email') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-0.5">
                            <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-softbg border border-gray-200 text-charcoal">
                                {{ $emp->qr_code }}
                            </span>
                            <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-success/10 text-forest">
                                PIN: {{ $emp->pin_code }}
                            </span>
                            @if($emp->contact_number)
                                <span class="text-[11px] text-gray-400">{{ $emp->contact_number }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Horizontal 3-Dots Action Dropdown -->
                    <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative shrink-0">
                        <button
                            type="button"
                            @click="open = !open"
                            aria-label="Employee actions"
                            class="p-2 rounded-lg text-gray-500 hover:text-charcoal hover:bg-gray-100 focus:outline-none transition cursor-pointer"
                        >
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                            </svg>
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            @click.outside="open = false"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 z-40 w-44 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                   {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }}"
                        >
                            @if($view === 'active')
                                <button
                                    type="button"
                                    @click="open = false; openEditModal({
                                        updateUrl: '{{ route('admin.employees.update', $emp->id) }}',
                                        full_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                        position: {{ \Illuminate\Support\Js::from($emp->position) }},
                                        email: {{ \Illuminate\Support\Js::from($emp->user?->email ?? ($emp->email ?? '')) }},
                                        contact_number: {{ \Illuminate\Support\Js::from($emp->contact_number ?? '') }},
                                        date_hired: '{{ $emp->date_hired ? \Carbon\Carbon::parse($emp->date_hired)->format('Y-m-d') : '' }}'
                                    })"
                                    class="w-full px-3.5 py-2 text-xs font-semibold text-charcoal hover:bg-softbg flex items-center gap-2.5 cursor-pointer"
                                >
                                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    <span>Edit Details</span>
                                </button>

                                <a
                                    href="{{ route('admin.employees.id-card', $emp->id) }}"
                                    target="_blank"
                                    @click="open = false"
                                    class="w-full px-3.5 py-2 text-xs font-semibold text-problue hover:bg-softbg flex items-center gap-2.5"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                                    </svg>
                                    <span>QR ID Card</span>
                                </a>

                                <div class="my-1 border-t border-gray-100"></div>

                                <button
                                    type="button"
                                    @click="open = false; openArchiveModal({
                                        archiveUrl: '{{ route('admin.employees.destroy', $emp->id) }}',
                                        full_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                        position: {{ \Illuminate\Support\Js::from($emp->position) }},
                                        qr_code: {{ \Illuminate\Support\Js::from($emp->qr_code) }}
                                    })"
                                    class="w-full px-3.5 py-2 text-xs font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                                    </svg>
                                    <span>Archive Staff</span>
                                </button>
                            @else
                                <form method="POST" action="{{ route('admin.archives.restore', $emp->id) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full px-3.5 py-2 text-xs font-semibold text-forest hover:bg-softbg flex items-center gap-2.5 cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        <span>Restore Staff</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-gray-500">
                    No {{ $view }} employees found{{ $search !== '' ? ' matching "' . $search . '"' : '' }}.
                </div>
            @endforelse
        </div>

        <!-- DESKTOP VIEW: EMPLOYEES TABLE WITH 3-DOT DROPDOWN -->
        <div class="hidden md:block overflow-visible">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-5 py-3.5">Employee</th>
                        <th class="px-5 py-3.5">Position</th>
                        <th class="px-5 py-3.5">Portal Login Email</th>
                        <th class="px-5 py-3.5">QR Code</th>
                        <th class="px-5 py-3.5">4-Digit PIN</th>
                        <th class="px-5 py-3.5">Date Hired</th>
                        <th class="px-5 py-3.5 text-right w-16">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($employees as $emp)
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="font-bold">{{ $emp->full_name }}</p>
                                @if($emp->contact_number)
                                    <p class="text-xs text-gray-400">{{ $emp->contact_number }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-gray-600">{{ $emp->position }}</td>
                            <td class="px-5 py-3.5 text-xs text-problue font-medium">
                                {{ $emp->user?->email ?? ($emp->email ?? '—') }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-md bg-softbg border border-gray-200">{{ $emp->qr_code }}</span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-forest whitespace-nowrap">
                                {{ $emp->pin_code }}
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-500 whitespace-nowrap">
                                {{ $emp->date_hired ? \Carbon\Carbon::parse($emp->date_hired)->format('M d, Y') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <!-- Horizontal 3-Dots Action Dropdown -->
                                <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative inline-block text-left">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        aria-label="Employee actions"
                                        class="p-2 rounded-lg text-gray-500 hover:text-charcoal hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-forest/30 transition cursor-pointer"
                                    >
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                        </svg>
                                    </button>

                                    <div
                                        x-show="open"
                                        x-cloak
                                        @click.outside="open = false"
                                        x-transition:enter="transition ease-out duration-100"
                                        x-transition:enter-start="transform opacity-0 scale-95"
                                        x-transition:enter-end="transform opacity-100 scale-100"
                                        x-transition:leave="transition ease-in duration-75"
                                        x-transition:leave-start="transform opacity-100 scale-100"
                                        x-transition:leave-end="transform opacity-0 scale-95"
                                        class="absolute right-0 z-40 w-44 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                               {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }}"
                                    >
                                        @if($view === 'active')
                                            <button
                                                type="button"
                                                @click="open = false; openEditModal({
                                                    updateUrl: '{{ route('admin.employees.update', $emp->id) }}',
                                                    full_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                                    position: {{ \Illuminate\Support\Js::from($emp->position) }},
                                                    email: {{ \Illuminate\Support\Js::from($emp->user?->email ?? ($emp->email ?? '')) }},
                                                    contact_number: {{ \Illuminate\Support\Js::from($emp->contact_number ?? '') }},
                                                    date_hired: '{{ $emp->date_hired ? \Carbon\Carbon::parse($emp->date_hired)->format('Y-m-d') : '' }}'
                                                })"
                                                class="w-full px-3.5 py-2 text-xs font-semibold text-charcoal hover:bg-softbg flex items-center gap-2.5 cursor-pointer"
                                            >
                                                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                <span>Edit Details</span>
                                            </button>

                                            <a
                                                href="{{ route('admin.employees.id-card', $emp->id) }}"
                                                target="_blank"
                                                @click="open = false"
                                                class="w-full px-3.5 py-2 text-xs font-semibold text-problue hover:bg-softbg flex items-center gap-2.5"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                                                </svg>
                                                <span>QR ID Card</span>
                                            </a>

                                            <div class="my-1 border-t border-gray-100"></div>

                                            <button
                                                type="button"
                                                @click="open = false; openArchiveModal({
                                                    archiveUrl: '{{ route('admin.employees.destroy', $emp->id) }}',
                                                    full_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                                    position: {{ \Illuminate\Support\Js::from($emp->position) }},
                                                    qr_code: {{ \Illuminate\Support\Js::from($emp->qr_code) }}
                                                })"
                                                class="w-full px-3.5 py-2 text-xs font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                                                </svg>
                                                <span>Archive Staff</span>
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('admin.archives.restore', $emp->id) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="w-full px-3.5 py-2 text-xs font-semibold text-forest hover:bg-softbg flex items-center gap-2.5 cursor-pointer"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                    </svg>
                                                    <span>Restore Staff</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                No {{ $view }} employees found{{ $search !== '' ? ' matching "' . $search . '"' : '' }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->hasPages())
            <div class="px-4 sm:px-5 py-3 border-t border-gray-100">
                {{ $employees->links() }}
            </div>
        @endif
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 1: ADD EMPLOYEE                                               -->
    <!-- =================================================================== -->
    <div
        x-show="addModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="addModal.open = false"
    >
        <div
            @click.outside="addModal.open = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-lg max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-charcoal">Add New Employee</h3>
                    <p class="text-xs text-gray-500">Creates Employee Portal login, unique QR code, and 4-digit PIN.</p>
                </div>
                <button type="button" @click="addModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <form method="POST" action="{{ route('admin.employees.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Full Name *</label>
                        <input
                            type="text"
                            name="full_name"
                            required
                            placeholder="e.g., Juan Dela Cruz"
                            class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Position *</label>
                        <input
                            type="text"
                            name="position"
                            required
                            placeholder="e.g., Field Technician"
                            class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Login Email Address *</label>
                    <input
                        type="email"
                        name="email"
                        required
                        placeholder="employee@wangjee.com"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                    >
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-charcoal">Portal Login Password *</label>
                        <button
                            type="button"
                            @click="addModal.password = 'password'; addModal.showPassword = true"
                            class="text-[11px] font-semibold text-problue hover:underline cursor-pointer"
                        >
                            Set Default ("password")
                        </button>
                    </div>
                    <div class="relative">
                        <input
                            :type="addModal.showPassword ? 'text' : 'password'"
                            name="password"
                            x-model="addModal.password"
                            required
                            minlength="6"
                            placeholder="Minimum 6 characters"
                            class="w-full px-3.5 py-2 pr-16 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                        >
                        <button
                            type="button"
                            @click="addModal.showPassword = !addModal.showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-500 hover:text-charcoal cursor-pointer"
                            x-text="addModal.showPassword ? 'Hide' : 'Show'"
                        ></button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Contact Number</label>
                        <input
                            type="text"
                            name="contact_number"
                            placeholder="09XX-XXX-XXXX"
                            class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Date Hired *</label>
                        <input
                            type="date"
                            name="date_hired"
                            value="{{ now()->toDateString() }}"
                            required
                            class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Profile Photo (Optional)</label>
                    <input
                        type="file"
                        name="photo"
                        accept="image/*"
                        class="w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-forest/10 file:text-forest"
                    >
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button
                        type="button"
                        @click="addModal.open = false"
                        class="px-4 py-2 bg-softbg hover:bg-gray-200 text-charcoal text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Save Employee
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 2: EDIT EMPLOYEE DETAILS                                      -->
    <!-- =================================================================== -->
    <div
        x-show="editModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="editModal.open = false"
    >
        <div
            @click.outside="editModal.open = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-lg max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-charcoal">Edit Employee Details</h3>
                    <p class="text-xs text-gray-500">Update profile information, login email, or set a new password.</p>
                </div>
                <button type="button" @click="editModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <form method="POST" :action="editModal.updateUrl" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Full Name *</label>
                        <input
                            type="text"
                            name="full_name"
                            x-model="editModal.full_name"
                            required
                            class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Position *</label>
                        <input
                            type="text"
                            name="position"
                            x-model="editModal.position"
                            required
                            class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Login Email Address *</label>
                    <input
                        type="email"
                        name="email"
                        x-model="editModal.email"
                        required
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                    >
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Contact Number</label>
                        <input
                            type="text"
                            name="contact_number"
                            x-model="editModal.contact_number"
                            class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1">Date Hired *</label>
                        <input
                            type="date"
                            name="date_hired"
                            x-model="editModal.date_hired"
                            required
                            class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">New Password (Leave blank to keep current)</label>
                    <div class="relative">
                        <input
                            :type="editModal.showPassword ? 'text' : 'password'"
                            name="password"
                            x-model="editModal.password"
                            minlength="6"
                            placeholder="Enter new password to reset"
                            class="w-full px-3.5 py-2 pr-16 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal"
                        >
                        <button
                            type="button"
                            @click="editModal.showPassword = !editModal.showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-500 hover:text-charcoal cursor-pointer"
                            x-text="editModal.showPassword ? 'Hide' : 'Show'"
                        ></button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Replace Photo (Optional)</label>
                    <input
                        type="file"
                        name="photo"
                        accept="image/*"
                        class="w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-problue/10 file:text-problue"
                    >
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button
                        type="button"
                        @click="editModal.open = false"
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

    <!-- =================================================================== -->
    <!-- MODAL 3: CUSTOM ARCHIVE CONFIRMATION DIALOG (TC-EMP-08)             -->
    <!-- =================================================================== -->
    <div
        x-show="archiveModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
        @keydown.escape.window="archiveModal.open = false"
    >
        <div
            @click.outside="archiveModal.open = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-md p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-2xl bg-alertred/10 text-alertred flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-extrabold text-charcoal">Archive Employee Account?</h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        You are about to archive <strong class="text-charcoal" x-text="archiveModal.full_name"></strong>
                        (<span class="font-mono" x-text="archiveModal.qr_code"></span>).
                    </p>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-softbg border border-gray-200 text-xs text-gray-600 space-y-1.5">
                <p class="flex items-center gap-2">
                    <span class="text-alertred font-bold">&bull;</span>
                    <span>Portal login and QR/PIN scanning access will be <strong>revoked immediately</strong>.</span>
                </p>
                <p class="flex items-center gap-2">
                    <span class="text-forest font-bold">&bull;</span>
                    <span>Historical attendance records remain preserved and you can restore this employee anytime under <strong>Archives</strong>.</span>
                </p>
            </div>

            <form method="POST" :action="archiveModal.archiveUrl" class="flex items-center justify-end gap-2.5 pt-2">
                @csrf
                @method('DELETE')

                <button
                    type="button"
                    @click="archiveModal.open = false"
                    class="px-4 py-2 bg-softbg hover:bg-gray-200 text-charcoal text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="px-5 py-2 bg-alertred hover:bg-red-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer"
                >
                    Yes, Archive Employee
                </button>
            </form>
        </div>
    </div>

</div>

<style>
    [x-cloak] { display: none !important; }
</style>

<script>
    function employeeManager() {
        return {
            addModal: {
                open: false,
                password: '',
                showPassword: false,
            },
            editModal: {
                open: false,
                updateUrl: '',
                full_name: '',
                position: '',
                email: '',
                contact_number: '',
                date_hired: '',
                password: '',
                showPassword: false,
            },
            archiveModal: {
                open: false,
                archiveUrl: '',
                full_name: '',
                position: '',
                qr_code: '',
            },
            openAddModal() {
                this.addModal = {
                    open: true,
                    password: '',
                    showPassword: false,
                };
            },
            openEditModal(data) {
                this.editModal = {
                    open: true,
                    password: '',
                    showPassword: false,
                    ...data,
                };
            },
            openArchiveModal(data) {
                this.archiveModal = {
                    open: true,
                    ...data,
                };
            },
        };
    }
</script>
@endsection