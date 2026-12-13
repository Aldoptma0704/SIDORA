<?php

namespace Tests\Feature;

use App\Models\Surat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatSurat;
use Tests\TestCase;

class PembuatanSuratTest extends TestCase
{
    use RefreshDatabase, MembuatSurat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_pegawai_membuat_draft_surat(): void
    {
        $pegawai = $this->buatPegawai();

        $this->actingAs($pegawai)
            ->post(route('pegawai.surat.store'), $this->dataSuratValid())
            ->assertRedirect(route('pegawai.surat.index'));

        $surat = Surat::latest('id')->first();
        $this->assertSame('draft', $surat->status);
        $this->assertEquals($pegawai->id, $surat->user_id);
        $this->assertSame('Undangan Rapat Koordinasi', $surat->judul);
    }

    public function test_penandatangan_pembuat_otomatis_ditandatangani_dan_pimpinan_menunggu(): void
    {
        $pegawai = $this->buatPegawai();
        $pimpinan = $this->buatPimpinan('Perencanaan');

        $this->actingAs($pegawai)->post(route('pegawai.surat.store'), $this->dataSuratValid([
            'penandatangan' => [
                ['peran' => 'pembuat', 'urutan' => 1, 'jabatan' => 'Staf Umum', 'nama' => $pegawai->name, 'nip' => '111'],
                ['peran' => 'pimpinan', 'user_id' => $pimpinan->id, 'urutan' => 2,
                 'jabatan' => $pimpinan->position, 'nama' => $pimpinan->name, 'nip' => '222'],
            ],
        ]));

        $surat = Surat::latest('id')->first();

        $this->assertDatabaseHas('surat_penandatangan', [
            'surat_id' => $surat->id, 'peran' => 'pembuat', 'status' => 'ditandatangani', 'user_id' => $pegawai->id,
        ]);
        $this->assertDatabaseHas('surat_penandatangan', [
            'surat_id' => $surat->id, 'peran' => 'pimpinan', 'status' => 'menunggu', 'user_id' => $pimpinan->id,
        ]);
    }

    public function test_status_dan_nomor_surat_dari_input_pengguna_diabaikan(): void
    {
        $pegawai = $this->buatPegawai();

        $this->actingAs($pegawai)->post(route('pegawai.surat.store'), $this->dataSuratValid([
            'status'      => 'disetujui',
            'nomor_surat' => '000/0001/PALSU/01/2026',
        ]));

        $surat = Surat::latest('id')->first();
        $this->assertSame('draft', $surat->status);
        $this->assertNull($surat->nomor_surat);
    }

    public function test_tag_script_di_isi_surat_dibersihkan(): void
    {
        $pegawai = $this->buatPegawai();

        $this->actingAs($pegawai)->post(route('pegawai.surat.store'), $this->dataSuratValid([
            'isi' => '<p>Halo</p><script>alert(1)</script>',
        ]));

        $isi = Surat::latest('id')->first()->isi;
        $this->assertStringNotContainsString('<script', $isi);
        $this->assertStringContainsString('Halo', $isi);
    }

    public static function fieldWajib(): array
    {
        return [['judul'], ['isi'], ['sifat'], ['lampiran'], ['tujuan']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('fieldWajib')]
    public function test_field_wajib_divalidasi(string $field): void
    {
        $pegawai = $this->buatPegawai();
        $data = $this->dataSuratValid();
        unset($data[$field]);

        $this->actingAs($pegawai)
            ->post(route('pegawai.surat.store'), $data)
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('surats', 0);
    }

    public function test_pegawai_menghapus_draft_miliknya(): void
    {
        $pegawai = $this->buatPegawai();
        $surat = $this->buatSuratDenganRantai($pegawai, []);

        $this->actingAs($pegawai)->delete(route('pegawai.surat.destroy', $surat->id));

        $this->assertDatabaseMissing('surats', ['id' => $surat->id]);
    }

    public function test_surat_yang_sedang_menunggu_tidak_bisa_dihapus(): void
    {
        $pegawai = $this->buatPegawai();
        $pimpinan = $this->buatPimpinan('Perencanaan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$pimpinan], 'menunggu');

        $this->actingAs($pegawai)->delete(route('pegawai.surat.destroy', $surat->id));

        $this->assertDatabaseHas('surats', ['id' => $surat->id]);
    }

    public function test_pegawai_tidak_bisa_menghapus_surat_orang_lain(): void
    {
        $pemilik = $this->buatPegawai('A');
        $lain = $this->buatPegawai('B');
        $surat = $this->buatSuratDenganRantai($pemilik, []);

        $this->actingAs($lain)->delete(route('pegawai.surat.destroy', $surat->id));

        $this->assertDatabaseHas('surats', ['id' => $surat->id]);
    }

    public function test_hapus_massal_hanya_menghapus_surat_milik_sendiri(): void
    {
        $pemilik = $this->buatPegawai('A');
        $lain = $this->buatPegawai('B');
        $milikku = $this->buatSuratDenganRantai($lain, []);
        $milikOrang = $this->buatSuratDenganRantai($pemilik, []);

        $this->actingAs($lain)->post(route('pegawai.surat.bulk-delete'), [
            'ids' => [$milikku->id, $milikOrang->id],
        ]);

        $this->assertDatabaseMissing('surats', ['id' => $milikku->id]);
        $this->assertDatabaseHas('surats', ['id' => $milikOrang->id]);
    }

    public function test_unggah_pdf_valid_tersimpan(): void
    {
        Storage::fake('public');
        $pegawai = $this->buatPegawai();

        $pdf = UploadedFile::fake()->createWithContent(
            'laporan.pdf',
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"
        );

        $this->actingAs($pegawai)
            ->post(route('pegawai.surat.upload-pdf'), ['file_surat' => $pdf])
            ->assertSessionHasNoErrors();

        $surat = Surat::latest('id')->first();
        $this->assertNotNull($surat);
        $this->assertSame('masuk', $surat->jenis);
        Storage::disk('public')->assertExists($surat->file_path);
    }

    public function test_unggah_berkas_bukan_pdf_ditolak(): void
    {
        Storage::fake('public');
        $pegawai = $this->buatPegawai();

        $palsu = UploadedFile::fake()->createWithContent('palsu.pdf', '<?php echo "bukan pdf"; ?>');

        $this->actingAs($pegawai)
            ->post(route('pegawai.surat.upload-pdf'), ['file_surat' => $palsu])
            ->assertSessionHasErrors('file_surat');

        $this->assertDatabaseCount('surats', 0);
    }

    public function test_unggah_pdf_lebih_dari_5mb_ditolak(): void
    {
        Storage::fake('public');
        $pegawai = $this->buatPegawai();

        $besar = UploadedFile::fake()->create('besar.pdf', 5121, 'application/pdf');

        $this->actingAs($pegawai)
            ->post(route('pegawai.surat.upload-pdf'), ['file_surat' => $besar])
            ->assertSessionHasErrors('file_surat');
    }
}