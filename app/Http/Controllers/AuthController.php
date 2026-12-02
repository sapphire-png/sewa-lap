<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (Auth::attempt(['username' => $credentials['username'], 'password' => $credentials['password']])) {
            $request->session()->regenerate();

            $user = Auth::user();
            AuditLog::create([
                'user_id' => $user->id,
                'aksi' => 'kelola_data',
                'booking_id' => null,
                'keterangan' => "User login ke sistem: {$user->nama} (@{$user->username}, role: {$user->role})",
                'waktu' => now(),
            ]);

            return $this->redirectByRole($user->role);
        }

        return back()->withErrors([
            'username' => 'Username atau kata sandi tidak valid.',
        ])->onlyInput('username');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'no_hp' => ['required', 'string', 'max:15', 'regex:/^[0-9+\-\s]+$/'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 100 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), atau underscore (_).',
            'username.unique' => 'Username sudah terdaftar, silakan gunakan username lain.',
            'no_hp.required' => 'Nomor WhatsApp / Telepon wajib diisi.',
            'no_hp.max' => 'Nomor WhatsApp / Telepon maksimal 15 karakter.',
            'no_hp.regex' => 'Format nomor WhatsApp / Telepon tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $user = User::create([
            'nama' => $validated['nama'],
            'username' => $validated['username'],
            'no_hp' => $validated['no_hp'],
            'password' => Hash::make($validated['password']),
            'role' => 'penyewa',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        AuditLog::create([
            'user_id' => $user->id,
            'aksi' => 'kelola_data',
            'booking_id' => null,
            'keterangan' => "Registrasi & login akun penyewa baru: {$user->nama} (@{$user->username})",
            'waktu' => now(),
        ]);

        return redirect()->route('penyewa.jadwal');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            AuditLog::create([
                'user_id' => $user->id,
                'aksi' => 'kelola_data',
                'booking_id' => null,
                'keterangan' => "User logout dari sistem: {$user->nama} (@{$user->username})",
                'waktu' => now(),
            ]);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectByRole(string $role)
    {
        return match ($role) {
            'admin' => redirect()->route('admin.lapangan'),
            'petugas' => redirect()->route('petugas.jadwal'),
            default => redirect()->route('penyewa.jadwal'),
        };
    }
}