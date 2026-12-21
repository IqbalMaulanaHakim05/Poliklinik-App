<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PatientHistoryProtectionTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['nama' => ucfirst($role), 'email' => fake()->unique()->safeEmail(), 'password' => 'password123', 'role' => $role]);
    }

    private function history(bool $examined = true): array
    {
        $poli = Poli::create(['nama_poli' => 'Poli Umum']);
        $doctor = $this->user('dokter');
        $doctor->update(['id_poli' => $poli->id]);
        $patient = $this->user('pasien');
        $schedule = JadwalPeriksa::create(['id_dokter' => $doctor->id, 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '12:00']);
        $registration = DaftarPoli::create(['id_pasien' => $patient->id, 'id_jadwal' => $schedule->id, 'tanggal_kunjungan' => '2026-12-21', 'keluhan' => 'Demam', 'no_antrian' => 1]);
        $medicine = Obat::create(['nama_obat' => 'Paracetamol', 'harga' => 5000, 'stok' => 10]);
        $examination = null;
        if ($examined) {
            $examination = Periksa::create(['id_daftar_poli' => $registration->id, 'tgl_periksa' => '2026-12-21 09:00:00', 'catatan' => 'Istirahat cukup', 'biaya_periksa' => 155000]);
            DetailPeriksa::create(['id_periksa' => $examination->id, 'id_obat' => $medicine->id, 'jumlah' => 1, 'harga_satuan' => 5000]);
        }

        return compact('poli', 'doctor', 'patient', 'schedule', 'registration', 'medicine', 'examination');
    }

    public function test_deleting_linked_master_records_is_rejected_and_patient_can_still_read_the_history(): void
    {
        $data = $this->history();
        $this->actingAs($this->user('admin'));
        foreach ([
            ['polis', $data['poli'], 'Poli masih digunakan oleh dokter dan tidak dapat dihapus. Riwayat pasien tetap tersimpan.'],
            ['dokter', $data['doctor'], 'Dokter masih memiliki jadwal dan tidak dapat dihapus. Riwayat pasien tetap tersimpan.'],
            ['pasien', $data['patient'], 'Pasien sudah memiliki pendaftaran dan tidak dapat dihapus. Riwayat pasien tetap tersimpan.'],
        ] as [$resource, $record, $message]) {
            $this->delete(route($resource.'.destroy', $record))->assertRedirect(route($resource.'.index'))->assertSessionHas('error', $message);
            $this->assertDatabaseHas($record->getTable(), ['id' => $record->id]);
        }
        $this->from(route('obat.index'))->delete(route('obat.destroy', $data['medicine']))->assertSessionHas('error');
        $this->actingAs($data['doctor'])->delete(route('jadwal-periksa.destroy', $data['schedule']))
            ->assertRedirect(route('jadwal-periksa.index'))
            ->assertSessionHas('error', 'Jadwal sudah digunakan untuk pendaftaran dan tidak dapat dihapus. Riwayat pasien tetap tersimpan.');

        $this->assertDatabaseHas('daftar_poli', ['id' => $data['registration']->id]);
        $this->assertDatabaseHas('periksa', ['id' => $data['examination']->id, 'biaya_periksa' => 155000]);
        $this->assertDatabaseHas('detail_periksa', ['id_periksa' => $data['examination']->id, 'id_obat' => $data['medicine']->id]);
        $this->actingAs($data['patient'])->get(route('pasien.riwayat.show', $data['registration']))
            ->assertOk()->assertSee('Istirahat cukup')->assertSee('Paracetamol')->assertSee('Rp 155.000');
    }

    public function test_pending_registrations_are_also_preserved_when_deletion_is_requested(): void
    {
        $data = $this->history(false);
        $this->actingAs($this->user('admin'))->delete(route('pasien.destroy', $data['patient']))->assertSessionHas('error');
        $this->delete(route('dokter.destroy', $data['doctor']))->assertSessionHas('error');
        $this->delete(route('polis.destroy', $data['poli']))->assertSessionHas('error');
        $this->actingAs($data['doctor'])->delete(route('jadwal-periksa.destroy', $data['schedule']))->assertSessionHas('error');
        $this->assertDatabaseHas('daftar_poli', ['id' => $data['registration']->id]);
        $this->actingAs($data['patient'])->get(route('pasien.riwayat.index'))->assertOk()->assertSee('Belum Diperiksa');
    }

    public function test_database_foreign_keys_block_cascading_deletes_even_without_controllers(): void
    {
        $data = $this->history();
        foreach (['poli', 'doctor', 'patient', 'schedule', 'registration', 'examination', 'medicine'] as $key) {
            $record = $data[$key];
            $blocked = false;
            try {
                DB::table($record->getTable())->where('id', $record->id)->delete();
            } catch (QueryException $exception) {
                $this->assertContains((string) $exception->getCode(), ['23000', '23503']);
                $blocked = true;
            }
            $this->assertTrue($blocked, 'Deletion must be restricted for '.$key);
            $this->assertDatabaseHas($record->getTable(), ['id' => $record->id]);
        }
        $this->assertDatabaseCount('detail_periksa', 1);
    }

    public function test_unused_master_records_and_empty_schedules_can_still_be_deleted(): void
    {
        $admin = $this->user('admin');
        $poli = Poli::create(['nama_poli' => 'Poli Kosong']);
        $doctor = $this->user('dokter');
        $patient = $this->user('pasien');
        $this->actingAs($admin)->delete(route('polis.destroy', $poli))->assertSessionHas('success');
        $this->delete(route('dokter.destroy', $doctor))->assertSessionHas('success');
        $this->delete(route('pasien.destroy', $patient))->assertSessionHas('success');
        $this->assertDatabaseMissing('poli', ['id' => $poli->id]);
        $this->assertDatabaseMissing('users', ['id' => $doctor->id]);
        $this->assertDatabaseMissing('users', ['id' => $patient->id]);

        $owner = $this->user('dokter');
        $schedule = JadwalPeriksa::create(['id_dokter' => $owner->id, 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '12:00']);
        $this->actingAs($owner)->delete(route('jadwal-periksa.destroy', $schedule))->assertSessionHas('success');
        $this->assertDatabaseMissing('jadwal_periksa', ['id' => $schedule->id]);
    }
}
