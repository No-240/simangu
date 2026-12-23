@extends('layouts.app')

@section('title', 'Barang Keluar')
@section('subtitle', 'Riwayat pengeluaran barang dari gudang')

@section('content')
@php
    $bolehInput = in_array(auth()->user()->role, ['admin', 'staff'], true);
    $bolehHapus = auth()->user()->role === 'admin';
    $bolehVerifikasi = auth()->user()->role === 'admin';
@endphp
<div id="notif" class="fixed right-6 top-20 z-[60] hidden rounded-lg px-4 py-3 text-sm font-medium shadow-lg"></div>

@if ($bolehInput)
<div class="mb-4 flex justify-end">
    <button type="button" id="btn-tambah"
            class="inline-flex items-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-app hover:bg-brand-dark hover:text-white">
        <i class="fa-solid fa-plus"></i> Barang Keluar
    </button>
</div>
@endif

<div class="overflow-hidden rounded-xl border border-line bg-surface">
    <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <input id="cari" type="search" placeholder="Cari kode, barang, penerima, atau pencatat..."
               class="w-full rounded-lg border border-line bg-surface-2 px-3 py-2 text-sm text-slate-100 placeholder:text-muted focus:border-brand focus:outline-none sm:w-80">
        <div class="flex items-center gap-3">
            @if ($bolehVerifikasi)
            <button type="button" id="btn-verifikasi-semua"
                    class="hidden rounded-lg bg-brand px-3 py-1.5 text-xs font-semibold text-app hover:bg-brand-dark hover:text-white"></button>
            @endif
            <span id="jumlah-data" class="text-sm text-muted"></span>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-3 font-semibold">No</th>
                    <th class="px-5 py-3 font-semibold">Kode Transaksi</th>
                    <th class="px-5 py-3 font-semibold">Tanggal Keluar</th>
                    <th class="px-5 py-3 font-semibold">Nama Barang</th>
                    <th class="px-5 py-3 text-right font-semibold">Stok Keluar</th>
                    <th class="px-5 py-3 font-semibold">Penerima</th>
                    <th class="px-5 py-3 font-semibold">Pencatat</th>
                    <th class="px-5 py-3 font-semibold">Status</th>
                    <th class="px-5 py-3 font-semibold">Opsi</th>
                </tr>
            </thead>
            <tbody id="tbody-data" class="divide-y divide-line"></tbody>
        </table>
    </div>
</div>

@include('barang-keluar.create', [
    'barangs'       => $barangs,
    'penerima'      => $penerima,
    'kodeTransaksi' => $kodeTransaksi,
])

{{-- Modal koreksi jumlah (khusus admin) --}}
@if ($bolehVerifikasi)
<div id="modal-koreksi" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4">
    <div class="w-full max-w-md rounded-xl border border-line bg-surface p-6">
        <h2 class="mb-1 text-lg font-semibold text-slate-100">Koreksi Jumlah</h2>
        <p id="koreksi-info" class="mb-4 text-sm text-muted"></p>

        <form id="form-koreksi">
            <div class="mb-4">
                <label for="koreksi-jumlah" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Jumlah yang benar</label>
                <input type="number" id="koreksi-jumlah" min="1" step="1" inputmode="numeric" required
                       class="w-full rounded-lg border border-line bg-surface-2 px-3 py-2 text-sm text-slate-100 focus:border-brand focus:outline-none">
                <p id="koreksi-err-jumlah" class="alert-field mt-1 hidden text-xs text-red-400"></p>
            </div>

            <div class="mb-6">
                <label for="koreksi-alasan" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Alasan koreksi</label>
                <input type="text" id="koreksi-alasan" maxlength="150" required
                       placeholder="Misalnya: salah ketik, seharusnya 10"
                       class="w-full rounded-lg border border-line bg-surface-2 px-3 py-2 text-sm text-slate-100 placeholder:text-muted focus:border-brand focus:outline-none">
                <p id="koreksi-err-alasan" class="alert-field mt-1 hidden text-xs text-red-400"></p>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" data-tutup-koreksi
                        class="rounded-lg bg-surface-2 px-4 py-2.5 text-sm font-semibold text-slate-100 hover:bg-line">Batal</button>
                <button type="submit" id="koreksi-simpan"
                        class="rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-app hover:bg-brand-dark hover:text-white">Simpan Koreksi</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const csrf      = document.querySelector('meta[name="csrf-token"]').content;
    const modal     = document.getElementById('modal-barang-keluar');
    const form      = document.getElementById('form-barang-keluar');
    const btnSimpan = document.getElementById('btn-simpan');
    const tbody     = document.getElementById('tbody-data');
    const cari      = document.getElementById('cari');
    const btnVerSemua = document.getElementById('btn-verifikasi-semua');
    const pilihBarang = document.getElementById('barang_id');
    const stokEl    = document.getElementById('stok');
    const satuanEl  = document.getElementById('satuan_text');
    let semua = [];

    function esc(s) {
        return String(s ?? '-').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function notif(pesan, jenis = 'sukses') {
        const el = document.getElementById('notif');
        el.textContent = pesan;
        el.className = 'fixed right-6 top-20 z-[60] rounded-lg px-4 py-3 text-sm font-medium shadow-lg ' +
            (jenis === 'sukses' ? 'bg-brand text-app' : 'bg-red-600 text-white');
        setTimeout(() => el.classList.add('hidden'), 2500);
    }

    function badgeStatus(i) {
        const ok = i.status === 'terverifikasi';
        const badge = ok
            ? '<span class="rounded-full bg-brand/15 px-2.5 py-1 text-xs font-semibold text-brand">Terverifikasi</span>'
            : '<span class="rounded-full bg-amber-500/15 px-2.5 py-1 text-xs font-semibold text-amber-300">Menunggu</span>';
        const koreksi = i.jumlah_awal !== null
            ? `<span class="mt-1 block text-[11px] text-muted" title="${esc(i.alasan_koreksi)}">Dikoreksi, awal ${esc(i.jumlah_awal)}</span>`
            : '';
        return badge + koreksi;
    }

    async function kirim(url, metode, badan) {
        const opsi = { method: metode, headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } };
        if (badan) {
            opsi.headers['Content-Type'] = 'application/json';
            opsi.body = JSON.stringify(badan);
        }
        const res = await fetch(url, opsi);
        return { ok: res.ok, status: res.status, data: await res.json() };
    }

    function render() {
        const kata  = cari.value.toLowerCase();
        const hasil = semua.filter(i =>
            (i.kode_transaksi + ' ' + i.nama_barang + ' ' + (i.penerima ?? '') + ' ' + i.pencatat + ' ' + i.status).toLowerCase().includes(kata)
        );

        document.getElementById('jumlah-data').textContent = hasil.length + ' data';

        tbody.innerHTML = hasil.length
            ? hasil.map((i, n) => `
                <tr class="hover:bg-surface-2">
                    <td class="px-5 py-3 text-muted">${n + 1}</td>
                    <td class="px-5 py-3 font-medium text-slate-300">${esc(i.kode_transaksi)}</td>
                    <td class="px-5 py-3 text-slate-400">${esc(i.tanggal)}</td>
                    <td class="px-5 py-3 text-slate-100">${esc(i.nama_barang)}</td>
                    <td class="px-5 py-3 text-right font-semibold text-red-400">-${esc(i.jumlah)}</td>
                    <td class="px-5 py-3 text-slate-400">${esc(i.penerima)}</td>
                    <td class="px-5 py-3 text-slate-400">${esc(i.pencatat)}</td>
                    <td class="px-5 py-3">${badgeStatus(i)}</td>
                    <td class="px-5 py-3">
                        @if ($bolehVerifikasi)
                        <div class="flex flex-wrap gap-1.5">
                            ${i.status === 'menunggu'
                                ? `<button type="button" data-verifikasi="${i.id}"
                                           class="rounded-lg bg-brand px-3 py-1.5 text-xs font-semibold text-app hover:bg-brand-dark hover:text-white">Verifikasi</button>`
                                : ''}
                            <button type="button" data-koreksi="${i.id}"
                                    class="rounded-lg bg-amber-500/15 px-3 py-1.5 text-xs font-semibold text-amber-300 hover:bg-amber-500/25">Koreksi</button>
                            <button type="button" data-hapus="${i.id}"
                                    class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">Hapus</button>
                        </div>
                        @else
                        <span class="text-muted">-</span>
                        @endif
                    </td>
                </tr>`).join('')
            : `<tr><td colspan="9" class="px-5 py-10 text-center text-muted">Belum ada data barang keluar.</td></tr>`;

        const menunggu = semua.filter(i => i.status === 'menunggu').length;
        if (btnVerSemua) {
            btnVerSemua.textContent = 'Verifikasi Semua (' + menunggu + ')';
            btnVerSemua.classList.toggle('hidden', menunggu === 0);
        }
    }

    async function muatData() {
        const res = await fetch('/barang-keluar/get-data', { headers: { 'Accept': 'application/json' } });
        semua = (await res.json()).data;
        render();
    }

    function bukaModal() {
        form.reset();
        pilihBarang.value = '';
        stokEl.value = '';
        satuanEl.textContent = '-';
        document.getElementById('tanggal_keluar').value = new Date().toISOString().slice(0, 10);
        bersihkanError();
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function bersihkanError() {
        document.querySelectorAll('.alert-field').forEach(el => {
            el.classList.add('hidden');
            el.textContent = '';
        });
    }

    function pesanError(data) {
        if (data && data.errors) return Object.values(data.errors)[0][0];
        if (data && data.message) return data.message;
        return 'Terjadi kesalahan pada server.';
    }

    // Stok saat ini saat barang dipilih
    pilihBarang.addEventListener('change', async function () {
        if (!this.value) {
            stokEl.value = '';
            satuanEl.textContent = '-';
            return;
        }
        const res = await fetch('/barang-keluar/get-barang-detail?barang_id=' + this.value, {
            headers: { 'Accept': 'application/json' }
        });
        const d = await res.json();
        stokEl.value = d.stok;
        satuanEl.textContent = d.satuan;
    });

    // Simpan
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        bersihkanError();
        btnSimpan.disabled = true;
        btnSimpan.textContent = 'Menyimpan...';

        try {
            const res = await fetch('/barang-keluar', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: new FormData(form)
            });
            const data = await res.json();

            if (res.ok) {
                tutupModal();
                notif(data.message);
                muatData();
            } else if (res.status === 422 && data.errors) {
                // Termasuk pesan "Stok tidak cukup" yang muncul di bawah kolom jumlah
                Object.entries(data.errors).forEach(([field, msgs]) => {
                    const el = document.getElementById('alert-' + field);
                    if (el) {
                        el.textContent = msgs[0];
                        el.classList.remove('hidden');
                    }
                });
            } else {
                notif(pesanError(data), 'gagal');
            }
        } catch (err) {
            notif('Tidak bisa terhubung ke server.', 'gagal');
        } finally {
            btnSimpan.disabled = false;
            btnSimpan.textContent = 'Tambah';
        }
    });

    // Verifikasi, koreksi, dan hapus
    tbody.addEventListener('click', async function (e) {
        const btnVer = e.target.closest('[data-verifikasi]');
        const btnKor = e.target.closest('[data-koreksi]');

        if (btnVer) {
            const r = await kirim('/barang-keluar/' + btnVer.dataset.verifikasi + '/verifikasi', 'POST');
            notif(r.ok ? r.data.message : pesanError(r.data), r.ok ? 'sukses' : 'gagal');
            if (r.ok) muatData();
            return;
        }

        if (btnKor) {
            bukaKoreksi(btnKor.dataset.koreksi);
            return;
        }

        const btn = e.target.closest('[data-hapus]');
        if (!btn) return;
        if (!confirm('Data akan dihapus. Stok akan dikembalikan. Lanjutkan?')) return;

        const res = await fetch('/barang-keluar/' + btn.dataset.hapus, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
        });
        const data = await res.json();

        if (res.ok) {
            notif(data.message);
            muatData();
        } else {
            notif(pesanError(data), 'gagal');
        }
    });

    // Verifikasi semua yang masih menunggu
    btnVerSemua?.addEventListener('click', async function () {
        if (!confirm('Verifikasi semua transaksi yang masih menunggu?')) return;
        const r = await kirim('/barang-keluar/verifikasi-semua', 'POST');
        notif(r.ok ? r.data.message : pesanError(r.data), r.ok ? 'sukses' : 'gagal');
        if (r.ok) muatData();
    });

    // Koreksi jumlah (admin)
    const modalKoreksi = document.getElementById('modal-koreksi');
    const formKoreksi  = document.getElementById('form-koreksi');
    let idKoreksi = null;

    function bukaKoreksi(id) {
        const trx = semua.find(i => String(i.id) === String(id));
        if (!trx || !modalKoreksi) return;
        idKoreksi = trx.id;
        bersihkanError();
        document.getElementById('koreksi-info').textContent =
            trx.kode_transaksi + ' - ' + trx.nama_barang + ' (jumlah sekarang ' + trx.jumlah + ')';
        document.getElementById('koreksi-jumlah').value = trx.jumlah;
        document.getElementById('koreksi-alasan').value = '';
        modalKoreksi.classList.remove('hidden');
        modalKoreksi.classList.add('flex');
        document.getElementById('koreksi-jumlah').select();
    }

    function tutupKoreksi() {
        modalKoreksi.classList.add('hidden');
        modalKoreksi.classList.remove('flex');
    }

    if (modalKoreksi) {
        modalKoreksi.addEventListener('click', function (e) {
            if (e.target === modalKoreksi || e.target.closest('[data-tutup-koreksi]')) tutupKoreksi();
        });

        formKoreksi.addEventListener('submit', async function (e) {
            e.preventDefault();
            bersihkanError();
            const tombol = document.getElementById('koreksi-simpan');
            tombol.disabled = true;

            try {
                const r = await kirim('/barang-keluar/' + idKoreksi + '/koreksi', 'PUT', {
                    jumlah: document.getElementById('koreksi-jumlah').value,
                    alasan: document.getElementById('koreksi-alasan').value
                });

                if (r.ok) {
                    tutupKoreksi();
                    notif(r.data.message);
                    muatData();
                } else if (r.status === 422 && r.data.errors) {
                    Object.entries(r.data.errors).forEach(([field, msgs]) => {
                        const el = document.getElementById('koreksi-err-' + field);
                        if (el) {
                            el.textContent = msgs[0];
                            el.classList.remove('hidden');
                        }
                    });
                } else {
                    notif(pesanError(r.data), 'gagal');
                }
            } catch (err) {
                notif('Tidak bisa terhubung ke server.', 'gagal');
            } finally {
                tombol.disabled = false;
            }
        });
    }

    // Tutup modal
    modal.addEventListener('click', function (e) {
        if (e.target === modal || e.target.closest('[data-close]')) tutupModal();
    });

    document.getElementById('btn-tambah')?.addEventListener('click', bukaModal);
    cari.addEventListener('input', render);

    // Dibuka dari dashboard: /barang-keluar?tambah=1
    if (new URLSearchParams(window.location.search).get('tambah') === '1') {
        bukaModal();
    }

    muatData();
})();
</script>
@endpush