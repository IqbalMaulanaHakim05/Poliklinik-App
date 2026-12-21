<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RiwayatPendaftaranController extends Controller
{
    public function index(Request $request): View
    {
        $pendaftarans = DaftarPoli::query()
            ->where('id_pasien', $request->user()->id)
            ->with('jadwalPeriksa.dokter.poli')
            ->withExists('periksas')
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('pasien.riwayat.index', compact('pendaftarans'));
    }

    public function show(Request $request, string $id): View
    {
        $pendaftaran = DaftarPoli::query()
            ->where('id_pasien', $request->user()->id)
            ->whereHas('periksas')
            ->with(['jadwalPeriksa.dokter.poli', 'pemeriksaanTerakhir.detailPeriksas.obat'])
            ->findOrFail($id);

        $periksa = $pendaftaran->pemeriksaanTerakhir;

        return view('pasien.riwayat.show', compact('pendaftaran', 'periksa'));
    }
}
