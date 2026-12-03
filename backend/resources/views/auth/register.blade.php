@extends('transactions.layout')

@section('title', 'Daftar Akun - DompetPrioritas')

@section('content')
    <div style="max-width: 440px; margin: 24px auto;">
        <div class="card">
            <h1 style="margin: 0 0 6px 0; font-size: 1.4rem;">Daftar Akun</h1>
            <p style="margin: 0 0 18px 0; color: #6b7280; font-size: 0.9rem;">Buat akun baru untuk mulai menggunakan DompetPrioritas.</p>

            @if ($errors->any())
                <div class="alert-error">
                    <ul style="margin: 0 0 0 18px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('register.submit') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama') }}" placeholder="Nama Anda" required autofocus>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" style="width: 100%; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.95rem;" required>
                </div>

                <div class="form-group">
                    <label for="kata_sandi">Kata Sandi</label>
                    <input type="password" id="kata_sandi" name="kata_sandi" placeholder="Minimal 6 karakter" style="width: 100%; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.95rem;" required>
                </div>

                <div class="form-group">
                    <label for="kata_sandi_confirmation">Konfirmasi Kata Sandi</label>
                    <input type="password" id="kata_sandi_confirmation" name="kata_sandi_confirmation" placeholder="Ulangi kata sandi" style="width: 100%; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.95rem;" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 6px;">Daftar</button>
            </form>

            <p style="margin: 16px 0 0 0; text-align: center; font-size: 0.9rem; color: #6b7280;">
                Sudah punya akun? <a href="{{ route('login') }}" style="color: #2563eb; text-decoration: none; font-weight: 600;">Login di sini</a>
            </p>
        </div>
    </div>
@endsection
