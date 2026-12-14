<?php

namespace Tests\Feature;

use App\Models\Surat;
use App\Models\SuratPenandatangan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSurat;
use Tests\TestCase;

/**
 * Pengajuan surat balasan oleh pimpinan (Pimpinan\SuratController::ajukan).
 * Alur untuk Pegawai sudah dicakup AlurPersetujuanTest.
 */
class AjukanPimpinanTest extends TestCase
{
    use MembuatSurat, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_ajukan_mencocokkan_penandatangan_dari_jabatan_bila_user_id_kosong(): void
    {
        $pembuat = $this->buatPimpinan('Perencanaan');
        $tujuan = $this->buatPimpinan('Pelatihan');

        $surat = Surat::factory()->create(['user_id' => $pembuat->id, 'jenis' => 'keluar', 'status' => 'draft']);
        SuratPenandatangan::create([
            'surat_id' => $surat->id,
            'user_id' => null,
            'peran' => 'pimpinan',
            'urutan' => 1,
            'jabatan' => 'Kepala Bidang Pelatihan',
            'nama' => 'Pejabat',
            'status' => 'menunggu',
        ]);

        $this->actingAs($pembuat)->post(route('pimpinan.surat.ajukan'), ['ids' => [$surat->id]]);

        $surat->refresh();
        $this->assertSame('menunggu', $surat->status);
        $this->assertEquals($tujuan->id, $surat->disposisi_user_id);
    }

    public function test_ajukan_menunjuk_pimpinan_pertama_dalam_rantai(): void
    {
        $pembuat = $this->buatPimpinan('Perencanaan');
        $p1 = $this->buatPimpinan('Pelatihan');
        $p2 = $this->buatPimpinan('Penempatan');
        $surat = $this->buatSuratDenganRantai($pembuat, [$p1, $p2]);

        $this->actingAs($pembuat)
            ->post(route('pimpinan.surat.ajukan'), ['ids' => [$surat->id]])
            ->assertRedirect(route('pimpinan.status-surat'));

        $this->assertEquals($p1->id, $surat->fresh()->disposisi_user_id);
    }
}
