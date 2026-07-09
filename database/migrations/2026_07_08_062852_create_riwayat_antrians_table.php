<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_antrians', function (Blueprint $table) {
            $table->id();
            // Menyimpan kategori bagian (contoh: 'A', 'B', 'C')
            $table->string('bagian', 5); 
            // Menyimpan angka urut (contoh: 1, 2, 3)
            $table->integer('nomor_antrian'); 
            // Status siklus panggilan
            $table->enum('status', ['menunggu', 'dipanggil', 'dilewati', 'selesai'])->default('menunggu');
            // Tanggal untuk reset harian otomatis
            $table->date('tanggal'); 
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_antrians');
    }
};