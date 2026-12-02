<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class WebAuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('pengguna_id')) {
            return redirect()->route('transactions.index');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'kata_sandi' => ['required', 'string'],
        ]);

        $pengguna = Pengguna::where('email', $validated['email'])->first();

        $passwordValid = $pengguna !== null && (
            Hash::check($validated['kata_sandi'], $pengguna->kata_sandi)
            || (! str_starts_with($pengguna->kata_sandi, '$2y$') && hash_equals($pengguna->kata_sandi, $validated['kata_sandi']))
        );

        if (! $passwordValid) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi salah.']);
        }

        if ($pengguna->status !== 'aktif') {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda tidak aktif.']);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'pengguna_id' => $pengguna->id,
            'pengguna_nama' => $pengguna->nama,
            'pengguna_peran' => $pengguna->peran,
        ]);

        LogAktivitas::create([
            'id_pengguna' => $pengguna->id,
            'aksi' => 'LOGIN_WEB',
            'deskripsi' => 'Pengguna login melalui halaman web.',
        ]);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Selamat datang, ' . $pengguna->nama . '!');
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('pengguna_id')) {
            return redirect()->route('transactions.index');
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:pengguna,email'],
            'kata_sandi' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $pengguna = Pengguna::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'kata_sandi' => Hash::make($validated['kata_sandi']),
            'peran' => 'User',
            'status' => 'aktif',
        ]);

        $request->session()->regenerate();
        $request->session()->put([
            'pengguna_id' => $pengguna->id,
            'pengguna_nama' => $pengguna->nama,
            'pengguna_peran' => $pengguna->peran,
        ]);

        LogAktivitas::create([
            'id_pengguna' => $pengguna->id,
            'aksi' => 'REGISTER_WEB',
            'deskripsi' => 'Pengguna mendaftar melalui halaman web.',
        ]);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Registrasi berhasil! Selamat datang, ' . $pengguna->nama . '.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['pengguna_id', 'pengguna_nama', 'pengguna_peran']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah berhasil logout.');
    }
}
