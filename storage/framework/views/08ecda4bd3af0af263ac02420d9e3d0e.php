<?php if($errors->any()): ?>
    <div class="alert-error">
        <strong>Periksa kembali input Anda:</strong>
        <ul style="margin: 6px 0 0 18px;">
            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li><?php echo e($error); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
<?php endif; ?>

<?php if($penggunaList->isEmpty() || $kategoriList->isEmpty()): ?>
    <div class="alert-error">
        Data <strong>pengguna</strong> atau <strong>kategori</strong> masih kosong di database. Pastikan Anda sudah mengimpor ulang <code>database/dompet_prioritas.sql</code> (yang berisi data awal).
    </div>
<?php endif; ?>

<div class="form-group">
    <label for="id_pengguna">Pengguna</label>
    <select id="id_pengguna" name="id_pengguna" required>
        <option value="">-- Pilih Pengguna --</option>
        <?php $__currentLoopData = $penggunaList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pengguna): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($pengguna->id); ?>" <?php if((int) old('id_pengguna', $transaction->id_pengguna ?? ($penggunaList->first()?->id ?? 0)) === $pengguna->id): echo 'selected'; endif; ?>>
                <?php echo e($pengguna->nama); ?> (<?php echo e($pengguna->peran); ?>)
            </option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
</div>

<div class="form-group">
    <label for="id_kategori">Kategori</label>
    <select id="id_kategori" name="id_kategori" required>
        <option value="">-- Pilih Kategori --</option>
        <?php $__currentLoopData = $kategoriList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kategori): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($kategori->id); ?>" <?php if((int) old('id_kategori', $transaction->id_kategori ?? 0) === $kategori->id): echo 'selected'; endif; ?>>
                <?php echo e($kategori->nama); ?> (<?php echo e($kategori->jenis); ?>)
            </option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
</div>

<div class="form-group">
    <label for="jenis">Jenis</label>
    <select id="jenis" name="jenis" required>
        <option value="Pengeluaran" <?php if(old('jenis', $transaction->jenis ?? 'Pengeluaran') === 'Pengeluaran'): echo 'selected'; endif; ?>>Pengeluaran</option>
        <option value="Pemasukan" <?php if(old('jenis', $transaction->jenis ?? '') === 'Pemasukan'): echo 'selected'; endif; ?>>Pemasukan</option>
    </select>
</div>

<div class="form-group">
    <label for="nominal">Nominal (Rp)</label>
    <input type="number" id="nominal" name="nominal" min="1" step="0.01" value="<?php echo e(old('nominal', isset($transaction) ? (int) $transaction->nominal : '')); ?>" placeholder="Contoh: 50000" required>
</div>

<div class="form-group">
    <label for="tanggal_transaksi">Tanggal Transaksi</label>
    <input type="date" id="tanggal_transaksi" name="tanggal_transaksi" value="<?php echo e(old('tanggal_transaksi', isset($transaction) ? $transaction->tanggal_transaksi?->format('Y-m-d') : date('Y-m-d'))); ?>" style="width: 100%; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.95rem; font-family: inherit;" required>
</div>

<div class="form-group">
    <label for="deskripsi">Deskripsi (Opsional)</label>
    <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Tambahkan keterangan jika perlu"><?php echo e(old('deskripsi', $transaction->deskripsi ?? '')); ?></textarea>
</div>
<?php /**PATH C:\xampp\htdocs\PWD\DompetPrioritas\resources\views/transactions/_form.blade.php ENDPATH**/ ?>