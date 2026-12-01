<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();           // contoh: WB-20261201-001
            $table->foreignId('user_id')->constrained('users');
            $table->date('start_date');                 // tanggal ambil
            $table->date('end_date');                   // tanggal kembali
            $table->unsignedInteger('total_days');
            $table->unsignedInteger('total_price');
            // menunggu_pembayaran | menunggu_verifikasi | dikonfirmasi | diambil | selesai | dibatalkan
            $table->string('status', 30)->default('menunggu_pembayaran');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'start_date', 'end_date']); // mempercepat hitung stok
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
