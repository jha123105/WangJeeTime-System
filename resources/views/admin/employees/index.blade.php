@extends('layouts.app')

@section('title', 'Employee Management')
@section('page-title', 'Employee Management')

@section('content')
@php
    $searchVal = $search ?? request('search', '');
@endphp

<div x-data="employeeManager()" class="space-y-6">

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
            <p class="font-semibold text-sm mb-1">Please fix the following errors:</p>
            <ul class="list-disc list-inside text-xs sm:text-sm space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- EMPLOYEE DIRECTORY CONTAINER -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <!-- Top Search & Add Employee Bar -->
        <div class="p-4 sm:p-5 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5">
            <div class="flex items-center justify-between sm:justify-start gap-3">
                <div>
                    <h3 class="text-base font-bold text-charcoal">Active Employees</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Manage staff profiles, QR IDs, and backup PINs.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-softbg text-charcoal text-xs font-bold shrink-0">
                    {{ method_exists($employees, 'total') ? $employees->total() : $employees->count() }} Total
                </span>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <form method="GET" action="{{ route('admin.employees.index') }}" class="flex items-center gap-2">
                    <input
                        type="text"
                        name="search"
                        value="{{ $searchVal }}"
                        placeholder="Search name, role, or QR..."
                        class="flex-1 sm:w-64 px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-xs sm:text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                    <button
                        type="submit"
                        class="px-3.5 py-2 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-xl transition cursor-pointer shrink-0"
                    >
                        Search
                    </button>
                    @if($searchVal !== '')
                        <a href="{{ route('admin.employees.index') }}" class="text-xs text-gray-500 hover:text-alertred underline shrink-0">
                            Reset
                        </a>
                    @endif
                </form>

                <button
                    type="button"
                    @click="addModalOpen = true"
                    class="px-4 py-2 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer inline-flex items-center justify-center gap-1.5 shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Add Employee</span>
                </button>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- MOBILE VIEW: STACKED EMPLOYEE CARDS (No Horizontal Scroll)      -->
        <!-- =============================================================== -->
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($employees as $employee)
                @php
                    $empPin   = $employee->pin_code ?? $employee->pin ?? '—';
                    $empEmail = $employee->email ?? ($employee->user->email ?? '');
                    $hiredFmt = $employee->date_hired ? \Carbon\Carbon::parse($employee->date_hired)->format('M d, Y') : '—';
                    $hiredRaw = $employee->date_hired ? \Carbon\Carbon::parse($employee->date_hired)->format('Y-m-d') : '';
                @endphp
                <div class="p-4 space-y-3">
                    <!-- Header: Avatar, Name, Role & Date Hired -->
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-3 min-w-0">
                            @if(!empty($employee->photo_path))
                                <img
                                    src="{{ asset('storage/' . $employee->photo_path) }}"
                                    alt="{{ $employee->full_name }}"
                                    class="w-10 h-10 rounded-full object-cover border border-gray-200 shrink-0"
                                >
                            @else
                                <div class="w-10 h-10 rounded-full bg-forest/15 text-forest font-bold text-sm flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($employee->full_name, 0, 1)) }}
                                </div>
                            @endif

                            <div class="min-w-0">
                                <p class="font-bold text-sm text-charcoal truncate">{{ $employee->full_name }}</p>
                                <p class="text-xs text-gray-500 truncate">{{ $employee->position ?? 'Staff' }}</p>
                            </div>
                        </div>

                        <span class="text-[11px] text-gray-400 shrink-0">
                            Hired {{ $hiredFmt }}
                        </span>
                    </div>

                    <!-- Credentials Strip: QR ID & 4-Digit PIN -->
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-softbg rounded-lg px-2.5 py-1.5">
                            <span class="block text-[10px] uppercase tracking-wider text-gray-500 font-semibold">QR ID</span>
                            <span class="block font-mono text-xs font-bold text-charcoal truncate mt-0.5">
                                {{ $employee->qr_code ?? '—' }}
                            </span>
                        </div>
                        <div class="bg-softbg rounded-lg px-2.5 py-1.5">
                            <span class="block text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Backup PIN</span>
                            <span class="block font-mono text-xs font-bold text-problue tracking-widest mt-0.5">
                                {{ $empPin }}
                            </span>
                        </div>
                    </div>

                    <!-- Action Buttons: Print ID, Edit, Archive (All Visible Without Swiping) -->
                    <div class="grid grid-cols-3 gap-2 pt-1">
                        <a
                            href="{{ route('admin.employees.id-card', $employee->id) }}"
                            target="_blank"
                            class="py-2 px-2 bg-problue/10 hover:bg-problue text-problue hover:text-white text-xs font-semibold rounded-lg text-center transition"
                        >
                            Print ID
                        </a>

                        <button
                            type="button"
                            @click="openEditModal({
                                updateUrl: '{{ route('admin.employees.update', $employee->id) }}',
                                full_name: {{ \Illuminate\Support\Js::from($employee->full_name) }},
                                position: {{ \Illuminate\Support\Js::from($employee->position ?? '') }},
                                email: {{ \Illuminate\Support\Js::from($empEmail) }},
                                date_hired: '{{ $hiredRaw }}'
                            })"
                            class="py-2 px-2 bg-softbg hover:bg-gray-200 text-charcoal border border-gray-200 text-xs font-semibold rounded-lg text-center transition cursor-pointer"
                        >
                            Edit
                        </button>

                        <form
                            method="POST"
                            action="{{ route('admin.employees.archive', $employee->id) }}"
                            onsubmit="return confirm('Archive {{ addslashes($employee->full_name) }}? You can restore them later from Archives.');"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="w-full py-2 px-2 bg-alertred/10 hover:bg-alertred text-alertred hover:text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                            >
                                Archive
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-gray-500">
                    No employees found.
                </div>
            @endforelse
        </div>

        <!-- =============================================================== -->
        <!-- DESKTOP VIEW: EMPLOYEE TABLE                                    -->
        <!-- =============================================================== -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-5 py-3.5">Employee</th>
                        <th class="px-5 py-3.5">Position</th>
                        <th class="px-5 py-3.5">QR Code</th>
                        <th class="px-5 py-3.5">Backup PIN</th>
                        <th class="px-5 py-3.5">Date Hired</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($employees as $employee)
                        @php
                            $empPin   = $employee->pin_code ?? $employee->pin ?? '—';
                            $empEmail = $employee->email ?? ($employee->user->email ?? '');
                            $hiredFmt = $employee->date_hired ? \Carbon\Carbon::parse($employee->date_hired)->format('M d, Y') : '—';
                            $hiredRaw = $employee->date_hired ? \Carbon\Carbon::parse($employee->date_hired)->format('Y-m-d') : '';
                        @endphp
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if(!empty($employee->photo_path))
                                        <img
                                            src="{{ asset('storage/' . $employee->photo_path) }}"
                                            alt="{{ $employee->full_name }}"
                                            class="w-9 h-9 rounded-full object-cover border border-gray-200 shrink-0"
                                        >
                                    @else
                                        <div class="w-9 h-9 rounded-full bg-forest/15 text-forest font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($employee->full_name, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-semibold text-charcoal">{{ $employee->full_name }}</p>
                                        @if($empEmail)
                                            <p class="text-xs text-gray-400">{{ $empEmail }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-gray-600">{{ $employee->position ?? '—' }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs text-charcoal whitespace-nowrap">
                                {{ $employee->qr_code ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-problue tracking-widest whitespace-nowrap">
                                {{ $empPin }}
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-500 whitespace-nowrap">
                                {{ $hiredFmt }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a
                                        href="{{ route('admin.employees.id-card', $employee->id) }}"
                                        target="_blank"
                                        class="px-3 py-1.5 bg-problue/10 hover:bg-problue text-problue hover:text-white text-xs font-semibold rounded-lg transition"
                                    >
                                        Print ID
                                    </a>

                                    <button
                                        type="button"
                                        @click="openEditModal({
                                            updateUrl: '{{ route('admin.employees.update', $employee->id) }}',
                                            full_name: {{ \Illuminate\Support\Js::from($employee->full_name) }},
                                            position: {{ \Illuminate\Support\Js::from($employee->position ?? '') }},
                                            email: {{ \Illuminate\Support\Js::from($empEmail) }},
                                            date_hired: '{{ $hiredRaw }}'
                                        })"
                                        class="px-3 py-1.5 bg-softbg hover:bg-gray-200 text-charcoal border border-gray-200 text-xs font-semibold rounded-lg transition cursor-pointer"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.employees.archive', $employee->id) }}"
                                        onsubmit="return confirm('Archive {{ addslashes($employee->full_name) }}? You can restore them later from Archives.');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="px-3 py-1.5 bg-alertred/10 hover:bg-alertred text-alertred hover:text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                                        >
                                            Archive
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-gray-500">
                                No employees found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($employees, 'hasPages') && $employees->hasPages())
            <div class="px-4 sm:px-5 py-3 border-t border-gray-100">
                {{ $employees->links() }}
            </div>
        @endif
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 1: ADD EMPLOYEE                                               -->
    <!-- =================================================================== -->
    <div
        x-show="addModalOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="addModalOpen = false"
    >
        <div
            @click.outside="addModalOpen = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-charcoal">Add New Employee</h3>
                    <p class="text-xs text-gray-500">QR ID and 4-digit backup PIN will be generated automatically.</p>
                </div>
                <button type="button" @click="addModalOpen = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <form method="POST" action="{{ route('admin.employees.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Full Name</label>
                    <input
                        type="text"
                        name="full_name"
                        required
                        placeholder="e.g., Juan Dela Cruz"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Position / Role</label>
                    <input
                        type="text"
                        name="position"
                        required
                        placeholder="e.g., Lab Technician"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Email Address</label>
                    <input
                        type="email"
                        name="email"
                        placeholder="employee@wangjee.com"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Date Hired</label>
                    <input
                        type="date"
                        name="date_hired"
                        value="{{ date('Y-m-d') }}"
                        required
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">ID Photo (Optional)</label>
                    <input
                        type="file"
                        name="photo"
                        accept="image/*"
                        class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-problue/10 file:text-problue hover:file:bg-problue/20"
                    >
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button
                        type="button"
                        @click="addModalOpen = false"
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
    <!-- MODAL 2: EDIT EMPLOYEE                                              -->
    <!-- =================================================================== -->
    <div
        x-show="editModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="editModal.open = false"
    >
        <div
            @click.outside="editModal.open = false"
            class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-charcoal">Edit Employee</h3>
                    <p class="text-xs text-gray-500">Update employee details.</p>
                </div>
                <button type="button" @click="editModal.open = false" class="text-gray-400 hover:text-charcoal text-lg font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <form method="POST" :action="editModal.updateUrl" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Full Name</label>
                    <input
                        type="text"
                        name="full_name"
                        x-model="editModal.full_name"
                        required
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Position / Role</label>
                    <input
                        type="text"
                        name="position"
                        x-model="editModal.position"
                        required
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Email Address</label>
                    <input
                        type="email"
                        name="email"
                        x-model="editModal.email"
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Date Hired</label>
                    <input
                        type="date"
                        name="date_hired"
                        x-model="editModal.date_hired"
                        required
                        class="w-full px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1">Update Photo (Optional)</label>
                    <input
                        type="file"
                        name="photo"
                        accept="image/*"
                        class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-problue/10 file:text-problue hover:file:bg-problue/20"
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
                        Update Employee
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
    function employeeManager() {
        return {
            addModalOpen: false,
            editModal: {
                open: false,
                updateUrl: '',
                full_name: '',
                position: '',
                email: '',
                date_hired: '',
            },
            openEditModal(data) {
                this.editModal = { open: true, ...data };
            },
        };
    }
</script>
@endsection