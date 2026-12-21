@extends('layouts.app')

@section('title', 'Stock Opname')
@section('subtitle', 'Pencocokan stok fisik gudang dengan stok di sistem')

@section('content')
@php
    $isAdmin = auth()->user()->role === 'admin';
    $warna   = [
        'draft'   => 'bg-amber-500/15 text-amber-300',
        'selesai' => 'bg-brand/15 text-brand',
        'batal'   => 'bg-red-500/15 text-red-300',
    ];
    $label = ['draft' => 'Berjalan', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'];
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
        @foreach ($errors->all() as $pesan)
            <p>{{ $pesan }}</p>
        @endforeach
    </div>
@endif

@if ($isAdmin)
    @if ($draft)
        <div class="mb-4 flex flex-col gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-amber-300">
                Opname <b>{{ $draft->nomor }}</b> masih berjalan. Selesaikan atau batalkan dulu sebelum memulai yang baru.
            </p>
            <a href="{{ route('opname.show', $draft) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-app hover:bg-brand-dark hover:text-white">
                <i class="fa-solid fa-play"></i> Lanjutkan
            </a>
        </div>
    @else
        <form method="POST" action="{{ route('opname.store') }}" class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center">
            @csrf
            <input type="text" name="catatan" maxlength="255" value="{{ old('catatan') }}"
                   placeholder="Catatan (opsional), misalnya: Opname akhir tahun"
                   class="w-full rounded-lg border border-line bg-surface-2 px-3 py-2 text-sm text-slate-100 placeholder:text-muted focus:border-brand focus:outline-none sm:w-96">
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-app hover:bg-brand-dark hover:text-white">
                <i class="fa-solid fa-plus"></i> Mulai Opname Baru
            </button>
        </form>
    @endif
@endif

<div class="overflow-hidden rounded-xl border border-line bg-surface">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-3 font-semibold">Nomor</th>
                    <th class="px-5 py-3 font-semibold">Tanggal</th>
                    <th class="px-5 py-3 font-semibold">Dibuat Oleh</th>
                    <th class="px-5 py-3 font-semibold">Status</th>
                    <th class="px-5 py-3 text-right font-semibold">Dihitung</th>
                    <th class="px-5 py-3 text-right font-semibold">Disesuaikan</th>
                    <th class="px-5 py-3 font-semibold">Catatan</th>
                    <th class="px-5 py-3 font-semibold">Opsi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($daftar as $o)
                    <tr class="{{ $o->status === 'batal' ? 'opacity-60' : '' }}">
                        <td class="whitespace-nowrap px-5 py-3 font-medium text-slate-100">{{ $o->nomor }}</td>
                        <td class="whitespace-nowrap px-5 py-3 text-slate-200">{{ $o->tanggal->format('d-m-Y') }}</td>
                        <td class="px-5 py-3 text-slate-200">{{ $o->pembuat->name ?? '-' }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $warna[$o->status] ?? '' }}">
                                {{ $label[$o->status] ?? $o->status }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right text-slate-200">
                            {{ $o->status === 'batal' ? '-' : $o->dihitung_count . ' / ' . $o->total_count }}
                        </td>
                        <td class="px-5 py-3 text-right text-slate-200">
                            {{ $o->status === 'selesai' ? $o->disesuaikan_count : '-' }}
                        </td>
                        <td class="px-5 py-3 text-slate-400">{{ $o->catatan ?: '-' }}</td>
                        <td class="px-5 py-3">
                            <a href="{{ route('opname.show', $o) }}"
                               class="inline-flex items-center gap-1.5 rounded-lg bg-surface-2 px-3 py-1.5 text-xs font-semibold text-slate-100 hover:bg-brand/15 hover:text-brand">
                                <i class="fa-solid fa-eye"></i>
                                {{ $isAdmin && $o->status === 'draft' ? 'Lanjutkan' : 'Lihat' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-10 text-center text-muted">Belum ada stock opname.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection