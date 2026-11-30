@extends('layouts.app')

@section('title', 'Data Rak')
@section('subtitle', 'Kelola rak penyimpanan gudang')

@section('content')
@if ($errors->any())
    <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
        @foreach ($errors->all() as $pesan)
            <p>{{ $pesan }}</p>
        @endforeach
    </div>
@endif

<div class="mb-4 flex justify-end">
    <button type="button" id="btn-tambah"
            class="inline-flex items-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-app hover:bg-brand-dark hover:text-white">
        <i class="fa-solid fa-plus"></i> Tambah Rak
    </button>
</div>

<div class="overflow-hidden rounded-xl border border-line bg-surface">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-3 font-semibold">Nama Rak</th>
                    <th class="px-5 py-3 font-semibold">Keterangan</th>
                    <th class="px-5 py-3 text-right font-semibold">Jenis Barang</th>
                    <th class="px-5 py-3 text-right font-semibold">Total Stok</th>
                    <th class="px-5 py-3 font-semibold">Opsi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($rak as $r)
                    @php
                        $s = $stok[$r->nama_rak] ?? null;
                        $dipakai = ($s->jenis ?? 0) > 0;
                    @endphp
                    <tr>
                        <td class="px-5 py-3 font-medium text-slate-100">{{ $r->nama_rak }}</td>
                        <td class="px-5 py-3 text-slate-200">{{ $r->keterangan ?: '-' }}</td>
                        <td class="px-5 py-3 text-right text-slate-200">{{ $s->jenis ?? 0 }}</td>
                        <td class="px-5 py-3 text-right text-slate-200">{{ $s->unit ?? 0 }}</td>
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        class="btn-ubah inline-flex items-center gap-1.5 rounded-lg bg-amber-500/15 px-3 py-1.5 text-xs font-semibold text-amber-300 hover:bg-amber-500/25"
                                        data-id="{{ $r->id }}" data-nama="{{ $r->nama_rak }}" data-ket="{{ $r->keterangan }}">
                                    <i class="fa-solid fa-pen"></i> Ubah
                                </button>

                                <form method="POST" action="{{ route('rak.destroy', $r) }}"
                                      onsubmit="return confirm('Hapus rak {{ $r->nama_rak }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" @disabled($dipakai)
                                            title="{{ $dipakai ? 'Rak masih dipakai barang' : 'Hapus rak' }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-red-600/90 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-red-600/90">
                                        <i class="fa-solid fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-muted">Belum ada rak. Klik Tambah Rak untuk membuat yang pertama.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal tambah / ubah rak --}}
<div id="modal-rak" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4">
    <div class="w-full max-w-md rounded-xl border border-line bg-surface p-6">
        <h2 id="judul-modal" class="mb-4 text-lg font-semibold text-slate-100"></h2>

        <form id="form-rak" method="POST" action="{{ route('rak.store') }}">
            @csrf
            <input type="hidden" name="_method" value="PUT" id="input-method" disabled>

            <div class="mb-4">
                <label for="f-nama" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Nama Rak</label>
                <input type="text" id="f-nama" name="nama_rak" required maxlength="50" placeholder="Contoh: Rak A1"
                       class="w-full rounded-lg border border-line bg-surface-2 px-3 py-2 text-sm text-slate-100 focus:border-brand focus:outline-none">
            </div>

            <div class="mb-6">
                <label for="f-ket" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Keterangan (opsional)</label>
                <input type="text" id="f-ket" name="keterangan" maxlength="255" placeholder="Contoh: Lantai 1 - Bahan baku besi"
                       class="w-full rounded-lg border border-line bg-surface-2 px-3 py-2 text-sm text-slate-100 focus:border-brand focus:outline-none">
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" id="btn-batal"
                        class="rounded-lg bg-surface-2 px-4 py-2.5 text-sm font-semibold text-slate-100 hover:bg-line">Batal</button>
                <button type="submit"
                        class="rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-app hover:bg-brand-dark hover:text-white">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var modal  = document.getElementById('modal-rak');
    var form   = document.getElementById('form-rak');
    var judul  = document.getElementById('judul-modal');
    var metode = document.getElementById('input-method');
    var nama   = document.getElementById('f-nama');
    var ket    = document.getElementById('f-ket');

    function buka() { modal.classList.remove('hidden'); modal.classList.add('flex'); nama.focus(); }
    function tutup() { modal.classList.add('hidden'); modal.classList.remove('flex'); }

    document.getElementById('btn-tambah').addEventListener('click', function () {
        judul.textContent = 'Tambah Rak';
        form.action = @json(route('rak.store'));
        metode.disabled = true;           // tambah memakai POST biasa
        nama.value = '';
        ket.value = '';
        buka();
    });

    document.querySelectorAll('.btn-ubah').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            judul.textContent = 'Ubah Rak';
            form.action = @json(url('/rak')) + '/' + tombol.dataset.id;
            metode.disabled = false;      // ubah memakai PUT
            nama.value = tombol.dataset.nama;
            ket.value = tombol.dataset.ket || '';
            buka();
        });
    });

    document.getElementById('btn-batal').addEventListener('click', tutup);
    modal.addEventListener('click', function (e) { if (e.target === modal) tutup(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutup(); });
})();
</script>
@endpush
