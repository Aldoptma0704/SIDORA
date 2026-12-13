<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SuratController as AdminSuratController;
use App\Models\Surat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MembuatSurat;
use Tests\TestCase;

/**
 * S-11 sampai S-13: penomoran surat resmi.
 *
 * Penting: generateNomor() TIDAK menaikkan nomor sendiri. Admin mengirim
 * kode_klasifikasi, nomor_urut, kode_unit, bulan, tahun. Nomor urut yang
 * disarankan datang dari getNextNomorUrut().
 */
class PenomoranSuratTest extends TestCase
{
    use RefreshDatabase, MembuatSurat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function paramNomor(array $override = []): array
    {
        return array_merge([
            'kode_klasifikasi' => '500.15.6.1',
            'nomor_urut'       => '1',
            'kode_unit'        => 'N.08',
            'bulan'            => '9',
            'tahun'            => 2026,
        ], $override);
    }

    public function test_generate_nomor_menyusun_format_resmi_dengan_padding(): void
    {
        $admin = $this->buatAdmin();
        $surat = Surat::factory()->disetujui()->create();

        $this->actingAs($admin)
            ->post(route('admin.surat.generate-nomor', $surat->id), $this->paramNomor())
            ->assertSessionHas('success');

        $this->assertSame('500.15.6.1/0001/N.08/09/2026', $surat->fresh()->nomor_surat);
    }

    public function test_generate_nomor_menerima_nomor_urut_dengan_nol_di_depan(): void
    {
        $admin = $this->buatAdmin();
        $surat = Surat::factory()->disetujui()->create();

        $this->actingAs($admin)->post(
            route('admin.surat.generate-nomor', $surat->id),
            $this->paramNomor(['nomor_urut' => '0042', 'bulan' => '12'])
        );

        $this->assertSame('500.15.6.1/0042/N.08/12/2026', $surat->fresh()->nomor_surat);
    }

    public static function inputNomorTidakValid(): array
    {
        return [
            'nomor urut nol'             => [['nomor_urut' => '0'], 'nomor_urut'],
            'nomor urut bukan angka'     => [['nomor_urut' => 'abc'], 'nomor_urut'],
            'nomor urut 7 digit'         => [['nomor_urut' => '1234567'], 'nomor_urut'],
            'bulan 13'                   => [['bulan' => '13'], 'bulan'],
            'bulan nol'                  => [['bulan' => '0'], 'bulan'],
            'bulan bukan angka'          => [['bulan' => 'sepuluh'], 'bulan'],
            'tahun terlalu kecil'        => [['tahun' => 1999], 'tahun'],
            'tahun terlalu besar'        => [['tahun' => 2101], 'tahun'],
            'kode klasifikasi berspasi'  => [['kode_klasifikasi' => '500 15'], 'kode_klasifikasi'],
            'kode klasifikasi berisi tag' => [['kode_klasifikasi' => '<b>1</b>'], 'kode_klasifikasi'],
            'kode unit kosong'           => [['kode_unit' => ''], 'kode_unit'],
        ];
    }

    #[DataProvider('inputNomorTidakValid')]
    public function test_input_nomor_tidak_valid_ditolak(array $override, string $fieldError): void
    {
        $admin = $this->buatAdmin();
        $surat = Surat::factory()->disetujui()->create();

        $this->actingAs($admin)
            ->post(route('admin.surat.generate-nomor', $surat->id), $this->paramNomor($override))
            ->assertSessionHasErrors($fieldError);

        $this->assertNull($surat->fresh()->nomor_surat);
    }

    public function test_generate_nomor_untuk_surat_yang_tidak_ada_mengembalikan_404(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->post(route('admin.surat.generate-nomor', 99999), $this->paramNomor())
            ->assertNotFound();
    }

    public function test_nomor_urut_berikutnya_dimulai_dari_0001_bila_belum_ada_nomor(): void
    {
        $this->assertSame('0001', AdminSuratController::getNextNomorUrut(2026));
    }

    public function test_nomor_urut_berikutnya_adalah_nomor_tertinggi_ditambah_satu(): void
    {
        Surat::factory()->create(['nomor_surat' => '500.15.6.1/0003/N.08/01/2026', 'created_at' => '2026-01-15 10:00:00']);
        Surat::factory()->create(['nomor_surat' => '500.15.6.1/0007/N.08/03/2026', 'created_at' => '2026-03-15 10:00:00']);
        Surat::factory()->create(['nomor_surat' => '500.15.6.1/0005/N.08/02/2026', 'created_at' => '2026-02-15 10:00:00']);

        $this->assertSame('0008', AdminSuratController::getNextNomorUrut(2026));
    }

    public function test_nomor_urut_kembali_ke_0001_di_tahun_baru(): void
    {
        Surat::factory()->create(['nomor_surat' => '000/0099/X/06/2025', 'created_at' => '2025-06-01 08:00:00']);

        $this->assertSame('0001', AdminSuratController::getNextNomorUrut(2026));
    }

    public function test_nomor_tahun_lalu_tidak_memengaruhi_nomor_tahun_ini(): void
    {
        Surat::factory()->create(['nomor_surat' => '000/0099/X/06/2025', 'created_at' => '2025-06-01 08:00:00']);
        Surat::factory()->create(['nomor_surat' => '000/0002/X/01/2026', 'created_at' => '2026-01-10 08:00:00']);

        $this->assertSame('0003', AdminSuratController::getNextNomorUrut(2026));
    }

    public function test_nomor_dengan_format_aneh_dan_nomor_kosong_diabaikan(): void
    {
        Surat::factory()->create(['nomor_surat' => 'abc/xyz/def', 'created_at' => '2026-01-10 08:00:00']);
        Surat::factory()->create(['nomor_surat' => '', 'created_at' => '2026-01-11 08:00:00']);
        Surat::factory()->create(['nomor_surat' => '000/0004/X/01/2026', 'created_at' => '2026-01-12 08:00:00']);

        $this->assertSame('0005', AdminSuratController::getNextNomorUrut(2026));
    }

    public function test_nomor_urut_berikutnya_memakai_padding_4_digit(): void
    {
        Surat::factory()->create(['nomor_surat' => '000/0099/X/01/2026', 'created_at' => '2026-01-10 08:00:00']);

        $this->assertSame('0100', AdminSuratController::getNextNomorUrut(2026));
    }
}