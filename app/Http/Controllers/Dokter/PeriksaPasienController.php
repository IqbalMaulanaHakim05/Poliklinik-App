<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriksaPasienController extends Controller
{
    public function index()
    {
        $dokterId = Auth::id();

        $daftarPasien = DaftarPoli::with(['pasien', 'jadwalPeriksa', 'periksas'])
            ->whereHas('jadwalPeriksa', function ($query) use ($dokterId) {
                $query->where('id_dokter', $dokterId);
            })
            ->orderBy('tanggal_kunjungan')
            ->orderBy('id_jadwal')
            ->orderBy('no_antrian')
            ->get();

        return view('dokter.periksa-pasien.index', compact('daftarPasien'));
    }

    public function create($id)
    {
        $pendaftaran = DaftarPoli::whereHas('jadwalPeriksa', fn ($query) => $query->where('id_dokter', Auth::id()))
            ->findOrFail($id);
        if ($pendaftaran->periksas()->exists()) {
            return redirect()->route('periksa-pasien.index')->with('error', 'Pendaftaran ini sudah diperiksa.');
        }
        $obats = Obat::query()->orderBy('nama_obat')->get();

        return view('dokter.periksa-pasien.create', compact('obats', 'id'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_daftar_poli' => 'required|integer',
            'obat_ids' => 'nullable|array|max:100',
            'obat_ids.*' => 'integer|distinct|exists:obat,id',
            'jumlah_obat' => 'nullable|array|max:100',
            'jumlah_obat.*' => 'required|integer|min:1|max:1000000',
            'catatan' => 'nullable|string|max:5000',
        ]);

        $pendaftaran = DaftarPoli::whereHas('jadwalPeriksa', fn ($query) => $query->where('id_dokter', Auth::id()))
            ->findOrFail($data['id_daftar_poli']);
        $obatIds = $data['obat_ids'] ?? [];

        DB::transaction(function () use ($pendaftaran, $data, $obatIds) {
            $pendaftaran = DaftarPoli::query()->lockForUpdate()->findOrFail($pendaftaran->id);
            if ($pendaftaran->periksas()->exists()) {
                throw ValidationException::withMessages(['id_daftar_poli' => 'Pendaftaran ini sudah diperiksa.']);
            }

            $obats = Obat::query()->whereIn('id', $obatIds)->orderBy('id')->lockForUpdate()->get();
            $biaya = 150000;
            foreach ($obats as $obat) {
                $jumlah = $data['jumlah_obat'][$obat->id] ?? null;
                if ($jumlah === null) {
                    throw ValidationException::withMessages(['jumlah_obat.'.$obat->id => 'Jumlah obat wajib diisi.']);
                }
                if ($jumlah > $obat->stok) {
                    throw ValidationException::withMessages(['jumlah_obat.'.$obat->id => 'Stok '.$obat->nama_obat.' tidak mencukupi. Tersedia '.$obat->stok.'.']);
                }
                $biaya += $obat->harga * $jumlah;
            }
            if ($obats->count() !== count($obatIds)) {
                throw ValidationException::withMessages(['obat_ids' => 'Data obat berubah. Silakan pilih obat kembali.']);
            }
            if ($biaya > 2147483647) {
                throw ValidationException::withMessages(['obat_ids' => 'Total biaya melebihi batas yang dapat disimpan.']);
            }

            $periksa = Periksa::create([
                'id_daftar_poli' => $pendaftaran->id,
                'tgl_periksa' => now(),
                'catatan' => $data['catatan'] ?? null,
                'biaya_periksa' => $biaya,
            ]);

            foreach ($obats as $obat) {
                $jumlah = (int) $data['jumlah_obat'][$obat->id];
                DetailPeriksa::create([
                    'id_periksa' => $periksa->id,
                    'id_obat' => $obat->id,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $obat->harga,
                ]);
                $obat->decrement('stok', $jumlah);
            }
        });

        return redirect()
            ->route('periksa-pasien.index')
            ->with('success', 'Data periksa berhasil disimpan.');
    }
}
