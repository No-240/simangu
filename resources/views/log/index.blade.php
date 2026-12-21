@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('subtitle', 'Riwayat perubahan data penting di sistem')

@php
    $labelRole = ['owner' => 'Owner', 'admin' => 'Admin', 'staff' => 'Staff'];
    $warnaRole = [
        'owner' => 'bg-purple-500/15 text-purple-300',
        'admin' => 'bg-sky-500/15 text-sky-300',
        'staff' => 'bg-slate-500/15 text-slate-300',
    ];
    $input = 'rounded-lg border border-line bg-surface-2 px-3 py-2 text-sm text-slate-100 placeholder:text-muted focus:border-brand focus:outline-none';
@endphp

@section('content')
<form method="GET" action="{{ route('log.index') }}" class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center">
    <select name="kategori" class="{{ $input }}">
        <option value="">Semua aktivitas</option>
        @foreach ($kategoriList as $kode => $label)
            <option value="{{ $kode }}" @selected($kategori === $kode)>{{ $label }}</option>
        @endforeach
    </select>

    <input type="search" name="q" value="{{ $cari }}" placeholder="Cari pengguna atau keterangan..."
           class="{{ $input }} w-full sm:w-80">

    <button type="submit"
            class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-app hover:bg-brand-dark hover:text-white">
        Cari
    </button>

    @if ($kategori !== '' || $cari !== '')
        <a href="{{ route('log.index') }}" class="text-sm text-muted hover:text-slate-100">Reset</a>
    @endif
</form>

<div class="overflow-hidden rounded-xl border border-line bg-surface">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-3 font-semibold">Waktu</th>
                    <th class="px-5 py-3 font-semibold">Pengguna</th>
                    <th class="px-5 py-3 font-semibold">Aktivitas</th>
                    <th class="px-5 py-3 font-semibold">Keterangan</th>
                    <th class="px-5 py-3 font-semibold">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($logs as $log)
                    @php $awalan = explode('.', $log->aksi)[0]; @endphp
                    <tr class="hover:bg-surface-2">
                        <td class="whitespace-nowrap px-5 py-3 text-slate-400">
                            {{ $log->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') }}
                        </td>
                        <td class="px-5 py-3">
                            <span class="font-medium text-slate-100">{{ $log->nama_user ?? '-' }}</span>
                            @if ($log->role_user)
                                <span class="ml-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $warnaRole[$log->role_user] ?? $warnaRole['staff'] }}">
                                    {{ $labelRole[$log->role_user] ?? ucfirst($log->role_user) }}
                                </span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-3 text-slate-300">{{ $kategoriList[$awalan] ?? $log->aksi }}</td>
                        <td class="px-5 py-3 text-slate-200">{{ $log->deskripsi }}</td>
                        <td class="whitespace-nowrap px-5 py-3 text-slate-400">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-muted">Belum ada aktivitas yang tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($logs->hasPages())
    <div class="mt-4 flex items-center justify-between text-sm">
        @if ($logs->previousPageUrl())
            <a href="{{ $logs->previousPageUrl() }}"
               class="rounded-lg bg-surface-2 px-4 py-2 font-semibold text-slate-100 hover:bg-line">
                <i class="fa-solid fa-chevron-left"></i> Lebih baru
            </a>
        @else
            <span></span>
        @endif

        @if ($logs->nextPageUrl())
            <a href="{{ $logs->nextPageUrl() }}"
               class="rounded-lg bg-surface-2 px-4 py-2 font-semibold text-slate-100 hover:bg-line">
                Lebih lama <i class="fa-solid fa-chevron-right"></i>
            </a>
        @endif
    </div>
@endif
@endsection