<?php

namespace App\Http\Controllers;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function admin(): View
    {
        $dashboardDate = now('Asia/Jakarta');
        $today = DaftarPoli::query()->whereDate('tanggal_kunjungan', $dashboardDate->toDateString());
        $stats = [
            'patients' => User::query()->where('role', 'pasien')->count(),
            'doctors' => User::query()->where('role', 'dokter')->count(),
            'visits_today' => (clone $today)->count(),
            'pending_today' => (clone $today)->whereDoesntHave('periksas')->count(),
        ];
        $recentRegistrations = DaftarPoli::query()
            ->with(['pasien', 'jadwalPeriksa.dokter.poli'])->withExists('periksas')
            ->latest('created_at')->orderByDesc('id')->limit(5)->get();
        $lowStock = Obat::query()->where('stok', '<=', 10)->orderBy('stok')->orderBy('nama_obat')->limit(5)->get();
        $lowStockCount = Obat::query()->where('stok', '<=', 10)->count();
        $poliCount = Poli::query()->count();

        return view('admin.dashboard', compact('stats', 'recentRegistrations', 'lowStock', 'lowStockCount', 'poliCount', 'dashboardDate'));
    }

    public function dokter(Request $request): View
    {
        $dashboardDate = now('Asia/Jakarta');
        $own = DaftarPoli::query()->whereHas('jadwalPeriksa', fn ($query) => $query->where('id_dokter', $request->user()->id));
        $today = (clone $own)->whereDate('tanggal_kunjungan', $dashboardDate->toDateString());
        $stats = [
            'visits_today' => (clone $today)->count(),
            'pending_today' => (clone $today)->whereDoesntHave('periksas')->count(),
            'completed_today' => (clone $today)->whereHas('periksas')->count(),
            'schedules' => JadwalPeriksa::query()->where('id_dokter', $request->user()->id)->count(),
        ];
        $queue = (clone $today)->with(['pasien', 'jadwalPeriksa', 'pemeriksaanTerakhir'])->withExists('periksas')
            ->orderBy('id_jadwal')->orderBy('no_antrian')->orderBy('id')->limit(5)->get();
        $schedules = JadwalPeriksa::query()->where('id_dokter', $request->user()->id)
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 WHEN 'Minggu' THEN 7 END")
            ->orderBy('jam_mulai')->get();

        return view('dokter.dashboard', compact('stats', 'queue', 'schedules', 'dashboardDate'));
    }

    public function pasien(Request $request): View
    {
        $dashboardDate = now('Asia/Jakarta');
        $user = $request->user();
        $user->ensureMedicalRecordNumber();
        $own = DaftarPoli::query()->where('id_pasien', $user->id);
        $upcoming = (clone $own)->whereDate('tanggal_kunjungan', '>=', $dashboardDate->toDateString())->whereDoesntHave('periksas');
        $stats = [
            'registrations' => (clone $own)->count(),
            'pending' => (clone $own)->whereDoesntHave('periksas')->count(),
            'completed' => (clone $own)->whereHas('periksas')->count(),
            'upcoming' => (clone $upcoming)->count(),
        ];
        $nextVisit = (clone $upcoming)->with('jadwalPeriksa.dokter.poli')
            ->orderBy('tanggal_kunjungan')
            ->orderBy(JadwalPeriksa::query()->select('jam_mulai')->whereColumn('jadwal_periksa.id', 'daftar_poli.id_jadwal')->limit(1))
            ->orderBy('id')->first();
        $recentRegistrations = (clone $own)->with('jadwalPeriksa.dokter.poli')->withExists('periksas')
            ->latest('created_at')->orderByDesc('id')->limit(5)->get();

        return view('pasien.dashboard', compact('user', 'stats', 'nextVisit', 'recentRegistrations', 'dashboardDate'));
    }
}
