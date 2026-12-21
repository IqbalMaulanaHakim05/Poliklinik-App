<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daftar_poli', function (Blueprint $table): void {
            $table->date('tanggal_kunjungan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('daftar_poli', function (Blueprint $table): void {
            $table->dropColumn('tanggal_kunjungan');
        });
    }
};
