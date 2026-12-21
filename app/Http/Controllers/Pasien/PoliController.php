<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Poli;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PoliController extends Controller
{
    public function get()
    {
        $user = Auth::user();
        $user->ensureMedicalRecordNumber();
        $polis = Poli::all();
        $jadwal = JadwalPeriksa::with('dokter', 'dokter.poli')->get();

        return view('pasien.daftar', [
            'user' => $user,
            'polis' => $polis,
            'jadwals' => $jadwal,
        ]);
    }

    public function submit(Request $request)
    {
        $data = $request->validate([
            'id_poli' => 'required|exists:poli,id',
            'id_jadwal' => ['required', Rule::exists('jadwal_periksa', 'id')->whereIn('id_dokter', function ($query) use ($request) {
                $query->select('id')->from('users')->where('id_poli', $request->input('id_poli'));
            })],
            'keluhan' => 'required|string',
            'tanggal_kunjungan' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ], [
            'keluhan.required' => 'Keluhan wajib diisi.',
            'tanggal_kunjungan.required' => 'Tanggal kunjungan wajib diisi.',
            'tanggal_kunjungan.date_format' => 'Tanggal kunjungan tidak valid.',
            'tanggal_kunjungan.after_or_equal' => 'Tanggal kunjungan tidak boleh sebelum hari ini.',
        ]);

        $pendaftaran = DB::transaction(function () use ($data, $request): DaftarPoli {
            // Serialize queue allocation on this schedule, including an empty date's queue.
            $jadwal = JadwalPeriksa::query()->lockForUpdate()->findOrFail($data['id_jadwal']);
            if (! $jadwal->dokter()->where('id_poli', $data['id_poli'])->exists()) {
                throw ValidationException::withMessages(['id_jadwal' => 'Jadwal dokter tidak sesuai dengan poli yang dipilih.']);
            }

            $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            if ($hari[Carbon::parse($data['tanggal_kunjungan'])->dayOfWeek] !== $jadwal->hari) {
                throw ValidationException::withMessages([
                    'tanggal_kunjungan' => 'Tanggal kunjungan harus sesuai hari praktik dokter: '.$jadwal->hari.'.',
                ]);
            }

            $nomorTerakhir = DaftarPoli::query()
                ->where('id_jadwal', $jadwal->id)
                ->whereDate('tanggal_kunjungan', $data['tanggal_kunjungan'])
                ->max('no_antrian');

            return DaftarPoli::create([
                'id_pasien' => $request->user()->id,
                'id_jadwal' => $jadwal->id,
                'tanggal_kunjungan' => $data['tanggal_kunjungan'],
                'keluhan' => $data['keluhan'],
                'no_antrian' => ((int) $nomorTerakhir) + 1,
            ]);
        }, attempts: 3);

        return redirect()
            ->back()
            ->with('message', 'Berhasil Mendaftar ke Poli. Nomor antrean Anda: '.$pendaftaran->no_antrian.'.')
            ->with('type', 'success');
    }
}
