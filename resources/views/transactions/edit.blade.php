@extends('transactions.layout')

@section('title', 'Edit Transaksi - DompetPrioritas')

@section('content')
    <div class="header">
        <h1>Edit Transaksi</h1>
        <a href="{{ route('transactions.index') }}" class="btn btn-secondary">Kembali</a>
    </div>

    <div class="card">
        <form action="{{ route('transactions.update', $transaction) }}" method="POST">
            @csrf
            @method('PUT')
            @include('transactions._form')
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
@endsection
