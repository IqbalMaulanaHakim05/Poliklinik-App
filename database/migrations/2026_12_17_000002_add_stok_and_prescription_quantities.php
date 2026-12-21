<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('obat', function (Blueprint $table): void {
            $table->unsignedInteger('stok')->default(0);
        });
        Schema::table('detail_periksa', function (Blueprint $table): void {
            $table->unsignedInteger('jumlah')->default(1);
            $table->unsignedInteger('harga_satuan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('detail_periksa', function (Blueprint $table): void {
            $table->dropColumn(['jumlah', 'harga_satuan']);
        });
        Schema::table('obat', function (Blueprint $table): void {
            $table->dropColumn('stok');
        });
    }
};
