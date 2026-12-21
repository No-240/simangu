@extends('layouts.app')

@section('title', 'Dokumen')
@section('subtitle', 'Surat jalan dan dokumen gudang yang sudah diterbitkan')

@section('content')
@php
    $isAdmin = auth()->user()->role === 'admin';
    $namaJenis = ['SJ' => 'Surat Jalan', 'TRM' => 'Tanda Terima', 'INV' => 'Invoice'];
@endphp

@if ($isAdmin)
<div class="mb-4 flex flex-wrap justify-end gap-2">
    <a href="{{ route('dokumen.invoice.baru') }}"
       class="inline-flex items-center gap-2 rounded-lg bg-surface-2 px-4 py-2.5 text-sm font-semibold text-slate-100 hover:bg-line">
        <i class="fa-solid fa-file-invoice-dollar"></i> Buat Invoice
    </a>
    <a href="{{ route('dokumen.surat-jalan.baru') }}"
       class="inline-flex items-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-app hover:bg-brand-dark hover:text-white">
        <i class="fa-solid fa-plus"></i> Buat Surat Jalan
    </a>
</div>
@endif

<div class="overflow-hidden rounded-xl border border-line bg-surface">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-3 font-semibold">Nomor</th>
                    <th class="px-5 py-3 font-semibold">Jenis</th>
                    <th class="px-5 py-3 font-semibold">Tanggal</th>
                    <th class="px-5 py-3 text-right font-semibold">Jumlah Barang</th>
                    <th class="px-5 py-3 font-semibold">Dibuat Oleh</th>
                    <th class="px-5 py-3 font-semibold">Status</th>
                    <th class="px-5 py-3 font-semibold">Opsi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($dokumen as $d)
                    <tr class="{{ $d->status === 'batal' ? 'opacity-60' : '' }}">
                        <td class="px-5 py-3 font-medium text-slate-100">{{ $d->nomor }}</td>
                        <td class="px-5 py-3 text-slate-200">{{ $namaJenis[$d->jenis] ?? $d->jenis }}</td>
                        <td class="px-5 py-3 text-slate-200">{{ $d->tanggal->format('d-m-Y') }}</td>
                        <td class="px-5 py-3 text-right text-slate-200">{{ $d->status === 'batal' ? '-' : $d->barang_keluar_count }}</td>
                        <td class="px-5 py-3 text-slate-200">{{ $d->pembuat->name ?? '-' }}</td>
                        <td class="px-5 py-3">
                            @if ($d->status === 'batal')
                                <span class="rounded-full bg-red-500/15 px-2.5 py-1 text-xs font-semibold text-red-300">Batal</span>
                            @else
                                <span class="rounded-full bg-brand/15 px-2.5 py-1 text-xs font-semibold text-brand">Aktif</span>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-2">
                                @if ($d->status === 'aktif')
                                    <a href="{{ route('dokumen.unduh', $d) }}"
                                       class="inline-flex items-center gap-1.5 rounded-lg bg-surface-2 px-3 py-1.5 text-xs font-semibold text-slate-100 hover:bg-brand/15 hover:text-brand">
                                        <i class="fa-solid fa-download"></i> Unduh
                                    </a>
                                    @if ($isAdmin)
                                        <form method="POST" action="{{ route('dokumen.batal', $d) }}"
                                              onsubmit="return confirm('Batalkan dokumen {{ $d->nomor }}? Nomornya tetap tercatat dan barangnya bisa dipakai di dokumen baru.')">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-red-600/90 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">
                                                <i class="fa-solid fa-ban"></i> Batalkan
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-muted">Belum ada dokumen yang diterbitkan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
