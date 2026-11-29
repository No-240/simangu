@extends('layouts.app')

@section('title', 'Buat Invoice')
@section('subtitle', 'Pilih surat jalan yang akan ditagihkan')

@section('content')
@if ($errors->any())
    <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
        @foreach ($errors->all() as $pesan)
            <p>{{ $pesan }}</p>
        @endforeach
    </div>
@endif

<form method="POST" action="{{ route('dokumen.invoice.simpan') }}">
    @csrf

    <div class="mb-4 overflow-hidden rounded-xl border border-line bg-surface">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="w-12 px-5 py-3"></th>
                        <th class="px-5 py-3 font-semibold">No. Surat Jalan</th>
                        <th class="px-5 py-3 font-semibold">Tanggal</th>
                        <th class="px-5 py-3 font-semibold">Penerima</th>
                        <th class="px-5 py-3 text-right font-semibold">Jumlah Barang</th>
                        <th class="px-5 py-3 text-right font-semibold">Total (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($suratJalan as $sj)
                        @php
                            $total = $sj->barangKeluar->sum(fn ($b) => $b->jumlah * $b->harga_satuan);
                        @endphp
                        <tr>
                            <td class="px-5 py-3">
                                <input type="radio" name="surat_jalan" value="{{ $sj->id }}"
                                       @checked((int) old('surat_jalan') === $sj->id) class="h-4 w-4">
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-100">{{ $sj->nomor }}</td>
                            <td class="px-5 py-3 text-slate-200">{{ $sj->tanggal->format('d-m-Y') }}</td>
                            <td class="px-5 py-3 text-slate-200">{{ $sj->barangKeluar->first()->penerima ?? '-' }}</td>
                            <td class="px-5 py-3 text-right text-slate-200">{{ $sj->barangKeluar->count() }}</td>
                            <td class="px-5 py-3 text-right text-slate-200">{{ number_format($total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-muted">
                                Tidak ada surat jalan yang menunggu invoice.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($suratJalan->isNotEmpty())
        <div class="flex justify-end gap-2">
            <a href="{{ route('dokumen.index') }}"
               class="rounded-lg bg-surface-2 px-4 py-2.5 text-sm font-semibold text-slate-100 hover:bg-line">Batal</a>
            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-app hover:bg-brand-dark hover:text-white">
                <i class="fa-solid fa-file-invoice-dollar"></i> Terbitkan Invoice
            </button>
        </div>
    @endif
</form>
@endsection
