@extends('layouts.app')

@section('title', 'Archives')
@section('page-title', 'Archived Employees')

@section('content')
@php
    $search = $search ?? trim((string) request()->get('search', ''));
    $archivedEmployees = $archivedEmployees ?? $employees ?? \App\Models\Employee::onlyTrashed()
        ->with('user')
        ->when($search !== '', fn ($q) => $q->where('full_name', 'like', "%{$search}%")->orWhere('position', 'like', "%{$search}%"))
        ->orderByDesc('deleted_at')
        ->paginate(15)
        ->withQueryString();
@endphp

<div class="space-y-6">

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

    <!-- Search Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-charcoal">Archived Staff Records</h2>
            <p class="text-xs text-gray-500 mt-0.5">Historical attendance logs remain preserved. Restore access or permanently purge records.</p>
        </div>

        <form method="GET" action="{{ route('admin.archives') }}" class="flex items-center gap-2">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Search archived staff..."
                class="w-full sm:w-60 px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-xs sm:text-sm text-charcoal focus:outline-none focus:border-problue"
            >
            <button type="submit" class="px-3.5 py-2 bg-softbg hover:bg-gray-200 border border-gray-300 text-charcoal text-xs sm:text-sm font-semibold rounded-xl cursor-pointer shrink-0">
                Search
            </button>
        </form>
    </div>

    <!-- ARCHIVES LIST CONTAINER -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-visible">

        <!-- MOBILE VIEW: STACKED CARDS WITH 3-DOT MENU -->
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($archivedEmployees as $emp)
                <div class="p-4 flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1 space-y-1">
                        <p class="font-bold text-sm text-charcoal truncate">{{ $emp->full_name }}</p>
                        <p class="text-xs text-gray-500 truncate">{{ $emp->position }}</p>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-softbg border border-gray-200 text-charcoal">
                                {{ $emp->qr_code }}
                            </span>
                            <span class="text-[11px] text-gray-400">
                                Archived {{ $emp->deleted_at ? $emp->deleted_at->format('M d, Y') : '—' }}
                            </span>
                        </div>
                    </div>

                    <!-- Horizontal 3-Dots Dropdown -->
                    <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative shrink-0">
                        <button
                            type="button"
                            @click="open = !open"
                            aria-label="Archive actions"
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

                            <div class="my-1 border-t border-gray-100"></div>

                            <form
                                method="POST"
                                action="{{ route('admin.archives.force-delete', $emp->id) }}"
                                onsubmit="return confirm('PERMANENTLY delete {{ addslashes($emp->full_name) }}? This cannot be undone.');"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="w-full px-3.5 py-2 text-xs font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    <span>Delete Forever</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-gray-500">
                    No archived employees found.
                </div>
            @endforelse
        </div>

        <!-- DESKTOP VIEW: ARCHIVES TABLE WITH 3-DOT DROPDOWN -->
        <div class="hidden md:block overflow-visible">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-5 py-3.5">Employee Name</th>
                        <th class="px-5 py-3.5">Position</th>
                        <th class="px-5 py-3.5">QR Code</th>
                        <th class="px-5 py-3.5">Date Archived</th>
                        <th class="px-5 py-3.5 text-right w-16">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($archivedEmployees as $emp)
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5 font-bold">{{ $emp->full_name }}</td>
                            <td class="px-5 py-3.5 text-gray-600">{{ $emp->position }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs">
                                <span class="px-2.5 py-1 rounded-md bg-softbg border border-gray-200">{{ $emp->qr_code }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">
                                {{ $emp->deleted_at ? $emp->deleted_at->format('M d, Y h:i A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <!-- Horizontal 3-Dots Dropdown -->
                                <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative inline-block text-left">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        aria-label="Archive actions"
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

                                        <div class="my-1 border-t border-gray-100"></div>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.archives.force-delete', $emp->id) }}"
                                            onsubmit="return confirm('PERMANENTLY delete {{ addslashes($emp->full_name) }}? This cannot be undone.');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="w-full px-3.5 py-2 text-xs font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                <span>Delete Forever</span>
                                            </button>
                                        </form>
                                    </div>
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

        @if(method_exists($archivedEmployees, 'hasPages') && $archivedEmployees->hasPages())
            <div class="px-4 sm:px-5 py-3 border-t border-gray-100">
                {{ $archivedEmployees->links() }}
            </div>
        @endif
    </div>

</div>

<style>[x-cloak] { display: none !important; }</style>
@endsection