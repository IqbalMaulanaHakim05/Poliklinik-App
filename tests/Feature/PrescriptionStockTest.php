<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrescriptionStockTest extends TestCase
{
    use RefreshDatabase;

    private function registration(): DaftarPoli
    {
        $doctor = User::create(['nama' => 'Dokter', 'email' => 'doctor@example.test', 'password' => 'password123', 'role' => 'dokter']);
        $patient = User::create(['nama' => 'Pasien', 'email' => 'patient@example.test', 'password' => 'password123', 'role' => 'pasien']);
        $schedule = JadwalPeriksa::create(['id_dokter' => $doctor->id, 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '12:00']);
        $registration = DaftarPoli::create(['id_pasien' => $patient->id, 'id_jadwal' => $schedule->id, 'keluhan' => 'Demam', 'no_antrian' => 1]);
        $this->actingAs($doctor);

        return $registration;
    }

    public function test_prescription_reduces_stock_by_quantity_and_cannot_be_submitted_twice(): void
    {
        $registration = $this->registration();
        $medicine = Obat::create(['nama_obat' => 'Paracetamol', 'harga' => 5000, 'stok' => 10]);
        $data = ['id_daftar_poli' => $registration->id, 'obat_ids' => [$medicine->id], 'jumlah_obat' => [$medicine->id => 3], 'biaya_periksa' => 1];
        $this->post(route('periksa-pasien.store'), $data)->assertRedirect(route('periksa-pasien.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('obat', ['id' => $medicine->id, 'stok' => 7]);
        $this->assertDatabaseHas('detail_periksa', ['id_obat' => $medicine->id, 'jumlah' => 3, 'harga_satuan' => 5000]);
        $this->assertDatabaseHas('periksa', ['id_daftar_poli' => $registration->id, 'biaya_periksa' => 165000]);
        $this->post(route('periksa-pasien.store'), $data)->assertSessionHasErrors('id_daftar_poli');
        $this->get(route('periksa-pasien.create', $registration->id))->assertRedirect(route('periksa-pasien.index'));
        $this->assertDatabaseCount('periksa', 1);
        $this->assertSame(7, $medicine->fresh()->stok);

        $medicine->update(['harga' => 9000]);
        $this->actingAs($registration->pasien)->get(route('pasien.riwayat.show', $registration->id))
            ->assertOk()->assertSee('Rp 5.000')->assertSee('Rp 15.000')->assertSee('Rp 165.000')->assertDontSee('Rp 9.000');
    }

    public function test_invalid_quantities_insufficient_stock_and_invalid_medicines_do_not_save_or_reduce_stock(): void
    {
        $registration = $this->registration();
        $medicine = Obat::create(['nama_obat' => 'Obat A', 'harga' => 5000, 'stok' => 2]);
        $second = Obat::create(['nama_obat' => 'Obat B', 'harga' => 10000, 'stok' => 1]);
        $data = ['id_daftar_poli' => $registration->id, 'obat_ids' => [$medicine->id, $second->id]];
        foreach ([0, -1, 1.5, 1000001] as $quantity) {
            $this->post(route('periksa-pasien.store'), $data + ['jumlah_obat' => [$medicine->id => $quantity, $second->id => 1]])
                ->assertSessionHasErrors('jumlah_obat.'.$medicine->id);
        }
        $this->post(route('periksa-pasien.store'), $data)->assertSessionHasErrors('jumlah_obat.'.$medicine->id);
        $this->post(route('periksa-pasien.store'), $data + ['jumlah_obat' => [$medicine->id => 1, $second->id => 2]])
            ->assertSessionHasErrors('jumlah_obat.'.$second->id);
        $this->post(route('periksa-pasien.store'), ['id_daftar_poli' => $registration->id, 'obat_ids' => [999999]])->assertSessionHasErrors('obat_ids.0');
        $this->post(route('periksa-pasien.store'), ['id_daftar_poli' => $registration->id, 'obat_ids' => [$medicine->id, $medicine->id]])->assertSessionHasErrors('obat_ids.0');
        $this->assertDatabaseCount('periksa', 0);
        $this->assertDatabaseCount('detail_periksa', 0);
        $this->assertSame(2, $medicine->fresh()->stok);
        $this->assertSame(1, $second->fresh()->stok);
    }

    public function test_examination_without_medicine_has_only_service_cost_and_used_medicine_cannot_be_deleted(): void
    {
        $registration = $this->registration();
        $this->post(route('periksa-pasien.store'), ['id_daftar_poli' => $registration->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('periksa', ['biaya_periksa' => 150000]);
        $this->assertDatabaseCount('detail_periksa', 0);

        $medicine = Obat::create(['nama_obat' => 'Obat Riwayat', 'harga' => 5000, 'stok' => 1]);
        Periksa::firstOrFail()->detailPeriksas()->create(['id_obat' => $medicine->id, 'jumlah' => 1, 'harga_satuan' => 5000]);
        $admin = User::create(['nama' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password123', 'role' => 'admin']);
        $this->actingAs($admin)->from(route('obat.index'))->delete(route('obat.destroy', $medicine))->assertSessionHas('error');
        $this->assertDatabaseHas('obat', ['id' => $medicine->id]);
        $this->post(route('obat.store'), ['nama_obat' => 'Stok Salah', 'harga' => 1, 'stok' => -1])->assertSessionHasErrors('stok');
    }
}
