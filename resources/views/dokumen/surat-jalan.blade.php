@extends('layouts.app')

@section('title', 'Buat Surat Jalan')
@section('subtitle', 'Pilih barang keluar untuk satu penerima')

@section('content')
@if ($errors->any())
    <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
        @foreach ($errors->all() as $pesan)
            <p>{{ $pesan }}</p>
        @endforeach
    </div>
@endif

<form method="POST" action="{{ route('dokumen.surat-jalan.simpan') }}">
    @csrf

    @php
        $grup = $tersedia->groupBy(fn ($r) => $r->penerima ?: 'Tanpa penerima');
    @endphp

    @forelse ($grup as $penerima => $rows)
        <div class="mb-4 overflow-hidden rounded-xl border border-line bg-surface">
            <div class="border-b border-line bg-surface-2 px-5 py-3 text-sm font-semibold text-slate-100">
                <i class="fa-solid fa-user mr-2 text-brand"></i>{{ $penerima }}
                <span class="ml-2 text-xs font-normal text-muted">{{ $rows->count() }} barang</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th class="w-12 px-5 py-2"></th>
                            <th class="px-5 py-2 font-semibold">Kode Transaksi</th>
                            <th class="px-5 py-2 font-semibold">Tanggal</th>
                            <th class="px-5 py-2 font-semibold">Barang</th>
                            <th class="px-5 py-2 text-right font-semibold">Jumlah</th>
                            <th class="px-5 py-2 font-semibold">Keperluan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $r)
                            <tr>
                                <td class="px-5 py-2">
                                    <input type="checkbox" name="barang_keluar[]" value="{{ $r->id }}"
                                           data-penerima="{{ $penerima }}"
                                           @checked(in_array($r->id, old('barang_keluar', [])))
                                           class="h-4 w-4 rounded border-line">
                                </td>
                                <td class="px-5 py-2 text-slate-200">{{ $r->kode_transaksi }}</td>
                                <td class="px-5 py-2 text-slate-200">{{ $r->tanggal->format('d-m-Y') }}</td>
                                <td class="px-5 py-2 text-slate-100">{{ $r->barang->nama ?? '-' }}</td>
                                <td class="px-5 py-2 text-right text-slate-200">{{ $r->jumlah }} {{ $r->barang->satuan ?? '' }}</td>
                                <td class="px-5 py-2 text-slate-200">{{ $r->keperluan ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="rounded-xl border border-dashed border-line bg-surface px-6 py-12 text-center text-sm text-muted">
            Semua barang keluar sudah punya surat jalan.
        </div>
    @endforelse

    @if ($grup->isNotEmpty())
        <div class="flex items-center justify-between">
            <span id="info-pilih" class="text-sm text-muted">Belum ada barang dipilih</span>
            <div class="flex gap-2">
                <a href="{{ route('dokumen.index') }}"
                   class="rounded-lg bg-surface-2 px-4 py-2.5 text-sm font-semibold text-slate-100 hover:bg-line">Batal</a>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-app hover:bg-brand-dark hover:text-white">
                    <i class="fa-solid fa-file-export"></i> Terbitkan Surat Jalan
                </button>
            </div>
        </div>
    @endif
</form>
@endsection

@push('scripts')
<script>
(function () {
    const kotak = Array.from(document.querySelectorAll('input[name="barang_keluar[]"]'));
    const info  = document.getElementById('info-pilih');

    // Satu surat jalan hanya untuk satu penerima: kunci kotak milik penerima lain
    function perbarui() {
        const dipilih = kotak.filter(k => k.checked);
        const penerima = dipilih.length ? dipilih[0].dataset.penerima : null;

        kotak.forEach(k => { k.disabled = penerima !== null && k.dataset.penerima !== penerima; });

        if (info) {
            info.textContent = dipilih.length
                ? dipilih.length + ' barang dipilih untuk ' + penerima
                : 'Belum ada barang dipilih';
        }
    }

    kotak.forEach(k => k.addEventListener('change', perbarui));
    perbarui();
})();
</script>
@endpush
