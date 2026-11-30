@extends('layouts.app')

@section('title', 'Archived Employees')
@section('page-title', 'Employee Archives')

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

    <!-- Archive Container -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center justify-between sm:justify-start gap-3">
                <h3 class="text-base font-bold text-charcoal">Archived Employee Records</h3>
                <span class="px-2.5 py-1 rounded-full bg-softbg text-charcoal text-xs font-bold shrink-0">
                    {{ $archivedCount }} Archived
                </span>
            </div>

            <!-- Search Form -->
            <form method="GET" action="{{ route('admin.archives') }}" class="flex items-center gap-2 w-full sm:w-auto">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search name or position..."
                    class="flex-1 sm:w-64 px-3.5 py-2 bg-softbg border border-gray-300 rounded-lg text-xs sm:text-sm text-charcoal focus:outline-none focus:border-problue"
                >
                <button
                    type="submit"
                    class="px-3.5 py-2 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-lg transition cursor-pointer shrink-0"
                >
                    Search
                </button>
                @if($search !== '')
                    <a href="{{ route('admin.archives') }}" class="text-xs text-gray-500 hover:text-alertred underline shrink-0">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- MOBILE VIEW: STACKED ARCHIVE CARDS (No Horizontal Scroll) -->
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($archivedEmployees as $employee)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-sm text-charcoal truncate">{{ $employee->full_name }}</p>
                            <p class="text-xs text-gray-500 truncate">{{ $employee->position ?? '—' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-md bg-softbg text-gray-600 font-mono text-[11px] shrink-0">
                            {{ $employee->qr_code ?? '—' }}
                        </span>
                    </div>

                    <p class="text-[11px] text-gray-500">
                        Archived on: <span class="font-medium text-charcoal">{{ $employee->deleted_at ? $employee->deleted_at->format('M d, Y h:i A') : '—' }}</span>
                    </p>

                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <form method="POST" action="{{ route('admin.archives.restore', $employee->id) }}">
                            @csrf
                            <button
                                type="submit"
                                class="w-full py-2 bg-forest hover:bg-forest-dark text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                            >
                                Restore
                            </button>
                        </form>

                        <form
                            method="POST"
                            action="{{ route('admin.archives.force-delete', $employee->id) }}"
                            onsubmit="return confirm('Permanently delete {{ addslashes($employee->full_name) }}? This cannot be undone.');"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="w-full py-2 bg-alertred/10 hover:bg-alertred text-alertred hover:text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                            >
                                Delete Permanently
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-gray-500">
                    No archived employees found.
                </div>
            @endforelse
        </div>

        <!-- DESKTOP VIEW: ARCHIVE TABLE -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-5 py-3.5">Employee</th>
                        <th class="px-5 py-3.5">Position</th>
                        <th class="px-5 py-3.5">QR Code</th>
                        <th class="px-5 py-3.5">Archived On</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($archivedEmployees as $employee)
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5 font-semibold">
                                {{ $employee->full_name }}
                            </td>
                            <td class="px-5 py-3.5 text-gray-600">
                                {{ $employee->position ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-gray-500">
                                {{ $employee->qr_code ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-gray-500">
                                {{ $employee->deleted_at ? $employee->deleted_at->format('M d, Y h:i A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-2">
                                    <form method="POST" action="{{ route('admin.archives.restore', $employee->id) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="px-3 py-1.5 bg-forest hover:bg-forest-dark text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                                        >
                                            Restore
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.archives.force-delete', $employee->id) }}"
                                        onsubmit="return confirm('Permanently delete {{ addslashes($employee->full_name) }}? This cannot be undone.');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="px-3 py-1.5 bg-alertred/10 hover:bg-alertred text-alertred hover:text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                                        >
                                            Delete Permanently
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-gray-500">
                                No archived employees found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($archivedEmployees->hasPages())
            <div class="px-4 sm:px-5 py-3 border-t border-gray-100">
                {{ $archivedEmployees->links() }}
            </div>
        @endif
    </div>

</div>
@endsection