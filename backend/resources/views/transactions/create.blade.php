@extends('transactions.layout')

@section('title', 'Tambah Transaksi - DompetPrioritas')

@section('content')
    <div class="header">
        <h1>Tambah Transaksi</h1>
        <a href="{{ route('transactions.index') }}" class="btn btn-secondary">Kembali</a>
    </div>

    <div class="card">
        <form action="{{ route('transactions.store') }}" method="POST">
            @csrf
            @include('transactions._form')
            <button type="submit" class="btn btn-primary">Simpan</button>
        </form>
    </div>
@endsection
