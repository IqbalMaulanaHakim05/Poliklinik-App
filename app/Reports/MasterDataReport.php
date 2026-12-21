<?php

namespace App\Reports;

use App\Models\Obat;
use App\Models\User;

class MasterDataReport
{
    public function __construct(
        public readonly string $title,
        public readonly array $headings,
        public readonly array $rows,
    ) {}

    public static function make(string $dataset): self
    {
        return match ($dataset) {
            'dokter' => new self('Data Dokter', ['Nama Dokter', 'Email', 'No. KTP', 'No. HP', 'Alamat', 'Poli'],
                User::query()->where('role', 'dokter')->with('poli')->orderBy('nama')->get()
                    ->map(fn (User $user): array => [$user->nama, $user->email, $user->no_ktp ?? '-', $user->no_hp ?? '-', $user->alamat ?? '-', $user->poli?->nama_poli ?? '-'])->all()),
            'pasien' => new self('Data Pasien', ['Nama Pasien', 'No. Rekam Medis', 'Email', 'No. KTP', 'No. HP', 'Alamat'],
                User::query()->where('role', 'pasien')->orderBy('nama')->get()
                    ->map(fn (User $user): array => [$user->nama, $user->no_rm ?? '-', $user->email, $user->no_ktp ?? '-', $user->no_hp ?? '-', $user->alamat ?? '-'])->all()),
            'obat' => new self('Data Obat', ['Nama Obat', 'Kemasan', 'Stok', 'Harga (Rp)'],
                Obat::query()->orderBy('nama_obat')->get()
                    ->map(fn (Obat $obat): array => [$obat->nama_obat, $obat->kemasan ?? '-', $obat->stok, $obat->harga])->all()),
            default => abort(404),
        };
    }
}
