<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('login', [
            'judul'     => 'Login Staff',
            'deskripsi' => 'Masuk sebagai staff gudang CV Jayagiry.',
            'aksi'      => route('login'),
        ]);
    }

    public function showAdminForm()
    {
        return view('login', [
            'judul'     => 'Login Admin',
            'deskripsi' => 'Halaman khusus admin gudang CV Jayagiry.',
            'aksi'      => route('admin.login'),
        ]);
    }

        public function showOwnerForm()
    {
        return view('login', [
            'judul'     => 'Login Owner',
            'deskripsi' => 'Halaman khusus owner CV Jayagiry.',
            'aksi'      => route('owner.login'),
        ]);
    }

    public function loginOwner(Request $request)
    {
        return $this->masuk($request, 'owner', '/owner/inventory');
    }

    public function login(Request $request)
    {
        return $this->masuk($request, 'staff', '/staff/inventory');
    }

    public function loginAdmin(Request $request)
    {
        return $this->masuk($request, 'admin', '/admin/inventory');
    }

    public function logout(Request $request)
    {
        $peran = Auth::user()?->role;

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(match ($peran) {
            'admin' => '/admin',
            'owner' => '/owner',
            default => '/',
        });
    }

    /** Akun hanya bisa masuk lewat halaman sesuai perannya. */
    private function masuk(Request $request, string $peran, string $tujuan)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Kalau role tidak cocok, pesannya sama dengan salah password,
        // supaya halaman publik tidak membocorkan keberadaan akun admin.
        if (! Auth::attempt($credentials + ['role' => $peran, 'is_active' => true], $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        \App\Models\ActivityLog::catat('login.masuk', 'Login ke sistem');

        return redirect()->intended($tujuan);
    }
}