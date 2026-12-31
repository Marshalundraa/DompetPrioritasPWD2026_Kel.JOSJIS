<?php $__env->startSection('title', 'Daftar Transaksi - DompetPrioritas'); ?>

<?php $__env->startSection('content'); ?>
    <div class="header">
        <div>
            <h1>DompetPrioritas</h1>

        </div>
        <a href="<?php echo e(route('transactions.create')); ?>" class="btn btn-primary">+ Tambah Transaksi</a>
    </div>

    <div class="summary-grid">
        <div class="summary-item">
            <div class="summary-label">Total Pemasukan</div>
            <div class="summary-value text-income">Rp <?php echo e(number_format($totalIncome, 0, ',', '.')); ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Total Pengeluaran</div>
            <div class="summary-value text-expense">Rp <?php echo e(number_format($totalExpense, 0, ',', '.')); ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Saldo</div>
            <div class="summary-value">Rp <?php echo e(number_format($balance, 0, ',', '.')); ?></div>
        </div>
    </div>

    <div class="card" style="overflow-x: auto;">
        <?php if($transactions->isEmpty()): ?>
            <p style="margin: 0; color: #6b7280;">Belum ada data transaksi. Klik <strong>+ Tambah Transaksi</strong> untuk mulai.</p>
        <?php else: ?>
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
                    <?php $__currentLoopData = $transactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $transaction): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><?php echo e($index + 1); ?></td>
                            <td><?php echo e($transaction->tanggal_transaksi?->format('d/m/Y') ?? '-'); ?></td>
                            <td><?php echo e($transaction->pengguna?->nama ?? '-'); ?></td>
                            <td><?php echo e($transaction->kategori?->nama ?? '-'); ?></td>
                            <td>
                                <span class="badge <?php echo e($transaction->jenis === 'Pemasukan' ? 'badge-income' : 'badge-expense'); ?>">
                                    <?php echo e($transaction->jenis); ?>

                                </span>
                            </td>
                            <td>Rp <?php echo e(number_format((float) $transaction->nominal, 0, ',', '.')); ?></td>
                            <td><?php echo e($transaction->deskripsi ?: '-'); ?></td>
                            <td>
                                <div class="actions">
                                    <a href="<?php echo e(route('transactions.edit', $transaction)); ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <form action="<?php echo e(route('transactions.destroy', $transaction)); ?>" method="POST" onsubmit="return confirm('Hapus transaksi ini?')">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('transactions.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\PWD\DompetPrioritas\resources\views/transactions/index.blade.php ENDPATH**/ ?>