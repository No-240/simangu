@extends('layouts.app')

@section('title', 'Opname ' . $opname->nomor)
@section('subtitle', 'Pencocokan stok fisik dengan stok sistem')

@section('content')
@php
    $rp      = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $selesai = $opname->status === 'selesai';
    $warna   = [
        'draft'   => 'bg-amber-500/15 text-amber-300',
        'selesai' => 'bg-brand/15 text-brand',
        'batal'   => 'bg-red-500/15 text-red-300',
    ];
    $label = ['draft' => 'Berjalan', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'];
    $input = 'rounded-lg border border-line bg-surface-2 px-3 py-2 text-sm text-slate-100 placeholder:text-muted focus:border-brand focus:outline-none';

    $dihitung = $detail->whereNotNull('stok_fisik')->count();
    $lebih    = $detail->where('selisih', '>', 0)->sum('selisih');
    $kurang   = abs($detail->where('selisih', '<', 0)->sum('selisih'));
    $sesuai   = $detail->filter(fn ($d) => $d->selisih !== null && $d->selisih != 0)->count();
    $nilaiNet = $detail->sum(fn ($d) => (int) $d->selisih * (int) ($d->barang->harga ?? 0));
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
        @foreach ($errors->all() as $pesan)
            <p>{{ $pesan }}</p>
        @endforeach
    </div>
@endif

{{-- Informasi opname --}}
<div class="mb-4 flex flex-col gap-4 rounded-xl border border-line bg-surface p-5 sm:flex-row sm:items-start sm:justify-between">
    <div class="space-y-1 text-sm">
        <p class="text-lg font-semibold text-slate-100">
            {{ $opname->nomor }}
            <span class="ml-2 rounded-full px-2.5 py-1 align-middle text-xs font-semibold {{ $warna[$opname->status] ?? '' }}">
                {{ $label[$opname->status] ?? $opname->status }}
            </span>
        </p>
        <p class="text-slate-300">Tanggal mulai: {{ $opname->tanggal->format('d-m-Y') }}, oleh {{ $opname->pembuat->name ?? '-' }}</p>
        @if ($selesai)
            <p class="text-slate-300">
                Diselesaikan: {{ $opname->selesai_pada?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }},
                oleh {{ $opname->penyelesai->name ?? '-' }}
            </p>
        @endif
        @if ($opname->catatan)
            <p class="text-muted">Catatan: {{ $opname->catatan }}</p>
        @endif
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('opname.index') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-surface-2 px-4 py-2 text-sm font-semibold text-slate-100 hover:bg-line">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>

        @if ($editable)
            <form method="POST" action="{{ route('opname.batal', $opname) }}"
                  onsubmit="return confirm('Batalkan opname ini? Hasil hitungan dibuang dan stok tidak berubah.')">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-red-600/90 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
                    <i class="fa-solid fa-ban"></i> Batalkan Opname
                </button>
            </form>
        @endif
    </div>
</div>

{{-- Ringkasan hasil (setelah selesai) --}}
@if ($selesai)
    <div class="mb-4 grid grid-cols-2 gap-4 xl:grid-cols-5">
        @foreach ([
            ['Barang Dihitung',    $dihitung,        'text-slate-100'],
            ['Barang Disesuaikan', $sesuai,          'text-slate-100'],
            ['Selisih Lebih',      '+' . $lebih,     'text-brand'],
            ['Selisih Kurang',     '-' . $kurang,    'text-red-400'],
            ['Nilai Selisih Bersih', ($nilaiNet > 0 ? '+' : '') . $rp($nilaiNet), $nilaiNet < 0 ? 'text-red-400' : 'text-slate-100'],
        ] as [$judul, $nilai, $warnaTeks])
            <div class="min-w-0 rounded-xl border border-line bg-surface p-4">
                <p class="text-xs text-muted">{{ $judul }}</p>
                <p class="mt-1 truncate text-xl font-bold {{ $warnaTeks }}">{{ $nilai }}</p>
            </div>
        @endforeach
    </div>
@endif

@if ($editable)
<form method="POST" action="{{ route('opname.simpan', $opname) }}">
    @csrf

    <div class="sticky top-16 z-20 mb-4 flex flex-col gap-3 rounded-xl border border-line bg-surface p-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
            <input id="cari" type="search" placeholder="Cari kode, nama, atau rak..." class="{{ $input }} w-full sm:w-72">
            <span class="text-sm text-muted">Terisi <b id="terisi" class="text-slate-100">0</b> dari {{ $detail->count() }} barang</span>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="submit"
                    class="rounded-lg bg-surface-2 px-4 py-2.5 text-sm font-semibold text-slate-100 hover:bg-line">
                Simpan Hitungan
            </button>
            <button type="submit" formaction="{{ route('opname.selesai', $opname) }}"
                    onclick="return confirm('Selesaikan opname dan sesuaikan stok sistem dengan hasil hitung? Setelah selesai tidak bisa dibatalkan.')"
                    class="rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-app hover:bg-brand-dark hover:text-white">
                Selesaikan Opname
            </button>
        </div>
    </div>
@endif

<div class="overflow-hidden rounded-xl border border-line bg-surface">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-3 font-semibold">Barang</th>
                    <th class="px-5 py-3 font-semibold">Rak</th>
                    <th class="px-5 py-3 text-right font-semibold">Stok Sistem</th>
                    <th class="px-5 py-3 text-right font-semibold">Stok Fisik</th>
                    <th class="px-5 py-3 text-right font-semibold">Selisih</th>
                    @unless ($editable)
                        <th class="px-5 py-3 text-right font-semibold">Nilai Selisih</th>
                    @endunless
                    <th class="px-5 py-3 font-semibold">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($detail as $d)
                    @php
                        $b = $d->barang;
                        $sistem = $selesai ? $d->stok_sistem : ($b->stok ?? null);
                        $sel = $selesai
                            ? $d->selisih
                            : (($d->stok_fisik !== null && $sistem !== null) ? $d->stok_fisik - $sistem : null);
                    @endphp

                    @if ($editable)
                        @continue(! $b)
                        <tr data-cari="{{ \Illuminate\Support\Str::lower($b->kode . ' ' . $b->nama . ' ' . $b->lokasi) }}">
                            <td class="px-5 py-3 text-slate-100">
                                {{ $b->nama }}
                                <span class="block text-xs text-muted">{{ $b->kode }}</span>
                            </td>
                            <td class="px-5 py-3 text-slate-400">{{ $b->lokasi ?: '-' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right text-slate-300">{{ $b->stok }} {{ $b->satuan }}</td>
                            <td class="px-5 py-3 text-right">
                                <input type="number" min="0" step="1" inputmode="numeric"
                                       name="fisik[{{ $d->id }}]"
                                       value="{{ old('fisik.' . $d->id, $d->stok_fisik) }}"
                                       data-sistem="{{ $b->stok }}"
                                       class="in-fisik {{ $input }} w-28 text-right">
                            </td>
                            <td class="sel px-5 py-3 text-right font-semibold text-muted">-</td>
                            <td class="px-5 py-3">
                                <input type="text" maxlength="255"
                                       name="keterangan[{{ $d->id }}]"
                                       value="{{ old('keterangan.' . $d->id, $d->keterangan) }}"
                                       placeholder="Opsional"
                                       class="{{ $input }} w-full min-w-40">
                            </td>
                        </tr>
                    @else
                        <tr>
                            <td class="px-5 py-3 text-slate-100">
                                {{ $b->nama ?? '(barang dihapus)' }}
                                <span class="block text-xs text-muted">{{ $b->kode ?? '-' }}</span>
                            </td>
                            <td class="px-5 py-3 text-slate-400">{{ $b->lokasi ?? '-' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right text-slate-300">
                                {{ $sistem !== null ? $sistem . ' ' . ($b->satuan ?? '') : '-' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right text-slate-300">
                                {{ $d->stok_fisik !== null ? $d->stok_fisik . ' ' . ($b->satuan ?? '') : 'Tidak dihitung' }}
                            </td>
                            <td class="px-5 py-3 text-right font-semibold
                                {{ $sel === null || $sel == 0 ? 'text-muted' : ($sel > 0 ? 'text-brand' : 'text-red-400') }}">
                                {{ $sel === null ? '-' : (($sel > 0 ? '+' : '') . $sel) }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right text-slate-300">
                                {{ $sel === null || $sel == 0 ? '-' : (($sel > 0 ? '+' : '-') . $rp(abs($sel) * (int) ($b->harga ?? 0))) }}
                            </td>
                            <td class="px-5 py-3 text-slate-400">{{ $d->keterangan ?: '-' }}</td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@if ($editable)
</form>
@endif
@endsection

@if ($editable)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var inputs = Array.prototype.slice.call(document.querySelectorAll('.in-fisik'));
    var cari   = document.getElementById('cari');
    var terisi = document.getElementById('terisi');

    function hitung(el) {
        var sel = el.closest('tr').querySelector('.sel');
        if (el.value === '') {
            sel.textContent = '-';
            sel.className = 'sel px-5 py-3 text-right font-semibold text-muted';
            return;
        }
        var d = parseInt(el.value, 10) - parseInt(el.dataset.sistem, 10);
        sel.textContent = d > 0 ? '+' + d : String(d);
        sel.className = 'sel px-5 py-3 text-right font-semibold ' +
            (d > 0 ? 'text-brand' : (d < 0 ? 'text-red-400' : 'text-muted'));
    }

    function hitungTerisi() {
        terisi.textContent = inputs.filter(function (i) { return i.value !== ''; }).length;
    }

    inputs.forEach(function (el) {
        hitung(el);

        el.addEventListener('input', function () { hitung(el); hitungTerisi(); });

        // Enter pindah ke barang berikutnya, bukan mengirim form
        el.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            for (var j = inputs.indexOf(el) + 1; j < inputs.length; j++) {
                if (!inputs[j].closest('tr').classList.contains('hidden')) {
                    inputs[j].focus();
                    inputs[j].select();
                    break;
                }
            }
        });
    });

    hitungTerisi();

    cari.addEventListener('input', function () {
        var kata = cari.value.toLowerCase();
        document.querySelectorAll('tbody tr[data-cari]').forEach(function (tr) {
            tr.classList.toggle('hidden', tr.dataset.cari.indexOf(kata) === -1);
        });
    });
});
</script>
@endpush
@endif