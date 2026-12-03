<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('utang_piutang')) {
            Schema::create('utang_piutang', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('id_pengguna')->index();
                $table->enum('jenis', ['Utang', 'Piutang']);
                $table->string('pihak');
                $table->decimal('nominal', 15, 2);
                $table->decimal('jumlah_terbayar', 15, 2)->default(0);
                $table->date('tanggal_mulai');
                $table->date('tanggal_jatuh_tempo')->nullable();
                $table->enum('status', ['Belum Lunas', 'Sebagian', 'Lunas'])->default('Belum Lunas');
                $table->text('deskripsi')->nullable();
                $table->dateTime('dibuat_pada')->useCurrent();
                $table->dateTime('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();

                $table->foreign('id_pengguna')
                    ->references('id')
                    ->on('pengguna')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('pembayaran_utang_piutang')) {
            Schema::create('pembayaran_utang_piutang', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('id_utang_piutang')->index();
                $table->decimal('nominal', 15, 2);
                $table->date('tanggal_bayar');
                $table->text('catatan')->nullable();
                $table->dateTime('dibuat_pada')->useCurrent();

                $table->foreign('id_utang_piutang')
                    ->references('id')
                    ->on('utang_piutang')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('pengaturan_aplikasi')) {
            Schema::create('pengaturan_aplikasi', function (Blueprint $table) {
                $table->increments('id');
                $table->string('kunci', 100)->unique();
                $table->text('nilai')->nullable();
                $table->string('grup', 50)->default('umum');
                $table->string('label');
                $table->string('tipe', 30)->default('text');
                $table->text('deskripsi')->nullable();
                $table->dateTime('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_aplikasi');
        Schema::dropIfExists('pembayaran_utang_piutang');
        Schema::dropIfExists('utang_piutang');
    }
};
