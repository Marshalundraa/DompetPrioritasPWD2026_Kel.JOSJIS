<?php $__env->startSection('title', 'Edit Transaksi - DompetPrioritas'); ?>

<?php $__env->startSection('content'); ?>
    <div class="header">
        <h1>Edit Transaksi</h1>
        <a href="<?php echo e(route('transactions.index')); ?>" class="btn btn-secondary">Kembali</a>
    </div>

    <div class="card">
        <form action="<?php echo e(route('transactions.update', $transaction)); ?>" method="POST">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <?php echo $__env->make('transactions._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('transactions.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\PWD\DompetPrioritas\resources\views/transactions/edit.blade.php ENDPATH**/ ?>