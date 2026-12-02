@extends('transactions.layout')

@section('title', 'Login - DompetPrioritas')

@section('content')
    <div style="max-width: 440px; margin: 24px auto;">
        <div class="card">
            <h1 style="margin: 0 0 6px 0; font-size: 1.4rem;">Login DompetPrioritas</h1>
            <p style="margin: 0 0 18px 0; color: #6b7280; font-size: 0.9rem;">Masuk untuk mengelola catatan transaksi Anda.</p>

            @if ($errors->any())
                <div class="alert-error">
                    <ul style="margin: 0 0 0 18px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('login.submit') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="contoh@dompetprioritas.local" style="width: 100%; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.95rem;" required autofocus>
                </div>

                <div class="form-group">
                    <label for="kata_sandi">Kata Sandi</label>
                    <input type="password" id="kata_sandi" name="kata_sandi" placeholder="Masukkan kata sandi" style="width: 100%; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.95rem;" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 6px;">Masuk</button>
            </form>

            <p style="margin: 16px 0 0 0; text-align: center; font-size: 0.9rem; color: #6b7280;">
                Belum punya akun? <a href="{{ route('register') }}" style="color: #2563eb; text-decoration: none; font-weight: 600;">Daftar di sini</a>
            </p>

            <div style="margin-top: 16px; padding: 10px 12px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 0.82rem; color: #4b5563;">
                <strong>Akun Dummy:</strong><br>
                Admin: <code>admin@dompetprioritas.local</code><br>
                User: <code>user@dompetprioritas.local</code><br>
                Password: <code>password</code>
            </div>
        </div>
    </div>
@endsection
