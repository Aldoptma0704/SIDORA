<?php

namespace Tests\Feature;

use App\Models\Surat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatSurat;
use Tests\TestCase;

/**
 * S-21 sampai S-22: admin mencatat dan mendisposisikan surat masuk.
 */
class SuratMasukAdminTest extends TestCase
{
    use RefreshDatabase, MembuatSurat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function dataMasuk(array $override = []): array
    {
        return array_merge([
            'judul'         => 'Undangan Rapat Koordinasi',
            'nama_instansi' => 'Dinas Pendidikan',
            'file_surat'    => UploadedFile::fake()->create('undangan.pdf', 100, 'application/pdf'),
        ], $override);
    }

    public function test_surat_masuk_dengan_penerima_langsung_berstatus_dikirim(): void
    {
        $admin = $this->buatAdmin();
        $pegawai = $this->buatPegawai();

        $this->actingAs($admin)
            ->post(route('admin.surat.masuk.store'), $this->dataMasuk(['pegawai_id' => $pegawai->id]))
            ->assertRedirect(route('admin.surat.masuk'));

        $surat = Surat::latest('id')->first();
        $this->assertSame('masuk', $surat->jenis);
        $this->assertSame('dikirim', $surat->status);
        $this->assertEquals($pegawai->id, $surat->disposisi_user_id);
        $this->assertEquals($admin->id, $surat->user_id);
        Storage::disk('public')->assertExists($surat->file_path);
    }

    public function test_surat_masuk_tanpa_penerima_berstatus_draft(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post(route('admin.surat.masuk.store'), $this->dataMasuk());

        $surat = Surat::latest('id')->first();
        $this->assertNotNull($surat);
        $this->assertSame('draft', $surat->status);
        $this->assertNull($surat->disposisi_user_id);
    }

    public function test_draft_surat_masuk_bisa_dikirim_ke_pegawai(): void
    {
        $admin = $this->buatAdmin();
        $pegawai = $this->buatPegawai();
        $surat = Surat::factory()->masuk()->create(['user_id' => $admin->id]);

        $this->actingAs($admin)
            ->post(route('admin.surat.masuk.kirim', $surat->id), ['pegawai_id' => $pegawai->id])
            ->assertRedirect(route('admin.surat.masuk'));

        $surat->refresh();
        $this->assertSame('dikirim', $surat->status);
        $this->assertEquals($pegawai->id, $surat->disposisi_user_id);
    }

    public function test_kirim_mewajibkan_penerima_yang_ada(): void
    {
        $admin = $this->buatAdmin();
        $surat = Surat::factory()->masuk()->create(['user_id' => $admin->id]);

        $this->actingAs($admin)
            ->post(route('admin.surat.masuk.kirim', $surat->id), ['pegawai_id' => 99999])
            ->assertSessionHasErrors('pegawai_id');
    }

    public function test_kirim_hanya_untuk_surat_masuk(): void
    {
        $admin = $this->buatAdmin();
        $pegawai = $this->buatPegawai();
        $keluar = Surat::factory()->create(['jenis' => 'keluar']);

        $this->actingAs($admin)
            ->post(route('admin.surat.masuk.kirim', $keluar->id), ['pegawai_id' => $pegawai->id])
            ->assertNotFound();
    }

    public function test_berkas_selain_pdf_atau_gambar_ditolak(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->post(route('admin.surat.masuk.store'), $this->dataMasuk([
                'file_surat' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream'),
            ]))
            ->assertSessionHasErrors('file_surat');

        $this->assertDatabaseCount('surats', 0);
    }

    public function test_berkas_lebih_dari_10mb_ditolak(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->post(route('admin.surat.masuk.store'), $this->dataMasuk([
                'file_surat' => UploadedFile::fake()->create('besar.pdf', 10241, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('file_surat');
    }

    public function test_berkas_wajib_diisi(): void
    {
        $admin = $this->buatAdmin();
        $data = $this->dataMasuk();
        unset($data['file_surat']);

        $this->actingAs($admin)
            ->post(route('admin.surat.masuk.store'), $data)
            ->assertSessionHasErrors('file_surat');
    }

    public function test_sifat_di_luar_daftar_ditolak(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->post(route('admin.surat.masuk.store'), $this->dataMasuk(['sifat' => 'Super Penting']))
            ->assertSessionHasErrors('sifat');
    }

    public function test_hapus_surat_masuk_menghapus_berkasnya(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post(route('admin.surat.masuk.store'), $this->dataMasuk());
        $surat = Surat::latest('id')->first();
        Storage::disk('public')->assertExists($surat->file_path);

        $this->actingAs($admin)->delete(route('admin.surat.masuk.destroy', $surat->id));

        $this->assertDatabaseMissing('surats', ['id' => $surat->id]);
        Storage::disk('public')->assertMissing($surat->file_path);
    }
}