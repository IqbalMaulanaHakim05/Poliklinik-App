<?php

namespace Tests\Feature;

use App\Models\Obat;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExportMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $attributes = []): User
    {
        return User::create(array_merge(['nama' => ucfirst($role), 'email' => fake()->unique()->safeEmail(), 'password' => 'password123', 'role' => $role], $attributes));
    }

    public function test_admin_can_download_real_excel_and_pdf_files_for_all_three_datasets(): void
    {
        $poli = Poli::create(['nama_poli' => 'Poli Umum']);
        $this->user('dokter', ['nama' => 'Dokter Uji', 'id_poli' => $poli->id, 'no_hp' => '081234567890', 'no_ktp' => '0012345678901234']);
        $this->user('pasien', ['nama' => 'Pasien Uji']);
        Obat::create(['nama_obat' => 'Paracetamol', 'kemasan' => 'Strip', 'stok' => 25, 'harga' => 5000]);
        $this->actingAs($this->user('admin'));

        foreach (['dokter' => 'Dokter Uji', 'pasien' => 'Pasien Uji', 'obat' => 'Paracetamol'] as $dataset => $name) {
            $excel = $this->get(route('admin.export', ['dataset' => $dataset, 'format' => 'excel']));
            $excel->assertOk()->assertDownload('data-'.$dataset.'.xlsx');
            $workbook = IOFactory::load($excel->baseResponse->getFile()->getPathname());
            $sheet = $workbook->getActiveSheet();
            $this->assertSame($name, $sheet->getCell('A2')->getValue());
            $this->assertSame(2, $sheet->getHighestRow());
            if ($dataset === 'dokter') {
                $this->assertSame('0012345678901234', $sheet->getCell('C2')->getValue());
                $this->assertSame('081234567890', $sheet->getCell('D2')->getValue());
                $this->assertSame('Poli Umum', $sheet->getCell('F2')->getValue());
            }
            if ($dataset === 'obat') {
                $this->assertSame('Stok', $sheet->getCell('C1')->getValue());
                $this->assertSame(25, $sheet->getCell('C2')->getValue());
                $this->assertSame(5000, $sheet->getCell('D2')->getValue());
            }
            $workbook->disconnectWorksheets();
            $pdf = $this->get(route('admin.export', ['dataset' => $dataset, 'format' => 'pdf']));
            $pdf->assertOk()->assertDownload('data-'.$dataset.'.pdf')->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
            $this->assertGreaterThan(1000, strlen($pdf->getContent()));
        }
    }

    public function test_export_requires_admin_and_rejects_unknown_datasets_or_formats(): void
    {
        foreach (['dokter', 'pasien', 'obat'] as $dataset) {
            foreach (['excel', 'pdf'] as $format) {
                $this->get(route('admin.export', compact('dataset', 'format')))->assertRedirect(route('login'));
            }
        }
        foreach (['pasien', 'dokter'] as $role) {
            $this->actingAs($this->user($role));
            foreach (['dokter', 'pasien', 'obat'] as $dataset) {
                foreach (['excel', 'pdf'] as $format) {
                    $this->get(route('admin.export', compact('dataset', 'format')))->assertForbidden();
                }
            }
        }
        $this->actingAs($this->user('admin'))->get('/admin/export/users/excel')->assertNotFound();
        $this->get('/admin/export/obat/csv')->assertNotFound();
    }

    public function test_empty_exports_work_and_formula_like_names_remain_text(): void
    {
        $this->actingAs($this->user('admin'));
        $response = $this->get(route('admin.export', ['dataset' => 'obat', 'format' => 'excel']));
        $response->assertOk();
        $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
        $this->assertSame(1, $book->getActiveSheet()->getHighestRow());
        $book->disconnectWorksheets();
        $this->get(route('admin.export', ['dataset' => 'obat', 'format' => 'pdf']))->assertOk();

        Obat::create(['nama_obat' => '=1+1', 'stok' => 0, 'harga' => 0]);
        $response = $this->get(route('admin.export', ['dataset' => 'obat', 'format' => 'excel']));
        $response->assertOk();
        $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
        $this->assertSame('=1+1', $book->getActiveSheet()->getCell('A2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $book->getActiveSheet()->getCell('A2')->getDataType());
        $this->assertSame(0, $book->getActiveSheet()->getCell('C2')->getValue());
        $book->disconnectWorksheets();
    }
}
