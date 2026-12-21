@extends('layouts.app')

@section('title', 'Laporan')
@section('subtitle', 'Rekapitulasi barang dan rekomendasi restock')

@section('content')
@php
    $rp = fn ($angka) => number_format($angka, 0, ',', '.');
    $kosong = '<span class="rounded bg-surface-2 px-2 py-0.5 text-xs text-muted">Belum diatur</span>';
    $pilih = 'rounded-lg border border-line bg-surface px-3 py-2 text-sm text-slate-100 focus:border-brand focus:outline-none';
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
        @foreach ($errors->all() as $pesan)
            <p>{{ $pesan }}</p>
        @endforeach
    </div>
@endif

{{-- Filter periode --}}
<form method="GET" action="{{ route('laporan') }}" class="mb-6 flex flex-wrap items-end gap-3">
    <div>
        <label for="bulan" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Bulan</label>
        <select id="bulan" name="bulan" class="{{ $pilih }}">
            @foreach ($daftarBulan as $angka => $nama)
                <option value="{{ $angka }}" @selected($mulai->month === $angka)>{{ $nama }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="tahun" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Tahun</label>
        <select id="tahun" name="tahun" class="{{ $pilih }}">
            @foreach ($daftarTahun as $t)
                <option value="{{ $t }}" @selected($mulai->year === $t)>{{ $t }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit"
            class="inline-flex items-center gap-2 rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-app hover:bg-brand-dark hover:text-white">
        <i class="fa-solid fa-filter"></i> Tampilkan
    </button>
</form>

{{-- Ringkasan --}}
<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ([
        ['Barang Masuk', $rp($ringkasan['masuk']), 'fa-arrow-down', 'bg-brand/15 text-brand'],
        ['Barang Keluar', $rp($ringkasan['keluar']), 'fa-arrow-up', 'bg-amber-500/15 text-amber-300'],
        ['Total Stok Akhir', $rp($ringkasan['stok']), 'fa-cubes', 'bg-sky-500/15 text-sky-300'],
        ['Nilai Persediaan', 'Rp ' . $rp($ringkasan['nilai']), 'fa-coins', 'bg-brand/15 text-brand'],
    ] as [$label, $nilai, $ikon, $warna])
        <div class="flex items-center gap-4 rounded-xl border border-line bg-surface p-5">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $warna }}">
                <i class="fa-solid {{ $ikon }}"></i>
            </span>
            <div class="min-w-0">
                <p class="text-xs uppercase tracking-wide text-muted">{{ $label }}</p>
                <p class="truncate text-xl font-bold text-slate-100">{{ $nilai }}</p>
            </div>
        </div>
    @endforeach
</div>

{{-- Rekapitulasi barang --}}
<div class="mb-6 overflow-hidden rounded-xl border border-line bg-surface">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
        <div>
            <h2 class="font-semibold text-slate-100">Rekapitulasi Barang, {{ $namaPeriode }}</h2>
            <p class="text-xs text-muted">{{ $rekap->count() }} jenis barang. Nilai dihitung dengan harga barang saat ini.</p>
        </div>
        <a href="{{ route('laporan.rekap.unduh', ['bulan' => $mulai->month, 'tahun' => $mulai->year]) }}"
           class="inline-flex items-center gap-2 rounded-lg bg-surface-2 px-4 py-2 text-sm font-semibold text-slate-100 hover:bg-brand/15 hover:text-brand">
            <i class="fa-solid fa-file-excel"></i> Unduh Excel
        </a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-3 font-semibold">Kode</th>
                    <th class="px-5 py-3 font-semibold">Nama</th>
                    <th class="px-5 py-3 font-semibold">Kategori</th>
                    <th class="px-5 py-3 font-semibold">Lokasi</th>
                    <th class="px-5 py-3 text-right font-semibold">Stok Awal</th>
                    <th class="px-5 py-3 text-right font-semibold">Masuk</th>
                    <th class="px-5 py-3 text-right font-semibold">Keluar</th>
                    <th class="px-5 py-3 text-right font-semibold">Penyesuaian</th>
                    <th class="px-5 py-3 text-right font-semibold">Stok Akhir</th>
                    <th class="px-5 py-3 text-right font-semibold">Nilai (Rp)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($rekap as $b)
                    <tr>
                        <td class="whitespace-nowrap px-5 py-3 font-medium text-slate-300">{{ $b->kode }}</td>
                        <td class="px-5 py-3 text-slate-100">{{ $b->nama }}</td>
                        <td class="px-5 py-3 text-slate-400">{!! $b->kategori ? e($b->kategori) : $kosong !!}</td>
                        <td class="px-5 py-3 text-slate-400">{!! $b->lokasi ? e($b->lokasi) : $kosong !!}</td>
                        <td class="px-5 py-3 text-right text-slate-200">{{ $rp($b->stok_awal) }}</td>
                        <td class="px-5 py-3 text-right text-brand">{{ $b->masuk ? '+' . $rp($b->masuk) : '-' }}</td>
                        <td class="px-5 py-3 text-right text-amber-300">{{ $b->keluar ? '-' . $rp($b->keluar) : '-' }}</td>
                        <td class="px-5 py-3 text-right text-slate-300">{{ $b->penyesuaian ? ($b->penyesuaian > 0 ? '+' : '') . number_format($b->penyesuaian, 0, ',', '.') : '-' }}</td>
                        <td class="px-5 py-3 text-right font-semibold text-slate-100">{{ $rp($b->stok_akhir) }} {{ $b->satuan }}</td>
                        <td class="px-5 py-3 text-right text-slate-200">{{ $rp($b->nilai_akhir) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-5 py-10 text-center text-muted">Belum ada data barang.</td></tr>
                @endforelse
            </tbody>
            @if ($rekap->isNotEmpty())
                <tfoot class="bg-surface-2 font-semibold text-slate-100">
                    <tr>
                        <td colspan="5" class="px-5 py-3 text-right">Total</td>
                        <td class="px-5 py-3 text-right">{{ $rp($ringkasan['masuk']) }}</td>
                        <td class="px-5 py-3 text-right">{{ $rp($ringkasan['keluar']) }}</td>
                        <td class="px-5 py-3 text-right">{{ $rekap->sum('penyesuaian') > 0 ? '+' : '' }}{{ number_format($rekap->sum('penyesuaian'), 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-right">{{ $rp($ringkasan['stok']) }}</td>
                        <td class="px-5 py-3 text-right">{{ $rp($ringkasan['nilai']) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

{{-- Rekomendasi restock --}}
<div class="overflow-hidden rounded-xl border border-line bg-surface">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
        <div>
            <h2 class="font-semibold text-slate-100">Rekomendasi Restock</h2>
            <p class="text-xs text-muted">Barang yang stoknya di batas minimum atau di bawahnya. Saran pesan = 2 x stok minimum dikurangi stok sekarang.</p>
        </div>
        <a href="{{ route('laporan.restock.unduh') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-surface-2 px-4 py-2 text-sm font-semibold text-slate-100 hover:bg-brand/15 hover:text-brand">
            <i class="fa-solid fa-file-excel"></i> Unduh Excel
        </a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-3 font-semibold">Kode</th>
                    <th class="px-5 py-3 font-semibold">Nama</th>
                    <th class="px-5 py-3 font-semibold">Lokasi</th>
                    <th class="px-5 py-3 text-right font-semibold">Stok</th>
                    <th class="px-5 py-3 text-right font-semibold">Min.</th>
                    <th class="whitespace-nowrap px-5 py-3 font-semibold">Status</th>
                    <th class="px-5 py-3 text-right font-semibold">Saran Pesan</th>
                    <th class="px-5 py-3 text-right font-semibold">Estimasi (Rp)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($restock as $b)
                    <tr>
                        <td class="whitespace-nowrap px-5 py-3 font-medium text-slate-300">{{ $b->kode }}</td>
                        <td class="px-5 py-3 text-slate-100">{{ $b->nama }}</td>
                        <td class="px-5 py-3 text-slate-400">{!! $b->lokasi ? e($b->lokasi) : $kosong !!}</td>
                        <td class="px-5 py-3 text-right text-slate-200">{{ $rp($b->stok) }}</td>
                        <td class="px-5 py-3 text-right text-slate-300">{{ $rp($b->stok_minimum) }}</td>
                        <td class="whitespace-nowrap px-5 py-3">
                            @if ($b->status === 'Habis')
                                <span class="rounded-full bg-red-500/15 px-2.5 py-1 text-xs font-semibold text-red-300">Habis</span>
                            @else
                                <span class="rounded-full bg-amber-500/15 px-2.5 py-1 text-xs font-semibold text-amber-300">Menipis</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right font-semibold text-slate-100">{{ $rp($b->saran) }} {{ $b->satuan }}</td>
                        <td class="px-5 py-3 text-right text-slate-200">{{ $rp($b->estimasi) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-10 text-center text-muted">Semua stok di atas batas minimum.</td></tr>
                @endforelse
            </tbody>
            @if ($restock->isNotEmpty())
                <tfoot class="bg-surface-2 font-semibold text-slate-100">
                    <tr>
                        <td colspan="7" class="px-5 py-3 text-right">Total Estimasi</td>
                        <td class="px-5 py-3 text-right">{{ $rp($restock->sum('estimasi')) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
