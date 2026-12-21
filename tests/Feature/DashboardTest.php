<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $name = 'Pengguna Uji'): User
    {
        return User::create(['nama' => $name, 'email' => fake()->unique()->safeEmail(), 'password' => 'password123', 'role' => $role]);
    }

    private function schedule(User $doctor, string $start = '08:00'): JadwalPeriksa
    {
        return JadwalPeriksa::create(['id_dokter' => $doctor->id, 'hari' => 'Kamis', 'jam_mulai' => $start, 'jam_selesai' => '17:00']);
    }

    private function registration(User $patient, JadwalPeriksa $schedule, ?string $date, bool $examined = false): DaftarPoli
    {
        $registration = DaftarPoli::create(['id_pasien' => $patient->id, 'id_jadwal' => $schedule->id, 'tanggal_kunjungan' => $date, 'keluhan' => 'Keluhan uji', 'no_antrian' => 1]);
        if ($examined) {
            Periksa::create(['id_daftar_poli' => $registration->id, 'tgl_periksa' => now(), 'catatan' => 'Catatan uji', 'biaya_periksa' => 150000]);
        }

        return $registration;
    }

    public function test_admin_dashboard_uses_actual_counts_latest_registrations_and_low_stock_threshold(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 17)->setTime(10, 0));
        $admin = $this->user('admin', 'Admin Utama');
        $doctor = $this->user('dokter');
        $secondDoctor = $this->user('dokter');
        $patient = $this->user('pasien');
        $secondPatient = $this->user('pasien');
        $poli = Poli::create(['nama_poli' => 'Poli Umum']);
        $doctor->update(['id_poli' => $poli->id]);
        $schedule = $this->schedule($doctor);
        $otherSchedule = $this->schedule($secondDoctor);
        $old = $this->registration($patient, $schedule, '2026-12-17', true);
        $old->forceFill(['created_at' => now()->subDay()])->save();
        $this->registration($secondPatient, $otherSchedule, '2026-12-17');
        $new = $this->registration($patient, $schedule, '2026-12-24');
        $zero = Obat::create(['nama_obat' => 'Obat Habis', 'harga' => 5000, 'stok' => 0]);
        $low = Obat::create(['nama_obat' => 'Obat Menipis', 'harga' => 5000, 'stok' => 10]);
        Obat::create(['nama_obat' => 'Obat Banyak', 'harga' => 5000, 'stok' => 11]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk()->assertSee('Selamat datang, Admin Utama.')->assertSee('Obat Habis')->assertSee('Obat Menipis')->assertDontSee('Obat Banyak');
        $this->assertSame(['patients' => 2, 'doctors' => 2, 'visits_today' => 2, 'pending_today' => 1], $response->viewData('stats'));
        $this->assertSame(1, $response->viewData('poliCount'));
        $this->assertSame(2, $response->viewData('lowStockCount'));
        $this->assertSame([$zero->id, $low->id], $response->viewData('lowStock')->pluck('id')->all());
        $this->assertSame($new->id, $response->viewData('recentRegistrations')->first()->id);
    }

    public function test_doctor_dashboard_only_counts_own_visits_today_and_shows_own_schedules(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 17)->setTime(10, 0));
        $doctor = $this->user('dokter', 'Dokter Satu');
        $otherDoctor = $this->user('dokter', 'Dokter Rahasia');
        $patient = $this->user('pasien', 'Pasien Sendiri');
        $otherPatient = $this->user('pasien', 'Pasien Dokter Lain');
        $schedule = $this->schedule($doctor);
        $otherSchedule = $this->schedule($otherDoctor, '15:00');
        $done = $this->registration($patient, $schedule, '2026-12-17', true);
        $pending = $this->registration($patient, $schedule, '2026-12-17');
        $this->registration($patient, $schedule, '2026-12-24');
        $this->registration($patient, $schedule, null);
        $this->registration($otherPatient, $otherSchedule, '2026-12-17');

        $response = $this->actingAs($doctor)->get(route('dokter.dashboard'));
        $response->assertOk()->assertSee('Pasien Sendiri')->assertDontSee('Pasien Dokter Lain')->assertDontSee('Dokter Rahasia');
        $this->assertSame(['visits_today' => 2, 'pending_today' => 1, 'completed_today' => 1, 'schedules' => 1], $response->viewData('stats'));
        $this->assertSame([$done->id, $pending->id], $response->viewData('queue')->pluck('id')->all());
        $this->assertSame([$schedule->id], $response->viewData('schedules')->pluck('id')->all());
        $response->assertSee(route('periksa-pasien.create', $pending->id), false)
            ->assertSee(route('riwayat-pasien.show', $done->pemeriksaanTerakhir->id), false);
    }

    public function test_patient_dashboard_only_shows_own_history_and_earliest_unexamined_upcoming_visit(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 17)->setTime(10, 0));
        $patient = $this->user('pasien', 'Pasien Satu');
        $otherPatient = $this->user('pasien', 'Pasien Lain');
        $doctor = $this->user('dokter');
        $late = $this->schedule($doctor, '13:00');
        $early = $this->schedule($doctor, '08:00');
        $otherDoctor = $this->user('dokter', 'Dokter Milik Pasien Lain');
        $otherSchedule = $this->schedule($otherDoctor);
        $this->registration($patient, $late, '2026-12-17');
        $next = $this->registration($patient, $early, '2026-12-17');
        $this->registration($patient, $early, '2026-12-16');
        $completed = $this->registration($patient, $early, '2026-12-24', true);
        $this->registration($otherPatient, $otherSchedule, '2026-12-17');

        $response = $this->actingAs($patient)->get(route('pasien.dashboard'));
        $response->assertOk()->assertSee($patient->no_rm)->assertDontSee('Dokter Milik Pasien Lain');
        $this->assertSame(['registrations' => 4, 'pending' => 3, 'completed' => 1, 'upcoming' => 2], $response->viewData('stats'));
        $this->assertSame($next->id, $response->viewData('nextVisit')->id);
        $this->assertCount(4, $response->viewData('recentRegistrations'));
        $response->assertSee(route('pasien.riwayat.show', $completed->id), false);
    }

    public function test_empty_dashboards_have_zero_counts_clear_messages_and_no_fabricated_data(): void
    {
        foreach (['admin', 'dokter', 'pasien'] as $role) {
            $user = $this->user($role);
            $response = $this->actingAs($user)->get(route($role.'.dashboard'));
            $response->assertOk();
            $stats = $response->viewData('stats');
            if ($role === 'admin') {
                $this->assertSame(0, $stats['patients']);
                $response->assertSee('Belum ada pendaftaran.')->assertSee('Tidak ada obat dengan stok rendah.');
            } elseif ($role === 'dokter') {
                $this->assertSame(0, array_sum($stats));
                $response->assertSee('Belum ada kunjungan terjadwal hari ini.')->assertSee('Belum ada jadwal praktik.');
            } else {
                $this->assertSame(0, array_sum($stats));
                $response->assertSee('Belum ada kunjungan mendatang.')->assertSee('Belum ada pendaftaran.');
            }
        }
    }

    public function test_dashboard_registration_previews_are_limited_to_five_newest_records(): void
    {
        $patient = $this->user('pasien');
        $schedule = $this->schedule($this->user('dokter'));
        $ids = [];
        for ($i = 0; $i < 7; $i++) {
            $record = $this->registration($patient, $schedule, '2026-12-24');
            $record->forceFill(['created_at' => now()->addMinutes($i)])->save();
            $ids[] = $record->id;
        }
        $response = $this->actingAs($patient)->get(route('pasien.dashboard'));
        $response->assertOk();
        $this->assertSame(array_reverse(array_slice($ids, -5)), $response->viewData('recentRegistrations')->pluck('id')->all());
        $this->assertSame(7, $response->viewData('stats')['registrations']);
    }

    public function test_today_and_upcoming_visits_follow_jakarta_date_when_the_server_is_still_on_the_previous_day(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 18:00:00', 'UTC'));
        $doctor = $this->user('dokter');
        $patient = $this->user('pasien');
        $schedule = $this->schedule($doctor);
        $this->registration($patient, $schedule, '2026-12-16');
        $next = $this->registration($patient, $schedule, '2026-12-17');
        $response = $this->actingAs($doctor)->get(route('dokter.dashboard'));
        $response->assertOk()->assertSee('Kamis, 17 Desember 2026');
        $this->assertSame(1, $response->viewData('stats')['visits_today']);
        $response = $this->actingAs($patient)->get(route('pasien.dashboard'));
        $response->assertOk();
        $this->assertSame(1, $response->viewData('stats')['upcoming']);
        $this->assertSame($next->id, $response->viewData('nextVisit')->id);
    }
}
