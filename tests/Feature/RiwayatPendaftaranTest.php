<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatPendaftaranTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'pasien'): User
    {
        return User::create(['nama' => 'Pengguna Uji', 'email' => fake()->unique()->safeEmail(), 'password' => bcrypt('password123'), 'role' => $role]);
    }

    private function registration(User $patient, array $attributes = []): DaftarPoli
    {
        $poli = Poli::create(['nama_poli' => 'Poli Umum']);
        $doctor = $this->user('dokter');
        $doctor->update(['nama' => 'Dokter Riwayat', 'id_poli' => $poli->id]);
        $schedule = JadwalPeriksa::create(['id_dokter' => $doctor->id, 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '12:00']);

        return DaftarPoli::create(array_merge([
            'id_pasien' => $patient->id, 'id_jadwal' => $schedule->id,
            'keluhan' => 'Demam', 'no_antrian' => 1, 'tanggal_kunjungan' => '2026-12-21',
        ], $attributes));
    }

    private function examine(DaftarPoli $registration, array $attributes = []): Periksa
    {
        return Periksa::create(array_merge([
            'id_daftar_poli' => $registration->id, 'tgl_periksa' => '2026-12-21 09:00:00',
            'catatan' => 'Istirahat yang cukup', 'biaya_periksa' => 155000,
        ], $attributes));
    }

    public function test_history_only_lists_own_registrations_newest_first_with_status_and_detail_links(): void
    {
        $patient = $this->user();
        $old = $this->registration($patient, ['no_antrian' => 41]);
        $old->forceFill(['created_at' => '2026-12-01 08:00:00'])->save();
        $new = $this->registration($patient, ['no_antrian' => 42]);
        $new->forceFill(['created_at' => '2026-12-02 08:00:00'])->save();
        $this->examine($new);
        $other = $this->registration($this->user(), ['no_antrian' => 999]);
        $this->examine($other);

        $response = $this->actingAs($patient)->get(route('pasien.riwayat.index'));
        $response->assertOk()->assertSee('Poli Umum')->assertSee('Dokter Riwayat')
            ->assertSee('21/12/2026')->assertSee('08:00')->assertSee('12:00')
            ->assertSee('Sudah Diperiksa')->assertSee('Belum Diperiksa')
            ->assertSee(route('pasien.riwayat.show', $new->id), false)
            ->assertDontSee(route('pasien.riwayat.show', $old->id), false)
            ->assertDontSee(route('pasien.riwayat.show', $other->id), false);
        $this->assertSame([$new->id, $old->id], $response->viewData('pendaftarans')->pluck('id')->all());
    }

    public function test_patient_can_read_examination_details_but_not_other_patients_or_unexamined_records(): void
    {
        $patient = $this->user();
        $registration = $this->registration($patient);
        $examination = $this->examine($registration, ['catatan' => '<script>alert("test")</script>']);
        $medicine = Obat::create(['nama_obat' => 'Paracetamol', 'kemasan' => 'Strip', 'harga' => 5000]);
        DetailPeriksa::create(['id_periksa' => $examination->id, 'id_obat' => $medicine->id]);

        $this->actingAs($patient)->get(route('pasien.riwayat.show', $registration->id))
            ->assertOk()->assertSee('Paracetamol')->assertSee('Strip')->assertSee('Rp 155.000')
            ->assertSee('<script>alert("test")</script>')->assertDontSee('<script>alert("test")</script>', false);

        $pending = $this->registration($patient);
        $this->get(route('pasien.riwayat.show', $pending->id))->assertNotFound();
        $this->get(route('pasien.riwayat.show', 999999))->assertNotFound();
        $this->actingAs($this->user())->get(route('pasien.riwayat.show', $registration->id))->assertNotFound();
    }

    public function test_empty_history_and_examination_without_medicine_or_notes_have_clear_messages(): void
    {
        $patient = $this->user();
        $this->actingAs($patient)->get(route('pasien.riwayat.index'))
            ->assertOk()->assertSee('Belum ada riwayat pendaftaran poli.');
        $registration = $this->registration($patient, ['tanggal_kunjungan' => null]);
        $this->examine($registration, ['catatan' => null]);
        $this->get(route('pasien.riwayat.index'))->assertOk()->assertSee('Tanggal belum tercatat');
        $this->get(route('pasien.riwayat.show', $registration->id))->assertOk()
            ->assertSee('Tanggal belum tercatat')->assertSee('Tidak ada catatan dokter.')
            ->assertSee('Tidak ada obat yang diresepkan.');
    }

    public function test_history_routes_require_login_and_patient_role(): void
    {
        $registration = $this->registration($this->user());
        $this->examine($registration);
        foreach ([route('pasien.riwayat.index'), route('pasien.riwayat.show', $registration->id)] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        foreach (['admin', 'dokter'] as $role) {
            $this->actingAs($this->user($role));
            $this->get(route('pasien.riwayat.index'))->assertForbidden();
            $this->get(route('pasien.riwayat.show', $registration->id))->assertForbidden();
        }
    }

    public function test_history_pagination_keeps_newest_registrations_first(): void
    {
        $patient = $this->user();
        $registration = $this->registration($patient);
        for ($i = 0; $i < 15; $i++) {
            $registration->replicate()->save();
        }
        $response = $this->actingAs($patient)->get(route('pasien.riwayat.index'));
        $response->assertOk();
        $this->assertSame(16, $response->viewData('pendaftarans')->total());
        $this->assertCount(15, $response->viewData('pendaftarans'));
        $response = $this->get(route('pasien.riwayat.index', ['page' => 2]));
        $response->assertOk();
        $this->assertSame([$registration->id], $response->viewData('pendaftarans')->pluck('id')->all());
    }

    public function test_registration_rejects_missing_past_and_wrong_weekday_dates_and_saves_a_valid_visit(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 17)->startOfDay());
        $patient = $this->user();
        $seed = $this->registration($patient);
        $data = ['id_poli' => $seed->jadwalPeriksa->dokter->id_poli, 'id_jadwal' => $seed->id_jadwal, 'keluhan' => 'Batuk'];
        $seed->delete();
        $this->actingAs($patient);
        foreach ([
            [[], 'Tanggal kunjungan wajib diisi.'],
            [['tanggal_kunjungan' => '2026-12-14'], 'Tanggal kunjungan tidak boleh sebelum hari ini.'],
            [['tanggal_kunjungan' => '2026-12-22'], 'Tanggal kunjungan harus sesuai hari praktik dokter: Senin.'],
            [['tanggal_kunjungan' => 'not-a-date'], 'Tanggal kunjungan tidak valid.'],
        ] as [$input, $message]) {
            $this->from(route('pasien.daftar'))->post(route('pasien.daftar.submit'), $data + $input)
                ->assertRedirect(route('pasien.daftar'))->assertSessionHasErrors(['tanggal_kunjungan' => $message]);
            $this->assertDatabaseCount('daftar_poli', 0);
        }
        $this->post(route('pasien.daftar.submit'), $data + ['tanggal_kunjungan' => '2026-12-21'])
            ->assertSessionHasNoErrors()->assertSessionHas('message');
        $this->assertDatabaseHas('daftar_poli', ['id_pasien' => $patient->id]);
        $this->assertSame('2026-12-21', DaftarPoli::firstOrFail()->tanggal_kunjungan->toDateString());
        $this->get(route('pasien.riwayat.index'))->assertOk()->assertSee('21/12/2026')->assertSee('Belum Diperiksa');
    }
}
