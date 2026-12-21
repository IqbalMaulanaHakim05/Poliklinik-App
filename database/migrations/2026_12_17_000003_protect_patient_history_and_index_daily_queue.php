<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const RELATIONS = [
        'users' => ['id_poli' => 'poli'],
        'jadwal_periksa' => ['id_dokter' => 'users'],
        'daftar_poli' => ['id_pasien' => 'users', 'id_jadwal' => 'jadwal_periksa'],
        'periksa' => ['id_daftar_poli' => 'daftar_poli'],
        'detail_periksa' => ['id_periksa' => 'periksa', 'id_obat' => 'obat'],
    ];

    public function up(): void
    {
        $this->replaceDeleteRules('restrict');

        Schema::table('daftar_poli', function (Blueprint $table): void {
            $table->index(['id_jadwal', 'tanggal_kunjungan', 'no_antrian'], 'daftar_poli_daily_queue_index');
        });
    }

    public function down(): void
    {
        Schema::table('daftar_poli', function (Blueprint $table): void {
            $table->dropIndex('daftar_poli_daily_queue_index');
        });

        $this->replaceDeleteRules('cascade');
    }

    private function replaceDeleteRules(string $rule): void
    {
        foreach (self::RELATIONS as $tableName => $relations) {
            Schema::table($tableName, function (Blueprint $table) use ($relations, $rule): void {
                foreach ($relations as $column => $parent) {
                    $table->dropForeign([$column]);
                    $table->foreign($column)->references('id')->on($parent)->onDelete($rule);
                }
            });
        }
    }
};
