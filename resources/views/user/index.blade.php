@extends('layouts.app')

@section('title', 'Manajemen user')
@section('subtitle', 'Kelola akun admin dan staff gudang')

@php
    $labelRole = ['owner' => 'Owner', 'admin' => 'Admin', 'staff' => 'Staff'];
    $warnaRole = [
        'owner' => 'bg-purple-500/15 text-purple-300',
        'admin' => 'bg-sky-500/15 text-sky-300',
        'staff' => 'bg-slate-500/15 text-slate-300',
    ];
@endphp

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
        <i class="fa-solid fa-plus"></i> Tambah Akun
    </button>
</div>

<div class="overflow-hidden rounded-xl border border-line bg-surface">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-3 font-semibold">Nama</th>
                    <th class="px-5 py-3 font-semibold">Email</th>
                    <th class="px-5 py-3 font-semibold">Role</th>
                    <th class="px-5 py-3 font-semibold">Status</th>
                    <th class="px-5 py-3 font-semibold">Opsi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($users as $u)
                    <tr>
                        <td class="px-5 py-3 font-medium text-slate-100">
                            {{ $u->name }}
                            @if ($u->id === auth()->id())
                                <span class="ml-1 text-xs font-normal text-muted">(Anda)</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-slate-200">{{ $u->email }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $warnaRole[$u->role] ?? $warnaRole['staff'] }}">
                                {{ $labelRole[$u->role] ?? ucfirst($u->role) }}
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $u->is_active ? 'bg-brand/15 text-brand' : 'bg-red-500/15 text-red-300' }}">
                                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            @if ($bolehKelola[$u->id])
                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            class="btn-ubah inline-flex items-center gap-1.5 rounded-lg bg-amber-500/15 px-3 py-1.5 text-xs font-semibold text-amber-300 hover:bg-amber-500/25"
                                            data-id="{{ $u->id }}" data-nama="{{ $u->name }}"
                                            data-email="{{ $u->email }}" data-role="{{ $u->role }}">
                                        <i class="fa-solid fa-pen"></i> Ubah
                                    </button>

                                    <form method="POST" action="{{ route('user.status', $u) }}"
                                          onsubmit="return confirm('{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan kembali' }} akun {{ $u->name }}?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-white
                                                       {{ $u->is_active ? 'bg-red-600/90 hover:bg-red-700' : 'bg-brand text-app hover:bg-brand-dark hover:text-white' }}">
                                            <i class="fa-solid {{ $u->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                            {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-muted">Belum ada akun.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal tambah / ubah akun --}}
<div id="modal-user" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4">
    <div class="w-full max-w-md rounded-xl border border-line bg-surface p-6">
        <h2 id="judul-modal" class="mb-4 text-lg font-semibold text-slate-100"></h2>

        <form id="form-user" method="POST" action="{{ route('user.store') }}">
            @csrf
            <input type="hidden" name="_method" value="PUT" id="input-method" disabled>

            <div class="mb-4">
                <label for="f-nama" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Nama</label>
                <input type="text" id="f-nama" name="name" required maxlength="100"
                       class="w-full rounded-lg border border-line bg-surface-2 px-3 py-2 text-sm text-slate-100 focus:border-brand focus:outline-none">
            </div>

            <div class="mb-4">
                <label for="f-email" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Email</label>
                <input type="email" id="f-email" name="email" required maxlength="150"
                       class="w-full rounded-lg border border-line bg-surface-2 px-3 py-2 text-sm text-slate-100 focus:border-brand focus:outline-none">
            </div>

            <div class="mb-4">
                <label for="f-role" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Role</label>
                <select id="f-role" name="role" required
                        class="w-full rounded-lg border border-line bg-surface-2 px-3 py-2 text-sm text-slate-100 focus:border-brand focus:outline-none">
                    @foreach ($peranBoleh as $peran)
                        <option value="{{ $peran }}">{{ $labelRole[$peran] ?? ucfirst($peran) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-4">
                <label for="f-password" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Password</label>
                <input type="password" id="f-password" name="password" minlength="8" autocomplete="new-password"
                       class="w-full rounded-lg border border-line bg-surface-2 px-3 py-2 text-sm text-slate-100 focus:border-brand focus:outline-none">
                <p id="bantuan-password" class="mt-1 text-xs text-muted"></p>
            </div>

            <div class="mb-6">
                <label for="f-password2" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Konfirmasi Password</label>
                <input type="password" id="f-password2" name="password_confirmation" minlength="8" autocomplete="new-password"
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
    var modal   = document.getElementById('modal-user');
    var form    = document.getElementById('form-user');
    var judul   = document.getElementById('judul-modal');
    var metode  = document.getElementById('input-method');
    var nama    = document.getElementById('f-nama');
    var email   = document.getElementById('f-email');
    var role    = document.getElementById('f-role');
    var pass    = document.getElementById('f-password');
    var pass2   = document.getElementById('f-password2');
    var bantuan = document.getElementById('bantuan-password');

    function buka() { modal.classList.remove('hidden'); modal.classList.add('flex'); nama.focus(); }
    function tutup() { modal.classList.add('hidden'); modal.classList.remove('flex'); }

    document.getElementById('btn-tambah').addEventListener('click', function () {
        judul.textContent = 'Tambah Akun';
        form.action = @json(route('user.store'));
        metode.disabled = true;               // tambah memakai POST biasa
        nama.value = ''; email.value = '';
        role.selectedIndex = 0;
        pass.value = ''; pass2.value = '';
        pass.required = true; pass2.required = true;
        bantuan.textContent = 'Minimal 8 karakter.';
        buka();
    });

    document.querySelectorAll('.btn-ubah').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            judul.textContent = 'Ubah Akun';
            form.action = @json(url('/user')) + '/' + tombol.dataset.id;
            metode.disabled = false;          // ubah memakai PUT
            nama.value = tombol.dataset.nama;
            email.value = tombol.dataset.email;
            role.value = tombol.dataset.role;
            pass.value = ''; pass2.value = '';
            pass.required = false; pass2.required = false;
            bantuan.textContent = 'Kosongkan jika tidak ingin mengganti password. Isi untuk reset password.';
            buka();
        });
    });

    document.getElementById('btn-batal').addEventListener('click', tutup);
    modal.addEventListener('click', function (e) { if (e.target === modal) tutup(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutup(); });
})();
</script>
@endpush