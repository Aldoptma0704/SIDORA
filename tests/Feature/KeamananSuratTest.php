<?php

namespace Tests\Feature;

use App\Models\Surat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MembuatSurat;
use Tests\TestCase;

class KeamananSuratTest extends TestCase
{
    use RefreshDatabase, MembuatSurat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_penolakan_ditolak_bila_surat_ditujukan_ke_pimpinan_lain(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $orangLuar = $this->buatPimpinan('Pengawasan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1], 'menunggu');

        $this->actingAs($orangLuar)
            ->post(route('pimpinan.surat.tolak', $surat->id), ['alasan_penolakan' => 'iseng'])
            ->assertForbidden();

        $this->assertSame('menunggu', $surat->fresh()->status);
    }

    public function test_pimpinan_tak_terkait_tidak_bisa_membuka_preview_surat(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $orangLuar = $this->buatPimpinan('Pengawasan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1], 'menunggu');

        $this->actingAs($orangLuar)
            ->get(route('pimpinan.surat.preview', $surat->id))
            ->assertForbidden();
    }

    public function test_pimpinan_tidak_bisa_mengubah_surat_balasan_milik_pimpinan_lain(): void
    {
        $pemilik = $this->buatPimpinan('Perencanaan');
        $lain = $this->buatPimpinan('Pengawasan');
        $surat = Surat::factory()->create(['user_id' => $pemilik->id]);

        $this->actingAs($lain)
            ->put(route('pimpinan.surat.update', $surat->id), [
                'judul' => 'DIUBAH', 'tujuan' => 'x', 'isi' => 'isi',
            ])
            ->assertForbidden();

        $this->assertNotSame('DIUBAH', $surat->fresh()->judul);
    }

    public function test_pimpinan_tak_terkait_tidak_bisa_menolak_surat_yang_sudah_disetujui(): void
    {
        $pegawai = $this->buatPegawai();
        $orangLuar = $this->buatPimpinan('Pengawasan');
        $surat = Surat::factory()->disetujui()->create(['user_id' => $pegawai->id]);

        $this->actingAs($orangLuar)
            ->post(route('pimpinan.surat.tolak', $surat->id), ['alasan_penolakan' => 'iseng']);

        $this->assertSame('disetujui', $surat->fresh()->status);
    }

    public function test_pimpinan_tak_terkait_tidak_bisa_menolak_draft_orang_lain(): void
    {
        $pegawai = $this->buatPegawai();
        $orangLuar = $this->buatPimpinan('Pengawasan');
        $surat = Surat::factory()->create(['user_id' => $pegawai->id, 'status' => 'draft']);

        $this->actingAs($orangLuar)
            ->post(route('pimpinan.surat.tolak', $surat->id), ['alasan_penolakan' => 'iseng']);

        $this->assertSame('draft', $surat->fresh()->status);
    }

    public function test_pimpinan_kedua_tidak_bisa_menyetujui_sebelum_gilirannya(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $p2 = $this->buatPimpinan('Pelatihan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1, $p2], 'menunggu');

        $this->actingAs($p2)->post(route('pimpinan.surat.setujui', $surat->id));

        $this->assertDatabaseHas('surat_penandatangan', [
            'surat_id' => $surat->id, 'user_id' => $p2->id, 'status' => 'menunggu',
        ]);
        $this->assertEquals($p1->id, $surat->fresh()->disposisi_user_id);
    }

    public function test_draft_yang_belum_diajukan_tidak_bisa_disetujui(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1], 'draft');

        $this->actingAs($p1)->post(route('pimpinan.surat.setujui', $surat->id));

        $this->assertSame('draft', $surat->fresh()->status);
    }

    public function test_surat_yang_sudah_ditolak_tidak_bisa_disetujui_kemudian(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $p2 = $this->buatPimpinan('Pelatihan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1, $p2], 'menunggu');

        $this->actingAs($p1)->post(route('pimpinan.surat.tolak', $surat->id), ['alasan_penolakan' => 'Revisi']);
        $this->actingAs($p2)->post(route('pimpinan.surat.setujui', $surat->id));

        $this->assertSame('ditolak', $surat->fresh()->status);
    }

    public function test_surat_yang_diperbaiki_kembali_ke_pimpinan_yang_menolak(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1], 'menunggu');

        $this->actingAs($p1)->post(route('pimpinan.surat.tolak', $surat->id), ['alasan_penolakan' => 'Perbaiki lampiran']);
        $this->actingAs($pegawai)->put(route('pegawai.surat.update', $surat->id), $this->dataSuratValid());
        $this->actingAs($pegawai)->post(route('pegawai.surat.ajukan'), ['ids' => [$surat->id]]);

        $surat->refresh();
        $this->assertSame('menunggu', $surat->status);
        $this->assertEquals($p1->id, $surat->disposisi_user_id);
    }

    public function test_pegawai_tidak_bisa_mengubah_surat_milik_orang_lain(): void
    {
        $pemilik = $this->buatPegawai('A');
        $penyusup = $this->buatPegawai('B');
        $surat = Surat::factory()->disetujui()->create([
            'user_id' => $pemilik->id,
            'judul'   => 'Judul Asli',
        ]);

        $this->actingAs($penyusup)->put(
            route('pegawai.surat.update', $surat->id),
            $this->dataSuratValid(['judul' => 'DIUBAH PENYUSUP'])
        );

        $surat->refresh();
        $this->assertSame('disetujui', $surat->status);
        $this->assertSame('Judul Asli', $surat->judul);
    }

    public static function statusTerkunci(): array
    {
        return [['menunggu'], ['disetujui']];
    }

    #[DataProvider('statusTerkunci')]
    public function test_pemilik_tidak_bisa_mengedit_surat_yang_terkunci(string $status): void
    {
        $pegawai = $this->buatPegawai();
        $surat = Surat::factory()->create([
            'user_id' => $pegawai->id,
            'status'  => $status,
            'judul'   => 'Judul Asli',
        ]);

        $this->actingAs($pegawai)->put(
            route('pegawai.surat.update', $surat->id),
            $this->dataSuratValid(['judul' => 'Judul Baru'])
        );

        $surat->refresh();
        $this->assertSame($status, $surat->status);
        $this->assertSame('Judul Asli', $surat->judul);
    }

    public function test_edit_surat_balasan_pimpinan_membersihkan_tag_script(): void
    {
        $pimpinan = $this->buatPimpinan('Perencanaan');
        $surat = Surat::factory()->create(['user_id' => $pimpinan->id]);

        $this->actingAs($pimpinan)->put(route('pimpinan.surat.update', $surat->id), [
            'judul'  => 'Judul',
            'tujuan' => 'Tujuan',
            'isi'    => '<p>Halo</p><script>alert(1)</script>',
        ]);

        $this->assertStringNotContainsString('<script', $surat->fresh()->isi);
    }

    private function paramNomor(array $override = []): array
    {
        return array_merge([
            'kode_klasifikasi' => '000',
            'nomor_urut'       => '1',
            'kode_unit'        => 'X',
            'bulan'            => '1',
            'tahun'            => 2026,
        ], $override);
    }

    public function test_nomor_hanya_bisa_dibuat_untuk_surat_yang_disetujui(): void
    {
        $admin = $this->buatAdmin();
        $draft = Surat::factory()->create(['status' => 'draft']);

        $this->actingAs($admin)
            ->post(route('admin.surat.generate-nomor', $draft->id), $this->paramNomor());

        $this->assertNull($draft->fresh()->nomor_surat);
    }

    public function test_nomor_surat_tidak_boleh_kembar(): void
    {
        $admin = $this->buatAdmin();
        $pertama = Surat::factory()->disetujui()->create(['nomor_surat' => '000/0001/X/01/2026']);
        $kedua = Surat::factory()->disetujui()->create();

        $this->actingAs($admin)
            ->post(route('admin.surat.generate-nomor', $kedua->id), $this->paramNomor());

        $this->assertNull($kedua->fresh()->nomor_surat);
        $this->assertSame('000/0001/X/01/2026', $pertama->fresh()->nomor_surat);
    }
}