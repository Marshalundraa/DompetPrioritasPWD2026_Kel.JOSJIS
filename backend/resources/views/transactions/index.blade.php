@extends('transactions.layout')

@section('title', 'Daftar Transaksi - DompetPrioritas')

@section('content')
    <div class="header">
        <div>
            <h1>DompetPrioritas</h1>

        </div>
        <a href="{{ route('transactions.create') }}" class="btn btn-primary">+ Tambah Transaksi</a>
    </div>

    <div class="summary-grid">
        <div class="summary-item">
            <div class="summary-label">Total Pemasukan</div>
            <div class="summary-value text-income">Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Total Pengeluaran</div>
            <div class="summary-value text-expense">Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Saldo</div>
            <div class="summary-value">Rp {{ number_format($balance, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="card" style="overflow-x: auto;">
        @if ($transactions->isEmpty())
            <p style="margin: 0; color: #6b7280;">Belum ada data transaksi. Klik <strong>+ Tambah Transaksi</strong> untuk mulai.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tanggal</th>
                        <th>Pengguna</th>
                        <th>Kategori</th>
                        <th>Jenis</th>
                        <th>Nominal</th>
                        <th>Deskripsi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $index => $transaction)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $transaction->tanggal_transaksi?->format('d/m/Y') ?? '-' }}</td>
                            <td>{{ $transaction->pengguna?->nama ?? '-' }}</td>
                            <td>{{ $transaction->kategori?->nama ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $transaction->jenis === 'Pemasukan' ? 'badge-income' : 'badge-expense' }}">
                                    {{ $transaction->jenis }}
                                </span>
                            </td>
                            <td>Rp {{ number_format((float) $transaction->nominal, 0, ',', '.') }}</td>
                            <td>{{ $transaction->deskripsi ?: '-' }}</td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('transactions.edit', $transaction) }}" class="btn btn-warning btn-sm">Edit</a>
                                    <form action="{{ route('transactions.destroy', $transaction) }}" method="POST" onsubmit="return confirm('Hapus transaksi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
