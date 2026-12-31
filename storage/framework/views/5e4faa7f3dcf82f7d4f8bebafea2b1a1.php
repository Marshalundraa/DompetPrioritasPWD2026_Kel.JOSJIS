<?php $__env->startSection('title', 'Login - DompetPrioritas'); ?>

<?php $__env->startSection('content'); ?>
    <div style="max-width: 440px; margin: 24px auto;">
        <div class="card">
            <h1 style="margin: 0 0 6px 0; font-size: 1.4rem;">Login DompetPrioritas</h1>
            <p style="margin: 0 0 18px 0; color: #6b7280; font-size: 0.9rem;">Masuk untuk mengelola catatan transaksi Anda.</p>

            <?php if($errors->any()): ?>
                <div class="alert-error">
                    <ul style="margin: 0 0 0 18px;">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?php echo e(route('login.submit')); ?>" method="POST">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo e(old('email')); ?>" placeholder="contoh@dompetprioritas.local" style="width: 100%; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.95rem;" required autofocus>
                </div>

                <div class="form-group">
                    <label for="kata_sandi">Kata Sandi</label>
                    <input type="password" id="kata_sandi" name="kata_sandi" placeholder="Masukkan kata sandi" style="width: 100%; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.95rem;" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 6px;">Masuk</button>
            </form>

            <p style="margin: 16px 0 0 0; text-align: center; font-size: 0.9rem; color: #6b7280;">
                Belum punya akun? <a href="<?php echo e(route('register')); ?>" style="color: #2563eb; text-decoration: none; font-weight: 600;">Daftar di sini</a>
            </p>

            <div style="margin-top: 16px; padding: 10px 12px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 0.82rem; color: #4b5563;">
                <strong>Akun Dummy:</strong><br>
                Admin: <code>admin@dompetprioritas.local</code><br>
                User: <code>user@dompetprioritas.local</code><br>
                Password: <code>password</code>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('transactions.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\PWD\DompetPrioritas\resources\views/auth/login.blade.php ENDPATH**/ ?>