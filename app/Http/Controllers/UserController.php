<?php

namespace App\Http\Controllers;

use App\Models\user;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class userController extends Controller
{
    public function index(Request $request)
    {
        $aktor = $request->user();

        $users = user::orderByRaw("CASE role WHEN 'owner' THEN 1 WHEN 'admin' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        $peranBoleh  = $this->peranBoleh($aktor);
        $bolehKelola = $users->mapWithKeys(fn (user $u) => [$u->id => $this->bolehKelola($aktor, $u)]);

        return view('user.index', compact('users', 'peranBoleh', 'bolehKelola'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email:rfc', 'max:150', 'unique:users,email'],
            'role'     => ['required', Rule::in($this->peranBoleh($request->user()))],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], $this->pesan());

        $baru = User::create([
            'name'      => trim($data['name']),
            'email'     => strtolower($data['email']),
            'role'      => $data['role'],
            'password'  => $data['password'],
            'is_active' => true,
        ]);

        \App\Models\ActivityLog::catat('user.buat', "Membuat akun {$baru->email} (role {$baru->role})");

        return redirect()->route('user.index')->with('success', "Akun {$data['name']} berhasil dibuat.");
    }

    public function update(Request $request, user $user)
    {
        abort_unless($this->bolehKelola($request->user(), $user), 403);

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role'     => ['required', Rule::in($this->peranBoleh($request->user()))],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ], $this->pesan());

        $peranLama = $user->role;

        $user->name  = trim($data['name']);
        $user->email = strtolower($data['email']);
        $user->role  = $data['role'];

        // Password hanya diganti kalau diisi (reset password)
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        $catatan = "Mengubah akun {$user->email}";
        if ($peranLama !== $user->role) {
            $catatan .= " (role {$peranLama} menjadi {$user->role})";
        }
        if (! empty($data['password'])) {
            $catatan .= ' (password direset)';
        }
        \App\Models\ActivityLog::catat('user.ubah', $catatan);

        return redirect()->route('user.index')->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, user $user)
    {
        abort_unless($this->bolehKelola($request->user(), $user), 403);

        $user->is_active = ! $user->is_active;
        $user->remember_token = null;
        $user->save();

        \App\Models\ActivityLog::catat(
            $user->is_active ? 'user.aktifkan' : 'user.nonaktifkan',
            ($user->is_active ? 'Mengaktifkan' : 'Menonaktifkan') . " akun {$user->email} ({$user->role})"
        );

        $pesan = $user->is_active
            ? "Akun {$user->name} diaktifkan kembali."
            : "Akun {$user->name} dinonaktifkan.";

        return redirect()->route('user.index')->with('success', $pesan);
    }

    /** Role yang boleh dipilih saat membuat atau mengubah akun. */
    private function peranBoleh(user $aktor): array
    {
        return $aktor->role === 'owner' ? ['admin', 'staff'] : ['staff'];
    }

    /**
     * Owner: boleh mengelola admin dan staff.
     * Admin: hanya boleh mengelola staff.
     * Tidak ada yang boleh mengelola akun owner atau akunnya sendiri.
     */
    private function bolehKelola(user $aktor, user $target): bool
    {
        if ($aktor->id === $target->id || $target->role === 'owner') {
            return false;
        }

        return match ($aktor->role) {
            'owner' => in_array($target->role, ['admin', 'staff'], true),
            'admin' => $target->role === 'staff',
            default => false,
        };
    }

    private function pesan(): array
    {
        return [
            'name.required'      => 'Nama wajib diisi.',
            'name.max'           => 'Nama maksimal 100 karakter.',
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.unique'       => 'Email sudah terdaftar.',
            'role.required'      => 'Role wajib dipilih.',
            'role.in'            => 'Role yang dipilih tidak diizinkan.',
            'password.required'  => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min'       => 'Password minimal 8 karakter.',
        ];
    }
}