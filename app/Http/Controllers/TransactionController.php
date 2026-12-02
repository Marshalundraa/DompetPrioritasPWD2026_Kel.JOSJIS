<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    /**
     * Display a listing of transactions from the ERD `transaksi` table.
     */
    public function index(): View
    {
        $transactions = Transaksi::with(['pengguna', 'kategori'])
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->get();

        $totalIncome = $transactions->where('jenis', 'Pemasukan')->sum('nominal');
        $totalExpense = $transactions->where('jenis', 'Pengeluaran')->sum('nominal');
        $balance = $totalIncome - $totalExpense;

        return view('transactions.index', compact(
            'transactions',
            'totalIncome',
            'totalExpense',
            'balance'
        ));
    }

    /**
     * Show the form for creating a new transaction.
     */
    public function create(): View
    {
        return view('transactions.create', $this->formOptions());
    }

    /**
     * Store a newly created transaction in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        Transaksi::create($this->validatedData($request));

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Data transaksi berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified transaction.
     */
    public function edit(Transaksi $transaction): View
    {
        return view('transactions.edit', array_merge(
            ['transaction' => $transaction],
            $this->formOptions()
        ));
    }

    /**
     * Update the specified transaction in storage.
     */
    public function update(Request $request, Transaksi $transaction): RedirectResponse
    {
        $transaction->update($this->validatedData($request));

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Data transaksi berhasil diperbarui.');
    }

    /**
     * Remove the specified transaction from storage.
     */
    public function destroy(Transaksi $transaction): RedirectResponse
    {
        $transaction->delete();

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Data transaksi berhasil dihapus.');
    }

    /**
     * Shared dropdown options for create and edit forms.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'penggunaList' => Pengguna::orderBy('nama')->get(),
            'kategoriList' => Kategori::orderBy('nama')->get(),
        ];
    }

    /**
     * Validate request input for storing or updating a transaction.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'id_pengguna' => ['required', 'integer', 'exists:pengguna,id'],
            'id_kategori' => ['required', 'integer', 'exists:kategori,id'],
            'jenis' => ['required', 'in:Pemasukan,Pengeluaran'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'tanggal_transaksi' => ['required', 'date'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
