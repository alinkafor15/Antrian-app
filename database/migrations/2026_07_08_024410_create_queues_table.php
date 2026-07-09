<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('queues', function (Blueprint $table) {
        $table->id();
        $table->string('nomor');
        $table->unsignedTinyInteger('loket')->nullable();
        $table->enum('status', ['menunggu', 'dipanggil', 'selesai', 'dilewati'])
                ->default('menunggu');
        $table->timestamp('dipanggil_pada')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('queues');
    }
};
