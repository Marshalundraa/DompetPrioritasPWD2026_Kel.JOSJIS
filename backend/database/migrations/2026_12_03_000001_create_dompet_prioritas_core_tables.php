<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengguna')) {
            Schema::create('pengguna', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nama');
                $table->string('email')->unique();
                $table->string('kata_sandi');
                $table->enum('peran', ['Admin', 'User'])->default('User');
                $table->string('status', 50)->default('aktif');
                $table->dateTime('dibuat_pada')->useCurrent();
                $table->dateTime('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('kategori')) {
            Schema::create('kategori', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('id_pengguna')->nullable()->index();
                $table->string('nama');
                $table->enum('jenis', ['Pemasukan', 'Pengeluaran']);
                $table->boolean('apakah_bawaan')->default(false);
                $table->dateTime('dibuat_pada')->useCurrent();

                $table->foreign('id_pengguna')
                    ->references('id')
                    ->on('pengguna')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('transaksi')) {
            Schema::create('transaksi', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('id_pengguna')->index();
                $table->unsignedInteger('id_kategori')->index();
                $table->enum('jenis', ['Pemasukan', 'Pengeluaran']);
                $table->decimal('nominal', 15, 2);
                $table->text('deskripsi')->nullable();
                $table->date('tanggal_transaksi');
                $table->dateTime('dibuat_pada')->useCurrent();

                $table->foreign('id_pengguna')
                    ->references('id')
                    ->on('pengguna')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();

                $table->foreign('id_kategori')
                    ->references('id')
                    ->on('kategori')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('anggaran')) {
            Schema::create('anggaran', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('id_pengguna')->index();
                $table->unsignedInteger('id_kategori')->index();
                $table->decimal('nominal', 15, 2);
                $table->integer('bulan');
                $table->integer('tahun');
                $table->dateTime('dibuat_pada')->useCurrent();

                $table->foreign('id_pengguna')
                    ->references('id')
                    ->on('pengguna')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();

                $table->foreign('id_kategori')
                    ->references('id')
                    ->on('kategori')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('target_tabungan')) {
            Schema::create('target_tabungan', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('id_pengguna')->index();
                $table->string('nama_target');
                $table->decimal('jumlah_target', 15, 2);
                $table->decimal('jumlah_terkumpul', 15, 2)->default(0);
                $table->date('tanggal_target');
                $table->dateTime('dibuat_pada')->useCurrent();

                $table->foreign('id_pengguna')
                    ->references('id')
                    ->on('pengguna')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('transaksi_tabungan')) {
            Schema::create('transaksi_tabungan', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('id_target_tabungan')->index();
                $table->enum('jenis', ['Setor', 'Tarik']);
                $table->decimal('nominal', 15, 2);
                $table->text('deskripsi')->nullable();
                $table->date('tanggal_transaksi');

                $table->foreign('id_target_tabungan')
                    ->references('id')
                    ->on('target_tabungan')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('log_aktivitas')) {
            Schema::create('log_aktivitas', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('id_pengguna')->index();
                $table->string('aksi');
                $table->text('deskripsi')->nullable();
                $table->dateTime('dibuat_pada')->useCurrent();

                $table->foreign('id_pengguna')
                    ->references('id')
                    ->on('pengguna')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
        Schema::dropIfExists('transaksi_tabungan');
        Schema::dropIfExists('target_tabungan');
        Schema::dropIfExists('anggaran');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('kategori');
        Schema::dropIfExists('pengguna');
    }
};
