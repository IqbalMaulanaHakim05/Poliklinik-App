<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyQueueTest extends TestCase
{
    use RefreshDatabase;

    private function context(): array
    {
        $this->travelTo(now()->setDate(2026, 12, 17)->startOfDay());
        $poli = Poli::create(['nama_poli' => 'Poli Umum']);
        $doctor = User::create(['nama' => 'Dokter', 'email' => 'doctor@example.test', 'password' => 'password123', 'role' => 'dokter', 'id_poli' => $poli->id]);
        $patient = User::create(['nama' => 'Pasien', 'email' => 'patient@example.test', 'password' => 'password123', 'role' => 'pasien']);
        $schedule = JadwalPeriksa::create(['id_dokter' => $doctor->id, 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '12:00']);
        $otherSchedule = JadwalPeriksa::create(['id_dokter' => $doctor->id, 'hari' => 'Senin', 'jam_mulai' => '13:00', 'jam_selesai' => '15:00']);

        return compact('poli', 'doctor', 'patient', 'schedule', 'otherSchedule');
    }

    public function test_queues_increment_for_the_same_schedule_and_date_and_restart_for_another_date_or_schedule(): void
    {
        $data = $this->context();
        $patientTwo = User::create(['nama' => 'Pasien Dua', 'email' => 'patient2@example.test', 'password' => 'password123', 'role' => 'pasien']);
        foreach ([
            [$data['patient'], $data['schedule'], '2026-12-21', 1],
            [$patientTwo, $data['schedule'], '2026-12-21', 2],
            [$data['patient'], $data['schedule'], '2026-12-28', 1],
            [$data['patient'], $data['otherSchedule'], '2026-12-21', 1],
        ] as [$patient, $schedule, $date, $number]) {
            $this->actingAs($patient)->post(route('pasien.daftar.submit'), [
                'id_poli' => $data['poli']->id, 'id_jadwal' => $schedule->id, 'tanggal_kunjungan' => $date, 'keluhan' => 'Demam', 'no_antrian' => 999,
            ])->assertSessionHasNoErrors()->assertSessionHas('message', 'Berhasil Mendaftar ke Poli. Nomor antrean Anda: '.$number.'.');
            $latest = DaftarPoli::query()->latest('id')->firstOrFail();
            $this->assertSame($patient->id, $latest->id_pasien);
            $this->assertSame($schedule->id, $latest->id_jadwal);
            $this->assertSame($date, $latest->tanggal_kunjungan->toDateString());
            $this->assertSame($number, $latest->no_antrian);
        }
    }

    public function test_queue_uses_the_highest_number_and_ignores_other_dates_and_legacy_undated_records(): void
    {
        $data = $this->context();
        foreach ([['2026-12-21', 1], ['2026-12-21', 5], ['2026-12-28', 99], [null, 100]] as [$date, $number]) {
            DaftarPoli::create(['id_pasien' => $data['patient']->id, 'id_jadwal' => $data['schedule']->id, 'tanggal_kunjungan' => $date, 'no_antrian' => $number, 'keluhan' => 'Data lama']);
        }
        $this->actingAs($data['patient'])->post(route('pasien.daftar.submit'), [
            'id_poli' => $data['poli']->id, 'id_jadwal' => $data['schedule']->id, 'tanggal_kunjungan' => '2026-12-21', 'keluhan' => 'Demam',
        ])->assertSessionHasNoErrors();
        $this->assertSame(6, DaftarPoli::query()->latest('id')->firstOrFail()->no_antrian);
        $this->assertDatabaseHas('daftar_poli', ['tanggal_kunjungan' => null, 'no_antrian' => 100]);
    }

    public function test_doctor_queue_displays_visit_dates_and_orders_by_date_before_queue_number(): void
    {
        $data = $this->context();
        foreach ([['2026-12-28', 1, 'Kunjungan berikutnya'], ['2026-12-21', 2, 'Kunjungan terdekat']] as [$date, $number, $complaint]) {
            DaftarPoli::create(['id_pasien' => $data['patient']->id, 'id_jadwal' => $data['schedule']->id, 'tanggal_kunjungan' => $date, 'no_antrian' => $number, 'keluhan' => $complaint]);
        }
        $this->actingAs($data['doctor'])->get(route('periksa-pasien.index'))->assertOk()
            ->assertSeeInOrder(['21/12/2026', 'Kunjungan terdekat', '28/12/2026', 'Kunjungan berikutnya']);
    }
}
