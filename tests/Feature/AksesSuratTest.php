<?php

namespace Tests\Feature;

use App\Models\Surat;
use App\Models\SuratPenandatangan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MembuatSurat;
use Tests\TestCase;

/**
 * Siapa yang boleh melihat, mengunduh, dan mengubah surat lewat preview, download, dan API.
 */
class AksesSuratTest extends TestCase
{
    use MembuatSurat, RefreshDatabase;

    // Sesuaikan bila method atau URL di routes/api.php berbeda.
    private const API_SURAT = '/api/pegawai/surat/';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    // ------------------------------------------------ Pegawai: preview

    public function test_pegawai_lain_tidak_bisa_melihat_preview_surat(): void
    {
        $pemilik = $this->buatPegawai('A');
        $lain = $this->buatPegawai('B');
        $surat = Surat::factory()->create(['user_id' => $pemilik->id]);

        $this->actingAs($lain)->get(route('pegawai.surat.preview', $surat->id))->assertForbidden();
    }

    public function test_pemilik_bisa_melihat_preview_suratnya(): void
    {
        $pemilik = $this->buatPegawai('A');
        $surat = Surat::factory()->create(['user_id' => $pemilik->id]);

        $this->actingAs($pemilik)->get(route('pegawai.surat.preview', $surat->id))->assertOk();
    }

    public function test_penerima_disposisi_bisa_melihat_preview_surat_masuk(): void
    {
        $penerima = $this->buatPegawai('A');
        $surat = Surat::factory()->masuk()->create([
            'disposisi_user_id' => $penerima->id,
            'status' => 'dikirim',
        ]);

        $this->actingAs($penerima)->get(route('pegawai.surat.preview', $surat->id))->assertOk();
    }

    // ------------------------------------------------ Pegawai: download

    /** PDF dipalsukan supaya tes tidak merender dompdf. */
    private function tiruPdf(string $namaBerkas): void
    {
        Pdf::shouldReceive('loadView')->once()->with('pegawai.surat.pdf_surat', \Mockery::any())->andReturnSelf();
        Pdf::shouldReceive('setPaper')->once()->with('A4', 'portrait')->andReturnSelf();
        Pdf::shouldReceive('download')->once()->with($namaBerkas)->andReturn(response('PDF'));
    }

    public function test_pegawai_lain_tidak_bisa_mengunduh_surat(): void
    {
        $pemilik = $this->buatPegawai('A');
        $lain = $this->buatPegawai('B');
        $surat = Surat::factory()->create(['user_id' => $pemilik->id]);

        Pdf::shouldReceive('loadView')->never();

        $this->actingAs($lain)->get(route('pegawai.surat.download', $surat->id))->assertForbidden();
    }

    public function test_nama_berkas_unduhan_memakai_nomor_surat_bila_ada(): void
    {
        $pemilik = $this->buatPegawai('A');
        $surat = Surat::factory()->create([
            'user_id' => $pemilik->id,
            'nomor_surat' => '500.15.6.1/0001/N.08/09/2026',
        ]);

        $this->tiruPdf('surat_500.15.6.1-0001-N.08-09-2026.pdf');

        $this->actingAs($pemilik)->get(route('pegawai.surat.download', $surat->id))->assertOk();
    }

    public function test_nama_berkas_unduhan_memakai_judul_bila_belum_bernomor(): void
    {
        $pemilik = $this->buatPegawai('A');
        $surat = Surat::factory()->create([
            'user_id' => $pemilik->id,
            'judul' => 'Undangan Rapat Koordinasi',
        ]);

        $this->tiruPdf('surat_undangan-rapat-koordinasi.pdf');

        $this->actingAs($pemilik)->get(route('pegawai.surat.download', $surat->id))->assertOk();
    }

    // ------------------------------------------------ Pimpinan: download

    private function suratBerkas(int $pembuatId, array $override = []): Surat
    {
        Storage::fake('public');
        Storage::disk('public')->put('surat_files/contoh.pdf', "%PDF-1.4\n%%EOF\n");

        return Surat::factory()->create(array_merge([
            'user_id' => $pembuatId,
            'status' => 'disetujui',
            'file_path' => 'surat_files/contoh.pdf',
        ], $override));
    }

    public function test_pimpinan_tak_terkait_tidak_bisa_mengunduh_surat(): void
    {
        $pegawai = $this->buatPegawai();
        $orangLuar = $this->buatPimpinan('Pengawasan');
        $surat = $this->suratBerkas($pegawai->id);

        $this->actingAs($orangLuar)->get(route('pimpinan.surat.download', $surat->id))->assertForbidden();
    }

    public function test_pimpinan_penerima_disposisi_bisa_mengunduh_surat(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $surat = $this->suratBerkas($pegawai->id, ['disposisi_user_id' => $p1->id]);

        $this->actingAs($p1)->get(route('pimpinan.surat.download', $surat->id))->assertOk();
    }

    public function test_pimpinan_penandatangan_bisa_mengunduh_surat(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $surat = $this->suratBerkas($pegawai->id);
        SuratPenandatangan::create([
            'surat_id' => $surat->id, 'user_id' => $p1->id, 'peran' => 'pimpinan', 'urutan' => 1,
            'jabatan' => $p1->position, 'nama' => $p1->name, 'status' => 'ditandatangani',
        ]);

        $this->actingAs($p1)->get(route('pimpinan.surat.download', $surat->id))->assertOk();
    }

    public function test_pimpinan_pembuat_bisa_mengunduh_suratnya_sendiri(): void
    {
        $p1 = $this->buatPimpinan('Perencanaan');
        $surat = $this->suratBerkas($p1->id);

        $this->actingAs($p1)->get(route('pimpinan.surat.download', $surat->id))->assertOk();
    }

    // ------------------------------------------------ API updateApi

    public function test_api_tanpa_token_ditolak_401(): void
    {
        $pemilik = $this->buatPegawai();
        $surat = Surat::factory()->create(['user_id' => $pemilik->id]);

        $this->putJson(self::API_SURAT.$surat->id, ['tujuan' => 'x'])->assertUnauthorized();
    }

    public function test_api_pemilik_bisa_mengubah_tujuan_dan_isi(): void
    {
        $pemilik = $this->buatPegawai();
        $surat = Surat::factory()->create(['user_id' => $pemilik->id]);
        Sanctum::actingAs($pemilik);

        $this->putJson(self::API_SURAT.$surat->id, ['tujuan' => 'Kepala Bidang', 'isi' => '<p>Isi baru</p>'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('Kepala Bidang', $surat->fresh()->tujuan);
    }

    public function test_api_bukan_pemilik_ditolak_403(): void
    {
        $pemilik = $this->buatPegawai('A');
        $lain = $this->buatPegawai('B');
        $surat = Surat::factory()->create(['user_id' => $pemilik->id, 'tujuan' => 'Asli']);
        Sanctum::actingAs($lain);

        $this->putJson(self::API_SURAT.$surat->id, ['tujuan' => 'Diubah'])->assertForbidden();

        $this->assertSame('Asli', $surat->fresh()->tujuan);
    }

    public function test_api_membersihkan_tag_script_dari_isi(): void
    {
        $pemilik = $this->buatPegawai();
        $surat = Surat::factory()->create(['user_id' => $pemilik->id]);
        Sanctum::actingAs($pemilik);

        $this->putJson(self::API_SURAT.$surat->id, ['isi' => '<p>Halo</p><script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script', $surat->fresh()->isi);
    }

    public function test_api_menolak_input_terlalu_panjang(): void
    {
        $pemilik = $this->buatPegawai();
        $surat = Surat::factory()->create(['user_id' => $pemilik->id]);
        Sanctum::actingAs($pemilik);

        $this->putJson(self::API_SURAT.$surat->id, ['tujuan' => str_repeat('a', 501)])->assertStatus(422);
        $this->putJson(self::API_SURAT.$surat->id, ['isi' => str_repeat('a', 50001)])->assertStatus(422);
    }

    public static function statusTerkunci(): array
    {
        return [['menunggu'], ['disetujui']];
    }

    #[DataProvider('statusTerkunci')]
    public function test_api_tidak_bisa_mengubah_surat_yang_terkunci(string $status): void
    {
        $pemilik = $this->buatPegawai();
        $surat = Surat::factory()->create(['user_id' => $pemilik->id, 'status' => $status, 'tujuan' => 'Asli']);
        Sanctum::actingAs($pemilik);

        $this->putJson(self::API_SURAT.$surat->id, ['tujuan' => 'Diubah']);

        $this->assertSame('Asli', $surat->fresh()->tujuan);
    }
}
