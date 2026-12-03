@if ($errors->any())
    <div class="alert-error">
        <strong>Periksa kembali input Anda:</strong>
        <ul style="margin: 6px 0 0 18px;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($penggunaList->isEmpty() || $kategoriList->isEmpty())
    <div class="alert-error">
        Data <strong>pengguna</strong> atau <strong>kategori</strong> masih kosong di database. Pastikan Anda sudah mengimpor ulang <code>database/dompet_prioritas.sql</code> (yang berisi data awal).
    </div>
@endif

<div class="form-group">
    <label for="id_pengguna">Pengguna</label>
    <select id="id_pengguna" name="id_pengguna" required>
        <option value="">-- Pilih Pengguna --</option>
        @foreach ($penggunaList as $pengguna)
            <option value="{{ $pengguna->id }}" @selected((int) old('id_pengguna', $transaction->id_pengguna ?? session('pengguna_id', $penggunaList->first()?->id ?? 0)) === $pengguna->id)>
                {{ $pengguna->nama }} ({{ $pengguna->peran }})
            </option>
        @endforeach
    </select>
</div>

<div class="form-group">
    <label for="id_kategori">Kategori</label>
    <select id="id_kategori" name="id_kategori" required>
        <option value="">-- Pilih Kategori --</option>
        @foreach ($kategoriList as $kategori)
            <option value="{{ $kategori->id }}" @selected((int) old('id_kategori', $transaction->id_kategori ?? 0) === $kategori->id)>
                {{ $kategori->nama }} ({{ $kategori->jenis }})
            </option>
        @endforeach
    </select>
</div>

<div class="form-group">
    <label for="jenis">Jenis</label>
    <select id="jenis" name="jenis" required>
        <option value="Pengeluaran" @selected(old('jenis', $transaction->jenis ?? 'Pengeluaran') === 'Pengeluaran')>Pengeluaran</option>
        <option value="Pemasukan" @selected(old('jenis', $transaction->jenis ?? '') === 'Pemasukan')>Pemasukan</option>
    </select>
</div>

<div class="form-group">
    <label for="nominal">Nominal (Rp)</label>
    <input type="number" id="nominal" name="nominal" min="1" step="0.01" value="{{ old('nominal', isset($transaction) ? (int) $transaction->nominal : '') }}" placeholder="Contoh: 50000" required>
</div>

<div class="form-group">
    <label for="tanggal_transaksi">Tanggal Transaksi</label>
    <input type="date" id="tanggal_transaksi" name="tanggal_transaksi" value="{{ old('tanggal_transaksi', isset($transaction) ? $transaction->tanggal_transaksi?->format('Y-m-d') : date('Y-m-d')) }}" style="width: 100%; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.95rem; font-family: inherit;" required>
</div>

<div class="form-group">
    <label for="deskripsi">Deskripsi (Opsional)</label>
    <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Tambahkan keterangan jika perlu">{{ old('deskripsi', $transaction->deskripsi ?? '') }}</textarea>
</div>
